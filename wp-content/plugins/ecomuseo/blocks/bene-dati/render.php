<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
if ( ! $id ) {
	echo ecomuseo_block_empty( 'Dati del bene: nessun bene.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$m     = static fn( $k ) => (string) get_post_meta( $id, $k, true );
$prev  = ecomuseo_paesaggio_prevalente( $id );
$email = $m( '_eco_email' );
$tel   = $m( '_eco_telefono' );
$righe = array();
if ( ecomuseo_quartieri_html( $id ) ) {
	$righe['Quartiere'] = ecomuseo_quartieri_html( $id, true );
}
foreach ( array( '_eco_indirizzo' => 'Indirizzo', '_eco_altri_nomi' => 'Altri nomi' ) as $k => $label ) {
	if ( $m( $k ) ) {
		$righe[ $label ] = esc_html( $m( $k ) );
	}
}
if ( '' !== $m( '_eco_lat' ) && '' !== $m( '_eco_lng' ) ) {
	$righe['Coordinate'] = esc_html( $m( '_eco_lat' ) . ', ' . $m( '_eco_lng' ) );
}
if ( $m( '_eco_web' ) ) {
	$righe['Sito'] = '<a href="' . esc_url( $m( '_eco_web' ) ) . '" rel="noopener">' . esc_html( $m( '_eco_web_label' ) ? $m( '_eco_web_label' ) : 'Sito web' ) . '</a>';
}
if ( $tel ) {
	$righe['Telefono'] = '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $tel ) ) . '">' . esc_html( $tel ) . '</a>';
}
if ( $email ) {
	$righe['Contatti'] = is_email( $email )
		? '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>'
		: '<a href="' . esc_url( $email ) . '" rel="noopener">Modulo di contatto</a>';
}
if ( $m( '_eco_orari' ) ) {
	$righe['Orari'] = nl2br( esc_html( $m( '_eco_orari' ) ) );
}
if ( $prev ) {
	$righe['Lettura prevalente'] = ecomuseo_icona_paesaggio( $prev, 14, ecomuseo_colore_paesaggio( $prev ) ) . ' ' . esc_html( ecomuseo_paesaggio_nome( $prev ) );
}
if ( ! $righe ) {
	echo ecomuseo_block_empty( 'Dati del bene: nessun dato compilato.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$html = '<dl class="facts">';
foreach ( $righe as $dt => $dd ) {
	$html .= '<dt>' . esc_html( $dt ) . '</dt><dd>' . $dd . '</dd>';
}
echo ecomuseo_block_wrap( $html . '</dl>', 'eco-bene-dati' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
