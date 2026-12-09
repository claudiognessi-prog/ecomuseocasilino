<?php
/**
 * Dati catalografici ICCD.
 *
 * La normativa ICCD da adottare (scheda A, PG, SI, BDI…) non è ancora scelta.
 * Qui c'è un insieme generico dei paragrafi più comuni, modificabile con il filtro
 * "ecomuseo_iccd_campi". Alcuni valori si ricavano da soli dal resto della scheda.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Campi ICCD: sigla => [paragrafo, etichetta, valore automatico (callable|null)].
 *
 * @return array<string, array{0:string, 1:string, 2:?callable}>
 */
function ecomuseo_iccd_campi() {
	$campi = array(
		'NCTN' => array( 'CD Codici', 'Numero di catalogo generale (NCTN)', null ),
		'ESC'  => array( 'CD Codici', 'Ente schedatore', null ),
		'ECP'  => array( 'CD Codici', 'Ente competente per tutela', null ),
		'OGT'  => array( 'OG Oggetto', 'Definizione dell\'oggetto', 'ecomuseo_iccd_auto_ogt' ),
		'OGN'  => array( 'OG Oggetto', 'Denominazione', 'ecomuseo_iccd_auto_ogn' ),
		'LCC'  => array( 'LC Localizzazione', 'Comune', static fn() => 'Roma' ),
		'LCL'  => array( 'LC Localizzazione', 'Località / quartiere', 'ecomuseo_iccd_auto_lcl' ),
		'LCI'  => array( 'LC Localizzazione', 'Indirizzo', static fn( $id ) => (string) get_post_meta( $id, '_eco_indirizzo', true ) ),
		'GPD'  => array( 'GP Georeferenziazione', 'Coordinate (WGS84)', 'ecomuseo_iccd_auto_gpd' ),
		'DTZG' => array( 'DT Cronologia', 'Fascia cronologica', null ),
		'DTM'  => array( 'DT Cronologia', 'Motivazione cronologia', null ),
		'AUTN' => array( 'AU Autore', 'Autore / ambito culturale', null ),
		'STCC' => array( 'CO Conservazione', 'Stato di conservazione', null ),
		'CDGG' => array( 'TU Condizione giuridica e vincoli', 'Vincoli', 'ecomuseo_iccd_auto_tu' ),
		'DO'   => array( 'DO Fonti e documenti', 'Fonti collegate', 'ecomuseo_iccd_auto_do' ),
		'CMPN' => array( 'CM Compilazione', 'Compilatore', null ),
		'CMPD' => array( 'CM Compilazione', 'Data di compilazione', null ),
	);
	return apply_filters( 'ecomuseo_iccd_campi', $campi );
}

function ecomuseo_iccd_auto_ogt( $id ) {
	$t = wp_get_object_terms( $id, 'eco_tipologia', array( 'fields' => 'names' ) );
	return implode( ', ', is_array( $t ) ? $t : array() );
}

function ecomuseo_iccd_auto_ogn( $id ) {
	return get_the_title( $id );
}

function ecomuseo_iccd_auto_lcl( $id ) {
	$t = wp_get_object_terms( $id, 'eco_quartiere', array( 'fields' => 'names' ) );
	return implode( ', ', is_array( $t ) ? $t : array() );
}

function ecomuseo_iccd_auto_gpd( $id ) {
	$lat = get_post_meta( $id, '_eco_lat', true );
	$lng = get_post_meta( $id, '_eco_lng', true );
	if ( '' === $lat || '' === $lng ) {
		return '';
	}
	$geo = get_post_meta( $id, '_eco_geometria', true );
	return trim( $lat . ', ' . $lng . ( $geo ? " ($geo)" : '' ) );
}

function ecomuseo_iccd_auto_tu( $id ) {
	$v = ecomuseo_get_vincoli( $id );
	if ( ! $v ) {
		return '';
	}
	return implode( '; ', wp_list_pluck( $v, 'post_title' ) );
}

function ecomuseo_iccd_auto_do( $id ) {
	$n = count( ecomuseo_ids( get_post_meta( $id, '_eco_fonte_ref' ) ) );
	return $n ? sprintf( '%d fonti collegate', $n ) : '';
}

/**
 * Valori ICCD di un bene: quelli scritti a mano vincono su quelli automatici.
 *
 * @return array<string, array{paragrafo:string, etichetta:string, valore:string, auto:bool}>
 */
function ecomuseo_get_iccd( $post_id ) {
	$salvati = (array) get_post_meta( $post_id, '_eco_iccd', true );
	$out     = array();
	foreach ( ecomuseo_iccd_campi() as $sigla => $def ) {
		$valore = isset( $salvati[ $sigla ] ) ? trim( (string) $salvati[ $sigla ] ) : '';
		$auto   = false;
		if ( '' === $valore && is_callable( $def[2] ) ) {
			$valore = (string) call_user_func( $def[2], $post_id );
			$auto   = '' !== $valore;
		}
		$out[ $sigla ] = array(
			'paragrafo' => $def[0],
			'etichetta' => $def[1],
			'valore'    => $valore,
			'auto'      => $auto,
		);
	}
	return $out;
}
