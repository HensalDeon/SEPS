<?php
/**
 * Primary navigation with dropdown panels (mega menu).
 *
 * Menu structure (Appearance → Menus → Header: Primary navigation):
 *
 *   About Us                   ← top-level item (link to the page)
 *   ├─ About SEPS              ← URL "#": a small heading over its links
 *   │  ├─ School Profile       ← link; the item's Description is the grey line
 *   │  └─ …
 *   ├─ Student Life            ← each heading starts a new column…
 *   ├─ Resources               ← …unless "Same column as the heading
 *   │                            above" is ticked: then it stacks under it
 *   └─ Documents (PDF)
 *      ├─ SEPS Parent School Contract
 *      │  └─ Parents Council … ← a link under a link shows indented (↳)
 *      └─ …
 *
 * Without headings, the links flow into up to three columns (four links per
 * column before a new one starts).
 *
 * Links to another website that open in a new tab get a ↗ marker. A
 * top-level item can also show a photo card (fields in
 * inc/scf/fields-menu.php). Items without children render as plain links.
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Items of the menu assigned to a location, grouped by parent ID, with
 * WordPress' "current" flags applied.
 *
 * @param string $location Theme location slug.
 * @return array<int,array<int,WP_Post>> Parent item ID => child items (0 = top level).
 */
function seps_menu_tree( string $location ): array {
	$locations = get_nav_menu_locations();

	if ( empty( $locations[ $location ] ) ) {
		return array();
	}

	$items = wp_get_nav_menu_items( $locations[ $location ], array( 'update_post_term_cache' => false ) );

	if ( empty( $items ) ) {
		return array();
	}

	_wp_menu_item_classes_by_context( $items );

	$tree = array();
	foreach ( $items as $item ) {
		$tree[ (int) $item->menu_item_parent ][] = $item;
	}

	return $tree;
}

/**
 * Link attributes for a menu item.
 *
 * @param WP_Post $item Menu item.
 */
function seps_menu_item_attributes( WP_Post $item ): string {
	return seps_link_attributes(
		array(
			'url'    => (string) $item->url,
			'title'  => '',
			'target' => (string) $item->target,
		)
	);
}

/**
 * Whether a menu item is a column heading ("#" or empty URL).
 *
 * @param WP_Post $item Menu item.
 */
function seps_menu_is_heading( WP_Post $item ): bool {
	return in_array( trim( (string) $item->url ), array( '', '#' ), true );
}

/**
 * One dropdown link (title, description line, ↗ for other websites).
 *
 * @param WP_Post $link  Menu item.
 * @param bool    $sub   Shown indented under another link.
 */
function seps_mega_link( WP_Post $link, bool $sub = false ): string {
	$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$link_host = (string) wp_parse_url( (string) $link->url, PHP_URL_HOST );
	$new_tab  = '_blank' === $link->target;
	$external = $new_tab && '' !== $link_host && $link_host !== $host
		? ' <span class="mega__external" aria-hidden="true">&#8599;</span>'
		: '';
	$sr       = $new_tab ? '<span class="screen-reader-text">' . esc_html__( '(opens in a new tab)', 'seps' ) . '</span>' : '';
	$desc     = trim( (string) $link->description );

	return sprintf(
		'<a class="mega__link%1$s" %2$s><span class="mega__link-title">%3$s%4$s%5$s%6$s</span>%7$s</a>',
		$sub ? ' mega__link--sub' : '',
		seps_menu_item_attributes( $link ),
		$sub ? '<span class="mega__sub-mark" aria-hidden="true">&#8627;</span> ' : '',
		esc_html( $link->title ),
		$external,
		$sr,
		'' !== $desc ? '<span class="mega__link-desc">' . esc_html( $desc ) . '</span>' : ''
	);
}

/**
 * Chevron icon for dropdown toggles (inline so it follows the text colour).
 */
