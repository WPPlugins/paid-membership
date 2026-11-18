<?php
/** Native-only credit review. Financial proposals and execution are separate actions. */
namespace VideoWhisper\PaidContent;
if ( ! defined('ABSPATH') ) { exit; }
final class Wallet_Credit_UI_V1 {
 private static $preview=null;
 private static $notice='';
 private static $notice_type='info';
 private static $notice_title='';
 private static $recovery=null;
 public static function handle($uid,$ref){
  self::$preview=null;self::$notice='';self::$notice_title='';self::$notice_type='info';self::$recovery=null;
  if('POST'!==($_SERVER['REQUEST_METHOD']??'')){return;} // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Fixed method dispatch.
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Native session/object and operation-specific nonce are verified before all operations below.
  $in=wp_unslash($_POST);$r=Wallet_Credit_V1::error();
  if(!Wallet_Credit_V1::allowed($uid)){self::failure($r,$uid,$ref,$in);return;}
  if('settings'===($in['credit_action']??null)){
   if(!isset($in['credit_enabled'])||'1'===$in['credit_enabled']){$r=Wallet_Credit_V1::settings(isset($in['credit_enabled']),$in['credit_retention']??null,$in['credit_fingerprint']??null,$in['_wpnonce']??null,$in['credit_confirm']??null);}
   if(true===$r){self::$notice_type='success';self::$notice_title=__('Settings saved','paid-membership');self::$notice=__('Credit settings saved. No credit was applied; retained records and unresolved holds are unchanged.','paid-membership');return;}
  }elseif('preview'===($in['credit_action']??null)&&is_string($in['_wpnonce']??null)&&wp_verify_nonce($in['_wpnonce'],'vwpm_wallet_credit_'.$uid)){
   $r=Wallet_Credit_V1::preview($uid,$ref,$in['credit_proposal']??null,$in['credit_amount']??null,$in['credit_note']??null);if(!is_wp_error($r)){self::$preview=$r;return;}
  }elseif('review_again'===($in['credit_action']??null)){
   $r=Wallet_Credit_V1::recover_review($uid,$ref,$in['credit_payload']??null,$in['credit_signature']??null,$in['_wpnonce']??null);
   if(!is_wp_error($r)){self::$preview=$r;self::$notice_title=__('Fresh credit review ready','paid-membership');self::$notice=__('The audit and current limits were checked again. No credit was applied. Review the new details and confirm separately.','paid-membership');return;}
  }elseif('apply'===($in['credit_action']??null)){
   $r=Wallet_Credit_V1::apply($uid,$in['credit_payload']??null,$in['credit_signature']??null,$in['_wpnonce']??null,$in['credit_confirm']??null);
   if(!is_wp_error($r)){self::$notice_type='success';self::$notice_title=__('Wallet credit committed','paid-membership');self::$notice=$r['replayed']?__('This credit was already committed. No additional credit was applied.','paid-membership'):__('Wallet credit committed. Original debits, paid dates, access, consent, approvals and originals are retained.','paid-membership');return;}
  }
  self::failure(is_wp_error($r)?$r:Wallet_Credit_V1::error(),$uid,$ref,$in);
 }
 private static function failure($error,$uid,$ref,$in){
  self::$notice=$error->get_error_message();self::$notice_type='error';self::$notice_title=__('Credit outcome needs review','paid-membership');
  if('vwpm_wallet_credit_review_expired'!==$error->get_error_code()){return;}
  self::$notice_type='warning';self::$notice_title=__('Credit review expired','paid-membership');$d=$error->get_error_data();
  if(is_array($d)&&$ref===($d['reference']??null)&&!empty($d['recoverable'])&&is_string($in['credit_payload']??null)&&is_string($in['credit_signature']??null)){
   self::$recovery=array('payload'=>$in['credit_payload'],'signature'=>$in['credit_signature']);
  }
 }
 private static function review_again($uid,$p){
  return '<form method="post" class="vwpm-credit-recovery"><input type="hidden" name="credit_action" value="review_again"><input type="hidden" name="credit_payload" value="'.esc_attr($p['payload']).'"><input type="hidden" name="credit_signature" value="'.esc_attr($p['signature']).'">'.wp_nonce_field('vwpm_wallet_credit_'.$uid,'_wpnonce',false,false).'<p>'.esc_html__('This checks the audit and prepares a fresh review only when current evidence permits it. It does not apply credit or clear a hold.','paid-membership').'</p><button class="button"><span class="dashicons dashicons-update" aria-hidden="true"></span> '.esc_html__('Check audit and review again','paid-membership').'</button></form>';
 }
 private static function review_assets(){
  wp_enqueue_script('vwpm-credit-review',plugins_url('interface/credit-review.js',dirname(__FILE__)),array(),'4.29.0',true);
  wp_localize_script('vwpm-credit-review','vwpmCreditReview',array(
   /* translators: %1$s: minutes and seconds remaining before this review expires. */
   'remaining'=>__('Review expires in %1$s.','paid-membership'),
   'expired'=>__('This review has expired. Check the audit and review again before confirming any credit.','paid-membership'),
  ));
 }
 private static function link($uid,$ref,$view){return add_query_arg(array('page'=>'vwpm-renewal-health','view'=>$view,'user'=>$uid,'evidence_ref'=>$ref),admin_url('admin.php'));}
 public static function render($uid,$ref='',$operation=''){
  if(''!==$operation){return Wallet_Credit_Investigation_V1::render($uid,$operation);}
  if(!Wallet_Credit_V1::allowed($uid)){return'<p>'.esc_html(Wallet_Credit_V1::error()->get_error_message()).'</p>';}
  $c=Wallet_Credit_V1::config();if(is_wp_error($c)){return'<p>'.esc_html($c->get_error_message()).'</p>';}
  $html='<section class="vwpm-renewal-health"><h3><span class="dashicons dashicons-money-alt" aria-hidden="true"></span> '.esc_html__('Reviewed wallet credits','paid-membership').'</h3><p>'.esc_html__('Credit a verified native wallet renewal debit while retaining its original access term. Wallet credit is not a card or bank refund.','paid-membership').'</p>';
  if(self::$notice){$html.='<div class="notice notice-'.esc_attr(self::$notice_type).'" role="status"><p><strong>'.esc_html(self::$notice_title).'</strong></p><p>'.esc_html(self::$notice).'</p></div>';if(self::$recovery){$html.=self::review_again($uid,self::$recovery);}$html.='<p><a class="button" href="#vwpm-credit-audit">'.esc_html__('Read credit audit history','paid-membership').'</a></p>';}
  if(self::$preview){$p=self::$preview;$d=$p['data'];$x=$p['context'];$f=$x['basis']['evidence']['facts'];self::review_assets();
   $html.='<article class="vwpm-health-card" data-vwpm-credit-review data-vwpm-credit-seconds="'.esc_attr(max(0,min(600,$d['expires']-time()))).'"><h4>'.esc_html__('Review the exact credit before applying','paid-membership').'</h4>';
   /* translators: %1$s: review expiry in the site's configured timezone. */
   $html.='<p><span class="dashicons dashicons-clock" aria-hidden="true"></span> '.esc_html(sprintf(__('Review valid until %1$s.','paid-membership'),wp_date('Y-m-d H:i:s T',$d['expires']))).'</p><p data-vwpm-credit-countdown role="status" aria-live="polite"></p>';
   /* translators: %1$d: original debit ID; %2$s: original amount and wallet unit; %3$s: proposed credit; %4$s: cumulative held/credited amount. */
   $html.='<p><strong>'.esc_html(sprintf(__('Original debit #%1$d: %2$s. Credit: +%3$s. Already credited or held: %4$s.','paid-membership'),$f['transaction'],Wallet_Credit_V1::decimal($f['amount']).' '.$f['currency'],Wallet_Credit_V1::decimal($d['amount']),Wallet_Credit_V1::decimal($x['total']))).'</strong></p>';
   /* translators: %1$s: current balance and unit; %2$s: balance after the proposed credit and unit; %3$s: remaining original-debit credit limit after this proposal and unit. */
   $html.='<p>'.esc_html(sprintf(__('Wallet balance: %1$s to %2$s. Remaining credit limit afterward: %3$s.','paid-membership'),Wallet_Credit_V1::decimal($x['balance']).' '.$f['currency'],Wallet_Credit_V1::decimal($x['balance']+$d['amount']).' '.$f['currency'],Wallet_Credit_V1::decimal($x['remaining']-$d['amount']).' '.$f['currency'])).'</p>';
   /* translators: %1$s: original paid start; %2$s: original paid expiry. */
   $html.='<p>'.esc_html(sprintf(__('Access retains its original dates: %1$s to %2$s.','paid-membership'),wp_date('Y-m-d H:i',$f['starts']),wp_date('Y-m-d H:i',$f['ends']))).'</p><p>'.esc_html__('Renewal consent is unchanged. Enabled agreements may use available funds under their existing rules; paused, stopped and held agreements remain so. No new days or approvals are granted.','paid-membership').'</p><p>'.esc_html($d['note']).'</p><p>'.esc_html__('This ten-minute preview requires the same administrator session, account, evidence, proposal, balance, policy and remaining budget. An interrupted operation is retained for investigation and cannot be automatically retried.','paid-membership').'</p><form method="post"><input type="hidden" name="credit_action" value="apply"><input type="hidden" name="credit_payload" value="'.esc_attr($p['payload']).'"><input type="hidden" name="credit_signature" value="'.esc_attr($p['signature']).'">'.wp_nonce_field('vwpm_wallet_credit_'.$uid,'_wpnonce',false,false).'<p><label><input type="checkbox" name="credit_confirm" value="1" required> '.esc_html__('Apply only this wallet credit and retain the original access term and records.','paid-membership').'</label></p><button class="button button-primary" data-vwpm-credit-apply>'.esc_html__('Apply reviewed wallet credit','paid-membership').'</button></form>'.self::review_again($uid,$p).'</article>';
  }
  if(!$c['enabled']){$html.='<p class="notice notice-info">'.esc_html__('Credit execution is off. Review the policy and retention settings below to enable it. Existing records remain readable.','paid-membership').'</p>';}
  $html.='<form method="get"><input type="hidden" name="page" value="vwpm-renewal-health"><input type="hidden" name="view" value="credits"><input type="hidden" name="user" value="'.esc_attr($uid).'"><p><label>'.esc_html__('Renewal reference','paid-membership').' <input name="evidence_ref" value="'.esc_attr($ref).'" size="38" maxlength="36"></label> <button class="button">'.esc_html__('Choose renewal','paid-membership').'</button></p></form>';
  if(Site_Memberships::uuid($ref)){
   $state=Financial_Review_V1::snapshot($uid);$events=is_wp_error($state)?array():($state['cases'][$ref]['events']??array());$choices=array_values(array_filter(array_reverse($events),static function($e){return 'credit_review'===$e['type'];}));$available=false;
   if($c['enabled']&&$choices){$budget=Wallet_Credit_V1::context($uid,$ref,$choices[0]['id']);if(!is_wp_error($budget)){
    /* translators: %1$s: credited/held amount; %2$s: remaining amount; %3$s: wallet unit. */
    $html.='<p><strong>'.esc_html(sprintf(__('Credited or held: %1$s. Remaining credit limit: %2$s %3$s.','paid-membership'),Wallet_Credit_V1::decimal($budget['total']),Wallet_Credit_V1::decimal($budget['remaining']),$budget['basis']['evidence']['facts']['currency'])).'</strong></p>';
    $used=array_column($budget['rows'],'proposal');$choices=array_values(array_filter($choices,static function($e)use($used,$budget){return !in_array($e['id'],$used,true)&&$e['facts']===$budget['basis']['evidence']['facts']&&$e['evidence']===$budget['basis']['evidence']['hash'];}));$available=!$budget['held']&&$budget['remaining']>0&&(bool)$choices;
   }else{$choices=array();}}
   $html.='<details'.($c['enabled']?' open':'').'><summary><span class="dashicons dashicons-clipboard" aria-hidden="true"></span> '.esc_html__('Prepare a separate credit review','paid-membership').'</summary><p>'.esc_html__('Save a current possible-credit proposal in the review timeline first. Select it here and enter all or part of the remaining original debit. A saved proposal alone never applies credit.','paid-membership').'</p><form method="post"><input type="hidden" name="credit_action" value="preview">'.wp_nonce_field('vwpm_wallet_credit_'.$uid,'_wpnonce',false,false).'<p><label>'.esc_html__('Saved possible-credit proposal','paid-membership').' <select name="credit_proposal" required><option value="">'.esc_html__('Choose a current proposal','paid-membership').'</option>';
   foreach($choices as$e){$html.='<option value="'.esc_attr($e['id']).'">'.esc_html(wp_date('Y-m-d H:i',$e['at']).' — '.$e['id']).'</option>';}
   $html.='</select></label></p><p><label>'.esc_html__('Credit amount in wallet units','paid-membership').' <input name="credit_amount" inputmode="decimal" maxlength="11" placeholder="0.00" required></label></p><p><label>'.esc_html__('Private correction reason','paid-membership').'<br><textarea name="credit_note" rows="3" maxlength="1000" required></textarea></label></p><p>'.esc_html__('Keep credentials and card details out of notes. All confirmed credits and unresolved attempts count against the original debit across every case and reason. Each proposal can create only one operation.','paid-membership').'</p><button class="button"'.disabled($available,false,false).'>'.esc_html__('Preview wallet credit','paid-membership').'</button></form><p>'.esc_html__('Used proposals remain in the audit history. Save a fresh current proposal for another partial credit. An unresolved hold or exhausted budget must be investigated; a new proposal cannot bypass it.','paid-membership').'</p></details><p><a class="button" href="'.esc_url(self::link($uid,$ref,'review')).'">'.esc_html__('Open proposal timeline','paid-membership').'</a> <a class="button" href="'.esc_url(self::link($uid,$ref,'evidence')).'">'.esc_html__('Compare original evidence','paid-membership').'</a></p>';
  }
  $html.='<h4 id="vwpm-credit-audit"><span class="dashicons dashicons-backup" aria-hidden="true"></span> '.esc_html__('Credit audit history','paid-membership').'</h4>';
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Strict read-only pagination; account permission is enforced above.
  $raw_page=isset($_GET['credit_page'])&&is_string($_GET['credit_page'])?sanitize_text_field(wp_unslash($_GET['credit_page'])):'';
  $page=preg_match('/^[1-9][0-9]{0,4}$/D',$raw_page)?(int)$raw_page:1;$rows=Wallet_Credit_V1::history($uid,$page);
  if(is_wp_error($rows)){$html.='<p class="notice notice-error">'.esc_html($rows->get_error_message()).'</p>';}
  else{if(!$rows){$html.='<p>'.esc_html__('No credit operation is listed in this window.','paid-membership').'</p>';}
   foreach(array_slice($rows,0,20)as$r){
    /* translators: %1$s: credited/held amount and wallet unit; %2$s: operation status. */
    $label=sprintf(__('%1$s — %2$s','paid-membership'),Wallet_Credit_V1::decimal($r['amount']).' '.$r['currency'],'committed'===$r['status']?__('Committed wallet credit','paid-membership'):__('Outcome held for investigation','paid-membership'));
    $html.='<details class="vwpm-health-card"><summary><strong>'.esc_html($label).'</strong></summary><p><code>'.esc_html($r['operation']).'</code></p><p>'.esc_html($r['note']).'</p><p>'.esc_html__('Original paid dates, access, consent and approvals are retained.','paid-membership').'</p>';
    if('held'===$r['status']){$html.='<p class="notice notice-warning">'.esc_html__('This amount stays reserved against the original debit. Further credits for that debit are blocked. Investigate the native ledger and operation evidence; no retry or hold-clear action is provided.','paid-membership').'</p>';}
    $html.='<p><a class="button" href="'.esc_url(Wallet_Credit_Investigation_V1::url($uid,$r['operation'])).'">'.esc_html__('Inspect credit evidence','paid-membership').'</a></p>';
    if($r['transaction']){/* translators: %d: compensating native ledger transaction ID. */$html.='<p>'.esc_html(sprintf(__('Credit transaction #%d.','paid-membership'),$r['transaction'])).'</p>';}$html.='</details>';
   }
   foreach(array('previous'=>$page>1?$page-1:0,'next'=>count($rows)>20?$page+1:0)as$key=>$target){if($target){$html.='<a class="button" href="'.esc_url(add_query_arg('credit_page',$target,self::link($uid,$ref,'credits'))).'">'.esc_html('next'===$key?__('Next credits','paid-membership'):__('Previous credits','paid-membership')).'</a> ';}}
  }
  return$html.'<details'.(!$c['enabled']?' open':'').'><summary><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span> '.esc_html__('Credit policy and retention settings','paid-membership').'</summary><p>'.esc_html__('Execution starts off. This adapter requires the native MicroPayments wallet, core WordPress database handling, transactional InnoDB storage and request-local caching. Legacy guesses, token-package refunds and external gateways are excluded.','paid-membership').'</p><form method="post"><input type="hidden" name="credit_action" value="settings"><input type="hidden" name="credit_fingerprint" value="'.esc_attr(hash('sha256',wp_json_encode($c))).'">'.wp_nonce_field('vwpm_wallet_credit_settings','_wpnonce',false,false).'<p><label><input type="checkbox" name="credit_enabled" value="1"'.checked($c['enabled'],true,false).'> '.esc_html__('Enable separately reviewed native wallet credits with access retained.','paid-membership').'</label></p><p><label>'.esc_html__('Financial evidence retention notice','paid-membership').'<br><textarea name="credit_retention" rows="3" maxlength="2000" required>'.esc_textarea($c['retention']).'</textarea></label></p><p>'.esc_html__('Choose the site’s accounting and dispute retention policy before enabling credits. No automatic deletion or universal retention period is imposed. Privacy erasure redacts optional notes and staff identifiers while retaining minimum financial proof and unresolved holds.','paid-membership').'</p><p><label><input type="checkbox" name="credit_confirm" value="1" required> '.esc_html__('I reviewed this credit policy and the site’s retention notice.','paid-membership').'</label></p><button class="button">'.esc_html__('Save credit settings','paid-membership').'</button></form></details><details><summary>'.esc_html__('Access, purchases and integrations','paid-membership').'</summary><p>'.esc_html__('Credit changes only the native balance and adds a compensating transaction and operation receipt. Original debits, membership dates, independent purchases, approvals and files remain. Credit does not restart renewal. There is no cash refund, package reversal, source repair, automatic retry or financial agent tool.','paid-membership').'</p><p><a href="'.esc_url(admin_url('admin.php?page=vwpm-wallet-memberships')).'">'.esc_html__('Wallet renewal settings','paid-membership').'</a> · <a href="'.esc_url(admin_url('admin.php?page=micropayments-transactions')).'">'.esc_html__('Native transactions','paid-membership').'</a></p></details></section>';
 }
}
