<?php
/**
 * Search basics (1.6.0, step 1 of the NRM SEO plan, 27 Nov 2026).
 *
 * Canonical and structured data on the front page, and per-page descriptions. The JSON-LD names
 * Now Regional Media as an Organization ("@id" ending #organization), this site as a WebSite, and
 * each live title (read from the Titles list, so a new title appears by itself) as a WebSite
 * published by the organisation. The Now theme declares the same link from each title's end
 * (queued in now-platform docs/next-theme-release.md, item 12).
 *
 * Pages gain an excerpt box; a page's excerpt becomes its meta description, and og:url is the
 * page's own URL, so the privacy and terms pages stop carrying the home page's description and URL.
 */

defined( 'ABSPATH' ) || exit;

/** The current page's description: a page's excerpt when it has one, else the Customiser meta description. */
function nrm_seo_description() {
	if ( is_page() && ! is_front_page() ) {
		$post = get_queried_object();
		$ex   = $post instanceof WP_Post ? trim( wp_strip_all_tags( $post->post_excerpt ) ) : '';
		if ( '' !== $ex ) {
			return $ex;
		}
	}
	return (string) nrm_option( 'meta_description' );
}

/** The current page's own URL, for og:url: the permalink on singular pages, the home URL elsewhere. */
function nrm_seo_url() {
	if ( is_singular() && ! is_front_page() ) {
		$link = get_permalink();
		if ( $link ) {
			return (string) $link;
		}
	}
	return home_url( '/' );
}

/** Canonical on the front page. WordPress prints its own rel=canonical on singular pages already. */
function nrm_seo_canonical() {
	if ( is_front_page() ) {
		echo '<link rel="canonical" href="' . esc_url( home_url( '/' ) ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'nrm_seo_canonical', 1 );

/** Front page JSON-LD: the organisation, this site, and each live title published by the organisation. */
function nrm_seo_schema() {
	if ( ! is_front_page() ) {
		return;
	}
	$org_id = home_url( '/' ) . '#organization';
	$graph  = array(
		array(
			'@type' => 'Organization',
			'@id'   => $org_id,
			'name'  => 'Now Regional Media',
			'url'   => home_url( '/' ),
			'logo'  => NRM_URI . '/assets/icons/icon-512.png',
		),
		array(
			'@type'       => 'WebSite',
			'@id'         => home_url( '/' ) . '#website',
			'url'         => home_url( '/' ),
			'name'        => 'Now Regional Media',
			'description' => (string) nrm_option( 'meta_description' ),
			'publisher'   => array( '@id' => $org_id ),
			'inLanguage'  => 'en-AU',
		),
	);
	foreach ( nrm_get_titles() as $t ) {
		if ( empty( $t['live'] ) || empty( $t['url'] ) ) {
			continue;
		}
		$url     = trailingslashit( $t['url'] );
		$graph[] = array(
			'@type'      => 'WebSite',
			'@id'        => $url . '#website',
			'url'        => $url,
			'name'       => (string) $t['label'],
			'publisher'  => array( '@id' => $org_id ),
			'inLanguage' => 'en-AU',
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'nrm_seo_schema', 1 );

/** Pages get the excerpt box that feeds nrm_seo_description(). */
add_action( 'init', function () {
	add_post_type_support( 'page', 'excerpt' );
} );
