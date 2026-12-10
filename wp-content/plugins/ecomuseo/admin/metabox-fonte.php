<?php
/**
 * Riquadro della Fonte.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes_eco_fonte',
	static function () {
		add_meta_box( 'eco-fonte', 'Dati della fonte', 'ecomuseo_box_fonte', 'eco_fonte', 'normal', 'high' );
	}
);
add_action( 'save_post_eco_fonte', 'ecomuseo_save_fonte' );

function ecomuseo_box_fonte( $post ) {
	wp_nonce_field( 'ecomuseo_fonte', 'ecomuseo_nonce' );
	$m = static fn( $k ) => (string) get_post_meta( $post->ID, $k, true );
	echo '<p class="description">Il titolo è il nome breve con cui la fonte compare nelle schede. Il tipo (bibliografia, fotografia, filmografia…) si sceglie a destra, e se ne possono aggiungere di nuovi.</p>';
	echo '<table class="form-table eco-form"><tbody>';
	ecomuseo_field_row( 'eco[autore]', 'Autore o autrice', $m( '_eco_autore' ) );
	ecomuseo_field_row( 'eco[anno]', 'Anno', $m( '_eco_anno' ), array( 'class' => 'small-text' ) );
	ecomuseo_field_row( 'eco[editore]', 'Editore, archivio o produzione', $m( '_eco_editore' ) );
	ecomuseo_field_row( 'eco[url]', 'Link', $m( '_eco_url' ), array( 'type' => 'url', 'class' => 'large-text' ) );
	ecomuseo_field_row(
		'eco[citazione]',
		'Citazione completa',
		$m( '_eco_citazione' ),
		array(
			'type' => 'textarea',
			'rows' => 3,
		)
	);
	echo '</tbody></table>';

	$beni = ecomuseo_get_beni_della_fonte( $post->ID );
	if ( $beni ) {
		echo '<h4>Citata nelle schede</h4><ul class="ul-disc">';
		foreach ( $beni as $b ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( get_edit_post_link( $b->ID ) ), esc_html( get_the_title( $b ) ) );
		}
		echo '</ul>';
	}
}

function ecomuseo_save_fonte( $post_id ) {
	if ( ecomuseo_can_save( $post_id, 'ecomuseo_fonte' ) ) {
		ecomuseo_save_campi_semplici( $post_id, 'eco_fonte' );
	}
}
