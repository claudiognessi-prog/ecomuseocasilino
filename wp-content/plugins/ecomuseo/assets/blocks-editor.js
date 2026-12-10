/* Ecomuseo – blocchi nell'editor. I blocchi sono dinamici: l'anteprima arriva dal server,
   qui ci sono solo le impostazioni nella barra laterale. Niente build: JavaScript semplice. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var be = wp.blockEditor;
	var c = wp.components;
	var useSelect = wp.data.useSelect;
	var SSR = wp.serverSideRender;
	var cfg = window.ecomuseoBlocchi || { paesaggi: [], quartieri: [] };

	// Tipo di oggetto che ogni blocco mostra (per il selettore nella barra laterale).
	var TIPI = {
		'ecomuseo/chip-paesaggi': 'eco_bene',
		'ecomuseo/bene-tipologia': 'eco_bene',
		'ecomuseo/bene-dati': 'eco_bene',
		'ecomuseo/bene-letture': 'eco_bene',
		'ecomuseo/bene-vincoli': 'eco_bene',
		'ecomuseo/bene-collegati': 'eco_bene',
		'ecomuseo/bene-fonti': 'eco_bene',
		'ecomuseo/bene-percorsi': 'eco_bene',
		'ecomuseo/bene-iccd': 'eco_bene',
		'ecomuseo/percorso-tappe': 'eco_percorso',
		'ecomuseo/percorso-allegati': 'eco_percorso',
		'ecomuseo/fonte-dati': 'eco_fonte',
		'ecomuseo/fonte-beni': 'eco_fonte',
		'ecomuseo/vincolo-dati': 'eco_vincolo',
		'ecomuseo/vincolo-beni': 'eco_vincolo'
	};
	var NOMI = { eco_bene: 'bene', eco_percorso: 'percorso', eco_fonte: 'fonte', eco_vincolo: 'vincolo' };
	var TUTTI = [
		'chip-paesaggi', 'bene-tipologia', 'bene-dati', 'bene-letture', 'bene-vincoli', 'bene-collegati',
		'bene-fonti', 'bene-percorsi', 'bene-iccd', 'barra-percorso', 'percorso-tappe', 'percorso-allegati',
		'fonte-dati', 'fonte-beni', 'vincolo-dati', 'vincolo-beni', 'mappa', 'elenco-beni', 'elenco-percorsi',
		'porte', 'paesaggi', 'briciole'
	];

	function Scelta( props ) {
		var tipo = props.tipo;
		var records = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'postType', tipo, {
				per_page: 100,
				orderby: 'title',
				order: 'asc',
				status: 'publish',
				_fields: 'id,title'
			} );
		}, [ tipo ] );
		var options = ( records || [] ).map( function ( r ) {
			return { value: String( r.id ), label: ( r.title && r.title.rendered ) || '#' + r.id };
		} );
		return el( c.ComboboxControl, {
			label: 'Quale ' + NOMI[ tipo ],
			help: 'Vuoto: quello della pagina (nei template di ' + NOMI[ tipo ] + ').',
			value: props.value ? String( props.value ) : '',
			options: options,
			onChange: function ( v ) {
				props.onChange( v ? parseInt( v, 10 ) : 0 );
			},
			onFilterValueChange: function () {}
		} );
	}

	function opzioni( lista, vuoto ) {
		return [ { value: '', label: vuoto } ].concat( lista );
	}

	function Impostazioni( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var tipo = TIPI[ props.name ];
		var campi = [];
		if ( tipo ) {
			campi.push( el( Scelta, { key: 'o', tipo: tipo, value: a.oggetto, onChange: function ( v ) { set( { oggetto: v } ); } } ) );
		}
		if ( 'titolo' in a ) {
			campi.push( el( c.TextControl, { key: 't', label: 'Titolo della sezione', help: 'Lascia vuoto per non mostrare il titolo.', value: a.titolo, onChange: function ( v ) { set( { titolo: v } ); } } ) );
		}
		if ( 'sottotitolo' in a ) {
			campi.push( el( c.TextControl, { key: 'st', label: 'Testo sotto il titolo', value: a.sottotitolo, onChange: function ( v ) { set( { sottotitolo: v } ); } } ) );
		}
		if ( 'contenuto' in a ) {
			campi.push( el( c.SelectControl, { key: 'c', label: 'Cosa mostra', value: a.contenuto, options: [
				{ value: 'auto', label: 'Automatico: il bene nella sua scheda, altrove tutti i beni' },
				{ value: 'tutti', label: 'Sempre tutti i beni (con i filtri qui sotto)' }
			], onChange: function ( v ) { set( { contenuto: v } ); } } ) );
		}
		if ( 'paesaggio' in a ) {
			campi.push( el( c.SelectControl, { key: 'p', label: 'Paesaggio', value: a.paesaggio, options: opzioni( cfg.paesaggi, 'Tutti i paesaggi' ), onChange: function ( v ) { set( { paesaggio: v } ); } } ) );
		}
		if ( 'quartiere' in a ) {
			campi.push( el( c.SelectControl, { key: 'q', label: 'Quartiere', value: a.quartiere, options: opzioni( cfg.quartieri, 'Tutti i quartieri' ), onChange: function ( v ) { set( { quartiere: v } ); } } ) );
		}
		if ( 'numero' in a ) {
			campi.push( el( c.RangeControl, { key: 'n', label: 'Quante schede', min: 1, max: 24, value: a.numero, onChange: function ( v ) { set( { numero: v } ); } } ) );
		}
		if ( 'ordine' in a ) {
			campi.push( el( c.SelectControl, { key: 'or', label: 'Ordine', value: a.ordine, options: [
				{ value: 'recenti', label: 'Più recenti' },
				{ value: 'titolo', label: 'Alfabetico' },
				{ value: 'casuale', label: 'Casuale' }
			], onChange: function ( v ) { set( { ordine: v } ); } } ) );
		}
		if ( 'altezza' in a ) {
			campi.push( el( c.RangeControl, { key: 'h', label: 'Altezza della mappa (pixel)', min: 200, max: 900, step: 20, value: a.altezza, onChange: function ( v ) { set( { altezza: v } ); } } ) );
		}
		[ [ 'etichette', 'Nomi dei beni sulla mappa' ], [ 'legenda', 'Legenda dei paesaggi' ], [ 'mostraMappa', 'Mostra la mappa' ], [ 'linkTutti', 'Link "vedi tutti"' ], [ 'link', 'Chip collegati all\'archivio' ] ].forEach( function ( t ) {
			if ( t[ 0 ] in a ) {
				campi.push( el( c.ToggleControl, { key: t[ 0 ], label: t[ 1 ], checked: !! a[ t[ 0 ] ], onChange: function ( v ) { var o = {}; o[ t[ 0 ] ] = v; set( o ); } } ) );
			}
		} );
		if ( ! campi.length ) {
			return null;
		}
		return el( be.InspectorControls, null, el( c.PanelBody, { title: 'Impostazioni', initialOpen: true }, campi ) );
	}

	function Edit( props ) {
		var blockProps = be.useBlockProps();
		var tipo = TIPI[ props.name ];
		var ctx = props.context || {};
		var fuoriContesto = tipo && ! props.attributes.oggetto && ctx.postType && ctx.postType !== tipo && 'wp_template' !== ctx.postType && 'wp_template_part' !== ctx.postType;
		var anteprima = fuoriContesto
			? el( c.Notice, { status: 'info', isDismissible: false }, 'Scegli il ' + NOMI[ tipo ] + ' da mostrare nella barra laterale.' )
			: el( c.Disabled, null, el( SSR, {
				block: props.name,
				attributes: props.attributes,
				urlQueryArgs: ctx.postId ? { post_id: ctx.postId } : {},
				LoadingResponsePlaceholder: function () { return el( c.Spinner ); }
			} ) );
		return el( 'div', blockProps, el( Impostazioni, props ), anteprima );
	}

	TUTTI.forEach( function ( n ) {
		wp.blocks.registerBlockType( 'ecomuseo/' + n, {
			edit: Edit,
			save: function () {
				return null;
			}
		} );
	} );
}( window.wp ) );
