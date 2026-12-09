<?php
/**
 * Tema Ecomuseo Patrimonio.
 *
 * @package Ecomuseo_Patrimonio
 */

defined( 'ABSPATH' ) || exit;

define( 'ECO_THEME_VERSION', '0.2.3' );

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'custom-logo', array( 'height' => 124, 'width' => 400, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/main.css' );
		add_image_size( 'eco-card', 640, 400, true );
		add_image_size( 'eco-wide', 1280, 720, true );
		register_nav_menus(
			array(
				'principale' => 'Menu principale',
				'footer-1'   => 'Piè di pagina: Patrimonio',
				'footer-2'   => 'Piè di pagina: L\'Ecomuseo',
				'footer-3'   => 'Piè di pagina: Progetti',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'eco-main', $uri . '/assets/css/main.css', array(), ECO_THEME_VERSION );
		$h = min( 120, max( 30, (int) get_theme_mod( 'eco_logo_h', 62 ) ) );
		wp_add_inline_style( 'eco-main', ':root{--logo-h:' . $h . 'px}' );
		wp_register_style( 'leaflet', $uri . '/assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
		wp_register_script( 'leaflet', $uri . '/assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
		wp_enqueue_script( 'eco-theme', $uri . '/assets/js/theme.js', array(), ECO_THEME_VERSION, true );
		wp_localize_script(
			'eco-theme',
			'ecoTheme',
			array(
				// Centro e zoom di partenza: il territorio tra Porta Maggiore e Centocelle.
				'center' => array( 41.882, 12.548 ),
				'zoom'   => 14,
				'tiles'  => apply_filters( 'eco_theme_tiles', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' ),
				'attrib' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
			)
		);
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

require get_template_directory() . '/inc/template-tags.php';

/**
 * Testi della home modificabili da Aspetto › Personalizza.
 */
add_action(
	'customize_register',
	static function ( $wp_customize ) {
		$wp_customize->add_section( 'eco_home', array( 'title' => 'Home dell\'Ecomuseo' ) );
		$campi = array(
			'eco_hero_kicker' => array( 'Occhiello', 'Ecomuseo Casilino ad Duas Lauros', 'text' ),
			'eco_hero_title'  => array( 'Titolo', 'Un museo diffuso tra Porta Maggiore e Centocelle', 'text' ),
			'eco_hero_text'   => array( 'Testo', 'Luoghi, memorie e pratiche di nove quartieri di Roma est, raccolti in schede e in percorsi costruiti con le comunità.', 'textarea' ),
		);
		$wp_customize->add_setting( 'eco_logo_h', array( 'default' => 62, 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			'eco_logo_h',
			array(
				'label'       => 'Altezza del logo nella testata (pixel)',
				'section'     => 'title_tagline',
				'type'        => 'number',
				'input_attrs' => array( 'min' => 30, 'max' => 120, 'step' => 2 ),
			)
		);
		foreach ( $campi as $id => $c ) {
			$wp_customize->add_setting( $id, array( 'default' => $c[1], 'sanitize_callback' => 'sanitize_textarea_field' ) );
			$wp_customize->add_control( $id, array( 'label' => $c[0], 'section' => 'eco_home', 'type' => $c[2] ) );
		}
	}
);

/**
 * Valore di un testo della home.
 */
function eco_mod( $id ) {
	$def = array(
		'eco_hero_kicker' => 'Ecomuseo Casilino ad Duas Lauros',
		'eco_hero_title'  => 'Un museo diffuso tra Porta Maggiore e Centocelle',
		'eco_hero_text'   => 'Luoghi, memorie e pratiche di nove quartieri di Roma est, raccolti in schede e in percorsi costruiti con le comunità.',
	);
	return get_theme_mod( $id, $def[ $id ] ?? '' );
}
