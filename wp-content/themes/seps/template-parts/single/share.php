<?php
/**
 * News article: share links (Facebook, X, WhatsApp) and a copy-link button
 * (assets/src/js/modules/share.js; hidden without JavaScript).
 *
 * @package SEPS
 */

defined( 'ABSPATH' ) || exit;

$seps_url   = (string) get_permalink();
$seps_title = wp_strip_all_tags( get_the_title() );
$seps_links = array(
	'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $seps_url ),
	'X'        => 'https://twitter.com/intent/tweet?url=' . rawurlencode( $seps_url ) . '&text=' . rawurlencode( $seps_title ),
	'WhatsApp' => 'https://wa.me/?text=' . rawurlencode( $seps_title . ' ' . $seps_url ),
);
?>
<div class="share">
	<p class="share__label" id="seps-share-label"><?php esc_html_e( 'Share:', 'seps' ); ?></p>
	<ul class="share__list" role="list" aria-labelledby="seps-share-label">
		<?php foreach ( $seps_links as $seps_name => $seps_href ) : ?>
			<li>
				<a class="share__button" href="<?php echo esc_url( $seps_href ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html( $seps_name ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'seps' ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
		<li>
			<button type="button" class="share__button" data-copy-link="<?php echo esc_url( $seps_url ); ?>" data-copied-label="<?php esc_attr_e( 'Link copied', 'seps' ); ?>" hidden><?php esc_html_e( 'Copy link', 'seps' ); ?></button>
		</li>
	</ul>
</div>
