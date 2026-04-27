# Post-Relaunch Checklist

> Start this checklist the moment DNS is pointed to the new server.
> Items marked **[CRITICAL]** must be completed within the first 2 hours.
> Keep this tab open and work through it sequentially.

---

## Hour 0-2: Immediate Post-Launch

### 0.1 — DNS Propagation Check [CRITICAL]

- [ ] Check DNS propagation: https://dnschecker.org — verify `new-domain.com` points to new server IP
- [ ] Check from multiple locations (at minimum: US East, US West, Europe)
- [ ] If not propagated yet: wait 10 minutes and recheck (TTL was reduced to 5min in pre-launch)
- [ ] Note time DNS fully propagated: ______

### 0.2 — SSL / HTTPS [CRITICAL]

- [ ] `https://new-domain.com` loads without certificate error
- [ ] `http://new-domain.com` redirects to `https://new-domain.com` (check: 301, not 302)
- [ ] `https://www.new-domain.com` redirects to `https://new-domain.com` (or www preferred — be consistent)
- [ ] SSL certificate issuer confirmed (Let's Encrypt, Cloudflare, or paid cert)
- [ ] Certificate expiry date: ______ (set calendar reminder for 30 days before)

### 0.3 — Homepage Loads Correctly [CRITICAL]

- [ ] Homepage loads at `https://new-domain.com`
- [ ] Homepage shows the correct new design (not old site, not placeholder)
- [ ] No PHP errors visible on page
- [ ] No white screen of death
- [ ] Hero video plays (autoplay, muted, loop) — desktop
- [ ] Static fallback image shows correctly — mobile
- [ ] Header navigation links all work
- [ ] Footer links all work

---

## Hour 1: Redirect Verification [CRITICAL]

### 1.1 — Verify Redirect Rules Active

- [ ] `.htaccess` redirect rules deployed on new server
- [ ] Test: manually visit 5 critical old-domain URLs and confirm they 301 to new-domain equivalents
  - Test URL 1: `http://old-domain.com/______` → expected: `https://new-domain.com/______` → result: ______
  - Test URL 2: `http://old-domain.com/______` → expected: `https://new-domain.com/______` → result: ______
  - Test URL 3: `http://old-domain.com/______` → expected: `https://new-domain.com/______` → result: ______
  - Test URL 4: `http://old-domain.com/______` → expected: `https://new-domain.com/______` → result: ______
  - Test URL 5: `http://old-domain.com/______` → expected: `https://new-domain.com/______` → result: ______
- [ ] Test: use Screaming Frog to crawl old-domain.com — all responses should be 301 (no 200, no 404)
- [ ] Test: homepage redirect chain is maximum 1 hop (not 302→301→200, just 301→200)
- [ ] Test: old-domain.com/sitemap.xml → redirects to new-domain.com/sitemap.xml

### 1.2 — Check for Redirect Chains

- [ ] No redirect goes through more than 1 intermediate hop
  - BAD: `old-domain.com/page` → `new-domain.com/old-path` → `new-domain.com/new-path`
  - GOOD: `old-domain.com/page` → `new-domain.com/new-path`
- [ ] No redirect loops (A → B → A)
- [ ] If chains found: update `.htaccess` to point directly to final destination

### 1.3 — 404 Error Verification

- [ ] Visit `new-domain.com/this-page-does-not-exist` — should return proper 404 page
- [ ] 404 page includes: navigation back to homepage, helpful message, search form
- [ ] 404 page does NOT include a `noindex` meta tag (common mistake — 404s should not be indexed anyway but the tag is not needed)
- [ ] Any intentionally deleted pages return 410 Gone (not 404, not redirect to homepage)

---

## Hour 2: SEO Configuration [CRITICAL]

### 2.1 — Remove Staging/Dev Flags

- [ ] WordPress Settings → Reading → "Discourage search engines" = **UNCHECKED**
- [ ] Confirm `robots.txt` at `new-domain.com/robots.txt` does NOT contain `Disallow: /`
- [ ] Check page source of homepage: no `<meta name="robots" content="noindex">` present
- [ ] Check `wp-config.php` — confirm `WP_DEBUG` is set to `false` in production
  ```php
  define( 'WP_DEBUG', false );
  ```

### 2.2 — Canonical Tags [CRITICAL]

- [ ] Homepage canonical: `<link rel="canonical" href="https://new-domain.com/" />`
- [ ] Sample 5 pages — all canonicals point to `https://new-domain.com/[path]`
- [ ] No canonical tags point to old-domain.com
- [ ] No canonical tags point to staging URL
- [ ] Self-referencing canonicals confirmed (each page's canonical = its own URL)

### 2.3 — XML Sitemap [CRITICAL]

- [ ] Sitemap accessible: `https://new-domain.com/sitemap.xml`
- [ ] Sitemap contains all important pages (verify count vs. old sitemap)
- [ ] Sitemap contains NO noindex pages
- [ ] Sitemap contains NO redirect URLs (only 200-status pages)
- [ ] Sitemap contains NO old-domain.com URLs
- [ ] Sitemap lastmod dates are current (not all set to 2020 etc.)
- [ ] If using Yoast: Settings → Yoast SEO → Site features → XML sitemaps = ON

### 2.4 — Google Search Console Setup [CRITICAL]

- [ ] Log in to Google Search Console
- [ ] Property: `new-domain.com` exists and is verified
- [ ] Submit new sitemap:
  - Go to: Sitemaps → Enter sitemap URL → `https://new-domain.com/sitemap.xml` → Submit
  - Expected status: "Success" (may take a few minutes)
- [ ] Submit Change of Address (old domain → new domain):
  - Go to: OLD domain property in GSC
  - Settings → Change of Address
  - Follow the prompts (requires new domain to be verified in same GSC account)
  - This tells Google officially about the domain change
  - Note: This option is only available if old domain is STILL active with 301 redirects — do NOT disable old domain

### 2.5 — Bing Webmaster Tools (Often Forgotten)

- [ ] Log in to Bing Webmaster Tools
- [ ] Submit sitemap for new domain
- [ ] Bing also has a Site Move tool — use it: `https://www.bing.com/webmasters/sitemove`

---

## Day 1-7: Short-Term Monitoring

### Day 1 Monitoring

- [ ] Check Google Analytics 4 Realtime — users are being tracked on new domain
- [ ] Check for 404 errors in GSC → Coverage report (may not show yet, but check daily)
- [ ] Check server error logs for PHP errors or 500 errors
- [ ] Check WP Rocket (or caching plugin) is active and generating cache
- [ ] Test PageSpeed Insights on homepage: `https://pagespeed.web.dev/`
  - Mobile score: ______ (target: 70+)
  - Desktop score: ______ (target: 90+)

### Day 3 Monitoring

- [ ] GSC → Index Coverage: has new domain started being indexed?
- [ ] GSC → Crawl Stats: is Googlebot crawling the new site?
- [ ] Check for any crawl errors in GSC
- [ ] Verify old-domain.com 301 redirects still working (don't let old hosting lapse!)
- [ ] Check for mixed content warnings (browser console on homepage)

### Day 7 Monitoring

- [ ] GSC → Performance: is new domain appearing in search results?
- [ ] Run Screaming Frog on new-domain.com — compare page count to old site
- [ ] Verify all forms still working (send test submissions)
- [ ] Check chatbot integration still working
- [ ] Check Core Web Vitals in GSC → Experience → Core Web Vitals

---

## Post-Launch: Technical Verification

### Mixed Content Check

- [ ] Open Chrome DevTools (F12) → Console on homepage — no "Mixed Content" warnings
- [ ] Check in Cloudflare: SSL/TLS → Mixed Content — no issues flagged
- [ ] Common cause: hardcoded `http://` image or script URLs in old content
  - Fix with: Search-Replace DB plugin or WP-CLI:
    ```bash
    wp search-replace 'http://new-domain.com' 'https://new-domain.com' --all-tables
    ```

### Analytics Tracking Verification

- [ ] GA4 → Realtime → Users — visitors appearing on correct pages
- [ ] GA4 → Events → `page_view` events firing correctly
- [ ] Conversion events (form submissions, clicks) still tracked
- [ ] No duplicate GA4 tags (only one measurement ID active)
- [ ] Internal IP address excluded from analytics (admin visits not counted)

### All Forms Working

- [ ] Contact form — send test message, confirm email received
- [ ] Any booking/inquiry forms — test complete submission
- [ ] Email sender address uses `new-domain.com` (not old domain, not `wordpress@localhost`)
- [ ] Spam protection active (Captcha, Honeypot, or Akismet)

### Analytics & Conversion Tracking

- [ ] Check for any hardcoded old-domain.com links in content (Search in WP database)
  ```sql
  SELECT ID, post_title, post_content
  FROM wp_posts
  WHERE post_content LIKE '%old-domain.com%'
  AND post_status = 'publish';
  ```
- [ ] Fix any found instances — update to new-domain.com

---

## 30-Day Post-Launch Review

> Schedule this review exactly 30 days after launch date.

### Rankings & Traffic

- [ ] Export GSC Performance data for the 30 days since launch
- [ ] Compare to baseline (`exports/gsc-rankings-baseline.csv`)
- [ ] Top 20 keywords: how many maintained or improved rankings?
- [ ] Organic sessions: compare 30-day post-launch vs. 30-day pre-launch
- [ ] Expected: 5-15% temporary dip in weeks 1-3, recovery by week 4-6
- [ ] If >20% traffic loss at day 30: escalate — check redirect coverage, canonicals

### Index Coverage

- [ ] GSC → Coverage: total indexed pages vs. expected page count
- [ ] Any "Excluded" URLs that should be indexed?
- [ ] Any "Error" URLs in GSC?
- [ ] Old domain pages: should now show as redirected (check a few in GSC → URL Inspection)

### Core Web Vitals — 30 Day Report

- [ ] GSC → Experience → Core Web Vitals → Mobile: all green?
- [ ] GSC → Experience → Core Web Vitals → Desktop: all green?
- [ ] PageSpeed Insights — retest homepage and top 5 landing pages
- [ ] Compare scores to Day 1 scores

### Final Sign-Off

- [ ] Fill in `templates/relaunch-report.md` with actual metrics
- [ ] Export report as PDF
- [ ] Share with client
- [ ] Schedule 60-day follow-up call
- [ ] Archive all crawl exports and backups
- [ ] Update internal notes with lessons learned

---

*Post-relaunch monitoring is not optional. Google re-evaluates migrated sites over 90 days.*
*The redirects on old-domain.com must stay active for a minimum of 12 months.*
