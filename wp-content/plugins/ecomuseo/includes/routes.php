<?php
/**
 * Indirizzi del sito e dati dei quartieri.
 *
 * - /quartieri/            indice dei quartieri (template del tema: indice-quartieri.php)
 * - /quartieri/<slug>/     un quartiere (taxonomy-eco_quartiere.php)
 * - /paesaggio/<slug>/     rimanda a /patrimonio/?paesaggio=<slug>
 *
 * I quartieri hanno un campo "Contorno (GeoJSON)" per disegnarli sulla mappa.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		add_rewrite_rule( '^quartieri/?$', 'index.php?eco_quartieri=1', 'top' );
		register_term_meta(
			'eco_quartiere',
			'eco_geojson',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'ecomuseo_sanitize_geojson',
			)
		);
	},
	15
);

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'eco_quartieri';
		return $vars;
	}
);

add_filter(
	'template_include',
	static function ( $template ) {
		if ( get_query_var( 'eco_quartieri' ) ) {
			$t = locate_template( 'indice-quartieri.php' );
			if ( $t ) {
				global $wp_query;
				$wp_query->is_404 = false;
				status_header( 200 );
				return $t;
			}
		}
		return $template;
	}
);

add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( get_query_var( 'eco_quartieri' ) ) {
			$parts['title'] = 'Quartieri';
		}
		return $parts;
	}
);

add_action(
	'template_redirect',
	static function () {
		if ( is_tax( 'eco_paesaggio' ) ) {
			$term = get_queried_object();
			wp_safe_redirect( add_query_arg( 'paesaggio', $term->slug, get_post_type_archive_link( 'eco_bene' ) ), 301 );
			exit;
		}
	}
);

/**
 * Accetta solo JSON valido.
 */
function ecomuseo_sanitize_geojson( $value ) {
	$value = trim( (string) $value );
	return ( '' !== $value && null !== json_decode( $value ) ) ? $value : '';
}

/**
 * Geometria GeoJSON del contorno di un quartiere, o null.
 */
function ecomuseo_quartiere_geometria( $term_id ) {
	$raw = get_term_meta( $term_id, 'eco_geojson', true );
	if ( ! $raw ) {
		return null;
	}
	$g = json_decode( $raw, true );
	if ( ! is_array( $g ) || ! isset( $g['type'] ) ) {
		return null;
	}
	if ( 'FeatureCollection' === $g['type'] ) {
		$g = $g['features'][0] ?? null;
	}
	if ( is_array( $g ) && 'Feature' === ( $g['type'] ?? '' ) ) {
		$g = $g['geometry'] ?? null;
	}
	return $g;
}

// Campo GeoJSON nel modulo del quartiere.
$ecomuseo_quartiere_field = static function ( $term = null ) {
	$val = $term instanceof WP_Term ? (string) get_term_meta( $term->term_id, 'eco_geojson', true ) : '';
	$hlp = 'Facoltativo. Il contorno del quartiere in GeoJSON (si può disegnare su geojson.io). La descrizione qui sopra compare nella pagina del quartiere.';
	if ( $term instanceof WP_Term ) {
		echo '<tr class="form-field"><th scope="row"><label for="eco-geojson">Contorno (GeoJSON)</label></th><td>';
	} else {
		echo '<div class="form-field"><label for="eco-geojson">Contorno (GeoJSON)</label>';
	}
	wp_nonce_field( 'ecomuseo_quartiere', 'ecomuseo_quartiere_nonce' );
	echo '<textarea id="eco-geojson" name="eco_geojson" rows="5">' . esc_textarea( $val ) . '</textarea><p class="description">' . esc_html( $hlp ) . '</p>';
	echo $term instanceof WP_Term ? '</td></tr>' : '</div>';
};
add_action( 'eco_quartiere_add_form_fields', $ecomuseo_quartiere_field );
add_action( 'eco_quartiere_edit_form_fields', $ecomuseo_quartiere_field );

$ecomuseo_quartiere_save = static function ( $term_id ) {
	if ( ! isset( $_POST['ecomuseo_quartiere_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ecomuseo_quartiere_nonce'] ), 'ecomuseo_quartiere' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$val = ecomuseo_sanitize_geojson( wp_unslash( $_POST['eco_geojson'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( '' === $val ) {
		delete_term_meta( $term_id, 'eco_geojson' );
	} else {
		update_term_meta( $term_id, 'eco_geojson', $val );
	}
};
add_action( 'created_eco_quartiere', $ecomuseo_quartiere_save );
add_action( 'edited_eco_quartiere', $ecomuseo_quartiere_save );

/**
 * Bene già creato da un vecchio elemento, o 0.
 */
function ecomuseo_migra_bene_di( $old_id ) {
	global $wpdb;
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
			 WHERE p.post_type = 'eco_bene' AND p.post_status <> 'trash' AND m.meta_key = '_eco_origine' AND m.meta_value = %d LIMIT 1",
			$old_id
		)
	);
}

/**
 * I vecchi indirizzi (/site/item/nome-del-bene/ e simili) portano alla nuova scheda.
 */
add_action(
	'template_redirect',
	static function () {
		$bene = 0;
		if ( is_singular( 'citadela-item' ) ) {
			$bene = ecomuseo_migra_bene_di( get_queried_object_id() );
		} elseif ( is_404() ) {
			$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( preg_match( '#/item/([^/]+)/?$#', $path, $m ) ) {
				$p    = get_page_by_path( sanitize_title( $m[1] ), OBJECT, 'eco_bene' );
				$bene = $p ? $p->ID : 0;
			}
		}
		if ( $bene && 'publish' === get_post_status( $bene ) ) {
			wp_safe_redirect( get_permalink( $bene ), 301 );
			exit;
		}
	}
);
