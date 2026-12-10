<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id  = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
$rel = $id ? ecomuseo_get_relazioni( $id ) : array();
if ( ! $rel ) {
	echo ecomuseo_block_empty( 'Beni collegati: nessuna relazione, sul sito questa sezione non compare.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$html = ecomuseo_block_heading( $attributes, 'Beni collegati' ) . '<ul class="rel">';
foreach ( $rel as $r ) {
	$html .= '<li><a href="' . esc_url( get_permalink( $r['bene'] ) ) . '"><span>' . esc_html( $r['etichetta'] ) . '</span><b>' . esc_html( get_the_title( $r['bene'] ) ) . '</b></a></li>';
}
echo ecomuseo_block_wrap( $html . '</ul>', 'eco-collegati' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
