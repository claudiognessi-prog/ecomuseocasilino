<?php
/**
 * Funzioni di supporto per i template.
 *
 * @package Ecomuseo_Patrimonio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Freccia della fisarmonica.
 */
function eco_chevron() {
	return '<svg class="ar" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
}

/**
 * Riquadro segnaposto quando manca la foto.
 */
function eco_placeholder( $label, $style = '' ) {
	return '<div class="ph" style="' . esc_attr( $style ) . '">' . esc_html( $label ) . '</div>';
}

/**
 * Immagine in evidenza o segnaposto.
 */
function eco_thumb( $post_id, $size = 'eco-card', $label = 'Foto', $style = '' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, $size, array( 'class' => 'thumb', 'alt' => '' ) );
	}
	return eco_placeholder( $label, $style );
}

/**
 * Chip dei paesaggi.
 *
 * @param string[] $slugs Paesaggi.
 * @param bool     $link  Collega all'archivio filtrato.
 */
function eco_chips_paesaggi( $slugs, $link = false ) {
	if ( ! $slugs ) {
		return '';
	}
	$out = '<div class="chips">';
	foreach ( $slugs as $s ) {
		$nome = ecomuseo_paesaggio_nome( $s );
		if ( ! $nome ) {
			continue;
		}
		$out .= $link
			? '<a class="chip" href="' . esc_url( add_query_arg( 'paesaggio', $s, get_post_type_archive_link( 'eco_bene' ) ) ) . '">' . esc_html( $nome ) . '</a>'
			: '<span class="chip">' . esc_html( $nome ) . '</span>';
	}
	return $out . '</div>';
}

/**
 * Paesaggi di un percorso (slug).
 */
function eco_paesaggi_percorso( $percorso_id ) {
	$t = wp_get_object_terms( $percorso_id, 'eco_paesaggio', array( 'fields' => 'slugs' ) );
	return is_wp_error( $t ) ? array() : $t;
}

/**
 * Nomi dei quartieri di un bene, con o senza link.
 */
