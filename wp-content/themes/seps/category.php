<?php
/**
 * Category archive (All News filtered by a category tab): the All News hero
 * with the category name, then the tabs and the grid.
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

get_header();

$seps_page_id = (int) get_option( 'page_for_posts' );
$seps_text    = trim( wp_strip_all_tags( (string) category_description() ) );
$seps_hero    = array(
	'title'      => single_cat_title( '', false ),
	'breadcrumb' => $seps_page_id ? seps_breadcrumb( $seps_page_id, $seps_page_id ) : array(),
	'button'     => null,
	'button_2'   => null,
);

if ( '' !== $seps_text ) {
	$seps_hero['text'] = $seps_text;
}

get_template_part( 'template-parts/sections/hero', null, seps_news_hero( $seps_hero ) );

get_template_part(
	'template-parts/post-list',
	null,
	array(
		'id'      => 'all-news',
		'title'   => single_cat_title( '', false ),
		'level'   => 2,
		'hidden'  => true,
		'filters' => true,
	)
);

get_footer();
