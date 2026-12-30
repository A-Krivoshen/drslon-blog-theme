<?php
/**
 * A few snowflakes over the page, through 10 Jan 2027.
 *
 * The header and the menu are not modified. The layer sits under the
 * fixed header, the cookie bar and dialogs, and it does not take clicks.
 * Nothing is printed from 11 Jan 2027 00:00 Europe/Moscow. A cached page
 * removes the nodes itself at that instant.
 */

/**
 * Last moment the snow is still on, Moscow time, ISO-8601.
 */
function drslon_ny_until_iso(): string {
	return '2027-01-11T00:00:00+03:00';
}

/**
 * True while the snow should be served.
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
 * Page snow. Empty outside the holiday window.
 */
function drslon_ny_snow_markup(): string {
	if ( ! drslon_ny_is_active() ) {
		return '';
	}

	$until = drslon_ny_until_iso();

	return '<div class="krv-snow" aria-hidden="true">' . str_repeat( '<span></span>', 8 ) . '</div>'
		. '<script>(function(){var u=Date.parse(' . wp_json_encode( $until ) . ');if(!u||Date.now()<u)return;var n=document.querySelector(".krv-snow");if(n)n.remove();})();</script>';
}

/**
 * Print the layer at the end of the body. Not inside the header.
 */
function drslon_ny_snow_footer(): void {
	if ( is_admin() || is_feed() || ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) ) {
		return;
	}

	$markup = drslon_ny_snow_markup();
	if ( '' === $markup ) {
		return;
	}

	echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup, no user input.
}

add_action( 'wp_footer', 'drslon_ny_snow_footer', 5 );

/**
 * Seasonal stylesheet. Kept out of the shell bundle.
 */
function drslon_ny_snow_assets(): void {
	if ( is_admin() || ! drslon_ny_is_active() ) {
		return;
	}

	$rel  = '/assets/css/components/12-ny-snow.css';
	$path = get_template_directory() . $rel;
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_style(
		'drslon-ny-snow',
		get_template_directory_uri() . $rel,
		array(),
		(string) filemtime( $path )
	);
}

add_action( 'wp_enqueue_scripts', 'drslon_ny_snow_assets' );
