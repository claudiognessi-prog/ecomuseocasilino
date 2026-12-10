<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$html = ecomuseo_block_heading( $attributes, 'Paesaggi patrimoniali' ) . '<ul class="eco-paesaggi">';
foreach ( ecomuseo_paesaggi() as $k => $p ) {
	$term  = get_term_by( 'slug', $k, 'eco_paesaggio' );
	$n     = $term ? (int) $term->count : 0;
	$html .= sprintf(
		'<li><a href="%1$s" style="--pc:%2$s"><span class="eco-paesaggio-ico">%3$s</span><b>Paesaggio %4$s</b><span class="small mute">%5$s</span></a></li>',
		esc_url( add_query_arg( 'paesaggio', $k, get_post_type_archive_link( 'eco_bene' ) ) ),
		esc_attr( ecomuseo_colore_paesaggio( $k ) ),
		ecomuseo_icona_paesaggio( $k, 30, ecomuseo_colore_paesaggio( $k ) ),
		esc_html( mb_strtolower( $p['nome'] ) ),
		esc_html( $n . ( 1 === $n ? ' bene' : ' beni' ) )
	);
}
echo ecomuseo_block_wrap( $html . '</ul>', 'eco-paesaggi-block' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
