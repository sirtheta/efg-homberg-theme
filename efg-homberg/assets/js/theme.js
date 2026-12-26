( function () {
	/* Menu */
	const nav = document.querySelector( '.site-nav' );
	const navToggle = document.querySelector( '.nav-toggle' );
	const setOpen = ( button, open ) => {
		button.setAttribute( 'aria-expanded', open );
		button.closest( 'li' )?.classList.toggle( 'is-open', open );
	};
	const closeSubmenus = ( except ) => nav?.querySelectorAll( '.submenu-toggle[aria-expanded="true"]' ).forEach( ( button ) => button !== except && setOpen( button, false ) );

	navToggle?.addEventListener( 'click', () => {
		const open = navToggle.getAttribute( 'aria-expanded' ) !== 'true';
		navToggle.setAttribute( 'aria-expanded', open );
		nav.classList.toggle( 'is-open', open );
		nav.querySelector( '.site-search' )?.toggleAttribute( 'open', open );
	} );
	nav?.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.submenu-toggle' );
		if ( ! button ) return;
		closeSubmenus( button );
		setOpen( button, button.getAttribute( 'aria-expanded' ) !== 'true' );
	} );
	document.addEventListener( 'click', ( event ) => {
		if ( ! event.target.closest( '.site-nav' ) ) {
			closeSubmenus();
			nav?.querySelector( '.site-search' )?.removeAttribute( 'open' );
		}
	} );
	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key !== 'Escape' ) return;
		const open = nav?.querySelector( '.submenu-toggle[aria-expanded="true"]' );
		closeSubmenus();
		open?.focus();
		nav?.querySelector( '.site-search' )?.removeAttribute( 'open' );
	} );
	nav?.querySelector( '.site-search' )?.addEventListener( 'toggle', ( event ) => event.target.open && ! navToggle?.offsetParent && event.target.querySelector( 'input' ).focus() );

	/* Front page slider */
	document.querySelectorAll( '[data-slider]' ).forEach( ( slider ) => {
		const track = slider.querySelector( '.hero__track' );
		const slides = [ ...track.children ];
		const reduced = window.matchMedia( '(prefers-reduced-motion: reduce)' );
		const current = () => Math.round( track.scrollLeft / track.clientWidth );
		const go = ( index ) => track.scrollTo( { left: ( ( index + slides.length ) % slides.length ) * track.clientWidth, behavior: reduced.matches ? 'auto' : 'smooth' } );
		let held = false;

		[ 'pointerenter', 'focusin' ].forEach( ( type ) => slider.addEventListener( type, () => { held = true; } ) );
		[ 'pointerleave', 'focusout' ].forEach( ( type ) => slider.addEventListener( type, () => { held = false; } ) );
		setInterval( () => { if ( ! reduced.matches && ! held && ! document.hidden ) go( current() + 1 ); }, 7000 );
		window.addEventListener( 'resize', () => track.scrollTo( { left: current() * track.clientWidth, behavior: 'auto' } ) );
	} );

	/* Play sermons right in the list, one at a time */
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( '[data-audio]' );
		if ( ! link ) return;
		event.preventDefault();
		const row = link.closest( 'li' );
		let audio = row.querySelector( 'audio' );
		if ( ! audio ) {
			audio = document.createElement( 'audio' );
			audio.className = 'player';
			audio.controls = true;
			audio.src = link.href;
			row.append( audio );
		}
		audio.paused ? audio.play().catch( () => {} ) : audio.pause();
	} );
	document.addEventListener( 'play', ( event ) => {
		document.querySelectorAll( 'audio' ).forEach( ( audio ) => audio !== event.target && audio.pause() );
	}, true );

	/* Filter the song list while typing. Without JavaScript the form searches on the server. */
	document.querySelectorAll( '.songs' ).forEach( ( list ) => {
		const form = list.querySelector( '.search-form' );
		const input = form?.elements.song;
		if ( ! input ) return;
		let timer, request;
		const search = async () => {
			request = new AbortController();
			const { signal } = request;
			const url = new URL( form.action );
			const term = input.value.trim();
			if ( term ) url.searchParams.set( 'song', term );
			try {
				const response = await fetch( url, { signal } );
				if ( ! response.ok ) return;
				const html = await response.text();
				const found = new DOMParser().parseFromString( html, 'text/html' ).querySelector( '.songs' );
				if ( ! found || signal.aborted ) return;
				list.querySelector( '.meta' ).textContent = found.querySelector( '.meta' ).textContent;
				list.querySelectorAll( '.song, .pagination' ).forEach( ( element ) => element.remove() );
				list.append( ...found.querySelectorAll( '.song, .pagination' ) );
				history.replaceState( history.state, '', url );
			} catch {
				// Aborted or offline: the list stays as it is and the submit button still works.
			}
		};
		input.addEventListener( 'input', () => {
			clearTimeout( timer );
			request?.abort();
			timer = setTimeout( search, 250 );
		} );
	} );

	/* Lightbox */
	const pictures = 'main a[href$=".jpg" i], main a[href$=".jpeg" i], main a[href$=".png" i], main a[href$=".webp" i]';
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( pictures );
		if ( ! link || ! link.querySelector( 'img' ) || link.matches( '[data-slb-active], [data-lightbox]' ) || event.ctrlKey || event.metaKey ) return;
		event.preventDefault();
		const links = [ ...( link.closest( '.gallery, .wp-block-gallery' )?.querySelectorAll( 'a:has(img)' ) || [ link ] ) ];
		let index = links.indexOf( link );
		const dialog = document.createElement( 'dialog' );
		dialog.className = 'lightbox';
		dialog.innerHTML = '<img alt=""><button type="button" data-step="0" aria-label="Schliessen">✕</button>' + ( links.length > 1 ? '<button type="button" data-step="-1" aria-label="Voriges Bild">←</button><button type="button" data-step="1" aria-label="Nächstes Bild">→</button>' : '' );
		const show = ( step ) => {
			index = ( index + step + links.length ) % links.length;
			const image = dialog.querySelector( 'img' );
			image.src = links[ index ].href;
			image.alt = links[ index ].querySelector( 'img' ).alt;
		};
		dialog.addEventListener( 'click', ( { target } ) => {
			const step = Number( target.dataset.step || 0 );
			if ( step ) show( step );
			else if ( target.tagName !== 'IMG' ) dialog.close();
		} );
		dialog.addEventListener( 'keydown', ( { key } ) => links.length > 1 && ( key === 'ArrowLeft' ? show( -1 ) : key === 'ArrowRight' && show( 1 ) ) );
		dialog.addEventListener( 'close', () => dialog.remove() );
		show( 0 );
		document.body.append( dialog );
		dialog.showModal();
	} );
} )();
