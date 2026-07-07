# Backend Development Plan — Khmer Online News Website

**Author:** Laravel Architect
**Status:** Draft v1
**Scope:** Laravel 12 headless REST API + Filament admin, per
[Architecture](../Phase-3-Architecture/Architecture.md) and [Database](../Phase-4-Database-Design/Database.md).
Milestones are sequenced by dependency and map to the PRD timeline (P0–P5).

---

## Scope decisions (read first)

This plan covers **backend build work only**. Of the areas in the prompt, three are **not MVP** and
are honored as deferred milestones (Phase 0: earn patterns; PRD §8 exclusions), and one belongs to
a different phase:

- **Permissions (granular)** — folded into **M1 Auth**. MVP has three fixed roles enforced by
  Policies (a `users.role` enum, Phase 4). No permission table until per-permission granularity is
  a real requirement.
- **Comments** — MVP-excluded (PRD §8). Milestone **M9**, deferred.
- **Notifications** — push/newsletter MVP-excluded (PRD §8). Milestone **M10**, deferred.
- **API Documentation** — not a backend build milestone; tracked as its own deliverable (separate
  phase), out of scope here.

Cross-cutting rules applied to every milestone (Phase 0, not repeated below): `declare(strict_types=1)`,
PSR-12, thin controllers, Form Requests for validation, API Resources for responses, Policies for
authz, no Repository/DTO/interface until a real seam exists, feature test per endpoint
(happy + auth + validation-failure).

Complexity scale: **S** ≈ ≤1 day · **M** ≈ 2–3 days · **L** ≈ ~1 week · **XL** ≈ >1 week.

---

## M0 — Foundation

**Purpose:** A running, testable skeleton before any feature. Nothing ships on sand.

**Tasks:**
- Scaffold Laravel 12 in `backend/`; `declare(strict_types=1)` baseline, Pint (PSR-12), PHPStan.
- Docker Compose wiring (php-fpm, nginx, mysql, redis, meilisearch, worker) — Architecture §2.
- `.env` / config for MySQL (`utf8mb4`), Redis (cache + queue DBs), S3, Meilisearch, Horizon.
- Base API structure: `routes/api.php`, versioned prefix (`/api/v1`), exception → JSON handler,
  a global `ApiResource`/response convention, health-check endpoint.
- CI: build, Pint, PHPStan, `php artisan test` on green.

**Estimated complexity:** M

**Testing:** health-check feature test; CI runs the (empty) suite green; container boots and
connects to every service.

**Definition of Done:** `docker compose up` yields a reachable API returning JSON; CI passes;
migrations run clean on a fresh DB.

---

## M1 — Authentication, Roles & Permissions

**Purpose:** Gate the admin and the write path; establish the authz model everything else relies
on. (Public reads stay anonymous — Architecture §4 — so this milestone does NOT touch the hot path.)

**Tasks:**
- `users` migration + model with `role` enum (`admin`/`editor`/`author`), soft deletes (Phase 4).
- Filament panel install; session-based admin login, rate-limited (NFR7).
- Sanctum for the future authenticated/server-to-server API path (tokens issued, not yet consumed).
- Roles → Policies: `ArticlePolicy`, `UserPolicy`, `CategoryPolicy` reading `users.role`
  (author edits own drafts; editor publishes; admin manages users/roles) — FR11.
- Filament access gating via the same Policies (one authz source of truth, not two).

**Estimated complexity:** M

