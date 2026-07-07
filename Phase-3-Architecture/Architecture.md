# System Architecture — Khmer Online News Website

**Author:** Solution Architect
**Status:** Draft v1
**Scope:** Architecture only — no code yet.

## Stack

| Layer | Technology |
|-------|-----------|
| Frontend (public site) | Next.js 16 (App Router, SSR/ISR) |
| Backend API | Laravel 12 (headless REST) |
| Admin / CMS | Filament (on Laravel) |
| Database | MySQL |
| Search | Meilisearch (via Laravel Scout) |
| Cache | Redis |
| Queue | Redis (Laravel Horizon) |
| Object storage | S3 |
| Edge | CDN in front of both frontend and media |

## Alignment note (read first)

This is a **decoupled** architecture (separate Next.js frontend + headless Laravel API + Filament
admin), which is heavier than the Laravel + Blade monolith implied by Phase 0 / PRD NFR4. Two
constraints keep it honest:

1. **SEO is non-negotiable (PRD G3/NFR4).** Article and listing pages MUST be server-rendered via
   Next.js **SSR or ISR** — never client-only. If pages render client-side, Google News / Discover
   ranking breaks and a core objective is lost. This is the single most important rule for the
   frontend.
2. **Earn complexity (Phase 0).** The decoupling buys a clean read API (PRD FR15, future mobile
   app) and Filament's fast admin, at the cost of two deployables and cache-invalidation glue.
   That trade is acceptable *because* a news site is read-dominated and cacheable — but do not add
   further moving parts (extra services, microservices, GraphQL) without a measured need.

---

## 1. Architecture Diagram

```
                                  ┌──────────────────────────────┐
                    Readers ─────▶│            CDN                │
             (mobile, social)     │  full-page cache · media · TLS │
                                  └───────────┬──────────────────┘
                                              │ cache miss / dynamic
                                              ▼
                                  ┌──────────────────────────────┐
                                  │      Next.js 16 (SSR/ISR)     │   public site
                                  │  App Router · ISR per article │
                                  └───────────┬──────────────────┘
                                              │ REST (server-side fetch)
                                              ▼
        Editors ──▶ Filament ────▶┌──────────────────────────────┐
        (admin)   (Laravel UI)    │      Laravel 12 REST API      │◀── read API (FR15)
                                  │  Controllers · Resources      │    future mobile/partners
                                  └───┬─────────┬────────┬────────┘
                                      │         │        │
                        ┌─────────────┘   ┌─────┘        └─────────────┐
                        ▼                 ▼                            ▼
                  ┌──────────┐      ┌──────────┐   publish events ┌──────────┐
                  │  MySQL   │      │  Redis   │◀───────────────▶ │Meilisearch│
                  │ primary  │      │ cache +  │   index on save   │  search   │
                  │ (+replica│      │  queue   │                   └──────────┘
                  │  on need)│      └────┬─────┘
                  └──────────┘           │ Horizon workers
                                         ▼
                             ┌────────────────────────┐
                             │ Queue jobs:             │        ┌─────────┐
                             │ • image variants ──────────────▶ │   S3    │
                             │ • search indexing       │        │ media   │
                             │ • sitemap regen + ping  │        └─────────┘
                             │ • cache/ISR invalidation│
                             └────────────────────────┘
```

## 2. Folder Structure

Monorepo, orchestrated by Docker Compose. Each service is a folder with its own Dockerfile; one
root `docker-compose.yml` wires them together for local dev (and mirrors the prod topology).

```
repo/
├── docker-compose.yml        # frontend, backend, nginx, mysql, redis, meilisearch, worker
├── .env                      # compose env (ports, DB creds, keys) — gitignored
│
├── frontend/                 # Next.js 16  (Node service)
│   ├── Dockerfile
│   ├── app/                  # App Router
│   │   ├── (site)/           # public routes: home, article, category, search
│   │   ├── article/[slug]/   # ISR page — the primary landing surface
│   │   └── api/revalidate/   # webhook target for on-publish revalidation
│   ├── components/
│   ├── lib/                  # API client, SEO/structured-data helpers, i18n (Khmer)
│   └── public/               # fonts (Noto Sans Khmer), static assets
│
├── backend/                  # Laravel 12 API + Filament admin  (PHP-FPM service)
│   ├── Dockerfile
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/   # thin controllers (Phase 0 rule)
│   │   │   ├── Requests/          # Form Request validation
│   │   │   └── Resources/         # API response shaping
│   │   ├── Models/                # Eloquent (Article, Category, Tag, User…)
│   │   ├── Policies/              # authz
│   │   ├── Filament/              # admin panel: Resources, Pages, Widgets
│   │   └── Jobs/                  # image variants, indexing, sitemap, invalidation
│   ├── routes/api.php
│   └── tests/Feature/             # feature test per endpoint (Phase 0 rule)
│
├── nginx/                    # reverse proxy in front of PHP-FPM (backend)
│   └── default.conf
│
└── mysql/                    # DB service config
    ├── init/                 # *.sql run on first boot (schema/seed bootstrap)
    └── my.cnf                # tuning (charset utf8mb4 for Khmer, etc.)
```

Docker Compose services: **frontend** (Next.js), **backend** (PHP-FPM) + **nginx**,
**mysql**, **redis** (cache + queue), **meilisearch**, and a **worker** (Horizon) running from the
same `backend` image with a different command. S3 is external (or MinIO as a compose service
for local dev).

*No Repository/Service layer scaffolded up front — add only where a real seam appears (Phase 0).
the `backend` service is the Laravel API + Filament admin in one folder, not two.*

