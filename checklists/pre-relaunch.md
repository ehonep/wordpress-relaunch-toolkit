# Pre-Relaunch Checklist

> Complete every item before touching DNS or going live.
> This checklist assumes a domain migration (old-domain.com → new-domain.com) with a full redesign.
> Items marked **[CRITICAL]** will cause measurable SEO loss if skipped.

---

## Phase A — Site Crawl & Documentation

> Start this phase at least 2 weeks before planned launch date.

### A1 — Full Site Crawl [CRITICAL]

- [ ] Install Screaming Frog SEO Spider (or use licensed version)
- [ ] Set crawl limit to 0 (unlimited) — paid version required for sites >500 pages
- [ ] Configure crawl: Include subdomains? Yes/No (document decision)
- [ ] Run full crawl of `old-domain.com`
- [ ] Export: **All URLs** → `exports/old-site-all-urls.csv`
- [ ] Export: **Response Codes** → filter for 200s, 301s, 404s separately
- [ ] Export: **Meta Title + Description** → `exports/old-site-meta-data.csv`
- [ ] Export: **H1 Tags** → `exports/old-site-h1s.csv`
- [ ] Export: **H2 Tags** → `exports/old-site-h2s.csv`
- [ ] Export: **Internal Links** → `exports/old-site-internal-links.csv`
- [ ] Export: **Canonicals** → `exports/old-site-canonicals.csv`
- [ ] Export: **XML Sitemap** → save as `exports/old-sitemap.xml`
- [ ] Export: **Images** (check for missing alt text) → `exports/old-site-images.csv`
- [ ] Note total page count: ______ pages
- [ ] Note total image count: ______ images

### A2 — URL Inventory

- [ ] Open `exports/old-site-all-urls.csv` in spreadsheet
- [ ] Add column: "New URL on new-domain.com" (map every URL)
- [ ] Flag pages being DELETED (no new equivalent) — needs decision: 410 Gone or redirect to homepage?
- [ ] Flag pages being MERGED (two old pages → one new page)
- [ ] Flag pages being SPLIT (one old page → multiple new pages)
- [ ] Flag URL slug changes (same content, different path)
- [ ] Verify count: every 200-status URL from old site has a mapping
- [ ] Client sign-off on URL mapping document: ☐

### A3 — Keyword Rankings Baseline [CRITICAL]

- [ ] Export current rankings from Google Search Console:
  - Go to: Performance → Pages → Download
  - Date range: last 3 months
  - Save as `exports/gsc-rankings-baseline.csv`
- [ ] Identify TOP 20 most important pages by clicks
- [ ] Document their exact rankings for primary keywords (use SEMrush/Ahrefs/Ubersuggest)
- [ ] Save to `exports/keyword-rankings-baseline.csv`
- [ ] Screenshot GSC dashboard (impressions + clicks graph) — save as proof of baseline
- [ ] Note: organic traffic last 30 days = ______ sessions

### A4 — Meta Data Documentation [CRITICAL]

- [ ] Confirm every page in the new design has a meta title set
- [ ] Confirm every page has a meta description set (150-160 characters)
- [ ] Cross-reference: no existing meta titles were accidentally deleted or left as default
- [ ] Check for duplicate meta titles (Screaming Frog → Meta Title → filter duplicates)
- [ ] Check for duplicate meta descriptions
- [ ] Check for missing meta titles (should be 0)
- [ ] Check for meta titles >70 characters (will be truncated in SERPs)
- [ ] Check for meta descriptions >160 characters

### A5 — Internal Link Structure

- [ ] Open `exports/old-site-internal-links.csv`
- [ ] Identify top 10 most internally linked pages (these are highest PageRank pages)
- [ ] Confirm these pages have equivalents in the new design
- [ ] Confirm the new design links to these pages from equivalent positions
- [ ] No internal links should point to `old-domain.com` after migration

### A6 — Template Screenshots

- [ ] Screenshot: Homepage (desktop 1440px + mobile 375px)
- [ ] Screenshot: Standard page template
- [ ] Screenshot: Blog/news post template
- [ ] Screenshot: Category/archive page template
- [ ] Screenshot: Contact page
- [ ] Screenshot: 404 page
- [ ] Screenshot: Any custom post type templates (events, team, services, etc.)
- [ ] Save all to `screenshots/old-site/`
- [ ] These are reference for "we didn't break anything visible" comparison post-launch

---

## Phase B — Backup & Environment Setup

### B1 — Backups [CRITICAL]

- [ ] **Database backup**: Export full MySQL dump via phpMyAdmin or WP-CLI:
  ```bash
  wp db export old-site-backup-$(date +%Y%m%d).sql
  ```
- [ ] **Files backup**: Download entire `/wp-content/` directory via FTP/SFTP
- [ ] Backup includes: themes, plugins, uploads (all media files)
- [ ] Test backup: can you restore it to a fresh WP install? Test this.
- [ ] Store backup in 2 locations (e.g., local + cloud storage)
- [ ] Note backup file size: ______ MB/GB
- [ ] Note backup date: ______

### B2 — Staging Environment

