# Product Requirement Document — Khmer Online News Website

**Author:** Senior Product Manager
**Status:** Draft v2 — reconciled with Phase-2 research
**Stack (decided — see [Architecture](../Phase-3-Architecture/Architecture.md)):** Laravel 12 / PHP 8.4 headless REST API · Filament admin · Next.js 16 SSR/ISR frontend · mobile-first web

---

## 1. Vision

Build the fastest, most trusted Khmer-language news portal for Cambodian readers — a
mobile-first destination that loads instantly on low-end phones and slow networks, ranks
strongly in Google and Google Discover, and lets a small editorial team publish and manage
high volumes of content without engineering help. The product must stay fast and cheap to
operate while scaling to millions of page views.

## 2. Goals

| # | Goal | Success metric |
|---|------|----------------|
| G1 | **Speed** on real Cambodian devices/networks | LCP < 2.5s on mid-range Android over 4G; TTFB < 200ms (cached) |
| G2 | **Mobile-first** experience | ≥ 80% of sessions mobile; mobile bounce rate < 45% |
| G3 | **SEO / discoverability** | Indexed in Google News; NewsArticle rich results; appears in Google Discover |
| G4 | **Editorial efficiency** | Non-technical editor can publish an article (text + images + tags) in < 5 min, no dev involvement |
| G5 | **Scale** | Serve 1M+ page views/day; survive Facebook/Telegram viral spikes (10× baseline) without downtime |
| G6 | **Sustainable ops** | Infra cost per 1M page views kept low via caching/CDN, not raw server scaling |

## 3. User Personas

- **Sopheak — Mobile Reader (primary).** 24, Phnom Penh, reads on a mid-range Android over
  mobile data. Arrives mostly from Facebook and Telegram links. Wants headlines fast, hates
  slow pages and intrusive ads. Reads Khmer script; expects clean Khmer typography.
- **Dara — Commuter Skimmer.** 35, provincial, patchy 3G/4G. Skims breaking news and sports.
  Data-conscious — heavy pages cost him money.
- **Channary — Editor / Content Manager.** Non-technical. Publishes 20–40 articles/day,
  schedules posts, curates the homepage, uploads images. Needs a simple CMS, not a developer.
- **Vichea — Editor-in-Chief / Admin.** Manages editorial workflow, user roles, categories,
  and featured/breaking placement. Cares about approval flow and audit trail.
- **Advertiser / Marketing (secondary).** Wants ad placements, sponsored articles, and traffic
  analytics.

## 4. Functional Requirements

**Reading (public)** — *the article page is the primary landing surface: most traffic enters
here from Facebook/Telegram, not the homepage (see Research §2). Every article page must stand
alone — strong related content, clear category context, correct social preview, fast load.*
- FR1 Article page (primary): title, byline, publish time, body (rich text + embedded
  images/video/social), related articles, share buttons (Facebook, Telegram, copy link). Must
  render a correct Khmer title + image in Facebook/Telegram link previews.
- FR2 Homepage with featured, breaking, latest, and per-category sections; editor-curated.
- FR3 Category & tag listing pages with pagination/infinite scroll.
- FR4 Search across articles (Khmer-aware).
- FR5 Breaking-news banner / ticker.
- FR6 SEO surfaces: XML sitemaps (incl. Google News sitemap), RSS feed, `NewsArticle`
  structured data, Open Graph / Twitter cards, canonical URLs, human-readable Khmer slugs.
- FR6a SEO freshness: sitemaps (incl. Google News sitemap) regenerate on publish, and the site
  supports fast indexing (e.g. IndexNow / sitemap ping) so new articles are indexed quickly —
  freshness and velocity are ranking factors for news.

**Content management (admin)**
- FR7 Article CRUD with draft → review → scheduled → published workflow.
- FR8 WYSIWYG editor with image upload, media embeds, and preview.
- FR9 Categories, tags, and homepage curation (drag-to-feature / pin breaking).
- FR10 Media library with automatic image resizing/compression (WebP/AVIF).
- FR11 Role-based access (Admin, Editor, Author) via Laravel Policies.
- FR12 Scheduled publishing.
- FR13 Basic editorial analytics (views per article, top content).

**Platform**
- FR14 Ad slot management (homepage, in-article, sidebar) + sponsored-article flag.
- FR15 Public read API (RESTful, Laravel Resources) to allow future mobile app / partners.

## 5. Non-Functional Requirements

- NFR1 **Performance:** full-page HTTP caching for anonymous readers (CDN + edge); cached TTFB
  < 200ms; images lazy-loaded and served as WebP/AVIF via CDN.
- NFR2 **Mobile-first & low-bandwidth:** responsive, lightweight pages; article page weight
  budget target < 500KB excluding lazy media.
- NFR3 **Khmer localization:** correct Khmer Unicode rendering, web-font strategy (e.g. Noto
  Sans Khmer) with fallback; Khmer-aware search and slugs.
- NFR4 **SEO:** server-rendered HTML (no JS-only content), valid structured data, fast Core Web
  Vitals, clean URL structure.
- NFR5 **Scalability:** stateless app servers behind a load balancer; reads served from cache/CDN
  so origin scales horizontally. *(Per Phase 0 rules: add caching/queues only where a measured
  need exists — start with CDN + page cache, not premature infra.)*
