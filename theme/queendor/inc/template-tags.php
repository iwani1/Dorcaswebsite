<?php
/**
 * Small rendering helpers shared by templates.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

/** Inline SVG icons (stroke, currentColor). */
function qd_icon( $name ) {
	$p = array(
		'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
		'bag'    => '<path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'menu'   => '<path d="M3 7h18M3 12h18M3 17h18"/>',
		'close'  => '<path d="M6 6l12 12M18 6 6 18"/>',
		'heart'  => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>',
		'truck'  => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.5"/><circle cx="17" cy="17.5" r="1.5"/>',
		'box'    => '<path d="M4 8h16v12H4zM3 5h18v3H3zM12 5v15"/>',
		'back'   => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
		'lock'   => '<rect x="5" y="10" width="14" height="10"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'user'   => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c1-4 4-6 7-6s6 2 7 6"/>',
	);
	if ( ! isset( $p[ $name ] ) ) {
		return '';
	}
	return '<svg class="qd-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>';
}

/** Product image with srcset, or a quiet placeholder. */
function qd_product_image( $product, $size = 'qd-card', $attr = array() ) {
	$id = $product->get_image_id();
	if ( ! $id ) {
		return '<span class="ph-empty" aria-hidden="true"></span>';
	}
	$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
	$attr = wp_parse_args( $attr, array(
		'alt'     => $alt ? $alt : $product->get_name(),
		'sizes'   => '(min-width: 900px) 30vw, 48vw',
		'loading' => 'lazy',
	) );
	return wp_get_attachment_image( $id, $size, false, $attr );
}

/** Second image for the hover swap: first gallery image if there is one. */
function qd_product_alt_image( $product ) {
	$g = $product->get_gallery_image_ids();
	if ( empty( $g ) ) {
		return '';
	}
	return wp_get_attachment_image( $g[0], 'qd-card', false, array( 'class' => 'alt', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width: 900px) 30vw, 48vw' ) );
}

/** Badge text: New (recent), Sale, Featured, or nothing. */
function qd_badge( $product ) {
	$created = $product->get_date_created();
	$days    = (int) qd_opt( 'new_days' );
	if ( $created && $days > 0 && ( time() - $created->getTimestamp() ) < $days * DAY_IN_SECONDS ) {
		return __( 'New', 'queendor' );
	}
	if ( $product->is_on_sale() ) {
		return __( 'Sale', 'queendor' );
	}
	if ( $product->is_featured() ) {
		return __( 'Featured', 'queendor' );
	}
	return '';
}

/** One product card (used in loops and on the homepage). */
function qd_product_card( $product, $eager = false ) {
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( $product );
	}
	if ( ! $product ) {
		return;
	}
	$link    = $product->get_permalink();
	$badge   = qd_badge( $product );
	$symbols = qd_product_symbols( $product );
	$label   = count( $symbols ) > 2 ? sprintf( _n( '%d symbol', '%d symbols', count( $symbols ), 'queendor' ), count( $symbols ) ) : implode( ' · ', wp_list_pluck( $symbols, 'name' ) );
	$alt     = qd_product_alt_image( $product );
	$img_att = $eager ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array();
	?>
	<article class="card<?php echo $alt ? ' has-alt' : ''; ?>" data-pid="<?php echo esc_attr( $product->get_id() ); ?>" data-img="<?php echo esc_attr( (int) $product->get_image_id() ); ?>">
		<div class="media">
			<a class="ph" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
				<?php echo qd_product_image( $product, 'qd-card', $img_att ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo $alt; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</a>
			<?php if ( $badge ) : ?><span class="badge"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
			<?php if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) : ?>
				<a class="btn quick" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-qd-add="<?php echo esc_attr( $product->get_id() ); ?>" data-name="<?php echo esc_attr( $product->get_name() ); ?>" rel="nofollow"><?php esc_html_e( 'Add to bag', 'queendor' ); ?></a>
			<?php elseif ( $product->is_in_stock() ) : ?>
				<a class="btn quick" href="<?php echo esc_url( $link ); ?>"><?php echo $product->is_type( 'variable' ) ? esc_html__( 'Choose size', 'queendor' ) : esc_html__( 'View', 'queendor' ); ?></a>
			<?php else : ?>
				<span class="btn quick is-out"><?php esc_html_e( 'Sold out', 'queendor' ); ?></span>
			<?php endif; ?>
		</div>
		<div class="card-bd">
			<?php if ( $label ) : ?><span class="sym"><?php echo esc_html( $label ); ?></span><?php endif; ?>
			<a class="nm" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
			<span class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
		</div>
	</article>
	<?php
}

/** Section heading row. */
function qd_sec_head( $title, $id, $kicker = '', $link = '', $link_text = '' ) {
	echo '<div class="sec-hd"><div>';
	if ( $kicker ) {
		echo '<p class="kicker">' . esc_html( $kicker ) . '</p>';
	}
	echo '<h2 id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h2></div>';
	if ( $link ) {
		echo '<a class="link" href="' . esc_url( $link ) . '">' . esc_html( $link_text ) . '</a>';
	}
	echo '</div>';
}

/** Trust bar from the Customizer lines. */
function qd_trust_bar() {
	$items = qd_lines( 'trust' );
	if ( ! $items ) {
		return;
	}
	echo '<div class="trust">';
	foreach ( $items as $it ) {
		echo '<div><b>' . esc_html( $it[0] ) . '</b>' . ( isset( $it[1] ) ? esc_html( $it[1] ) : '' ) . '</div>';
	}
	echo '</div>';
}

