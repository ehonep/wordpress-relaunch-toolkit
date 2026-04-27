# Website Relaunch Report
## [CLIENT NAME] — Domain Migration & Redesign

**Prepared by:** [Your Name / Agency Name]
**Date:** [YYYY-MM-DD]
**Project:** Migration from `[old-domain.com]` to `[new-domain.com]`
**Report Version:** 1.0 (Final)

---

## Executive Summary

[2-3 sentences. Example:]

The [CLIENT NAME] website has been successfully migrated from `[old-domain.com]` to `[new-domain.com]` with a complete visual redesign and performance overhaul. All [X] existing URLs have been mapped to permanent 301 redirects to preserve accumulated SEO value. The new site achieves a PageSpeed score of [X]/100 on mobile (up from [X]) and passes all Core Web Vitals thresholds.

**Launch Date:** [YYYY-MM-DD HH:MM timezone]
**Downtime During Migration:** [X minutes / None]
**Critical Issues on Launch:** [None / list if any]

---

## Migration Overview

| Item | Old Site | New Site |
|---|---|---|
| Domain | `[old-domain.com]` | `[new-domain.com]` |
| Hosting | [Provider] | [Provider] |
| Theme | [Theme name] | [Theme name] |
| Page Builder | [Elementor/Divi/None/etc.] | [Elementor/Divi/None/etc.] |
| SSL | [Yes/No] | Yes (Let's Encrypt / Cloudflare) |
| CDN | [None / Cloudflare / etc.] | [Cloudflare / etc.] |
| Caching | [None / WP Super Cache / etc.] | WP Rocket |
| Total Pages | [X] | [X] |
| Launch Date | — | [YYYY-MM-DD] |

### Why the Domain Changed

[Brief client-facing explanation. Example:]
The brand was renamed from [Old Brand] to [New Brand] to better reflect the company's focus on [X]. The new domain `[new-domain.com]` was selected as the primary domain going forward.

---

## Redirect Map Summary

### By the Numbers

| Metric | Value |
|---|---|
| Total URLs on old site | [X] |
| URLs redirected (301) | [X] |
| Pages deleted (410 Gone) | [X] |
| Pages merged | [X] |
| Unmapped URLs | 0 |
| Redirect accuracy | 100% |

### Redirect Categories

| Content Type | Old URL Count | Status |
|---|---|---|
| Pages | [X] | All redirected |
| Blog Posts | [X] | All redirected |
| Category Archives | [X] | All redirected |
| Tag Archives | [X] | All redirected |
| Custom Post Types | [X] | All redirected |
| Attachment Pages | [X] | Redirected to parent page |

### Notable URL Changes

The following URLs changed paths (not just domain) and deserve monitoring in GSC:

| Old Path | New Path | Reason |
|---|---|---|
| `/services/` | `/what-we-do/` | Navigation restructure |
| `/blog/` | `/news/` | Brand alignment |
| `/contact-us/` | `/contact/` | Simplified slug |
| [add more] | [add more] | [add reason] |

### Redirect Implementation

Redirects are implemented via `.htaccess` on the old server using Apache `mod_rewrite`.
All redirects are permanent 301s (not 302 temporary).
The old domain remains active with all redirects for a minimum of 12 months.

**Redirect chain policy:** All rules redirect in a single hop (no chains).
**Verified:** [Date] — sample of [X] URLs spot-checked manually.

---

## SEO Baseline vs. Post-Launch

### Organic Traffic (Google Search Console)

| Period | Sessions | Change |
|---|---|---|
| 90 days pre-launch (old domain) | [X] | Baseline |
| Week 1 post-launch | [X] | [+/-X%] |
| Week 2 post-launch | [X] | [+/-X%] |
| Week 3 post-launch | [X] | [+/-X%] |
| Week 4 post-launch | [X] | [+/-X%] |
| Day 30 comparison | [X] | [+/-X%] |

*Note: A temporary traffic dip of 5-15% in the first 2-3 weeks is normal during domain migrations as Google re-processes the redirect signals. Rankings typically stabilize by week 4-6.*

### Index Coverage

| Metric | Pre-Launch (Old Domain) | Post-Launch Day 30 |
|---|---|---|
| Total Indexed Pages | [X] | [X] |
| Pages with Errors | [X] | [X] |
| Excluded (noindex) | [X] | [X] |
| Redirect Coverage | — | [X] redirected from old domain |

### Top 10 Keyword Rankings

| Keyword | Pre-Launch Rank | Day 30 Rank | Change |
|---|---|---|---|
| [keyword 1] | [X] | [X] | [+/-X] |
| [keyword 2] | [X] | [X] | [+/-X] |
| [keyword 3] | [X] | [X] | [+/-X] |
| [keyword 4] | [X] | [X] | [+/-X] |
| [keyword 5] | [X] | [X] | [+/-X] |
| [keyword 6] | [X] | [X] | [+/-X] |
| [keyword 7] | [X] | [X] | [+/-X] |
| [keyword 8] | [X] | [X] | [+/-X] |
| [keyword 9] | [X] | [X] | [+/-X] |
| [keyword 10] | [X] | [X] | [+/-X] |

*Rankings sourced from: [SEMrush / Ahrefs / GSC / Manual check]*

### Search Console Actions Completed

- [x] New sitemap submitted: `[new-domain.com]/sitemap.xml`
- [x] Change of Address filed (old domain GSC → new domain)
- [x] New domain property verified in GSC
- [ ] Bing Webmaster Tools updated (if applicable)

---

## Performance Before/After

### PageSpeed Insights Scores

| Page | Old Mobile | New Mobile | Old Desktop | New Desktop |
|---|---|---|---|---|
| Homepage | [X] | [X] | [X] | [X] |
| [Key Page 2] | [X] | [X] | [X] | [X] |
| [Key Page 3] | [X] | [X] | [X] | [X] |

*Tested via: https://pagespeed.web.dev/ — [Test Date]*

### Core Web Vitals

| Metric | Before | After | Threshold | Status |
|---|---|---|---|---|
| LCP (Largest Contentful Paint) | [X.Xs] | [X.Xs] | <2.5s | [Pass/Fail] |
| CLS (Cumulative Layout Shift) | [0.X] | [0.X] | <0.1 | [Pass/Fail] |
| INP (Interaction to Next Paint) | [Xms] | [Xms] | <200ms | [Pass/Fail] |

### Performance Optimizations Applied

- [x] WP Rocket caching configured (see `configs/wp-rocket-relaunch.json`)
- [x] Cloudflare CDN active (see `configs/cloudflare-setup.md`)
- [x] Images converted to WebP
- [x] Images lazy loaded (below the fold)
- [x] Hero image preloaded via `<link rel="preload">`
- [x] Google Fonts served locally (no external font requests)
- [x] JavaScript deferred (non-critical scripts)
- [x] CSS minified
- [x] GZIP / Brotli compression enabled on server
- [ ] [Other optimizations — add/remove as applicable]

---

## Templates Created

The new site uses the following page templates:

| Template Name | Used On | Notes |
|---|---|---|
| Homepage | `/` | Hero video, feature blocks, testimonials |
| Standard Page | `/about/`, `/contact/`, etc. | Clean content layout |
| Blog Archive | `/blog/` | Grid layout, 9 posts per page |
| Blog Single | `/blog/[post]/` | Full-width content, related posts |
| [Custom Template] | [/page/] | [Description] |

### Screenshots

> [Insert screenshots or link to Figma/shared folder with before/after comparisons]

| Page | Before | After |
|---|---|---|
| Homepage (Desktop) | [screenshot] | [screenshot] |
| Homepage (Mobile) | [screenshot] | [screenshot] |
| Standard Page | [screenshot] | [screenshot] |
| Contact Page | [screenshot] | [screenshot] |

---

## Post-Launch Monitoring Plan

### 30-Day Monitoring Schedule

| Day | Action | Responsible |
|---|---|---|
| 1-3 | Daily GSC coverage check — any crawl errors? | [Name] |
| 1-7 | Daily: verify 10 random 301 redirects still work | [Name] |
| 7 | First ranking check (top 10 keywords) | [Name] |
| 7 | Core Web Vitals check in GSC | [Name] |
| 14 | Ranking check + traffic comparison | [Name] |
| 14 | Full crawl of new site with Screaming Frog | [Name] |
| 21 | Ranking check — should be stabilizing | [Name] |
| 30 | Full 30-day review — generate this report section | [Name] |
| 30 | Client review call | [Name] + Client |

### What We're Watching For

1. **Ranking drops > 20%** for any top-10 keyword → Investigate redirect coverage for that URL
2. **Crawl errors in GSC** → Fix broken pages/redirects same day
3. **Index coverage drop > 10%** → Check robots.txt and noindex tags
4. **Core Web Vitals failures** → Check if new content was added without optimization
5. **404 errors for old URLs** → Add missing redirect rules

### Alert Thresholds

| Metric | Alert Trigger | Action |
|---|---|---|
| Organic sessions | -25% week over week | Immediate investigation |
| GSC crawl errors | >20 new errors | Fix within 24h |
| Indexed pages | Drop >15% | Check noindex/robots.txt |
| LCP | >4s on homepage | Optimize immediately |
| 301 redirect failures | Any | Fix within 24h |

---

## Known Issues & Limitations

> Document anything that could not be fully resolved before launch.

| Issue | Severity | Status | ETA |
|---|---|---|---|
| [Issue description] | [High/Medium/Low] | [Open/Monitoring/Resolved] | [Date] |

*No critical issues at time of launch.*

---

## Access Credentials Handover

> Remove this section from the client-facing version or encrypt before sharing.

| Service | URL | Login |
|---|---|---|
| WordPress Admin | `https://[new-domain.com]/wp-admin/` | Provided separately |
| Hosting Dashboard | [URL] | Provided separately |
| Cloudflare | `https://cloudflare.com` | Provided separately |
| Google Search Console | [URL] | Provided separately |
| Google Analytics | [URL] | Provided separately |

---

## Sign-Off

This report confirms that the website relaunch of `[new-domain.com]` has been completed according to the agreed scope.

**Developer/Agency Sign-Off:**

Name: ___________________________
Date: ___________________________
Signature: ___________________________

**Client Sign-Off:**

Name: ___________________________
Date: ___________________________
Signature: ___________________________

---

## Appendices

### A — Full Redirect Map
See: `exports/redirect-map-[YYYY-MM-DD].csv`

### B — Pre-Launch SEO Preservation Check Report
See: `reports/seo-check-[YYYY-MM-DD].txt`

### C — Screaming Frog Crawl Exports
- `exports/old-site-all-urls.csv`
- `exports/old-site-meta-data.csv`
- `exports/gsc-rankings-baseline.csv`

### D — WP Rocket Configuration
See: `configs/wp-rocket-relaunch.json`

---

*Report generated using the WordPress Relaunch Toolkit*
*Template version 1.0*
