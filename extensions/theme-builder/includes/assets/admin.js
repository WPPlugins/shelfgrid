/* Theme Builder: Type + display conditions edited in a popup opened from the list's
 * Display Conditions column. State = [ { type: include|exclude, name: rule, ids: [] } ],
 * loaded from the edit button's data-config; Save posts it to admin-ajax and reloads the list.
 * Rules come grouped from PHP and are filtered by the chosen Template Type; "specific items"
 * are searched over admin-ajax. */
( () => {
	const dialog = document.getElementById( 'shelfgrid-tb-dialog' );
	const dataEl = document.getElementById( 'shelfgrid-tb-data' );
	if ( ! dialog || ! dataEl ) return;

	const root = document.getElementById( 'shelfgrid-tb-conditions' );
	const typeSelect = document.getElementById( 'shelfgrid-tb-type' );
	const nameEl = document.getElementById( 'shelfgrid-tb-dialog-name' );
	const statusEl = document.getElementById( 'shelfgrid-tb-dialog-status' );
	const msgEl = dialog.querySelector( '.shelfgrid-tb-dialog-msg' );
	const saveBtn = dialog.querySelector( '.shelfgrid-tb-dialog-save' );

	const data = JSON.parse( dataEl.textContent );
	let labels = {};
	let rows = [];
	let templateId = 0;
	let placeOpen = () => {}; // re-places the results list that is showing, if any.

	const el = ( tag, attrs = {}, ...kids ) => {
		const n = document.createElement( tag );
		Object.entries( attrs ).forEach( ( [ k, v ] ) => ( k.startsWith( 'on' ) ? n.addEventListener( k.slice( 2 ), v ) : k === 'className' ? ( n.className = v ) : n.setAttribute( k, v ) ) );
		kids.flat().forEach( ( k ) => k != null && n.append( k ) );
		return n;
	};
	const ruleDef = ( name ) => {
		for ( const g of Object.values( data.catalogue ) ) if ( g[ name ] ) return g[ name ];
		return null;
	};
	const allowedGroups = () => data.groups[ typeSelect.value ] || [];
	const firstRule = () => Object.keys( data.catalogue[ allowedGroups()[ 0 ] ] || {} )[ 0 ] || 'general';

	const search = ( def, q ) => {
		const u = new URL( data.ajax );
		u.search = new URLSearchParams( { action: 'shelfgrid_tb_search', nonce: data.searchNonce, object: def[ 1 ], sub: def[ 2 ], q } );
		return fetch( u, { credentials: 'same-origin' } ).then( ( r ) => r.json() ).then( ( j ) => ( j.success ? j.data : [] ) );
	};

	const picker = ( row ) => {
		const def = ruleDef( row.name );
		if ( ! def || ! def[ 1 ] ) return el( 'span', { className: 'shelfgrid-tb-all' }, '' );
		const box = el( 'div', { className: 'shelfgrid-tb-picker' } );
		const chips = el( 'span', { className: 'shelfgrid-tb-chips' } );
		const list = el( 'ul', { className: 'shelfgrid-tb-results', hidden: '' } );
		// The list is position:fixed, so it sits against the picker box and opens upward when
		// there is no room below. The popup body scrolls, so it is re-placed on scroll / resize.
		const place = () => {
			const r = box.getBoundingClientRect();
			const up = window.innerHeight - r.bottom < 220 && r.top > window.innerHeight - r.bottom;
			list.style.left = r.left + 'px';
			list.style.width = r.width + 'px';
			list.style.top = up ? 'auto' : r.bottom + 2 + 'px';
			list.style.bottom = up ? window.innerHeight - r.top + 2 + 'px' : 'auto';
		};
		const field = el( 'input', { type: 'search', placeholder: row.ids.length ? 'Add more…' : 'All (or search to pick specific items)', autocomplete: 'off' } );
		const drawChips = () => {
			chips.replaceChildren( ...row.ids.map( ( id ) => el( 'span', { className: 'shelfgrid-tb-chip' }, labels[ row.name + ':' + id ] || '#' + id,
				el( 'button', { type: 'button', 'aria-label': 'Remove', onclick: () => { row.ids = row.ids.filter( ( x ) => x !== id ); drawChips(); } }, '×' ) ) ) );
			field.placeholder = row.ids.length ? 'Add more…' : 'All (or search to pick specific items)';
		};
		let timer;
		field.addEventListener( 'input', () => {
			clearTimeout( timer );
			timer = setTimeout( () => search( def, field.value ).then( ( items ) => {
				list.replaceChildren( ...( items.length ? items : [ { id: 0, text: 'No results' } ] ).map( ( it ) => el( 'li', it.id ? {
					onmousedown: ( e ) => {
						e.preventDefault();
						if ( ! row.ids.includes( it.id ) ) row.ids.push( it.id );
						labels[ row.name + ':' + it.id ] = it.text;
						field.value = '';
						list.hidden = true;
						drawChips();
					},
				} : { className: 'is-empty' }, it.text ) ) );
				list.hidden = false;
				place();
				placeOpen = place;
			} ), 250 );
		} );
		field.addEventListener( 'blur', () => setTimeout( () => ( list.hidden = true ), 150 ) );
		drawChips();
		box.append( chips, field, list );
		return box;
	};

	const ruleSelect = ( row ) => {
		const s = el( 'select', { onchange: () => { row.name = s.value; row.ids = []; draw(); } } );
		allowedGroups().forEach( ( g ) => {
			const og = el( 'optgroup', { label: g } );
			Object.entries( data.catalogue[ g ] || {} ).forEach( ( [ k, def ] ) => og.append( el( 'option', { value: k }, def[ 0 ] ) ) );
			s.append( og );
		} );
		if ( ! ruleDef( row.name ) || ! [ ...s.options ].some( ( o ) => o.value === row.name ) ) {
			s.append( el( 'option', { value: row.name }, ( ruleDef( row.name ) || [ row.name ] )[ 0 ] + ' (not for this type)' ) );
		}
		s.value = row.name;
		return s;
	};

	const draw = () => {
		root.replaceChildren(
			...rows.map( ( row, i ) => {
				const t = el( 'select', { className: 'shelfgrid-tb-incl is-' + row.type, onchange: () => { row.type = t.value; t.className = 'shelfgrid-tb-incl is-' + t.value; } },
					el( 'option', { value: 'include' }, 'Include' ), el( 'option', { value: 'exclude' }, 'Exclude' ) );
				t.value = row.type;
				return el( 'div', { className: 'shelfgrid-tb-row' }, t, ruleSelect( row ), picker( row ),
					el( 'button', { type: 'button', className: 'shelfgrid-tb-remove', 'aria-label': 'Remove condition', onclick: () => { rows.splice( i, 1 ); draw(); } }, '×' ) );
			} ),
			el( 'button', { type: 'button', className: 'button shelfgrid-tb-add', onclick: () => { rows.push( { type: 'include', name: firstRule(), ids: [] } ); draw(); } }, '+ Add Condition' ),
			rows.length ? '' : el( 'p', { className: 'description' }, 'No conditions: this template is not displayed anywhere yet.' )
		);
	};

	const open = ( btn ) => {
		const cfg = JSON.parse( btn.dataset.config );
		templateId = cfg.id;
		labels = cfg.labels || {};
		rows = cfg.rows || [];
		typeSelect.value = cfg.type;
		nameEl.textContent = cfg.title;
		statusEl.textContent = 'publish' === cfg.status ? 'Active: published templates are shown wherever their conditions match.' : 'Inactive until published.';
		msgEl.textContent = '';
		saveBtn.disabled = false;
		draw();
		dialog.showModal();
	};

	const save = () => {
		saveBtn.disabled = true;
		msgEl.textContent = 'Saving...';
		fetch( data.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			body: new URLSearchParams( { action: 'shelfgrid_tb_save', nonce: data.saveNonce, id: templateId, type: typeSelect.value, conditions: JSON.stringify( rows ) } ),
		} )
			.then( ( r ) => r.json() )
			.then( ( j ) => {
				if ( ! j.success ) throw new Error( 'save failed' );
				location.reload();
			} )
			.catch( () => {
				saveBtn.disabled = false;
				msgEl.textContent = 'Could not save. Try again.';
			} );
	};

	document.addEventListener( 'click', ( e ) => {
		const btn = e.target.closest( '.shelfgrid-tb-edit' );
		if ( btn ) open( btn );
	} );
	dialog.querySelector( '.shelfgrid-tb-dialog-close' ).addEventListener( 'click', () => dialog.close() );
	dialog.querySelector( '.shelfgrid-tb-dialog-cancel' ).addEventListener( 'click', () => dialog.close() );
	saveBtn.addEventListener( 'click', save );
	// A new type none of whose rules fit (Header → Single Product): start from that type's default rule.
	typeSelect.addEventListener( 'change', () => {
		const allowed = allowedGroups().flatMap( ( g ) => Object.keys( data.catalogue[ g ] || {} ) );
		if ( ! rows.some( ( r ) => allowed.includes( r.name ) ) ) {
			rows = [ { type: 'include', name: ( data.defaults || {} )[ typeSelect.value ] || firstRule(), ids: [] } ];
		}
		draw();
	} );
	// Capture: the popup body's scroll does not bubble.
	dialog.addEventListener( 'scroll', () => placeOpen(), true );
	window.addEventListener( 'resize', () => placeOpen() );
} )();
