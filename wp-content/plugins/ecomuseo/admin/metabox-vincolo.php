<?php
/**
 * Riquadro del Vincolo.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes_eco_vincolo',
	static function () {
		add_meta_box( 'eco-vincolo', 'Dati del vincolo', 'ecomuseo_box_vincolo', 'eco_vincolo', 'normal', 'high' );
	}
);
add_action( 'save_post_eco_vincolo', 'ecomuseo_save_vincolo' );

/**
 * Per i vincoli l'estratto è la spiegazione in linguaggio piano.
 */
add_filter(
	'gettext',
	static function ( $t, $text, $domain ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'eco_vincolo' === $screen->post_type && 'default' === $domain && 'Excerpt' === $text ) {
			return 'Spiegazione in linguaggio piano';
		}
		return $t;
	},
	10,
	3
);

function ecomuseo_box_vincolo( $post ) {
	wp_nonce_field( 'ecomuseo_vincolo', 'ecomuseo_nonce' );
	$m = static fn( $k ) => (string) get_post_meta( $post->ID, $k, true );
	echo '<p class="description">Il vincolo è condiviso: si collega dai beni che tutela. Nel riquadro "Spiegazione in linguaggio piano" scrivi cosa comporta, in due o tre frasi. Sul sito compare con un avviso: le informazioni hanno valore divulgativo.</p>';
	echo '<table class="form-table eco-form"><tbody>';
	ecomuseo_field_row( 'eco[norma]', 'Norma di riferimento', $m( '_eco_norma' ), array( 'desc' => 'Es. D.Lgs. 42/2004, parte terza.' ) );
	ecomuseo_field_row( 'eco[provvedimento]', 'Provvedimento (estremi)', $m( '_eco_provvedimento' ), array( 'class' => 'large-text' ) );
	ecomuseo_field_row( 'eco[data_verifica]', 'Ultima verifica', $m( '_eco_data_verifica' ), array( 'type' => 'date' ) );
	ecomuseo_field_row( 'eco[fonte_istituzionale]', 'Fonte istituzionale', $m( '_eco_fonte_istituzionale' ), array( 'desc' => 'Es. Vincoli in Rete, Carta per la qualità, PTPR Lazio.' ) );
	ecomuseo_field_row( 'eco[url_ufficiale]', 'Link alla fonte ufficiale', $m( '_eco_url_ufficiale' ), array( 'type' => 'url', 'class' => 'large-text' ) );
	echo '</tbody></table>';

	$beni = ecomuseo_get_beni_del_vincolo( $post->ID );
	echo '<h4>Beni tutelati</h4>';
	if ( $beni ) {
		echo '<ul class="ul-disc">';
		foreach ( $beni as $b ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( get_edit_post_link( $b->ID ) ), esc_html( get_the_title( $b ) ) );
		}
		echo '</ul>';
	} else {
		echo '<p class="description">Nessun bene collegato. Collega il vincolo dalla scheda del bene, riquadro "Vincoli".</p>';
	}
}

function ecomuseo_save_vincolo( $post_id ) {
	if ( ecomuseo_can_save( $post_id, 'ecomuseo_vincolo' ) ) {
		ecomuseo_save_campi_semplici( $post_id, 'eco_vincolo' );
	}
}