/** Category image: its own thumbnail, else the first product's image. */
function qd_term_image_id( $term ) {
	$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $id ) {
		return $id;
	}
	$p = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'category' => array( $term->slug ), 'orderby' => 'menu_order', 'order' => 'ASC', 'return' => 'ids' ) );
	return $p ? (int) get_post_thumbnail_id( $p[0] ) : 0;
}

/** Shop categories worth showing: top level, not empty, not Uncategorized. */
function qd_shop_categories() {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$skip = (int) get_option( 'default_product_cat' );
	return array_values( array_filter( $terms, function ( $t ) use ( $skip ) {
		return $t->term_id !== $skip;
	} ) );
}

/** "Queen Dor's" / "Fashion House" split of the site name for the wordmark. */
function qd_brand_name() {
	$n = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	return preg_match( '/^(.*?)\s+(Fashion House)$/i', $n, $m ) ? $m[1] : $n;
}
function qd_brand_sub() {
	$n = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	return preg_match( '/\s+(Fashion House)$/i', $n, $m ) ? $m[1] : '';
}

/** Menu as a two-level tree: [ title, url, current, children[] ]. */
function qd_menu_tree( $location ) {
	$locs = get_nav_menu_locations();
	if ( empty( $locs[ $location ] ) ) {
		// Sensible fallback before a menu is assigned: Shop panel with categories.
		if ( ! class_exists( 'WooCommerce' ) ) {
			return array();
		}
		$children = array();
		foreach ( qd_shop_categories() as $t ) {
			$children[] = array( 'title' => $t->name, 'url' => get_term_link( $t ), 'current' => false, 'children' => array() );
		}
		return array( array( 'title' => __( 'Shop', 'queendor' ), 'url' => wc_get_page_permalink( 'shop' ), 'current' => false, 'children' => $children ) );
	}
	$items = wp_get_nav_menu_items( $locs[ $location ] );
	if ( ! $items ) {
		return array();
	}
	_wp_menu_item_classes_by_context( $items );
	$tree = array();
	$map  = array();
	foreach ( $items as $it ) {
		$node = array( 'title' => $it->title, 'url' => $it->url, 'current' => (bool) $it->current, 'children' => array() );
		if ( ! $it->menu_item_parent ) {
			$tree[]           = $node;
			$map[ $it->ID ] = count( $tree ) - 1;
		} elseif ( isset( $map[ $it->menu_item_parent ] ) ) {
			$tree[ $map[ $it->menu_item_parent ] ]['children'][] = $node;
		}
	}
	return $tree;
}

/**
 * A random product photo from a category that is not already on the page.
 * A category's own thumbnail (Products › Categories) always wins.
 * Falls back to any photo from the category if every one is already used.
 */
function qd_random_term_image( $term, &$used ) {
	$own = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $own ) {
		$used['images'][] = $own;
		return $own;
	}
	$ids = wc_get_products( array( 'limit' => 30, 'status' => 'publish', 'category' => array( $term->slug ), 'orderby' => 'rand', 'return' => 'ids', 'visibility' => 'catalog' ) );
	$fallback = 0;
	foreach ( $ids as $pid ) {
		$img = (int) get_post_thumbnail_id( $pid );
		if ( ! $img ) {
			continue;
		}
		if ( ! $fallback ) {
			$fallback = $img;
		}
		if ( ! in_array( $img, $used['images'], true ) ) {
			$used['images'][] = $img;
			return $img;
		}
	}
	// Every photo in this category is already on the page: borrow an unused one from any piece.
	foreach ( wc_get_products( array( 'limit' => 60, 'status' => 'publish', 'orderby' => 'rand', 'return' => 'ids', 'visibility' => 'catalog' ) ) as $pid ) {
		$img = (int) get_post_thumbnail_id( $pid );
		if ( $img && ! in_array( $img, $used['images'], true ) ) {
			$used['images'][] = $img;
			return $img;
		}
	}
	return $fallback;
}

/** Compact image record for the homepage shuffle: id, src, srcset. */
function qd_img_record( $id, $size = 'qd-card' ) {
	$id = (int) $id;
	if ( ! $id ) {
		return null;
	}
	$src = wp_get_attachment_image_url( $id, $size );
	if ( ! $src ) {
		return null;
	}
	return array( 'i' => $id, 's' => $src, 'ss' => (string) wp_get_attachment_image_srcset( $id, $size ) );
}

/** Image records for a category's products (random order), for the homepage shuffle. */
function qd_term_image_pool( $term, $limit = 12 ) {
	$own = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $own ) {
		return array(); // a chosen category image is never shuffled
	}
	$out = array();
	foreach ( wc_get_products( array( 'limit' => $limit, 'status' => 'publish', 'category' => array( $term->slug ), 'orderby' => 'rand', 'visibility' => 'catalog' ) ) as $p ) {
		foreach ( qd_product_photo_ids( $p ) as $id ) {
			$r = qd_img_record( $id );
			if ( $r ) {
				$out[] = $r;
			}
		}
	}
	return $out;
}

/** Every photo of a product: main image first, then its gallery. */
function qd_product_photo_ids( $product ) {
	return array_values( array_unique( array_filter( array_map( 'intval', array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ) ) );
}
