# SEO Strategy — Khmer Online News Website

**Author:** Technical SEO Expert
**Status:** Draft v1
**Scope:** Technical SEO for the public site. This is the **strategy + acceptance bar**; the
implementing artifacts already live in [Frontend §SEO](../Phase-7-Frontend/Frontend.md) (Next.js
Metadata API, JSON-LD, sitemaps) and the publish-time pings in
[Architecture §API flow](../Phase-3-Architecture/Architecture.md). This doc says *what must be true*
and fills the two gaps not yet covered (RSS, explicit internal-linking + CWV budgets).

---

## Stance (read first)

**SEO and performance are one lever, server-side (PRD G3/NFR4).** Article and listing pages are
server-rendered HTML (SSR/ISR) — never client-only — or Google News/Discover ranking and social
unfurling break. That single rule (Architecture §Alignment) is the foundation everything below sits
on; if a page renders client-side, none of the rest matters.

**Khmer-first.** `<html lang="km">`, `inLanguage: "km"` in schema, readable **Khmer slugs** (FR6,
not transliterated garbage), Khmer-safe OG images (no tofu boxes), and Khmer date formatting.

**MVP-honest.** Most of this is already scaffolded in Frontend.md. Net-new work flagged here:
**RSS feed** (one route handler) and the **internal-linking + Core Web Vitals budgets** below.

---

## 1. Meta tags

Every route exports `generateMetadata` (`lib/seo/metadata.ts`) — no hand-written `<head>`.

- `<title>` — article title (Khmer) + site suffix; ≤ ~60 visible chars. Listings: "{Category} — {Site}".
- `<meta name="description">` — article `meta_description` (CMS SEO field, Phase 8) → excerpt
  fallback → never empty. ≤ ~160 chars.
- `<meta name="robots">` — `index,follow` for published content; `noindex` for search results,
  paginated `?page=` beyond page 1 (thin), and any draft/preview URL.
- `<html lang="km">`, `<meta charset="utf-8">`, responsive viewport (already in root layout).

## 2. Open Graph (Facebook/Telegram — the main traffic source)

Traffic enters from FB/Telegram (Architecture §Alignment), so OG is not optional.

- `og:type` `article` (pages) / `website` (home), `og:title`, `og:description`, `og:url` (canonical),
  `og:site_name`, `og:locale` `km_KH`.
- `og:image` — **dynamic Facebook-sized (1200×630) Khmer-safe image** via
  `article/[slug]/opengraph-image.tsx` (correct font, no tofu). Falls back article hero → site
  default. Declare `og:image:width/height` so the unfurl never reflows.
- `article:published_time` / `article:modified_time` / `article:author` / `article:section`.

Validate every template against Facebook Sharing Debugger before launch.

## 3. Twitter Card

`twitter:card = summary_large_image`, `twitter:title`, `twitter:description`, `twitter:image`
(reuse the OG image). Set via the Metadata API `twitter` field — no separate templating. Site handle
if/when one exists.

## 4. News Schema + JSON-LD

`components/seo/JsonLd` (`lib/seo/jsonld.ts`) emits server-side:

- **`NewsArticle`** — `headline` (≤110 chars), `datePublished` + `dateModified` (ISO),
  `author` (Person/Organization), `publisher` (Organization + logo), `image` (array, ≥1200px wide),
  `mainEntityOfPage`, `inLanguage: "km"`. This is what Google News/Discover consume.
- **`BreadcrumbList`** — on article/category/author (see §6).
- **`WebSite`** + `SearchAction` (sitelinks search box) on the homepage.
- **`Organization`** (publisher identity, logo) site-wide.

Rule: schema is generated from the **same API resource** that renders the visible page — never
hand-maintained, never claims data not on the page (Google structured-data policy).

## 5. Breadcrumb

Visible breadcrumb component **and** matching `BreadcrumbList` JSON-LD on article
(Home › Category › Title), category (Home › Category), and author pages. Improves SERP display and
internal link equity. One source builds both the UI and the schema (no drift).

## 6. Canonical

- One **canonical URL per article** (`<link rel="canonical">` via Metadata API), built from the
  readable Khmer slug — prevents duplicate-content splits.
- Paginated listings: page 1 canonical to the clean category URL; `?page=n` self-canonical +
  `noindex` (thin). No `rel=prev/next` (deprecated by Google).
- Search, tracking-param, and preview URLs never present themselves as canonical.
- Trailing-slash + www/non-www normalized to one form at the CDN (301), matching canonical.

## 7. RSS  *(net-new — not yet scaffolded)*

News aggregators, Telegram bots, and some readers still consume RSS — cheap reach.

