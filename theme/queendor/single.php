<?php
/**
 * Single blog post.
 *
 * @package queendor
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'wrap page-wrap' ); ?>>
		<header class="page-hd"><p class="kicker"><?php echo esc_html( get_the_date() ); ?></p><h1><?php the_title(); ?></h1></header>
		<?php if ( has_post_thumbnail() ) : ?><figure class="post-hero"><?php the_post_thumbnail( 'qd-hero' ); ?></figure><?php endif; ?>
		<div class="prose"><?php the_content(); ?></div>
	</article>
	<?php
	if ( comments_open() || get_comments_number() ) {
		echo '<div class="wrap prose">';
		comments_template();
		echo '</div>';
	}
endwhile;
get_footer();
