<?php
/** Site identity for commerce data; legacy network records never supply a fallback. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Commerce_Context {
	const APPROVAL_OPTION = 'vwpm_wallet_approvals_v1';

	public static function register() {
		add_filter( 'get_user_metadata', array( __CLASS__, 'read_meta' ), PHP_INT_MAX, 4 );
		add_filter( 'add_user_metadata', array( __CLASS__, 'add_meta' ), PHP_INT_MAX, 5 );
		add_filter( 'update_user_metadata', array( __CLASS__, 'update_meta' ), PHP_INT_MAX, 5 );
		add_filter( 'delete_user_metadata', array( __CLASS__, 'delete_meta' ), PHP_INT_MAX, 5 );
		add_action( 'pre_get_users', array( __CLASS__, 'user_query' ), PHP_INT_MAX );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 20 );
		add_action( 'admin_notices', array( __CLASS__, 'provider_notice' ) );
	}

	/** Only this documented model and its compatible live reservation are routed. */
	public static function owns_key( $key ) {
		return is_string( $key ) && ( in_array( $key, array( 'micropayments_balance', 'vw_paid_membership', 'vw_client_purchase_list', 'vw_client_subscriptions', 'vw_provider_subscriptions', 'vw_provider_subscribers', 'vwpm_settlement_failure', 'vw_ppv_temp' ), true ) || (bool) preg_match( '/\A(?:vw_client_purchase_|vw_client_subscription_|vwpm_purchase_payment_)[1-9][0-9]*\z/', $key ) );
	}

	/** Public integration contract: no get_user_option() global fallback. */
	public static function key( $key, $site_id = null ) {
		return is_multisite() && self::owns_key( $key ) ? 'vwpm_s' . ( null === $site_id ? get_current_blog_id() : absint( $site_id ) ) . '_' . $key : $key;
	}

	public static function read_meta( $check, $user_id, $key, $single ) {
		if ( ! is_multisite() || ! self::owns_key( $key ) || false === $check ) { return $check; }
		$key = self::key( $key );
		// False is also required by metadata_exists(); [''] would falsely claim existence.
		if ( ! metadata_exists( 'user', $user_id, $key ) ) { return $single ? false : array(); }
		$value = get_metadata_raw( 'user', $user_id, $key, $single );
		return $single ? array( $value ) : $value;
	}

	public static function add_meta( $check, $user_id, $key, $value, $unique ) {
		if ( null !== $check || ! is_multisite() || ! self::owns_key( $key ) ) { return $check; }
		// Core has already unslashed filter values; restore that API input boundary.
		return add_user_meta( $user_id, self::key( $key ), wp_slash( $value ), $unique );
	}

	public static function update_meta( $check, $user_id, $key, $value, $previous ) {
		if ( null !== $check || ! is_multisite() || ! self::owns_key( $key ) ) { return $check; }
		return update_user_meta( $user_id, self::key( $key ), wp_slash( $value ), $previous );
	}

	public static function delete_meta( $check, $user_id, $key, $value, $all ) {
		if ( null !== $check || ! is_multisite() || ! self::owns_key( $key ) ) { return $check; }
		return delete_metadata( 'user', $user_id, self::key( $key ), wp_slash( $value ), $all );
	}

	private static function query_meta( $value ) {
		if ( ! is_array( $value ) ) { return $value; }
		foreach ( $value as $key => $item ) {
			if ( 'key' === $key ) { $value[ $key ] = is_array( $item ) ? array_map( array( __CLASS__, 'key' ), $item ) : self::key( $item ); }
			elseif ( is_array( $item ) ) { $value[ $key ] = self::query_meta( $item ); }
		}
		return $value;
	}

	public static function user_query( $query ) {
		if ( ! is_multisite() ) { return; }
		$key = $query->get( 'meta_key' );
		if ( is_string( $key ) || is_array( $key ) ) { $query->set( 'meta_key', is_array( $key ) ? array_map( array( __CLASS__, 'key' ), $key ) : self::key( $key ) ); }
		$query->set( 'meta_query', self::query_meta( $query->get( 'meta_query' ) ) );
	}

	/** Detect the actual native account model before invoking balance or payment APIs. */
	public static function provider_details( $wallet ) {
		global $wpdb;
		if ( 'MicroPayments' === $wallet ) { return array( 'scope' => 'site', 'account' => self::key( 'micropayments_balance' ), 'ledger' => $wpdb->prefix . 'vw_micropay_transactions' ); }
		if ( 'WooWallet' === $wallet ) {
			$provider = $GLOBALS['woo_wallet'] ?? null;
			if ( ! is_object( $provider ) || ! is_a( $provider, 'Woo_Wallet' ) ) { return array( 'scope' => 'unavailable' ); }
			if ( ! is_callable( array( $provider->wallet ?? null, 'get_currency_mode' ) ) || ! is_callable( array( $provider->wallet, 'resolve_active_currency' ) ) ) { return array( 'scope' => 'unknown' ); }
			$mode = $provider->wallet->get_currency_mode();
			if ( ! in_array( $mode, array( 'single_base', 'per_currency' ), true ) ) { return array( 'scope' => 'unknown' ); }
			$base = class_exists( '\Woo_Wallet_Currency_Manager' ) ? \Woo_Wallet_Currency_Manager::instance()->get_base_currency() : get_option( 'woocommerce_currency', 'USD' );
			if ( ! is_string( $base ) || ! preg_match( '/\A[A-Z]{3}\z/', $base ) ) { return array( 'scope' => 'unknown' ); }
			$currency = 'per_currency' === $mode ? $provider->wallet->resolve_active_currency() : $base;
			if ( ! is_string( $currency ) || ! preg_match( '/\A[A-Z]{3}\z/', $currency ) ) { return array( 'scope' => 'unknown' ); }
			return array( 'scope' => 'network', 'account' => $wpdb->base_prefix . 'woo_wallet_transactions', 'provider' => get_class( $provider ), 'currency_mode' => $mode, 'account_currency' => $currency, 'base_currency' => $base );
		}
		if ( 'MyCred' !== $wallet || ! function_exists( 'mycred' ) || ! function_exists( 'mycred_centralize_log' ) || ! function_exists( 'mycred_get_meta_key' ) ) { return array( 'scope' => 'unavailable' ); }
		try {
			$type = defined( 'MYCRED_DEFAULT_TYPE_KEY' ) ? MYCRED_DEFAULT_TYPE_KEY : 'mycred_default';
			if ( ! is_string( $type ) || ! preg_match( '/\A[A-Za-z0-9_-]{1,100}\z/', $type ) ) { return array( 'scope' => 'unknown' ); }
			if ( ! self::mycred_ready() ) { return array( 'scope' => 'unknown' ); }
			$central = (bool) mycred_centralize_log();
			$settings = mycred( $type );
			$meta = mycred_get_meta_key( $type );
			$prefix = $central ? $wpdb->base_prefix : $wpdb->prefix;
			$expected = $type . ( ! $central && get_current_blog_id() > 1 ? '_' . get_current_blog_id() : '' );
			$log = is_object( $settings ) && is_string( $settings->log_table ?? null ) ? $settings->log_table : '';
			if ( $meta !== $expected || ! in_array( $log, array( $prefix . 'myCRED_log', $prefix . 'mycred_log' ), true ) ) { return array( 'scope' => 'unknown' ); }
			return array( 'scope' => $central ? 'network' : 'site', 'account' => $meta, 'ledger' => $log, 'type' => $type );
		} catch ( \Throwable $error ) { return array( 'scope' => 'unknown' ); }
	}

	public static function provider_scope( $wallet ) { return self::provider_details( $wallet )['scope']; }

	public static function currency_context( $wallet, $details = null ) {
		$options = \VWpaidMembership::getOptions();
		$units = is_string( $options['currency'] ?? null ) ? $options['currency'] : '';
		$details = is_array( $details ) ? $details : self::provider_details( $wallet );
		$native = 'WooWallet' === $wallet ? ( $details['account_currency'] ?? '' ) : ( 'MyCred' === $wallet ? ( $details['type'] ?? '' ) : $units );
		return array( 'site_units' => $units, 'provider_units' => is_string( $native ) ? $native : '' );
	}

	private static function identity( $wallet ) {
		$details = self::provider_details( $wallet );
		return array( 'site_id' => get_current_blog_id(), 'wallet' => $wallet, 'currency' => self::currency_context( $wallet, $details ), 'provider' => $details );
	}

	/** Native myCred balance APIs require its configured point-type registry. */
	private static function mycred_ready() {
		$type = defined( 'MYCRED_DEFAULT_TYPE_KEY' ) ? MYCRED_DEFAULT_TYPE_KEY : 'mycred_default';
		return is_string( $type ) && is_array( $GLOBALS['mycred_types'] ?? null ) && array_key_exists( $type, $GLOBALS['mycred_types'] );
	}

	/** Validate stored container shapes before any nested access or assignment. */
	private static function approval_records( $wallet ) {
		$records = get_network_option( get_current_network_id(), self::APPROVAL_OPTION, array() );
		$site_id = get_current_blog_id();
		if ( ! is_array( $records ) || ( array_key_exists( $site_id, $records ) && ( ! is_array( $records[ $site_id ] ) || ( array_key_exists( $wallet, $records[ $site_id ] ) && ! is_array( $records[ $site_id ][ $wallet ] ) ) ) ) ) {
			return new \WP_Error( 'vwpm_scope_records', __( 'The wallet approval records need administrator review.', 'paid-membership' ) );
		}
		return $records;
	}

	public static function provider_allowed( $wallet ) {
		if ( ! is_multisite() ) { return 'MyCred' !== $wallet || self::mycred_ready(); }
		$scope = self::provider_scope( $wallet );
		if ( 'site' === $scope ) { return true; }
		if ( 'network' !== $scope ) { return false; }
		$records = self::approval_records( $wallet );
		if ( is_wp_error( $records ) ) { return false; }
		$record = $records[ get_current_blog_id() ][ $wallet ] ?? null;
		return is_array( $record ) && true === ( $record['approved'] ?? false ) && ( $record['identity'] ?? null ) === self::identity( $wallet );
	}

	public static function provider_approval_preview( $wallet ) {
		if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) || ! in_array( $wallet, array( 'MyCred', 'WooWallet' ), true ) ) { return new \WP_Error( 'vwpm_scope_permission', __( 'Network administrator permission is required.', 'paid-membership' ) ); }
		$records = self::approval_records( $wallet );
		if ( is_wp_error( $records ) ) { return $records; }
		$identity = self::identity( $wallet );
		$record = $records[ get_current_blog_id() ][ $wallet ] ?? null;
		return array( 'identity' => $identity, 'current' => $record, 'snapshot' => wp_hash( wp_json_encode( array( $identity, $record ) ) ), 'allowed' => self::provider_allowed( $wallet ) );
	}

	public static function set_provider_approval( $site_id, $wallet, $currency, $approved, $expected_hash, $nonce ) {
		if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) || ! is_int( $site_id ) || $site_id !== get_current_blog_id() || ! is_string( $wallet ) || ! in_array( $wallet, array( 'MyCred', 'WooWallet' ), true ) || ! is_bool( $approved ) || ! is_string( $expected_hash ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_approval_' . $site_id . '_' . $wallet ) ) { return new \WP_Error( 'vwpm_scope_permission', __( 'The wallet approval request could not be verified.', 'paid-membership' ) ); }
		$lock = \VWpaidMembership::financial_lock( 'provider-approval-registry', true );
		if ( ! $lock ) { return new \WP_Error( 'vwpm_scope_busy', __( 'Another wallet review is running. Please try again.', 'paid-membership' ) ); }
		try {
			$network = get_current_network_id();
			wp_cache_delete( $network . ':' . self::APPROVAL_OPTION, 'site-options' );
			$preview = self::provider_approval_preview( $wallet );
			if ( is_wp_error( $preview ) ) { return $preview; }
			if ( ! hash_equals( $preview['snapshot'], $expected_hash ) || $currency !== $preview['identity']['currency'] ) { return new \WP_Error( 'vwpm_scope_stale', __( 'The wallet settings changed. Review the current details before saving.', 'paid-membership' ) ); }
			if ( $approved && 'network' !== $preview['identity']['provider']['scope'] ) { return new \WP_Error( 'vwpm_scope_unknown', __( 'Only a confirmed network-shared wallet can receive this approval.', 'paid-membership' ) ); }
			$records = self::approval_records( $wallet );
			if ( is_wp_error( $records ) ) { return $records; }
			$records[ $site_id ][ $wallet ] = array( 'approved' => $approved, 'identity' => $preview['identity'], 'reviewed_by' => get_current_user_id(), 'reviewed_at' => time() );
			if ( ! update_network_option( $network, self::APPROVAL_OPTION, $records ) ) { return new \WP_Error( 'vwpm_scope_save', __( 'The wallet approval could not be saved.', 'paid-membership' ) ); }
			return true;
		} finally { \VWpaidMembership::financial_unlock( $lock ); }
	}

	public static function admin_menu() {
		if ( is_multisite() ) { add_submenu_page( 'paid-membership', __( 'Shared wallet review', 'paid-membership' ), __( 'Shared wallets', 'paid-membership' ), 'manage_network_options', 'vwpm-shared-wallets', array( __CLASS__, 'approval_page' ) ); }
	}

	public static function provider_notice() {
		if ( ! is_multisite() || ! current_user_can( 'manage_options' ) ) { return; }
		$options = \VWpaidMembership::getOptions();
		foreach ( array_unique( array( $options['wallet'] ?? 'MicroPayments', $options['wallet2'] ?? '' ) ) as $wallet ) {
			if ( in_array( $wallet, array( 'MyCred', 'WooWallet' ), true ) && ! self::provider_allowed( $wallet ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'The configured wallet needs a network administrator to review its account scope before MicroPayments can use it.', 'paid-membership' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=vwpm-shared-wallets' ) ) . '">' . esc_html__( 'Review shared wallets', 'paid-membership' ) . '</a></p></div>';
				return;
			}
		}
	}

	/** Review runs on the selected site's native admin bootstrap, not switch_to_blog caches. */
	public static function approval_page() {
		if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) ) { wp_die( esc_html__( 'Network administrator permission is required.', 'paid-membership' ) ); }
		$wallet = isset( $_GET['wallet'] ) && is_string( $_GET['wallet'] ) && 'MyCred' === $_GET['wallet'] ? 'MyCred' : 'WooWallet'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted tab.
		$preview = self::provider_approval_preview( $wallet );
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Strict method dispatch; action authorization below.
			$data = wp_unslash( $_POST );
			$approved = isset( $data['shared_funding'] ) && '1' === $data['shared_funding'];
			$result = self::set_provider_approval( get_current_blog_id(), $wallet, is_wp_error( $preview ) ? array() : $preview['identity']['currency'], $approved, is_string( $data['snapshot'] ?? null ) ? $data['snapshot'] : '', is_string( $data['_wpnonce'] ?? null ) ? $data['_wpnonce'] : '' );
			if ( is_wp_error( $result ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>'; }
			else { echo '<div class="notice notice-success"><p>' . esc_html__( 'The shared wallet decision was saved.', 'paid-membership' ) . '</p></div>'; }
			$preview = self::provider_approval_preview( $wallet );
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Shared wallet review', 'paid-membership' ) . '</h1><nav class="nav-tab-wrapper">';
		foreach ( array( 'WooWallet' => 'TeraWallet', 'MyCred' => 'myCred' ) as $key => $label ) { echo '<a class="nav-tab' . ( $wallet === $key ? ' nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( 'wallet', $key, admin_url( 'admin.php?page=vwpm-shared-wallets' ) ) ) . '">' . esc_html( $label ) . '</a>'; }
		echo '</nav><p>' . esc_html__( 'Commerce and internal balances belong to this site. A native shared wallet can fund separate site purchases only after this network administrator review. The provider configuration is retained.', 'paid-membership' ) . '</p>';
		if ( is_wp_error( $preview ) ) { echo '<p>' . esc_html( $preview->get_error_message() ) . '</p></div>'; return; }
		$identity = $preview['identity'];
		echo '<h2>' . esc_html( get_bloginfo( 'name' ) ) . '</h2><p>' . esc_html( $wallet ) . ' — ' . esc_html( $identity['currency']['site_units'] ) . ' / ' . esc_html( $identity['currency']['provider_units'] ) . '</p>';
		echo '<details><summary>' . esc_html__( 'Provider account details', 'paid-membership' ) . '</summary><pre>' . esc_html( wp_json_encode( $identity['provider'], JSON_PRETTY_PRINT ) ) . '</pre></details>';
		$confirmed = 'network' === $identity['provider']['scope'];
		if ( 'site' === $identity['provider']['scope'] ) { echo '<p>' . esc_html__( 'This provider account is site-specific and does not need shared-funding approval.', 'paid-membership' ) . '</p>'; }
		elseif ( ! $confirmed ) { echo '<p>' . esc_html__( 'The native provider is unavailable or its account scope could not be confirmed. Open this page on the site where the provider is active and review its native settings.', 'paid-membership' ) . '</p>'; }
		else { echo '<p>' . esc_html__( 'This provider uses a shared network account. Approval allows this site to read and spend that shared account in the displayed units; purchases and subscriptions remain site-specific.', 'paid-membership' ) . '</p>'; }
		if ( ! $confirmed && true !== ( $preview['current']['approved'] ?? false ) ) { echo '</div>'; return; }
		if ( ! $confirmed ) { echo '<p>' . esc_html__( 'Save this decision to revoke the previous approval. A new approval requires a confirmed shared account.', 'paid-membership' ) . '</p>'; }
		echo '<form method="post">';
		wp_nonce_field( 'vwpm_wallet_approval_' . get_current_blog_id() . '_' . $wallet );
		echo '<input type="hidden" name="snapshot" value="' . esc_attr( $preview['snapshot'] ) . '"><p><label><input type="checkbox" name="shared_funding" value="1"' . checked( $confirmed && $preview['allowed'], true, false ) . disabled( $confirmed, false, false ) . '> ' . esc_html__( 'Allow this site to use the confirmed shared wallet and its displayed credit units.', 'paid-membership' ) . '</label></p>';
		submit_button( __( 'Save shared wallet decision', 'paid-membership' ) );
		echo '</form></div>';
	}
}
