<?php
/**
 * News article sidebar: latest news, categories and the admissions box
 * (Site Settings → News articles).
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type int $exclude Current post ID.
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_latest = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 3,
		'post__not_in'        => array( absint( $args['exclude'] ?? 0 ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
// Category links only exist with a news list (posts page with category tabs).
$seps_cats   = seps_news_has_archives() ? seps_news_categories() : array();
$seps_page   = seps_news_page_id();
$seps_title  = trim( (string) seps_option( 'article_cta_title' ) );
$seps_text   = trim( (string) seps_option( 'article_cta_text' ) );
?>
<aside class="article__sidebar" aria-label="<?php esc_attr_e( 'More from SEPS', 'seps' ); ?>">
	<?php if ( $seps_latest->have_posts() ) : ?>
		<section class="sidebar-box" aria-labelledby="seps-latest-news">
			<h2 id="seps-latest-news" class="sidebar-box__title"><?php esc_html_e( 'Latest News', 'seps' ); ?></h2>
			<ul class="sidebar-box__posts" role="list">
				<?php
				while ( $seps_latest->have_posts() ) :
					$seps_latest->the_post();
					?>
					<li class="mini-post">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'thumbnail', array( 'class' => 'mini-post__image', 'alt' => '' ) ); ?>
						<?php endif; ?>
						<div class="mini-post__body">
							<time class="mini-post__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j M Y' ) ); ?></time>
							<a class="mini-post__title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						</div>
					</li>
				<?php endwhile; ?>
			</ul>
			<?php if ( $seps_page ) : ?>
				<a class="btn btn--primary sidebar-box__button" href="<?php echo esc_url( get_permalink( $seps_page ) ); ?>"><?php esc_html_e( 'View All News', 'seps' ); ?></a>
			<?php endif; ?>
		</section>
		<?php wp_reset_postdata(); ?>
	<?php endif; ?>

	<?php if ( $seps_cats ) : ?>
		<section class="sidebar-box" aria-labelledby="seps-news-categories">
			<h2 id="seps-news-categories" class="sidebar-box__title"><?php esc_html_e( 'Categories', 'seps' ); ?></h2>
			<ul class="sidebar-box__chips" role="list">
				<?php foreach ( $seps_cats as $seps_cat ) : ?>
					<li><a class="chip chip--white" href="<?php echo esc_url( get_category_link( $seps_cat ) ); ?>"><?php echo esc_html( $seps_cat->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( '' !== $seps_title ) : ?>
		<section class="sidebar-box sidebar-box--navy" aria-labelledby="seps-article-cta">
			<h2 id="seps-article-cta" class="sidebar-box__title"><?php echo esc_html( $seps_title ); ?></h2>
			<?php if ( '' !== $seps_text ) : ?>
				<p class="sidebar-box__text"><?php echo esc_html( $seps_text ); ?></p>
			<?php endif; ?>
			<?php echo seps_button( seps_option( 'article_cta_button' ), 'accent', 'sidebar-box__button' ); ?>
		</section>
	<?php endif; ?>
</aside>
