# API Design — Khmer Online News Website

**Author:** Lead Software Architect
**Status:** Draft v1
**Scope:** The **public REST API** consumed by the Next.js frontend (SSR/ISR) and, later, mobile/
partners (PRD FR15). Grounded in [Architecture](../Phase-3-Architecture/Architecture.md),
[Database](../Phase-4-Database-Design/Database.md), and the
[Backend Plan](../Phase-5-Backend-Development-Plan/Backend.md).

---

## Scope decision (read first)

The **write/editorial path is Filament, not REST** (Architecture §4). Editors create, edit,
schedule, and publish through the Filament admin (session auth), which writes directly via
Eloquent. There is therefore **no public CRUD REST API for articles in MVP** — designing one would
duplicate the admin and contradict the decided architecture.

So the MVP REST surface is:
- **Anonymous read endpoints** — the hot path the CDN/ISR/Redis stack caches (Architecture §5).
- **One write endpoint** — the analytics view beacon (`POST /articles/{id}/view`), anonymous by
  design so it survives full-page caching (Backend M7).

Sanctum is installed and issues tokens for a **future** authenticated/server-to-server write API
(Architecture §4) — tokens issued, not yet consumed. Those endpoints are sketched under
[§ Deferred](#deferred--authenticated-write-api) so the token model is designed, not built.

---

## Conventions (apply to every endpoint)

### Base URL & versioning
- All endpoints are prefixed **`/api/v1`** (set in `bootstrap/app.php`).
- Version is in the path; a breaking change ships as `/api/v2`, never a silent change to `v1`.

### Authentication
| Consumer | Mechanism |
|----------|-----------|
| Public read endpoints | **None** — anonymous, so responses are CDN/Redis-cacheable |
| Filament admin | Laravel **session** guard (out of REST scope) |
| Future write/API clients | **Sanctum** bearer token: `Authorization: Bearer <token>` (deferred) |

### Authorization
- MVP public endpoints require no authorization — everyone sees the same published content.
- The **published-visibility gate** (canonical definition in
  [Database §Design stance](../Phase-4-Database-Design/Database.md)) is enforced server-side on
  **every** article-returning query — draft/review/scheduled/soft-deleted rows are never reachable
  through the public API.
- Deferred write endpoints authorize via **Policies** reading `users.role` (FR11).

### Response shape (Laravel API Resources)
Single resource:
```json
{ "data": { /* resource fields */ } }
```
Collection (paginated — Laravel `LengthAwarePaginator`):
```json
{
  "data": [ /* resources */ ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta":  { "current_page": 1, "from": 1, "last_page": 12, "per_page": 20, "to": 20, "total": 231 }
}
```
This is Laravel's native `ResourceCollection` pagination shape — not a hand-rolled envelope.

### Pagination
- Query params: **`page`** (default `1`), **`per_page`** (default `20`, **max `50`** — values above
  the cap are clamped, not rejected).
- Applies to every list endpoint (`/articles`, category/tag articles, `/search`).

### Filtering
- Whitelisted query params only; unknown params are ignored (not an error).
- Values validated by a Form Request; a bad value (e.g. non-existent category slug) → `422`.

### Sorting
- Query param **`sort`**; comma-separated, `-` prefix = descending. Example: `sort=-published_at`.
- **Whitelisted fields only** (per endpoint). Default sort is `-published_at`. A non-whitelisted
  field → `422`.

### Standard status codes
| Code | Meaning |
|------|---------|
| `200 OK` | successful read |
| `202 Accepted` | write accepted for async processing (view beacon) |
| `304 Not Modified` | `ETag`/`If-None-Match` matched (read endpoints set `ETag`) |
| `400 Bad Request` | malformed request (e.g. bad pagination type) |
| `401 Unauthorized` | missing/invalid token (deferred write API only) |
| `403 Forbidden` | authenticated but not allowed (deferred write API only) |
| `404 Not Found` | no resource, or resource fails the published visibility gate |
| `422 Unprocessable Entity` | validation failed (Form Request) |
| `429 Too Many Requests` | rate limit exceeded |
| `500 Internal Server Error` | unhandled error (rendered as JSON) |

### Error body
Laravel's default JSON error rendering (`Accept: application/json`):
```json
{ "message": "The given data was invalid.", "errors": { "q": ["The q field is required."] } }
```
Non-validation errors return just `{ "message": "..." }`.

### Rate limiting
- Public read endpoints: generous per-IP throttle (e.g. `throttle:120,1`) — the CDN absorbs most
  traffic, so the origin rarely sees it.
- `POST /articles/{id}/view`: tighter per-IP throttle (e.g. `throttle:30,1`) to blunt beacon abuse.
- `429` responses include `Retry-After` and `X-RateLimit-*` headers (Laravel default).

### Caching headers
Read endpoints set `Cache-Control` and `ETag`; the frontend/CDN revalidate with `If-None-Match`
(Architecture §5). Invalidation is push-based on publish (Redis tag flush + ISR revalidate webhook).

---

## Endpoints

### 1. `GET /api/v1/health`
Liveness probe (Backend M0).

- **Method / Endpoint:** `GET /api/v1/health`
- **Auth / Authz:** none
- **Request / Validation:** none
- **Pagination / Filtering / Sorting:** n/a
- **Response:** `200`
- **Status codes:** `200`, `500`
```json
{ "status": "ok" }
```

---

### 2. `GET /api/v1/articles`
Paginated list of **published** articles for listings, homepage rails, breaking ticker, featured
(FR1, FR2, FR5).

- **Method / Endpoint:** `GET /api/v1/articles`
- **Auth / Authz:** none · published visibility gate always applied
- **Filtering** (whitelisted, all optional):
  | Param | Type | Effect |
  |-------|------|--------|
  | `category` | string (slug) | articles in that category |
  | `tag` | string (slug) | articles carrying that tag |
  | `breaking` | boolean | `is_breaking = true` |
  | `featured` | boolean | `is_featured = true` |
  | `sponsored` | boolean | `is_sponsored = true` |
- **Sorting:** `sort` ∈ { `published_at`, `-published_at`, `view_count`, `-view_count` }; default `-published_at`
- **Pagination:** `page`, `per_page` (≤50)
- **Validation** (Form Request): `category`/`tag` = string, `exists` on respective slug; booleans
  coerced (`1/0/true/false`); `sort` in whitelist; `per_page` integer 1–50; `page` integer ≥1
- **Eager loads:** `category`, `tags`, `featuredMedia`, `author` (kills N+1 — Phase 4 §7)
- **Response:** `200` paginated collection of **ArticleCard** resources (list shape — no `body`)
- **Status codes:** `200`, `422` (bad filter/sort), `429`
```json
{
  "data": [
    {
      "id": 101,
      "title": "ព័ត៌មានធំថ្ងៃនេះ",
      "slug": "puotmean-thom-thngai-nih",
      "excerpt": "សេចក្ដីសង្ខេប...",
      "category": { "id": 3, "name": "នយោបាយ", "slug": "nayoubay" },
      "featured_media": {
        "url": "https://cdn.example.com/media/abc.webp",
        "alt": "រូបភាព",
        "variants": { "thumb": "https://cdn.example.com/media/abc-thumb.webp" }
      },
      "author": { "id": 5, "name": "សុខ ដារា" },
      "is_breaking": false,
      "is_featured": true,
      "is_sponsored": false,
      "published_at": "2026-07-07T09:00:00Z"
    }
  ],
  "links": { "first": "...?page=1", "last": "...?page=12", "prev": null, "next": "...?page=2" },
  "meta": { "current_page": 1, "from": 1, "last_page": 12, "per_page": 20, "to": 20, "total": 231 }
}
```

---

### 3. `GET /api/v1/articles/{slug}`
Single published article — **the** hot query (FR1). Serves the article page + `NewsArticle`
structured data + OG tags.

- **Method / Endpoint:** `GET /api/v1/articles/{slug}`
- **Auth / Authz:** none · published visibility gate applied (draft/scheduled/soft-deleted → `404`)
- **Request:** `slug` path param (Khmer-readable slug, FR6)
- **Validation:** slug resolved via route-model binding on the gated query; miss → `404`
- **Pagination / Filtering / Sorting:** n/a
- **Eager loads:** `category`, `tags`, `featuredMedia`, `ogImage`, `author`
- **Response:** `200` single **Article** resource (full shape — includes sanitized `body`, SEO fields)
- **Status codes:** `200`, `304` (ETag), `404`, `429`
```json
{
  "data": {
    "id": 101,
    "title": "ព័ត៌មានធំថ្ងៃនេះ",
    "slug": "puotmean-thom-thngai-nih",
    "excerpt": "សេចក្ដីសង្ខេប...",
    "body": "<p>អត្ថបទដែលបានសម្អាត...</p>",
    "category": { "id": 3, "name": "នយោបាយ", "slug": "nayoubay" },
    "tags": [ { "id": 9, "name": "កម្ពុជា", "slug": "kampuchea" } ],
    "author": { "id": 5, "name": "សុខ ដារា" },
    "featured_media": {
      "url": "https://cdn.example.com/media/abc.webp",
      "alt": "រូបភាព",
      "width": 1200, "height": 630,
      "variants": { "webp": "...", "avif": "...", "thumb": "..." }
    },
    "is_breaking": false,
    "is_featured": true,
    "is_sponsored": false,
    "view_count": 15320,
    "published_at": "2026-07-07T09:00:00Z",
    "seo": {
      "meta_title": "ព័ត៌មានធំថ្ងៃនេះ | Sabay News",
      "meta_description": "សេចក្ដីសង្ខេប...",
      "og_image": "https://cdn.example.com/media/og-abc.jpg",
      "canonical": "https://news.example.com/article/puotmean-thom-thngai-nih"
    }
  }
}
```

---

### 4. `GET /api/v1/categories`
The category tree for navigation (one level of nesting — Phase 4).

- **Method / Endpoint:** `GET /api/v1/categories`
- **Auth / Authz:** none
- **Request / Validation:** none
- **Pagination:** none (small, bounded set — returned whole)
- **Filtering / Sorting:** ordered by `position ASC, name ASC` (server-fixed; not client-controlled)
- **Response:** `200` collection of **Category** resources, parents with nested `children`
- **Status codes:** `200`, `429`
```json
{
  "data": [
    {
      "id": 3, "name": "នយោបាយ", "slug": "nayoubay", "position": 1,
      "children": [ { "id": 7, "name": "ក្នុងស្រុក", "slug": "knong-srok", "position": 1 } ]
    }
  ]
}
```

---

### 5. `GET /api/v1/categories/{slug}`
A category plus its paginated published articles (FR3).

- **Method / Endpoint:** `GET /api/v1/categories/{slug}`
- **Auth / Authz:** none · articles pass the published gate
- **Request:** `slug` path param
- **Validation:** unknown slug → `404`
- **Pagination:** `page`, `per_page` (≤50) on the nested articles
- **Filtering:** none beyond the implicit category scope
- **Sorting:** `sort` ∈ { `-published_at` (default), `published_at`, `-view_count` }
- **Response:** `200` — category object + paginated **ArticleCard** collection
- **Status codes:** `200`, `404`, `422`, `429`
```json
{
  "data": {
    "category": { "id": 3, "name": "នយោបាយ", "slug": "nayoubay", "parent": null },
    "articles": {
      "data": [ { "id": 101, "title": "...", "slug": "...", "published_at": "..." } ],
      "links": { "first": "...", "last": "...", "prev": null, "next": "...?page=2" },
      "meta": { "current_page": 1, "last_page": 5, "per_page": 20, "total": 92 }
    }
  }
}
```

---

### 6. `GET /api/v1/tags/{slug}`
A tag plus its paginated published articles (FR3).

- **Method / Endpoint:** `GET /api/v1/tags/{slug}`
- **Auth / Authz:** none · published gate applied
- **Request:** `slug` path param
- **Validation:** unknown slug → `404`
- **Pagination:** `page`, `per_page` (≤50)
- **Sorting:** `sort` ∈ { `-published_at` (default), `published_at` }
- **Response:** `200` — tag object + paginated **ArticleCard** collection (same shape as §5)
- **Status codes:** `200`, `404`, `422`, `429`
```json
{
  "data": {
    "tag": { "id": 9, "name": "កម្ពុជា", "slug": "kampuchea" },
    "articles": {
      "data": [ { "id": 101, "title": "...", "slug": "...", "published_at": "..." } ],
      "links": { "first": "...", "last": "...", "prev": null, "next": null },
      "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 8 }
    }
  }
}
```

---

### 7. `GET /api/v1/search`
Khmer-aware full-text search via Meilisearch/Scout (FR4, Backend M5). MySQL is not touched.

- **Method / Endpoint:** `GET /api/v1/search`
- **Auth / Authz:** none · index contains only published articles (self-healed on publish/unpublish)
- **Filtering:** optional `category` (slug) to scope results
- **Sorting:** relevance (Meilisearch default); `sort=-published_at` optional for recency
- **Pagination:** `page`, `per_page` (≤50)
- **Query params & Validation** (Form Request):
  | Param | Rules |
  |-------|-------|
  | `q` | **required**, string, 1–120 chars |
  | `category` | optional, string, `exists:categories,slug` |
  | `per_page` | optional, integer, 1–50 |
  | `page` | optional, integer, ≥1 |
- **Response:** `200` paginated **ArticleCard** collection; empty `data` for no hits (still `200`)
- **Status codes:** `200`, `422` (missing/too-long `q`), `429`
```json
{
  "data": [ { "id": 101, "title": "...", "slug": "...", "excerpt": "...", "published_at": "..." } ],
  "meta": { "current_page": 1, "last_page": 3, "per_page": 20, "total": 47, "query": "កម្ពុជា" }
}
```

---

### 8. `GET /api/v1/ad-slots`
Active ad placements + creative snippets for the frontend to render (FR14, Backend M6).

- **Method / Endpoint:** `GET /api/v1/ad-slots`
- **Auth / Authz:** none · **only `is_active = true`** slots are returned
- **Request / Validation:** optional `keys` filter (comma-separated `slot_key`s) — string
- **Pagination:** none (few rows)
- **Sorting:** by `slot_key` (server-fixed)
- **Response:** `200` collection of **AdSlot** resources
- **Status codes:** `200`, `429`
```json
{
  "data": [
    { "slot_key": "home_top", "name": "Homepage Top", "snippet": "<div id=\"ad-home-top\">...</div>" },
    { "slot_key": "in_article", "name": "In-Article", "snippet": "<div id=\"ad-in-article\">...</div>" }
  ]
}
```

---

### 9. `POST /api/v1/articles/{id}/view`
Analytics beacon — increments a Redis counter that flushes to `articles.view_count` (FR13,
Backend M7). Anonymous and fire-and-forget so it survives CDN/ISR caching and never touches the hot
read query synchronously.

- **Method / Endpoint:** `POST /api/v1/articles/{id}/view`
- **Auth / Authz:** none (public beacon) · tighter rate limit than reads
- **Request:** `id` path param (integer). Body: none (keep it a cheap ping).
- **Validation:** `id` must resolve to a **published** article, else `404` (don't count ghosts)
- **Pagination / Filtering / Sorting:** n/a
- **Response:** `202 Accepted`, empty body (increment is async → Redis, not written inline)
- **Status codes:** `202`, `404`, `429`

*Uses `{id}` not `{slug}` deliberately — the beacon fires from an already-rendered page that knows
the id; skipping slug resolution keeps the write path minimal. (Open question in Backend M7:
beacon vs CDN-log ingestion; beacon is the MVP choice.)*

---

## Endpoint summary

| # | Method | Endpoint | Auth | Paginated | Purpose |
|---|--------|----------|------|-----------|---------|
| 1 | GET | `/health` | — | — | liveness |
| 2 | GET | `/articles` | — | ✅ | list published (filter/sort) |
| 3 | GET | `/articles/{slug}` | — | — | single article |
| 4 | GET | `/categories` | — | — | category tree |
| 5 | GET | `/categories/{slug}` | — | ✅ | category + its articles |
| 6 | GET | `/tags/{slug}` | — | ✅ | tag + its articles |
| 7 | GET | `/search` | — | ✅ | Khmer search |
| 8 | GET | `/ad-slots` | — | — | active ad slots |
| 9 | POST | `/articles/{id}/view` | — | — | view beacon (202) |

---

## Deferred — authenticated write API

Not built for MVP (editorial writes go through Filament). Designed here so the Sanctum token model
and Policy authz are settled when a second consumer (mobile app / partner) earns it (FR15).

- **Auth:** `Authorization: Bearer <sanctum-token>`; missing/expired → `401`.
- **Authz:** `ArticlePolicy` on `users.role` — author edits own drafts; editor publishes; admin
  manages all (FR11). Violation → `403`.
- **Sketch (not final):**
  | Method | Endpoint | Authz | Notes |
  |--------|----------|-------|-------|
  | POST | `/articles` | author+ | create draft; `body_source` sanitized → `body` on save (NFR7) |
  | PUT/PATCH | `/articles/{id}` | owner-author / editor | update; workflow transition guarded by Policy |
  | POST | `/articles/{id}/publish` | editor+ | draft/review → published (or scheduled if future `published_at`) |
  | DELETE | `/articles/{id}` | editor+ | soft delete |
  | POST | `/media` | author+ | upload → queued variant job (M3) |
  | CRUD | `/categories`, `/tags`, `/ad-slots` | editor+/admin | taxonomy + ad management |
- **Validation:** Form Requests mirroring the Filament forms (title/slug required, `category_id`
  `exists`, status enum, `published_at` date, etc.); failure → `422`.

**Earn when:** a non-Filament client needs to write (mobile app, partner integration, headless
editing). Until then, tokens are issued but no write route consumes them.
