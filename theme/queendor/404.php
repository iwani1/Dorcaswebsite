<?php
/**
 * Not found.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap page-wrap empty-state">
	<p class="kicker"><?php esc_html_e( 'Sankofa: go back and fetch it', 'queendor' ); ?></p>
	<h1><?php esc_html_e( 'This page has moved or no longer exists', 'queendor' ); ?></h1>
	<p class="lede"><?php esc_html_e( 'Try the collection, or search for a piece or a symbol.', 'queendor' ); ?></p>
	<p class="hero-cta">
		<?php if ( class_exists( 'WooCommerce' ) ) : ?><a class="btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Shop the collection', 'queendor' ); ?></a><?php endif; ?>
		<button class="btn ghost" type="button" data-qd-open="search" aria-controls="search"><?php esc_html_e( 'Search', 'queendor' ); ?></button>
	</p>
</div>
<?php
get_footer();
