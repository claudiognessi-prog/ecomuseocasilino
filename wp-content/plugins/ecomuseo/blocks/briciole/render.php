<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$id   = ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : ( is_singular() ? (int) get_queried_object_id() : 0 );
$type = $id ? get_post_type( $id ) : '';
$sezioni = array(
	'eco_bene'     => array( 'Patrimonio', get_post_type_archive_link( 'eco_bene' ) ),
	'eco_percorso' => array( 'Percorsi', get_post_type_archive_link( 'eco_percorso' ) ),
	'eco_fonte'    => array( 'Fonti', get_post_type_archive_link( 'eco_fonte' ) ),
	'eco_vincolo'  => array( 'Vincoli', null ),
);
$items = array();
if ( isset( $sezioni[ $type ] ) ) {
	if ( 'eco_vincolo' === $type ) {
		$items[] = array( 'Patrimonio', get_post_type_archive_link( 'eco_bene' ) );
	}
	$items[] = $sezioni[ $type ];
} elseif ( 'post' === $type && get_option( 'page_for_posts' ) ) {
	$items[] = array( 'News', get_permalink( get_option( 'page_for_posts' ) ) );
}
if ( $id ) {
	$items[] = array( get_the_title( $id ), null );
} elseif ( ecomuseo_is_editor_preview() ) {
	$items[] = array( 'Titolo della scheda', null );
}
echo ecomuseo_block_wrap( ecomuseo_crumb( $items ), 'eco-briciole' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
