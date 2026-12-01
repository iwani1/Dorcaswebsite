<?php
/**
 * Speed: stop plugin files loading on pages that never use them.
 *
 * Each rule only removes a file where the theme shows nothing that needs it.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

/** Core: load block styles per block used, and drop the emoji script. */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );

/** Does the current singular page contain one of these shortcodes or blocks? */
function qd_content_has( $shortcodes = array(), $blocks = array() ) {
	if ( ! is_singular() ) {
		return false;
	}
	$post = get_post();
	if ( ! $post ) {
		return false;
	}
	foreach ( $shortcodes as $tag ) {
		if ( has_shortcode( $post->post_content, $tag ) ) {
			return true;
		}
	}
	foreach ( $blocks as $block ) {
		if ( has_block( $block, $post ) ) {
			return true;
		}
	}
	return false;
}

/** The TI Wishlist page, if one is set. */
function qd_is_wishlist_page() {
	if ( function_exists( 'tinv_get_option' ) ) {
		$id = (int) tinv_get_option( 'page', 'wishlist' );
		if ( $id && is_page( $id ) ) {
			return true;
		}
	}
	return qd_content_has( array( 'ti_wishlistsview' ) );
}

/** Handles to remove; filterable so a page can keep one if a plugin starts needing it. */
function qd_unused_assets() {
	$styles  = array();
	$scripts = array();

	// The theme's cards and menu replace Quick View and Max Mega Menu everywhere.
	$styles  = array_merge( $styles, array( 'slick', 'perfect-scrollbar', 'perfect-scrollbar-wpc', 'magnific-popup', 'woosq-feather', 'woosq-frontend', 'megamenu', 'megamenu-fontawesome', 'megamenu-fontawesome5', 'megamenu-fontawesome6', 'megamenu-genericons' ) );
	$scripts = array_merge( $scripts, array( 'slick', 'perfect-scrollbar', 'magnific-popup', 'woosq-frontend', 'megamenu', 'hoverIntent' ) );

	// The bag drawer uses the Store API, so the old fragments refresh is not needed.
	$scripts[] = 'wc-cart-fragments';

	// Block styles for blocks the site does not use, and the audio/video player.
	$styles = array_merge( $styles, array( 'jetpack-block-podcast-episode', 'jetpack-block-paypal-payment-buttons', 'aioseo/css/src/vue/standalone/blocks/table-of-contents/global.scss' ) );
	if ( ! qd_content_has( array( 'audio', 'video', 'playlist' ), array( 'core/audio', 'core/video', 'core/playlist' ) ) ) {
		$styles = array_merge( $styles, array( 'mediaelement', 'wp-mediaelement' ) );
	}

	// Contact Form 7 and Jetpack forms only where a form is on the page.
	if ( ! qd_content_has( array( 'contact-form-7' ), array( 'contact-form-7/contact-form-selector' ) ) ) {
		$styles  = array_merge( $styles, array( 'contact-form-7' ) );
		$scripts = array_merge( $scripts, array( 'contact-form-7', 'swv' ) );
	}
	if ( ! qd_content_has( array( 'contact-form' ), array( 'jetpack/contact-form' ) ) ) {
		$styles[] = 'jetpack-forms-layout';
	}

	// Swatches and the variation script only on product pages.
	if ( ! ( function_exists( 'is_product' ) && is_product() ) ) {
		$styles  = array_merge( $styles, array( 'woo-variation-swatches', 'woo-variation-swatches-tooltip', 'woo-variation-swatches-theme-override' ) );
		$scripts = array_merge( $scripts, array( 'woo-variation-swatches', 'wc-add-to-cart-variation' ) );
	}

	// Wishlist only on product pages and the wishlist itself.
	if ( ! ( ( function_exists( 'is_product' ) && is_product() ) || qd_is_wishlist_page() ) ) {
		$styles  = array_merge( $styles, array( 'tinvwl', 'tinvwl-webfont', 'tinvwl-theme' ) );
		$scripts = array_merge( $scripts, array( 'tinvwl' ) );
	}

	// Dashicons are only for the admin bar.
	if ( ! is_user_logged_in() ) {
		$styles[] = 'dashicons';
	}

	return apply_filters( 'qd_unused_assets', array( 'styles' => array_unique( $styles ), 'scripts' => array_unique( $scripts ) ) );
}

function qd_remove_unused_assets() {
	if ( is_admin() || ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) ) {
		return;
	}
	$a = qd_unused_assets();
	foreach ( $a['styles'] as $h ) {
		wp_dequeue_style( $h );
	}
	foreach ( $a['scripts'] as $h ) {
		wp_dequeue_script( $h );
	}
}
add_action( 'wp_enqueue_scripts', 'qd_remove_unused_assets', 999 );
add_action( 'wp_print_footer_scripts', 'qd_remove_unused_assets', 1 );

/** Below-the-fold images decode off the main thread. */
add_filter( 'wp_get_attachment_image_attributes', function ( $attr ) {
	if ( empty( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	return $attr;
} );
