<?php
/**
 * Campi (post meta) dei tipi di contenuto, esposti anche in REST.
 *
 * Le chiavi iniziano con "_eco_" così non compaiono nel riquadro "Campi personalizzati".
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'ecomuseo_register_meta', 20 );

/**
 * Definizione dei campi semplici per tipo: chiave => [tipo, etichetta].
 */
function ecomuseo_campi_semplici() {
	return array(
		'eco_bene'    => array(
			'_eco_altri_nomi'           => array( 'string', 'Altri nomi' ),
			'_eco_indirizzo'            => array( 'string', 'Indirizzo' ),
			'_eco_lat'                  => array( 'number', 'Latitudine' ),
			'_eco_lng'                  => array( 'number', 'Longitudine' ),
			'_eco_geometria'            => array( 'string', 'Geometria' ),
			'_eco_geojson'              => array( 'string', 'Forma (GeoJSON)' ),
			'_eco_paesaggio_prevalente' => array( 'string', 'Lettura prevalente' ),
			'_eco_web'                  => array( 'string', 'Sito web' ),
			'_eco_web_label'            => array( 'string', 'Testo del link al sito' ),
			'_eco_telefono'             => array( 'string', 'Telefono' ),
			'_eco_email'                => array( 'string', 'Email' ),
			'_eco_orari'                => array( 'string', 'Orari e accessibilità' ),
		),
		'eco_fonte'   => array(
			'_eco_autore'    => array( 'string', 'Autore o autrice' ),
			'_eco_anno'      => array( 'string', 'Anno' ),
			'_eco_editore'   => array( 'string', 'Editore, archivio o produzione' ),
			'_eco_url'       => array( 'string', 'Link' ),
			'_eco_citazione' => array( 'string', 'Citazione bibliografica completa' ),
		),
		'eco_vincolo' => array(
			'_eco_norma'               => array( 'string', 'Norma di riferimento' ),
			'_eco_provvedimento'       => array( 'string', 'Provvedimento (estremi)' ),
			'_eco_data_verifica'       => array( 'string', 'Ultima verifica' ),
			'_eco_fonte_istituzionale' => array( 'string', 'Fonte istituzionale' ),
			'_eco_url_ufficiale'       => array( 'string', 'Link alla fonte ufficiale' ),
		),
	);
}

/**
 * Tipi di relazione tra beni: chiave => [etichetta diretta, etichetta inversa].
 * Le relazioni si scrivono su un solo bene e compaiono su entrambi.
 */
function ecomuseo_tipi_relazione() {
	return apply_filters(
		'ecomuseo_tipi_relazione',
		array(
			'contiene'     => array( 'contiene', 'è contenuto in' ),
			'contiene_tratto' => array( 'contiene un tratto di', 'attraversa' ),
			'comprende'    => array( 'comprende', 'fa parte di' ),
			'in_relazione' => array( 'in relazione con', 'in relazione con' ),
			'ricorda'      => array( 'ricorda', 'è ricordato da' ),
			'sostituisce'  => array( 'sorge al posto di', 'è stato sostituito da' ),
		)
	);
}

function ecomuseo_register_meta() {
	$auth = static function ( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	};

	foreach ( ecomuseo_campi_semplici() as $post_type => $campi ) {
		foreach ( $campi as $key => $def ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'          => $def[0],
					'description'   => $def[1],
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => $auth,
				)
			);
		}
	}

	// Letture del bene: una per paesaggio.
	register_post_meta(
		'eco_bene',
		'_eco_letture',
		array(
			'type'          => 'array',
			'single'        => true,
			'default'       => array(),
			'auth_callback' => $auth,
			'show_in_rest'  => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'paesaggio' => array( 'type' => 'string' ),
							'titolo'    => array( 'type' => 'string' ),
							'abstract'  => array( 'type' => 'string' ),
							'testo'     => array( 'type' => 'string' ),
							'stato'     => array( 'type' => 'string' ),
							'fonti'     => array(
								'type'  => 'array',
								'items' => array( 'type' => 'integer' ),
							),
							'galleria'  => array(
								'type'  => 'array',
								'items' => array( 'type' => 'integer' ),
							),
						),
					),
				),
			),
		)
	);

	// Vincoli collegati al bene (una riga per vincolo, per poter cercare all'inverso).
	register_post_meta(
		'eco_bene',
		'_eco_vincolo',
		array(
			'type'          => 'integer',
			'single'        => false,
			'show_in_rest'  => true,
			'auth_callback' => $auth,
		)
	);

	// Dati ICCD: oggetto libero, i campi sono definiti in iccd.php.
	register_post_meta(
		'eco_bene',
		'_eco_iccd',
		array(
			'type'          => 'object',
			'single'        => true,
			'default'       => array(),
			'auth_callback' => $auth,
			'show_in_rest'  => array(
				'schema' => array(
					'type'                 => 'object',
					'additionalProperties' => array( 'type' => 'string' ),
				),
			),
		)
	);

	// Tappe del percorso, nell'ordine di visualizzazione.
	register_post_meta(
		'eco_percorso',
		'_eco_tappe',
		array(
			'type'          => 'array',
			'single'        => true,
			'default'       => array(),
			'auth_callback' => $auth,
			'show_in_rest'  => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'bene'      => array( 'type' => 'integer' ),
							'paesaggio' => array( 'type' => 'string' ),
						),
					),
				),
			),
		)
	);

	register_post_meta(
		'eco_percorso',
		'_eco_allegati',
		array(
			'type'          => 'array',
			'single'        => true,
			'default'       => array(),
			'auth_callback' => $auth,
			'show_in_rest'  => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'id'          => array( 'type' => 'integer' ),
							'titolo'      => array( 'type' => 'string' ),
							'descrizione' => array( 'type' => 'string' ),
						),
					),
				),
			),
		)
	);
}

