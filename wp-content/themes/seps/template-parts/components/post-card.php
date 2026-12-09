<?php
/**
 * Component: Post card (featured image, title, excerpt, "Read More").
 *
 * Used inside a loop (the current global post), e.g. the Latest posts
 * section, or with a hand-picked card ($args['card']) in the same style.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $heading_tag Title element: 'h3' (default) or 'h2'.
 *     @type string $sizes       Image sizes attribute.
 *     @type string $style       'plain' (default) or 'boxed' (bordered card
 *                               with category chip and date: All News).
 *     @type array  $card        Hand-picked card instead of the current post:
 *                               image (ID), title, text, link (SCF link).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_tag  = 'h2' === ( $args['heading_tag'] ?? 'h3' ) ? 'h2' : 'h3';
$seps_card = $args['card'] ?? null;

if ( is_array( $seps_card ) ) {
	$seps_link  = seps_link_data( $seps_card['link'] ?? null );
	$seps_title = trim( (string) ( $seps_card['title'] ?? '' ) );

	if ( ! $seps_link || '' === $seps_title ) {
		return;
	}

	$seps_attrs = seps_link_attributes( $seps_link );
	$seps_new   = '_blank' === $seps_link['target'] ? ' ' . __( '(opens in a new tab)', 'seps' ) : '';
	$seps_image = seps_image(
		$seps_card['image'] ?? 0,
		'seps-thumb',
		array(
			'class' => 'post-card__image',
			'sizes' => (string) ( $args['sizes'] ?? '(min-width: 1024px) 365px, (min-width: 768px) 45vw, 100vw' ),
			'alt'   => '',
		)
	);
	$seps_text  = trim( (string) ( $seps_card['text'] ?? '' ) );
	?>
	<article class="post-card">
		<?php if ( $seps_image ) : ?>
			<a class="post-card__media" <?php echo $seps_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by seps_link_attributes(). ?> tabindex="-1" aria-hidden="true">
				<?php echo $seps_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pre-escaped template tag output. ?>
			</a>
		<?php endif; ?>

		<div class="post-card__body">
			<<?php echo esc_html( $seps_tag ); ?> class="post-card__title">
				<a <?php echo $seps_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by seps_link_attributes(). ?>><?php echo esc_html( $seps_title ); ?></a>
			</<?php echo esc_html( $seps_tag ); ?>>

			<?php if ( $seps_text ) : ?>
				<p class="post-card__excerpt"><?php echo esc_html( $seps_text ); ?></p>
			<?php endif; ?>

			<a class="btn btn--soft post-card__more" <?php echo $seps_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by seps_link_attributes(). ?>>
				<?php echo esc_html( '' !== $seps_link['title'] ? $seps_link['title'] : __( 'Read More', 'seps' ) ); ?><span class="screen-reader-text">: <?php echo esc_html( $seps_title . $seps_new ); ?></span>
			</a>
		</div>
	</article>
	<?php
	return;
}

$seps_title = get_the_title();
$seps_boxed = 'boxed' === ( $args['style'] ?? 'plain' );
$seps_cat   = $seps_boxed ? seps_primary_category( get_the_ID() ) : null;
?>
<article <?php post_class( $seps_boxed ? 'post-card post-card--boxed' : 'post-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php
			the_post_thumbnail(
				'seps-thumb',
				array(
					'class' => 'post-card__image',
					'sizes' => (string) ( $args['sizes'] ?? '(min-width: 1024px) 365px, (min-width: 768px) 45vw, 100vw' ),
					'alt'   => '',
				)
			);
			?>
		</a>
	<?php endif; ?>

	<div class="post-card__body">
		<?php if ( $seps_boxed ) : ?>
			<p class="post-meta">
				<?php if ( $seps_cat ) : ?>
					<span class="chip"><?php echo esc_html( $seps_cat->name ); ?></span>
				<?php endif; ?>
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j M Y' ) ); ?></time>
			</p>
		<?php endif; ?>

		<<?php echo esc_html( $seps_tag ); ?> class="post-card__title">
			<a href="<?php the_permalink(); ?>"><?php echo esc_html( $seps_title ); ?></a>
		</<?php echo esc_html( $seps_tag ); ?>>

		<p class="post-card__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>

		<a class="btn btn--soft post-card__more" href="<?php the_permalink(); ?>">
			<?php esc_html_e( 'Read More', 'seps' ); ?><span class="screen-reader-text">: <?php echo esc_html( $seps_title ); ?></span>
		</a>
	</div>
</article>
