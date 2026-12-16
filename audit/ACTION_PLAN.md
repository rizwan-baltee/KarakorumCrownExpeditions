# Action Plan — Karakorum Crown Expeditions

Priorities below are based on the source-only audit in [`SEO_SOURCE_AUDIT.md`](SEO_SOURCE_AUDIT.md). “Verify” means a concrete success/falsification check.

**Implemented in the current branch:** signed booking URLs and private response headers; third-party script suppression on booking flows; rate limits for booking, tracker, and chatbot posts; future-publication guards; pagination-aware robots/canonicals; unique descriptions for primary public page templates; consistent customer contact details; and focused regression tests. The corresponding rows below now describe deployment verification and remaining work. PHP tests/lint could not run in this workspace.

## Quick wins (Days 1–7)

| Priority | Task | Surface | Effort | Depends on | Verify / falsify | Leading indicator |
|---|---|---|---|---|---|---|
| P1 | Replace public numeric booking IDs with expiring signed access or email/reference authorization; add private/no-store and noindex headers; remove Ads/third-party scripts from booking detail pages. | Codebase | Medium | Confirm desired customer booking/download flow | Anonymous and wrong-token requests return 403/404; authorized customer can view; response is not cached; no third-party scripts execute. | Zero unauthorized booking detail responses in access logs / automated tests. |
| P1 | Remove the blanket query-string robots disallow; set crawl/canonical rules for pagination vs search/filter/tracking parameters. | Codebase | Low | Agree how page 2+ should be indexed | Production crawler can fetch `/type/{slug}?page=2` and `/blog?page=2`; intended canonical is rendered and no unwanted parameter crawl trap appears. | Page 2+ pages discovered and rendered in production crawl. |
| P1 | Apply publication-time guard to blog detail and related-post queries. | Codebase | Low | None | Future-dated published article returns 404/not found until publish time and is absent from related links/sitemap. | No pre-release post URLs in crawler logs or search index. |
| P1 | Inventory the homepage/author/product claims and substantiate or remove unverified language/statistics. | Content / Business owner | Medium | Business records, licensing and product evidence | Evidence is recorded for every credential, statistic, verification badge, health claim, and author role; remove any unsupported claim. | Verified-claim register is complete; unsupported copy removed. |
| P2 | Add unique descriptions to home, trek, type, blog archive/category/tag, visa, and booking pages. | Codebase / Content | Low | Confirm differentiating page copy | Render representative URLs and compare snippets; each is unique and accurately matches page content. | Duplicate-description count falls to zero for those templates. |

## Strategic investments (Weeks 2–8)

| Priority | Task | Surface | Effort | Depends on | Verify / falsify | Leading indicator |
|---|---|---|---|---|---|---|
| P2 | Generate Article JSON-LD from a structured array using safe JSON serialization; only include verified author facts. | Codebase | Medium | Author role/credentials data | JSON parse succeeds for content with quotes, Unicode, ampersands, `<`, and newlines; validator accepts representative pages. | No invalid JSON-LD or unsupported author data in crawl. |
| P2 | Fix sitemap freshness/coverage: remove request-time homepage `lastmod`, use real modification dates, include index-worthy pages, and exclude empty/ineligible pages. | Codebase | Medium | Decide indexation for Salajeet and legal pages | Sitemap validator passes; repeated generation without content edits retains stable timestamps; every entry is canonical/indexable/200. | Sitemap URL set matches intended indexable URL inventory. |
| P2 | Establish canonical origin/redirect normalization through production `APP_URL`, trusted proxy settings, and edge redirects. | Hosting/DNS + Codebase | Medium | Confirm canonical host and reverse proxy | Test HTTP, HTTPS, www, non-www, aliases; all converge to one HTTPS host and metadata/sitemap share it. | No off-host, localhost, HTTP, or duplicate canonical URLs in crawl. |
| P2 | Measure and reduce shared third-party scripts and image transfer costs. | Codebase / Hosting | Medium | Production measurements and business consent requirements | Lighthouse/PageSpeed before/after on home, trek detail, blog; check mobile field data where available. | Measured LCP/INP/CLS/transfer size improves without breaking functionality. |
| P2 | Add feature tests for booking access control, scheduled publication, robots/canonical/pagination, sitemap, and JSON-LD. | Codebase / CI | Medium | PHP-enabled CI environment | `php artisan test` and PHP lint pass; tests fail when protections are removed. | Coverage includes each high-risk behavior, not only homepage smoke test. |

## 30-day recheck protocol — 2027-01-15

1. Crawl the public canonical origin and capture the homepage, robots.txt, sitemap.xml, and a sample of trek, category, blog, legal, visa, booking, and paginated URLs.
2. Verify P1 booking privacy with anonymous, invalid-token, expired-token, and authorized flows; confirm `no-store` and no ad/analytics scripts on personal-data responses.
3. Confirm page 2+ URLs are crawlable and have the intended canonical; inspect query-parameter search/filter behavior separately.
4. Recount title/description duplicates, sitemap URLs and stale/incorrect `<lastmod>` values; validate rendered JSON-LD.
5. Run mobile and desktop Lighthouse/PageSpeed on representative page templates; use CrUX/GSC only if access is connected and available.
6. Recheck each public license, author, statistic, partner/verification, and Salajeet claim against current evidence. No review rating, ranking position, or traffic claim should be added without measured data.

**Success threshold:** no unauthorized personal-data access; no future-dated article disclosure; no pagination blocked by robots; unique, accurate descriptions across the audited templates; valid, verified-facts-only JSON-LD; sitemap contains only canonical indexable URLs; and measured performance issues are tracked against baseline.