/**
 * Pulisce un elenco di letture arrivato dal modulo o dalla REST.
 *
 * @param array $raw Letture grezze (indicizzate o per paesaggio).
 * @return array Letture valide, nell'ordine dei paesaggi.
 */
function ecomuseo_sanitize_letture( $raw ) {
	$paesaggi = ecomuseo_paesaggi();
	$stati    = ecomuseo_stati_lettura();
	$by_key   = array();

	foreach ( (array) $raw as $k => $l ) {
		if ( ! is_array( $l ) ) {
			continue;
		}
		$p = isset( $l['paesaggio'] ) ? sanitize_key( $l['paesaggio'] ) : sanitize_key( (string) $k );
		if ( ! isset( $paesaggi[ $p ] ) ) {
			continue;
		}
		$lettura = array(
			'paesaggio' => $p,
			'titolo'    => sanitize_text_field( $l['titolo'] ?? '' ),
			'abstract'  => sanitize_textarea_field( $l['abstract'] ?? '' ),
			'testo'     => current_user_can( 'unfiltered_html' ) ? (string) ( $l['testo'] ?? '' ) : wp_kses_post( $l['testo'] ?? '' ),
			'stato'     => isset( $stati[ $l['stato'] ?? '' ] ) ? $l['stato'] : 'bozza',
			'fonti'     => ecomuseo_ids( $l['fonti'] ?? array() ),
			'galleria'  => ecomuseo_ids( $l['galleria'] ?? array() ),
		);
		// Una lettura senza titolo, abstract né testo non esiste.
		if ( '' === $lettura['titolo'] && '' === $lettura['abstract'] && '' === trim( wp_strip_all_tags( $lettura['testo'] ) ) ) {
			continue;
		}
		$by_key[ $p ] = $lettura;
	}

	$out = array();
	foreach ( array_keys( $paesaggi ) as $p ) {
		if ( isset( $by_key[ $p ] ) ) {
			$out[] = $by_key[ $p ];
		}
	}
	return $out;
}

/**
 * Elenco di ID interi positivi e unici da stringa "1,2,3" o array.
 */
function ecomuseo_ids( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
}

/**
 * Dopo ogni salvataggio delle letture (da admin o REST) allinea i dati derivati:
 * paesaggi del bene e indice inverso delle fonti.
 */
function ecomuseo_sync_letture( $post_id ) {
	$letture = ecomuseo_sanitize_letture( get_post_meta( $post_id, '_eco_letture', true ) );

	$paesaggi = array();
	$fonti    = array();
	foreach ( $letture as $l ) {
		if ( 'bozza' !== $l['stato'] ) {
			$paesaggi[] = $l['paesaggio'];
		}
		$fonti = array_merge( $fonti, $l['fonti'] );
	}
	wp_set_object_terms( $post_id, $paesaggi, 'eco_paesaggio' );

	delete_post_meta( $post_id, '_eco_fonte_ref' );
	foreach ( array_unique( $fonti ) as $f ) {
		add_post_meta( $post_id, '_eco_fonte_ref', $f );
	}
}

/**
 * Indice inverso delle tappe: quali beni attraversa un percorso.
 */
function ecomuseo_sync_tappe( $post_id ) {
	$tappe = (array) get_post_meta( $post_id, '_eco_tappe', true );
	delete_post_meta( $post_id, '_eco_tappa_bene' );
	$beni = array();
	foreach ( $tappe as $t ) {
		if ( ! empty( $t['bene'] ) ) {
			$beni[] = (int) $t['bene'];
		}
	}
	foreach ( array_unique( $beni ) as $b ) {
		add_post_meta( $post_id, '_eco_tappa_bene', $b );
	}
}

// Anche le modifiche via REST tengono allineati gli indici.
add_action(
	'rest_after_insert_eco_bene',
	static function ( $post ) {
		ecomuseo_sync_letture( $post->ID );
	}
);
add_action(
	'rest_after_insert_eco_percorso',
	static function ( $post ) {
		ecomuseo_sync_tappe( $post->ID );
	}
);
