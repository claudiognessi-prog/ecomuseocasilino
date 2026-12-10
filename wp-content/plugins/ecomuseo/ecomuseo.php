<?php
/**
 * Plugin Name:       Ecomuseo – Patrimonio
 * Description:       Modello dati del patrimonio dell'Ecomuseo Casilino: beni con nucleo comune e letture per paesaggio, percorsi, quartieri, fonti, vincoli e dati ICCD.
 * Version:           0.3.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Associazione Ecomuseo Casilino ad Duas Lauros
 * License:           GPL-2.0-or-later
 * Text Domain:       ecomuseo
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

define( 'ECOMUSEO_VERSION', '0.3.0' );
define( 'ECOMUSEO_FILE', __FILE__ );
define( 'ECOMUSEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'ECOMUSEO_URL', plugin_dir_url( __FILE__ ) );

require_once ECOMUSEO_DIR . 'includes/paesaggi.php';
require_once ECOMUSEO_DIR . 'includes/icone.php';
require_once ECOMUSEO_DIR . 'includes/post-types.php';
require_once ECOMUSEO_DIR . 'includes/meta.php';
require_once ECOMUSEO_DIR . 'includes/relations.php';
require_once ECOMUSEO_DIR . 'includes/iccd.php';
require_once ECOMUSEO_DIR . 'includes/api.php';
require_once ECOMUSEO_DIR . 'includes/rest.php';
require_once ECOMUSEO_DIR . 'includes/routes.php';
require_once ECOMUSEO_DIR . 'includes/render.php';
require_once ECOMUSEO_DIR . 'includes/blocks.php';

if ( is_admin() ) {
	require_once ECOMUSEO_DIR . 'admin/admin.php';
	require_once ECOMUSEO_DIR . 'admin/metabox-bene.php';
	require_once ECOMUSEO_DIR . 'admin/metabox-percorso.php';
	require_once ECOMUSEO_DIR . 'admin/metabox-fonte.php';
	require_once ECOMUSEO_DIR . 'admin/metabox-vincolo.php';
	require_once ECOMUSEO_DIR . 'admin/migrazione-citadela.php';
}

/**
 * Attivazione: registra tipi e tassonomie, crea i termini di base, aggiorna i permalink.
 */
function ecomuseo_activate() {
	ecomuseo_register_post_types();
	ecomuseo_register_taxonomies();
	ecomuseo_seed_terms();
	add_rewrite_rule( '^quartieri/?$', 'index.php?eco_quartieri=1', 'top' );
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ecomuseo_activate' );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
