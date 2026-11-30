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
$new_pool = wc_get_products( array( 'limit' => 9, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'visibility' => 'catalog' ) );
$new      = $qd_free( $new_pool, 3 );

/*
 * Pools for the in-browser shuffle (assets: inline script at the end of this template).
 * The cached page carries several candidates per spot; each visitor's browser picks
 * its own set, prefers photos it didn't show that visitor last time, and never uses
 * a photo twice. Without JavaScript the server's picks above are shown.
 */
$qd_ids_of    = function ( $list ) {
	return array_map( function ( $p ) {
		return $p->get_id();
	}, $list );
};
$feat_pool    = wc_get_products( array( 'limit' => 9, 'status' => 'publish', 'featured' => true, 'orderby' => 'rand', 'visibility' => 'catalog' ) );
if ( count( $feat_pool ) < 6 ) {
	$feat_pool = array_merge( $feat_pool, wc_get_products( array( 'limit' => 6 - count( $feat_pool ), 'status' => 'publish', 'orderby' => 'rand', 'visibility' => 'catalog', 'exclude' => $qd_ids_of( $feat_pool ) ) ) );
}
// Cards to print: the server's picks first (visible), then the other candidates (hidden).
$qd_cards = function ( $picked, $pool ) use ( $qd_ids_of ) {
	$ids = $qd_ids_of( $picked );
	return array_merge( $picked, array_values( array_filter( $pool, function ( $p ) use ( $ids ) {
		return ! in_array( $p->get_id(), $ids, true );
	} ) ) );
};
$hero_pool = array();
if ( ! (int) qd_opt( 'hero_image' ) && ! (int) qd_opt( 'hero_note_id' ) ) {
	foreach ( wc_get_products( array( 'limit' => 12, 'status' => 'publish', 'orderby' => 'rand', 'visibility' => 'catalog', 'stock_status' => 'instock' ) ) as $p ) {
		if ( ! $p->get_image_id() || ( $qd_skip_cats && has_term( $qd_skip_cats, 'product_cat', $p->get_id() ) ) ) {
			continue;
		}
		foreach ( qd_product_photo_ids( $p ) as $photo ) {
			$r = qd_img_record( $photo, 'qd-hero' );
			if ( $r ) {
				$alt         = get_post_meta( $photo, '_wp_attachment_image_alt', true );
				$r['p']      = $p->get_id();
				$r['n']      = $p->get_name();
				$r['u']      = $p->get_permalink();
				$r['pr']     = wp_strip_all_tags( html_entity_decode( $p->get_price_html() ) );
				$r['b']      = qd_badge( $p );
				$r['a']      = $alt ? $alt : $p->get_name();
				$hero_pool[] = $r;
			}
		}
	}
}
$all_pool = array();
foreach ( wc_get_products( array( 'limit' => 60, 'status' => 'publish', 'orderby' => 'rand', 'visibility' => 'catalog' ) ) as $p ) {
	foreach ( qd_product_photo_ids( $p ) as $photo ) {
		$r = qd_img_record( $photo );
		if ( $r ) {
			$all_pool[] = $r;
		}
	}
}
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
			$alt  = get_post_meta( $hero_id, '_wp_attachment_image_alt', true );
			$html = wp_get_attachment_image( $hero_id, 'qd-hero', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 900px) 52vw, 100vw', 'alt' => $alt ? $alt : ( $note ? $note->get_name() : '' ) ) );
			if ( count( $hero_pool ) > 1 ) {
				// The browser chooses the hero; keep the server's choice for no-JS visitors.
				echo '<img data-qd-hero-img alt="" fetchpriority="high" sizes="(min-width: 900px) 52vw, 100vw" width="1400" height="1600">';
				echo '<noscript>' . $html . '</noscript>'; // phpcs:ignore
			} else {
				echo $html; // phpcs:ignore
			}
		}
		?>
		<?php if ( $note ) : ?>
			<a class="hero-note" data-qd-hero-note href="<?php echo esc_url( $note->get_permalink() ); ?>"><b><?php echo esc_html( $note->get_name() ); ?></b><span><?php echo esc_html( wp_strip_all_tags( html_entity_decode( $note->get_price_html() ) ) ); ?><?php echo qd_badge( $note ) ? ' · ' . esc_html( qd_badge( $note ) ) : ''; ?></span></a>
		<?php endif; ?>
	</div>
