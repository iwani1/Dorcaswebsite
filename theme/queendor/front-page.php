<?php
/**
 * Homepage. Every section reads live store data; wording is in
 * Appearance › Customize › Queen Dor's theme › Homepage.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
get_header();

if ( ! class_exists( 'WooCommerce' ) ) {
	while ( have_posts() ) {
		the_post();
		echo '<div class="wrap prose">';
		the_content();
		echo '</div>';
	}
	get_footer();
	return;
}

/*
 * Random images, never the same photo twice on the page.
 * Every product shown and every image used is recorded in $qd_used, and each later
 * section picks from what is left. (With page caching on, the mix changes whenever
 * the homepage cache is rebuilt.)
 */
$qd_used = array( 'products' => array(), 'images' => array() );
$qd_mark = function ( $p ) use ( &$qd_used ) {
	$qd_used['products'][] = $p->get_id();
	if ( $p->get_image_id() ) {
		$qd_used['images'][] = (int) $p->get_image_id();
	}
};
$qd_free = function ( $list, $n ) use ( &$qd_used, $qd_mark ) {
	$out = array();
	foreach ( $list as $p ) {
		if ( count( $out ) >= $n ) {
			break;
		}
		if ( in_array( $p->get_id(), $qd_used['products'], true ) || in_array( (int) $p->get_image_id(), $qd_used['images'], true ) ) {
			continue;
		}
		$qd_mark( $p );
		$out[] = $p;
	}
	return $out;
};
$qd_skip_cats = array_filter( array_map( 'trim', explode( ',', (string) qd_opt( 'hero_skip_cats' ) ) ) );

// Hero: the Customizer's product/image if set, otherwise a random piece.
$note_id = (int) qd_opt( 'hero_note_id' );
$note    = $note_id ? wc_get_product( $note_id ) : null;
if ( ! $note ) {
	$pool = wc_get_products( array( 'limit' => 20, 'status' => 'publish', 'orderby' => 'rand', 'visibility' => 'catalog', 'stock_status' => 'instock' ) );
	foreach ( $pool as $p ) {
		if ( $p->get_image_id() && ! ( $qd_skip_cats && has_term( $qd_skip_cats, 'product_cat', $p->get_id() ) ) ) {
			$note = $p;
			break;
		}
	}
}
$hero_id = (int) qd_opt( 'hero_image' );
if ( ! $hero_id && $note ) {
	$hero_id = (int) $note->get_image_id();
}
if ( $note ) {
	$qd_mark( $note );
}
if ( $hero_id ) {
	$qd_used['images'][] = $hero_id;
}

// Featured: featured pieces in random order, topped up with other random pieces.
$featured = $qd_free( wc_get_products( array( 'limit' => 12, 'status' => 'publish', 'featured' => true, 'orderby' => 'rand', 'visibility' => 'catalog' ) ), 3 );
if ( count( $featured ) < 3 ) {
	$featured = array_merge( $featured, $qd_free( wc_get_products( array( 'limit' => 20, 'status' => 'publish', 'orderby' => 'rand', 'visibility' => 'catalog' ) ), 3 - count( $featured ) ) );
}
// New in: the newest pieces that are not already on the page.
$new = $qd_free( wc_get_products( array( 'limit' => 12, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'visibility' => 'catalog' ) ), 3 );
$shop      = wc_get_page_permalink( 'shop' );
$gift_term = get_term_by( 'slug', qd_opt( 'gift_cat' ), 'product_cat' );
$gift_url  = $gift_term ? get_term_link( $gift_term ) : $shop;
?>
<section class="hero" aria-labelledby="hero-h">
	<div class="hero-copy">
		<?php if ( qd_opt( 'hero_kicker' ) ) : ?><p class="kicker"><?php echo esc_html( qd_opt( 'hero_kicker' ) ); ?></p><?php endif; ?>
		<h1 id="hero-h"><?php echo esc_html( qd_opt( 'hero_heading' ) ); ?></h1>
		<p class="lede"><?php echo esc_html( qd_opt( 'hero_text' ) ); ?></p>
		<div class="hero-cta">
			<a class="btn" href="<?php echo esc_url( $shop ); ?>"><?php echo esc_html( qd_opt( 'hero_cta' ) ); ?></a>
			<?php if ( qd_opt( 'hero_cta2' ) ) : ?><a class="btn ghost" href="<?php echo esc_url( $gift_url ); ?>"><?php echo esc_html( qd_opt( 'hero_cta2' ) ); ?></a><?php endif; ?>
		</div>
	</div>
	<div class="hero-img">
		<?php
		if ( $hero_id ) {
			$alt = get_post_meta( $hero_id, '_wp_attachment_image_alt', true );
			echo wp_get_attachment_image( $hero_id, 'qd-hero', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 900px) 52vw, 100vw', 'alt' => $alt ? $alt : ( $note ? $note->get_name() : '' ) ) ); // phpcs:ignore
		}
		?>
		<?php if ( $note ) : ?>
			<a class="hero-note" href="<?php echo esc_url( $note->get_permalink() ); ?>"><b><?php echo esc_html( $note->get_name() ); ?></b><?php echo wp_kses_post( $note->get_price_html() ); ?><?php echo qd_badge( $note ) ? ' · ' . esc_html( qd_badge( $note ) ) : ''; ?></a>
		<?php endif; ?>
	</div>
