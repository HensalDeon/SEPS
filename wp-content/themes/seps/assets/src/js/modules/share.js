/**
 * "Copy link" button on news articles (shown only when the Clipboard API is
 * available). The label changes to "Link copied" for two seconds.
 */

export default function initShare() {
	document.querySelectorAll( '[data-copy-link]' ).forEach( ( button ) => {
		if ( ! navigator.clipboard ) {
			return;
		}

		const label = button.textContent;
		button.hidden = false;
		button.setAttribute( 'aria-live', 'polite' );

		button.addEventListener( 'click', async () => {
			try {
				await navigator.clipboard.writeText( button.dataset.copyLink );
				button.textContent = button.dataset.copiedLabel;
				setTimeout( () => {
					button.textContent = label;
				}, 2000 );
			} catch {
				// Clipboard blocked: leave the label as it is.
			}
		} );
	} );
}
