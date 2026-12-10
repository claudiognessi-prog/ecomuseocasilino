<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id      = ecomuseo_block_target( $attributes, $block, 'eco_bene' );
$vincoli = $id ? ecomuseo_get_vincoli( $id ) : array();
if ( ! $vincoli ) {
	echo ecomuseo_block_empty( 'Vincoli: il bene non ha vincoli collegati, sul sito questa sezione non compare.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
ob_start();
echo ecomuseo_block_heading( $attributes, 'Vincoli' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
if ( ! empty( $attributes['sottotitolo'] ) ) {
	echo '<p class="mute">' . esc_html( $attributes['sottotitolo'] ) . '</p>';
}
echo '<div class="vinc">';
foreach ( $vincoli as $v ) {
	echo ecomuseo_vincolo_card( $v->ID, $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
echo '</div><p class="disc">' . esc_html( ecomuseo_disclaimer_vincoli() ) . '</p>';
echo ecomuseo_block_wrap( ob_get_clean(), 'eco-vincoli' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
