<?php
/**
 * Customizer: everything the studio may want to change without code.
 * Defaults are the live site's own wording and policies (30 Nov 2026).
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

/** All theme options and their defaults in one place. */
function qd_defaults() {
	return array(
		'announcement'    => "Delivery across Ghana · Greater Accra in 1–2 working days · Pay by card or mobile money",
		'hero_kicker'     => 'Every symbol already means something',
		'hero_heading'    => 'Adinkra jewellery, hand-finished in Accra',
		'hero_text'       => 'Necklaces, earrings, rings and gift sets, each carrying a symbol with a meaning. Delivered across Ghana.',
		'hero_image'      => 0,
		'hero_cta'        => 'Shop the collection',
		'hero_cta2'       => 'Find a gift',
		'hero_note_id'    => 0,
		'hero_skip_cats'  => '',
		'trust'           => "Hand-finished in Accra|Small runs from our studio in Haatso\nDelivery across Ghana|Accra ₵50 · other regions ₵80 · pickup free\n7-day exchange or refund|Unworn, in original packaging\nBoxed, ready to give|With the symbol and its meaning",
		'gift_cat'        => 'sets-gifts',
		'gift_image'      => 0,
		'gift_heading'    => 'Gifts that arrive already explained',
		'gift_points'     => "Every piece is boxed with its symbol and what it means\nSending it direct? We leave the price out\nGreater Accra in 1–2 working days, other regions in 2–4\nExchange within 7 days if it isn't quite right",
		'story_quote'     => '“We did not invent those meanings, and we do not need to. We make them wearable.”',
		'story_text'      => "Queen Dor's makes Adinkra jewellery in Accra, in small runs. Gye Nyame for what holds everything together, Sankofa for what you carry with you, Akoma for the patience it takes.\nWe sell retail and wholesale, and we look after both the same way.",
		'story_link'      => '/about/',
		'news_heading'    => 'New pieces, first',
		'news_text'       => 'One email when something new is finished in the studio.',
		'news_form'       => '',
		'pdp_delivery'    => 'Greater Accra: 1–2 working days, ₵50. Other regions 2–4 days, ₵80. Free pickup in Haatso.',
		'pdp_packaging'   => 'Boxed with the symbol and its meaning. We leave the price out of gifts.',
		'pdp_returns'     => 'Exchange or refund within 7 days, unworn and in original packaging.',
		'pdp_returns_ear' => "Earrings can't be returned for hygiene reasons unless they arrive faulty.",
		'pdp_payment'     => 'Pay by card or mobile money through Paystack.',
		'pdp_care'        => 'Gold plate: put it on last and take it off first, after perfume and lotion, before the shower. Brass develops a patina many people prefer.',
		'size_rows'       => "L|51.8\nN|54.4\nP|56.9\nR|59.5\nT|62.1\nV|64.6",
		'size_note'       => 'Measure the inside of a ring you already own. If you are between sizes, size up. Other sizes are made to order.',
		'phone'           => '+233 54 636 9625',
		'email'           => 'info@queendorfashionhouse.com',
		'address'         => 'Haatso, Accra, Ghana',
		'instagram'       => 'queendor_fashionhouse',
		'tagline_footer'  => 'Adinkra jewellery, hand-finished in Accra. Every symbol already means something.',
		'payment_line'    => 'Secure payment by Paystack: Visa · Mastercard · MTN MoMo · Telecel Cash · AirtelTigo',
		'new_days'        => 30,
	);
}

