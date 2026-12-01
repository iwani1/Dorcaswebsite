<?php
/**
 * Theme supports, menus, assets.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'queendor', QD_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 320, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 600,
		'single_image_width'    => 1000,
		'product_grid'          => array( 'default_columns' => 3, 'default_rows' => 4, 'min_columns' => 2, 'max_columns' => 4 ),
	) );
	add_theme_support( 'editor-styles' );

	register_nav_menus( array(
		'primary'     => __( 'Main menu (items with children become the Shop panel)', 'queendor' ),
		'footer-shop' => __( 'Footer: Shop', 'queendor' ),
		'footer-help' => __( 'Footer: Help', 'queendor' ),
	) );

	add_image_size( 'qd-card', 600, 750, true );
	add_image_size( 'qd-hero', 1400, 0, false );
} );

/** Fonts: self-hosted, latin + the cedi sign; preloaded so there is no late swap. */
function qd_font_face_css() {
	$u = QD_URI . '/assets/fonts/';
	return "@font-face{font-family:'Cormorant Garamond';font-style:normal;font-weight:300 700;font-display:swap;src:url({$u}cormorant-garamond.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}"
		. "@font-face{font-family:'Cormorant Garamond';font-style:italic;font-weight:300 700;font-display:swap;src:url({$u}cormorant-garamond-italic.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+2000-206F,U+20AC,U+2122,U+FEFF}"
		. "@font-face{font-family:'Jost';font-style:normal;font-weight:300 600;font-display:swap;src:url({$u}jost.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}"
		. "@font-face{font-family:'Jost';font-style:normal;font-weight:300 600;font-display:swap;src:url({$u}jost-latin-ext.woff2) format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}";
}

add_action( 'wp_head', function () {
	$u = QD_URI . '/assets/fonts/';
	echo '<link rel="preload" href="' . esc_url( $u . 'jost.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<link rel="preload" href="' . esc_url( $u . 'cormorant-garamond.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1 );

add_action( 'wp_enqueue_scripts', function () {
	$css_ver = QD_VERSION . '.' . filemtime( QD_DIR . '/assets/css/theme.css' );
	$js_ver  = QD_VERSION . '.' . filemtime( QD_DIR . '/assets/js/theme.js' );
	wp_enqueue_style( 'queendor', QD_URI . '/assets/css/theme.css', array(), $css_ver );
	wp_add_inline_style( 'queendor', qd_font_face_css() );

	wp_enqueue_script( 'queendor', QD_URI . '/assets/js/theme.js', array(), $js_ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
	$data = array(
		'rest'     => esc_url_raw( rest_url() ),
		'search'   => esc_url_raw( rest_url( 'queendor/v1/search' ) ),
		'home'     => esc_url_raw( home_url( '/' ) ),
		'currency' => array( 'symbol' => '₵', 'decimals' => 2 ),
		'i18n'     => array(
			'added'      => __( 'added to your bag', 'queendor' ),
			'removed'    => __( 'removed from your bag', 'queendor' ),
			'empty'      => __( 'Your bag is empty.', 'queendor' ),
			'chooseSize' => __( 'Choose a ring size first.', 'queendor' ),
			'error'      => __( 'Something went wrong. Please try again.', 'queendor' ),
			'noResults'  => __( 'Nothing found. Try a symbol, like Sankofa, or a meaning, like patience.', 'queendor' ),
			'pieces'     => __( 'pieces', 'queendor' ),
		),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$data['storeNonce'] = wp_create_nonce( 'wc_store_api' );
		$data['cartUrl']    = wc_get_cart_url();
		$data['checkout']   = wc_get_checkout_url();
		$data['shopUrl']    = wc_get_page_permalink( 'shop' );
	}
	wp_localize_script( 'queendor', 'QD', $data );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) && ! is_product() ) {
		wp_enqueue_script( 'comment-reply' );
	}
}, 20 );

/** Body classes for layout hooks. */
add_filter( 'body_class', function ( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'qd-home';
	}
	return $classes;
} );

/** Editor gets the same fonts and colours. */
add_action( 'enqueue_block_editor_assets', function () {
	wp_add_inline_style( 'wp-block-library', qd_font_face_css() );
} );

/** Keep the excerpt short on blog listings. */
add_filter( 'excerpt_length', function () {
	return 28;
} );

/** Default site icon (the studio mark) until one is set in Customize › Site Identity. */
add_action( 'wp_head', function () {
	if ( has_site_icon() ) {
		return;
	}
	echo '<link rel="icon" href="' . esc_url( QD_URI . '/assets/favicon.svg' ) . '" type="image/svg+xml">' . "\n";
}, 2 );
