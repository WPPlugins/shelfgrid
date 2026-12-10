/**
 * Product edit screen: the "Variation gallery" field in each variation panel
 * (Product_Gallery::variation_field). Pick images with the media library, drag to reorder, × to
 * remove; the ids go into the hidden input, whose change event tells WooCommerce the variation
 * needs saving. Variation panels load over AJAX, so everything is delegated.
 */
( function ( $ ) {
	'use strict';

	function store( $field ) {
		var ids = $field.find( '.shelfgrid-vg__list li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$field.find( '.shelfgrid-vg__ids' ).val( ids.join( ',' ) ).trigger( 'change' );
	}

	function sortable( $field ) {
		var $list = $field.find( '.shelfgrid-vg__list' );
		if ( $list.data( 'ui-sortable' ) ) {
			return;
		}
		$list.sortable( {
			items: 'li',
			cursor: 'move',
			tolerance: 'pointer',
			update: function () {
				store( $field );
			},
		} );
	}

	$( document ).on( 'click', '.shelfgrid-vg__add', function ( e ) {
		e.preventDefault();
		var $field = $( this ).closest( '[data-shelfgrid-vg]' );
		var frame = wp.media( {
			title: 'Variation gallery',
			button: { text: 'Add to gallery' },
			library: { type: 'image' },
			multiple: 'add',
		} );
		frame.on( 'select', function () {
			var $list = $field.find( '.shelfgrid-vg__list' );
			frame.state().get( 'selection' ).each( function ( att ) {
				var a = att.toJSON();
				if ( $list.find( 'li[data-id="' + a.id + '"]' ).length ) {
					return;
				}
				var src = ( a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url );
				$list.append(
					$( '<li>' ).attr( 'data-id', a.id )
						.append( $( '<img>' ).attr( { src: src, alt: '' } ) )
						.append( $( '<button type="button" class="shelfgrid-vg__remove" aria-label="Remove image">×</button>' ) )
				);
			} );
			sortable( $field );
			store( $field );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.shelfgrid-vg__remove', function ( e ) {
		e.preventDefault();
		var $field = $( this ).closest( '[data-shelfgrid-vg]' );
		$( this ).closest( 'li' ).remove();
		store( $field );
	} );

	$( document ).on( 'woocommerce_variations_loaded woocommerce_variations_added', function () {
		$( '[data-shelfgrid-vg]' ).each( function () {
			sortable( $( this ) );
		} );
	} );
}( jQuery ) );
