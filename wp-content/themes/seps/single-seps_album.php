<?php
/**
 * Single photo album: hero, photo mosaic (opens full screen) and more albums.
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$seps_album   = get_the_ID();
	$seps_photos  = seps_album_photos( $seps_album );
	$seps_gallery = seps_gallery_page_id();
	$seps_years   = get_the_terms( $seps_album, 'seps_school_year' );
	$seps_year    = is_array( $seps_years ) && $seps_years ? $seps_years[0]->slug : '';
	$seps_back    = $seps_gallery ? add_query_arg( array_filter( array( 'school-year' => $seps_year ) ), get_permalink( $seps_gallery ) ) : '';
	$seps_cover   = get_post_thumbnail_id() ? get_post_thumbnail_id() : ( $seps_photos[0] ?? 0 );

	get_template_part(
		'template-parts/sections/hero',
		null,
		array(
			'variant'     => 'page',
			'title'       => get_the_title(),
			'text'        => has_excerpt() ? get_the_excerpt() : '',
			'image'       => $seps_cover,
			'image_focus' => 'center',
			'breadcrumb'  => $seps_gallery ? seps_breadcrumb( $seps_gallery, $seps_gallery ) : array(),
		)
	);
	?>

	<section class="album" aria-label="<?php esc_attr_e( 'Photos', 'seps' ); ?>">
		<div class="container album__inner">
			<div class="album__bar">
				<?php if ( $seps_back ) : ?>
					<a class="btn btn--soft album__back" href="<?php echo esc_url( $seps_back . '#albums' ); ?>"><span aria-hidden="true">&lsaquo;</span> <?php esc_html_e( 'Back to Gallery', 'seps' ); ?></a>
				<?php endif; ?>
				<?php if ( $seps_photos ) : ?>
					<p class="album__hint"><?php esc_html_e( 'Select any photo to view it full screen', 'seps' ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $seps_photos ) : ?>
				<ul class="album__grid" role="list" data-load-more="22">
					<?php foreach ( $seps_photos as $seps_photo ) : ?>
						<li><?php echo seps_lightbox_photo( $seps_photo, get_the_title(), 'large', array( 'class' => 'album__image', 'sizes' => '(min-width: 1280px) 50vw, 100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in seps_lightbox_photo(). ?></li>
					<?php endforeach; ?>
				</ul>
				<button type="button" class="btn btn--primary album__more" data-load-more-button hidden><?php esc_html_e( 'Load More Photos', 'seps' ); ?></button>
			<?php endif; ?>
		</div>
	</section>

	<?php
	$seps_more = new WP_Query(
		seps_album_query_args(
			array(
				'posts_per_page' => 4,
				'post__not_in'   => array( $seps_album ),
				'no_found_rows'  => true,
			)
		)
	);

	if ( $seps_more->have_posts() ) :
		?>
		<section class="more-albums" aria-labelledby="seps-more-albums">
			<div class="container">
				<h2 id="seps-more-albums" class="more-albums__title"><?php esc_html_e( 'More Albums', 'seps' ); ?></h2>
				<ul class="albums__grid" role="list">
					<?php
					while ( $seps_more->have_posts() ) :
						$seps_more->the_post();
						?>
						<li><?php get_template_part( 'template-parts/components/album-card' ); ?></li>
					<?php endwhile; ?>
				</ul>
			</div>
		</section>
		<?php
		wp_reset_postdata();
	endif;
endwhile;

get_footer();
