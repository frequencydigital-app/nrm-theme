<?php
/**
 * Inner pages (1.7.0): navigation to the six pages, live-number shortcodes for page
 * content, per-page title tags, and the enquiry form as a shortcode.
 *
 * The six pages are ordinary WordPress pages (advertise, audience, media-kit, partners,
 * about, contact). Navigation switches from the home page anchors to the pages as soon
 * as the pages exist, so the theme can ship before the pages are written.
 */

defined( 'ABSPATH' ) || exit;

/** The header and footer navigation: the six pages that exist, in this order. Empty until they are created. */
function nrm_pages_nav() {
	$map = array(
		'advertise' => 'Advertise',
		'audience'  => 'Audience',
		'media-kit' => 'Rates',
		'partners'  => 'Partners',
		'about'     => 'About',
		'contact'   => 'Contact',
	);
	$out = array();
	foreach ( $map as $slug => $label ) {
		$p = get_page_by_path( $slug );
		if ( $p && 'publish' === $p->post_status ) {
			$out[] = array( 'url' => get_permalink( $p ), 'label' => $label );
		}
	}
	return $out;
}

/** A page's URL (with optional query args) when it exists, else null so callers fall back to a home anchor. */
function nrm_page_url( string $slug, array $query = array() ) {
	$p = get_page_by_path( $slug );
	if ( ! $p || 'publish' !== $p->post_status ) {
		return null;
	}
	$url = get_permalink( $p );
	return $query ? add_query_arg( array_map( 'rawurlencode', $query ), $url ) : $url;
}

/**
 * Live numbers inside page content, so no number is typed by hand.
 *
 *   [nrm_stats]                 the network band: the same three totals as the home page.
 *   [nrm_stats site="port-now"] one title's lines (businesses, events, impressions), the
 *                               same fresh-or-dropped rule as the title cards. "site" is the
 *                               title's slug on the Titles screen. extra="9,200+ social
 *                               followers|another line" appends typed lines.
 */
function nrm_stats_shortcode( $atts ) {
	$a = shortcode_atts( array( 'site' => '', 'extra' => '' ), $atts, 'nrm_stats' );
	if ( '' === $a['site'] ) {
		$totals = nrm_stats_network_totals();
		if ( ! array_filter( $totals ) ) {
			return '';
		}
		$labels = array(
			'listings'    => 'Businesses listed',
			'events'      => 'Events coming up',
			'impressions' => 'Google Search impressions<br>last 28 days',
		);
		$h = '<ul class="hero__stats page-stats" aria-label="Across the network">';
		foreach ( $labels as $k => $label ) {
			if ( $totals[ $k ] ) {
				$h .= '<li><strong>' . esc_html( number_format_i18n( $totals[ $k ] ) ) . '</strong><span>' . wp_kses( $label, array( 'br' => array() ) ) . '</span></li>';
			}
		}
		return $h . '</ul>';
	}
	$title = null;
	foreach ( nrm_get_titles() as $t ) {
		if ( $a['site'] === $t['slug'] || $a['site'] === sanitize_title( $t['label'] ) ) {
			$title = $t;
			break;
		}
	}
	if ( ! $title || ! $title['live'] ) {
		return '';
	}
	$stats = get_post_meta( $title['id'], '_nrm_stats', true );
	$lines = array();
	foreach ( array( '{listings} businesses listed', '{events} events coming up', '{impressions} Google Search impressions in the last 28 days' ) as $tpl ) {
		$line = nrm_stats_fact( $tpl, $stats );
		if ( '' !== $line ) {
			$lines[] = nrm_fact_html( $line );
		}
	}
	foreach ( array_filter( array_map( 'trim', explode( '|', (string) $a['extra'] ) ) ) as $typed ) {
		$lines[] = nrm_fact_html( $typed );
	}
	if ( ! $lines ) {
		return '';
	}
	return '<ul class="card__facts live-facts">' . implode( '', array_map( static fn( $l ) => '<li>' . $l . '</li>', $lines ) ) . '</ul>';
}
add_shortcode( 'nrm_stats', 'nrm_stats_shortcode' );

/** The enquiry form on a page: [nrm_enquiry]. The type pre-selects from a ?type= link. */
add_shortcode( 'nrm_enquiry', function () {
	ob_start();
	nrm_enquiry_form();
	return ob_get_clean();
} );

/** The title-tag field is editable through the REST API too (1.7.1), for the pages workflow. */
add_action( 'init', function () {
	register_post_meta( 'page', 'nrm_title_tag', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'sanitize_callback' => 'sanitize_text_field',
		'auth_callback'     => static function () {
			return current_user_can( 'edit_pages' );
		},
	) );
} );

/**
 * Per-page title tag: a page with an "nrm_title_tag" custom field uses it as the whole
 * title (the field holds the full tag, ": Now Regional Media" included), so a page's
 * search title can differ from its H1.
 */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_page() ) {
		$tag = trim( (string) get_post_meta( get_queried_object_id(), 'nrm_title_tag', true ) );
		if ( '' !== $tag ) {
			return array( 'title' => $tag );
		}
	}
	return $parts;
}, 20 );

/** "Privacy policy : Now Regional Media" reads wrong: no space before the colon. */
add_filter( 'document_title', function ( $title ) {
	return str_replace( ' : ', ': ', $title );
} );
