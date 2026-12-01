<?php
/**
 * Section: Message from the Vice Principal (front page).
 *
 * The principal block on a light background, photo on the right.
 *
 * @package SEPS
 *
 * @var array $args See principal.php.
 */

defined( 'ABSPATH' ) || exit;

get_template_part( 'template-parts/sections/principal', null, array_merge( $args, array( 'variant' => 'light' ) ) );
