<?php
/**
 * Una fonte, con le schede che la citano.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
while ( have_posts() ) :
	the_post();
	$id   = get_the_ID();
	$beni = ecomuseo_get_beni_della_fonte( $id );
	$righe = array(
		'Tipo'              => eco_fonte_meta( $id ) ? explode( ' · ', eco_fonte_meta( $id ) )[0] : '',
		'Autore o autrice'  => get_post_meta( $id, '_eco_autore', true ),
		'Anno'              => get_post_meta( $id, '_eco_anno', true ),
		'Editore o archivio' => get_post_meta( $id, '_eco_editore', true ),
		'Citazione'         => get_post_meta( $id, '_eco_citazione', true ),
	);
	$url = get_post_meta( $id, '_eco_url', true );
	?>
	<section class="pagehd band"><div class="wrap">
		<?php eco_crumb( array( array( 'Fonti', get_post_type_archive_link( 'eco_fonte' ) ), array( get_the_title(), null ) ) ); ?>
		<p class="kick">Fonte</p>
		<h1><?php the_title(); ?></h1>
	</div></section>
	<section class="band wrap">
		<dl class="facts" style="margin-top:0">
			<?php foreach ( $righe as $dt => $dd ) : ?>
				<?php if ( $dd ) : ?><dt><?php echo esc_html( $dt ); ?></dt><dd><?php echo esc_html( $dd ); ?></dd><?php endif; ?>
			<?php endforeach; ?>
		</dl>
		<?php if ( $url ) : ?><p style="margin-top:14px"><a href="<?php echo esc_url( $url ); ?>" rel="noopener">Apri il link</a></p><?php endif; ?>
		<?php if ( get_the_content() ) : ?><div class="entry" style="margin-top:24px"><?php the_content(); ?></div><?php endif; ?>
		<?php if ( $beni ) : ?>
			<h2 style="margin:40px 0 18px">Citata nelle schede</h2>
			<div class="grid"><?php foreach ( $beni as $b ) { eco_card_bene( $b->ID ); } ?></div>
		<?php endif; ?>
	</section>
	<?php
endwhile;
get_footer();
