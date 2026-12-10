<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id   = ecomuseo_block_target( $attributes, $block, 'eco_fonte' );
$beni = $id ? array_filter( ecomuseo_get_beni_della_fonte( $id ), static fn( $b ) => 'publish' === $b->post_status ) : array();
if ( ! $beni ) {
	echo ecomuseo_block_empty( 'Schede che citano la fonte: nessuna.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$html = ecomuseo_block_heading( $attributes, 'Citata nelle schede' ) . '<div class="grid">';
foreach ( $beni as $b ) {
	$html .= ecomuseo_card_bene( $b->ID );
}
echo ecomuseo_block_wrap( $html . '</div>', 'eco-fonte-beni' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
