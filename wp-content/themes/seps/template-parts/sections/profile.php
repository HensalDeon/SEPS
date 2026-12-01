<?php
/**
 * Section: Profile, a photo beside a long message (e.g. About Our
 * Principal). The opening shows; the rest opens with "Read the full
 * message"; further details (experience, accomplishments…) open one by one.
 * Everything works without JavaScript (<details>).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $background     'white' | 'lilac'.
 *     @type string $image_position 'left' | 'right'.
 *     @type string $kicker         Small line above the heading.
 *     @type string $heading        Heading.
 *     @type int    $image          Attachment ID.
 *     @type string $name           Name under the photo.
 *     @type string $role           Designation under the photo.
 *     @type string $intro          Opening (HTML).
 *     @type string $more           Rest of the message (HTML).
 *     @type string $more_label     "Read more" label.
 *     @type string $details_title  Heading above the details.
 *     @type array  $details        Repeater: title, content (HTML).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_heading = trim( (string) ( $args['heading'] ?? '' ) );
$seps_intro   = trim( (string) ( $args['intro'] ?? '' ) );

if ( '' === $seps_heading && '' === $seps_intro ) {
	return;
}

$seps_kicker  = trim( (string) ( $args['kicker'] ?? '' ) );
$seps_more    = trim( (string) ( $args['more'] ?? '' ) );
$seps_label   = trim( (string) ( $args['more_label'] ?? '' ) );
$seps_label   = '' !== $seps_label ? $seps_label : __( 'Read the full message', 'seps' );
$seps_name    = trim( (string) ( $args['name'] ?? '' ) );
$seps_role    = trim( (string) ( $args['role'] ?? '' ) );
$seps_details = array_filter( (array) ( $args['details'] ?? array() ), static fn( $row ): bool => ! empty( $row['title'] ) );
$seps_dtitle  = trim( (string) ( $args['details_title'] ?? '' ) );
$seps_id      = wp_unique_id( 'seps-profile-' );
$seps_image   = seps_image(
	$args['image'] ?? 0,
	'large',
	array(
		'class' => 'profile__image',
		'sizes' => '(min-width: 1024px) 488px, 100vw',
	)
);

$seps_classes = array( 'profile', 'profile--' . ( 'lilac' === ( $args['background'] ?? '' ) ? 'lilac' : 'white' ) );
if ( 'right' === ( $args['image_position'] ?? '' ) ) {
	$seps_classes[] = 'profile--image-right';
}
?>
<section class="<?php echo esc_attr( implode( ' ', $seps_classes ) ); ?>"<?php echo $seps_heading ? ' aria-labelledby="' . esc_attr( $seps_id ) . '"' : ''; ?>>
	<?php echo seps_decor( 'flower-brand', 'profile__decor' ); ?>

	<div class="container profile__inner">
		<?php if ( $seps_image || $seps_name ) : ?>
			<figure class="profile__media">
				<?php echo $seps_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-escaped template tag output. ?>
				<?php if ( $seps_name || $seps_role ) : ?>
					<figcaption class="profile__caption">
						<?php if ( $seps_name ) : ?>
							<strong><?php echo esc_html( $seps_name ); ?></strong>
						<?php endif; ?>
						<?php if ( $seps_role ) : ?>
							<span><?php echo seps_multiline( $seps_role ); ?></span>
						<?php endif; ?>
					</figcaption>
				<?php endif; ?>
			</figure>
		<?php endif; ?>

		<div class="profile__content">
			<?php if ( $seps_kicker || $seps_heading ) : ?>
				<header class="profile__header">
					<?php if ( $seps_kicker ) : ?>
						<p class="profile__kicker"><?php echo esc_html( $seps_kicker ); ?></p>
					<?php endif; ?>
					<?php if ( $seps_heading ) : ?>
						<h2 id="<?php echo esc_attr( $seps_id ); ?>" class="section-title"><?php echo esc_html( $seps_heading ); ?></h2>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<?php if ( $seps_intro ) : ?>
				<div class="profile__text rich-text"><?php echo wp_kses_post( $seps_intro ); ?></div>
			<?php endif; ?>

			<?php if ( $seps_more ) : ?>
				<details class="profile__more">
					<summary class="btn btn--soft profile__more-toggle">
						<span class="profile__more-open"><?php echo esc_html( $seps_label ); ?></span>
						<span class="profile__more-close"><?php esc_html_e( 'Show less', 'seps' ); ?></span>
					</summary>
					<div class="profile__text rich-text"><?php echo wp_kses_post( $seps_more ); ?></div>
				</details>
			<?php endif; ?>

			<?php if ( $seps_details ) : ?>
				<div class="profile__details">
					<?php if ( $seps_dtitle ) : ?>
						<h3 class="profile__details-title"><?php echo esc_html( $seps_dtitle ); ?></h3>
					<?php endif; ?>
					<?php foreach ( $seps_details as $seps_item ) : ?>
						<details class="accordion-card profile__item">
							<summary class="accordion-card__summary">
								<span class="accordion-card__title"><strong><?php echo esc_html( $seps_item['title'] ); ?></strong></span>
								<?php echo seps_icon( 'chevron-circle-dark', 20, 'accordion-card__icon', 20.667 ); ?>
							</summary>
							<div class="profile__item-text rich-text"><?php echo wp_kses_post( (string) ( $seps_item['content'] ?? '' ) ); ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
