<?php
/**
 * Generate Redirect Map for WordPress Domain Migration
 *
 * Crawls the WordPress database and generates:
 * 1. A complete .htaccess redirect map (old domain -> new domain)
 * 2. A CSV file for client review before implementation
 *
 * Usage:
 *   Place in WordPress root directory (same level as wp-config.php)
 *   Run via WP-CLI: wp eval-file generate-redirect-map.php
 *   OR: Access via browser on staging (remove after use!)
 *
 * Security: REMOVE THIS FILE from production after use.
 *
 * @author    WordPress Relaunch Toolkit
 * @version   1.0.0
 */

// ============================================================
// CONFIGURATION — Edit these values before running
// ============================================================

define( 'OLD_DOMAIN', 'https://supersteph.com' );
define( 'NEW_DOMAIN', 'https://superpartyheroes.com' );

// Post types to include in redirect map
// Add custom post types as needed (e.g., 'events', 'team', 'services')
define( 'INCLUDED_POST_TYPES', serialize( [
    'post',
    'page',
    'attachment',
    // Add your custom post types here:
    // 'events',
    // 'team_member',
    // 'portfolio',
] ) );

// Output directory (relative to this script)
define( 'OUTPUT_DIR', __DIR__ . '/redirect-output' );

// Trailing slash behavior
// 'add'    = always add trailing slash: /page/
// 'remove' = never add trailing slash: /page
// 'match'  = keep whatever WordPress uses (recommended)
define( 'TRAILING_SLASH', 'match' );

// Include posts in draft/pending status? (Usually no)
define( 'INCLUDE_NON_PUBLISHED', false );

// ============================================================
// BOOTSTRAP — Load WordPress
// ============================================================

// Prevent direct browser access without password
if ( ! defined( 'ABSPATH' ) && ! defined( 'WP_CLI' ) ) {
    $script_password = getenv( 'REDIRECT_SCRIPT_PASSWORD' );
    if ( empty( $script_password ) ) {
        // Comment out the next two lines if you understand the security risk
        header( 'HTTP/1.0 403 Forbidden' );
        die( 'Set REDIRECT_SCRIPT_PASSWORD environment variable to run via browser.' );
    }
    $provided = isset( $_GET['key'] ) ? $_GET['key'] : '';
    if ( ! hash_equals( $script_password, $provided ) ) {
        header( 'HTTP/1.0 403 Forbidden' );
        die( 'Invalid key.' );
    }
}

// Load WordPress core
if ( ! defined( 'ABSPATH' ) ) {
    $wp_load = __DIR__ . '/wp-load.php';
    if ( ! file_exists( $wp_load ) ) {
        die( 'Error: wp-load.php not found. Place this script in WordPress root.' );
    }
    require_once $wp_load;
}

global $wpdb;

// ============================================================
// MAIN EXECUTION
// ============================================================

echo "WordPress Redirect Map Generator\n";
echo "Old Domain: " . OLD_DOMAIN . "\n";
echo "New Domain: " . NEW_DOMAIN . "\n";
echo str_repeat( '-', 60 ) . "\n\n";

// Create output directory
if ( ! is_dir( OUTPUT_DIR ) ) {
    mkdir( OUTPUT_DIR, 0755, true );
}

$post_types = unserialize( INCLUDED_POST_TYPES );
$all_urls   = [];
$errors     = [];

// ============================================================
// STEP 1: Collect all published post/page URLs
// ============================================================

echo "Collecting post/page URLs...\n";

$post_statuses = [ 'publish' ];
if ( INCLUDE_NON_PUBLISHED ) {
    $post_statuses[] = 'draft';
    $post_statuses[]  = 'pending';
}

$status_placeholders = implode( ', ', array_fill( 0, count( $post_statuses ), '%s' ) );
$type_placeholders   = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );

$query_args = array_merge( $post_statuses, $post_types );
$query      = $wpdb->prepare(
    "SELECT ID, post_type, post_status, post_name, post_parent
     FROM {$wpdb->posts}
     WHERE post_status IN ($status_placeholders)
     AND post_type IN ($type_placeholders)
     ORDER BY post_type, ID",
    ...$query_args
);

$posts = $wpdb->get_results( $query );

foreach ( $posts as $post ) {
    $permalink = get_permalink( $post->ID );

    if ( ! $permalink || is_wp_error( $permalink ) ) {
        $errors[] = [
            'id'     => $post->ID,
            'type'   => $post->post_type,
            'reason' => 'Could not generate permalink',
        ];
        continue;
    }

    // Normalize: extract path from full URL
    $old_path = str_replace( trailingslashit( home_url() ), '/', $permalink );
    $old_path = '/' . ltrim( $old_path, '/' );

    // Apply trailing slash rule
    $old_path = normalize_trailing_slash( $old_path );

    // Build new URL
    $new_url = NEW_DOMAIN . $old_path;

    $all_urls[] = [
        'post_id'   => $post->ID,
        'post_type' => $post->post_type,
        'status'    => $post->post_status,
        'old_path'  => $old_path,
        'old_url'   => OLD_DOMAIN . $old_path,
        'new_url'   => $new_url,
        'redirect_type' => 'R=301,L',
    ];
}

