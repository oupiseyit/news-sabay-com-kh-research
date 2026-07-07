# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this project is

A **Khmer-language online news portal** for Cambodian readers — mobile-first, SEO-driven, built
to serve millions of page views cheaply.

**Decided architecture** (see [Phase-3-Architecture/Architecture.md](Phase-3-Architecture/Architecture.md)):
decoupled — **Next.js 16** public frontend (SSR/ISR, **never client-only** — SEO depends on it)
consuming a **headless Laravel 12 / PHP 8.4** REST API. **Filament** admin, **MySQL**,
**Meilisearch** (Scout), **Redis** (cache + queue via Horizon), **S3** media, all behind a CDN.

## Status

**Pre-scaffold.** No application code exists yet — the repo currently holds only planning
documents, organized into `Phase-*` folders. Neither app is scaffolded: no `frontend/` (Next.js),
no `backend/` (Laravel), no `composer.json`, `package.json`, `artisan`, tests, or build tooling.
Build/lint/test commands will be added to this file once the apps are scaffolded. Do not invent
commands until then.

## Binding rules — read before writing any code

@Phase-0-Project-Rules/AI_RULES.md

This is the source of truth for stack, architecture stance, DB, testing, and safety. Two rules
that shape most decisions:
- **Earn patterns, don't apply them.** Start with Laravel defaults (Eloquent in services/thin
  controllers). No Repository/DTO/interface until a real test seam or second consumer demands it.
- **Scale on measured need.** The decided baseline (CDN + Next.js ISR + Redis cache/queue) is the
  justified starting point for a read-heavy news site — not premature. Do NOT go further (MySQL
  read replicas, sharding, multi-region, microservices) until a bottleneck is measured.

## Project context (planning docs)

The repo is a chain of `Phase-*` docs, one deliverable each. For any change, read the phase that
owns the concern before the adjacent ones:

- **[Phase-0-Project-Rules/AI_RULES.md](Phase-0-Project-Rules/AI_RULES.md)** — binding rules (above).
- **[Phase-1-Planning/Planning.md](Phase-1-Planning/Planning.md)** — PRD: vision, personas, FR/NFR, MVP scope, risks.
- **[Phase-2-Research/Research.md](Phase-2-Research/Research.md)** — benchmarking of modern news portals; features, business model, SEO, mobile UX, ads.
- **[Phase-3-Architecture/Architecture.md](Phase-3-Architecture/Architecture.md)** — decided system design: diagram, folders, API flow, auth, caching, deployment, scaling.
- **[Phase-4-Database-Design/Database.md](Phase-4-Database-Design/Database.md)** — schema.
- **[Phase-5-Backend-Development-Plan/Backend.md](Phase-5-Backend-Development-Plan/Backend.md)** / **[Phase-6-API-Design/API-Design.md](Phase-6-API-Design/API-Design.md)** — Laravel backend + REST API.
- **[Phase-7-Frontend/Frontend.md](Phase-7-Frontend/Frontend.md)** — Next.js architecture **and the design-token source of truth** (§Design tokens).
- **[Phase-8-Admin-CMS/Admin-CMS.md](Phase-8-Admin-CMS/Admin-CMS.md)** — Filament admin surface.
- **[Phase-9-UI-UX/UI-UX.md](Phase-9-UI-UX/UI-UX.md)** — per-page UX, the component-state standard, and testable WCAG 2.2 AA criteria.
- **[Phase-10-SEO/SEO.md](Phase-10-SEO/SEO.md)** — SEO strategy, CWV budgets, structured data, OG images.
- **[SDLC.md](SDLC.md)** — end-to-end build prompts. ⚠️ Its top diagram (Phase 0–10) and its detailed section headers **use different phase numbers** (e.g. the folder `Phase-9-UI-UX` = SDLC "Phase 9 UI/UX"); trust the `Phase-*` folder names as canonical.
- **[Sample-webiste-prompt/](Sample-webiste-prompt/)** — a machine-extracted design system from the **live** news.sabay.com.kh. It is a **benchmark, not a target to clone** — its raw values (spacing, dark-only theme, Battambang) are deliberately *not* adopted (see design decisions below).

Key decisions from those docs, so they aren't re-litigated:
- **Design article-first** — most traffic enters on article pages via Facebook/Telegram, not the
  homepage.
- **SEO + performance are one lever** — server-rendered HTML, `NewsArticle` structured data,
  Google News sitemap, Core Web Vitals, CDN caching. Non-negotiable, not retrofitted.
- **Khmer-specific concerns** are first-class: readable Khmer slugs, Unicode/font rendering,
  Facebook-sized OG images.
- **Monetize** with display ads + sponsored content, with strict ad-density/speed guardrails.
- **MVP excludes** user accounts, comments, newsletters, push, native apps, and paywall.
- **Design system is token-first.** Styling uses semantic tokens (`tailwind.config.ts`), never raw
  hex or one-off spacing. Committed choices that diverge from the benchmark on purpose: **Noto Sans
  Khmer** (not Battambang), **light-first theme** (dark is earned later, not MVP). Every interactive
  component defines the full state set (default/hover/focus-visible/active/disabled/loading/error).
- **Brand identity is still open** (name, logo, tagline, voice) — not inherited from the live Sabay
  site (PRD NFR9).
