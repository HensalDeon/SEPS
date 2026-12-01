/**
 * Announcement bar: the close button hides it and remembers that choice for
 * this announcement (keyed by its text and link, so a new one shows again).
 * The button is only shown when this script runs.
 */

const STORAGE_KEY = 'seps-announcement-closed';

function closedKey() {
	try {
		return window.localStorage.getItem( STORAGE_KEY );
	} catch {
		return null;
	}
}

function remember( key ) {
	try {
		window.localStorage.setItem( STORAGE_KEY, key );
	} catch {
		// Storage unavailable (private mode): the bar simply shows again next time.
	}
}

export default function initAnnouncement() {
	const bar = document.querySelector( '[data-announcement]' );

	if ( ! bar ) {
		return;
	}

	const key = bar.dataset.announcement;

	if ( closedKey() === key ) {
		bar.hidden = true;
		return;
	}

	const button = bar.querySelector( '[data-announcement-close]' );
	button.hidden = false;
	button.addEventListener( 'click', () => {
		bar.hidden = true;
		remember( key );
		document.getElementById( 'main' )?.focus();
	} );
}
