# news.sabay.com.kh — research & planning

A **Khmer-language online news portal** for Cambodian readers — mobile-first, SEO-driven, built to
serve millions of page views cheaply.

> **Status: pre-scaffold.** This repo holds only planning documents — no application code yet.
> Neither app is scaffolded (no `frontend/`, `backend/`, `package.json`, `composer.json`, or build
> tooling). Build/run/test instructions land here once the apps exist.

## Architecture (decided)

Decoupled: a **Next.js 16** public frontend (SSR/ISR — never client-only, SEO depends on it)
consuming a **headless Laravel 12 / PHP 8.4** REST API.

- **Admin:** Filament · **DB:** MySQL · **Search:** Meilisearch (Scout)
- **Cache + queue:** Redis (Horizon) · **Media:** S3 · all behind a **CDN**

See [Phase-3-Architecture/Architecture.md](Phase-3-Architecture/Architecture.md) for the full design.

## Guiding decisions

- **Article-first** — most traffic enters on article pages from Facebook/Telegram, not the homepage.
- **SEO + performance are one lever** — server-rendered HTML, `NewsArticle` structured data, Google
  News sitemap, Core Web Vitals budgets, CDN caching. Non-negotiable, not retrofitted.
- **Khmer is first-class** — readable Khmer slugs, correct Unicode/font rendering (Noto Sans Khmer),
  Facebook-sized OG images with no tofu.
- **Token-first design** — semantic tokens, light-first theme, full component-state set; the live
  news.sabay.com.kh is a **benchmark, not a clone target**.
- **Earn patterns, scale on measured need** — start from Laravel defaults and the CDN + ISR + Redis
  baseline; add layers only when a bottleneck is measured. See
  [Phase-0-Project-Rules/AI_RULES.md](Phase-0-Project-Rules/AI_RULES.md).
- **MVP excludes** user accounts, comments, newsletters, push, native apps, and paywall.

## Planning docs

| Phase | Doc | Owns |
|-------|-----|------|
| 0 | [AI_RULES.md](Phase-0-Project-Rules/AI_RULES.md) | Binding stack/architecture/safety rules |
| 1 | [Planning.md](Phase-1-Planning/Planning.md) | PRD — vision, personas, FR/NFR, MVP scope, risks |
| 2 | [Research.md](Phase-2-Research/Research.md) | Benchmarking of modern news portals |
| 3 | [Architecture.md](Phase-3-Architecture/Architecture.md) | System design, caching, deployment, scaling |
| 4 | [Database.md](Phase-4-Database-Design/Database.md) | Schema |
| 5 | [Backend.md](Phase-5-Backend-Development-Plan/Backend.md) | Laravel backend plan |
| 6 | [API-Design.md](Phase-6-API-Design/API-Design.md) | REST API |
| 7 | [Frontend.md](Phase-7-Frontend/Frontend.md) | Next.js architecture + design-token source of truth |
| 8 | [Admin-CMS.md](Phase-8-Admin-CMS/Admin-CMS.md) | Filament admin |
| 9 | [UI-UX.md](Phase-9-UI-UX/UI-UX.md) | Per-page UX, component states, WCAG 2.2 AA criteria |
| 10 | [SEO.md](Phase-10-SEO/SEO.md) | SEO strategy, CWV budgets, structured data |

[SDLC.md](SDLC.md) is the end-to-end build-prompt sequence. Its diagram and section headers use
different phase numbers — trust the `Phase-*` folder names as canonical.
