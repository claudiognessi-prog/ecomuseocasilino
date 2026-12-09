<?php
/**
 * Migrazione dei beni da Citadela (tipo "citadela-item") al modello dell'Ecomuseo.
 *
 * Lavora dentro lo stesso WordPress: legge i vecchi elementi direttamente dal
 * database (funziona anche se il plugin Citadela è disattivato) e crea i Beni.
 * Non modifica né cancella i vecchi elementi. Si può rilanciare: un elemento già
 * importato viene saltato, così le correzioni fatte nel frattempo restano.
 *
 * Mappatura:
 * - titolo, slug, stato, data, autore                → uguali
 * - riassunto (o sottotitolo)                         → Sintesi
 * - categoria "Paesaggio X" principale                → lettura X con il testo completo (stato della lettura: pubblicata)
 * - altre categorie "Paesaggio Y"                      → lettura Y "in aggiornamento", con il sottotitolo come abstract
 * - categorie "Percorsi: …"                           → Percorsi in bozza, con i beni come tappe
 * - località                                          → Quartieri (per nome; quelle che mancano vengono create)
 * - indirizzo, latitudine, longitudine                → nucleo comune (geometria: punto)
 * - immagine in evidenza, galleria (con didascalie)   → foto principale e galleria della lettura principale
 * - sito web, telefono, email, orari                  → nucleo comune
 * - caratteristiche (vincoli, accessibilità…)         → note di migrazione, visibili solo in redazione
 * - descrizione SEO di Yoast                          → copiata
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

const ECOMUSEO_MIGRA_LOTTO = 20;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'edit.php?post_type=eco_bene',
			'Importa da Citadela',
			'Importa da Citadela',
			'manage_options',
			'ecomuseo-migra-citadela',
			'ecomuseo_migra_pagina'
		);
	}
);

/**
 * ID dei vecchi elementi, in ordine.
 *
 * @return int[]
 */
function ecomuseo_migra_ids() {
	global $wpdb;
	return array_map(
		'intval',
		$wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'citadela-item' AND post_status IN ('publish','draft','pending','private','future') ORDER BY ID ASC" )
	);
}

/**
 * Termini di un oggetto letti dal database (anche se la tassonomia non è registrata).
 *
 * @return array<int, object{term_id:int, name:string}>
 */
function ecomuseo_migra_termini( $post_id, $taxonomy ) {
	global $wpdb;
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT t.term_id, t.name FROM {$wpdb->terms} t
			 JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
			 JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
			 WHERE tr.object_id = %d AND tt.taxonomy = %s ORDER BY t.name",
			$post_id,
			$taxonomy
		)
	);
}

function ecomuseo_migra_nome_termine( $term_id ) {
	global $wpdb;
	return (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->terms} WHERE term_id = %d", $term_id ) );
}

/**
 * "Paesaggio storico" → "storico", altrimenti "".
 */
function ecomuseo_migra_paesaggio( $nome ) {
	$nome = html_entity_decode( (string) $nome, ENT_QUOTES, 'UTF-8' );
	if ( ! preg_match( '/^\s*paesaggio\s+(\S+)/iu', $nome, $m ) ) {
		return '';
	}
	$slug = mb_strtolower( $m[1] );
	return isset( ecomuseo_paesaggi()[ $slug ] ) ? $slug : '';
}

/**
 * Quartiere corrispondente a una vecchia località (per nome), creato se manca.
 *
 * @param string $nome   Nome della località.
 * @param bool   $crea   Crea il termine se non c'è.
 * @return array{id:int, nuovo:bool}
 */
