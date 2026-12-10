<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$percorsi = get_posts(
	array(
		'post_type'      => 'eco_percorso',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, min( 48, (int) ( $attributes['numero'] ?? 3 ) ) ),
		'no_found_rows'  => true,
	)
);
if ( ! $percorsi ) {
	echo ecomuseo_block_empty( 'Elenco di percorsi: nessun percorso pubblicato.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$head  = ecomuseo_block_heading( $attributes, 'Percorsi' );
$link  = ! empty( $attributes['linkTutti'] ) ? '<a href="' . esc_url( get_post_type_archive_link( 'eco_percorso' ) ) . '">Tutti i percorsi</a>' : '';
$html  = ( $head || $link ) ? '<div class="sechd">' . $head . $link . '</div>' : '';
$html .= '<div class="grid">';
foreach ( $percorsi as $p ) {
	$html .= ecomuseo_card_percorso( $p->ID );
}
echo ecomuseo_block_wrap( $html . '</div>', 'eco-elenco' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
