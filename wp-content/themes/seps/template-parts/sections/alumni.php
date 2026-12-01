<?php
/**
 * Section: Text + highlight cards on brand blue (e.g. Alumni). Used by the
 * front page and, as a page section, by Student Life.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $heading Heading.
 *     @type string $text    Text.
 *     @type array  $button  SCF link.
 *     @type array  $cards   Repeater: title, text.
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_heading = trim( (string) ( $args['heading'] ?? '' ) );
$seps_text    = trim( (string) ( $args['text'] ?? '' ) );
$seps_cards   = array_filter( (array) ( $args['cards'] ?? array() ), static fn( $row ): bool => ! empty( $row['title'] ) || ! empty( $row['text'] ) );

if ( '' === $seps_heading && ! $seps_cards ) {
	return;
}

$seps_id = wp_unique_id( 'seps-alumni-' );
?>
<section class="alumni"<?php echo $seps_heading ? ' aria-labelledby="' . esc_attr( $seps_id ) . '"' : ''; ?>>
	<div class="container alumni__inner">
		<div class="alumni__content">
			<?php if ( $seps_heading ) : ?>
				<h2 id="<?php echo esc_attr( $seps_id ); ?>" class="section-title section-title--accent"><?php echo esc_html( $seps_heading ); ?></h2>
			<?php endif; ?>
			<?php if ( $seps_text ) : ?>
				<p class="alumni__text"><?php echo esc_html( $seps_text ); ?></p>
			<?php endif; ?>
			<?php echo seps_button( $args['button'] ?? null, 'accent', 'alumni__button' ); ?>
		</div>

		<?php if ( $seps_cards ) : ?>
			<ul class="alumni__cards" role="list">
				<?php foreach ( $seps_cards as $seps_card ) : ?>
					<li class="alumni__card">
						<?php if ( ! empty( $seps_card['title'] ) ) : ?>
							<h3 class="alumni__card-title"><?php echo esc_html( $seps_card['title'] ); ?></h3>
						<?php endif; ?>
						<?php if ( ! empty( $seps_card['text'] ) ) : ?>
							<p class="alumni__card-text"><?php echo esc_html( $seps_card['text'] ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
