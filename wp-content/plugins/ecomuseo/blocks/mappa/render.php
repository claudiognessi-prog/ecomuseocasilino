<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$contenuto = $attributes['contenuto'] ?? 'auto';
$ctx_id    = ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : ( is_singular() ? (int) get_queried_object_id() : 0 );
$opts      = array(
	'label'    => 'Mappa del patrimonio',
	'labels'   => ! empty( $attributes['etichette'] ),
	'height'   => max( 200, min( 1200, (int) ( $attributes['altezza'] ?? 480 ) ) ),
	'nolegend' => isset( $attributes['legenda'] ) && ! $attributes['legenda'],
);

// In una scheda di bene: solo quel bene (salvo "tutti").
if ( 'auto' === $contenuto && $ctx_id && 'eco_bene' === get_post_type( $ctx_id ) ) {
	$geo           = ecomuseo_geojson( array( $ctx_id ) );
	$opts['label'] = 'Posizione del bene';
	$opts['nolegend'] = true;
	if ( ! $geo['features'] ) {
		echo ecomuseo_block_empty( 'Mappa: il bene non ha coordinate, sul sito la mappa non compare.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}
	echo ecomuseo_block_wrap( ecomuseo_map_html( $geo['features'], $opts ), 'eco-mappa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$args = array(
	'post_type'      => 'eco_bene',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'fields'         => 'ids',
	'no_found_rows'  => true,
);
$tax  = array();
if ( ! empty( $attributes['paesaggio'] ) ) {
	$tax[] = array( 'taxonomy' => 'eco_paesaggio', 'field' => 'slug', 'terms' => sanitize_key( $attributes['paesaggio'] ) );
}
if ( ! empty( $attributes['quartiere'] ) ) {
	$tax[] = array( 'taxonomy' => 'eco_quartiere', 'field' => 'slug', 'terms' => sanitize_title( $attributes['quartiere'] ) );
}
if ( $tax ) {
	$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
}
if ( $tax ) {
	$ids = get_posts( $args );
	$geo = $ids ? ecomuseo_geojson( $ids ) : array( 'features' => array() );
} else {
	$geo = ecomuseo_geojson();
}
if ( ! empty( $attributes['paesaggio'] ) ) {
	foreach ( $geo['features'] as &$f ) {
		$f['properties']['paesaggio'] = sanitize_key( $attributes['paesaggio'] );
		$f['properties']['url']       = ecomuseo_link_lettura( $f['properties']['id'], $f['properties']['paesaggio'] );
	}
	unset( $f );
}
$area = null;
if ( ! empty( $attributes['quartiere'] ) ) {
	$t    = get_term_by( 'slug', sanitize_title( $attributes['quartiere'] ), 'eco_quartiere' );
	$area = $t ? ecomuseo_quartiere_geometria( $t->term_id ) : null;
}
$opts['area'] = $area;
echo ecomuseo_block_wrap( ecomuseo_map_html( $geo['features'], $opts ), 'eco-mappa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
