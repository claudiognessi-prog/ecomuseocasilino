<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$p    = sanitize_key( $attributes['paesaggio'] ?? '' );
$q    = sanitize_title( $attributes['quartiere'] ?? '' );
$n    = max( 1, min( 48, (int) ( $attributes['numero'] ?? 4 ) ) );
$ord  = $attributes['ordine'] ?? 'recenti';
$args = array(
	'post_type'      => 'eco_bene',
	'post_status'    => 'publish',
	'posts_per_page' => $n,
	'no_found_rows'  => true,
	'orderby'        => 'titolo' === $ord ? 'title' : ( 'casuale' === $ord ? 'rand' : 'date' ),
	'order'          => 'titolo' === $ord ? 'ASC' : 'DESC',
);
$tax  = array();
if ( $p ) {
	$tax[] = array( 'taxonomy' => 'eco_paesaggio', 'field' => 'slug', 'terms' => $p );
}
if ( $q ) {
	$tax[] = array( 'taxonomy' => 'eco_quartiere', 'field' => 'slug', 'terms' => $q );
}
if ( $tax ) {
	$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
}
$beni = get_posts( $args );
if ( ! $beni ) {
	echo ecomuseo_block_empty( 'Elenco di beni: nessun bene con questi filtri.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}
$tutti = add_query_arg( array_filter( array( 'paesaggio' => $p, 'quartiere' => $q ) ), get_post_type_archive_link( 'eco_bene' ) );
$head  = ecomuseo_block_heading( $attributes, 'Dal patrimonio' );
$link  = ! empty( $attributes['linkTutti'] ) ? '<a href="' . esc_url( $tutti ) . '">Tutte le schede</a>' : '';
$html  = ( $head || $link ) ? '<div class="sechd">' . $head . $link . '</div>' : '';
$html .= '<div class="grid">';
foreach ( $beni as $b ) {
	$html .= ecomuseo_card_bene( $b->ID, $p );
}
echo ecomuseo_block_wrap( $html . '</div>', 'eco-elenco' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
