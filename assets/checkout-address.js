/* Shows at each shipping address field which characters are not accepted. The server decides the same on its own. */
( ( { select, dispatch, subscribe }, { getSetting }, { pattern, fields, pickup, message } ) => {
	const rejected = new RegExp( pattern, 'gu' );
	const group = getSetting( 'forcedBillingAddress', false ) ? 'billing' : 'shipping';
	const shown = {};

	// Characters that cannot be seen on their own are named by their code.
	const nameOf = ( character ) => /[\p{M}\p{C}\p{Z}]/u.test( character )
		? 'U+' + character.codePointAt( 0 ).toString( 16 ).toUpperCase().padStart( 4, '0' )
		: character;

	const errorFor = ( key, address ) => {
		if ( key === 'state' && Object.keys( getSetting( 'countryData', {} )[ address.country ]?.states ?? {} ).length ) {
			return '';
		}
		const characters = [ ...new Set( String( address[ key ] ?? '' ).match( rejected ) ) ];
		return characters.length ? message.replace( '%s', characters.map( nameOf ).join( ', ' ) ) : '';
	};

	const isShipped = ( cart ) => {
		const rates = cart.getShippingRates().flatMap( ( { shipping_rates: list } ) => list.filter( ( { selected } ) => selected ) );
		return cart.getNeedsShipping() &&
			! select( 'wc/store/checkout' ).prefersCollection() &&
			! ( rates.length && rates.every( ( rate ) => pickup.includes( rate.method_id ) ) );
	};

	subscribe( () => {
		const cart = select( 'wc/store/cart' );
		const address = cart.getCustomerData()[ group + 'Address' ];
		const shipped = isShipped( cart );

		fields.forEach( ( key ) => {
			const id = group + '_' + key;
			const current = select( 'wc/store/validation' ).getValidationError( id );
			const error = shipped ? errorFor( key, address ) : '';
			const previous = shown[ id ];
			shown[ id ] = error;

			// WooCommerce drops the message on every change of the field, and hides it.
			if ( error && ( current?.message !== error || current.hidden ) ) {
				dispatch( 'wc/store/validation' ).setValidationErrors( { [ id ]: { message: error, hidden: false } } );
			} else if ( ! error && previous && current?.message === previous ) {
				dispatch( 'wc/store/validation' ).clearValidationErrors( [ id ] );
			}
		} );
	} );
} )( window.wp.data, window.wc.wcSettings, window.cwcompCheckoutAddress );
