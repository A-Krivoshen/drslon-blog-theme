<?php
/**
 * Holiday window for the header snow. No database and no WordPress.
 */

require dirname( __DIR__ ) . '/inc/ny-header.php';

function drslon_ny_ts( string $local ): int {
	return ( new DateTimeImmutable( $local, new DateTimeZone( 'Europe/Moscow' ) ) )->getTimestamp();
}

function drslon_ny_assert( string $label, bool $actual, bool $expected ): void {
	if ( $actual !== $expected ) {
		fwrite( STDERR, $label . ': expected ' . ( $expected ? 'on' : 'off' ) . PHP_EOL );
		exit( 1 );
	}
}

drslon_ny_assert( '30 Dec 2026 is on', drslon_ny_is_active( drslon_ny_ts( '2026-12-30 18:00:00' ) ), true );
drslon_ny_assert( 'last second of 10 Jan is on', drslon_ny_is_active( drslon_ny_ts( '2027-01-10 23:59:59' ) ), true );
drslon_ny_assert( '11 Jan midnight is off', drslon_ny_is_active( drslon_ny_ts( '2027-01-11 00:00:00' ) ), false );
drslon_ny_assert( '11 Jan afternoon is off', drslon_ny_is_active( drslon_ny_ts( '2027-01-11 15:00:00' ) ), false );

if ( '2027-01-11T00:00:00+03:00' !== drslon_ny_until_iso() ) {
	fwrite( STDERR, "cutoff stamp drifted\n" );
	exit( 1 );
}

echo "ny-header: ok\n";
