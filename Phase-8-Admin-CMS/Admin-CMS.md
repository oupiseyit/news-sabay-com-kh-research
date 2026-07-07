# Admin CMS Design — Khmer Online News Website

**Author:** Filament / CMS Architect
**Status:** Draft v1
**Scope:** The editorial back-office only, built on **Filament** (on the Laravel `backend`, per
[Architecture §2/§4](../Phase-3-Architecture/Architecture.md)). Screens map to the backend
milestones in [Backend](../Phase-5-Backend-Development-Plan/Backend.md) and the schema in
[Database](../Phase-4-Database-Design/Database.md). No public-site UI here — that's
[Phase 7 Frontend](../Phase-7-Frontend/Frontend.md) / Phase 9 UI/UX.

---

## Scope decisions (read first)

The prompt lists 14 "enterprise CMS" modules. A lean news CMS does **not** earn a custom screen for
all of them (Phase 0: earn patterns, don't apply them). What's real for MVP, what's deferred, and
what is **not a screen at all**:

| Module | MVP screen? | Notes |
|--------|-------------|-------|
| Dashboard | ✅ | Filament dashboard + widgets (editorial + analytics). |
| Articles | ✅ | The core resource — the one screen editors live in (M4). |
| Categories | ✅ | Filament resource (M2). |
| Tags | ✅ | Filament resource (M2). |
| Media Library | ✅ | Upload + variants (M3). |
| Users | ✅ | 3-role management (M1). |
| Permissions | ❌ deferred | **No dedicated screen.** Authz is a `users.role` enum (admin/editor/author) via Policies. A permission matrix screen is earned only when roles need per-capability granularity (Backend "Granular Permissions", deferred). |
| Advertisements | ✅ (P4) | Ad-slot resource + `is_sponsored` on articles (M6). |
| SEO | ⚠️ folded | **Not a standalone module.** Per-article SEO fields live on the Article screen; site-wide defaults live in Settings. No separate SEO screen. |
| Settings | ✅ lite | One global-settings page (site title, default OG image, ISR/cache toggles, sitemap ping). |
| Analytics | ✅ | Dashboard widgets, not a separate app (M7, FR13). |
| Activity Log | ✅ lite | **Package, not custom** — `spatie/laravel-activitylog` + its Filament viewer. Read-only screen. |
| Backups | ❌ not a screen | Ops/infra concern (managed DB snapshots + scheduled `spatie/laravel-backup`), **not a CMS screen**. Editors don't run backups. Documented under §Ops, deliberately no UI. |
| Notifications | ❌ deferred | Push/newsletter is MVP-excluded (PRD §8, Backend M10). Filament's own in-app admin notices (job done/failed) come free with the framework — no built screen. |

Cross-cutting (applies to every screen, not repeated below): access is gated by the **same
Policies** that gate the API (one authz source of truth — Backend M1); all destructive actions
confirm and soft-delete (Phase 4); Khmer (`Noto Sans Khmer`) renders in every input and table
column; panel is desktop-first (editors work on laptops) but usable on tablet.

---

## Navigation map

Filament left-nav, grouped:

```
Dashboard
Content ─ Articles · Categories · Tags · Media
Monetization ─ Ad Slots
People ─ Users
System ─ Settings · Activity Log
```

Author sees only Content (own drafts). Editor sees Content + Monetization + Dashboard. Admin sees
everything including People + System.

---

## 1. Dashboard  *(MVP — M4/M7)*

Landing page after login. Filament dashboard composed of widgets — no bespoke page.

- **My work** (author/editor): a table widget of the current user's drafts / in-review articles
  with quick links to edit. Answers "what do I need to finish?"
- **Editorial queue** (editor/admin): articles in `review` and `scheduled` (with publish time),
  so nothing due is missed.
- **Top content** (editor/admin): top articles by `view_count` over 7/30 days (FR13, M7).
- **Traffic snapshot**: total published today, views today (from the Redis→`view_count` flush).
- **System health** (admin): queue status (link to Horizon), failed-job count, last sitemap ping.

Widgets respect role: an author sees only "My work".

## 2. Articles  *(MVP — M4, FR1/FR7/FR8/FR12)*

The highest-value screen. Standard Filament resource: **list** + **create/edit form** + **view**.

**List screen:** columns — title (Khmer), category, author, status badge (draft/review/scheduled/
published), `published_at`, breaking/featured/sponsored flag icons, view count. Filters: status,
category, tag, author, breaking/featured, date range. Search over title/excerpt. Row actions: edit,
preview (opens the frontend preview URL — FR8), soft-delete. Bulk: publish/unpublish, delete.
Authors see only their own rows (Policy scope).

**Create/Edit form:** the editorial surface (G4: publish in <5 min).
- **Main column:** title, auto Khmer slug (editable, readable Unicode — FR6/NFR3), excerpt,
  WYSIWYG body. Body is stored raw (`body_source`) and sanitized to `body` on save (XSS allow-list —
  M4/NFR7); the editor never sees or sets sanitized output.
- **Sidebar:** status + workflow transition (draft→review→scheduled→published, gated by Policy —
  author can't publish), `published_at` scheduler, category (single), tags (multi), featured/hero
  media picker (opens Media library), flags (breaking/featured/sponsored — FR14).
- **SEO section (collapsible):** meta title/description overrides, OG image override (falls back to
  hero, then site default), canonical override. This is the "SEO module" — it lives here, per-article.
- **Actions:** Save draft, Submit for review, Publish/Schedule, Preview.

On publish, model events fan out to the queue (index, image variants, sitemap ping, cache/ISR
invalidation — Architecture §3); the editor just sees a success toast.

## 3. Categories  *(MVP — M2)*

Filament resource. **List:** name, slug, parent, article count, drag-to-reorder (`position`).
**Form:** name (Khmer), auto slug, optional parent (one level — self-ref `parent_id`), position,
optional SEO description. Deleting a category that still has articles is **blocked** (FK RESTRICT,
M2) — the UI shows why rather than cascading.

## 4. Tags  *(MVP — M2)*

Simplest resource. **List:** name, slug, usage count. **Form:** name (Khmer) + auto slug. Merge/
cleanup of low-use tags is a manual bulk action, not a built feature (YAGNI until tag sprawl is real).

## 5. Media Library  *(MVP — M3, FR10)*

Filament media manager backed by S3.
- **Grid screen:** thumbnails, filename, dimensions, uploader, upload date; filter by type/date;
  search by filename/alt.
- **Upload:** drag-drop; validates mime/size; stores original to S3, then a **queued** job generates
  WebP/AVIF responsive variants (M3) — the item shows "processing" until `variants` is populated.
- **Detail panel:** preview, **alt text** (required for accessibility/SEO), variant list, "where
  used" reference count. Delete soft-hides; a scheduled reaper removes truly-orphaned blobs (M3).
- Reused inline by the Article hero/OG picker — one library, not a second uploader.

## 6. Ad Slots  *(MVP — M6, P4, FR14)*

Marketing-facing resource. **List:** slot key, active toggle, updated-at. **Form:** unique
`slot_key`, ad snippet (HTML/script), `is_active`. Only active slots are exposed via `GET /ad-slots`.
Sponsored *articles* aren't here — they're the `is_sponsored` flag on the Article screen.

## 7. Users  *(MVP — M1, FR11)*

Admin-only resource. **List:** name, email, role badge, active/soft-deleted, last login. **Form:**
name, email, **role** (admin/editor/author enum — this *is* the permission model for MVP), active
toggle, password reset. No per-permission checkbox grid — that's the deferred Permissions module.
Admins can't demote/delete themselves into lockout (guard). Authz enforced by `UserPolicy`.

## 8. Settings  *(MVP-lite)*

A single global-settings **page** (not a resource) — `spatie/laravel-settings` or Filament's
settings page, one form:
- Site identity: name (Khmer + Latin), logo, default OG image, contact.
- SEO defaults: default meta description, Google News publication name, sitemap ping on/off.
- Caching: ISR revalidate windows per surface (article/home/category — Architecture §5 open decision),
  manual "purge cache" button (admin, for emergencies).
One page, a handful of fields — no settings *framework*, no per-key CRUD screen.

## 9. Activity Log  *(MVP-lite — package, read-only)*

`spatie/laravel-activitylog` records who changed what (publish, delete, role change, settings edit) —
not hand-rolled. Its Filament viewer is a **read-only** screen: filter by user/model/date, view
before/after diff on a record. Satisfies the audit expectation (Phase 4 audit note) with ~zero
custom code. Admin-only.

## 10. Deferred / non-screens

- **Permissions (granular):** no screen in MVP — role enum + Policies cover it. Add a permission
  matrix (Spatie) only when a role needs sub-capabilities. *(Backend: deferred.)*
- **Notifications:** MVP-excluded (PRD §8). No built screen. Filament's built-in database
  notifications already surface "your scheduled article published" / "variant job failed" for free —
  we use those, we don't build a notifications module. *(Backend M10, deferred.)*
- **Backups (§Ops, not a CMS screen):** handled by managed DB snapshots + a scheduled
  `spatie/laravel-backup` job to S3, monitored via the ops stack (Architecture §8). Editors have no
  backup UI by design — restoring is an ops runbook, not a button in the newsroom.

---

## Screen inventory (what actually gets built)

| # | Screen | Filament type | Milestone | Roles |
|---|--------|---------------|-----------|-------|
| 1 | Dashboard | Widgets | M4/M7 | all (role-scoped) |
| 2 | Articles | Resource | M4 | author/editor/admin |
| 3 | Categories | Resource | M2 | editor/admin |
| 4 | Tags | Resource | M2 | editor/admin |
| 5 | Media | Resource/manager | M3 | author/editor/admin |
| 6 | Ad Slots | Resource | M6 | admin (marketing) |
| 7 | Users | Resource | M1 | admin |
| 8 | Settings | Page | — | admin |
| 9 | Activity Log | Package viewer | — | admin |

Nine screens, most of them near-stock Filament resources. Everything else in the prompt is either a
field on an existing screen (SEO), a package we mount (Activity Log), an ops concern (Backups), or
deferred (Permissions, Notifications).
