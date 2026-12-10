<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$ctx_type = $block->context['postType'] ?? get_post_type();
$type     = 'eco_percorso' === $ctx_type ? 'eco_percorso' : 'eco_bene';
$id       = ecomuseo_block_target( $attributes, $block, $type );
$slugs    = $id ? ecomuseo_paesaggi_di( $id ) : array();
if ( ! $slugs ) {
	echo ecomuseo_block_empty( 'Paesaggi: nessuno da mostrare.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
echo ecomuseo_block_wrap( ecomuseo_chips_paesaggi( $slugs, ! empty( $attributes['link'] ) ), 'eco-chip-paesaggi' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
