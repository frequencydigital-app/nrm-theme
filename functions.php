<?php
/**
 * Now Regional Media theme.
 */

defined( 'ABSPATH' ) || exit;

define( 'NRM_VERSION', '1.7.1' );
define( 'NRM_DIR', get_template_directory() );
define( 'NRM_URI', get_template_directory_uri() );

require NRM_DIR . '/inc/titles.php';
require NRM_DIR . '/inc/stats.php';
require NRM_DIR . '/inc/gsc.php';
require NRM_DIR . '/inc/lockups.php';
require NRM_DIR . '/inc/enquiry.php';
require NRM_DIR . '/inc/customizer.php';
require NRM_DIR . '/inc/seo.php';
require NRM_DIR . '/inc/pages.php';
require NRM_DIR . '/inc/updater.php';

/**
 * Theme supports.
 */
function nrm_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	remove_theme_support( 'widgets' );
	add_image_size( 'nrm-card', 1200, 720, true );
	add_image_size( 'nrm-card-small', 600, 360, true );
}
add_action( 'after_setup_theme', 'nrm_setup' );

/**
 * Fonts, tokens, site styles and a small script.
 */
function nrm_assets() {
	wp_enqueue_script( 'nrm-site', NRM_URI . '/assets/site.js', array(), NRM_VERSION, array( 'strategy' => 'defer' ) );
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );
}
add_action( 'wp_enqueue_scripts', 'nrm_assets', 20 );

/**
 * The three stylesheets total about 5 KB, so they are inlined: no render-blocking requests.
 * Font URLs in fonts.css are relative to that file, so they are rewritten to absolute.
 */
function nrm_inline_styles() {
	$css = '';
	foreach ( array( 'assets/fonts/fonts.css', 'assets/nrm-tokens.css', 'assets/site.css' ) as $file ) {
		$path = NRM_DIR . '/' . $file;
		if ( is_readable( $path ) ) {
			$css .= file_get_contents( $path ) . "\n";
		}
	}
	$css = str_replace( 'url("gabarito-latin.woff2")', 'url("' . NRM_URI . '/assets/fonts/gabarito-latin.woff2")', $css );
	$css = str_replace( 'url("karla-latin.woff2")', 'url("' . NRM_URI . '/assets/fonts/karla-latin.woff2")', $css );
	$css = preg_replace( '#/\*.*?\*/#s', '', $css );
	$css = preg_replace( '/\s+/', ' ', $css );
	$css = str_replace( array( ' { ', ' } ', '; ', ': ', ', ' ), array( '{', '}', ';', ':', ',' ), $css );
	echo '<style id="nrm-css">' . trim( $css ) . '</style>' . "\n";
}
add_action( 'wp_head', 'nrm_inline_styles', 2 );

/**
 * Preload the self-hosted fonts so text paints in the web fonts on first render.
 */
function nrm_preload_fonts() {
	foreach ( array( 'gabarito-latin', 'karla-latin' ) as $f ) {
		echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url( NRM_URI . '/assets/fonts/' . $f . '.woff2' ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'nrm_preload_fonts', 0 );

/**
 * Head: meta description, Open Graph, favicon fallbacks, GA4.
 */
function nrm_head() {
	$desc = esc_attr( nrm_seo_description() );
	$og   = nrm_option( 'og_image' ) ?: NRM_URI . '/assets/icons/og-image.png';
	echo '<meta name="description" content="' . $desc . '">' . "\n";
	echo '<meta property="og:site_name" content="Now Regional Media">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '">' . "\n";
	echo '<meta property="og:description" content="' . $desc . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( nrm_seo_url() ) . '">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	if ( $og ) {
		echo '<meta property="og:image" content="' . esc_url( $og ) . '">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	}
	if ( ! has_site_icon() ) {
		$i = NRM_URI . '/assets/icons/';
		foreach ( array( 16, 32, 48 ) as $s ) {
			echo '<link rel="icon" type="image/png" sizes="' . $s . 'x' . $s . '" href="' . esc_url( $i . 'icon-' . $s . '.png?v=' . NRM_VERSION ) . '">' . "\n";
		}
		echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $i . 'icon-180.png' ) . '">' . "\n";
		echo '<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">' . "\n";
	}
	$ga = trim( (string) nrm_option( 'ga4_id' ) );
	if ( $ga && ! is_user_logged_in() ) {
		$ga = esc_attr( $ga );
		echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $ga . '"></script>' . "\n";
		echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . $ga . "');</script>\n";
	}
}
add_action( 'wp_head', 'nrm_head', 1 );

/**
 * Document title: fixed for the front page as per the brief.
 */
function nrm_document_title( $parts ) {
	if ( is_front_page() ) {
		$parts['title']   = 'Now Regional Media: local guides and advertising, coastal NSW';
		$parts['tagline'] = '';
		$parts['site']    = '';
	}
	return $parts;
}
add_filter( 'document_title_parts', 'nrm_document_title' );
add_filter( 'document_title_separator', function () { return ':'; } );

/**
 * Trim head clutter.
 */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

/**
 * Non-breaking "Now" after a title name in running text.
 */
function nrm_nbsp_now( $text ) {
	return preg_replace( '/(Port|Rivers|Hunter|Coffs|region) Now\b/', '$1&nbsp;Now', $text );
}

/**
 * Nav items shared by header and footer.
 */
function nrm_nav_items() {
	return array(
		'#titles'    => 'Titles',
		'#advertise' => 'Advertise',
		'#partner'   => 'Partner with us',
		'#about'     => 'About',
	);
}

/**
 * Anchor links need the home URL when not on the front page.
 */
function nrm_anchor( $hash ) {
	return is_front_page() ? $hash : home_url( '/' ) . $hash;
}

/**
 * Sitemap: pages only. No posts, taxonomies or users on a one-page corporate site.
 */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider;
}, 10, 2 );
add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	unset( $types['post'] );
	return $types;
} );

/**
 * Author archives reveal login names: send them home.
 */
add_action( 'template_redirect', function () {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );
