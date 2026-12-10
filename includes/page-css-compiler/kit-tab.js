/**
 * ShelfGrid → Global Kit → "Performance": the Page CSS Compiler switch and its
 * cache (includes/page-css-compiler). Added through window.shelfgridKitTabs and
 * saved straight away to /shelfgrid/v1/page-css, apart from "Save Kit".
 */
( function ( wp ) {
	if ( ! wp || ! window.shelfgridPageCss ) {
		return;
	}

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var C = wp.components;
	var apiFetch = wp.apiFetch;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;

	function kb( bytes ) {
		return bytes < 1024 ? bytes + ' B' : ( bytes / 1024 ).toFixed( bytes < 10240 ? 1 : 0 ) + ' KB';
	}

	function PerformanceTab() {
		var st = useState( window.shelfgridPageCss );
		var busy = useState( '' );
		var notice = useState( null );
		var s = st[ 0 ];

		function call( path, data, kind, done ) {
			busy[ 1 ]( kind );
			notice[ 1 ]( null );
			apiFetch( { path: path, method: 'POST', data: data } )
				.then( function ( res ) {
					window.shelfgridPageCss = res;
					st[ 1 ]( res );
					notice[ 1 ]( { ok: true, text: done( res ) } );
				} )
				.catch( function ( err ) {
					notice[ 1 ]( { ok: false, text: ( err && err.message ) || __( 'Something went wrong.' ) } );
				} )
				.then( function () {
					busy[ 1 ]( '' );
				} );
		}

		var on = s.on || s.forced;

		return el(
			'div',
			{ className: 'shelfgrid-kit-panel', style: { maxWidth: 760 } },
			el( 'h2', null, __( 'Page CSS Compiler' ) ),
			el( 'p', { className: 'description' }, __( 'Serves each page one combined, minified stylesheet of the ShelfGrid blocks it uses, plus one file of its block settings, instead of a separate file per block and per template. Fewer requests, and nothing is loaded twice. A page builds its files on its first visit, and again when the page or one of its Theme Builder templates is saved. The editor is not affected.' ) ),
			el( C.ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __( 'Combine page CSS' ),
				help: s.forced ? __( 'Switched on by the shelfgrid/page_css_compiler filter.' ) : null,
				checked: !! on,
				disabled: !! busy[ 0 ] || s.forced,
				onChange: function ( v ) {
					call( '/shelfgrid/v1/page-css', { on: !! v }, 'toggle', function ( res ) {
						return res.on ? __( 'Switched on. Pages build their stylesheet on their next visit.' ) : __( 'Switched off. Pages use the separate block stylesheets again.' );
					} );
				}
			} ),
			el( 'h3', { style: { marginTop: 28 } }, __( 'Cache' ) ),
			el(
				'p',
				{ className: 'description' },
				sprintf(
					/* translators: 1: number of pages, 2: number of files, 3: size. */
					__( '%1$d page(s) cached: %2$d file(s), %3$s in uploads/shelfgrid-page-css.' ),
					s.pages,
					s.files,
					kb( s.bytes )
				)
			),
			el( 'p', { className: 'description' }, __( 'Clear & rebuild deletes every cached file and builds again each page that had one. Use it after changing the Global Kit or updating the plugin, or when a page looks out of date.' ) ),
			el(
				'div',
				{ style: { display: 'flex', alignItems: 'center', gap: 12, flexWrap: 'wrap', marginTop: 12 } },
				el( C.Button, {
					variant: 'secondary',
					isBusy: 'rebuild' === busy[ 0 ],
					disabled: !! busy[ 0 ],
					onClick: function () {
						call( '/shelfgrid/v1/page-css/rebuild', {}, 'rebuild', function ( res ) {
							if ( ! ( res.on || res.forced ) ) {
								return __( 'Cache cleared.' );
							}
							return sprintf(
								/* translators: %d: number of pages. */
								__( 'Cache cleared and %d page(s) rebuilt. Others build on their next visit.' ),
								res.built
							) + ( res.failed ? ' ' + sprintf( __( '%d could not be built.' ), res.failed ) : '' );
						} );
					}
				}, on ? __( 'Clear & rebuild cache' ) : __( 'Clear cache' ) ),
				notice[ 0 ] ? el( 'span', { style: { color: notice[ 0 ].ok ? '#007017' : '#cc1818' } }, notice[ 0 ].text ) : null
			)
		);
	}

	window.shelfgridKitTabs = ( window.shelfgridKitTabs || [] ).concat( [
		{
			name: 'performance',
			title: __( 'Performance' ),
			icon: 'performance',
			render: function () {
				return el( PerformanceTab );
			}
		}
	] );
}( window.wp ) );
