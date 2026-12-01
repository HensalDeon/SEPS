<?php
/**
 * Section: Photo albums by school year (Photo Gallery page).
 *
 * Year tabs and "Load More Albums" are plain links (?year=2026-27,
 * &albums-page=2), so they work without JavaScript and can be shared.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $heading  Optional heading.
 *     @type int    $per_page Albums per page.
 * }
 */

defined( 'ABSPATH' ) || exit;

if ( ! post_type_exists( 'seps_album' ) ) {
	return;
}

$seps_years    = seps_school_years();
$seps_slugs    = wp_list_pluck( $seps_years, 'slug' );
$seps_year     = isset( $_GET['school-year'] ) ? sanitize_title( wp_unslash( $_GET['school-year'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
$seps_year     = in_array( $seps_year, $seps_slugs, true ) ? $seps_year : (string) ( $seps_slugs[0] ?? '' );
$seps_page     = max( 1, absint( $_GET['albums-page'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
$seps_per_page = max( 1, absint( $args['per_page'] ?? 8 ) );
$seps_heading  = trim( (string) ( $args['heading'] ?? '' ) );
$seps_base     = (string) get_permalink();

$seps_query_args = array( 'posts_per_page' => $seps_per_page * $seps_page );
if ( '' !== $seps_year ) {
	$seps_query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Year filter.
		array(
			'taxonomy' => 'seps_school_year',
			'field'    => 'slug',
			'terms'    => $seps_year,
		),
	);
}
$seps_albums = new WP_Query( seps_album_query_args( $seps_query_args ) );

if ( ! $seps_albums->have_posts() ) {
	return;
}

$seps_id = wp_unique_id( 'seps-albums-' );
?>
<section class="albums" id="albums"<?php echo $seps_heading ? ' aria-labelledby="' . esc_attr( $seps_id ) . '"' : ' aria-label="' . esc_attr__( 'Photo albums', 'seps' ) . '"'; ?>>
	<div class="container albums__inner">
		<?php if ( $seps_heading ) : ?>
			<h2 id="<?php echo esc_attr( $seps_id ); ?>" class="section-title"><?php echo esc_html( $seps_heading ); ?></h2>
		<?php endif; ?>

		<?php if ( count( $seps_years ) > 1 ) : ?>
			<nav aria-label="<?php esc_attr_e( 'School years', 'seps' ); ?>">
				<ul class="filter-tabs" role="list">
					<?php foreach ( $seps_years as $seps_term ) : ?>
						<li>
							<a
								class="filter-tabs__tab"
								href="<?php echo esc_url( add_query_arg( 'school-year', $seps_term->slug, $seps_base ) . '#albums' ); ?>"
								<?php echo $seps_term->slug === $seps_year ? 'aria-current="page"' : ''; ?>
							><?php echo esc_html( $seps_term->name ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<ul class="albums__grid" role="list">
			<?php
			while ( $seps_albums->have_posts() ) :
				$seps_albums->the_post();
				?>
				<li><?php get_template_part( 'template-parts/components/album-card', null, array( 'heading_tag' => $seps_heading ? 'h3' : 'h2' ) ); ?></li>
			<?php endwhile; ?>
		</ul>

		<?php if ( $seps_albums->found_posts > $seps_per_page * $seps_page ) : ?>
			<a
				class="btn btn--primary albums__more"
				href="<?php echo esc_url( add_query_arg( array_filter( array( 'school-year' => $seps_year, 'albums-page' => $seps_page + 1 ) ), $seps_base ) . '#albums' ); ?>"
			><?php esc_html_e( 'Load More Albums', 'seps' ); ?></a>
		<?php endif; ?>
	</div>
</section>
<?php
wp_reset_postdata();
