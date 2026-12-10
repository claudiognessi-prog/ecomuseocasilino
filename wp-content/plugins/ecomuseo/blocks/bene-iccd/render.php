<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id   = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
$iccd = $id ? array_filter( ecomuseo_get_iccd( $id ), static fn( $c ) => '' !== $c['valore'] ) : array();
if ( ! $iccd ) {
	echo ecomuseo_block_empty( 'Dati ICCD: nessun dato.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$titolo = isset( $attributes['titolo'] ) && '' !== trim( $attributes['titolo'] ) ? $attributes['titolo'] : 'Dati catalografici ICCD';
$html   = '<details class="iccd"><summary>' . esc_html( $titolo ) . '</summary><div class="tbl"><table><thead><tr><th>Paragrafo</th><th>Campo</th><th>Contenuto</th></tr></thead><tbody>';
foreach ( $iccd as $sigla => $c ) {
	$html .= '<tr><td>' . esc_html( $c['paragrafo'] ) . '</td><td>' . esc_html( $c['etichetta'] ) . ' <span class="mute small">' . esc_html( $sigla ) . '</span></td><td>' . esc_html( $c['valore'] ) . '</td></tr>';
}
$html .= '</tbody></table></div><p class="small mute">La catalogazione ufficiale passa da SIGECweb.</p></details>';
echo ecomuseo_block_wrap( $html, 'eco-iccd' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
