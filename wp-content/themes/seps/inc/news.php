<?php
/**
 * News helpers: category tabs, the featured story on All News, reading
 * time, and the posts-page query (9 per page, featured story excluded).
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

/**
 * News categories shown as tabs and chips: categories with posts, in the
 * order they were created, without the default ("Uncategorized") one.
 *
 * @return array<int,WP_Term>
 */
function seps_news_categories(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
			'orderby'    => 'term_id',
			'order'      => 'ASC',
			'exclude'    => array( (int) get_option( 'default_category' ) ),
		)
	);

	return is_array( $terms ) ? $terms : array();
}

/**
 * The page that lists the news ("View All News", article breadcrumb): the
 * posts page if there is one, otherwise Site Settings → News page.
 */
function seps_news_page_id(): int {
	$page = (int) get_option( 'page_for_posts' );

	return $page ? $page : absint( seps_option( 'news_page' ) );
}

/**
 * Whether category archives are part of the site (a posts page with
 * category tabs exists), so category chips can link to them.
 */
function seps_news_has_archives(): bool {
	return (int) get_option( 'page_for_posts' ) > 0;
}

/**
 * A post's main category (first non-default one), for its chip.
 *
 * @param int $post_id Post ID.
 */
function seps_primary_category( int $post_id ): ?WP_Term {
	foreach ( get_the_category( $post_id ) as $term ) {
		if ( (int) get_option( 'default_category' ) !== $term->term_id ) {
			return $term;
		}
	}

	return null;
}

/**
 * The story featured at the top of All News: the newest sticky post, or
 * else the newest post. 0 when there are no posts.
 */
function seps_featured_post_id(): int {
	static $id = null;

	if ( null === $id ) {
		$sticky = array_filter( array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ) );
		$ids    = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 1,
				'fields'              => 'ids',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'post__in'            => $sticky, // Empty: any post.
			)
		);
		$id     = $ids ? (int) $ids[0] : 0;
	}

	return $id;
}

/**
 * Estimated reading time in minutes (200 words a minute, at least 1).
 *
 * @param int $post_id Post ID.
 */
function seps_reading_time( int $post_id ): int {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );

	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * All News and category archives: 9 posts per page (3 rows); All News leaves
 * out the featured story, which is shown above the grid.
 *
 * @param WP_Query $query Query.
 */
function seps_news_query( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_home() || $query->is_category() ) ) {
		return;
	}

	$query->set( 'posts_per_page', 9 );
	$query->set( 'ignore_sticky_posts', true );

	if ( $query->is_home() && seps_featured_post_id() ) {
		$query->set( 'post__not_in', array( seps_featured_post_id() ) );
	}
}
add_action( 'pre_get_posts', 'seps_news_query' );

/**
 * Hero arguments for news pages, based on the posts page's Page Hero (photo,
 * intro): All News itself, category archives (category name as the title)
 * and articles.
 *
 * @param array<string,mixed> $overrides Values to replace.
 * @return array<string,mixed>
 */
function seps_news_hero( array $overrides = array() ): array {
	$page_id = (int) get_option( 'page_for_posts' );
	$hero    = array();

	foreach ( (array) seps_field( 'page_sections', $page_id ) as $row ) {
		if ( 'page_hero' === ( $row['acf_fc_layout'] ?? '' ) ) {
			$hero = $row;
			break;
		}
	}

	return array_merge(
		$hero,
		array(
			'variant' => 'page',
			'title'   => $page_id ? get_the_title( $page_id ) : __( 'News', 'seps' ),
		),
		$overrides
	);
}
