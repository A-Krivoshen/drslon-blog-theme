<?php
/**
 * New Year chrome for the site header.
 *
 * Light CSS only: a snow cap, a few flakes behind the menu, and a thin
 * ice line on the bottom edge. Nothing is printed from 11 Jan 2027 00:00
 * Europe/Moscow. A cached page removes the nodes itself at that instant.
 */

/**
 * Last moment the decoration is still on, Moscow time, ISO-8601.
 */
function drslon_ny_until_iso(): string {
	return '2027-01-11T00:00:00+03:00';
}

/**
 * True while the holiday layer should be served.
 *
 * @param int|null $now Unix time. Null uses the clock.
 */
function drslon_ny_is_active( ?int $now = null ): bool {
	$tz  = new DateTimeZone( 'Europe/Moscow' );
	$end = new DateTimeImmutable( '2027-01-11 00:00:00', $tz );
	$at  = ( new DateTimeImmutable( '@' . ( $now ?? time() ) ) )->setTimezone( $tz );

	return $at < $end;
}

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/**
 * Header decoration. Empty outside the holiday window.
 */
function drslon_ny_markup(): string {
	if ( ! drslon_ny_is_active() ) {
		return '';
	}

	$flakes = str_repeat( '<span></span>', 12 );
	$until  = drslon_ny_until_iso();

	return '<div class="krv-ny" aria-hidden="true"><div class="krv-ny__cap"></div><div class="krv-ny__flakes">' . $flakes . '</div></div>'
		. '<div class="krv-ny-ice" aria-hidden="true"></div>'
		. '<script>(function(){var u=Date.parse(' . wp_json_encode( $until ) . ');if(!u||Date.now()<u)return;document.querySelectorAll(".krv-ny,.krv-ny-ice").forEach(function(n){n.remove();});})();</script>';
}

/**
 * @param mixed $content Rendered block HTML.
 * @param mixed $block   Parsed block.
 * @return mixed
 */
function drslon_ny_header_markup( $content, $block ) {
	if ( ! is_string( $content ) || ! is_array( $block ) || ! drslon_ny_is_active() ) {
		return $content;
	}

	if ( is_admin() || is_feed() || ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) ) {
		return $content;
	}

	if ( 'core/template-part' !== ( $block['blockName'] ?? '' ) ) {
		return $content;
	}

	$slug = $block['attrs']['slug'] ?? '';
	if ( 'header' !== $slug || false !== strpos( $content, 'krv-ny' ) ) {
		return $content;
	}

	$markup = drslon_ny_markup();
	if ( '' === $markup ) {
		return $content;
	}

	$updated = preg_replace(
		'/(<div\b[^>]*\bdrslon-site-header\b[^>]*>)/',
		'$1' . $markup,
		$content,
		1,
		$count
	);

	if ( 1 !== $count || ! is_string( $updated ) ) {
		return $content;
	}

	return $updated;
}

add_filter( 'render_block', 'drslon_ny_header_markup', 20, 2 );

/**
 * Seasonal stylesheet. Kept out of the shell bundle so it leaves with the window.
 */
function drslon_ny_assets(): void {
	if ( ! drslon_ny_is_active() ) {
		return;
	}

	$rel  = '/assets/css/components/12-ny-header.css';
	$path = get_template_directory() . $rel;
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_style(
		'drslon-ny-header',
		get_template_directory_uri() . $rel,
		array(),
		(string) filemtime( $path )
	);
}

add_action( 'wp_enqueue_scripts', 'drslon_ny_assets' );
