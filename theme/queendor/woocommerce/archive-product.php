<?php
/**
 * Shop, category, tag and symbol archives: header, sidebar filters, grid.
 * The results region ([data-qd-results]) is swapped in place by theme.js when filters change.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package queendor
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );
do_action( 'woocommerce_before_main_content' );

$qd_term  = is_product_taxonomy() ? get_queried_object() : null;
$qd_title = woocommerce_page_title( false );
$qd_desc  = '';
$qd_kick  = '';
if ( $qd_term && 'pa_symbol' === $qd_term->taxonomy ) {
	$m        = qd_symbol_meaning( $qd_term );
	$qd_kick  = __( 'Adinkra symbol', 'queendor' );
	$qd_title = $qd_term->name;
	$qd_desc  = trim( $m[0] . ( $m[1] ? '. ' . $m[1] : '' ) );
} elseif ( $qd_term ) {
	$qd_desc = wp_strip_all_tags( term_description( $qd_term ) );
} elseif ( is_search() ) {
	/* translators: %s: search terms */
	$qd_title = sprintf( __( 'Results for “%s”', 'queendor' ), get_search_query() );
} else {
	$shop_page = get_post( wc_get_page_id( 'shop' ) );
	$qd_desc   = $shop_page && $shop_page->post_excerpt ? $shop_page->post_excerpt : __( 'Every piece carries an Adinkra symbol with a meaning. Hand-finished in Accra and boxed, ready to give.', 'queendor' );
}
$qd_cats   = qd_shop_categories();
$qd_active = $qd_term && 'product_cat' === $qd_term->taxonomy ? $qd_term->term_id : 0;
?>
<header class="col-hd">
	<div><?php if ( $qd_kick ) : ?><p class="kicker"><?php echo esc_html( $qd_kick ); ?></p><?php endif; ?><h1><?php echo esc_html( $qd_title ); ?></h1></div>
	<?php if ( $qd_desc ) : ?><p><?php echo esc_html( $qd_desc ); ?></p><?php endif; ?>
</header>
<?php if ( $qd_cats ) : ?>
<nav class="cat-tabs" aria-label="<?php esc_attr_e( 'Categories', 'queendor' ); ?>">
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"<?php echo ( is_shop() && ! is_search() ) ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'queendor' ); ?></a>
	<?php foreach ( $qd_cats as $t ) : ?>
		<a href="<?php echo esc_url( get_term_link( $t ) ); ?>"<?php echo $qd_active === $t->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t->name ); ?></a>
	<?php endforeach; ?>
</nav>
<?php endif; ?>
<div class="shop">
	<aside class="filters-side"><?php qd_filter_form( 'qd-filters' ); ?></aside>
	<div data-qd-results>
		<div class="toolbar">
			<div class="toolbar-l">
				<button class="btn ghost filter-btn" type="button" data-qd-open="filters" aria-controls="filters" aria-expanded="false"><?php esc_html_e( 'Filter', 'queendor' ); ?></button>
				<span class="count" data-qd-count-text><?php
					$qd_total = (int) wc_get_loop_prop( 'total' );
					/* translators: %d: number of products */
					echo esc_html( sprintf( _n( '%d piece', '%d pieces', $qd_total, 'queendor' ), $qd_total ) );
				?></span>
				<div class="active-chips"><?php qd_filter_chips(); ?></div>
			</div>
			<?php if ( woocommerce_product_loop() ) : ?>
				<label class="sort"><span><?php esc_html_e( 'Sort', 'queendor' ); ?></span>
					<select name="orderby" form="qd-filters" data-qd-sort>
						<?php
						$qd_ord = qd_filter_state()['orderby'] ? qd_filter_state()['orderby'] : apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) );
						foreach ( apply_filters( 'woocommerce_catalog_orderby', array() ) as $k => $label ) {
							printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $k ), selected( $qd_ord, $k, false ), esc_html( $label ) );
						}
						?>
					</select>
				</label>
			<?php endif; ?>
		</div>
		<?php
		if ( woocommerce_product_loop() ) {
			do_action( 'woocommerce_before_shop_loop' );
			echo '<div class="grid">';
			if ( wc_get_loop_prop( 'total' ) ) {
				while ( have_posts() ) {
					the_post();
					do_action( 'woocommerce_shop_loop' );
					wc_get_template_part( 'content', 'product' );
				}
			}
			echo '</div>';
			do_action( 'woocommerce_after_shop_loop' );
		} else {
			echo '<div class="empty"><p>' . esc_html__( 'No pieces match those filters.', 'queendor' ) . '</p><a class="btn ghost" href="' . esc_url( qd_archive_base_url() ) . '">' . esc_html__( 'Clear filters', 'queendor' ) . '</a></div>';
		}
		?>
	</div>
</div>
<?php
do_action( 'woocommerce_after_main_content' );
get_footer( 'shop' );
