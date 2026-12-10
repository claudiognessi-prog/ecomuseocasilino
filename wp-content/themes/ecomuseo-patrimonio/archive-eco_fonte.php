<?php
/**
 * Archivio delle fonti, per tipo.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
?>
<section class="pagehd band"><div class="wrap">
	<?php eco_crumb( array( array( 'Fonti', null ) ) ); ?>
	<h1>Fonti</h1>
	<p>Libri, fotografie, documenti, film e testimonianze da cui nascono le schede del patrimonio.</p>
</div></section>
<section class="band wrap">
	<?php if ( have_posts() ) : ?>
		<div class="tbl"><table>
			<thead><tr><th>Fonte</th><th>Tipo, autore, anno</th></tr></thead>
			<tbody>
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<tr><td><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></td><td><?php echo esc_html( eco_fonte_meta( get_the_ID() ) ); ?></td></tr>
				<?php endwhile; ?>
			</tbody>
		</table></div>
		<?php the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) ); ?>
	<?php else : ?>
		<p class="empty-l">Nessuna fonte pubblicata.</p>
	<?php endif; ?>
</section>
<?php
get_footer();
