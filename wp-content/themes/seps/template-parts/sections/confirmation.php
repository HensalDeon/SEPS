<?php
/**
 * Section: Confirmation card (thank-you pages after a form is sent).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $heading       Heading (the page's h1).
 *     @type string $text          Text; {reference} and {phone} placeholders.
 *     @type string $steps_heading Steps heading.
 *     @type array  $steps         Repeater: text.
 *     @type array  $button        SCF link (blue).
 *     @type array  $button_2      SCF link (lilac).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_heading = trim( (string) ( $args['heading'] ?? '' ) );

if ( '' === $seps_heading ) {
	return;
}

$seps_text = trim( (string) ( $args['text'] ?? '' ) );

// Registration reference from the form (?ref=SEPS-2027-00042), else drop that sentence.
$seps_ref = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, validated below.
if ( str_contains( $seps_text, '{reference}' ) ) {
	$seps_text = preg_match( '/^[A-Z]{2,10}-\d{4}-\d{5}$/', $seps_ref )
		? str_replace( '{reference}', $seps_ref, $seps_text )
		: trim( (string) preg_replace( '/\s*[^.!?]*\{reference\}[^.!?]*[.!?]/', '', $seps_text ) );
}

$seps_phone = (string) seps_option( 'phone' );
$seps_text  = esc_html( $seps_text );
if ( str_contains( $seps_text, '{phone}' ) ) {
	$seps_text = str_replace( '{phone}', $seps_phone ? sprintf( '<a href="%1$s">%2$s</a>', esc_url( seps_tel_uri( $seps_phone ) ), esc_html( $seps_phone ) ) : '', $seps_text );
}

$seps_steps = array_values( array_filter( array_map( static fn( $row ): string => trim( (string) ( $row['text'] ?? '' ) ), (array) ( $args['steps'] ?? array() ) ) ) );
$seps_id    = wp_unique_id( 'seps-confirmation-' );
?>
<section class="confirmation" aria-labelledby="<?php echo esc_attr( $seps_id ); ?>">
	<div class="container">
		<div class="confirmation__card">
			<span class="confirmation__icon" aria-hidden="true">
				<svg width="48" height="48" viewBox="0 0 48 48" focusable="false"><path d="M12 25l8 8 16-18" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</span>

			<h1 id="<?php echo esc_attr( $seps_id ); ?>" class="confirmation__title"><?php echo esc_html( $seps_heading ); ?></h1>

			<?php if ( '' !== $seps_text ) : ?>
				<p class="confirmation__text"><?php echo $seps_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above; the phone link is built from escaped parts. ?></p>
			<?php endif; ?>

			<?php if ( $seps_steps ) : ?>
				<div class="confirmation__steps">
					<?php if ( ! empty( $args['steps_heading'] ) ) : ?>
						<h2 class="confirmation__steps-title"><?php echo esc_html( $args['steps_heading'] ); ?></h2>
					<?php endif; ?>
					<ol class="confirmation__list" role="list">
						<?php foreach ( $seps_steps as $seps_index => $seps_step ) : ?>
							<li><span class="confirmation__number" aria-hidden="true"><?php echo esc_html( (string) ( $seps_index + 1 ) ); ?></span><?php echo esc_html( $seps_step ); ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endif; ?>

			<?php
			$seps_buttons = seps_button( $args['button'] ?? null, 'primary' ) . seps_button( $args['button_2'] ?? null, 'soft' );
			if ( $seps_buttons ) {
				echo '<div class="confirmation__buttons">' . $seps_buttons . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from seps_button().
			}
			?>
		</div>
	</div>
</section>
