# Plan: Keep public registries out of search engines (2026-12-29)

Status: approved 2026-12-29 (approach A), branch `feat/noindex-public-registries`.

## Intent
Public registries are findable only through our site and shared links
(decided 2026-12-29). Someone searching a person's name on Google should not
land on their registry.

## Findings
- Registries are the public `restart-registry` post type: single pages at
  `/registry/<slug>/`, listing at `/registry/` (shows titles and authors).
- No `noindex` rule for them in theme or plugin code. Production Yoast admin
  settings not checked.
- Site search already leaves registries out (`restart_search_scope()`).

## Approaches
- **A (recommended): code, next to the Yoast filters in `theme/functions.php`.**
  Versioned and tested; needs a theme release.
- **B: Yoast admin toggle** ("show in search results" off for Registries and
  their archive). Live in minutes, but untracked and easy to flip back.
- Rejected: `Disallow: /registry/` in robots.txt. Crawlers would never see the
  `noindex`, and a linked URL could still be listed.

## Design (A)
- `noindex` on single registry pages and the `/registry/` listing, including
  its paginated and `?rr_q=` search URLs.
- Remove both from the XML sitemap.
- No change to on-site browse, search or shared links. `robots.txt` still lets
  search crawlers fetch these pages.
- Cost: the "Find a Registry" page itself will not appear in Google.

## Done when
- Single and listing pages send `noindex`; home, FAQ and articles do not.
- The sitemap has no `/registry/` URLs.

## After release
- Purge the Cloudflare cache; check Google Search Console for already-indexed
  registry URLs and request removal.
- Confirm the robots tags on the live site (Yoast Premium 29.1 there, free 28.7
  locally).

## Todo
- [x] Failing tests in `theme/tests/unit/Filters/RegistryIndexingTest.php` (ebdbb99)
- [x] `noindex` + sitemap filters in `theme/functions.php` (ebdbb99)
- [x] Verify against local WordPress with Yoast - single, listing and `?rr_q=`
  send `noindex`; home and FAQ do not; no registry sitemap
- [x] Commit (ebdbb99)

---

# Plan: Make homepage "Create a Registry" buttons stand out (2026-12-23)

## Findings
- Both homepage CTAs (hero + "Build your registry" banner) are gold `#ebd060` on
  a gold sunrise photo, so they blend into the background. Measured: 13px label,
  208x46px button.
- Styles are inline per block, so the two buttons can drift apart.

## Approach (agreed 2026-12-23)
- New `.rr-cta-primary` class in `theme/style.css`, added to both buttons.
- ~25% larger: label 13px -> 16px, padding 12/28 -> 15/35.
- Accent border (2px navy `#193540`, matches the label; mint tried first but
  was too faint on the sage banner) + soft dark
  shadow for separation from the photo; lift on hover; trailing arrow.
- Reassurance line in hero-paragraph mint `#9fd4b3` (white was too loud).
- Keep brand gold (matches the gold = marketing CTA convention).
- Reassurance line under the hero button: "Free · takes about 2 minutes".
- Out of scope: header nav link.

## Todo
- [x] Add `.rr-cta-primary` styles to theme/style.css (+ rebuild style.min.css)
- [x] Apply class to both buttons in theme/templates/front-page.html
- [x] Add reassurance line under hero button
- [x] Verify in local browser (desktop + mobile screenshots) - 208x46 -> 279x61, 13px -> 16px; 98 theme JS tests + min CSS equivalence pass
- [x] Commit on fix/homepage_cleanup (32550c0)

---

# Plan: Multiple registries per user + "Create a Registry" entry points

## Findings (verified 2026-11-08)
1. One-registry rule lives in exactly one place: `controller->create_registry()`
   (plugin/includes/class-restart-registry-controller.php ~L183) returns
   `registry_exists` if the user owns any publish/private/draft registry.
   Archived registries don't count. Lambda has no per-user constraint (items
   keyed by `registry_id`; registries are WP posts only).
2. Already multi-registry safe: single registry pages (`[restart_registry]` on
   `is_singular`, loads by post ID); `/my-registries/` (`[restart_my_registries]`
   lists all owned); post-create redirect goes to the new registry's permalink.
3. Assumes one registry:
   - `ajax_quick_add` uses `get_user_registry()` (first match), no registry_id.
   - JS quick-add + bulk-add ("Add all <tier> items") check `restartRegistry.hasRegistry` only.
   - `registry_create_shortcode` refuses when the user has one (not used by a template).
4. My Account dropdown is built client-side in `theme/assets/js/nav-user-state.js`:
   [My Registry → newest registry | Start a Registry], My Account, Logout, Contact.
   Footer JS swaps "Start a Registry" → "My Registry" (newest registry permalink).

## Approach (agreed 2026-11-08)
**Plugin**
- `create_registry()`: replace the one-registry guard with a cap of 10 active
  (publish/private/draft) registries per user (`RESTART_MAX_REGISTRIES_PER_USER`);
  archived don't count. Error `registry_limit`: "You can have up to 10 active
  registries. Archive one to start another."
- Localize `restartRegistry.registries = [{id, title}]` (owned, publish/private/draft,
  newest first); keep `hasRegistry` derived from it for back-compat.
- `ajax_quick_add`: accept optional `registry_id`. Resolve: given → must pass
  `can_edit_registry`; absent + exactly one owned → that one; absent + several →
  error `choose_registry`; none → `no_registry` (unchanged).
- Quick-add picker modal (printed with the other quick-add modals): radio list of
  the user's registries + Add. Single-item and bulk-add both open it when the user
  has >1 registry; bulk-add asks once and sends every item to the chosen registry.
  Last choice preselected for the session (sessionStorage, try/catch).
- `registry_create_shortcode`: always show the create form.
**Theme**
- `[restart_my_registries]`: "Create a Registry" button beside the "My Registries"
  heading (at the cap: the limit note instead); empty-state text no longer duplicates the link.
- Dropdown: My Registries (/my-registries/), Create a Registry (/start-a-registry/),
  My Account, Logout, Contact.
- Footer swap points to /my-registries/ ("My Registries") instead of newest permalink.

## Todo
- [x] Branch: `feat/multiple-registries`
- [x] Plugin: 10-registry cap replaces one-registry guard + PHPUnit (2nd succeeds, 11th fails) (6eca045)
- [x] Plugin: `registries` localize + quick-add resolution + PHPUnit (explicit id, not owner, one owned, several owned, none) (6eca045)
- [x] Plugin: picker modal + JS (single + bulk) + Jest; fixed test isolation (stale document listeners) (316fbf4)
- [x] Plugin: create shortcode renders form unless at cap (6eca045)
- [x] Theme: My Registries button + dropdown + footer link + tests (94647b9)
- [x] Green: plugin 338 PHP / 142 JS, theme 65 PHP / 98 JS (+ test:min); .min assets rebuilt
- [x] Local check with temp user (2 registries, since deleted): header link, dropdown order, list page button desktop+390px, footer link, picker opened focused, keyboard choice landed item in chosen registry only. Bulk + 1-registry path covered by Jest only.
- [x] PR: https://github.com/amneher/restart/pull/110 (header label pluralized in ca3c1b8)

---

# Plan: Site search (everything except registries)

## Findings (verified 2026-11-08)
1. No search UI anywhere (no `wp:search` block, no `search.html` template).
2. `/?s=term` falls back to `templates/index.html`, whose query loop has no
   `"inherit":true`, so it ignores the term and lists latest posts under a
   "From the Blog" hero. Search is effectively broken today.
3. `restart-registry` CPT (mu-plugin) does not set `exclude_from_search`, so
   public registries are included in default WP search.
   `exclude_from_search` would also drop registries from category/tag archives
   (registries use `category`/`post_tag`), so filter the search query instead.
4. Searchable content locally: 6 posts, 13 pages. Utility pages that should not
   appear: home, login, register, my-account, my-registries, start-a-registry,
   find-a-registry, sample-page.

## Approach (agreed 2026-11-08)
- `pre_get_posts` (theme/functions.php): on front-end main search query, force
  `post_type = ['post','page']` (ignores any `?post_type=` override) and exclude
  utility pages by slug (resolved to IDs).
- New `templates/search.html`: hero with search field + "Results for “term”",
  inherited query loop reusing the existing card grid, "no results" message.
- Search entry point: core search block in the header bar after the nav,
  `buttonPosition: button-only` + `isSearchFieldHidden` (icon expands to a field).
- Tests: unit tests for the pre_get_posts rule (search vs non-search, admin,
  post_type override, utility page exclusion).

## Todo
- [x] Branch: `feat/site-search`
- [x] `pre_get_posts` search scope (posts + content pages, no registries); also applied in `query_loop_block_query_vars` since the results loop runs its own query (ec5daa3)
- [x] Unit tests for the scope rule (ec5daa3)
- [x] `templates/search.html` (ec5daa3)
- [x] Header search icon + styles: aligned to nav text (≥1024) and hamburger (<1024); fixed focus + stacking bugs found in browser (ec5daa3)
- [x] `make theme-test` green (57 PHP, 94 JS; `test:min` 94)
- [x] Verified locally: results, public registry excluded (plain WP search returns it), `?post_type=restart-registry` ignored, utility pages excluded, empty state, keyboard open/submit/Escape, 1280/1024/900/390 widths
- [x] Design pass from Andrew: icon 36px, field 22px/nav bg/mint underline, overlay with edge fade; nav positions verified unchanged on open (9da5af1)
- [x] PR: https://github.com/amneher/restart/pull/109

---

# Plan: Context-aware registry link in the header nav

## Findings (verified 2026-11-08)
1. Header nav is block markup in `theme/parts/header.html` L16:
   `navigation-link` "Find a Registry" → `/registry/` (CPT archive / search).
   Same link also in `parts/footer.html`, `patterns/footer-default.php`, front-page hero, 404.
2. `/my-registries/` (restart_registry shortcode) already renders the manage view
   if the user has a registry, or the create form if not. `/start-a-registry/`
   renders the create form (or login prompt when logged out).
3. `controller->get_user_registry()` also fetches items (Lambda). Too heavy for
   every page render, so the nav needs its own lightweight ID-only check.
4. Precedent: `render_block_data` filter already used in `theme/functions.php` (~L1033).

## Approach (agreed 2026-11-08)
- Tag the header link with `"className":"rr-nav-registry"` so only it is swapped
  (footer and hero keep "Find a Registry" so search stays reachable).
- `render_block_data` filter in `theme/functions.php`: for `core/navigation-link`
  with that class, set label + url from a small helper:
  - has registry (publish/private/draft, authored by current user) → "My Registry" → `/my-registries/`
  - logged in, no registry → "Create a Registry" → `/start-a-registry/`
  - logged out → "Create a Registry" → `/start-a-registry/` (page shows login prompt)
- Helper uses `get_posts(['fields'=>'ids','posts_per_page'=>1,...])`, memoized per request.
- Caveat: if the header template part was customized in the Site Editor on prod,
  the DB copy overrides the file and won't carry the className. Check before deploy.

## Todo
- [x] Branch: `feat/nav-registry-link`
- [x] Header link gets `rr-nav-registry` className (86f41dd)
- [x] Helper + `render_block_data` filter in theme/functions.php (86f41dd)
- [x] Theme unit tests for the three states (86f41dd)
- [x] `make theme-test-php` green (58 tests)
- [x] Verified in local env via wp eval render of header part: all three states correct; no DB template-part overrides locally
- [ ] Check prod for a Site Editor override of the header part
- [x] PR: https://github.com/amneher/restart/pull/108

---

# Plan: Owner can mark an item fulfilled with zero purchases

## Findings (verified 2026-11-08)
1. **"Fulfilled" is derived, not stored.** An item is fulfilled when
   `quantity_purchased >= quantity_needed`. Marking an item fulfilled clamps
   `quantity_needed` down to `quantity_purchased`
   (`ajax_update_item`, plugin/public/class-restart-registry-public.php ~L1465).
2. **Three layers block the zero-purchase case:**
   - UI: the row checkbox gets `disabled` when `qty_purchased < 1`
     (`render_item_row`, ~L960, plus the tooltip "At least one must be purchased…").
   - PHP handler: the clamp only runs `if ($qty_purchased > 0)`.
   - Controller: `update_item` forces `quantity_needed = max(1, …)` (controller L419).
   - Lambda: `ItemUpdate.quantity_needed` is `Field(None, ge=1)` (lambda/app/models/item.py L49).
3. **Existing bug, same root cause:** ticking "Mark as fulfilled" in the edit
   modal does nothing when 0 are purchased. The handler skips the clamp and
   the save reports success anyway. Fixing the handler fixes both paths.
4. **Zero is safe downstream.** Nothing divides by `quantity_needed`; every
   check is `remaining <= 0` / `purchased >= needed` (public row, guest card,
   admin view, `mark_item_purchased`). A 0/0 item renders as ✓ and guests
   can't buy it (remaining = 0).

## Approach (agreed 2026-11-08)
Owner's call: if an owner marks an item fulfilled and keeps it on the list,
assume at least one was purchased. (Not wanted at all → delete the item.)
So marking fulfilled with 0 purchased sets `quantity_purchased = 1` and
`quantity_needed = 1`. In general: `p = max(1, purchased)`, then needed = purchased = p.
No Lambda/schema changes. Lambda `ItemUpdate` already accepts `quantity_purchased`.

- Controller: new `mark_item_fulfilled(int $item_id)` holding this rule (testable with LambdaClientFake).
- Handler `ajax_update_item`: route `mark_fulfilled` through it (fixes both the row checkbox and the edit modal).
- `render_item_row`: remove the disabled/"at least one" gate.

## Todo
- [x] Branch: `feat/fulfill-without-purchase`
- [x] Controller `mark_item_fulfilled` + PHPUnit tests (0 purchased, partial, missing field, not found, Lambda error) (3e92751)
- [x] Handler uses it; other modal edits still saved first (3e92751)
- [x] `render_item_row`: remove disabled/tooltip gate; update comment (3e92751)
- [x] `make plugin-test-php && make plugin-test-js` green (330 PHP, 136 JS)
- [x] Verified against local Lambda via wp eval: temp item 0/3 → 1/1, then deleted
- [x] Click-through in browser on local env (row checkbox + edit modal), verified by Andrew
- [x] Cleanup: dead `.rr-fulfilled-toggle input[disabled]` CSS rules commented out, min.css rebuilt
- [x] PR: https://github.com/amneher/restart/pull/107
- [ ] After merge: `make bump-plugin-patch` on main (→ 1.2.16)

---

# Plan: LLM/AI readability — "AI doesn't know we're a divorce registry" (Jira)

