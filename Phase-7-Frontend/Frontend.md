# Frontend Architecture — Khmer Online News Website

**Author:** Senior React Engineer
**Status:** Draft v1 — architecture only, no code
**Scope:** The **public site** — a Next.js 16 App Router app (SSR/ISR) consuming the headless
Laravel REST API ([API-Design](../Phase-6-API%20Design/API-Design.md)). Grounded in
[Architecture](../Phase-3-Architecture/Architecture.md) §1–7 and the PRD.

---

## Stance (read first)

Three rules shape every decision below:

1. **SSR/ISR is non-negotiable (PRD G3/NFR4, Architecture §Alignment).** Article and listing pages
   are **server-rendered** — never client-only. Google News / Discover ranking and social
   unfurling depend on real HTML in the response. This is the single most important frontend rule.
2. **Article-first.** Most traffic enters on an article page from Facebook/Telegram, not the
   homepage. The article route is the primary surface and gets the tightest perf + SEO budget.
3. **Earn patterns (Phase 0).** The requested client-side stack (React Query, Zustand) is included,
   but a read-only, anonymous, no-accounts MVP has **very little client state**. Server Components
   do the fetching; client libraries are scoped to the few genuinely interactive spots, not applied
   by default. Where a tool is thin for MVP, that's said plainly with an "earn when" trigger.

---

## Stack & where each earns its place

| Tool | Role | MVP footprint |
|------|------|---------------|
| **Next.js 16 (App Router)** | SSR/ISR, routing, metadata, image optimization | Core — every page |
| **TypeScript** | Type safety across API client, components, props | Everywhere; strict mode |
| **Tailwind CSS** | Utility styling, mobile-first, design tokens | Everywhere; Khmer type scale |
| **Server Components** | Default — fetch on the server, render HTML, zero client JS | **Most** of the app |
| **React Query (TanStack)** | Client-side data fetching **only** where the server can't: search-as-you-type, "load more" infinite lists | **Narrow** — a few client islands |
| **Zustand** | Ephemeral **UI** state: mobile nav open, search overlay, theme toggle | **Tiny** — a handful of stores |

**Honest senior read:** SSR/ISR via Server Components covers article, category, tag, and homepage
rendering with no client data library at all. React Query enters only for interactions that must
run in the browser after hydration (live search results, infinite scroll). Zustand holds only UI
toggles — **no server data ever lives in Zustand** (that's React Query's job / server props).
*Earn more client state when reader accounts, comments, or personalization ship (PRD §8 "Future").*

---

## Design tokens (source of truth)

All styling references **semantic tokens** — never raw hex or one-off px. Tokens live in
`tailwind.config.ts` (Khmer type scale, palette, spacing, breakpoints); components consume token
names only. Values below are the **starting palette**, ratified at brand/build time; the *structure*
and *contrast rules* are fixed.

**Font — deliberate divergence from the live Sabay site.** The live news.sabay.com.kh renders
**Battambang**; we choose **Noto Sans Khmer** on purpose — wider glyph/diacritic coverage, better
hinting at small sizes on mid-range Android, and a permissive OFL license for self-hosted subsetting.
This is a decision, not an oversight; do not "correct" it back to Battambang.

**Theme — light-first (committed).** Default and only MVP theme is **light** — highest daylight
readability on mid-range phones and the simplest CLS/contrast story. This diverges from the live
site's dark-only theme. Dark mode is *earned later* (the optional `useThemeStore`), not MVP.

**Color** — semantic tokens, every pair AA-contrast-checked (see Phase 9 acceptance criteria):

| Token | Start value | Notes |
|-------|-------------|-------|
| `surface.base` | `#ffffff` | page background |
| `surface.raised` | `#f6f6f6` | cards, rails |
| `text.primary` | `#1a1a1a` | body/headline (~17:1 on base) |
| `text.secondary` | `#4a4f54` | meta, byline (~8:1) |
| `text.muted` | `#6b7280` | timestamps, captions (~4.8:1, AA normal) |
| `brand` | `#d90c16` | links, category accents; as text on base ~5.3:1 |
| `brand.strong` | `#b00910` | active/pressed, brand-on-brand text |
| `border` | `#e3e6e8` | dividers, input outlines |
| `focus` | `#1a73e8` | focus-visible ring (≥3:1 vs adjacent) |

