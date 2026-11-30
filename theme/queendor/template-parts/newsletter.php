<?php
/**
 * Newsletter band. Shows only when a MailPoet form ID is set in the Customizer.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
$qd_form = (int) qd_opt( 'news_form' );
if ( ! $qd_form || ! shortcode_exists( 'mailpoet_form' ) || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) ) {
	return;
}
?>
<section class="wrap news" aria-labelledby="news-h">
	<div><h2 id="news-h"><?php echo esc_html( qd_opt( 'news_heading' ) ); ?></h2><p class="lede"><?php echo esc_html( qd_opt( 'news_text' ) ); ?></p></div>
	<div class="news-form"><?php echo do_shortcode( '[mailpoet_form id="' . $qd_form . '"]' ); // phpcs:ignore ?></div>
</section>