function eco_quartieri( $post_id, $link = false ) {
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
function eco_sottotipo( $post_id ) {
	$l = ecomuseo_tipologia_label( $post_id );
	$p = explode( ' · ', $l );
	return $p[1] ?? $p[0];
}

/**
 * Mappa Leaflet. I dati viaggiano nel markup, lo script li disegna.
 *
 * @param array $features Feature GeoJSON (come da ecomuseo_geojson()).
 * @param array $opts     label, numbered (bool), area (geometria da evidenziare), areas (contorni cliccabili), height.
 */
function eco_map( $features, $opts = array() ) {
	wp_enqueue_style( 'leaflet' );
	wp_enqueue_script( 'leaflet' );
	$data = array(
		'features' => array_values( $features ),
		'numbered' => ! empty( $opts['numbered'] ),
		'area'     => $opts['area'] ?? null,
		'areas'    => $opts['areas'] ?? array(),
		'labels'   => ! empty( $opts['labels'] ),
	);
	printf(
		'<div class="eco-map" role="region" aria-label="%s" data-map="%s"></div>',
		esc_attr( $opts['label'] ?? 'Mappa del territorio' ),
		esc_attr( wp_json_encode( $data ) )
	);
	if ( empty( $features ) ) {
		echo '<p class="map-note">Nessun bene con coordinate da mostrare.</p>';
	}
}

/**
 * Scheda di un bene in elenco. Con $paesaggio mostra la lettura corrispondente
 * e apre la scheda su quella lettura.
 */
function eco_card_bene( $post_id, $paesaggio = '' ) {
	$letture = ecomuseo_get_letture( $post_id );
	$l       = $paesaggio ? ( $letture[ $paesaggio ] ?? null ) : null;
	$n       = count( $letture );
	$url     = $l ? ecomuseo_link_lettura( $post_id, $paesaggio ) : get_permalink( $post_id );
	?>
	<a class="card" href="<?php echo esc_url( $url ); ?>">
		<?php echo eco_thumb( $post_id, 'eco-card', explode( ' · ', ecomuseo_tipologia_label( $post_id ) )[0] ?: 'Foto' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="bd">
			<div class="small mute"><?php echo eco_quartieri( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
			<?php if ( $l ) : ?>
				<div class="lt"><?php echo esc_html( ucfirst( ecomuseo_lettura_label( $paesaggio ) ) . ( $l['titolo'] ? ': ' . $l['titolo'] : '' ) ); ?></div>
				<p><?php echo esc_html( $l['abstract'] ); ?></p>
			<?php else : ?>
				<p><?php echo esc_html( get_the_excerpt( $post_id ) ); ?></p>
			<?php endif; ?>
			<div class="ft"><?php echo esc_html( $n . ( 1 === $n ? ' lettura' : ' letture' ) . ( eco_sottotipo( $post_id ) ? ' · ' . eco_sottotipo( $post_id ) : '' ) ); ?></div>
		</div>
	</a>
	<?php
}

/**
 * Scheda di un percorso in elenco.
 */
function eco_card_percorso( $post_id ) {
	$tappe = ecomuseo_get_tappe( $post_id );
	$att   = ecomuseo_get_allegati( $post_id );
	?>
	<a class="card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
		<?php echo eco_thumb( $post_id, 'eco-card', 'Foto rappresentativa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="bd">
			<?php echo eco_chips_paesaggi( eco_paesaggi_percorso( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
			<p><?php echo esc_html( get_the_excerpt( $post_id ) ); ?></p>
			<div class="ft"><?php echo esc_html( count( $tappe ) . ' tappe' . ( $att ? ' · ' . count( $att ) . ' allegati' : '' ) ); ?></div>
		</div>
	</a>
	<?php
}

/**
 * Briciole di pane.
 *
 * @param array $items [ [testo, url|null], ... ].
 */
function eco_crumb( $items ) {
	$parts = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Home</a>' );
	foreach ( $items as $it ) {
		$parts[] = $it[1] ? '<a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : esc_html( $it[0] );
	}
	echo '<nav class="crumb" aria-label="Sei qui">' . implode( ' / ', $parts ) . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Menu di riserva quando non è stato creato il menu principale.
 */
function eco_menu_fallback() {
	$items = array();
	$sezioni = array(
		array( 'Patrimonio', get_post_type_archive_link( 'eco_bene' ), is_post_type_archive( 'eco_bene' ) || is_singular( 'eco_bene' ) ),
		array( 'Percorsi', get_post_type_archive_link( 'eco_percorso' ), is_post_type_archive( 'eco_percorso' ) || is_singular( 'eco_percorso' ) ),
		array( 'Quartieri', home_url( '/quartieri/' ), get_query_var( 'eco_quartieri' ) || is_tax( 'eco_quartiere' ) ),
	);
	foreach ( get_pages( array( 'parent' => 0, 'sort_column' => 'menu_order,post_title' ) ) as $p ) {
		$items[] = array( $p->post_title, get_permalink( $p ), is_page( $p->ID ) );
	}
	if ( get_option( 'page_for_posts' ) ) {
		$items[] = array( 'News', get_permalink( get_option( 'page_for_posts' ) ), is_home() );
	}
	echo '<ul>';
	foreach ( array_merge( $sezioni, $items ) as $it ) {
		if ( ! $it[1] ) {
			continue;
		}
		printf( '<li><a href="%s"%s>%s</a></li>', esc_url( $it[1] ), $it[2] ? ' aria-current="page"' : '', esc_html( $it[0] ) );
	}
	echo '</ul>';
}

/**
 * Le voci di menu del patrimonio si accendono anche sulle schede singole.
 */
add_filter(
	'nav_menu_css_class',
	static function ( $classes, $item ) {
		$map = array(
			'eco_bene'     => is_singular( 'eco_bene' ) || is_post_type_archive( 'eco_bene' ),
			'eco_percorso' => is_singular( 'eco_percorso' ) || is_post_type_archive( 'eco_percorso' ),
		);
		if ( 'post_type_archive' === $item->type && ! empty( $map[ $item->object ] ) ) {
			$classes[] = 'current-menu-item';
		}
		if ( ( get_query_var( 'eco_quartieri' ) || is_tax( 'eco_quartiere' ) ) && untrailingslashit( $item->url ) === untrailingslashit( home_url( '/quartieri' ) ) ) {
			$classes[] = 'current-menu-item';
		}
		return $classes;
	},
	10,
	2
);

/**
 * "Bibliografia · Ciavoni, 1998": tipo della fonte, autore e anno.
 */
function eco_fonte_meta( $fonte_id ) {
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
function eco_disclaimer_vincoli() {
	return apply_filters(
		'eco_disclaimer_vincoli',
		'Le informazioni sui vincoli hanno valore divulgativo e non certificano lo stato giuridico del bene. Per i dati ufficiali fa fede la fonte istituzionale indicata in ciascun provvedimento.'
	);
}
