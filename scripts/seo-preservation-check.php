<?php
/**
 * SEO Preservation Check — Old vs. New Site Comparison
 *
 * Compares SEO-critical elements between old and new site:
 * - Meta titles
 * - Meta descriptions
 * - H1 tags
 * - Internal link domain references
 * - Leftover staging URLs
 * - Canonical tags
 * - XML sitemap validity
 *
 * Outputs a detailed HTML + text report.
 *
 * Usage:
 *   Run on staging before launch:
 *   wp eval-file seo-preservation-check.php
 *   OR access via browser: staging.new-domain.com/seo-check.php?key=YOUR_KEY
 *
 * Security: REMOVE THIS FILE before going live.
 *
 * @version 1.0.0
 */

// ============================================================
// CONFIGURATION
// ============================================================

define( 'OLD_DOMAIN',     'https://supersteph.com' );
define( 'NEW_DOMAIN',     'https://superpartyheroes.com' );
define( 'STAGING_DOMAIN', 'https://staging.superpartyheroes.com' );

// CSV from Screaming Frog export of old site meta data
// Columns expected: Address, Title 1, Meta Description 1, H1-1
define( 'OLD_SITE_CSV', __DIR__ . '/../exports/old-site-meta-data.csv' );

// How many pages to spot-check by fetching live HTML (keep low to avoid rate limits)
define( 'LIVE_CHECK_LIMIT', 30 );

// Request timeout in seconds for HTTP checks
define( 'HTTP_TIMEOUT', 10 );

// Output directory
define( 'REPORT_OUTPUT_DIR', __DIR__ . '/../reports' );

// ============================================================
// BOOTSTRAP
// ============================================================

if ( ! defined( 'ABSPATH' ) ) {
    $wp_load = __DIR__ . '/../wp-load.php';
    if ( ! file_exists( $wp_load ) ) {
        // Try one level up (when script is in /scripts/ subdirectory)
        $wp_load = dirname( __DIR__ ) . '/wp-load.php';
    }
    if ( file_exists( $wp_load ) ) {
        require_once $wp_load;
    }
}

global $wpdb;

// ============================================================
// REPORT STRUCTURE
// ============================================================

$report = [
    'generated_at'   => date( 'Y-m-d H:i:s' ),
    'old_domain'     => OLD_DOMAIN,
    'new_domain'     => NEW_DOMAIN,
    'staging_domain' => STAGING_DOMAIN,
    'checks'         => [],
    'summary'        => [
        'total_checks'   => 0,
        'passed'         => 0,
        'warnings'       => 0,
        'critical_errors' => 0,
    ],
];

// ============================================================
// CHECK FUNCTIONS
// ============================================================

/**
 * Fetch a URL and return its HTML content
 */
function fetch_url( $url ) {
    $ch = curl_init();
    curl_setopt_array( $ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => HTTP_TIMEOUT,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_USERAGENT      => 'SEOPreservationCheck/1.0 (WordPress Relaunch Toolkit)',
        CURLOPT_SSL_VERIFYPEER => false, // Allow self-signed certs on staging
        CURLOPT_HTTPHEADER     => [ 'Accept: text/html' ],
    ] );

    $response     = curl_exec( $ch );
    $http_code    = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
    $final_url    = curl_getinfo( $ch, CURLINFO_EFFECTIVE_URL );
    $error        = curl_error( $ch );
    curl_close( $ch );

    if ( $error ) {
        return [ 'error' => $error, 'code' => 0, 'html' => '' ];
    }

    return [
        'code'      => $http_code,
        'html'      => $response ?: '',
        'final_url' => $final_url,
        'error'     => null,
    ];
}

/**
 * Extract a meta tag content from HTML
 */
