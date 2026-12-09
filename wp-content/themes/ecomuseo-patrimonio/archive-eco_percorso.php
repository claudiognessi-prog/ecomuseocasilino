<?php
/**
 * Elenco dei percorsi.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
?>
<section class="pagehd band"><div class="wrap">
	<?php eco_crumb( array( array( 'Percorsi', null ) ) ); ?>
	<h1>Percorsi</h1>
	<p>I percorsi sono il frutto di attività di partecipazione: insiemi di tappe senza una sequenza obbligata. Ogni tappa è una lettura di un bene, coerente con i paesaggi del percorso. La passeggiata patrimoniale li attraversa dal vivo, secondo la sensibilità di chi la guida.</p>
</div></section>
<section class="band wrap">
	<?php if ( have_posts() ) : ?>
		<div class="grid">
			<?php
			while ( have_posts() ) :
				the_post();
				eco_card_percorso( get_the_ID() );
			endwhile;
			?>
		</div>
		<?php the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) ); ?>
	<?php else : ?>
		<p class="empty-l">Nessun percorso pubblicato.</p>
	<?php endif; ?>
</section>
<?php
get_footer();
