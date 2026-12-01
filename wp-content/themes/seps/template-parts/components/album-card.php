<?php
/**
 * Component: Album card (cover, title, "48 photos · Nov 2026"). The whole
 * card links to the album. Used inside a loop of seps_album posts.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $heading_tag Title element: 'h2' or 'h3' (default).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_tag    = 'h2' === ( $args['heading_tag'] ?? 'h3' ) ? 'h2' : 'h3';
$seps_id     = get_the_ID();
$seps_photos = seps_album_photos( $seps_id );
$seps_cover  = get_post_thumbnail_id() ? get_post_thumbnail_id() : ( $seps_photos[0] ?? 0 );
?>
<article class="album-card">
	<div class="album-card__media">
		<?php
		echo seps_image(
			$seps_cover,
			'seps-card',
			array(
				'class' => 'album-card__image',
				'alt'   => '',
				'sizes' => '(min-width: 1280px) 382px, (min-width: 768px) 45vw, 100vw',
			)
		);
		?>
	</div>
	<<?php echo esc_html( $seps_tag ); ?> class="album-card__title">
		<a class="album-card__link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
	</<?php echo esc_html( $seps_tag ); ?>>
	<p class="album-card__meta"><?php echo esc_html( seps_album_meta( $seps_id ) ); ?></p>
</article>
