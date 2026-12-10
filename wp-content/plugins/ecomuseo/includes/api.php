<?php
/**
 * Funzioni per i template del tema. Il tema usa solo queste, non le chiavi meta.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Letture di un bene, indicizzate per paesaggio.
 *
 * @param int  $post_id   Bene.
 * @param bool $pubbliche Escludi le bozze.
 * @return array<string, array>
 */
function ecomuseo_get_letture( $post_id, $pubbliche = true ) {
	$out = array();
	foreach ( ecomuseo_sanitize_letture( get_post_meta( $post_id, '_eco_letture', true ) ) as $l ) {
		if ( $pubbliche && 'bozza' === $l['stato'] ) {
			continue;
		}
		$out[ $l['paesaggio'] ] = $l;
	}
	return $out;
}

/**
 * Una lettura, o null.
 */
function ecomuseo_get_lettura( $post_id, $paesaggio, $pubbliche = true ) {
	$l = ecomuseo_get_letture( $post_id, $pubbliche );
	return $l[ $paesaggio ] ?? null;
}

/**
 * Paesaggio della lettura prevalente: quello scelto, altrimenti la prima lettura.
 */
function ecomuseo_paesaggio_prevalente( $post_id ) {
	$letture = ecomuseo_get_letture( $post_id );
	$scelto  = (string) get_post_meta( $post_id, '_eco_paesaggio_prevalente', true );
	if ( $scelto && isset( $letture[ $scelto ] ) ) {
		return $scelto;
	}
	return $letture ? (string) array_key_first( $letture ) : '';
}

/**
 * "Bene materiale · area verde urbana", dalla tassonomia delle tipologie.
 */
