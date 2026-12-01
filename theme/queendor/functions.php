<?php
/**
 * Queen Dor's theme bootstrap.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;

define( 'QD_VERSION', '1.0.5' );
define( 'QD_DIR', get_template_directory() );
define( 'QD_URI', get_template_directory_uri() );

require QD_DIR . '/inc/setup.php';
require QD_DIR . '/inc/customizer.php';
require QD_DIR . '/inc/template-tags.php';
require QD_DIR . '/inc/symbols.php';
require QD_DIR . '/inc/search.php';
require QD_DIR . '/inc/perf.php';

if ( class_exists( 'WooCommerce' ) ) {
	require QD_DIR . '/inc/woocommerce.php';
}
