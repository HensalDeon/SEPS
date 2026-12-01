<?php
/**
 * Paginated grid of the main query's posts (All News, category archives,
 * search), optionally with category tabs and the featured story.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $id       Section ID (anchor), e.g. "all-news".
 *     @type string $title    Heading text (plain).
 *     @type string $html     Heading HTML instead of $title (pre-escaped).
 *     @type int    $level    Heading level: 1 (page title) or 2.
 *     @type bool   $hidden   Heading for screen readers only (a hero titles the page).
 *     @type bool   $filters  Category tabs (All + each news category).
 *     @type bool   $featured Featured story above the grid (All News, page 1).
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_level    = 2 === (int) ( $args['level'] ?? 1 ) ? 2 : 1;
$seps_id       = sanitize_title( (string) ( $args['id'] ?? '' ) );
$seps_title    = isset( $args['html'] ) ? wp_kses_post( (string) $args['html'] ) : esc_html( (string) ( $args['title'] ?? '' ) );
$seps_featured = ! empty( $args['featured'] ) ? seps_featured_post_id() : 0;
$seps_cats     = ! empty( $args['filters'] ) ? seps_news_categories() : array();
$seps_all_url  = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
?>
<section class="post-list"<?php echo $seps_id ? ' id="' . esc_attr( $seps_id ) . '"' : ''; ?>>
	<div class="container post-list__inner">
		<?php if ( '' !== $seps_title ) : ?>
			<header class="post-list__header<?php echo empty( $args['hidden'] ) ? '' : ' screen-reader-text'; ?>">
				<?php printf( '<h%1$d class="section-title">%2$s</h%1$d>', (int) $seps_level, $seps_title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>
			</header>
		<?php endif; ?>

		<?php if ( count( $seps_cats ) > 1 ) : ?>
			<nav aria-label="<?php esc_attr_e( 'News categories', 'seps' ); ?>">
				<ul class="filter-tabs" role="list">
					<li><a class="filter-tabs__tab" href="<?php echo esc_url( $seps_all_url ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'seps' ); ?></a></li>
					<?php foreach ( $seps_cats as $seps_cat ) : ?>
						<li><a class="filter-tabs__tab" href="<?php echo esc_url( get_category_link( $seps_cat ) ); ?>"<?php echo is_category( $seps_cat->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $seps_cat->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<?php if ( $seps_featured ) : ?>
			<?php
			$seps_cat_term = seps_primary_category( $seps_featured );
			$seps_ftitle   = get_the_title( $seps_featured );
			?>
			<article class="featured-post">
				<a class="featured-post__media" href="<?php echo esc_url( get_permalink( $seps_featured ) ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo get_the_post_thumbnail( $seps_featured, 'seps-wide', array( 'class' => 'featured-post__image', 'alt' => '', 'sizes' => '(min-width: 1280px) 820px, 100vw' ) ); ?>
				</a>
				<div class="featured-post__body">
					<p class="post-meta">
						<span class="chip"><?php esc_html_e( 'Featured', 'seps' ); ?></span>
						<time datetime="<?php echo esc_attr( get_the_date( 'c', $seps_featured ) ); ?>"><?php echo esc_html( get_the_date( 'j M Y', $seps_featured ) ); ?></time>
					</p>
					<h2 class="featured-post__title"><a href="<?php echo esc_url( get_permalink( $seps_featured ) ); ?>"><?php echo esc_html( $seps_ftitle ); ?></a></h2>
					<p class="featured-post__excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $seps_featured ) ) ); ?></p>
					<a class="btn btn--primary" href="<?php echo esc_url( get_permalink( $seps_featured ) ); ?>"><?php esc_html_e( 'Read Full Story', 'seps' ); ?><span class="screen-reader-text">: <?php echo esc_html( $seps_ftitle ); ?></span></a>
				</div>
			</article>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<ul class="post-grid" role="list">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li class="post-grid__item">
						<?php
						get_template_part(
							'template-parts/components/post-card',
							null,
							array(
								'heading_tag' => 1 === $seps_level ? 'h2' : 'h3',
								'style'       => 'boxed',
							)
						);
						?>
					</li>
				<?php endwhile; ?>
			</ul>

			<?php
			the_posts_pagination(
				array(
					'mid_size'           => 1,
					'prev_text'          => '<span aria-hidden="true">&lsaquo;</span><span class="screen-reader-text">' . esc_html__( 'Previous page', 'seps' ) . '</span>',
					'next_text'          => '<span aria-hidden="true">&rsaquo;</span><span class="screen-reader-text">' . esc_html__( 'Next page', 'seps' ) . '</span>',
					'before_page_number' => '<span class="screen-reader-text">' . esc_html__( 'Page', 'seps' ) . ' </span>',
				)
			);
			?>
		<?php elseif ( ! $seps_featured ) : ?>
			<p><?php esc_html_e( 'Nothing found.', 'seps' ); ?></p>
		<?php endif; ?>
	</div>
</section>
