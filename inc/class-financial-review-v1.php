<?php
/** Native proposal records only. No financial execution endpoint or access adapter. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Financial_Review_V1 {
 const KEY = '_vwpm_financial_review_signing_v1';
 private static $preview = null;
 private static $notice = '';
 public static function boot() {
  add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
  add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
 }
 public static function key() { return '_vwpm_financial_review_' . get_current_blog_id() . '_v1'; }
 private static function error() { return new \WP_Error( 'vwpm_financial_review', __( 'The review record could not be verified or saved. Use a permitted native administrator session, reread the timeline and prepare a fresh proposal. No financial or access operation is implemented here.', 'paid-membership' ) ); }
 private static function secret() { $v = get_option( self::KEY, false ); return is_string( $v ) && preg_match( '/^[a-f0-9]{64}$/D', $v ) ? $v : false; }
 private static function signature( $d ) { unset( $d['signature'] ); $key = self::secret(); return $key ? hash_hmac( 'sha256', wp_json_encode( $d ), $key . ':financial-review-v1' ) : ''; }
 private static function types() { return array( 'investigate' => __( 'Investigation only', 'paid-membership' ), 'credit_review' => __( 'Review a possible native wallet credit', 'paid-membership' ) ); }
 private static function read( $uid ) {
  global $wpdb; $old = $wpdb->suppress_errors( true );
  try {
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed protected JSON metadata, exact account/site key, duplicate detection; never unserialize.
   $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT umeta_id,meta_value FROM %i WHERE user_id=%d AND meta_key=%s ORDER BY umeta_id LIMIT 2', $wpdb->usermeta, $uid, self::key() ), ARRAY_A );
   if ( $wpdb->last_error || ! is_array( $rows ) || count( $rows ) > 1 ) { return self::error(); }
   if ( ! $rows ) { return array( 'row' => 0, 'raw' => '', 'data' => array( 'schema' => 1, 'site' => get_current_blog_id(), 'user' => $uid, 'revision' => 0, 'cases' => array(), 'signature' => '' ) ); }
   $raw = $rows[0]['meta_value']; if ( ! is_string( $raw ) || strlen( $raw ) > 1048576 ) { return self::error(); } $d = json_decode( $raw, true, 32 );
   if ( ! is_array( $d ) || 6 !== count( $d ) || 1 !== ( $d['schema'] ?? null ) || get_current_blog_id() !== ( $d['site'] ?? null ) || $uid !== ( $d['user'] ?? null ) || ! is_int( $d['revision'] ?? null ) || $d['revision'] < 1 || ! is_array( $d['cases'] ?? null ) || count( $d['cases'] ) > 40 || ! is_string( $d['signature'] ?? null ) || ! self::signature( $d ) || ! hash_equals( self::signature( $d ), $d['signature'] ) ) { return self::error(); }
   $seen = array();
   foreach ( $d['cases'] as $ref => $case ) {
    if ( ! Site_Memberships::uuid( $ref ) || ! is_array( $case ) || 3 !== count( $case ) || ! Site_Memberships::uuid( $case['id'] ?? null ) || ! is_int( $case['redacted_at'] ?? null ) || $case['redacted_at'] < 0 || ! is_array( $case['events'] ?? null ) || ! array_is_list( $case['events'] ) || ! $case['events'] || count( $case['events'] ) > 10 ) { return self::error(); }
    foreach ( $case['events'] as $e ) {
     if ( ! is_array( $e ) || 10 !== count( $e ) || ! Site_Memberships::uuid( $e['id'] ?? null ) || isset( $seen[ $e['id'] ] ) || ! is_int( $e['at'] ?? null ) || $e['at'] < 1 || ! is_int( $e['actor'] ?? null ) || $e['actor'] < 0 || ! isset( self::types()[ $e['type'] ?? '' ] ) || ! is_string( $e['note'] ?? null ) || strlen( $e['note'] ) > 1000 || ! is_string( $e['evidence'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $e['evidence'] ) || ! is_string( $e['status'] ?? null ) || ! in_array( $e['status'], array( 'paired', 'no_match', 'held_no_candidate', 'debit_candidate', 'source_only', 'conflict', 'unverified' ), true ) || ! is_array( $e['facts'] ?? null ) || ! is_int( $e['credit_minor'] ?? null ) || $e['credit_minor'] < 0 || false !== ( $e['financial_applied'] ?? null ) ) { return self::error(); }
     $f = $e['facts']; if ( 10 !== count( $f ) || $ref !== ( $f['reference'] ?? null ) || ! is_bool( $f['structured'] ?? null ) || ! is_string( $f['currency'] ?? null ) || strlen( $f['currency'] ) > 20 || ! is_string( $f['plan'] ?? null ) || ( '' !== $f['plan'] && ! Site_Memberships::uuid( $f['plan'] ) ) || ! is_string( $f['consent'] ?? null ) || ( '' !== $f['consent'] && ! Site_Memberships::uuid( $f['consent'] ) ) ) { return self::error(); }
     foreach ( array( 'transaction', 'amount', 'starts', 'ends', 'due' ) as $k ) { if ( ! is_int( $f[ $k ] ?? null ) || $f[ $k ] < 0 ) { return self::error(); } }
     if ( ( 'investigate' === $e['type'] && 0 !== $e['credit_minor'] ) || ( 'credit_review' === $e['type'] && ( ! $f['structured'] || 'paired' !== $e['status'] || $e['credit_minor'] !== $f['amount'] || $e['credit_minor'] < 1 ) ) ) { return self::error(); } $seen[ $e['id'] ] = true;
    }
   }
   return array( 'row' => (int) $rows[0]['umeta_id'], 'raw' => $raw, 'data' => $d );
  } catch ( \Throwable $error ) { return self::error(); } finally { $wpdb->suppress_errors( $old ); }
 }
 private static function writable() {
  global $wpdb; if ( 'wpdb' !== get_class( $wpdb ) || wp_using_ext_object_cache() ) { return false; }
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed native tables as prepared values; proposal storage needs an owned MySQL/MariaDB advisory lock and atomic statement.
  $engines = $wpdb->get_col( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (%s,%s)', $wpdb->users, $wpdb->usermeta ) );
  return ! $wpdb->last_error && 2 === count( $engines ) && ! array_filter( $engines, static function( $x ) { return 'innodb' !== strtolower( (string) $x ); } );
 }
 private static function write( $uid, $next, $old ) {
  global $wpdb; $next['revision'] = $old['data']['revision'] + 1; $next['signature'] = self::signature( $next ); $raw = wp_json_encode( $next );
  if ( ! $next['signature'] || ! is_string( $raw ) || strlen( $raw ) > 1048576 ) { return false; }
  if ( $old['row'] ) {
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact-row JSON CAS under this site's review lock; no financial table or access metadata is written.
   $n = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET meta_value=%s WHERE umeta_id=%d AND user_id=%d AND meta_key=%s AND BINARY meta_value=BINARY %s', $wpdb->usermeta, $raw, $old['row'], $uid, self::key(), $old['raw'] ) );
  } else {
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Insert only while the native account exists; site/account review lock serializes first creation.
   $n = $wpdb->query( $wpdb->prepare( 'INSERT INTO %i (user_id,meta_key,meta_value) SELECT ID,%s,%s FROM %i WHERE ID=%d', $wpdb->usermeta, self::key(), $raw, $wpdb->users, $uid ) );
  }
  wp_cache_delete( $uid, 'user_meta' ); if ( 1 !== $n ) { return false; } $check = self::read( $uid ); return ! is_wp_error( $check ) && $check['data'] === $next;
 }
 private static function evidence( $uid, $ref ) {
  $q = Reconciliation_Evidence_V1::snapshot( $uid, $ref ); if ( is_wp_error( $q ) || ! $q['comparison'] || in_array( $q['comparison']['status'], array( 'unavailable', 'changed', 'limited' ), true ) ) { return self::error(); }
  $c = $q['comparison']; $s = 1 === count( $c['sources'] ) ? $c['sources'][0] : array(); $receipt = 'verified' === ( $s['receipt_status'] ?? '' ) ? $s['receipt'] : null;
  $facts = array( 'reference' => $ref, 'transaction' => $s['transaction'] ?? 0, 'amount' => $s['price'] ?? 0, 'currency' => $s['currency'] ?? '', 'starts' => $s['starts'] ?? 0, 'ends' => $s['ends'] ?? 0, 'due' => $receipt['due'] ?? 0, 'structured' => (bool) $receipt, 'plan' => $s['plan'] ?? '', 'consent' => $s['consent'] ?? '' );
  return array( 'hash' => hash( 'sha256', wp_json_encode( array( get_current_blog_id(), $uid, $ref, $q['witness'] ?? '', $c ) ) ), 'status' => $c['status'], 'facts' => $facts );
 }
 public static function snapshot( $uid ) { if ( ! Wallet_Memberships_V1::reconciliation_allowed( $uid ) ) { return self::error(); } $r = self::read( $uid ); return is_wp_error( $r ) ? $r : $r['data']; }
 /** A saved proposal is evidence for a fresh, separate native credit review, never execution authority. */
 public static function credit_basis_v1( $uid, $ref, $proposal ) {
  if ( ! Site_Memberships::uuid( $ref ) || ! Site_Memberships::uuid( $proposal ) ) { return self::error(); }
  $r = self::snapshot( $uid ); $e = self::evidence( $uid, $ref );
  if ( is_wp_error( $r ) || is_wp_error( $e ) || 'paired' !== $e['status'] || ! $e['facts']['structured'] ) { return self::error(); }
  foreach ( $r['cases'][ $ref ]['events'] ?? array() as $event ) {
   if ( $proposal === $event['id'] && 'credit_review' === $event['type'] && $event['facts'] === $e['facts'] && hash_equals( $event['evidence'], $e['hash'] ) ) { return array( 'revision' => $r['revision'], 'evidence' => $e, 'proposal' => $proposal ); }
  }
  return self::error();
 }
 public static function preview( $uid, $ref, $type, $note ) {
  if ( ! Wallet_Memberships_V1::reconciliation_allowed( $uid ) || ! Site_Memberships::uuid( $ref ) || ! is_string( $type ) || ! isset( self::types()[ $type ] ) || ! is_string( $note ) || strlen( $note ) > 1000 || wp_check_invalid_utf8( $note ) !== $note ) { return self::error(); }
  $r = self::read( $uid ); $e = self::evidence( $uid, $ref ); if ( is_wp_error( $r ) || is_wp_error( $e ) || ( 'credit_review' === $type && ( 'paired' !== $e['status'] || ! $e['facts']['structured'] ) ) ) { return self::error(); }
  $d = array( 'schema' => 1, 'site' => get_current_blog_id(), 'user' => $uid, 'actor' => get_current_user_id(), 'session' => hash( 'sha256', wp_get_session_token() ), 'expires' => time() + 600, 'operation' => wp_generate_uuid4(), 'reference' => $ref, 'type' => $type, 'note' => sanitize_textarea_field( $note ), 'revision' => $r['data']['revision'], 'evidence' => $e );
  $payload = base64_encode( wp_json_encode( $d ) ); return array( 'data' => $d, 'payload' => $payload, 'signature' => hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) . ':review-preview-v1' ) );
 }
 public static function save( $uid, $payload, $signature, $nonce, $confirm ) {
  if ( ! Wallet_Memberships_V1::reconciliation_allowed( $uid ) || '1' !== $confirm || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_financial_review_' . $uid ) || ! is_string( $payload ) || strlen( $payload ) > 16000 || ! is_string( $signature ) || ! hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) . ':review-preview-v1' ), $signature ) ) { return self::error(); }
  $d = json_decode( base64_decode( $payload, true ) ?: '', true, 32 );
  if ( ! is_array( $d ) || 12 !== count( $d ) || 1 !== ( $d['schema'] ?? null ) || get_current_blog_id() !== ( $d['site'] ?? null ) || $uid !== ( $d['user'] ?? null ) || get_current_user_id() !== ( $d['actor'] ?? null ) || ! is_string( $d['session'] ?? null ) || ! hash_equals( hash( 'sha256', wp_get_session_token() ), $d['session'] ) || ! is_int( $d['expires'] ?? null ) || $d['expires'] < time() || $d['expires'] > time() + 600 || ! Site_Memberships::uuid( $d['operation'] ?? null ) || ! Site_Memberships::uuid( $d['reference'] ?? null ) || ! is_int( $d['revision'] ?? null ) || ! is_array( $d['evidence'] ?? null ) || ! is_string( $d['note'] ?? null ) || strlen( $d['note'] ) > 1000 || ! is_string( $d['type'] ?? null ) || ! isset( self::types()[ $d['type'] ] ) ) { return self::error(); }
  global $wpdb; $errors = $wpdb->suppress_errors( true ); $retries = $wpdb->reconnect_retries; $wpdb->reconnect_retries = 0; $lock = false;
  try {
   if ( ! self::writable() || ! ( $lock = \VWpaidMembership::financial_lock( 'financial-review:' . $uid ) ) ) { return self::error(); }
   $old = self::read( $uid ); if ( is_wp_error( $old ) ) { return $old; }
   foreach ( $old['data']['cases'] as $case ) { foreach ( $case['events'] as $event ) { if ( $event['id'] === $d['operation'] ) { return array( 'case' => $case['id'], 'event' => $event['id'], 'replayed' => true ); } } }
   $fresh = self::evidence( $uid, $d['reference'] );
   if ( ! Wallet_Memberships_V1::reconciliation_allowed( $uid ) || $d['revision'] !== $old['data']['revision'] || is_wp_error( $fresh ) || $fresh !== $d['evidence'] || ( 'credit_review' === $d['type'] && ( 'paired' !== $fresh['status'] || ! $fresh['facts']['structured'] ) ) ) { return self::error(); }
   $next = $old['data']; $ref = $d['reference'];
   if ( ! isset( $next['cases'][ $ref ] ) ) { if ( count( $next['cases'] ) >= 40 ) { return self::error(); } $next['cases'][ $ref ] = array( 'id' => wp_generate_uuid4(), 'redacted_at' => 0, 'events' => array() ); }
   if ( count( $next['cases'][ $ref ]['events'] ) >= 10 ) { return self::error(); }
   if ( false === get_option( self::KEY, false ) ) { add_option( self::KEY, bin2hex( random_bytes( 32 ) ), '', false ); }
   if ( ! self::secret() ) { return self::error(); }
   $next['cases'][ $ref ]['events'][] = array( 'id' => $d['operation'], 'at' => time(), 'actor' => $d['actor'], 'type' => $d['type'], 'note' => $d['note'], 'evidence' => $fresh['hash'], 'status' => $fresh['status'], 'facts' => $fresh['facts'], 'credit_minor' => 'credit_review' === $d['type'] ? $fresh['facts']['amount'] : 0, 'financial_applied' => false );
   if ( ! self::write( $uid, $next, $old ) ) { return self::error(); }
   return array( 'case' => $next['cases'][ $ref ]['id'], 'event' => $d['operation'], 'replayed' => false );
  } catch ( \Throwable $error ) { return self::error(); } finally { if ( $lock ) { \VWpaidMembership::financial_unlock( $lock ); } $wpdb->reconnect_retries = $retries; $wpdb->suppress_errors( $errors ); }
 }
 public static function handle( $uid, $ref ) {
  if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) { return; }
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Explicit native actor/object authorization and uid-bound nonce are checked below before preview/save.
  $in = wp_unslash( $_POST );
  if ( ! Wallet_Memberships_V1::reconciliation_allowed( $uid ) || ! is_string( $in['_wpnonce'] ?? null ) || ! wp_verify_nonce( $in['_wpnonce'], 'vwpm_financial_review_' . $uid ) ) { self::$notice = self::error()->get_error_message(); return; }
  if ( 'preview' === ( $in['review_action'] ?? null ) ) { $r = self::preview( $uid, $ref, $in['review_type'] ?? null, $in['review_note'] ?? null ); if ( ! is_wp_error( $r ) ) { self::$preview = $r; return; } }
  elseif ( 'save' === ( $in['review_action'] ?? null ) ) { $r = self::save( $uid, $in['review_payload'] ?? null, $in['review_signature'] ?? null, $in['_wpnonce'], $in['review_confirm'] ?? null ); if ( ! is_wp_error( $r ) ) { self::$notice = __( 'Review proposal recorded. No payment, credit, refund, access change or hold-clear was performed.', 'paid-membership' ); return; } }
  self::$notice = self::error()->get_error_message();
 }
 private static function facts( $e ) {
  $f = $e['facts']; $html = '<p>' . esc_html__( 'Financial operations and access changes: none.', 'paid-membership' ) . '</p>';
  if ( $f['transaction'] ) {
   /* translators: %1$d: original native transaction ID; %2$s: original amount and unit. */
   $html .= '<p>' . esc_html( sprintf( __( 'Original transaction #%1$d: %2$s.', 'paid-membership' ), $f['transaction'], Wallet_Memberships_V1::amount( $f['amount'] ) . ' ' . $f['currency'] ) ) . '</p>';
  }
  if ( $f['starts'] && $f['ends'] ) {
   /* translators: %1$s: original paid-term start; %2$s: original paid-term end. */
   $html .= '<p>' . esc_html( sprintf( __( 'Original paid period: %1$s to %2$s. These dates are retained.', 'paid-membership' ), wp_date( 'Y-m-d H:i', $f['starts'] ), wp_date( 'Y-m-d H:i', $f['ends'] ) ) ) . '</p>';
  }
  if ( $e['credit_minor'] ) {
   /* translators: %s: original debit amount and wallet unit, before cumulative credit limits. */
   $html .= '<p><strong>' . esc_html( sprintf( __( 'Original debit ceiling: %s. This proposal applies no credit.', 'paid-membership' ), Wallet_Memberships_V1::amount( $e['credit_minor'] ) . ' ' . $f['currency'] ) ) . '</strong></p><p>' . esc_html__( 'Use the separate wallet credit review to choose all or part of the remaining debit. Its current cumulative limits, policy and explicit confirmation are checked before any credit.', 'paid-membership' ) . '</p>';
  }
  return $html . '<p>' . esc_html( $f['structured'] ? __( 'A structured native renewal receipt was verified for this proposal.', 'paid-membership' ) : __( 'No verified structured receipt supports this investigation. Legacy text matches are not upgraded into financial proof.', 'paid-membership' ) ) . '</p>';
 }
 public static function render( $uid, $ref = '' ) {
  $state = self::snapshot( $uid ); if ( is_wp_error( $state ) ) { return '<p class="notice notice-error">' . esc_html( $state->get_error_message() ) . '</p>'; }
  $html = '<section class="vwpm-renewal-health"><h3><span class="dashicons dashicons-backup" aria-hidden="true"></span> ' . esc_html__( 'Financial review timeline', 'paid-membership' ) . '</h3><p>' . esc_html__( 'Preview and retain review proposals only. Saving a proposal does not approve or execute a payment, credit, refund, retry, source repair, access change or hold-clear.', 'paid-membership' ) . '</p>';
  if ( self::$notice ) { $html .= '<p class="notice notice-info">' . esc_html( self::$notice ) . '</p>'; }
  $base = array( 'page' => 'vwpm-renewal-health', 'view' => 'review', 'user' => $uid );
  $html .= '<form method="get"><input type="hidden" name="page" value="vwpm-renewal-health"><input type="hidden" name="view" value="review"><input type="hidden" name="user" value="' . esc_attr( $uid ) . '"><p><label>' . esc_html__( 'Renewal reference', 'paid-membership' ) . ' <input name="evidence_ref" value="' . esc_attr( $ref ) . '" maxlength="36" size="38"></label> <button class="button">' . esc_html__( 'Read timeline', 'paid-membership' ) . '</button></p></form>';
  if ( self::$preview ) {
   $p = self::$preview; $d = $p['data']; $e = array( 'facts' => $d['evidence']['facts'], 'credit_minor' => 'credit_review' === $d['type'] ? $d['evidence']['facts']['amount'] : 0 );
   $html .= '<article class="vwpm-health-card"><h4>' . esc_html__( 'Review the exact proposal before saving', 'paid-membership' ) . '</h4><p><strong>' . esc_html( self::types()[ $d['type'] ] ) . '</strong></p>' . self::facts( $e ) . '<p>' . esc_html( $d['note'] ) . '</p><p>' . esc_html__( 'This preview expires after ten minutes and is bound to this administrator session, account, site, evidence and timeline revision.', 'paid-membership' ) . '</p><form method="post"><input type="hidden" name="review_action" value="save"><input type="hidden" name="review_payload" value="' . esc_attr( $p['payload'] ) . '"><input type="hidden" name="review_signature" value="' . esc_attr( $p['signature'] ) . '">' . wp_nonce_field( 'vwpm_financial_review_' . $uid, '_wpnonce', false, false ) . '<p><label><input type="checkbox" name="review_confirm" value="1" required> ' . esc_html__( 'Save only this review proposal; perform no financial or access operation.', 'paid-membership' ) . '</label></p><button class="button button-primary">' . esc_html__( 'Record proposal only', 'paid-membership' ) . '</button></form></article>';
  }
  if ( Site_Memberships::uuid( $ref ) ) {
   $case = $state['cases'][ $ref ] ?? null; $now = self::evidence( $uid, $ref );
   $history = '';
   if ( $case ) {
    $history .= '<h4>' . esc_html__( 'Retained review history', 'paid-membership' ) . '</h4><p><code>' . esc_html( $case['id'] ) . '</code></p>';
    if ( $case['redacted_at'] ) { $history .= '<p>' . esc_html__( 'Optional review notes and staff identifiers were removed by the native privacy erasure workflow. Minimal proposal facts are retained.', 'paid-membership' ) . '</p>'; }
    foreach ( array_reverse( $case['events'] ) as $index => $e ) {
     /* translators: %1$s: proposal date; %2$s: proposal type. */
     $label = sprintf( __( '%1$s — %2$s', 'paid-membership' ), wp_date( 'Y-m-d H:i', $e['at'] ), self::types()[ $e['type'] ] );
     $history .= '<details class="vwpm-health-card"' . ( 0 === $index ? ' open' : '' ) . '><summary><strong>' . esc_html( $label ) . '</strong></summary>' . self::facts( $e ) . '<p>' . esc_html( $e['note'] ) . '</p><p>' . esc_html( ! is_wp_error( $now ) && hash_equals( $e['evidence'], $now['hash'] ) ? __( 'The current comparison matches this saved evidence. This is not financial approval.', 'paid-membership' ) : __( 'Current evidence differs or cannot be read. Prepare a new review; this record is not financial approval.', 'paid-membership' ) ) . '</p><p><code>' . esc_html( $e['id'] ) . '</code></p></details>';
    }
   } else { $history .= '<p>' . esc_html__( 'No review case has been recorded for this reference.', 'paid-membership' ) . '</p>'; }
   $html .= '<details><summary>' . esc_html__( 'Prepare a proposal', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Choose investigation for legacy or incomplete records. A possible credit proposal requires agreeing native debit/paid-term evidence and a verified structured receipt; it still cannot be executed here.', 'paid-membership' ) . '</p><form method="post"><input type="hidden" name="review_action" value="preview">' . wp_nonce_field( 'vwpm_financial_review_' . $uid, '_wpnonce', false, false );
   foreach ( self::types() as $key => $label ) { $html .= '<p><label><input type="radio" name="review_type" value="' . esc_attr( $key ) . '"' . ( 'investigate' === $key ? ' checked' : '' ) . '> ' . esc_html( $label ) . '</label></p>'; }
   $html .= '<p><label>' . esc_html__( 'Private review note', 'paid-membership' ) . '<br><textarea name="review_note" rows="3" maxlength="1000"></textarea></label></p><p>' . esc_html__( 'Keep credentials, payment-card details and unrelated personal information out of notes.', 'paid-membership' ) . '</p><button class="button">' . esc_html__( 'Preview proposal', 'paid-membership' ) . '</button></form></details><p><a class="button" href="' . esc_url( add_query_arg( array( 'page' => 'vwpm-renewal-health', 'view' => 'evidence', 'user' => $uid, 'evidence_ref' => $ref ), admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Compare current evidence', 'paid-membership' ) . '</a></p>';
   $html .= '<p><a class="button" href="' . esc_url( add_query_arg( array( 'page' => 'vwpm-renewal-health', 'view' => 'credits', 'user' => $uid, 'evidence_ref' => $ref ), admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Review wallet credit options separately', 'paid-membership' ) . '</a></p>';
   $html .= $history;
  }
  $html .= '<details><summary>' . esc_html__( 'Recorded cases and renewal references', 'paid-membership' ) . '</summary><ul>';
  foreach ( array_reverse( $state['cases'], true ) as $reference => $case ) { $html .= '<li><a href="' . esc_url( add_query_arg( $base + array( 'evidence_ref' => $reference ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $reference ) . '</a></li>'; }
  $q = Reconciliation_Evidence_V1::snapshot( $uid ); if ( ! is_wp_error( $q ) ) { foreach ( $q['index'] as $row ) { if ( ! isset( $state['cases'][ $row['reference'] ] ) ) { $html .= '<li><a href="' . esc_url( add_query_arg( $base + array( 'evidence_ref' => $row['reference'] ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $row['label'] ?: $row['reference'] ) . '</a></li>'; } } }
  return $html . '</ul></details><details><summary>' . esc_html__( 'Review storage, permissions and retention', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Proposal storage is optional: it starts only after explicit native confirmation. Previews and reads store no case. The first writer supports core WordPress MySQL/MariaDB, InnoDB and request-local caching. Up to forty cases with ten proposals each are retained per site account; limits never discard older records. No external gateway is queried and no agent financial tool is added.', 'paid-membership' ) . '</p><p>' . esc_html__( 'Native privacy export includes the account’s proposal facts, excluding private staff notes and staff identifiers. Erasure removes optional notes and staff identifiers while retaining minimal review evidence; existing payment, consent and access records keep their separate native retention rules.', 'paid-membership' ) . '</p></details></section>';
 }
 public static function exporters( $v ) { $v['vwpm-financial-review'] = array( 'exporter_friendly_name' => __( 'Financial review proposals', 'paid-membership' ), 'callback' => array( __CLASS__, 'export' ) ); return $v; }
 public static function erasers( $v ) { $v['vwpm-financial-review'] = array( 'eraser_friendly_name' => __( 'Financial review proposals', 'paid-membership' ), 'callback' => array( __CLASS__, 'erase' ) ); return $v; }
 public static function export( $email, $page = 1 ) {
  $u = get_user_by( 'email', $email ); $out = array( 'data' => array(), 'done' => true ); if ( ! $u || ! Wallet_Memberships_V1::actor( $u->ID ) || (int) $page > 1 ) { return $out; } $r = self::read( $u->ID ); if ( is_wp_error( $r ) ) { $out['done'] = false; return $out; }
  foreach ( $r['data']['cases'] as $case ) { foreach ( $case['events'] as $event ) { unset( $event['note'], $event['actor'], $event['evidence'] ); $out['data'][] = array( 'group_id' => 'vwpm-financial-review', 'group_label' => __( 'Financial review proposals', 'paid-membership' ), 'item_id' => $event['id'], 'data' => array( array( 'name' => __( 'Proposal only; no financial operation performed', 'paid-membership' ), 'value' => wp_json_encode( $event ) ) ) ); } } return $out;
 }
 public static function erase( $email, $page = 1 ) {
  $out = array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ); $u = get_user_by( 'email', $email ); if ( ! $u || ! Wallet_Memberships_V1::actor( $u->ID ) || (int) $page > 1 ) { return $out; }
  global $wpdb; $errors = $wpdb->suppress_errors( true ); $retries = $wpdb->reconnect_retries; $wpdb->reconnect_retries = 0; $lock = false;
  try {
   $old = self::read( $u->ID ); if ( is_wp_error( $old ) ) { $out['done'] = false; $out['items_retained'] = true; return $out; } if ( ! $old['data']['cases'] ) { return $out; }
   $out['items_retained'] = true; if ( ! self::writable() || ! ( $lock = \VWpaidMembership::financial_lock( 'financial-review:' . $u->ID ) ) ) { $out['done'] = false; return $out; }
   $old = self::read( $u->ID ); if ( is_wp_error( $old ) ) { $out['done'] = false; return $out; } $next = $old['data'];
   foreach ( $next['cases'] as &$case ) { $changed = false; foreach ( $case['events'] as &$event ) { if ( '' !== $event['note'] || 0 !== $event['actor'] ) { $event['note'] = ''; $event['actor'] = 0; $changed = true; } } unset( $event ); if ( $changed ) { $case['redacted_at'] = time(); } } unset( $case );
   if ( $next !== $old['data'] ) { if ( ! self::write( $u->ID, $next, $old ) ) { $out['done'] = false; return $out; } $out['items_removed'] = true; }
   $out['messages'][] = __( 'Optional financial-review notes and staff identifiers were removed where present. Minimal proposal facts remain for review; no payment or access record was changed.', 'paid-membership' ); return $out;
  } catch ( \Throwable $error ) { $out['done'] = false; $out['items_retained'] = true; return $out; } finally { if ( $lock ) { \VWpaidMembership::financial_unlock( $lock ); } $wpdb->reconnect_retries = $retries; $wpdb->suppress_errors( $errors ); }
 }
}
Financial_Review_V1::boot();
