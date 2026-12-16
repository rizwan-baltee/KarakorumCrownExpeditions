# Karakorum Crown Expeditions — SEO & Source-Code Audit

**Audit date:** 2026-12-16
**Audit target:** `https://karakorumcrownexpeditions.com/`
**Audit mode:** Repository/source review, not a live crawl
**Outcome:** High-priority privacy exposure and multiple crawl/indexing and metadata risks need attention before treating the site as SEO-ready.

## Executive verdict

The Laravel app has useful SEO foundations (server-rendered Blade pages, route-level titles, a canonical tag, organization JSON-LD, a sitemap route, and crawlable trek/blog content). The original source review identified an unauthenticated booking-data exposure, blocked pagination, generic descriptions, and scheduled-post leakage. **This follow-up implemented targeted code fixes for those issues in the current branch**; the changes are not production-verified because PHP/runtime and live-site access are unavailable.

### Implemented in this branch

- Booking thank-you and voucher routes now require expiring signed URLs. Admin and customer links generate signatures; booking views receive private/no-store, noindex, and no-referrer headers. Ads/third-party scripts are suppressed throughout the booking flow, and the voucher uses the local built stylesheet instead of external JavaScript.
- Booking submission, lookup, and chatbot endpoints have Laravel rate limits.
- Direct blog detail and related-post queries now enforce the publication timestamp.
- Pagination URLs are allowed in robots.txt and receive page-aware canonicals; canonicals now use configured `APP_URL` rather than the incoming request host.
- Unique descriptions were added for home, trek/type, blog archive/category/tag, visa, and booking pages.
- Mismatched legacy contact details in the customer voucher and booking email were corrected to match the primary contact details elsewhere in the site.
- Added feature tests for unsigned booking access and future-dated post visibility.

**Checks completed:** `npm ci --ignore-scripts` and `npm run build` succeeded; a static PHP parser accepted all modified PHP files; audit JSON parses; `git diff --check` is clean. **Not verified:** native `php -l`, Laravel feature tests, deployed proxy/`APP_URL` behavior, actual crawl/indexing, and live performance. The static parser is not a substitute for PHP/Laravel runtime tests. Do not deploy these changes without running the PHP suite and checking a staging deployment.

**SEO health score: N/A (not measured).** This repository-only inspection cannot produce a defensible full-site score: no live page fetch, crawl, response headers, rendered screenshots, field/lab performance, Search Console, analytics, SERP, or backlink data were available. See Coverage and limitations.

## Coverage and limitations

| Area | Status | Notes |
|---|---|---|
| Routes, controllers, models, migrations, Blade views, robots.txt, sitemap source, app/config | Reviewed | Static inspection of tracked source, including route and template cross-checks. |
| Live homepage and crawl | Not run | This environment only permits outbound network access to GitHub-related hosts; the supplied website could not be fetched. |
| `scratch_rendered_page.html` | Inspected and checked with claude-seo `page_checks.py` / `parse_html.py` as a local artifact only | It has a sensible 47-character title, 147-character description, one H1, 575 words, and syntactically parseable Organization JSON-LD. It also contains localhost canonical/OG/schema URLs, 7 mixed-content resources, and 4 images without intrinsic dimensions. This is not proof of production behavior; see `local-render-page-checks.json` and verify the live site. |
| Robots/sitemap HTTP responses, redirects, TLS, security headers | Not measured | Source file/route only; no HTTP response evidence. |
| Lighthouse, Core Web Vitals, mobile rendering, accessibility | Not measured | Static source suggests opportunities but cannot establish field or lab outcomes. |
| Schema validity | Source reviewed, not validator-tested | Embedded Article JSON-LD should be generated/validated safely; no live rendered response was available. |
| GSC, GA4, CrUX, DataForSEO, SERP/competitors/backlinks | Unavailable | No connected credentials/tools or live external search data. |
| PHP tests/lint | Not run | PHP, Composer, and `vendor/` are absent in the workspace. A JS-based PHP parser accepted the changed PHP files, but native PHP lint and Laravel execution remain unavailable. Two focused feature tests were added for unsigned booking-route denial and future-dated post denial; the pre-existing tests are still only a welcome-route smoke test and a trivial assertion. |

The repository contains about 44,000 source lines across 168 files (excluding Git, built assets, and media). Public asset files were size-inventoried but not downloaded/probed from production. The linked toolkit’s deterministic `page_checks.py`, `parse_html.py`, and `validate_audit_data.py` were set up in an isolated temporary Python environment and run where their inputs were available. The audit-data validator reported no errors and warned that live-audit sections were missing; they are intentionally omitted because there is no crawl/SERP/analytics evidence. The saved snapshot check is `local-render-page-checks.json`. This report distinguishes confirmed code behavior from deployment-dependent risks and unverified business claims.

