<?php
/**
 * Relazioni tra oggetti.
 *
 * - Bene ↔ bene: righe "_eco_rel" con valore "ID|tipo" sul bene da cui parte la
 *   relazione. Sul bene di arrivo la relazione si legge all'inverso, con l'etichetta
 *   inversa: si scrive una volta, compare su entrambe le schede.
 * - Bene → vincolo: righe "_eco_vincolo" (ID del vincolo).
 * - Bene → fonte: dentro le letture, con indice inverso "_eco_fonte_ref".
 * - Percorso → bene: dentro le tappe, con indice inverso "_eco_tappa_bene".
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Salva le relazioni dirette di un bene.
 *
 * @param int   $post_id   Bene.
 * @param array $relazioni [ ['bene' => int, 'tipo' => string], ... ].
 */
function ecomuseo_set_relazioni( $post_id, $relazioni ) {
	$tipi = ecomuseo_tipi_relazione();
	delete_post_meta( $post_id, '_eco_rel' );
	$seen = array();
	foreach ( (array) $relazioni as $r ) {
		$bene = absint( $r['bene'] ?? 0 );
		$tipo = sanitize_key( $r['tipo'] ?? '' );
		if ( ! $bene || $bene === (int) $post_id || ! isset( $tipi[ $tipo ] ) || 'eco_bene' !== get_post_type( $bene ) ) {
			continue;
		}
		$val = $bene . '|' . $tipo;
		if ( isset( $seen[ $val ] ) ) {
			continue;
		}
		$seen[ $val ] = true;
		add_post_meta( $post_id, '_eco_rel', $val );
	}
}

/**
 * Relazioni dirette, così come sono state scritte sul bene.
 *
 * @return array<int, array{bene:int, tipo:string}>
 */
function ecomuseo_get_relazioni_dirette( $post_id ) {
	$out = array();
	foreach ( (array) get_post_meta( $post_id, '_eco_rel' ) as $val ) {
		list( $bene, $tipo ) = array_pad( explode( '|', (string) $val, 2 ), 2, '' );
		$out[] = array(
			'bene' => (int) $bene,
			'tipo' => $tipo,
		);
	}
	return $out;
}

/**
 * Tutte le relazioni di un bene, dirette e inverse, pronte da mostrare.
 *
 * @param int  $post_id    Bene.
 * @param bool $solo_pubblici Solo beni pubblicati.
 * @return array<int, array{bene:int, tipo:string, etichetta:string, verso:string}>
 */
function ecomuseo_get_relazioni( $post_id, $solo_pubblici = true ) {
	global $wpdb;
	$tipi = ecomuseo_tipi_relazione();
	$out  = array();

	foreach ( ecomuseo_get_relazioni_dirette( $post_id ) as $r ) {
		if ( ! isset( $tipi[ $r['tipo'] ] ) ) {
			continue;
		}
		$out[] = $r + array(
			'etichetta' => $tipi[ $r['tipo'] ][0],
			'verso'     => 'diretta',
		);
	}

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_eco_rel' AND meta_value LIKE %s",
			$wpdb->esc_like( (int) $post_id . '|' ) . '%'
		)
	);
	foreach ( $rows as $row ) {
		$tipo = substr( $row->meta_value, strlen( (int) $post_id . '|' ) );
		if ( ! isset( $tipi[ $tipo ] ) ) {
			continue;
		}
		$out[] = array(
			'bene'      => (int) $row->post_id,
			'tipo'      => $tipo,
			'etichetta' => $tipi[ $tipo ][1],
			'verso'     => 'inversa',
		);
	}

	if ( $solo_pubblici ) {
		$out = array_values(
			array_filter(
				$out,
				static function ( $r ) {
					return 'publish' === get_post_status( $r['bene'] );
				}
			)
		);
	}
	return $out;
}

/**
 * Vincoli collegati a un bene.
 *
 * @return WP_Post[]
 */
function ecomuseo_get_vincoli( $bene_id ) {
	$ids = ecomuseo_ids( get_post_meta( $bene_id, '_eco_vincolo' ) );
	if ( ! $ids ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => 'eco_vincolo',
			'post__in'       => $ids,
			'orderby'        => 'post__in',
			'posts_per_page' => -1,
		)
	);
}

/**
 * Beni su cui grava un vincolo.
 *
 * @return WP_Post[]
 */
function ecomuseo_get_beni_del_vincolo( $vincolo_id, $escludi = 0 ) {
	return get_posts(
		array(
			'post_type'      => 'eco_bene',
			'posts_per_page' => -1,
			'post__not_in'   => array_filter( array( (int) $escludi ) ),
			'meta_query'     => array(
				array(
					'key'   => '_eco_vincolo',
					'value' => (int) $vincolo_id,
				),
			),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/**
 * Beni che citano una fonte.
 *
 * @return WP_Post[]
 */
function ecomuseo_get_beni_della_fonte( $fonte_id ) {
	return get_posts(
		array(
			'post_type'      => 'eco_bene',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'   => '_eco_fonte_ref',
					'value' => (int) $fonte_id,
				),
			),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/**
 * Percorsi che hanno il bene tra le tappe. Con $paesaggio, solo quelli in cui
 * la tappa è proprio quella lettura.
 *
 * @return WP_Post[]
 */
function ecomuseo_get_percorsi_del_bene( $bene_id, $paesaggio = '' ) {
	$percorsi = get_posts(
		array(
			'post_type'      => 'eco_percorso',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'   => '_eco_tappa_bene',
					'value' => (int) $bene_id,
				),
			),
		)
	);
	if ( ! $paesaggio ) {
		return $percorsi;
	}
	return array_values(
		array_filter(
			$percorsi,
			static function ( $p ) use ( $bene_id, $paesaggio ) {
				foreach ( ecomuseo_get_tappe( $p->ID ) as $t ) {
					if ( (int) $t['bene'] === (int) $bene_id && $t['paesaggio'] === $paesaggio ) {
						return true;
					}
				}
				return false;
			}
		)
	);
}
