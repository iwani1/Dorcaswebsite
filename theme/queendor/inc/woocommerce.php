<?php
/**
 * WooCommerce integration: layout hooks, product page, filters, variation radios.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Styles: the theme styles WooCommerce itself; block styles (cart/checkout) stay.
 * ---------------------------------------------------------------------- */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/* -------------------------------------------------------------------------
 * Page wrappers and breadcrumbs.
 * ---------------------------------------------------------------------- */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

add_action( 'woocommerce_before_main_content', function () {
	echo '<div class="wrap qd-woo">';
}, 10 );
add_action( 'woocommerce_after_main_content', function () {
	echo '</div>';
}, 10 );

add_filter( 'woocommerce_breadcrumb_defaults', function ( $d ) {
	return array_merge( $d, array(
		'delimiter'   => '',
		'wrap_before' => '<nav class="crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'queendor' ) . '"><ol>',
		'wrap_after'  => '</ol></nav>',
		'before'      => '<li>',
		'after'       => '</li>',
		'home'        => _x( 'Home', 'breadcrumb', 'queendor' ),
	) );
} );

/* -------------------------------------------------------------------------
 * Wording.
 * ---------------------------------------------------------------------- */
add_filter( 'woocommerce_product_single_add_to_cart_text', function () {
	return __( 'Add to bag', 'queendor' );
} );
add_filter( 'woocommerce_product_add_to_cart_text', function ( $text, $product ) {
	return $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ? __( 'Add to bag', 'queendor' ) : $text;
}, 10, 2 );
add_filter( 'woocommerce_catalog_orderby', function ( $o ) {
	return array(
		'menu_order' => __( 'Featured', 'queendor' ),
		'date'       => __( 'Newest', 'queendor' ),
		'price'      => __( 'Price, low to high', 'queendor' ),
		'price-desc' => __( 'Price, high to low', 'queendor' ),
		'popularity' => __( 'Most popular', 'queendor' ),
	);
} );

/* -------------------------------------------------------------------------
 * Loop settings.
 * ---------------------------------------------------------------------- */
add_filter( 'loop_shop_per_page', function () {
	return 12;
} );
add_filter( 'woocommerce_output_related_products_args', function ( $a ) {
	$a['posts_per_page'] = 3;
	$a['columns']        = 3;
	return $a;
} );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

/* -------------------------------------------------------------------------
 * Filters: friendly form fields mapped to WooCommerce's own query args.
 *   qd_symbol[] -> filter_symbol=a,b (layered nav, OR)
 *   qd_price    -> min_price / max_price
 * Runs before WooCommerce reads the request.
 * ---------------------------------------------------------------------- */
function qd_price_bands() {
	return array(
		'u150'    => array( __( 'Under ₵150', 'queendor' ), '', '149.99' ),
		'150-300' => array( __( '₵150 – ₵300', 'queendor' ), '150', '300' ),
		'o300'    => array( __( 'Over ₵300', 'queendor' ), '300.01', '' ),
	);
}
add_action( 'parse_request', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only catalogue filters.
	if ( isset( $_GET['qd_symbol'] ) ) {
		$syms = array_filter( array_map( 'sanitize_title', (array) wp_unslash( $_GET['qd_symbol'] ) ) );
		if ( $syms ) {
			$_GET['filter_symbol']     = implode( ',', $syms );
			$_GET['query_type_symbol'] = 'or';
		}
	}
	if ( ! empty( $_GET['qd_price'] ) ) {
		$bands = qd_price_bands();
		$k     = sanitize_key( wp_unslash( $_GET['qd_price'] ) );
		if ( isset( $bands[ $k ] ) ) {
			if ( '' !== $bands[ $k ][1] ) {
				$_GET['min_price'] = $bands[ $k ][1];
			}
			if ( '' !== $bands[ $k ][2] ) {
				$_GET['max_price'] = $bands[ $k ][2];
			}
		}
	}
	// phpcs:enable
}, 0 );

