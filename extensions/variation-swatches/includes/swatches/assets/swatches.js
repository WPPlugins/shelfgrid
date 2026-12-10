/**
 * Swatches (class-swatches.php). Each .shelfgrid-sw-field holds WooCommerce's hidden <select> and a
 * radiogroup of swatches. A swatch sets the select and fires change, and WooCommerce's variation
 * script does the rest. After WooCommerce updates the options (woocommerce_update_variation_values)
 * the swatches mirror them back:
 *   option gone (no variation has this value with the current picks)  → is-unavailable
 *   every matching variation out of stock (from the variation JSON)   → is-oos (still pickable)
 * The picked value is added to the attribute's label ("Color: Navy").
 *
 * Speed: on hover / focus a swatch prefetches the first photo of the variation it would pick, so
 * the gallery swap (product-gallery.js) shows a cached image.
 */
( function ( $ ) {
	'use strict';
	if ( ! $ ) {
		return;
	}

	function fieldsOf( form ) {
		return Array.prototype.slice.call( form.querySelectorAll( '.shelfgrid-sw-field' ) );
	}

	function selectOf( field ) {
		return field.querySelector( 'select' );
	}

	function picks( form ) {
		var out = {};
		Array.prototype.forEach.call( form.querySelectorAll( '.variations select' ), function ( s ) {
			out[ s.getAttribute( 'data-attribute_name' ) || s.name ] = s.value;
		} );
		return out;
	}

	function variations( form ) {
		var v = $( form ).data( 'product_variations' );
		return Array.isArray( v ) ? v : null;
	}

	/** Variations that fit the current picks with name = value ('' in a variation = any). */
	function matching( list, chosen, name, value ) {
		return list.filter( function ( v ) {
			var a = v.attributes || {};
			return Object.keys( chosen ).every( function ( k ) {
				var want = k === name ? value : chosen[ k ];
				return ! want || ! a[ k ] || a[ k ] === want;
			} );
		} );
	}

	function sync( form ) {
		var list = variations( form );
		var chosen = picks( form );
		fieldsOf( form ).forEach( function ( field ) {
			var select = selectOf( field );
			if ( ! select ) {
				return;
			}
			var name = field.getAttribute( 'data-attribute_name' );
			var items = Array.prototype.slice.call( field.querySelectorAll( '.shelfgrid-sw__item' ) );
			var focusable = null;
			items.forEach( function ( item ) {
				var value = item.getAttribute( 'data-value' );
				var option = Array.prototype.find.call( select.options, function ( o ) {
					return o.value === value;
				} );
				var on = select.value === value;
				var unavailable = ! option || option.disabled;
				var oos = false;
				if ( ! unavailable && list ) {
					var fits = matching( list, chosen, name, value );
					oos = fits.length > 0 && fits.every( function ( v ) {
						return ! v.is_in_stock;
					} );
				}
				item.classList.toggle( 'is-selected', on );
				item.classList.toggle( 'is-unavailable', unavailable );
				item.classList.toggle( 'is-oos', oos );
				item.setAttribute( 'aria-checked', on ? 'true' : 'false' );
				item.setAttribute( 'aria-disabled', unavailable ? 'true' : 'false' );
				item.tabIndex = -1;
				if ( on || ( ! focusable && ! unavailable ) ) {
					focusable = on ? item : focusable || item;
				}
			} );
			if ( focusable ) {
				focusable.tabIndex = 0;
			}
			// "Color: Navy" in WooCommerce's label cell.
			var row = field.closest( 'tr' );
			var label = row && row.querySelector( 'th label, .label label' );
			if ( label ) {
				var current = label.querySelector( '.shelfgrid-sw-current' );
				if ( ! current ) {
					current = document.createElement( 'span' );
					current.className = 'shelfgrid-sw-current';
					label.appendChild( current );
				}
				var picked = select.value ? select.options[ select.selectedIndex ] : null;
				current.textContent = picked ? picked.textContent : '';
			}
		} );
	}

	function pick( item ) {
		var field = item.closest( '.shelfgrid-sw-field' );
		var select = field && selectOf( field );
		if ( ! select || item.classList.contains( 'is-unavailable' ) ) {
			return;
		}
		var value = item.getAttribute( 'data-value' );
		$( select ).val( select.value === value ? '' : value ).trigger( 'change' );
		sync( item.closest( 'form' ) );
	}

	/* ---- Prefetch the photo a swatch would show ------------------------- */

	var fetched = {};
	function prefetch( item ) {
		var form = item.closest( 'form' );
		var field = item.closest( '.shelfgrid-sw-field' );
		var list = form && variations( form );
		if ( ! list || ! field ) {
			return;
		}
		var fits = matching( list, picks( form ), field.getAttribute( 'data-attribute_name' ), item.getAttribute( 'data-value' ) );
		var v = fits[ 0 ];
		var img = v && ( ( v.shelfgrid_gallery && v.shelfgrid_gallery[ 0 ] ) || v.image );
		var src = img && img.src;
		if ( ! src || fetched[ src ] ) {
			return;
		}
		fetched[ src ] = true;
		var pre = new Image();
		if ( img.srcset ) {
			pre.sizes = img.sizes || '';
			pre.srcset = img.srcset;
		}
		pre.src = src;
	}

	/* ---- Events ----------------------------------------------------------- */

	$( document )
		.on( 'click', '.shelfgrid-sw__item', function ( e ) {
			e.preventDefault();
			pick( this );
		} )
		.on( 'keydown', '.shelfgrid-sw__item', function ( e ) {
			var keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
			if ( ' ' === e.key || 'Enter' === e.key ) {
				e.preventDefault();
				pick( this );
				return;
			}
			if ( ! keys[ e.key ] ) {
				return;
			}
			e.preventDefault();
			var items = Array.prototype.filter.call( this.parentNode.querySelectorAll( '.shelfgrid-sw__item' ), function ( i ) {
				return ! i.classList.contains( 'is-unavailable' );
			} );
			var next = items[ ( items.indexOf( this ) + keys[ e.key ] + items.length ) % items.length ];
			if ( next ) {
				next.focus();
				pick( next );
			}
		} )
		.on( 'pointerenter focusin', '.shelfgrid-sw__item', function () {
			prefetch( this );
		} )
		.on( 'wc_variation_form woocommerce_update_variation_values reset_data found_variation', '.variations_form', function () {
			sync( this );
		} )
		.on( 'change', '.variations_form .variations select', function () {
			sync( this.form );
		} );

	$( function () {
		$( '.variations_form' ).each( function () {
			sync( this );
		} );
	} );
}( window.jQuery ) );
