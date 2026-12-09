<?php
/**
 * Un vincolo, con i beni che tutela.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
while ( have_posts() ) :
	the_post();
	$id   = get_the_ID();
	$tipo = wp_get_object_terms( $id, 'eco_tipo_vincolo', array( 'fields' => 'names' ) );
	$beni = ecomuseo_get_beni_del_vincolo( $id );
	$data = get_post_meta( $id, '_eco_data_verifica', true );
	$righe = array(
		'Norma'               => get_post_meta( $id, '_eco_norma', true ),
		'Provvedimento'       => get_post_meta( $id, '_eco_provvedimento', true ),
		'Ultima verifica'     => $data ? date_i18n( 'j F Y', strtotime( $data ) ) : '',
		'Fonte istituzionale' => get_post_meta( $id, '_eco_fonte_istituzionale', true ),
	);
	$url = get_post_meta( $id, '_eco_url_ufficiale', true );
	?>
	<section class="pagehd band"><div class="wrap">
		<?php eco_crumb( array( array( 'Patrimonio', get_post_type_archive_link( 'eco_bene' ) ), array( 'Vincoli', null ), array( get_the_title(), null ) ) ); ?>
		<p class="kick">Vincolo<?php echo ( $tipo && ! is_wp_error( $tipo ) ) ? ' ' . esc_html( mb_strtolower( implode( ', ', $tipo ) ) ) : ''; ?></p>
		<h1><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?><p><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
	</div></section>
	<section class="band wrap">
		<dl class="facts" style="margin-top:0">
			<?php foreach ( $righe as $dt => $dd ) : ?>
				<?php if ( $dd ) : ?><dt><?php echo esc_html( $dt ); ?></dt><dd><?php echo esc_html( $dd ); ?></dd><?php endif; ?>
			<?php endforeach; ?>
		</dl>
		<?php if ( $url ) : ?><p style="margin-top:14px"><a href="<?php echo esc_url( $url ); ?>" rel="noopener">Vai alla fonte ufficiale</a></p><?php endif; ?>
		<p class="disc"><?php echo esc_html( eco_disclaimer_vincoli() ); ?></p>
		<?php if ( $beni ) : ?>
			<h2 style="margin:40px 0 18px">Beni tutelati</h2>
			<div class="grid"><?php foreach ( $beni as $b ) { eco_card_bene( $b->ID ); } ?></div>
		<?php endif; ?>
	</section>
	<?php
endwhile;
get_footer();
