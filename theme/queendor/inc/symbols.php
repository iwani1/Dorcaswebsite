<?php
/**
 * Adinkra symbols: meanings, helpers and the [queendor_symbol_index] shortcode.
 * A term's own description (Products › Attributes › Symbol) overrides the defaults below.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

/** Meanings as written on the live site. Keyed by term slug. */
function qd_symbol_defaults() {
	return array(
		'sankofa'     => array( 'Go back and fetch it', "Carry where you come from into where you're going." ),
		'gye-nyame'   => array( 'Except for God', "Wear the reminder that nothing happens outside God's knowledge." ),
		'akoma'       => array( 'The heart', 'For the days that ask for patience.' ),
		'duafe'       => array( 'The wooden comb', 'A symbol of beauty that is looked after, not just worn.' ),
		'dwennimmen'  => array( "The ram's horns", "Strength that doesn't need to announce itself." ),
		'adinkrahene' => array( 'Chief of all Adinkra symbols', 'The symbol all other symbols answer to.' ),
		'bese-saka'   => array( 'The sack of cola nuts', 'Abundance shared is abundance kept.' ),
		'nkyinkyim'   => array( 'The twisting', 'For the ones who change shape and keep going.' ),
	);
}

/** Extra words that search should match for each symbol. */
function qd_symbol_keywords() {
	return array(
		'sankofa'     => 'heritage return memory roots family graduation',
		'gye-nyame'   => 'faith god reassurance protection',
		'akoma'       => 'love patience heart endurance tolerance',
		'duafe'       => 'beauty care',
		'dwennimmen'  => 'strength humility unisex',
		'adinkrahene' => 'leadership greatness standard',
		'bese-saka'   => 'abundance togetherness wealth',
		'nkyinkyim'   => 'resilience change journey',
	);
}

/**
 * Meaning for a symbol term: [ short meaning, longer line ].
 * Term description format: first line = short meaning, rest = longer line.
 */
function qd_symbol_meaning( $term ) {
	$desc = trim( wp_strip_all_tags( (string) $term->description ) );
	if ( '' !== $desc ) {
		$parts = preg_split( '/\r?\n/', $desc, 2 );
		return array( trim( $parts[0] ), isset( $parts[1] ) ? trim( $parts[1] ) : '' );
	}
	$d = qd_symbol_defaults();
	return isset( $d[ $term->slug ] ) ? $d[ $term->slug ] : array( '', '' );
}

/** Symbol terms attached to a product. */
function qd_product_symbols( $product ) {
	if ( ! taxonomy_exists( 'pa_symbol' ) ) {
		return array();
	}
	$terms = wc_get_product_terms( $product->get_id(), 'pa_symbol', array( 'fields' => 'all' ) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/** All symbols that have products, sorted by name. */
function qd_all_symbols() {
	if ( ! taxonomy_exists( 'pa_symbol' ) ) {
		return array();
	}
	$t = get_terms( array( 'taxonomy' => 'pa_symbol', 'hide_empty' => true, 'orderby' => 'name' ) );
	return is_wp_error( $t ) ? array() : $t;
}

/** Shop URL filtered to one symbol (works whether or not the attribute has archives). */
function qd_symbol_url( $term ) {
	$link = get_term_link( $term );
	if ( ! is_wp_error( $link ) && get_option( 'permalink_structure' ) ) {
		return $link;
	}
	return add_query_arg( 'filter_symbol', $term->slug, wc_get_page_permalink( 'shop' ) );
}

/** [queendor_symbol_index]: the Symbols page list. Only registered if nothing else provides it. */
add_action( 'init', function () {
	if ( shortcode_exists( 'queendor_symbol_index' ) ) {
		return;
	}
	add_shortcode( 'queendor_symbol_index', function () {
		$terms = qd_all_symbols();
		if ( ! $terms ) {
			return '';
		}
		ob_start();
		echo '<div class="meanings meanings-index">';
		foreach ( $terms as $t ) {
			list( $means, $line ) = qd_symbol_meaning( $t );
			printf(
				'<a href="%1$s"><b>%2$s</b><span>%3$s%4$s</span><span class="n">%5$s</span></a>',
				esc_url( qd_symbol_url( $t ) ),
				esc_html( $t->name ),
				esc_html( $means ),
				$line ? '<em>' . esc_html( $line ) . '</em>' : '',
				esc_html( sprintf( _n( '%d piece', '%d pieces', $t->count, 'queendor' ), $t->count ) )
			);
		}
		echo '</div>';
		return ob_get_clean();
	} );
}, 20 );
