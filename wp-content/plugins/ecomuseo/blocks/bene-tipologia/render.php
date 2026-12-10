<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
$t  = $id ? ecomuseo_tipologia_label( $id ) : '';
if ( '' === $t ) {
	echo ecomuseo_block_empty( 'Tipologia: non assegnata.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
echo ecomuseo_block_wrap( '<p class="kick">' . esc_html( $t ) . '</p>', 'eco-tipologia' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
