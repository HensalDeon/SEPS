<?php
/**
 * Photos that open full screen (assets/src/js/modules/lightbox.js): the
 * Photo grid section and image-only cards (e.g. Student Council posters).
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

/**
 * A photo that opens full screen: a link to the large image wrapping the
 * thumbnail. Photos sharing a $group form one lightbox sequence.
 *
 * @param int                  $id    Attachment ID.
 * @param string               $group Lightbox group name (e.g. the section heading).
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
