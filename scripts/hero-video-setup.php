<?php
/**
 * Hero Video Setup — Homepage Self-Hosted Hero Video
 *
 * Adds a self-hosted background video to the WordPress homepage.
 *
 * Features:
 * - HTML5 <video> element — no YouTube/Vimeo, no external requests
 * - Autoplay, muted, loop (required for autoplay in all browsers)
 * - Mobile: static fallback image (videos don't autoplay on iOS in background)
 * - Does not affect LCP (poster image loads instantly; video is background element)
 * - Responsive across all viewports
 * - Lazy loads on desktop after page is interactive
 * - Accessible: prefers-reduced-motion media query respected
 *
 * HOW TO USE:
 *   Option A: Add the PHP functions to your theme's functions.php
 *   Option B: Use a code snippet plugin (Code Snippets, WPCode)
 *   Option C: Add hero-video.php as a template part and include it in front-page.php
 *
 * FILES NEEDED:
 *   Upload these to /wp-content/uploads/hero/:
 *     - hero-video.mp4     (H.264, 1080p, max 8MB, strip audio track)
 *     - hero-video.webm    (VP9, same duration as mp4, usually smaller)
 *     - hero-poster.jpg    (1920x1080, JPEG, high quality, used as LCP image)
 *     - hero-mobile.jpg    (828x1400 portrait crop, used on mobile instead of video)
 *
 * VIDEO ENCODING RECOMMENDATIONS (using FFmpeg):
 *   MP4:   ffmpeg -i original.mp4 -vf scale=1920:1080 -c:v libx264 -crf 28 -an -movflags faststart hero-video.mp4
 *   WebM:  ffmpeg -i original.mp4 -vf scale=1920:1080 -c:v libvpx-vp9 -crf 33 -b:v 0 -an hero-video.webm
 *   Strip audio (-an flag) reduces file size and prevents accidental audio playback.
 *
 * @version 1.0.0
 */

// ============================================================
// CONFIGURATION
// ============================================================

// Update these paths to match your actual video upload location
define( 'HERO_VIDEO_BASE_PATH', '/wp-content/uploads/hero/' );

// Text overlay — customize or leave empty to hide
define( 'HERO_HEADLINE',    'Unforgettable Entertainment' );
define( 'HERO_SUBHEADLINE', 'Premium party experiences for every celebration' );
define( 'HERO_CTA_TEXT',    'Book Your Party' );
define( 'HERO_CTA_URL',     '/contact/' );

// ============================================================
// REGISTER STYLES AND SCRIPTS
// ============================================================

add_action( 'wp_enqueue_scripts', 'hero_video_enqueue_assets' );

function hero_video_enqueue_assets() {
    if ( ! is_front_page() ) {
        return;
    }

    // Inline critical CSS — no render-blocking external file needed
    $css = hero_video_get_css();
    wp_add_inline_style( 'your-theme-style', $css ); // Replace 'your-theme-style' with your theme's style handle

    // Lazy video loading script
    $js = hero_video_get_js();
    wp_add_inline_script( 'jquery', $js ); // Or replace 'jquery' with your theme's main script handle
}

// ============================================================
// CSS — Responsive Hero Section
// ============================================================

