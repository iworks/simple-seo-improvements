# Feature roadmap — candidates from the WordPress.org "seo" tag survey

> Comparison basis: feature sets of SEOPress, The SEO Framework, SiteSEO,
> SureRank, SEO SIMPLE PACK (surveyed 2026-11), Rank Math (surveyed
> 2026-12, plugin 1.0.283), and Yoast SEO (surveyed 2026-12, plugin 29.0),
> filtered against features
> this plugin already has (meta title/description/robots, OG/Twitter,
> JSON-LD LocalBusiness/Article, XML sitemap + images, robots.txt editor +
> AI-crawler blocking, IndexNow, link rewriting, category/tag prefix removal,
> custom code injection, archives meta).
>
> Tiers:
>
> - **must** — expected of any SEO plugin today; users notice the gap immediately
> - **ok** — standard in this weight class; strong differentiators for a "simple" plugin
> - **nice** — differentiators that stay lightweight; pick selectively
> - **wish** — showcase/future ideas; heavy or out of character for "Simple"

## Rank Math cross-check (2026-12)

Full comparison against https://pl.wordpress.org/plugins/seo-by-rank-math/
confirmed the tiering below. Parity already exists for: meta title/desc/robots
(per type + term), OG/Twitter, LocalBusiness/Article JSON-LD, robots.txt
editing + AI-crawler blocking, IndexNow (Bing), external link attributes,
attachment handling, WMT codes, sitemap with images. We beat Rank Math on
"Tested up to" (7.2 vs 7.1.5) and on telemetry (zero external services vs
seven). Deliberately skipped (wish tier, anti-bloat): redirect manager +
404 monitor, content analysis, Content AI, keyword suggestions, Search
Console dashboards, AI visibility, role manager, white label.

Top priorities from the cross-check (specs at the end of this document):

1. **SEO meta importer** (Yoast/AIOSEO/Rank Math/SEOPress) — closes the
   last open _must_ item; Rank Math's headline UX.
2. **noindex for search results + empty term archives** — closes the
   remaining "partially done" item.
3. **`llms.txt`** — differentiator; Rank Math does not ship it.

## Yoast cross-check (2026-12)

Full comparison against https://pl.wordpress.org/plugins/wordpress-seo/
(plugin 29.0, free vs paid split noted). Parity already exists for: meta
title/desc/robots, OG/Twitter, JSON-LD (LocalBusiness/Article), XML sitemap
with images, robots.txt editing, llms.txt (both shipped 2.4.0 — it is now
table stakes; Yoast lists it in its wp.org tags), meta import from other
plugins, WMT verification, attachment handling, custom code injection,
archives meta. Notable: Yoast puts **IndexNow** and **AI-crawler blocking
(bot blocker)** behind paid plans — we ship both free; keep this in
readme/marketing. Yoast's 29.0 "schema aggregation for NLWeb"
(schemamap.xml, deduplicated graph for AI agents) is the one genuinely new
idea worth tracking (wish tier below); Abilities API exposure is a
lighter-weight differentiator candidate. Deliberately skipped
(anti-bloat): content/readability analysis, AI generate/optimize/summarize,
SEO roles, redirects manager (Premium), internal-linking suggestions,
crawl settings suite, cornerstone workflows, Semrush/Wincher integrations,
Google Docs add-on, front-end SEO inspector (Premium).

## Must