## Critical / P1 — Fix immediately

### 1. Fixed in this branch: public sequential booking URLs disclosed personal and trip information

**Original evidence (before this follow-up):** `routes/web.php:59-60` exposed `/booking/thankyou/{id}` and `/booking/{id}/download` without signature middleware; `BookingController.php:219-231` loaded records by numeric ID. The templates display names, email, phone, country, dates, traveler counts, trip/package, amounts, and free-text requirements (`resources/views/booking/thankyou.blade.php:53-103`; `resources/views/booking/download.blade.php:77-168`). **Current branch:** routes now require Laravel signed URLs; generated customer links expire after 48 hours and admin voucher links after 30 minutes.

**Impact:** Anyone who guesses/enumerates an ID can retrieve another traveler’s personal information. The endpoints also render these details under the normal public site layout; `layouts/app.blade.php:8-10` includes third-party AdSense JavaScript globally. `robots.txt` is not an access-control mechanism.

**Fix:** Stop identifying public booking records by sequential ID. Use a high-entropy, expiring signed token scoped to the booking and/or require the same verified email/reference check used by the tracker; keep the authorization check server-side on both endpoints. Return `Cache-Control: private, no-store` and `X-Robots-Tag: noindex, nofollow`; do not load ads/third-party analytics on pages containing traveler data. Review any already exposed records/logs and production indexing.

**Verify:** As an unauthenticated client, request one booking’s thank-you and download paths with a different/no token and expect 404/403. Confirm the legitimate customer flow still works, pages are not cached/shared, and rendered HTML contains no third-party ad/analytics scripts.

## High priority — Fix within 1 week

### 2. Query-string robots rule blocks pagination while canonicals collapse pages

**Evidence:** `public/robots.txt` has `Disallow: /*?*`. Type listings render paginator links (`resources/views/type-treks.blade.php:36-38`), and blog archive/category/tag queries paginate (`app/Http/Controllers/BlogController.php:28,65,84`). The shared canonical is `url()->current()` (`resources/views/partials/seo.blade.php:4,26`), which omits query parameters, so `/type/example?page=2` and `/blog?page=2` point to the first-page URL while robots disallows crawling the paginated URL.

**Impact:** Crawlers can be prevented from discovering later trek/post pages through pagination and cannot fetch those URLs to evaluate their canonical. It can strand deeper content and produce inconsistent indexing signals.

**Fix:** Remove the blanket query-string disallow. Allow crawlable pagination, provide a deliberate canonical policy for page 1 versus page 2+, and noindex or canonicalize only genuinely duplicate search/filter/tracking variants. Keep admin and genuinely private areas blocked only as a crawl hygiene measure; retain server-side access controls.

**Verify:** Fetch production `robots.txt`; crawl a category/blog with >1 page; confirm page 2+ links return 200, are crawlable, and have the intended canonical. Confirm filter/search URLs do not create an uncontrolled crawl space.

### 3. Many page types inherit the same generic description

**Evidence:** The fallback in `resources/views/partials/seo.blade.php:13-14` is a single operator description. Only some templates define `meta_description` (for example About, Blog post, Salajeet, privacy, and terms). Home, trek detail, type/category listing, blog archive/category/tag, visa guide, and booking templates primarily define titles but not unique descriptions (`resources/views/index.blade.php:3`; `trek-detail.blade.php:3`; `type-treks.blade.php:3`; `blog/index.blade.php:3`; `visa-guide.blade.php`; `booking/create.blade.php:3`).

**Impact:** The initial HTML gives multiple materially different pages the same broad snippet, reducing relevance and making page snippets indistinguishable in search results.

**Fix:** Add concise, truthful per-page descriptions: derive trek descriptions from verified trek location/route/duration; use category descriptions; write distinct copy for the homepage, visa guide, blog archive, and booking page. Preserve manually authored post descriptions. Avoid filling these fields with keyword lists.

**Verify:** Render representative home, trek, type, blog archive/category, visa, and booking URLs; compare descriptions for uniqueness and alignment with the visible page. Re-run duplicate-meta checks on the live crawl.

### 4. Future-dated blog posts can be opened directly before publication

**Evidence:** Blog index/category/tag and sitemap filter `published_at <= now()` (`app/Http/Controllers/BlogController.php:14-18,59-65,78-84`; `SitemapController.php:16-19`), but `BlogController::show()` checks only `status = published` (`app/Http/Controllers/BlogController.php:35-40`). Related-post retrieval checks status but not publication time (`:45-50`).