function hero_video_get_css() {
    return '
    /* =====================================================
       Hero Video Section
       ===================================================== */

    .hero-video-section {
        position: relative;
        width: 100%;
        height: 100vh;           /* Full viewport height */
        min-height: 500px;       /* Never collapse below this */
        max-height: 900px;       /* Cap on very tall monitors */
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #0a0a0a; /* Fallback before video loads */
    }

    /* Video element — covers the full section */
    .hero-video-bg {
        position: absolute;
        top: 50%;
        left: 50%;
        min-width: 100%;
        min-height: 100%;
        width: auto;
        height: auto;
        transform: translate(-50%, -50%);
        z-index: 1;
        object-fit: cover;      /* Crop to fill, maintaining aspect ratio */
        will-change: transform; /* GPU layer hint */
    }

    /* Overlay — darkens video to ensure text readability */
    .hero-video-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            to bottom,
            rgba(0, 0, 0, 0.30) 0%,
            rgba(0, 0, 0, 0.55) 100%
        );
        z-index: 2;
    }

    /* Content container — sits above video and overlay */
    .hero-video-content {
        position: relative;
        z-index: 3;
        text-align: center;
        color: #ffffff;
        padding: 0 20px;
        max-width: 900px;
        margin: 0 auto;
    }

    .hero-video-content h1 {
        font-size: clamp(2rem, 5vw, 4rem);
        font-weight: 800;
        line-height: 1.15;
        margin: 0 0 16px;
        text-shadow: 0 2px 8px rgba(0,0,0,0.4);
        letter-spacing: -0.02em;
    }

    .hero-video-content .hero-subtitle {
        font-size: clamp(1rem, 2.5vw, 1.4rem);
        font-weight: 400;
        margin: 0 0 32px;
        opacity: 0.92;
        text-shadow: 0 1px 4px rgba(0,0,0,0.3);
    }

    .hero-cta-button {
        display: inline-block;
        padding: 16px 40px;
        background: #ff6b35;     /* Adjust to your brand color */
        color: #ffffff;
        font-size: 1.1rem;
        font-weight: 700;
        text-decoration: none;
        border-radius: 4px;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .hero-cta-button:hover,
    .hero-cta-button:focus {
        background: #e55a25;
        transform: translateY(-2px);
        color: #ffffff;
        text-decoration: none;
    }

    /* Mobile fallback image — shown instead of video on small screens */
    .hero-mobile-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center top;
        background-repeat: no-repeat;
        z-index: 1;
        display: none; /* Hidden by default — shown via media query */
    }

    /* Respect user preference for reduced motion */
    @media (prefers-reduced-motion: reduce) {
        .hero-video-bg {
            display: none !important;
        }
        .hero-mobile-bg {
            display: block !important;
            background-image: url("' . site_url( HERO_VIDEO_BASE_PATH . 'hero-poster.jpg' ) . '");
        }
    }

    /* Mobile breakpoint — use static image instead of video */
    @media (max-width: 768px) {
        .hero-video-bg {
            display: none !important;  /* Hide video on mobile */
        }

        .hero-mobile-bg {
            display: block !important; /* Show static image */
            background-image: url("' . site_url( HERO_VIDEO_BASE_PATH . 'hero-mobile.jpg' ) . '");
        }

        .hero-video-section {
            height: 85vh;
            max-height: 750px;
        }

        .hero-cta-button {
            padding: 14px 28px;
            font-size: 1rem;
        }
    }

    /* Tablet adjustments */
    @media (min-width: 769px) and (max-width: 1024px) {
        .hero-video-section {
            height: 80vh;
        }
    }
    ';
}

// ============================================================
// JavaScript — Lazy Video Loading
// ============================================================

function hero_video_get_js() {
    return '
    (function() {
        "use strict";

        // Only run on desktop (video is hidden on mobile via CSS)
        var isMobile = window.matchMedia("(max-width: 768px)").matches;
        var prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        if (isMobile || prefersReducedMotion) {
            return;
        }

        var video = document.querySelector(".hero-video-bg");

        if (!video) {
            return;
        }

        // Load video after page is interactive (does not block LCP)
        function loadHeroVideo() {
            var mp4Source  = video.querySelector("source[type=\"video/mp4\"]");
            var webmSource = video.querySelector("source[type=\"video/webm\"]");

            // Set actual src from data attributes (lazy load pattern)
            if (webmSource && webmSource.dataset.src) {
                webmSource.src = webmSource.dataset.src;
            }
            if (mp4Source && mp4Source.dataset.src) {
                mp4Source.src = mp4Source.dataset.src;
            }

            // Load and play
            video.load();
            video.play().catch(function(err) {
                // Autoplay blocked — show poster image instead (already set)
                console.log("Hero video autoplay prevented:", err.message);
            });
        }

        // Use requestIdleCallback if available, otherwise wait for load event
        // This ensures video loading never competes with LCP resources
        if ("requestIdleCallback" in window) {
            window.requestIdleCallback(loadHeroVideo, { timeout: 2000 });
        } else if (document.readyState === "complete") {
            setTimeout(loadHeroVideo, 500);
        } else {
            window.addEventListener("load", function() {
                setTimeout(loadHeroVideo, 200);
            });
        }
    })();
    ';
}

// ============================================================
// TEMPLATE FUNCTION — Output the hero section HTML
// ============================================================