| Feature                                                                                                         | Who has it                             | Notes                                                                                                                                                                                                                         |
| --------------------------------------------------------------------------------------------------------------- | -------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| ~~Custom canonical URL per post/term~~ — **declined**                                                           | SEOPress, TSF, SureRank, SiteSEO, SSP  | Decided against: WP core already prints a canonical for singular pages; per-term canonical is a niche case for a "simple" plugin                                                                                              |
| Webmaster tools verification codes (GSC, Bing, Yandex, Pinterest) — **DONE in 2.4.0**                           | all 5                                  | Shipped: options `wmt_google`/`wmt_bing`/`wmt_yandex`/`wmt_pinterest`, meta tags in `filter_wp_head_add_html_head()`                                                                                                          |
| Attachment handling (redirect attachment pages to parent, noindex attachments) — **DONE in 2.4.0**              | SEOPress, SureRank, TSF                | Shipped: class `attachments`, options `atta_redirect` + `atta_redirect_unattached` (nothing/home), injected via `iworks/simple-seo-improvements/add_post_type_options/opts`; noindex covered by existing `attachment_noindex` |
| Per-page-type default noindex (search, paged, empty categories, date archives) — **partially done, spec below** | TSF, SSP, Rank Math                    | Remaining gaps only: `is_search()` and empty term archives; singular/author/date/term coverage already exists                                                                                                                 |
| Import/export settings + migration from Yoast/AIOSEO/Rank Math — **spec below**                                 | SEOPress, SiteSEO, SureRank, Rank Math | Barrier to entry for switchers; good ops anyway; Rank Math's headline UX                                                                                                                                                      |

## OK

| Feature                                                     | Who has it                                  | Notes                                                                      |
| ----------------------------------------------------------- | ------------------------------------------- | -------------------------------------------------------------------------- |
| Breadcrumbs (output + BreadcrumbList JSON-LD)               | SEOPress, TSF, SiteSEO, SureRank, Rank Math | Fits existing JSON-LD infrastructure (schema part already exists)          |
| Primary term/category selection                             | TSF, SEOPress PRO, SiteSEO                  | Small UX feature, big sitemap/schema payoff                                |
| Disable/redirect author archives (301 or disable)           | TSF, SSP                                    | Complements existing archive meta robots                                   |
| Image SEO: auto `alt`/`title` from filename                 | SEOPress, SureRank, SiteSEO, Rank Math      | Cheap, popular; fits sitemap-images work                                   |
| `llms.txt` generation (AI-readiness) — **spec below**       | SEOPress, SureRank, SiteSEO                 | Sibling to existing AI-crawler blocking; NOT in Rank Math — differentiator |
| Google Analytics / GA4 / GTM snippet field                  | SEOPress, SSP, SiteSEO                      | Merges with existing custom-code injection; just a preset                  |
| SERP / social preview in the metabox (Google snippet, FB/X) | SEOPress, SiteSEO, SureRank                 | UX polish for existing fields, no new SEO surface                          |
| First-run setup / onboarding notice                         | Rank Math (wizard), SureRank                | One-time admin notice walking through the 4 global modes; no new storage   |
| WP-CLI commands (flush sitemap, export settings)            | SEOPress                                    | Project already ships WP-CLI-friendly tooling                              |

## Nice

| Feature                                             | Who has it                             | Notes                                                            |
| --------------------------------------------------- | -------------------------------------- | ---------------------------------------------------------------- |
| Google News sitemap / video sitemap                 | SEOPress PRO, SiteSEO PRO              | Extends existing sitemap class; medium effort                    |
| Custom JSON-LD injection + FAQ/How-to schema        | SEOPress, SureRank, SiteSEO, Rank Math | Extends existing JSON-LD work; RM ships FAQ/HowTo as free blocks |
| IndexNow history/log + all engines (Yandex, Seznam) | SEOPress, SiteSEO                      | Seznam class already exists; log UI is the missing layer         |
| RSS feed footer / before-content options            | SEOPress, SureRank                     | Tiny feature, cheap to ship                                      |
| Per-author SEO fields on profile screen             | TSF, SureRank                          | Complements author-archive meta                                  |
| Color-coded SEO status column in post lists         | TSF, SureRank                          | Awareness without full content analysis                          |
| Bulk edit / quick edit of SEO fields                | TSF, SEOPress                          |                                                                  |
| Multisite (network) support                         | SEOPress, TSF, SiteSEO                 | Growing ask                                                      |
| Multilingual (WPML/Polylang) sitemap + hreflang     | SEOPress, TSF, SiteSEO, SureRank       | Medium-high effort                                               |

