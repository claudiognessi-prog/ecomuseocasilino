<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id       = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
$percorsi = $id ? array_filter( ecomuseo_get_percorsi_del_bene( $id ), static fn( $x ) => 'publish' === $x->post_status ) : array();
if ( ! $percorsi ) {
	echo ecomuseo_block_empty( 'Percorsi: il bene non è tappa di percorsi pubblicati, sul sito questa sezione non compare.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$html = ecomuseo_block_heading( $attributes, 'Percorsi' ) . '<div class="grid">';
foreach ( $percorsi as $p ) {
	$html .= ecomuseo_card_percorso( $p->ID );
}
echo ecomuseo_block_wrap( $html . '</div>', 'eco-bene-percorsi' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
