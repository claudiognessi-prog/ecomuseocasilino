<?php
/**
 * Variabili: $attributes, $content, $block.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

$n_q  = (int) wp_count_terms( array( 'taxonomy' => 'eco_quartiere', 'hide_empty' => false ) );
$n_p  = (int) wp_count_posts( 'eco_percorso' )->publish;
$n_pa = count( ecomuseo_paesaggi() );
$html = sprintf(
	'<nav class="doors" aria-label="Tre porte sul patrimonio">
		<a class="door" href="%1$s"><div class="q">Cosa</div><h3>%2$s paesaggi</h3><p class="mute small">Antropologico, archeologico, artistico, naturalistico, storico, urbanistico: sei sguardi sullo stesso bene.</p></a>
		<a class="door" href="%3$s"><div class="q">Dove</div><h3>%4$s</h3><p class="mute small">Il patrimonio di ogni quartiere sulla mappa.</p></a>
		<a class="door" href="%5$s"><div class="q">Come</div><h3>%6$s</h3><p class="mute small">Itinerari nati dalla partecipazione, da attraversare con una passeggiata patrimoniale.</p></a>
	</nav>',
	esc_url( get_post_type_archive_link( 'eco_bene' ) ),
	esc_html( 6 === $n_pa ? 'Sei' : (string) $n_pa ),
	esc_url( home_url( '/quartieri/' ) ),
	esc_html( $n_q . ( 1 === $n_q ? ' quartiere' : ' quartieri' ) ),
	esc_url( get_post_type_archive_link( 'eco_percorso' ) ),
	esc_html( $n_p . ( 1 === $n_p ? ' percorso' : ' percorsi' ) )
);
echo ecomuseo_block_wrap( $html, 'eco-porte' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
