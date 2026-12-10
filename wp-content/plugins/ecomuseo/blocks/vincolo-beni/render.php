<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id   = ecomuseo_block_target( $attributes, $block, 'eco_vincolo' );
$beni = $id ? array_filter( ecomuseo_get_beni_del_vincolo( $id ), static fn( $b ) => 'publish' === $b->post_status ) : array();
if ( ! $beni ) {
	echo ecomuseo_block_empty( 'Beni tutelati: nessun bene collegato a questo vincolo.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$html = ecomuseo_block_heading( $attributes, 'Beni tutelati' ) . '<div class="grid">';
foreach ( $beni as $b ) {
	$html .= ecomuseo_card_bene( $b->ID );
}
echo ecomuseo_block_wrap( $html . '</div>', 'eco-vincolo-beni' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