**Testing:** feature tests — login success/failure, rate-limit lockout; policy matrix per role
(author cannot publish or edit others' work; editor can; admin can manage users); unauthenticated
write is 401, unauthorized write is 403.

**Definition of Done:** each role can do exactly what FR11 allows and nothing more, proven by the
policy test matrix; admin login is rate-limited.

---

## M2 — Categories & Tags

**Purpose:** The taxonomy articles depend on — must exist before articles reference it.

**Tasks:**
- `categories` (self-ref `parent_id`, `position`, slug, soft deletes) + `tags` migrations/models.
- Khmer-aware slug generation (readable Unicode slugs, not transliterated garbage) — FR6, NFR3.
- Filament resources for CRUD + drag-order (`position`).
- Public read endpoints: `GET /categories`, `GET /categories/{slug}` (+ its articles, paginated),
  `GET /tags/{slug}` — API Resources.
- FK constraints: `ON DELETE RESTRICT` for category-with-articles; slug uniqueness.

**Estimated complexity:** S–M

**Testing:** slug uniqueness + Khmer slug correctness; category tree renders one level; deleting a
category with articles is blocked (RESTRICT); listing endpoints paginate and shape correctly.

**Definition of Done:** editors manage categories/tags in Filament; public taxonomy endpoints
return correct, paginated, Resource-shaped JSON with valid Khmer slugs.

---

## M3 — Media

**Purpose:** Image upload + responsive/WebP variants — required by articles (hero/OG) and the
low-bandwidth budget (FR10, NFR1/NFR2).

**Tasks:**
- `media` migration/model (S3 disk, path, dimensions, `variants` JSON, `uploaded_by`, soft deletes).
- S3 upload flow; store original, dispatch a **queued job** (Horizon) to generate WebP/AVIF +
  responsive sizes, write the `variants` map on completion.
- Filament media library (upload, alt text, pick-existing).
- Orphan strategy: soft-delete hides; a scheduled reaper removes truly-unreferenced blobs later.

**Estimated complexity:** M

**Testing:** upload validation (mime/size); variant job produces expected sizes/formats and
populates `variants`; alt text persisted; job is idempotent on retry.

**Definition of Done:** an editor uploads an image and gets responsive WebP/AVIF variants on S3
with metadata recorded; failed variant jobs surface in Horizon and retry cleanly.

---

## M4 — Articles (core)

**Purpose:** The product. The editorial workflow, scheduling, and the public read API that serves
all reading surfaces (FR1, FR7, FR12, FR15). Highest-value, highest-risk milestone.

**Tasks:**
- `articles` migration/model: `body_source` (raw) + `body` (sanitized), status enum
  (draft/review/scheduled/published), `published_at`, flags (`is_breaking`/`is_featured`/
  `is_sponsored`), SEO overrides, FKs (Phase 4).
- **XSS**: sanitize `body_source` → `body` on save via vetted allow-list sanitizer
  (`mews/purifier`) — NFR7, Phase 4 boundary note.
- Workflow transitions (draft→review→scheduled→published) guarded by Policies; scheduled publish
  via `php artisan schedule` flipping due `scheduled` rows to `published`.
- Apply the **published-visibility gate** (canonical definition in
  [Database §Design stance](../Phase-4-Database-Design/Database.md)) on every public article query.
- Filament article resource: WYSIWYG, media pick, category/tag attach, schedule, preview (FR8).
- Public read API: `GET /articles/{slug}`, `GET /articles` (paginated, filterable by
  category/tag/breaking/featured), with intentional eager-loading (`category`, `tags`,
  `featuredMedia`, `author`) to kill N+1.
- API Resource emitting the fields required for `NewsArticle` structured data + OG tags.
- Redis response caching, tagged by article/category; flush tags on save (Architecture §5).

**Estimated complexity:** L

**Testing:** full CRUD + workflow transition matrix per role; scheduled article is hidden until
its time then visible; slug uniqueness; sanitizer strips a script payload from `body` while
`body_source` retains the raw; N+1 assertion (query count) on list + show; 404 for
draft/scheduled via public endpoint.

**Definition of Done:** an editor publishes/schedules an article in Filament in <5 min (G4); the
public API returns only live articles, correctly shaped and cached, with no N+1; XSS payloads
never reach `body`.

---

## M5 — Search

**Purpose:** Khmer-aware article search (FR4) without loading MySQL.

**Tasks:**
- Laravel Scout + Meilisearch driver; make `Article` searchable (title, excerpt, body, category,
  tags), respecting the published visibility gate in the indexed subset.
- Index on publish / de-index on unpublish/soft-delete via model observer (Architecture §3).
- Khmer tokenization/typo-tolerance config on the Meilisearch index.
- Public endpoint `GET /search?q=` → Resource-shaped results, paginated.

**Estimated complexity:** M

**Testing:** publishing indexes / unpublishing de-indexes; search returns only live articles;
Khmer query returns expected hits; pagination shape; empty-query handling.

**Definition of Done:** a Khmer search term returns relevant live articles from Meilisearch; the
index self-heals on publish/unpublish; MySQL is untouched by search.

---

## M6 — Advertisement

**Purpose:** Let marketing manage ad placements + sponsored flag without code (FR14).

**Tasks:**
- `ad_slots` migration/model (`slot_key` unique, `snippet`, `is_active`).
- Filament resource for slot management.
- Public endpoint `GET /ad-slots` (active slots + snippets) for ad placement.
- Sponsored articles already covered by `articles.is_sponsored` (M4) — expose in the Resource.

**Estimated complexity:** S

**Testing:** only active slots returned; sponsored flag surfaces in the article Resource;
authz — only admin/marketing edits slots.

**Definition of Done:** marketing toggles/edits ad slots in Filament; active slots + sponsored
flags are exposed via API.

---

## M7 — Analytics

**Purpose:** Per-article view counts + top content for editors (FR13) — the one denormalized
counter (Phase 4).

**Tasks:**
- View counting that survives full-page caching: the CDN/ISR-cached article page won't hit the
  origin, so increment via a lightweight **`POST /articles/{id}/view`** beacon (or edge log
  ingestion) → Redis counter → periodic flush to `articles.view_count`. *(Decision to confirm —
  see Open Question below; a naive controller increment on the read path would be defeated by the
  cache.)*
- Filament widget: top articles by views, per-article count.

**Estimated complexity:** M

**Testing:** beacon increments Redis; flush job writes Redis→`view_count` idempotently; top-content
widget orders correctly; counting does not block or slow the read path.

**Definition of Done:** view counts increment reliably despite CDN/ISR caching and appear in the
editorial dashboard; the counter path never touches the hot read query synchronously.

> **Open question (grilling Q3):** exact view-capture mechanism — client beacon vs CDN log
> ingestion. Beacon is simplest and recommended for MVP; revisit if bot traffic pollutes counts.

---

## Deferred milestones (post-MVP — PRD §8)

### M9 — Comments *(deferred)*
**Purpose:** reader comments/reactions. **Why deferred:** MVP-excluded; also breaks the anonymous
cacheable read model (per-user state) — needs auth (Sanctum) + moderation + a cache strategy that
keeps comments off the CDN-cached article shell. **Earn when:** reader accounts ship.

### M10 — Notifications *(deferred)*
**Purpose:** breaking-news web push + newsletter. **Why deferred:** MVP-excluded. **Earn when:**
there's an audience + editorial appetite; needs subscriber storage, a push provider, and
send-queue jobs.

### Granular Permissions *(deferred)*
Folded into M1 for MVP (3-role enum). **Earn when:** roles need per-capability granularity beyond
Admin/Editor/Author — then add Spatie permission tables (Phase 4 deferred list).

---

## Milestone sequence & PRD-timeline mapping

| Milestone | Depends on | PRD phase |
|-----------|-----------|-----------|
| M0 Foundation | — | P0 |
| M1 Auth/Roles | M0 | P1 |
| M2 Categories/Tags | M1 | P1 |
| M3 Media | M1 | P1 |
| M4 Articles | M2, M3 | P1→P2 |
| M5 Search | M4 | P2 |
| M6 Advertisement | M1 | P4 |
| M7 Analytics | M4 | P4 |
| M9 Comments / M10 Notifications | accounts | Future |

Critical path is **M0 → M1 → M2/M3 → M4 → M5**; Advertisement and Analytics parallelize once
Articles is stable.
