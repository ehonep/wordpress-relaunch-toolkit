# Cloudflare Setup Guide for WordPress Relaunch

> Step-by-step Cloudflare configuration for a freshly launched WordPress site.
> Covers: DNS, SSL, Page Rules, Cache Purge workflow, and security basics.
> Free tier is sufficient for most WordPress sites.

---

## Prerequisites

- Active Cloudflare account (free tier works)
- Access to domain registrar (to update nameservers)
- Access to WordPress hosting server (to get IP address)
- WP Rocket plugin installed (for cache integration)

---

## Step 1: Add Site to Cloudflare

1. Log in to [cloudflare.com](https://cloudflare.com)
2. Click **"Add a Site"**
3. Enter your domain: `superpartyheroes.com`
4. Select plan: **Free** (or Pro for advanced features)
5. Click **Continue**

Cloudflare will scan your existing DNS records automatically.

---

## Step 2: DNS Configuration

### Verify Cloudflare Scanned the Right Records

After the scan, review the list. You need at minimum:

| Type | Name | Content | Proxy Status | TTL |
|---|---|---|---|---|
| A | `@` | `[your server IP]` | Proxied (orange cloud) | Auto |
| A | `www` | `[your server IP]` | Proxied (orange cloud) | Auto |
| CNAME | `mail` | `mail.superpartyheroes.com` | DNS Only (grey cloud) | Auto |
| MX | `@` | `[your mail server]` | DNS Only | Auto |
| TXT | `@` | `v=spf1 ...` | DNS Only | Auto |

**Important rules for proxy status (orange vs grey cloud):**

- **Orange cloud (Proxied):** Traffic goes through Cloudflare. Use for web traffic (A/CNAME for root domain and www).
- **Grey cloud (DNS Only):** Traffic bypasses Cloudflare, goes directly to server. Use for mail, FTP, SSH, and any subdomain that doesn't need CDN.

**Never proxy mail records.** Setting MX or mail CNAME records to "Proxied" will break email.

### Add Missing Records (if not auto-detected)

If any records were missed:

1. Go to: **DNS → Records → Add Record**
2. Add your A record for root domain:
   - Type: `A`
   - Name: `@` (means the root domain)
   - IPv4 address: `[Your server's IP address]`
   - Proxy status: Proxied
   - TTL: Auto
3. Add www:
   - Type: `CNAME`
   - Name: `www`
   - Target: `superpartyheroes.com`
   - Proxy status: Proxied

### Update Nameservers at Your Registrar

Cloudflare will give you two nameserver addresses, e.g.:
```
ns1.cloudflare.com
ns2.cloudflare.com
```

Log in to your domain registrar (Namecheap, GoDaddy, Google Domains, etc.) and update the nameservers to these two Cloudflare nameservers.

**Propagation time:** DNS changes propagate in 5-30 minutes with Cloudflare's fast propagation, but can take up to 24h globally.

Verify propagation: https://dnschecker.org — enter your domain, check that A records point to Cloudflare IPs (these look like `104.21.x.x` or `172.67.x.x`, not your server's actual IP — that's correct, Cloudflare proxies the traffic).

---

## Step 3: SSL / TLS Configuration

Go to: **SSL/TLS → Overview**

### SSL Mode: Full (Strict)

Select **"Full (strict)"** — not "Flexible", not just "Full".

| Mode | Description | Use When |
|---|---|---|
| Off | No HTTPS | Never |
| Flexible | HTTPS to Cloudflare, HTTP to your server | Only if no SSL on server (NOT recommended) |
| Full | HTTPS to Cloudflare, HTTPS to server (any cert) | Server has SSL but no valid cert |
| Full (strict) | HTTPS everywhere, valid cert required on server | **Use this — server has valid SSL cert** |

Why not "Flexible"? It creates an insecure connection between Cloudflare and your origin server, and causes infinite redirect loops with many WordPress configurations.

### Enable HTTPS Rewrites

Go to: **SSL/TLS → Edge Certificates**

- **Always Use HTTPS:** ON — redirects all HTTP requests to HTTPS at Cloudflare edge
- **HTTP Strict Transport Security (HSTS):** Enable after site is stable for 1 week
  - Max Age: 6 months (start conservative)
  - Include Subdomains: only if ALL subdomains have HTTPS
  - Preload: only after months of stable operation
- **Minimum TLS Version:** TLS 1.2
- **TLS 1.3:** Enabled
- **Automatic HTTPS Rewrites:** ON — fixes mixed content by rewriting http:// links to https://

### Edge Certificate

Go to: **SSL/TLS → Edge Certificates**

- Cloudflare automatically provisions a free SSL certificate for your domain
- Certificate is valid for: `superpartyheroes.com` and `*.superpartyheroes.com`
- No action needed — auto-renews

---

## Step 4: Caching Configuration

Go to: **Caching → Configuration**

### Browser Cache TTL

Set to: **4 hours**

This controls how long visitors' browsers cache static assets (images, CSS, JS) served through Cloudflare. 4 hours is a good balance between cache freshness and performance.

- After the site has been live 1 week with no issues: increase to **1 day**
- After 1 month of stability: increase to **1 week** for most static assets

### Caching Level

Set to: **Standard**

- Standard: Caches based on query strings (good for WordPress)
- Aggressive: Ignores query strings (do NOT use with WooCommerce or contact forms)

### Always Online

Set to: **ON** — Cloudflare serves a cached version if your origin server goes down.

---

## Step 5: Page Rules for WordPress

Go to: **Rules → Page Rules**

You get 3 page rules on the free plan. Use them wisely.

### Rule 1: Bypass Cache for WordPress Admin

| Field | Value |
|---|---|
| URL | `superpartyheroes.com/wp-admin/*` |
| Setting | Cache Level |
| Value | Bypass |

This prevents Cloudflare from caching admin pages, which would cause login issues.

### Rule 2: Bypass Cache for Logged-In Users

| Field | Value |
|---|---|
| URL | `superpartyheroes.com/*` |
| Condition | Cookie contains `wordpress_logged_in` |
| Setting | Cache Level: Bypass |

*Note: This rule requires the "Cache Rules" feature (available in Free tier under Rules → Cache Rules) — it may not be available as a classic Page Rule on all plans. Use Cache Rules instead if available.*

### Rule 3: Force HTTPS for All Traffic

This is handled by "Always Use HTTPS" in SSL settings — no need to use a page rule for this.

**Alternative use for Rule 3:** If you have a subdomain redirect:

| Field | Value |
|---|---|
| URL | `www.superpartyheroes.com/*` |
| Setting | Forwarding URL |
| Value | `301 - Permanent Redirect` → `https://superpartyheroes.com/$1` |

This forces all www traffic to non-www (or reverse, depending on your canonical).

### Cache Rules (Free Tier — Preferred Alternative to Page Rules)

Go to: **Rules → Cache Rules**

Create: **"Bypass Cache for WordPress Internals"**

```
Match: URI path contains "/wp-admin/" OR URI path contains "/wp-login.php" OR Cookie name "wordpress_logged_in" exists
Action: Bypass cache
```

---

## Step 6: Performance Settings

Go to: **Speed → Optimization**

### Auto Minify

- CSS: **ON**
- JavaScript: **ON**
- HTML: **ON**

*Note: If you're already minifying via WP Rocket, disable this to avoid double-minification conflicts.*

### Brotli Compression

Set to: **ON** — better compression than gzip, supported by all modern browsers.

### Rocket Loader

Set to: **OFF** for initial launch.

Rocket Loader rewrites JavaScript loading asynchronously — it can break some plugins (especially anything with inline scripts, sliders, or form plugins). Test on staging first, then enable on live site after thorough testing.

### Mirage (Pro+)

Not available on free tier. Skip.

---

## Step 7: Security Settings

Go to: **Security → Settings**

### Security Level

Set to: **Medium** — blocks requests with clearly malicious patterns, doesn't interfere with legitimate visitors.

- Low: Good for high-traffic sites where false positives are a concern
- Medium: Recommended default
- High: Can block legitimate users from some countries — avoid on launch

### Bot Fight Mode

Set to: **ON** — free and effective at reducing bad bot traffic.

### Challenge Passage

Set to: **30 minutes** — time before a user has to re-solve a CAPTCHA challenge.

### Browser Integrity Check

Set to: **ON** — validates that browser headers are legitimate.

---

## Step 8: Cache Purge Workflow (Critical for Relaunch)

### Purge Everything After DNS Cutover

Immediately after DNS points to the new server:

1. Go to: **Caching → Configuration**
2. Click **"Purge Everything"**
3. Confirm

This clears any cached version of the old site that Cloudflare might be serving.

### Purge Cache After Content Updates

Whenever you update content on WordPress:

**Option A — WP Rocket Integration (Recommended)**

1. Install the WP Rocket Cloudflare add-on
2. Configure Cloudflare API token in WP Rocket settings
3. WP Rocket will automatically purge Cloudflare cache when WordPress cache is cleared

**Option B — Manual Purge via Cloudflare Dashboard**

1. Go to: Caching → Configuration → Purge Cache
2. Enter specific URLs to purge, or click "Purge Everything"

**Option C — Cloudflare API**

```bash
# Purge specific URL
curl -X POST "https://api.cloudflare.com/client/v4/zones/YOUR_ZONE_ID/purge_cache" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Content-Type: application/json" \
  --data '{"files":["https://superpartyheroes.com/","https://superpartyheroes.com/about/"]}'

# Purge everything
curl -X POST "https://api.cloudflare.com/client/v4/zones/YOUR_ZONE_ID/purge_cache" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Content-Type: application/json" \
  --data '{"purge_everything":true}'
```

### Get Your Zone ID and Create API Token

**Zone ID:**
- Go to Cloudflare Dashboard → Your domain → scroll down on right sidebar
- Zone ID is displayed there

**API Token:**
- Go to: My Profile (top right) → API Tokens → Create Token
- Use template: "Edit Cloudflare Workers" → customize to only have Cache Purge permission
- Permission: Zone → Cache Purge → Purge
- Zone Resources: Include → Specific zone → `superpartyheroes.com`

---

## Step 9: WP Rocket + Cloudflare Integration

### In WP Rocket

Go to: WP Rocket → Add-ons → Cloudflare

Configure:
- **Global API Key or API Token:** Use API Token (more secure than Global Key)
- **Email:** Your Cloudflare account email (only needed for Global API Key)
- **Zone ID:** From Cloudflare dashboard
- **Optimal Settings:** Click to apply Cloudflare-recommended settings automatically

### Automatic Cache Purge on WordPress Actions

With WP Rocket + Cloudflare connected:
- When you publish a post → Cloudflare cache auto-purges for that URL + homepage
- When you run WP Rocket "Clear Cache" → Cloudflare cache also purges
- Manual option: WP Rocket dashboard → "Clear Cloudflare Cache"

---

## Step 10: Verify Everything Works

### Quick Verification Checklist

- [ ] `https://superpartyheroes.com` loads correctly
- [ ] `http://superpartyheroes.com` redirects to HTTPS (check for 301, not 302)
- [ ] `https://www.superpartyheroes.com` redirects to non-www (or vice versa — be consistent)
- [ ] No SSL certificate errors in browser
- [ ] Response header `cf-ray` present (confirms Cloudflare is proxying)
- [ ] Response header `cache-control: public, max-age=14400` or similar (confirms caching)
- [ ] Ping your server IP directly — Cloudflare should be masking it

### Check CF-Ray Header (Confirms Cloudflare Is Active)

```bash
curl -I https://superpartyheroes.com | grep -i "cf-ray"
# Should return something like: cf-ray: 8abc123def456789-FRA
```

### Check Cache Status Header

```bash
curl -I https://superpartyheroes.com | grep -i "cf-cache-status"
# First request: HIT or MISS
# Second request: should be HIT (page was cached)
```

If `cf-cache-status: BYPASS`, the page is not being cached. Check your page rules — admin pages should bypass, everything else should cache.

---

## Post-Launch: Ongoing Maintenance

### Week 1 Monitoring

- Check Cloudflare Analytics → Traffic for baseline traffic levels
- Check Security → Events for any blocked legitimate traffic
- Verify cache hit rate > 70% for homepage

### Monthly Tasks

- Review Security Events for patterns (bots, scraping attempts)
- Check SSL certificate validity (Cloudflare auto-renews, but verify)
- Review firewall rules for any tuning

### If Site Goes Down

1. Check Cloudflare Status: https://cloudflarestatus.com
2. If Cloudflare issue: traffic is still partially served by "Always Online" cache
3. If origin server issue: set DNS records to grey cloud (bypass Cloudflare) temporarily to debug
4. Once server is fixed: set records back to orange cloud (Proxied)

---

## Cloudflare Free vs. Pro — What You're Missing

| Feature | Free | Pro ($20/mo) | Notes |
|---|---|---|---|
| CDN | Yes | Yes | Core feature, free |
| SSL | Yes | Yes | Free and Pro both included |
| Page Rules | 3 | 20 | 3 is enough for WordPress basics |
| Cache Rules | Yes | Yes | Better alternative to page rules |
| Image Optimization (Polish) | No | Yes | WebP conversion at edge |
| Mobile Optimization (Mirage) | No | Yes | Lazy loads images for mobile |
| Web Application Firewall | Basic | Full OWASP ruleset | Pro recommended for serious sites |
| Cache Analytics | Basic | Detailed | Shows cache hit rate |
| 50ms P99 latency | No | Yes | Faster Cloudflare edge |

**Recommendation:** Start with Free. Upgrade to Pro only if you need WAF (security) or image optimization (performance). For most WordPress launches, Free is excellent.

---

*Cloudflare configuration guide — WordPress Relaunch Toolkit v1.0*
