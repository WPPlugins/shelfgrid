/**
 * Puts the selected page template's class (e.g. shelfgrid-template-canvas) on the
 * editor canvas's <html>, so editor-canvas.css can mirror the frontend width.
 * <html> is used because React owns the body / wrapper class names.
 */
( function ( wp, config ) {
	if ( ! wp || ! wp.data || ! config ) {
		return;
	}

	var classes = config.classes || {};
	var all = Object.keys( classes ).map( function ( slug ) {
		return classes[ slug ];
	} );
	var watched = new WeakSet();
	var lastTemplate = null;
	var lastDoc = null;

	function currentTemplate() {
		var editor = wp.data.select( 'core/editor' );
		return ( editor && editor.getEditedPostAttribute( 'template' ) ) || '';
	}

	function apply( doc, template ) {
		if ( ! doc || ! doc.documentElement ) {
			return;
		}
		var list = doc.documentElement.classList;
		all.forEach( function ( cls ) {
			list.remove( cls );
		} );
		if ( classes[ template ] ) {
			list.add( classes[ template ] );
		}
	}

	function sync( force ) {
		var template = currentTemplate();
		var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
		var doc = iframe ? iframe.contentDocument : null;

		// The iframe swaps its document when it (re)loads, e.g. on device preview.
		if ( iframe && ! watched.has( iframe ) ) {
			watched.add( iframe );
			iframe.addEventListener( 'load', function () {
				sync( true );
			} );
		}

		if ( ! force && template === lastTemplate && doc === lastDoc ) {
			return;
		}
		lastTemplate = template;
		lastDoc = doc;
		apply( document, template );
		apply( doc, template );
	}

	wp.domReady( function () {
		sync( true );
		wp.data.subscribe( function () {
			sync( false );
		} );
	} );
} )( window.wp, window.shelfgridBCPageTemplates );
