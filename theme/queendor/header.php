<?php
/**
 * Site header: announcement bar, sticky bar with Shop panel, search and bag.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
$qd_menu = qd_menu_tree( 'primary' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e( 'Skip to content', 'queendor' ); ?></a>
<?php if ( qd_opt( 'announcement' ) ) : ?>
	<div class="announce"><?php echo esc_html( qd_opt( 'announcement' ) ); ?></div>
<?php endif; ?>
<header class="hdr" id="site-header">
	<div class="wrap hdr-in">
		<button class="icon-btn menu-btn" type="button" data-qd-open="menu" aria-controls="menu" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open menu', 'queendor' ); ?>"><?php echo qd_icon( 'menu' ); // phpcs:ignore ?></button>
		<nav class="nav" aria-label="<?php esc_attr_e( 'Main', 'queendor' ); ?>">
			<?php foreach ( $qd_menu as $i => $item ) : ?>
				<?php if ( $item['children'] ) : ?>
					<button type="button" class="nav-panel-btn" aria-expanded="false" aria-controls="mega-<?php echo (int) $i; ?>"><?php echo esc_html( $item['title'] ); ?></button>
				<?php elseif ( ! in_array( untrailingslashit( $item['url'] ), array( untrailingslashit( home_url() ) ), true ) ) : ?>
					<a href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item['title'] ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>
		<?php if ( has_custom_logo() ) : ?>
			<div class="logo"><?php the_custom_logo(); ?></div>
		<?php else : ?>
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo esc_html( qd_brand_name() ); ?><small><?php echo esc_html( qd_brand_sub() ); ?></small></a>
		<?php endif; ?>
		<div class="tools">
			<button class="icon-btn" type="button" data-qd-open="search" aria-controls="search" aria-expanded="false" aria-label="<?php esc_attr_e( 'Search', 'queendor' ); ?>"><?php echo qd_icon( 'search' ); // phpcs:ignore ?></button>
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<a class="icon-btn hide-s" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'Account', 'queendor' ); ?>"><?php echo qd_icon( 'user' ); // phpcs:ignore ?></a>
				<a class="icon-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-qd-open="bag" aria-controls="bag" aria-expanded="false" aria-label="<?php esc_attr_e( 'Bag', 'queendor' ); ?>"><?php echo qd_icon( 'bag' ); // phpcs:ignore ?><span class="bag-count" data-qd-count hidden>0</span></a>
			<?php endif; ?>
		</div>
	</div>
	<?php foreach ( $qd_menu as $i => $item ) : ?>
		<?php if ( $item['children'] ) : ?>
			<div class="mega" id="mega-<?php echo (int) $i; ?>" hidden>
				<div class="wrap mega-in">
					<div><h4><?php echo esc_html( $item['title'] ); ?></h4><ul>
						<?php foreach ( $item['children'] as $ch ) : ?>
							<li><a href="<?php echo esc_url( $ch['url'] ); ?>"><?php echo esc_html( $ch['title'] ); ?></a></li>
						<?php endforeach; ?>
						<li><a href="<?php echo esc_url( $item['url'] ); ?>"><?php esc_html_e( 'All jewellery', 'queendor' ); ?></a></li>
					</ul></div>
					<?php $syms = function_exists( 'qd_all_symbols' ) ? array_slice( qd_all_symbols(), 0, 6 ) : array(); ?>
					<?php if ( $syms ) : ?>
						<div><h4><?php esc_html_e( 'Shop by meaning', 'queendor' ); ?></h4><ul>
							<?php foreach ( $syms as $t ) : $m = qd_symbol_meaning( $t ); ?>
								<li><a href="<?php echo esc_url( qd_symbol_url( $t ) ); ?>"><?php echo esc_html( $t->name ); ?><span class="meaning"><?php echo esc_html( $m[0] ); ?></span></a></li>
							<?php endforeach; ?>
						</ul></div>
					<?php endif; ?>
					<?php
					$feat = class_exists( 'WooCommerce' ) ? wc_get_products( array( 'limit' => 1, 'featured' => true, 'status' => 'publish', 'orderby' => 'rand' ) ) : array();
					if ( $feat ) :
						$f = $feat[0];
						?>
						<div><h4><?php esc_html_e( 'Featured', 'queendor' ); ?></h4>
							<a class="mega-feature" href="<?php echo esc_url( $f->get_permalink() ); ?>"><?php echo qd_product_image( $f, 'qd-card', array( 'sizes' => '150px', 'alt' => '' ) ); // phpcs:ignore ?><span><span class="mf-name"><?php echo esc_html( $f->get_name() ); ?></span><span class="hint"><?php echo esc_html( wp_strip_all_tags( $f->get_short_description() ) ); ?></span><br><?php echo wp_kses_post( $f->get_price_html() ); ?></span></a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>
</header>
<main id="main" tabindex="-1">