/** Read an option with its default. */
function qd_opt( $key ) {
	$d = qd_defaults();
	$v = get_theme_mod( 'qd_' . $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
	return ( '' === $v && isset( $d[ $key ] ) && ! in_array( $key, array( 'news_form' ), true ) ) ? $d[ $key ] : $v;
}

/** Split "a|b" lines into arrays. */
function qd_lines( $key ) {
	$out = array();
	foreach ( preg_split( '/\r?\n/', (string) qd_opt( $key ) ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$out[] = array_map( 'trim', explode( '|', $line ) );
		}
	}
	return $out;
}

add_action( 'customize_register', function ( WP_Customize_Manager $c ) {
	$d = qd_defaults();
	$c->add_panel( 'qd', array( 'title' => __( "Queen Dor's theme", 'queendor' ), 'priority' => 30 ) );
	$sections = array(
		'qd_header' => array( __( 'Announcement bar', 'queendor' ), array( 'announcement' => 'text' ) ),
		'qd_home'   => array( __( 'Homepage', 'queendor' ), array(
			'hero_kicker' => 'text', 'hero_heading' => 'text', 'hero_text' => 'textarea', 'hero_image' => 'media', 'hero_note_id' => 'number', 'hero_skip_cats' => 'text',
			'hero_cta' => 'text', 'hero_cta2' => 'text', 'gift_cat' => 'text', 'gift_image' => 'media', 'gift_heading' => 'text',
			'gift_points' => 'textarea', 'story_quote' => 'textarea', 'story_text' => 'textarea', 'story_link' => 'text', 'new_days' => 'number',
		) ),
		'qd_news'   => array( __( 'Newsletter', 'queendor' ), array( 'news_heading' => 'text', 'news_text' => 'text', 'news_form' => 'text' ) ),
		'qd_pdp'    => array( __( 'Product page', 'queendor' ), array( 'pdp_delivery' => 'textarea', 'pdp_packaging' => 'textarea', 'pdp_returns' => 'textarea', 'pdp_returns_ear' => 'textarea', 'pdp_payment' => 'text', 'pdp_care' => 'textarea', 'size_rows' => 'textarea', 'size_note' => 'textarea' ) ),
		'qd_studio' => array( __( 'Studio and footer', 'queendor' ), array( 'phone' => 'text', 'email' => 'text', 'address' => 'text', 'instagram' => 'text', 'tagline_footer' => 'textarea', 'payment_line' => 'text' ) ),
	);
	$labels = array(
		'hero_note_id' => __( 'Product ID shown on the hero image (0 = a random piece)', 'queendor' ),
		'hero_skip_cats' => __( 'Never use these categories for the random hero (slugs, comma-separated, e.g. watches)', 'queendor' ),
		'trust'        => __( 'Trust bar: one per line, "Title|Detail"', 'queendor' ),
		'gift_cat'     => __( 'Gift category slug', 'queendor' ),
		'gift_points'  => __( 'Gift band points, one per line', 'queendor' ),
		'news_form'    => __( 'MailPoet form ID (empty hides the newsletter band)', 'queendor' ),
		'size_rows'    => __( 'Ring size table: one per line, "Size|Circumference mm"', 'queendor' ),
		'new_days'     => __( 'Show the “New” badge for this many days', 'queendor' ),
		'story_text'   => __( 'Story text (one paragraph per line)', 'queendor' ),
	);
	foreach ( $sections as $sid => $s ) {
		$c->add_section( $sid, array( 'title' => $s[0], 'panel' => 'qd' ) );
		foreach ( $s[1] as $key => $type ) {
			$c->add_setting( 'qd_' . $key, array(
				'default'           => $d[ $key ],
				'sanitize_callback' => in_array( $type, array( 'media', 'number' ), true ) ? 'absint' : ( 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
				'transport'         => 'refresh',
			) );
			$label = isset( $labels[ $key ] ) ? $labels[ $key ] : ucfirst( str_replace( '_', ' ', preg_replace( '/^(hero|gift|story|news|pdp)_/', '', $key ) ) );
			if ( 'media' === $type ) {
				$c->add_control( new WP_Customize_Media_Control( $c, 'qd_' . $key, array( 'label' => $label, 'section' => $sid, 'mime_type' => 'image' ) ) );
			} else {
				$c->add_control( 'qd_' . $key, array( 'label' => $label, 'section' => $sid, 'type' => $type ) );
			}
		}
	}
} );
