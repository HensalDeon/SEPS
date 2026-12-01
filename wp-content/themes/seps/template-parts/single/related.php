<?php
/**
 * News article: three related stories (same category first, then the
 * newest others).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type int $post_id Current post ID.
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_post_id = absint( $args['post_id'] ?? 0 );
$seps_cat     = seps_primary_category( $seps_post_id );
$seps_ids     = array();

if ( $seps_cat ) {
	$seps_ids = get_posts(
		array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'fields'              => 'ids',
			'cat'                 => $seps_cat->term_id,
			'post__not_in'        => array( $seps_post_id ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}

if ( count( $seps_ids ) < 3 ) {
	$seps_ids = array_merge(
		$seps_ids,
		get_posts(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => 3 - count( $seps_ids ),
				'fields'              => 'ids',
				'post__not_in'        => array_merge( array( $seps_post_id ), $seps_ids ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		)
	);
}

if ( ! $seps_ids ) {
	return;
}

$seps_related = new WP_Query(
	array(
		'post_type'           => 'post',
		'post__in'            => $seps_ids,
		'orderby'             => 'post__in',
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
$seps_page    = (int) get_option( 'page_for_posts' );
?>
<section class="related-news" aria-labelledby="seps-related-news">
	<div class="container">
		<header class="related-news__header">
			<h2 id="seps-related-news" class="related-news__title"><?php esc_html_e( 'Related News', 'seps' ); ?></h2>
			<?php if ( $seps_page ) : ?>
				<a class="btn btn--primary" href="<?php echo esc_url( get_permalink( $seps_page ) ); ?>"><?php esc_html_e( 'View All News', 'seps' ); ?></a>
			<?php endif; ?>
		</header>

		<ul class="post-grid" role="list">
			<?php
			while ( $seps_related->have_posts() ) :
				$seps_related->the_post();
				?>
				<li class="post-grid__item"><?php get_template_part( 'template-parts/components/post-card', null, array( 'style' => 'boxed' ) ); ?></li>
			<?php endwhile; ?>
		</ul>
	</div>
</section>
<?php
wp_reset_postdata();
