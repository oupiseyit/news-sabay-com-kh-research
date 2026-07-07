# UI/UX Design — Khmer Online News Website

**Author:** UI/UX Designer
**Status:** Draft v1
**Scope:** Page-level UX for the public site (the Next.js `frontend`), grounded in
[Frontend](../Phase-7-Frontend/Frontend.md) (routes, components), the PRD, and
[Architecture](../Phase-3-Architecture/Architecture.md). The back-office is
[Phase 8 Admin CMS](../Phase-8-Admin-CMS/Admin-CMS.md) — not re-designed here.

---

## Design principles (read first)

Every page below obeys these — stated once, not repeated:

1. **Mobile-first.** Most readers are on mid-range Android over mobile data (PRD personas). Design
   the 360px column first; larger screens add rails, they don't change the core.
2. **Article-first.** Traffic enters on an article from Facebook/Telegram, not the homepage
   (Architecture §Alignment). The article page gets the tightest layout, perf, and SEO budget.
3. **Speed is UX.** Core Web Vitals (LCP/CLS/INP) are a design constraint, not a post-fix: reserved
   media boxes (no layout shift), system + self-hosted **Noto Sans Khmer** (no tofu, no FOIT), lazy
   images below the fold, and a hard **ad-density guardrail** (PRD monetization) — ads never push
   content or tank LCP.
4. **Khmer-native.** Khmer line-height and font-size run larger than Latin defaults for legibility;
   readable Khmer slugs in URLs; dates/numbers formatted Khmer (`lib/i18n/km.ts`). LTR (Khmer is
   left-to-right).
5. **Anonymous, read-only MVP.** No accounts, comments, personalization (PRD §8). That removes most
   interactive state — pages are largely static server-rendered HTML with a few client islands.

**Scope honesty:** of the 11 requested pages, **5 are MVP routes** (Home, Article, Category, Search,
404), **Author/Video/Gallery are content surfaces** with a light MVP treatment, and **Profile +
reader Login are deferred** (accounts excluded). **Admin Dashboard + staff Login are Filament**
(Phase 8), covered only at the UX-note level here. Each page says which it is.

Shared chrome on every public page: **Header** (logo, category nav, search trigger), optional
**BreakingTicker**, **Footer**, **MobileNav** (off-canvas drawer < 1024px). Components referenced
below are those defined in Frontend.md §folder structure.

---

## Component state standard

