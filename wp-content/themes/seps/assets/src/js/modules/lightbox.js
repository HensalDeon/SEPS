/**
 * Full-screen photo viewer for links marked `data-lightbox="<group>"`
 * (album mosaic, photo grids). Without JS the links open the image itself.
 *
 * Native <dialog>: focus is kept inside and Escape closes it; focus returns
 * to the photo that opened it. Arrow keys, the buttons and swipes move
 * through the group; the caption reads "Album · 12 / 48".
 */

const ICONS = {
	prev: '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	next: '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	close: '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
};

function build() {
	const dialog = document.createElement( 'dialog' );
	dialog.className = 'lightbox';
	dialog.innerHTML = `
		<button type="button" class="lightbox__button lightbox__close" data-close>${ ICONS.close }<span class="screen-reader-text">Close</span></button>
		<button type="button" class="lightbox__button lightbox__prev" data-prev>${ ICONS.prev }<span class="screen-reader-text">Previous photo</span></button>
		<figure class="lightbox__figure">
			<img class="lightbox__image" alt="">
			<figcaption class="lightbox__caption" aria-live="polite"></figcaption>
		</figure>
		<button type="button" class="lightbox__button lightbox__next" data-next>${ ICONS.next }<span class="screen-reader-text">Next photo</span></button>`;
	document.body.append( dialog );

	return dialog;
}

export default function initLightbox() {
	const links = [ ...document.querySelectorAll( '[data-lightbox]' ) ];

	if ( ! links.length || typeof HTMLDialogElement === 'undefined' ) {
		return;
	}

	const dialog = build();
	const image = dialog.querySelector( '.lightbox__image' );
	const caption = dialog.querySelector( '.lightbox__caption' );
	const prev = dialog.querySelector( '[data-prev]' );
	const next = dialog.querySelector( '[data-next]' );
	let group = [];
	let index = 0;
	let opener = null;

	const show = ( i ) => {
		index = ( i + group.length ) % group.length;
		const link = group[ index ];
		const name = link.dataset.lightbox;
		const text = link.dataset.caption;

		image.src = link.href;
		image.alt = text || link.querySelector( 'img' )?.alt || '';
		caption.textContent = `${ name } · ${ index + 1 } / ${ group.length }`;
		dialog.setAttribute( 'aria-label', name );

		// Preload the neighbours.
		[ index - 1, index + 1 ].forEach( ( n ) => {
			const neighbour = group[ ( n + group.length ) % group.length ];
			new Image().src = neighbour.href;
		} );
	};

	const open = ( link ) => {
		group = links.filter( ( l ) => l.dataset.lightbox === link.dataset.lightbox );
		opener = link;
		prev.hidden = next.hidden = group.length < 2;
		show( group.indexOf( link ) );
		dialog.showModal();
		document.body.classList.add( 'is-lightbox-open' );
	};

	links.forEach( ( link ) => {
		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			open( link );
		} );
	} );

	prev.addEventListener( 'click', () => show( index - 1 ) );
	next.addEventListener( 'click', () => show( index + 1 ) );
	dialog.querySelector( '[data-close]' ).addEventListener( 'click', () => dialog.close() );

	// Backdrop click (outside the photo and buttons).
	dialog.addEventListener( 'click', ( event ) => {
		if ( event.target === dialog ) {
			dialog.close();
		}
	} );

	dialog.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'ArrowLeft' ) {
			show( index - 1 );
		} else if ( event.key === 'ArrowRight' ) {
			show( index + 1 );
		}
	} );

	let touchX = null;
	dialog.addEventListener( 'touchstart', ( event ) => {
		touchX = event.touches[ 0 ].clientX;
	}, { passive: true } );
	dialog.addEventListener( 'touchend', ( event ) => {
		if ( touchX === null ) {
			return;
		}
		const delta = event.changedTouches[ 0 ].clientX - touchX;
		if ( Math.abs( delta ) > 50 ) {
			show( index + ( delta < 0 ? 1 : -1 ) );
		}
		touchX = null;
	} );

	dialog.addEventListener( 'close', () => {
		document.body.classList.remove( 'is-lightbox-open' );
		image.removeAttribute( 'src' );
		opener?.focus();
	} );
}

/**
 * "Load More Photos": show long albums in batches (all photos stay in the
 * lightbox sequence). Without JS every photo shows.
 */
export function initLoadMore() {
	document.querySelectorAll( '[data-load-more]' ).forEach( ( list ) => {
		const batch = Number( list.dataset.loadMore ) || 22;
		const items = [ ...list.children ];
		const button = list.parentElement.querySelector( '[data-load-more-button]' );

		if ( ! button || items.length <= batch ) {
			return;
		}

		let shown = batch;
		const apply = () => {
			items.forEach( ( item, i ) => {
				item.hidden = i >= shown;
			} );
			button.hidden = shown >= items.length;
		};

		button.addEventListener( 'click', () => {
			const first = items[ shown ];
			shown += batch;
			apply();
			first?.querySelector( 'a' )?.focus();
		} );

		apply();
	} );
}
