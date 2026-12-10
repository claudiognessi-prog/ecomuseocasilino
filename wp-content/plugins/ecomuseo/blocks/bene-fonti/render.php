<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id    = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
$fonti = array();
foreach ( $id ? ecomuseo_get_letture_visibili( $id ) : array() as $k => $l ) {
	foreach ( $l['fonti'] as $f ) {
		if ( 'publish' === get_post_status( $f ) ) {
			$fonti[ $f ][] = $k;
		}
	}
}
if ( ! $fonti ) {
	echo ecomuseo_block_empty( 'Fonti: nessuna fonte collegata, sul sito questa sezione non compare.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$html = ecomuseo_block_heading( $attributes, 'Fonti' ) . '<div class="tbl"><table><thead><tr><th>Fonte</th><th>Tipo</th><th>Lettura</th></tr></thead><tbody>';
foreach ( $fonti as $f => $ks ) {
	$html .= '<tr><td><a href="' . esc_url( get_permalink( $f ) ) . '">' . esc_html( get_the_title( $f ) ) . '</a></td><td>' . esc_html( ecomuseo_fonte_meta( $f ) ) . '</td><td>' . esc_html( implode( ', ', array_map( 'ecomuseo_paesaggio_nome', $ks ) ) ) . '</td></tr>';
}
echo ecomuseo_block_wrap( $html . '</tbody></table></div>', 'eco-fonti' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