echo "  Found " . count( $all_urls ) . " post/page URLs.\n";

// ============================================================
// STEP 2: Collect taxonomy archive URLs
// ============================================================

echo "Collecting taxonomy archive URLs...\n";
$taxonomy_urls = collect_taxonomy_urls();

foreach ( $taxonomy_urls as $tax_url ) {
    $all_urls[] = $tax_url;
}

echo "  Found " . count( $taxonomy_urls ) . " taxonomy archive URLs.\n";

// ============================================================
// STEP 3: Add static/common WordPress paths
// ============================================================

$static_paths = [
    '/feed/'          => '/feed/',
    '/sitemap.xml'    => '/sitemap.xml',
    '/sitemap_index.xml' => '/sitemap_index.xml',
    '/wp-sitemap.xml' => '/wp-sitemap.xml',
    '/blog/'          => '/blog/',
];

foreach ( $static_paths as $old_path => $new_path ) {
    $all_urls[] = [
        'post_id'       => 'static',
        'post_type'     => 'static',
        'status'        => 'n/a',
        'old_path'      => $old_path,
        'old_url'       => OLD_DOMAIN . $old_path,
        'new_url'       => NEW_DOMAIN . $new_path,
        'redirect_type' => 'R=301,L',
    ];
}

// ============================================================
// STEP 4: De-duplicate
// ============================================================

$seen_paths = [];
$unique_urls = [];

foreach ( $all_urls as $url_entry ) {
    $key = $url_entry['old_path'];
    if ( ! isset( $seen_paths[ $key ] ) ) {
        $seen_paths[ $key ] = true;
        $unique_urls[]       = $url_entry;
    }
}

$all_urls = $unique_urls;
echo "\nTotal unique redirect rules: " . count( $all_urls ) . "\n";

// ============================================================
// STEP 5: Generate .htaccess redirect rules
// ============================================================

echo "\nGenerating .htaccess rules...\n";

$htaccess_output = generate_htaccess( $all_urls );
$htaccess_file   = OUTPUT_DIR . '/redirect-rules.htaccess';
file_put_contents( $htaccess_file, $htaccess_output );

echo "  Written: $htaccess_file\n";

// ============================================================
// STEP 6: Generate CSV for client review
// ============================================================

echo "Generating CSV for review...\n";

$csv_file = OUTPUT_DIR . '/redirect-map-' . date( 'Y-m-d' ) . '.csv';
generate_csv( $all_urls, $csv_file );

echo "  Written: $csv_file\n";

// ============================================================
// STEP 7: Report errors
// ============================================================

if ( ! empty( $errors ) ) {
    echo "\nWARNING: " . count( $errors ) . " URLs could not be processed:\n";
    foreach ( $errors as $error ) {
        echo "  Post ID {$error['id']} ({$error['type']}): {$error['reason']}\n";
    }

    $error_file = OUTPUT_DIR . '/errors.txt';
    file_put_contents( $error_file, implode( "\n", array_map( function( $e ) {
        return "Post ID {$e['id']} ({$e['type']}): {$e['reason']}";
    }, $errors ) ) );
    echo "  Error log written: $error_file\n";
}

// ============================================================
// STEP 8: Summary
// ============================================================

echo "\n" . str_repeat( '=', 60 ) . "\n";
echo "REDIRECT MAP GENERATION COMPLETE\n";
echo str_repeat( '=', 60 ) . "\n";
echo "Total redirects generated: " . count( $all_urls ) . "\n";
echo "Errors (unmapped URLs):    " . count( $errors ) . "\n";
echo "\nOutput files:\n";
echo "  .htaccess rules: $htaccess_file\n";
echo "  Client CSV:      $csv_file\n";
echo "\nNEXT STEPS:\n";
echo "  1. Review CSV — confirm all URL mappings are correct\n";
echo "  2. Share CSV with client for sign-off\n";
echo "  3. After approval: deploy redirect-rules.htaccess to old domain server\n";
echo "  4. Test at least 20 random redirects before DNS cutover\n";
echo "\n*** SECURITY: DELETE THIS SCRIPT FROM PRODUCTION AFTER USE ***\n";

// ============================================================
// HELPER FUNCTIONS
// ============================================================

/**
 * Collect all taxonomy term archive URLs
 */
function collect_taxonomy_urls() {
    $urls       = [];
    $taxonomies = get_taxonomies( [ 'public' => true ], 'objects' );

    foreach ( $taxonomies as $taxonomy ) {
        $terms = get_terms( [
            'taxonomy'   => $taxonomy->name,
            'hide_empty' => false,
        ] );

        if ( is_wp_error( $terms ) ) {
            continue;
        }

        foreach ( $terms as $term ) {
            $term_link = get_term_link( $term );

            if ( is_wp_error( $term_link ) ) {
                continue;
            }

            $old_path = str_replace( trailingslashit( home_url() ), '/', $term_link );
            $old_path = '/' . ltrim( $old_path, '/' );
            $old_path = normalize_trailing_slash( $old_path );

            $urls[] = [
                'post_id'       => 'term-' . $term->term_id,
                'post_type'     => 'taxonomy:' . $taxonomy->name,
                'status'        => 'n/a',
                'old_path'      => $old_path,
                'old_url'       => OLD_DOMAIN . $old_path,
                'new_url'       => NEW_DOMAIN . $old_path,
                'redirect_type' => 'R=301,L',
            ];
        }
    }

    return $urls;
}

