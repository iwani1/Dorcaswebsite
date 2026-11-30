<?php
/**
 * Footer: newsletter band, link columns, studio details, drawers.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<?php get_template_part( 'template-parts/newsletter' ); ?>
<footer class="ftr">
	<div class="wrap">
		<div class="ftr-grid">
			<div>
				<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( qd_brand_name() ); ?></a>
				<p class="ftr-tag"><?php echo esc_html( qd_opt( 'tagline_footer' ) ); ?></p>
				<?php if ( qd_opt( 'instagram' ) ) : ?>
					<p><a href="<?php echo esc_url( 'https://www.instagram.com/' . ltrim( qd_opt( 'instagram' ), '@' ) . '/' ); ?>" rel="noopener">Instagram @<?php echo esc_html( ltrim( qd_opt( 'instagram' ), '@' ) ); ?></a></p>
				<?php endif; ?>
			</div>
			<div><h2 class="ftr-h"><?php esc_html_e( 'Shop', 'queendor' ); ?></h2>
				<?php
				if ( has_nav_menu( 'footer-shop' ) ) {
					wp_nav_menu( array( 'theme_location' => 'footer-shop', 'container' => false, 'depth' => 1 ) );
				} elseif ( class_exists( 'WooCommerce' ) ) {
					echo '<ul><li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'All jewellery', 'queendor' ) . '</a></li>';
					foreach ( qd_shop_categories() as $t ) {
						echo '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>';
					}
					echo '</ul>';
				}
				?>
			</div>
			<div><h2 class="ftr-h"><?php esc_html_e( 'Help', 'queendor' ); ?></h2>
				<?php
				if ( has_nav_menu( 'footer-help' ) ) {
					wp_nav_menu( array( 'theme_location' => 'footer-help', 'container' => false, 'depth' => 1 ) );
				} else {
					echo '<ul>';
					foreach ( array( 'shipping-delivery', 'returns-exchanges', 'size-guide', 'faqs', 'contact', 'wholesale', 'privacy-policy', 'terms' ) as $slug ) {
						$p = get_page_by_path( $slug );
						if ( $p && 'publish' === $p->post_status ) {
							echo '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
						}
					}
					echo '</ul>';
				}
				?>
			</div>
			<div><h2 class="ftr-h"><?php esc_html_e( 'Studio', 'queendor' ); ?></h2>
				<ul>
					<?php if ( qd_opt( 'address' ) ) : ?><li><?php echo esc_html( qd_opt( 'address' ) ); ?></li><?php endif; ?>
					<?php if ( qd_opt( 'phone' ) ) : ?><li><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', qd_opt( 'phone' ) ) ); ?>"><?php echo esc_html( qd_opt( 'phone' ) ); ?></a></li><?php endif; ?>
					<?php if ( qd_opt( 'email' ) ) : ?><li><a href="mailto:<?php echo esc_attr( qd_opt( 'email' ) ); ?>"><?php echo esc_html( qd_opt( 'email' ) ); ?></a></li><?php endif; ?>
				</ul>
			</div>
		</div>
		<div class="ftr-pay"><span><?php echo esc_html( qd_opt( 'payment_line' ) ); ?></span><span>&copy; <?php echo esc_html( gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></span></div>
	</div>
</footer>
<?php get_template_part( 'template-parts/drawers' ); ?>
<?php wp_footer(); ?>
</body>
</html>