- NFR6 **Availability:** target 99.9% uptime; graceful degradation of ads/embeds.
- NFR7 **Security:** HTTPS everywhere, role-based authz (Policies), input validation (Form
  Requests), protection against XSS in rich content, rate-limited admin/login.
- NFR8 **Maintainability:** follows Phase 0 architecture rules (thin controllers, Resources,
  earn abstractions).
- NFR9 **Brand & design system:** product brand identity (name, logo, tagline, editorial voice) is
  an **open decision** owned as a brand task — not inherited from the benchmarked live site. Visual
  design is governed by the semantic design tokens and testable WCAG 2.2 AA criteria in
  [Phase 7 Frontend](../Phase-7-Frontend/Frontend.md) / [Phase 9 UI/UX](../Phase-9-UI-UX/UI-UX.md).

## 6. User Stories

- As a **reader from Facebook**, I want the shared link to show a correct Khmer title + image
  preview so I trust and tap it, and the article to load fast when I land on it.
- As a **mobile reader**, I want the homepage to load in under 3 seconds on 4G so I don't leave.
- As a **data-conscious reader**, I want images to load only as I scroll so I don't waste data.
- As a **reader**, I want related articles at the end so I keep reading.
- As an **editor**, I want to publish an article with images and tags in a few minutes without a
  developer.
- As an **editor**, I want to schedule articles for a future time.
- As an **editor-in-chief**, I want a draft → review → publish workflow so nothing goes live
  unchecked.
- As an **admin**, I want to assign roles so authors can't publish or delete others' work.
- As **marketing**, I want to place ads and mark sponsored posts without code changes.
- As the **business**, I want the site to survive a viral traffic spike without going down.

## 7. MVP

Ship the smallest thing that is fast, indexable, and publishable:

- Public: article page (primary surface), category pages, search, breaking banner, and a
  **simple** homepage — a basic editor-ordered list of sections. Full drag-to-feature / pin
  curation (FR9) is P4 polish, not MVP.
- SEO: sitemaps + Google News sitemap (regenerated on publish) + fast indexing, `NewsArticle`
  structured data, OG/Twitter tags, RSS, Khmer slugs, canonical URLs.
- Performance: CDN + full-page cache for anonymous users, WebP/AVIF images, lazy loading.
- Admin CMS: article CRUD, WYSIWYG + image upload/compression, categories/tags, scheduled
  publishing, basic homepage ordering, roles (Admin/Editor/Author), draft→review→publish workflow.
- Basic per-article view counts.
- Ad slots (static placements) + sponsored flag.

**Explicitly NOT in MVP:** user accounts/comments, newsletter, push notifications, native apps,
recommendation engine, paywall.

## 8. Future Features

- Reader accounts, comments/reactions, saved articles.
- Newsletter & web push notifications for breaking news.
- Native mobile app (consumes the read API from FR15).
- Personalized recommendations / "for you" feed.
- Advanced analytics dashboard; A/B testing of headlines.
- Live blogs / live coverage for major events (elections, disasters, sport).
- Multi-language (Khmer + English) editions.
- Programmatic ads / self-serve advertiser portal.
- Subscription / paywall for premium content.

## 9. Project Timeline

Indicative phases (adjust once the team/velocity is known):

| Phase | Scope | Rough duration |
|-------|-------|----------------|
| P0 | Rules, stack setup, CI, Docker Compose, Laravel API + Next.js frontend scaffold | ~1 week |
| P1 | Data model, admin auth + roles, article CRUD + WYSIWYG | ~2–3 weeks |
| P2 | Public reading: homepage, article, category, search | ~2–3 weeks |
| P3 | SEO (sitemaps, structured data, OG), Khmer typography, performance/caching + CDN | ~2 weeks |
| P4 | Ads, scheduled publishing, curation polish, editorial analytics | ~1–2 weeks |
| P5 | Load testing (viral-spike simulation), hardening, launch | ~1–2 weeks |

## 10. Risks

| Risk | Impact | Mitigation |
|------|--------|-----------|
| Traffic spikes from viral Facebook/Telegram links overwhelm origin | Downtime during peak value moments | Full-page cache + CDN so origin barely sees read traffic; load-test spike scenario in P5 |
| Khmer script rendering/fonts inconsistent across devices | Poor readability, lost trust | Test Khmer Unicode + web-font fallback early on real devices |
| SEO not achieved (not in Google News / poor CWV / slow indexing) | Low organic traffic — a core objective missed | Server-rendered HTML, structured data, sitemaps regenerated on publish + fast indexing, CWV budget from day one; not retrofitted |
| Heavy pages on slow networks | High bounce, data cost deters readers | Page-weight budget, image compression, lazy loading enforced in review |
| CMS too complex for non-technical editors | Editorial bottleneck; devs pulled into publishing | Usability-test the editor flow with a real editor before launch |
| Premature scaling infra (queues/sharding) inflates cost/complexity | Slower delivery, higher ops cost | Follow Phase 0 rule: add infra only on measured need; start CDN + cache |
| Ad-heavy layout hurts speed/UX | Slower pages, reader churn | Constrain ad slots, lazy-load ads, measure impact on CWV |
