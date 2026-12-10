<?php
/**
 * I sei paesaggi e i termini di base.
 *
 * I paesaggi sono una tassonomia (eco_paesaggio) per poter filtrare archivi e
 * percorsi, ma l'elenco è fisso: ogni bene ha al massimo una lettura per paesaggio.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elenco dei paesaggi: slug => [nome, aggettivo femminile per "lettura ...").
 *
 * @return array<string, array{nome:string, lettura:string}>
 */
function ecomuseo_paesaggi() {
	$paesaggi = array(
		'antropologico' => array( 'nome' => 'Antropologico', 'lettura' => 'antropologica' ),
		'archeologico'  => array( 'nome' => 'Archeologico', 'lettura' => 'archeologica' ),
		'artistico'     => array( 'nome' => 'Artistico', 'lettura' => 'artistica' ),
		'naturalistico' => array( 'nome' => 'Naturalistico', 'lettura' => 'naturalistica' ),
		'storico'       => array( 'nome' => 'Storico', 'lettura' => 'storica' ),
		'urbanistico'   => array( 'nome' => 'Urbanistico', 'lettura' => 'urbanistica' ),
	);
	/**
	 * Permette di cambiare nomi o aggiungere paesaggi.
	 */
	return apply_filters( 'ecomuseo_paesaggi', $paesaggi );
}

/**
 * Nome di un paesaggio, o stringa vuota.
 */
function ecomuseo_paesaggio_nome( $slug ) {
	$p = ecomuseo_paesaggi();
	return isset( $p[ $slug ] ) ? $p[ $slug ]['nome'] : '';
}

/**
 * "lettura storica", "lettura archeologica"...
 */
function ecomuseo_lettura_label( $slug ) {
	$p = ecomuseo_paesaggi();
	return isset( $p[ $slug ] ) ? 'lettura ' . $p[ $slug ]['lettura'] : '';
}

/**
 * Stati di una lettura.
 */
function ecomuseo_stati_lettura() {
	return array(
		'pubblicata'       => 'Pubblicata',
		'in_aggiornamento' => 'Scheda in aggiornamento',
		'bozza'            => 'Bozza (non visibile)',
	);
}

/**
 * Crea i termini di base se mancano. Si può rilanciare senza danni.
 */
function ecomuseo_seed_terms() {
	foreach ( ecomuseo_paesaggi() as $slug => $p ) {
		if ( ! term_exists( $slug, 'eco_paesaggio' ) ) {
			wp_insert_term( $p['nome'], 'eco_paesaggio', array( 'slug' => $slug ) );
		}
	}

	$quartieri = array(
		'porta-maggiore' => 'Porta Maggiore',
		'pigneto'        => 'Pigneto',
		'prenestino'     => 'Prenestino',
		'collatino'      => 'Collatino',
		'casilino-23'    => 'Casilino 23 – Villa De Sanctis',
		'centocelle'     => 'Centocelle',
		'tor-pignattara' => 'Tor Pignattara',
		'quadraro'       => 'Quadraro vecchio',
		'alessandrino'   => 'Alessandrino',
	);
	foreach ( $quartieri as $slug => $nome ) {
		if ( ! term_exists( $slug, 'eco_quartiere' ) ) {
			wp_insert_term( $nome, 'eco_quartiere', array( 'slug' => $slug ) );
		}
	}

	$tipologie = array(
		'materiale'   => 'Bene materiale',
		'immateriale' => 'Bene immateriale',
	);
	foreach ( $tipologie as $slug => $nome ) {
		if ( ! term_exists( $slug, 'eco_tipologia' ) ) {
			wp_insert_term( $nome, 'eco_tipologia', array( 'slug' => $slug ) );
		}
	}

	$tipi_fonte = array( 'Bibliografia', 'Fotografia', 'Documento', 'Filmografia', 'Archivio', 'Fonte orale', 'Sitografia' );
	foreach ( $tipi_fonte as $nome ) {
		if ( ! term_exists( $nome, 'eco_tipo_fonte' ) ) {
			wp_insert_term( $nome, 'eco_tipo_fonte' );
		}
	}

	$tipi_vincolo = array( 'Paesaggistico', 'Archeologico', 'Architettonico', 'Monumentale', 'Urbanistico' );
	foreach ( $tipi_vincolo as $nome ) {
		if ( ! term_exists( $nome, 'eco_tipo_vincolo' ) ) {
			wp_insert_term( $nome, 'eco_tipo_vincolo' );
		}
	}
}
