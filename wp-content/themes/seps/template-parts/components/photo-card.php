<?php
/**
 * Component: Photo card (photo, title, optional text and link).
 *
 * A link with text renders as a "View"-style button; a link without text
 * makes the whole card clickable (stretched link on the title).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type int    $image Attachment ID.
 *     @type string $title Title.
 *     @type string $text  Text (plain, line breaks preserved).
 *     @type array  $link  SCF link.
 *     @type string $sizes Image sizes attribute.
 *     @type string $tag   Topic chip (bordered style).
 *     @type string $style 'photo' (default) | 'bordered' | 'document' (no
 *                         photo; a badge shows the link's file type) | 'image'
 *                         (the whole image only, opening full screen).
 *     @type string $group Full-screen sequence name ('image' style).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_title = trim( (string) ( $args['title'] ?? '' ) );

if ( '' === $seps_title ) {
	return;
}

$seps_style = in_array( $args['style'] ?? '', array( 'bordered', 'document', 'image' ), true ) ? $args['style'] : 'photo';

// Image only: the whole image (e.g. a poster), opening full screen.
if ( 'image' === $seps_style ) {
	$seps_photo = seps_lightbox_photo(
		absint( $args['image'] ?? 0 ),
		(string) ( $args['group'] ?? $seps_title ),
		'large',
		array(
			'class' => 'photo-card__image',
			'alt'   => $seps_title,
			'sizes' => (string) ( $args['sizes'] ?? '(min-width: 768px) 33vw, 100vw' ),
		)
	);

	if ( '' !== $seps_photo ) {
		echo '<article class="photo-card photo-card--image">' . $seps_photo . '</article>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in seps_lightbox_photo().
	}
	return;
}
$seps_tag   = 'bordered' === $seps_style ? trim( (string) ( $args['tag'] ?? '' ) ) : '';
$seps_text  = trim( (string) ( $args['text'] ?? '' ) );
$seps_link  = seps_link_data( $args['link'] ?? null );
$seps_whole = $seps_link && '' === trim( (string) ( $args['link']['title'] ?? '' ) );
$seps_image = 'document' === $seps_style ? '' : seps_image(
	$args['image'] ?? 0,
	'large',
	array(
		'class' => 'photo-card__image',
		'sizes' => (string) ( $args['sizes'] ?? '(min-width: 768px) 33vw, 100vw' ),
	)
);
?>
<?php
$seps_classes = 'photo-card';
if ( 'photo' !== $seps_style ) {
	$seps_classes .= ' photo-card--' . $seps_style;
}
if ( $seps_whole ) {
	$seps_classes .= ' photo-card--linked';
}

// File type badge for document cards, from the link (e.g. "PDF").
$seps_type = '';
if ( 'document' === $seps_style && $seps_link ) {
	$seps_type = strtoupper( (string) pathinfo( (string) wp_parse_url( $seps_link['url'], PHP_URL_PATH ), PATHINFO_EXTENSION ) );
}
?>
<article class="<?php echo esc_attr( $seps_classes ); ?>">
	<?php echo $seps_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-escaped template tag output. ?>

	<div class="photo-card__body">
		<?php if ( $seps_type ) : ?>
			<span class="photo-card__badge" aria-hidden="true"><?php echo esc_html( $seps_type ); ?></span>
		<?php endif; ?>

		<?php if ( $seps_tag ) : ?>
			<span class="chip"><?php echo esc_html( $seps_tag ); ?></span>
		<?php endif; ?>

		<h3 class="photo-card__title">
			<?php if ( $seps_whole ) : ?>
				<a class="photo-card__link" <?php echo seps_link_attributes( $seps_link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-escaped attributes. ?>><?php echo esc_html( $seps_title ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $seps_title ); ?>
			<?php endif; ?>
		</h3>

		<?php if ( $seps_text ) : ?>
			<p class="photo-card__text"><?php echo seps_multiline( $seps_text ); ?></p>
		<?php endif; ?>

		<?php if ( ! $seps_whole ) : ?>
			<?php echo seps_button( $args['link'] ?? null, 'photo' === $seps_style ? 'primary' : 'soft', 'photo-card__button', $seps_title ); ?>
		<?php endif; ?>
	</div>
</article>
