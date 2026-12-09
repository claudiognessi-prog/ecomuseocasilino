<?php
/**
 * Pagine della parte informativa (L'Ecomuseo, Progetti, Contatti…).
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<section class="pagehd band"><div class="wrap">
		<?php eco_crumb( array( array( get_the_title(), null ) ) ); ?>
		<h1><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?><p><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
	</div></section>
	<article class="band wrap"><div class="entry"><?php the_content(); ?></div></article>
	<?php
endwhile;
get_footer();