**Impact:** A scheduled article marked published with a future timestamp is omitted from listings/sitemap but is accessible to anyone who knows its slug. This can break an embargo and create mismatched crawl/indexation behavior.

**Fix:** Apply the same published-at guard to the detail lookup and related-post query (and any other public post lookup). Treat a future post as not found until publication time.

**Verify:** Create a published post with a future `published_at`; confirm the direct URL and related-post UI do not expose it before the timestamp, and it appears at publication time.

### 5. Public business/author and product health claims need evidence substantiation

**Evidence:** Homepage copy asserts “Internationally Recognized”, “SECP Licensed”, “Tourism Dept. GB”, and “TripAdvisor Verified” (`resources/views/index.blade.php:81-99`). The homepage controller hardcodes 2,500 travelers, 30 guides, 99% satisfaction, and a 45-trip minimum (`app/Http/Controllers/HomeController.php:49-53`). The About page states license/CUIN, establishment year, and guide credentials (`resources/views/about.blade.php:3-4,14-38`). Article schema labels an author “Licensed Expedition Guide” regardless of which account authored the article (`resources/views/blog/show.blade.php:137-145`). The Salajeet page makes specific health/quality claims including energy, focus, recovery, longevity, and “84+” minerals (`resources/views/salajeet.blade.php:100-184` and meta description at `:4`).

**Impact:** These are material trust, accuracy, and (for health/product claims) advertising-compliance concerns. Search quality systems and users rely on verifiable experience and credentials. The code review cannot confirm whether any claim is true; this is a substantiation gate, not a finding that a claim is false.

**Fix:** Verify every credential, registration, statistic, review/verification statement, and product/health claim against current primary records and evidence. Remove or qualify anything unsubstantiated; calculate metrics from real records where appropriate. Store an author’s real role/credentials and omit unverifiable job titles from JSON-LD. Obtain qualified review for health-product wording before publication.

**Verify:** Keep an internal evidence record per claim (license/registration, dated metrics and calculation, review/partner profile, product test/certification, author credentials) and re-check on content updates.

## Medium priority — Fix within 1 month

### 6. Sitemap marks the homepage as newly changed every time it is generated

**Evidence:** The homepage `<lastmod>` is `now()->tz('UTC')->toAtomString()` in `resources/views/sitemap.blade.php:4-8`. The sitemap is rendered on demand by `SitemapController` (`:12-25`).

**Impact:** The timestamp reports sitemap request time, not page modification time. It can send misleading freshness signals and wastes recrawl attention. `changefreq` and `priority` are also not reliable controls for Google crawling.

**Fix:** Remove homepage `lastmod` unless backed by a stored content-update timestamp; use real `updated_at` values for content pages and ensure edits actually update those dates. Include only canonical, indexable URLs. Add the Salajeet page and any other index-worthy static page if it is intended to rank; keep transactional/personal URLs out.

**Verify:** Generate `/sitemap.xml` twice without content edits and confirm unchanged page lastmod values; validate XML, host, HTTPS, response content type, and sitemap URL coverage against the live site.

### 7. Canonical URLs are based on the incoming request host/scheme

**Evidence:** `resources/views/partials/seo.blade.php:4,26,35` builds canonical and OG URL from `url()->current()`. The sitemap uses Laravel-generated route URLs (`resources/views/sitemap.blade.php:5,11,16,21,26,34,44,54`). `config/app.php:55` falls back to `http://localhost`, and the tracked `scratch_rendered_page.html` also shows localhost for canonical, OG, and JSON-LD URLs.

**Impact:** If production `APP_URL`/trusted-proxy/host redirects are wrong, or multiple host/scheme variants serve content, the site can emit self-canonicals and sitemap links on the wrong hostname. The tracked localhost render is a dev artifact, not evidence that the public site is broken.

**Fix:** Set production `APP_URL` to the one canonical HTTPS origin, enforce HTTP/www normalization at the edge, and generate canonical URLs from a trusted configured origin rather than an unvalidated Host header. Keep proxy trust configured for the actual deployment.

**Verify:** Check production responses on HTTPS, HTTP, www/non-www, and any hosting alias; compare canonical, OG URL, JSON-LD URL, sitemap `<loc>`, and final redirect destination.

### 8. Blog Article JSON-LD is hand-built with escaped HTML interpolation and generic credentials

