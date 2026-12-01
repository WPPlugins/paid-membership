<?php
/** Exact token arithmetic and immutable terms for the managed-call wallet. */
declare(strict_types=1);

namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Managed_Call_Terms_V1 {

	public const MAX_MINOR = 9_999_999_999;
	public const MICROS_PER_MINOR = 10_000;
	private const MAX_MICROS = self::MAX_MINOR * self::MICROS_PER_MINOR;
	private const MAX_SAFE_INTEGER = 9_007_199_254_740_991;

	/** Use the same key order and ASCII identifier subset as the Node lease digest. */
	public static function freeze( array $input ): array {
		$terms = array();
		foreach ( array( 'session', 'site', 'payer', 'provider', 'rateMicrosPerMinute', 'graceMs', 'startedAt', 'media' ) as $key ) {
			$terms[ $key ] = $input[ $key ] ?? null;
		}
		if ( ! is_string( $terms['session'] ) || ! preg_match( '/\Apc_[A-Za-z0-9_-]{8,100}\z/', $terms['session'] ) ||
			! is_string( $terms['site'] ) || ! preg_match( '/\A[A-Za-z0-9_.:-]{1,128}\z/', $terms['site'] ) ||
			! self::integer( $terms['payer'], 1, self::MAX_SAFE_INTEGER ) || ! self::integer( $terms['provider'], 1, self::MAX_SAFE_INTEGER ) ||
			$terms['payer'] === $terms['provider'] || ! self::integer( $terms['rateMicrosPerMinute'], 1, self::MAX_MICROS ) ||
			! self::integer( $terms['graceMs'], 0, 300_000 ) || ! self::integer( $terms['startedAt'], 0, self::MAX_SAFE_INTEGER ) ||
			! in_array( $terms['media'], array( 'audio', 'video', 'text' ), true ) ) {
			throw new \DomainException( 'invalid_terms' );
		}
		return $terms;
	}

	public static function digest( array $terms ): string {
		return hash( 'sha256', self::json( self::freeze( $terms ) ) );
	}

	/** The controller supplies cumulative eligible time, including any initial grace. */
	public static function cost_micros( array $terms, int $eligible_ms ): int {
		$terms = self::freeze( $terms );
		if ( ! self::integer( $eligible_ms, 0, self::MAX_SAFE_INTEGER ) ) {
			throw new \DomainException( 'invalid_elapsed_time' );
		}
		$billable = max( 0, $eligible_ms - $terms['graceMs'] );
		$rate = $terms['rateMicrosPerMinute'];
		$minutes = intdiv( $billable, 60_000 );
		if ( $minutes > intdiv( self::MAX_MICROS, $rate ) ) {
			throw new \DomainException( 'amount_out_of_range' );
		}
		// The fractional product is bounded by (60,000 − 1) times MAX_MICROS.
		$micros = $minutes * $rate + intdiv( ( $billable % 60_000 ) * $rate + 59_999, 60_000 );
		if ( $micros > self::MAX_MICROS ) {
			throw new \DomainException( 'amount_out_of_range' );
		}
		return $micros;
	}

	public static function hold_minor( int $micros ): int {
		return intdiv( $micros + self::MICROS_PER_MINOR - 1, self::MICROS_PER_MINOR );
	}

	public static function charge_minor( int $micros ): int {
		return intdiv( $micros + intdiv( self::MICROS_PER_MINOR, 2 ), self::MICROS_PER_MINOR );
	}

	public static function minor( string $decimal ): int {
		if ( ! preg_match( '/\A([0-9]{1,8})(?:\.([0-9]{1,2}))?\z/', $decimal, $parts ) ) {
			throw new \DomainException( 'invalid_native_balance' );
		}
		return (int) $parts[1] * 100 + (int) str_pad( $parts[2] ?? '', 2, '0' );
	}

	public static function decimal( int $minor ): string {
		$absolute = abs( $minor );
		return ( $minor < 0 ? '-' : '' ) . intdiv( $absolute, 100 ) . '.' . str_pad( (string) ( $absolute % 100 ), 2, '0', STR_PAD_LEFT );
	}

	public static function json( array $value ): string {
		return json_encode( $value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	private static function integer( mixed $value, int $min, int $max ): bool {
		return is_int( $value ) && $value >= $min && $value <= $max;
	}
}
