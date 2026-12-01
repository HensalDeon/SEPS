<?php
/**
 * Section: Announcement bar (front page, under the header).
 *
 * Visitors can close it; the choice is remembered in the browser for this
 * text and link only, so a new announcement shows again
 * (assets/src/js/modules/announcement.js).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $text Announcement text.
 *     @type array  $link SCF link (underlined after the text).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_text = trim( (string) ( $args['text'] ?? '' ) );
$seps_link = seps_link_data( $args['link'] ?? null );

if ( '' === $seps_text && null === $seps_link ) {
	return;
}

$seps_key = substr( md5( $seps_text . '|' . ( $seps_link['url'] ?? '' ) ), 0, 12 );
?>
<aside class="announcement" aria-label="<?php esc_attr_e( 'Announcement', 'seps' ); ?>" data-announcement="<?php echo esc_attr( $seps_key ); ?>">
	<div class="announcement__inner">
		<?php echo seps_icon( 'speaker', 22, 'announcement__icon' ); ?>
		<p class="announcement__text">
			<?php echo esc_html( $seps_text ); ?>
			<?php if ( $seps_link && '' !== $seps_link['title'] ) : ?>
				<a class="announcement__link" <?php echo seps_link_attributes( $seps_link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in seps_link_attributes(). ?>><?php echo esc_html( $seps_link['title'] ); ?></a>
			<?php endif; ?>
		</p>
	</div>
	<button type="button" class="announcement__close" data-announcement-close hidden>
		<?php echo seps_icon( 'close', 18 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Close announcement', 'seps' ); ?></span>
	</button>
</aside>
