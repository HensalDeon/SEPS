<?php
/**
 * News article: hero (category, date, reading time), the story with a
 * sidebar, share links and related news.
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$seps_post_id = get_the_ID();
	$seps_page_id = seps_news_page_id();
	$seps_cat     = seps_primary_category( $seps_post_id );
	$seps_minutes = seps_reading_time( $seps_post_id );

	$seps_meta = '';
	if ( $seps_cat && seps_news_has_archives() ) {
		$seps_meta .= sprintf( '<a class="chip chip--accent" href="%1$s">%2$s</a>', esc_url( get_category_link( $seps_cat ) ), esc_html( $seps_cat->name ) );
	} elseif ( $seps_cat ) {
		$seps_meta .= sprintf( '<span class="chip chip--accent">%s</span>', esc_html( $seps_cat->name ) );
	}
	$seps_meta .= sprintf(
		'<span><time datetime="%1$s">%2$s</time> <span aria-hidden="true">&nbsp;·&nbsp;</span> %3$s</span>',
		esc_attr( get_the_date( 'c' ) ),
		esc_html( get_the_date( 'j F Y' ) ),
		/* translators: %d: Minutes. */
		esc_html( sprintf( _n( '%d min read', '%d min read', $seps_minutes, 'seps' ), $seps_minutes ) )
	);

	get_template_part(
		'template-parts/sections/hero',
		null,
		array(
			'variant'     => 'page',
			'title'       => get_the_title(),
			'text'        => has_excerpt() ? get_the_excerpt() : '',
			'image'       => get_post_thumbnail_id(),
			'image_focus' => 'center',
			// Home / News & Events (/ All News when the news list is a sub-page).
			'breadcrumb'  => $seps_page_id ? seps_breadcrumb( $seps_page_id, $seps_page_id ) : array(),
			'meta_html'   => $seps_meta,
		)
	);
	?>

	<div class="article">
		<div class="container article__inner">
			<article <?php post_class( 'article__main' ); ?> aria-label="<?php echo esc_attr( get_the_title() ); ?>">
				<div class="entry__content article__content">
					<?php the_content(); ?>
				</div>

				<?php get_template_part( 'template-parts/single/share' ); ?>
			</article>

			<?php get_template_part( 'template-parts/single/sidebar', null, array( 'exclude' => $seps_post_id ) ); ?>
		</div>
	</div>

	<?php get_template_part( 'template-parts/single/related', null, array( 'post_id' => $seps_post_id ) ); ?>
	<?php
endwhile;

get_footer();
