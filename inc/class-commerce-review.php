<?php
/** Network-owner review of retained legacy commerce records. */
namespace VideoWhisper\PaidContent;

defined( 'ABSPATH' ) || exit;

final class Commerce_Review {

	const PAGE = 'vwpm-commerce-review';
	const MAX_BYTES = 65536;
	private static $locking = false;

	public static function register() {
		add_action( 'network_admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	public static function review_url( $user_id = 0, $site_id = 0 ) {
		return add_query_arg( array( 'page' => self::PAGE, 'user_id' => absint( $user_id ), 'site_id' => absint( $site_id ) ), network_admin_url( 'settings.php' ) );
	}

	public static function nonce_action( $user_id, $row_id, $site_id, $item_id = 0 ) {
		return 'vwpm_legacy_adopt_' . absint( $user_id ) . '_' . absint( $row_id ) . '_' . absint( $site_id ) . '_' . absint( $item_id );
	}

	public static function menu() {
		add_submenu_page( 'settings.php', __( 'Legacy commerce review', 'paid-membership' ), __( 'Legacy commerce', 'paid-membership' ), 'manage_network_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	private static function error( $code, $message ) {
		return new \WP_Error( 'vwpm_legacy_' . $code, $message );
	}

	private static function authorized() {
		return is_multisite() && current_user_can( 'manage_network_options' );
	}

	private static function id( $value, $zero = false ) {
		if ( ! is_int( $value ) && ! is_string( $value ) ) { return false; }
		if ( ! preg_match( '/\A(?:0|[1-9][0-9]*)\z/', (string) $value ) || strlen( (string) $value ) > strlen( (string) PHP_INT_MAX ) ) { return false; }
		$id = (int) $value;
		return (string) $id === (string) $value && ( $zero ? $id >= 0 : $id > 0 ) ? $id : false;
	}

	/** Raw lookup deliberately bypasses all context-mapping metadata filters. */
	private static function rows( $user_id, $key ) {
		global $wpdb;
		if ( self::$locking ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core-owned table identifier; prepared values and fixed transaction lock.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT umeta_id,user_id,meta_key,LEFT(meta_value,%d) AS meta_value,LENGTH(meta_value) AS bytes FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key=%s ORDER BY umeta_id LIMIT 101 FOR UPDATE", self::MAX_BYTES + 1, $user_id, $key ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core-owned table identifier; prepared values and bounded raw migration read.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT umeta_id,user_id,meta_key,LEFT(meta_value,%d) AS meta_value,LENGTH(meta_value) AS bytes FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key=%s ORDER BY umeta_id LIMIT 101", self::MAX_BYTES + 1, $user_id, $key ), ARRAY_A );
		}
		if ( ! is_array( $rows ) || $wpdb->last_error || count( $rows ) > 100 ) { throw new \RuntimeException( 'bounded_lookup' ); }
		foreach ( $rows as $row ) { if ( (int) $row['bytes'] > self::MAX_BYTES ) { throw new \RuntimeException( 'oversize_record' ); } }
		return $rows;
	}

	private static function source( $user_id, $row_id ) {
		global $wpdb;
		if ( self::$locking ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core-owned table identifier; prepared owner/row limits and fixed transaction lock.
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT umeta_id,user_id,meta_key,LEFT(meta_value,%d) AS meta_value,LENGTH(meta_value) AS bytes FROM {$wpdb->usermeta} WHERE umeta_id=%d AND user_id=%d FOR UPDATE", self::MAX_BYTES + 1, $row_id, $user_id ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core-owned table identifier; prepared owner/row limits.
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT umeta_id,user_id,meta_key,LEFT(meta_value,%d) AS meta_value,LENGTH(meta_value) AS bytes FROM {$wpdb->usermeta} WHERE umeta_id=%d AND user_id=%d", self::MAX_BYTES + 1, $row_id, $user_id ), ARRAY_A );
		}
		if ( ! is_array( $row ) || $wpdb->last_error || (int) $row['bytes'] > self::MAX_BYTES || ! Commerce_Context::owns_key( $row['meta_key'] ) ) { throw new \RuntimeException( 'invalid_source' ); }
		return $row;
	}

