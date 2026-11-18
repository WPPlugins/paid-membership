<?php
/** Opt-in native wallet compensation. Original debits, access and consent are never rewritten. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Wallet_Credit_V1 {
 const OPTION = 'vwpm_wallet_credit_v1';
 const KEY = '_vwpm_wallet_credit_key_v1';
 const POLICY = 'native-wallet-credit-retain-access-v1';
 const TYPE = 'reviewed_wallet_credit_v1';

 public static function table() { global $wpdb; return $wpdb->prefix . 'vwpm_wallet_credits_v1'; }
 public static function error() { return new \WP_Error( 'vwpm_wallet_credit', __( 'The wallet credit could not be confirmed. Reread its audit history before any further action. Unresolved attempts stay held; do not repeat a payment or credit. Access and original records are retained.', 'paid-membership' ) ); }
 public static function decimal( $minor ) { return intdiv( $minor, 100 ) . '.' . str_pad( (string) ( $minor % 100 ), 2, '0', STR_PAD_LEFT ); }
 public static function allowed( $uid ) {
  $actor = get_current_user_id(); wp_cache_delete( $actor, 'user_meta' );
  $user = new \WP_User( $actor, '', get_current_blog_id() );
  return Wallet_Memberships_V1::reconciliation_allowed( $uid ) && $user->has_cap( 'manage_options' ) && $user->has_cap( 'edit_user', $uid );
 }
 public static function config() {
  $c = get_option( self::OPTION, array( 'schema' => 1, 'enabled' => false, 'retention' => '' ) );
  return is_array( $c ) && 3 === count( $c ) && 1 === ( $c['schema'] ?? null ) && is_bool( $c['enabled'] ?? null ) && is_string( $c['retention'] ?? null ) && strlen( $c['retention'] ) <= 2000 && ( ! $c['enabled'] || strlen( trim( $c['retention'] ) ) >= 20 ) ? $c : self::error();
 }
 private static function secret() { $v = get_option( self::KEY, false ); return is_string( $v ) && preg_match( '/^[a-f0-9]{64}$/D', $v ) ? $v : false; }
 private static function sign( $d ) { $k = self::secret(); return $k ? hash_hmac( 'sha256', wp_json_encode( $d ), $k . ':wallet-credit-v1' ) : ''; }
 private static function exists() {
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed site-owned table, prepared value, read only.
  return self::table() === $wpdb->get_var( $wpdb->prepare( 'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', self::table() ) );
 }
 private static function ready() {
  global $wpdb;
  if ( ! Wallet_Memberships_V1::database_ready() || ! self::exists() ) { return false; }
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Validate the dedicated transactional store and immutable unique identities.
  $engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', self::table() ) );
  $columns = $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', self::table() ) );
  $indexes = $wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i', self::table() ), ARRAY_A );
  $unique = array(); foreach ( $indexes ?: array() as $i ) { if ( '0' === (string) $i['Non_unique'] ) { $unique[ $i['Key_name'] ][] = $i['Column_name']; } }
  return ! $wpdb->last_error && 'innodb' === strtolower( (string) $engine ) && array( 'operation', 'user_id', 'debit_id', 'cause_key', 'created', 'payload', 'signature' ) === $columns && array( 'operation' ) === ( $unique['PRIMARY'] ?? null ) && array( 'cause_key' ) === ( $unique['cause_key'] ?? null );
 }
 private static function install() {
  global $wpdb;
  if ( ! Wallet_Memberships_V1::database_ready() ) { return false; }
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Explicit native setup only; never alter/drop an existing store or run DDL inside a financial transaction.
  $ok = $wpdb->query( $wpdb->prepare( 'CREATE TABLE IF NOT EXISTS %i (operation char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, user_id bigint unsigned NOT NULL, debit_id bigint unsigned NOT NULL, cause_key char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, created bigint unsigned NOT NULL, payload longtext NOT NULL, signature char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, PRIMARY KEY (operation), UNIQUE KEY cause_key (cause_key), KEY account_debit (user_id,debit_id), KEY account_time (user_id,created)) ENGINE=InnoDB', self::table() ) . ' ' . $wpdb->get_charset_collate() );
  return false !== $ok && self::ready();
 }
 /** Refuse an enclosing transaction before writing an autocommitted durable intent. */
 private static function idle() {
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- SET TRANSACTION refuses an already active transaction, including one with autocommit=1.
  return '1' === (string) $wpdb->get_var( 'SELECT @@autocommit' ) && false !== $wpdb->query( 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED' );
 }
 public static function settings( $enabled, $retention, $fingerprint, $nonce, $confirm ) {
  if ( ! self::allowed( get_current_user_id() ) || ! is_bool( $enabled ) || ! is_string( $retention ) || strlen( $retention ) > 2000 || ! is_string( $fingerprint ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_credit_settings' ) || '1' !== $confirm ) { return self::error(); }
  global $wpdb; $lock = \VWpaidMembership::financial_lock( 'wallet-credit-settings' ); if ( ! $lock ) { return self::error(); }
  try {
   wp_cache_delete( self::OPTION, 'options' ); $old = self::config();
   if ( is_wp_error( $old ) || ! hash_equals( hash( 'sha256', wp_json_encode( $old ) ), $fingerprint ) || ! self::idle() ) { return self::error(); }
   $retention = sanitize_textarea_field( $retention );
   if ( $enabled && ( strlen( trim( $retention ) ) < 20 || ! self::install() ) ) { return self::error(); }
   if ( $enabled && false === get_option( self::KEY, false ) ) { add_option( self::KEY, bin2hex( random_bytes( 32 ) ), '', false ); }
   if ( $enabled && ! self::secret() ) { return self::error(); }
   $next = array( 'schema' => 1, 'enabled' => $enabled, 'retention' => $retention );
   if ( $old !== $next ) { update_option( self::OPTION, $next, false ); }
   return self::config() === $next ? true : self::error();
  } catch ( \Throwable $error ) { return self::error(); } finally { \VWpaidMembership::financial_unlock( $lock ); }
 }
 private static function decode( $row ) {
  if ( ! is_array( $row ) || ! is_string( $row['payload'] ?? null ) || strlen( $row['payload'] ) > 16000 ) { return false; }
  $d = json_decode( $row['payload'], true, 16 );
  $keys = array( 'schema','site','user','debit','reference','proposal','operation','cause','amount','currency','original','starts','ends','created','actor','note','policy','evidence','status','transaction','before','after','ledger_hash','redacted' );
  if ( ! is_array( $d ) || array_keys( $d ) !== $keys || 1 !== $d['schema'] || get_current_blog_id() !== $d['site'] || self::POLICY !== $d['policy'] || ! self::sign( $d ) || ! is_string( $row['signature'] ?? null ) || ! hash_equals( self::sign( $d ), $row['signature'] ) ) { return false; }
  foreach ( array( 'user','debit','amount','original','created' ) as $k ) { if ( ! is_int( $d[ $k ] ) || $d[ $k ] < 1 ) { return false; } }
  foreach ( array( 'starts','ends','actor','transaction','before','after','redacted' ) as $k ) { if ( ! is_int( $d[ $k ] ) || $d[ $k ] < 0 ) { return false; } }
  foreach ( array( 'reference','proposal','operation' ) as $k ) { if ( ! Site_Memberships::uuid( $d[ $k ] ) ) { return false; } }
  foreach ( array( 'cause','evidence' ) as $k ) { if ( ! is_string( $d[ $k ] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $d[ $k ] ) ) { return false; } }
  if ( $d['amount'] > $d['original'] || $d['original'] > 9999999999 || $d['after'] !== $d['before'] + $d['amount'] || $d['after'] > 9999999999 || $d['ends'] <= $d['starts'] || ! is_string( $d['currency'] ) || '' === $d['currency'] || strlen( $d['currency'] ) > 20 || ! is_string( $d['note'] ) || strlen( $d['note'] ) > 1000 || ! in_array( $d['status'], array( 'held', 'committed' ), true ) || ( 'held' === $d['status'] && ( 0 !== $d['transaction'] || '' !== $d['ledger_hash'] ) ) || ( 'committed' === $d['status'] && ( $d['transaction'] < 1 || ! is_string( $d['ledger_hash'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $d['ledger_hash'] ) ) ) ) { return false; }
  if ( $d['operation'] !== $row['operation'] || $d['user'] !== (int) $row['user_id'] || $d['debit'] !== (int) $row['debit_id'] || $d['cause'] !== $row['cause_key'] || $d['created'] !== (int) $row['created'] || ! hash_equals( self::cause( $d['user'], $d['debit'], $d['proposal'] ), $d['cause'] ) ) { return false; }
  return $d;
 }
 private static function cause( $uid, $debit, $proposal ) { return hash( 'sha256', get_current_blog_id() . ':' . $uid . ':' . $debit . ':' . $proposal . ':' . self::POLICY ); }
 private static function ledger( $id ) {
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed native ledger and exact identifier; no reference-text scan.
  $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT transaction_id,blog_id,user_id,type,amount,balance,currency,details,post_id,initiator_id,date FROM %i WHERE transaction_id=%d LIMIT 2', $wpdb->prefix . 'vw_micropay_transactions', $id ), ARRAY_A );
  return ! $wpdb->last_error && is_array( $rows ) && 1 === count( $rows ) && $id === (int) $rows[0]['transaction_id'] ? $rows[0] : false;
 }
 private static function rows( $uid, $debit ) {
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- At most 100 retained correction identities per original debit; never evict/rewrite history to make room.
  $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE user_id=%d AND debit_id=%d ORDER BY created,operation LIMIT 101', self::table(), $uid, $debit ), ARRAY_A );
  if ( $wpdb->last_error || ! is_array( $rows ) || count( $rows ) > 100 ) { return self::error(); }
  $out = array(); foreach ( $rows as $r ) { $d = self::decode( $r ); if ( ! $d || $uid !== $d['user'] || $debit !== $d['debit'] ) { return self::error(); } $out[] = $d; } return $out;
 }
 public static function context( $uid, $ref, $proposal ) {
  if ( ! self::allowed( $uid ) || ! Site_Memberships::uuid( $ref ) || ! Site_Memberships::uuid( $proposal ) ) { return self::error(); }
  $basis = Financial_Review_V1::credit_basis_v1( $uid, $ref, $proposal ); $c = self::config();
  if ( is_wp_error( $basis ) || is_wp_error( $c ) || ! self::ready() ) { return self::error(); }
  $f = $basis['evidence']['facts']; $rows = self::rows( $uid, $f['transaction'] ); if ( is_wp_error( $rows ) ) { return $rows; }
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- An independent native-ledger witness detects missing operation records; absence of an audit row is not proof that no credit occurred.
  $credits = $wpdb->get_col( $wpdb->prepare( 'SELECT transaction_id FROM %i WHERE user_id=%d AND blog_id=%d AND type=%s AND details LIKE %s ORDER BY transaction_id LIMIT 101', $wpdb->prefix . 'vw_micropay_transactions', $uid, get_current_blog_id(), self::TYPE, $wpdb->esc_like( 'vwpm-credit-v1:' . $f['transaction'] . ':' ) . '%' ) );
  if ( $wpdb->last_error || ! is_array( $credits ) || count( $credits ) > 100 ) { return self::error(); }
  $credits = array_fill_keys( array_map( 'intval', $credits ), true );
  $spent = 0; $held = false; $used = false;
  foreach ( $rows as $r ) {
   if ( $r['original'] !== $f['amount'] || $r['currency'] !== $f['currency'] || $r['reference'] !== $ref ) { return self::error(); }
   $spent += $r['amount']; $held = $held || 'held' === $r['status']; $used = $used || $proposal === $r['proposal'];
   if ( 'committed' === $r['status'] ) { $ledger = self::ledger( $r['transaction'] ); if ( ! isset( $credits[ $r['transaction'] ] ) || ! $ledger || ! hash_equals( $r['ledger_hash'], hash( 'sha256', wp_json_encode( $ledger ) ) ) ) { return self::error(); } unset( $credits[ $r['transaction'] ] ); }
  }
  wp_cache_delete( $uid, 'user_meta' ); $balance = Wallet_Memberships_V1::balance( $uid );
  if ( $credits || $spent > $f['amount'] || false === $balance || Wallet_Memberships_V1::unit() !== $f['currency'] ) { return self::error(); }
  return array( 'basis' => $basis, 'config' => $c, 'used' => $used, 'held' => $held, 'total' => $spent, 'remaining' => $f['amount'] - $spent, 'balance' => $balance, 'rows' => $rows );
 }
 public static function preview( $uid, $ref, $proposal, $amount, $note ) {
  if ( ! is_string( $amount ) || ! is_string( $note ) || strlen( $note ) > 1000 || wp_check_invalid_utf8( $note ) !== $note || strlen( trim( sanitize_textarea_field( $note ) ) ) < 3 ) { return self::error(); }
  $minor = Wallet_Memberships_V1::minor( $amount ); $c = self::context( $uid, $ref, $proposal );
  if ( is_wp_error( $c ) || ! $c['config']['enabled'] || $c['held'] || $c['used'] || count( $c['rows'] ) >= 100 || false === $minor || $minor < 1 || $minor > $c['remaining'] || $c['balance'] + $minor > 9999999999 ) { return self::error(); }
  $d = array( 'schema' => 1, 'site' => get_current_blog_id(), 'home' => home_url( '/' ), 'user' => $uid, 'actor' => get_current_user_id(), 'session' => hash( 'sha256', wp_get_session_token() ), 'expires' => time() + 600, 'operation' => wp_generate_uuid4(), 'reference' => $ref, 'proposal' => $proposal, 'amount' => $minor, 'note' => sanitize_textarea_field( $note ), 'context' => $c );
  // Only the context fingerprint is sent to the browser; retained operation notes remain private.
  $d['context'] = hash( 'sha256', wp_json_encode( $c ) ); $payload = base64_encode( wp_json_encode( $d ) );
  return array( 'data' => $d, 'context' => $c, 'payload' => $payload, 'signature' => hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) . ':wallet-credit-preview-v1' ) );
 }
 /** Authenticate a review before disclosing expiry or offering a new, nonfinancial preview. */
 private static function reviewed_payload( $uid, $payload, $signature, $nonce ) {
  if ( ! self::allowed( $uid ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_wallet_credit_' . $uid ) || ! is_string( $payload ) || strlen( $payload ) > 12000 || ! is_string( $signature ) || ! hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) . ':wallet-credit-preview-v1' ), $signature ) ) { return self::error(); }
  $p = json_decode( base64_decode( $payload, true ) ?: '', true, 16 );
  if ( ! is_array( $p ) || 13 !== count( $p ) || 1 !== ( $p['schema'] ?? null ) || get_current_blog_id() !== ( $p['site'] ?? null ) || home_url( '/' ) !== ( $p['home'] ?? null ) || $uid !== ( $p['user'] ?? null ) || get_current_user_id() !== ( $p['actor'] ?? null ) || ! is_string( $p['session'] ?? null ) || ! hash_equals( hash( 'sha256', wp_get_session_token() ), $p['session'] ) || ! is_int( $p['expires'] ?? null ) || $p['expires'] < 1 || $p['expires'] > time() + 600 || ! Site_Memberships::uuid( $p['operation'] ?? null ) || ! Site_Memberships::uuid( $p['reference'] ?? null ) || ! Site_Memberships::uuid( $p['proposal'] ?? null ) || ! is_int( $p['amount'] ?? null ) || $p['amount'] < 1 || ! is_string( $p['note'] ?? null ) || strlen( $p['note'] ) > 1000 || ! is_string( $p['context'] ?? null ) ) { return self::error(); }
  return $p;
 }
 /** Read only: a missing receipt alone never establishes that another credit can be offered. */
 private static function recovery_state( $uid, $p ) {
  global $wpdb; $errors = $wpdb->suppress_errors( true );
  try {
   if ( ! self::ready() ) { return 'unavailable'; }
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact authenticated account/review operation, prepared fixed audit table, two-row corruption check; no writes.
   $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE operation=%s LIMIT 2', self::table(), $p['operation'] ), ARRAY_A );
   if ( $wpdb->last_error || ! is_array( $rows ) || count( $rows ) > 1 ) { return 'unavailable'; }
   if ( $rows ) {
    $d = self::decode( $rows[0] );
    if ( ! $d || $uid !== $d['user'] || $p['reference'] !== $d['reference'] || $p['proposal'] !== $d['proposal'] || $p['amount'] !== $d['amount'] ) { return 'unavailable'; }
    if ( 'held' === $d['status'] ) { return 'held'; }
    $ledger = self::ledger( $d['transaction'] );
    return $ledger && hash_equals( $d['ledger_hash'], hash( 'sha256', wp_json_encode( $ledger ) ) ) ? 'committed' : 'unavailable';
   }
   $c = self::context( $uid, $p['reference'], $p['proposal'] );
   return ! is_wp_error( $c ) && $c['config']['enabled'] && ! $c['held'] && ! $c['used'] && $p['amount'] <= $c['remaining'] ? 'available' : 'unavailable';
  } catch ( \Throwable $error ) { return 'unavailable'; } finally { $wpdb->suppress_errors( $errors ); }
 }
 private static function expired_review( $uid, $p ) {
  $state = self::recovery_state( $uid, $p );
  $messages = array(
   'available' => __( 'This credit review has expired. The audit currently lists no operation for this review. Check the audit and review the current credit again; a fresh review requires a new confirmation.', 'paid-membership' ),
   'committed' => __( 'This credit review has expired, but its operation is already committed. Inspect the recorded outcome; do not apply another credit.', 'paid-membership' ),
   'held' => __( 'This credit review has expired and its operation is held for investigation. Keep the hold; no retry is available.', 'paid-membership' ),
   'unavailable' => __( 'This credit review has expired. Current evidence or credit availability could not be verified. Read the audit and prepare a new proposal if needed; no automatic retry is available.', 'paid-membership' ),
  );
  return new \WP_Error( 'vwpm_wallet_credit_review_expired', $messages[ $state ], array( 'recoverable' => 'available' === $state, 'outcome' => $state, 'reference' => $p['reference'], 'operation' => $p['operation'] ) );
 }
 /** Explicit fresh review only. Never applies credit, clears a hold or reuses confirmation. */
 public static function recover_review( $uid, $reference, $payload, $signature, $nonce ) {
  $p = self::reviewed_payload( $uid, $payload, $signature, $nonce );
  if ( is_wp_error( $p ) || ! is_string( $reference ) || $reference !== $p['reference'] || 'available' !== self::recovery_state( $uid, $p ) ) { return self::error(); }
  return self::preview( $uid, $reference, $p['proposal'], self::decimal( $p['amount'] ), $p['note'] );
 }
 public static function apply( $uid, $payload, $signature, $nonce, $confirm ) {
  if ( '1' !== $confirm ) { return self::error(); }
  $p = self::reviewed_payload( $uid, $payload, $signature, $nonce );
  if ( is_wp_error( $p ) ) { return $p; }
  if ( $p['expires'] < time() ) { return self::expired_review( $uid, $p ); }
  global $wpdb; $errors = $wpdb->suppress_errors( true ); $retries = $wpdb->reconnect_retries; $wpdb->reconnect_retries = 0; $locks = array(); $started = false; $committed = false;
  try {
   if ( ! self::ready() || ! self::idle() ) { return self::error(); }
   foreach ( array( 'wallet-credit-settings', 'wallet-memberships:' . $uid, 'wallet:' . $uid, 'financial-review:' . $uid ) as $name ) { $lock = \VWpaidMembership::financial_lock( $name ); if ( ! $lock ) { return self::error(); } $locks[] = $lock; }
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Existing operation is read, never re-executed after an uncertain acknowledgement.
   $existing = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE operation=%s', self::table(), $p['operation'] ), ARRAY_A );
   if ( $wpdb->last_error ) { return self::error(); }
   if ( $existing ) { $d = self::decode( $existing ); return $d && $uid === $d['user'] && $p['proposal'] === $d['proposal'] && $p['amount'] === $d['amount'] && 'committed' === $d['status'] && ( $l = self::ledger( $d['transaction'] ) ) && hash_equals( $d['ledger_hash'], hash( 'sha256', wp_json_encode( $l ) ) ) ? array( 'operation' => $d['operation'], 'transaction' => $d['transaction'], 'replayed' => true ) : self::error(); }
   wp_cache_delete( self::OPTION, 'options' ); $c = self::context( $uid, $p['reference'], $p['proposal'] );
   if ( is_wp_error( $c ) || ! $c['config']['enabled'] || $c['held'] || $c['used'] || $p['amount'] > $c['remaining'] || ! hash_equals( $p['context'], hash( 'sha256', wp_json_encode( $c ) ) ) ) { return self::error(); }
   $f = $c['basis']['evidence']['facts'];
   $d = array( 'schema'=>1, 'site'=>get_current_blog_id(), 'user'=>$uid, 'debit'=>$f['transaction'], 'reference'=>$p['reference'], 'proposal'=>$p['proposal'], 'operation'=>$p['operation'], 'cause'=>self::cause( $uid, $f['transaction'], $p['proposal'] ), 'amount'=>$p['amount'], 'currency'=>$f['currency'], 'original'=>$f['amount'], 'starts'=>$f['starts'], 'ends'=>$f['ends'], 'created'=>time(), 'actor'=>$p['actor'], 'note'=>$p['note'], 'policy'=>self::POLICY, 'evidence'=>$c['basis']['evidence']['hash'], 'status'=>'held', 'transaction'=>0, 'before'=>$c['balance'], 'after'=>$c['balance']+$p['amount'], 'ledger_hash'=>'', 'redacted'=>0 );
   $raw = wp_json_encode( $d ); $sig = self::sign( $d ); if ( ! $sig ) { return self::error(); }
   if ( ! self::idle() ) { return self::error(); }
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Durable autocommitted intent reserves the debit's budget before any balance mutation.
   if ( 1 !== $wpdb->insert( self::table(), array( 'operation'=>$d['operation'], 'user_id'=>$uid, 'debit_id'=>$d['debit'], 'cause_key'=>$d['cause'], 'created'=>$d['created'], 'payload'=>$raw, 'signature'=>$sig ), array('%s','%d','%d','%s','%d','%s','%s') ) ) { return self::error(); }
   if ( ! self::idle() || false === $wpdb->query( 'START TRANSACTION' ) ) { return self::error(); } $started = true;
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Native account, balance, permission, source, proposal and configuration rows are locked before final review.
   $queries = array(
    $wpdb->prepare( 'SELECT ID FROM %i WHERE ID IN (%d,%d) ORDER BY ID FOR UPDATE', $wpdb->users, $uid, $p['actor'] ),
    $wpdb->prepare( 'SELECT umeta_id FROM %i WHERE user_id IN (%d,%d) AND meta_key IN (%s,%s,%s,%s) FOR UPDATE', $wpdb->usermeta, $uid, $p['actor'], Commerce_Context::key('micropayments_balance'), Wallet_Memberships_V1::key(), Financial_Review_V1::key(), $wpdb->get_blog_prefix().'capabilities' ),
    $wpdb->prepare( 'SELECT option_id FROM %i WHERE option_name IN (%s,%s,%s,%s,%s) FOR UPDATE', $wpdb->options, self::OPTION, self::KEY, Wallet_Memberships_V1::KEY, Financial_Review_V1::KEY, 'VWpaidMembershipOptions' ),
    $wpdb->prepare( 'SELECT transaction_id FROM %i WHERE transaction_id=%d FOR UPDATE', $wpdb->prefix.'vw_micropay_transactions', $d['debit'] ),
    $wpdb->prepare( 'SELECT operation FROM %i WHERE user_id=%d AND debit_id=%d FOR UPDATE', self::table(), $uid, $d['debit'] ),
   );
   foreach ( $queries as $query ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery -- Each statement above is prepared with fixed identifiers before entering this bounded lock list; locks must bypass caches.
    if ( false === $wpdb->query( $query ) ) { return self::error(); }
   }
   if ( $wpdb->last_error || ! self::allowed( $uid ) ) { return self::error(); }
   wp_cache_delete( self::OPTION, 'options' ); $fresh = self::context( $uid, $p['reference'], $p['proposal'] );
   if ( is_wp_error( $fresh ) || ! $fresh['config']['enabled'] || $fresh['basis'] !== $c['basis'] || $fresh['config'] !== $c['config'] || $fresh['balance'] !== $d['before'] || $fresh['total'] !== $c['total'] + $d['amount'] || count($fresh['rows']) !== count($c['rows'])+1 || ! in_array( $d, $fresh['rows'], true ) ) { return self::error(); }
   $balance = $wpdb->get_results( $wpdb->prepare( 'SELECT umeta_id,meta_value FROM %i WHERE user_id=%d AND meta_key=%s LIMIT 2', $wpdb->usermeta, $uid, Commerce_Context::key('micropayments_balance') ), ARRAY_A );
   if ( $wpdb->last_error || 1 !== count( $balance ?: array() ) || Wallet_Memberships_V1::minor( $balance[0]['meta_value'] ) !== $d['before'] ) { return self::error(); }
   // Stable, untranslated native identity followed by a complete translatable explanation.
   $detail = 'vwpm-credit-v1:' . $d['debit'] . ':' . $d['operation'] . "\n" . __( 'Reviewed wallet credit. Original access retained.', 'paid-membership' );
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact decimal strings use the native ledger model; no float arithmetic or original-row rewriting.
   $ok = $wpdb->insert( $wpdb->prefix.'vw_micropay_transactions', array( 'blog_id'=>get_current_blog_id(), 'user_id'=>$uid, 'type'=>self::TYPE, 'amount'=>self::decimal($d['amount']), 'balance'=>self::decimal($d['after']), 'currency'=>$d['currency'], 'details'=>$detail, 'post_id'=>0, 'initiator_id'=>$p['actor'] ), array('%d','%d','%s','%s','%s','%s','%s','%d','%d') );
   if ( 1 !== $ok || $wpdb->insert_id < 1 ) { return self::error(); } $d['transaction'] = (int) $wpdb->insert_id;
   if ( 1 !== $wpdb->query( $wpdb->prepare( 'UPDATE %i SET meta_value=%s WHERE umeta_id=%d AND user_id=%d AND meta_key=%s AND BINARY meta_value=BINARY %s', $wpdb->usermeta, self::decimal($d['after']), $balance[0]['umeta_id'], $uid, Commerce_Context::key('micropayments_balance'), $balance[0]['meta_value'] ) ) ) { return self::error(); }
   $ledger = self::ledger( $d['transaction'] ); if ( ! $ledger || $uid !== (int) $ledger['user_id'] || get_current_blog_id() !== (int) $ledger['blog_id'] || self::TYPE !== $ledger['type'] || 0 !== (int) $ledger['post_id'] || $p['actor'] !== (int) $ledger['initiator_id'] || $detail !== $ledger['details'] || self::decimal($d['amount']) !== $ledger['amount'] || self::decimal($d['after']) !== $ledger['balance'] || $d['currency'] !== $ledger['currency'] ) { return self::error(); }
   $d['status'] = 'committed'; $d['ledger_hash'] = hash( 'sha256', wp_json_encode($ledger) );
   if ( 1 !== $wpdb->query( $wpdb->prepare( 'UPDATE %i SET payload=%s,signature=%s WHERE operation=%s AND BINARY payload=BINARY %s AND signature=%s', self::table(), wp_json_encode($d), self::sign($d), $d['operation'], $raw, $sig ) ) ) { return self::error(); }
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Credit, balance and immutable receipt commit together; a lost acknowledgement leaves the same durable operation for read-only investigation.
   if ( false === $wpdb->query('COMMIT') ) { return self::error(); } $committed = true;
   return array('operation'=>$d['operation'],'transaction'=>$d['transaction'],'replayed'=>false);
  } catch ( \Throwable $error ) { return self::error(); } finally {
   try {
    try { if ( $started && ! $committed ) { $wpdb->query('ROLLBACK'); } } catch ( \Throwable $cleanup ) { /* The durable intent remains held if the connection is gone. */ }
    try { wp_cache_delete($uid,'user_meta'); \VWpaidMembership::invalidate_transaction_cache(); } catch ( \Throwable $cleanup ) { /* Fresh requests reread the retained operation. */ }
    foreach(array_reverse($locks)as$lock){try{\VWpaidMembership::financial_unlock($lock);}catch(\Throwable $cleanup){/* A closed connection releases its own advisory locks. */}}
   } finally { $wpdb->reconnect_retries=$retries; $wpdb->suppress_errors($errors); }
  }
 }
 /** Native administrator projection only. Repeated reads never resolve a hold or authorize another credit. */
 public static function investigation_v1( $uid, $operation ) {
  if ( ! self::allowed( $uid ) || ! Site_Memberships::uuid( $operation ) ) { return self::error(); }
  global $wpdb; $errors = $wpdb->suppress_errors( true );
  try {
   if ( ! self::exists() ) { return self::error(); }
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed site-owned audit, exact account/operation and bounded read; never cached financial evidence.
   $selected = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE operation=%s AND user_id=%d LIMIT 2', self::table(), $operation, $uid ), ARRAY_A );
   if ( $wpdb->last_error || ! is_array( $selected ) || 1 !== count( $selected ) ) { return self::error(); }
   $raw = $selected[0];
   if ( ! ( $d = self::decode( $raw ) ) || $uid !== $d['user'] ) { return self::error(); }
   $read_candidates = static function() use ( $wpdb, $uid, $d ) {
    // The newline terminates the exact stable operation identity, not a partial UUID match.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared fixed native ledger, account/site/type and escaped exact operation identity; third row detects an incomplete comparison.
    $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT transaction_id,blog_id,user_id,type,amount,balance,currency,details,post_id,initiator_id,date FROM %i WHERE user_id=%d AND blog_id=%d AND type=%s AND details LIKE %s ORDER BY transaction_id LIMIT 3', $wpdb->prefix . 'vw_micropay_transactions', $uid, get_current_blog_id(), self::TYPE, $wpdb->esc_like( 'vwpm-credit-v1:' . $d['debit'] . ':' . $d['operation'] . "\n" ) . '%' ), ARRAY_A );
    return ! $wpdb->last_error && is_array( $rows ) ? $rows : false;
   };
   $read_original = static function() use ( $wpdb, $d ) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact original transaction identifier; failed reads remain distinct from no row.
    $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT transaction_id,blog_id,user_id,type,amount,balance,currency,details,post_id,initiator_id,date FROM %i WHERE transaction_id=%d LIMIT 2', $wpdb->prefix . 'vw_micropay_transactions', $d['debit'] ), ARRAY_A );
    return ! $wpdb->last_error && is_array( $rows ) ? $rows : false;
   };
   $candidates = $read_candidates(); $original = $read_original(); $budget = self::rows( $uid, $d['debit'] );
   $total = 0; $held = false; $budget_ok = ! is_wp_error( $budget );
   if ( $budget_ok ) { foreach ( $budget as $r ) {
    if ( $r['original'] !== $d['original'] || $r['currency'] !== $d['currency'] || $r['reference'] !== $d['reference'] ) { $budget_ok = false; }
    $total += $r['amount']; $held = $held || 'held' === $r['status'];
   } $budget_ok = $budget_ok && $total <= $d['original'] && in_array( $d, $budget, true ); }
   $original_status = false === $original ? 'unavailable' : ( ! $original ? 'missing' : 'different' );
   if ( is_array( $original ) && 1 === count( $original ) ) { $r = $original[0];
    if ( $uid === (int) $r['user_id'] && get_current_blog_id() === (int) $r['blog_id'] && Wallet_Memberships_V1::TYPE === $r['type'] && '-' . self::decimal( $d['original'] ) === $r['amount'] && $d['currency'] === $r['currency'] ) { $original_status = 'agrees'; }
   }
   $status = 'unavailable'; $limited = is_array( $candidates ) && count( $candidates ) > 2; $items = array();
   if ( is_array( $candidates ) ) {
    $status = 'held' === $d['status'] ? ( $candidates ? 'held_candidate' : 'held_no_candidate' ) : 'committed_missing';
    if ( count( $candidates ) > 1 ) { $status = 'conflict'; }
    foreach ( array_slice( $candidates, 0, 2 ) as $r ) {
     $agrees = self::decimal( $d['amount'] ) === $r['amount'] && self::decimal( $d['after'] ) === $r['balance'] && $d['currency'] === $r['currency'] && 0 === (int) $r['post_id'] && ( ! $d['actor'] || $d['actor'] === (int) $r['initiator_id'] );
     $verified = 'committed' === $d['status'] && $d['transaction'] === (int) $r['transaction_id'] && hash_equals( $d['ledger_hash'], hash( 'sha256', wp_json_encode( $r ) ) );
     if ( ! $agrees || ( 'committed' === $d['status'] && ! $verified ) ) { $status = 'conflict'; }
     elseif ( 1 === count( $candidates ) && $verified ) { $status = 'committed_verified'; }
     $items[] = array( 'transaction' => (int) $r['transaction_id'], 'fields_agree' => $agrees, 'receipt_verified' => $verified );
    }
   }
   // A fresh comparison detects observed changes; these reads are never described as an atomic snapshot.
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared exact operation recheck, intentionally uncached.
   $again = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE operation=%s AND user_id=%d LIMIT 2', self::table(), $operation, $uid ), ARRAY_A );
   $changed = $wpdb->last_error || $selected !== $again || $candidates !== $read_candidates() || $original !== $read_original();
   $budget_again = self::rows( $uid, $d['debit'] );
   if ( $changed || ( ! is_wp_error( $budget ) && ( is_wp_error( $budget_again ) || $budget !== $budget_again ) ) ) { $status = 'changed'; $budget_ok = false; $items = array(); $original_status = 'unavailable'; }
   if ( 'committed_verified' !== $status ) { foreach ( $items as &$item ) { $item['receipt_verified'] = false; } unset( $item ); }
   return array( 'schema' => 1, 'operation' => $d['operation'], 'reference' => $d['reference'], 'debit' => $d['debit'], 'recorded_status' => $d['status'], 'amount' => $d['amount'], 'currency' => $d['currency'], 'original_amount' => $d['original'], 'starts' => $d['starts'], 'ends' => $d['ends'], 'created' => $d['created'], 'read_at' => time(), 'status' => $status, 'original_status' => $original_status, 'limited' => $limited, 'candidates' => $items, 'budget_available' => $budget_ok, 'reserved' => $budget_ok ? $total : null, 'remaining' => $budget_ok ? $d['original'] - $total : null, 'debit_held' => $budget_ok ? $held : null );
  } catch ( \Throwable $error ) { return self::error(); } finally { $wpdb->suppress_errors( $errors ); }
 }
 public static function history( $uid, $page = 1 ) {
  if ( ! self::allowed($uid) || ! is_int($page) || $page<1 || $page>100000 ) { return self::error(); }
  return self::read_history( $uid, $page );
 }
 private static function read_history( $uid, $page ) {
  if ( ! is_int($page) || $page<1 || $page>100000 ) { return self::error(); }
  if ( ! self::exists() ) { return array(); } global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Site-owned, account-scoped paginated audit; never load or evict the full history.
  $rows=$wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE user_id=%d ORDER BY created DESC,operation DESC LIMIT 21 OFFSET %d',self::table(),$uid,($page-1)*20),ARRAY_A);
  if($wpdb->last_error||!is_array($rows)){return self::error();} $out=array();foreach($rows as$row){$d=self::decode($row);if(!$d||$uid!==$d['user']){return self::error();}if('committed'===$d['status']){$l=self::ledger($d['transaction']);if(!$l||!hash_equals($d['ledger_hash'],hash('sha256',wp_json_encode($l)))){return self::error();}}$out[]=$d;}return$out;
 }
 public static function exporters($v){$v['vwpm-wallet-credits']=array('exporter_friendly_name'=>__('Reviewed wallet credits','paid-membership'),'callback'=>array(__CLASS__,'export'));return$v;}
 public static function erasers($v){$v['vwpm-wallet-credits']=array('eraser_friendly_name'=>__('Reviewed wallet credits','paid-membership'),'callback'=>array(__CLASS__,'erase'));return$v;}
 public static function export($email,$page=1){$u=get_user_by('email',$email);$out=array('data'=>array(),'done'=>true);if(!$u||!Wallet_Memberships_V1::actor($u->ID)){return$out;}$rows=self::read_history($u->ID,(int)$page);if(is_wp_error($rows)){$out['done']=false;return$out;}foreach(array_slice($rows,0,20)as$d){foreach(array('actor','note','evidence','ledger_hash','cause')as$k){unset($d[$k]);}$out['data'][]=array('group_id'=>'vwpm-wallet-credits','group_label'=>__('Reviewed wallet credits','paid-membership'),'item_id'=>$d['operation'],'data'=>array(array('name'=>__('Credit or held operation; original access retained','paid-membership'),'value'=>wp_json_encode($d))));}$out['done']=count($rows)<=20;return$out;}
 public static function erase($email,$page=1){$out=array('items_removed'=>false,'items_retained'=>false,'messages'=>array(),'done'=>true);$u=get_user_by('email',$email);if(!$u||!Wallet_Memberships_V1::actor($u->ID)||!self::exists()){return$out;}if(!self::ready()||!self::idle()){$out['done']=false;return$out;}global$wpdb;$lock=\VWpaidMembership::financial_lock('wallet-credit-settings');if(!$lock){$out['done']=false;return$out;}try{$rows=self::read_history($u->ID,(int)$page);if(is_wp_error($rows)){$out['done']=false;return$out;}foreach(array_slice($rows,0,20)as$d){$out['items_retained']=true;if($d['actor']||$d['note']){$old=wp_json_encode($d);$d['actor']=0;$d['note']='';$d['redacted']=time();$n=$wpdb->query($wpdb->prepare('UPDATE %i SET payload=%s,signature=%s WHERE operation=%s AND user_id=%d AND BINARY payload=BINARY %s',self::table(),wp_json_encode($d),self::sign($d),$d['operation'],$u->ID,$old));if(1!==$n){$out['done']=false;return$out;}$out['items_removed']=true;}}$out['done']=count($rows)<=20;if($out['items_retained']){$out['messages'][]=__('Optional credit notes and staff identifiers were redacted. Minimal financial proof and unresolved holds remain; original access, purchases and media were not changed.','paid-membership');}return$out;}finally{\VWpaidMembership::financial_unlock($lock);}}
}
add_filter('wp_privacy_personal_data_exporters',array(Wallet_Credit_V1::class,'exporters'));
add_filter('wp_privacy_personal_data_erasers',array(Wallet_Credit_V1::class,'erasers'));
