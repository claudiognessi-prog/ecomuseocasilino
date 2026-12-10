<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id = ecomuseo_block_target( $attributes, $block, 'eco_vincolo' );
if ( ! $id ) {
	echo ecomuseo_block_empty( 'Dati del vincolo: nessun vincolo.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$data  = get_post_meta( $id, '_eco_data_verifica', true );
$tipo  = wp_get_object_terms( $id, 'eco_tipo_vincolo', array( 'fields' => 'names' ) );
$righe = array(
	'Tipo'                => ( $tipo && ! is_wp_error( $tipo ) ) ? implode( ', ', $tipo ) : '',
	'Norma'               => get_post_meta( $id, '_eco_norma', true ),
	'Provvedimento'       => get_post_meta( $id, '_eco_provvedimento', true ),
	'Ultima verifica'     => $data ? date_i18n( 'j F Y', strtotime( $data ) ) : '',
	'Fonte istituzionale' => get_post_meta( $id, '_eco_fonte_istituzionale', true ),
);
$url  = get_post_meta( $id, '_eco_url_ufficiale', true );
$html = '<dl class="facts">';
foreach ( array_filter( $righe ) as $dt => $dd ) {
	$html .= '<dt>' . esc_html( $dt ) . '</dt><dd>' . esc_html( $dd ) . '</dd>';
}
$html .= '</dl>';
if ( $url ) {
	$html .= '<p class="eco-link"><a href="' . esc_url( $url ) . '" rel="noopener">Vai alla fonte ufficiale</a></p>';
}
$html .= '<p class="disc">' . esc_html( ecomuseo_disclaimer_vincoli() ) . '</p>';
echo ecomuseo_block_wrap( $html, 'eco-vincolo-dati' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
