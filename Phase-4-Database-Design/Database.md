# Database Design — Khmer Online News Website

**Author:** Database Architect
**Status:** Draft v2 — XSS boundary + reserved-word fix
**Engine:** MySQL 8 · InnoDB · `utf8mb4` / `utf8mb4_unicode_ci` (required for Khmer script)
**Scope:** MVP schema (per [PRD](../Phase-1-Planning/Planning.md) §7 and
[Architecture](../Phase-3-Architecture/Architecture.md)). Tables not needed for MVP are listed
under **Deferred** with the trigger that earns them — no speculative tables (Phase 0).

---

## Design stance (read first)

- **Normalized, MVP-only.** One table per real entity in the PRD. No denormalization, no
  aggregate/rollup tables, and no caching columns beyond a single hot counter — added only on a
  measured need (Phase 0).
- **Full-text search is not MySQL's job.** Khmer-aware search runs through Meilisearch (Scout),
  so there are **no MySQL FULLTEXT indexes**. The DB stays the source of truth; the search index
  is derived.
- **Roles = one column, not a table.** Three fixed roles (Admin/Editor/Author) enforced by
  Laravel Policies (PRD FR11). A `users.role` enum is enough; a permissions package is deferred
  until per-permission granularity is actually required.
- **Scheduling needs no extra column beyond `published_at`.** `status = scheduled` + a future
  `published_at`; the Laravel scheduler flips it to `published` at that time. Public visibility is
  always gated by the **published-visibility gate**:
  **`status = 'published' AND published_at <= now()`** (Laravel `SoftDeletes` adds
  `deleted_at IS NULL` automatically). *This is the canonical definition of the gate — other phases
  reference it rather than restating the SQL.*

---

## 1. ER Diagram

```
                        ┌──────────────┐
                        │    users     │  editorial staff (Admin/Editor/Author)
                        └──────┬───────┘
              author_id ┌──────┘ uploaded_by │ user_id (audits)
                        ▼                     ▼
   ┌────────────┐   ┌──────────────┐     ┌──────────────┐
   │ categories │◀──│   articles   │────▶│    media     │  images (featured + library)
   │ (self-ref  │   │  (the core)  │     └──────────────┘
   │  parent_id)│   └──┬────────┬──┘
   └────────────┘      │        │ category_id
                       │        └────────────┐
             article_id│                      │ featured_media_id → media.id
                       ▼                      
                ┌──────────────┐   ┌────────┐
                │ article_tag  │──▶│  tags  │   many-to-many
                └──────────────┘   └────────┘

   ┌──────────────┐        ┌──────────────┐
   │   ad_slots   │        │    audits    │  polymorphic → any auditable model
   │ (placements) │        │(who/what/when)│
   └──────────────┘        └──────────────┘

Relationships:
  users     1───∞ articles          (author_id)
  users     1───∞ media             (uploaded_by)
  users     1───∞ audits            (user_id, nullable)
  categories 1──∞ articles          (category_id)
  categories 1──∞ categories        (parent_id, self-referential, one level)
  media     1───∞ articles          (featured_media_id + og_image_id, both nullable)
  articles  ∞───∞ tags              (via article_tag)
  audits    ∞───1 [any model]       (auditable_type + auditable_id, polymorphic)
```

---

## 2. Tables, columns, constraints

Every table has `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY` and, unless noted, Laravel
`created_at` / `updated_at` timestamps. Soft-deletable tables add `deleted_at`.

### `users` — editorial staff
Why: the people who log into Filament and own content; drives authorship, authz, and audit.

| Column | Type | Notes |
|--------|------|-------|
| name | VARCHAR(255) | |
| email | VARCHAR(255) | **UNIQUE** |
| email_verified_at | TIMESTAMP NULL | Laravel default |
| password | VARCHAR(255) | hashed |
| role | ENUM('admin','editor','author') | default `author`; drives Policies (FR11) |
| remember_token | VARCHAR(100) NULL | Laravel default |
| deleted_at | TIMESTAMP NULL | soft delete — keep authorship history when a user leaves |

Constraints: `UNIQUE(email)`. No FK. `role` is a fixed enum (change = migration, acceptable).

### `categories` — sections (Politics, Sport, Economy…)
Why: primary content taxonomy and navigation; drives category listing pages (FR3) and homepage
sections (FR2).

