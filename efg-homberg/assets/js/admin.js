( function () {
	let next = Date.now();

	const pick = ( options, done ) => {
		const frame = window.wp.media( { multiple: false, ...options } );
		frame.on( 'select', () => done( frame.state().get( 'selection' ).first().toJSON() ) );
		frame.open();
	};
	const changed = ( input ) => input.dispatchEvent( new Event( 'change', { bubbles: true } ) );

	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( 'button' );
		if ( ! button ) return;
		const data = button.dataset;

		if ( 'efgFile' in data ) {
			const input = button.parentElement.querySelector( 'input' );
			pick( { library: { type: data.efgFile } }, ( file ) => { input.value = file.url; changed( input ); } );
		} else if ( 'efgImage' in data ) {
			const box = button.closest( '.efg-image' );
			pick( { library: { type: 'image' } }, ( file ) => {
				const input = box.querySelector( 'input' );
				const image = document.createElement( 'img' );
				image.src = ( file.sizes?.medium || file ).url;
				image.alt = '';
				input.value = file.id;
				box.querySelector( '.efg-image__preview' ).replaceChildren( image );
				changed( input );
			} );
		} else if ( 'efgClear' in data ) {
			const box = button.closest( '.efg-image' );
			box.querySelector( 'input' ).value = '';
			box.querySelector( '.efg-image__preview' ).replaceChildren();
		} else if ( 'efgAdd' in data ) {
			const field = button.parentElement;
			field.querySelector( '.efg-slides' ).insertAdjacentHTML( 'beforeend', field.querySelector( 'template' ).innerHTML.replaceAll( '__i__', next++ ) );
		} else if ( 'efgRemove' in data ) {
			button.closest( '.efg-slide' ).remove();
		} else if ( 'efgUp' in data ) {
			const row = button.closest( '.efg-slide' );
			row.previousElementSibling?.before( row );
		} else if ( 'efgDown' in data ) {
			const row = button.closest( '.efg-slide' );
			row.nextElementSibling?.after( row );
		}
	} );

	// Neuer Termin: Das Ende folgt dem Beginn mit 1,5 Stunden Abstand, bis es von Hand gesetzt wird.
	const start = document.querySelector( '[name="efg[start]"]' );
	const end = document.querySelector( '[name="efg[end]"]' );
	if ( start && end && ! end.value ) {
		let manual = false;
		end.addEventListener( 'input', () => { manual = true; } );
		start.addEventListener( 'input', () => {
			if ( manual || ! start.value ) return;
			const time = new Date( start.value + 'Z' );
			time.setUTCMinutes( time.getUTCMinutes() + 90 );
			end.value = time.toISOString().slice( 0, 16 );
		} );
	}
} )();
