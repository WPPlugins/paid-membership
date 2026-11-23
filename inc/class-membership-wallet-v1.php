<?php
/** Opt-in site-plan funding from the native, site-local wallet. No role projection. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Wallet_Memberships_V1 {
 const OPTION = 'vwpm_wallet_memberships_v1';
 const KEY = '_vwpm_wallet_membership_key_v1';
 const TICK = 'vwpm_wallet_membership_tick_v1';
 const BATCH = 'vwpm_wallet_membership_batch_v1';
 const DUE = 'vwpm_wallet_membership_due_v1';
 const TYPE = 'site_membership_wallet_v1';
 private static $ledger_cache = array();

 public static function boot() {
  add_action( 'init', array( __CLASS__, 'schedule' ) );
  add_action( self::TICK, array( __CLASS__, 'tick' ) );
  add_action( self::BATCH, array( __CLASS__, 'batch' ) );
  add_action( self::DUE, array( __CLASS__, 'due' ) );
  add_action( 'deleted_user', array( __CLASS__, 'clear_due' ) );
  add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
  add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
  register_deactivation_hook( dirname( __DIR__ ) . '/paid-membership.php', array( __CLASS__, 'deactivate' ) );
 }
 public static function defaults() {
  // English storage defaults; translate only when displayed or sent.
  return array( 'schema' => 1, 'enabled' => false, 'warnings' => true, 'email' => false, 'lead' => 7, 'funding_page' => 0, 'account_page' => 0, 'subject' => 'Wallet funds needed for {plan_name}', 'warning_text' => 'Your wallet needs {shortfall} {currency} more for the next {plan_name} renewal due on {renewal_date}. Add funds to avoid an access gap.', 'message' => 'Your {plan_name} membership is due for wallet renewal on {renewal_date}. The renewal costs {amount} {currency}; your current balance is {balance} {currency}. Please add at least {shortfall} {currency}: {funding_url}. Manage or stop future wallet funding: {account_url}. A reminder does not reserve funds or extend access.', 'offers' => array(), 'network_epoch' => '' );
 }
 private static function error( $message = '' ) {
  return new \WP_Error( 'vwpm_wallet_membership', $message ?: __( 'Wallet funding could not be verified. Review your membership history or contact the site administrator before trying again.', 'paid-membership' ) );
 }
 public static function config() {
  $v = get_option( self::OPTION, false ); if ( false === $v ) { return self::defaults(); }
  if ( ! is_array( $v ) || 1 !== ( $v['schema'] ?? null ) || count( $v ) !== count( self::defaults() ) || ! is_bool( $v['enabled'] ?? null ) || ! is_bool( $v['warnings'] ?? null ) || ! is_bool( $v['email'] ?? null ) || ! is_int( $v['lead'] ?? null ) || $v['lead'] < 0 || $v['lead'] > 30 || ! is_int( $v['funding_page'] ?? null ) || $v['funding_page'] < 0 || ! is_int( $v['account_page'] ?? null ) || $v['account_page'] < 0 || ! is_string( $v['subject'] ?? null ) || strlen( $v['subject'] ) > 640 || preg_match( '/[\r\n]/', $v['subject'] ) || ! is_string( $v['message'] ?? null ) || strlen( $v['message'] ) > 8000 || ! is_array( $v['offers'] ?? null ) || count( $v['offers'] ) > 20 ) { return self::error(); }
  if ( ! is_string( $v['warning_text'] ?? null ) || strlen( $v['warning_text'] ) > 4000 || ! is_string( $v['network_epoch'] ?? null ) ) { return self::error(); }
  foreach ( $v['offers'] as $id => $offer ) { if ( ! Site_Memberships::uuid( $id ) || ! is_array( $offer ) || 2 !== count( $offer ) || ! is_bool( $offer['enabled'] ?? null ) || ! is_int( $offer['price'] ?? null ) || $offer['price'] < 1 || $offer['price'] > 9999999999 ) { return self::error(); } }
  return $v;
 }
 public static function key() { return 'vwpm_wallet_memberships_' . get_current_blog_id() . '_v1'; }
 public static function enabled( $config = null ) { $c = $config ?: self::config(); return ! is_wp_error( $c ) && $c['enabled'] && ( ! is_multisite() || $c['network_epoch'] === get_site_option( 'vwpm_wallet_membership_network_epoch_v1', '' ) ); }
 public static function actor( $id ) { return is_int( $id ) && $id > 0 && get_userdata( $id ) && user_can( $id, 'read' ) && ( ! is_multisite() || is_user_member_of_blog( $id ) ); }
 public static function native() {
  return self::actor( get_current_user_id() ) && (int) wp_validate_auth_cookie( '', 'logged_in' ) === get_current_user_id() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ( ! is_callable( array( '\\VWSM_Change_Review', 'native_session' ) ) || \VWSM_Change_Review::native_session() );
 }
 /** Decimal strings become exact integer cents; never coerce arrays, exponents or malformed balances. */
 public static function minor( $value ) {
  if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) { return false; }
  $value = (string) $value;
  if ( ! preg_match( '/^(0|[1-9][0-9]{0,7})(?:\.([0-9]{1,2}))?$/D', $value, $m ) ) { return false; }
  return (int) $m[1] * 100 + (int) str_pad( $m[2] ?? '', 2, '0' );
 }
 public static function amount( $minor ) { return number_format( $minor / 100, 2, '.', '' ); }
 private static function secret() { $k = get_option( self::KEY, false ); return is_string( $k ) && preg_match( '/^[a-f0-9]{64}$/D', $k ) ? $k : false; }
 private static function sign( $data ) { $key = self::secret(); $json = wp_json_encode( $data ); return $key && is_string( $json ) ? hash_hmac( 'sha256', $json, $key . ':wallet-memberships-v1' ) : ''; }
 private static function state_signature( $uid, $state ) { unset( $state['signature'] ); $json = wp_json_encode( $state ); $key = self::secret(); return $key && is_string( $json ) ? hash_hmac( 'sha256', get_current_blog_id() . ':' . $uid . ':' . $json, $key . ':wallet-state-v1' ) : ''; }
 private static function event( $uid, $agreement ) {
  $h = hash_hmac( 'sha256', get_current_blog_id() . ':' . $uid . ':' . $agreement['id'] . ':' . $agreement['due'], self::secret() . ':wallet-cycle-v1' );
  return substr( $h, 0, 8 ) . '-' . substr( $h, 8, 4 ) . '-4' . substr( $h, 13, 3 ) . '-' . dechex( ( hexdec( $h[16] ) & 3 ) | 8 ) . substr( $h, 17, 3 ) . '-' . substr( $h, 20, 12 );
 }
 private static function state( $uid ) {
  $rows = get_user_meta( $uid, self::key(), false );
  if ( ! $rows ) { return array( 'schema' => 1, 'revision' => 0, 'agreements' => array(), 'sources' => array(), 'signature' => '' ); }
  $v = $rows[0];
  if ( 1 !== count( $rows ) || ! is_array( $v ) || 5 !== count( $v ) || 1 !== ( $v['schema'] ?? null ) || ! is_int( $v['revision'] ?? null ) || $v['revision'] < 1 || ! is_array( $v['agreements'] ?? null ) || count( $v['agreements'] ) > 20 || ! is_array( $v['sources'] ?? null ) || count( $v['sources'] ) > 500 || ! is_string( $v['signature'] ?? null ) || ! self::state_signature( $uid, $v ) || ! hash_equals( self::state_signature( $uid, $v ), $v['signature'] ) ) { return self::error(); }
  foreach ( $v['agreements'] as $plan => $a ) {
   if ( ! Site_Memberships::uuid( $plan ) || ! is_array( $a ) || ! Site_Memberships::uuid( $a['id'] ?? null ) || ! is_int( $a['due'] ?? null ) || ! is_int( $a['price'] ?? null ) || $a['price'] < 1 || ! is_int( $a['days'] ?? null ) || $a['days'] < 1 || $a['days'] > 3650 || ! is_string( $a['currency'] ?? null ) || ! is_string( $a['label'] ?? null ) || ! is_string( $a['policy'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $a['policy'] ) || ! is_array( $a['seed'] ?? null ) || ! is_bool( $a['emails'] ?? null ) || ! is_int( $a['consented'] ?? null ) || ! in_array( $a['status'] ?? null, array( 'enabled', 'low_balance', 'cancelled', 'processing', 'review' ), true ) || ! is_string( $a['event'] ?? null ) || ( '' !== $a['event'] && ! Site_Memberships::uuid( $a['event'] ) ) || ! is_array( $a['reminder'] ?? null ) ) { return self::error(); }
  }
  return $v;
 }
 public static function own() { return self::actor( get_current_user_id() ) ? self::state( get_current_user_id() ) : self::error(); }
 /** Read permission only; this contract never enrolls, checks due payments or retries a provider. */
 public static function health_allowed( $uid ) {
  return self::actor( get_current_user_id() ) && self::actor( $uid ) && ( $uid === get_current_user_id() || ( self::native() && current_user_can( 'manage_options' ) && current_user_can( 'edit_user', $uid ) ) );
 }
 /** Financial evidence is native-administrator only, including inspection of one's own account. */
 public static function reconciliation_allowed( $uid ) { return self::native() && current_user_can( 'manage_options' ) && self::actor( $uid ) && current_user_can( 'edit_user', $uid ); }
 /** Internal read contract: verified projections, never raw envelopes, signatures or signing keys. */
 public static function reconciliation_records_v1( $uid ) {
  if ( ! self::reconciliation_allowed( $uid ) ) { return self::error(); }
  $state = self::state( $uid ); $valid = ! is_wp_error( $state ); $intents = array(); $unreferenced = 0;
  if ( $valid ) { foreach ( $state['agreements'] as $plan => $a ) {
   if ( '' === $a['event'] ) { if ( in_array( $a['status'], array( 'processing', 'review' ), true ) ) { ++$unreferenced; } continue; }
   $seed = array( 'kind' => in_array( $a['seed']['kind'] ?? null, array( 'woo', 'wallet' ), true ) ? $a['seed']['kind'] : 'unknown', 'verified' => false );
   if ( 'woo' === $seed['kind'] && is_int( $a['seed']['order'] ?? null ) && $a['seed']['order'] > 0 && is_int( $a['seed']['item'] ?? null ) && $a['seed']['item'] > 0 ) { $seed['order'] = $a['seed']['order']; $seed['item'] = $a['seed']['item']; }
   $seed['available'] = 'woo' !== $seed['kind'] || function_exists( 'wc_get_order' );
   if ( $seed['available'] ) { $seed['verified'] = self::seed_valid( $uid, $plan, $state, $a['seed'] ); }
   $intents[] = array( 'event' => $a['event'], 'plan' => $plan, 'consent' => $a['id'], 'label' => $a['label'], 'price' => $a['price'], 'currency' => $a['currency'], 'days' => $a['days'], 'due' => $a['due'], 'status' => $a['status'], 'derived_reference_matches' => hash_equals( self::event( $uid, $a ), $a['event'] ), 'seed' => $seed );
  } }
  $raw = $valid ? $state : self::paid_state( $uid ); $sources = array(); $invalid = array();
  foreach ( $raw['sources'] ?? array() as $event => $signed ) {
   $data = self::source_data( $signed, $uid );
   if ( $data && $event === $data['event'] ) {
    $receipt = self::receipt_data( $signed['receipt_v1'] ?? null, $data );
    $sources[] = $data + array( 'receipt' => $receipt, 'receipt_status' => ! array_key_exists( 'receipt_v1', $signed ) ? 'legacy' : ( $receipt ? 'verified' : 'invalid' ) );
   }
   elseif ( Site_Memberships::uuid( $event ) ) { $invalid[] = $event; }
  }
  return array( 'envelope_verified' => $valid, 'intents' => $intents, 'sources' => $sources, 'invalid_sources' => $invalid, 'unreferenced_holds' => $unreferenced );
 }
 /** Versioned read-only projection, excluding signing keys, raw consent and provider credentials. */
 public static function health_v1( $uid ) {
  if ( ! self::health_allowed( $uid ) ) { return self::error(); }
  $s = self::state( $uid ); if ( is_wp_error( $s ) ) { return self::error(); }
  $c = self::config(); $balance = self::balance( $uid ); $ready = self::database_ready(); $now = time(); $rows = array(); $seeds = array(); $best = array();
  // Validate each retained native source once, rather than once per agreement.
  $remember = static function( $plan, $seed, $current ) use ( &$seeds, &$best ) { $seeds[ $plan ][] = $seed; if ( $current && $seed['ends'] > ( $best[ $plan ]['ends'] ?? 0 ) ) { $best[ $plan ] = $seed; } };
  $records = get_user_meta( $uid, Site_Memberships::key(), true );
  if ( is_array( $records ) && count( $records ) <= 500 ) { foreach ( $records as $r ) {
   if ( ! is_array( $r ) || ! Site_Memberships::uuid( $r['plan'] ?? null ) ) { continue; }
   $status = Membership_Woo::status( $r, $uid );
   if ( in_array( $status, array( 'active', 'expired' ), true ) ) { $remember( $r['plan'], array( 'kind' => 'woo', 'order' => $r['order'], 'item' => $r['item'], 'ends' => $r['ends'] ), 'active' === $status ); }
  } }
  foreach ( self::verified_sources( $uid, $s, false ) as $r ) { $remember( $r['plan'], array( 'kind' => 'wallet', 'event' => $r['event'], 'ends' => $r['ends'] ), $r['starts'] <= $now && $r['ends'] > $now ); }
  foreach ( $s['agreements'] as $plan => $a ) {
   $seed = $best[ $plan ] ?? null; $due = max( $a['due'], $seed['ends'] ?? 0 );
   $held = in_array( $a['status'], array( 'processing', 'review' ), true ) || '' !== $a['event'];
   if ( $held ) { $status = 'held'; }
   elseif ( 'cancelled' === $a['status'] ) { $status = 'stopped'; }
   elseif ( is_wp_error( $c ) || ! self::enabled( $c ) ) { $status = 'service_paused'; }
   elseif ( ! self::matches( $a, self::offer( $plan ) ) || ! in_array( $a['seed'], $seeds[ $plan ] ?? array(), true ) ) { $status = 'offer_paused'; }
   elseif ( ! $ready || false === $balance ) { $status = 'requirements'; }
   elseif ( count( $s['sources'] ) >= 500 ) { $status = 'history_review'; }
   elseif ( $balance < $a['price'] ) { $status = 'needs_funds'; }
   else { $status = $due <= $now ? 'due' : 'upcoming'; }
   $reminder = $a['reminder']; $mail = 'not_requested';
   if ( $a['emails'] ) {
    $mail = is_wp_error( $c ) || ! $c['email'] || ! self::enabled( $c ) ? 'paused' : 'requested';
    if ( ( $reminder['cycle'] ?? null ) === $due && in_array( $reminder['state'] ?? null, array( 'sending', 'sent', 'failed' ), true ) ) { $mail = $reminder['state']; }
   }
   $rows[] = array( 'plan' => $plan, 'label' => $a['label'], 'price' => $a['price'], 'currency' => $a['currency'], 'days' => $a['days'], 'status' => $status, 'due' => $due, 'captured_due' => $a['due'], 'paid_through' => $seed['ends'] ?? 0, 'shortfall' => false === $balance ? null : max( 0, $a['price'] - $balance ), 'reminder' => $mail, 'reference' => $held ? $a['event'] : '' );
  }
  return array( 'schema' => 1, 'checked_at' => $now, 'service_enabled' => self::enabled( $c ), 'next_check' => wp_next_scheduled( self::TICK ) ?: 0, 'next_due_check' => wp_next_scheduled( self::DUE, array( $uid ) ) ?: 0, 'balance' => false === $balance ? null : $balance, 'currency' => self::unit() ?: '', 'agreements' => $rows );
 }
 private static function put( $uid, $next, $old ) {
  $next['revision'] = $old['revision'] + 1;
  $next['signature'] = self::state_signature( $uid, $next ); if ( ! $next['signature'] ) { return false; }
  return 0 === $old['revision'] ? (bool) add_user_meta( $uid, self::key(), wp_slash( $next ), true ) : (bool) update_user_meta( $uid, self::key(), wp_slash( $next ), $old );
 }
 public static function unit() {
  $o = \VWpaidMembership::getOptions(); $unit = $o['currency'] ?? null;
  return 'MicroPayments' === ( $o['wallet'] ?? '' ) && Commerce_Context::provider_allowed( 'MicroPayments' ) && is_string( $unit ) && '' !== trim( $unit ) && strlen( $unit ) <= 20 && sanitize_text_field( $unit ) === $unit ? $unit : false;
 }
 public static function balance( $uid ) { return self::minor( get_user_meta( $uid, 'micropayments_balance', true ) ?: '0' ); }
 /** Only the first native transactional adapter is qualified; other wallets stay independent. */
 public static function database_ready() {
  global $wpdb;
  if ( 'wpdb' !== get_class( $wpdb ) || wp_using_ext_object_cache() || ! self::unit() ) { return false; }
  $tables = array_unique( array( $wpdb->users, $wpdb->usermeta, $wpdb->options, $wpdb->prefix . 'vw_micropay_transactions' ) );
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Read-only engine check over fixed native table names, supplied as prepared values.
  $engines = $wpdb->get_col( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . implode( ',', array_fill( 0, count( $tables ), '%s' ) ) . ')', $tables ) );
  return count( $engines ) === count( $tables ) && ! array_filter( $engines, static function( $v ) { return 'innodb' !== strtolower( (string) $v ); } );
 }
 public static function offer( $plan ) {
  $c = self::config(); $p = Site_Memberships::plan( $plan ); $unit = self::unit();
  if ( ! self::enabled( $c ) || ! self::secret() || ! $p || ! $p['active'] || ! $unit || empty( $c['offers'][ $plan ]['enabled'] ) ) { return false; }
  $v = array( 'plan' => $plan, 'price' => $c['offers'][ $plan ]['price'], 'days' => $p['days'], 'label' => $p['label'], 'currency' => $unit );
  $v['policy'] = hash( 'sha256', wp_json_encode( $v ) ); return $v;
 }
 /** Read only this user's captured Woo records, with the native source/refund validator. */
 private static function woo_sources( $uid, $plan, $current = true ) {
  $rows = get_user_meta( $uid, Site_Memberships::key(), true ); $out = array();
  if ( ! is_array( $rows ) || count( $rows ) > 500 ) { return $out; }
  foreach ( $rows as $r ) {
   if ( ! is_array( $r ) || ( $r['plan'] ?? null ) !== $plan ) { continue; }
   $status = Membership_Woo::status( $r, $uid );
   if ( 'active' === $status || ( ! $current && 'expired' === $status ) ) { $out[] = array( 'kind' => 'woo', 'order' => $r['order'], 'item' => $r['item'], 'ends' => $r['ends'] ); }
  }
  return $out;
 }
 private static function source_data( $signed, $uid ) {
  $d = is_array( $signed ) ? ( $signed['data'] ?? null ) : null;
  if ( ! is_array( $d ) || 13 !== count( $d ) || 1 !== ( $d['schema'] ?? null ) || get_current_blog_id() !== ( $d['site'] ?? null ) || $uid !== ( $d['user'] ?? null ) || ! Site_Memberships::uuid( $d['plan'] ?? null ) || ! Site_Memberships::uuid( $d['event'] ?? null ) || ! Site_Memberships::uuid( $d['consent'] ?? null ) || ! is_int( $d['price'] ?? null ) || $d['price'] < 1 || $d['price'] > 9999999999 || ! is_int( $d['days'] ?? null ) || $d['days'] < 1 || $d['days'] > 3650 || ! is_int( $d['starts'] ?? null ) || ! is_int( $d['ends'] ?? null ) || $d['ends'] !== $d['starts'] + $d['days'] * DAY_IN_SECONDS || ! is_int( $d['transaction'] ?? null ) || $d['transaction'] < 1 || ! is_string( $d['currency'] ?? null ) || strlen( $d['currency'] ) > 20 || ! is_string( $d['label'] ?? null ) || strlen( $d['label'] ) > 480 || ! is_string( $signed['signature'] ?? null ) || ! self::sign( $d ) || ! hash_equals( self::sign( $d ), $signed['signature'] ) ) { return false; }
  return $d;
 }
 /** Additive audit receipt. Access continues to validate the unchanged thirteen-field paid source. */
 private static function receipt_signature( $data ) { $key = self::secret(); return $key ? hash_hmac( 'sha256', wp_json_encode( $data ), $key . ':wallet-structured-receipt-v1' ) : ''; }
 private static function receipt_data( $signed, $source ) {
  $d = is_array( $signed ) ? ( $signed['data'] ?? null ) : null;
  if ( ! is_array( $d ) || 9 !== count( $d ) || 1 !== ( $d['schema'] ?? null ) || 'native_wallet_renewal' !== ( $d['adapter'] ?? null ) || ( $d['cycle'] ?? null ) !== $source['event'] || ( $d['paid'] ?? null ) !== $source || ! is_int( $d['due'] ?? null ) || $d['due'] < 1 || ! is_int( $d['intent_revision'] ?? null ) || $d['intent_revision'] < 1 || ! is_int( $d['consented'] ?? null ) || $d['consented'] < 1 || ! is_string( $d['policy'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $d['policy'] ) || ! is_array( $d['seed'] ?? null ) || ! is_string( $signed['signature'] ?? null ) || ! self::receipt_signature( $d ) || ! hash_equals( self::receipt_signature( $d ), $signed['signature'] ) ) { return false; }
  $seed = $d['seed'];
  if ( ( $seed['ends'] ?? null ) !== $d['due'] ) { return false; }
  if ( 'woo' === ( $seed['kind'] ?? null ) && 4 === count( $seed ) && is_int( $seed['order'] ?? null ) && $seed['order'] > 0 && is_int( $seed['item'] ?? null ) && $seed['item'] > 0 ) { return $d; }
  if ( 'wallet' === ( $seed['kind'] ?? null ) && 3 === count( $seed ) && Site_Memberships::uuid( $seed['event'] ?? null ) ) { return $d; }
  return false;
 }
 private static function verified_sources( $uid, $state, $current = true ) {
  if ( is_wp_error( $state ) ) { return array(); } $candidates = array(); $now = time();
  foreach ( $state['sources'] as $event => $signed ) {
   $d = self::source_data( $signed, $uid );
   if ( $d && $event === $d['event'] && ( ! $current || ( $d['starts'] <= $now && $d['ends'] > $now ) ) ) { $candidates[] = $d; }
  }
  if ( ! $candidates ) { return array(); }
  global $wpdb; $ids = array_values( array_unique( array_column( $candidates, 'transaction' ) ) ); sort( $ids, SORT_NUMERIC );
  $cache = get_current_blog_id() . ':' . $uid . ':' . \VWpaidMembership::transaction_cache_version() . ':' . implode( ',', $ids );
  if ( ! isset( self::$ledger_cache[ $cache ] ) ) {
   $rows = array();
   foreach ( array_chunk( $ids, 100 ) as $part ) {
    $args = array_merge( array( $wpdb->prefix . 'vw_micropay_transactions', $uid, get_current_blog_id() ), $part );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared source/actor/site and a fixed native ledger identifier, at most 100 IDs per query.
    $found = $wpdb->get_results( $wpdb->prepare( 'SELECT transaction_id,user_id,blog_id,type,amount,currency FROM %i WHERE user_id=%d AND blog_id=%d AND transaction_id IN (' . implode( ',', array_fill( 0, count( $part ), '%d' ) ) . ')', $args ), ARRAY_A );
    foreach ( $found ?: array() as $r ) { $rows[ (int) $r['transaction_id'] ] = $r; }
   }
   self::$ledger_cache[ $cache ] = $rows;
  }
  return array_values( array_filter( $candidates, static function( $d ) use ( $cache ) { $r = self::$ledger_cache[ $cache ][ $d['transaction'] ] ?? null; return $r && self::TYPE === $r['type'] && $d['currency'] === $r['currency'] && is_string( $r['amount'] ) && str_starts_with( $r['amount'], '-' ) && self::minor( substr( $r['amount'], 1 ) ) === $d['price']; } ) );
 }
 public static function active_sources_v1() {
  $uid = get_current_user_id(); if ( ! self::actor( $uid ) ) { return array(); }
  $s = self::paid_state( $uid );
  return array_map( static function( $d ) { return array( 'plan' => $d['plan'], 'starts' => $d['starts'], 'ends' => $d['ends'] ); }, self::verified_sources( $uid, $s ) );
 }
 private static function paid_state( $uid ) {
  $s = self::state( $uid );
  // Future consent fails closed; independently signed ledger-bound paid terms remain readable.
  if ( is_wp_error( $s ) ) { $raw = get_user_meta( $uid, self::key(), false ); return array( 'sources' => 1 === count( $raw ) && is_array( $raw[0] ) && is_array( $raw[0]['sources'] ?? null ) && count( $raw[0]['sources'] ) <= 500 ? $raw[0]['sources'] : array(), 'agreements' => array() ); }
  return $s;
 }
 public static function own_sources() { $uid = get_current_user_id(); return self::actor( $uid ) ? self::verified_sources( $uid, self::paid_state( $uid ), false ) : array(); }
 private static function best_seed( $uid, $plan, $state ) {
  $seeds = self::woo_sources( $uid, $plan );
  foreach ( self::verified_sources( $uid, $state ) as $r ) { if ( $r['plan'] === $plan ) { $seeds[] = array( 'kind' => 'wallet', 'event' => $r['event'], 'ends' => $r['ends'] ); } }
  usort( $seeds, static function( $a, $b ) { return $b['ends'] <=> $a['ends']; } ); return $seeds[0] ?? false;
 }
 public static function can_enroll( $plan ) { $uid = get_current_user_id(); $s = self::actor( $uid ) ? self::state( $uid ) : self::error(); return ! is_wp_error( $s ) && self::offer( $plan ) && self::best_seed( $uid, $plan, $s ) && empty( $s['agreements'][ $plan ]['event'] ); }
 public static function own_offer_matches( $plan, $a ) { $uid = get_current_user_id(); $s = self::state( $uid ); return self::actor( $uid ) && ! is_wp_error( $s ) && self::matches( $a, self::offer( $plan ) ) && self::seed_valid( $uid, $plan, $s, $a['seed'] ) && self::database_ready(); }
 private static function seed_valid( $uid, $plan, $state, $seed ) {
  if ( 'woo' === ( $seed['kind'] ?? null ) ) { foreach ( self::woo_sources( $uid, $plan, false ) as $r ) { if ( $r === $seed ) { return true; } } }
  if ( 'wallet' === ( $seed['kind'] ?? null ) ) { foreach ( self::verified_sources( $uid, $state, false ) as $r ) { if ( $r['event'] === ( $seed['event'] ?? null ) && $r['plan'] === $plan && $r['ends'] === ( $seed['ends'] ?? null ) ) { return true; } } }
  return false;
 }
 public static function preview( $plan, $emails ) {
  if ( ! self::native() || ! Site_Memberships::uuid( $plan ) || ! is_bool( $emails ) || ! self::database_ready() ) { return self::error(); }
  $uid = get_current_user_id(); $state = self::state( $uid ); $offer = self::offer( $plan );
  if ( is_wp_error( $state ) || ! $offer || ! self::best_seed( $uid, $plan, $state ) || ( ! isset( $state['agreements'][ $plan ] ) && count( $state['agreements'] ) >= 20 ) || ! empty( $state['agreements'][ $plan ]['event'] ) ) { return self::error( __( 'Choose a current paid site membership with an available wallet offer. An unresolved payment attempt needs administrator review first.', 'paid-membership' ) ); }
  $d = array( 'schema' => 1, 'site' => get_current_blog_id(), 'home' => home_url( '/' ), 'user' => $uid, 'session' => hash( 'sha256', wp_get_session_token() ), 'expires' => time() + 600, 'revision' => $state['revision'], 'offer' => $offer, 'seed' => self::best_seed( $uid, $plan, $state ), 'emails' => $emails );
  $payload = base64_encode( wp_json_encode( $d ) ); return array( 'data' => $d, 'payload' => $payload, 'signature' => hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ) );
 }
 public static function enroll( $payload, $signature, $nonce, $consent ) {
  if ( ! self::native() || true !== $consent || ! is_string( $payload ) || strlen( $payload ) > 10000 || ! is_string( $signature ) || ! hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ), $signature ) ) { return self::error(); }
  $d = json_decode( base64_decode( $payload, true ) ?: '', true ); $plan = $d['offer']['plan'] ?? null;
  if ( ! is_array( $d ) || ! Site_Memberships::uuid( $plan ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_' . $plan ) || get_current_blog_id() !== ( $d['site'] ?? null ) || home_url( '/' ) !== ( $d['home'] ?? null ) || get_current_user_id() !== ( $d['user'] ?? null ) || ! is_string( $d['session'] ?? null ) || ! hash_equals( hash( 'sha256', wp_get_session_token() ), $d['session'] ) || ! is_int( $d['expires'] ?? null ) || $d['expires'] > time() + 600 || ! is_bool( $d['emails'] ?? null ) ) { return self::error(); }
  // An expiry explanation is only available after the native proof and identity checks.
  if ( $d['expires'] < time() ) { return new \WP_Error( 'vwpm_wallet_review_expired', __( 'This wallet funding review has expired. Review the current price and due date again before enabling funding. No funding was enabled.', 'paid-membership' ) ); }
  $uid = get_current_user_id(); $lock = \VWpaidMembership::financial_lock( 'wallet-memberships:' . $uid ); if ( ! $lock ) { return self::error(); }
  try {
   wp_cache_delete( $uid, 'user_meta' ); $fresh = self::preview( $plan, $d['emails'] ); if ( is_wp_error( $fresh ) ) { return $fresh; }
   foreach ( array( 'revision', 'offer', 'seed' ) as $key ) { if ( $fresh['data'][ $key ] !== ( $d[ $key ] ?? null ) ) { return self::error( __( 'The membership or offer changed. Review the current price and paid-through date again; no funding was enabled.', 'paid-membership' ) ); } }
   $old = self::state( $uid ); $next = $old; $o = $d['offer'];
   $next['agreements'][ $plan ] = array( 'id' => wp_generate_uuid4(), 'price' => $o['price'], 'days' => $o['days'], 'label' => $o['label'], 'currency' => $o['currency'], 'policy' => $o['policy'], 'due' => $d['seed']['ends'], 'seed' => $d['seed'], 'consented' => time(), 'emails' => $d['emails'], 'status' => 'enabled', 'event' => '', 'reminder' => array() );
   return self::put( $uid, $next, $old ) ? true : self::error();
  } finally { \VWpaidMembership::financial_unlock( $lock ); self::sync_due( $uid ); }
 }
 public static function cancel( $plan, $nonce ) {
  if ( ! self::native() || ! Site_Memberships::uuid( $plan ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_' . $plan ) ) { return self::error(); }
  $uid = get_current_user_id(); $lock = \VWpaidMembership::financial_lock( 'wallet-memberships:' . $uid ); if ( ! $lock ) { return self::error(); }
  try { wp_cache_delete( $uid, 'user_meta' ); $old = self::state( $uid ); if ( is_wp_error( $old ) || ! isset( $old['agreements'][ $plan ] ) ) { return self::error(); } if ( 'cancelled' === $old['agreements'][ $plan ]['status'] ) { return true; } $next = $old; $next['agreements'][ $plan ]['status'] = 'cancelled'; $next['agreements'][ $plan ]['emails'] = false; return self::put( $uid, $next, $old ) ? true : self::error(); }
  finally { \VWpaidMembership::financial_unlock( $lock ); self::sync_due( $uid ); }
 }
 public static function set_email( $plan, $nonce, $enabled ) {
  if ( ! self::native() || ! Site_Memberships::uuid( $plan ) || ! is_bool( $enabled ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_' . $plan ) ) { return self::error(); }
  $uid = get_current_user_id(); $lock = \VWpaidMembership::financial_lock( 'wallet-memberships:' . $uid ); if ( ! $lock ) { return self::error(); }
  try {
   wp_cache_delete( $uid, 'user_meta' ); $old = self::state( $uid ); $c = self::config();
   if ( is_wp_error( $old ) || is_wp_error( $c ) || ! isset( $old['agreements'][ $plan ] ) || ( $enabled && ( ! $c['email'] || ! in_array( $old['agreements'][ $plan ]['status'], array( 'enabled', 'low_balance' ), true ) ) ) ) { return self::error(); }
   if ( $old['agreements'][ $plan ]['emails'] === $enabled ) { return true; }
   $next = $old; $next['agreements'][ $plan ]['emails'] = $enabled;
   return self::put( $uid, $next, $old ) ? true : self::error();
  } finally { \VWpaidMembership::financial_unlock( $lock ); self::sync_due( $uid ); }
 }
 public static function settings_preview( $input ) {
  if ( ! self::native() || ! current_user_can( 'manage_options' ) || ! is_array( $input ) ) { return self::error(); }
  $old = self::config(); if ( is_wp_error( $old ) ) { return $old; } $next = $old; $next['network_epoch'] = is_multisite() ? get_site_option( 'vwpm_wallet_membership_network_epoch_v1', '' ) : '';
  foreach ( array( 'enabled', 'warnings', 'email' ) as $k ) { if ( ! in_array( $input[ $k ] ?? null, array( '0', '1' ), true ) ) { return self::error(); } $next[ $k ] = '1' === $input[ $k ]; }
  if ( ! is_string( $input['lead'] ?? null ) || ! preg_match( '/^(?:[0-9]|[12][0-9]|30)$/D', $input['lead'] ) ) { return self::error(); } $next['lead'] = (int) $input['lead'];
  foreach ( array( 'funding_page', 'account_page' ) as $k ) {
   if ( ! is_string( $input[ $k ] ?? null ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', $input[ $k ] ) ) { return self::error(); }
   $id = (int) $input[ $k ]; $p = $id ? get_post( $id ) : null;
   if ( $id && ( ! $p || 'page' !== $p->post_type || 'publish' !== $p->post_status || $p->post_password || ! current_user_can( 'edit_post', $id ) ) ) { return self::error(); } $next[ $k ] = $id;
  }
  foreach ( array( 'subject' => 640, 'message' => 8000, 'warning_text' => 4000 ) as $k => $limit ) {
   $v = $input[ $k ] ?? null;
   if ( ! is_string( $v ) || strlen( $v ) > $limit || '' === trim( $v ) || ( 'subject' === $k && preg_match( '/[\r\n]/', $v ) ) || wp_check_invalid_utf8( $v ) !== $v || preg_match( '/\{(?!(?:site_name|plan_name|renewal_date|amount|currency|balance|shortfall|funding_url|account_url)\})[^}]*\}/', $v ) ) { return self::error( __( 'Use plain notification text and only the documented placeholders.', 'paid-membership' ) ); }
   $next[ $k ] = 'subject' === $k ? sanitize_text_field( $v ) : sanitize_textarea_field( $v );
  }
  $plan = $input['plan'] ?? ''; if ( ! is_string( $plan ) ) { return self::error(); }
  if ( '' !== $plan ) {
   if ( ! Site_Memberships::uuid( $plan ) || ! Site_Memberships::plan( $plan ) || ! in_array( $input['offer_enabled'] ?? null, array( '0', '1' ), true ) || false === ( $price = self::minor( $input['price'] ?? null ) ) || $price < 1 || ( ! isset( $next['offers'][ $plan ] ) && count( $next['offers'] ) >= 20 ) ) { return self::error(); }
   $next['offers'][ $plan ] = array( 'price' => $price, 'enabled' => '1' === $input['offer_enabled'] );
  }
  if ( $next['enabled'] && ! self::database_ready() ) { return self::error( __( 'Wallet funding needs the native MicroPayments primary wallet, transactional InnoDB tables, core wpdb and request-local object caching. Existing paid access is retained.', 'paid-membership' ) ); }
  $review = array( 'next' => $next, 'old' => hash( 'sha256', maybe_serialize( get_option( self::OPTION, false ) ) ), 'plans' => Site_Memberships::revision(), 'unit' => self::unit(), 'site' => get_current_blog_id(), 'actor' => get_current_user_id() );
  return array( 'config' => $next, 'fingerprint' => hash_hmac( 'sha256', wp_json_encode( $review ), wp_salt( 'auth' ) ) );
 }
 public static function settings_apply( $input, $fingerprint, $nonce ) {
  if ( ! self::native() || ! current_user_can( 'manage_options' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_settings' ) ) { return self::error(); }
  $lock = \VWpaidMembership::financial_lock( 'wallet-membership-settings' ); if ( ! $lock ) { return self::error(); }
  global $wpdb; $retries = $wpdb->reconnect_retries; $errors = $wpdb->suppress_errors( true ); $wpdb->reconnect_retries = 0;
  try {
   wp_cache_delete( self::OPTION, 'options' ); $p = self::settings_preview( $input ); if ( is_wp_error( $p ) ) { return $p; }
   if ( ! is_string( $fingerprint ) || ! hash_equals( $p['fingerprint'], $fingerprint ) ) { return self::error( __( 'Settings or plan terms changed. Preview the current wallet funding settings again.', 'paid-membership' ) ); }
   if ( false === get_option( self::KEY, false ) ) { add_option( self::KEY, bin2hex( random_bytes( 32 ) ), '', false ); }
   if ( ! self::secret() ) { return self::error(); }
   if ( get_option( self::OPTION, false ) !== $p['config'] && ! update_option( self::OPTION, $p['config'], false ) ) { return self::error(); }
   if ( ! $p['config']['enabled'] ) { wp_unschedule_hook( self::TICK ); wp_unschedule_hook( self::BATCH ); wp_unschedule_hook( self::DUE ); } else { self::schedule(); }
   return true;
  } finally { $wpdb->reconnect_retries = $retries; $wpdb->suppress_errors( $errors ); \VWpaidMembership::financial_unlock( $lock ); }
 }
 private static function begin() {
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Refuse an existing transaction rather than implicitly committing someone else's work.
  return '1' === (string) $wpdb->get_var( 'SELECT @@autocommit' ) && false !== $wpdb->query( 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED' ) && false !== $wpdb->query( 'START TRANSACTION' );
 }
 private static function fresh_options() {
  wp_cache_delete( 'alloptions', 'options' );
  foreach ( array( self::OPTION, self::KEY, Site_Memberships::OPTION, 'VWpaidMembershipOptions' ) as $k ) { wp_cache_delete( $k, 'options' ); }
 }
 private static function matches( $a, $o ) { return $o && hash_equals( $a['policy'], $o['policy'] ) && $a['price'] === $o['price'] && $a['days'] === $o['days'] && $a['currency'] === $o['currency']; }
 /** Cron and a native fan's manual check use the same locked, source-owned operation. */
 private static function process( $uid, $plan ) {
  if ( ! self::actor( $uid ) || ! Site_Memberships::uuid( $plan ) ) { return self::error(); }
  $locks = array(); $started = false; $committed = false; $intent = false; $result = self::error(); global $wpdb;
  foreach ( array( 'site-plan-config', 'wallet-membership-settings', 'wallet-memberships:' . $uid, 'wallet:' . $uid ) as $name ) {
   $lock = \VWpaidMembership::financial_lock( $name ); if ( ! $lock ) { foreach ( array_reverse( $locks ) as $l ) { \VWpaidMembership::financial_unlock( $l ); } return self::error(); } $locks[] = $lock;
  }
  $retries = $wpdb->reconnect_retries; $errors = $wpdb->suppress_errors( true ); $wpdb->reconnect_retries = 0;
  try {
   wp_cache_delete( $uid, 'user_meta' ); self::fresh_options(); $old = self::state( $uid ); $o = self::offer( $plan );
   if ( is_wp_error( $old ) || ! isset( $old['agreements'][ $plan ] ) ) { return self::error(); } $a = $old['agreements'][ $plan ];
   if ( ! in_array( $a['status'], array( 'enabled', 'low_balance' ), true ) ) { return false; }
   if ( ! self::matches( $a, $o ) || ! self::database_ready() || ! self::seed_valid( $uid, $plan, $old, $a['seed'] ) ) { return self::error( __( 'Future wallet funding is paused by the current offer, wallet or payment-source requirements. Existing paid terms are retained.', 'paid-membership' ) ); }
   $newer = self::best_seed( $uid, $plan, $old );
   if ( $newer && $newer['ends'] > $a['due'] ) { $next = $old; $next['agreements'][ $plan ]['due'] = $newer['ends']; $next['agreements'][ $plan ]['seed'] = $newer; $next['agreements'][ $plan ]['reminder'] = array(); if ( ! self::put( $uid, $next, $old ) ) { return self::error(); } $old = self::state( $uid ); $a = $old['agreements'][ $plan ]; }
   if ( $a['due'] > time() ) { return false; }
   if ( count( $old['sources'] ) >= 500 ) { return self::error( __( 'The retained wallet history needs administrator review before another payment. No new charge was made.', 'paid-membership' ) ); }
   $balance = self::balance( $uid ); if ( false === $balance ) { return self::error(); }
   if ( $balance < $a['price'] ) {
    if ( 'low_balance' !== $a['status'] ) { $next = $old; $next['agreements'][ $plan ]['status'] = 'low_balance'; self::put( $uid, $next, $old ); }
    return false;
   }
   // A durable intent survives a crash/uncertain commit; it is never automatically recharged.
   $event = self::event( $uid, $a );
   /* translators: %1$s: membership label; %2$s: payment reference. */
   $entry = sprintf( __( 'Site membership renewal for %1$s. Reference: %2$s.', 'paid-membership' ), $a['label'], $event );
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A deterministic consent/due reference prevents replay of an older signed state from charging the same cycle again.
   $exists = $wpdb->get_var( $wpdb->prepare( 'SELECT transaction_id FROM %i WHERE user_id=%d AND blog_id=%d AND type=%s AND details LIKE %s LIMIT 1', $wpdb->prefix . 'vw_micropay_transactions', $uid, get_current_blog_id(), self::TYPE, '%' . $wpdb->esc_like( $event ) . '%' ) );
   if ( $wpdb->last_error || $exists ) { return self::error(); }
   $next = $old; $next['agreements'][ $plan ]['status'] = 'processing'; $next['agreements'][ $plan ]['event'] = $event;
   if ( ! self::put( $uid, $next, $old ) ) { return self::error(); } $intent = true; $processing = self::state( $uid );
   if ( ! self::begin() ) { return self::error(); } $started = true;
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared core user row lock serializes deletion and this owned financial transaction.
   if ( $uid !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT ID FROM %i WHERE ID=%d FOR UPDATE', $wpdb->users, $uid ) ) ) { return self::error(); }
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Lock the site's consent and native balance rows under the native wallet advisory lock.
   $wpdb->get_col( $wpdb->prepare( 'SELECT umeta_id FROM %i WHERE user_id=%d AND meta_key IN (%s,%s) FOR UPDATE', $wpdb->usermeta, $uid, self::key(), Commerce_Context::key( 'micropayments_balance' ) ) );
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed option names prevent administrative price/unit changes during the charge.
   $wpdb->get_col( $wpdb->prepare( 'SELECT option_id FROM %i WHERE option_name IN (%s,%s,%s,%s) FOR UPDATE', $wpdb->options, self::OPTION, self::KEY, Site_Memberships::OPTION, 'VWpaidMembershipOptions' ) );
   wp_cache_delete( $uid, 'user_meta' ); self::fresh_options(); $fresh = self::state( $uid );
   if ( is_wp_error( $fresh ) || $fresh !== $processing || ! self::actor( $uid ) || ! self::matches( $a, self::offer( $plan ) ) || ! self::seed_valid( $uid, $plan, $fresh, $a['seed'] ) ) { return self::error(); }
   $transaction = \VWpaidMembership::micropayments_transaction( $uid, self::TYPE, -$a['price'] / 100, $entry, 0, $uid );
   if ( ! is_int( $transaction ) || $transaction < 1 ) { return self::error(); }
   $now = time(); $data = array( 'schema' => 1, 'site' => get_current_blog_id(), 'user' => $uid, 'plan' => $plan, 'event' => $event, 'consent' => $a['id'], 'price' => $a['price'], 'days' => $a['days'], 'starts' => $now, 'ends' => $now + $a['days'] * DAY_IN_SECONDS, 'transaction' => $transaction, 'currency' => $a['currency'], 'label' => $a['label'] );
   $signature = self::sign( $data ); if ( ! $signature ) { return self::error(); }
   $receipt = array( 'schema' => 1, 'adapter' => 'native_wallet_renewal', 'cycle' => $event, 'due' => $a['due'], 'intent_revision' => $fresh['revision'], 'consented' => $a['consented'], 'policy' => $a['policy'], 'seed' => $a['seed'], 'paid' => $data );
   $signed_receipt = array( 'data' => $receipt, 'signature' => self::receipt_signature( $receipt ) );
   if ( ! self::receipt_data( $signed_receipt, $data ) ) { return self::error(); }
   $next = $fresh; $next['sources'][ $event ] = array( 'data' => $data, 'signature' => $signature, 'receipt_v1' => $signed_receipt );
   $next['agreements'][ $plan ] = array_replace( $a, array( 'due' => $data['ends'], 'seed' => array( 'kind' => 'wallet', 'event' => $event, 'ends' => $data['ends'] ), 'status' => 'enabled', 'event' => '', 'reminder' => array() ) );
   if ( ! self::put( $uid, $next, $fresh ) ) { return self::error(); }
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Commit the native debit, ledger receipt, paid source and next due date together.
   if ( false === $wpdb->query( 'COMMIT' ) ) { return self::error(); } $committed = true; $result = true; return true;
  } finally {
   if ( $started && ! $committed ) { $wpdb->query( 'ROLLBACK' ); } // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Roll back only this owned transaction; intent remains held.
   wp_cache_delete( $uid, 'user_meta' ); self::$ledger_cache = array();
   if ( $intent && ! $committed ) { $held = self::state( $uid ); if ( ! is_wp_error( $held ) && isset( $held['agreements'][ $plan ] ) && 'processing' === $held['agreements'][ $plan ]['status'] ) { $next = $held; $next['agreements'][ $plan ]['status'] = 'review'; self::put( $uid, $next, $held ); } }
   $wpdb->reconnect_retries = $retries; $wpdb->suppress_errors( $errors );
   foreach ( array_reverse( $locks ) as $lock ) { \VWpaidMembership::financial_unlock( $lock ); }
  }
 }
 public static function check_due( $plan, $nonce ) {
  if ( ! self::native() || ! Site_Memberships::uuid( $plan ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_' . $plan ) ) { return self::error(); }
  $uid = get_current_user_id();
  try { return self::process( $uid, $plan ); } finally { self::sync_due( $uid ); }
 }
 public static function page_url( $kind ) {
  $c = self::config(); $id = is_wp_error( $c ) ? 0 : ( $c[ $kind . '_page' ] ?? 0 );
  if ( ! $id && 'funding' === $kind ) { $id = (int) ( \VWpaidMembership::getOptions()['p_videowhisper_my_wallet'] ?? 0 ); }
  $p = $id ? get_post( $id ) : null;
  return $p && 'page' === $p->post_type && 'publish' === $p->post_status && ! $p->post_password ? get_permalink( $p ) : home_url( '/' );
 }
 public static function template( $key, $config = null ) {
  $c = $config ?: self::config(); if ( is_wp_error( $c ) || ! in_array( $key, array( 'subject', 'message', 'warning_text' ), true ) ) { return ''; }
  if ( $c[ $key ] !== self::defaults()[ $key ] ) { return $c[ $key ]; }
  if ( 'warning_text' === $key ) { /* translators: Preserve all named notification placeholders in braces. */ return __( 'Your wallet needs {shortfall} {currency} more for the next {plan_name} renewal due on {renewal_date}. Add funds to avoid an access gap.', 'paid-membership' ); }
  if ( 'subject' === $key ) { /* translators: Preserve the named {plan_name} notification placeholder. */ return __( 'Wallet funds needed for {plan_name}', 'paid-membership' ); }
  /* translators: Preserve all named notification placeholders in braces. */
  return __( 'Your {plan_name} membership is due for wallet renewal on {renewal_date}. The renewal costs {amount} {currency}; your current balance is {balance} {currency}. Please add at least {shortfall} {currency}: {funding_url}. Manage or stop future wallet funding: {account_url}. A reminder does not reserve funds or extend access.', 'paid-membership' );
 }
 public static function warning( $a ) {
  $c = self::config(); $balance = self::balance( get_current_user_id() );
  if ( is_wp_error( $c ) || ! $c['enabled'] || ! $c['warnings'] || ! in_array( $a['status'], array( 'enabled', 'low_balance' ), true ) || ! self::own_offer_matches( $a['plan'] ?? '', $a ) || false === $balance || $balance >= $a['price'] || time() < $a['due'] - $c['lead'] * DAY_IN_SECONDS ) { return ''; }
  return strtr( self::template( 'warning_text', $c ), self::message_values( $a, get_current_user_id(), $balance ) );
 }
 private static function message_values( $a, $uid, $balance ) { return array( '{site_name}' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), '{plan_name}' => $a['label'], '{renewal_date}' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $a['due'] ), '{amount}' => self::amount( $a['price'] ), '{currency}' => $a['currency'], '{balance}' => self::amount( $balance ), '{shortfall}' => self::amount( max( 0, $a['price'] - $balance ) ), '{funding_url}' => self::page_url( 'funding' ), '{account_url}' => self::page_url( 'account' ) ); }
 private static function remind( $uid, $plan ) {
  $lock = \VWpaidMembership::financial_lock( 'wallet-memberships:' . $uid ); if ( ! $lock ) { return; }
  try {
   wp_cache_delete( $uid, 'user_meta' ); $old = self::state( $uid ); $c = self::config(); $a = is_wp_error( $old ) ? null : ( $old['agreements'][ $plan ] ?? null ); $balance = self::balance( $uid );
   if ( ! $a || is_wp_error( $c ) || ! $c['enabled'] || ! $c['email'] || ! $a['emails'] || ! self::actor( $uid ) || ! in_array( $a['status'], array( 'enabled', 'low_balance' ), true ) || ! self::matches( $a, self::offer( $plan ) ) || ! self::database_ready() || ! self::seed_valid( $uid, $plan, $old, $a['seed'] ) || false === $balance || $balance >= $a['price'] || time() < $a['due'] - $c['lead'] * DAY_IN_SECONDS ) { return; }
   $r = $a['reminder'];
   if ( ( $r['cycle'] ?? null ) === $a['due'] && ( in_array( $r['state'] ?? '', array( 'sent', 'sending' ), true ) || ( $r['attempts'] ?? 3 ) >= 3 || ( $r['at'] ?? time() ) > time() - HOUR_IN_SECONDS ) ) { return; }
   $next = $old; $receipt = array( 'cycle' => $a['due'], 'state' => 'sending', 'attempts' => ( ( $r['cycle'] ?? null ) === $a['due'] ? (int) ( $r['attempts'] ?? 0 ) : 0 ) + 1, 'at' => time() ); $next['agreements'][ $plan ]['reminder'] = $receipt;
   if ( ! self::put( $uid, $next, $old ) ) { return; } $claimed = self::state( $uid );
   $values = self::message_values( $a, $uid, $balance );
   try {
    $sent = wp_mail( get_userdata( $uid )->user_email, sanitize_text_field( strtr( self::template( 'subject', $c ), $values ) ), strtr( self::template( 'message', $c ), $values ), array( 'Content-Type: text/plain; charset=UTF-8' ) );
   } catch ( \Throwable $error ) {
    // A provider may throw after handing off mail. Retain the uncertain claim, without aborting other recipients or retrying it.
    return;
   }
   $next = $claimed; $next['agreements'][ $plan ]['reminder']['state'] = $sent ? 'sent' : 'failed'; self::put( $uid, $next, $claimed );
  } finally { \VWpaidMembership::financial_unlock( $lock ); }
 }
 /** Queue metadata never authorizes a payment. The unchanged worker rechecks every native gate. */
 public static function due( $uid ) {
  if ( ! is_int( $uid ) || ! self::actor( $uid ) || ! self::enabled() ) { return; }
  $s = self::state( $uid ); if ( is_wp_error( $s ) ) { self::clear_due( $uid ); return; }
  try { foreach ( array_keys( $s['agreements'] ) as $plan ) { self::process( $uid, $plan ); self::remind( $uid, $plan ); } }
  finally { self::sync_due( $uid ); }
 }
 /** Remove only this site's operational task; never delete consent, receipts or paid terms. */
 public static function clear_due( $uid ) {
  if ( is_int( $uid ) && $uid > 0 ) { wp_clear_scheduled_hook( self::DUE, array( $uid ) ); }
 }
 /** One future task per account, repaired by the existing bounded hourly sweep. */
 private static function sync_due( $uid ) {
  if ( ! is_int( $uid ) || $uid < 1 ) { return; }
  $lock = \VWpaidMembership::financial_lock( 'wallet-due-jobs:' . $uid ); if ( ! $lock ) { return; }
  try {
   wp_cache_delete( $uid, 'user_meta' ); $s = self::state( $uid ); $c = self::config(); $now = time(); $next = 0;
   if ( self::actor( $uid ) && ! is_wp_error( $s ) && self::enabled( $c ) ) {
    foreach ( $s['agreements'] as $plan => $a ) {
     if ( ! in_array( $a['status'], array( 'enabled', 'low_balance' ), true ) || '' !== $a['event'] || ! self::matches( $a, self::offer( $plan ) ) ) { continue; }
     $at = $a['due'];
     $warning = $at - $c['lead'] * DAY_IN_SECONDS;
     if ( $c['email'] && $a['emails'] && $warning > $now ) { $at = $warning; }
     // Past-due failures use the hourly recovery sweep, never a tight automatic retry loop.
     if ( $at > $now && ( ! $next || $at < $next ) ) { $next = $at; }
    }
   }
   $old = wp_next_scheduled( self::DUE, array( $uid ) );
   if ( $next !== (int) $old ) {
    if ( $old && false === wp_clear_scheduled_hook( self::DUE, array( $uid ) ) ) { return; }
    if ( $next ) { wp_schedule_single_event( $next, self::DUE, array( $uid ) ); }
   }
  } catch ( \Throwable $error ) {
   // Scheduling failure cannot undo consent/payment or trigger an uncertain payment retry.
   return;
  } finally { \VWpaidMembership::financial_unlock( $lock ); }
 }
 public static function schedule() { $c = self::config(); if ( self::enabled( $c ) ) { if ( ! wp_next_scheduled( self::TICK ) ) { wp_schedule_event( time() + 60, 'hourly', self::TICK ); } } else { wp_unschedule_hook( self::TICK ); wp_unschedule_hook( self::BATCH ); wp_unschedule_hook( self::DUE ); } }
 public static function tick() { self::batch( 0 ); }
 public static function batch( $offset = 0 ) {
  $c = self::config(); if ( ! self::enabled( $c ) || ! is_int( $offset ) || $offset < 0 || $offset > 1000000 ) { return; }
  // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded site-local consent inventory; never enumerate all users in a frontend request.
  $users = get_users( array( 'meta_key' => self::key(), 'fields' => 'ID', 'number' => 25, 'offset' => $offset, 'orderby' => 'ID', 'order' => 'ASC' ) );
  foreach ( $users as $uid ) { self::due( (int) $uid ); }
  if ( 25 === count( $users ) && ! wp_next_scheduled( self::BATCH, array( $offset + 25 ) ) ) { wp_schedule_single_event( time() + 30, self::BATCH, array( $offset + 25 ) ); }
 }
 public static function deactivate( $network_wide = false ) {
  if ( $network_wide && is_multisite() ) { update_site_option( 'vwpm_wallet_membership_network_epoch_v1', wp_generate_uuid4() ); }
  $c = self::config(); if ( ! is_wp_error( $c ) ) { $c['enabled'] = false; update_option( self::OPTION, $c, false ); }
  wp_unschedule_hook( self::TICK ); wp_unschedule_hook( self::BATCH ); wp_unschedule_hook( self::DUE );
 }
 public static function exporters( $v ) { $v['vwpm-wallet-memberships'] = array( 'exporter_friendly_name' => __( 'Wallet membership funding', 'paid-membership' ), 'callback' => array( __CLASS__, 'export' ) ); return $v; }
 public static function erasers( $v ) { $v['vwpm-wallet-memberships'] = array( 'eraser_friendly_name' => __( 'Wallet membership funding', 'paid-membership' ), 'callback' => array( __CLASS__, 'erase' ) ); return $v; }
 public static function export( $email, $page = 1 ) {
  $u = get_user_by( 'email', $email ); $s = $u && self::actor( $u->ID ) ? self::paid_state( $u->ID ) : null;
  if ( ! $s || is_wp_error( $s ) || (int) $page > 1 || ( ! $s['agreements'] && ! $s['sources'] ) ) { return array( 'data' => array(), 'done' => true ); }
  $sources = array(); $receipts = array(); foreach ( $s['sources'] as $id => $signed ) { $d = self::source_data( $signed, $u->ID ); if ( $d ) { $sources[ $id ] = $d; $r = self::receipt_data( $signed['receipt_v1'] ?? null, $d ); if ( $r ) { $receipts[ $id ] = $r; } } }
  return array( 'data' => array( array( 'group_id' => 'vwpm-wallet-memberships', 'group_label' => __( 'Wallet membership funding', 'paid-membership' ), 'item_id' => 'wallet-memberships-' . get_current_blog_id() . '-' . $u->ID, 'data' => array( array( 'name' => __( 'Funding consent and reminder receipts', 'paid-membership' ), 'value' => wp_json_encode( $s['agreements'] ) ), array( 'name' => __( 'Retained paid terms', 'paid-membership' ), 'value' => wp_json_encode( $sources ) ), array( 'name' => __( 'Structured renewal receipts', 'paid-membership' ), 'value' => wp_json_encode( $receipts ) ) ) ) ), 'done' => true );
 }
 public static function erase( $email, $page = 1 ) {
  $out = array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ); $u = get_user_by( 'email', $email ); if ( ! $u || ! self::actor( $u->ID ) || (int) $page > 1 ) { return $out; }
  $lock = \VWpaidMembership::financial_lock( 'wallet-memberships:' . $u->ID ); if ( ! $lock ) { $out['done'] = false; return $out; }
  try { wp_cache_delete( $u->ID, 'user_meta' ); $old = self::state( $u->ID ); if ( is_wp_error( $old ) ) { $out['items_retained'] = true; $out['messages'][] = __( 'Wallet records need administrator review. Automatic funding is blocked; retained paid records were not erased.', 'paid-membership' ); return $out; } $next = $old; foreach ( $next['agreements'] as &$a ) { $a['status'] = 'cancelled'; $a['emails'] = false; } unset( $a ); if ( $next !== $old && ! self::put( $u->ID, $next, $old ) ) { $out['done'] = false; return $out; } $out['items_retained'] = (bool) ( $old['sources'] || $old['agreements'] ); if ( $out['items_retained'] ) { $out['messages'][] = __( 'Future wallet funding and reminders were stopped. Minimal consent, payment and paid-access records are retained for financial review; existing paid access is unchanged.', 'paid-membership' ); } return $out; }
  finally { \VWpaidMembership::financial_unlock( $lock ); self::sync_due( $u->ID ); }
 }
}
Wallet_Memberships_V1::boot();
