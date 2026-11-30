<?php
/**
 * Predictive search endpoint: GET /wp-json/queendor/v1/search?q=patience
 * Matches product names, categories, symbols and what the symbols mean.
 * Public, read-only, returns published products only.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	register_rest_route( 'queendor/v1', '/search', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'q' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
		),
		'callback'            => 'qd_rest_search',
	) );
} );

/** Cached search index of every published product (cleared when products change). */
function qd_search_index() {
	$idx = get_transient( 'qd_search_index' );
	if ( is_array( $idx ) ) {
		return $idx;
	}
	$idx      = array();
	$keywords = qd_symbol_keywords();
	$products = wc_get_products( array( 'status' => 'publish', 'limit' => 500, 'visibility' => 'search' ) );
	foreach ( $products as $p ) {
		$syms = qd_product_symbols( $p );
		$sym_text = '';
		foreach ( $syms as $t ) {
			$m = qd_symbol_meaning( $t );
			$sym_text .= ' ' . $t->name . ' ' . $m[0] . ' ' . ( isset( $keywords[ $t->slug ] ) ? $keywords[ $t->slug ] : '' );
		}
		$cats = wp_get_post_terms( $p->get_id(), 'product_cat', array( 'fields' => 'names' ) );
		$tags = wp_get_post_terms( $p->get_id(), 'product_tag', array( 'fields' => 'names' ) );
		$img  = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' ) : '';
		$idx[] = array(
			'id'     => $p->get_id(),
			'name'   => $p->get_name(),
			'url'    => $p->get_permalink(),
			'price'  => html_entity_decode( wp_strip_all_tags( $p->get_price_html() ) ),
			'img'    => $img ? $img : '',
			'sub'    => trim( implode( ', ', array_slice( wp_list_pluck( $syms, 'name' ), 0, 2 ) ) . ( $cats ? ' · ' . $cats[0] : '' ), ' ·' ),
			'hay_n'  => strtolower( $p->get_name() ),
			'hay_s'  => strtolower( $sym_text ),
			'hay_o'  => strtolower( implode( ' ', array_merge( (array) $cats, (array) $tags ) ) . ' ' . $p->get_short_description() ),
		);
	}
	set_transient( 'qd_search_index', $idx, DAY_IN_SECONDS );
	return $idx;
}

function qd_rest_search( WP_REST_Request $req ) {
	$q = strtolower( trim( (string) $req->get_param( 'q' ) ) );
	if ( strlen( $q ) < 2 ) {
		return rest_ensure_response( array() );
	}
	$out = array();
	foreach ( qd_search_index() as $row ) {
		$score = 0;
		if ( false !== strpos( $row['hay_n'], $q ) ) {
			$score += 3;
		}
		if ( false !== strpos( $row['hay_s'], $q ) ) {
			$score += 2;
		}
		if ( false !== strpos( $row['hay_o'], $q ) ) {
			$score += 1;
		}
		if ( $score ) {
			$out[] = array( 'score' => $score ) + array_intersect_key( $row, array_flip( array( 'id', 'name', 'url', 'price', 'img', 'sub' ) ) );
		}
	}
	usort( $out, function ( $a, $b ) {
		return $b['score'] - $a['score'];
	} );
	$res = rest_ensure_response( array_slice( $out, 0, 6 ) );
	$res->header( 'Cache-Control', 'public, max-age=300' );
	return $res;
}

/** Rebuild the index when products or symbols change. */
function qd_flush_search_index() {
	delete_transient( 'qd_search_index' );
}
add_action( 'save_post_product', 'qd_flush_search_index' );
add_action( 'woocommerce_update_product', 'qd_flush_search_index' );
add_action( 'edited_pa_symbol', 'qd_flush_search_index' );
add_action( 'deleted_post', 'qd_flush_search_index' );