*Brand-as-background pairs with white text at large/UI sizes only (≥3:1); use `brand.strong` for
normal-size text.*

**Type scale** (Khmer runs larger than Latin — principle 4; anchored to the article body already
specced at ~18px/1.8, [UI-UX.md §Article](../Phase-9-UI-UX/UI-UX.md)):

| Token | Size / line-height | Use |
|-------|--------------------|-----|
| `text.xs` | 14 / 1.6 | captions, tags |
| `text.sm` | 16 / 1.7 | meta, UI labels |
| `text.base` | 18 / 1.8 | article body |
| `text.lg` | 22 / 1.6 | card titles, section heads |
| `text.xl` | 28 / 1.4 | article `<h1>` |
| `text.2xl` | 34 / 1.3 | hero headline |

Weights: `400` body, `500` emphasis, `700` headings.

**Spacing** — 4px base step: `1=4 2=8 3=12 4=16 5=24 6=32 7=48 8=64`. *(We deliberately reject the
benchmark's harvested `2·5·10·11·14·15·20·40` scale — it's scraped computed values, not a system, and
would violate the "no one-off spacing" rule.)*

**Radius / motion / layout** — `radius.sm=4px`, `radius.md=8px`; `motion.base=200ms ease`, always
gated by `prefers-reduced-motion`. Reused layout constants: tap target ≥44px, base column 360px,
article measure ~680px, MobileNav breakpoint <1024px.

---

## Rendering strategy (per route)

The whole point of the stack — matched to how each surface changes and how it's cached
(Architecture §5). CDN sits in front; ISR revalidation is push-based on publish via the
`/api/revalidate` webhook, with a time-based fallback.

| Route | Strategy | Revalidate | Why |
|-------|----------|-----------|-----|
| `/article/[slug]` | **ISR** | on-publish webhook + fallback (e.g. 300s) | primary surface; must be instant + fresh on edit |
| `/` (homepage) | **ISR** | short window (e.g. 60s) + on-publish | changes often; breaking news needs near-instant |
| `/category/[slug]` | **ISR** | moderate window + on-publish | listing, changes as articles publish |
| `/tag/[slug]` | **ISR** | moderate window | same as category |
| `/search` | **SSR (dynamic)** | none — per query | query-dependent, not cacheable per URL; results via React Query client-side after first paint |
| `sitemap.xml`, `news-sitemap.xml`, `robots.txt` | ISR / route handlers | on-publish | SEO plumbing |
| `/api/revalidate` | Route Handler (POST) | — | webhook target for backend on publish |

Rule (Architecture §5): the anonymous read path almost never hits origin — CDN → ISR absorb it.
`generateStaticParams` pre-renders the hottest article/category slugs; the long tail renders
on-demand and is then cached.

---

## Folder structure

Lives in `frontend/` of the monorepo (Architecture §2). App Router, TypeScript, `src/`-less
(App Router convention), colocated route code.

