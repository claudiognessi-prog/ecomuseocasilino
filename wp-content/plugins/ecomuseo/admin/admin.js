/* Ecomuseo – script dei riquadri di amministrazione. */
( function ( $ ) {
	'use strict';

	// Schede delle letture.
	$( document ).on( 'click', '.eco-tab', function () {
		var key = $( this ).data( 'tab' );
		var box = $( this ).closest( '.inside' );
		box.find( '.eco-tab' ).removeClass( 'is-active' ).attr( 'aria-selected', 'false' );
		$( this ).addClass( 'is-active' ).attr( 'aria-selected', 'true' );
		box.find( '.eco-panel' ).removeClass( 'is-active' );
		box.find( '.eco-panel[data-panel="' + key + '"]' ).addClass( 'is-active' );
	} );

	// Selettore di contenuti collegati (fonti, vincoli).
	function pickerSync( picker ) {
		var ids = picker.find( '.eco-picker-list li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		picker.find( '.eco-picker-value' ).val( ids.join( ',' ) );
		picker.find( '.eco-picker-empty' ).toggle( ids.length === 0 );
	}
	$( document ).on( 'click', '.eco-picker-add', function () {
		var picker = $( this ).closest( '.eco-picker' );
		var sel = picker.find( '.eco-picker-select' );
		var id = parseInt( sel.val(), 10 );
		if ( ! id || picker.find( '.eco-picker-list li[data-id="' + id + '"]' ).length ) {
			return;
		}
		var label = sel.find( 'option:selected' ).text();
		var li = $( '<li/>' ).attr( 'data-id', id )
			.append( '<span class="dashicons dashicons-menu" aria-hidden="true"></span>' )
			.append( $( '<span/>' ).text( label ) )
			.append( ' ' )
			.append( $( '<button type="button" class="button-link eco-remove"/>' ).text( 'Rimuovi' ) );
		picker.find( '.eco-picker-list' ).append( li );
		if ( ! picker.find( '.eco-picker-empty' ).length ) {
			picker.find( '.eco-picker-list' ).after( $( '<p class="description eco-picker-empty"/>' ).text( picker.data( 'empty' ) ) );
		}
		sel.val( '' );
		pickerSync( picker );
	} );
	$( document ).on( 'click', '.eco-picker .eco-remove', function () {
		var picker = $( this ).closest( '.eco-picker' );
		$( this ).closest( 'li' ).remove();
		pickerSync( picker );
	} );

	// Galleria.
	function gallerySync( g ) {
		var ids = g.find( '.eco-gallery-list li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		g.find( '.eco-gallery-value' ).val( ids.join( ',' ) );
	}
	$( document ).on( 'click', '.eco-gallery-add', function ( e ) {
		e.preventDefault();
		var g = $( this ).closest( '.eco-gallery' );
		var frame = wp.media( {
			title: 'Immagini della lettura',
			button: { text: 'Aggiungi' },
			library: { type: 'image' },
			multiple: true
		} );
		frame.on( 'select', function () {
			frame.state().get( 'selection' ).each( function ( att ) {
				var a = att.toJSON();
				if ( g.find( 'li[data-id="' + a.id + '"]' ).length ) {
					return;
				}
				var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				g.find( '.eco-gallery-list' ).append(
					$( '<li/>' ).attr( 'data-id', a.id )
						.append( $( '<img/>' ).attr( { src: src, alt: '' } ) )
						.append( '<button type="button" class="eco-remove" aria-label="Rimuovi immagine">×</button>' )
				);
			} );
			gallerySync( g );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '.eco-gallery .eco-remove', function () {
		var g = $( this ).closest( '.eco-gallery' );
		$( this ).closest( 'li' ).remove();
		gallerySync( g );
	} );

	// Righe ripetibili (relazioni, tappe, allegati).
	var counter = Date.now();
	$( document ).on( 'click', '.eco-row-add', function () {
		var table = $( this ).closest( '.inside' ).find( '.eco-repeater' );
		var tpl = table.find( 'tr.eco-tpl' );
		var idx = 'n' + ( counter++ );
		var row = tpl.clone().removeClass( 'eco-tpl' ).removeAttr( 'hidden' );
		row.find( '[name]' ).each( function () {
			this.name = this.name.replace( '__i__', idx );
			this.disabled = false;
		} );
		tpl.before( row );
		row.find( 'select, input' ).first().trigger( 'focus' );
	} );
	$( document ).on( 'click', '.eco-row-remove', function () {
		$( this ).closest( 'tr' ).remove();
	} );

	// File per gli allegati.
	$( document ).on( 'click', '.eco-media-pick', function ( e ) {
		e.preventDefault();
		var cell = $( this ).closest( '.eco-media' );
		var frame = wp.media( { title: 'Scegli un file', button: { text: 'Usa questo file' }, multiple: false } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			cell.find( '.eco-media-id' ).val( a.id );
			cell.find( '.eco-media-name' ).text( a.filename || a.title );
			var titolo = cell.closest( 'tr' ).find( 'input[name$="[titolo]"]' );
			if ( ! titolo.val() ) {
				titolo.val( a.title );
			}
		} );
		frame.open();
	} );

	// Trascinamento.
	$( function () {
		$( '.eco-sortable tbody' ).sortable( { handle: '.eco-handle', items: 'tr:not(.eco-tpl)', axis: 'y' } );
		$( '.eco-picker-list' ).sortable( {
			axis: 'y',
			update: function () {
				pickerSync( $( this ).closest( '.eco-picker' ) );
			}
		} );
		$( '.eco-gallery-list' ).sortable( {
			update: function () {
				gallerySync( $( this ).closest( '.eco-gallery' ) );
			}
		} );
	} );
}( jQuery ) );
