<?php
/**
 * Photo gallery helpers: albums (seps_album, from the SEPS Core plugin),
 * school-year tabs and photo links that open the lightbox
 * (assets/src/js/modules/lightbox.js).
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

/**
 * A photo that opens full screen: a link to the large image wrapping the
 * thumbnail. Photos sharing a $group form one lightbox sequence.
 *
 * @param int                  $id    Attachment ID.
 * @param string               $group Lightbox group name (e.g. the album title).
 * @param string               $size  Thumbnail size.
 * @param array<string,string> $attr  Thumbnail attributes.
 */
function seps_lightbox_photo( int $id, string $group, string $size = 'large', array $attr = array() ): string {
	$full = wp_get_attachment_image_url( $id, '2048x2048' );
	$img  = seps_image( $id, $size, array_merge( array( 'loading' => 'lazy' ), $attr ) );

	if ( ! $full || '' === $img ) {
		return '';
	}

	$caption = trim( (string) wp_get_attachment_caption( $id ) );
	if ( '' === $caption ) {
		$caption = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	}

	return sprintf(
		'<a class="lightbox-trigger" href="%1$s" data-lightbox="%2$s" data-caption="%3$s">%4$s<span class="screen-reader-text">%5$s</span></a>',
		esc_url( $full ),
		esc_attr( $group ),
		esc_attr( $caption ),
		$img,
		esc_html__( 'View full screen', 'seps' )
	);
}

/**
 * Photo IDs of an album.
 *
 * @param int $album_id Album post ID.
 * @return array<int,int>
 */
function seps_album_photos( int $album_id ): array {
	return array_values( array_filter( array_map( 'absint', (array) seps_field( 'photos', $album_id ) ) ) );
}

/**
 * "48 photos  ·  Nov 2026" line for an album card.
 *
 * @param int $album_id Album post ID.
 */
function seps_album_meta( int $album_id ): string {
	$count = count( seps_album_photos( $album_id ) );
	$parts = array(
		/* translators: %d: Number of photos. */
		sprintf( _n( '%d photo', '%d photos', $count, 'seps' ), $count ),
	);

	$date = DateTime::createFromFormat( 'Ymd', (string) get_post_meta( $album_id, 'date', true ) );
	if ( $date ) {
		$parts[] = wp_date( 'M Y', $date->getTimestamp() );
	}

	return implode( ' · ', $parts );
}

/**
 * The page that lists the albums (the first page with a Photo albums
 * section), e.g. News & Events → Photo Gallery. 0 if there is none.
 */
function seps_gallery_page_id(): int {
	static $id = null;

	if ( null === $id ) {
		$ids = get_posts(
			array(
				'post_type'      => 'page',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One small query, memoised.
					array(
						'key'     => 'page_sections',
						'value'   => '"albums"',
						'compare' => 'LIKE',
					),
				),
			)
		);
		$id  = $ids ? (int) $ids[0] : 0;
	}

	return $id;
}

/**
 * School years that have published albums, newest first (by slug, e.g.
 * "2026-27").
 *
 * @return array<int,WP_Term>
 */
function seps_school_years(): array {
	if ( ! taxonomy_exists( 'seps_school_year' ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'seps_school_year',
			'hide_empty' => true,
			'orderby'    => 'slug',
			'order'      => 'DESC',
		)
	);

	return is_array( $terms ) ? $terms : array();
}

/**
 * Query args for albums, newest first by album date.
 *
 * @param array<string,mixed> $args Extra WP_Query args.
 * @return array<string,mixed>
 */
function seps_album_query_args( array $args = array() ): array {
	return array_merge(
		array(
			'post_type'           => 'seps_album',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'meta_key'            => 'date', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Sort by album date.
			'orderby'             => array(
				'meta_value' => 'DESC',
				'date'       => 'DESC',
			),
		),
		$args
	);
}
