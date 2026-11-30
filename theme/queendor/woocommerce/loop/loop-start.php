<?php
/**
 * Product loop start: a grid of cards (used by related products, upsells and [products] shortcodes).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package queendor
 * @version 3.3.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="grid products columns-<?php echo esc_attr( wc_get_loop_prop( 'columns' ) ); ?>">
