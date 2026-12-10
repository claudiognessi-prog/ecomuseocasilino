<?php
/**
 * Funzioni usate dagli indici in PHP (archivi del patrimonio, quartieri).
 * Sono scorciatoie verso il plugin: markup e classi sono gli stessi dei blocchi.
 *
 * @package Ecomuseo_Patrimonio
 */

defined( 'ABSPATH' ) || exit;

function eco_chips_paesaggi( $slugs, $link = false ) {
	return ecomuseo_chips_paesaggi( $slugs, $link );
}

function eco_quartieri( $post_id, $link = false ) {
	return ecomuseo_quartieri_html( $post_id, $link );
}

function eco_sottotipo( $post_id ) {
	return ecomuseo_sottotipo( $post_id );
}

function eco_fonte_meta( $fonte_id ) {
	return ecomuseo_fonte_meta( $fonte_id );
}

function eco_map( $features, $opts = array() ) {
	echo ecomuseo_map_html( $features, $opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function eco_card_bene( $post_id, $paesaggio = '' ) {
	echo ecomuseo_card_bene( $post_id, $paesaggio ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function eco_card_percorso( $post_id ) {
	echo ecomuseo_card_percorso( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function eco_crumb( $items ) {
	echo ecomuseo_crumb( $items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