</section>

<?php $cats = qd_shop_categories(); if ( $cats ) : ?>
<section class="sec wrap" aria-labelledby="cats-h">
	<?php qd_sec_head( __( 'Shop by piece', 'queendor' ), 'cats-h', '', $shop, __( 'All jewellery', 'queendor' ) ); ?>
	<div class="cats" style="--n:<?php echo (int) min( 6, count( $cats ) ); ?>">
		<?php foreach ( $cats as $t ) : $img = qd_random_term_image( $t, $qd_used ); ?>
			<a class="cat" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><div class="ph"><?php echo $img ? wp_get_attachment_image( $img, 'qd-card', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width: 900px) 20vw, 42vw' ) ) : ''; // phpcs:ignore ?></div><span><?php echo esc_html( $t->name ); ?></span></a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $featured ) : ?>
<section class="sec wrap sec-tight" aria-labelledby="feat-h">
	<?php qd_sec_head( __( 'Featured', 'queendor' ), 'feat-h', __( 'The pieces people come back for', 'queendor' ), $shop, __( 'View all', 'queendor' ) ); ?>
	<div class="grid"><?php foreach ( $featured as $p ) { qd_product_card( $p ); } ?></div>
</section>
<?php endif; ?>

<?php
if ( $new ) :
	?>
<section class="sec wrap sec-tight" aria-labelledby="new-h">
	<?php qd_sec_head( __( 'New in the studio', 'queendor' ), 'new-h', '', add_query_arg( 'orderby', 'date', $shop ), __( 'Newest first', 'queendor' ) ); ?>
	<div class="grid"><?php foreach ( $new as $p ) { qd_product_card( $p ); } ?></div>
</section>
<?php endif; ?>

<?php
$gift_img = (int) qd_opt( 'gift_image' );
if ( ! $gift_img && $gift_term ) {
	$gift_img = qd_random_term_image( $gift_term, $qd_used );
}
?>
<section class="gift" aria-labelledby="gift-h">
	<div class="ph"><?php echo $gift_img ? wp_get_attachment_image( $gift_img, 'qd-hero', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width: 800px) 50vw, 100vw' ) ) : ''; // phpcs:ignore ?></div>
	<div class="gift-copy">
		<p class="kicker"><?php esc_html_e( 'Giving it to someone?', 'queendor' ); ?></p>
		<h2 id="gift-h"><?php echo esc_html( qd_opt( 'gift_heading' ) ); ?></h2>
		<ul><?php foreach ( qd_lines( 'gift_points' ) as $l ) : ?><li><?php echo esc_html( $l[0] ); ?></li><?php endforeach; ?></ul>
		<a class="btn light" href="<?php echo esc_url( $gift_url ); ?>"><?php echo esc_html( $gift_term ? sprintf( __( 'Shop %s', 'queendor' ), strtolower( $gift_term->name ) ) : __( 'Shop gifts', 'queendor' ) ); ?></a>
	</div>
</section>

<?php $syms = qd_all_symbols(); if ( $syms ) : ?>
<section class="sec wrap" id="meanings" aria-labelledby="mean-h">
	<?php qd_sec_head( __( 'What do you want to say?', 'queendor' ), 'mean-h', __( 'Shop by meaning', 'queendor' ) ); ?>
	<div class="meanings">
		<?php foreach ( $syms as $t ) : $m = qd_symbol_meaning( $t ); ?>
			<a href="<?php echo esc_url( qd_symbol_url( $t ) ); ?>"><b><?php echo esc_html( $t->name ); ?></b><span><?php echo esc_html( $m[0] ); ?></span><span aria-hidden="true">→</span></a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<section class="sec wrap story sec-tight">
	<blockquote><?php echo esc_html( qd_opt( 'story_quote' ) ); ?></blockquote>
	<div>
		<?php foreach ( qd_lines( 'story_text' ) as $l ) : ?><p class="lede"><?php echo esc_html( implode( '|', $l ) ); ?></p><?php endforeach; ?>
		<?php if ( qd_opt( 'story_link' ) ) : ?><a class="link" href="<?php echo esc_url( home_url( qd_opt( 'story_link' ) ) ); ?>"><?php esc_html_e( 'Our story', 'queendor' ); ?></a><?php endif; ?>
	</div>
</section>
<?php
get_footer();
