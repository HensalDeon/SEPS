<?php
/**
 * Section: Text (rich text, e.g. policies and simple pages), optionally with
 * an "On this page" list of its headings and a box after the text.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $heading     Heading.
 *     @type string $note        Small note above the text (e.g. "Last updated…").
 *     @type bool   $toc         "On this page" list of the text's h2s.
 *     @type string $content     WYSIWYG content (formatted by SCF).
 *     @type string $box_heading Box heading.
 *     @type string $box_text    Box text; {email} and {phone} become links.
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_content = trim( (string) ( $args['content'] ?? '' ) );

if ( '' === $seps_content ) {
	return;
}

$seps_heading = trim( (string) ( $args['heading'] ?? '' ) );
$seps_note    = trim( (string) ( $args['note'] ?? '' ) );
$seps_content = wp_kses_post( $seps_content );
$seps_toc     = array();

// Give every h2 an ID and list it.
if ( ! empty( $args['toc'] ) ) {
	$seps_content = (string) preg_replace_callback(
		'/<h2([^>]*)>(.*?)<\/h2>/is',
		static function ( array $m ) use ( &$seps_toc ): string {
			$text = trim( wp_strip_all_tags( $m[2] ) );
			if ( preg_match( '/\sid="([^"]+)"/', $m[1], $id ) ) {
				$slug = $id[1];
				$attr = $m[1];
			} else {
				$slug = sanitize_title( $text ) . '-' . ( count( $seps_toc ) + 1 );
				$attr = $m[1] . ' id="' . esc_attr( $slug ) . '"';
			}
			$seps_toc[] = array( $slug, $text );
			return '<h2' . $attr . '>' . $m[2] . '</h2>';
		},
		$seps_content
	);
}

$seps_box_heading = trim( (string) ( $args['box_heading'] ?? '' ) );
$seps_box_text    = esc_html( trim( (string) ( $args['box_text'] ?? '' ) ) );
$seps_email       = sanitize_email( (string) seps_option( 'email' ) );
$seps_phone       = (string) seps_option( 'phone' );
$seps_box_text    = str_replace(
	array( '{email}', '{phone}' ),
	array(
		$seps_email ? sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . antispambot( $seps_email, 1 ) ), esc_html( antispambot( $seps_email ) ) ) : '',
		$seps_phone ? sprintf( '<a href="%1$s">%2$s</a>', esc_url( seps_tel_uri( $seps_phone ) ), esc_html( $seps_phone ) ) : '',
	),
	$seps_box_text
);
?>
<section class="text-section<?php echo $seps_toc ? ' text-section--toc' : ''; ?>">
	<div class="container<?php echo $seps_toc ? ' text-section__inner' : ''; ?>">
		<?php if ( $seps_toc ) : ?>
			<nav class="text-section__toc" aria-labelledby="seps-toc-title">
				<h2 id="seps-toc-title" class="text-section__toc-title"><?php esc_html_e( 'On this page', 'seps' ); ?></h2>
				<ol role="list">
					<?php foreach ( $seps_toc as [ $seps_slug, $seps_label ] ) : ?>
						<li><a href="#<?php echo esc_attr( $seps_slug ); ?>"><?php echo esc_html( $seps_label ); ?></a></li>
					<?php endforeach; ?>
				</ol>
			</nav>
		<?php endif; ?>

		<div class="text-section__body">
			<?php if ( $seps_heading ) : ?>
				<h2 class="section-title text-section__title"><?php echo esc_html( $seps_heading ); ?></h2>
			<?php endif; ?>
			<?php if ( $seps_note ) : ?>
				<p class="text-section__note"><?php echo esc_html( $seps_note ); ?></p>
			<?php endif; ?>
			<div class="entry__content"><?php echo $seps_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses_post() above. ?></div>
			<?php if ( $seps_box_heading || $seps_box_text ) : ?>
				<div class="text-section__box">
					<?php if ( $seps_box_heading ) : ?>
						<h2 class="text-section__box-title"><?php echo esc_html( $seps_box_heading ); ?></h2>
					<?php endif; ?>
					<?php if ( $seps_box_text ) : ?>
						<p><?php echo $seps_box_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above; links built from escaped parts. ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