## Findings (verified 2026-11-01)
1. **CORRECTED: the block is selective, not total.** The Cloudflare edge
   belongs to Bluehost, not us: 66.235.200.146 is registered to Newfold
   Digital (Bluehost's parent) but announced by Cloudflare AS13335, and the
   `host-header` decodes to `shared.bluehost.com`. That explains why the
   Bluehost dashboard says "Cloudflare not enabled": that toggle is the
   customer add-on. A fetch from Anthropic's infrastructure got 200 and the
   real FAQ. curl from this machine gets challenged, and GPTBot/ClaudeBot
   UAs get hard-blocked. Original (overstated) note below:
   **Cloudflare challenges every HTML page.** `/`, `/faq/`, `/about-us/`,
   and `/sitemap_index.xml` all return `403` + `cf-mitigated: challenge`
   ("Just a moment..." page with `noindex,nofollow`), even with a normal
   browser UA. Only the cached `robots.txt` comes back 200. AI fetchers
   (Gemini/ChatGPT/Claude/Perplexity live fetches) don't run JS, so they
   get the challenge page and nothing else. That matches Gemini saying it
   "wasn't able to access the exact URL." This is the main cause. The
   content changes below won't help until it's fixed.
2. **The FAQ the ticket asks for mostly exists already.** The live page is
   seeded from `theme/assets/copy/faq.html` (activator `read_copy`). It
   already has "What is…", "Is it free?", "How do I create/share…", and
   "How do people buy…".
3. **But the divorce-registry version never shipped.** `faq.md` has
   "What is a divorce registry?", "Is a divorce registry appropriate?",
   etc., with answers that lead with the definition. `faq.html` and
   `patterns/faq-content.php` have generic copy that never says
   "divorce registry."
4. **No structured data in the repo, but production runs Yoast SEO
   v28.7.** The live `/llms.txt` is Yoast-generated (and doesn't list
   `/faq/`). Yoast probably already emits a schema graph, which can't be
   checked through the challenge. Any FAQPage schema must hook into
   Yoast (`wpseo_schema_graph_pieces`), not duplicate it.
4b. **AI training bots are hard-blocked.** GPTBot and ClaudeBot UAs get
   `403 text/plain "Your request was blocked."` (no challenge), which
   points to Cloudflare's AI-bot block setting.
5. **The brand name is inconsistent:** "the reStart" (header/html copy),
   "reStart" (faq.md), "The ReStart" (how Gemini refers to us).

## Approach
1. **Edge blocking (Bluehost-controlled, not ours):**
   a. Google Search Console: run URL Inspection (live test) on `/faq/` and
      `/`. This is what real Googlebot sees, and Gemini answers come from
      Google's index.
   b. Bluehost support ticket: ask whether their platform Cloudflare
      blocks AI crawler UAs (GPTBot, ClaudeBot) and whether that can be
      turned off for the-restart.com. Attach cf-ray IDs.
   c. Long term: hosting where we control the edge (outside this ticket).
2. **FAQ copy:** make `faq.md` the source and regenerate `faq.html` and
   `patterns/faq-content.php` from it. Every answer opens with one
   self-contained sentence. Keep only claims that are true today (no
   "ships to your new address," etc. from the Gemini text). Push it to
   the live page with WP admin or wp-cli, because the activator only
   seeds pages on create.
3. **FAQPage JSON-LD:** a `wp_head` hook on `is_page('faq')` that builds
   the schema from the page's own `<details>/<summary>` blocks, so the
   schema can't drift from the visible text. Add sitewide
   `Organization` + `WebSite` schema with one canonical name plus
   `alternateName`s. Note: Google stopped showing FAQ rich results for
   most sites in 2023. The value here is machine readability, not
   SERP snippets.
4. **`llms.txt`:** already exists (Yoast-generated). Get `/faq/` and the
   divorce-registry pages into it via Yoast settings, and fix the brand
   name it uses.
5. Unit tests for the schema builder (`make theme-test-php`).

## Decisions
- Canonical brand name: **"The reStart"** (decided 2026-11-01). Use it in
  visible copy, schema `name`, and `llms.txt`. "reStart", "the reStart",
  "The ReStart", "The Restart" go in schema `alternateName` only.

- Site may also say "The reStart.com". Legal entity is
  "reStart Group, LLC" (owner, 2026-11-01). All domains are `.com`.
- Naming scope (2026-11-01): fix spelling on the pages in this ticket now;
  inventory everything else in `audit/brand-name-inventory.md` for a
  follow-up PR.
- Local dev is Docker at `localhost:8083` and never goes through
  Bluehost's edge.
- Production troubleshooting (2026-11-01): curl, headless and headed
  Chromium from the dev machine all get the Bluehost/Cloudflare
  challenge. Verify prod with Andrew's own Chrome plus Google tools
  (Search Console URL Inspection, Rich Results Test, PageSpeed
  Insights). No Bluehost IP-allowlist ticket for now.

## Open questions
- AI crawler policy: allow search/user-fetch bots (OAI-SearchBot,
  ChatGPT-User, Claude-SearchBot, Claude-User, PerplexityBot) but block
  training bots (GPTBot, ClaudeBot, Google-Extended)? Or allow all?

## Todo
Branch: `fix/llm-readability`
- [x] Brand-name inventory → `audit/brand-name-inventory.md` (aab08a5)
- [x] Yoast SEO 28.7 (prod version) in local dev via `scripts/seed.sh`,
      pinned with `YOAST_VERSION`, idempotent (verified: second run
      skips). Local `/faq/` now emits Yoast's WebPage/BreadcrumbList/
      WebSite graph. (aab08a5)
- [x] Rewrite `faq.md`: "The reStart" throughout; each answer opens with
      a self-contained sentence; only claims true today. Done except
      "Is The reStart free?" (owner writing it). Claims fixed against
      code: private registries need login + invite (not "anyone with
      the link"); no un-mark or reorder features; account deletion is
      self-service (My Account → Delete account), not email. Dropped 4
      budgeting Qs (article content, not platform FAQ) and merged the
      two duplicate "how do people buy" Qs.
      **Affiliate note:** the plugin converts links to affiliate links
      (`class-affiliate-converter.php`, option
      `restart_registry_affiliate_disclosure`). "We don't take a cut" /
      "no commissions" must not be stated as-is.
      "Is The reStart free?" answer written by owner (discloses
      referral commissions).
- [x] All domains → `.com` (owner decision 2026-11-01): replaced
      `the-restart.co` in 12 source files (legal copy, plugin/theme
      headers, account deactivate/delete emails, lambda metadata);
      rebuilt `style.min.css`. Left `lambda/tests/fixtures/wp-clean.sql`
      (DB dump; regenerate).
- [x] Legal entity → "reStart Group, LLC" in terms + privacy (.md and
      .html, 10 lines; replaced "The Restart Co" and "The Restart.com").
      Footer already correct. Live pages need a manual WP update.
      Savepoint commit: aab08a5 (also covers FAQ copy, .com, Yoast).
- [x] FAQ generator: `theme/scripts/build-faq.js` (`npm run build:faq`)
      builds `faq.html` from `faq.md`; the pattern now reads `faq.html`
      (one source, one generated file). Jest test fails if `faq.html` is
      stale. (2a6309e)
- [x] Schema via Yoast per-piece filters in `theme/functions.php` (not a
      graph-piece class, so it's unit-testable without Yoast loaded):
      `wpseo_schema_webpage` adds FAQPage + 17 Questions on /faq/ only;
      `wpseo_schema_organization` / `_website` set name "The reStart",
      legalName "reStart Group, LLC", alternateName list. 8 PHPUnit
      tests. Verified against real Yoast 28.7 locally. (a1355cb)
- [x] Tests: theme PHP 53/53, theme JS 94/94, plugin PHP 325/325.
      phpcs: errors at baseline (6); +1 warning (file_get_contents on a
      local theme file in faq-content.php, false positive, left as is).
- [ ] (User, live) Update FAQ page content (paste faq.html in code
      editor), Terms + Privacy pages, Site Title → "The reStart"
- [ ] (User, live) Yoast → Site representation: Organization, name
      "The reStart", **and a logo** (Yoast omits Organization without
      one); Yoast llms.txt settings to include `/faq/`
- [ ] (User) After deploy: Rich Results Test on /faq/ (FAQPage valid)
- [ ] (User) Search Console URL Inspection on `/` and `/faq/`
- [ ] (User) Bluehost support ticket re: AI crawler block, if wanted

---

# Plan: Minify JS/CSS assets to speed LCP

## Problem
Neither `plugin/` nor `theme/` has a build step — all JS/CSS is enqueued
unminified straight from source. Assets that load on every front-end page:
`theme/assets/js/nav-user-state.js` (8K), `contact-modal.js` (8K),
`header-current-nav.js` (4K), `theme/style.css` (32K). Registry pages add
`plugin/public/js/restart-registry-public.js` (64K) and
`restart-registry-public.css` (48K), also unminified. Google Fonts is
enqueued as a render-blocking `<link>` with no `preconnect` hint, adding a
DNS+TLS round trip before the font request even starts.

## Approach
1. Add `terser` (JS) and `clean-css-cli` (CSS) as devDependencies in both
   `plugin/package.json` and `theme/package.json`.
2. Add an npm `build` script to each that emits `*.min.js` / `*.min.css`
   next to each source file (standard WP convention).
3. Update PHP enqueue calls (`class-restart-registry-public.php`,
   `class-restart-registry-admin.php`, `theme/functions.php`) to load the
   `.min` file, falling back to the unminified source when
   `SCRIPT_DEBUG` is true (matches WP core's own convention, so local dev
   with `SCRIPT_DEBUG` on still serves readable files).
4. Add `plugin-build-assets` / `theme-build-assets` Makefile targets (and a
   top-level `build-assets` target) so this is a repeatable, documented
   step — not a manual one-off.
5. Add `<link rel="preconnect">` for `fonts.googleapis.com` and
   `fonts.gstatic.com` in `theme/functions.php`'s font enqueue, ahead of
   the stylesheet tag.
6. Commit both the source and the generated `.min` files (no CI build step
   exists yet, so the built files must be checked in to take effect in
   production).

## Out of scope
- Server-level gzip/brotli compression (Bluehost hosting config, not code).
- Bundling/concatenating files across plugin+theme (kept minification
  per-file to keep the diff small and avoid changing load order/handles).
- Converting to a webpack/esbuild pipeline — terser/clean-css CLI is
  enough for this asset volume and keeps the build simple.

## Todo
- [x] Add terser + clean-css to plugin/package.json, theme/package.json —
      via `scripts/build-assets.js` in each (terser for JS, clean-css lib
      for CSS; style.css header comment preserved in style.min.css since
      WP reads it for theme identification)
- [x] Add `build` npm script to each (minify js/*.js, css/*.css → .min)
- [x] Generate .min.js/.min.css for all current assets
- [x] Update plugin enqueue calls to use .min with SCRIPT_DEBUG fallback
      (public + admin + TinyMCE plugin script)
- [x] Update theme enqueue calls to use .min with SCRIPT_DEBUG fallback
      (style.css, header-current-nav, nav-user-state, start-registry,
      auth, contact-modal) via shared `restart_asset_suffix()` helper
- [x] Add preconnect hints for Google Fonts (fonts.googleapis.com,
      fonts.gstatic.com)
- [x] Add Makefile build-assets targets (plugin/theme/top-level)
- [x] Verify: `make plugin-test-php`/`theme-test-php`/`npm test` (both
      packages) all pass; phpcs error counts unchanged vs. pre-change
      baseline (no new lint debt introduced)
- [ ] Commit the source + generated `.min` files (holding for explicit
      go-ahead — not committed yet)

## Follow-up: prove minified builds are functionally identical, wire into release
Requested after initial review. Two asks: (1) a reliable way to confirm the
`.min` builds behave the same as source, (2) make releases always rebuild +
verify minified assets rather than relying on whoever ran `npm run build`
last.

### JS parity
- [x] `tests/js/require-source.js` (plugin + theme) — `requireScript(dir,
      relPath)` swaps to the `.min.js` sibling when `ASSET_BUILD=min` is set
- [x] Updated all 9 test files that `require()` a minified-in-scope script
      to go through the helper instead of a hardcoded path
- [x] `npm run test:min` (both packages) — `pretest:min` rebuilds assets,
      then runs the *same* Jest suite against the `.min` build
- [x] Sanity-checked the harness is real: corrupted a `.min.js` file by hand
      → `test:min` failed with 31/31 tests red; restored → green again

### CSS parity
- [x] `scripts/verify-css-parity.js` (plugin + theme, identical copies) —
      parses source + minified CSS with postcss, canonicalizes each
      selector/value the same way clean-css's safe (level 1) transforms do
      (hex shortening, leading-zero stripping, `background:none`→`0 0`,
      `outline:none`→`0`, `font-weight:normal`→`400`, quote/whitespace
      stripping, `*::before`→`::before`), then diffs the resulting
      selector→declarations maps. A byte/text diff was tried first and
      rejected — clean-css's legitimate reordering and value rewrites made
      it unusably noisy (100+ false positives on first run).
- [x] Wired into `build-assets.js`: every CSS minify is verified inline;
      build throws non-zero if any rule doesn't match
- [x] Sanity-checked: hand-changed a color value in a `.min.css` → caught
      immediately; restored → 333/48/202 rules match across all three
      stylesheets

### Tied into releases
- [x] `scripts/bump.sh`: `bump_plugin()` and `bump_theme()` now run
      `make -C plugin/theme test-assets-min` (rebuild + JS min-parity tests
      + CSS parity check) before `git add`/commit/tag, and add the
      regenerated `.min` files to the bump commit. `set -euo pipefail`
      means a failed rebuild or parity check aborts the release before
      anything is committed or tagged.
- [ ] Not dry-run end-to-end (would create a real commit/tag on this repo)
      — verified the `make -C plugin/theme test-assets-min` step directly
      and `bash -n`'d the script; suggest testing the full `release-*`
      flow once on a throwaway branch before trusting it in anger

---

# Plan: Local dev environment fixes (upload limits, Makefile, docs)

## Done (merged)
- [x] Raise local dev upload limits to 64M — `client_max_body_size` in both nginx
      configs + `uploads.ini` (upload_max_filesize/post_max_size) mounted into
      the WordPress container. PR #93, commit `db1b470`.
- [x] Fix Makefile lint/test targets — `phpcs.xml.dist` for plugin/theme
      (WordPress standard, formatting sniffs excluded, vendor/node_modules
      skipped), `lint` runs all three linters and reports failures at the end,
      `lambda-test` calls pytest directly, lambda `ruff`/`mypy` added as dev
      deps. PR #94, commit `8f1fa97`.
- [x] Removed custom source-built PHP (`/usr/local/bin/php`), installed
      `php8.5-cli`, `php8.5-mbstring`, `php8.5-xml` via apt — fixes
      `plugin-test-php` / `theme-test-php` (mbstring/dom/xmlwriter were
      missing). No code change; environment-only, done by Andrew.

## Open (PRs awaiting review)
- [ ] PR #95 — Dockerize `docs`/`docs-build`/`docs-deploy` (new
      `docker/Dockerfile.docs`, `docs-image` Makefile target). Verified
      `docs-build` and `docs` (serve, live reload) locally; `docs-deploy`
      not run (would push to GitHub Pages) — verify after merge.
- [ ] PR #96 — `UV_PROJECT_ENVIRONMENT=/opt/venv` for the `lambda` compose
      service, so `uv sync` doesn't leave a root-owned `.venv` on the host
      bind mount. Verified `typecheck` and `lambda-test` pass with it.

## Still broken / not addressed
- [ ] `make lint` still fails on real findings, left intentionally
      unfixed per Andrew's call:
  - plugin phpcs: WordPress security/escaping sniffs — 211
    `UnsafePrintingFunction`, 75 `MissingUnslash`, 42 `InputNotSanitized`,
    35 `OutputNotEscaped`, plus smaller misc (unused params, post-increment
    style, etc.)
  - theme phpcs: a couple of unused-parameter findings
  - lambda ruff: 159 errors, 109 auto-fixable with `--fix`
- [ ] `make typecheck` (lambda mypy): 4 errors in 3 files — an implicit-
      Optional default in `app/routes/items.py:34`, and missing stubs for
      `wp_python.exceptions` in `app/routes/registry.py:20`.
- [ ] `docs-screenshots` Makefile target — added `npx playwright install
      --with-deps` but never exercised end-to-end.

---

# Plan: User notes field on registry items (GH #22)

## What
Add a `notes` field to registry items — separate from `description` (scraper-owned). `notes` is free text written by the registry owner (e.g. "size medium please", "any color is fine") and is visible to gift-givers.

## Scope

**Lambda** — migration v5 (`notes TEXT`), add `notes` to models and INSERT/UPDATE routes  
**Plugin PHP** — AJAX handlers pass `notes`; add-item form + edit modal wire to `notes`; render notes in owner row + guest card  
**Plugin JS** — send/read `notes` field; item detail modal shows notes  

## Todo
- [x] Lambda: migration v5 — `ALTER TABLE items ADD COLUMN notes TEXT`
- [x] Lambda: add `notes` to `ItemBase`, `ItemUpdate`, `ItemPublic` models
- [x] Lambda: update `row_to_item()` and `create_item()` INSERT in routes/items.py
- [x] Lambda: add `notes` tests (29/29 pass)
- [x] Plugin PHP: `ajax_add_item()` — read `notes` from `$_POST`
- [x] Plugin PHP: `ajax_update_item()` — read `notes` from `$_POST`
- [x] Plugin PHP: `add_item()` controller — pass `notes` in `$lambda_data`
- [x] Plugin PHP: `update_item()` controller — pass `notes` in `$update`
- [x] Plugin PHP: add-item form — change description input to notes (keep hidden description for scraper)
- [x] Plugin PHP: edit modal — change description input to notes
- [x] Plugin PHP: `render_item_row()` — show notes, add `data-notes` attr
- [x] Plugin PHP: `render_item_card()` — show notes, add `data-notes` attr
- [x] Plugin JS: fetch-url keeps populating hidden `#rr-item-description`
- [x] Plugin JS: add-item submit sends `notes`
- [x] Plugin JS: edit modal open reads `data-notes` → `#rr-edit-item-notes`
- [x] Plugin JS: edit-item submit sends `notes`
- [x] Plugin JS: item detail modal shows notes
- [x] Plugin JS tests: update for notes field (17/17 pass)
- [x] Close GH #22

---

# Plan: Admin UI for custom affiliate retailers (GH #25)

## What
Add a "Custom Retailers" section to the Affiliate Settings admin page so new affiliate retailers can be added without touching PHP.

## What already exists
- `class-affiliate-converter.php` — 10 hard-coded retailers; already calls `apply_filters('restart_registry_affiliate_configs', $defaults)` at the end of `get_affiliate_configs()`, giving us a clean merge point.
- `class-restart-registry-admin.php` — `display_affiliates_page()` renders the affiliate settings form; `register_settings()` registers WP options; the page is at `restart-registry-affiliates`.
- `restart-registry-admin.js` — jQuery AJAX handlers for Lambda test + re-convert; pattern to follow for dynamic row JS.
- Main plugin class initialises hooks in `includes/class-restart-registry.php`.

## Storage
- WP option `restart_registry_custom_retailers` — serialized PHP array of retailer rows.
- Each row: `name` (string), `domains` (comma-separated string), `template` (URL with `{url}`, `{affiliate_id}`, `{merchant_id}` placeholders), `affiliate_id` (string), `merchant_id` (string, optional).

## Converter integration
- In `class-restart-registry.php` `run()`, register a callback on `restart_registry_affiliate_configs` that reads `restart_registry_custom_retailers` from the DB and appends custom entries to the config array (skipping keys that already exist, so built-ins take precedence on key collisions).
- Custom entries get a `url_template` key. In `generate_affiliate_url()`, detect `url_template` presence and call a new `generate_custom_affiliate()` method.
- `generate_custom_affiliate()`: str_replace `{url}` → `urlencode($url)`, `{affiliate_id}` → `affiliate_id`, `{merchant_id}` → `merchant_id` in the template; return raw URL if template or affiliate_id is empty.

## Admin UI
- In `register_settings()`: register `restart_registry_custom_retailers` with a `sanitize_callback` that validates/sanitizes each row (strip tags, esc_url_raw on template, etc.) and re-indexes the array.
- In `display_affiliates_page()`: add a "Custom Retailers" section below the existing settings form (before the Re-convert section). The section has a `<form action="options.php">` that submits `restart_registry_custom_retailers[i][name]`, `[domains]`, `[template]`, `[affiliate_id]`, `[merchant_id]` fields.
- Rendered as a table with one row per saved retailer + a blank "add" row template hidden in the DOM. "Add Retailer" button clones and appends the template. Each row has a "Remove" button.
- JS re-indexes the `[i]` placeholder on every add/remove so PHP receives a clean 0-indexed array.

## Scope
- Only `plugin/` files touched (no lambda, no theme).
- Built-in retailers are untouched.

## Todo
- [x] Branch: `feat/custom-affiliate-retailers`
- [x] `class-restart-registry.php` — add `restart_registry_affiliate_configs` filter callback to merge custom retailers
- [x] `class-affiliate-converter.php` — add `generate_custom_affiliate()` method; route to it when `url_template` key present
- [x] `class-restart-registry-admin.php` — register `restart_registry_custom_retailers` option with sanitize callback
- [x] `class-restart-registry-admin.php` — render Custom Retailers table section in `display_affiliates_page()`
- [x] `restart-registry-admin.js` — add/remove row logic + index renumbering
- [x] Tests: converter (5 cases) + admin sanitize (8 cases), 115/115 pass
- [x] Manual test: add a custom retailer row, save, add an item URL matching its domain, confirm affiliate URL is built from template
- [x] Close GH #25

---

# Plan: Archive and delete registry (GH #23)

## What
Let owners archive (soft-disable) or permanently delete their registry from the settings panel.

## What already exists
- `delete_registry()` (controller:272) — deletes Lambda items + WP post. Already correct, just needs an AJAX handler wired up.
- `update_registry()` handles `post_status` changes — archive can extend this pattern.
- `can_view_registry()` (controller:594) — only grants access to `publish` / owner / admin / invitee. A custom archived status is automatically hidden from public without any extra guards.
- `get_user_registry()` searches `['publish','private','draft']` — archived will be excluded automatically.
- `get_registry_by_share_key()` searches `['publish','private']` — archived returns a `not_found` WP_Error; we'll intercept and return a specific `registry_archived` error instead to show a better message.

## Archive strategy
Register a custom `restart-archived` post status on `init`. Items and purchase messages are preserved. The registry URL shows "This registry is no longer active" instead of a generic 404.

## Scope

### 1. Main plugin class — register post status
- `register_post_status('restart-archived', [...])` on the `init` hook in `class-restart-registry.php`.

### 2. Controller
- `archive_registry(int $registry_id): bool` — sets `post_status = 'restart-archived'`, forces `is_public = false` first.
- `restore_registry(int $registry_id): bool` — sets `post_status = 'private'`.
- `get_user_archived_registries(int $user_id): array` — fetches registries with `post_status = 'restart-archived'` for the user, returns array of slim registry arrays (no Lambda round-trip needed).
- `get_registry_by_share_key()`: when `get_posts(['publish','private'])` returns empty, do a second lookup with `post_status = 'restart-archived'`; if found, return `WP_Error('registry_archived')`.

### 3. AJAX handlers (public class)
- `ajax_archive_registry()` — action `restart_registry_archive`. Auth: owner only.
- `ajax_restore_registry()` — action `restart_registry_restore`. Auth: owner only.
- `ajax_delete_registry()` — action `restart_registry_delete`. Auth: owner only. Requires `confirm=1` in payload.

### 4. UI (public class + CSS)
**Settings modal** — add two buttons below existing settings:
- "Archive Registry" (secondary) — opens archive confirm modal.
- "Delete Registry" (danger/ghost) — opens delete confirm modal.

**Archive confirm modal** — brief explanation ("Your registry will be hidden. Items and messages are preserved. You can restore it any time.") + confirm button.

**Delete confirm modal** — stronger warning ("This cannot be undone. All items and data will be permanently removed.") + checkbox "I understand this is permanent" that enables the confirm button.

**My Account / My Registries** — below the active registry, add an "Archived Registries" section (collapsed by default) listing archived registries with a Restore button per row.

**Archived registry URL** — `render_registry_view_html()` / `render_registry_view()`: detect `registry_archived` WP_Error from `get_registry_by_share_key()` and render a "This registry is no longer active" message instead of the generic "not found" error.

## What's NOT in scope
- Bulk archive/delete
- Admin-triggered archive (owners only, for now)
- Auto-purge of archived registries after N days

## Todo
- [x] Branch: `feat/archive-delete-registry`
- [x] Main class: register `restart-archived` post status
- [x] Controller: `archive_registry()`, `restore_registry()`, `get_user_archived_registries()`
- [x] Controller: `get_registry_by_share_key()` — detect archived, return `registry_archived` error
- [x] Tests: archive/restore/delete/archived-url
- [x] Public class: `ajax_archive_registry()`, `ajax_restore_registry()`, `ajax_delete_registry()`
- [x] Public class: archive + delete buttons in settings modal
- [x] Public class: archive confirm modal
- [x] Public class: delete confirm modal with checkbox gate
- [x] Public class: archived registries section in My Account
- [x] Public class: "no longer active" message for archived URL
- [x] CSS: archive/delete button styles, archived section, confirm modals
- [x] Close GH #23

---

# Plan: Purchase message board (GH #16)

## What
When a gift-giver marks an item as purchased they can leave a name and note. Currently those fields are captured in the modal and emailed to the owner, then discarded — nothing is stored. This feature persists the messages and surfaces them in a message board section on the owner's registry view.

## What already exists
- `mark_item_purchased()` (controller:391) already accepts `purchaser_name` and `purchaser_note`
- The mark-purchased modal (public.php:843) already has both input fields
- `ajax_mark_purchased()` already reads and passes both fields through to the controller
- `send_purchase_notification()` already includes the note in the email

## Storage decision
**Post meta on the registry post** (`restart_purchase_messages`): JSON array of message objects. Consistent with how `restart_invitees` and `restart_item_ids` are stored. No Lambda schema change needed. Item data (name, image_url, description) is available at purchase time in the controller and is snapshotted into the record so the message board doesn't need a Lambda round-trip to render.

Each record:
```json
{
  "item_id": 42,
  "item_name": "Chef's Knife",
  "item_image_url": "https://...",
  "item_description": "High-carbon stainless steel...",
  "purchaser_name": "Aunt Carol",
  "purchaser_note": "Hope this helps with the new kitchen!",
  "timestamp": 1715000000
}
```

Only records with a non-empty `purchaser_note` are stored (name-only purchase notifications stay email-only).

## Scope

### 1. Controller — persist message on purchase
- In `mark_item_purchased()`: after the Lambda update succeeds, if `$purchaser_note` is non-empty, append a record to `restart_purchase_messages` post meta on the registry post.
- New method `get_purchase_messages(int $registry_id): array` — returns the stored array, newest first.

### 2. Public class — message board section
- In the owner registry view, below the item list, render a `<div class="rr-message-board">` section.
- Only rendered when `get_purchase_messages()` returns at least one record.
- Each card shows:
  - Item thumbnail (from `item_image_url`)
  - Item name and description
  - Purchaser name (falls back to "Someone" if empty)
  - Date (formatted from `timestamp`)
  - Note text
- Section is owner-only — not rendered in the guest/invitee view.

### 3. CSS
- Message board section and card styles (consistent with existing `.rr-*` design system).

## What's NOT in scope
- Editing or deleting individual messages (future)
- Anonymous toggle for message board (the existing `is_anonymous` field suppresses the name in the email; same logic applies here — name shows as "Someone")
- Pagination (message counts will be small)

## Todo
- [x] Branch: `feat/purchase-message-board` (1184371)
- [x] Controller: persist message in `mark_item_purchased()` (1184371)
- [x] Controller: `get_purchase_messages()` method (1184371)
- [x] Controller test: message is stored; empty note produces no record (1184371)
- [x] Public class: message board section in owner view (1184371)
- [x] Public class: confirm board absent from guest view — in render_manage_registry() only, not render_registry_view_html()
- [x] CSS: message board and card styles (1184371)
- [x] Close GH #16

---

# Plan: 18-item backlog (multi-PR)

This is too big for one PR — it spans CSS one-liners, schema additions, new modal UIs, and a price-scraping subsystem. Proposed staging below; sequence is rough — items can move between phases if dependencies show up.

## Inventory + classification

| # | Item | Surface | Size | Phase |
|---|---|---|---|---|
| 1 | Footer copyright: © + year + "ReStart Group, LLC" | theme | XS | A |
| 2 | Archive hero/CTA: -1/4 height | theme CSS | XS | A |
| 3 | "Your Items" → "My Items" | plugin | XS | A |
| 4 | Single article: center category vertically with title+date | theme | XS | A |
| 5 | Single article: scale comments down by half | theme | XS | A |
| 6 | Single article: category currently left-justified — see #4 | theme | — | A |
| 7 | Public label + toggle: align same line | plugin CSS | XS | A |
| 8 | Share + Settings buttons too wide on mobile | plugin CSS | XS | A |
| 9 | Add labels to event type + date on registry single | plugin | XS | A |
| 10 | Description placeholder text on registries with no story | plugin | XS | A |
| 11 | Background images on 9 pages (`category/articles`, `guides/gifts`, `guides/favorites`, `registry`, `about-us`, `start-a-registry`, `terms-and-conditions`, `privacy-policy`, single article) | theme | M | B |
| 12 | Move notification prefs from single registry → /my-account/ | plugin + theme | M | C |
| 13 | "Manage Invitees" modal in owner registry view | plugin (data exists, needs UI) | M | C |
| 14 | Public toggle tooltip → modal with explanation | plugin | S | C |
| 15 | "Fulfilled" checkbox in owner row + edit modal | plugin (UI + maybe schema) | S | C |
| 16 | Remove "Image URL" from item edit modal | plugin | XS | C |
| 17 | Call out item notes/descriptions in item listings | plugin | S | C |
| 18 | Optional registry hero image | lambda + plugin + theme | M | D |
| 19 | Optional recipient/divorcee fields (when creator ≠ recipient) | lambda + plugin + theme | M | D |
| 20 | Price scraping from URL + scheduled refresh + admin trigger | lambda (scraper) + plugin (admin UI + schedule) | L | E |
| 21 | Auto-mark item purchased after gift-giver completes checkout (currently manual — purchaser must return to site and click "purchased") | plugin + lambda | M | F |

(I split #4 and #6 because you listed them separately; they're the same fix — single article category alignment.)

## Phases (one PR each)

### Phase A — quick wins (CSS + copy)
Items 1–10. Pure presentation/text. No schema, no new files of substance. Single PR, atomic commits per item. ~30–45 min of work.

### Phase B — page background images
Item 11. Pick a fitting image per page from `theme/assets/background_images/`, add a hero/cover block to each template (or use a CSS `background-image` on the page wrapper). Theme version bump, atomic commit per page. ~60 min.

### Phase C — registry UX features (plugin-only, no schema)
Items 12–17. All bounded to plugin markup + plugin CSS + small JS. Builds on existing data shapes (invitees already exist; fulfilled = derivable from `quantity_purchased >= quantity_needed`, but might warrant an explicit field — see decision below). Single PR with atomic commits. ~2–3 hrs.

### Phase D — registry schema additions (lambda + plugin + theme)
Items 18, 19. Adds optional fields to the registry model + start-a-registry form + display in single registry. Lambda model migration, schema test additions, plugin save/render code, theme display.

Sub-decisions (#18 and #19) live below. ~3–4 hrs.

### Phase E — price scraping subsystem
Item 20 only. Its own architectural plan. Touches:
- Lambda: scraping fn (per-retailer parsers, fallback strategies), scheduled task runner
- Plugin admin: manual "Refresh prices" button, schedule UI
- DB: price_last_checked_at column
- Auth/rate-limit considerations for scraping

This deserves its own /plan-eng-review pass. I'd rather not touch it in the same PR as #18/#19. Estimating ~1 day of focused work for a working v1, plus follow-up for retailer coverage.

## Decisions (locked)

1. **Fulfilled (item 15)**: derive from quantities + a "no more needed" override that clamps `quantity_needed` down to `quantity_purchased`.
2. **Public toggle (item 14)**: ⓘ icon next to toggle; hover tooltip; click opens modal with detail.
3. **Registry hero image (item 18)**: WP media-library upload via the CPT's `thumbnail` support, **with a size limit** (TBD per Phase D — propose 5 MB).
4. **Recipient fields (item 19)**: `recipient_name`, `recipient_relationship`, **`recipient_email` (optional)**, `is_for_self` (bool).
5. **Background images (item 11)**: pick by judgment, **skip `bg-yellow*`** (clashes with palette).
6. **Price scraping (item 20)**: defer to a later /plan-eng-review session.
7. **PR cadence**: four PRs (A / B / C / D).

## What I'm not asking about (judgment calls I'll just make)

- Specific copy for placeholders (description, fulfilled labels, modal body text) — I'll write it; you can edit.
- Specific CSS values (heights, spacings, breakpoints) — same.
- Whether to use a `<details>` element or custom modal markup for the public-toggle tooltip — I'll pick the lightest option that fits.
- Where to mount the "Manage Invitees" trigger — I'll put it in the existing toolbar next to Share / Settings.

---

## Todo (filled in once decisions land)

- [x] Decisions 1–7 confirmed.
- [x] Phase A PR (items 1–10).
- [x] Phase B PR (item 11).
- [x] Phase C PR (items 12–17).
- [x] Phase D PR (items 18–19).
- [x] Phase E plan + PR (item 20).

---

# Research: Scraper UA matrix + stable data sources (GH #31)

## What
Issue #31 asks for two things:
1. **Part 1** — a UA capability matrix: test all major UA strings against our retailers, build a per-retailer UA config
2. **Part 2** — stable data source research: evaluate affiliate APIs, third-party extractors, headless browser as alternatives to HTML scraping

## Key findings (2026-05-18)

### UA test results

| Retailer | Working UAs | Blocked UAs | Action |
|---|---|---|---|
| Brooklinen | ALL (8/8) | none | No change needed |
| West Elm | **LinkedInBot only** | Chrome, Safari, Firefox, Facebook, Twitter, Google, Bing (all 403) | Switch to LinkedInBot |
| Pottery Barn | **LinkedInBot only** | same | Switch to LinkedInBot |
| Amazon | none | all (CAPTCHA/500) | URL-only path confirmed correct |
| Etsy | inconclusive | all 403/429 from server IP | IP reputation matters as much as UA; migrate to Etsy Open API v3 |

The current scraper uses Chrome desktop UA for West Elm and Pottery Barn → **silently broken** (returns empty strings in production). Fix is immediate: use `LinkedInBot` UA for the Williams-Sonoma family.

### Stable data sources

| Source | Best for | Cost | Viability |
|---|---|---|---|
| **Etsy Open API v3** | Etsy listings | Free (10k req/day, dev account) | ✅ Viable Now |
| **CJ Affiliate GraphQL API** | West Elm, Pottery Barn | Free (publisher account) | ✅ Viable With Work (apply now) |
| **Rakuten** | West Elm, Pottery Barn | Free (publisher account) | ✅ Viable With Work |
| **Amazon Creators API** | Amazon | Free but requires 10 qualifying sales/30 days | ❌ Unreliable for small registry |
| **Scrapfly** (extraction API) | Any URL, anti-bot bypass, structured JSON | ~$30/mo starter | ✅ Best general fallback |
| **Diffbot Product API** | Any product URL, dedicated product model | Free tier (10k/mo) or $299/mo | ✅ Good; free tier tight |
| **Playwright on Lambda** | JS-rendered pages, full browser | ~$6–12/mo compute | ⚠️ High setup cost, moderate bot evasion |
| **Zinc API** | Amazon/Walmart only | $0.01/req | ❌ Wrong retailers |

**Note:** Amazon PA-API 5.0 was deprecated April 30, 2026 and retires May 15, 2026. Any Amazon affiliate integration must target the new **Creators API**.

### Architecture findings (Issue #20 prereqs)

- Lambda backend is **FastAPI + Python + SQLite on EFS** (not DynamoDB). `price_last_checked_at` belongs as a column on the `items` SQLite table.
- Price refresh trigger: EventBridge cron → SQS FIFO (retailer as MessageGroupId) → worker Lambda. Manual "Refresh prices" button in plugin admin writes to the same queue.
- Scraper port: Python port of `class-product-scraper.php` into `lambda/app/services/scraper.py`. Keep PHP for interactive add-item flow; Python owns scheduled refresh.
- Fallback chain for price refresh: Python scraper → Scrapfly (on parse failure) → preserve previous value + mark `price_refresh_status = 'failed'`.

## Immediate actions before Issue #20 implementation

- [x] **Bug fix**: update `class-product-scraper.php` to use `LinkedInBot` UA for `westelm.com` and `potterybarn.com` (and add catch for other Williams-Sonoma domains). This is a production bug, not a feature.
- [x] Apply as CJ Affiliate publisher and apply to West Elm + Pottery Barn programs (async — kicks off the 1-2 week approval clock)
- [x] Apply for Etsy Open API v3 developer account
- [x] Run a 1-day Scrapfly free trial against all 5 retailers to validate extraction accuracy

## Raw data
See `plugin/tests/assets/ua-matrix/` for full JSON results and `summary.md`.

---

# Plan: Phase E — Price refresh subsystem (GH #20)

## Prerequisite
The UA research above (GH #31) must be resolved first. Specifically: LinkedInBot fix deployed, parsing-rules spec locked, Scrapfly/fallback decision made.

## What
Automatically scrape and refresh product prices on registry items so displayed prices stay accurate over time.

## Architecture (confirmed 2026-05-18)

### Data model
Add to `items` SQLite table in Lambda:
```sql
ALTER TABLE items ADD COLUMN price_last_checked_at TIMESTAMP NULL;
ALTER TABLE items ADD COLUMN price_refresh_status TEXT NULL; -- 'ok'|'stale'|'failed'|'anomaly'
ALTER TABLE items ADD COLUMN price_previous REAL NULL;
ALTER TABLE items ADD COLUMN price_refresh_error TEXT NULL;
```
Follow the migration pattern in `lambda/app/database/migrations/__init__.py`.

### Lambda architecture
- **Trigger**: EventBridge cron (hourly) + on-demand from plugin admin button
- **Enqueuer Lambda**: reads items WHERE `price_last_checked_at < now() - 6h`, pushes to SQS FIFO with retailer as MessageGroupId
- **Worker Lambda**: single Lambda with per-retailer routing (not 5 separate Lambdas); port of scraper logic in Python; concurrency capped at 5; 2s sleep between requests per retailer; exponential backoff on 4xx/5xx
- **Fallback chain**: Python scraper → Scrapfly API (on parse failure) → preserve previous + mark failed

### Plugin admin
- REST endpoint: `POST /wp-json/restart/v1/registry/{id}/price-refresh` → 202 Accepted + job_id
- REST endpoint: `GET /wp-json/restart/v1/registry/{id}/price-refresh/{job_id}` → status + per-item results
- Admin UI: "Refresh prices" button + schedule selector (Manual / Weekly / Daily) stored in `restart_price_refresh_schedule` post meta
- Owner display: price change callout ("↓ $5 from last week"), stale indicator if >14 days

### Error handling
- **Never replace a known price with a blank** on failure
- Large price delta (>50% change) → anomaly flag, email owner for confirmation, do NOT auto-apply
- Dead URL (404 after 3 retries) → auto-archive item + notify owner

## Scope
- [x] `/plan-eng-review` pass for this architecture before implementation
- [x] Lambda: DB migration (4 new columns on items table)
- [x] Lambda: Python scraper port (`lambda/app/services/scraper.py`)
- [x] Lambda: enqueuer Lambda + SQS FIFO + EventBridge cron (IaC)
- [x] Lambda: worker Lambda with per-retailer routing + anomaly detection
- [x] Plugin: REST endpoints for refresh job status
- [x] Plugin admin: Refresh button + schedule UI
- [x] Plugin admin: per-item price change indicators
- [x] Plugin: owner email notification on price anomaly / dead URL
- [x] Tests
- [x] Close GH #20

---

# Plan: New branding integration

## What
Replace theme logo assets with new professional brand files from `theme/assets/Logo Files/`.
Variant chosen: **Logo 2 "the ReStart"** (lowercase t). Favicon updated too.

## Key technical notes
- All new SVGs contain a `<rect ... style="fill:#fff;"/>` background that must be stripped before use. The header has a dark background and the footer uses CSS `mask` — both break with an opaque white rect.
- New Lettermark SVGs are square (512×512 viewBox); current mobile mark is 36×40 — update header img dimensions to 40×40.
- Five files to swap, all by filename so no template path changes needed (except the img dimensions on the mark).

## File mapping
| New source | Destination |
|---|---|
| `SVG/White/The ReStart Branding_the ReStart-Logo 2-White.svg` | `assets/logo-light.svg` |
| `SVG/White/The ReStart Branding_Lettermark-White.svg` | `assets/logo-mark-light.svg` |
| `SVG/Blue Green/The ReStart Branding_The reStart-Logo 2-Blue Green.svg` | `assets/logo.svg` |
| `SVG/Blue Green/The ReStart Branding_Lettermark-Blue Green--.svg` | `assets/logo-mark.svg` |
| `SVG/Blue Green/The ReStart Branding_Lettermark-Blue Green--.svg` | `assets/favicon.svg` |

## Todo
- [x] Strip white `<rect>` background from each source SVG and write to destination
- [x] Update `parts/header.html` mark img: `width="36" height="41"` → `width="40" height="40"`
- [x] Verify visually (open site in browser)

---

# Plan: Custom registry edit template in wp-admin

## What
Replace the default WordPress post editor for `restart-registry` posts with a purpose-built admin edit page. Currently the "Edit" link in the All Registries table (`display_registries_page`, line 534) calls `get_edit_post_link()` which drops the admin into the generic WP block editor — useless for managing registry metadata.

## Approach
1. **Filter `get_edit_post_link`** for the `restart-registry` post type to redirect to a new hidden admin page: `admin.php?page=restart-registry-edit&post=ID`.
2. **Register a hidden submenu page** `restart-registry-edit` (parent `restart-registry`, `show_in_menu: false`) that renders the custom template.
3. **Custom edit template** mirrors the frontend `render_manage_registry()` layout exactly — same section order, same CSS class naming — but makes fields editable rather than display-only.

## Layout (mirrors the frontend template section-for-section)

### 1. Toolbar (`rr-toolbar` equivalent)
Replaces the public/private toggle + Share + Settings buttons with:
- Post status selector (`<select>`: Publish / Private / Draft) — maps to the public toggle
- Owner display (`<a>` to user edit screen) — new admin-only element
- **Save Changes** button (submits the form)
- **View Registry** link (opens frontend permalink in new tab)

### 2. Registry header (`rr-registry-header` equivalent)
Editable inline:
- Title: `<input type="text">` (maps to `<h1 class="rr-registry-title">`)
- Recipient: Is-for-self checkbox; if unchecked — name, relationship, email inputs (maps to `<p class="rr-recipient">`)
- Event meta: event type `<input type="text">` + event date `<input type="date">` (maps to `<p class="rr-event-meta">`)

### 3. Hero image (`rr-registry-hero` equivalent)
WP media picker (same pattern as the frontend settings modal hero picker):
- Preview `<img>` if a thumbnail is set; empty placeholder otherwise
- "Choose image" button (opens WP media library)
- "Remove" button (clears the thumbnail)

### 4. Story section (`rr-story` equivalent)
- `<textarea>` for `post_content` with the same `rr-story__heading` label (maps to `<p class="rr-story__text">`)

### 5. Divider + Items section (`rr-items-section` equivalent)
Read-only item table matching the frontend column layout (`rr-items-table`):
- Columns: thumbnail, item name (linked to URL), qty desired, fulfilled status
- Items fetched from Lambda via the controller's `get_registry_items()`
- "No items" placeholder if empty
- Count badge in the heading

### 6. Message board (`rr-message-board` equivalent)
Read-only, matches the frontend card layout exactly:
- Thumbnail, item name, purchaser note, from + date
- Only rendered if messages exist

## Save handling
- Form posts to `admin-post.php` with action `restart_registry_admin_edit`
- Handler in the admin class sanitizes and saves: `post_title`, `post_content`, `post_status`, all meta fields
- Redirect back to the edit page with `?updated=1` on success

## Files touched
- `plugin/admin/class-restart-registry-admin.php` — add filter, register hidden page, add handler, render method
- `plugin/admin/css/restart-registry-admin.css` — two-column edit layout styles

## What's NOT in scope
- Item editing from the admin (that's the frontend's job)
- Invitee add/remove from the admin (owner-only flow)
- Lambda item detail display (names only, no prices/images — avoiding extra Lambda round-trips per page load)

## Todo
- [x] `class-restart-registry-admin.php`: filter `get_edit_post_link` for `restart-registry` post type
- [x] `class-restart-registry-admin.php`: register hidden `restart-registry-edit` submenu page
- [x] `class-restart-registry-admin.php`: `display_registry_edit_page()` render method (two-column layout)
- [x] `class-restart-registry-admin.php`: `handle_registry_edit()` save handler (action `restart_registry_admin_edit`)
- [x] `restart-registry-admin.css`: edit page layout styles
- [x] Manual test: edit a registry, verify all fields save correctly

---

# Plan: Affiliate converter decorator pattern

## What
Add decorator-style methods to `Restart_Registry_Affiliate_Converter` so affiliate link conversion can be applied to a plain URL, the output of a callable, or an HTML string — without instantiating the converter multiple times.

## Approach
1. **`instance(): self`** — static singleton so callers never instantiate directly. Registers WP filters on first call.
2. **`convert_content(string $html): string`** — parses HTML with `DOMDocument`, iterates `<a>` elements, rewrites `href` values through `convert_url()`. Returns the original string untouched if no `<a>` tag is present (fast-path skip).
3. **`wrap(callable $fn, ...$args): string`** — calls `$fn(...$args)`, casts to string, then routes: plain URL (no whitespace + has scheme) → `convert_url()['affiliate_url']`; everything else → `convert_content()`.
4. **`convert_url_string(string $url): string`** — thin public wrapper returning only the affiliate URL string; used as the WP filter callback.
5. **WP filters** registered once in `instance()`:
   - `restart_affiliate_url` — `apply_filters('restart_affiliate_url', $url)` returns the affiliate URL string.
   - `restart_affiliate_content` — `apply_filters('restart_affiliate_content', $html)` returns rewritten HTML.
6. **Clean up callsites** in `class-restart-registry-public.php` — replace the three `require_once + new` patterns with `Restart_Registry_Affiliate_Converter::instance()`.

## DOMDocument fragment strategy
Wrap input in `<html><body>`, load with `LIBXML_COMPACT | LIBXML_NONET | LIBXML_NOERROR`, extract inner HTML by iterating `<body>` child nodes with `saveHTML()`. Avoids regex on content.

## Files touched
- `plugin/includes/class-affiliate-converter.php`
- `plugin/public/class-restart-registry-public.php`

## Todo
- [x] `class-affiliate-converter.php`: add `$instance` static property + `instance()` method with filter registration
- [x] `class-affiliate-converter.php`: add `convert_url_string()` public method
- [x] `class-affiliate-converter.php`: add `convert_content()` using DOMDocument
- [x] `class-affiliate-converter.php`: add `wrap()` callable decorator
- [x] `class-restart-registry-public.php`: replace three inline instantiations with `::instance()`
- [x] Run `make plugin-test-php` and confirm green (229/229 with 15 new decorator tests)
- [x] PR merged

---

# Plan: TinyMCE inserter for `[restart_item]` shortcode

## What
A toolbar button in the Classic Editor that opens a form modal for filling in `[restart_item]` attributes. Colleagues click the button, fill in the fields, click Insert — the shortcode appears at the cursor.

## Approach
- `mce_external_plugins` filter → new `plugin/admin/js/restart-registry-tinymce.js`
- `mce_buttons` filter → add button to toolbar row 1 (post/page screens only)
- TinyMCE plugin JS uses `editor.windowManager.open()` (built-in form modal, no custom CSS) with fields: URL, Title, Price, Image URL(s), Description, Retailer, Notes, Quantity
- Hook registration in `Restart_Registry_Admin::__construct()`

## Files touched
- `plugin/admin/class-restart-registry-admin.php` — two filter hooks
- `plugin/admin/js/restart-registry-tinymce.js` — new file

## Todo
- [x] `class-restart-registry-admin.php`: add `mce_external_plugins` + `mce_buttons` filter hooks
- [x] `restart-registry-tinymce.js`: TinyMCE plugin with `windowManager.open()` form + shortcode builder
- [x] Tests: 10 PHP (filter guards) + 13 JS (form, shortcode builder, validation) — 241/241 PHP, 13/13 JS
- [ ] Manual test: insert a shortcode via the button on a post edit screen

---

# Bug fix: `[restart_item]` image carousel invisible

## Root cause
CSS height chain was broken. `.rr-article-item__media` has `flex: 0 0 220px` (width) with only `min-height: 220px` — no explicit `height`. The `height: 100%` on `.rr-article-item__carousel` and then `.rr-article-item__slides` both resolved to `auto` (CSS only resolves percentage heights against a parent's definite/explicit height, not `min-height`). With all slide `<img>` elements absolutely positioned in a 0px-tall containing block, they were invisible. The carousel area rendered (220px from `min-height`), nav buttons/dots were clickable, but images were 0px tall.

## Fix
- `restart-registry-public.css`: changed `.rr-article-item__slides` from `position: relative; width: 100%; height: 100%` to `position: absolute; inset: 0`. The slides div now fills the carousel via absolute positioning, which correctly uses the carousel's rendered height (220px) as the containing block.
- `class-restart-registry-public.php`: initialized `$add_btn = ''` before the `if (!empty($a['url']))` block to eliminate the undefined-variable PHP notice.

## Todo
- [x] CSS fix — slides div `position: absolute; inset: 0`
- [x] PHP fix — `$add_btn` initialized to `''`
- [x] Tests: 241/241 pass

---

# Plan: Shipping address (GH #15)

## What
Registry owners can optionally save a shipping address to their account. The address is surfaced to invitees on the registry view and surfaced again at purchase time (copy-to-clipboard prompt before the retailer redirect), reducing the friction of gift-givers needing to ask where to ship.

## Storage decision
**Registry post meta** (`restart_shipping_address`): single JSON object on the registry CPT post. This correctly handles the "created for someone else" case — the address belongs to the recipient, not the creator. Sits alongside the existing `restart_recipient_name/email/relationship` fields. Stored as JSON following the same pattern as other registry meta.

```json
{
  "name":        "Alex Rivera",
  "address_1":   "123 Main St",
  "address_2":   "Apt 4B",
  "city":        "Portland",
  "state":       "OR",
  "postal_code": "97205",
  "country":     "US"
}
```

Address is optional — registries without one work exactly as today.

## Scope

### 1. Controller — address CRUD
New methods in `class-restart-registry-controller.php`:
- `save_shipping_address(int $registry_id, array $address): bool` — verifies caller is owner, sanitizes each field, encodes to JSON, calls `update_post_meta()`
- `get_shipping_address(int $registry_id): ?array` — decodes JSON from `restart_shipping_address`; returns `null` if unset
- `delete_shipping_address(int $registry_id): bool` — verifies caller is owner, calls `delete_post_meta()`

### 2. AJAX handlers (public class)
Three new AJAX actions, all requiring `is_user_logged_in()`:
- `restart_save_shipping_address` — accepts `registry_id`; verifies owner; calls `save_shipping_address()`
- `restart_get_shipping_address` — accepts `registry_id`; returns address only to owner or invitee
- `restart_delete_shipping_address` — accepts `registry_id`; verifies owner; calls `delete_shipping_address()`

### 3. Registry settings modal UI
Add an "Address" section inside the existing registry settings modal (owner view):
- If no address saved: empty form + "Save address" button
- If address saved: fields pre-populated + "Update" and "Remove" buttons
- Fields: Name, Address line 1, Address line 2 (optional), City, State, Zip / Postal code, Country
- AJAX-driven; same `rr-notice` feedback pattern as other modal actions

### 4. Registry view — invitee-visible address block
In `render_registry_view_html()` (the invitee/guest view), after the items list:
- Show a `<div class="rr-shipping-address">` block **only if** all three conditions are true:
  1. The registry owner has a saved address
  2. The current user is an authenticated invitee (checked via `is_invitee()`) **or** the owner themselves
  3. The registry is not public (unauthenticated visitors never see it)
- Block shows: label "Ship your gift to:", the formatted address, and a "Copy address" button (JS clipboard copy)

### 5. Purchase flow — copy prompt
In the mark-purchased modal (`render_registry_view_html()` purchase modal), if the registry owner has a shipping address and the current user is an invitee/owner:
- Before the modal's "Open in new tab" / affiliate redirect, show the address with a "Copy address" button
- Label: "Copy the recipient's shipping address before you check out"
- Address is fetched inline (already present in the page markup from step 4 — no extra AJAX call)

### 6. Visibility enforcement
- `get_shipping_address()` is only called server-side after capability checks
- AJAX `restart_get_shipping_address` returns only the current user's own address
- The `rr-shipping-address` block is never rendered in the unauthenticated (`!is_user_logged_in()`) path
- The address is never included in any `wp_localize_script` payload or REST response

## What's NOT in scope
- Shipping address pre-fill via retailer URL params (retailer-specific, unreliable; copy-to-clipboard is the universal fallback)
- Address validation / geocoding
- International address format differences (single `address_1/address_2/city/state/postal_code/country` covers global cases well enough)

## Tests

### Unit — `tests/unit/ShippingAddressTest.php`
- `save_shipping_address()` sanitizes all fields (strips tags, trims whitespace)
- `save_shipping_address()` with empty required fields returns false
- `get_shipping_address()` returns null when meta not set
- `get_shipping_address()` decodes and returns stored JSON
- `delete_shipping_address()` removes the meta key

### Integration — `tests/integration/Controller/ShippingAddressControllerTest.php`
- Owner can save, retrieve, and delete the registry address
- Saving with all required fields passes; missing required fields fail
- Address does not appear in the registry view on the unauthenticated path
- Address appears in the registry view for a valid invitee
- Address does not appear for a non-invitee authenticated user

### JS — `tests/js/registry.test.js` additions
- Settings modal address form: submit sends correct payload to `restart_save_shipping_address`
- Settings modal address form: "Remove" sends `restart_delete_shipping_address` and hides the form
- Purchase modal: copy button writes address to clipboard and shows confirmation feedback
- Copy button absent when no address block present in DOM

## Documentation
- `docs/docs/architecture.md` — add `restart_shipping_address` to the Registry Post Meta section of the data model; note invitee-only visibility rule

## Todo
- [x] Branch: `feat/15-shipping-data` ✓ (already active)
- [x] Controller: `save_shipping_address()`, `get_shipping_address()`, `delete_shipping_address()`
- [x] AJAX: `restart_save_shipping_address`, `restart_delete_shipping_address` handlers
- [x] Settings modal UI: address section (form, pre-populate, update/remove)
- [x] Registry view: `rr-shipping-address` block with invitee guard
- [x] Purchase modal: copy-address prompt before retailer redirect
- [x] CSS: address block, copy button, settings modal address section
- [x] Tests (PHP unit): 7 cases in `ShippingAddressTest.php` (271/271 pass)
- [x] Tests (PHP integration): 5 cases in `ShippingAddressControllerTest.php`
- [x] Tests (JS): 4 cases added to `registry.test.js` (39/39 pass)
- [x] `make plugin-test-php` green (271/271)
- [x] `docs/docs/architecture.md` — update Registry Post Meta section
- [ ] Close GH #15

---

# Roadmap: `[restart_item]` inserter follow-ups

## Fetch-from-URL auto-populate
When a colleague pastes a product URL into the URL field, an AJAX call to the scraper pre-fills Title, Price, Image, Description, and Retailer. Requires a new `wp_ajax_restart_registry_scrape_url` handler wiring the existing PHP scraper.

## Edit existing shortcode in-place
Clicking an already-inserted `[restart_item]` block re-opens the form pre-populated with its current attribute values. Requires parsing the shortcode string back into field values on `editor.on('dblclick')` or via a `nodeChange` handler.


---

# Plan: LLM-powered product scraper extraction

## What

Replace the brittle regex/meta-tag extraction chain in `class-product-scraper.php` with a lightweight LLM call (Claude Haiku) that interprets the fetched HTML and returns structured product data. The network layer (UA selection, Amazon fast-path, HTTP fetch) stays exactly as-is — only the *parsing* step changes.

An Anthropic API key is stored as a WP option and configured in Admin → Gift Registry → Affiliates (alongside the existing Etsy key).

## Why this approach

- Regex chains for `og:title` / `og:image` / JSON-LD break whenever retailers change attribute order or markup — LLM handles any structure
- Price extraction (`/\$/`) grabs the first dollar amount on the page; LLM picks the actual product price
- Per-retailer hardcoding (Etsy, Williams-Sonoma) only needed for UA selection, not parsing
- Haiku costs ~$0.001 per scrape — negligible at registry scale
- Graceful degradation: if API key is not set, fall back to the existing regex path unchanged

## Architecture

### New class: `plugin/includes/class-llm-extractor.php`

`Restart_Registry_LLM_Extractor::extract(string $url, string $html_body): array`

1. Slice the HTML down to just the relevant context:
   - Full `<head>` section (meta tags, title)
   - All `<script type="application/ld+json">` blocks from `<body>`
   - Typically 2–5 KB vs 50–100 KB for the full page
2. Call `https://api.anthropic.com/v1/messages` via `wp_remote_post()` / cURL fallback
   - Model: `claude-haiku-4-5-20251001`
   - Prompt asks for JSON with keys: `name`, `price` (float or null), `image_url`, `description` (≤160 chars)
   - Use a `tool_use` block to get guaranteed-structured output
3. Parse the tool-use response and return `array{name,price,image_url,description}`
4. If API call fails (network error, invalid key, non-200), return an empty array so the caller can fall back

### Modified: `plugin/includes/class-product-scraper.php`

`scrape()` flow becomes:

```
resolve short URLs (a.co) → same as now
Amazon fast-path         → same as now, returns early
select UA                → same as now
http_get()               → same as now

IF anthropic key configured:
    result = LLM_Extractor::extract(url, body)
    if result is non-empty → return result

ELSE (or LLM fallback):
    run existing regex/og:/JSON-LD chain → return result
```

The existing regex chain is preserved verbatim as the fallback.

### Modified: `plugin/admin/class-restart-registry-admin.php`

- `register_settings()`: add `restart_registry_anthropic_api_key` to the `restart_registry_affiliates` group, sanitized with `sanitize_text_field`
- `api_keys_section_callback()` / `api_key_field_callback()`: the Anthropic key field reuses the existing `api_key_field_callback` (same pattern as Etsy key — password input, masked display)
- The settings page already has an "API Keys" section; add the new field there

### No JS changes needed

The scraper is called server-side. The `fetch-url` AJAX path in the public JS is unaffected.

## Test plan

- **Unit**: `tests/unit/LLMExtractorTest.php` — mock `wp_remote_post()`, assert correct slicing of head + LD+JSON, assert parsing of tool-use response, assert empty-array return on API failure
- **Integration**: existing `ProductScraperTest.php` runs unchanged (no API key in CI → exercises regex fallback path)
- **Manual**: configure key in WP Admin, paste a Wayfair / Pottery Barn / Target URL, confirm populated fields

## Out of scope

- Caching LLM results (the existing item-storage layer is the cache)
- Streaming or async extraction
- Any changes to the Lambda backend

## Todo

- [x] `class-llm-extractor.php` — HTML slicing + Anthropic API call + structured output parsing
- [x] `class-product-scraper.php` — wire LLM extractor before regex fallback
- [x] `class-restart-registry-admin.php` — register `restart_registry_anthropic_api_key` setting + add field to API Keys section
- [x] `tests/unit/LLMExtractorTest.php` — 18 unit tests; 259/259 pass
- [ ] Manual QA: test key-not-set path (regex fallback), test key-set path (LLM), test API failure path (fallback)

---

# Plan: Purchase note edit (GH #63)

## What
Four features to improve the purchase note experience:
1. Allow editing a purchase message after posting (within the 5-minute window before the email is sent)
2. Set a 5-minute send delay on email notifications so the poster can edit before delivery
3. Add spell-check to the note textarea
4. Ensure punctuation and special characters are preserved correctly through the full round-trip

## Data model changes

Add four fields to each stored message object:

```json
{
  "id":                 "abc123def456",
  "item_id":            42,
  "item_name":          "Chef's Knife",
  "item_image_url":     "https://...",
  "item_description":   "High-carbon stainless steel...",
  "purchaser_name":     "Aunt Carol",
  "purchaser_note":     "Hope this helps with the new kitchen!",
  "timestamp":          1715000000,
  "edit_token":         "<32-char random string>",
  "edit_token_expires": 1715000300,
  "email_status":       "scheduled"
}
```

- `id` — `uniqid('msg_', true)` — stable key for targeting updates
- `edit_token` — `wp_generate_password(32, false)` — returned to the poster; validated on edit requests
- `edit_token_expires` — `time() + 5 * MINUTE_IN_SECONDS` — server-side expiry guard
- `email_status` — `'scheduled'` → `'sent'` (or `'cancelled'` if cron fires but message was edited)

## Email delay (WP Cron)

Replace the direct `send_purchase_notification()` call in `mark_item_purchased()` with a single-event scheduled 5 minutes out:

```php
wp_schedule_single_event(
    time() + 5 * MINUTE_IN_SECONDS,
    'restart_registry_send_purchase_notification',
    [ $registry_id, $message_id ]
);
```

Register the hook in `Restart_Registry::run()`. The cron callback:
1. Loads the message by `$message_id`
2. If `email_status` is still `'scheduled'`, calls `send_purchase_notification()` and sets `email_status = 'sent'`
3. If `email_status` is `'cancelled'` (poster edited and chose not to resend), skips silently

On edit: cancel the existing scheduled event with `wp_clear_scheduled_hook()`, update the note, reschedule if still within the original 5-minute window (i.e. `edit_token_expires > time()`).

## Edit flow

**Purchaser (unauthenticated) path:**
- After successful purchase AJAX, the response includes `message_id` + `edit_token`
- JS stores both in `sessionStorage` and shows an inline edit form (pre-populated textarea + countdown timer)
- On submit: AJAX to `restart_registry_update_purchase_message` with token
- Server validates token + expiry → updates note + reschedules email
- After timer reaches 0: form is disabled, "Your message has been sent" shown

**Registry owner (authenticated) path:**
- Edit button on each message card in the manage-view message board
- Owner can edit any note (no time restriction — email may have already been sent but owner can still correct the stored note)
- AJAX to same endpoint; auth checked via `is_user_logged_in()` + owner check instead of token

## Spell check

Add `spellcheck="true"` to the `<textarea id="rr-purchaser-note">` in both:
- Public purchase modal (`render_registry_view_html()`)
- Owner manage-view purchase modal (`render_manage_registry()`)

HTML5 native; no library required.

## Special character handling

- Change `json_encode()` in `persist_purchase_message()` and wherever messages are encoded to use `JSON_UNESCAPED_UNICODE` — prevents non-ASCII chars (accented letters, emoji) from being mangled to `\uXXXX` sequences in storage
- Verify all display paths use `esc_html()` (they do — confirmed by exploration)
- Verify email output uses `nl2br()` or equivalent if the note contains newlines (currently plain text, fine as-is)

## Scope

### Files touched
- `plugin/includes/class-restart-registry-controller.php` — add `id/edit_token/edit_token_expires/email_status` to `persist_purchase_message()`; add `update_purchase_message()`; add cron callback; update `json_encode()` flag
- `plugin/includes/class-restart-registry.php` — register cron hook in `run()`
- `plugin/public/class-restart-registry-public.php` — add `ajax_update_purchase_message()`; return `message_id`+`edit_token` in `ajax_mark_purchased()` response; add edit button + modal to message board; add `spellcheck="true"` to both note textareas
- `plugin/public/js/restart-registry-public.js` — store token in sessionStorage; render countdown timer + edit form; wire edit AJAX
- `plugin/public/css/restart-registry-public.css` — edit button, edit form, timer styles

### Out of scope
- Purchaser delete (not requested)
- Owner delete of messages (not requested)
- HTML email format change (email stays plain text)
- Pagination or filtering of the message board

## Todo
- [x] Branch: `feat/63-purchase-note-edit`
- [x] Controller: add `id`, `edit_token`, `edit_token_expires`, `email_status` fields in `persist_purchase_message()`; switch to `JSON_UNESCAPED_UNICODE`
- [x] Controller: add `update_purchase_message(int $registry_id, string $message_id, string $note, ?string $token = null): bool`
- [x] Controller: add `send_scheduled_purchase_notification(int $registry_id, string $message_id)` cron callback
- [x] Main class: register `restart_registry_send_purchase_notification` action hook
- [x] Public class: update `ajax_mark_purchased()` — schedule email via cron instead of direct call; return `message_id` + `edit_token` in success response
- [x] Public class: add `ajax_update_purchase_message()` AJAX handler
- [x] Public class: add `spellcheck="true"` to both purchaser-note textareas
- [x] Public class: add edit button + inline edit form to message board cards (owner view only)
- [x] JS: on purchase success — store `message_id`+`edit_token` in sessionStorage; render edit form + countdown timer
- [x] JS: wire edit form submit → AJAX update; handle timer expiry (disable form)
- [x] JS: wire owner message board edit button → inline edit form
- [x] CSS: edit button, edit form, timer, disabled/sent states
- [x] Tests: new fields persisted correctly; `update_purchase_message()` with valid token; token expiry rejection; owner edit without token; cron callback sends email + marks sent; cron skips if cancelled
- [ ] Close GH #63

---

# Plan: Our Favorites — Good/Better/Best product guide

## What
A new "Our Favorites" page organized by room/category (Living Room, Bathroom, etc.). Within each category, editors list general items (e.g. "Sofa", "Towel Set"); each general item shows three concrete product options — Good / Better / Best — as shoppable cards.

## What already exists (reused, not rebuilt)
- `[restart_item]` shortcode (`class-restart-registry-public.php:1712`) — already renders a full product card: image/carousel, price, retailer badge, description, "Shop Now" (affiliate link), "+ Add to My Registry". Explicitly built for "favorites / gift-guide articles."
- TinyMCE "Insert Item" toolbar button (`restart-registry-tinymce.js`) — form modal that builds a `[restart_item]` shortcode from typed fields. No URL-autofill yet (that's an open roadmap item this plan implements).
- `Restart_Registry_Product_Scraper` — scrapes name/price/image/description from a retailer URL.
- `Restart_Registry_Affiliate_Converter::instance()->convert_url()` — converts a URL to an affiliate link when a known retailer.

No new custom post types or taxonomies. This is authored as normal page content (headings + shortcodes) in the block/classic editor, consistent with how `[restart_start_registry]` and other theme shortcodes already work.

## Architecture

### 1. `[restart_item]` — add optional `tier` attribute
When `tier="good"|"better"|"best"` is present, render a compact "column" card variant (sized for a 3-up grid) with a tier badge instead of/alongside the retailer badge. Falls back to the existing full-width article-item styling when `tier` is absent — no change to current usage.

### 2. New enclosing shortcode `[restart_favorites_row title="Sofa"]...[/restart_favorites_row]`
Wraps `do_shortcode($content)` output of its three nested `[restart_item tier="good|better|best" ...]` cards in `<div class="rr-favorites-row">` with an `<h4>` general-item title above a `<div class="rr-favorites-row__cards">` 3-col grid (stacks on mobile).

### 3. Scrape-preview AJAX endpoint
New `wp_ajax_restart_registry_scrape_url` handler (capability-gated to `edit_posts`): calls the existing scraper + affiliate converter, returns `{name, price, image_url, description, retailer}` as JSON. Read-only preview — does not write to Lambda or touch registries. Implements the "Fetch-from-URL auto-populate" roadmap item.

### 4. TinyMCE: new "Insert Favorites Row" toolbar button
Modal with: General Item Title, then three sections (Good / Better / Best), each with a Product URL field + "Fetch" button (calls the new AJAX endpoint, fills title/price/image/retailer/description) plus editable fields. Builds the full `[restart_favorites_row]` block with three nested `[restart_item tier=...]` shortcodes and inserts at cursor.

### 5. New page: `/our-favorites/`
New WordPress Page (title "Our Favorites", `page.html` template) authored with H2 per category (Living Room, Bathroom, ...) followed by one `[restart_favorites_row]` per general item. Homepage "Favorites" card (`front-page.html`) and primary nav updated to point here instead of `/category/guides/favorites/`. The existing category archive/blog templates are left untouched (out of scope — separate "favorites articles" content type, not this guide).

### 6. CSS
`.rr-favorites-row`, `.rr-favorites-row__cards` (3-col grid, stacks on mobile), tier badge styles (`.rr-article-item__tier--good/better/best`) using existing site palette (teal `#47b4b0`, dark `#193540`, yellow `#ebd060`). Exact shades are my call, easy to tweak after.

## What's NOT in scope
- New CPTs/taxonomies for categories or items (decided against — would duplicate the shortcode/scraper system above)
- Migrating or changing the existing `/category/guides/favorites/` blog archive
- Per-category images/icons on the new page (plain H2 headings for v1)

## Deviation from original plan
`ajax_scrape_url` was not built as a new endpoint — discovered `ajax_fetch_url()` / `wp_ajax_restart_registry_fetch_url` already does exactly this (scraper + affiliate convert, JSON response), reused as-is. Only addition: `fetchNonce` added to the `rrAdmin` localized object so the admin-side TinyMCE JS can call it.

Tier vocabulary later changed from good/better/best to **save/spend/splurge** per user request — renamed throughout (shortcode `tier` attribute values, CSS badge classes, TinyMCE modal fields/labels, both test suites). Branch name (`feat/favorites-good-better-best`) and this plan's earlier prose still say good/better/best in places; not worth a mass rewrite, the code and tests are the source of truth.

## Todo
- [x] Branch: `feat/favorites-good-better-best`
- [x] `class-restart-registry-public.php`: add `tier` attribute + column-card variant to `item_shortcode()`
- [x] `class-restart-registry-public.php`: add `restart_favorites_row` enclosing shortcode
- [x] Reuse existing `ajax_fetch_url()` / `wp_ajax_restart_registry_fetch_url` instead of a new endpoint (see deviation note); added `fetchNonce` to `rrAdmin` localize array in `class-restart-registry-admin.php`
- [x] `restart-registry-tinymce.js`: "Insert Favorites Row" button + modal (3x URL/Fetch + fields) + shortcode builder
- [x] `restart-registry-public.css`: `.rr-favorites-row` grid + tier badge styles
- [ ] WP: create "Our Favorites" page at `/our-favorites/`, author category sections (content work, not code — needs wp-admin access, not done by Claude)
- [x] `theme/templates/front-page.html`: update Favorites card link to `/our-favorites/`
- [x] Nav: updated `theme/parts/header.html`, `theme/parts/footer.html`, `theme/patterns/footer-default.php` (all pointed to the old category URL)
- [x] Tests: `tests/unit/FavoritesRowShortcodeTest.php` (9 cases: tier badge rendering, row wrapping/escaping); `tests/unit/TinyMCEInserterTest.php` extended for the new button; `tests/js/restart-registry-tinymce.test.js` extended (17 new cases: modal fields, shortcode builder, fetch button wiring/success/failure)
- [x] `make theme-test` green (45 PHP / 87 JS) and `make plugin-test` green (290 PHP / 99 JS)
- [x] Manual QA on local Docker stack (`make up`, localhost:8083): found and fixed two real bugs (see below); verified final render via screenshot at desktop (1280px, 3-col grid) and mobile (390px, stacks to 1-col) with Shop Now / Add to Registry buttons, tier badges, price, retailer all correct; console clean
- [ ] Close out (link issue/PR once opened)

## Bugs found during manual QA (fixed)

1. **Page template**: the "our-favorites" page the user created in wp-admin had the `category-favorites` template assigned (a query-loop archive template with `inherit:true`), not the default `page.html` template. Result: the page rendered itself as a single-item query-loop card instead of showing editor content — `[restart_favorites_row]` never even had a chance to run. Fixed locally via `wp post meta update 52 _wp_page_template ''` + retitled to "Our Favorites" (was lowercase "our-favorites"). This is a one-time content-setup fix per environment, not a code change — flagging here so the same mistake isn't repeated when the real production page is created.

2. **wpautop corrupting the row's grid** (real code bug, fixed in `class-restart-registry-public.php`): the pre-existing `the_content` filter (priority 8) early-expands `[restart_item]` into raw `<div>` HTML to dodge `make_clickable`. Priority 8 runs before `wpautop` (10), so when 3 `[restart_item]` tags sit back-to-back inside `[restart_favorites_row]`, wpautop saw a run of adjacent divs with no blank-line separation and inserted stray `<p>` tags between them — ballooning `.rr-favorites-row__cards` from 3 children to 9 and breaking the 3-column grid (confirmed via `document.querySelector('.rr-favorites-row__cards').children.length` before/after, and screenshots). Fix: the filter now skips `[restart_item]` occurrences nested inside `[restart_favorites_row]...[/restart_favorites_row]` (left as literal text so `wpautop`'s `shortcode_unautop()` treats the whole row as one standalone shortcode); they're expanded normally at priority 11 instead. New regression test: `tests/unit/FavoritesRowContentFilterTest.php` (5 cases, captures the real registered closure via Brain Monkey and asserts nested items are left untouched while standalone ones still expand).

---

# Plan: Room/tier filters + bulk-add for the Our Favorites page

## What
Add pill-button filters (by room, by tier) to the `/our-favorites/` page, and a "Add all Save/Spend/Splurge items in this room" bulk-add button per room.

## Architecture

### 1. New enclosing shortcode `[restart_favorites_room title="Living Room"]...[/restart_favorites_room]`
Replaces the plain `<h2>Living Room</h2>` heading editors currently type by hand. Wraps a run of `[restart_favorites_row]` blocks and renders:
```html
<section class="rr-favorites-room" data-room="Living Room">
  <div class="rr-favorites-room__header">
    <h2 class="rr-favorites-room__title">Living Room</h2>
    <div class="rr-favorites-room__bulk-actions">
      <button class="rr-bulk-add" data-tier="save">Add all Save items</button>
      <button class="rr-bulk-add" data-tier="spend">Add all Spend items</button>
      <button class="rr-bulk-add" data-tier="splurge">Add all Splurge items</button>
    </div>
  </div>
  <div class="rr-favorites-room__rows">...do_shortcode($content)...</div>
</section>
```
Gives filtering a real DOM boundary (`data-room`) and gives the bulk-add buttons a natural, room-scoped home. Follows the same `the_content` priority-8 protection pattern already built for `[restart_favorites_row]` (nested `[restart_item]`/`[restart_favorites_row]` must stay literal text through that filter — extend the existing preg_split protection to also match `[restart_favorites_room]...[/restart_favorites_room]`).

### 2. `item_shortcode()` — add `data-tier` to the quick-add button
One-line addition: `data-tier="<?php echo esc_attr($tier); ?>"` on the existing `.rr-quick-add` button, so the bulk-add handler can select "all quick-add buttons in this room with data-tier=save" without touching unrelated markup.

### 3. Filter bar (new shortcode `[restart_favorites_filters]`, placed once at the top of the page content by the editor)
Renders empty containers (`<div class="rr-favorites-filters" data-room-pills data-tier-pills>`); JS populates the room pills at runtime by scanning `.rr-favorites-room[data-room]` on the page (so the pill list always matches whatever rooms are actually authored — no hardcoded room list to keep in sync). Tier pills are static (Save/Spend/Splurge, always the same three).

Behavior: pill buttons, multi-select, all-on by default.
- Deselecting a room pill hides that `.rr-favorites-room` section entirely.
- Deselecting a tier pill hides `.rr-article-item--tier[data-tier=X]` cards across all visible rooms (row title stays even if some/all of its cards are hidden — acceptable empty state, no extra handling needed for v1).
- Pure client-side (`display:none` toggling), no page reload, no server round-trip.

### 4. Bulk-add JS
Refactor the existing single-item AJAX call (inline in the `.rr-quick-add` click handler in `restart-registry-public.js`) into a named function `addItemToRegistry(data)` returning a Promise, so both the single button and the new bulk handler share one code path — no duplicated AJAX/error logic.

New click handler for `.rr-bulk-add`:
1. Not logged in → open the existing `rr-qa-auth-modal` (same one the single button uses), stop.
2. Logged in, no registry → open the existing `rr-qa-no-registry-modal`, stop.
3. Logged in with a registry → collect all `.rr-quick-add[data-tier="<tier>"]` buttons within the closest `.rr-favorites-room`, call `addItemToRegistry()` for each (sequential, small stagger to avoid hammering the endpoint), track success/failure, update button text to a summary ("Added 3 items" / "Added 2 of 3 — 1 failed") matching the existing visual feedback pattern (temporary text swap + `--added` class, revert after ~2.5s).

### 5. TinyMCE
New "Insert Favorites Room" button: inserts an empty `[restart_favorites_room title="..."][/restart_favorites_room]` shell (title prompted via a small modal, same pattern as other buttons) that the editor then fills in by using the existing "Insert Favorites Row" button between the tags. New "Insert Favorites Filters" button: inserts the bare `[restart_favorites_filters]` shortcode (no modal needed, self-closing, no attributes).

### 6. CSS
`.rr-favorites-room` header layout (title + bulk-action buttons, wraps on mobile), `.rr-bulk-add` button style (secondary, consistent with existing `.rr-button-secondary`), `.rr-favorites-filters` pill-button bar (room pills row + tier pills row, active/inactive states using the existing teal/dark palette).

## What's NOT in scope
- Persisting filter state (URL params, localStorage) — resets on page reload, v1 is session-only
- Server-side filtering/pagination — page is expected to stay small enough for a pure client-side approach
- Undo for bulk-add (matches existing single-add behavior, which also has no undo)
- Migrating the room shortcode's existing behavior to also affect `/category/guides/favorites/` (unrelated, untouched)

## Manual re-authoring required
The one sample room already on the local `/our-favorites/` page (`Living Room` / `Sofa`) needs to be rewritten to use `[restart_favorites_room]` instead of the plain `<h2>` — will do this as part of manual QA, same as last time.

## Deviation from original plan
The `the_content` priority-8 protection regex did **not** need extending for `[restart_favorites_room]`. It already matches `[restart_favorites_row]...[/restart_favorites_row]` anywhere in the content string regardless of what wraps it, so nested `[restart_item]` tags stay protected transitively through any depth of `[restart_favorites_room]` nesting. Confirmed via live QA (`.rr-favorites-row__cards` children count == 5, matching the known-correct 3-cards + 2-modals shape, no stray `<p>` corruption) — no code change was needed there.

## Todo
- [x] Branch: `feat/favorites-filters-bulk-add`
- [x] `class-restart-registry-public.php`: add `restart_favorites_room` enclosing shortcode
- [x] `class-restart-registry-public.php`: add `restart_favorites_filters` shortcode (static container markup)
- [x] `class-restart-registry-public.php`: add `data-tier` attribute to the `.rr-quick-add` button and the `.rr-article-item--tier` card wrapper in `item_shortcode()` (card wrapper needed too, for the tier-pill filter to hide whole cards)
- [x] `class-restart-registry-public.php`: confirmed existing `the_content` priority-8 protection regex already covers nesting inside `[restart_favorites_room]` — no change needed (see deviation note)
- [x] `restart-registry-public.js`: extract `addItemToRegistry(data)` helper from the existing `.rr-quick-add` handler
- [x] `restart-registry-public.js`: `.rr-bulk-add` click handler (auth/no-registry guard, sequential add loop, summary feedback)
- [x] `restart-registry-public.js`: filter bar — populate room pills from DOM, wire tier pills (static), toggle visibility on click
- [x] `restart-registry-tinymce.js`: "Insert Favorites Room" button (title-prompt modal, inserts shell) + "Insert Favorites Filters" button (no modal, inserts bare shortcode)
- [x] `restart-registry-public.css`: room header layout, bulk-add button style, filter pill bar
- [x] Tests: `FavoritesRowShortcodeTest.php` extended (19 total: tier `data-tier`, room shortcode, filters shortcode); `TinyMCEInserterTest.php` extended for the two new buttons; `restart-registry-tinymce.test.js` extended (33 total: room/filters button tests); new `restart-registry-favorites-public.test.js` (18 tests: filter pill toggling scoped correctly across rooms, bulk-add auth/no-registry guards, bulk-add success/partial-failure summary + room-scoping + already-added skip, single quick-add regression checks)
- [x] `make theme-test` and `make plugin-test` green (305 PHP / 124 JS plugin; 45 PHP / 87 JS theme)
- [x] Manual QA on local Docker stack: re-authored the sample content with two rooms (Living Room, Bathroom) using `[restart_favorites_room]` + `[restart_favorites_filters]`; verified room-pill filtering (hides section), tier-pill filtering (hides matching cards across all rooms), and bulk-add end-to-end logged out (auth modal with correct item count) and logged in with a real registry (items actually added via the live AJAX endpoint, confirmed via button state + screenshots) at desktop and mobile widths
- [ ] Close out (link issue/PR once opened)
- [ ] Close out (link issue/PR once opened)

---

# Favorites Guide Builder Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace hand-typed nested `[restart_favorites_room]`/`[restart_favorites_row]`/`[restart_item]`/`[restart_favorites_filters]` shortcode text with four native Gutenberg blocks (Room/Row/Item/Filters), so editors build the Our Favorites page structure graphically in the block editor instead of writing bracket syntax by hand.

**Architecture:** Extract the four shortcode callbacks' rendering logic into a new static `Restart_Registry_Favorites_Renderer` class shared by both the legacy shortcodes (kept, as thin wrappers, for backward compat) and four new blocks (`restart-registry/favorites-room` → InnerBlocks → `favorites-row` → InnerBlocks → `favorites-item`, plus standalone `favorites-filters`). Blocks are registered via `block.json` + `render.php` (WP 6.9's native dynamic-block mechanism, no build step) and one hand-written `public/blocks/index.js` (plain JS against the `wp.blocks`/`wp.element`/`wp.blockEditor`/`wp.components` globals WP already loads — no bundler, no React/JSX). A WP-CLI command migrates the existing `/our-favorites` page's shortcode content into native block markup in place.

**Tech Stack:** PHP 8.5 (WordPress 6.9.1, PHPUnit 12 + Brain\Monkey for tests), vanilla JS (Jest/jsdom for tests, no build tooling), WP-CLI.

**Spec:** `docs/superpowers/specs/2026-09-07-favorites-guide-builder-design.md`

## Global Constraints

- No new CPT, no postmeta JSON, no embedding shortcode — content lives directly in the Page's `post_content` as native block markup.
- The four legacy shortcodes (`restart_item`, `restart_favorites_row`, `restart_favorites_room`, `restart_favorites_filters`) stay registered and functional — never remove `add_shortcode()` calls for them.
- No Gutenberg build tooling (`@wordpress/scripts`, webpack, JSX) — plain JS only, matching the rest of this codebase.
- `tier` is constrained to `save`/`spend`/`splurge` everywhere (enum, not free text).
- `images` is always an array in the new code paths (the old shortcode's comma-split-string convention stays only inside `item_shortcode()`'s own attribute parsing, never in `Restart_Registry_Favorites_Renderer`).
- Every task must leave `make plugin-test-php` and `make plugin-test-js` green before moving to the next task.

---

### Task 1: Extract `Restart_Registry_Favorites_Renderer`

**Files:**
- Create: `plugin/includes/class-restart-registry-favorites-renderer.php`
- Modify: `plugin/public/class-restart-registry-public.php:1738-1975` (the `FAVORITES_TIERS` constant and the four shortcode methods `item_shortcode()`, `favorites_row_shortcode()`, `favorites_room_shortcode()`, `favorites_filters_shortcode()`, plus `render_quick_add_modals()` and the `$quick_add_modals_printed` static property)
- Modify: `plugin/tests/bootstrap.php` (add a `require_once` for the new renderer class)
- Test: `plugin/tests/unit/FavoritesRendererTest.php` (new)

**Interfaces:**
- Produces: `Restart_Registry_Favorites_Renderer::TIERS` (array constant, `['save', 'spend', 'splurge']`), `render_item(array $item): string`, `render_row(string $title, ?string $content): string`, `render_room(string $title, ?string $content): string`, `render_filters(): string` — all `public static`. `$item` array keys: `tier`, `title`, `price`, `images` (array of URL strings), `retailer`, `description`, `url`, `notes`, `quantity`.
- Consumes: nothing from other tasks (this is the foundation).

- [ ] **Step 1: Write the failing test for `render_item()`**

Create `plugin/tests/unit/FavoritesRendererTest.php`:

```php
<?php
declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class FavoritesRendererTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();

        Functions\when('get_option')->justReturn('');
        Functions\when('__')->returnArg(1);
        Functions\when('esc_html__')->returnArg(1);
        Functions\when('esc_html')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
        Functions\when('esc_attr')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
        Functions\when('esc_attr__')->returnArg(1);
        Functions\when('esc_url')->returnArg(1);

        (new ReflectionProperty(Restart_Registry_Favorites_Renderer::class, 'quick_add_modals_printed'))->setValue(null, true);
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_render_item_returns_empty_string_without_title(): void {
        $html = Restart_Registry_Favorites_Renderer::render_item(['tier' => 'save']);
        $this->assertSame('', $html);
    }

    public function test_render_item_renders_tier_badge(): void {
        $html = Restart_Registry_Favorites_Renderer::render_item(['title' => 'Budget Sofa', 'tier' => 'save']);

        $this->assertStringContainsString('rr-article-item--tier', $html);
        $this->assertStringContainsString('rr-article-item__tier-badge--save', $html);
    }

    public function test_render_item_ignores_invalid_tier(): void {
        $html = Restart_Registry_Favorites_Renderer::render_item(['title' => 'Item', 'tier' => 'amazing']);

        $this->assertStringNotContainsString('rr-article-item__tier-badge', $html);
    }

    public function test_render_item_renders_multiple_images_as_carousel(): void {
        $html = Restart_Registry_Favorites_Renderer::render_item([
            'title'  => 'Sofa',
            'images' => ['https://a.test/1.jpg', 'https://a.test/2.jpg'],
        ]);

        $this->assertStringContainsString('rr-article-item__carousel', $html);
        $this->assertStringContainsString('data-count="2"', $html);
    }

    public function test_render_row_returns_empty_string_without_title(): void {
        $this->assertSame('', Restart_Registry_Favorites_Renderer::render_row('', '<div>card</div>'));
    }

    public function test_render_row_wraps_content(): void {
        $html = Restart_Registry_Favorites_Renderer::render_row('Sofa', '<div>card</div>');

        $this->assertStringContainsString('rr-favorites-row__title', $html);
        $this->assertStringContainsString('Sofa', $html);
        $this->assertStringContainsString('<div>card</div>', $html);
    }

    public function test_render_room_returns_empty_string_without_title(): void {
        $this->assertSame('', Restart_Registry_Favorites_Renderer::render_room('', '<div>rows</div>'));
    }

    public function test_render_room_wraps_content_and_has_bulk_buttons(): void {
        $html = Restart_Registry_Favorites_Renderer::render_room('Living Room', '<div>rows</div>');

        $this->assertStringContainsString('data-room="Living Room"', $html);
        foreach (Restart_Registry_Favorites_Renderer::TIERS as $tier) {
            $this->assertStringContainsString('data-tier="' . $tier . '"', $html);
        }
    }

    public function test_render_filters_renders_pills(): void {
        $html = Restart_Registry_Favorites_Renderer::render_filters();

        $this->assertStringContainsString('data-room-pills', $html);
        foreach (Restart_Registry_Favorites_Renderer::TIERS as $tier) {
            $this->assertStringContainsString('data-tier-pill="' . $tier . '"', $html);
        }
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesRendererTest.php`
Expected: FAIL with `Class "Restart_Registry_Favorites_Renderer" not found`.

- [ ] **Step 3: Create the renderer class**

Create `plugin/includes/class-restart-registry-favorites-renderer.php`:

```php
<?php

/**
 * Pure rendering functions for the Our Favorites room/row/item structure.
 * Shared by the legacy [restart_favorites_room]/[restart_favorites_row]/
 * [restart_item]/[restart_favorites_filters] shortcodes (thin wrappers in
 * Restart_Registry_Public) and the restart-registry/favorites-* blocks'
 * render.php files. One render path, two entry points.
 */
class Restart_Registry_Favorites_Renderer
{
    public const TIERS = ['save', 'spend', 'splurge'];

    private static bool $quick_add_modals_printed = false;

    /**
     * @param array{tier?:string,title?:string,price?:string,images?:array,retailer?:string,description?:string,url?:string,notes?:string,quantity?:string} $item
     */
    public static function render_item(array $item): string
    {
        if (empty($item['title'])) {
            return '';
        }

        $tier = in_array($item['tier'] ?? '', self::TIERS, true) ? $item['tier'] : '';

        $images = array_values(array_filter((array) ($item['images'] ?? [])));

        // ── Image / carousel section ──────────────────────────────────────
        $media_html = '';
        if (count($images) === 1) {
            $media_html = '<div class="rr-article-item__media">'
                . '<img class="rr-article-item__img" src="' . esc_url($images[0]) . '" alt="' . esc_attr($item['title']) . '" loading="lazy">'
                . '</div>';
        } elseif (count($images) > 1) {
            $slides = '';
            $dots   = '';
            foreach ($images as $i => $src) {
                $active  = $i === 0 ? ' is-active' : '';
                $slides .= '<img class="rr-article-item__slide' . $active . '" src="' . esc_url($src) . '" alt="' . esc_attr($item['title']) . '" loading="lazy">';
                $dots   .= '<button type="button" class="rr-article-item__dot' . $active . '" aria-label="' . esc_attr(sprintf(__('Image %d', 'restart-registry'), $i + 1)) . '"></button>';
            }
            $media_html = '<div class="rr-article-item__media">'
                . '<div class="rr-article-item__carousel" data-count="' . count($images) . '">'
                . '<div class="rr-article-item__slides">' . $slides . '</div>'
                . '<button type="button" class="rr-article-item__prev" aria-label="' . esc_attr__('Previous image', 'restart-registry') . '">&#8249;</button>'
                . '<button type="button" class="rr-article-item__next" aria-label="' . esc_attr__('Next image', 'restart-registry') . '">&#8250;</button>'
                . '<div class="rr-article-item__dots">' . $dots . '</div>'
                . '</div>'
                . '</div>';
        }

        // ── Price ─────────────────────────────────────────────────────────
        $price_html = '';
        if (!empty($item['price'])) {
            $display    = str_starts_with(ltrim((string) $item['price']), '$') ? $item['price'] : '$' . $item['price'];
            $price_html = '<span class="rr-article-item__price">' . esc_html($display) . '</span>';
        }

        // ── Action buttons ────────────────────────────────────────────────
        $shop_btn = '';
        $add_btn  = '';
        if (!empty($item['url'])) {
            $aff = Restart_Registry_Affiliate_Converter::instance()->convert_url($item['url']);
            $shop_btn = '<a href="' . esc_url($aff['affiliate_url']) . '" class="rr-button rr-article-item__shop-btn" target="_blank" rel="noopener sponsored">'
                . esc_html__('Shop Now', 'restart-registry') . '</a>';

            $add_btn = '<button type="button" class="rr-button rr-button-secondary rr-quick-add"'
                . ' data-name="' . esc_attr($item['title']) . '"'
                . ' data-url="' . esc_attr($aff['affiliate_url']) . '"'
                . ' data-price="' . esc_attr(preg_replace('/[^0-9.]/', '', (string) ($item['price'] ?? ''))) . '"'
                . ' data-image-url="' . esc_attr($images[0] ?? '') . '"'
                . ' data-description="' . esc_attr($item['description'] ?? '') . '"'
                . ' data-notes="' . esc_attr($item['notes'] ?? '') . '"'
                . ' data-quantity="' . esc_attr($item['quantity'] ?? '1') . '"'
                . ($tier !== '' ? ' data-tier="' . esc_attr($tier) . '"' : '')
                . '>'
                . esc_html__('+ Add to My Registry', 'restart-registry')
                . '</button>';
        }

        $retailer_html = !empty($item['retailer'])
            ? '<span class="rr-article-item__retailer rr-item-retailer">' . esc_html($item['retailer']) . '</span>'
            : '';

        $desc_html = !empty($item['description'])
            ? '<p class="rr-article-item__description">' . esc_html($item['description']) . '</p>'
            : '';

        $disclosure = get_option('restart_registry_affiliate_disclosure', __('Some links on this registry are affiliate links.', 'restart-registry'));
        $disc_html  = !empty($disclosure)
            ? '<p class="rr-affiliate-note"><small>' . esc_html($disclosure) . '</small></p>'
            : '';

        $tier_badge_html = $tier !== ''
            ? '<span class="rr-article-item__tier-badge rr-article-item__tier-badge--' . esc_attr($tier) . '">' . esc_html(ucfirst($tier)) . '</span>'
            : '';

        $card_class     = 'rr-article-item' . ($tier !== '' ? ' rr-article-item--tier' : '');
        $card_tier_attr = $tier !== '' ? ' data-tier="' . esc_attr($tier) . '"' : '';

        $html = '<div class="' . esc_attr($card_class) . '"' . $card_tier_attr . '>'
            . $tier_badge_html
            . $media_html
            . '<div class="rr-article-item__body">'
            . '<div class="rr-article-item__header">'
            . '<h3 class="rr-article-item__title">' . esc_html($item['title']) . '</h3>'
            . $retailer_html
            . '</div>'
            . $desc_html
            . '<div class="rr-article-item__footer">'
            . $price_html
            . '<div class="rr-article-item__actions">' . $shop_btn . $add_btn . '</div>'
            . $disc_html
            . '</div>'
            . '</div>'
            . '</div>';

        if (!self::$quick_add_modals_printed) {
            self::$quick_add_modals_printed = true;
            $html .= self::render_quick_add_modals();
        }

        return $html;
    }

    public static function render_row(string $title, ?string $content): string
    {
        if (empty($title)) {
            return '';
        }

        return '<div class="rr-favorites-row">'
            . '<h4 class="rr-favorites-row__title">' . esc_html($title) . '</h4>'
            . '<div class="rr-favorites-row__cards">' . (string) $content . '</div>'
            . '</div>';
    }

    public static function render_room(string $title, ?string $content): string
    {
        if (empty($title)) {
            return '';
        }

        $bulk_buttons = '';
        foreach (self::TIERS as $tier) {
            $bulk_buttons .= '<button type="button" class="rr-button rr-button-secondary rr-bulk-add" data-tier="' . esc_attr($tier) . '">'
                . esc_html(sprintf(__('Add all %s items', 'restart-registry'), ucfirst($tier)))
                . '</button>';
        }

        return '<section class="rr-favorites-room" data-room="' . esc_attr($title) . '">'
            . '<div class="rr-favorites-room__header">'
            . '<h3 class="rr-favorites-room__title">' . esc_html($title) . '</h3>'
            . '<div class="rr-favorites-room__bulk-actions">' . $bulk_buttons . '</div>'
            . '</div>'
            . '<div class="rr-favorites-room__rows">' . (string) $content . '</div>'
            . '</section>';
    }

    public static function render_filters(): string
    {
        $tier_pills = '';
        foreach (self::TIERS as $tier) {
            $tier_pills .= '<button type="button" class="rr-favorites-filters__pill is-active" data-tier-pill="' . esc_attr($tier) . '">'
                . esc_html(ucfirst($tier))
                . '</button>';
        }

        return '<div class="rr-favorites-filters">'
            . '<div class="rr-favorites-filters__group rr-favorites-filters__group--rooms" data-room-pills></div>'
            . '<div class="rr-favorites-filters__group rr-favorites-filters__group--tiers" data-tier-pills>' . $tier_pills . '</div>'
            . '</div>';
    }

    /**
     * Shared modals for the quick-add flow, printed once per page regardless
     * of whether items are rendered via shortcodes, blocks, or both.
     */
    private static function render_quick_add_modals(): string
    {
        ob_start();
?>

        <!-- Quick-add: auth modal (not logged in) -->
        <div class="rr-modal rr-quick-add-modal" id="rr-qa-auth-modal" aria-inert="true">
            <div class="rr-modal__backdrop"></div>
            <div class="rr-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="rr-qa-auth-title">
                <div class="rr-modal__header">
                    <h3 id="rr-qa-auth-title" class="rr-modal__title"><?php esc_html_e('Add to Your Registry', 'restart-registry'); ?></h3>
                    <button type="button" class="rr-modal__close" aria-label="<?php esc_attr_e('Close', 'restart-registry'); ?>">&times;</button>
                </div>
                <div class="rr-modal__body">
                    <p class="rr-qa-modal__item-name"></p>
                    <p><?php esc_html_e('Sign in or create a free registry to save items you love.', 'restart-registry'); ?></p>
                    <div class="rr-modal__actions rr-qa-modal__actions">
                        <a id="rr-qa-login-link" href="<?php echo esc_url(wp_login_url()); ?>" class="rr-button"><?php esc_html_e('Sign In', 'restart-registry'); ?></a>
                        <a id="rr-qa-register-link" href="<?php echo esc_url(home_url('/start-a-registry/')); ?>" class="rr-button rr-button-secondary"><?php esc_html_e('Create a Registry', 'restart-registry'); ?></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick-add: no-registry modal (logged in, no registry) -->
        <div class="rr-modal rr-quick-add-modal" id="rr-qa-no-registry-modal" aria-inert="true">
            <div class="rr-modal__backdrop"></div>
            <div class="rr-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="rr-qa-nr-title">
                <div class="rr-modal__header">
                    <h3 id="rr-qa-nr-title" class="rr-modal__title"><?php esc_html_e('Create a Registry First', 'restart-registry'); ?></h3>
                    <button type="button" class="rr-modal__close" aria-label="<?php esc_attr_e('Close', 'restart-registry'); ?>">&times;</button>
                </div>
                <div class="rr-modal__body">
                    <p><?php esc_html_e("You don't have a registry yet. Start one — it only takes a minute.", 'restart-registry'); ?></p>
                    <div class="rr-modal__actions rr-qa-modal__actions">
                        <a href="<?php echo esc_url(home_url('/start-a-registry/')); ?>" class="rr-button"><?php esc_html_e('Create My Registry', 'restart-registry'); ?></a>
                        <button type="button" class="rr-btn-ghost rr-modal-cancel"><?php esc_html_e('Maybe Later', 'restart-registry'); ?></button>
                    </div>
                </div>
            </div>
        </div>

<?php
        return (string) ob_get_clean();
    }
}
```

- [ ] **Step 4: Point the existing shortcode methods at the renderer**

In `plugin/public/class-restart-registry-public.php`, replace lines 1735-1975 (the `$quick_add_modals_printed` property, `FAVORITES_TIERS` constant, `item_shortcode()`, `favorites_row_shortcode()`, `favorites_room_shortcode()`, `favorites_filters_shortcode()`, and `render_quick_add_modals()`) with:

```php
    public function item_shortcode(array $atts): string
    {
        $a = shortcode_atts([
            'title'       => '',
            'price'       => '',
            'image'       => '',
            'images'      => '',
            'description' => '',
            'url'         => '',
            'retailer'    => '',
            'notes'       => '',
            'quantity'    => '1',
            'tier'        => '',
        ], $atts, 'restart_item');

        // Normalise image list: `images` wins over `image`.
        $raw    = !empty($a['images']) ? $a['images'] : $a['image'];
        $images = array_values(array_filter(array_map('trim', explode(',', $raw))));

        return Restart_Registry_Favorites_Renderer::render_item([
            'title'       => $a['title'],
            'price'       => $a['price'],
            'images'      => $images,
            'description' => $a['description'],
            'url'         => $a['url'],
            'retailer'    => $a['retailer'],
            'notes'       => $a['notes'],
            'quantity'    => $a['quantity'],
            'tier'        => $a['tier'],
        ]);
    }

    /**
     * [restart_favorites_row title="Sofa"]
     *   [restart_item tier="save" ...]
     *   [restart_item tier="spend" ...]
     *   [restart_item tier="splurge" ...]
     * [/restart_favorites_row]
     *
     * Wraps a general item's Save/Spend/Splurge product cards in a labeled,
     * 3-column row for the Our Favorites guide.
     */
    public function favorites_row_shortcode(array $atts, ?string $content = null): string
    {
        $a = shortcode_atts(['title' => ''], $atts, 'restart_favorites_row');

        // Nested [restart_item] shortcodes are usually already rendered by the
        // the_content pre-filter (priority 8) by the time WordPress reaches this
        // enclosing shortcode. do_shortcode() here is a no-op in that case and
        // only matters when favorites_row_shortcode() is invoked directly.
        return Restart_Registry_Favorites_Renderer::render_row($a['title'], do_shortcode((string) $content));
    }

    /**
     * [restart_favorites_room title="Living Room"]
     *   [restart_favorites_row title="Sofa"]...[/restart_favorites_row]
     *   [restart_favorites_row title="Coffee Table"]...[/restart_favorites_row]
     * [/restart_favorites_room]
     *
     * Wraps a room's [restart_favorites_row] blocks with a heading and
     * "Add all Save/Spend/Splurge items in this room" bulk-add buttons.
     * `data-room` is how [restart_favorites_filters] scopes room-pill
     * filtering at runtime; `.rr-bulk-add[data-tier]` is how the bulk-add
     * click handler finds every quick-add button of one tier in this room.
     */
    public function favorites_room_shortcode(array $atts, ?string $content = null): string
    {
        $a = shortcode_atts(['title' => ''], $atts, 'restart_favorites_room');

        // Same rationale as favorites_row_shortcode(): nested shortcodes are
        // normally already rendered by the the_content pre-filter (priority 8);
        // do_shortcode() here only matters when invoked directly (e.g. tests).
        return Restart_Registry_Favorites_Renderer::render_room($a['title'], do_shortcode((string) $content));
    }

    /**
     * [restart_favorites_filters]
     *
     * Self-closing. Renders an empty room-pill container plus the static
     * Save/Spend/Splurge tier pills; JS populates the room pills at runtime
     * from every [restart_favorites_room data-room] present on the page,
     * so the pill list always matches whatever rooms are actually authored.
     */
    public function favorites_filters_shortcode(): string
    {
        return Restart_Registry_Favorites_Renderer::render_filters();
    }
```

Then add, near the other `require_once` calls in the constructor (around line 32):

```php
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-restart-registry-favorites-renderer.php';
```

- [ ] **Step 5: Wire the new class into the test bootstrap**

In `plugin/tests/bootstrap.php`, add after the `class-affiliate-converter.php` require:

```php
require_once dirname(__DIR__) . '/includes/class-restart-registry-favorites-renderer.php';
```

- [ ] **Step 6: Run the new test and the full existing suite**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesRendererTest.php`
Expected: PASS (9 tests).

Run: `make plugin-test-php`
Expected: PASS, same 305+9 = 314 tests, 0 failures (confirms `FavoritesRowShortcodeTest.php` still passes unmodified against the refactored wrapper methods).

- [ ] **Step 7: Commit**

```bash
git add plugin/includes/class-restart-registry-favorites-renderer.php plugin/public/class-restart-registry-public.php plugin/tests/bootstrap.php plugin/tests/unit/FavoritesRendererTest.php
git commit -m "refactor: extract Restart_Registry_Favorites_Renderer from shortcode callbacks"
```

---

### Task 2: `favorites-item` block

**Files:**
- Create: `plugin/public/blocks/favorites-item/block.json`
- Create: `plugin/public/blocks/favorites-item/render.php`
- Test: `plugin/tests/unit/FavoritesItemBlockRenderTest.php`

**Interfaces:**
- Consumes: `Restart_Registry_Favorites_Renderer::render_item(array $item): string` (Task 1).
- Produces: block name `restart-registry/favorites-item`, attributes `tier`, `title`, `price`, `images` (array), `retailer`, `description`, `url`, `notes`, `quantity` — later tasks (Row block) reference this block name in their `allowedBlocks`.

- [ ] **Step 1: Write the failing render test**

Create `plugin/tests/unit/FavoritesItemBlockRenderTest.php`:

```php
<?php
declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class FavoritesItemBlockRenderTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();

        Functions\when('get_option')->justReturn('');
        Functions\when('__')->returnArg(1);
        Functions\when('esc_html__')->returnArg(1);
        Functions\when('esc_html')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
        Functions\when('esc_attr')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
        Functions\when('esc_attr__')->returnArg(1);
        Functions\when('esc_url')->returnArg(1);

        (new ReflectionProperty(Restart_Registry_Favorites_Renderer::class, 'quick_add_modals_printed'))->setValue(null, true);
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_render_php_outputs_item_card(): void {
        $attributes = [
            'tier'   => 'spend',
            'title'  => 'Mid Sofa',
            'price'  => '599.00',
            'images' => ['https://a.test/sofa.jpg'],
        ];

        ob_start();
        require dirname(__DIR__, 2) . '/public/blocks/favorites-item/render.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('Mid Sofa', $html);
        $this->assertStringContainsString('rr-article-item__tier-badge--spend', $html);
    }
}
```

- [ ] **Step 2: Run it, verify it fails**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesItemBlockRenderTest.php`
Expected: FAIL — `render.php` does not exist yet.

- [ ] **Step 3: Create `block.json`**

Create `plugin/public/blocks/favorites-item/block.json`:

```json
{
    "$schema": "https://schemas.wp.org/trunk/block.json",
    "apiVersion": 3,
    "name": "restart-registry/favorites-item",
    "title": "Favorites Item",
    "category": "widgets",
    "icon": "cart",
    "description": "A Save/Spend/Splurge product card for the Our Favorites page.",
    "attributes": {
        "tier": { "type": "string", "default": "" },
        "title": { "type": "string", "default": "" },
        "price": { "type": "string", "default": "" },
        "images": { "type": "array", "default": [], "items": { "type": "string" } },
        "retailer": { "type": "string", "default": "" },
        "description": { "type": "string", "default": "" },
        "url": { "type": "string", "default": "" },
        "notes": { "type": "string", "default": "" },
        "quantity": { "type": "string", "default": "1" }
    },
    "supports": { "html": false },
    "editorScript": "restart-registry-favorites-blocks",
    "render": "file:./render.php"
}
```

- [ ] **Step 4: Create `render.php`**

Create `plugin/public/blocks/favorites-item/render.php`:

```php
<?php
/**
 * Server-side render for restart-registry/favorites-item.
 *
 * @var array $attributes Block attributes: tier, title, price, images, retailer, description, url, notes, quantity.
 */

echo Restart_Registry_Favorites_Renderer::render_item($attributes);
```

- [ ] **Step 5: Run the test again**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesItemBlockRenderTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add plugin/public/blocks/favorites-item plugin/tests/unit/FavoritesItemBlockRenderTest.php
git commit -m "feat: add restart-registry/favorites-item block (render.php only)"
```

*(The block isn't registered with WordPress yet — that's Task 6, once all four exist. This task only proves the render path.)*

---

### Task 3: `favorites-row` block

**Files:**
- Create: `plugin/public/blocks/favorites-row/block.json`
- Create: `plugin/public/blocks/favorites-row/render.php`
- Test: `plugin/tests/unit/FavoritesRowBlockRenderTest.php`

**Interfaces:**
- Consumes: `Restart_Registry_Favorites_Renderer::render_row(string $title, ?string $content): string` (Task 1).
- Produces: block name `restart-registry/favorites-row` — later tasks (Room block) reference this in `allowedBlocks`; the editor JS (Task 6) will set this block's own `allowedBlocks` to `['restart-registry/favorites-item']`.

- [ ] **Step 1: Write the failing render test**

Create `plugin/tests/unit/FavoritesRowBlockRenderTest.php`:

```php
<?php
declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class FavoritesRowBlockRenderTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();
        Functions\when('esc_html')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_render_php_wraps_inner_content(): void {
        $attributes = ['title' => 'Sofa'];
        $content    = '<div class="rr-article-item">card</div>';

        ob_start();
        require dirname(__DIR__, 2) . '/public/blocks/favorites-row/render.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('rr-favorites-row__title', $html);
        $this->assertStringContainsString('Sofa', $html);
        $this->assertStringContainsString('<div class="rr-article-item">card</div>', $html);
    }
}
```

- [ ] **Step 2: Run it, verify it fails**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesRowBlockRenderTest.php`
Expected: FAIL — `render.php` does not exist yet.

- [ ] **Step 3: Create `block.json`**

Create `plugin/public/blocks/favorites-row/block.json`:

```json
{
    "$schema": "https://schemas.wp.org/trunk/block.json",
    "apiVersion": 3,
    "name": "restart-registry/favorites-row",
    "title": "Favorites Row",
    "category": "widgets",
    "icon": "grid-view",
    "description": "A labeled row of Save/Spend/Splurge items for the Our Favorites page.",
    "attributes": {
        "title": { "type": "string", "default": "" }
    },
    "supports": { "html": false },
    "editorScript": "restart-registry-favorites-blocks",
    "render": "file:./render.php"
}
```

- [ ] **Step 4: Create `render.php`**

Create `plugin/public/blocks/favorites-row/render.php`:

```php
<?php
/**
 * Server-side render for restart-registry/favorites-row.
 *
 * @var array  $attributes Block attributes: title.
 * @var string $content    Pre-rendered inner blocks (favorites-item children), provided by WordPress.
 */

echo Restart_Registry_Favorites_Renderer::render_row((string) ($attributes['title'] ?? ''), $content);
```

- [ ] **Step 5: Run the test again**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesRowBlockRenderTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add plugin/public/blocks/favorites-row plugin/tests/unit/FavoritesRowBlockRenderTest.php
git commit -m "feat: add restart-registry/favorites-row block (render.php only)"
```

---

### Task 4: `favorites-room` block

**Files:**
- Create: `plugin/public/blocks/favorites-room/block.json`
- Create: `plugin/public/blocks/favorites-room/render.php`
- Test: `plugin/tests/unit/FavoritesRoomBlockRenderTest.php`

**Interfaces:**
- Consumes: `Restart_Registry_Favorites_Renderer::render_room(string $title, ?string $content): string` (Task 1).
- Produces: block name `restart-registry/favorites-room` — the editor JS (Task 6) sets its `allowedBlocks` to `['restart-registry/favorites-row']`.

- [ ] **Step 1: Write the failing render test**

Create `plugin/tests/unit/FavoritesRoomBlockRenderTest.php`:

```php
<?php
declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class FavoritesRoomBlockRenderTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();
        Functions\when('esc_html')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
        Functions\when('esc_attr')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
        Functions\when('__')->returnArg(1);
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_render_php_wraps_inner_content(): void {
        $attributes = ['title' => 'Living Room'];
        $content    = '<div class="rr-favorites-row">row</div>';

        ob_start();
        require dirname(__DIR__, 2) . '/public/blocks/favorites-room/render.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('data-room="Living Room"', $html);
        $this->assertStringContainsString('<div class="rr-favorites-row">row</div>', $html);
        $this->assertStringContainsString('rr-bulk-add', $html);
    }
}
```

- [ ] **Step 2: Run it, verify it fails**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesRoomBlockRenderTest.php`
Expected: FAIL — `render.php` does not exist yet.

- [ ] **Step 3: Create `block.json`**

Create `plugin/public/blocks/favorites-room/block.json`:

```json
{
    "$schema": "https://schemas.wp.org/trunk/block.json",
    "apiVersion": 3,
    "name": "restart-registry/favorites-room",
    "title": "Favorites Room",
    "category": "widgets",
    "icon": "admin-home",
    "description": "A room section (e.g. \"Living Room\") of Favorites Rows for the Our Favorites page.",
    "attributes": {
        "title": { "type": "string", "default": "" }
    },
    "supports": { "html": false },
    "editorScript": "restart-registry-favorites-blocks",
    "render": "file:./render.php"
}
```

- [ ] **Step 4: Create `render.php`**

Create `plugin/public/blocks/favorites-room/render.php`:

```php
<?php
/**
 * Server-side render for restart-registry/favorites-room.
 *
 * @var array  $attributes Block attributes: title.
 * @var string $content    Pre-rendered inner blocks (favorites-row children), provided by WordPress.
 */

echo Restart_Registry_Favorites_Renderer::render_room((string) ($attributes['title'] ?? ''), $content);
```

- [ ] **Step 5: Run the test again**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesRoomBlockRenderTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add plugin/public/blocks/favorites-room plugin/tests/unit/FavoritesRoomBlockRenderTest.php
git commit -m "feat: add restart-registry/favorites-room block (render.php only)"
```

---

### Task 5: `favorites-filters` block

**Files:**
- Create: `plugin/public/blocks/favorites-filters/block.json`
- Create: `plugin/public/blocks/favorites-filters/render.php`
- Test: `plugin/tests/unit/FavoritesFiltersBlockRenderTest.php`

**Interfaces:**
- Consumes: `Restart_Registry_Favorites_Renderer::render_filters(): string` (Task 1).
- Produces: block name `restart-registry/favorites-filters`.

- [ ] **Step 1: Write the failing render test**

Create `plugin/tests/unit/FavoritesFiltersBlockRenderTest.php`:

```php
<?php
declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class FavoritesFiltersBlockRenderTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();
        Functions\when('esc_html')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
        Functions\when('esc_attr')->alias(fn($s) => htmlspecialchars((string) $s, ENT_QUOTES));
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_render_php_outputs_filter_bar(): void {
        ob_start();
        require dirname(__DIR__, 2) . '/public/blocks/favorites-filters/render.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('data-room-pills', $html);
        $this->assertStringContainsString('data-tier-pill="save"', $html);
    }
}
```

- [ ] **Step 2: Run it, verify it fails**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesFiltersBlockRenderTest.php`
Expected: FAIL — `render.php` does not exist yet.

- [ ] **Step 3: Create `block.json`**

Create `plugin/public/blocks/favorites-filters/block.json`:

```json
{
    "$schema": "https://schemas.wp.org/trunk/block.json",
    "apiVersion": 3,
    "name": "restart-registry/favorites-filters",
    "title": "Favorites Filters",
    "category": "widgets",
    "icon": "filter",
    "description": "Room/tier filter bar for the Our Favorites page. Place once, near the top.",
    "supports": { "html": false, "multiple": false },
    "editorScript": "restart-registry-favorites-blocks",
    "render": "file:./render.php"
}
```

- [ ] **Step 4: Create `render.php`**

Create `plugin/public/blocks/favorites-filters/render.php`:

```php
<?php
/**
 * Server-side render for restart-registry/favorites-filters.
 */

echo Restart_Registry_Favorites_Renderer::render_filters();
```

- [ ] **Step 5: Run the test again**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesFiltersBlockRenderTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add plugin/public/blocks/favorites-filters plugin/tests/unit/FavoritesFiltersBlockRenderTest.php
git commit -m "feat: add restart-registry/favorites-filters block (render.php only)"
```

---

### Task 6: Register the blocks and build the editor JS

**Files:**
- Create: `plugin/public/blocks/index.js`
- Create: `plugin/public/class-restart-registry-favorites-blocks.php`
- Modify: `plugin/includes/class-restart-registry.php` (require the new class, hook it into `init`)
- Test: `plugin/tests/js/restart-registry-favorites-blocks.test.js`

**Interfaces:**
- Consumes: block names from Tasks 2-5 (`restart-registry/favorites-item`, `-row`, `-room`, `-filters`).
- Produces: registered blocks reachable in the block editor inserter; script handle `restart-registry-favorites-blocks`.

- [ ] **Step 1: Write the failing JS test**

Create `plugin/tests/js/restart-registry-favorites-blocks.test.js`:

```js
'use strict';

describe('favorites blocks registration', () => {
    let registerBlockType;

    beforeEach(() => {
        jest.resetModules();
        registerBlockType = jest.fn();

        global.wp = {
            blocks: { registerBlockType },
            element: { createElement: jest.fn(() => ({})) },
            blockEditor: {
                useBlockProps: jest.fn(() => ({})),
                useInnerBlocksProps: jest.fn((props) => props),
                MediaUpload: function MediaUpload() { return null; },
                InspectorControls: function InspectorControls() { return null; },
            },
            components: {
                TextControl: function TextControl() { return null; },
                TextareaControl: function TextareaControl() { return null; },
                SelectControl: function SelectControl() { return null; },
                Button: function Button() { return null; },
                PanelBody: function PanelBody() { return null; },
            },
            i18n: { __: (s) => s },
        };

        require('../../public/blocks/index.js');
    });

    it('registers all four favorites blocks', () => {
        const names = registerBlockType.mock.calls.map(([name]) => name);
        expect(names).toEqual([
            'restart-registry/favorites-item',
            'restart-registry/favorites-row',
            'restart-registry/favorites-room',
            'restart-registry/favorites-filters',
        ]);
    });

    it('every block defines edit() and a save() that returns null (fully server-rendered)', () => {
        registerBlockType.mock.calls.forEach(([, config]) => {
            expect(typeof config.edit).toBe('function');
            expect(config.save()).toBeNull();
        });
    });

    it('restricts favorites-row to only contain favorites-item via allowedBlocks', () => {
        const [, rowConfig] = registerBlockType.mock.calls.find(([name]) => name === 'restart-registry/favorites-row');
        rowConfig.edit({ attributes: { title: '' }, setAttributes: jest.fn() });

        const [, opts] = global.wp.blockEditor.useInnerBlocksProps.mock.calls[0];
        expect(opts.allowedBlocks).toEqual(['restart-registry/favorites-item']);
    });

    it('restricts favorites-room to only contain favorites-row via allowedBlocks', () => {
        const [, roomConfig] = registerBlockType.mock.calls.find(([name]) => name === 'restart-registry/favorites-room');
        roomConfig.edit({ attributes: { title: '' }, setAttributes: jest.fn() });

        const calls = global.wp.blockEditor.useInnerBlocksProps.mock.calls;
        const [, opts] = calls[calls.length - 1];
        expect(opts.allowedBlocks).toEqual(['restart-registry/favorites-row']);
    });
});
```

- [ ] **Step 2: Run it, verify it fails**

Run: `cd plugin && npx jest restart-registry-favorites-blocks`
Expected: FAIL — `public/blocks/index.js` does not exist yet.

- [ ] **Step 3: Write `public/blocks/index.js`**

Create `plugin/public/blocks/index.js`:

```js
'use strict';

(function (blocks, element, blockEditor, components, i18n) {
    var el = element.createElement;
    var registerBlockType = blocks.registerBlockType;
    var useBlockProps = blockEditor.useBlockProps;
    var useInnerBlocksProps = blockEditor.useInnerBlocksProps;
    var MediaUpload = blockEditor.MediaUpload;
    var InspectorControls = blockEditor.InspectorControls;
    var TextControl = components.TextControl;
    var TextareaControl = components.TextareaControl;
    var SelectControl = components.SelectControl;
    var Button = components.Button;
    var PanelBody = components.PanelBody;
    var __ = i18n.__;

    function updateField(setAttributes, key) {
        return function (value) {
            var next = {};
            next[key] = value;
            setAttributes(next);
        };
    }

    registerBlockType('restart-registry/favorites-item', {
        edit: function (props) {
            var attributes    = props.attributes;
            var setAttributes = props.setAttributes;
            var images        = attributes.images || [];

            return el(
                'div',
                useBlockProps(),
                el(
                    InspectorControls,
                    {},
                    el(
                        PanelBody,
                        { title: __('Item Details', 'restart-registry') },
                        el(SelectControl, {
                            label: __('Tier', 'restart-registry'),
                            value: attributes.tier,
                            options: [
                                { label: __('None', 'restart-registry'), value: '' },
                                { label: __('Save', 'restart-registry'), value: 'save' },
                                { label: __('Spend', 'restart-registry'), value: 'spend' },
                                { label: __('Splurge', 'restart-registry'), value: 'splurge' },
                            ],
                            onChange: updateField(setAttributes, 'tier'),
                        }),
                        el(TextControl, { label: __('Retailer', 'restart-registry'), value: attributes.retailer, onChange: updateField(setAttributes, 'retailer') }),
                        el(TextControl, { label: __('Notes', 'restart-registry'), value: attributes.notes, onChange: updateField(setAttributes, 'notes') }),
                        el(TextControl, { label: __('Quantity', 'restart-registry'), value: attributes.quantity, onChange: updateField(setAttributes, 'quantity') })
                    )
                ),
                el(TextControl, { label: __('Title', 'restart-registry'), value: attributes.title, onChange: updateField(setAttributes, 'title') }),
                el(TextControl, { label: __('Price', 'restart-registry'), value: attributes.price, onChange: updateField(setAttributes, 'price') }),
                el(TextControl, { label: __('Product URL', 'restart-registry'), value: attributes.url, onChange: updateField(setAttributes, 'url') }),
                el(TextareaControl, { label: __('Description', 'restart-registry'), value: attributes.description, onChange: updateField(setAttributes, 'description') }),
                el(
                    'div',
                    { className: 'rr-block-images' },
                    images.map(function (url, i) {
                        return el('img', { key: i, src: url, style: { maxWidth: '80px', marginRight: '4px' } });
                    }),
                    el(MediaUpload, {
                        multiple: true,
                        gallery: true,
                        allowedTypes: ['image'],
                        onSelect: function (media) {
                            var list = Array.isArray(media) ? media : [media];
                            setAttributes({ images: list.map(function (m) { return m.url; }) });
                        },
                        render: function (obj) {
                            return el(Button, { onClick: obj.open, variant: 'secondary' }, __('Choose Image(s)', 'restart-registry'));
                        },
                    })
                )
            );
        },
        save: function () {
            return null;
        },
    });

    registerBlockType('restart-registry/favorites-row', {
        edit: function (props) {
            var attributes      = props.attributes;
            var setAttributes   = props.setAttributes;
            var innerBlocksProps = useInnerBlocksProps(useBlockProps(), {
                allowedBlocks: ['restart-registry/favorites-item'],
                template: [
                    ['restart-registry/favorites-item', { tier: 'save' }],
                    ['restart-registry/favorites-item', { tier: 'spend' }],
                    ['restart-registry/favorites-item', { tier: 'splurge' }],
                ],
            });

            return el(
                'div',
                {},
                el(TextControl, {
                    label: __('Row Title', 'restart-registry'),
                    value: attributes.title,
                    onChange: updateField(setAttributes, 'title'),
                }),
                el('div', innerBlocksProps)
            );
        },
        save: function () {
            return null;
        },
    });

    registerBlockType('restart-registry/favorites-room', {
        edit: function (props) {
            var attributes      = props.attributes;
            var setAttributes   = props.setAttributes;
            var innerBlocksProps = useInnerBlocksProps(useBlockProps(), {
                allowedBlocks: ['restart-registry/favorites-row'],
                template: [
                    ['restart-registry/favorites-row', {}],
                ],
            });

            return el(
                'div',
                {},
                el(TextControl, {
                    label: __('Room Title', 'restart-registry'),
                    value: attributes.title,
                    onChange: updateField(setAttributes, 'title'),
                }),
                el('div', innerBlocksProps)
            );
        },
        save: function () {
            return null;
        },
    });

    registerBlockType('restart-registry/favorites-filters', {
        edit: function () {
            return el(
                'p',
                { style: { fontStyle: 'italic', opacity: 0.7 } },
                __('Favorites room/tier filter bar (renders on the front end)', 'restart-registry')
            );
        },
        save: function () {
            return null;
        },
    });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n);
```

- [ ] **Step 4: Run the JS test**

Run: `cd plugin && npx jest restart-registry-favorites-blocks`
Expected: PASS (4 tests).

- [ ] **Step 5: Create the PHP registration class**

Create `plugin/public/class-restart-registry-favorites-blocks.php`:

```php
<?php

/**
 * Registers the restart-registry/favorites-* blocks (Room > Row > Item,
 * plus Filters) used on the Our Favorites page.
 */
class Restart_Registry_Favorites_Blocks
{
    public function register_blocks(): void
    {
        wp_register_script(
            'restart-registry-favorites-blocks',
            plugin_dir_url(__FILE__) . 'blocks/index.js',
            ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'],
            RESTART_REGISTRY_VERSION,
            true
        );

        foreach (['favorites-item', 'favorites-row', 'favorites-room', 'favorites-filters'] as $block) {
            register_block_type(plugin_dir_path(__FILE__) . 'blocks/' . $block);
        }
    }
}
```

- [ ] **Step 6: Hook it into the plugin bootstrap**

In `plugin/includes/class-restart-registry.php`, add to `load_dependencies()` (after the `public/class-restart-registry-public.php` require, around line 43):

```php
        require_once plugin_dir_path(dirname(__FILE__)) . 'public/class-restart-registry-favorites-blocks.php';
```

Add a new private method, called from the constructor right after `$this->define_public_hooks();`:

```php
        $this->define_favorites_blocks_hooks();
```

```php
    private function define_favorites_blocks_hooks(): void {
        $favorites_blocks = new Restart_Registry_Favorites_Blocks();
        $this->loader->add_action('init', $favorites_blocks, 'register_blocks');
    }
```

- [ ] **Step 7: Manual smoke test in the browser**

Run: `make up` (if the stack isn't already running), then in the WP admin, create a new draft Page, open the block inserter, search "Favorites Room" — confirm all four blocks appear, confirm dropping a "Favorites Row" block inside "Favorites Room" is allowed and dropping it at the top level (outside a Room) is also allowed (it's not restricted from being top-level, only Item is restricted to living inside a Row and Row is discouraged elsewhere via the Row's own placement — actually per this design only inner-nesting is restricted, not top-level placement of Room/Row), confirm an "Favorites Item" block cannot be inserted directly into the Room block's inserter (only inside a Row). Fill in one item's fields including picking an image via "Choose Image(s)" and preview the page front end to confirm the rendered card shows the image, title, and price.

- [ ] **Step 8: Run the full test suites**

Run: `make plugin-test-js && make plugin-test-php`
Expected: both green.

- [ ] **Step 9: Commit**

```bash
git add plugin/public/blocks/index.js plugin/public/class-restart-registry-favorites-blocks.php plugin/includes/class-restart-registry.php plugin/tests/js/restart-registry-favorites-blocks.test.js
git commit -m "feat: register favorites blocks and their editor JS"
```

---

### Task 7: Migration WP-CLI command

**Files:**
- Create: `plugin/includes/class-restart-registry-favorites-migration-command.php`
- Modify: `plugin/restart-registry.php` (register the command when running under WP-CLI)
- Test: `plugin/tests/unit/FavoritesMigrationCommandTest.php`

**Interfaces:**
- Consumes: nothing from other tasks directly (works against raw shortcode text), but its OUTPUT (block markup) must exactly match the block names/attributes Tasks 2-5 registered, so a follow-up manual run (Task 8) round-trips correctly.
- Produces: `Restart_Registry_Favorites_Migration_Command::build_block_markup(array $rooms): string` and `::capture_tree(string $content): array` — both `public static`, tested directly (no WP-CLI runtime needed for these).

- [ ] **Step 1: Write the failing tests**

Create `plugin/tests/unit/FavoritesMigrationCommandTest.php`:

```php
<?php
declare(strict_types=1);

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class FavoritesMigrationCommandTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_json_encode')->alias('json_encode');
    }

    protected function tearDown(): void {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_build_block_markup_produces_nested_block_comments(): void {
        $rooms = [
            [
                'title' => 'Living Room',
                'rows'  => [
                    [
                        'title' => 'Sofa',
                        'items' => [
                            ['tier' => 'save', 'title' => 'Budget Sofa', 'price' => '299.00', 'images' => ['https://a.test/1.jpg']],
                        ],
                    ],
                ],
            ],
        ];

        $markup = Restart_Registry_Favorites_Migration_Command::build_block_markup($rooms);

        $this->assertStringContainsString('<!-- wp:restart-registry/favorites-room {"title":"Living Room"} -->', $markup);
        $this->assertStringContainsString('<!-- wp:restart-registry/favorites-row {"title":"Sofa"} -->', $markup);
        $this->assertStringContainsString('"title":"Budget Sofa"', $markup);
        $this->assertStringContainsString('<!-- /wp:restart-registry/favorites-room -->', $markup);

        $blocks = parse_blocks_test_helper($markup);
        $this->assertSame('restart-registry/favorites-room', $blocks[0]['blockName']);
        $this->assertSame('restart-registry/favorites-row', $blocks[0]['innerBlocks'][0]['blockName']);
        $this->assertSame('restart-registry/favorites-item', $blocks[0]['innerBlocks'][0]['innerBlocks'][0]['blockName']);
        $this->assertSame('Budget Sofa', $blocks[0]['innerBlocks'][0]['innerBlocks'][0]['attrs']['title']);
    }

    public function test_capture_tree_parses_nested_shortcode_content(): void {
        Functions\when('shortcode_atts')->alias(function (array $defaults, $atts) {
            return array_merge($defaults, is_array($atts) ? $atts : []);
        });
        Functions\when('do_shortcode')->alias(function (string $content) {
            $tags = [
                'restart_item'           => 'test_capture_item_cb',
                'restart_favorites_row'  => 'test_capture_row_cb',
                'restart_favorites_room' => 'test_capture_room_cb',
            ];
            foreach ($tags as $tag => $fn) {
                $content = preg_replace_callback(
                    '/\[' . $tag . '\b([^\]]*)\](.*?\[\/' . $tag . '\]|)/s',
                    function ($m) use ($tag, $fn) {
                        preg_match_all('/(\w+)="([^"]*)"/', $m[1], $attrMatches, PREG_SET_ORDER);
                        $atts = [];
                        foreach ($attrMatches as $am) {
                            $atts[$am[1]] = $am[2];
                        }
                        $inner = $m[2] !== '' ? preg_replace('/^\[[^\]]*\]|\[\/[^\]]*\]$/', '', $m[2]) : null;
                        return call_user_func($fn, $atts, $inner);
                    },
                    $content
                );
            }
            return $content;
        });

        $content = '[restart_favorites_room title="Living Room"][restart_favorites_row title="Sofa"][restart_item tier="save" title="Budget Sofa" price="299.00" image="https://a.test/1.jpg"][/restart_favorites_row][/restart_favorites_room]';

        $rooms = Restart_Registry_Favorites_Migration_Command::capture_tree($content);

        $this->assertSame('Living Room', $rooms[0]['title']);
        $this->assertSame('Sofa', $rooms[0]['rows'][0]['title']);
        $this->assertSame('Budget Sofa', $rooms[0]['rows'][0]['items'][0]['title']);
        $this->assertSame(['https://a.test/1.jpg'], $rooms[0]['rows'][0]['items'][0]['images']);
    }
}

function test_capture_item_cb(array $atts): string {
    $raw    = !empty($atts['images']) ? $atts['images'] : ($atts['image'] ?? '');
    $images = array_values(array_filter(array_map('trim', explode(',', $raw))));
    return json_encode([
        'tier' => $atts['tier'] ?? '', 'title' => $atts['title'] ?? '', 'price' => $atts['price'] ?? '',
        'images' => $images, 'retailer' => $atts['retailer'] ?? '', 'description' => $atts['description'] ?? '',
        'url' => $atts['url'] ?? '', 'notes' => $atts['notes'] ?? '', 'quantity' => $atts['quantity'] ?? '1',
    ]);
}

function test_capture_row_cb(array $atts, ?string $inner): string {
    $items = Restart_Registry_Favorites_Migration_Command::extract_json_objects(do_shortcode((string) $inner));
    return json_encode(['title' => $atts['title'] ?? '', 'items' => $items]);
}

function test_capture_room_cb(array $atts, ?string $inner): string {
    $rows = Restart_Registry_Favorites_Migration_Command::extract_json_objects(do_shortcode((string) $inner));
    return json_encode(['title' => $atts['title'] ?? '', 'rows' => $rows]);
}

function parse_blocks_test_helper(string $markup): array {
    return parse_blocks($markup);
}
```

*Note: `parse_blocks()` is a real WordPress core function (pure PHP, no DB access), safe to call directly in these unit tests without stubbing — it's the same parser WordPress itself uses to read block markup back out of `post_content`, which is exactly what this test needs to verify round-trips correctly.*

- [ ] **Step 2: Run it, verify it fails**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesMigrationCommandTest.php`
Expected: FAIL — `Restart_Registry_Favorites_Migration_Command` does not exist yet.

- [ ] **Step 3: Create the command class**

Create `plugin/includes/class-restart-registry-favorites-migration-command.php`:

```php
<?php

/**
 * WP-CLI: wp restart-registry migrate-favorites-page <page_id>
 *
 * Converts a page's existing [restart_favorites_room]/[restart_favorites_row]/
 * [restart_item]/[restart_favorites_filters] shortcode text into native
 * restart-registry/favorites-* block markup, in place, on the same post.
 */
class Restart_Registry_Favorites_Migration_Command
{
    /**
     * Converts a page's nested favorites shortcodes into native blocks.
     *
     * ## OPTIONS
     *
     * <page_id>
     * : ID of the page whose content should be converted.
     *
     * [--dry-run]
     * : Print the resulting block markup without saving.
     *
     * ## EXAMPLES
     *
     *     wp restart-registry migrate-favorites-page 52
     *
     * @when after_wp_load
     */
    public function __invoke(array $args, array $assoc_args): void
    {
        $page_id = (int) $args[0];
        $post    = get_post($page_id);

        if (!$post) {
            WP_CLI::error("No post found with ID {$page_id}.");
            return;
        }

        $has_filters = str_contains($post->post_content, '[restart_favorites_filters]');
        $rooms       = self::capture_tree($post->post_content);

        if (empty($rooms)) {
            WP_CLI::error('No [restart_favorites_room] content found on that page.');
            return;
        }

        $markup = self::build_block_markup($rooms);
        if ($has_filters) {
            $markup = "<!-- wp:restart-registry/favorites-filters /-->\n\n" . $markup;
        }

        if (!empty($assoc_args['dry-run'])) {
            WP_CLI::log($markup);
            return;
        }

        wp_update_post(['ID' => $page_id, 'post_content' => $markup]);
        WP_CLI::success("Converted page {$page_id} to native favorites blocks.");
    }

    /**
     * Temporarily swaps the real shortcode handlers for JSON-capturing ones
     * and runs do_shortcode() on the raw content, reusing WordPress's own
     * shortcode parser (attribute parsing, nesting) instead of reinventing
     * one. Each capture handler returns a JSON-encoded object instead of
     * HTML; extract_json_objects() splits an enclosing handler's expanded
     * content back into the array of objects its children produced. This
     * command runs once per WP-CLI invocation and the process exits
     * immediately after, so the real handlers never need to be restored.
     *
     * @return array<int, array{title:string, rows:array}>
     */
    public static function capture_tree(string $content): array
    {
        remove_shortcode('restart_item');
        remove_shortcode('restart_favorites_row');
        remove_shortcode('restart_favorites_room');

        add_shortcode('restart_item', function (array $atts) {
            $a = shortcode_atts([
                'title' => '', 'price' => '', 'image' => '', 'images' => '',
                'description' => '', 'url' => '', 'retailer' => '', 'notes' => '',
                'quantity' => '1', 'tier' => '',
            ], $atts, 'restart_item');

            $raw    = !empty($a['images']) ? $a['images'] : $a['image'];
            $images = array_values(array_filter(array_map('trim', explode(',', $raw))));

            return wp_json_encode([
                'tier' => $a['tier'], 'title' => $a['title'], 'price' => $a['price'],
                'images' => $images, 'retailer' => $a['retailer'],
                'description' => $a['description'], 'url' => $a['url'],
                'notes' => $a['notes'], 'quantity' => $a['quantity'],
            ]);
        });

        add_shortcode('restart_favorites_row', function (array $atts, $inner = null) {
            $a     = shortcode_atts(['title' => ''], $atts, 'restart_favorites_row');
            $items = self::extract_json_objects(do_shortcode((string) $inner));
            return wp_json_encode(['title' => $a['title'], 'items' => $items]);
        });

        add_shortcode('restart_favorites_room', function (array $atts, $inner = null) {
            $a    = shortcode_atts(['title' => ''], $atts, 'restart_favorites_room');
            $rows = self::extract_json_objects(do_shortcode((string) $inner));
            return wp_json_encode(['title' => $a['title'], 'rows' => $rows]);
        });

        $expanded = do_shortcode($content);

        return self::extract_json_objects($expanded);
    }

    /**
     * Splits a string containing zero or more concatenated top-level JSON
     * objects (produced back-to-back by capture-mode shortcode handlers,
     * possibly with whitespace/stray markup between them) into the decoded
     * array of each object. Tracks string-escaping and brace depth so JSON
     * string values containing "{" or "}" don't throw off the split.
     */
    public static function extract_json_objects(string $str): array
    {
        $objects  = [];
        $depth    = 0;
        $inString = false;
        $escaped  = false;
        $start    = null;

        for ($i = 0, $len = strlen($str); $i < $len; $i++) {
            $ch = $str[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }
                continue;
            }

            if ($ch === '"') {
                $inString = true;
                continue;
            }

            if ($ch === '{') {
                if ($depth === 0) {
                    $start = $i;
                }
                $depth++;
            } elseif ($ch === '}') {
                $depth--;
                if ($depth === 0 && $start !== null) {
                    $decoded = json_decode(substr($str, $start, $i - $start + 1), true);
                    if (is_array($decoded)) {
                        $objects[] = $decoded;
                    }
                    $start = null;
                }
            }
        }

        return $objects;
    }

    /**
     * @param array<int, array{title:string, rows:array}> $rooms
     */
    public static function build_block_markup(array $rooms): string
    {
        return implode("\n\n", array_map([self::class, 'room_markup'], $rooms));
    }

    private static function room_markup(array $room): string
    {
        $rows = implode("\n\n", array_map([self::class, 'row_markup'], $room['rows'] ?? []));
        return self::block_markup('restart-registry/favorites-room', ['title' => $room['title'] ?? ''], $rows);
    }

    private static function row_markup(array $row): string
    {
        $items = implode("\n\n", array_map([self::class, 'item_markup'], $row['items'] ?? []));
        return self::block_markup('restart-registry/favorites-row', ['title' => $row['title'] ?? ''], $items);
    }

    private static function item_markup(array $item): string
    {
        return self::block_markup('restart-registry/favorites-item', $item);
    }

    private static function block_markup(string $name, array $attrs, string $inner = ''): string
    {
        $json = $attrs ? ' ' . wp_json_encode($attrs) : '';
        if ($inner === '') {
            return '<!-- wp:' . $name . $json . ' /-->';
        }
        return '<!-- wp:' . $name . $json . ' -->' . "\n" . $inner . "\n" . '<!-- /wp:' . $name . ' -->';
    }
}
```

- [ ] **Step 4: Run the tests again**

Run: `cd plugin && ./vendor/bin/phpunit tests/unit/FavoritesMigrationCommandTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Register the command with WP-CLI**

In `plugin/restart-registry.php`, after `run_restart_registry();`, add:

```php
if (defined('WP_CLI') && WP_CLI) {
	require_once plugin_dir_path(__FILE__) . 'includes/class-restart-registry-favorites-migration-command.php';
	WP_CLI::add_command('restart-registry migrate-favorites-page', 'Restart_Registry_Favorites_Migration_Command');
}
```

- [ ] **Step 6: Run the full PHP suite**

Run: `make plugin-test-php`
Expected: green.

- [ ] **Step 7: Commit**

```bash
git add plugin/includes/class-restart-registry-favorites-migration-command.php plugin/restart-registry.php plugin/tests/unit/FavoritesMigrationCommandTest.php
git commit -m "feat: add wp restart-registry migrate-favorites-page CLI command"
```

---

### Task 8: Migrate the live `/our-favorites` page and verify

**Files:** none (operational task against the local dev database).

**Interfaces:** none — this is the end-to-end verification that Tasks 1-7 work together correctly on real content.

- [ ] **Step 1: Dry-run the migration against the real page**

Run: `docker compose exec -T wordpress wp restart-registry migrate-favorites-page 52 --dry-run --allow-root`
Expected: prints nested `<!-- wp:restart-registry/favorites-room {...} -->` markup for both "Living Room" and "Bathroom", each containing their rows and items, matching the structure in `restart_favorites_shortcodes.txt`. Read through it and confirm every item title from that file appears (Budget Sofa, Mid Sofa, Luxury Sofa, Basic Table, Oak Table, Designer Table, Basic Towels, Plush Towels, Turkish Towels) and that a `favorites-filters` block is prepended (the source page has `[restart_favorites_filters]`).

- [ ] **Step 2: Take a "before" screenshot for comparison**

Use the `/browse` skill: navigate to `http://localhost:8083/our-favorites`, take a full-page screenshot, save it as the "before" reference.

- [ ] **Step 3: Run the migration for real**

Run: `docker compose exec -T wordpress wp restart-registry migrate-favorites-page 52 --allow-root`
Expected: `Success: Converted page 52 to native favorites blocks.`

- [ ] **Step 4: Verify the page still renders identically on the front end**

Use the `/browse` skill: navigate to `http://localhost:8083/our-favorites` again, take a screenshot, and diff against the "before" screenshot from Step 2 — the rendered HTML/CSS should be pixel-identical (same `render_room()`/`render_row()`/`render_item()`/`render_filters()` functions produce the output either way). Also check `$B console --errors` for no new JS errors.

- [ ] **Step 5: Verify the block editor now shows real blocks, not Shortcode blocks**

In wp-admin, open the Page editor for post 52. Confirm the content area shows "Favorites Filters", "Favorites Room" (x2), "Favorites Row" (x3), and "Favorites Item" (x9) blocks in the block list/outline view — not Shortcode blocks. Confirm editing one item's title in the block inspector and saving updates the front end correctly.

- [ ] **Step 6: Run the full test suites one final time**

Run: `make plugin-test-php && make plugin-test-js`
Expected: both green.

- [ ] **Step 7: Commit** (only if Step 5's manual edit-and-save left anything to commit in version control — the migration itself already changed the database, not tracked files; skip this step if there's nothing to `git add`)

---

## Todo

- [ ] Task 1: Extract `Restart_Registry_Favorites_Renderer` from the four shortcode callbacks
- [ ] Task 2: `favorites-item` block (block.json + render.php)
- [ ] Task 3: `favorites-row` block (block.json + render.php)
- [ ] Task 4: `favorites-room` block (block.json + render.php)
- [ ] Task 5: `favorites-filters` block (block.json + render.php)
- [ ] Task 6: Register all four blocks + editor JS (`public/blocks/index.js`)
- [ ] Task 7: `wp restart-registry migrate-favorites-page` CLI command
- [ ] Task 8: Migrate the live `/our-favorites` page (post 52) and verify front end + editor

---

# Plan: Fetch-URL auto-populate for the favorites-item block

## What
Add a "Fetch" button to the `favorites-item` block editor (Our Favorites page), so admins can paste a product URL and auto-populate Title, Price, Description, and Image — instead of hand-typing every field per item. Mirrors the registry page's existing "paste a link → Fetch → autofill" flow (`rr-add-item-form` / `ajax_fetch_url` / `Restart_Registry_Product_Scraper`).

## Why
Today, adding a favorites item means inserting a block and manually typing Title, Price, Product URL, Description, and picking images one at a time in the block inspector (`plugin/public/blocks/index.js`). The registry page already solved this exact problem with a reusable, ownership-agnostic AJAX endpoint (`restart_registry_fetch_url` → `ajax_fetch_url()` → `Restart_Registry_Product_Scraper`), returning `name`/`price`/`image_url`/`description` from a pasted URL.

## Scope
1. `plugin/public/class-restart-registry-favorites-blocks.php` — `wp_localize_script` on the `restart-registry-favorites-blocks` handle with `ajaxUrl` (`admin_url('admin-ajax.php')`) and a `restart_registry_nonce`.
2. `plugin/public/blocks/index.js` — in the `favorites-item` block's `edit()`, add a "Fetch" button next to the Product URL field. On click: POST `url` to `restart_registry_fetch_url`; on success map `name→title`, `price`, `description`, `image_url→images[0]` (only fill attributes that are currently empty, never clobber manual edits); show loading/error state on the button.
3. `plugin/tests/js/restart-registry-favorites-blocks.test.js` — cases for: fetch success populates empty attributes, fetch failure surfaces an error, existing non-empty fields are not overwritten.
4. No Lambda or theme changes. No changes to the front-end quick-add flow (registry visitors adding favorites items to their own registry) — that already works and isn't part of this request.

## Todo
- [x] Branch: `feat/favorites-fetch-url`
- [x] `class-restart-registry-favorites-blocks.php`: localize `ajaxUrl` + nonce on the block editor script handle
- [x] `blocks/index.js`: "Fetch" button in `favorites-item` edit(), wired to `restart_registry_fetch_url`, fill-empty-only mapping, loading/error states
- [x] `restart-registry-favorites-blocks.test.js`: fetch success / failure / no-clobber cases (9/9 pass)
- [x] `make plugin-test-php && make plugin-test-js` green (324 PHP, 135 JS)
- [x] Manual test: paste a real product URL in the block inspector, click Fetch, confirm fields populate and front end renders correctly — done via real editor session (see next section)
- [ ] Once this favorites work is finished: create a separate branch and commit `ideas/scrapfly-fallback-for-blocked-retailers.md` (currently untracked on this branch, deliberately kept out of this PR)

---

# Bug fix: favorites tier badge overlaps item title when item has no image

## Symptom
Andrew reported the tier badge (Save/Spend/Splurge) hiding the item title on the "Our Favorites" page, reproducing at every screen size tested.

## Root cause
`.rr-article-item__tier-badge` is `position: absolute; top: 12px; left: 12px;` relative to the whole card (`.rr-article-item--tier { position: relative; }`), expecting the `.rr-article-item__media` block (~180-220px tall) to occupy that top area. `render_item()` (`class-restart-registry-favorites-renderer.php`) only emits the media wrapper `if (count($images) >= 1)` — when an item has no image (e.g. a Pottery Barn item whose Fetch never found one, per the retailer-blocking issue from earlier), the wrapper is skipped entirely, the title becomes the first thing in the card, and the badge lands directly on top of it.

Confirmed via `getComputedStyle()`/`getBoundingClientRect()` on a live page with 3 test items (1 with an image, 2 without): the 2 image-less items showed badge/title bounding-box overlap, the 1 with an image didn't. Screenshot before/after confirms visually.

## Fix
`render_item()` now always renders the `.rr-article-item__media` wrapper div, even with zero images — it already has a neutral `background: var(--rr-mint-bg)` in CSS, so an empty wrapper reads as an intentional placeholder rather than a layout bug.

## Verification
- New regression test (`FavoritesRendererTest::test_render_item_renders_media_placeholder_without_images`) asserts the wrapper is present with no `<img>`/carousel inside for a title-only item.
- Live browser check: all 3 test cards (1 with image, 2 without) show `hasMedia: true` and `overlap: false` after the fix; before, both image-less cards overlapped.
- Screenshot: titles fully readable, badges sitting cleanly on the photo or the placeholder block.

## Todo
- [x] Branch: `fix/favorites-badge-overlap-no-image`
- [x] `class-restart-registry-favorites-renderer.php`: always render `.rr-article-item__media` wrapper, even with no images
- [x] `FavoritesRendererTest.php`: regression test for the no-image case
- [x] `make plugin-test-php && make plugin-test-js` green (325 PHP, 136 JS)

---

# Bug fix: new favorites room reverted to the 1-column grid bug (813fd68) via stale cached JS

## Symptom
Andrew added a new "Bathroom" room to the Our Favorites page; its items rendered in one column with lots of whitespace, the exact symptom 813fd68 already fixed.

## Root cause
`RESTART_REGISTRY_VERSION` (`plugin/restart-registry.php`) stayed at `1.2.10` through three later commits that edited `plugin/public/blocks/index.js` — `ea19623`, `24fa879`, and `813fd68` itself. `wp_register_script()` for the block-editor bundle (`class-restart-registry-favorites-blocks.php`) uses that constant as its `?ver=` cache-busting query string, so any browser that had already cached `index.js` under `?ver=1.2.10` kept serving the **pre-813fd68** bundle — the one whose row/room `save()` wraps children in a `<div class="wp-block-...">`, which becomes the CSS grid's only child.

Confirmed by pulling the Our Favorites page's `post_content` from the DB: the older "Bedroom" room (saved with a fresh JS load) has bare, wrapper-less block markup; the new "Bathroom" room had `<div class="wp-block-restart-registry-favorites-room">` / `...-favorites-row">` wrappers baked in — proof the editor session that saved it was still running the old bundle.

## Fix
- Bumped `RESTART_REGISTRY_VERSION` (and the plugin header `Version:`) to `1.2.11` so the corrected `index.js` cache-busts for every browser going forward.
- Data fix: stripped the two stray wrapper divs from the already-saved "Bathroom" room's `post_content` directly (bumping the version doesn't retroactively repair markup already in the DB) — verified via `wp post get`/`wp post update`.

## Verification
- `wp post get 25 --field=post_content` — 0 occurrences of the wrapper class after the fix.
- Rendered `/our-favorites/` front end: `.rr-favorites-row__cards` for "Towels" has exactly 3 direct `.rr-article-item` children, no wrapper div — matches the working "Bedroom" room's structure.
- `make plugin-test-php && make plugin-test-js` green (325 PHP, 136 JS).

## Todo
- [x] Branch: `fix/favorites-stale-js-version-bump`
- [x] `restart-registry.php`: bump `RESTART_REGISTRY_VERSION` / `Version:` header to 1.2.11
- [x] Data fix: strip stray wrapper divs from the "Bathroom" room's `post_content` via wp-cli
- [x] Verified rendered front end shows a 3-column grid for the new room
- [x] `make plugin-test-php && make plugin-test-js` green (325 PHP, 136 JS)
- [ ] Consider a CI/lint check or Makefile reminder to bump `RESTART_REGISTRY_VERSION` whenever `plugin/public/blocks/index.js` changes — this is the second time a JS fix shipped without a version bump
- [x] Verified live via browser: no overlap with or without an image, screenshot confirms

---

# Bug fix: first-time sign-in through /login/ shows "Cookies are blocked" (2026-12-28)

`/login/` posted `testcookie=1`, but only wp-login.php sets the matching cookie. A browser that had
never visited wp-login.php was signed in, then shown the WordPress error screen.

- [x] Branch `fix/login-test-cookie` off main
- [x] Regression test in `LoginFormTest`, remove the hidden field
- [x] Theme 1.2.21
- [x] PR #113 merged (764d5ec)
- [ ] `theme/v1.2.21` released, zip installed on production

`feat/registry-start-and-find` was rebased on this fix and moved to 1.2.22.

---

# Plan: registry start and find journeys (2026-12-28) - AGREED

Branch: `feat/registry-start-and-find`. Source: local design audit (design C+, gift-giver journey D).

## Problems
1. Logged-out `/start-a-registry/` offers only "Log In" (`theme/functions.php` `restart_start_registry`).
   Registering also drops the visitor on the homepage (`plugin/mu-plugins/restart-auth.php`), losing intent.
2. No menu or footer link to find a registry. `/registry/` lists public registries with no search.
3. `/find-a-registry/` is an empty page, linked from the FAQ and the archived-registry notice.
4. Homepage ends in five paragraphs of centered text and shows no example registry.

## Proposed changes
1. Start prompt: primary "Create a free account" plus "Log in". Both return to `/start-a-registry/`.
   Register form and AJAX handler accept a `redirect_to`, checked with `wp_validate_redirect`.
2. Add "Find a Registry" to header and footer. Add name search on `/registry/` (public registries only).
3. Redirect `/find-a-registry/` to `/registry/`.
4. Replace the welcome block with a short intro plus a labelled example registry.

## Decisions
- Sign-up path: **Option A (chosen)**. Option B is kept here in case we want to try it.
  - A, sign up first: the start prompt offers Create account and Log in, both returning to the
    registry form. Small change, no new storage. Risk: visitors leave at the account step.
  - B, draft then sign up: a logged-out visitor fills in the registry form, we hold the draft
    (e.g. localStorage, or a server transient keyed by a cookie), and create the registry after
    registration or login. Less up-front friction, more work: draft storage, expiry, hand-off,
    spam handling. Try if many visitors reach /start-a-registry/ and do not register.
- Search matches registry title and owner display name, public registries only.
- Homepage keeps all the welcome text, left-aligned, with a labelled example registry above it.
- Also: teal contrast, missing "Read more" buttons, mobile header and card margins,
  Our Favorites byline.

## Todo
- [x] Start prompt, and return to the form after register or login (d6bb300)
- [x] Find a Registry: header and footer links, name search, redirect /find-a-registry/ (d6bb300)
- [x] Homepage: example registry, left-aligned text, typo, "Read more" buttons (d6bb300)
- [x] Teal contrast (d6bb300)
- [x] Mobile header name and card margins (d6bb300)
- [x] Our Favorites byline (d6bb300)
- [x] Tests green, then before/after evaluation (d6bb300)

## Evaluation
Same two journeys before and after, at 1440px and 375px: (a) new visitor to created registry,
(b) friend to someone's registry. Record clicks, dead ends and where they land, then re-score
with the audit rubric. This measures friction, not real visitor behavior.

## Results (local stack, 2026-12-28)
- New visitor to created registry: 6 clicks with a dead end (traced from code) -> 4 clicks (walked).
- Friend to a public registry from the homepage: no path -> 2 clicks (walked).
- Tests: theme 77 PHP / 100 JS, plugin 338 PHP / 142 JS, all passing.
- Menu now collapses below 1240px (six items did not fit at 1024-1200px).
- Not tested: production, email flows, adding items.

## Open, needs a decision before merge
- [x] New registries are private unless the owner opts in (theme form and Lambda API)
- [x] Optional display name at sign-up, so friends can search a real name
- [x] Header search was squeezed out by the sixth menu item; spacing tightened

## Follow-ups (not done)
- [x] Logged-out invitees to a private registry are asked to sign in, then returned to it.
- [x] First-time sign-in through /login/ showed "Cookies are blocked" (also on main); fixed.
- [ ] Registries already public stay public; review whether their owners meant it.
- [ ] The Lambda change needs its own deploy.