function ecomuseo_migra_quartiere( $nome, $crea = true ) {
	$nome  = html_entity_decode( $nome, ENT_QUOTES, 'UTF-8' );
	$norma = static function ( $s ) {
		$s = mb_strtolower( html_entity_decode( $s, ENT_QUOTES, 'UTF-8' ) );
		return trim( preg_replace( '/[\s\-–—]+/u', ' ', $s ) );
	};
	foreach ( get_terms( array( 'taxonomy' => 'eco_quartiere', 'hide_empty' => false ) ) as $t ) {
		if ( $norma( $t->name ) === $norma( $nome ) ) {
			return array( 'id' => (int) $t->term_id, 'nuovo' => false );
		}
	}
	if ( ! $crea ) {
		return array( 'id' => 0, 'nuovo' => true );
	}
	$r = wp_insert_term( $nome, 'eco_quartiere' );
	return array( 'id' => is_wp_error( $r ) ? 0 : (int) $r['term_id'], 'nuovo' => true );
}

/**
 * Prepara i dati di un vecchio elemento, senza scrivere nulla.
 */
function ecomuseo_migra_analizza( $old_id ) {
	$p    = get_post( $old_id );
	$meta = static fn( $k ) => get_post_meta( $old_id, $k, true );

	$categorie = ecomuseo_migra_termini( $old_id, 'citadela-item-category' );
	$paesaggi  = array();
	$percorsi  = array();
	foreach ( $categorie as $c ) {
		$pk = ecomuseo_migra_paesaggio( $c->name );
		if ( $pk ) {
			$paesaggi[] = $pk;
		} elseif ( preg_match( '/^\s*percors[oi]\s*:\s*(.+)$/iu', html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' ), $m ) ) {
			$percorsi[ (int) $c->term_id ] = trim( $m[1] );
		}
	}
	$paesaggi = array_values( array_unique( $paesaggi ) );

	// Paesaggio principale: la categoria principale di Yoast o quella in evidenza, se è un paesaggio.
	$principale = '';
	foreach ( array( '_yoast_wpseo_primary_citadela-item-category', '_citadela_featured_category' ) as $k ) {
		$pk = ecomuseo_migra_paesaggio( ecomuseo_migra_nome_termine( (int) $meta( $k ) ) );
		if ( $pk && in_array( $pk, $paesaggi, true ) ) {
			$principale = $pk;
			break;
		}
	}
	if ( ! $principale && $paesaggi ) {
		$principale = $paesaggi[0];
	}

	// Coordinate e indirizzo: campi nuovi di Citadela, poi il vecchio campo "map".
	$lat  = (string) $meta( '_citadela_latitude' );
	$lng  = (string) $meta( '_citadela_longitude' );
	$addr = (string) $meta( '_citadela_address' );
	$map  = $meta( '_citadela_map' );
	if ( is_array( $map ) ) {
		$lat  = $lat ? $lat : (string) ( $map['latitude'] ?? '' );
		$lng  = $lng ? $lng : (string) ( $map['longitude'] ?? '' );
		$addr = $addr ? $addr : (string) ( $map['address'] ?? '' );
	}
	$coord_ok = is_numeric( $lat ) && is_numeric( $lng ) && abs( (float) $lat - 41.88 ) < 0.5 && abs( (float) $lng - 12.55 ) < 0.5;

	return array(
		'old'        => $p,
		'bene'       => ecomuseo_migra_bene_di( $old_id ),
		'paesaggi'   => $paesaggi,
		'principale' => $principale,
		'percorsi'   => $percorsi,
		'localita'   => wp_list_pluck( ecomuseo_migra_termini( $old_id, 'citadela-item-location' ), 'name' ),
		'lat'        => $coord_ok ? (float) $lat : '',
		'lng'        => $coord_ok ? (float) $lng : '',
		'indirizzo'  => $addr,
		'sottotitolo' => trim( (string) ( $meta( '_citadela_subtitle' ) ? $meta( '_citadela_subtitle' ) : $meta( 'subtitle' ) ) ),
	);
}

/**
 * Crea il Bene da un vecchio elemento. Restituisce l'ID del bene (0 se fallisce).
 */
function ecomuseo_migra_elemento( $old_id ) {
	$a = ecomuseo_migra_analizza( $old_id );
	if ( $a['bene'] ) {
		return $a['bene'];
	}
	$p    = $a['old'];
	$meta = static fn( $k ) => get_post_meta( $old_id, $k, true );

	$sintesi = trim( $p->post_excerpt ) ? trim( $p->post_excerpt ) : $a['sottotitolo'];
	$testo   = (string) $p->post_content;

	$new_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'     => 'eco_bene',
				'post_title'    => $p->post_title,
				'post_name'     => $p->post_name,
				'post_status'   => $p->post_status,
				'post_date'     => $p->post_date,
				'post_date_gmt' => $p->post_date_gmt,
				'post_author'   => $p->post_author,
				'post_excerpt'  => $sintesi,
				'menu_order'    => $p->menu_order,
			)
		),
		true
	);
	if ( is_wp_error( $new_id ) ) {
		return 0;
	}
	update_post_meta( $new_id, '_eco_origine', $old_id );

	// Galleria, con le didascalie di Citadela portate sugli allegati che non ne hanno.
	$galleria = array();
	$gal      = $meta( '_citadela_gallery_images' );
	foreach ( is_array( $gal ) ? $gal : array() as $g ) {
		$gid = absint( is_array( $g ) ? ( $g['id'] ?? 0 ) : $g );
		if ( ! $gid || 'attachment' !== get_post_type( $gid ) ) {
			continue;
		}
		$galleria[] = $gid;
		$cap        = is_array( $g ) ? trim( (string) ( $g['caption'] ?? '' ) ) : '';
		if ( $cap && ! wp_get_attachment_caption( $gid ) ) {
			wp_update_post( array( 'ID' => $gid, 'post_excerpt' => $cap ) );
		}
	}

	// Letture.
	$letture = array();
	$abs     = $sintesi ? $sintesi : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $testo ) ), 40 );
	if ( $a['principale'] ) {
		$letture[ $a['principale'] ] = array(
			'paesaggio' => $a['principale'],
			'titolo'    => $a['sottotitolo'],
			'abstract'  => $abs,
			'testo'     => $testo,
			'stato'     => 'pubblicata',
			'fonti'     => array(),
			'galleria'  => $galleria,
		);
	} else {
		// Nessun paesaggio nella vecchia scheda: il testo resta in bozza, da assegnare a mano.
		$letture['storico'] = array(
			'paesaggio' => 'storico',
			'titolo'    => $a['sottotitolo'],
			'abstract'  => $abs,
			'testo'     => $testo,
			'stato'     => 'bozza',
			'fonti'     => array(),
			'galleria'  => $galleria,
		);
	}
	foreach ( $a['paesaggi'] as $pk ) {
		if ( isset( $letture[ $pk ] ) ) {
			continue;
		}
		$letture[ $pk ] = array(
			'paesaggio' => $pk,
			'titolo'    => '',
			'abstract'  => $a['sottotitolo'] ? $a['sottotitolo'] : $abs,
			'testo'     => '',
			'stato'     => 'in_aggiornamento',
			'fonti'     => array(),
			'galleria'  => array(),
		);
	}
	update_post_meta( $new_id, '_eco_letture', ecomuseo_sanitize_letture( $letture ) );
	if ( $a['principale'] ) {
		update_post_meta( $new_id, '_eco_paesaggio_prevalente', $a['principale'] );
	}
	ecomuseo_sync_letture( $new_id );

	// Nucleo comune.
	$campi = array(
		'_eco_indirizzo' => $a['indirizzo'],
		'_eco_lat'       => $a['lat'],
		'_eco_lng'       => $a['lng'],
		'_eco_geometria' => '' !== $a['lat'] ? 'punto' : '',
		'_eco_web'       => esc_url_raw( (string) $meta( '_citadela_web_url' ) ),
		'_eco_web_label' => (string) $meta( '_citadela_web_url_label' ),
		'_eco_telefono'  => (string) $meta( '_citadela_telephone' ),
		'_eco_email'     => $meta( '_citadela_show_email' ) ? (string) $meta( '_citadela_email' ) : '',
	);
	if ( $meta( '_citadela_show_opening_hours' ) ) {
		$giorni = array(
			'monday'    => 'Lunedì',
			'tuesday'   => 'Martedì',
			'wednesday' => 'Mercoledì',
			'thursday'  => 'Giovedì',
			'friday'    => 'Venerdì',
			'saturday'  => 'Sabato',
			'sunday'    => 'Domenica',
		);
		$righe = array();
		foreach ( $giorni as $en => $it ) {
			$v = trim( (string) $meta( '_citadela_opening_hours_' . $en ) );
			if ( '' !== $v ) {
				$righe[] = $it . ': ' . $v;
			}
		}
		$note_orari     = trim( (string) $meta( '_citadela_opening_hours_note' ) );
		$campi['_eco_orari'] = trim( implode( "\n", $righe ) . ( $note_orari ? "\n" . $note_orari : '' ) );
	}
	foreach ( $campi as $k => $v ) {
		if ( '' !== $v && null !== $v ) {
			update_post_meta( $new_id, $k, is_string( $v ) ? sanitize_textarea_field( $v ) : $v );
		}
	}

	// Caratteristiche libere (vincoli, accessibilità…): da sistemare a mano.
	$feat = trim( (string) $meta( 'features_search_string' ) );
	if ( $feat ) {
		$parti = array_map( 'trim', explode( ';', $feat ) );
		$righe = array();
		for ( $i = 0; $i < count( $parti ); $i += 2 ) {
			$v = $parti[ $i + 1 ] ?? '';
			if ( '' !== $parti[ $i ] || '' !== $v ) {
				$righe[] = $parti[ $i ] . ( '' !== $v && $v !== $parti[ $i ] ? ': ' . $v : '' );
			}
		}
		update_post_meta( $new_id, '_eco_note_migrazione', implode( "\n", $righe ) );
	}

	// Immagine e quartieri.
	$thumb = absint( $meta( '_thumbnail_id' ) );
	if ( $thumb && 'attachment' === get_post_type( $thumb ) ) {
		set_post_thumbnail( $new_id, $thumb );
	}
	$q = array();
	foreach ( $a['localita'] as $nome ) {
		$r = ecomuseo_migra_quartiere( $nome );
		if ( $r['id'] ) {
			$q[] = $r['id'];
		}
	}
	if ( $q ) {
		wp_set_object_terms( $new_id, $q, 'eco_quartiere' );
	}

	// SEO.
	foreach ( array( '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', '_yoast_wpseo_title' ) as $k ) {
		$v = $meta( $k );
		if ( $v ) {
			update_post_meta( $new_id, $k, $v );
		}
	}

	return (int) $new_id;
}

