<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id = ecomuseo_block_target( $attributes, $block, 'eco_fonte' );
if ( ! $id ) {
	echo ecomuseo_block_empty( 'Dati della fonte: nessuna fonte.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$tipo  = wp_get_object_terms( $id, 'eco_tipo_fonte', array( 'fields' => 'names' ) );
$righe = array(
	'Tipo'               => ( $tipo && ! is_wp_error( $tipo ) ) ? implode( ', ', $tipo ) : '',
	'Autore o autrice'   => get_post_meta( $id, '_eco_autore', true ),
	'Anno'               => get_post_meta( $id, '_eco_anno', true ),
	'Editore o archivio' => get_post_meta( $id, '_eco_editore', true ),
	'Citazione'          => get_post_meta( $id, '_eco_citazione', true ),
);
$url   = get_post_meta( $id, '_eco_url', true );
$html  = '<dl class="facts">';
foreach ( array_filter( $righe ) as $dt => $dd ) {
	$html .= '<dt>' . esc_html( $dt ) . '</dt><dd>' . esc_html( $dd ) . '</dd>';
}
$html .= '</dl>';
if ( $url ) {
	$html .= '<p class="eco-link"><a href="' . esc_url( $url ) . '" rel="noopener">Apri il link</a></p>';
}
echo ecomuseo_block_wrap( $html, 'eco-fonte-dati' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
