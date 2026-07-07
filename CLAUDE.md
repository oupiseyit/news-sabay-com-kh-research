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

- **PRD:** [Phase-1-Planning/Planning.md](Phase-1-Planning/Planning.md) — vision, goals,
  personas, functional/non-functional requirements, MVP scope, timeline, risks.
- **Research:** [Phase-2-Research/Research.md](Phase-2-Research/Research.md) — BA report
  benchmarking modern news portals; features, business model, SEO, mobile UX, perf, ads.
- **Architecture:** [Phase-3-Architecture/Architecture.md](Phase-3-Architecture/Architecture.md) —
  decided system design: diagram, folder structure, API flow, auth, caching, deployment, scaling.

Key decisions from those docs, so they aren't re-litigated:
- **Design article-first** — most traffic enters on article pages via Facebook/Telegram, not the
  homepage.
- **SEO + performance are one lever** — server-rendered HTML, `NewsArticle` structured data,
  Google News sitemap, Core Web Vitals, CDN caching. Non-negotiable, not retrofitted.
- **Khmer-specific concerns** are first-class: readable Khmer slugs, Unicode/font rendering,
  Facebook-sized OG images.
- **Monetize** with display ads + sponsored content, with strict ad-density/speed guardrails.
- **MVP excludes** user accounts, comments, newsletters, push, native apps, and paywall.