/**
 * Crea i percorsi dalle categorie "Percorsi: …" (in bozza). Un percorso già creato non si tocca.
 *
 * @return int Numero di percorsi creati.
 */
function ecomuseo_migra_percorsi() {
	global $wpdb;
	$creati = 0;
	$cats   = $wpdb->get_results(
		"SELECT t.term_id, t.name, tt.description FROM {$wpdb->terms} t
		 JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
		 WHERE tt.taxonomy = 'citadela-item-category' ORDER BY t.name"
	);
	foreach ( $cats as $c ) {
		if ( ! preg_match( '/^\s*percors[oi]\s*:\s*(.+)$/iu', html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' ), $m ) ) {
			continue;
		}
		$esiste = get_posts(
			array(
				'post_type'   => 'eco_percorso',
				'post_status' => 'any',
				'meta_key'    => '_eco_origine_termine', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => (int) $c->term_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'      => 'ids',
			)
		);
		if ( $esiste ) {
			continue;
		}
		$old_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT tr.object_id FROM {$wpdb->term_relationships} tr
				 JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				 JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				 WHERE tt.term_id = %d AND tt.taxonomy = 'citadela-item-category' AND p.post_type = 'citadela-item'
				 ORDER BY p.post_title",
				$c->term_id
			)
		);
		$tappe    = array();
		$paesaggi = array();
		foreach ( $old_ids as $oid ) {
			$bene = ecomuseo_migra_bene_di( (int) $oid );
			if ( ! $bene ) {
				continue;
			}
			$pk = ecomuseo_paesaggio_prevalente( $bene );
			if ( ! $pk ) {
				$l  = ecomuseo_get_letture( $bene, false );
				$pk = $l ? (string) array_key_first( $l ) : 'storico';
			}
			$tappe[]         = array( 'bene' => $bene, 'paesaggio' => $pk );
			$paesaggi[ $pk ] = ( $paesaggi[ $pk ] ?? 0 ) + 1;
		}
		$titolo = trim( $m[1] );
		$titolo = mb_strtoupper( mb_substr( $titolo, 0, 1 ) ) . mb_substr( $titolo, 1 );
		$pid    = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'eco_percorso',
					'post_title'   => $titolo,
					'post_status'  => 'draft',
					'post_excerpt' => wp_strip_all_tags( (string) $c->description ),
				)
			),
			true
		);
		if ( is_wp_error( $pid ) ) {
			continue;
		}
		update_post_meta( $pid, '_eco_origine_termine', (int) $c->term_id );
		update_post_meta( $pid, '_eco_tappe', $tappe );
		ecomuseo_sync_tappe( $pid );
		arsort( $paesaggi );
		wp_set_object_terms( $pid, array_slice( array_keys( $paesaggi ), 0, 2 ), 'eco_paesaggio' );
		++$creati;
	}
	return $creati;
}

