<?php
/** Native wallet storage for managed consultations. This class exposes no HTTP routes. */
declare(strict_types=1);

namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/class-managed-call-terms-v1.php';

final class Managed_Call_Wallet_V1 {

	private const MAX_LEASE_MS = 60_000;

	public static function site_key(): string {
		return 'wp:' . hash( 'sha256', untrailingslashit( home_url() ) );
	}

	/** Explicit installation by a site administrator. Never run DDL on a payment request. */
	public static function install(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			throw new \DomainException( 'wallet_install_forbidden' );
		}
		global $wpdb;
		$tables = self::tables();
		self::guard_idle();
		self::write( $wpdb->prepare(
			'CREATE TABLE IF NOT EXISTS %i (
				session_id VARBINARY(103) NOT NULL,
				terms_digest CHAR(64) NOT NULL,
				payer_id BIGINT UNSIGNED NOT NULL,
				provider_id BIGINT UNSIGNED NOT NULL,
				provider_bps SMALLINT UNSIGNED NOT NULL,
				currency VARCHAR(20) NOT NULL,
				revision BIGINT UNSIGNED NOT NULL,
				held_minor BIGINT UNSIGNED NOT NULL,
				settled_minor BIGINT UNSIGNED NOT NULL,
				valid_until BIGINT UNSIGNED NOT NULL,
				eligible_limit_ms BIGINT UNSIGNED NOT NULL,
				closed TINYINT UNSIGNED NOT NULL,
				PRIMARY KEY (session_id)
			) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4',
			$tables['holds']
		) );
		self::write( $wpdb->prepare(
			'CREATE TABLE IF NOT EXISTS %i (
				session_id VARBINARY(103) NOT NULL,
				operation_id VARBINARY(96) NOT NULL,
				request_hash CHAR(64) NOT NULL,
				result LONGTEXT NOT NULL,
				PRIMARY KEY (session_id, operation_id)
			) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4',
			$tables['receipts']
		) );
		self::require_innodb( $tables );
	}

	/** Funds the cumulative eligible time projected through valid_until. */
	public static function reserve( array $terms, int $provider_bps, string $operation_id, int $revision, int $eligible_ms, int $valid_until, ?string $expected_currency = null ): array {
		return self::apply( 'reserve', $terms, $provider_bps, $operation_id, $revision, $eligible_ms, $valid_until, $expected_currency );
	}

	/** Finalizes the charge, credits the provider and returns unused funds in one commit. */
	public static function settle( array $terms, int $provider_bps, string $operation_id, int $revision, int $eligible_ms ): array {
		return self::apply( 'settle', $terms, $provider_bps, $operation_id, $revision, $eligible_ms, 0 );
	}

	/** Closes a funded session that ended without any billable time. */
	public static function release( array $terms, int $provider_bps, string $operation_id, int $revision, int $eligible_ms ): array {
		return self::apply( 'release', $terms, $provider_bps, $operation_id, $revision, $eligible_ms, 0 );
	}

	/** Inspect a known operation after a timeout. The caller authenticates the parties and service. */
	public static function receipt( array $terms, int $provider_bps, string $operation_id ): ?array {
		$terms = self::scope( $terms, $provider_bps, $operation_id );
		return self::transaction( $terms['session'], array(), static function ( array $tables, array &$dirty ) use ( $terms, $provider_bps, $operation_id ) {
			$hold = self::hold( $tables, $terms, $provider_bps );
			$row = $hold ? self::operation( $tables, $terms['session'], $operation_id ) : null;
			return $row ? self::decode_result( $row ) : null;
		} );
	}

	/** Committed funding projection for the service verifier. Media capability is assessed elsewhere. */
	public static function funding( array $terms, int $provider_bps ): ?array {
		$terms = self::scope( $terms, $provider_bps );
		return self::transaction( $terms['session'], array(), static function ( array $tables, array &$dirty ) use ( $terms, $provider_bps ) {
			$hold = self::hold( $tables, $terms, $provider_bps );
			if ( ! $hold || (int) $hold['closed'] || (int) $hold['valid_until'] <= self::now_ms() ) {
				return null;
			}
			return array(
				'session' => $terms['session'], 'site' => $terms['site'], 'payer' => $terms['payer'], 'provider' => $terms['provider'],
				'termsDigest' => $hold['terms_digest'], 'revision' => (int) $hold['revision'],
				'reservedMicros' => (int) $hold['held_minor'] * Managed_Call_Terms_V1::MICROS_PER_MINOR,
				'settledMicros' => 0, 'validUntil' => (int) $hold['valid_until'],
			);
		} );
	}

	private static function apply( string $verb, array $terms, int $bps, string $id, int $revision, int $elapsed, int $until, ?string $expected_currency = null ): array {
		$terms = self::scope( $terms, $bps, $id );
		if ( $revision < 0 || $revision >= 9_007_199_254_740_991 ) {
			throw new \DomainException( 'invalid_revision' );
		}
		$cost = Managed_Call_Terms_V1::cost_micros( $terms, $elapsed );
		$input = array( $verb, $terms, $bps, $id, $revision, $elapsed, $until );
		if ( null !== $expected_currency ) {
			$input[] = $expected_currency;
		}
		$request_hash = hash( 'sha256', Managed_Call_Terms_V1::json( $input ) );
		$users = 'settle' === $verb ? array( $terms['payer'], $terms['provider'] ) : array( $terms['payer'] );

		return self::transaction( $terms['session'], $users, static function ( array $tables, array &$dirty ) use ( $verb, $terms, $bps, $id, $revision, $elapsed, $until, $cost, $request_hash, $expected_currency ) {
			$hold = self::hold( $tables, $terms, $bps );
			$prior = self::operation( $tables, $terms['session'], $id );
			if ( $prior ) {
				if ( ! $hold || ! hash_equals( $prior['request_hash'], $request_hash ) ) {
					throw new \DomainException( 'operation_conflict' );
				}
				return self::decode_result( $prior ) + array( 'replayed' => true );
			}
			if ( (int) ( $hold['revision'] ?? 0 ) !== $revision ) {
				throw new \DomainException( 'revision_conflict' );
			}
			if ( ( $hold && (int) $hold['closed'] ) || ( ! $hold && 'reserve' !== $verb ) ) {
				throw new \DomainException( 'reservation_not_open' );
			}
			$now = self::now_ms();
			$held = (int) ( $hold['held_minor'] ?? 0 );
			$charge = 0;
			$provider_paid = 0;
			$provider_ledger_id = null;
			$currency = $hold['currency'] ?? '';

			if ( 'reserve' === $verb ) {
				if ( $terms['startedAt'] > $now || $until <= $now || $until - $now > self::MAX_LEASE_MS || $elapsed > $until - $terms['startedAt'] ) {
					throw new \DomainException( 'invalid_funding_window' );
				}
				if ( is_multisite() && ( ! is_user_member_of_blog( $terms['payer'] ) || ! is_user_member_of_blog( $terms['provider'] ) ) ) {
					throw new \DomainException( 'wallet_participant_unavailable' );
				}
				self::require_user( $terms['provider'] );
				$current_currency = self::configured_currency();
				if ( ( $hold && $current_currency !== $currency ) || ( null !== $expected_currency && $current_currency !== $expected_currency ) ) {
					throw new \DomainException( 'wallet_currency_changed' );
				}
				$currency = $current_currency;
				$held_after = max( $held, Managed_Call_Terms_V1::hold_minor( $cost ) );
				$payer_delta = $held - $held_after;
				$valid_until = max( (int) ( $hold['valid_until'] ?? 0 ), $until );
				$eligible_limit = max( (int) ( $hold['eligible_limit_ms'] ?? 0 ), $elapsed );
			} else {
				$latest_eligible = max( 0, min( $now, (int) $hold['valid_until'] ) - $terms['startedAt'] );
				if ( $elapsed > min( $latest_eligible, (int) $hold['eligible_limit_ms'] ) || $cost > $held * Managed_Call_Terms_V1::MICROS_PER_MINOR ) {
					throw new \DomainException( 'charge_exceeds_funding' );
				}
				if ( 'release' === $verb && $cost !== 0 ) {
					throw new \DomainException( 'billable_time_requires_settlement' );
				}
				$charge = Managed_Call_Terms_V1::charge_minor( $cost );
				$provider_paid = intdiv( $charge * $bps + 5_000, 10_000 );
				$payer_delta = $held - $charge;
				$held_after = $valid_until = $eligible_limit = 0;
			}

			// Read even a zero delta under the native lock to validate the payer and return its actual balance.
			$payer = self::wallet( $terms['payer'], $tables['balance_key'] );
			$payer_after = $payer['minor'] + $payer_delta;
			$payer_ledger_id = self::move( $tables, $terms['payer'], $payer, $payer_delta, $currency, $verb, $terms['session'], $id, $terms['payer'], $dirty );
			if ( $provider_paid > 0 ) {
				$provider = self::wallet( $terms['provider'], $tables['balance_key'] );
				$provider_ledger_id = self::move( $tables, $terms['provider'], $provider, $provider_paid, $currency, 'provider_credit', $terms['session'], $id, $terms['payer'], $dirty );
			}
			$result = array(
				'version' => 1, 'site' => $terms['site'], 'session' => $terms['session'], 'operation' => $verb, 'operation_id' => $id,
				'terms_digest' => Managed_Call_Terms_V1::digest( $terms ), 'currency' => $currency, 'scale' => 2,
				'payer' => $terms['payer'], 'provider' => $terms['provider'], 'provider_bps' => $bps,
				'revision' => $revision + 1, 'eligible_ms' => $elapsed, 'closed' => 'reserve' !== $verb,
				'held_minor' => $held_after, 'valid_until' => $valid_until, 'charge_minor' => $charge,
				'provider_minor' => $provider_paid, 'platform_minor' => $charge - $provider_paid,
				'payer_delta_minor' => $payer_delta, 'payer_balance_minor' => $payer_after,
				'payer_ledger_id' => $payer_ledger_id, 'provider_ledger_id' => $provider_ledger_id, 'recorded_at' => $now,
			);
			self::save( $tables, $hold, $result, $eligible_limit, $request_hash );
			return $result + array( 'replayed' => false );
		} );
	}

	private static function scope( array $terms, int $bps, ?string $id = null ): array {
		$terms = Managed_Call_Terms_V1::freeze( $terms );
		if ( $terms['site'] !== self::site_key() || $bps < 0 || $bps > 10_000 ||
			( null !== $id && ! preg_match( '/\A[A-Za-z0-9_-]{16,96}\z/', $id ) ) ) {
			throw new \DomainException( 'invalid_wallet_scope' );
		}
		return $terms;
	}

	private static function hold( array $tables, array $terms, int $bps ): ?array {
		global $wpdb;
		$row = self::row( $wpdb->prepare( 'SELECT * FROM %i WHERE session_id=%s FOR UPDATE', $tables['holds'], $terms['session'] ) );
		if ( $row && ( ! hash_equals( $row['terms_digest'], Managed_Call_Terms_V1::digest( $terms ) ) ||
			(int) $row['payer_id'] !== $terms['payer'] || (int) $row['provider_id'] !== $terms['provider'] || (int) $row['provider_bps'] !== $bps ) ) {
			throw new \DomainException( 'terms_conflict' );
		}
		return $row;
	}

	private static function operation( array $tables, string $session, string $id ): ?array {
		global $wpdb;
		return self::row( $wpdb->prepare( 'SELECT request_hash,result FROM %i WHERE session_id=%s AND operation_id=%s', $tables['receipts'], $session, $id ) );
	}

	private static function decode_result( array $row ): array {
		return json_decode( $row['result'], true, 8, JSON_THROW_ON_ERROR );
	}

	private static function save( array $tables, ?array $hold, array $result, int $eligible_limit, string $request_hash ): void {
		global $wpdb;
		$values = array(
			'session_id' => $result['session'], 'terms_digest' => $result['terms_digest'], 'payer_id' => $result['payer'],
			'provider_id' => $result['provider'], 'provider_bps' => $result['provider_bps'], 'currency' => $result['currency'],
			'revision' => $result['revision'], 'held_minor' => $result['held_minor'], 'settled_minor' => $result['charge_minor'],
			'valid_until' => $result['valid_until'], 'eligible_limit_ms' => $eligible_limit, 'closed' => (int) $result['closed'],
		);
		$formats = array( '%s', '%s', '%d', '%d', '%d', '%s', '%d', '%d', '%d', '%d', '%d', '%d' );
		$saved = $hold ? $wpdb->update( $tables['holds'], $values, array( 'session_id' => $result['session'], 'revision' => (int) $hold['revision'] ), $formats, array( '%s', '%d' ) ) : $wpdb->insert( $tables['holds'], $values, $formats );
		if ( 1 !== $saved || 1 !== $wpdb->insert( $tables['receipts'], array(
			'session_id' => $result['session'], 'operation_id' => $result['operation_id'],
			'request_hash' => $request_hash, 'result' => Managed_Call_Terms_V1::json( $result ),
		), array( '%s', '%s', '%s', '%s' ) ) ) {
			throw new \RuntimeException( 'wallet_receipt_write_failed' );
		}
	}

	private static function configured_currency(): string {
		global $wpdb;
		$row = self::row( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name=%s FOR UPDATE', $wpdb->options, 'VWpaidMembershipOptions' ) );
		$options = array();
		if ( $row ) {
			$options = is_serialized( $row['option_value'] ) ? @unserialize( $row['option_value'], array( 'allowed_classes' => false, 'max_depth' => 32 ) ) : false;
		}
		if ( ! is_array( $options ) || 'MicroPayments' !== ( ( $options['wallet'] ?? '' ) ?: 'MicroPayments' ) ) {
			throw new \DomainException( 'native_wallet_required' );
		}
		$currency = $options['currency'] ?? 'tk$';
		if ( ! is_string( $currency ) || '' === $currency || strlen( $currency ) > 20 || preg_match( '/[\x00-\x1f\x7f]/', $currency ) ) {
			throw new \DomainException( 'invalid_native_currency' );
		}
		return $currency;
	}

	private static function require_user( int $uid ): void {
		global $wpdb;
		if ( ! self::row( $wpdb->prepare( 'SELECT ID FROM %i WHERE ID=%d', $wpdb->users, $uid ) ) ) {
			throw new \DomainException( 'wallet_participant_unavailable' );
		}
	}

	private static function wallet( int $uid, string $key ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT umeta_id,meta_value FROM %i WHERE user_id=%d AND meta_key=%s LIMIT 2 FOR UPDATE', $wpdb->usermeta, $uid, $key ), ARRAY_A );
		if ( $wpdb->last_error || ! is_array( $rows ) ) {
			throw new \RuntimeException( 'wallet_balance_read_failed' );
		}
		if ( count( $rows ) > 1 ) {
			throw new \DomainException( 'duplicate_native_balance' );
		}
		return $rows ? $rows[0] + array( 'minor' => Managed_Call_Terms_V1::minor( $rows[0]['meta_value'] ) ) : array( 'minor' => 0 );
	}

	private static function move( array $tables, int $uid, array $wallet, int $delta, string $currency, string $verb, string $session, string $id, int $payer, array &$dirty, string $type = 'managed_call', string $reference = 'managed-call-v1' ): ?int {
		if ( 0 === $delta ) {
			return null;
		}
		global $wpdb;
		$after = $wallet['minor'] + $delta;
		if ( $after < 0 || $after > Managed_Call_Terms_V1::MAX_MINOR ) {
			throw new \DomainException( $after < 0 ? 'insufficient_funds' : 'wallet_balance_ceiling' );
		}
		$dirty[ $uid ] = true;
		$balance = Managed_Call_Terms_V1::decimal( $after );
		if ( isset( $wallet['umeta_id'] ) ) {
			$changed = self::write( $wpdb->prepare(
				'UPDATE %i SET meta_value=%s WHERE umeta_id=%d AND user_id=%d AND meta_key=%s AND BINARY meta_value=BINARY %s',
				$wpdb->usermeta, $balance, $wallet['umeta_id'], $uid, $tables['balance_key'], $wallet['meta_value']
			) );
		} else {
			$changed = $wpdb->insert( $wpdb->usermeta, array( 'user_id' => $uid, 'meta_key' => $tables['balance_key'], 'meta_value' => $balance ), array( '%d', '%s', '%s' ) );
		}
		if ( 1 !== $changed || 1 !== $wpdb->insert( $tables['ledger'], array(
			'blog_id' => get_current_blog_id(), 'user_id' => $uid, 'type' => $type . '_' . $verb,
			'amount' => Managed_Call_Terms_V1::decimal( $delta ), 'balance' => $balance, 'currency' => $currency,
			'details' => $reference . ':' . $session . ':' . $id, 'post_id' => 0, 'initiator_id' => $payer,
		), array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d' ) ) || $wpdb->insert_id < 1 ) {
			throw new \RuntimeException( 'wallet_ledger_write_failed' );
		}
		return (int) $wpdb->insert_id;
	}

	/** @internal Share the native wallet lock and commit with an authenticated event seat write. */
	public static function event_ticket_transaction_v1( string $reference, int $member, int $amount, string $currency, bool $refund, callable $seat_write ): mixed {
		if ( ! preg_match( '/\A[a-f0-9]{64}\z/', $reference ) || $member < 1 || $amount < 1 ||
			$amount > Managed_Call_Terms_V1::MAX_MINOR || '' === $currency || strlen( $currency ) > 20 ||
			( ! $refund && get_current_user_id() !== $member ) ) {
			throw new \DomainException( 'invalid_ticket_terms' );
		}
		$tables = self::ticket_tables();
		return self::transaction( $reference, array( $member ), static function ( array $tables, array &$dirty ) use ( $reference, $member, $amount, $currency, $refund, $seat_write ) {
			global $wpdb;
			$change = $seat_write();
			if ( true !== $change ) {
				return $change;
			}
			if ( $currency !== self::configured_currency() ) {
				throw new \DomainException( 'wallet_currency_changed' );
			}
			$row = self::row( $wpdb->prepare( 'SELECT user_id,amount_minor,currency,debit,credit FROM %i WHERE reference=%s FOR UPDATE', $tables['receipts'], $reference ) );
			if ( $refund ? ( ! $row || $member !== (int) $row['user_id'] || $amount !== (int) $row['amount_minor'] ||
				$currency !== $row['currency'] || ! (int) $row['debit'] || (int) $row['credit'] ) : (bool) $row ) {
				throw new \DomainException( 'ticket_receipt_conflict' );
			}
			if ( $refund && ! self::row( $wpdb->prepare( 'SELECT transaction_id FROM %i WHERE transaction_id=%d AND blog_id=%d AND user_id=%d AND type=%s AND amount=%s AND currency=%s AND details=%s FOR UPDATE',
				$tables['ledger'], $row['debit'], get_current_blog_id(), $member, 'event_ticket_purchase', Managed_Call_Terms_V1::decimal( -$amount ),
				$currency, 'event-ticket-v1:' . $reference . ':purchase' ) ) ) {
				throw new \DomainException( 'ticket_debit_unverified' );
			}
			$verb = $refund ? 'refund' : 'purchase';
			$ledger = self::move( $tables, $member, self::wallet( $member, $tables['balance_key'] ), $refund ? $amount : -$amount,
				$currency, $verb, $reference, $verb, $member, $dirty, 'event_ticket', 'event-ticket-v1' );
			$write = $refund
				? $wpdb->update( $tables['receipts'], array( 'credit' => $ledger ), array( 'reference' => $reference, 'credit' => 0 ), array( '%d' ), array( '%s', '%d' ) )
				: $wpdb->insert( $tables['receipts'], array( 'reference' => $reference, 'user_id' => $member, 'amount_minor' => $amount,
					'currency' => $currency, 'debit' => $ledger, 'credit' => 0 ), array( '%s', '%d', '%d', '%s', '%d', '%d' ) );
			if ( 1 !== $write ) {
				throw new \RuntimeException( 'ticket_receipt_write_failed' );
			}
			return true;
		}, $tables, 'event-ticket' );
	}

	/** @internal Commit a booking earnings entry and its caller's receipt together. */
	public static function event_ticket_earnings_v1( string $reference, int $provider, int $amount, string $currency, bool $reverse, callable $receipt ): mixed {
		if ( ! preg_match( '/\A[a-f0-9]{64}\z/', $reference ) || $provider < 1 ||
			$amount < 1 || $amount > Managed_Call_Terms_V1::MAX_MINOR || '' === $currency || strlen( $currency ) > 20 ) {
			throw new \DomainException( 'invalid_ticket_earnings' );
		}
		$tables = self::ticket_tables();
		return self::transaction( $reference, array( $provider ), static function ( array $tables, array &$dirty ) use ( $reference, $provider, $amount, $currency, $reverse, $receipt ) {
			global $wpdb;
			$result = $receipt();
			if ( true !== $result ) {
				return $result;
			}
			if ( $currency !== self::configured_currency() ) {
				throw new \DomainException( 'wallet_currency_changed' );
			}
			$verb = $reverse ? 'reversal' : 'earning';
			self::move( $tables, $provider, self::wallet( $provider, $tables['balance_key'] ), $reverse ? -$amount : $amount,
				$currency, $verb, $reference, $verb, $provider, $dirty, 'event_ticket', 'event-ticket-v1' );
			return true;
		}, $tables, 'event-ticket-earnings' );
	}

	private static function ticket_tables(): array {
		global $wpdb;
		$tables = self::tables();
		unset( $tables['holds'] );
		$tables['receipts'] = $wpdb->prefix . 'vwpm_ticket_receipts_v1';
		return $tables;
	}

	public static function event_ticket_install_v1(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $wpdb;
		$tables = self::ticket_tables();
		self::guard_idle();
		self::write( $wpdb->prepare( 'CREATE TABLE IF NOT EXISTS %i (
			reference CHAR(64) NOT NULL, user_id BIGINT UNSIGNED NOT NULL, amount_minor BIGINT UNSIGNED NOT NULL,
			currency VARCHAR(20) NOT NULL, debit BIGINT UNSIGNED NOT NULL, credit BIGINT UNSIGNED NOT NULL,
			PRIMARY KEY (reference), KEY user_debit (user_id,debit)
		) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4', $tables['receipts'] ) );
		self::require_innodb( $tables );
		update_option( 'vwpm_ticket_receipts_v1', 1, false );
	}

	public static function event_ticket_currency_v1(): string {
		$options = \VWpaidMembership::getOptions();
		$currency = $options['currency'] ?? 'tk$';
		return 'MicroPayments' === ( ( $options['wallet'] ?? '' ) ?: 'MicroPayments' ) && is_string( $currency ) &&
			'' !== $currency && strlen( $currency ) <= 20 && ! preg_match( '/[\x00-\x1f\x7f]/', $currency ) ? $currency : '';
	}

	/** WordPress privacy readers for the site-local financial receipts. */
	public static function event_ticket_privacy( array $callbacks, bool $erase = false ): array {
		if ( 1 !== (int) get_option( 'vwpm_ticket_receipts_v1' ) ) {
			return $callbacks;
		}
		$callbacks['vwpm-event-tickets'] = array(
			( $erase ? 'eraser_friendly_name' : 'exporter_friendly_name' ) => __( 'MicroPayments show ticket receipts', 'paid-membership' ),
			'callback' => static fn( string $email, int $page = 1 ) => self::event_ticket_personal_data( $email, $page, $erase ),
		);
		return $callbacks;
	}

	private static function event_ticket_personal_data( string $email, int $page, bool $erase ): array {
		global $wpdb;
		$user = get_user_by( 'email', $email );
		$rows = array();
		if ( $user ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT reference,amount_minor,currency,debit,credit FROM %i WHERE user_id=%d ORDER BY debit LIMIT %d OFFSET %d',
				self::ticket_tables()['receipts'], $user->ID, 50, ( max( 1, $page ) - 1 ) * 50 ), ARRAY_A );
		}
		if ( $erase ) {
			return array( 'items_removed' => false, 'items_retained' => ! empty( $rows ),
				'messages' => $rows ? array( __( 'Ticket payment records are retained for accounting and to prevent duplicate refunds.', 'paid-membership' ) ) : array(), 'done' => true );
		}
		$data = array();
		foreach ( $rows ?: array() as $row ) {
			$data[] = array( 'group_id' => 'vwpm-event-tickets', 'group_label' => __( 'Show ticket receipts', 'paid-membership' ),
				'item_id' => 'vwpm-ticket-' . $row['reference'], 'data' => array(
					array( 'name' => __( 'Amount', 'paid-membership' ), 'value' => Managed_Call_Terms_V1::decimal( (int) $row['amount_minor'] ) . ' ' . $row['currency'] ),
					array( 'name' => __( 'Debit reference', 'paid-membership' ), 'value' => $row['debit'] ),
					array( 'name' => __( 'Refund reference', 'paid-membership' ), 'value' => (int) $row['credit'] ? $row['credit'] : '' ),
				) );
		}
		return array( 'data' => $data, 'done' => count( $data ) < 50 );
	}

	private static function transaction( string $session, array $members, callable $work, ?array $tables = null, string $scope = 'managed-call' ): mixed {
		global $wpdb;
		$tables ??= self::tables();
		$retries = $wpdb->reconnect_retries;
		$errors = $wpdb->suppress_errors( true );
		$wpdb->reconnect_retries = 0;
		$locks = $dirty = array();
		$started = $committed = false;
		try {
			self::guard_idle();
			self::require_innodb( $tables );
			$connection = (string) $wpdb->get_var( 'SELECT CONNECTION_ID()' );
			if ( '' === $connection ) {
				throw new \RuntimeException( 'wallet_database_unavailable' );
			}
			sort( $members, SORT_NUMERIC );
			$identities = array( $scope . ':' . $session );
			foreach ( $members as $uid ) {
				$identities[] = 'wallet:' . $uid;
			}
			foreach ( $identities as $identity ) {
				$lock = \VWpaidMembership::financial_lock( $identity );
				if ( ! $lock ) {
					throw new \RuntimeException( 'wallet_busy' );
				}
				$locks[] = $lock;
			}
			self::write( 'START TRANSACTION' );
			$started = true;
			foreach ( $members as $uid ) {
				if ( ! self::row( $wpdb->prepare( 'SELECT ID FROM %i WHERE ID=%d FOR UPDATE', $wpdb->users, $uid ) ) ) {
					throw new \DomainException( 'wallet_participant_unavailable' );
				}
			}
			$result = $work( $tables, $dirty );
			try {
				if ( $connection !== (string) $wpdb->get_var( 'SELECT CONNECTION_ID()' ) ) {
					throw new \RuntimeException( 'wallet_commit_not_acknowledged' );
				}
				self::write( is_wp_error( $result ) ? 'ROLLBACK' : 'COMMIT' );
			} catch ( \Throwable $error ) {
				throw new \RuntimeException( 'wallet_commit_unknown', 0, $error );
			}
			$committed = true;
			return $result;
		} finally {
			try {
				if ( $started && ! $committed ) {
					try { $wpdb->query( 'ROLLBACK' ); } catch ( \Throwable $error ) { /* A lost connection rolls back its own open transaction. */ }
				}
				if ( $dirty ) {
					foreach ( array_keys( $dirty ) as $uid ) {
						try { wp_cache_delete( $uid, 'user_meta' ); } catch ( \Throwable $error ) { /* The durable result still governs retries. */ }
					}
					try { \VWpaidMembership::invalidate_transaction_cache(); } catch ( \Throwable $error ) { /* No financial replay on cache errors. */ }
				}
			} finally {
				foreach ( array_reverse( $locks ) as $lock ) {
					try { \VWpaidMembership::financial_unlock( $lock ); } catch ( \Throwable $error ) { /* A lost connection drops its own locks. */ }
				}
				$wpdb->reconnect_retries = $retries;
				$wpdb->suppress_errors( $errors );
			}
		}
	}

	private static function tables(): array {
		global $wpdb;
		if ( PHP_INT_SIZE < 8 || get_class( $wpdb ) !== 'wpdb' ) {
			throw new \RuntimeException( 'wallet_database_unsupported' );
		}
		$native = Commerce_Context::provider_details( 'MicroPayments' );
		return array( 'holds' => $wpdb->prefix . 'vwpm_call_holds_v1', 'receipts' => $wpdb->prefix . 'vwpm_call_receipts_v1', 'ledger' => $native['ledger'], 'balance_key' => $native['account'] );
	}

	private static function require_innodb( array $tables ): void {
		global $wpdb;
		$names = array_unique( array_filter( array( $wpdb->users, $wpdb->usermeta, $wpdb->options, $tables['ledger'], $tables['holds'] ?? '', $tables['receipts'] ) ) );
		$placeholders = implode( ',', array_fill( 0, count( $names ), '%s' ) );
		$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB' AND TABLE_NAME IN ($placeholders)", array_values( $names ) ) );
		if ( (int) $count !== count( $names ) ) {
			throw new \RuntimeException( 'wallet_transactional_tables_required' );
		}
	}

	private static function guard_idle(): void {
		global $wpdb;
		if ( '1' !== (string) $wpdb->get_var( 'SELECT @@autocommit' ) || false === $wpdb->query( 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED' ) ) {
			throw new \RuntimeException( 'wallet_transaction_already_open' );
		}
	}

	private static function write( string $sql ): int {
		global $wpdb;
		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Callers use fixed transaction statements or prepare all values and identifiers.
		$result = $wpdb->query( $sql );
		if ( false === $result ) {
			throw new \RuntimeException( 'wallet_database_write_failed' );
		}
		return (int) $result;
	}

	private static function row( string $sql ): ?array {
		global $wpdb;
		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Every caller supplies a prepared SQL statement.
		$row = $wpdb->get_row( $sql, ARRAY_A );
		if ( $wpdb->last_error ) {
			throw new \RuntimeException( 'wallet_database_read_failed' );
		}
		return $row;
	}

	private static function now_ms(): int {
		return (int) floor( microtime( true ) * 1000 );
	}
}
