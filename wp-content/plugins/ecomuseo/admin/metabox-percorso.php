<?php
/**
 * Riquadri del Percorso: tappe ordinabili e allegati.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_eco_percorso', 'ecomuseo_percorso_meta_boxes' );
add_action( 'save_post_eco_percorso', 'ecomuseo_save_percorso', 10, 2 );

function ecomuseo_percorso_meta_boxes() {
	add_meta_box( 'eco-tappe', 'Tappe', 'ecomuseo_box_tappe', 'eco_percorso', 'normal', 'high' );
	add_meta_box( 'eco-allegati', 'Allegati', 'ecomuseo_box_allegati', 'eco_percorso', 'normal', 'default' );
}

function ecomuseo_box_tappe( $post ) {
	wp_nonce_field( 'ecomuseo_percorso', 'ecomuseo_nonce' );
	$tappe = (array) get_post_meta( $post->ID, '_eco_tappe', true );
	$stato = array();
	foreach ( ecomuseo_get_tappe( $post->ID ) as $t ) {
		$stato[ $t['bene'] . '|' . $t['paesaggio'] ] = $t['stato'];
	}

	echo '<p class="description">Ogni tappa è la lettura di un bene. Non c\'è una sequenza obbligata: l\'ordine serve solo alla visualizzazione, trascina le righe per cambiarlo. Se la lettura non è ancora pubblicata, il pubblico vede la tappa con l\'etichetta "Scheda in aggiornamento".</p>';
	echo '<table class="widefat eco-repeater eco-sortable" data-name="eco_tappe"><thead><tr><th style="width:28px"></th><th>Bene</th><th style="width:24%">Lettura</th><th style="width:22%">Stato</th><th style="width:80px"></th></tr></thead><tbody>';
	$rows   = $tappe;
	$rows[] = array(
		'bene'      => 0,
		'paesaggio' => '',
		'_tpl'      => true,
	);
	foreach ( $rows as $i => $t ) {
		$tpl  = ! empty( $t['_tpl'] );
		$idx  = $tpl ? '__i__' : $i;
		$dis  = $tpl ? ' disabled' : '';
		$bene = (int) ( $t['bene'] ?? 0 );
		$p    = (string) ( $t['paesaggio'] ?? '' );
		echo '<tr class="' . ( $tpl ? 'eco-tpl' : '' ) . '"' . ( $tpl ? ' hidden' : '' ) . '>';
		echo '<td class="eco-handle" title="Trascina per riordinare"><span class="dashicons dashicons-menu" aria-hidden="true"></span></td>';
		echo '<td><select name="eco_tappe[' . esc_attr( $idx ) . '][bene]"' . $dis . '><option value="">Scegli un bene…</option>' . ecomuseo_options_posts( 'eco_bene', $bene ) . '</select></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<td><select name="eco_tappe[' . esc_attr( $idx ) . '][paesaggio]"' . $dis . '>';
		foreach ( ecomuseo_paesaggi() as $k => $pp ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $p, $k, false ), esc_html( $pp['nome'] ) );
		}
		echo '</select></td><td>';
		if ( ! $tpl && $bene ) {
			$lettura = ecomuseo_get_lettura( $bene, $p, false );
			if ( ! $lettura ) {
				echo '<span class="eco-warn">Lettura non ancora scritta</span>';
			} elseif ( 'pubblicata' === ( $stato[ $bene . '|' . $p ] ?? '' ) ) {
				echo '<span class="eco-ok">Pubblicata</span>';
			} else {
				echo '<span class="eco-warn">Scheda in aggiornamento</span>';
			}
			printf( ' · <a href="%s" target="_blank">apri</a>', esc_url( get_edit_post_link( $bene ) ) );
		}
		echo '</td><td><button type="button" class="button-link eco-row-remove">Rimuovi</button></td></tr>';
	}
	echo '</tbody></table><p><button type="button" class="button eco-row-add">Aggiungi tappa</button></p>';
	echo '<p class="description">I paesaggi del percorso si scelgono nel riquadro "Paesaggi" a destra: le tappe dovrebbero essere letture di quei paesaggi.</p>';
}

function ecomuseo_box_allegati( $post ) {
	$allegati = (array) get_post_meta( $post->ID, '_eco_allegati', true );
	echo '<p class="description">Video e registrazioni delle passeggiate, mappe di comunità, documenti. I file stanno nella libreria media.</p>';
	echo '<table class="widefat eco-repeater eco-sortable" data-name="eco_allegati"><thead><tr><th style="width:28px"></th><th style="width:30%">File</th><th>Titolo e descrizione</th><th style="width:80px"></th></tr></thead><tbody>';
	$rows   = $allegati;
	$rows[] = array(
		'id'          => 0,
		'titolo'      => '',
		'descrizione' => '',
		'_tpl'        => true,
	);
	foreach ( $rows as $i => $a ) {
		$tpl = ! empty( $a['_tpl'] );
		$idx = $tpl ? '__i__' : $i;
		$dis = $tpl ? ' disabled' : '';
		$id  = (int) ( $a['id'] ?? 0 );
		$nm  = 'eco_allegati[' . $idx . ']';
		echo '<tr class="' . ( $tpl ? 'eco-tpl' : '' ) . '"' . ( $tpl ? ' hidden' : '' ) . '>';
		echo '<td class="eco-handle"><span class="dashicons dashicons-menu" aria-hidden="true"></span></td>';
		echo '<td class="eco-media"><input type="hidden" class="eco-media-id" name="' . esc_attr( $nm ) . '[id]" value="' . esc_attr( $id ?: '' ) . '"' . $dis . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<span class="eco-media-name">' . esc_html( $id ? basename( (string) get_attached_file( $id ) ) : 'Nessun file' ) . '</span><br>';
		echo '<button type="button" class="button eco-media-pick">Scegli file</button></td>';
		echo '<td><input type="text" class="large-text" placeholder="Titolo" name="' . esc_attr( $nm ) . '[titolo]" value="' . esc_attr( $a['titolo'] ?? '' ) . '"' . $dis . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<textarea class="large-text" rows="2" placeholder="Descrizione" name="' . esc_attr( $nm ) . '[descrizione]"' . $dis . '>' . esc_textarea( $a['descrizione'] ?? '' ) . '</textarea></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<td><button type="button" class="button-link eco-row-remove">Rimuovi</button></td></tr>';
	}
	echo '</tbody></table><p><button type="button" class="button eco-row-add">Aggiungi allegato</button></p>';
}

function ecomuseo_save_percorso( $post_id, $post ) {
	if ( ! ecomuseo_can_save( $post_id, 'ecomuseo_percorso' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verificato sopra, pulito sotto.
	$paesaggi = ecomuseo_paesaggi();
	$tappe    = array();
	$raw      = isset( $_POST['eco_tappe'] ) && is_array( $_POST['eco_tappe'] ) ? wp_unslash( $_POST['eco_tappe'] ) : array();
	unset( $raw['__i__'] );
	foreach ( $raw as $t ) {
		$bene = absint( $t['bene'] ?? 0 );
		$p    = sanitize_key( $t['paesaggio'] ?? '' );
		if ( $bene && isset( $paesaggi[ $p ] ) && 'eco_bene' === get_post_type( $bene ) ) {
			$tappe[] = array(
				'bene'      => $bene,
				'paesaggio' => $p,
			);
		}
	}
	update_post_meta( $post_id, '_eco_tappe', $tappe );
	ecomuseo_sync_tappe( $post_id );

	$allegati = array();
	$raw      = isset( $_POST['eco_allegati'] ) && is_array( $_POST['eco_allegati'] ) ? wp_unslash( $_POST['eco_allegati'] ) : array();
	unset( $raw['__i__'] );
	foreach ( $raw as $a ) {
		$id = absint( $a['id'] ?? 0 );
		if ( $id && 'attachment' === get_post_type( $id ) ) {
			$allegati[] = array(
				'id'          => $id,
				'titolo'      => sanitize_text_field( $a['titolo'] ?? '' ),
				'descrizione' => sanitize_textarea_field( $a['descrizione'] ?? '' ),
			);
		}
	}
	update_post_meta( $post_id, '_eco_allegati', $allegati );
	// phpcs:enable
}