	private static function safe_value( $value, $depth = 0, &$nodes = 0 ) {
		if ( ++$nodes > 1024 || $depth > 8 || is_object( $value ) || is_resource( $value ) || ( is_float( $value ) && ! is_finite( $value ) ) || ( is_string( $value ) && strlen( $value ) > self::MAX_BYTES ) ) { return false; }
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $child ) { if ( ( is_string( $key ) && strlen( $key ) > 512 ) || ! self::safe_value( $child, $depth + 1, $nodes ) ) { return false; } }
		}
		return is_array( $value ) || is_scalar( $value ) || null === $value;
	}

	private static function decode( $raw ) {
		if ( ! is_string( $raw ) || strlen( $raw ) > self::MAX_BYTES ) { throw new \RuntimeException( 'oversize_record' ); }
		$value = $raw;
		if ( is_serialized( $raw ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- Reviewed bounded legacy scalar/array data; classes disabled; objects rejected recursively.
			$value = @unserialize( $raw, array( 'allowed_classes' => false, 'max_depth' => 9 ) );
			if ( false === $value && 'b:0;' !== $raw ) { throw new \RuntimeException( 'malformed_record' ); }
		} elseif ( preg_match( '/\A(?:[aObCsid]:|N;)/', $raw ) ) { throw new \RuntimeException( 'malformed_record' ); }
		$nodes = 0;
		if ( ! self::safe_value( $value, 0, $nodes ) ) { throw new \RuntimeException( 'unsafe_record' ); }
		return $value;
	}

	private static function one( $rows, $default = null ) {
		if ( count( $rows ) > 1 ) { throw new \RuntimeException( 'duplicate_record' ); }
		return $rows ? self::decode( $rows[0]['meta_value'] ) : $default;
	}

	private static function hash( $value ) {
		return hash( 'sha256', serialize( $value ) ); // Internal deterministic snapshot; never decoded from a request.
	}

	private static function claim_key( $identity ) {
		return 'vwpm_legacy_claim_v1_' . hash( 'sha256', $identity );
	}

	private static function scope_key( $legacy_key, $site_id ) {
		$key = Commerce_Context::key( $legacy_key, $site_id );
		if ( ! is_string( $key ) || 'vwpm_s' . $site_id . '_' . $legacy_key !== $key ) { throw new \RuntimeException( 'unresolved_context' ); }
		return $key;
	}

	private static function expiry( $value ) {
		if ( ( is_int( $value ) || is_string( $value ) ) && preg_match( '/\A(?:-1|[1-9][0-9]*)\z/', (string) $value ) && strlen( (string) $value ) <= strlen( (string) PHP_INT_MAX ) && ( -1 === (int) $value || (int) $value > 0 ) && (string) (int) $value === (string) $value ) { return (int) $value; }
		throw new \RuntimeException( 'invalid_expiry' );
	}

	private static function amount( $value ) {
		if ( ! is_scalar( $value ) || is_bool( $value ) || ! is_numeric( $value ) || ! is_finite( (float) $value ) || (float) $value < 0 || (float) $value > 99999999.99 || abs( round( (float) $value, 2 ) - (float) $value ) > 0.00000001 ) { throw new \RuntimeException( 'invalid_amount' ); }
		return round( (float) $value, 2 );
	}

	private static function plans( $value ) {
		if ( ! is_array( $value ) || ! $value || count( $value ) > 100 ) { throw new \RuntimeException( 'invalid_plans' ); }
		foreach ( $value as $tier => $plan ) {
			if ( ! self::id( (string) $tier ) || ! is_array( $plan ) || ! is_string( $plan['name'] ?? null ) || '' === trim( $plan['name'] ) || ! is_numeric( $plan['duration'] ?? null ) || ! is_finite( (float) $plan['duration'] ) || (float) $plan['duration'] < 0 ) { throw new \RuntimeException( 'invalid_plans' ); }
			self::amount( $plan['price'] ?? null );
		}
		return $value;
	}

	private static function change( &$preview, $user_id, $legacy_key, $after, $mode = 'set' ) {
		$key = self::scope_key( $legacy_key, $preview['site_id'] );
		$before = self::rows( $user_id, $key );
		if ( 'append' !== $mode && 'wallet' !== $mode && $before && ( count( $before ) > 1 || $before[0]['meta_value'] !== (string) maybe_serialize( $after ) ) ) { throw new \RuntimeException( 'target_conflict' ); }
		$preview['changes'][] = array( 'user_id' => $user_id, 'key' => $key, 'legacy_key' => $legacy_key, 'before' => $before, 'after' => $after, 'mode' => $mode );
	}

	private static function map_change( &$preview, $user_id, $legacy_key, $item_id, $value ) {
		$key = self::scope_key( $legacy_key, $preview['site_id'] );
		$before = self::rows( $user_id, $key );
		$map = self::one( $before, array() );
		if ( ! is_array( $map ) || ( array_key_exists( $item_id, $map ) && self::hash( $map[ $item_id ] ) !== self::hash( $value ) ) ) { throw new \RuntimeException( 'target_conflict' ); }
		$map[ $item_id ] = $value;
		$nodes = 0;
		if ( ! self::safe_value( $map, 0, $nodes ) || strlen( maybe_serialize( $map ) ) > self::MAX_BYTES ) { throw new \RuntimeException( 'oversize_target' ); }
		$preview['changes'][] = array( 'user_id' => $user_id, 'key' => $key, 'legacy_key' => $legacy_key, 'before' => $before, 'after' => $map, 'mode' => 'set' );
	}

	private static function target_post( $item_id ) {
		global $wpdb;
		if ( self::$locking ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Current-site core table, prepared object ID and fixed transaction lock.
			$post = $wpdb->get_row( $wpdb->prepare( "SELECT ID,post_author,post_type,post_status,post_title,post_modified_gmt FROM {$wpdb->posts} WHERE ID=%d FOR UPDATE", $item_id ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Current-site core table, prepared object ID and fresh snapshot.
			$post = $wpdb->get_row( $wpdb->prepare( "SELECT ID,post_author,post_type,post_status,post_title,post_modified_gmt FROM {$wpdb->posts} WHERE ID=%d", $item_id ) );
		}
		if ( ! $post || 'attachment' === $post->post_type || 'revision' === $post->post_type || ! is_user_member_of_blog( $post->post_author, get_current_blog_id() ) ) { throw new \RuntimeException( 'invalid_target_object' ); }
		return $post;
	}

	private static function object_snapshot( $post ) {
		return array( 'id' => (int) $post->ID, 'author_id' => (int) $post->post_author, 'type' => $post->post_type, 'status' => $post->post_status, 'title' => $post->post_title, 'modified_gmt' => $post->post_modified_gmt );
	}

	/** Read-only, bounded server preview. Returns an array or WP_Error. */
	public static function preview( $user_id, $row_id, $site_id, $item_id = 0 ) {
		if ( ! self::authorized() ) { return self::error( 'permission', __( 'Network administrator permission is required.', 'paid-membership' ) ); }
		$user_id = self::id( $user_id ); $row_id = self::id( $row_id ); $site_id = self::id( $site_id ); $item_id = self::id( $item_id, true );
		$site = $site_id ? get_site( $site_id ) : null;
		if ( ! $user_id || ! $row_id || ! $site || false === $item_id || (int) $site->network_id !== get_current_network_id() || $site->deleted || $site->archived || $site->spam || ! get_userdata( $user_id ) || ! is_user_member_of_blog( $user_id, $site_id ) || ! class_exists( __NAMESPACE__ . '\\Commerce_Context' ) ) { return self::error( 'identity', __( 'Select an active site and an existing member of that site.', 'paid-membership' ) ); }
		$switched = get_current_blog_id() !== $site_id;
		if ( $switched ) { switch_to_blog( $site_id ); }
		try {
			$source = self::source( $user_id, $row_id ); $key = $source['meta_key']; $value = self::decode( $source['meta_value'] );
			$source_hash = self::hash( $source );
			$row_identity = 'row:' . $user_id . ':' . $row_id . ':' . ( 'vw_client_purchase_list' === $key ? $item_id : 0 );
			$row_claim_key = self::claim_key( $row_identity ); $row_claim_rows = self::rows( $user_id, $row_claim_key ); $existing = self::one( $row_claim_rows );
			$options = get_option( 'VWpaidMembershipOptions', array() );
			$unit = is_array( $options ) && is_string( $options['currency'] ?? null ) ? $options['currency'] : '';
			$preview = array( 'version' => 1, 'user_id' => $user_id, 'row_id' => $row_id, 'site_id' => $site_id, 'item_id' => $item_id, 'network_id' => get_current_network_id(), 'source' => $source, 'source_hash' => $source_hash, 'dependencies' => array(), 'objects' => array(), 'site_url' => get_home_url( $site_id ), 'site_name' => get_option( 'blogname', '' ), 'changes' => array(), 'claims' => array( $row_claim_key => $row_claim_rows ), 'lock_ids' => array( $row_identity, 'target:' . $site_id . ':' . $user_id ), 'family' => '', 'credit_unit' => $unit, 'status' => 'review', 'reviewed_plan_hash' => '' );
			if ( $existing ) {
				if ( ! is_array( $existing ) || 'complete' !== ( $existing['status'] ?? '' ) || $source_hash !== ( $existing['source_hash'] ?? '' ) || $site_id !== ( $existing['site_id'] ?? null ) || $user_id !== ( $existing['user_id'] ?? null ) || $row_id !== ( $existing['source_row'] ?? null ) || $key !== ( $existing['source_key'] ?? null ) || get_current_network_id() !== ( $existing['network_id'] ?? null ) ) { throw new \RuntimeException( 'claimed_elsewhere' ); }
				$semantic = $existing['semantic'] ?? null;
				if ( ! is_string( $semantic ) || strlen( $semantic ) > 256 || 0 !== strpos( $semantic, 'semantic:' ) ) { throw new \RuntimeException( 'invalid_claim' ); }
				$semantic_key = self::claim_key( $semantic ); $semantic_rows = self::rows( $user_id, $semantic_key ); $semantic_claim = self::one( $semantic_rows );
				if ( ! is_array( $semantic_claim ) || 'complete' !== ( $semantic_claim['status'] ?? '' ) || $semantic !== ( $semantic_claim['semantic'] ?? null ) || $site_id !== ( $semantic_claim['site_id'] ?? null ) || $user_id !== ( $semantic_claim['user_id'] ?? null ) || get_current_network_id() !== ( $semantic_claim['network_id'] ?? null ) || ! self::id( $semantic_claim['source_row'] ?? null ) || self::hash( self::source( $user_id, $semantic_claim['source_row'] ) ) !== ( $semantic_claim['source_hash'] ?? null ) ) { throw new \RuntimeException( 'claimed_elsewhere' ); }
				$preview['claims'][ $semantic_key ] = $semantic_rows;
				$preview['status'] = 'already_adopted'; $preview['completed_claim'] = $existing;
				$preview['snapshot_hash'] = self::hash( $preview );
				return $preview;
			}
			$semantic = '';
			if ( 'micropayments_balance' === $key ) {
				if ( $item_id ) { throw new \RuntimeException( 'invalid_item' ); }
				self::one( self::rows( $user_id, $key ) ); $amount = self::amount( $value );
				$target_rows = self::rows( $user_id, self::scope_key( $key, $site_id ) ); $target_amount = self::amount( self::one( $target_rows, 0 ) );
				if ( $target_amount + $amount > 99999999.99 ) { throw new \RuntimeException( 'invalid_amount' ); }
				if ( '' === trim( $unit ) || ! Commerce_Context::provider_allowed( 'MicroPayments' ) ) { throw new \RuntimeException( 'unresolved_context' ); }
				$preview['family'] = 'balance'; $preview['credit_unit'] = $unit; $preview['amount'] = $amount; $semantic = 'balance:' . $user_id;
				self::change( $preview, $user_id, $key, $target_amount + $amount, 'wallet' );
			} elseif ( preg_match( '/\Avw_client_purchase_([1-9][0-9]*)\z/', $key, $match ) || 'vw_client_purchase_list' === $key ) {
				$history_only = 'vw_client_purchase_list' === $key; $content_id = $history_only ? $item_id : self::id( $match[1] );
				if ( ! $content_id || ( ! $history_only && $item_id && $item_id !== $content_id ) ) { throw new \RuntimeException( 'invalid_item' ); }
				$preview['objects'][] = self::object_snapshot( self::target_post( $content_id ) );
				if ( $history_only ) { if ( ! is_array( $value ) || ! array_key_exists( $content_id, $value ) ) { throw new \RuntimeException( 'invalid_item' ); } $expiry = self::expiry( $value[ $content_id ] ); }
				else { self::one( self::rows( $user_id, $key ) ); $expiry = self::expiry( $value ); self::change( $preview, $user_id, $key, $expiry ); }
				self::map_change( $preview, $user_id, 'vw_client_purchase_list', $content_id, $expiry );
				$preview['family'] = $history_only ? 'history' : 'purchase'; $preview['content_id'] = $content_id; $semantic = 'purchase:' . $user_id . ':' . $content_id;
			} elseif ( 'vw_provider_subscriptions' === $key ) {
				if ( $item_id ) { throw new \RuntimeException( 'invalid_item' ); }
				self::one( self::rows( $user_id, $key ) ); $value = self::plans( $value );
				self::change( $preview, $user_id, $key, $value ); $preview['family'] = 'plans'; $preview['reviewed_plan_hash'] = self::hash( $value ); $semantic = 'plans:' . $user_id;
			} elseif ( preg_match( '/\Avw_client_subscription_([1-9][0-9]*)\z/', $key, $match ) ) {
				$author_id = self::id( $match[1] ); $tier = self::id( $value );
				if ( $item_id || ! $author_id || ! $tier || ! is_user_member_of_blog( $author_id, $site_id ) ) { throw new \RuntimeException( 'invalid_subscription' ); }
				self::one( self::rows( $user_id, $key ) );
				$lifecycle_rows = self::rows( $user_id, 'vw_client_subscriptions' ); $lifecycle = self::one( $lifecycle_rows, array() );
				if ( ! is_array( $lifecycle ) ) { throw new \RuntimeException( 'invalid_subscription' ); }
				$manual_marker = ! array_key_exists( $author_id, $lifecycle ); $entry = $manual_marker ? null : $lifecycle[ $author_id ];
				if ( ! $manual_marker ) {
					if ( ! is_array( $entry ) || ! is_numeric( $entry['last'] ?? null ) || ! is_finite( (float) $entry['last'] ) || (float) $entry['last'] <= 0 || ! is_numeric( $entry['duration'] ?? null ) || ! is_finite( (float) $entry['duration'] ) || (float) $entry['duration'] < 0 || ! in_array( $entry['status'] ?? '', array( 'active', 'cancel' ), true ) ) { throw new \RuntimeException( 'invalid_subscription' ); }
					self::amount( $entry['price'] ?? null );
				}
				$plan_rows = self::rows( $author_id, self::scope_key( 'vw_provider_subscriptions', $site_id ) ); $plans = self::plans( self::one( $plan_rows ) );
				$plan_claim_rows = self::rows( $author_id, self::claim_key( 'semantic:plans:' . $author_id ) ); $plan_claim = self::one( $plan_claim_rows );
				if ( ! isset( $plans[ $tier ] ) || ! is_array( $plan_claim ) || 'complete' !== ( $plan_claim['status'] ?? '' ) || $site_id !== ( $plan_claim['site_id'] ?? null ) || self::hash( $plans ) !== ( $plan_claim['reviewed_plan_hash'] ?? '' ) ) { throw new \RuntimeException( 'plans_need_review' ); }
				$target_lifecycle_rows = self::rows( $user_id, self::scope_key( 'vw_client_subscriptions', $site_id ) ); $target_lifecycle = self::one( $target_lifecycle_rows, array() );
				if ( ! is_array( $target_lifecycle ) || ( $manual_marker && array_key_exists( $author_id, $target_lifecycle ) ) ) { throw new \RuntimeException( 'target_conflict' ); }
				$preview['dependencies'] = array( $lifecycle_rows, $plan_rows, $plan_claim_rows, $target_lifecycle_rows );
				$preview['subscription_mode'] = $manual_marker ? 'manual_marker' : 'recorded_lifecycle';
				self::change( $preview, $user_id, $key, $tier );
				if ( ! $manual_marker ) { self::map_change( $preview, $user_id, 'vw_client_subscriptions', $author_id, $entry ); }
				self::map_change( $preview, $author_id, 'vw_provider_subscribers', $user_id, $tier );
				$preview['family'] = 'subscription'; $preview['author_id'] = $author_id; $preview['lock_ids'][] = 'target:' . $site_id . ':' . $author_id; $semantic = 'subscription:' . $user_id . ':' . $author_id;
			} elseif ( 'vw_paid_membership' === $key || preg_match( '/\Avwpm_purchase_payment_[1-9][0-9]*\z/', $key ) || 'vwpm_settlement_failure' === $key ) {
				if ( $item_id || ! is_array( $value ) || ! $value ) { throw new \RuntimeException( 'invalid_record' ); }
				if ( 'vwpm_settlement_failure' !== $key ) { self::one( self::rows( $user_id, $key ) ); }
				if ( 'vw_paid_membership' === $key ) {
					if ( ! is_string( $value['role'] ?? null ) || ! get_role( $value['role'] ) || ! is_numeric( $value['expires'] ?? null ) || ! is_finite( (float) $value['expires'] ) || ! is_numeric( $value['expire'] ?? null ) || ! is_finite( (float) $value['expire'] ) || (float) $value['expire'] < 0 || ! in_array( $value['recurring'] ?? null, array( 0, 1, '0', '1', false, true ), true ) ) { throw new \RuntimeException( 'invalid_membership' ); }
					self::amount( $value['price'] ?? null );
				} elseif ( 'vwpm_settlement_failure' === $key ) {
					$recipient_id = self::id( $value['recipient_id'] ?? null );
					if ( ! $recipient_id || ! is_user_member_of_blog( $recipient_id, $site_id ) || 'pending' !== ( $value['status'] ?? '' ) || self::amount( $value['amount'] ?? null ) <= 0 ) { throw new \RuntimeException( 'invalid_settlement' ); }
				} else {
					preg_match( '/_([1-9][0-9]*)\z/', $key, $receipt_match ); $content_id = self::id( $receipt_match[1] ?? null );
					if ( ! $content_id || ! in_array( $value['status'] ?? '', array( 'processing', 'debited', 'complete' ), true ) ) { throw new \RuntimeException( 'invalid_receipt' ); }
					self::amount( $value['amount'] ?? null ); $preview['objects'][] = self::object_snapshot( self::target_post( $content_id ) ); $preview['content_id'] = $content_id;
				}
				self::change( $preview, $user_id, $key, $value, 'vwpm_settlement_failure' === $key ? 'append' : 'set' );
				$preview['family'] = 'record'; $semantic = 'record:' . $user_id . ':' . ( 'vwpm_settlement_failure' === $key ? $row_id : $key );
			} else { throw new \RuntimeException( 'derived_record' ); }
			$semantic_identity = 'semantic:' . $semantic; $semantic_key = self::claim_key( $semantic_identity ); $semantic_rows = self::rows( $user_id, $semantic_key ); $semantic_claim = self::one( $semantic_rows );
			if ( $semantic_claim && ( ! is_array( $semantic_claim ) || 'complete' !== ( $semantic_claim['status'] ?? '' ) || $site_id !== ( $semantic_claim['site_id'] ?? null ) || $user_id !== ( $semantic_claim['user_id'] ?? null ) || $semantic_identity !== ( $semantic_claim['semantic'] ?? null ) || get_current_network_id() !== ( $semantic_claim['network_id'] ?? null ) ) ) { throw new \RuntimeException( 'claimed_elsewhere' ); }
			$preview['claims'][ $semantic_key ] = $semantic_rows; $preview['lock_ids'][] = $semantic_identity; $preview['semantic'] = $semantic_identity;
			$attempt_key = 'vwpm_legacy_attempt_v1_' . hash( 'sha256', $row_identity ); $attempt_rows = self::rows( $user_id, $attempt_key );
			if ( $attempt_rows ) { throw new \RuntimeException( 'uncertain_attempt' ); }
			$preview['attempt_key'] = $attempt_key;
			$preview['database_ready'] = self::transactional( $site_id );
			$preview['snapshot_hash'] = self::hash( $preview );
			return $preview;
		} catch ( \Throwable $error ) {
			return self::error( 'review_required', __( 'This record needs manual review. Check its source, target state, prior claims and creator-plan prerequisites; nothing was changed.', 'paid-membership' ) );
		} finally { if ( $switched ) { restore_current_blog(); } }
	}

	private static function transactional( $site_id ) {
		global $wpdb;
		foreach ( array( $wpdb->usermeta, $wpdb->get_blog_prefix( $site_id ) . 'vw_micropay_transactions' ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Read-only engine prerequisite, prepared table name value.
			$engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table ) );
			if ( 'INNODB' !== strtoupper( (string) $engine ) || $wpdb->last_error ) { return false; }
		}
		return true;
	}

	/**
	 * MySQL and MariaDB reject next-transaction characteristics inside an active
	 * transaction. Unlike START, this statement cannot commit the caller's work.
	 * No SESSION/GLOBAL setting or autocommit mode is changed. Apply only: preview
	 * must not set even a next-transaction characteristic.
	 * See https://dev.mysql.com/doc/refman/8.4/en/set-transaction.html and
	 * https://mariadb.com/docs/server/reference/sql-statements/administrative-sql-statements/set-commands/set-transaction.
	 */
	private static function transaction_guard() {
		global $wpdb;
		$previous = $wpdb->suppress_errors( true );
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed, noncommitting next-transaction guard; expected active-transaction rejection is handled below.
			$result = $wpdb->query( 'SET TRANSACTION READ WRITE' );
			return 0 === $result && ! $wpdb->last_error;
		} finally { $wpdb->suppress_errors( $previous ); }
	}

	private static function insert_raw( $user_id, $key, $value ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Explicit reserved/scoped migration key; typed insert participates in caller's transaction.
		if ( 1 !== $wpdb->insert( $wpdb->usermeta, array( 'user_id' => $user_id, 'meta_key' => $key, 'meta_value' => maybe_serialize( $value ) ), array( '%d', '%s', '%s' ) ) ) { throw new \RuntimeException( 'write_failed' ); }
	}

	private static function write_change( $change ) {
		global $wpdb;
		if ( 'wallet' === $change['mode'] ) { return; }
		$raw = (string) maybe_serialize( $change['after'] );
		if ( 'append' === $change['mode'] || ! $change['before'] ) { self::insert_raw( $change['user_id'], $change['key'], $change['after'] ); return; }
		if ( $raw === $change['before'][0]['meta_value'] ) { return; }
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Locked, preview-matched target row; no legacy source row is modified.
		if ( 1 !== $wpdb->update( $wpdb->usermeta, array( 'meta_value' => $raw ), array( 'umeta_id' => (int) $change['before'][0]['umeta_id'], 'user_id' => $change['user_id'], 'meta_key' => $change['key'] ), array( '%s' ), array( '%d', '%d', '%s' ) ) ) { throw new \RuntimeException( 'write_failed' ); }
	}

	/** Owns its transaction; do not call inside another transaction. */
	public static function apply( $user_id, $row_id, $site_id, $item_id, $snapshot_hash, $nonce, $acknowledgements = array() ) {
		if ( ! self::authorized() ) { return self::error( 'permission', __( 'Network administrator permission is required.', 'paid-membership' ) ); }
		$user_id = self::id( $user_id ); $row_id = self::id( $row_id ); $site_id = self::id( $site_id ); $item_id = self::id( $item_id, true );
		if ( ! $user_id || ! $row_id || ! $site_id || false === $item_id || ! is_array( $acknowledgements ) ) { return self::error( 'identity', __( 'Select an active site and an existing member of that site.', 'paid-membership' ) ); }
		foreach ( array( 'origin_verified', 'terms_verified', 'credit_unit_verified' ) as $ack ) { if ( true !== ( $acknowledgements[ $ack ] ?? false ) ) { return self::error( 'acknowledgement', __( 'Verify the origin, recorded billing terms and credit units before adoption.', 'paid-membership' ) ); } }
		if ( ! is_string( $snapshot_hash ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $snapshot_hash ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, self::nonce_action( $user_id, $row_id, $site_id, $item_id ) ) ) { return self::error( 'nonce', __( 'The review expired. Generate a fresh preview.', 'paid-membership' ) ); }
		$preview = self::preview( $user_id, $row_id, $site_id, $item_id );
		if ( is_wp_error( $preview ) ) { return $preview; }
		if ( 'already_adopted' === $preview['status'] ) {
			if ( hash_equals( $preview['snapshot_hash'], $snapshot_hash ) || hash_equals( (string) ( $preview['completed_claim']['preview_hash'] ?? '' ), $snapshot_hash ) ) { return array( 'status' => 'already_adopted', 'writes' => 0 ); }
			return self::error( 'stale', __( 'The source or target changed. Generate a fresh preview.', 'paid-membership' ) );
		}
		if ( ! hash_equals( $preview['snapshot_hash'], $snapshot_hash ) ) { return self::error( 'stale', __( 'The source or target changed. Generate a fresh preview.', 'paid-membership' ) ); }
		$locks = array(); $transaction = false; $commit_attempted = false; $attempt_saved = false; $switched = false;
		global $wpdb;
		try {
			$identities = $preview['lock_ids']; sort( $identities, SORT_STRING );
			foreach ( array_unique( $identities ) as $identity ) { $lock = \VWpaidMembership::financial_lock( 'legacy:' . $identity, true ); if ( ! $lock ) { throw new \RuntimeException( 'lock_failed' ); } $locks[] = $lock; }
			$switched = get_current_blog_id() !== $preview['site_id']; if ( $switched ) { switch_to_blog( $preview['site_id'] ); }
			$workflow = 'balance' === $preview['family'] ? 'wallet:' . $preview['user_id'] : ( 'subscription' === $preview['family'] ? 'subscriptions:' . $preview['user_id'] : ( isset( $preview['content_id'] ) ? 'purchase:' . $preview['user_id'] . ':' . $preview['content_id'] : '' ) );
			if ( $workflow ) { $lock = \VWpaidMembership::financial_lock( $workflow ); if ( ! $lock ) { throw new \RuntimeException( 'lock_failed' ); } $locks[] = $lock; }
			$fresh = self::preview( $user_id, $row_id, $site_id, $item_id );
			if ( is_wp_error( $fresh ) || ! hash_equals( $fresh['snapshot_hash'], $snapshot_hash ) || ! self::transactional( $preview['site_id'] ) || ! self::transaction_guard() ) { throw new \RuntimeException( 'prerequisite' ); }
			self::insert_raw( $preview['user_id'], $preview['attempt_key'], array( 'status' => 'started', 'site_id' => $preview['site_id'], 'row_id' => $preview['row_id'], 'snapshot_hash' => $snapshot_hash, 'created_gmt' => time() ) ); $attempt_saved = true;
			// The autocommit attempt INSERT may consume the first next-transaction
			// characteristic; recheck immediately before starting our own transaction.
			if ( ! self::transaction_guard() ) { throw new \RuntimeException( 'transaction_failed' ); }
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Explicit InnoDB migration transaction; owns this request's transaction boundary.
			if ( false === $wpdb->query( 'START TRANSACTION' ) ) { throw new \RuntimeException( 'transaction_failed' ); } $transaction = true; self::$locking = true;
			// Check every source/dependency/target/claim row again under transaction row locks.
			if ( self::hash( self::source( $preview['user_id'], $preview['row_id'] ) ) !== $preview['source_hash'] ) { throw new \RuntimeException( 'stale' ); }
			foreach ( $preview['objects'] as $object ) { if ( self::hash( self::object_snapshot( self::target_post( $object['id'] ) ) ) !== self::hash( $object ) ) { throw new \RuntimeException( 'stale' ); } }
			$current_options = get_option( 'VWpaidMembershipOptions', array() );
			$current_unit = is_array( $current_options ) && is_string( $current_options['currency'] ?? null ) ? $current_options['currency'] : '';
			if ( $current_unit !== $preview['credit_unit'] ) { throw new \RuntimeException( 'stale' ); }
			foreach ( array_map( static function( $change ) { return array( $change['user_id'], $change['key'], $change['before'] ); }, $preview['changes'] ) as $check ) {
				if ( self::hash( self::rows( $check[0], $check[1] ) ) !== self::hash( $check[2] ) ) { throw new \RuntimeException( 'stale' ); }
			}
			foreach ( $preview['claims'] as $key => $before ) { if ( self::hash( self::rows( $preview['user_id'], $key ) ) !== self::hash( $before ) ) { throw new \RuntimeException( 'stale' ); } }
			if ( 'subscription' === $preview['family'] ) {
				$checks = array( array( $preview['user_id'], 'vw_client_subscriptions' ), array( $preview['author_id'], self::scope_key( 'vw_provider_subscriptions', $preview['site_id'] ) ), array( $preview['author_id'], self::claim_key( 'semantic:plans:' . $preview['author_id'] ) ), array( $preview['user_id'], self::scope_key( 'vw_client_subscriptions', $preview['site_id'] ) ) );
				foreach ( $checks as $index => $check ) { if ( self::hash( self::rows( $check[0], $check[1] ) ) !== self::hash( $preview['dependencies'][ $index ] ) ) { throw new \RuntimeException( 'stale' ); } }
			}
			foreach ( $preview['changes'] as $change ) { self::write_change( $change ); }
			if ( 'balance' === $preview['family'] ) {
				/* translators: %1$d: retained legacy source row ID. */
				$entry = sprintf( __( 'Reviewed legacy balance adoption from row %1$d.', 'paid-membership' ), $preview['row_id'] );
				if ( true !== \VWpaidMembership::walletTransaction( 'MicroPayments', $preview['amount'], $preview['user_id'], $entry, 'legacy_balance_adoption', $preview['row_id'], array( 'site_id' => $preview['site_id'], 'source_hash' => $preview['source_hash'] ) ) ) { throw new \RuntimeException( 'wallet_failed' ); }
			}
			$claim = array( 'version' => 1, 'status' => 'complete', 'user_id' => $preview['user_id'], 'site_id' => $preview['site_id'], 'network_id' => $preview['network_id'], 'source_row' => $preview['row_id'], 'source_key' => $preview['source']['meta_key'], 'source_hash' => $preview['source_hash'], 'item_id' => $preview['item_id'], 'semantic' => $preview['semantic'], 'reviewed_plan_hash' => $preview['reviewed_plan_hash'], 'subscription_mode' => $preview['subscription_mode'] ?? '', 'preview_hash' => $snapshot_hash, 'reviewer_id' => get_current_user_id(), 'reviewed_gmt' => time(), 'acknowledgements' => array( 'origin_verified' => true, 'terms_verified' => true, 'credit_unit_verified' => true ) );
			foreach ( $preview['claims'] as $key => $before ) { if ( ! $before ) { self::insert_raw( $preview['user_id'], $key, $claim ); } }
			$commit_attempted = true;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Commit claim and target changes together; uncertainty never authorizes automatic replay.
			if ( false === $wpdb->query( 'COMMIT' ) ) { throw new \RuntimeException( 'commit_uncertain' ); } $transaction = false;
			return array( 'status' => 'adopted', 'changes' => count( $preview['changes'] ), 'source_retained' => true );
		} catch ( \Throwable $error ) {
			return self::error( $attempt_saved ? 'attempt_review' : 'not_applied', $attempt_saved || $commit_attempted ? __( 'Adoption requires manual reconciliation before another attempt. The retained source was not removed.', 'paid-membership' ) : __( 'Adoption did not start. Check the database transaction prerequisites and generate a fresh preview.', 'paid-membership' ) );
		} finally {
			self::$locking = false;
			if ( $transaction ) { $wpdb->query( 'ROLLBACK' ); } // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Close only this method's uncommitted transaction.
			foreach ( $preview['changes'] as $change ) { wp_cache_delete( $change['user_id'], 'user_meta' ); }
			wp_cache_delete( $preview['user_id'], 'user_meta' );
			if ( $switched ) { restore_current_blog(); }
			foreach ( array_reverse( $locks ) as $lock ) { \VWpaidMembership::financial_unlock( $lock ); }
		}
	}

	private static function legacy_where() {
		global $wpdb;
		return $wpdb->prepare( '(meta_key IN (%s,%s,%s,%s,%s,%s,%s) OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s)', 'micropayments_balance', 'vw_client_purchase_list', 'vw_client_subscriptions', 'vw_provider_subscriptions', 'vw_provider_subscribers', 'vw_paid_membership', 'vwpm_settlement_failure', $wpdb->esc_like( 'vw_client_purchase_' ) . '%', $wpdb->esc_like( 'vw_client_subscription_' ) . '%', $wpdb->esc_like( 'vwpm_purchase_payment_' ) . '%' );
	}

	private static function pending_row( $row ) {
		if ( in_array( $row['meta_key'], array( 'vw_client_subscriptions', 'vw_provider_subscribers' ), true ) ) { return false; }
		try {
			$items = array( 0 );
			if ( 'vw_client_purchase_list' === $row['meta_key'] ) { $source = self::source( (int) $row['user_id'], (int) $row['umeta_id'] ); $value = self::decode( $source['meta_value'] ); if ( ! is_array( $value ) ) { return true; } $items = array_keys( $value ); }
			foreach ( $items as $item ) {
				$claim = self::one( self::rows( (int) $row['user_id'], self::claim_key( 'row:' . $row['user_id'] . ':' . $row['umeta_id'] . ':' . $item ) ) );
				if ( ! is_array( $claim ) || 'complete' !== ( $claim['status'] ?? '' ) ) { return true; }
			}
			return false;
		} catch ( \Throwable $error ) { return true; }
	}

	private static function summary( $value ) {
		if ( is_array( $value ) ) {
			/* translators: %1$d: number of entries in the retained record. */
			return sprintf( _n( '%1$d entry', '%1$d entries', count( $value ), 'paid-membership' ), count( $value ) );
		}
		return wp_html_excerpt( (string) wp_json_encode( $value ), 180, '…' );
	}

	/** Site admins get only a generic action link, never another site's financial data. */
	public static function notice() {
		if ( ! is_multisite() || is_network_admin() || ! current_user_can( 'manage_options' ) ) { return; }
		global $wpdb;
		$membership_key = $wpdb->get_blog_prefix( get_current_blog_id() ) . 'capabilities'; $where = self::legacy_where();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Fixed legacy-key map and prepared current-site membership key, no private payload selected.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT r.umeta_id,r.user_id,r.meta_key FROM {$wpdb->usermeta} r WHERE {$where} AND EXISTS (SELECT 1 FROM {$wpdb->usermeta} m WHERE m.user_id=r.user_id AND m.meta_key=%s) ORDER BY r.umeta_id LIMIT 100", $membership_key ), ARRAY_A );
		$pending = false;
		if ( is_array( $rows ) ) { foreach ( $rows as $row ) { if ( self::pending_row( $row ) ) { $pending = true; break; } } }
		if ( ! $pending ) { return; }
		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Retained legacy commerce records need network-owner review before they can be assigned to this site.', 'paid-membership' ) . ' <a href="' . esc_url( self::review_url( 0, get_current_blog_id() ) ) . '">' . esc_html__( 'Open legacy commerce review', 'paid-membership' ) . '</a></p></div>';
	}

	public static function render() {
		if ( ! self::authorized() ) { wp_die( esc_html__( 'Network administrator permission is required.', 'paid-membership' ) ); }
		$request = wp_unslash( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ? $_POST : $_GET );
		$user_id = self::id( $request['user_id'] ?? '0', true ); $site_id = self::id( $request['site_id'] ?? '0', true ); $row_id = self::id( $request['row_id'] ?? '0', true ); $item_id = self::id( $request['item_id'] ?? '0', true );
		$user_id = false === $user_id ? 0 : $user_id; $site_id = false === $site_id ? 0 : $site_id; $row_id = false === $row_id ? 0 : $row_id; $item_id = false === $item_id ? 0 : $item_id;
		echo '<div class="wrap"><h1>' . esc_html__( 'Legacy commerce review', 'paid-membership' ) . '</h1>';
		echo '<p>' . esc_html__( 'Review one retained record and one verified destination. Existing source records are preserved. History entries are reviewed individually; derived subscriber and lifecycle maps are never copied wholesale.', 'paid-membership' ) . '</p>';
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $request['vwpm_apply'] ) ) {
			$ack = array(); foreach ( array( 'origin_verified', 'terms_verified', 'credit_unit_verified' ) as $name ) { $ack[ $name ] = isset( $request[ $name ] ) && '1' === $request[ $name ]; }
			$result = self::apply( $user_id, $row_id, $site_id, $item_id, $request['snapshot_hash'] ?? '', $request['_wpnonce'] ?? '', $ack );
			echo '<div class="notice ' . ( is_wp_error( $result ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( is_wp_error( $result ) ? $result->get_error_message() : __( 'The reviewed record is assigned. No source record was removed.', 'paid-membership' ) ) . '</p></div>';
		}
		echo '<form method="get"><input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '"><p><label>' . esc_html__( 'User ID', 'paid-membership' ) . ' <input type="number" min="1" name="user_id" value="' . esc_attr( $user_id ) . '"></label> <label>' . esc_html__( 'Target site ID', 'paid-membership' ) . ' <input type="number" min="1" name="site_id" value="' . esc_attr( $site_id ) . '"></label> <label>' . esc_html__( 'Source row ID', 'paid-membership' ) . ' <input type="number" min="1" name="row_id" value="' . esc_attr( $row_id ) . '"></label> <label>' . esc_html__( 'History item ID', 'paid-membership' ) . ' <input type="number" min="0" name="item_id" value="' . esc_attr( $item_id ) . '"></label> ';
		submit_button( __( 'Preview', 'paid-membership' ), 'secondary', '', false ); echo '</p></form>';
		if ( $site_id ) { echo '<p><a href="' . esc_url( network_admin_url( 'site-users.php?id=' . $site_id ) ) . '">' . esc_html__( 'Review target-site members', 'paid-membership' ) . '</a> | <a href="' . esc_url( get_admin_url( $site_id, 'admin.php?page=vwpm-shared-wallets' ) ) . '">' . esc_html__( 'Review this site’s shared wallets', 'paid-membership' ) . '</a></p>'; }
		if ( $user_id && $row_id && $site_id ) {
			$preview = self::preview( $user_id, $row_id, $site_id, $item_id );
			if ( is_wp_error( $preview ) ) { echo '<div class="notice notice-warning"><p>' . esc_html( $preview->get_error_message() ) . '</p></div>'; }
			else {
				echo '<h2>' . esc_html__( 'Concrete changes', 'paid-membership' ) . '</h2><p><strong>' . esc_html( $preview['site_name'] ) . '</strong> — ' . esc_html( $preview['site_url'] ) . ' — ' . esc_html( $preview['credit_unit'] ) . '</p><p><code>' . esc_html( $preview['source']['meta_key'] ) . '</code></p>';
				if ( 'already_adopted' === $preview['status'] ) { echo '<p>' . esc_html__( 'This unchanged source is already assigned to this site. Repeating the review makes no writes.', 'paid-membership' ) . '</p>'; }
				else {
					echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Target user and key', 'paid-membership' ) . '</th><th>' . esc_html__( 'Current value', 'paid-membership' ) . '</th><th>' . esc_html__( 'Proposed value', 'paid-membership' ) . '</th></tr></thead><tbody>';
					foreach ( $preview['changes'] as $change ) { echo '<tr><td>' . esc_html( $change['user_id'] ) . ' <code>' . esc_html( $change['key'] ) . '</code></td><td>' . esc_html( $change['before'] ? self::summary( self::decode( $change['before'][0]['meta_value'] ) ) : __( 'No existing record', 'paid-membership' ) ) . '</td><td>' . esc_html( self::summary( $change['after'] ) ) . '</td></tr>'; }
					echo '</tbody></table><p>' . esc_html__( 'Subscription and membership records retain their recorded billing terms and status. Adoption itself does not renew, charge or change a native user role. Future processing follows the retained terms.', 'paid-membership' ) . '</p>';
					if ( 'manual_marker' === ( $preview['subscription_mode'] ?? '' ) ) { echo '<p>' . esc_html__( 'This is a historical marker-only grant. Adoption retains the reviewed tier and subscriber relationship without creating a paid period, expiration or renewal.', 'paid-membership' ) . '</p>'; }
					if ( ! $preview['database_ready'] ) { echo '<div class="notice notice-warning"><p>' . esc_html__( 'Adoption requires transactional InnoDB user metadata and the target internal-wallet ledger. Ask the database administrator to verify these prerequisites.', 'paid-membership' ) . '</p></div>'; }
					echo '<form method="post">';
					foreach ( array( 'user_id', 'row_id', 'site_id', 'item_id', 'snapshot_hash' ) as $name ) { echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $preview[ $name ] ) . '">'; }
					wp_nonce_field( self::nonce_action( $user_id, $row_id, $site_id, $item_id ) );
					foreach ( array( 'origin_verified' => __( 'I verified this record belongs to this target site and object.', 'paid-membership' ), 'terms_verified' => __( 'I reviewed and accept the recorded billing terms and status.', 'paid-membership' ), 'credit_unit_verified' => __( 'I verified the source and target credit units and any existing target funds.', 'paid-membership' ) ) as $name => $label ) { echo '<p><label><input required type="checkbox" name="' . esc_attr( $name ) . '" value="1"> ' . esc_html( $label ) . '</label></p>'; }
					submit_button( __( 'Apply reviewed adoption', 'paid-membership' ), 'primary', 'vwpm_apply', true, $preview['database_ready'] ? array() : array( 'disabled' => 'disabled' ) ); echo '</form>';
				}
				echo '<details><summary>' . esc_html__( 'Advanced retained source and target details', 'paid-membership' ) . '</summary><pre>' . esc_html( wp_json_encode( array( 'source' => self::decode( $preview['source']['meta_value'] ), 'target_changes' => $preview['changes'], 'target_objects' => $preview['objects'] ), JSON_PRETTY_PRINT ) ) . '</pre></details>';
			}
		}
		if ( $user_id ) { self::render_rows( $user_id, $site_id, $request ); }
		echo '</div>';
	}

	private static function render_rows( $user_id, $site_id, $request ) {
		global $wpdb;
		$page = self::id( $request['legacy_page'] ?? '1' ); $page = $page ? min( $page, 10000 ) : 1; $where = self::legacy_where();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Fixed allowlist and bounded prepared row listing; no metadata payload selected.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT umeta_id,meta_key,LENGTH(meta_value) AS bytes FROM {$wpdb->usermeta} WHERE user_id=%d AND {$where} ORDER BY umeta_id LIMIT 26 OFFSET %d", $user_id, ( $page - 1 ) * 25 ), ARRAY_A );
		if ( ! is_array( $rows ) ) { return; }
		$next = count( $rows ) > 25; $rows = array_slice( $rows, 0, 25 );
		echo '<h2>' . esc_html__( 'Retained source rows', 'paid-membership' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Row ID', 'paid-membership' ) . '</th><th>' . esc_html__( 'Legacy key', 'paid-membership' ) . '</th><th>' . esc_html__( 'Review', 'paid-membership' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) { echo '<tr><td>' . esc_html( $row['umeta_id'] ) . '</td><td><code>' . esc_html( $row['meta_key'] ) . '</code></td><td><a href="' . esc_url( add_query_arg( 'row_id', $row['umeta_id'], self::review_url( $user_id, $site_id ) ) ) . '">' . esc_html__( 'Preview', 'paid-membership' ) . '</a></td></tr>'; }
		echo '</tbody></table><p>';
		if ( $page > 1 ) { echo '<a class="button" href="' . esc_url( add_query_arg( 'legacy_page', $page - 1, self::review_url( $user_id, $site_id ) ) ) . '">' . esc_html__( 'Previous', 'paid-membership' ) . '</a> '; }
		if ( $next ) { echo '<a class="button" href="' . esc_url( add_query_arg( 'legacy_page', $page + 1, self::review_url( $user_id, $site_id ) ) ) . '">' . esc_html__( 'Next', 'paid-membership' ) . '</a>'; }
		echo '</p>';
	}
}
