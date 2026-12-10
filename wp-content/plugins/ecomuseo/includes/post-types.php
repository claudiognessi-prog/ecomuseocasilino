<?php
/**
 * Tipi di contenuto e tassonomie.
 *
 * - eco_bene      Bene (materiale o immateriale): nucleo comune + letture.
 * - eco_percorso  Percorso: tappe = letture di beni, ordinabili.
 * - eco_fonte     Fonte: archivio a parte, tipi estendibili.
 * - eco_vincolo   Vincolo: oggetto condiviso tra più beni.
 *
 * Tassonomie: eco_paesaggio, eco_quartiere, eco_tipologia, eco_tipo_fonte, eco_tipo_vincolo.
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'ecomuseo_register_post_types' );
add_action( 'init', 'ecomuseo_register_taxonomies' );

/**
 * Etichette italiane per un tipo di contenuto.
 */
function ecomuseo_cpt_labels( $singolare, $plurale, $femminile = false ) {
	$nuovo = $femminile ? 'Nuova' : 'Nuovo';
	$tutti = $femminile ? 'Tutte le' : 'Tutti i';
	return array(
		'name'               => $plurale,
		'singular_name'      => $singolare,
		'add_new'            => 'Aggiungi',
		'add_new_item'       => "$nuovo " . mb_strtolower( $singolare ),
		'edit_item'          => 'Modifica ' . mb_strtolower( $singolare ),
		'new_item'           => "$nuovo " . mb_strtolower( $singolare ),
		'view_item'          => 'Vedi ' . mb_strtolower( $singolare ),
		'view_items'         => 'Vedi ' . mb_strtolower( $plurale ),
		'search_items'       => 'Cerca ' . mb_strtolower( $plurale ),
		'not_found'          => 'Nessun risultato',
		'not_found_in_trash' => 'Nessun risultato nel cestino',
		'all_items'          => "$tutti " . mb_strtolower( $plurale ),
		'menu_name'          => $plurale,
	);
}

function ecomuseo_register_post_types() {
	register_post_type(
		'eco_bene',
		array(
			'labels'        => ecomuseo_cpt_labels( 'Bene', 'Beni' ),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'patrimonio',
			'rewrite'       => array( 'slug' => 'patrimonio', 'with_front' => false ),
			'menu_icon'     => 'dashicons-location-alt',
			'menu_position' => 20,
			'supports'      => array( 'title', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
		)
	);

	register_post_type(
		'eco_percorso',
		array(
			'labels'        => ecomuseo_cpt_labels( 'Percorso', 'Percorsi' ),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'percorsi',
			'rewrite'       => array( 'slug' => 'percorsi', 'with_front' => false ),
			'menu_icon'     => 'dashicons-randomize',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
		)
	);

	register_post_type(
		'eco_fonte',
		array(
			'labels'        => ecomuseo_cpt_labels( 'Fonte', 'Fonti', true ),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => 'fonti',
			'rewrite'       => array( 'slug' => 'fonti', 'with_front' => false ),
			'menu_icon'     => 'dashicons-book-alt',
			'menu_position' => 22,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
		)
	);

	register_post_type(
		'eco_vincolo',
		array(
			'labels'        => ecomuseo_cpt_labels( 'Vincolo', 'Vincoli' ),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => false,
			'rewrite'       => array( 'slug' => 'vincoli', 'with_front' => false ),
			'menu_icon'     => 'dashicons-shield',
			'menu_position' => 23,
			'supports'      => array( 'title', 'excerpt', 'custom-fields' ),
		)
	);
}

function ecomuseo_register_taxonomies() {
	register_taxonomy(
		'eco_paesaggio',
		array( 'eco_bene', 'eco_percorso' ),
		array(
			'labels'            => array(
				'name'          => 'Paesaggi',
				'singular_name' => 'Paesaggio',
				'all_items'     => 'Tutti i paesaggi',
				'edit_item'     => 'Modifica paesaggio',
				'add_new_item'  => 'Nuovo paesaggio',
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			// Per i beni il paesaggio si assegna da solo in base alle letture scritte.
			'meta_box_cb'       => 'ecomuseo_paesaggio_meta_box_cb',
			'rewrite'           => array( 'slug' => 'paesaggio', 'with_front' => false ),
			'capabilities'      => array(
				'manage_terms' => 'manage_options',
				'edit_terms'   => 'manage_options',
				'delete_terms' => 'manage_options',
				'assign_terms' => 'edit_posts',
			),
		)
	);

	register_taxonomy(
		'eco_quartiere',
		array( 'eco_bene' ),
		array(
			'labels'            => array(
				'name'          => 'Quartieri',
				'singular_name' => 'Quartiere',
				'all_items'     => 'Tutti i quartieri',
				'edit_item'     => 'Modifica quartiere',
				'add_new_item'  => 'Nuovo quartiere',
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'quartieri', 'with_front' => false ),
		)
	);

	register_taxonomy(
		'eco_tipologia',
		array( 'eco_bene' ),
		array(
			'labels'            => array(
				'name'          => 'Tipologie',
				'singular_name' => 'Tipologia',
				'all_items'     => 'Tutte le tipologie',
				'parent_item'   => 'Tipologia madre',
				'add_new_item'  => 'Nuova tipologia',
			),
			'description'       => 'Primo livello: bene materiale / immateriale. Secondo livello: area verde, monumento, memoria…',
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'tipologia', 'with_front' => false ),
		)
	);

	register_taxonomy(
		'eco_tipo_fonte',
		array( 'eco_fonte' ),
		array(
			'labels'            => array(
				'name'          => 'Tipi di fonte',
				'singular_name' => 'Tipo di fonte',
				'add_new_item'  => 'Nuovo tipo di fonte',
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'tipo-fonte', 'with_front' => false ),
		)
	);

	register_taxonomy(
		'eco_tipo_vincolo',
		array( 'eco_vincolo' ),
		array(
			'labels'            => array(
				'name'          => 'Tipi di vincolo',
				'singular_name' => 'Tipo di vincolo',
				'add_new_item'  => 'Nuovo tipo di vincolo',
			),
			'public'            => false,
			'show_ui'           => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
		)
	);
}

/**
 * Riquadro del paesaggio: per i beni è in sola lettura (deriva dalle letture),
 * per i percorsi è una normale lista di caselle.
 */
function ecomuseo_paesaggio_meta_box_cb( $post, $box ) {
	if ( 'eco_bene' === $post->post_type ) {
		$terms = wp_get_object_terms( $post->ID, 'eco_paesaggio', array( 'fields' => 'names' ) );
		echo '<p>' . ( $terms ? esc_html( implode( ', ', $terms ) ) : '<em>Nessuno</em>' ) . '</p>';
		echo '<p class="description">Si aggiorna da solo: un bene compare in un paesaggio quando ha una lettura pubblicata o in aggiornamento per quel paesaggio.</p>';
		return;
	}
	post_categories_meta_box( $post, $box );
}
