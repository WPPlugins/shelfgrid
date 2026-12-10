/**
 * ShelfGrid → Global Kit → Extensions: a switch per extension (class-extensions-admin.php).
 *
 * Like Rank Math's modules, a switch saves at once (POST /shelfgrid/v1/extensions) and adds or
 * removes the extension's admin menu items in the sidebar straight away. Everything else the
 * extension does (blocks, front end) follows from the next page load.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var C = wp.components;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	if ( ! Array.isArray( window.shelfgridExtensions ) ) {
		return;
	}
	var ORDER = window.shelfgridExtensionsMenuOrder || [];

	/* Sidebar ------------------------------------------------------------- */

	var stash = {}; // href => the <li> taken out, put back as it was.

	function subList() {
		return document.querySelector( '#toplevel_page_shelfgrid .wp-submenu' );
	}

	function findSub( href ) {
		var list = subList();
		if ( ! list ) {
			return null;
		}
		var links = list.querySelectorAll( 'a' );
		for ( var i = 0; i < links.length; i++ ) {
			if ( links[ i ].getAttribute( 'href' ) === href ) {
				return links[ i ].closest( 'li' );
			}
		}
		return null;
	}

	function removeMenu( m ) {
		var li = m.top ? document.getElementById( m.id ) : findSub( m.href );
		if ( li ) {
			stash[ m.href ] = { li: li, next: li.nextElementSibling };
			li.parentNode.removeChild( li );
		}
	}

	function addMenu( m ) {
		if ( m.top ? document.getElementById( m.id ) : findSub( m.href ) ) {
			return;
		}
		var saved = stash[ m.href ];
		var li = saved ? saved.li : null;
		if ( m.top ) {
			if ( ! li ) {
				li = document.createElement( 'li' );
				li.id = m.id;
				li.className = 'menu-top';
				var a = document.createElement( 'a' );
				a.href = m.href;
				a.className = 'menu-top';
				var icon = document.createElement( 'div' );
				icon.className = 'wp-menu-image dashicons-before ' + ( m.icon || 'dashicons-admin-generic' );
				var name = document.createElement( 'div' );
				name.className = 'wp-menu-name';
				name.textContent = m.label;
				a.appendChild( icon );
				a.appendChild( name );
				li.appendChild( a );
			}
			var menu = document.getElementById( 'adminmenu' );
			var before = saved && saved.next && saved.next.parentNode === menu ? saved.next : document.getElementById( 'toplevel_page_shelfgrid' );
			menu.insertBefore( li, before );
			return;
		}
		var list = subList();
		if ( ! list ) {
			return;
		}
		if ( ! li ) {
			li = document.createElement( 'li' );
			var link = document.createElement( 'a' );
			link.href = m.href;
			link.textContent = m.label;
			li.appendChild( link );
		}
		// Before the first item that comes after it in SUBMENU_ORDER.
		var at = ORDER.indexOf( m.href );
		var ref = null;
		for ( var i = at + 1; at > -1 && i < ORDER.length && ! ref; i++ ) {
			ref = findSub( ORDER[ i ] );
		}
		list.insertBefore( li, ref );
	}

	function syncMenus( row, on ) {
		( row.menus || [] ).forEach( function ( m ) {
			if ( on ) {
				addMenu( m );
			} else {
				removeMenu( m );
			}
		} );
	}

	/* Tab ----------------------------------------------------------------- */

	function ExtensionsTab() {
		var rowsState = useState( window.shelfgridExtensions );
		var rows = rowsState[ 0 ];
		var busyState = useState( '' );
		var noticeState = useState( null );

		function toggle( row, value ) {
			var data = {};
			data[ row.slug ] = value;
			busyState[ 1 ]( row.slug );
			noticeState[ 1 ]( null );
			// Show it switched at once; undone if the save fails.
			rowsState[ 1 ]( rows.map( function ( r ) {
				return r.slug === row.slug ? Object.assign( {}, r, { enabled: value } ) : r;
			} ) );
			syncMenus( row, value );
			wp.apiFetch( { path: '/shelfgrid/v1/extensions', method: 'POST', data: { enabled: data } } )
				.then( function ( res ) {
					window.shelfgridExtensions = res;
					rowsState[ 1 ]( res );
					noticeState[ 1 ]( {
						status: 'success',
						/* translators: %s: extension name. */
						text: sprintf( value ? __( '%s switched on.' ) : __( '%s switched off.' ), row.name )
					} );
				} )
				.catch( function ( err ) {
					syncMenus( row, ! value );
					rowsState[ 1 ]( window.shelfgridExtensions );
					noticeState[ 1 ]( { status: 'error', text: ( err && err.message ) || __( 'Save failed.' ) } );
				} )
				.finally( function () {
					busyState[ 1 ]( '' );
				} );
		}

		return el(
			'div',
			{ className: 'shelfgrid-kit-panel shelfgrid-kit-extensions' },
			el(
				'div',
				{ style: { display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 16, marginBottom: 16, minHeight: 24 } },
				el( 'p', { className: 'desc', style: { margin: 0 } }, __( 'Switch off the features you do not use: their menus, blocks and scripts stop loading. Each switch saves at once. Content made with an extension stays saved and comes back when you switch it on again.' ) ),
				noticeState[ 0 ] ? el( 'span', { style: { flex: 'none', color: 'error' === noticeState[ 0 ].status ? '#cc1818' : '#007017' } }, noticeState[ 0 ].text ) : null
			),
			el(
				'div',
				{ style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(320px, 1fr))', gap: 16 } },
				rows.map( function ( r ) {
					return el(
						'div',
						{ key: r.slug, style: { background: '#fff', border: '1px solid #dcdcde', borderRadius: 8, padding: '16px 18px', opacity: busyState[ 0 ] === r.slug ? 0.6 : 1 } },
						el( C.ToggleControl, {
							__nextHasNoMarginBottom: true,
							label: el( 'strong', null, r.name ),
							checked: !! r.enabled,
							disabled: !! busyState[ 0 ],
							onChange: function ( v ) {
								toggle( r, v );
							}
						} ),
						r.description ? el( 'p', { style: { margin: '8px 0 0', color: '#646970' } }, r.description ) : null,
						r.forced ? el( 'p', { style: { margin: '6px 0 0', color: '#b32d2e' } }, __( 'A filter (shelfgrid/extension_enabled) overrides this switch.' ) ) : null
					);
				} )
			)
		);
	}

	window.shelfgridKitTabs = ( window.shelfgridKitTabs || [] ).concat( [
		{
			name: 'extensions',
			title: __( 'Extensions' ),
			icon: 'admin-plugins',
			render: function () {
				return el( ExtensionsTab );
			}
		}
	] );
}( window.wp ) );