/** Current filter state, for the form and the chips. */
function qd_filter_state() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$syms = array();
	if ( ! empty( $_GET['filter_symbol'] ) ) {
		$syms = array_filter( array_map( 'sanitize_title', explode( ',', wp_unslash( $_GET['filter_symbol'] ) ) ) );
	}
	return array(
		'symbol'  => $syms,
		'price'   => isset( $_GET['qd_price'] ) ? sanitize_key( wp_unslash( $_GET['qd_price'] ) ) : '',
		'tag'     => isset( $_GET['product_tag'] ) ? sanitize_title( wp_unslash( $_GET['product_tag'] ) ) : '',
		'orderby' => isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '',
	);
	// phpcs:enable
}

/** Base URL of the current archive without filters or paging. */
function qd_archive_base_url() {
	if ( is_product_taxonomy() ) {
		$t = get_queried_object();
		$l = get_term_link( $t );
		return is_wp_error( $l ) ? wc_get_page_permalink( 'shop' ) : $l;
	}
	return wc_get_page_permalink( 'shop' );
}

/** The filter form (sidebar on desktop, drawer on phones). */
function qd_filter_form( $id ) {
	$s       = qd_filter_state();
	$symbols = is_tax( 'pa_symbol' ) ? array() : qd_all_symbols();
	$tags    = get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => true, 'number' => 8, 'orderby' => 'count', 'order' => 'DESC' ) );
	?>
	<form class="filters" id="<?php echo esc_attr( $id ); ?>" action="<?php echo esc_url( qd_archive_base_url() ); ?>" method="get" data-qd-filters aria-label="<?php esc_attr_e( 'Filters', 'queendor' ); ?>">
		<?php if ( $symbols ) : ?>
		<fieldset><legend><?php esc_html_e( 'Symbol', 'queendor' ); ?></legend>
			<?php foreach ( $symbols as $t ) : ?>
				<label class="check"><input type="checkbox" name="qd_symbol[]" value="<?php echo esc_attr( $t->slug ); ?>" <?php checked( in_array( $t->slug, $s['symbol'], true ) ); ?>> <?php echo esc_html( $t->name ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<?php endif; ?>
		<fieldset><legend><?php esc_html_e( 'Price', 'queendor' ); ?></legend>
			<label class="check"><input type="radio" name="qd_price" value="" <?php checked( '', $s['price'] ); ?>> <?php esc_html_e( 'Any price', 'queendor' ); ?></label>
			<?php foreach ( qd_price_bands() as $k => $b ) : ?>
				<label class="check"><input type="radio" name="qd_price" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $s['price'] ); ?>> <?php echo esc_html( $b[0] ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<?php if ( $tags && ! is_wp_error( $tags ) && ! is_product_tag() ) : ?>
		<fieldset><legend><?php esc_html_e( 'Occasion', 'queendor' ); ?></legend>
			<label class="check"><input type="radio" name="product_tag" value="" <?php checked( '', $s['tag'] ); ?>> <?php esc_html_e( 'Any', 'queendor' ); ?></label>
			<?php foreach ( $tags as $t ) : ?>
				<label class="check"><input type="radio" name="product_tag" value="<?php echo esc_attr( $t->slug ); ?>" <?php checked( $t->slug, $s['tag'] ); ?>> <?php echo esc_html( $t->name ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<?php endif; ?>
		<?php if ( $s['orderby'] ) : ?><input type="hidden" name="orderby" value="<?php echo esc_attr( $s['orderby'] ); ?>"><?php endif; ?>
		<noscript><button class="btn" type="submit"><?php esc_html_e( 'Apply', 'queendor' ); ?></button></noscript>
	</form>
	<?php
}

/** Active filter chips with remove links. */
function qd_filter_chips() {
	$s     = qd_filter_state();
	$base  = remove_query_arg( array( 'paged', 'product-page' ) );
	$chips = array();
	foreach ( $s['symbol'] as $slug ) {
		$t    = get_term_by( 'slug', $slug, 'pa_symbol' );
		$rest = array_values( array_diff( $s['symbol'], array( $slug ) ) );
		$url  = remove_query_arg( array( 'qd_symbol', 'filter_symbol', 'query_type_symbol' ), $base );
		if ( $rest ) {
			$url = add_query_arg( array( 'filter_symbol' => implode( ',', $rest ), 'query_type_symbol' => 'or' ), $url );
		}
		$chips[] = array( $t ? $t->name : $slug, $url );
	}
	if ( $s['price'] && isset( qd_price_bands()[ $s['price'] ] ) ) {
		$chips[] = array( qd_price_bands()[ $s['price'] ][0], remove_query_arg( array( 'qd_price', 'min_price', 'max_price' ), $base ) );
	}
	if ( $s['tag'] ) {
		$t       = get_term_by( 'slug', $s['tag'], 'product_tag' );
		$chips[] = array( $t ? $t->name : $s['tag'], remove_query_arg( 'product_tag', $base ) );
	}
	if ( ! $chips ) {
		return;
	}
	foreach ( $chips as $c ) {
		printf( '<a class="chip" href="%1$s" aria-label="%2$s">%3$s <span aria-hidden="true">×</span></a>', esc_url( $c[1] ), esc_attr( sprintf( __( 'Remove filter %s', 'queendor' ), $c[0] ) ), esc_html( $c[0] ) );
	}
	printf( '<a class="chip" href="%s">%s</a>', esc_url( qd_archive_base_url() ), esc_html__( 'Clear all', 'queendor' ) );
}

/* -------------------------------------------------------------------------
 * Single product layout (WooCommerce's own template, re-hooked).
 * ---------------------------------------------------------------------- */
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
add_action( 'woocommerce_before_single_product_summary', 'qd_single_gallery', 20 );

remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
add_action( 'woocommerce_single_product_summary', 'qd_single_title', 5 );
add_action( 'woocommerce_single_product_summary', 'qd_single_stock', 15 );
add_action( 'woocommerce_single_product_summary', 'qd_single_assurance', 35 );
add_action( 'woocommerce_single_product_summary', 'qd_single_details', 45 );
add_action( 'woocommerce_single_product_summary', 'qd_single_pair', 55 );

remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
add_action( 'woocommerce_after_single_product_summary', 'qd_single_reviews', 12 );

/** Gallery: main image with hover zoom, thumbnails when the product has more photos. */
function qd_single_gallery() {
	global $product;
	$ids = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
	echo '<div class="gallery' . ( count( $ids ) > 1 ? ' has-thumbs' : '' ) . '" data-qd-gallery>';
	if ( count( $ids ) > 1 ) {
		echo '<div class="thumbs" role="group" aria-label="' . esc_attr__( 'Product photos', 'queendor' ) . '">';
		foreach ( $ids as $i => $id ) {
			$full = wp_get_attachment_image_url( $id, 'qd-hero' );
			printf(
				'<button type="button" data-full="%1$s" data-srcset="%2$s" aria-current="%3$s" aria-label="%4$s">%5$s</button>',
				esc_url( $full ),
				esc_attr( (string) wp_get_attachment_image_srcset( $id, 'qd-hero' ) ),
				0 === $i ? 'true' : 'false',
				esc_attr( sprintf( __( 'Photo %d', 'queendor' ), $i + 1 ) ),
				wp_get_attachment_image( $id, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) )
			);
		}
		echo '</div>';
	}
	if ( $ids ) {
		$main = reset( $ids );
		echo '<a class="zoom" data-qd-zoom href="' . esc_url( wp_get_attachment_image_url( $main, 'full' ) ) . '">';
		$alt = get_post_meta( $main, '_wp_attachment_image_alt', true );
		echo wp_get_attachment_image( $main, 'qd-hero', false, array( 'alt' => $alt ? $alt : $product->get_name(), 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 900px) 50vw, 100vw' ) ); // phpcs:ignore
		echo '</a>';
	} else {
		echo '<div class="zoom">' . wc_placeholder_img( 'qd-hero' ) . '</div>'; // phpcs:ignore
	}
	echo '</div>';
}

function qd_single_title() {
	global $product;
	the_title( '<h1 class="product_title">', '</h1>' );
	$syms = qd_product_symbols( $product );
	if ( count( $syms ) > 2 ) {
		/* translators: %d: number of symbols */
		echo '<p class="meaning">' . esc_html( sprintf( __( '%d symbols, %d meanings', 'queendor' ), count( $syms ), count( $syms ) ) ) . '</p>';
	} elseif ( $syms ) {
		$m = qd_symbol_meaning( $syms[0] );
		if ( $m[0] ) {
			echo '<p class="meaning">' . esc_html( $syms[0]->name . ': ' . $m[0] ) . '</p>';
		}
	}
}

/** Stock line for products that don't manage stock (WooCommerce prints nothing for them). */
function qd_single_stock() {
	global $product;
	if ( $product->managing_stock() || $product->is_type( 'variable' ) ) {
		return;
	}
	if ( $product->is_in_stock() ) {
		echo '<p class="stock in-stock">' . esc_html__( 'In stock · ships from Accra', 'queendor' ) . '</p>';
	}
}

function qd_single_assurance() {
	global $product;
	$returns = has_term( 'earrings', 'product_cat', $product->get_id() ) ? qd_opt( 'pdp_returns_ear' ) : qd_opt( 'pdp_returns' );
	$rows    = array(
		array( 'truck', qd_opt( 'pdp_delivery' ) ),
		array( 'box', qd_opt( 'pdp_packaging' ) ),
		array( 'back', $returns ),
		array( 'lock', qd_opt( 'pdp_payment' ) ),
	);
	echo '<div class="assure">';
	foreach ( $rows as $r ) {
		if ( $r[1] ) {
			echo '<div>' . qd_icon( $r[0] ) . '<span>' . esc_html( $r[1] ) . '</span></div>'; // phpcs:ignore
		}
	}
	echo '</div>';
}

/** Meaning, description, details and care as accordions. */
function qd_single_details() {
	global $product;
	$syms = qd_product_symbols( $product );
	echo '<div class="details">';
	if ( $syms ) {
		echo '<details open><summary>' . esc_html__( 'The meaning', 'queendor' ) . '</summary><div>';
		foreach ( $syms as $t ) {
			$m = qd_symbol_meaning( $t );
			echo '<p><b>' . esc_html( $t->name ) . '</b>' . ( $m[0] ? ', ' . esc_html( lcfirst( $m[0] ) ) . '. ' : '. ' ) . esc_html( $m[1] ) . '</p>';
		}
		echo '</div></details>';
	}
	$desc = $product->get_description();
	if ( $desc ) {
		echo '<details' . ( $syms ? '' : ' open' ) . '><summary>' . esc_html__( 'Description', 'queendor' ) . '</summary><div>' . wp_kses_post( wpautop( do_shortcode( $desc ) ) ) . '</div></details>';
	}
	ob_start();
	wc_display_product_attributes( $product );
	$attrs = ob_get_clean();
	if ( trim( wp_strip_all_tags( $attrs ) ) ) {
		echo '<details><summary>' . esc_html__( 'Details', 'queendor' ) . '</summary><div>' . $attrs . '</div></details>'; // phpcs:ignore
	}
	if ( qd_opt( 'pdp_care' ) ) {
		echo '<details><summary>' . esc_html__( 'Care', 'queendor' ) . '</summary><div><p>' . esc_html( qd_opt( 'pdp_care' ) ) . '</p></div></details>';
	}
	echo '</div>';
}

/** "Pairs well with": first upsell or cross-sell, else a piece sharing a symbol. */
function qd_single_pair() {
	global $product;
	$ids = array_merge( $product->get_upsell_ids(), $product->get_cross_sell_ids() );
	$pair = null;
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( $p && $p->is_visible() && $p->is_in_stock() ) {
			$pair = $p;
			break;
		}
	}
	if ( ! $pair ) {
		$syms = wp_list_pluck( qd_product_symbols( $product ), 'slug' );
		if ( $syms ) {
			$found = wc_get_products( array(
				'limit'   => 1,
				'status'  => 'publish',
				'exclude' => array( $product->get_id() ),
				'orderby' => 'rand',
				'tax_query' => array( array( 'taxonomy' => 'pa_symbol', 'field' => 'slug', 'terms' => $syms ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			) );
			$pair = $found ? $found[0] : null;
		}
	}
	if ( ! $pair ) {
		return;
	}
	?>
	<div class="pair">
		<?php echo qd_product_image( $pair, 'thumbnail', array( 'sizes' => '90px', 'alt' => '' ) ); // phpcs:ignore ?>
		<div><span class="hint"><?php esc_html_e( 'Pairs well with', 'queendor' ); ?></span><br><a href="<?php echo esc_url( $pair->get_permalink() ); ?>"><?php echo esc_html( $pair->get_name() ); ?></a><br><?php echo wp_kses_post( $pair->get_price_html() ); ?></div>
		<?php if ( $pair->is_type( 'simple' ) && $pair->is_purchasable() ) : ?>
			<a class="btn ghost sm" href="<?php echo esc_url( $pair->add_to_cart_url() ); ?>" data-qd-add="<?php echo esc_attr( $pair->get_id() ); ?>" data-name="<?php echo esc_attr( $pair->get_name() ); ?>" rel="nofollow"><?php esc_html_e( 'Add', 'queendor' ); ?></a>
		<?php else : ?>
			<a class="btn ghost sm" href="<?php echo esc_url( $pair->get_permalink() ); ?>"><?php esc_html_e( 'View', 'queendor' ); ?></a>
		<?php endif; ?>
	</div>
	<?php
}

/** Reviews: WooCommerce's own list and form, with an honest empty state. */
function qd_single_reviews() {
	if ( ! comments_open() && ! get_comments_number() ) {
		return;
	}
	echo '<section class="sec reviews" aria-labelledby="reviews-h"><div class="sec-hd"><h2 id="reviews-h">' . esc_html__( 'Reviews', 'queendor' ) . '</h2></div>';
	comments_template();
	echo '</section>';
}

/* -------------------------------------------------------------------------
 * Ring sizes (and any variation attribute): radio buttons that drive
 * WooCommerce's own <select>, so its variation script keeps working.
 * Skipped when a swatches plugin is doing the same job.
 * ---------------------------------------------------------------------- */
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', function ( $html, $args ) {
	if ( class_exists( 'Woo_Variation_Swatches' ) || empty( $args['options'] ) ) {
		return $html;
	}
	$product = $args['product'];
	$name    = $args['name'] ? $args['name'] : 'attribute_' . sanitize_title( $args['attribute'] );
	$options = $args['options'];
	if ( $product && taxonomy_exists( $args['attribute'] ) ) {
		$terms   = wc_get_product_terms( $product->get_id(), $args['attribute'], array( 'fields' => 'all' ) );
		$options = array();
		foreach ( $terms as $t ) {
			$options[ $t->slug ] = $t->name;
		}
	} else {
		$options = array_combine( $options, $options );
	}
	$label  = wc_attribute_label( $args['attribute'], $product );
	$is_ring = false !== stripos( $label, 'size' );
	$out    = '<fieldset class="sizes" data-qd-radios="' . esc_attr( $name ) . '"><legend>' . esc_html( $label );
	if ( $is_ring ) {
		$out .= ' <button type="button" class="size-guide-link" data-qd-open="size-guide">' . esc_html__( 'Size guide', 'queendor' ) . '</button>';
	}
	$out .= '</legend><div class="size-opts">';
	foreach ( $options as $value => $text ) {
		$out .= '<label class="size"><input type="radio" name="qd_' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( $args['selected'], $value, false ) . '><span>' . esc_html( $text ) . '</span></label>';
	}
	$out .= '</div>';
	if ( $is_ring ) {
		$out .= '<p class="hint">' . esc_html__( 'Between sizes? Size up. Other sizes made to order.', 'queendor' ) . '</p>';
	}
	$out .= '<p class="err" data-qd-size-err role="alert" hidden></p></fieldset>';
	return '<div class="qd-select-hidden">' . $html . '</div>' . $out;
}, 10, 2 );

