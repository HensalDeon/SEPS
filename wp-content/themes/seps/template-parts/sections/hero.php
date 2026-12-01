<?php
/**
 * Section: Hero.
 *
 * Used by the front page ('home' variant, 950px) and by the Page Hero
 * section on inner pages ('page' variant, 700px, no flower).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $title   Heading (line breaks preserved).
 *     @type string $text    Intro paragraph.
 *     @type string $note    Small note above the button (page variant).
 *     @type array  $button  SCF link.
 *     @type array  $button_2 Second (white) button, page variant.
 *     @type int    $image   Attachment ID (optional on inner pages: without it the
 *                            hero is a text-only title band).
 *     @type string $variant 'home' (default) or 'page'.
 *     @type string $decor   Page variant only: 'none' (default), 'sun' or 'flower'.
 *     @type string $image_focus Part of the photo kept in view: 'top', 'upper' (default) or 'center'.
 *     @type string $layout  Page variant: 'standard' (default) or 'wide' (wide text, narrow photo).
 *     @type string $decor_position Page variant: 'auto' (default) or 'top' (near the top of the seam).
 *     @type array  $breadcrumb Page variant: trail above the title, items of
 *                              array{title:string,url:string} (see seps_breadcrumb()).
 *     @type string $meta_html  Pre-escaped line under the intro (news articles).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_title = trim( (string) ( $args['title'] ?? '' ) );

if ( '' === $seps_title ) {
	return;
}

$seps_is_page = 'page' === ( $args['variant'] ?? 'home' );
$seps_decor   = $seps_is_page ? (string) ( $args['decor'] ?? 'none' ) : 'flower';
$seps_decor   = array(
	'flower' => 'flower-yellow',
	'sun'    => 'sun-yellow',
)[ $seps_decor ] ?? '';
$seps_focus   = in_array( $args['image_focus'] ?? '', array( 'top', 'center' ), true ) ? $args['image_focus'] : '';
$seps_id      = wp_unique_id( 'seps-hero-' );
$seps_text    = trim( (string) ( $args['text'] ?? '' ) );
$seps_image   = seps_image(
	$args['image'] ?? 0,
	'1536x1536',
	array(
		'class'         => 'hero__image',
		'sizes'         => '(min-width: 1024px) 48vw, 100vw',
		'loading'       => 'eager',
		'fetchpriority' => 'high',
		'decoding'      => 'async',
	)
);

$seps_classes = array( 'hero' );
if ( $seps_is_page ) {
	$seps_classes[] = 'hero--page';

	if ( 'wide' === ( $args['layout'] ?? '' ) ) {
		$seps_classes[] = 'hero--wide';
	}
	if ( 'top' === ( $args['decor_position'] ?? '' ) ) {
		$seps_classes[] = 'hero--decor-top';
	}
}
if ( $seps_focus ) {
	$seps_classes[] = 'hero--focus-' . $seps_focus;
}
if ( ! $seps_image ) {
	$seps_classes[] = 'hero--text-only'; // Title band, e.g. Privacy Policy.
}
?>
<section class="<?php echo esc_attr( implode( ' ', $seps_classes ) ); ?>" aria-labelledby="<?php echo esc_attr( $seps_id ); ?>">
	<div class="hero__panel">
		<div class="hero__content">
			<?php if ( ! empty( $args['breadcrumb'] ) && is_array( $args['breadcrumb'] ) ) : ?>
				<nav class="hero__breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'seps' ); ?>">
					<ol role="list">
						<?php foreach ( $args['breadcrumb'] as $seps_crumb ) : ?>
							<li><a href="<?php echo esc_url( (string) ( $seps_crumb['url'] ?? '' ) ); ?>"><?php echo esc_html( (string) ( $seps_crumb['title'] ?? '' ) ); ?></a></li>
						<?php endforeach; ?>
					</ol>
				</nav>
			<?php endif; ?>

			<h1 id="<?php echo esc_attr( $seps_id ); ?>" class="hero__title"><?php echo seps_multiline( $seps_title ); ?></h1>

			<?php if ( $seps_text ) : ?>
				<p class="hero__text"><?php echo esc_html( $seps_text ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $args['meta_html'] ) ) : ?>
				<div class="hero__meta"><?php echo $args['meta_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-escaped by the caller. ?></div>
			<?php endif; ?>

			<?php if ( ! empty( $args['note'] ) ) : ?>
				<p class="hero__note"><?php echo esc_html( $args['note'] ); ?></p>
			<?php endif; ?>

			<?php
			$seps_buttons = seps_button( $args['button'] ?? null, 'accent' ) . seps_button( $args['button_2'] ?? null, 'light', 'hero__button-alt' );
			?>
			<?php if ( $seps_buttons ) : ?>
				<div class="hero__buttons"><?php echo $seps_buttons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from seps_button(). ?></div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $seps_image ) : ?>
		<div class="hero__media">
			<?php echo $seps_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-escaped template tag output. ?>
			<?php if ( $seps_decor ) : ?>
				<?php echo seps_decor( $seps_decor, 'hero__decor hero__decor--' . $seps_decor ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</section>
