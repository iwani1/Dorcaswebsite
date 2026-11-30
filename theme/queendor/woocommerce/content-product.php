<?php
/**
 * Product card in loops. Markup lives in qd_product_card() (inc/template-tags.php).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package queendor
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}
static $qd_n = 0;
qd_product_card( $product, $qd_n++ < 3 );
