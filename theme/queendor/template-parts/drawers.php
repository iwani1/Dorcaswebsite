<?php
/**
 * Off-canvas panels: search, bag, mobile menu, filters, ring size guide, toast.
 * Contents of the bag are filled by assets/js/theme.js from the WooCommerce Store API,
 * so cached pages never show someone else's bag.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
$qd_menu = qd_menu_tree( 'primary' );
?>
<div id="search" class="panel" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Search', 'queendor' ); ?>">
	<div class="backdrop" data-qd-close></div>
	<div class="search-panel">
		<form class="wrap" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
			<div class="search-row">
				<label class="sr" for="qd-q"><?php esc_html_e( 'Search jewellery', 'queendor' ); ?></label>
				<input id="qd-q" name="s" type="search" autocomplete="off" role="combobox" aria-controls="qd-q-res" aria-expanded="false" aria-autocomplete="list" placeholder="<?php esc_attr_e( 'Search a piece, a symbol or a meaning', 'queendor' ); ?>" data-qd-search autofocus>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
				<button class="icon-btn" type="button" data-qd-close aria-label="<?php esc_attr_e( 'Close search', 'queendor' ); ?>"><?php echo qd_icon( 'close' ); // phpcs:ignore ?></button>
			</div>
			<ul class="results" id="qd-q-res" role="listbox" aria-label="<?php esc_attr_e( 'Suggestions', 'queendor' ); ?>"></ul>
			<div class="search-hint" data-qd-search-hint>
				<p><?php esc_html_e( 'Try a symbol or a meaning', 'queendor' ); ?></p>
				<div class="chips">
					<?php foreach ( array( 'Sankofa', __( 'Gift sets', 'queendor' ), __( 'Rings', 'queendor' ), __( 'patience', 'queendor' ), __( 'faith', 'queendor' ) ) as $s ) : ?>
						<button class="chip" type="button" data-qd-suggest="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $s ); ?></button>
					<?php endforeach; ?>
				</div>
			</div>
		</form>
	</div>
</div>

<?php if ( class_exists( 'WooCommerce' ) ) : ?>
<div id="bag" class="panel" hidden role="dialog" aria-modal="true" aria-labelledby="bag-h">
	<div class="backdrop" data-qd-close></div>
	<aside class="drawer">
		<div class="drawer-hd"><h2 id="bag-h"><?php esc_html_e( 'Your bag', 'queendor' ); ?></h2><button class="icon-btn" type="button" data-qd-close aria-label="<?php esc_attr_e( 'Close bag', 'queendor' ); ?>"><?php echo qd_icon( 'close' ); // phpcs:ignore ?></button></div>
		<div class="drawer-bd" data-qd-bag-lines aria-live="polite"><div class="skel-line"></div><div class="skel-line"></div></div>
		<div class="drawer-ft" data-qd-bag-foot></div>
	</aside>
</div>
<?php endif; ?>

<div id="menu" class="panel" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'queendor' ); ?>">
	<div class="backdrop" data-qd-close></div>
	<aside class="drawer left">
		<div class="drawer-hd"><span class="logo"><?php echo esc_html( qd_brand_name() ); ?></span><button class="icon-btn" type="button" data-qd-close aria-label="<?php esc_attr_e( 'Close menu', 'queendor' ); ?>"><?php echo qd_icon( 'close' ); // phpcs:ignore ?></button></div>
		<div class="drawer-bd">
			<ul class="mnav">
				<?php foreach ( $qd_menu as $item ) : ?>
					<?php foreach ( $item['children'] as $ch ) : ?>
						<li><a href="<?php echo esc_url( $ch['url'] ); ?>"><?php echo esc_html( $ch['title'] ); ?><span aria-hidden="true">→</span></a></li>
					<?php endforeach; ?>
					<li><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['children'] ? __( 'All jewellery', 'queendor' ) : $item['title'] ); ?><span aria-hidden="true">→</span></a></li>
				<?php endforeach; ?>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account', 'queendor' ); ?><span aria-hidden="true">→</span></a></li>
				<?php endif; ?>
			</ul>
			<?php $syms = qd_all_symbols(); if ( $syms ) : ?>
				<h2 class="mini-h"><?php esc_html_e( 'Shop by meaning', 'queendor' ); ?></h2>
				<div class="chips">
					<?php foreach ( $syms as $t ) : ?><a class="chip" href="<?php echo esc_url( qd_symbol_url( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a><?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( qd_opt( 'phone' ) ) : ?><div class="drawer-ft hint"><?php echo esc_html( sprintf( __( 'Questions? %s', 'queendor' ), qd_opt( 'phone' ) ) ); ?></div><?php endif; ?>
	</aside>
</div>

<?php if ( class_exists( 'WooCommerce' ) && ( is_shop() || is_product_taxonomy() ) ) : ?>
<div id="filters" class="panel" hidden role="dialog" aria-modal="true" aria-labelledby="flt-h">
	<div class="backdrop" data-qd-close></div>
	<aside class="drawer left">
		<div class="drawer-hd"><h2 id="flt-h"><?php esc_html_e( 'Filter', 'queendor' ); ?></h2><button class="icon-btn" type="button" data-qd-close aria-label="<?php esc_attr_e( 'Close filters', 'queendor' ); ?>"><?php echo qd_icon( 'close' ); // phpcs:ignore ?></button></div>
		<div class="drawer-bd"><?php qd_filter_form( 'qd-filters-mobile' ); ?></div>
		<div class="drawer-ft"><button class="btn block" type="button" data-qd-close data-qd-count-btn><?php esc_html_e( 'Show pieces', 'queendor' ); ?></button></div>
	</aside>
</div>
<?php endif; ?>

<?php if ( class_exists( 'WooCommerce' ) && is_product() && qd_product_has_sizes( wc_get_product( get_queried_object_id() ) ) ) : ?>
<div id="size-guide" class="panel modal" hidden role="dialog" aria-modal="true" aria-labelledby="sg-h">
	<div class="backdrop" data-qd-close></div>
	<div class="modal-box">
		<div class="modal-hd"><h2 id="sg-h"><?php esc_html_e( 'Ring size guide', 'queendor' ); ?></h2><button class="icon-btn" type="button" data-qd-close aria-label="<?php esc_attr_e( 'Close size guide', 'queendor' ); ?>"><?php echo qd_icon( 'close' ); // phpcs:ignore ?></button></div>
		<p class="hint"><?php echo esc_html( qd_opt( 'size_note' ) ); ?></p>
		<table><thead><tr><th scope="col"><?php esc_html_e( 'UK size', 'queendor' ); ?></th><th scope="col"><?php esc_html_e( 'Inner circumference (mm)', 'queendor' ); ?></th></tr></thead><tbody>
			<?php foreach ( qd_lines( 'size_rows' ) as $r ) : ?><tr><td><?php echo esc_html( $r[0] ); ?></td><td><?php echo esc_html( isset( $r[1] ) ? $r[1] : '' ); ?></td></tr><?php endforeach; ?>
		</tbody></table>
	</div>
</div>
<?php endif; ?>

<div class="toast" id="qd-toast" role="status" aria-live="polite"></div>