**Evidence:** `resources/views/blog/show.blade.php:130-162` interpolates database strings directly into a JSON script using Blade `{{ }}` (HTML escaping), and sets the author job title to “Licensed Expedition Guide” for every author (`:137-145`).

**Impact:** HTML entities can become literal characters in JSON-LD values, while control characters/newlines or future content changes can produce malformed JSON. The generic credential can misrepresent the actual author. The schema uses `Article` and dates; no validation is run in this repo.

**Fix:** Construct an array of verified schema properties and JSON-encode the whole object for a script element with safe JSON flags (Laravel’s safe JSON helper/directive). Omit job title unless verified per author; use `BlogPosting` when appropriate, and keep schema values consistent with visible article content.

**Verify:** Test titles/descriptions containing quotes, ampersands, Unicode, `<`, and newline characters; parse every rendered JSON-LD block as JSON, then validate representative production URLs with Google’s Rich Results Test / Schema Markup Validator.

### 9. Static performance opportunities; live Core Web Vitals remain unknown

**Evidence:** The shared layout loads AdSense, Google Fonts, Font Awesome, OwlCarousel CSS, jQuery, OwlCarousel JS, Lenis, and Google Translate on the shared layout (`resources/views/layouts/app.blade.php:8-25,400-404,582`). Several local image files are large: `public/assets/kami.jpeg` ~2.1 MB, `imran.jpg` ~1.2 MB, logo PNG ~1.4 MB, hero WebP ~504 KB. The public assets folder also contains a ~32 MB `salajeet.MOV`; no claim is made that the MOV is requested on initial page load. Some card images omit explicit `width`/`height` attributes (`resources/views/components/trip-card.blade.php:18-24`).

**Impact:** Global third-party requests and oversized assets may increase transfer/CPU costs and affect mobile LCP/INP/CLS. This is a code-level risk only; actual impact needs a production lab/field measurement.

**Fix:** Load vendor scripts/styles only on pages that use them, defer non-critical scripts, consider self-hosting or removing unused libraries, compress/resize images into responsive WebP/AVIF variants, add intrinsic image dimensions, and lazy-load only below-the-fold imagery. Remove or separately serve the 32 MB video if it is unused; use an optimized streaming format if it is intentionally displayed.

**Verify:** Measure mobile and desktop Lighthouse/PageSpeed on representative production URLs; use CrUX/GSC if available. Prioritize measured LCP/INP/CLS regressions rather than relying on static asset size alone.

### 10. Active category routes can expose empty/low-value pages

**Evidence:** `SitemapController.php:14-15` includes every active trek and type, while `TypePageController.php:15-26` returns a 200 paginated page even when a type has no active treks. The empty-state view is at `resources/views/type-treks.blade.php:53-60`.

**Impact:** An active but empty category may be included in the sitemap and indexable despite having little unique value.

**Fix:** Exclude empty categories from the sitemap, or make the page genuinely useful with curated category content. If it should not be indexed while empty, return a suitable status/robots directive until it has inventory.

**Verify:** Test active types with zero, one, and multiple active treks; compare HTTP status, canonical/robots metadata, and sitemap membership.

## Lower priority / backlog

### 11. Automated test coverage does not exercise SEO, privacy, or booking boundaries

**Evidence:** `tests/Feature/ExampleTest.php` only checks `/` returns 200; `tests/Unit/ExampleTest.php` asserts `true` (`:13-18` and `:12`). No tests cover public booking authorization, scheduled post publication, canonical/robots output, pagination, sitemap content, or JSON-LD validity.

**Fix:** Add feature tests for the P1 booking access control first, then future publication, robots/canonical/pagination, sitemap inclusion, and JSON-LD escaping. Run PHP lint and the Laravel suite in a PHP-enabled CI/deployment environment.

## Quick source-level wins

1. Protect the numeric booking endpoints and remove third-party ad scripts from personal-data pages.
2. Remove `Disallow: /*?*` and establish a pagination-aware canonical/noindex policy.
3. Give home, trek/type, blog archive, visa, and booking pages unique descriptions.
4. Apply the publication timestamp check to blog detail and related-post queries.
5. Replace unverified stats/credentials/health claims and generic author credentials only after fact-checking.

## Recheck plan

After the code changes are deployed, verify the P1 route protections and run a public crawl of the canonical production origin. Inspect `robots.txt`, pagination, canonicals, sitemap URLs/lastmod, unique title/description coverage, and every JSON-LD block. Then measure representative mobile/desktop pages with Lighthouse/PageSpeed and compare CrUX/GSC if access is available. Recheck claims and page snippets after the content owners provide substantiation; source-only findings cannot establish real-world indexation or ranking outcomes.
