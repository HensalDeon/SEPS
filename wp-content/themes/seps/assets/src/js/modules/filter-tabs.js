/**
 * Filter tabs above a card grid (e.g. Activity Reports): show only the cards
 * whose topic matches the pressed tab. Without JS the tabs stay hidden and
 * every card shows.
 */

export default function initFilterTabs() {
	document.querySelectorAll( '[data-filter-tabs]' ).forEach( ( tabs ) => {
		const grid = tabs.nextElementSibling;

		if ( ! grid ) {
			return;
		}

		const buttons = [ ...tabs.querySelectorAll( '[data-filter]' ) ];
		const items = [ ...grid.children ];

		tabs.hidden = false;

		tabs.addEventListener( 'click', ( event ) => {
			const button = event.target.closest( '[data-filter]' );

			if ( ! button ) {
				return;
			}

			const filter = button.dataset.filter;

			buttons.forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b === button ) ) );
			items.forEach( ( item ) => {
				item.hidden = '' !== filter && item.dataset.filterTag !== filter;
			} );
		} );
	} );
}
