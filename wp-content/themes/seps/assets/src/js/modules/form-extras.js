/**
 * Extras for the long forms (Contact Form 7 templates seeded by the theme):
 *
 * - Repeatable groups, e.g. siblings. The extra groups are in the form but
 *   hidden; "+ Add Another Sibling" reveals the next one. Markup:
 *     [data-repeat="siblings"][hidden]           (groups 2, 3, …)
 *     button[data-repeat-add="siblings"][hidden] (shown when there is a group to add)
 * - File uploads: the chosen file's name replaces the hint, and the box is
 *   highlighted while a file is dragged over it. Markup:
 *     .enquiry__drop > [data-file-hint] + input[type=file]
 *
 * Without JavaScript the form still works: one sibling group, plain uploads.
 */

function initRepeat( button ) {
	const form = button.closest( 'form' );
	const name = button.dataset.repeatAdd;
	const hiddenGroups = () => [ ...form.querySelectorAll( `[data-repeat="${ name }"][hidden]` ) ];

	button.hidden = hiddenGroups().length === 0;

	button.addEventListener( 'click', () => {
		const [ next ] = hiddenGroups();

		if ( ! next ) {
			return;
		}

		next.hidden = false;
		next.querySelector( 'input, select, textarea' )?.focus();
		button.hidden = hiddenGroups().length === 0;
	} );
}

function initUpload( input ) {
	const box = input.closest( '.enquiry__drop' );
	const hint = box?.querySelector( '[data-file-hint]' );

	if ( ! box || ! hint ) {
		return;
	}

	const original = hint.textContent;

	const update = () => {
		const file = input.files?.[ 0 ];
		hint.textContent = file ? file.name : original;
		hint.classList.toggle( 'is-file', Boolean( file ) );
	};

	input.addEventListener( 'change', update );
	input.form?.addEventListener( 'reset', () => window.setTimeout( update ) );

	[ 'dragenter', 'dragover' ].forEach( ( type ) => input.addEventListener( type, () => box.classList.add( 'is-dragover' ) ) );
	[ 'dragleave', 'drop' ].forEach( ( type ) => input.addEventListener( type, () => box.classList.remove( 'is-dragover' ) ) );
}

/**
 * Conditional groups: [data-show-if="field:value"] shows only while the radio
 * or select `field` has `value` (e.g. the guardian's details). Visible
 * without JS; hidden inputs still post (empty), so validation keeps working.
 *
 * @param {HTMLElement} group Group element.
 */
function initShowIf( group ) {
	const form = group.closest( 'form' );
	const [ name, value ] = group.dataset.showIf.split( ':' );

	if ( ! form ) {
		return;
	}

	const update = () => {
		group.hidden = ( form.elements[ name ]?.value ?? '' ) !== value;
	};

	form.addEventListener( 'change', ( event ) => {
		if ( event.target.name === name ) {
			update();
		}
	} );
	form.addEventListener( 'reset', () => window.setTimeout( update ) );
	update();
}

/**
 * After a successful send, go to the form's thank-you page (data-redirect,
 * from the form's Additional Settings), passing the reference number of
 * registrations.
 *
 * @param {CustomEvent} event wpcf7mailsent event.
 */
function redirectAfterSend( event ) {
	const url = event.target.dataset?.redirect;

	if ( ! url ) {
		return;
	}

	const target = new URL( url, window.location.href );
	const reference = event.detail?.apiResponse?.seps_reference;

	if ( reference ) {
		target.searchParams.set( 'ref', reference );
	}

	window.location.assign( target.toString() );
}

export default function initFormExtras() {
	document.querySelectorAll( '[data-repeat-add]' ).forEach( initRepeat );
	document.querySelectorAll( '.enquiry__drop input[type="file"]' ).forEach( initUpload );
	document.querySelectorAll( '[data-show-if]' ).forEach( initShowIf );
	document.addEventListener( 'wpcf7mailsent', redirectAfterSend );
}