/**
 * Apply trailing slash normalization based on TRAILING_SLASH constant
 */
function normalize_trailing_slash( $path ) {
    // Never modify paths with file extensions
    if ( preg_match( '/\.[a-zA-Z0-9]{2,5}$/', $path ) ) {
        return $path;
    }

    switch ( TRAILING_SLASH ) {
        case 'add':
            return trailingslashit( $path );

        case 'remove':
            return untrailingslashit( $path );

        case 'match':
        default:
            // Use WordPress default behavior
            return $path;
    }
}

/**
 * Generate .htaccess redirect rules
 *
 * @param array $urls
 * @return string
 */
function generate_htaccess( $urls ) {
    $old_domain_clean = preg_replace( '#^https?://#', '', OLD_DOMAIN );
    $new_domain_clean = NEW_DOMAIN;

    $lines = [];
    $lines[] = '# ============================================================';
    $lines[] = '# WordPress Domain Migration Redirect Rules';
    $lines[] = '# Generated: ' . date( 'Y-m-d H:i:s' );
    $lines[] = '# Old Domain: ' . OLD_DOMAIN;
    $lines[] = '# New Domain: ' . NEW_DOMAIN;
    $lines[] = '# Total Rules: ' . count( $urls );
    $lines[] = '# ============================================================';
    $lines[] = '# IMPORTANT: Place these rules INSIDE your existing RewriteEngine block,';
    $lines[] = '# or add the RewriteEngine On line if not already present.';
    $lines[] = '# ============================================================';
    $lines[] = '';
    $lines[] = '<IfModule mod_rewrite.c>';
    $lines[] = '    RewriteEngine On';
    $lines[] = '';
    $lines[] = '    # Force HTTPS on old domain before redirecting';
    $lines[] = '    RewriteCond %{HTTPS} off';
    $lines[] = '    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]';
    $lines[] = '';
    $lines[] = '    # --------------------------------------------------------';
    $lines[] = '    # Page-specific 301 redirects (old path -> new domain)';
    $lines[] = '    # --------------------------------------------------------';
    $lines[] = '';

    foreach ( $urls as $url_entry ) {
        $old_path = $url_entry['old_path'];
        $new_url  = $url_entry['new_url'];

        // Escape special regex characters in path
        $escaped_path = preg_quote( ltrim( $old_path, '/' ), '#' );

        // Add comment for context
        if ( $url_entry['post_type'] !== 'static' ) {
            $lines[] = '    # ' . $url_entry['post_type'] . ' [ID: ' . $url_entry['post_id'] . ']';
        }

        $lines[] = '    RewriteRule ^' . ltrim( $old_path, '/' ) . '$ ' . $new_url . ' [R=301,L]';
    }

    $lines[] = '';
    $lines[] = '    # --------------------------------------------------------';
    $lines[] = '    # Catch-all: redirect everything else to new domain homepage';
    $lines[] = '    # (Only enable this after verifying all specific rules above work)';
    $lines[] = '    # --------------------------------------------------------';
    $lines[] = '    # RewriteCond %{HTTP_HOST} ^(www\.)?' . preg_quote( $old_domain_clean, '#' ) . ' [NC]';
    $lines[] = '    # RewriteRule ^(.*)$ ' . $new_domain_clean . '/$1 [R=301,L]';
    $lines[] = '';
    $lines[] = '</IfModule>';

    return implode( "\n", $lines ) . "\n";
}

/**
 * Generate CSV for client review
 *
 * @param array  $urls
 * @param string $filepath
 */
function generate_csv( $urls, $filepath ) {
    $handle = fopen( $filepath, 'w' );

    if ( ! $handle ) {
        echo "ERROR: Cannot write CSV to $filepath\n";
        return;
    }

    // UTF-8 BOM for Excel compatibility
    fwrite( $handle, "\xEF\xBB\xBF" );

    // Header row
    fputcsv( $handle, [
        'Post ID',
        'Content Type',
        'Status',
        'Old URL',
        'New URL',
        'Redirect Type',
        'Client Approved?',
        'Notes',
    ] );

    // Data rows
    foreach ( $urls as $url_entry ) {
        fputcsv( $handle, [
            $url_entry['post_id'],
            $url_entry['post_type'],
            $url_entry['status'],
            $url_entry['old_url'],
            $url_entry['new_url'],
            $url_entry['redirect_type'],
            '',  // Client fills this in
            '',  // Notes column
        ] );
    }

    fclose( $handle );
}
