<?php
/**
 * Icone e colori dei sei paesaggi, ripresi dal sito attuale dell'Ecomuseo.
 * Icone: Font Awesome Free 7 (CC BY 4.0, https://fontawesome.com/license/free).
 *
 * @package Ecomuseo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stile di ogni paesaggio: colore, viewBox e tracciato dell'icona.
 * Si cambia con il filtro "ecomuseo_stile_paesaggi".
 *
 * @return array<string, array{colore:string, viewbox:string, path:string}>
 */
function ecomuseo_stile_paesaggi() {
	return apply_filters(
		'ecomuseo_stile_paesaggi',
		array(
			'antropologico' => array(
				'colore'  => '#5097c7',
				'viewbox' => '0 0 640 512',
				'path'    => 'M320 16a104 104 0 1 1 0 208 104 104 0 1 1 0-208zM96 88a72 72 0 1 1 0 144 72 72 0 1 1 0-144zM0 416c0-70.7 57.3-128 128-128 12.8 0 25.2 1.9 36.9 5.4-32.9 36.8-52.9 85.4-52.9 138.6l0 16c0 11.4 2.4 22.2 6.7 32L32 480c-17.7 0-32-14.3-32-32l0-32zm521.3 64c4.3-9.8 6.7-20.6 6.7-32l0-16c0-53.2-20-101.8-52.9-138.6 11.7-3.5 24.1-5.4 36.9-5.4 70.7 0 128 57.3 128 128l0 32c0 17.7-14.3 32-32 32l-86.7 0zM472 160a72 72 0 1 1 144 0 72 72 0 1 1 -144 0zM160 432c0-88.4 71.6-160 160-160s160 71.6 160 160l0 16c0 17.7-14.3 32-32 32l-256 0c-17.7 0-32-14.3-32-32l0-16z',
			),
			'archeologico' => array(
				'colore'  => '#893b8c',
				'viewbox' => '0 0 512 512',
				'path'    => 'M238.7 5.1c10.5-6.8 24.1-6.8 34.6 0l224 144c11.9 7.7 17.4 22.3 13.4 35.9s-16.5 23-30.7 23l-32 0 0 208 51.2 38.4c8.1 6 12.8 15.5 12.8 25.6 0 17.7-14.3 32-32 32L32 512c-17.7 0-32-14.3-32-32 0-10.1 4.7-19.6 12.8-25.6l51.2-38.4 0 0 0-208-32 0c-14.2 0-26.7-9.4-30.7-23s1.5-28.3 13.4-35.9l224-144zM336 208l0 208 64 0 0-208-64 0zM224 416l64 0 0-208-64 0 0 208zM112 208l0 208 64 0 0-208-64 0z',
			),
			'artistico' => array(
				'colore'  => '#8f1b11',
				'viewbox' => '0 0 512 512',
				'path'    => 'M512 256c0 .9 0 1.8 0 2.7-.4 36.5-33.6 61.3-70.1 61.3L344 320c-26.5 0-48 21.5-48 48 0 3.4 .4 6.7 1 9.9 2.1 10.2 6.5 20 10.8 29.9 6.1 13.8 12.1 27.5 12.1 42 0 31.8-21.6 60.7-53.4 62-3.5 .1-7 .2-10.6 .2-141.4 0-256-114.6-256-256S114.6 0 256 0 512 114.6 512 256zM128 288a32 32 0 1 0 -64 0 32 32 0 1 0 64 0zm0-96a32 32 0 1 0 0-64 32 32 0 1 0 0 64zM288 96a32 32 0 1 0 -64 0 32 32 0 1 0 64 0zm96 96a32 32 0 1 0 0-64 32 32 0 1 0 0 64z',
			),
			'naturalistico' => array(
				'colore'  => '#5aba00',
				'viewbox' => '0 0 512 512',
				'path'    => 'M471.3 6.7C477.7 .6 487-1.6 495.6 1.2 505.4 4.5 512 13.7 512 24l0 186.9c0 131.2-108.1 237.1-238.8 237.1-77 0-143.4-49.5-167.5-118.7-35.4 30.8-57.7 76.1-57.7 126.7 0 13.3-10.7 24-24 24S0 469.3 0 456C0 381.1 38.2 315.1 96.1 276.3 131.4 252.7 173.5 240 216 240l80 0c13.3 0 24-10.7 24-24s-10.7-24-24-24l-80 0c-39.7 0-77.3 8.8-111 24.5 23.3-70 89.2-120.5 167-120.5 66.4 0 115.8-22.1 148.7-44 19.2-12.8 35.5-28.1 50.7-45.3z',
			),
			'storico' => array(
				'colore'  => '#ba9400',
				'viewbox' => '0 0 384 512',
				'path'    => 'M32 0C14.3 0 0 14.3 0 32S14.3 64 32 64l0 11c0 42.4 16.9 83.1 46.9 113.1l67.9 67.9-67.9 67.9C48.9 353.9 32 394.6 32 437l0 11c-17.7 0-32 14.3-32 32s14.3 32 32 32l320 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l0-11c0-42.4-16.9-83.1-46.9-113.1l-67.9-67.9 67.9-67.9c30-30 46.9-70.7 46.9-113.1l0-11c17.7 0 32-14.3 32-32S369.7 0 352 0L32 0zM96 75l0-11 192 0 0 11c0 19-5.6 37.4-16 53L112 128c-10.3-15.6-16-34-16-53zm16 309c3.5-5.3 7.6-10.3 12.1-14.9l67.9-67.9 67.9 67.9c4.6 4.6 8.6 9.6 12.2 14.9L112 384z',
			),
			'urbanistico' => array(
				'colore'  => '#2f587e',
				'viewbox' => '0 0 512 512',
				'path'    => 'M256.5 0c14.7 0 28.2 8.1 35.2 21l216 400c6.7 12.4 6.4 27.4-.8 39.5-7.2 12.1-20.3 19.5-34.3 19.5l-432 0c-14.1 0-27.1-7.4-34.3-19.5s-7.5-27.1-.8-39.5l216-400 2.9-4.6C231.7 6.2 243.6 0 256.5 0zM170.4 249.9l26.8 26.8c6.2 6.2 16.4 6.2 22.6 0l43.3-43.3c6-6 14.1-9.4 22.6-9.4l42.8 0-72.1-133.5-86.1 159.4z',
			),
		)
	);
}

/**
 * Icona SVG di un paesaggio (colore del testo, salvo $colore).
 */
function ecomuseo_icona_paesaggio( $slug, $size = 20, $colore = 'currentColor' ) {
	$s = ecomuseo_stile_paesaggi()[ $slug ] ?? null;
	if ( ! $s ) {
		return '';
	}
	return sprintf(
		'<svg class="eco-ico" width="%1$d" height="%1$d" viewBox="%2$s" aria-hidden="true" focusable="false"><path fill="%3$s" d="%4$s"/></svg>',
		(int) $size,
		esc_attr( $s['viewbox'] ),
		esc_attr( $colore ),
		esc_attr( $s['path'] )
	);
}

/**
 * Colore di un paesaggio (oliva del brand se sconosciuto).
 */
function ecomuseo_colore_paesaggio( $slug ) {
	return ecomuseo_stile_paesaggi()[ $slug ]['colore'] ?? '#a1a00b';
}