/**
 * Render the hero video section.
 *
 * Usage in theme template:
 *   <?php if ( function_exists( 'render_hero_video_section' ) ) render_hero_video_section(); ?>
 */
function render_hero_video_section() {
    if ( ! is_front_page() ) {
        return;
    }

    $base_url    = site_url( HERO_VIDEO_BASE_PATH );
    $poster_url  = esc_url( $base_url . 'hero-poster.jpg' );
    $mp4_url     = esc_url( $base_url . 'hero-video.mp4' );
    $webm_url    = esc_url( $base_url . 'hero-video.webm' );
    $mobile_url  = esc_url( $base_url . 'hero-mobile.jpg' );

    $headline    = esc_html( HERO_HEADLINE );
    $subheadline = esc_html( HERO_SUBHEADLINE );
    $cta_text    = esc_html( HERO_CTA_TEXT );
    $cta_url     = esc_url( HERO_CTA_URL );

    ?>
    <section class="hero-video-section" aria-label="<?php echo esc_attr( $headline ); ?>">

        <!--
            Mobile fallback background image.
            Shown on screens <= 768px via CSS (video is hidden).
            Also shown if prefers-reduced-motion is set.
        -->
        <div class="hero-mobile-bg" role="presentation" aria-hidden="true"></div>

        <!--
            Desktop hero video.
            - poster: shown immediately (prevents flash of unstyled section)
            - autoplay, muted, loop: required combination for background videos
            - playsinline: required for iOS (even though we hide on mobile)
            - src attributes use data-src for lazy loading (JS sets them after load)
            - preload="none": prevents video download from competing with page load
        -->
        <video
            class="hero-video-bg"
            poster="<?php echo $poster_url; ?>"
            autoplay
            muted
            loop
            playsinline
            preload="none"
            aria-hidden="true"
            role="presentation"
        >
            <!--
                WebM first — better compression, supported in Chrome/Firefox/Edge.
                MP4 as fallback — universal support including Safari.
                Using data-src for lazy loading — JS populates src after page load.
            -->
            <source data-src="<?php echo $webm_url; ?>" type="video/webm">
            <source data-src="<?php echo $mp4_url; ?>" type="video/mp4">

            <!--
                Fallback text — shown only if video element itself is not supported.
                Modern browsers all support HTML5 video, so this rarely displays.
            -->
            <img src="<?php echo $poster_url; ?>" alt="<?php echo esc_attr( $headline ); ?>">
        </video>

        <!-- Semi-transparent overlay for text contrast -->
        <div class="hero-video-overlay" aria-hidden="true"></div>

        <!-- Text content — sits above video and overlay -->
        <div class="hero-video-content">

            <?php if ( $headline ) : ?>
                <!--
                    H1 on homepage hero — this IS the primary LCP text element.
                    Keep font size large, color white, no web fonts (use system stack or preloaded font).
                -->
                <h1><?php echo $headline; ?></h1>
            <?php endif; ?>

            <?php if ( $subheadline ) : ?>
                <p class="hero-subtitle"><?php echo $subheadline; ?></p>
            <?php endif; ?>

            <?php if ( $cta_text && $cta_url ) : ?>
                <a href="<?php echo $cta_url; ?>" class="hero-cta-button">
                    <?php echo $cta_text; ?>
                </a>
            <?php endif; ?>

        </div>

    </section>
    <?php
}

// ============================================================
// OPTIONAL: Hook into front-page template automatically
// ============================================================
// Uncomment the block below to automatically inject the hero
// before the main content area on the front page.
// Alternatively, call render_hero_video_section() directly in your template.

/*
add_action( 'wp_body_open', function() {
    if ( is_front_page() ) {
        render_hero_video_section();
    }
} );
*/

// ============================================================
// OPTIONAL: Register hero video as a Gutenberg block pattern
// ============================================================
// This allows the hero to be inserted via the block editor.
// Uncomment and adapt if you prefer block-based themes.

/*
add_action( 'init', function() {
    register_block_pattern(
        'your-theme/hero-video',
        [
            'title'       => __( 'Hero Video', 'your-theme' ),
            'description' => __( 'Full-width homepage hero with self-hosted video background', 'your-theme' ),
            'content'     => '<!-- wp:html -->' . ob_start_and_get( 'render_hero_video_section' ) . '<!-- /wp:html -->',
            'categories'  => [ 'featured' ],
        ]
    );
} );
*/
