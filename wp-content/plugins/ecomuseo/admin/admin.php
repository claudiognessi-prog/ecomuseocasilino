<?php
/**
 * Amministrazione: editor classico per i tipi del patrimonio, script e piccoli
 * componenti condivisi dai riquadri.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

/**
 * I tipi del patrimonio usano l'editor classico: le schede sono moduli strutturati.
 */
add_filter(
	'use_block_editor_for_post_type',
	static function ( $use, $post_type ) {
		return in_array( $post_type, ecomuseo_tipi_patrimonio(), true ) ? false : $use;
	},
	10,
	2
);

function ecomuseo_tipi_patrimonio() {
	return array( 'eco_bene', 'eco_percorso', 'eco_fonte', 'eco_vincolo' );
}

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, ecomuseo_tipi_patrimonio(), true ) || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'ecomuseo-admin', ECOMUSEO_URL . 'admin/admin.css', array(), ECOMUSEO_VERSION );
		wp_enqueue_script( 'ecomuseo-admin', ECOMUSEO_URL . 'admin/admin.js', array( 'jquery', 'jquery-ui-sortable' ), ECOMUSEO_VERSION, true );
	}
);

/**
 * Nasconde il riquadro "Estratto" standard dei beni: il campo "Sintesi" sta nel nucleo comune.
 */
add_action(
	'add_meta_boxes_eco_bene',
	static function () {
		remove_meta_box( 'postexcerpt', 'eco_bene', 'normal' );
	}
);

/**
 * Opzioni <option> per un tipo di contenuto (tutti gli stati tranne il cestino).
 */
function ecomuseo_options_posts( $post_type, $selected = 0, $exclude = 0 ) {
	static $cache = array();
	if ( ! isset( $cache[ $post_type ] ) ) {
		$cache[ $post_type ] = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
	}
	$html = '';
	foreach ( $cache[ $post_type ] as $p ) {
		if ( (int) $p->ID === (int) $exclude ) {
			continue;
		}
		$label = $p->post_title ? $p->post_title : '(senza titolo)';
		if ( 'publish' !== $p->post_status ) {
			$label .= ' — ' . get_post_status_object( $p->post_status )->label;
		}
		$html .= sprintf( '<option value="%d"%s>%s</option>', $p->ID, selected( (int) $selected, (int) $p->ID, false ), esc_html( $label ) );
	}
	return $html;
}

/**
 * Selettore multiplo ordinabile di contenuti (fonti, vincoli…).
 *
 * @param string $name      Nome del campo (riceve "1,2,3").
 * @param string $post_type Tipo da scegliere.
 * @param int[]  $ids       Valori attuali.
 * @param string $vuoto     Testo quando non c'è nulla.
 */
function ecomuseo_picker( $name, $post_type, $ids, $vuoto = 'Nessun elemento collegato.' ) {
	$obj = get_post_type_object( $post_type );
	echo '<div class="eco-picker" data-empty="' . esc_attr( $vuoto ) . '">';
	echo '<ul class="eco-picker-list">';
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p ) {
			continue;
		}
		printf(
			'<li data-id="%1$d"><span class="dashicons dashicons-menu" aria-hidden="true"></span><a href="%2$s" target="_blank">%3$s</a> <button type="button" class="button-link eco-remove" aria-label="Rimuovi %3$s">Rimuovi</button></li>',
			(int) $id,
			esc_url( get_edit_post_link( $id ) ),
			esc_html( $p->post_title ? $p->post_title : '(senza titolo)' )
		);
	}
	echo '</ul>';
	if ( ! $ids ) {
		echo '<p class="description eco-picker-empty">' . esc_html( $vuoto ) . '</p>';
	}
	echo '<input type="hidden" class="eco-picker-value" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<p><select class="eco-picker-select"><option value="">Scegli…</option>' . ecomuseo_options_posts( $post_type ) . '</select> ';
	echo '<button type="button" class="button eco-picker-add">Collega</button> ';
	printf( '<a href="%s" target="_blank">%s</a></p>', esc_url( admin_url( 'post-new.php?post_type=' . $post_type ) ), esc_html( $obj->labels->add_new_item ) );
	echo '</div>';
}

/**
 * Galleria di immagini della media library.
 */
function ecomuseo_gallery_field( $name, $ids ) {
	echo '<div class="eco-gallery">';
	echo '<ul class="eco-gallery-list">';
	foreach ( $ids as $id ) {
		$img = wp_get_attachment_image( $id, 'thumbnail' );
		if ( $img ) {
			printf( '<li data-id="%d">%s<button type="button" class="eco-remove" aria-label="Rimuovi immagine">×</button></li>', (int) $id, $img ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
	echo '</ul>';
	echo '<input type="hidden" class="eco-gallery-value" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $ids ) ) . '">';
	echo '<p><button type="button" class="button eco-gallery-add">Aggiungi immagini</button></p>';
	echo '</div>';
}

/**
 * Campo di testo semplice in una tabella di modulo.
 */
function ecomuseo_field_row( $name, $label, $value, $args = array() ) {
	$type = $args['type'] ?? 'text';
	$desc = $args['desc'] ?? '';
	$id   = 'eco-' . sanitize_html_class( $name );
	echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
	if ( 'textarea' === $type ) {
		printf( '<textarea id="%s" name="%s" rows="%d" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), (int) ( $args['rows'] ?? 3 ), esc_textarea( $value ) );
	} else {
		printf(
			'<input type="%s" id="%s" name="%s" value="%s" class="%s"%s>',
			esc_attr( $type ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $args['class'] ?? 'regular-text' ),
			isset( $args['step'] ) ? ' step="' . esc_attr( $args['step'] ) . '"' : ''
		);
	}
	if ( $desc ) {
		echo '<p class="description">' . esc_html( $desc ) . '</p>';
	}
	echo '</td></tr>';
}

/**
 * Controlli comuni prima di salvare un riquadro.
 */
function ecomuseo_can_save( $post_id, $nonce_action ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return false;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return false;
	}
	if ( ! isset( $_POST['ecomuseo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ecomuseo_nonce'] ), $nonce_action ) ) {
		return false;
	}
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Salva i campi semplici di un tipo da $_POST['eco'][chiave_senza_prefisso].
 */
function ecomuseo_save_campi_semplici( $post_id, $post_type ) {
	$campi = ecomuseo_campi_semplici()[ $post_type ] ?? array();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificato in ecomuseo_can_save().
	$dati = isset( $_POST['eco'] ) && is_array( $_POST['eco'] ) ? wp_unslash( $_POST['eco'] ) : array();
	foreach ( $campi as $key => $def ) {
		$k = substr( $key, 5 );
		if ( ! array_key_exists( $k, $dati ) ) {
			continue;
		}
		$v = $dati[ $k ];
		if ( 'number' === $def[0] ) {
			$v = '' === trim( (string) $v ) ? '' : (float) str_replace( ',', '.', (string) $v );
		} elseif ( in_array( $key, array( '_eco_url', '_eco_url_ufficiale', '_eco_web' ), true ) ) {
			$v = esc_url_raw( (string) $v );
		} elseif ( '_eco_geojson' === $key ) {
			$v = trim( (string) $v );
			if ( '' !== $v && null === json_decode( $v ) ) {
				$v = ''; // GeoJSON non valido: non lo salviamo.
			}
		} elseif ( in_array( $key, array( '_eco_citazione', '_eco_orari' ), true ) ) {
			$v = sanitize_textarea_field( (string) $v );
		} else {
			$v = sanitize_text_field( (string) $v );
		}
		if ( '' === $v ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $v );
		}
	}
}