/**
 * Pagina di amministrazione: anteprima e importazione a lotti.
 */
function ecomuseo_migra_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$ids    = ecomuseo_migra_ids();
	$totale = count( $ids );
	$url    = admin_url( 'edit.php?post_type=eco_bene&page=ecomuseo-migra-citadela' );

	echo '<div class="wrap"><h1>Importa i beni da Citadela</h1>';

	// Importazione in corso: un lotto per richiesta, poi la pagina riparte da sola.
	if ( isset( $_POST['ecomuseo_migra'] ) && check_admin_referer( 'ecomuseo_migra' ) ) {
		$da = absint( $_POST['da'] ?? 0 );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}
		wp_defer_term_counting( true );
		foreach ( array_slice( $ids, $da, ECOMUSEO_MIGRA_LOTTO ) as $oid ) {
			ecomuseo_migra_elemento( $oid );
		}
		wp_defer_term_counting( false );
		$fatti = min( $totale, $da + ECOMUSEO_MIGRA_LOTTO );
		if ( $fatti < $totale ) {
			printf( '<p>Importati %d elementi su %d. Continuo…</p>', (int) $fatti, (int) $totale );
			echo '<form method="post" id="eco-migra-continua">';
			wp_nonce_field( 'ecomuseo_migra' );
			printf( '<input type="hidden" name="ecomuseo_migra" value="1"><input type="hidden" name="da" value="%d">', (int) $fatti );
			echo '<p><button class="button button-primary">Continua</button></p></form>';
			echo '<script>document.getElementById("eco-migra-continua").submit();</script>';
			echo '</div>';
			return;
		}
		$percorsi = ecomuseo_migra_percorsi();
		flush_rewrite_rules();
		printf(
			'<div class="notice notice-success"><p>Importazione finita: %d elementi controllati, %d percorsi creati in bozza. <a href="%s">Vai ai beni</a> · <a href="%s">Vai ai percorsi</a></p></div>',
			(int) $totale,
			(int) $percorsi,
			esc_url( admin_url( 'edit.php?post_type=eco_bene' ) ),
			esc_url( admin_url( 'edit.php?post_type=eco_percorso' ) )
		);
	}

	if ( ! $totale ) {
		echo '<p>In questo sito non ci sono elementi di Citadela da importare.</p></div>';
		return;
	}

	// Anteprima.
	$righe     = array();
	$gia       = 0;
	$no_p      = array();
	$no_coord  = 0;
	$localita  = array();
	$cat_perc  = array();
	foreach ( $ids as $oid ) {
		$a = ecomuseo_migra_analizza( $oid );
		if ( $a['bene'] ) {
			++$gia;
		}
		if ( ! $a['paesaggi'] ) {
			$no_p[] = $a['old']->post_title;
		}
		if ( '' === $a['lat'] ) {
			++$no_coord;
		}
		foreach ( $a['localita'] as $l ) {
			$localita[ $l ] = ( $localita[ $l ] ?? 0 ) + 1;
		}
		foreach ( $a['percorsi'] as $tid => $nome ) {
			$cat_perc[ $nome ] = ( $cat_perc[ $nome ] ?? 0 ) + 1;
		}
		$righe[] = $a;
	}

	echo '<p>Lo strumento crea un <b>Bene</b> per ogni elemento di Citadela. I vecchi elementi non vengono modificati né cancellati. Se lo rilanci, gli elementi già importati vengono saltati.</p>';
	echo '<ul class="ul-disc">';
	printf( '<li><b>%d</b> elementi trovati, <b>%d</b> già importati.</li>', (int) $totale, (int) $gia );
	printf( '<li>Il testo va nella lettura del paesaggio principale; gli altri paesaggi diventano letture "in aggiornamento".</li>' );
	if ( $no_p ) {
		printf( '<li><b>%d</b> elementi senza paesaggio: il testo resta in una lettura storica in bozza, da assegnare a mano (%s).</li>', count( $no_p ), esc_html( implode( ', ', $no_p ) ) );
	}
	printf( '<li><b>%d</b> elementi senza coordinate valide: non compariranno sulla mappa finché non le aggiungi.</li>', (int) $no_coord );
	printf( '<li><b>%d</b> categorie "Percorsi: …" diventano percorsi <b>in bozza</b>, con i beni come tappe.</li>', count( $cat_perc ) );
	echo '</ul>';

	echo '<h2>Località → quartieri</h2><table class="widefat striped" style="max-width:640px"><thead><tr><th>Località di Citadela</th><th>Elementi</th><th>Quartiere</th></tr></thead><tbody>';
	ksort( $localita );
	foreach ( $localita as $nome => $n ) {
		$r = ecomuseo_migra_quartiere( $nome, false );
		printf( '<tr><td>%s</td><td>%d</td><td>%s</td></tr>', esc_html( $nome ), (int) $n, $r['id'] ? esc_html( get_term( $r['id'] )->name ) : '<em>nuovo quartiere</em>' );
	}
	echo '</tbody></table>';

	echo '<form method="post" style="margin:24px 0">';
	wp_nonce_field( 'ecomuseo_migra' );
	echo '<input type="hidden" name="ecomuseo_migra" value="1"><input type="hidden" name="da" value="0">';
	submit_button( $gia ? 'Importa gli elementi mancanti' : 'Importa ' . $totale . ' elementi', 'primary', 'submit', false );
	echo '</form>';

	echo '<h2>Anteprima</h2><table class="widefat striped"><thead><tr><th>Elemento</th><th>Stato</th><th>Lettura principale</th><th>Altri paesaggi</th><th>Quartieri</th><th>Mappa</th><th>Percorsi</th><th></th></tr></thead><tbody>';
	foreach ( $righe as $a ) {
		$altri = array_diff( $a['paesaggi'], array( $a['principale'] ) );
		printf(
			'<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%d</td><td>%s</td></tr>',
			esc_html( $a['old']->post_title ),
			esc_html( 'publish' === $a['old']->post_status ? 'pubblicato' : 'bozza' ),
			esc_html( $a['principale'] ? ecomuseo_paesaggio_nome( $a['principale'] ) : '—' ),
			esc_html( implode( ', ', array_map( 'ecomuseo_paesaggio_nome', $altri ) ) ),
			esc_html( implode( ', ', $a['localita'] ) ),
			'' !== $a['lat'] ? '✓' : '—',
			count( $a['percorsi'] ),
			$a['bene'] ? '<a href="' . esc_url( get_edit_post_link( $a['bene'] ) ) . '">già importato</a>' : ''
		);
	}
	echo '</tbody></table></div>';
}