Stated once here; every interactive component obeys it (don't repeat per page). Each interactive
component (`Button`, `ArticleCard`, `AdSlot` links, `ShareBar`, search input, `Pagination`,
`MobileNav`, lightbox controls) must define all applicable states — **default, hover, focus-visible,
active, disabled, loading, error** — using semantic tokens from [Frontend.md §Design tokens](../Phase-7-Frontend/Frontend.md). Non-interactive display components define at least default + loading (skeleton) + empty. States use the `focus`, `brand`, `brand.strong`, and `motion.base` tokens — never ad-hoc values.

## Accessibility acceptance criteria (testable)

Target **WCAG 2.2 AA**. These are pass/fail checks a reviewer/automated test can run, not aspirations:

- **Contrast** — text ≥ **4.5:1** (large text & UI/graphics ≥ **3:1**) against its surface token;
  the token table in Frontend.md is pre-checked, so this reduces to "used a token, not raw hex".
- **Focus-visible** — every interactive element shows a visible `focus` ring on keyboard focus;
  `:focus-visible` present, never `outline:none` without a replacement.
- **Keyboard path** — every interaction is reachable and operable by keyboard (search overlay traps
  focus + `Esc` closes; lightbox arrows/`Esc`; MobileNav drawer); logical tab order.
- **Landmarks & headings** — one `<h1>`/page, ordered headings, `header/main/nav/footer` landmarks,
  skip-to-content link.
- **Images** — `alt` from the media `alt` field; decorative images `alt=""`.
- **Motion** — all animation honors `prefers-reduced-motion`.

---

## 1. Homepage  `/`  *(MVP — ISR)*

**Sections:** breaking-news ticker (if any) → hero (lead story, large) → featured rail → latest
feed → per-category rails (top 3–4 categories) → most-read sidebar (desktop) → footer. Ad slots at
defined breaks only (below hero, mid-feed), never stacked.

**Components:** `Header`, `BreakingTicker`, `ArticleCard` (hero / standard / compact variants),
category rail (horizontal scroll on mobile), `AdSlot`, `Pagination` or "load more", `Footer`.

**Interactions:** tap card → article; horizontal swipe on category rails (mobile); "load more"
appends latest (client island, React Query); search icon opens the search overlay. Breaking ticker
auto-scrolls, pauses on touch/hover.

**Responsive:** **mobile** — single column, hero full-width, rails horizontal-scroll, most-read
folds to the bottom. **Tablet** — 2-up card grid. **Desktop** — main column + right sidebar
(most-read, ad), multi-column category rails. ISR keeps it fresh (~60s + on-publish).

## 2. Article page  `/article/[slug]`  *(MVP — ISR — the primary surface)*

**Sections:** breadcrumb → headline (`<h1>`) → meta (author, published/updated `<time>`, category,
reading time) → hero image (reserved aspect box) → share bar → article body → inline ad (one,
mid-body) → tags → author byline → related articles → footer. `NewsArticle` JSON-LD + OG tags emitted
server-side (invisible but the point of the page).

**Components:** `ArticleBody` (sanitized HTML: headings, images, blockquotes, embeds), `ArticleMeta`,
`ShareBar` (Facebook, Telegram, copy-link — the real Khmer sharing channels), `JsonLd`, hero `Image`
(Next optimized), related `ArticleCard`s, `AdSlot`, breadcrumb.

**Interactions:** share buttons (native share sheet on mobile, deep links to FB/Telegram); tap
images → lightbox (if galleries in body); a fire-and-forget **view beacon** (`lib/analytics/beacon`)
on load — no UI. No comments/likes in MVP.

**Responsive:** **mobile** — full-bleed hero, generous Khmer body type (~18px, line-height ~1.8),
sticky compact share bar at bottom. **Desktop** — centered readable measure (~680px), share bar
rail on the left, related grid below. Body images `max-width:100%`, always reserved height (zero CLS).

## 3. Category page  `/category/[slug]`  *(MVP — ISR)*

**Sections:** breadcrumb → category title + description → article grid (paginated) → ad break →
footer. Optional child-category chips (one level).

**Components:** `Header`, category header, `ArticleCard` grid, `Pagination`, `AdSlot`, `Footer`,
breadcrumb + `BreadcrumbList` JSON-LD.

**Interactions:** pagination or "load more" (infinite scroll on mobile via React Query island);
child-category chips filter/navigate; card → article.

**Responsive:** **mobile** — 1-column list with thumbnails; **tablet** — 2-up; **desktop** — 3-up
grid, optional sidebar. Paginated for SEO (crawlable page links), infinite scroll as a mobile
enhancement layered on top.

## 4. Author page  `/author/[slug]`  *(light MVP — treat as an author archive)*

Not scaffolded in Frontend.md yet; it's a cheap variant of the category listing. **Earn as a full
page when** author bylines measurably drive traffic — until then a minimal archive is enough.

**Sections:** author header (name, photo, short bio, role) → their published articles (paginated) →
footer.

**Components:** author header card, `ArticleCard` grid, `Pagination`, `Footer`. Reuses the
category-listing layout — no new grid component.

**Interactions:** identical to category (paginate/load-more, card → article). No follow/message
(no accounts).

**Responsive:** same grid rules as Category. Bio truncates with "more" on mobile.

## 5. Search  `/search`  *(MVP — SSR shell + client results island)*

**Sections:** search bar (autofocus) → results list → empty/no-results state → footer. SSR shell
renders instantly; results hydrate as a client island (React Query → Meilisearch, Backend M5).

**Components:** search input (Khmer-aware), result `ArticleCard` (compact), `Skeleton` while
fetching, empty state, recent/popular queries (optional), `Pagination`/"load more".

**Interactions:** debounced search-as-you-type (client, React Query); Enter submits; clear button;
keyboard up/down through results; overlay variant opens from the header search icon on any page
(`useNavStore`). URL reflects `?q=` for shareable/back-button behavior.

**Responsive:** **mobile** — full-screen overlay, large tap targets, on-screen-keyboard-aware layout.
**Desktop** — centered column or header dropdown for quick queries, full page for deep results.
Dynamic (uncached per query) — skeletons cover latency.

## 6. Video  *(content surface — MVP treatment, not a separate app)*

MVP has **no dedicated video product**. Video is an **embed inside `ArticleBody`** (YouTube/FB
responsive iframe) and, at most, a "Video" **category** listing reusing the category page.

**Sections (within an article):** responsive 16:9 embed (reserved box, no CLS) with title/caption,
sitting in the normal article flow.

**Components:** responsive-embed wrapper (native `<iframe>` in a padded-ratio box — no video library),
lazy-loaded (facade thumbnail → load iframe on tap, protecting LCP).

**Interactions:** tap facade → load + play; standard provider controls.

**Responsive:** embed scales to container width at fixed ratio on every breakpoint.

**Earn a real video hub when** original video is a content pillar — then design a player page +
playlists. Not now (YAGNI).

## 7. Gallery  *(content surface — MVP treatment)*

Like video: **inline photo galleries in `ArticleBody`**, not a standalone gallery app.

**Sections (within an article):** a gallery block — swipeable image strip / grid with captions,
reserved aspect boxes.

**Components:** gallery/carousel block, lightbox (tap to enlarge, swipe between, caption), Next
`Image` with responsive `srcset` + lazy loading.

**Interactions:** swipe/arrow between images, pinch-zoom on mobile, tap outside to close lightbox,
counter (3/8).

**Responsive:** **mobile** — full-width swipe carousel; **desktop** — grid preview → lightbox
overlay. Images always reserved-height (zero CLS); off-screen images lazy.

**Earn a standalone gallery route when** photo essays become a recurring format.

## 8. 404 (Not Found)  `not-found.tsx`  *(MVP)*

**Sections:** friendly Khmer "page not found" message → search bar → links to home + top
categories → a few popular/latest articles (so a dead link still routes readers to content) →
footer.

**Components:** illustration/icon, headline (Khmer), `Header`/`Footer`, search input, `ArticleCard`
suggestions. Also an `error.tsx` boundary for 5xx with the same calm Khmer tone + retry.

**Interactions:** search, tap a suggestion, back home. Returns a proper 404 status (SEO — don't soft-404).

**Responsive:** single centered column at every size; suggestions stack on mobile, grid on desktop.

## 9. Profile  *(DEFERRED — reader accounts excluded, PRD §8)*

**No MVP page.** Reader accounts, saved articles, and preferences are explicitly out of MVP scope.
Designing it now would be speculative UI for a feature that may never ship as specced.

**Earn when** reader accounts arrive (PRD "Future"). *Intended shape then:* header (avatar, name) →
saved/bookmarked articles → reading history → preferences (categories, notifications) → account
settings. Would introduce authenticated, **non-cacheable** UI kept strictly off the CDN-cached read
path (Architecture §4) — a real architectural change, not just a screen.

## 10. Login  *(staff only → Filament; reader login DEFERRED)*

There is **no public reader login in MVP** (no accounts). The only login is **staff auth into the
Filament admin** (Phase 8 / Backend M1) — Filament's built-in login screen, session-based, rate-
limited (NFR7). We do **not** design or build a custom login page.

*UX notes for the Filament login (stock, minimal customization):* logo, email + password, error
messaging in Khmer/English, "forgot password"; centered card, responsive by default. That's it.

**Earn a reader login when** accounts ship — then a Sanctum-based auth flow, kept off the cached
read path.

## 11. Admin Dashboard  *(Filament — see Phase 8)*

Fully specified in [Phase 8 §1 Dashboard](../Phase-8-Admin-CMS/Admin-CMS.md). It's a **Filament
dashboard of widgets** (My work, editorial queue, top content, traffic, system health), not a
hand-built page and not part of the public Next.js frontend.

*UX-layer notes only:* desktop-first (editors on laptops), role-scoped widgets (author sees only
"My work"), Khmer-capable inputs/tables, near-stock Filament theme — no bespoke design system for
the back-office. Everything else lives in Phase 8.

---

## Page inventory

| Page | Route / home | MVP status | Reuses |
|------|--------------|-----------|--------|
| Homepage | `/` | ✅ ISR | ArticleCard, rails, AdSlot |
| Article | `/article/[slug]` | ✅ ISR (primary) | ArticleBody, ShareBar, JsonLd |
| Category | `/category/[slug]` | ✅ ISR | ArticleCard grid, Pagination |
| Author | `/author/[slug]` | ◐ light — reuses Category | category layout |
| Search | `/search` | ✅ SSR + island | search input, React Query |
| Video | in ArticleBody | ◐ embed only | responsive-embed wrapper |
| Gallery | in ArticleBody | ◐ inline + lightbox | gallery block, Image |
| 404 | `not-found.tsx` | ✅ | Header/Footer, suggestions |
| Profile | — | ✗ deferred | — |
| Login (reader) | — | ✗ deferred | — |
| Login (staff) | Filament | ✅ stock | Filament auth |
| Admin Dashboard | Filament | ✅ Phase 8 | Filament widgets |

Five real public pages, three content surfaces folded into the article body/listing, the rest
deferred or owned by Filament. Consistent with an anonymous, read-only, article-first MVP — no
speculative screens built ahead of the features that justify them (Phase 0).