/** Variations table: drop the label column (the fieldset carries the label) and the reset link text. */
add_filter( 'woocommerce_reset_variations_link', function () {
	return '<a class="reset_variations" href="#" aria-label="' . esc_attr__( 'Clear options', 'queendor' ) . '">' . esc_html__( 'Clear', 'queendor' ) . '</a>';
} );

/** Does this product use a ring-size attribute? Used to print the size guide. */
function qd_product_has_sizes( $product ) {
	if ( ! $product || ! $product->is_type( 'variable' ) ) {
		return false;
	}
	foreach ( $product->get_variation_attributes() as $name => $opts ) {
		if ( false !== stripos( wc_attribute_label( $name, $product ), 'size' ) ) {
			return true;
		}
	}
	return false;
}

/* -------------------------------------------------------------------------
 * Small fixes.
 * ---------------------------------------------------------------------- */
/** Hide empty demo categories from category widgets/lists. */
add_filter( 'woocommerce_product_subcategories_hide_empty', '__return_true' );

/** No sidebar widgets on shop pages. */
add_filter( 'woocommerce_show_page_title', '__return_false' );

add_filter( 'woocommerce_product_related_products_heading', function () {
	return __( 'You may also like', 'queendor' );
} );
add_filter( 'woocommerce_product_upsells_products_heading', function () {
	return __( 'Pairs well with', 'queendor' );
} );