function ecomuseo_tipologia_label( $post_id ) {
	$terms = wp_get_object_terms( $post_id, 'eco_tipologia' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$madri = array();
	$figlie = array();
	foreach ( $terms as $t ) {
		if ( $t->parent ) {
			$figlie[] = mb_strtolower( $t->name );
			$p        = get_term( $t->parent, 'eco_tipologia' );
			if ( $p && ! is_wp_error( $p ) ) {
				$madri[ $p->term_id ] = $p->name;
			}
		} else {
			$madri[ $t->term_id ] = $t->name;
		}
	}
	return trim( implode( ', ', $madri ) . ( $figlie ? ' · ' . implode( ', ', $figlie ) : '' ), ' ·' );
}

/**
 * Tappe di un percorso, nell'ordine scelto in redazione.
 *
 * Ogni tappa ha: bene (ID), paesaggio, stato ("pubblicata" o "in_aggiornamento").
 * Una tappa è "in aggiornamento" se il bene non è pubblicato o la lettura non è
 * ancora pubblicata: il pubblico la vede con l'etichetta "Scheda in aggiornamento".
 *
 * @return array<int, array{bene:int, paesaggio:string, stato:string}>
 */
function ecomuseo_get_tappe( $percorso_id ) {
	$out = array();
	foreach ( (array) get_post_meta( $percorso_id, '_eco_tappe', true ) as $t ) {
		$bene = absint( $t['bene'] ?? 0 );
		$p    = sanitize_key( $t['paesaggio'] ?? '' );
		if ( ! $bene || ! get_post( $bene ) ) {
			continue;
		}
		$lettura = ecomuseo_get_lettura( $bene, $p, false );
		$stato   = ( 'publish' === get_post_status( $bene ) && $lettura && 'pubblicata' === $lettura['stato'] )
			? 'pubblicata'
			: 'in_aggiornamento';
		$out[]   = array(
			'bene'      => $bene,
			'paesaggio' => $p,
			'stato'     => $stato,
		);
	}
	return $out;
}

/**
 * Allegati del percorso (video, registrazioni, mappe di comunità…).
 *
 * @return array<int, array{id:int, titolo:string, descrizione:string, url:string, mime:string}>
 */
function ecomuseo_get_allegati( $percorso_id ) {
	$out = array();
	foreach ( (array) get_post_meta( $percorso_id, '_eco_allegati', true ) as $a ) {
		$id = absint( $a['id'] ?? 0 );
		if ( ! $id || ! get_post( $id ) ) {
			continue;
		}
		$out[] = array(
			'id'          => $id,
			'titolo'      => ( $a['titolo'] ?? '' ) ?: get_the_title( $id ),
			'descrizione' => $a['descrizione'] ?? '',
			'url'         => (string) wp_get_attachment_url( $id ),
			'mime'        => (string) get_post_mime_type( $id ),
		);
	}
	return $out;
}

/**
 * Link alla scheda aperta su una lettura, eventualmente dentro un percorso.
 */
function ecomuseo_link_lettura( $bene_id, $paesaggio = '', $percorso_id = 0 ) {
	$url  = get_permalink( $bene_id );
	$args = array();
	if ( $paesaggio ) {
		$args['lettura'] = $paesaggio;
	}
	if ( $percorso_id ) {
		$args['percorso'] = (int) $percorso_id;
	}
	return $args ? add_query_arg( $args, $url ) . '#letture' : $url;
}

/**
 * Beni come GeoJSON, per le mappe.
 *
 * @param array $ids Limita a questi beni (vuoto = tutti i pubblicati).
 * @return array FeatureCollection.
 */
function ecomuseo_geojson( $ids = array() ) {
	$args = array(
		'post_type'      => 'eco_bene',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	);
	if ( $ids ) {
		$args['post__in'] = array_map( 'absint', $ids );
		// L'ordine conta solo per elenchi brevi (tappe); per le mappe grandi si evita FIELD().
		$args['orderby'] = count( $ids ) <= 50 ? 'post__in' : 'ID';
	}
	$features = array();
	foreach ( get_posts( $args ) as $b ) {
		$lat = get_post_meta( $b->ID, '_eco_lat', true );
		$lng = get_post_meta( $b->ID, '_eco_lng', true );
		if ( '' === $lat || '' === $lng ) {
			continue;
		}
		$geometry = null;
		$raw      = get_post_meta( $b->ID, '_eco_geojson', true );
		if ( $raw ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) && isset( $decoded['type'] ) ) {
				$geometry = 'Feature' === $decoded['type'] ? ( $decoded['geometry'] ?? null ) : $decoded;
			}
		}
		$features[] = array(
			'type'       => 'Feature',
			'geometry'   => array(
				'type'        => 'Point',
				'coordinates' => array( (float) $lng, (float) $lat ),
			),
			'properties' => array(
				'id'        => $b->ID,
				'titolo'    => get_the_title( $b ),
				'url'       => get_permalink( $b ),
				'tipologia' => ecomuseo_tipologia_label( $b->ID ),
				'paesaggi'  => array_keys( ecomuseo_get_letture( $b->ID ) ),
				'paesaggio' => ecomuseo_paesaggio_prevalente( $b->ID ),
				'forma'     => $geometry,
			),
		);
	}
	return array(
		'type'     => 'FeatureCollection',
		'features' => $features,
	);
}

/**
 * Filtri dell'archivio del patrimonio: ?paesaggio=storico&quartiere=pigneto&tipologia=materiale&s=...
 */
add_action(
	'pre_get_posts',
	static function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'eco_bene' ) || ( $q->is_search() && 'eco_bene' === $q->get( 'post_type' ) ) ) {
			$tax = array();
			foreach ( array(
				'paesaggio' => 'eco_paesaggio',
				'quartiere' => 'eco_quartiere',
				'tipologia' => 'eco_tipologia',
			) as $param => $taxonomy ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$val = isset( $_GET[ $param ] ) ? sanitize_title( wp_unslash( $_GET[ $param ] ) ) : '';
				if ( $val ) {
					$tax[] = array(
						'taxonomy' => $taxonomy,
						'field'    => 'slug',
						'terms'    => $val,
					);
				}
			}
			if ( $tax ) {
				$q->set( 'tax_query', $tax );
			}
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
			$q->set( 'posts_per_page', 24 );
		}
		if ( $q->is_post_type_archive( 'eco_percorso' ) || $q->is_post_type_archive( 'eco_fonte' ) ) {
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
		}
	}
);
