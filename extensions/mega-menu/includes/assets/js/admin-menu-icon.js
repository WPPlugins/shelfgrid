/**
 * Appearance → Menus: the "Use an image instead" button of the menu icon field opens the media
 * library and stores the attachment ID; "Remove image" clears it.
 */
( function ( $ ) {
	'use strict';

	var frame;
	var current;

	$( document ).on( 'click', '.shelfgrid-menu-icon-pick', function ( e ) {
		e.preventDefault();
		current = $( this ).closest( '.shelfgrid-menu-icon-image' );

		if ( ! frame ) {
			frame = wp.media( {
				title: 'Menu icon',
				library: { type: 'image' },
				multiple: false,
			} );
			frame.on( 'select', function () {
				var file = frame.state().get( 'selection' ).first().toJSON();
				var url = file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url;
				current.find( 'input[type=hidden]' ).val( file.id ).trigger( 'change' );
				current.find( 'img' ).attr( 'src', url ).show();
				current.find( '.shelfgrid-menu-icon-remove' ).show();
			} );
		}
		frame.open();
	} );

	$( document ).on( 'click', '.shelfgrid-menu-icon-remove', function ( e ) {
		e.preventDefault();
		var box = $( this ).closest( '.shelfgrid-menu-icon-image' );
		box.find( 'input[type=hidden]' ).val( '' ).trigger( 'change' );
		box.find( 'img' ).attr( 'src', '' ).hide();
		$( this ).hide();
	} );
}( jQuery ) );