| Column | Type | Notes |
|--------|------|-------|
| name | VARCHAR(120) | Khmer display name |
| slug | VARCHAR(160) | **UNIQUE**, human-readable Khmer slug (FR6) |
| parent_id | BIGINT UNSIGNED NULL | self-ref FK for one level of sub-sections |
| position | SMALLINT UNSIGNED | default 0 — manual ordering in nav/homepage |
| deleted_at | TIMESTAMP NULL | soft delete |

Constraints: `UNIQUE(slug)`; `FK parent_id → categories(id) ON DELETE SET NULL`.

### `tags` — free-form topics/entities
Why: cross-cutting topics (a person, event, place) that span categories; drives tag pages (FR3)
and related-content signals.

| Column | Type | Notes |
|--------|------|-------|
| name | VARCHAR(120) | |
| slug | VARCHAR(160) | **UNIQUE** |

No soft delete (a tag is cheap to recreate; detaching is enough).

### `media` — uploaded images
Why: separates binary assets and their metadata from articles; one image can be reused; stores
the responsive/WebP variant map (FR10). Files live on S3; this table holds pointers + metadata.

| Column | Type | Notes |
|--------|------|-------|
| disk | VARCHAR(32) | e.g. `s3` |
| path | VARCHAR(512) | object key on S3 |
| mime_type | VARCHAR(64) | |
| size | INT UNSIGNED | bytes |
| width | SMALLINT UNSIGNED NULL | |
| height | SMALLINT UNSIGNED NULL | |
| alt | VARCHAR(255) NULL | accessibility + SEO |
| variants | JSON NULL | generated sizes/formats (WebP/AVIF) → `{ "webp": {...}, "thumb": {...} }` |
| uploaded_by | BIGINT UNSIGNED NULL | FK → users |
| deleted_at | TIMESTAMP NULL | soft delete (don't orphan referencing articles) |

Constraints: `FK uploaded_by → users(id) ON DELETE SET NULL`.

### `articles` — the core content entity
Why: the product. Every public page and API endpoint reads from here (PRD FR1). Kept as one wide
row because an article is read as a unit on the hot path — splitting body into a side table would
add a join to the single most frequent query for no gain.

| Column | Type | Notes |
|--------|------|-------|
| title | VARCHAR(255) | Khmer title |
| slug | VARCHAR(280) | **UNIQUE**, human-readable Khmer slug (FR6) |
| excerpt | VARCHAR(500) NULL | summary for cards + meta description fallback |
| body_source | LONGTEXT | raw editor input — the pristine source of truth, never rendered |
| body | LONGTEXT | sanitized HTML, derived from `body_source` on save — this is what's served |
| category_id | BIGINT UNSIGNED | FK → categories |
| author_id | BIGINT UNSIGNED | FK → users |
| featured_media_id | BIGINT UNSIGNED NULL | FK → media (hero + OG image, FR1) |
| status | ENUM('draft','review','scheduled','published') | workflow (FR7) |
| published_at | TIMESTAMP NULL | live time; future value = scheduled (FR12) |
| is_breaking | BOOLEAN | default false — banner/ticker (FR5) |
| is_featured | BOOLEAN | default false — homepage feature (FR2) |
| is_sponsored | BOOLEAN | default false — sponsored flag (FR14) |
| view_count | BIGINT UNSIGNED | default 0 — the one denormalized counter (FR13) |
| meta_title | VARCHAR(255) NULL | SEO override |
| meta_description | VARCHAR(320) NULL | SEO override |
| og_image_id | BIGINT UNSIGNED NULL | FK → media; optional distinct social image |
| deleted_at | TIMESTAMP NULL | soft delete — never hard-delete published news |

Constraints: `UNIQUE(slug)`; `FK category_id → categories(id) ON DELETE RESTRICT` (a category with
articles can't be deleted out from under them); `FK author_id → users(id) ON DELETE RESTRICT`;
`FK featured_media_id / og_image_id → media(id) ON DELETE SET NULL`.

**XSS boundary (NFR7).** Sanitize on write, keep the raw source. On save, run `body_source`
through a vetted allow-list sanitizer (`mews/purifier` / HTMLPurifier — a justified dependency;
hand-rolling HTML sanitization is the classic footgun Phase 0's "don't hand-roll security" warns
against) and store the clean result in `body`. Keeping `body_source` means tightening the policy
later is a re-sanitize job, not lost data. The frontend is the hard boundary: Next.js renders the
body via `dangerouslySetInnerHTML` and therefore trusts that `body` is already clean — so the
sanitizer, not React's default escaping, is what stands between an editor's paste and stored XSS.
*(Structured/block body — better for responsive embeds + lazy-loading per NFR1/NFR2 — is deferred;
ship sanitized HTML for MVP, revisit blocks if embeds breach the page-weight budget.)*

### `article_tag` — pivot (articles ⇄ tags)
Why: resolves the many-to-many between articles and tags.

| Column | Type | Notes |
|--------|------|-------|
| article_id | BIGINT UNSIGNED | FK → articles, `ON DELETE CASCADE` |
| tag_id | BIGINT UNSIGNED | FK → tags, `ON DELETE CASCADE` |

Constraints: **composite PK `(article_id, tag_id)`** (dedupes + indexes the forward lookup);
secondary index on `tag_id` for the reverse lookup. No timestamps.

### `ad_slots` — ad placements + sponsored config
Why: lets marketing manage ad placements without code (FR14). One row per named placement.

| Column | Type | Notes |
|--------|------|-------|
| slot_key | VARCHAR(64) | **UNIQUE** placement id, e.g. `home_top`, `in_article`, `sidebar` (not `key` — reserved word in MySQL) |
| name | VARCHAR(120) | human label in admin |
| snippet | TEXT NULL | ad code / creative markup |
| is_active | BOOLEAN | default true |

### `audits` — audit trail (polymorphic)
Why: the editor-in-chief persona (Vichea) needs to see who changed/published/deleted what
(approval flow + accountability). One generic table covers articles, users, categories, etc.

| Column | Type | Notes |
|--------|------|-------|
| user_id | BIGINT UNSIGNED NULL | actor; FK → users `ON DELETE SET NULL` |
| event | VARCHAR(32) | `created` / `updated` / `deleted` / `published` |
| auditable_type | VARCHAR(255) | model class |
| auditable_id | BIGINT UNSIGNED | model id |
| old_values | JSON NULL | changed-from |
| new_values | JSON NULL | changed-to |
| ip_address | VARCHAR(45) NULL | |
| created_at | TIMESTAMP | append-only; no `updated_at`, no soft delete |

Constraints: index `(auditable_type, auditable_id)` to pull one record's history; index
`(user_id)`. This is append-only — never updated or soft-deleted.

> Package note: `owen-it/laravel-auditing` provides exactly this table + model trait. Justified
> over hand-rolling because it wires `old/new` diffing and the polymorphic relation for free and
> is the de-facto Laravel standard — a rare "earn the dependency" case (Phase 0). If declined, the
> schema above is the hand-rolled equivalent.

### Laravel framework tables (created by default migrations)
`password_reset_tokens`, `sessions` (session auth for Filament — Architecture §4), `jobs` +
`job_batches` + `failed_jobs` (only if a DB queue fallback is used; the queue is Redis/Horizon,
so these may be unused), `cache` (unused — cache is Redis), `personal_access_tokens` (Sanctum,
for the future authenticated/API path). Keep the defaults; don't hand-author these.

---

## 3. Indexes

Driven by the actual query patterns (PRD hot paths), not guessed:

| Table | Index | Serves |
|-------|-------|--------|
| articles | `UNIQUE(slug)` | article-by-slug lookup — **the** hot query (FR1) |
| articles | `(status, published_at DESC)` | "latest published" homepage + listings + visibility gate |
| articles | `(category_id, status, published_at DESC)` | category listing pages (FR3), ordered |
| articles | `(status, is_breaking, published_at DESC)` | breaking ticker (FR5) |
| articles | `(status, is_featured, published_at DESC)` | homepage featured (FR2) |
| articles | `(author_id)` | author's articles in admin |
| articles | `(scheduled)` handled by `(status, published_at)` | scheduler picks up due posts |
| categories | `UNIQUE(slug)`, `(parent_id)` | category page, sub-section nav |
| tags | `UNIQUE(slug)` | tag page |
| article_tag | PK `(article_id, tag_id)`, index `(tag_id)` | tag pages + article's tags |
| media | `(uploaded_by)` | media library filtering |
| audits | `(auditable_type, auditable_id)`, `(user_id)` | record history + actor history |
| users | `UNIQUE(email)` | login |

Rule: **every foreign key is indexed** (InnoDB requires it anyway), and every column used in a
`WHERE` / `ORDER BY` on a hot path is covered by a composite that matches the query's leading
columns (Phase 0). Composites are ordered so the equality columns lead and the sort column
(`published_at DESC`) trails — that lets MySQL satisfy filter + order from one index.

---

## 4. Soft deletes

| Table | Soft delete? | Why |
|-------|-------------|-----|
| articles | ✅ | published news must be recoverable / un-publishable, never truly gone |
| users | ✅ | preserve authorship + audit links when staff leave |
| categories | ✅ | avoid breaking existing article FKs; restore-able |
| media | ✅ | an image may still be referenced; hide, then reap orphans later |
| tags | ❌ | cheap to recreate; detach is enough |
| article_tag | ❌ | pure pivot; rows cascade-delete with their parents |
| ad_slots | ❌ | few rows, `is_active=false` is the "off" switch |
| audits | ❌ | append-only ledger — deleting an audit defeats its purpose |

All public and search-index queries filter `deleted_at IS NULL` (Laravel `SoftDeletes` does this
automatically). A model observer removes soft-deleted articles from Meilisearch.

---

## 5. Audit tables

Covered by **`audits`** (§2). Design choices:

- **Polymorphic + generic**, not per-entity audit tables — one table records changes to any model
  (article, user, category), keyed by `(auditable_type, auditable_id)`.
- **Append-only.** No `updated_at`, no soft delete, no edits — an audit you can rewrite is worth
  nothing.
- **`old_values` / `new_values` as JSON** capture the diff without a column per field.
- Distinct `published` event (beyond CRUD) so the editorial approval flow (draft→review→publish,
  FR7) is legible in the log.

**Deferred — `article_revisions`:** full version history of article body (restore any prior
draft). Not required for MVP (the audit diff already answers "who changed what"). Add when editors
ask to *restore* old versions, not just see that a change happened.

---

## 6. Migration order

FK targets must exist first. Order:

1. `users` *(+ Laravel default: password_reset_tokens, sessions, personal_access_tokens)*
2. `categories` *(self-ref FK added in the same migration or a follow-up alter)*
3. `tags`
4. `media` *(FK → users)*
5. `articles` *(FKs → categories, users, media)*
6. `article_tag` *(FKs → articles, tags)*
7. `ad_slots`
8. `audits` *(FK → users)*

Rollback is reverse order. Seeders (dev only): roles/admin user → categories → tags → sample
media → sample articles + tag attach. **Seeders never run against prod data without confirmation
(Phase 0).**

---

## 7. Optimization strategy

Ordered cheapest-first; nothing here is premature — it matches the read-dominated profile the
whole architecture is built around.

1. **Index the hot path, not everything.** The composites in §3 cover the article-by-slug read
   and the "published, by category, newest-first" listings — the queries that run on nearly every
   request. Don't add indexes for admin-only queries that run 40×/day.
2. **Kill N+1 with intentional eager loading.** Listing endpoints
   `with('category', 'tags', 'featuredMedia', 'author')`; the single-article read adds `ogImage`
   (Phase 0). Feature tests assert query counts so a regression is caught.
3. **Search offloaded to Meilisearch.** No `LIKE '%...%'` scans, no MySQL FULLTEXT — Khmer
   tokenization and typo tolerance are Meilisearch's job (Architecture §3).
4. **The read path barely touches MySQL.** CDN → ISR → Redis absorb reads
   (Architecture §5); MySQL mostly serves cache misses and writes. This is the justification for
   the caching tier already in the architecture — not new infra.
5. **`view_count` is the one denormalized column.** Incremented cheaply (async/queued or Redis
   then flushed) instead of `COUNT(*)` over a per-view rows table. A per-day rollup table
   (`article_view_daily`) is **deferred** until trend charts are actually requested (FR13 asks
   only for "views per article + top content", which the counter answers).
6. **Right-sized types.** `BIGINT` PKs; `SMALLINT`/`BOOLEAN` for small ranges; `utf8mb4` sized so
   composite indexes stay within InnoDB's key-length limit (slugs capped at 280/160 chars).
7. **Partition/replica: not yet.** No partitioning, no read replica until slow-query logs or
   replica-lag metrics prove the need (PRD NFR5, Phase 0). The archive/partition-by-month play
   only matters once the table is tens of millions of rows.

---

## Deferred (earn-when trigger)

| Item | Add when |
|------|----------|
| `article_revisions` (body version history) | editors need to *restore* old drafts, not just audit |
| `article_view_daily` rollup | someone asks for view *trends* over time |
| permissions package (Spatie) tables | authz needs per-permission granularity beyond 3 roles |
| `redirects` table (old→new slug 301s) | slugs start changing post-publish and SEO link equity matters |
| read replica / partitioning | slow-query log or replica-lag metric proves the bottleneck |
| `newsletter_subscribers`, `comments`, reader `accounts` | those features leave "Future" (PRD §8) |
```