<?php
/**
 * Tema Ecomuseo Patrimonio.
 *
 * Tema a blocchi: testata, piè di pagina e schede (bene, percorso, fonte, vincolo)
 * sono template modificabili in Aspetto › Editor. Gli indici del patrimonio
 * (archivi con filtri, quartieri) restano in PHP e usano la stessa testata.
 * I blocchi del patrimonio stanno nel plugin "Ecomuseo – Patrimonio".
 *
 * @package Ecomuseo_Patrimonio
 */

defined( 'ABSPATH' ) || exit;

define( 'ECO_THEME_VERSION', '0.3.1' );

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'custom-logo', array( 'height' => 124, 'width' => 400, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/main.css' );
		add_image_size( 'eco-card', 640, 400, true );
		add_image_size( 'eco-wide', 1280, 720, true );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'eco-main', get_template_directory_uri() . '/assets/css/main.css', array(), ECO_THEME_VERSION );
	}
);

add_action(
	'init',
	static function () {
		register_block_pattern_category( 'ecomuseo', array( 'label' => 'Ecomuseo' ) );
	}
);

/**
 * Il tema funziona solo con il plugin del patrimonio.
 */
function eco_has_plugin() {
	return function_exists( 'ecomuseo_paesaggi' );
}

add_action(
	'admin_notices',
	static function () {
		if ( ! eco_has_plugin() && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-warning"><p>Il tema <b>Ecomuseo Patrimonio</b> richiede il plugin <b>Ecomuseo – Patrimonio</b>: attivalo da Plugin.</p></div>';
		}
	}
);

if ( eco_has_plugin() ) {
	require get_template_directory() . '/inc/template-tags.php';
}

/**
 * La ricerca dentro il patrimonio usa l'indice dei beni con i filtri;
 * le altre ricerche usano il template a blocchi "Risultati di ricerca".
 */
add_filter(
	'template_include',
	static function ( $template ) {
		if ( is_search() && 'eco_bene' === get_query_var( 'post_type' ) && eco_has_plugin() ) {
			return get_template_directory() . '/archive-eco_bene.php';
		}
		return $template;
	},
	20
);

/**
 * Nel menu della testata si accende anche la sezione della scheda aperta:
 * "Patrimonio" su ogni bene, "Percorsi" su ogni percorso, "Quartieri" su ogni quartiere.
 */
add_filter(
	'render_block_core/navigation-link',
	static function ( $html, $block ) {
		$url = $block['attrs']['url'] ?? '';
		if ( ! $url || ! eco_has_plugin() || str_contains( $html, 'current-menu-item' ) ) {
			return $html;
		}
		$pulito = static fn( $u ) => untrailingslashit( (string) strtok( (string) $u, '?#' ) );
		$sezioni = array(
			array( get_post_type_archive_link( 'eco_bene' ), is_singular( 'eco_bene' ) || is_post_type_archive( 'eco_bene' ) || ( is_search() && 'eco_bene' === get_query_var( 'post_type' ) ) ),
			array( get_post_type_archive_link( 'eco_percorso' ), is_singular( 'eco_percorso' ) || is_post_type_archive( 'eco_percorso' ) ),
			array( get_post_type_archive_link( 'eco_fonte' ), is_singular( 'eco_fonte' ) || is_post_type_archive( 'eco_fonte' ) ),
			array( home_url( '/quartieri/' ), (bool) get_query_var( 'eco_quartieri' ) || is_tax( 'eco_quartiere' ) ),
			array( get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : '', is_home() || is_singular( 'post' ) ),
		);
		foreach ( $sezioni as $s ) {
			if ( $s[0] && $s[1] && $pulito( $s[0] ) === $pulito( $url ) ) {
				return preg_replace( '/class="\s*wp-block-navigation-item /', 'class="wp-block-navigation-item current-menu-item ', $html, 1 );
			}
		}
		return $html;
	},
	10,
	2
);

/**
 * Prepara (una volta sola) una pagina "Home" in bozza già composta con il modello
 * della home: una pagina normale, modificabile blocco per blocco. Non tocca le
 * impostazioni: per usarla si sceglie in Impostazioni › Lettura.
 * Gira nella bacheca, così funziona anche quando il tema viene aggiornato da zip
 * (in quel caso WordPress non segnala un cambio di tema).
 */
function eco_crea_bozza_home() {
	$esistente = (int) get_option( 'eco_home_bozza' );
	if ( ( $esistente && get_post( $esistente ) ) || ! eco_has_plugin() || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( 'ecomuseo-patrimonio/home' );
	if ( $pattern ) {
		$contenuto = $pattern['content'];
	} else {
		ob_start();
		include get_template_directory() . '/patterns/home.php';
		$contenuto = (string) ob_get_clean();
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'Home',
			'post_name'    => 'home-ecomuseo',
			'post_content' => wp_slash( $contenuto ),
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'eco_home_bozza', $id, false );
	}
}
add_action( 'admin_init', 'eco_crea_bozza_home' );