- [ ] Set up staging on subdomain: `staging.new-domain.com` or use local (LocalWP, DDEV, etc.)
- [ ] Install WordPress on staging
- [ ] Install chosen theme
- [ ] Install all required plugins (see plugin list below)
- [ ] Import content from backup OR build fresh from scratch (document which approach)
- [ ] Confirm `wp-config.php` on staging has correct DB credentials
- [ ] Confirm staging has `WP_DEBUG` enabled and logging to file
- [ ] Add password protection to staging (`.htpasswd` or plugin)
- [ ] Confirm staging is NOT indexed by search engines:
  - Settings → Reading → "Discourage search engines" = CHECKED
  - OR verify `<meta name="robots" content="noindex">` in staging `<head>`

### B3 — Plugin Inventory

- [ ] List all plugins active on old site
- [ ] Decide: keep, replace, or drop each plugin on new site
- [ ] Install equivalents on staging
- [ ] Test all plugin functionality on staging before launch

| Plugin | Old Site Status | New Site Plan |
|---|---|---|
| SEO Plugin (Yoast/RankMath) | Active | Keep/Migrate |
| WP Rocket | Active/Not installed | Install on launch |
| Wordfence/Security | Active | Keep/Install |
| Contact Form 7 / WPForms | Active | Keep/Replace |
| WooCommerce (if applicable) | Active | Keep |
| Custom chatbot plugin | | Install |

### B4 — DNS TTL Reduction [CRITICAL — Must be done 48h before launch]

- [ ] Log in to DNS provider (Cloudflare, Namecheap, GoDaddy, etc.)
- [ ] Find A record for `old-domain.com`
- [ ] Reduce TTL from current value (typically 3600 or 86400) to **300 seconds (5 minutes)**
- [ ] Note original TTL value to restore if rollback needed: ______
- [ ] Set a calendar reminder for 48h later (this is when TTL change is globally propagated)
- [ ] After launch, TTL can be increased back to 3600 once stable

---

## Phase C — New Site Build (Staging)

### C1 — Design & Templates

- [ ] Homepage built and approved by client
- [ ] Hero video implemented (see `scripts/hero-video-setup.php`)
- [ ] Standard page template built
- [ ] All existing page content migrated or rewritten
- [ ] All images optimized (WebP where possible, max 200KB per image above the fold)
- [ ] All images have alt text (not empty, not "image123.jpg")
- [ ] Mobile responsive — tested on real devices (iPhone + Android minimum)
- [ ] Cross-browser tested: Chrome, Firefox, Safari, Edge

### C2 — SEO Setup on New Site

- [ ] SEO plugin installed (Yoast SEO or Rank Math — must match old site data for import)
- [ ] Import old meta titles + descriptions from CSV into SEO plugin
- [ ] Set permalink structure to match old site (Settings → Permalinks)
  - If slug structure changes, this is handled by redirect map — document it
- [ ] `robots.txt` is correct — no critical paths blocked
  ```
  User-agent: *
  Disallow: /wp-admin/
  Allow: /wp-admin/admin-ajax.php
  Sitemap: https://new-domain.com/sitemap.xml
  ```
- [ ] XML Sitemap is generated and accessible at `new-domain.com/sitemap.xml`
- [ ] Sitemap contains only 200-status pages (no noindex, no redirected pages)
- [ ] Homepage canonical = `https://new-domain.com/` (not staging URL)
- [ ] All page canonicals point to `new-domain.com` (not staging)

### C3 — Performance Setup

- [ ] WP Rocket installed and configured (import `configs/wp-rocket-relaunch.json`)
- [ ] Images lazy loaded
- [ ] Google Fonts loaded locally (not from Google servers — GDPR + speed)
- [ ] No render-blocking scripts in `<head>` (defer/async all non-critical JS)
- [ ] Core Web Vitals check on staging PageSpeed Insights
  - LCP target: <2.5s
  - CLS target: <0.1
  - FID/INP target: <200ms

### C4 — Analytics & Tracking

- [ ] Google Analytics 4 property created for `new-domain.com`
- [ ] GA4 tag installed and verified (check Realtime report)
- [ ] Google Search Console property created for `new-domain.com` (verify ownership)
- [ ] Google Search Console property exists for `old-domain.com` (needed for Change of Address)
- [ ] Any conversion tracking (form submissions, contact clicks) tested and working

### C5 — Forms & Functionality

- [ ] All contact forms tested — submissions arrive at correct email
- [ ] All email notifications contain correct sender (not staging domain)
- [ ] Booking systems / third-party integrations tested
- [ ] Chatbot integration tested
- [ ] Any e-commerce checkout flows tested (if applicable)
- [ ] All phone number links (`tel:`) work on mobile
- [ ] All external links open in new tab (intentional design choice — confirm with client)

---

## Phase D — Pre-Launch Final Gate

> Complete within 24 hours of launch. If anything in Phase D fails — do NOT launch.

- [ ] Run `scripts/generate-redirect-map.php` — review output CSV — zero unmapped URLs
- [ ] Run `scripts/seo-preservation-check.php` — zero critical errors in report
- [ ] Test 10 sample redirects from old to new domain in staging environment
- [ ] Confirm `.htaccess` redirect rules are ready to deploy on new server
- [ ] Confirm DNS credentials are accessible (login to Cloudflare or registrar)
- [ ] Confirm hosting server credentials are accessible
- [ ] Scheduled launch window confirmed: ______ (aim for Tuesday-Thursday, off-peak hours)
- [ ] Rollback plan documented: if something breaks badly, what is the exact recovery process?
- [ ] Client notified of launch window
- [ ] Team availability confirmed during launch window (minimum 2h of focused time)

---

*Checklist version 1.0 — Update this document when your process evolves.*