- **Add** `app/rss/route.ts` (+ optional per-category `app/category/[slug]/rss/route.ts`): a Route
  Handler emitting **RSS 2.0 XML** for the latest ~50 published articles (title, link, description,
  `pubDate`, category, GUID = canonical URL). Built from the same `listArticles` API call.
- Hand-build the XML string (stdlib template) — **no RSS package** for ~30 lines; escape entities.
- Autodiscovery `<link rel="alternate" type="application/rss+xml">` in the head; revalidate on
  publish alongside the sitemap. *(One handler, one head link — smallest thing that works.)*

## 8. Sitemap

Two, both server-generated and pinged on publish (Architecture §API flow):

- **`sitemap.ts`** — standard sitemap: all published articles + category/author pages, with
  `lastmod`. Split/index if it exceeds 50k URLs (not near it at MVP — don't pre-build the split).
- **`news-sitemap/route.ts`** — **Google News sitemap**: only articles from the **last 48h**, with
  `<news:publication>` (name + `language: km`), `publication_date`, `title`. This is the Google News
  ingestion path.
- **`robots.ts`** — allow crawl, disallow `/search` + preview, and reference both sitemaps.
- **On publish**, the backend pings **IndexNow** (and Google) so new articles are discovered in
  minutes, not on the next crawl (Architecture §API flow).

## 9. Image SEO

- **Next `<Image>`** everywhere: responsive `srcset`, lazy below the fold, **explicit width/height**
  (zero CLS).
- Served as **WebP/AVIF** from S3/CDN — the variants the media job generates (Backend M3).
- **`alt` text is required** in the CMS media library (Phase 8 §5) — accessibility + image search.
  Descriptive Khmer alt, not filenames.
- Hero image is the **LCP element**: `priority`/preload, correctly sized — not oversized.
- Optional `ImageObject` in article schema; captions in real `<figcaption>`.

## 10. Internal linking  *(strategy — mostly editorial + component-driven)*

Link equity flows through structure, not a plugin:

- **Structural:** breadcrumbs, category nav (Header), tag links, author byline → author page — every
  article is reachable within ~2–3 clicks of the homepage.
- **Related articles** block on each article (by category/tag) — keeps crawl depth shallow and
  distributes equity to fresh content.
- **Contextual body links** — editorial guideline: link relevant earlier coverage from within the
  article body (descriptive Khmer anchor text, not "click here"). A CMS soft-guideline, not enforced.
- **Homepage + category rails** surface latest/most-read so new URLs get linked immediately (helps
  discovery + ISR warmth).
- Avoid orphan pages: anything published must be linked from at least one listing (guaranteed by
  category/tag/author listings + sitemap).

## 11. Core Web Vitals  *(the perf half of the lever — hard budgets)*

Measured via **RUM on real Cambodian devices** (Architecture §8), not just lab. Targets = Google
"good" thresholds; treat as launch gates:

| Metric | Budget | How the design meets it |
|--------|--------|------------------------|
| **LCP** | ≤ 2.5s (p75, mobile/3G-4G) | SSR/ISR HTML from CDN; hero image `priority` + right-sized WebP; self-hosted subset Khmer font (`font-display: swap`, preloaded) — no render-block, no FOIT |
| **CLS** | ≤ 0.1 | every image/embed/**ad slot** has reserved dimensions; fonts metric-matched to avoid reflow |
| **INP** | ≤ 200ms | minimal client JS (Server Components default); interactivity limited to nav/search/share islands |
| **TTFB** | low | CDN full-page cache + ISR — origin rarely hit (Architecture §5) |

**Ad guardrail (SEO + revenue tension):** ads load in **reserved** slots, lazily, below the fold
where possible — they must **never** shift content or become the LCP element (PRD ad-density rule).
This is where CWV and monetization are reconciled.

---

## Acceptance checklist (launch gate)

- [ ] Article/listing HTML contains title, description, canonical, OG, Twitter, and JSON-LD **in the
      server response** (view-source, not post-hydration).
- [ ] `NewsArticle` + `BreadcrumbList` pass Google Rich Results Test; no schema policy warnings.
- [ ] Both sitemaps valid; News sitemap only last-48h; submitted in Search Console + News Publisher.
- [ ] RSS feed validates; autodiscovery link present.
- [ ] OG image renders Khmer correctly (no tofu) at 1200×630; FB debugger clean.
- [ ] Canonical + `noindex` correct on search / paginated / preview URLs.
- [ ] CWV p75 (RUM) within budget on mid-range Android; ads cause zero CLS.
- [ ] IndexNow ping fires on publish (new article indexed within minutes).

Everything here is server-rendered and cache-friendly — SEO and the anonymous cached read path
(Architecture §4/§5) reinforce each other rather than conflict.