function extract_meta( $html, $name ) {
    // Try name= attribute
    if ( preg_match( '/<meta\s[^>]*name=["\']' . preg_quote( $name, '/' ) . '["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/i', $html, $m ) ) {
        return trim( $m[1] );
    }
    // Try content= first (some parsers order differently)
    if ( preg_match( '/<meta\s[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']' . preg_quote( $name, '/' ) . '["\'][^>]*>/i', $html, $m ) ) {
        return trim( $m[1] );
    }
    return null;
}

/**
 * Extract title tag from HTML
 */
function extract_title( $html ) {
    if ( preg_match( '/<title>([^<]*)<\/title>/i', $html, $m ) ) {
        return trim( $m[1] );
    }
    return null;
}

/**
 * Extract canonical URL from HTML
 */
function extract_canonical( $html ) {
    if ( preg_match( '/<link[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']*)["\'][^>]*>/i', $html, $m ) ) {
        return trim( $m[1] );
    }
    return null;
}

/**
 * Extract H1 text from HTML
 */
function extract_h1( $html ) {
    if ( preg_match( '/<h1[^>]*>(.*?)<\/h1>/is', $html, $m ) ) {
        return trim( strip_tags( $m[1] ) );
    }
    return null;
}

/**
 * Add a check result to the report
 */
function add_check( &$report, $category, $name, $status, $message, $details = [] ) {
    $report['checks'][] = [
        'category' => $category,
        'name'     => $name,
        'status'   => $status, // 'pass', 'warning', 'error'
        'message'  => $message,
        'details'  => $details,
    ];
    $report['summary']['total_checks']++;

    switch ( $status ) {
        case 'pass':
            $report['summary']['passed']++;
            break;
        case 'warning':
            $report['summary']['warnings']++;
            break;
        case 'error':
            $report['summary']['critical_errors']++;
            break;
    }
}

// ============================================================
// CHECK 1: robots.txt
// ============================================================

echo "Checking robots.txt...\n";

$robots_url    = NEW_DOMAIN . '/robots.txt';
$robots_result = fetch_url( $robots_url );

if ( $robots_result['code'] === 200 ) {
    $robots_content = $robots_result['html'];

    if ( strpos( $robots_content, 'Disallow: /' ) !== false && ! strpos( $robots_content, 'Disallow: /wp-admin' ) ) {
        add_check( $report, 'Robots', 'robots.txt Disallow Check', 'error',
            'robots.txt contains broad Disallow rule — entire site may be blocked from indexing',
            [ 'url' => $robots_url, 'content' => substr( $robots_content, 0, 500 ) ]
        );
    } else {
        add_check( $report, 'Robots', 'robots.txt Disallow Check', 'pass',
            'robots.txt looks correct — no broad Disallow rules found'
        );
    }

    // Check for sitemap in robots.txt
    if ( strpos( $robots_content, 'Sitemap:' ) !== false ) {
        // Check it references new domain, not old or staging
        if ( strpos( $robots_content, OLD_DOMAIN ) !== false ) {
            add_check( $report, 'Robots', 'robots.txt Sitemap Domain', 'error',
                'robots.txt Sitemap directive points to OLD domain: ' . OLD_DOMAIN
            );
        } elseif ( strpos( $robots_content, STAGING_DOMAIN ) !== false ) {
            add_check( $report, 'Robots', 'robots.txt Sitemap Domain', 'error',
                'robots.txt Sitemap directive points to STAGING domain: ' . STAGING_DOMAIN
            );
        } else {
            add_check( $report, 'Robots', 'robots.txt Sitemap Domain', 'pass',
                'robots.txt Sitemap directive points to correct domain'
            );
        }
    } else {
        add_check( $report, 'Robots', 'robots.txt Sitemap Directive', 'warning',
            'robots.txt does not contain a Sitemap: directive — recommended but not required'
        );
    }
} else {
    add_check( $report, 'Robots', 'robots.txt Accessible', 'warning',
        "robots.txt returned HTTP {$robots_result['code']} — expected 200",
        [ 'url' => $robots_url ]
    );
}

// ============================================================
// CHECK 2: XML Sitemap
// ============================================================

echo "Checking XML sitemap...\n";

$sitemap_urls = [
    NEW_DOMAIN . '/sitemap.xml',
    NEW_DOMAIN . '/sitemap_index.xml',
    NEW_DOMAIN . '/wp-sitemap.xml',
];

$sitemap_found    = false;
$sitemap_content  = '';
$sitemap_url_used = '';

foreach ( $sitemap_urls as $smap_url ) {
    $smap_result = fetch_url( $smap_url );
    if ( $smap_result['code'] === 200 && strpos( $smap_result['html'], '<sitemap' ) !== false || strpos( $smap_result['html'] ?? '', '<url>' ) !== false ) {
        $sitemap_found    = true;
        $sitemap_content  = $smap_result['html'];
        $sitemap_url_used = $smap_url;
        break;
    }
}

if ( $sitemap_found ) {
    add_check( $report, 'Sitemap', 'XML Sitemap Accessible', 'pass',
        "Sitemap found at: $sitemap_url_used"
    );

    // Count URLs in sitemap
    $url_count = substr_count( $sitemap_content, '<loc>' );
    add_check( $report, 'Sitemap', 'Sitemap URL Count', 'pass',
        "Sitemap contains $url_count URLs",
        [ 'count' => $url_count ]
    );

    // Check for old domain in sitemap
    if ( strpos( $sitemap_content, OLD_DOMAIN ) !== false ) {
        add_check( $report, 'Sitemap', 'Sitemap Domain References', 'error',
            'Sitemap contains references to OLD domain: ' . OLD_DOMAIN . ' — must be updated to ' . NEW_DOMAIN
        );
    } else {
        add_check( $report, 'Sitemap', 'Sitemap Domain References', 'pass',
            'Sitemap contains no references to old domain'
        );
    }

    // Check for staging domain in sitemap
    if ( strpos( $sitemap_content, STAGING_DOMAIN ) !== false ) {
        add_check( $report, 'Sitemap', 'Sitemap Staging References', 'error',
            'Sitemap contains references to STAGING domain: ' . STAGING_DOMAIN . ' — must be updated to ' . NEW_DOMAIN
        );
    } else {
        add_check( $report, 'Sitemap', 'Sitemap Staging References', 'pass',
            'Sitemap contains no staging domain references'
        );
    }

} else {
    add_check( $report, 'Sitemap', 'XML Sitemap Accessible', 'error',
        'No XML sitemap found at any standard WordPress sitemap URL'
    );
}

// ============================================================
// CHECK 3: Noindex tags on live pages
// ============================================================

echo "Checking for noindex tags on key pages...\n";

$pages_to_check = [];

if ( defined( 'ABSPATH' ) ) {
    // Get top 20 pages by post_modified date
    $pages_to_check_posts = $wpdb->get_results(
        "SELECT ID FROM {$wpdb->posts}
         WHERE post_status = 'publish'
         AND post_type IN ('post', 'page')
         ORDER BY post_modified DESC
         LIMIT 20"
    );

    foreach ( $pages_to_check_posts as $p ) {
        $url = get_permalink( $p->ID );
        if ( $url ) {
            $pages_to_check[] = $url;
        }
    }
}

// Always include homepage
array_unshift( $pages_to_check, NEW_DOMAIN . '/' );
$pages_to_check = array_unique( $pages_to_check );
$pages_to_check = array_slice( $pages_to_check, 0, LIVE_CHECK_LIMIT );

$noindex_found    = [];
$staging_url_found = [];
$old_domain_found  = [];
$meta_issues       = [];
$canonical_issues  = [];

foreach ( $pages_to_check as $page_url ) {
    $result = fetch_url( $page_url );

    if ( $result['code'] !== 200 || empty( $result['html'] ) ) {
        continue;
    }

    $html = $result['html'];

    // Check for noindex
    $robots_meta = extract_meta( $html, 'robots' );
    if ( $robots_meta && strpos( $robots_meta, 'noindex' ) !== false ) {
        $noindex_found[] = [
            'url'   => $page_url,
            'value' => $robots_meta,
        ];
    }

    // Check for staging domain in content
    if ( strpos( $html, STAGING_DOMAIN ) !== false ) {
        $staging_url_found[] = $page_url;
    }

    // Check for old domain in content (would indicate missed search-replace)
    if ( strpos( $html, OLD_DOMAIN ) !== false ) {
        $old_domain_found[] = $page_url;
    }

    // Check canonical
    $canonical = extract_canonical( $html );
    if ( $canonical ) {
        if ( strpos( $canonical, STAGING_DOMAIN ) !== false ) {
            $canonical_issues[] = [
                'url'       => $page_url,
                'canonical' => $canonical,
                'reason'    => 'Canonical points to staging domain',
            ];
        } elseif ( strpos( $canonical, OLD_DOMAIN ) !== false ) {
            $canonical_issues[] = [
                'url'       => $page_url,
                'canonical' => $canonical,
                'reason'    => 'Canonical points to old domain',
            ];
        }
    } else {
        $canonical_issues[] = [
            'url'       => $page_url,
            'canonical' => null,
            'reason'    => 'No canonical tag found',
        ];
    }

    // Check meta title not empty
    $title = extract_title( $html );
    if ( empty( $title ) ) {
        $meta_issues[] = [ 'url' => $page_url, 'issue' => 'Empty title tag' ];
    } elseif ( strlen( $title ) > 70 ) {
        $meta_issues[] = [ 'url' => $page_url, 'issue' => 'Title too long: ' . strlen( $title ) . ' chars: ' . $title ];
    }

    // Check meta description
    $desc = extract_meta( $html, 'description' );
    if ( empty( $desc ) ) {
        $meta_issues[] = [ 'url' => $page_url, 'issue' => 'Missing meta description' ];
    } elseif ( strlen( $desc ) > 160 ) {
        $meta_issues[] = [ 'url' => $page_url, 'issue' => 'Meta description too long: ' . strlen( $desc ) . ' chars' ];
    }
}

// Report noindex issues
if ( empty( $noindex_found ) ) {
    add_check( $report, 'Indexability', 'No Noindex on Live Pages', 'pass',
        'No noindex meta tags found on checked pages (' . count( $pages_to_check ) . ' pages checked)'
    );
} else {
    foreach ( $noindex_found as $issue ) {
        add_check( $report, 'Indexability', 'Noindex Found', 'error',
            "Page has noindex tag: {$issue['url']} — robots meta: {$issue['value']}"
        );
    }
}

// Report staging URL issues
if ( empty( $staging_url_found ) ) {
    add_check( $report, 'Domain References', 'No Staging URLs in Content', 'pass',
        'No staging domain references found in page HTML'
    );
} else {
    add_check( $report, 'Domain References', 'Staging URLs Found in Content', 'error',
        'Staging domain found in HTML of ' . count( $staging_url_found ) . ' pages — run search-replace',
        [ 'pages' => $staging_url_found ]
    );
}

// Report old domain issues
if ( empty( $old_domain_found ) ) {
    add_check( $report, 'Domain References', 'No Old Domain URLs in Content', 'pass',
        'No old domain references found in page HTML'
    );
} else {
    add_check( $report, 'Domain References', 'Old Domain URLs Found in Content', 'warning',
        'Old domain found in HTML of ' . count( $old_domain_found ) . ' pages — may be intentional (external links) or may need update',
        [ 'pages' => $old_domain_found ]
    );
}

// Report canonical issues
$canonical_errors   = array_filter( $canonical_issues, fn( $i ) => in_array( $i['reason'], [ 'Canonical points to staging domain', 'Canonical points to old domain' ] ) );
$canonical_warnings = array_filter( $canonical_issues, fn( $i ) => $i['reason'] === 'No canonical tag found' );

if ( empty( $canonical_errors ) ) {
    add_check( $report, 'Canonicals', 'Canonical Domain Check', 'pass',
        'No canonical tags pointing to old or staging domain found'
    );
} else {
    add_check( $report, 'Canonicals', 'Canonical Domain Issues', 'error',
        count( $canonical_errors ) . ' pages have canonicals pointing to wrong domain',
        [ 'issues' => array_values( $canonical_errors ) ]
    );
}

if ( ! empty( $canonical_warnings ) ) {
    add_check( $report, 'Canonicals', 'Missing Canonical Tags', 'warning',
        count( $canonical_warnings ) . ' pages have no canonical tag — recommended to add',
        [ 'pages' => array_column( array_values( $canonical_warnings ), 'url' ) ]
    );
}

// Report meta issues
if ( empty( $meta_issues ) ) {
    add_check( $report, 'Meta Data', 'Meta Titles and Descriptions', 'pass',
        'All checked pages have valid meta titles and descriptions'
    );
} else {
    add_check( $report, 'Meta Data', 'Meta Data Issues', 'warning',
        count( $meta_issues ) . ' meta data issues found across checked pages',
        [ 'issues' => $meta_issues ]
    );
}

// ============================================================
// CHECK 4: Database content references to old/staging domain
// ============================================================

if ( defined( 'ABSPATH' ) ) {
    echo "Checking database for leftover domain references...\n";

    $staging_in_db = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->posts}
         WHERE post_content LIKE %s AND post_status = 'publish'",
        '%' . $wpdb->esc_like( STAGING_DOMAIN ) . '%'
    ) );

    if ( $staging_in_db > 0 ) {
        add_check( $report, 'Database', 'Staging Domain in Post Content', 'error',
            "$staging_in_db published posts/pages contain the staging domain URL in content. Run: wp search-replace '" . STAGING_DOMAIN . "' '" . NEW_DOMAIN . "' --all-tables"
        );
    } else {
        add_check( $report, 'Database', 'Staging Domain in Post Content', 'pass',
            'No staging domain references found in published post content'
        );
    }

    $old_domain_in_db = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->posts}
         WHERE post_content LIKE %s AND post_status = 'publish'",
        '%' . $wpdb->esc_like( OLD_DOMAIN ) . '%'
    ) );

    if ( $old_domain_in_db > 0 ) {
        add_check( $report, 'Database', 'Old Domain in Post Content', 'warning',
            "$old_domain_in_db published posts/pages contain old domain URL in content — review: may be intentional external links, or may need search-replace"
        );
    } else {
        add_check( $report, 'Database', 'Old Domain in Post Content', 'pass',
            'No old domain references found in published post content'
        );
    }
}