```
frontend/
├── app/                            # App Router — routes = folders
│   ├── layout.tsx                  # root layout: <html lang="km">, Khmer font, providers
│   ├── page.tsx                    # homepage (ISR) — featured, breaking, latest rails
│   ├── globals.css                 # Tailwind entry + base Khmer typography
│   ├── not-found.tsx               # 404 (Khmer copy)
│   ├── error.tsx                   # error boundary (Khmer copy)
│   │
│   ├── article/
│   │   └── [slug]/
│   │       ├── page.tsx            # ISR article page — SSR HTML + JSON-LD + OG
│   │       ├── opengraph-image.tsx # dynamic FB-sized OG image (Khmer-safe)
│   │       └── loading.tsx         # streaming skeleton
│   │
│   ├── category/
│   │   └── [slug]/page.tsx         # ISR category listing (paginated)
│   │
│   ├── tag/
│   │   └── [slug]/page.tsx         # ISR tag listing (paginated)
│   │
│   ├── search/
│   │   └── page.tsx                # SSR shell + client React Query results island
│   │
│   ├── sitemap.ts                  # standard sitemap
│   ├── news-sitemap/route.ts       # Google News sitemap (last 48h)
│   ├── robots.ts                   # robots.txt
│   └── api/
│       └── revalidate/route.ts     # POST webhook — on-publish ISR revalidation
│
├── components/
│   ├── ui/                         # primitives (Button, Card, Skeleton, Pagination…)
│   ├── article/                    # ArticleCard, ArticleBody, ArticleMeta, ShareBar
│   ├── layout/                     # Header, Nav, Footer, BreakingTicker, MobileNav
│   ├── ads/                        # AdSlot (renders backend snippet by slot_key)
│   └── seo/                        # JsonLd (NewsArticle), structured-data helpers
│
├── lib/
│   ├── api/
│   │   ├── client.ts               # typed fetch wrapper (base URL, ETag, error mapping)
│   │   ├── articles.ts             # getArticle, listArticles, byCategory, byTag
│   │   ├── taxonomy.ts             # categories tree, tag
│   │   ├── search.ts               # search (used by React Query on client)
│   │   └── ads.ts                  # getAdSlots
│   ├── seo/
│   │   ├── metadata.ts             # generateMetadata builders (title, OG, canonical)
│   │   └── jsonld.ts               # NewsArticle / BreadcrumbList schema builders
│   ├── analytics/
│   │   └── beacon.ts               # POST /articles/{id}/view (fire-and-forget)
│   ├── i18n/
│   │   └── km.ts                   # Khmer UI strings, date/number formatting
│   └── utils/                      # formatKhmerDate, cn(), truncate…
│
├── stores/                         # Zustand — UI-only state
│   ├── useNavStore.ts              # mobile nav / search overlay open state
│   └── useThemeStore.ts            # light/dark (if offered)
│
├── providers/
│   └── QueryProvider.tsx           # React Query client (wraps only client islands)
│
├── types/
│   └── api.ts                      # shared response types mirroring API Resources
│
├── public/
│   ├── fonts/                      # Noto Sans Khmer (self-hosted, subset, woff2)
│   └── icons/                      # favicons, PWA-lite manifest icons
│
├── tailwind.config.ts              # Khmer type scale, tokens, breakpoints
├── next.config.ts                  # image domains (S3/CDN), ISR, headers
├── tsconfig.json                   # strict: true, paths
├── .env.local                      # NEXT_PUBLIC_API_URL, REVALIDATE_SECRET
└── package.json
```

---

## Data layer

**Server-first.** Server Components call the typed API client (`lib/api/*`) directly during SSR/ISR
render — no client fetching, no loading spinners on the hot path, data is in the HTML.

- **`lib/api/client.ts`** — single typed `fetch` wrapper: injects base URL (`NEXT_PUBLIC_API_URL`),
  sends `Accept: application/json`, forwards `ETag`/`If-None-Match`, sets Next fetch cache options
  (`next: { revalidate, tags }`) so ISR + tag-based revalidation work, and maps error status →
  typed errors (404 → `notFound()`, 5xx → error boundary).
- **Cache tags** align with the backend's Redis tags (Architecture §5): a fetch for an article is
  tagged `article:{slug}`; the `/api/revalidate` webhook calls `revalidateTag()` on publish.
- **React Query** wraps **only** client islands (`providers/QueryProvider.tsx` mounted around the
  search results component and any "load more" list). It handles debounced search queries, caching
  of client-fetched pages, and infinite scroll. It is **not** used for the initial server render.

**Why not React Query everywhere:** on an anonymous SSR/ISR site, using a client cache for the
primary content would ship data twice (HTML + JSON), delay content, and hurt LCP/SEO — the opposite
of the goal. Server Components are the correct default; React Query is the exception for genuinely
interactive, browser-only fetches.

---

## State management (Zustand)

Scope is deliberately tiny — **UI state only**:

- `useNavStore` — mobile menu / search overlay open-close.
- `useThemeStore` — theme preference (persisted to `localStorage`) if a dark mode is offered.

No server/entity data in Zustand (React Query or server props own that). No global store for
"current article" — that's a server prop. *Earn more stores when interactive reader features arrive.*

---

## SEO (the core lever — non-negotiable)

> Full SEO **strategy + acceptance criteria** live in
> [Phase-10 SEO](../Phase-10-SEO/SEO.md) (the spec owner). This section covers only **where each
> artifact is implemented** in the frontend — not a competing spec.

