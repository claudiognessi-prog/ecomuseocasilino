<?php
/**
 * Una news.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
while ( have_posts() ) :
	the_post();
	$news = get_option( 'page_for_posts' );
	?>
	<section class="pagehd band"><div class="wrap">
		<?php eco_crumb( array( array( 'News', $news ? get_permalink( $news ) : null ), array( get_the_title(), null ) ) ); ?>
		<p class="kick"><?php echo esc_html( get_the_date() ); ?></p>
		<h1><?php the_title(); ?></h1>
	</div></section>
	<article class="band wrap">
		<?php if ( has_post_thumbnail() ) : ?><p><?php the_post_thumbnail( 'eco-wide' ); ?></p><?php endif; ?>
		<div class="entry"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
