/* Filter, range selection and bulk changes for the list settings. Saving works without this file. */
document.querySelectorAll( '.cwcomp-list' ).forEach( ( list ) => {
	const rows = [ ...list.querySelectorAll( 'tr[data-search]' ) ].map( ( tr ) => ( {
		tr,
		text: fold( tr.dataset.search ),
		tick: tr.querySelector( '.cwcomp-list-row' ),
		state: tr.querySelector( '.cwcomp-list-state' ),
	} ) );
	const find = ( name ) => list.querySelector( '.cwcomp-list-' + name );
	const [ tools, filter, only, all, apply, bulk, ticked ] = [ 'tools', 'filter', 'only', 'all', 'apply', 'bulk-state', 'ticked' ].map( find );
	const stateOf = ( { state } ) => ( state.type === 'checkbox' ? ( state.checked ? 'on' : '' ) : state.value );
	const shown = () => rows.filter( ( { tr } ) => ! tr.hidden );
	let last = null;

	// Lower case without accents, so "turkiye" finds "Türkiye".
	function fold( text ) {
		return text.normalize( 'NFD' ).replace( /\p{M}/gu, '' ).toLowerCase();
	}

	function update() {
		list.querySelectorAll( '[data-state]' ).forEach( ( count ) => {
			count.textContent = rows.filter( ( row ) => stateOf( row ) === count.dataset.state ).length;
		} );

		if ( all ) {
			const visible = shown();
			const on = visible.filter( ( { tick } ) => tick.checked ).length;
			all.checked = on > 0 && on === visible.length;
			all.indeterminate = on > 0 && on < visible.length;
		}

		if ( apply ) {
			ticked.textContent = rows.filter( ( { tick } ) => tick.checked ).length;
			apply.disabled = ticked.textContent === '0';
		}
	}

	function show() {
		const text = fold( filter.value.trim() );
		rows.forEach( ( row ) => {
			row.tr.hidden = ! row.text.includes( text ) || ( only.checked && ! stateOf( row ) );
		} );
		last = null;
		update();
	}

	list.querySelectorAll( '.cwcomp-list-tick[hidden], .cwcomp-list-all, .cwcomp-list-tools' ).forEach( ( part ) => {
		part.hidden = false;
	} );

	rows.forEach( ( row ) => {
		row.tick.addEventListener( 'click', ( event ) => {
			if ( event.shiftKey && last ) {
				const visible = shown();
				const [ from, to ] = [ visible.indexOf( last ), visible.indexOf( row ) ].sort( ( a, b ) => a - b );
				visible.slice( from, to + 1 ).forEach( ( { tick } ) => {
					tick.checked = row.tick.checked;
				} );
			}
			last = row;
		} );
	} );

	list.addEventListener( 'click', update );
	list.addEventListener( 'change', update );

	if ( tools ) {
		all.addEventListener( 'click', () => {
			shown().forEach( ( { tick } ) => {
				tick.checked = all.checked;
			} );
		} );
		filter.addEventListener( 'input', show );
		only.addEventListener( 'change', show );
		filter.addEventListener( 'keydown', ( event ) => {
			// Enter would submit the form.
			if ( event.key === 'Enter' ) {
				event.preventDefault();
			}
		} );
	}

	if ( apply ) {
		apply.addEventListener( 'click', () => {
			rows.filter( ( { tick } ) => tick.checked ).forEach( ( { tick, state } ) => {
				state.value = bulk.value;
				tick.checked = false;
			} );
			last = null;
		} );
	}

	// The browser may have restored earlier choices after a reload.
	update();
} );
