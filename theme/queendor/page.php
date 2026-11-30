<?php
/**
 * Pages. WooCommerce cart, checkout and account pages get a wide layout.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
get_header();
$qd_wide = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( $qd_wide ? 'wrap page-wrap page-wide' : 'wrap page-wrap' ); ?>>
		<header class="page-hd"><h1><?php the_title(); ?></h1></header>
		<div class="<?php echo $qd_wide ? 'shop-page' : 'prose'; ?>"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