## Wish

| Feature                                                    | Who has it                              | Notes                                                                                                                       |
| ---------------------------------------------------------- | --------------------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| Redirect manager (301/302, 404 monitor)                    | SEOPress PRO, SureRank PRO, SiteSEO PRO | Most-requested in the category, but big scope (DB tables, cron, logging)                                                    |
| Content analysis / readability + keyword scoring           | SEOPress, SiteSEO, SureRank             | The Yoast-defining feature; heavy, opinionated                                                                              |
| AI generation of titles/descriptions                       | SEOPress PRO, SureRank, SiteSEO PRO     | Requires provider API + cost governance (ai-llm-integration-security skill)                                                 |
| Search Console integration / statistics dashboard          | SEOPress PRO, SureRank, SiteSEO PRO     | External OAuth, data storage — separate plugin's worth of scope                                                             |
| Broken link checker                                        | SEOPress PRO, SureRank PRO              | CPU/crawl-heavy; poor fit for a lightweight plugin                                                                          |
| Site audit / SEO checks dashboard                          | SureRank, SEOPress PRO, SiteSEO PRO     |                                                                                                                             |
| Internal linking suggestions                               | SEOPress PRO, SureRank                  |                                                                                                                             |
| Schema builder for many types (Event, Recipe, JobPosting…) | SEOPress PRO, SiteSEO PRO               |                                                                                                                             |
| MCP server / Abilities API exposure                        | SEOPress, SureRank, Yoast               | Forward-looking; see wp-abilities-api skill. Yoast now ships abilities that read/update SEO data within WP user permissions |
| Schema aggregation / schemamap.xml for AI agents (NLWeb)   | Yoast (29.0)                            | Deduplicated JSON-LD graph served in one request; sibling of llms.txt; could reuse existing JSON-LD output                  |
| White label                                                | SEOPress, TSF                           |                                                                                                                             |

## Suggested reading

The plugin's identity is "simple, no bloat." The **must** tier alone closes
every credibility gap against the free tiers of SureRank/SEOPress. Items in
**ok** — breadcrumbs, `llms.txt`, primary term — fit the existing architecture
(JSON-LD class, sitemap class, options framework) without adding admin weight.
**Redirect manager** is the single most-requested feature in the category, but
only take it on as a deliberate scope decision.

## Specs — top 3 from the Rank Math cross-check

### Spec 1: SEO meta importer (2.4.0 candidate)

**Goal:** switchers from Yoast / AIOSEO / Rank Math / SEOPress keep their
titles and descriptions without re-typing.

- **Trigger:** admin page under Settings, capability `manage_options`,
  nonce-protected (capability-permission-checks skill).
- **Detection:** probe for source meta keys on real posts before offering
  the import: `_yoast_wpseo_title` / `_yoast_wpseo_metadesc` (Yoast, also
  already read as fallback by `get_data()`), `_aioseo_title` /
  `_aioseo_description`, `rank_math_title` / `rank_math_description`,
  `_seopress_titles_title` / `_seopress_titles_desc`.
- **Mapping:** copy into the plugin's per-post `iworks_simple_seo_improvements`
  meta array (`title`, `description`) with `sanitize_text_field`; count
  affected posts per post type and show the numbers before the run.
- **Run:** batched via `WP_Query` + direct meta read/write through the
  existing `update_single_post_meta()`; process in chunks (100) with a
  progress count; never touch terms in v1.
- **Safety:** one-way copy only — never delete source keys, never overwrite
  a non-empty target (configurable "overwrite" checkbox, default off).
- **Skip:** post types not viewable on the front end
  (`is_post_type_viewable_on_front_end()`), revisions/autosaves.

### Spec 2: noindex search results + empty term archives (2.4.0 candidate)

**Goal:** close the remaining "partially done" per-type defaults gap
(Rank Math free ships both).

