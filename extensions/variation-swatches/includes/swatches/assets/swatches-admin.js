/**
 * Admin for Swatches: colour pickers (attribute terms, product → Swatches tab) and the term
 * swatch-image picker. The add-term form is AJAX, so pickers reset after a term is added.
 */
( function ( $ ) {
	'use strict';

	function pickers( scope ) {
		$( scope || document ).find( '.shelfgrid-sw-color' ).each( function () {
			if ( ! $( this ).hasClass( 'wp-color-picker' ) && $.fn.wpColorPicker ) {
				$( this ).wpColorPicker();
			}
		} );
	}

	$( document ).on( 'click', '.shelfgrid-sw-media__pick', function ( e ) {
		e.preventDefault();
		var $box = $( this ).closest( '[data-shelfgrid-sw-media]' );
		var frame = wp.media( { title: 'Swatch image', button: { text: 'Use image' }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
			$box.find( 'input' ).val( a.id );
			$box.find( '.shelfgrid-sw-media__preview' ).html( $( '<img>' ).attr( { src: src, alt: '' } ) );
			$box.find( '.shelfgrid-sw-media__clear' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.shelfgrid-sw-media__clear', function ( e ) {
		e.preventDefault();
		var $box = $( this ).closest( '[data-shelfgrid-sw-media]' );
		$box.find( 'input' ).val( '' );
		$box.find( '.shelfgrid-sw-media__preview' ).empty();
		$( this ).prop( 'hidden', true );
	} );

	// Term added over AJAX: clear the add form's swatch fields.
	$( document ).ajaxComplete( function ( e, xhr, settings ) {
		if ( settings && settings.data && -1 !== String( settings.data ).indexOf( 'action=add-tag' ) ) {
			var $form = $( '#addtag' );
			$form.find( '.shelfgrid-sw-color' ).val( '' ).trigger( 'change' );
			$form.find( '[data-shelfgrid-sw-media] input' ).val( '' );
			$form.find( '.shelfgrid-sw-media__preview' ).empty();
			$form.find( '.shelfgrid-sw-media__clear' ).prop( 'hidden', true );
		}
	} );

	$( function () {
		pickers();
	} );
}( jQuery ) );
