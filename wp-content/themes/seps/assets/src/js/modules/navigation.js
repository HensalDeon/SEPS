/**
 * Header navigation: dropdown panels, and an off-canvas drawer below the
 * `nav` breakpoint.
 *
 * Drawer behaviour: toggle button with aria-expanded, Escape to close,
 * click on the backdrop to close, focus kept inside while open, focus
 * returned to the toggle on close, and auto-reset when resizing to desktop.
 */

const DESKTOP_QUERY = '(min-width: 1440px)'; // Keep in sync with $breakpoints.nav.
const FOCUSABLE = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';
const PANEL_OFFSET = 24; // A dropdown starts this far left of its menu item (design).

function initDrawer() {
	const toggle = document.querySelector( '[data-drawer-toggle]' );
	const drawer = document.querySelector( '[data-drawer]' );

	if ( ! toggle || ! drawer ) {
		return;
	}

	const desktop = window.matchMedia( DESKTOP_QUERY );
	const isOpen = () => toggle.getAttribute( 'aria-expanded' ) === 'true';

	// Hidden drawer content must not be reachable by keyboard / AT on mobile.
	const syncInert = () => {
		drawer.inert = ! desktop.matches && ! isOpen();
	};

	const open = () => {
		toggle.setAttribute( 'aria-expanded', 'true' );
		drawer.classList.add( 'is-open' );
		document.body.classList.add( 'is-drawer-open' );
		syncInert();
		drawer.querySelector( FOCUSABLE )?.focus();
	};

	const close = ( { restoreFocus = true } = {} ) => {
		toggle.setAttribute( 'aria-expanded', 'false' );
		drawer.classList.remove( 'is-open' );
		document.body.classList.remove( 'is-drawer-open' );
		syncInert();

		if ( restoreFocus ) {
			toggle.focus();
		}
	};

	toggle.addEventListener( 'click', () => ( isOpen() ? close() : open() ) );

	document.addEventListener( 'keydown', ( event ) => {
		if ( ! isOpen() ) {
			return;
		}

		if ( event.key === 'Escape' ) {
			close();
			return;
		}

		// Trap focus between the toggle (which stays visible) and the drawer.
		if ( event.key === 'Tab' ) {
			const focusables = [ toggle, ...drawer.querySelectorAll( FOCUSABLE ) ].filter(
				( el ) => el.offsetParent !== null
			);
			const first = focusables[ 0 ];
			const last = focusables[ focusables.length - 1 ];

			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		}
	} );

	// Backdrop click (anything outside the drawer and its toggle).
	document.addEventListener( 'click', ( event ) => {
		if ( isOpen() && ! drawer.contains( event.target ) && ! toggle.contains( event.target ) ) {
			close( { restoreFocus: false } );
		}
	} );

	desktop.addEventListener( 'change', () => {
		if ( desktop.matches && isOpen() ) {
			close( { restoreFocus: false } );
		}
		syncInert();
	} );

	syncInert();
}

/**
 * Dropdown panels (markup from inc/navigation.php).
 *
 * Desktop: opens on hover (with a short close delay so the pointer can travel
 * to the panel) or by clicking the chevron button; one panel at a time;
 * Escape, a click outside or moving focus away closes it.
 * Drawer (mobile): the chevron button expands the section in place.
 */
function initDropdowns() {
	const items = [ ...document.querySelectorAll( '[data-dropdown]' ) ];

	if ( ! items.length ) {
		return;
	}

	const desktop = window.matchMedia( DESKTOP_QUERY );
	const hoverable = window.matchMedia( '(hover: hover)' );
	const toggleOf = ( item ) => item.querySelector( '.site-nav__toggle' );
	const timers = new WeakMap();

	const container = document.querySelector( '.masthead__inner' );

	// Desktop: start the panel just left of its menu item, as in the design,
	// kept within the container (wide panels end up right-aligned or full
	// width). Without JS the panels stay right-aligned (CSS).
	const place = ( item ) => {
		const panel = item.querySelector( '[data-mega-panel]' );

		if ( ! panel || ! container ) {
			return;
		}

		if ( ! desktop.matches ) {
			panel.style.removeProperty( 'left' );
			panel.style.removeProperty( 'right' );
			return;
		}

		const masthead = panel.offsetParent ?? document.body;
		const bounds = container.getBoundingClientRect();
		const origin = masthead.getBoundingClientRect().left;
		const width = panel.offsetWidth;
		const start = item.getBoundingClientRect().left - PANEL_OFFSET;
		const left = Math.max( bounds.left, Math.min( start, bounds.right - width ) );

		panel.style.left = `${ left - origin }px`;
		panel.style.right = 'auto';
	};

	const setOpen = ( item, open ) => {
		clearTimeout( timers.get( item ) );
		if ( open ) {
			place( item );
		}
		item.classList.toggle( 'is-open', open );
		toggleOf( item ).setAttribute( 'aria-expanded', String( open ) );
	};

	const closeOthers = ( current ) => {
		items.filter( ( item ) => item !== current ).forEach( ( item ) => setOpen( item, false ) );
	};

	items.forEach( ( item ) => {
		const toggle = toggleOf( item );

		toggle.addEventListener( 'click', () => {
			const open = ! item.classList.contains( 'is-open' );

			if ( desktop.matches ) {
				closeOthers( item );
			}
			setOpen( item, open );
		} );

		item.addEventListener( 'mouseenter', () => {
			if ( desktop.matches && hoverable.matches ) {
				closeOthers( item );
				setOpen( item, true );
			}
		} );

		item.addEventListener( 'mouseleave', () => {
			if ( desktop.matches && hoverable.matches ) {
				timers.set( item, setTimeout( () => setOpen( item, false ), 150 ) );
			}
		} );

		item.addEventListener( 'focusout', ( event ) => {
			if ( desktop.matches && ! item.contains( event.relatedTarget ) ) {
				setOpen( item, false );
			}
		} );

		item.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && desktop.matches && item.classList.contains( 'is-open' ) ) {
				event.stopPropagation();
				setOpen( item, false );
				toggle.focus();
			}
		} );
	} );

	document.addEventListener( 'click', ( event ) => {
		if ( desktop.matches && ! event.target.closest( '[data-dropdown]' ) ) {
			closeOthers( null );
		}
	} );

	// Switching between drawer and desktop layouts starts from a clean state.
	desktop.addEventListener( 'change', () => {
		closeOthers( null );
		items.forEach( place );
	} );

	window.addEventListener( 'resize', () => items.filter( ( item ) => item.classList.contains( 'is-open' ) ).forEach( place ) );
}

export default function initNavigation() {
	initDrawer();
	initDropdowns();
}
