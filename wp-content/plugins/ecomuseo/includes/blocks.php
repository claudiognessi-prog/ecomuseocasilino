<?php
/**
 * Blocchi del patrimonio.
 *
 * Sono blocchi dinamici: non salvano contenuto, leggono ogni volta i dati dalle
 * schede di amministrazione. Dentro un template (o una scheda) prendono l'oggetto
 * dal contesto; in pagine e articoli si sceglie l'oggetto nella barra laterale.
 * Funzionano con qualsiasi tema.
 *
 * Ogni blocco sta in blocks/<nome>/ con block.json e render.php.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'ecomuseo_register_blocks', 20 );

function ecomuseo_register_blocks() {
	wp_register_script(
		'ecomuseo-blocks-editor',
		ECOMUSEO_URL . 'assets/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-data', 'wp-core-data', 'wp-i18n' ),
		ECOMUSEO_VERSION,
		true
	);
	$quartieri = array();
	if ( taxonomy_exists( 'eco_quartiere' ) ) {
		foreach ( get_terms( array( 'taxonomy' => 'eco_quartiere', 'hide_empty' => false ) ) as $t ) {
			$quartieri[] = array( 'value' => $t->slug, 'label' => $t->name );
		}
	}
	$paesaggi = array();
	foreach ( ecomuseo_paesaggi() as $k => $p ) {
		$paesaggi[] = array( 'value' => $k, 'label' => $p['nome'] );
	}
	wp_localize_script( 'ecomuseo-blocks-editor', 'ecomuseoBlocchi', array( 'paesaggi' => $paesaggi, 'quartieri' => $quartieri ) );

	foreach ( glob( ECOMUSEO_DIR . 'blocks/*/block.json' ) as $file ) {
		register_block_type( dirname( $file ) );
	}
}

add_filter(
	'block_categories_all',
	static function ( $cats ) {
		array_unshift(
			$cats,
			array(
				'slug'  => 'ecomuseo',
				'title' => 'Ecomuseo',
				'icon'  => null,
			)
		);
		return $cats;
	}
);

/**
 * L'oggetto di cui parla un blocco: quello scelto nella barra laterale, altrimenti
 * quello della pagina (contesto del template). Nell'editor, se non c'è, si usa
 * l'ultimo pubblicato di quel tipo come esempio.
 *
 * @param array         $attributes Attributi del blocco.
 * @param WP_Block|null $block      Blocco.
 * @param string        $type       Tipo atteso (eco_bene, eco_percorso…).
 * @return int ID, o 0.
 */
function ecomuseo_block_target( $attributes, $block, $type ) {
	$id = absint( $attributes['oggetto'] ?? 0 );
	if ( ! $id && $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
		$id = (int) $block->context['postId'];
	}
	if ( ! $id && in_the_loop() ) {
		$id = (int) get_the_ID();
	}
	if ( ! $id && is_singular( $type ) ) {
		$id = (int) get_queried_object_id();
	}
	if ( $id && get_post_type( $id ) === $type ) {
		return $id;
	}
	if ( ecomuseo_is_editor_preview() ) {
		$ultimo = get_posts(
			array(
				'post_type'      => $type,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return $ultimo ? (int) $ultimo[0] : 0;
	}
	return 0;
}

/**
 * Siamo nell'anteprima dell'editor (rendering via REST)?
 */
function ecomuseo_is_editor_preview() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}

/**
 * Avviso nell'editor quando un blocco non ha nulla da mostrare (sul sito non compare nulla).
 */
function ecomuseo_block_empty( $testo ) {
	if ( ! ecomuseo_is_editor_preview() ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'eco-block-empty' ) ) . '>' . esc_html( $testo ) . '</div>';
}

/**
 * Involucro del blocco, con allineamento e classi scelte nell'editor.
 */
function ecomuseo_block_wrap( $html, $class = '', $extra = array() ) {
	// get_block_wrapper_attributes() legge solo gli attributi salvati: l'allineamento
	// predefinito del blocco (es. "wide") va aggiunto a mano quando non è stato cambiato.
	$corrente = class_exists( 'WP_Block_Supports' ) ? ( WP_Block_Supports::$block_to_render ?? null ) : null;
	if ( $corrente && ! array_key_exists( 'align', $corrente['attrs'] ?? array() ) ) {
		$tipo = WP_Block_Type_Registry::get_instance()->get_registered( $corrente['blockName'] );
		$def  = $tipo->attributes['align']['default'] ?? '';
		if ( $def ) {
			$class .= ' align' . $def;
		}
	}
	return '<div ' . get_block_wrapper_attributes( array_merge( array( 'class' => trim( 'eco-block ' . $class ) ), $extra ) ) . '>' . $html . '</div>';
}

/**
 * Titolo di sezione del blocco (vuoto = nessun titolo).
 */
function ecomuseo_block_heading( $attributes, $default = '' ) {
	$t = isset( $attributes['titolo'] ) ? (string) $attributes['titolo'] : $default;
	return '' === trim( $t ) ? '' : '<h2 class="eco-sec-title">' . esc_html( $t ) . '</h2>';
}

/**
 * Parametri della pagina (?lettura=…, ?percorso=…).
 */
function ecomuseo_req_lettura() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$l = isset( $_GET['lettura'] ) ? sanitize_key( wp_unslash( $_GET['lettura'] ) ) : '';
	return ecomuseo_paesaggio_nome( $l ) ? $l : '';
}

function ecomuseo_req_percorso() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$p = isset( $_GET['percorso'] ) ? absint( $_GET['percorso'] ) : 0;
	return ( $p && 'eco_percorso' === get_post_type( $p ) && 'publish' === get_post_status( $p ) ) ? $p : 0;
}

/**
 * Il numero di elementi scelto in un blocco "Query" (es. 3 news in home) vale sempre,
 * anche se un altro plugin o un vecchio tema cambia posts_per_page per tutte le query
 * degli articoli: il blocco segna il suo limite e i risultati vengono tagliati lì.
 */
add_filter(
	'query_loop_block_query_vars',
	static function ( $query ) {
		if ( ! empty( $query['posts_per_page'] ) && (int) $query['posts_per_page'] > 0 ) {
			$query['eco_limite'] = (int) $query['posts_per_page'];
		}
		return $query;
	}
);
add_filter(
	'the_posts',
	static function ( $posts, $query ) {
		$limite = (int) $query->get( 'eco_limite' );
		if ( $limite > 0 && is_array( $posts ) && count( $posts ) > $limite ) {
			$posts = array_slice( $posts, 0, $limite );
		}
		return $posts;
	},
	PHP_INT_MAX,
	2
);
