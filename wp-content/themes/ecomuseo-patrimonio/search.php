<?php
/**
 * Ricerca: dentro l'archivio del patrimonio usa il suo template.
 *
 * @package Ecomuseo_Patrimonio
 */

if ( 'eco_bene' === get_query_var( 'post_type' ) && eco_has_plugin() ) {
	require __DIR__ . '/archive-eco_bene.php';
	return;
}
require __DIR__ . '/index.php';
