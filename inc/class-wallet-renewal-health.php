<?php
/** Read-only renewal guidance with separate native review and credit tabs. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Wallet_Renewal_Health {
 public static function standalone_report() {
  $p = get_queried_object();
  return ! is_admin() && $p instanceof \WP_Post && has_shortcode( $p->post_content, 'videowhisper_renewal_health' ) && ! has_shortcode( $p->post_content, 'videowhisper_wallet_memberships' ) && ! has_shortcode( $p->post_content, 'videowhisper_my_memberships' );
 }
 /** Keep existing automatic badge/package rendering from mutating an opted-in report page. */
 public static function is_report_request() {
  if ( is_admin() ) {
   // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact fixed-value read-only screen detection, not authorization or a write action.
   return isset( $_GET['page'] ) && is_string( $_GET['page'] ) && 'vwpm-renewal-health' === wp_unslash( $_GET['page'] );
  }
  $p = get_queried_object();
  if ( ! $p instanceof \WP_Post ) { return false; }
  foreach ( array( 'videowhisper_renewal_health', 'videowhisper_wallet_memberships', 'videowhisper_my_memberships' ) as $shortcode ) { if ( has_shortcode( $p->post_content, $shortcode ) ) { return true; } }
  return false;
 }
 public static function boot() {
  add_shortcode( 'videowhisper_renewal_health', array( __CLASS__, 'panel' ) );
  add_action( 'template_redirect', array( __CLASS__, 'prepare' ), 2 );
  add_action( 'admin_menu', array( __CLASS__, 'menu' ), 23 );
  add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
  add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 142 );
 }
 public static function menu() { $hook = add_submenu_page( 'paid-membership', __( 'Renewal health', 'paid-membership' ), __( 'Renewal health', 'paid-membership' ), 'manage_options', 'vwpm-renewal-health', array( __CLASS__, 'screen' ) ); if ( $hook ) { add_action( 'load-' . $hook, array( __CLASS__, 'authorize_admin' ) ); } }
 public static function admin_assets( $hook ) { if ( is_string( $hook ) && str_ends_with( $hook, '_page_vwpm-renewal-health' ) ) { wp_enqueue_style( 'vwpm-renewal-health', plugins_url( 'interface/renewal-health.css', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.29.0' ); } }
 public static function authorize_admin() {
  Content_Workspace::private_headers();
  if ( ! current_user_can( 'manage_options' ) || ! Wallet_Memberships_V1::native() ) { wp_die( esc_html__( 'Use a native administrator session to inspect renewal health.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only account selection; enforce strict numeric shape and object authorization before any admin output.
  $value = isset( $_GET['user'] ) ? wp_unslash( $_GET['user'] ) : (string) get_current_user_id();
  if ( ! is_string( $value ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $value ) ) { wp_die( esc_html__( 'Choose a valid site account.', 'paid-membership' ), '', array( 'response' => 400 ) ); }
  if ( ! Wallet_Memberships_V1::health_allowed( (int) $value ) ) { wp_die( esc_html__( 'This account cannot be inspected in the current site session.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Strict read-only view/reference selectors, never correction commands.
  $in = wp_unslash( $_GET );
  if ( ( isset( $in['view'] ) && ! in_array( $in['view'], array( 'health', 'evidence', 'review', 'credits' ), true ) ) || ( isset( $in['evidence_ref'] ) && ( ! is_string( $in['evidence_ref'] ) || ( '' !== $in['evidence_ref'] && ! Site_Memberships::uuid( $in['evidence_ref'] ) ) ) ) || ( isset( $in['evidence_page'] ) && ( ! is_string( $in['evidence_page'] ) || ! preg_match( '/^(?:[1-9]|1[0-9]|2[0-6])$/D', $in['evidence_page'] ) ) ) ) { wp_die( esc_html__( 'Choose a valid reconciliation reference and view.', 'paid-membership' ), '', array( 'response' => 400 ) ); }
  if ( isset( $in['credit_operation'] ) && ( 'credits' !== ( $in['view'] ?? '' ) || ! Site_Memberships::uuid( $in['credit_operation'] ) ) ) { wp_die( esc_html__( 'Choose a valid credit operation.', 'paid-membership' ), '', array( 'response' => 400 ) ); }
  if ( 'review' === ( $in['view'] ?? '' ) ) { Financial_Review_V1::handle( (int) $value, $in['evidence_ref'] ?? '' ); }
  if ( 'credits' === ( $in['view'] ?? '' ) && ! isset( $in['credit_operation'] ) ) { Wallet_Credit_UI_V1::handle( (int) $value, $in['evidence_ref'] ?? '' ); }
 }
 public static function toolbar( $bar ) { if ( current_user_can( 'manage_options' ) && $bar->get_node( 'videowhisper-micropayments' ) ) { $bar->add_node( array( 'id' => 'vwpm-renewal-health', 'parent' => 'videowhisper-micropayments', 'title' => esc_html__( 'Renewal health', 'paid-membership' ), 'href' => admin_url( 'admin.php?page=vwpm-renewal-health' ) ) ); } }
 public static function prepare() {
  if ( ! self::is_report_request() ) { return; } Content_Workspace::private_headers(); self::assets();
 }
 private static function assets() {
  Content_Catalog::navigation_assets();
  wp_enqueue_style( 'vwpm-accounts', plugins_url( 'interface/frontend-accounts.css', dirname( __DIR__ ) . '/paid-membership.php' ), array( 'semantic' ), '4.29.0' );
  wp_enqueue_style( 'vwpm-renewal-health', plugins_url( 'interface/renewal-health.css', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.29.0' );
 }
 private static function error() { return new \WP_Error( 'vwpm_health', __( 'This renewal report is unavailable. Sign in to your own account or ask an authorized administrator to inspect it. Existing paid access is unchanged.', 'paid-membership' ) ); }
 /** Same-origin native order navigation only; never expose order keys or payment URLs. */
 private static function order_url( $order, $uid ) {
  $url = $uid === get_current_user_id() ? $order->get_view_order_url() : ( current_user_can( 'edit_shop_order', $order->get_id() ) ? $order->get_edit_order_url() : '' );
  $a = wp_parse_url( $url ); $b = wp_parse_url( home_url( '/' ) );
  if ( ! is_array( $a ) || ! is_array( $b ) || ! in_array( $a['scheme'] ?? '', array( 'http', 'https' ), true ) || ( $a['host'] ?? '' ) !== ( $b['host'] ?? '' ) || ( $a['port'] ?? null ) !== ( $b['port'] ?? null ) || isset( $a['user'] ) || isset( $a['pass'] ) ) { return ''; }
  parse_str( $a['query'] ?? '', $query );
  return array_intersect( array( 'key', 'order_key', 'pay_for_order', 'cancel_order', '_wpnonce' ), array_keys( $query ) ) ? '' : $url;
 }
 /** Bounded native Woo reads. No package processor, status sync, save or payment call. */
 public static function token_orders( $uid ) {
  if ( ! Wallet_Memberships_V1::health_allowed( $uid ) ) { return self::error(); }
  $out = array( 'available' => function_exists( 'wc_get_orders' ), 'limited' => false, 'orders' => array() );
  if ( ! $out['available'] ) { return $out; }
  try {
   $orders = wc_get_orders( array( 'type' => 'shop_order', 'customer_id' => $uid, 'status' => array( 'pending', 'on-hold', 'processing', 'completed' ), 'limit' => 21, 'orderby' => 'ID', 'order' => 'DESC' ) );
   if ( ! is_array( $orders ) ) { return self::error(); }
   $out['limited'] = count( $orders ) > 20;
   foreach ( array_slice( $orders, 0, 20 ) as $order ) {
    if ( ! $order instanceof \WC_Order || 'shop_order' !== $order->get_type() || $uid !== (int) $order->get_customer_id() || ! in_array( $order->get_status(), array( 'pending', 'on-hold', 'processing', 'completed' ), true ) ) { continue; }
    $items = $order->get_items( 'line_item' ); if ( count( $items ) > 100 ) { $out['limited'] = true; }
    $states = array();
    foreach ( array_slice( $items, 0, 100, true ) as $item ) {
     if ( ! $item instanceof \WC_Order_Item_Product ) { continue; }
     $receipt = $item->get_meta( '_vwpm_package_receipt', true );
     $units = $receipt ? 0.0 : Woo_Token_Packages::units( $item );
     if ( ! $receipt && ( 0.0 === $units || ( false !== $units && $item->get_quantity() > 0 && (float) $item->get_quantity() === -(float) $order->get_qty_refunded_for_item( $item->get_id() ) ) ) ) { continue; }
     $state = false === $units ? 'held' : 'waiting';
     if ( $receipt ) {
      $valid = is_array( $receipt ) && 1 === ( $receipt['version'] ?? null ) && $uid === ( $receipt['customer_id'] ?? null ) && Woo_Token_Packages::product_id( $item ) === ( $receipt['product_id'] ?? null ) && is_numeric( $receipt['quantity'] ?? null ) && (float) $receipt['quantity'] === (float) $item->get_quantity() && is_numeric( $receipt['amount'] ?? null ) && is_finite( (float) $receipt['amount'] ) && $receipt['amount'] > 0 && in_array( $receipt['wallet'] ?? null, array( 'MicroPayments', 'WooWallet', 'MyCred' ), true ) && in_array( $receipt['status'] ?? null, array( 'planned', 'provider_unavailable', 'declined', 'processing', 'review', 'credited' ), true );
      if ( ! $valid || in_array( $receipt['status'] ?? null, array( 'processing', 'review' ), true ) ) { $state = 'held'; }
      elseif ( 'MicroPayments' !== $receipt['wallet'] ) { $state = 'other_wallet'; }
      elseif ( 'credited' === $receipt['status'] ) { $state = 'credited'; }
      elseif ( in_array( $receipt['status'], array( 'provider_unavailable', 'declined' ), true ) ) { $state = 'needs_review'; }
     }
     $states[ $state ] = true;
    }
    if ( ! $states ) { continue; }
    $credit = 'held';
    foreach ( array( 'held', 'needs_review', 'other_wallet', 'waiting', 'credited' ) as $state ) { if ( isset( $states[ $state ] ) ) { $credit = $state; break; } }
    $out['orders'][] = array( 'id' => $order->get_id(), 'status' => $order->get_status(), 'credit' => $credit, 'url' => self::order_url( $order, $uid ) );
   }
   return $out;
  } catch ( \Throwable $error ) { return self::error(); }
 }
 public static function snapshot( $uid ) {
  if ( ! Wallet_Memberships_V1::health_allowed( $uid ) ) { return self::error(); }
  try { $health = Wallet_Memberships_V1::health_v1( $uid ); } catch ( \Throwable $error ) { return self::error(); }
  if ( is_wp_error( $health ) ) { return self::error(); }
  $health['token_orders'] = self::token_orders( $uid ); return $health;
 }
 private static function date( $time ) { return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ); }
 private static function page_link( $kind ) {
  $c = Wallet_Memberships_V1::config(); $id = is_wp_error( $c ) ? 0 : ( $c[ $kind . '_page' ] ?? 0 );
  if ( ! $id && 'funding' === $kind ) { $id = (int) ( \VWpaidMembership::getOptions()['p_videowhisper_my_wallet'] ?? 0 ); }
  $p = $id ? get_post( $id ) : null;
  return $p && 'page' === $p->post_type && 'publish' === $p->post_status && ! $p->post_password ? Wallet_Memberships_V1::page_url( $kind ) : '';
 }
 private static function statuses() {
  return array( 'held' => __( 'Payment held for review', 'paid-membership' ), 'stopped' => __( 'Future funding stopped', 'paid-membership' ), 'service_paused' => __( 'Wallet funding service paused', 'paid-membership' ), 'offer_paused' => __( 'Offer or payment source needs review', 'paid-membership' ), 'requirements' => __( 'Wallet or hosting requirements need review', 'paid-membership' ), 'history_review' => __( 'Retained history needs review', 'paid-membership' ), 'needs_funds' => __( 'Wallet needs more funds', 'paid-membership' ), 'due' => __( 'Funding is due', 'paid-membership' ), 'upcoming' => __( 'Upcoming wallet funding', 'paid-membership' ) );
 }
 private static function render( $uid ) {
  $report = self::snapshot( $uid ); if ( is_wp_error( $report ) ) { return '<p class="ui warning message">' . esc_html( $report->get_error_message() ) . '</p>'; }
  wp_enqueue_style( 'vwpm-renewal-health', plugins_url( 'interface/renewal-health.css', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.29.0' );
  $html = '<div class="vwpm-renewal-health"><h3><i class="heartbeat icon" aria-hidden="true"></i>' . esc_html__( 'Renewal health', 'paid-membership' ) . '</h3><p>' . esc_html__( 'A read-only view of wallet funding and recent token orders. Opening or refreshing this report does not take payment, process packages, retry held attempts or change access.', 'paid-membership' ) . '</p>';
  /* translators: %s: local date and time when the report was read. */
  $html .= '<p class="vwpm-health-meta"><i class="clock outline icon" aria-hidden="true"></i>' . esc_html( sprintf( __( 'Read now: %s. This is not a payment-worker receipt.', 'paid-membership' ), self::date( $report['checked_at'] ) ) ) . '</p>';
  if ( ! $report['service_enabled'] ) { $html .= '<p>' . esc_html__( 'The wallet funding service is paused. Previously paid terms and separate purchases keep their native access rules.', 'paid-membership' ) . '</p>'; }
  elseif ( $report['next_check'] ) {
   if ( $report['next_check'] <= $report['checked_at'] ) { /* translators: %s: a scheduled background-check time in the past, without a completion receipt. */ $html .= '<p>' . esc_html( sprintf( __( 'A background check was scheduled for %s; completion is not confirmed here.', 'paid-membership' ), self::date( $report['next_check'] ) ) ) . '</p>'; }
   else { /* translators: %s: local date of the next scheduled background check, not a completion receipt. */ $html .= '<p>' . esc_html( sprintf( __( 'Next scheduled background check: %s. Actual execution depends on the site scheduler.', 'paid-membership' ), self::date( $report['next_check'] ) ) ) . '</p>'; }
  }
  else { $html .= '<p>' . esc_html__( 'No background check is currently scheduled. Ask an administrator to review scheduling; this report has not created a job.', 'paid-membership' ) . '</p>'; }
  if ( $report['service_enabled'] && $report['next_due_check'] ) {
   /* translators: %s: scheduled account funding/reminder check time, not confirmation of execution. */
   $html .= '<p><i class="calendar check outline icon" aria-hidden="true"></i>' . esc_html( sprintf( __( 'Account due-time check scheduled for %s. This is not a payment or delivery receipt; actual execution depends on the site scheduler.', 'paid-membership' ), self::date( $report['next_due_check'] ) ) ) . '</p>';
  }
  if ( ! $report['agreements'] ) { $html .= '<p>' . esc_html__( 'No wallet continuation agreements are recorded for this account on this site.', 'paid-membership' ) . '</p>'; }
  $labels = self::statuses(); $html .= '<div class="vwpm-health-grid">';
  foreach ( $report['agreements'] as $a ) {
   $html .= '<article class="vwpm-health-card"><h4><i class="id card outline icon" aria-hidden="true"></i>' . esc_html( $a['label'] ) . '</h4><p><strong>' . esc_html( $labels[ $a['status'] ] ) . '</strong></p><p>' . esc_html( Wallet_Membership_UI::terms( $a['price'], $a['currency'], $a['days'] ) ) . '</p>';
   /* translators: %s: next eligible funding date and time. */
   $html .= '<p>' . esc_html( sprintf( __( 'Eligible funding date: %s', 'paid-membership' ), self::date( $a['due'] ) ) ) . '</p>';
   if ( $a['paid_through'] ) { /* translators: %s: end date of a currently verified paid source. */ $html .= '<p>' . esc_html( sprintf( __( 'A current paid source ends: %s', 'paid-membership' ), self::date( $a['paid_through'] ) ) ) . '</p>'; }
   if ( $a['due'] > $a['captured_due'] ) { $html .= '<p>' . esc_html__( 'A later independent paid term defers eligibility. This report has not changed the saved funding date.', 'paid-membership' ) . '</p>'; }
   if ( 'held' === $a['status'] ) {
    $html .= '<p><i class="pause circle outline icon" aria-hidden="true"></i>' . esc_html__( 'Do not retry or buy another package to resolve this attempt. An administrator should compare the native transaction and paid-term records first. No automatic retry is made.', 'paid-membership' ) . '</p>';
    if ( $a['reference'] ) { /* translators: %s: non-secret held payment reference. */ $html .= '<p>' . esc_html( sprintf( __( 'Review reference: %s', 'paid-membership' ), $a['reference'] ) ) . '</p>'; }
   } elseif ( 'needs_funds' === $a['status'] ) { /* translators: %1$s: shortfall in wallet units; %2$s: wallet unit label. */ $html .= '<p>' . esc_html( sprintf( __( 'At this reading, add at least %1$s %2$s for this offer. Funds are not reserved and access is not extended by this report.', 'paid-membership' ), Wallet_Memberships_V1::amount( $a['shortfall'] ), $a['currency'] ) ) . '</p>'; }
   elseif ( 'due' === $a['status'] ) { $html .= '<p>' . esc_html__( 'The balance currently covers this offer. The normal funding worker still checks the current consent, offer and payment source before any charge.', 'paid-membership' ) . '</p>'; }
   elseif ( ! in_array( $a['status'], array( 'upcoming', 'stopped' ), true ) ) { $html .= '<p>' . esc_html__( 'Ask an administrator to review the linked settings or records. Previously paid terms and independent purchases keep their native access checks.', 'paid-membership' ) . '</p>'; }
   $mail = array( 'not_requested' => __( 'Reminder email not requested.', 'paid-membership' ), 'paused' => __( 'Reminder email is paused by the current service settings.', 'paid-membership' ), 'requested' => __( 'Reminder email requested; no current-cycle handoff is recorded.', 'paid-membership' ), 'sending' => __( 'Email handoff outcome is uncertain; it is not automatically resent.', 'paid-membership' ), 'sent' => __( 'WordPress accepted the reminder email; delivery is not confirmed.', 'paid-membership' ), 'failed' => __( 'The last reminder handoff failed; normal bounded retry rules still apply.', 'paid-membership' ) );
   $html .= '<details><summary><i class="envelope outline icon" aria-hidden="true"></i>' . esc_html__( 'Reminder status', 'paid-membership' ) . '</summary><p>' . esc_html( $mail[ $a['reminder'] ] ) . '</p></details></article>';
  }
  $html .= '</div><h4><i class="shopping basket icon" aria-hidden="true"></i>' . esc_html__( 'Recent token purchases', 'paid-membership' ) . '</h4>';
  $orders = $report['token_orders'];
  if ( is_wp_error( $orders ) ) { $html .= '<p>' . esc_html__( 'Token-order status is unavailable. Review native WooCommerce orders; do not assume that missing information means payment failed.', 'paid-membership' ) . '</p>'; }
  elseif ( ! $orders['available'] ) { $html .= '<p>' . esc_html__( 'WooCommerce is inactive. Existing paid terms stay separate; ask an administrator about the configured funding route.', 'paid-membership' ) . '</p>'; }
  else {
   $order_status = array( 'pending' => __( 'Payment pending', 'paid-membership' ), 'on-hold' => __( 'Payment on hold', 'paid-membership' ), 'processing' => __( 'Order processing', 'paid-membership' ), 'completed' => __( 'Order completed', 'paid-membership' ) );
   $credit = array( 'held' => __( 'Package credit needs administrator review. Do not repurchase or retry to resolve an uncertain credit.', 'paid-membership' ), 'needs_review' => __( 'Package receipt reports a provider or credit issue. Ask an administrator to review it.', 'paid-membership' ), 'other_wallet' => __( 'The receipt names another wallet. No credit to the native renewal wallet is assumed.', 'paid-membership' ), 'waiting' => __( 'Native package credit is not recorded here. A pending, on-hold or processing order does not supply renewal funds; a completed order may still await normal native package processing.', 'paid-membership' ), 'credited' => __( 'The package receipt records a credit. It does not confirm that a membership renewed or that the current balance covers it.', 'paid-membership' ) );
   if ( ! $orders['orders'] ) { $html .= '<p>' . esc_html__( 'No token packages were identified in the recent order window.', 'paid-membership' ) . '</p>'; }
   $credit_labels = array( 'held' => __( 'Credit held for review', 'paid-membership' ), 'needs_review' => __( 'Credit issue reported', 'paid-membership' ), 'other_wallet' => __( 'Another wallet', 'paid-membership' ), 'waiting' => __( 'Credit not recorded', 'paid-membership' ), 'credited' => __( 'Credit recorded', 'paid-membership' ) );
   foreach ( $orders['orders'] as $order ) {
    /* translators: %1$d: native WooCommerce order ID; %2$s: native order status. */
    $html .= '<details class="vwpm-health-card"' . ( 'held' === $order['credit'] ? ' open' : '' ) . '><summary><strong>' . esc_html( sprintf( __( 'Order #%1$d — %2$s', 'paid-membership' ), $order['id'], $order_status[ $order['status'] ] ) ) . '</strong> · ' . esc_html( $credit_labels[ $order['credit'] ] ) . '</summary><p>' . esc_html( $credit[ $order['credit'] ] ) . '</p>';
    if ( $order['url'] ) { $html .= '<a class="ui tiny button" href="' . esc_url( $order['url'] ) . '"><i class="external alternate icon" aria-hidden="true"></i>' . esc_html__( 'View native order', 'paid-membership' ) . '</a>'; } $html .= '</details>';
   }
   $html .= '<details><summary>' . esc_html__( 'Scope of the order check', 'paid-membership' ) . '</summary><p class="vwpm-health-meta">' . esc_html__( 'Checks at most the latest 20 pending, on-hold, processing or completed orders and the first 100 lines of each. Recognition uses current package settings or an existing package receipt; older, removed or changed products may need native order review.', 'paid-membership' ) . '</p></details>';
   if ( $orders['limited'] ) { $html .= '<p>' . esc_html__( 'The recent-order window is incomplete. Open native order history to inspect older orders or additional lines.', 'paid-membership' ) . '</p>'; }
  }
  if ( $uid === get_current_user_id() ) {
   $html .= '<p>';
   foreach ( array( 'funding' => __( 'Open native wallet', 'paid-membership' ), 'account' => __( 'Membership controls', 'paid-membership' ) ) as $kind => $label ) { $url = self::page_link( $kind ); if ( $url ) { $html .= '<a class="ui small button" href="' . esc_url( $url ) . '"><i class="' . ( 'funding' === $kind ? 'wallet' : 'id card outline' ) . ' icon" aria-hidden="true"></i>' . esc_html( $label ) . '</a> '; } }
   $html .= '</p>';
   if ( ! self::page_link( 'funding' ) || ! self::page_link( 'account' ) ) { $html .= '<p>' . esc_html__( 'A wallet or membership management page has not been linked. Use the site account navigation or ask an administrator to configure the missing link.', 'paid-membership' ) . '</p>'; }
  }
  return $html . '<details><summary><i class="question circle outline icon" aria-hidden="true"></i>' . esc_html__( 'Timing, held payments and integrations', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Pending token purchases are not available wallet funds. A completed-order receipt, current wallet balance and a funded membership term are separate records. The report does not reconcile them or certify an external gateway.', 'paid-membership' ) . '</p><p>' . esc_html__( 'Payment workers depend on the site scheduler. A scheduled check is not a completed check or a guarantee of timing. Keep original financial and access records when investigating; do not delete consent or retry an uncertain attempt.', 'paid-membership' ) . '</p></details></div>';
 }
 public static function panel() {
  Content_Workspace::private_headers(); if ( ! Wallet_Memberships_V1::actor( get_current_user_id() ) ) { return '<p>' . esc_html__( 'Sign in to see your own renewal health and token orders.', 'paid-membership' ) . '</p>'; }
  Content_Catalog::navigation_assets(); wp_enqueue_style( 'vwpm-accounts', plugins_url( 'interface/frontend-accounts.css', dirname( __DIR__ ) . '/paid-membership.php' ), array( 'semantic' ), '4.29.0' );
  $managed = function_exists( 'fanspaysite_get_current_theme_mode' ); $mode = $managed ? fanspaysite_get_current_theme_mode() : ( \VWpaidMembership::getOptions()['themeMode'] ?? '' ); $mode = in_array( $mode, array( 'light', 'dark', 'auto' ), true ) ? $mode : '';
  return '<section class="vwpm-account vwpm-health-account" data-theme-mode="' . esc_attr( $mode ) . '" data-theme-managed="' . ( $managed ? '1' : '0' ) . '">' . self::render( get_current_user_id() ) . '</section>';
 }
 public static function screen() {
  Content_Workspace::private_headers(); if ( ! current_user_can( 'manage_options' ) || ! Wallet_Memberships_V1::native() ) { wp_die( esc_html__( 'Use a native administrator session to inspect renewal health.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selector; strict shape, site membership and native object permission checks follow.
  $in = wp_unslash( $_GET ); $uid = get_current_user_id(); $page = 1; $search = '';
  if ( isset( $in['user'] ) ) { if ( ! is_string( $in['user'] ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $in['user'] ) ) { wp_die( esc_html__( 'Choose a valid site account.', 'paid-membership' ), '', array( 'response' => 400 ) ); } $uid = (int) $in['user']; }
  if ( ! Wallet_Memberships_V1::health_allowed( $uid ) ) { wp_die( esc_html__( 'This account cannot be inspected in the current site session.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
  if ( isset( $in['health_page'] ) && is_string( $in['health_page'] ) && preg_match( '/^[1-9][0-9]{0,3}$/D', $in['health_page'] ) ) { $page = (int) $in['health_page']; }
  if ( isset( $in['account_search'] ) && is_string( $in['account_search'] ) ) { $search = sanitize_text_field( substr( $in['account_search'], 0, 80 ) ); }
  echo '<div class="wrap"><h1><span class="dashicons dashicons-heart" aria-hidden="true"></span> ' . esc_html__( 'Renewal health', 'paid-membership' ) . '</h1>';
  /* translators: %1$s: selected site account display name; %2$d: native user identifier. */
  echo '<h2>' . esc_html( sprintf( __( 'Account: %1$s (#%2$d)', 'paid-membership' ), get_userdata( $uid )->display_name, $uid ) ) . '</h2>';
  $view = in_array( $in['view'] ?? '', array( 'evidence', 'review', 'credits' ), true ) ? $in['view'] : 'health';
  echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Financial status views', 'paid-membership' ) . '">';
  foreach ( array( 'health' => __( 'Renewal health', 'paid-membership' ), 'evidence' => __( 'Reconciliation evidence', 'paid-membership' ), 'review' => __( 'Review timeline', 'paid-membership' ), 'credits' => __( 'Wallet credits', 'paid-membership' ) ) as $key => $label ) { echo '<a class="nav-tab ' . ( $view === $key ? 'nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'vwpm-renewal-health', 'user' => $uid, 'view' => $key, 'evidence_ref' => 'health' === $key ? '' : ( $in['evidence_ref'] ?? '' ) ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $label ) . '</a>'; } echo '</nav>';
  $allowed = wp_kses_allowed_html( 'post' );
  $allowed['form'] = array( 'method' => true, 'class' => true );
  $allowed['input'] = array_fill_keys( array( 'type', 'name', 'value', 'maxlength', 'size', 'placeholder', 'checked', 'required', 'inputmode' ), true );
  $allowed['textarea'] = array_fill_keys( array( 'name', 'rows', 'maxlength' ), true );
  $allowed['button'] = array( 'class' => true, 'type' => true, 'disabled' => true, 'data-vwpm-credit-apply' => true );
  $allowed['label'] = array();
  $allowed['select'] = array( 'name' => true, 'required' => true );
  $allowed['option'] = array( 'value' => true, 'selected' => true );
  $body = 'credits' === $view ? Wallet_Credit_UI_V1::render( $uid, $in['evidence_ref'] ?? '', $in['credit_operation'] ?? '' ) : ( 'review' === $view ? Financial_Review_V1::render( $uid, $in['evidence_ref'] ?? '' ) : ( 'evidence' === $view ? Reconciliation_Evidence_V1::render( $uid, $in['evidence_ref'] ?? '', isset( $in['evidence_page'] ) ? (int) $in['evidence_page'] : 1 ) : self::render( $uid ) ) );
  echo wp_kses( $body, $allowed );
  echo '<details><summary>' . esc_html__( 'Inspect another site account', 'paid-membership' ) . '</summary><form method="get"><input type="hidden" name="page" value="vwpm-renewal-health"><input type="hidden" name="view" value="' . esc_attr( $view ) . '"><p><label>' . esc_html__( 'Search by name or login', 'paid-membership' ) . ' <input name="account_search" maxlength="80" value="' . esc_attr( $search ) . '"></label> <button class="button">' . esc_html__( 'Find account', 'paid-membership' ) . '</button></p></form><ul>';
  $args = array( 'number' => 21, 'offset' => ( $page - 1 ) * 20, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => array( 'ID', 'display_name' ), 'count_total' => false );
  if ( $search ) { $args['search'] = '*' . $search . '*'; $args['search_columns'] = array( 'user_login', 'display_name' ); }
  else { $args['meta_key'] = Wallet_Memberships_V1::key(); } // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded native administrator list of this site's wallet consent owners.
  $users = get_users( $args );
  foreach ( array_slice( $users, 0, 20 ) as $user ) { if ( Wallet_Memberships_V1::health_allowed( (int) $user->ID ) ) { echo '<li><a href="' . esc_url( add_query_arg( array( 'page' => 'vwpm-renewal-health', 'user' => (int) $user->ID, 'view' => $view ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $user->display_name ) . '</a></li>'; } }
  echo '</ul>';
  foreach ( array( 'previous' => $page > 1 ? $page - 1 : 0, 'next' => count( $users ) > 20 && $page < 9999 ? $page + 1 : 0 ) as $direction => $target ) { if ( $target ) { echo '<a class="button" href="' . esc_url( add_query_arg( array( 'page' => 'vwpm-renewal-health', 'health_page' => $target, 'account_search' => $search, 'view' => $view ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( 'next' === $direction ? __( 'Next accounts', 'paid-membership' ) : __( 'Previous accounts', 'paid-membership' ) ) . '</a> '; } }
  echo '<p>' . esc_html__( 'Without a search, this list contains accounts with wallet funding records on this site. Search includes other current site members you may edit. Results are bounded and retain native permissions.', 'paid-membership' ) . '</p></details><h2>' . esc_html__( 'Related native tools', 'paid-membership' ) . '</h2><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwpm-wallet-memberships' ) ) . '">' . esc_html__( 'Wallet renewal settings', 'paid-membership' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=micropayments-transactions' ) ) . '">' . esc_html__( 'Native transactions', 'paid-membership' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=paid-membership&tab=billing' ) ) . '">' . esc_html__( 'Wallet and token packages', 'paid-membership' ) . '</a></p><p>' . esc_html( 'credits' === $view ? __( 'Wallet credits require separate review and explicit native confirmation. Read the audit history for confirmed or held outcomes; original access and financial records are retained.', 'paid-membership' ) : __( 'This screen reports native MicroPayments wallet continuation and WooCommerce package receipts. It does not run payments or repair records. Use native order, transaction and membership history to investigate a held payment; source-specific reconciliation remains a separate reviewed workflow.', 'paid-membership' ) ) . '</p></div>';
 }
}
Wallet_Renewal_Health::boot();
