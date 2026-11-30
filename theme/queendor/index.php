<?php
/**
 * Fallback listing (blog, archives, search).
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap page-wrap">
	<header class="page-hd">
		<h1><?php
		if ( is_search() ) {
			/* translators: %s: search terms */
			printf( esc_html__( 'Results for “%s”', 'queendor' ), esc_html( get_search_query() ) );
		} elseif ( is_archive() ) {
			echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
		} elseif ( is_home() && ! is_front_page() ) {
			single_post_title();
		} else {
			esc_html_e( 'Journal', 'queendor' );
		}
		?></h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php while ( have_posts() ) : the_post(); ?>
				<article <?php post_class( 'post-item' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?><a class="ph" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'qd-card' ); ?></a><?php endif; ?>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p class="hint"><?php echo esc_html( get_the_date() ); ?></p>
					<?php the_excerpt(); ?>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
	<?php else : ?>
		<p class="lede"><?php esc_html_e( 'Nothing here yet.', 'queendor' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</div>
<?php
get_footer();
