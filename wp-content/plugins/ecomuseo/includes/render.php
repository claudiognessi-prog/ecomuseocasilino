<?php
/**
 * Pezzi di pagina condivisi da blocchi e template: schede in elenco, chip,
 * mappe. Restituiscono HTML (non stampano).
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'ecomuseo_register_assets', 15 );
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'ecomuseo' );
		wp_enqueue_script( 'ecomuseo' );
	}
);

/**
 * Stile e script del patrimonio. Lo stile vale per tutto il sito (le schede
 * compaiono anche in pagine e articoli); Leaflet si carica solo dove c'è una mappa.
 */
function ecomuseo_register_assets() {
	if ( wp_style_is( 'ecomuseo', 'registered' ) ) {
		return;
	}
	wp_register_style( 'leaflet', ECOMUSEO_URL . 'assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
	wp_register_script( 'leaflet', ECOMUSEO_URL . 'assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
	wp_register_style( 'ecomuseo', ECOMUSEO_URL . 'assets/ecomuseo.css', array(), ECOMUSEO_VERSION );
	wp_register_script( 'ecomuseo', ECOMUSEO_URL . 'assets/ecomuseo.js', array(), ECOMUSEO_VERSION, true );
	$stili = array();
	foreach ( ecomuseo_stile_paesaggi() as $k => $s ) {
		$stili[ $k ] = array(
			'colore'  => $s['colore'],
			'viewbox' => $s['viewbox'],
			'path'    => $s['path'],
			'nome'    => ecomuseo_paesaggio_nome( $k ),
		);
	}
	wp_localize_script(
		'ecomuseo',
		'ecomuseoMappa',
		array(
			// Centro e zoom di partenza: il territorio tra Porta Maggiore e Centocelle.
			'center'   => array( 41.882, 12.548 ),
			'zoom'     => 14,
			'tiles'    => apply_filters( 'ecomuseo_tiles', apply_filters( 'eco_theme_tiles', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' ) ),
			'attrib'   => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
			'paesaggi' => $stili,
		)
	);
}

/**
 * Freccia della fisarmonica.
 */
function ecomuseo_chevron() {
	return '<svg class="ar" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
}

/**
 * Riquadro segnaposto quando manca la foto.
 */
function ecomuseo_placeholder( $label, $style = '' ) {
	return '<div class="ph" style="' . esc_attr( $style ) . '">' . esc_html( $label ) . '</div>';
}

/**
 * Immagine in evidenza o segnaposto.
 */
function ecomuseo_thumb( $post_id, $size = 'medium_large', $label = 'Foto', $style = '' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, $size, array( 'class' => 'thumb', 'alt' => '' ) );
	}
	return ecomuseo_placeholder( $label, $style );
}

/**
 * Chip dei paesaggi, con l'icona.
 *
 * @param string[] $slugs Paesaggi.
 * @param bool     $link  Collega all'archivio filtrato.
 */
function ecomuseo_chips_paesaggi( $slugs, $link = false ) {
	if ( ! $slugs ) {
		return '';
	}
	$out = '<div class="chips">';
	foreach ( $slugs as $s ) {
		$nome = ecomuseo_paesaggio_nome( $s );
		if ( ! $nome ) {
			continue;
		}
		$inner = ecomuseo_icona_paesaggio( $s, 14, ecomuseo_colore_paesaggio( $s ) ) . esc_html( $nome );
		$out  .= $link
			? '<a class="chip" href="' . esc_url( add_query_arg( 'paesaggio', $s, get_post_type_archive_link( 'eco_bene' ) ) ) . '">' . $inner . '</a>'
			: '<span class="chip">' . $inner . '</span>';
	}
	return $out . '</div>';
}

/**
 * Paesaggi assegnati a un oggetto (bene o percorso).
 *
 * @return string[]
 */
function ecomuseo_paesaggi_di( $post_id ) {
	if ( 'eco_bene' === get_post_type( $post_id ) ) {
		return array_keys( ecomuseo_get_letture_visibili( $post_id ) );
	}
	$t = wp_get_object_terms( $post_id, 'eco_paesaggio', array( 'fields' => 'slugs' ) );
	return is_wp_error( $t ) ? array() : $t;
}

/**
 * Letture da mostrare in scheda: pubblicate, oppure "in aggiornamento" con un testo.
 * I segnaposto vuoti non si mostrano.
 */
function ecomuseo_get_letture_visibili( $post_id ) {
	return array_filter(
		ecomuseo_get_letture( $post_id ),
		static fn( $l ) => ! ( 'in_aggiornamento' === $l['stato'] && '' === trim( wp_strip_all_tags( $l['testo'] ) ) )
	);
}

/**
 * Nomi dei quartieri di un bene, con o senza link.
 */
function ecomuseo_quartieri_html( $post_id, $link = false ) {
	$terms = wp_get_object_terms( $post_id, 'eco_quartiere' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$parts = array();
	foreach ( $terms as $t ) {
		$parts[] = $link ? '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>' : esc_html( $t->name );
	}
	return implode( ', ', $parts );
}

/**
 * Sottotipo (secondo livello della tipologia): "area verde urbana".
 */
function ecomuseo_sottotipo( $post_id ) {
	$p = explode( ' · ', ecomuseo_tipologia_label( $post_id ) );
	return $p[1] ?? $p[0];
}

/**
 * "Bibliografia · Ciavoni, 1998": tipo della fonte, autore e anno.
 */
function ecomuseo_fonte_meta( $fonte_id ) {
	$tipo  = wp_get_object_terms( $fonte_id, 'eco_tipo_fonte', array( 'fields' => 'names' ) );
	$parts = array();
	if ( $tipo && ! is_wp_error( $tipo ) ) {
		$parts[] = implode( ', ', $tipo );
	}
	$aa = trim( implode( ', ', array_filter( array( get_post_meta( $fonte_id, '_eco_autore', true ), get_post_meta( $fonte_id, '_eco_anno', true ) ) ) ) );
	if ( $aa ) {
		$parts[] = $aa;
	}
	return implode( ' · ', $parts );
}

/**
 * Avviso che accompagna sempre i vincoli.
 */
function ecomuseo_disclaimer_vincoli() {
	return apply_filters(
		'ecomuseo_disclaimer_vincoli',
		apply_filters(
			'eco_disclaimer_vincoli',
			'Le informazioni sui vincoli hanno valore divulgativo e non certificano lo stato giuridico del bene. Per i dati ufficiali fa fede la fonte istituzionale indicata in ciascun provvedimento.'
		)
	);
}

/**
 * Scheda di un bene in elenco. Con $paesaggio mostra la lettura corrispondente
 * e apre la scheda su quella lettura.
 */
function ecomuseo_card_bene( $post_id, $paesaggio = '' ) {
	$letture = ecomuseo_get_letture_visibili( $post_id );
	$l       = $paesaggio ? ( $letture[ $paesaggio ] ?? null ) : null;
	$n       = count( $letture );
	$url     = $l ? ecomuseo_link_lettura( $post_id, $paesaggio ) : get_permalink( $post_id );
	$tipo    = explode( ' · ', ecomuseo_tipologia_label( $post_id ) )[0];
	$prev    = $paesaggio ? $paesaggio : ecomuseo_paesaggio_prevalente( $post_id );
	$sotto   = ecomuseo_sottotipo( $post_id );
	ob_start();
	?>
	<a class="card" href="<?php echo esc_url( $url ); ?>">
		<?php echo ecomuseo_thumb( $post_id, 'medium_large', $tipo ? $tipo : 'Foto' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="bd">
			<div class="small mute"><?php echo ecomuseo_quartieri_html( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
			<?php if ( $l ) : ?>
				<div class="lt"><?php echo ecomuseo_icona_paesaggio( $paesaggio, 13, ecomuseo_colore_paesaggio( $paesaggio ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( ucfirst( ecomuseo_lettura_label( $paesaggio ) ) . ( $l['titolo'] ? ': ' . $l['titolo'] : '' ) ); ?></div>
				<p><?php echo esc_html( $l['abstract'] ); ?></p>
			<?php else : ?>
				<p><?php echo esc_html( get_the_excerpt( $post_id ) ); ?></p>
			<?php endif; ?>
			<div class="ft">
				<?php if ( $prev && ! $l ) : ?><span class="ft-ico"><?php echo ecomuseo_icona_paesaggio( $prev, 13, ecomuseo_colore_paesaggio( $prev ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><?php endif; ?>
				<?php echo esc_html( $n . ( 1 === $n ? ' lettura' : ' letture' ) . ( $sotto ? ' · ' . $sotto : '' ) ); ?>
			</div>
		</div>
	</a>
	<?php
	return ob_get_clean();
}

/**
 * Scheda di un percorso in elenco.
 */
function ecomuseo_card_percorso( $post_id ) {
	$tappe = ecomuseo_get_tappe( $post_id );
	$att   = ecomuseo_get_allegati( $post_id );
	ob_start();
	?>
	<a class="card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
		<?php echo ecomuseo_thumb( $post_id, 'medium_large', 'Foto rappresentativa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="bd">
			<?php echo ecomuseo_chips_paesaggi( ecomuseo_paesaggi_di( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
			<p><?php echo esc_html( get_the_excerpt( $post_id ) ); ?></p>
			<div class="ft"><?php echo esc_html( count( $tappe ) . ( 1 === count( $tappe ) ? ' tappa' : ' tappe' ) . ( $att ? ' · ' . count( $att ) . ' allegati' : '' ) ); ?></div>
		</div>
	</a>
	<?php
	return ob_get_clean();
}

/**
 * Mappa Leaflet. I dati viaggiano nel markup, lo script li disegna.
 *
 * @param array $features Feature GeoJSON (come da ecomuseo_geojson()).
 * @param array $opts     label, numbered, area, areas, labels, height (px).
 */
function ecomuseo_map_html( $features, $opts = array() ) {
	// Nell'anteprima dell'editor gli script non girano: un riquadro al posto della mappa.
	if ( function_exists( 'ecomuseo_is_editor_preview' ) && ecomuseo_is_editor_preview() ) {
		$n = count( $features );
		return '<div class="eco-map eco-map-ph" style="height:' . (int) ( $opts['height'] ?? 300 ) . 'px">' . esc_html( sprintf( 'Mappa: %d %s (visibile sul sito)', $n, 1 === $n ? 'bene' : 'beni' ) ) . '</div>';
	}
	wp_enqueue_style( 'leaflet' );
	wp_enqueue_script( 'leaflet' );
	wp_enqueue_style( 'ecomuseo' );
	wp_enqueue_script( 'ecomuseo' );
	$data  = array(
		'features' => array_values( $features ),
		'numbered' => ! empty( $opts['numbered'] ),
		'area'     => $opts['area'] ?? null,
		'areas'    => $opts['areas'] ?? array(),
		'labels'   => ! empty( $opts['labels'] ),
	);
	$style = ! empty( $opts['height'] ) ? ' style="height:' . (int) $opts['height'] . 'px"' : '';
	$html  = sprintf(
		'<div class="eco-map" role="region" aria-label="%s" data-map="%s"%s></div>',
		esc_attr( $opts['label'] ?? 'Mappa del territorio' ),
		esc_attr( wp_json_encode( $data ) ),
		$style
	);
	if ( empty( $features ) && empty( $opts['areas'] ) ) {
		$html .= '<p class="map-note">Nessun bene con coordinate da mostrare.</p>';
	} elseif ( empty( $opts['nolegend'] ) ) {
		$html .= ecomuseo_legenda_paesaggi();
	}
	return $html;
}

/**
 * Legenda dei pin.
 */
function ecomuseo_legenda_paesaggi() {
	$out = '<ul class="eco-legend" aria-label="Legenda dei paesaggi">';
	foreach ( ecomuseo_paesaggi() as $k => $p ) {
		$out .= '<li><span class="eco-legend-pin" style="background:' . esc_attr( ecomuseo_colore_paesaggio( $k ) ) . '">' . ecomuseo_icona_paesaggio( $k, 11, '#fff' ) . '</span>' . esc_html( $p['nome'] ) . '</li>';
	}
	return $out . '</ul>';
}

/**
 * Briciole di pane.
 *
 * @param array $items [ [testo, url|null], ... ].
 */
function ecomuseo_crumb( $items ) {
	$parts = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>' );
	foreach ( $items as $it ) {
		$parts[] = $it[1] ? '<a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : esc_html( $it[0] );
	}
	return '<nav class="crumb" aria-label="Sei qui">' . implode( ' / ', $parts ) . '</nav>';
}

/**
 * Scheda di un vincolo (dentro la scheda di un bene).
 *
 * @param int $vincolo_id Vincolo.
 * @param int $bene_id    Bene da cui si guarda (per contare gli altri beni tutelati).
 */
function ecomuseo_vincolo_card( $vincolo_id, $bene_id = 0 ) {
	$v     = get_post( $vincolo_id );
	$tipo  = wp_get_object_terms( $vincolo_id, 'eco_tipo_vincolo', array( 'fields' => 'names' ) );
	$altri = ecomuseo_get_beni_del_vincolo( $vincolo_id, $bene_id );
	$data  = get_post_meta( $vincolo_id, '_eco_data_verifica', true );
	$righe = array(
		'Norma'           => get_post_meta( $vincolo_id, '_eco_norma', true ),
		'Provvedimento'   => get_post_meta( $vincolo_id, '_eco_provvedimento', true ),
		'Ultima verifica' => $data ? date_i18n( 'j F Y', strtotime( $data ) ) : '',
		'Fonte ufficiale' => get_post_meta( $vincolo_id, '_eco_fonte_istituzionale', true ),
	);
	$url   = get_post_meta( $vincolo_id, '_eco_url_ufficiale', true );
	$html  = '<article>';
	if ( $tipo && ! is_wp_error( $tipo ) ) {
		$html .= '<span class="tp">' . esc_html( implode( ', ', $tipo ) ) . '</span>';
	}
	$html .= '<h3><a href="' . esc_url( get_permalink( $v ) ) . '">' . esc_html( get_the_title( $v ) ) . '</a></h3>';
	$html .= '<p>' . esc_html( $v->post_excerpt ) . '</p><dl>';
	foreach ( array_filter( $righe ) as $dt => $dd ) {
		$html .= '<dt>' . esc_html( $dt ) . '</dt><dd>' . esc_html( $dd ) . '</dd>';
	}
	$html .= '</dl>';
	if ( $url ) {
		$html .= '<p class="small"><a href="' . esc_url( $url ) . '" rel="noopener">Vai alla fonte ufficiale</a></p>';
	}
	if ( $altri ) {
		$html .= '<p class="small mute">Vincolo condiviso con ' . esc_html( count( $altri ) . ( 1 === count( $altri ) ? ' altro bene' : ' altri beni' ) ) . '</p>';
	}
	return $html . '</article>';
}