/** Symbol archives: "Home / Symbols / Sankofa" instead of WooCommerce's "Product Symbol". */
add_filter( 'woocommerce_get_breadcrumb', function ( $crumbs ) {
	if ( ! is_tax( 'pa_symbol' ) ) {
		return $crumbs;
	}
	$page = get_page_by_path( 'symbols' );
	foreach ( $crumbs as $i => $c ) {
		if ( isset( $c[0] ) && false !== stripos( $c[0], 'symbol' ) && $i < count( $crumbs ) - 1 ) {
			$crumbs[ $i ] = array( __( 'Symbols', 'queendor' ), $page ? get_permalink( $page ) : '' );
		}
	}
	return $crumbs;
} );

/* -------------------------------------------------------------------------
 * When a swatches plugin draws the options: keep the label visible, and add
 * the size guide, the sizing hint and an inline "choose a size" message.
 * ---------------------------------------------------------------------- */
add_filter( 'body_class', function ( $c ) {
	if ( class_exists( 'Woo_Variation_Swatches' ) ) {
		$c[] = 'qd-swatches';
	}
	return $c;
} );
add_action( 'woocommerce_after_variations_table', function () {
	global $product;
	echo '<div class="qd-var-help">';
	if ( class_exists( 'Woo_Variation_Swatches' ) && qd_product_has_sizes( $product ) ) {
		echo '<p class="hint">' . esc_html__( 'Between sizes? Size up. Other sizes made to order.', 'queendor' ) . ' <button type="button" class="size-guide-link" data-qd-open="size-guide">' . esc_html__( 'Size guide', 'queendor' ) . '</button></p>';
	}
	echo '<p class="err" data-qd-variation-err role="alert" hidden></p></div>';
} );