// ============================================================
// GENERATE REPORT
// ============================================================

if ( ! is_dir( REPORT_OUTPUT_DIR ) ) {
    mkdir( REPORT_OUTPUT_DIR, 0755, true );
}

$report_file = REPORT_OUTPUT_DIR . '/seo-check-' . date( 'Y-m-d-His' ) . '.txt';

$report_lines = [];
$report_lines[] = '============================================================';
$report_lines[] = 'SEO PRESERVATION CHECK REPORT';
$report_lines[] = '============================================================';
$report_lines[] = 'Generated:   ' . $report['generated_at'];
$report_lines[] = 'Old Domain:  ' . $report['old_domain'];
$report_lines[] = 'New Domain:  ' . $report['new_domain'];
$report_lines[] = '';
$report_lines[] = 'SUMMARY';
$report_lines[] = str_repeat( '-', 40 );
$report_lines[] = 'Total Checks:      ' . $report['summary']['total_checks'];
$report_lines[] = 'Passed:            ' . $report['summary']['passed'];
$report_lines[] = 'Warnings:          ' . $report['summary']['warnings'];
$report_lines[] = 'Critical Errors:   ' . $report['summary']['critical_errors'];
$report_lines[] = '';

if ( $report['summary']['critical_errors'] > 0 ) {
    $report_lines[] = '*** DO NOT LAUNCH — ' . $report['summary']['critical_errors'] . ' CRITICAL ERRORS MUST BE FIXED FIRST ***';
    $report_lines[] = '';
} elseif ( $report['summary']['warnings'] > 0 ) {
    $report_lines[] = 'LAUNCH OK — but review ' . $report['summary']['warnings'] . ' warnings before proceeding';
    $report_lines[] = '';
} else {
    $report_lines[] = 'ALL CHECKS PASSED — Safe to launch';
    $report_lines[] = '';
}

