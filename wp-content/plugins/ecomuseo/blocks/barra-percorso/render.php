<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id       = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
$percorso = ecomuseo_req_percorso();
if ( ! $id || ! $percorso ) {
	echo ecomuseo_block_empty( 'Barra del percorso: compare solo quando si apre la scheda da un percorso.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$req_l = ecomuseo_req_lettura();
$tappe = ecomuseo_get_tappe( $percorso );
$pos   = null;
foreach ( $tappe as $i => $t ) {
	if ( (int) $t['bene'] === $id && ( ! $req_l || $t['paesaggio'] === $req_l ) ) {
		$pos = $i;
		break;
	}
}
if ( null === $pos ) {
	return;
}
$pv   = $tappe[ $pos - 1 ] ?? null;
$nx   = $tappe[ $pos + 1 ] ?? null;
$html = '<span>Percorso <a href="' . esc_url( get_permalink( $percorso ) ) . '">' . esc_html( get_the_title( $percorso ) ) . '</a> · tappa ' . esc_html( ( $pos + 1 ) . ' di ' . count( $tappe ) ) . '</span><span class="via-nav">';
if ( $pv ) {
	$html .= '<a href="' . esc_url( ecomuseo_link_lettura( $pv['bene'], $pv['paesaggio'], $percorso ) ) . '">‹ ' . esc_html( get_the_title( $pv['bene'] ) ) . '</a>';
}
if ( $nx ) {
	$html .= '<a href="' . esc_url( ecomuseo_link_lettura( $nx['bene'], $nx['paesaggio'], $percorso ) ) . '">' . esc_html( get_the_title( $nx['bene'] ) ) . ' ›</a>';
}
echo ecomuseo_block_wrap( '<nav class="via" aria-label="Percorso">' . $html . '</span></nav>', 'eco-barra-percorso' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
