# Research Report — Modern Online News Websites

**Author:** Senior Business Analyst
**Purpose:** Inform the Khmer news portal build (see Phase 1 PRD). Benchmarks large modern news
portals and extracts what applies to a mobile-first, high-traffic Cambodian audience.
**Scope:** Research only — no code.

---

## 1. Common Features

Baseline expected across modern news portals:

- **Homepage as a curated grid** — featured/lead story, breaking strip, latest, and per-category
  blocks; editor-controlled, not purely chronological.
- **Article page** — headline, byline, publish/updated timestamps, rich body (text, images,
  video, social embeds), related/recommended articles, prominent share buttons.
- **Sectioning** — categories (politics, business, sport, entertainment, tech…) and tags, each
  with its own listing page.
- **Breaking-news treatment** — banner, ticker, or pinned lead; often push/notification-driven.
- **Search** and increasingly **personalized/"for you" feeds** on the larger players.
- **Multimedia** — galleries, embedded video, live blogs for major events.
- **Engagement** — comments/reactions, save-for-later, newsletters (secondary tier).
- **Admin/CMS** — workflow-based editorial system, media library, scheduling, role management.

*Applicability:* The primary tier (homepage grid, article page, sections, breaking, search,
share) is core for the Khmer site. Comments/personalization are correctly deferred to
post-MVP in the PRD.

## 2. User Flows

- **Social-referral flow (dominant for this market):** external link (Facebook/Telegram) →
  article page → related articles → possibly homepage. Most sessions *enter on an article*,
  not the homepage. Implication: every article page must stand alone — strong related-content,
  clear category context, fast load.
- **Homepage-browse flow:** homepage → category or lead story → article → related → back.
- **Search/intent flow:** search or Google → results/article. Depends on SEO + on-site search.
- **Breaking-news flow:** notification/banner → live article (frequently updated) → share.
- **Editorial flow:** create draft → add media → review/approve → schedule or publish → curate
  onto homepage → monitor performance.

*Applicability:* Because Cambodian traffic arrives heavily from social, the **article-first**
entry flow is the design priority — matches PRD FR2 (related articles, share) and personas
Sopheak/Dara.

## 3. Business Model

How modern news portals monetize:

- **Display advertising** — the primary revenue for high-traffic, free-to-read portals.
  Banner/leaderboard, in-article, sidebar; increasingly programmatic (ad networks / Google Ad
  Manager / AdSense).
- **Sponsored / native content** — paid articles marked as sponsored; higher CPM than display.
- **Affiliate & partnerships** — links, co-branded content.
- **Subscriptions / paywalls** — used by premium/Western outlets; less viable for a mass-market
  free Khmer audience initially.
- **Events, classifieds, and adjacent services** — some regional portals diversify here.

*Applicability:* For a Cambodian mass-market portal, **display ads + sponsored content** is the
realistic model (PRD FR14). Revenue scales with page views → reinforces the traffic/SEO goals.
Paywall is correctly a future feature.

## 4. SEO Strategy

What modern portals do to win search + Discover:

- **Server-rendered, crawlable HTML** — content present without JS execution.
- **Structured data** — `NewsArticle` schema, breadcrumbs, author/publisher markup → rich
  results and Google News eligibility.
- **Sitemaps** — standard XML + a dedicated **Google News sitemap** (fresh, recent articles).
- **Clean, descriptive URLs** with keywords/slugs; stable canonicals to avoid duplication.
- **Freshness & velocity** — frequent publishing and fast indexing matter for news ranking.
- **Core Web Vitals** — speed is a ranking and Discover factor.
- **Open Graph / Twitter cards** — control how links render when shared socially (critical for
  Facebook/Telegram referral).
- **Google Discover optimization** — high-quality large images, compelling titles, E-E-A-T
  signals.

*Applicability:* This is a make-or-break area for the project (PRD G3/NFR4). Note the
Khmer-language specifics: **Khmer-readable slugs** and correct Unicode handling, plus OG images
sized for Facebook previews.

## 5. Mobile UX