## 3. API Flow

**Public read (the hot path):**
1. Reader opens an article link (usually from Facebook/Telegram).
2. CDN serves a cached full page if warm → returns in ~tens of ms. Done.
3. On miss, request hits Next.js. If the ISR page is still fresh, Next serves its cached render.
4. On stale/first render, Next.js server-fetches `GET /api/articles/{slug}` from Laravel.
5. Laravel serves from Redis cache if present, else queries MySQL, shapes via an API Resource,
   caches, and returns JSON.
6. Next.js renders HTML (with `NewsArticle` structured data + OG tags), CDN caches it.

**Publish (write + invalidation):**
1. Editor publishes in Filament → Laravel persists to MySQL.
2. Laravel dispatches queue jobs (Redis/Horizon): index in Meilisearch, generate image variants
   to S3, regenerate sitemaps + ping search engines (IndexNow), and **invalidate caches** —
   flush relevant Redis tags and call the Next.js `/api/revalidate` webhook so ISR pages rebuild.
3. CDN entries for the changed URLs are purged.

**Search:** Next.js `GET /api/search?q=` → Laravel Scout → Meilisearch → Resource-shaped results.

## 4. Authentication

- **Public site:** unauthenticated. All read endpoints are anonymous and cacheable (no per-user
  data in MVP), which is what makes CDN full-page caching possible.
- **Admin (Filament):** session-based auth (Laravel's guard) with roles Admin/Editor/Author
  enforced by Policies (PRD FR11). Admin lives on the Laravel domain, behind login + rate limiting.
- **Write / privileged API:** Laravel Sanctum tokens for any server-to-server or future
  authenticated client. Not needed for the anonymous read path.
- **Future authenticated readers** (accounts/comments): add Sanctum-based auth then; keep it off
  the cached read path so caching stays intact.

## 5. Caching

Layered, cheapest first:

| Layer | Caches | Invalidation |
|-------|--------|--------------|
| CDN | Full HTML pages + media | Purge changed URLs on publish |
| Next.js ISR | Rendered pages, per-route revalidate window | On-publish webhook (`/api/revalidate`) + time-based fallback |
| Redis (Laravel) | API responses, query results, tagged by entity | Flush tags on model save (publish/update/delete) |
| HTTP headers | `Cache-Control`, `ETag` on API responses | Standard revalidation |

Rule: the anonymous read path should almost never touch MySQL under normal load. Redis + queues
are justified here by measured read volume — consistent with Phase 0 (this is the "measured need").

## 6. Deployment

- **CDN** (e.g. Cloudflare) in front of everything; TLS termination; media served from S3 via CDN.
- **Frontend:** Next.js 16 as a Node service (containerized), horizontally scalable, stateless.
- **Backend:** Laravel via PHP-FPM + Nginx (containerized) behind a load balancer; stateless app
  nodes. Filament served from the same app.
- **Workers:** separate container(s) running Horizon for the Redis queue.
- **MySQL:** managed instance; single primary to start, read replica added on measured need.
- **Redis:** managed instance (cache + queue; separate logical DBs).
- **Meilisearch:** dedicated instance/container with persistent storage.
- **S3:** media bucket + CDN origin.
- **CI/CD:** build/test both apps, run Laravel feature tests + frontend build, deploy on green;
  run DB migrations as a release step.

## 7. Scaling Strategy

Read-dominated, so scale the cache tier before the origin (Phase 0: add on measured need):

1. **CDN + ISR absorb the bulk of traffic** — a viral Facebook/Telegram spike (PRD G5, 10×) hits
   mostly cached pages; origin sees little.
2. **Horizontal app scaling** — add stateless Next.js and Laravel nodes behind LBs as needed.
3. **MySQL** — vertical first, then read replicas for read-heavy queries once measured; the
   cached read path limits DB pressure.
4. **Queue workers** — scale Horizon workers independently for publish bursts (indexing, images).
5. **Meilisearch / Redis** — scale instances as index size / hit volume grows.
6. **Do NOT** pre-build sharding, multi-region, or microservices — none are justified yet.

## 8. Monitoring

- **Uptime & alerting:** external uptime checks on site + API; alert on error-rate / latency SLO
  breaches (PRD NFR6, 99.9%).
- **Backend APM & errors:** Laravel Telescope (non-prod), Horizon dashboard (queue health),
  Sentry (or equivalent) for exceptions.
- **Frontend:** Real-User Monitoring for Core Web Vitals (LCP/CLS/INP) on real Cambodian devices
  — directly tracks PRD G1; Sentry for client errors.
- **Infra metrics:** MySQL (slow queries, connections, replica lag), Redis (hit ratio, memory),
  Meilisearch (latency, index size), CDN cache-hit ratio (a key cost/perf KPI).
- **Business/editorial:** per-article views and top content (PRD FR13).
- **Logs:** centralized, structured, searchable.

---

## Decided

- **Decoupled Next.js + Laravel stack** — chosen and committed (rationale in the Alignment note
  above: SEO-grade SSR/ISR + Filament admin + a clean read API for the future mobile app, FR15).
  A Laravel + Blade monolith was considered as the lighter alternative and rejected; if the team
  later proves too small to operate two deployables, collapsing to a monolith is the fallback.
- **Monorepo** — one repo, Docker Compose orchestration (see §2): shared API-contract types,
  unified CI, one PR spans both apps.

## Open Decisions

- **CDN/hosting vendor** — pick one that has good latency to Cambodia/SEA edge.
- **ISR revalidate windows per route** — tune article vs homepage vs category (breaking news needs
  near-instant revalidation).
