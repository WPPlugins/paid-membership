<?php
/** Native, read-only wallet-renewal evidence. No correction or payment action is registered. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Reconciliation_Evidence_V1 {
 private static function error() { return new \WP_Error( 'vwpm_reconciliation', __( 'Reconciliation evidence is unavailable. Use a native administrator account with permission to inspect this site member. No financial or access record was changed.', 'paid-membership' ) ); }
 /** Fresh database stamp only; values remain internal and are never deserialized here. */
 private static function stamp( $uid ) {
  global $wpdb; $old = $wpdb->suppress_errors( true );
  try {
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed native metadata table/key, authorized site member, two-row duplicate detection, no writes.
   $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT umeta_id,meta_value FROM %i WHERE user_id=%d AND meta_key=%s ORDER BY umeta_id LIMIT 2', $wpdb->usermeta, $uid, Wallet_Memberships_V1::key() ), ARRAY_A );
   return $wpdb->last_error || ! is_array( $rows ) ? false : hash( 'sha256', wp_json_encode( $rows ) );
  } catch ( \Throwable $error ) { return false; } finally { $wpdb->suppress_errors( $old ); }
 }
 /** Reference text is a candidate lookup, not an immutable cycle binding. */
 private static function ledger( $uid, $reference, $ids ) {
  global $wpdb; $old = $wpdb->suppress_errors( true );
  try {
   // Source keys and embedded event IDs must agree, so a reference has at most one verified source.
   $id = 1 === count( $ids ) ? $ids[0] : 0;
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared fixed native ledger identifier, selected actor/site/type, verified source IDs, at most eleven rows.
   $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT transaction_id,user_id,blog_id,type,amount,currency,details,date FROM %i WHERE user_id=%d AND blog_id=%d AND type=%s AND (details LIKE %s OR transaction_id=%d) ORDER BY transaction_id DESC LIMIT 11', $wpdb->prefix . 'vw_micropay_transactions', $uid, get_current_blog_id(), Wallet_Memberships_V1::TYPE, '%' . $wpdb->esc_like( $reference ) . '%', $id ), ARRAY_A );
   return $wpdb->last_error || ! is_array( $rows ) ? false : $rows;
  } catch ( \Throwable $error ) { return false; } finally { $wpdb->suppress_errors( $old ); }
 }
 public static function snapshot( $uid, $reference = '', $page = 1 ) {
  if ( ! Wallet_Memberships_V1::reconciliation_allowed( $uid ) || ! is_string( $reference ) || ( '' !== $reference && ! Site_Memberships::uuid( $reference ) ) || ! is_int( $page ) || $page < 1 || $page > 26 ) { return self::error(); }
  $before = self::stamp( $uid ); if ( false === $before ) { return self::error(); }
  wp_cache_delete( $uid, 'user_meta' );
  try { $records = Wallet_Memberships_V1::reconciliation_records_v1( $uid ); } catch ( \Throwable $error ) { return self::error(); }
  if ( is_wp_error( $records ) ) { return self::error(); }
  $index = array();
  foreach ( $records['sources'] as $r ) { $index[ $r['event'] ] = array( 'reference' => $r['event'], 'label' => $r['label'], 'kind' => 'paid', 'at' => $r['starts'] ); }
  foreach ( $records['intents'] as $r ) { $index[ $r['event'] ] = array( 'reference' => $r['event'], 'label' => $r['label'], 'kind' => 'held', 'at' => $r['due'] ); }
  foreach ( $records['invalid_sources'] as $r ) { if ( ! isset( $index[ $r ] ) ) { $index[ $r ] = array( 'reference' => $r, 'label' => '', 'kind' => 'unverified', 'at' => 0 ); } }
  uasort( $index, static function( $a, $b ) { return $b['at'] <=> $a['at'] ?: strcmp( $a['reference'], $b['reference'] ); } );
  $out = array( 'schema' => 1, 'read_at' => time(), 'envelope_verified' => $records['envelope_verified'], 'unreferenced_holds' => $records['unreferenced_holds'], 'index' => array_slice( array_values( $index ), ( $page - 1 ) * 20, 20 ), 'index_pages' => max( 1, (int) ceil( count( $index ) / 20 ) ), 'page' => $page, 'reference' => $reference, 'comparison' => null );
  if ( '' === $reference ) { if ( self::stamp( $uid ) !== $before ) { return self::error(); } return $out; }
  $intents = array_values( array_filter( $records['intents'], static function( $r ) use ( $reference ) { return $reference === $r['event']; } ) );
  $sources = array_values( array_filter( $records['sources'], static function( $r ) use ( $reference ) { return $reference === $r['event']; } ) );
  $rows = self::ledger( $uid, $reference, array_values( array_unique( array_column( $sources, 'transaction' ) ) ) );
  if ( false === $rows ) { $out['comparison'] = array( 'status' => 'unavailable', 'intents' => $intents, 'sources' => $sources, 'ledger' => array(), 'pair_verified' => false, 'intent_matches_source' => false ); return $out; }
  $again = self::ledger( $uid, $reference, array_values( array_unique( array_column( $sources, 'transaction' ) ) ) ); $after = self::stamp( $uid );
  $ledger = array();
  foreach ( array_slice( $rows, 0, 10 ) as $r ) {
   if ( ! is_array( $r ) || (int) ( $r['user_id'] ?? 0 ) !== $uid || (int) ( $r['blog_id'] ?? 0 ) !== get_current_blog_id() || Wallet_Memberships_V1::TYPE !== ( $r['type'] ?? null ) || ! is_string( $r['amount'] ?? null ) || ! is_string( $r['currency'] ?? null ) ) { continue; }
   $debit = str_starts_with( $r['amount'], '-' ) ? Wallet_Memberships_V1::minor( substr( $r['amount'], 1 ) ) : false;
   $ledger[] = array( 'id' => (int) $r['transaction_id'], 'debit' => false === $debit ? null : $debit, 'currency' => $r['currency'], 'reference_in_text' => is_string( $r['details'] ?? null ) && str_contains( $r['details'], $reference ) );
  }
  $status = 'no_match'; $pair = false; $intent_match = false;
  if ( 1 === count( $sources ) && 1 === count( $ledger ) ) { $s = $sources[0]; $l = $ledger[0]; $pair = $l['id'] === $s['transaction'] && $l['debit'] === $s['price'] && $l['currency'] === $s['currency']; }
  if ( 1 === count( $intents ) && 1 === count( $sources ) ) { $a = $intents[0]; $s = $sources[0]; $intent_match = $a['derived_reference_matches'] && $a['consent'] === $s['consent'] && $a['plan'] === $s['plan'] && $a['price'] === $s['price'] && $a['currency'] === $s['currency'] && $a['days'] === $s['days']; }
  if ( false === $again || false === $after ) { $status = 'unavailable'; }
  elseif ( $before !== $after || $rows !== $again ) { $status = 'changed'; }
  elseif ( count( $rows ) > 10 ) { $status = 'limited'; }
  elseif ( ! $records['envelope_verified'] || in_array( $reference, $records['invalid_sources'], true ) ) { $status = 'unverified'; }
  elseif ( count( $intents ) > 1 || count( $sources ) > 1 || count( $ledger ) > 1 || count( $ledger ) !== count( $rows ) || ( $intents && ! $intents[0]['derived_reference_matches'] ) || ( $intents && $ledger && ( $intents[0]['price'] !== $ledger[0]['debit'] || $intents[0]['currency'] !== $ledger[0]['currency'] ) ) ) { $status = 'conflict'; }
  elseif ( $pair && ( ! $intents || $intent_match ) ) { $status = 'paired'; }
  elseif ( $sources && $ledger ) { $status = 'conflict'; }
  elseif ( $sources ) { $status = 'source_only'; }
  elseif ( $ledger ) { $status = 'debit_candidate'; }
  elseif ( $intents ) { $status = 'held_no_candidate'; }
  // Opaque witness binds proposal previews to the full bounded rows, including text/date changes omitted from the public projection.
  $out['witness'] = hash( 'sha256', wp_json_encode( array( $before, $rows ) ) );
  $out['comparison'] = array( 'status' => $status, 'intents' => $intents, 'sources' => $sources, 'ledger' => $ledger, 'pair_verified' => 'paired' === $status, 'intent_matches_source' => $intent_match ); return $out;
 }
 private static function labels() { return array( 'unavailable' => __( 'Evidence could not be read', 'paid-membership' ), 'changed' => __( 'Records changed during this comparison', 'paid-membership' ), 'limited' => __( 'Too many ledger candidates for a complete comparison', 'paid-membership' ), 'unverified' => __( 'Retained record verification needs review', 'paid-membership' ), 'conflict' => __( 'Conflicting evidence needs review', 'paid-membership' ), 'paired' => __( 'Native debit and signed paid term agree', 'paid-membership' ), 'source_only' => __( 'Signed paid term has no matching native debit in this read', 'paid-membership' ), 'debit_candidate' => __( 'Ledger candidate has no verified paid term in this read', 'paid-membership' ), 'held_no_candidate' => __( 'Held attempt has no matching native debit in this read', 'paid-membership' ), 'no_match' => __( 'No retained match found for this reference', 'paid-membership' ) ); }
 public static function render( $uid, $reference = '', $page = 1 ) {
  $out = self::snapshot( $uid, $reference, $page ); if ( is_wp_error( $out ) ) { return '<p class="notice notice-error">' . esc_html( $out->get_error_message() ) . '</p>'; }
  $base = array( 'page' => 'vwpm-renewal-health', 'view' => 'evidence', 'user' => $uid );
  $html = '<section class="vwpm-renewal-health"><h3><span class="dashicons dashicons-visibility" aria-hidden="true"></span> ' . esc_html__( 'Reconciliation evidence', 'paid-membership' ) . '</h3><p>' . esc_html__( 'Compare retained wallet-renewal records before considering a correction. This read-only view does not take payment, retry an attempt, restore a term, refund funds, clear a hold or change access.', 'paid-membership' ) . '</p>';
  /* translators: %s: local evidence-reading date and time. */
  $html .= '<p>' . esc_html( sprintf( __( 'Evidence read at %s. This is not a correction approval or payment-worker receipt.', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $out['read_at'] ) ) ) . '</p>';
  if ( ! $out['envelope_verified'] || $out['unreferenced_holds'] ) { $html .= '<p class="notice notice-warning">' . esc_html__( 'Some retained consent or reference information could not be verified. Independently signed paid records may still be inspected; no record was repaired or removed.', 'paid-membership' ) . '</p>'; }
  $html .= '<form method="get"><input type="hidden" name="page" value="vwpm-renewal-health"><input type="hidden" name="view" value="evidence"><input type="hidden" name="user" value="' . esc_attr( $uid ) . '"><p><label>' . esc_html__( 'Renewal reference', 'paid-membership' ) . ' <input name="evidence_ref" value="' . esc_attr( $reference ) . '" maxlength="36" size="38" placeholder="00000000-0000-4000-8000-000000000000"></label> <button class="button button-primary">' . esc_html__( 'Read evidence', 'paid-membership' ) . '</button></p></form>';
  if ( $out['comparison'] ) {
   $c = $out['comparison']; $labels = self::labels(); $html .= '<article class="vwpm-health-card"><h4>' . esc_html( $labels[ $c['status'] ] ) . '</h4><p><code>' . esc_html( $reference ) . '</code></p><p>' . esc_html__( 'Missing evidence is not proof that no payment occurred. A text reference is a lookup candidate, not an immutable financial binding. Keep held attempts paused while investigating.', 'paid-membership' ) . '</p><div class="vwpm-health-grid">';
   foreach ( $c['intents'] as $a ) {
    $html .= '<div><h4><span class="dashicons dashicons-clock" aria-hidden="true"></span> ' . esc_html__( 'Retained intent', 'paid-membership' ) . '</h4><p>' . esc_html( $a['label'] ) . '</p><p>' . esc_html( Wallet_Membership_UI::terms( $a['price'], $a['currency'], $a['days'] ) ) . '</p><p>' . esc_html( $a['derived_reference_matches'] ? __( 'Reference matches the captured consent and due cycle.', 'paid-membership' ) : __( 'Reference does not match the captured consent and due cycle.', 'paid-membership' ) ) . '</p><p>' . esc_html( ! $a['seed']['available'] ? __( 'The original payment-source integration is unavailable.', 'paid-membership' ) : ( $a['seed']['verified'] ? __( 'Original native payment source verified for this read.', 'paid-membership' ) : __( 'Original native payment source needs review.', 'paid-membership' ) ) ) . '</p></div>';
   }
   foreach ( $c['ledger'] as $l ) {
    /* translators: %d: native transaction identifier. */
    $html .= '<div><h4><span class="dashicons dashicons-list-view" aria-hidden="true"></span> ' . esc_html__( 'Native ledger candidate', 'paid-membership' ) . '</h4><p>' . esc_html( sprintf( __( 'Transaction #%d', 'paid-membership' ), $l['id'] ) ) . '</p><p>' . esc_html( null === $l['debit'] ? __( 'The recorded amount is not a supported native debit.', 'paid-membership' ) : Wallet_Memberships_V1::amount( $l['debit'] ) . ' ' . $l['currency'] ) . '</p><p>' . esc_html( $l['reference_in_text'] ? __( 'Reference appears in the ledger text.', 'paid-membership' ) : __( 'Reference is absent from the ledger text; the signed record identifies this transaction.', 'paid-membership' ) ) . '</p></div>';
   }
   foreach ( $c['sources'] as $s ) {
    $html .= '<div><h4><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' . esc_html__( 'Signed paid term', 'paid-membership' ) . '</h4><p>' . esc_html( $s['label'] ) . '</p><p>' . esc_html( Wallet_Membership_UI::terms( $s['price'], $s['currency'], $s['days'] ) ) . '</p>';
    $html .= '<p>' . esc_html( 'verified' === ( $s['receipt_status'] ?? '' ) ? __( 'Structured native renewal receipt verified.', 'paid-membership' ) : ( 'invalid' === ( $s['receipt_status'] ?? '' ) ? __( 'The structured receipt needs review; existing paid-source validation remains separate.', 'paid-membership' ) : __( 'Legacy paid record: no structured renewal receipt was captured.', 'paid-membership' ) ) ) . '</p>';
    /* translators: %1$s: retained term start; %2$s: retained term end. */
    $html .= '<p>' . esc_html( sprintf( __( 'Original term: %1$s to %2$s.', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $s['starts'] ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $s['ends'] ) ) ) . '</p></div>';
   }
   $html .= '</div><p>' . esc_html__( 'An agreeing pair does not clear an existing hold or authorize another charge. Native access rules and independent purchases still decide viewing. Financial corrections are not implemented on this screen.', 'paid-membership' ) . '</p></article>';
  }
  $html .= '<details' . ( '' === $reference ? ' open' : '' ) . '><summary>' . esc_html__( 'Retained renewal references', 'paid-membership' ) . '</summary><ul>';
  if ( ! $out['index'] ) { $html .= '<li>' . esc_html__( 'No retained referenced attempt or paid term is listed in this window. Use a known native renewal reference for a separate lookup.', 'paid-membership' ) . '</li>'; }
  foreach ( $out['index'] as $row ) { $html .= '<li><a href="' . esc_url( add_query_arg( $base + array( 'evidence_ref' => $row['reference'] ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $row['label'] ?: __( 'Unverified retained record', 'paid-membership' ) ) . '</a> <code>' . esc_html( $row['reference'] ) . '</code></li>'; }
  $html .= '</ul>';
  foreach ( array( 'previous' => $page > 1 ? $page - 1 : 0, 'next' => $page < $out['index_pages'] ? $page + 1 : 0 ) as $direction => $target ) { if ( $target ) { $html .= '<a class="button" href="' . esc_url( add_query_arg( $base + array( 'evidence_page' => $target ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( 'next' === $direction ? __( 'Next references', 'paid-membership' ) : __( 'Previous references', 'paid-membership' ) ) . '</a> '; } }
  return $html . '</details><details><summary>' . esc_html__( 'Comparison scope and correction policy', 'paid-membership' ) . '</summary><p>' . esc_html__( 'This view compares at most ten native renewal ledger candidates for one reference. It rereads the financial metadata and ledger to detect changes, but is not an atomic financial snapshot. Unavailable, changing or incomplete reads cannot authorize a repair.', 'paid-membership' ) . '</p><p>' . esc_html__( 'Token packages fund a shared wallet balance. A package receipt cannot establish which purchase funded this renewal. Use the separate renewal-health order context and native transactions; no external gateway or package credit is reconciled here.', 'paid-membership' ) . '</p><p>' . esc_html__( 'Keep originals and financial evidence. Reviewed source-specific corrections need separate policy, durable identity, current evidence, native permissions and explicit confirmation. Do not delete intent, force an unpaid order to completed, reset a receipt or retry an uncertain payment.', 'paid-membership' ) . '</p></details></section>';
 }
}
