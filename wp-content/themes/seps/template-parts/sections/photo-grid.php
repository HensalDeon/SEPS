<?php
/**
 * Section: Photo grid; each photo opens full screen (e.g. the Love for UAE
 * gallery).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $heading Heading.
 *     @type string $intro   Intro.
 *     @type array  $photos  Attachment IDs.
 *     @type string $columns '4' | '5'.
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_photos = array_filter( array_map( 'absint', (array) ( $args['photos'] ?? array() ) ) );

if ( ! $seps_photos ) {
	return;
}

$seps_heading = trim( (string) ( $args['heading'] ?? '' ) );
$seps_intro   = trim( (string) ( $args['intro'] ?? '' ) );
$seps_columns = '4' === (string) ( $args['columns'] ?? '5' ) ? 4 : 5;
$seps_id      = wp_unique_id( 'seps-photo-grid-' );
$seps_group   = $seps_heading ? $seps_heading : $seps_id;
?>
<section class="photo-grid"<?php echo $seps_heading ? ' aria-labelledby="' . esc_attr( $seps_id ) . '"' : ''; ?>>
	<div class="container">
		<?php if ( $seps_heading || $seps_intro ) : ?>
			<header class="photo-grid__header">
				<?php if ( $seps_heading ) : ?>
					<h2 id="<?php echo esc_attr( $seps_id ); ?>" class="section-title"><?php echo esc_html( $seps_heading ); ?></h2>
				<?php endif; ?>
				<?php if ( $seps_intro ) : ?>
					<p class="photo-grid__intro"><?php echo esc_html( $seps_intro ); ?></p>
				<?php endif; ?>
			</header>
		<?php endif; ?>

		<ul class="photo-grid__grid photo-grid__grid--<?php echo esc_attr( (string) $seps_columns ); ?>" role="list">
			<?php foreach ( $seps_photos as $seps_photo ) : ?>
				<li><?php echo seps_lightbox_photo( $seps_photo, $seps_group, 'seps-card', array( 'class' => 'photo-grid__image', 'sizes' => '(min-width: 1280px) 308px, (min-width: 768px) 30vw, 50vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in seps_lightbox_photo(). ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
