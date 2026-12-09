<?php
/**
 * Elenchi generici: news, categorie, ricerca.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
?>
<section class="pagehd band"><div class="wrap">
	<?php eco_crumb( array( array( is_home() ? 'News' : wp_strip_all_tags( get_the_archive_title() ), null ) ) ); ?>
	<h1><?php echo is_home() ? 'News' : ( is_search() ? 'Risultati per «' . esc_html( get_search_query() ) . '»' : wp_kses_post( get_the_archive_title() ) ); ?></h1>
	<?php the_archive_description( '<div class="mute">', '</div>' ); ?>
</div></section>
<section class="band wrap">
	<?php if ( have_posts() ) : ?>
		<div class="news">
			<?php
			while ( have_posts() ) :
				the_post();
				$cat = get_the_category();
				?>
				<article>
					<p class="kick"><?php echo esc_html( $cat ? $cat[0]->name : get_post_type_object( get_post_type() )->labels->singular_name ); ?> · <?php echo esc_html( get_the_date() ); ?></p>
					<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<p class="small"><?php echo esc_html( get_the_excerpt() ); ?></p>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) ); ?>
	<?php else : ?>
		<p class="empty-l">Nessun contenuto.</p>
	<?php endif; ?>
</section>
<?php
get_footer();
