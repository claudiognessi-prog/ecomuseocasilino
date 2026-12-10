<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id       = ecomuseo_block_target( $attributes, $block, 'eco_percorso' );
$allegati = $id ? ecomuseo_get_allegati( $id ) : array();
if ( ! $allegati ) {
	echo ecomuseo_block_empty( 'Allegati: il percorso non ha allegati, sul sito questa sezione non compare.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$html = ecomuseo_block_heading( $attributes, 'Allegati' ) . '<ul class="att">';
foreach ( $allegati as $a ) {
	if ( str_starts_with( $a['mime'], 'image/' ) ) {
		$media = wp_get_attachment_image( $a['id'], 'medium' );
	} elseif ( str_starts_with( $a['mime'], 'video/' ) ) {
		$media = '<video src="' . esc_url( $a['url'] ) . '" preload="metadata" muted></video>';
	} else {
		$ext   = strtoupper( (string) wp_check_filetype( $a['url'] )['ext'] );
		$media = ecomuseo_placeholder( $ext ? $ext : 'File' );
	}
	$html .= '<li>' . $media . '<div><a href="' . esc_url( $a['url'] ) . '"><b>' . esc_html( $a['titolo'] ) . '</b></a><div class="small mute">' . esc_html( $a['descrizione'] ) . '</div></div></li>';
}
echo ecomuseo_block_wrap( $html . '</ul>', 'eco-allegati' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
