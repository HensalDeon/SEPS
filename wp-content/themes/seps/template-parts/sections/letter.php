<?php
/**
 * Section: Full message (letter), e.g. About Our Principal. A heading and a
 * highlighted quote beside the message, which ends with a sign-off.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $kicker  Small heading above the heading.
 *     @type string $heading Heading.
 *     @type string $quote   Highlighted quote.
 *     @type string $content Message (HTML).
 *     @type string $closing Closing line, e.g. "Thanks and Regards,".
 *     @type string $name    Name.
 *     @type string $role    Designation, one per line.
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_content = trim( (string) ( $args['content'] ?? '' ) );
$seps_heading = trim( (string) ( $args['heading'] ?? '' ) );

if ( '' === $seps_content && '' === $seps_heading ) {
	return;
}

$seps_kicker  = trim( (string) ( $args['kicker'] ?? '' ) );
$seps_quote   = trim( (string) ( $args['quote'] ?? '' ) );
$seps_closing = trim( (string) ( $args['closing'] ?? '' ) );
$seps_name    = trim( (string) ( $args['name'] ?? '' ) );
$seps_roles   = array_filter( array_map( 'trim', explode( "\n", (string) ( $args['role'] ?? '' ) ) ) );
$seps_id      = wp_unique_id( 'seps-letter-' );
?>
<section class="letter"<?php echo $seps_heading ? ' aria-labelledby="' . esc_attr( $seps_id ) . '"' : ''; ?>>
	<div class="container letter__inner">
		<header class="letter__intro">
			<?php if ( $seps_kicker ) : ?>
				<p class="letter__kicker"><?php echo esc_html( $seps_kicker ); ?></p>
			<?php endif; ?>
			<?php if ( $seps_heading ) : ?>
				<h2 id="<?php echo esc_attr( $seps_id ); ?>" class="letter__title"><?php echo esc_html( $seps_heading ); ?></h2>
			<?php endif; ?>
			<?php if ( $seps_quote ) : ?>
				<figure class="letter__quote">
					<span class="letter__quote-mark" aria-hidden="true">&ldquo;</span>
					<blockquote><p><?php echo esc_html( $seps_quote ); ?></p></blockquote>
				</figure>
			<?php endif; ?>
		</header>

		<div class="letter__body">
			<?php if ( $seps_content ) : ?>
				<div class="letter__text"><?php echo wp_kses_post( $seps_content ); ?></div>
			<?php endif; ?>

			<?php if ( $seps_name || $seps_roles ) : ?>
				<footer class="letter__signoff">
					<?php if ( $seps_closing ) : ?>
						<p class="letter__closing"><?php echo esc_html( $seps_closing ); ?></p>
					<?php endif; ?>
					<?php if ( $seps_name ) : ?>
						<p class="letter__name"><?php echo esc_html( $seps_name ); ?></p>
					<?php endif; ?>
					<?php foreach ( $seps_roles as $seps_role ) : ?>
						<p class="letter__role"><?php echo esc_html( $seps_role ); ?></p>
					<?php endforeach; ?>
				</footer>
			<?php endif; ?>
		</div>
	</div>
</section>