- **Mobile-first layout** — single-column, thumb-reachable navigation, large tap targets.
- **Fast perceived load** — above-the-fold content first, skeletons, lazy-loaded images/embeds.
- **Readability** — comfortable font size/line-height; for Khmer, correct script rendering and
  a tested web-font strategy (Khmer glyphs are complex; fallback fonts matter).
- **Lightweight pages** — minimize heavy scripts; defer non-critical (ads, analytics, embeds).
- **Sticky/minimal chrome** — compact header, easy category access, prominent share.
- **Offline/low-data resilience** — matters on patchy 3G/4G (persona Dara).

*Applicability:* Directly supports PRD NFR2/NFR3 and personas. Khmer typography testing on real
mid-range Android devices should happen early (flagged as a PRD risk).

## 6. Performance Techniques

Standard toolkit for high-traffic portals:

- **CDN + edge caching** of full pages for anonymous readers — origin barely touched under load.
- **Full-page / fragment caching** on the server for read-heavy pages.
- **Image optimization** — responsive sizes, WebP/AVIF, lazy loading, dimension attributes to
  avoid layout shift.
- **Asset optimization** — minified/bundled CSS/JS, critical CSS inlined, deferred non-critical
  JS, HTTP/2-3.
- **Database read scaling** — indexing, query optimization, read replicas *when measured need
  arises*.
- **Async work** — queues for non-critical tasks (image processing, notifications) — added when
  justified.

*Applicability:* Aligns with PRD NFR1/NFR5 and the Phase 0 rule to **add caching/queues on
measured need**, starting with CDN + page cache rather than premature infra. This is how the
site meets the "millions of page views, low cost" objective.

## 7. Content Workflow

- **Role-based editorial** — Author (writes/drafts), Editor (reviews/publishes/curates), Admin
  (roles, structure). Enforced by permissions.
- **State machine** — draft → in review → approved → scheduled → published (→ updated/archived).
- **Rich editor + media library** — WYSIWYG, image upload with auto-resize/compression, embeds,
  live preview.
- **Scheduling** — publish at set times; important for planned coverage.
- **Curation** — manual homepage/section arrangement, pinning breaking stories.
- **Speed of publishing** — for news, time-to-publish is a competitive edge; the CMS must be
  fast for non-technical editors.

*Applicability:* Matches PRD FR7–FR13 and personas Channary/Vichea. The efficiency goal (publish
in <5 min, no dev) is the key usability bar; usability-test with a real editor (PRD risk).

## 8. Advertisement Strategy

- **Standard placements** — leaderboard/header, in-article (between paragraphs), sidebar, and
  sometimes sticky/anchor units on mobile.
- **Programmatic + direct** — ad networks/exchanges for fill, direct deals for premium
  advertisers; sponsored articles as high-value inventory.
- **Managed inventory** — ad slots configurable by marketing without code changes.
- **Performance guardrails** — lazy-load ads, cap ad density, reserve space to avoid layout
  shift; balance revenue against speed/UX.
- **Measurement** — impressions, viewability, CTR; tie to traffic analytics.

*Applicability:* Supports PRD FR14. Key tension for this project: **ads vs. speed/data cost**.
Cambodian readers on mobile data are sensitive to heavy, intrusive ads — lazy-loading and
density limits protect the core speed/UX objectives (PRD risk noted).

---

## Key Takeaways for the Project

1. **Design article-first** — most traffic enters on articles via social, not the homepage.
2. **SEO + performance are the same lever** — server-rendered HTML, structured data, CWV, CDN
   caching drive both ranking and speed, and both drive the traffic/revenue objectives.
3. **Khmer-language specifics are differentiators and risks** — slugs, Unicode rendering, fonts,
   and Facebook-sized OG images need deliberate handling; generic portal playbooks don't cover them.
4. **Monetize with display + sponsored content**, but guard speed — ad density is a direct
   trade-off against the mobile/data-cost persona.
5. **Editorial speed is a product feature** — a fast, simple CMS for non-technical editors is
   central, not an afterthought.