</section>
<?php if ( count( $hero_pool ) > 1 ) : ?>
<script>
/* Queen Dor's: pick this visit's hero before the image is requested. */
(function () {
	var pool = <?php echo wp_json_encode( $hero_pool ); ?>, seen = [];
	try { seen = JSON.parse(localStorage.getItem("qd-seen") || "[]"); } catch (e) {}
	var fresh = pool.filter(function (x) { return seen.indexOf(x.i) < 0; });
	var list = fresh.length ? fresh : pool, pick = list[Math.floor(Math.random() * list.length)];
	var img = document.querySelector("[data-qd-hero-img]"), note = document.querySelector("[data-qd-hero-note]");
	if (pick.ss) img.srcset = pick.ss;
	img.src = pick.s; img.alt = pick.a;
	if (note) { note.href = pick.u; note.querySelector("b").textContent = pick.n; note.querySelector("span").textContent = pick.pr + (pick.b ? " · " + pick.b : ""); }
	window.qdHome = { used: [pick.i], usedP: [pick.p], seen: seen };
})();
</script>
<?php endif; ?>

<?php $cats = qd_shop_categories(); if ( $cats ) : ?>
<section class="sec wrap" aria-labelledby="cats-h">
	<?php qd_sec_head( __( 'Shop by piece', 'queendor' ), 'cats-h', '', $shop, __( 'All jewellery', 'queendor' ) ); ?>
	<div class="cats" style="--n:<?php echo (int) min( 6, count( $cats ) ); ?>">
		<?php foreach ( $cats as $t ) : $img = qd_random_term_image( $t, $qd_used ); ?>
			<?php $pool = qd_term_image_pool( $t ); ?>
			<a class="cat" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><div class="ph"><?php echo $img ? wp_get_attachment_image( $img, 'qd-card', false, array_filter( array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width: 900px) 20vw, 42vw', 'data-qd-pool' => $pool ? wp_json_encode( $pool ) : null ), function ( $v ) { return null !== $v; } ) ) : ''; // phpcs:ignore ?></div><span><?php echo esc_html( $t->name ); ?></span></a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $featured ) : ?>
<section class="sec wrap sec-tight" aria-labelledby="feat-h">
	<?php qd_sec_head( __( 'Featured', 'queendor' ), 'feat-h', __( 'The pieces people come back for', 'queendor' ), $shop, __( 'View all', 'queendor' ) ); ?>
	<div class="grid" data-qd-cards="3"><?php foreach ( $qd_cards( $featured, $feat_pool ) as $i => $p ) { echo $i < count( $featured ) ? '' : '<div hidden class="qd-cand">'; qd_product_card( $p ); echo $i < count( $featured ) ? '' : '</div>'; } ?></div>
</section>
<?php endif; ?>

<?php
if ( $new ) :
	?>
<section class="sec wrap sec-tight" aria-labelledby="new-h">
	<?php qd_sec_head( __( 'New in the studio', 'queendor' ), 'new-h', '', add_query_arg( 'orderby', 'date', $shop ), __( 'Newest first', 'queendor' ) ); ?>
	<div class="grid" data-qd-cards="3"><?php foreach ( $qd_cards( $new, $new_pool ) as $i => $p ) { echo $i < count( $new ) ? '' : '<div hidden class="qd-cand">'; qd_product_card( $p ); echo $i < count( $new ) ? '' : '</div>'; } ?></div>
</section>
<?php endif; ?>

<?php
$gift_img = (int) qd_opt( 'gift_image' );
if ( ! $gift_img && $gift_term ) {
	$gift_img = qd_random_term_image( $gift_term, $qd_used );
}
?>
<section class="gift" aria-labelledby="gift-h">
	<?php $gift_pool = ( ! (int) qd_opt( 'gift_image' ) && $gift_term ) ? qd_term_image_pool( $gift_term ) : array(); ?>
	<div class="ph"><?php echo $gift_img ? wp_get_attachment_image( $gift_img, 'qd-hero', false, array_filter( array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width: 800px) 50vw, 100vw', 'data-qd-pool' => $gift_pool ? wp_json_encode( $gift_pool ) : null ), function ( $v ) { return null !== $v; } ) ) : ''; // phpcs:ignore ?></div>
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

<script>
/* Queen Dor's: this visit's cards and tile photos. No photo twice; prefer ones not shown last visit. */
(function () {
	var H = window.qdHome || { used: [], usedP: [], seen: [] }, used = H.used.slice(), usedP = H.usedP.slice(), seen = H.seen;
	if (!window.qdHome) { try { seen = JSON.parse(localStorage.getItem("qd-seen") || "[]"); } catch (e) {} }
	var all = <?php echo wp_json_encode( $all_pool ); ?>;
	function order(list, key) {
		for (var i = list.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), t = list[i]; list[i] = list[j]; list[j] = t; }
		return list.filter(function (x) { return seen.indexOf(key(x)) < 0; }).concat(list.filter(function (x) { return seen.indexOf(key(x)) >= 0; }));
	}
	Array.prototype.forEach.call(document.querySelectorAll("[data-qd-cards]"), function (grid) {
		var need = +grid.getAttribute("data-qd-cards");
		var cards = Array.prototype.map.call(grid.querySelectorAll(".card"), function (c) { return c; });
		var chosen = [];
		order(cards, function (c) { return +c.getAttribute("data-img"); }).forEach(function (c) {
			var im = +c.getAttribute("data-img"), p = +c.getAttribute("data-pid");
			if (chosen.length < need && used.indexOf(im) < 0 && usedP.indexOf(p) < 0) { chosen.push(c); used.push(im); usedP.push(p); }
		});
		if (chosen.length < need) return; // not enough candidates: keep the server's picks
		cards.forEach(function (c) { var w = c.parentNode.classList.contains("qd-cand") ? c.parentNode : c; w.hidden = true; });
		chosen.forEach(function (c) { var w = c.parentNode.classList.contains("qd-cand") ? c.parentNode : c; w.hidden = false; grid.appendChild(w); });
	});
	Array.prototype.forEach.call(document.querySelectorAll("img[data-qd-pool]"), function (img) {
		var pool = [], pick = null;
		try { pool = JSON.parse(img.getAttribute("data-qd-pool")); } catch (e) {}
		var free = function (x) { return used.indexOf(x.i) < 0; };
		pick = order(pool, function (x) { return x.i; }).filter(free)[0] || order(all.slice(), function (x) { return x.i; }).filter(free)[0];
		if (!pick) return;
		img.removeAttribute("srcset");
		if (pick.ss) img.srcset = pick.ss;
		img.src = pick.s;
		used.push(pick.i);
	});
	try { localStorage.setItem("qd-seen", JSON.stringify(used)); } catch (e) {}
})();
</script>

<section class="sec wrap story sec-tight">
	<blockquote><?php echo esc_html( qd_opt( 'story_quote' ) ); ?></blockquote>
	<div>
		<?php foreach ( qd_lines( 'story_text' ) as $l ) : ?><p class="lede"><?php echo esc_html( implode( '|', $l ) ); ?></p><?php endforeach; ?>
		<?php if ( qd_opt( 'story_link' ) ) : ?><a class="link" href="<?php echo esc_url( home_url( qd_opt( 'story_link' ) ) ); ?>"><?php esc_html_e( 'Our story', 'queendor' ); ?></a><?php endif; ?>
	</div>
</section>
<?php
get_footer();