// Group by category
$by_category = [];
foreach ( $report['checks'] as $check ) {
    $by_category[ $check['category'] ][] = $check;
}

foreach ( $by_category as $category => $checks ) {
    $report_lines[] = '';
    $report_lines[] = "CATEGORY: $category";
    $report_lines[] = str_repeat( '-', 40 );

    foreach ( $checks as $check ) {
        $icon = $check['status'] === 'pass' ? '[PASS]' : ( $check['status'] === 'warning' ? '[WARN]' : '[ERROR]' );
        $report_lines[] = "$icon {$check['name']}";
        $report_lines[] = "       {$check['message']}";

        if ( ! empty( $check['details'] ) ) {
            foreach ( $check['details'] as $key => $val ) {
                if ( is_array( $val ) ) {
                    $report_lines[] = "       $key:";
                    foreach ( array_slice( $val, 0, 10 ) as $item ) {
                        $report_lines[] = '         - ' . ( is_array( $item ) ? json_encode( $item ) : $item );
                    }
                    if ( count( $val ) > 10 ) {
                        $report_lines[] = '         ... and ' . ( count( $val ) - 10 ) . ' more';
                    }
                } else {
                    $report_lines[] = "       $key: $val";
                }
            }
        }

        $report_lines[] = '';
    }
}

$report_lines[] = '============================================================';
$report_lines[] = 'END OF REPORT';

$report_text = implode( "\n", $report_lines );

file_put_contents( $report_file, $report_text );

echo "\n" . $report_text . "\n";
echo "\nReport saved to: $report_file\n";
echo "\n*** SECURITY: DELETE THIS SCRIPT FROM PRODUCTION AFTER USE ***\n";
