<?php
/**
 * 404 template.
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

get_header();

$seps_links = array();
foreach ( array( 'admissions' => __( 'Admissions', 'seps' ), 'contact' => __( 'Contact Us', 'seps' ) ) as $seps_path => $seps_label ) {
	$seps_page = get_page_by_path( $seps_path );
	if ( $seps_page && 'publish' === $seps_page->post_status ) {
		$seps_links[ $seps_label ] = get_permalink( $seps_page );
	}
}
?>
<section class="not-found" aria-labelledby="seps-not-found">
	<div class="container not-found__inner">
		<p class="not-found__code" aria-hidden="true">404</p>
		<h1 id="seps-not-found" class="section-title not-found__title"><?php esc_html_e( 'Sorry, we couldn’t find that page', 'seps' ); ?></h1>
		<p class="not-found__text"><?php esc_html_e( 'The page may have moved or no longer exists. Try one of these instead.', 'seps' ); ?></p>
		<div class="not-found__buttons">
			<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to Home', 'seps' ); ?></a>
			<?php foreach ( $seps_links as $seps_label => $seps_url ) : ?>
				<a class="btn btn--soft" href="<?php echo esc_url( $seps_url ); ?>"><?php echo esc_html( $seps_label ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php
get_footer();