Server rendering is what makes all of this real; these are the concrete artifacts:

- **Metadata API** — every route exports `generateMetadata` (`lib/seo/metadata.ts`): localized
  `<title>`, meta description (article `meta_description` → excerpt fallback), **canonical URL**,
  and Open Graph / Twitter tags with a **Facebook-sized OG image** (Architecture: Khmer-first OG).
- **`NewsArticle` JSON-LD** — `components/seo/JsonLd` emits structured data from the article
  resource (headline, `datePublished`/`dateModified`, author, publisher, image, `inLanguage: "km"`).
  This is what Google News/Discover consume.
- **Dynamic OG images** — `article/[slug]/opengraph-image.tsx` renders a Khmer-safe social image
  (correct font, no tofu boxes) at FB dimensions.
- **Sitemaps** — standard `sitemap.ts` + a dedicated **Google News sitemap** (`news-sitemap`,
  last-48h articles). Backend pings IndexNow on publish (Architecture §API flow).
- **Canonical + slugs** — human-readable **Khmer slugs** (FR6) straight from the API; one canonical
  URL per article to avoid duplicate-content splits.
- **Semantic HTML** — real `<article>`, `<h1>`, `<time datetime>`, `<nav>` — machine-readable and
  accessible in one move.

---

## Accessibility (baseline, not optional)

- **Khmer rendering first** — self-hosted **Noto Sans Khmer** (subset, `woff2`, `font-display:
  swap`), correct `lang="km"` on `<html>`, line-height tuned for Khmer's tall glyph stacks. Prevents
  tofu boxes and clipped diacritics — a correctness issue for a Khmer site, not a nicety.
- **Semantic structure** — landmarks (`header`/`main`/`nav`/`footer`), one `<h1>` per page, ordered
  headings; skip-to-content link.
- **Keyboard + focus** — visible focus rings, focus trap in mobile nav/search overlay, escape to close.
- **Contrast & sizing** — WCAG AA contrast in the Tailwind token palette; tap targets ≥44px (mobile-first).
- **Images** — `alt` from the media `alt` field (API provides it); decorative images `alt=""`.
- **Reduced motion** — honor `prefers-reduced-motion` for the breaking ticker and any transitions.

---

## Performance / Core Web Vitals (PRD G1)

Cambodian mobile, low bandwidth (NFR1/NFR2) — the perf budget is a first-class constraint:

- **Server Components ship minimal JS** — content is HTML; interactivity is islands only.
- **`next/image`** with the backend's responsive **WebP/AVIF variants** (media `variants` map);
  correct `sizes`, lazy-load below the fold, priority hero for LCP.
- **Khmer font** subset + preload + `swap` to protect LCP/CLS.
- **Ad density guardrails** (PRD monetization) — ad slots reserve space to avoid CLS; snippets
  loaded async so ads never block content.
- **CDN + ISR** absorb load; `generateStaticParams` pre-renders hot slugs.
- **View beacon** (`lib/analytics/beacon.ts`) fires `POST /articles/{id}/view` after paint,
  non-blocking — never on the render path (Architecture §, API §9).

---

## Backend integration points

- **Reads** — server-side fetch to `/api/v1/*` (API-Design §2–8) during SSR/ISR.
- **On-publish revalidation** — backend POSTs `/api/revalidate` (shared `REVALIDATE_SECRET`) →
  `revalidateTag()` / `revalidatePath()` so ISR pages rebuild immediately on publish/edit.
- **View counting** — client beacon to `POST /api/v1/articles/{id}/view` (API §9), fire-and-forget.
- **Ads** — `getAdSlots()` → render `snippet` by `slot_key` in `components/ads/AdSlot`.

---

## Deferred (earn-when)

| Item | Add when |
|------|----------|
| Reader accounts / auth UI | PRD §8 features leave "Future" |
| Comments UI + per-user state | comments ship (breaks anonymous cache model) |
| Web push / newsletter signup | notifications milestone (M10) |
| PWA / offline | measured demand; adds SW complexity |
| Richer client state (more Zustand stores) | genuine interactive features exist |
| i18n framework (multi-language) | a second language is actually required (MVP is Khmer-only) |
```