function seps_chevron(): string {
	return '<svg class="site-nav__chevron" width="12" height="7" viewBox="0 0 11.6 6.6" fill="none" aria-hidden="true" focusable="false"><path d="M.8.8l5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/**
 * Feature card at the end of a dropdown panel.
 *
 * @param WP_Post $item Top-level menu item.
 */
function seps_mega_feature( WP_Post $item ): string {
	$heading = trim( (string) seps_field( 'feature_heading', $item->ID ) );

	if ( '' === $heading ) {
		return '';
	}

	$text   = trim( (string) seps_field( 'feature_text', $item->ID ) );
	$style  = 'yellow' === seps_field( 'feature_button_style', $item->ID ) ? 'accent' : 'light';
	$button = seps_link_data( seps_field( 'feature_button', $item->ID ) );
	$image  = seps_image(
		seps_field( 'feature_image', $item->ID ),
		'seps-thumb',
		array(
			'class'   => 'mega__photo',
			'sizes'   => '400px',
			'loading' => 'lazy',
			'alt'     => '',
		)
	);

	$cta = '';
	if ( $button && '' !== $button['title'] ) {
		$cta = sprintf(
			'<a class="btn btn--%1$s mega__cta" %2$s>%3$s <span aria-hidden="true">&rarr;</span></a>',
			esc_attr( $style ),
			seps_link_attributes( $button ),
			esc_html( $button['title'] )
		);
	}

	return sprintf(
		'<div class="mega__feature">%1$s<div class="mega__feature-body"><p class="mega__feature-title">%2$s</p>%3$s%4$s</div></div>',
		$image,
		esc_html( $heading ),
		'' !== $text ? '<p class="mega__feature-text">' . wp_kses( $text, array( 'br' => array() ) ) . '</p>' : '',
		$cta
	);
}

/**
 * One dropdown entry: a link plus any links under it (shown indented).
 *
 * @param WP_Post                       $link Menu item.
 * @param array<int,array<int,WP_Post>> $tree Menu tree from seps_menu_tree().
 */
function seps_mega_entry( WP_Post $link, array $tree ): string {
	$subs = '';
	foreach ( $tree[ $link->ID ] ?? array() as $sub ) {
		$subs .= '<li>' . seps_mega_link( $sub, true ) . '</li>';
	}

	return '<li class="mega__entry">' . seps_mega_link( $link ) . ( '' !== $subs ? '<ul class="mega__sublinks" role="list">' . $subs . '</ul>' : '' ) . '</li>';
}

/**
 * Dropdown panel for a top-level item: link columns plus the feature card.
 *
 * @param WP_Post                       $item Top-level menu item.
 * @param array<int,array<int,WP_Post>> $tree Menu tree from seps_menu_tree().
 * @param string                        $id   Panel element ID.
 */
function seps_mega_panel( WP_Post $item, array $tree, string $id ): string {
	$columns = array();
	$links   = '';
	$count   = 0;

	foreach ( $tree[ $item->ID ] ?? array() as $child ) {
		// A small heading with its own links.
		if ( seps_menu_is_heading( $child ) ) {
			$entries = '';
			foreach ( $tree[ $child->ID ] ?? array() as $link ) {
				$entries .= seps_mega_entry( $link, $tree );
			}
			if ( '' === $entries ) {
				continue;
			}

			$heading_id = $id . '-h' . $child->ID;
			$group      = sprintf(
				'<div class="mega__group"><p class="mega__heading" id="%1$s">%2$s</p><ul class="mega__links" role="list" aria-labelledby="%1$s">%3$s</ul></div>',
				esc_attr( $heading_id ),
				esc_html( $child->title ),
				$entries
			);

			// Stack under the heading above, or start a new column.
			if ( $columns && seps_field( 'stack', $child->ID ) ) {
				$columns[ array_key_last( $columns ) ] .= $group;
			} else {
				$columns[] = $group;
			}
			continue;
		}

		// A link, with any links under it shown indented.
		$links .= seps_mega_entry( $child, $tree );
		$count += 1 + count( $tree[ $child->ID ] ?? array() );
	}

	$html = '';

	if ( '' !== $links ) {
		// Four links per column, at most three columns.
		$cols  = min( 3, max( 1, (int) ceil( $count / 4 ) ) );
		$html .= sprintf( '<ul class="mega__list" role="list" style="--mega-cols: %1$d">%2$s</ul>', $cols, $links );
	}

	foreach ( $columns as $column ) {
		$html .= '<div class="mega__col">' . $column . '</div>';
	}

	$feature = seps_mega_feature( $item );

	if ( '' === $html . $feature ) {
		return '';
	}

	return sprintf(
		'<div class="mega" id="%1$s" data-mega-panel><div class="mega__inner">%2$s%3$s</div></div>',
		esc_attr( $id ),
		$html,
		$feature
	);
}

/**
 * Primary navigation markup (fully escaped), or '' if no menu is assigned.
 */
function seps_primary_nav(): string {
	$tree = seps_menu_tree( 'primary' );

	if ( empty( $tree[0] ) ) {
		return '';
	}

	$items = '';

	foreach ( $tree[0] as $item ) {
		$panel_id = 'mega-' . $item->ID;
		$panel    = seps_mega_panel( $item, $tree, $panel_id );
		$active   = $item->current || $item->current_item_ancestor || $item->current_item_parent;
		$classes  = array( 'site-nav__item' );

		if ( $active ) {
			$classes[] = 'is-current';
		}

		$link = sprintf(
			'<a class="site-nav__link" %1$s%2$s>%3$s</a>',
			seps_menu_item_attributes( $item ),
			$item->current ? ' aria-current="page"' : '',
			esc_html( $item->title )
		);

		if ( '' === $panel ) {
			$items .= sprintf( '<li class="%1$s">%2$s</li>', esc_attr( implode( ' ', $classes ) ), $link );
			continue;
		}

		$classes[] = 'has-dropdown';

		$items .= sprintf(
			'<li class="%1$s" data-dropdown><div class="site-nav__row">%2$s<button type="button" class="site-nav__toggle" aria-expanded="false" aria-controls="%3$s">%4$s<span class="screen-reader-text">%5$s</span></button></div>%6$s</li>',
			esc_attr( implode( ' ', $classes ) ),
			$link,
			esc_attr( $panel_id ),
			seps_chevron(),
			esc_html(
				sprintf(
					/* translators: %s: Menu item title, e.g. "About". */
					__( '%s submenu', 'seps' ),
					$item->title
				)
			),
			$panel
		);
	}

	return '<ul class="site-nav__menu" role="list">' . $items . '</ul>';
}
