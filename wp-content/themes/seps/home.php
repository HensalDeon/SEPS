<?php
/**
 * Posts page (News & Events → All News).
 *
 * Page 1 renders the page's sections (e.g. its Page Hero), then category
 * tabs, the featured story and the grid of all other posts. Later pages
 * (/page/2/ …) show the hero, tabs and grid.
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

get_header();

$seps_page_id  = (int) get_option( 'page_for_posts' );
$seps_sections = 0;

if ( $seps_page_id && ! is_paged() ) {
	$seps_sections = seps_render_page_sections( $seps_page_id );
} elseif ( $seps_page_id ) {
	get_template_part( 'template-parts/sections/hero', null, seps_news_hero( array( 'breadcrumb' => seps_breadcrumb( $seps_page_id ) ) ) );
	$seps_sections = 1;
}

get_template_part(
	'template-parts/post-list',
	null,
	array(
		'id'       => 'all-news',
		// The hero holds the page title; without one, the list is the page (h1).
		'title'    => $seps_sections ? __( 'All News', 'seps' ) : single_post_title( '', false ),
		'level'    => $seps_sections ? 2 : 1,
		'hidden'   => (bool) $seps_sections,
		'filters'  => true,
		'featured' => ! is_paged(),
	)
);

get_footer();
