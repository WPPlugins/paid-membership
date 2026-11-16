<?php
/** Read-only native operation investigation. No financial command or evidence repair. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Wallet_Credit_Investigation_V1 {
 public static function url( $uid, $operation ) {
  return add_query_arg( array( 'page'=>'vwpm-renewal-health', 'view'=>'credits', 'user'=>$uid, 'credit_operation'=>$operation ), admin_url( 'admin.php' ) );
 }
 public static function render( $uid, $operation ) {
  $d = Wallet_Credit_V1::investigation_v1( $uid, $operation );
  if ( is_wp_error( $d ) ) { return '<section class="vwpm-renewal-health"><h3>'.esc_html__('Credit investigation unavailable','paid-membership').'</h3><p>'.esc_html__('The selected operation could not be verified for this account. Missing or failed evidence does not prove that a credit failed. Keep existing holds and original records; do not repeat a financial action.','paid-membership').'</p></section>'; }
  $labels = array(
   'unavailable'=>__('Credit evidence could not be read','paid-membership'),
   'changed'=>__('Evidence changed during this read','paid-membership'),
   'held_no_candidate'=>__('Held intent; no matching transaction found in this read','paid-membership'),
   'held_candidate'=>__('Held intent with a transaction candidate','paid-membership'),
   'committed_missing'=>__('Committed record; transaction evidence missing','paid-membership'),
   'committed_verified'=>__('Committed receipt and native transaction agree','paid-membership'),
   'conflict'=>__('Credit evidence needs investigation','paid-membership'),
  );
  $original = array( 'unavailable'=>__('The original debit could not be read.','paid-membership'), 'missing'=>__('The original debit was not found in this read.','paid-membership'), 'different'=>__('The original debit does not agree on the recorded account, amount and unit.','paid-membership'), 'agrees'=>__('The original debit agrees on the recorded account, amount and unit.','paid-membership') );
  $html='<section class="vwpm-renewal-health vwpm-credit-investigation"><h3><span class="dashicons dashicons-search" aria-hidden="true"></span> '.esc_html__('Investigate credit outcome','paid-membership').'</h3><p>'.esc_html__('Read-only evidence comparison. Opening, refreshing or submitting to this view does not apply credit, clear a hold, repair evidence or change access.','paid-membership').'</p><p><strong>'.esc_html($labels[$d['status']]).'</strong></p>';
  if ( 'held' === $d['recorded_status'] && 'changed' !== $d['status'] ) { $html.='<p class="notice notice-warning">'.esc_html__('This operation remains held. Even an agreeing transaction candidate is not a committed receipt. Further credits against this original debit stay blocked; do not retry or create another proposal to bypass the hold.','paid-membership').'</p>'; }
  $html.='<div class="vwpm-health-grid"><article class="vwpm-health-card"><h4><span class="dashicons dashicons-clipboard" aria-hidden="true"></span> '.esc_html__('Retained operation','paid-membership').'</h4><p><code>'.esc_html($d['operation']).'</code></p>';
  /* translators: %1$s: operation amount; %2$s: wallet unit; %3$d: original debit identifier. */
  $html.='<p>'.esc_html(sprintf(__('Credit amount: %1$s %2$s. Original debit: #%3$d.','paid-membership'),Wallet_Credit_V1::decimal($d['amount']),$d['currency'],$d['debit'])).'</p>';
  /* translators: %1$s: original paid start; %2$s: original paid expiry. */
  $html.='<p>'.esc_html(sprintf(__('Original access period retained: %1$s to %2$s.','paid-membership'),wp_date('Y-m-d H:i',$d['starts']),wp_date('Y-m-d H:i',$d['ends']))).'</p></article><article class="vwpm-health-card"><h4><span class="dashicons dashicons-media-spreadsheet" aria-hidden="true"></span> '.esc_html__('Current evidence','paid-membership').'</h4><p>'.esc_html($original[$d['original_status']]).'</p>';
  if ( $d['budget_available'] ) {
   /* translators: %1$s: cumulative credited/held amount; %2$s: remaining original-debit budget; %3$s: wallet unit. */
   $html.='<p>'.esc_html(sprintf(__('Credited or held across this debit: %1$s. Remaining limit: %2$s %3$s.','paid-membership'),Wallet_Credit_V1::decimal($d['reserved']),Wallet_Credit_V1::decimal($d['remaining']),$d['currency'])).'</p>';
   if ( $d['debit_held'] ) { $html.='<p>'.esc_html__('At least one retained hold blocks further credit for this debit. The remaining limit is not permission to apply another credit.','paid-membership').'</p>'; }
  } else { $html.='<p>'.esc_html__('The cumulative credit limit could not be verified. No available amount is assumed.','paid-membership').'</p>'; }
  foreach ( $d['candidates'] as $r ) {
   /* translators: %1$d: native transaction ID; %2$s: evidence comparison. */
   $html.='<p>'.esc_html(sprintf(__('Native transaction #%1$d: %2$s','paid-membership'),$r['transaction'],$r['receipt_verified']?__('Exact committed receipt match.','paid-membership'):($r['fields_agree']?__('Recorded amount, balance and unit agree; this alone does not confirm commitment.','paid-membership'):__('Recorded credit fields differ.','paid-membership')))).'</p>';
  }
  if ( ! $d['candidates'] ) { $html.='<p>'.esc_html__('No transaction candidate is displayed. Absence or a failed read is not proof that funds were unchanged.','paid-membership').'</p>'; }
  if ( $d['limited'] ) { $html.='<p>'.esc_html__('More transaction candidates exist than this bounded comparison displays. Treat the evidence as incomplete.','paid-membership').'</p>'; }
  $html.='</article></div><details open><summary><span class="dashicons dashicons-editor-help" aria-hidden="true"></span> '.esc_html__('Safe investigation steps','paid-membership').'</summary><ol><li>'.esc_html__('Retain the operation, original debit, paid source and independent purchases. Never reset a receipt or delete evidence to make a retry possible.','paid-membership').'</li><li>'.esc_html__('Compare the original renewal evidence and native transaction history. A wallet balance alone cannot identify whether this particular operation committed.','paid-membership').'</li><li>'.esc_html__('If evidence is incomplete, changed or conflicting, keep the hold and ask the site administrator or technical support to investigate. This screen provides no retry, hold-clear or financial correction action.','paid-membership').'</li></ol></details>';
  $base=array('page'=>'vwpm-renewal-health','user'=>$uid,'evidence_ref'=>$d['reference']);
  $html.='<p><a class="button" href="'.esc_url(add_query_arg($base+array('view'=>'evidence'),admin_url('admin.php'))).'">'.esc_html__('Compare original renewal','paid-membership').'</a> <a class="button" href="'.esc_url(add_query_arg($base+array('view'=>'credits'),admin_url('admin.php'))).'">'.esc_html__('Back to credit history','paid-membership').'</a> <a class="button" href="'.esc_url(self::url($uid,$operation)).'">'.esc_html__('Refresh read-only evidence','paid-membership').'</a></p><details><summary>'.esc_html__('How this comparison works','paid-membership').'</summary><p>'.esc_html__('Uses the signed account/site operation and its exact native transaction identity. Displays at most two credit candidates; another row detects an incomplete comparison. Evidence is reread to detect observed changes, but this is not an atomic financial snapshot. It neither validates a gateway refund nor changes the original membership/access rules.','paid-membership').'</p></details></section>';
  return $html;
 }
}
