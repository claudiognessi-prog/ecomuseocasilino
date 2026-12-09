<?php
/**
 * REST: campi calcolati e GeoJSON per le mappe.
 *
 * GET /wp-json/ecomuseo/v1/mappa            tutti i beni pubblicati
 * GET /wp-json/ecomuseo/v1/mappa?ids=1,2,3  solo alcuni beni
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'ecomuseo/v1',
			'/mappa',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'callback'            => static function ( WP_REST_Request $req ) {
					return rest_ensure_response( ecomuseo_geojson( ecomuseo_ids( (string) $req['ids'] ) ) );
				},
			)
		);

		register_rest_field(
			'eco_bene',
			'relazioni',
			array(
				'get_callback' => static function ( $obj ) {
					return ecomuseo_get_relazioni( $obj['id'] );
				},
				'schema'       => array(
					'description' => 'Relazioni con altri beni, dirette e inverse.',
					'type'        => 'array',
					'readonly'    => true,
				),
			)
		);

		register_rest_field(
			'eco_bene',
			'percorsi',
			array(
				'get_callback' => static function ( $obj ) {
					return wp_list_pluck( ecomuseo_get_percorsi_del_bene( $obj['id'] ), 'ID' );
				},
				'schema'       => array(
					'description' => 'Percorsi che hanno il bene tra le tappe.',
					'type'        => 'array',
					'readonly'    => true,
				),
			)
		);
	}
);
