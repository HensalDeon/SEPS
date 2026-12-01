<?php
/**
 * Component: download tile (document icon, title, download arrow). Opens the
 * document in a new tab.
 *
 * @package SEPS
 *
 * @var array $args {
 *     @type string $title Title.
 *     @type string $url   Document URL.
 * }
 */

defined( 'ABSPATH' ) || exit;

$seps_title = trim( (string) ( $args['title'] ?? '' ) );
$seps_url   = trim( (string) ( $args['url'] ?? '' ) );

if ( '' === $seps_title || '' === $seps_url ) {
	return;
}
?>
<a class="doc-tile" href="<?php echo esc_url( $seps_url ); ?>" target="_blank" rel="noopener noreferrer">
	<?php echo seps_icon( 'document', 24, 'doc-tile__icon' ); ?>
	<span class="doc-tile__title">
		<?php echo esc_html( $seps_title ); ?>
		<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'seps' ); ?></span>
	</span>
	<?php echo seps_icon( 'download', 20, 'doc-tile__icon' ); ?>
</a>