- **Search noindex:** option `robots_search_noindex` (checkbox, default 1
  for new installs); in the robots head filter, when `is_search()` output
  `<meta name="robots" content="noindex, follow">`.
- **Empty archives noindex:** option `robots_empty_archives_noindex`
  (checkbox, default 0); when `is_archive()` and the loop has no posts
  (`! have_posts()`), output the same tag. Term archives, date and author
  archives all flow through one check, so it is a single guard in the
  archives/robots path, not per-type options.
- **Naming:** follow the existing `robots_*` option convention so the
  options framework default `sanitize_text_field` applies.
- **Docs:** update readme Key Features + classes.md.

### Spec 3: `llms.txt` (2.4.0/2.5.0 candidate)

**Goal:** AI-readiness differentiator; sibling to the AI-crawler blocking
feature; Rank Math does not offer it.

- **Generation:** static file written to `llms.txt` in the site root via
  WP_Filesystem on save + on `save_post` of a "generator page"
  (capability-gated; filesystem-security skill: confined to ABSPATH root,
  `wp_delete_file` on deactivation option).
- **Content:** H1 site name, blockquote site description, then sections:
  pages (from `get_pages`), public post types (viewable only), with title
    - permalink + excerpt. All output escaped; links absolute.
- **Option:** `use_llms_txt` checkbox in the robots.txt settings group;
  reuses the existing "write to site root" pattern from the sitemap work.
- **Failure mode:** if the root is not writable, show an admin notice with
  the copy-paste content instead of failing silently.

### Spec 4 (planned): replace the `iworks_simple_seo_improvements` meta array with separate meta values

**Why:** per-post SEO data (title, description, robots flags) is stored as
one serialized array in the single meta key `iworks_simple_seo_improvements`
(`$field_name` in base-abstract). Costs of the array:

- `get_noindex_post_ids()` (posttypes, ~line 494) finds noindex posts with
  `meta_value LIKE 's:7:"noindex";i:1;'` — a serialized-structure grep that
  is fragile (format changes break it silently) and cannot use an index.
- The importer (`import_one()`) must decode/re-encode the whole array to
  touch one field; same for every save.
- Serialized arrays in meta are an object-injection/deprecation hazard and
  awkward for direct SQL or external tools.

**Target keys** (prefix `iworks_ssi_`, matching the option prefix):

| Array key      | New meta key              | Type   |
| -------------- | ------------------------- | ------ |
| `title`        | `iworks_ssi_title`        | string |
| `description`  | `iworks_ssi_description`  | string |
| `robots` flags | `iworks_ssi_robots`       | CSV string, e.g. `noindex,nofollow` |

Rationale for a CSV `robots` meta instead of one meta per flag: one indexed
query still answers "noindex posts" via `meta_key = iworks_ssi_robots` +
`meta_value LIKE 'noindex%'` is not needed — keep a dedicated
`iworks_ssi_noindex` (0/1) derived at save time for the sitemap query, and
store the remaining flags as CSV. `get_noindex_post_ids()` then becomes
`meta_key = iworks_ssi_noindex, meta_value = 1` (indexed, exact).

**Migration strategy (no breaking change):**

1. Read path: helpers `get_post_seo_value( $post_id, $key )` read the new
   key first, fall back to the legacy array (kept read-only, never deleted).
2. Write path: save flows write only the new keys.
3. Lazy conversion: when a legacy array is detected on read, convert it to
   the new keys in the same request (once per post; cheap, no cron needed —
   but optionally batch-convert via WP-CLI for large sites).
4. Legacy array stays in place untouched for rollback safety; a future
   major version may offer a cleanup tool.

**Scope of changes:** base-abstract (`$field_name` helpers), posttypes
(metabox fields, save flow, `get_noindex_post_ids`), importer
(`import_one()` target keys), json-ld read path, sitemap noindex query,
`SecurityBridgeTest`/`SaveDataTest`/`ImporterTest` updates, plus new tests
for the read-fallback and lazy conversion.
