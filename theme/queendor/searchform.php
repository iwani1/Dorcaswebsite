<?php
/**
 * Search form.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
$qd_id = wp_unique_id( 'sf-' );
?>
<form role="search" method="get" class="searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr" for="<?php echo esc_attr( $qd_id ); ?>"><?php esc_html_e( 'Search', 'queendor' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $qd_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search jewellery', 'queendor' ); ?>">
	<?php if ( class_exists( 'WooCommerce' ) ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
	<button class="btn" type="submit"><?php esc_html_e( 'Search', 'queendor' ); ?></button>
</form>
