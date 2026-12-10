<?php
/**
 * Riquadri della scheda Bene: nucleo comune, letture, beni collegati, vincoli, ICCD.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_eco_bene', 'ecomuseo_bene_meta_boxes' );
add_action( 'save_post_eco_bene', 'ecomuseo_save_bene', 10, 2 );

function ecomuseo_bene_meta_boxes() {
	add_meta_box( 'eco-nucleo', 'Nucleo comune', 'ecomuseo_box_nucleo', 'eco_bene', 'normal', 'high' );
	add_meta_box( 'eco-letture', 'Letture', 'ecomuseo_box_letture', 'eco_bene', 'normal', 'high' );
	add_meta_box( 'eco-relazioni', 'Beni collegati', 'ecomuseo_box_relazioni', 'eco_bene', 'normal', 'default' );
	add_meta_box( 'eco-vincoli', 'Vincoli', 'ecomuseo_box_vincoli', 'eco_bene', 'normal', 'default' );
	add_meta_box( 'eco-iccd', 'Dati catalografici ICCD', 'ecomuseo_box_iccd', 'eco_bene', 'normal', 'low' );
}

function ecomuseo_box_nucleo( $post ) {
	wp_nonce_field( 'ecomuseo_bene', 'ecomuseo_nonce' );
	$m = static fn( $k ) => (string) get_post_meta( $post->ID, $k, true );
	echo '<table class="form-table eco-form"><tbody>';
	ecomuseo_field_row(
		'excerpt',
		'Sintesi',
		$post->post_excerpt,
		array(
			'type' => 'textarea',
			'rows' => 2,
			'desc' => 'Una o due frasi: compare nelle schede in elenco, sulla mappa e in testa alla scheda.',
		)
	);
	ecomuseo_field_row( 'eco[altri_nomi]', 'Altri nomi', $m( '_eco_altri_nomi' ), array( 'desc' => 'Nomi popolari o storici, separati da virgola.' ) );
	ecomuseo_field_row( 'eco[indirizzo]', 'Indirizzo', $m( '_eco_indirizzo' ), array( 'class' => 'large-text' ) );
	ecomuseo_field_row(
		'eco[lat]',
		'Latitudine',
		$m( '_eco_lat' ),
		array(
			'type'  => 'number',
			'step'  => 'any',
			'class' => 'small-text eco-coord',
			'desc'  => 'Es. 41.87577. Punto di riferimento del bene sulla mappa.',
		)
	);
	ecomuseo_field_row(
		'eco[lng]',
		'Longitudine',
		$m( '_eco_lng' ),
		array(
			'type'  => 'number',
			'step'  => 'any',
			'class' => 'small-text eco-coord',
			'desc'  => 'Es. 12.54444.',
		)
	);

	$geo = $m( '_eco_geometria' );
	echo '<tr><th scope="row"><label for="eco-geometria">Geometria</label></th><td><select id="eco-geometria" name="eco[geometria]">';
	foreach ( array(
		''      => '—',
		'punto' => 'Punto',
		'linea' => 'Linea (strada, acquedotto…)',
		'area'  => 'Area (parco, complesso…)',
	) as $k => $v ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $geo, $k, false ), esc_html( $v ) );
	}
	echo '</select></td></tr>';

	ecomuseo_field_row(
		'eco[geojson]',
		'Forma (GeoJSON)',
		$m( '_eco_geojson' ),
		array(
			'type' => 'textarea',
			'rows' => 3,
			'desc' => 'Facoltativo, per linee e aree. Si può disegnare su geojson.io e incollare qui.',
		)
	);

	ecomuseo_field_row( 'eco[web]', 'Sito web', $m( '_eco_web' ), array( 'type' => 'url', 'class' => 'large-text' ) );
	ecomuseo_field_row( 'eco[web_label]', 'Testo del link al sito', $m( '_eco_web_label' ), array( 'desc' => 'Es. "Sito ufficiale della chiesa". Se vuoto: "Sito web".' ) );
	ecomuseo_field_row( 'eco[telefono]', 'Telefono', $m( '_eco_telefono' ) );
	ecomuseo_field_row( 'eco[email]', 'Email', $m( '_eco_email' ) );
	ecomuseo_field_row(
		'eco[orari]',
		'Orari e accessibilità',
		$m( '_eco_orari' ),
		array(
			'type' => 'textarea',
			'rows' => 3,
			'desc' => 'Facoltativo. Orari di apertura, visite su prenotazione, accessibilità.',
		)
	);

	$prev    = $m( '_eco_paesaggio_prevalente' );
	echo '<tr><th scope="row"><label for="eco-prevalente">Lettura prevalente</label></th><td><select id="eco-prevalente" name="eco[paesaggio_prevalente]"><option value="">La prima disponibile</option>';
	foreach ( ecomuseo_paesaggi() as $k => $p ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $prev, $k, false ), esc_html( $p['nome'] ) );
	}
	echo '</select><p class="description">La scheda si apre su questa lettura quando non si arriva da un paesaggio o da un percorso.</p></td></tr>';
	echo '</tbody></table>';
	echo '<p class="description">Quartieri e tipologia si scelgono nei riquadri a destra. L\'immagine in evidenza è la foto principale del bene.</p>';

	$note = (string) get_post_meta( $post->ID, '_eco_note_migrazione', true );
	if ( $note ) {
		echo '<div class="notice notice-info inline"><p><b>Note dalla vecchia scheda Citadela</b> (visibili solo qui: sposta quello che serve nei vincoli o nelle letture).</p><pre style="white-space:pre-wrap">' . esc_html( $note ) . '</pre></div>';
	}
}

function ecomuseo_box_letture( $post ) {
	$letture = ecomuseo_get_letture( $post->ID, false );
	$stati   = ecomuseo_stati_lettura();
	echo '<p class="description">Una lettura per paesaggio, tutte facoltative. Un bene compare in un paesaggio quando la sua lettura è pubblicata o "in aggiornamento"; le bozze restano visibili solo qui.</p>';
	echo '<div class="eco-tabs" role="tablist">';
	$first = true;
	foreach ( ecomuseo_paesaggi() as $k => $p ) {
		$l     = $letture[ $k ] ?? null;
		$badge = $l ? ( 'pubblicata' === $l['stato'] ? '●' : '○' ) : '';
		printf(
			'<button type="button" role="tab" class="eco-tab%s" data-tab="%s" aria-selected="%s">%s <span class="eco-badge" aria-hidden="true">%s</span></button>',
			$first ? ' is-active' : '',
			esc_attr( $k ),
			$first ? 'true' : 'false',
			esc_html( $p['nome'] ),
			esc_html( $badge )
		);
		$first = false;
	}
	echo '</div>';

	$first = true;
	foreach ( ecomuseo_paesaggi() as $k => $p ) {
		$l    = $letture[ $k ] ?? array(
			'titolo'   => '',
			'abstract' => '',
			'testo'    => '',
			'stato'    => 'bozza',
			'fonti'    => array(),
			'galleria' => array(),
		);
		$base = 'eco_letture[' . $k . ']';
		printf( '<div class="eco-panel%s" data-panel="%s">', $first ? ' is-active' : '', esc_attr( $k ) );
		echo '<input type="hidden" name="' . esc_attr( $base ) . '[paesaggio]" value="' . esc_attr( $k ) . '">';
		echo '<table class="form-table eco-form"><tbody>';
		ecomuseo_field_row( $base . '[titolo]', 'Titolo della lettura', $l['titolo'], array( 'class' => 'large-text' ) );
		ecomuseo_field_row(
			$base . '[abstract]',
			'Abstract',
			$l['abstract'],
			array(
				'type' => 'textarea',
				'rows' => 3,
				'desc' => 'Due o tre righe: compaiono nell\'archivio filtrato per paesaggio e nelle tappe dei percorsi.',
			)
		);
		echo '<tr><th scope="row"><label for="eco-stato-' . esc_attr( $k ) . '">Stato</label></th><td><select id="eco-stato-' . esc_attr( $k ) . '" name="' . esc_attr( $base ) . '[stato]">';
		foreach ( $stati as $sk => $sv ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $sk ), selected( $l['stato'], $sk, false ), esc_html( $sv ) );
		}
		echo '</select></td></tr>';
		echo '</tbody></table>';

		echo '<h4>Testo</h4>';
		wp_editor(
			$l['testo'],
			'eco_testo_' . $k,
			array(
				'textarea_name' => $base . '[testo]',
				'textarea_rows' => 14,
				'media_buttons' => true,
			)
		);
		echo '<p class="description">Usa i titoli (Titolo 3) per dividere la lettura in sezioni.</p>';

		echo '<div class="eco-cols"><div><h4>Fonti di questa lettura</h4>';
		ecomuseo_picker( $base . '[fonti]', 'eco_fonte', $l['fonti'], 'Nessuna fonte collegata.' );
		echo '</div><div><h4>Galleria</h4>';
		ecomuseo_gallery_field( $base . '[galleria]', $l['galleria'] );
		echo '</div></div>';
		echo '</div>';
		$first = false;
	}
}

function ecomuseo_box_relazioni( $post ) {
	$tipi   = ecomuseo_tipi_relazione();
	$dirette = ecomuseo_get_relazioni_dirette( $post->ID );
	echo '<p class="description">Scrivi la relazione su uno dei due beni: compare su entrambe le schede, con l\'etichetta giusta per ciascun verso.</p>';
	echo '<table class="widefat eco-repeater" data-name="eco_rel"><thead><tr><th style="width:30%">Questo bene…</th><th>Bene</th><th style="width:80px"></th></tr></thead><tbody>';
	$rows = $dirette ? $dirette : array();
	$rows[] = array(
		'bene' => 0,
		'tipo' => '',
		'_tpl' => true,
	);
	foreach ( $rows as $i => $r ) {
		$tpl = ! empty( $r['_tpl'] );
		$idx = $tpl ? '__i__' : $i;
		echo '<tr class="' . ( $tpl ? 'eco-tpl' : '' ) . '"' . ( $tpl ? ' hidden' : '' ) . '><td><select name="eco_rel[' . esc_attr( $idx ) . '][tipo]"' . ( $tpl ? ' disabled' : '' ) . '>';
		foreach ( $tipi as $k => $t ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $r['tipo'], $k, false ), esc_html( $t[0] ) );
		}
		echo '</select></td><td><select name="eco_rel[' . esc_attr( $idx ) . '][bene]"' . ( $tpl ? ' disabled' : '' ) . '><option value="">Scegli un bene…</option>' . ecomuseo_options_posts( 'eco_bene', $r['bene'], $post->ID ) . '</select></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<td><button type="button" class="button-link eco-row-remove">Rimuovi</button></td></tr>';
	}
	echo '</tbody></table><p><button type="button" class="button eco-row-add">Aggiungi relazione</button></p>';

	$inverse = array_filter(
		ecomuseo_get_relazioni( $post->ID, false ),
		static fn( $r ) => 'inversa' === $r['verso']
	);
	if ( $inverse ) {
		echo '<h4>Scritte su altri beni</h4><ul class="ul-disc">';
		foreach ( $inverse as $r ) {
			printf(
				'<li>%s <a href="%s">%s</a></li>',
				esc_html( 'Questo bene ' . $r['etichetta'] ),
				esc_url( get_edit_post_link( $r['bene'] ) ),
				esc_html( get_the_title( $r['bene'] ) )
			);
		}
		echo '</ul>';
	}
}

function ecomuseo_box_vincoli( $post ) {
	echo '<p class="description">I vincoli sono schede condivise: lo stesso vincolo si collega a tutti i beni che tutela, e si aggiorna una volta sola.</p>';
	ecomuseo_picker( 'eco_vincoli', 'eco_vincolo', ecomuseo_ids( get_post_meta( $post->ID, '_eco_vincolo' ) ), 'Nessun vincolo collegato.' );
}

function ecomuseo_box_iccd( $post ) {
	$salvati = (array) get_post_meta( $post->ID, '_eco_iccd', true );
	$valori  = ecomuseo_get_iccd( $post->ID );
	echo '<p class="description">Normativa ICCD ancora da scegliere: i campi sono indicativi. Dove il campo è vuoto si usa il valore ricavato dalla scheda (in grigio). La catalogazione ufficiale passa da SIGECweb.</p>';
	echo '<table class="form-table eco-form"><tbody>';
	$par = '';
	foreach ( ecomuseo_iccd_campi() as $sigla => $def ) {
		if ( $def[0] !== $par ) {
			$par = $def[0];
			echo '<tr><th colspan="2" class="eco-iccd-par">' . esc_html( $par ) . '</th></tr>';
		}
		$auto = $valori[ $sigla ]['auto'] ? $valori[ $sigla ]['valore'] : '';
		printf(
			'<tr><th scope="row"><label for="eco-iccd-%1$s">%2$s <code>%1$s</code></label></th><td><input type="text" class="large-text" id="eco-iccd-%1$s" name="eco_iccd[%1$s]" value="%3$s" placeholder="%4$s"></td></tr>',
			esc_attr( $sigla ),
			esc_html( $def[1] ),
			esc_attr( $salvati[ $sigla ] ?? '' ),
			esc_attr( $auto )
		);
	}
	echo '</tbody></table>';
}

function ecomuseo_save_bene( $post_id, $post ) {
	if ( ! ecomuseo_can_save( $post_id, 'ecomuseo_bene' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verificato sopra.
	ecomuseo_save_campi_semplici( $post_id, 'eco_bene' );

	if ( isset( $_POST['eco_letture'] ) && is_array( $_POST['eco_letture'] ) ) {
		update_post_meta( $post_id, '_eco_letture', ecomuseo_sanitize_letture( wp_unslash( $_POST['eco_letture'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		ecomuseo_sync_letture( $post_id );
	}

	$rel = isset( $_POST['eco_rel'] ) && is_array( $_POST['eco_rel'] ) ? wp_unslash( $_POST['eco_rel'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	unset( $rel['__i__'] );
	ecomuseo_set_relazioni( $post_id, $rel );

	delete_post_meta( $post_id, '_eco_vincolo' );
	$vincoli = ecomuseo_ids( sanitize_text_field( wp_unslash( $_POST['eco_vincoli'] ?? '' ) ) );
	foreach ( $vincoli as $v ) {
		add_post_meta( $post_id, '_eco_vincolo', $v );
	}

	$iccd = array();
	if ( isset( $_POST['eco_iccd'] ) && is_array( $_POST['eco_iccd'] ) ) {
		$campi = ecomuseo_iccd_campi();
		foreach ( wp_unslash( $_POST['eco_iccd'] ) as $k => $v ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( isset( $campi[ $k ] ) && '' !== trim( (string) $v ) ) {
				$iccd[ $k ] = sanitize_text_field( (string) $v );
			}
		}
	}
	update_post_meta( $post_id, '_eco_iccd', $iccd );
	// phpcs:enable
}
