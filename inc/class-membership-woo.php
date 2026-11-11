<?php
/** Native Woo checkout snapshots and source-owned one-time grants. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Membership_Woo {
 const META = '_vwpm_site_membership_v1';
 const CART = 'vwpm_site_membership_v1';
 public static function compatibility() { if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) { \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', dirname( __DIR__ ) . '/paid-membership.php', true ); } }
 public static function boot() {
  add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'cart_data' ), 10, 4 );
  add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'purchasable' ), 10, 2 );
  add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product_notice' ), 25 );
  add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'cart_labels' ), 10, 2 );
  add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'classic_validation' ), 10, 2 );
  add_action( 'woocommerce_store_api_cart_errors', array( __CLASS__, 'store_cart_errors' ), 10, 2 );
  add_action( 'woocommerce_checkout_validate_order_before_payment', array( __CLASS__, 'order_errors' ), 10, 2 );
  add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'classic_capture' ), 10, 3 );
  add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'capture' ), 10 );
  add_action( 'woocommerce_payment_complete', array( __CLASS__, 'sync' ) );
  add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'sync' ) );
  add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ) );
  add_action( 'woocommerce_order_action_vwpm_membership_recheck', array( __CLASS__, 'sync' ) );
 }
 public static function actor() { return is_user_logged_in() && current_user_can( 'read' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ); }
 const KEY_OPTION = '_vwpm_site_membership_signing_v1';
 private static function key() { $key = get_option( self::KEY_OPTION, false ); return is_string( $key ) && preg_match( '/^[a-f0-9]{64}$/D', $key ) ? $key : false; }
 public static function prepare_key() { if ( ! current_user_can( 'manage_options' ) ) { return false; } if ( false === get_option( self::KEY_OPTION, false ) ) { add_option( self::KEY_OPTION, bin2hex( random_bytes( 32 ) ), '', false ); } return (bool) self::key(); }
 private static function seal( $data ) { $key = self::key(); return $key ? hash_hmac( 'sha256', wp_json_encode( $data ), $key . ':vwpm-site-membership-v1' ) : ''; }
 private static function signed( $data ) { return array( 'data' => $data, 'signature' => self::seal( $data ) ); }
 private static function unpack( $v ) { return is_array( $v ) && is_array( $v['data'] ?? null ) && is_string( $v['signature'] ?? null ) && '' !== self::seal( $v['data'] ) && hash_equals( self::seal( $v['data'] ), $v['signature'] ) ? $v['data'] : null; }
 private static function cart_terms( $p ) { return array( 'schema' => 1, 'site' => get_current_blog_id(), 'user' => get_current_user_id(), 'plan' => $p['id'], 'product' => $p['product'], 'label' => $p['label'], 'days' => $p['days'] ); }
 public static function cart_data( $data, $product, $variation = 0, $quantity = 1 ) {
  $p = Site_Memberships::product_plan( (int) $product );
  if ( is_wp_error( $p ) && ( Site_Memberships::product_hint( $product ) || 'vwpm_product_marker' === $p->get_error_code() ) ) { $data[ self::CART ] = array( 'unavailable' => true ); }
  if ( ! is_wp_error( $p ) && $p ) { $data[ self::CART ] = self::signed( self::cart_terms( $p ) ); }
  return $data;
 }
 public static function purchasable( $allowed, $product ) {
  $p = Site_Memberships::product_plan( (int) $product->get_id() );
  if ( is_wp_error( $p ) ) { return Site_Memberships::product_hint( $product->get_id() ) || 'vwpm_product_marker' === $p->get_error_code() ? false : $allowed; }
  if ( ! $p && Site_Memberships::product_hint( $product->get_id() ) ) { return false; }
  return ( ! $p || ( $p['active'] && self::actor() && Site_Memberships::eligible_product( $p['product'] ) ) ) && $allowed;
 }
 public static function product_notice() {
  global $product; if ( ! $product ) { return; } $p = Site_Memberships::product_plan( (int) $product->get_id() ); if ( ! $p || is_wp_error( $p ) ) { if ( Site_Memberships::product_hint( $product->get_id() ) ) { echo '<p>' . esc_html__( 'This membership product needs administrator review before checkout.', 'paid-membership' ) . '</p>'; } return; }
  echo '<section class="vwpm-membership-terms"><h3>' . esc_html__( 'One-time site membership', 'paid-membership' ) . '</h3><p>' . esc_html( Membership_UI::terms( $p['days'] ) ) . '</p>' . wp_kses_post( Purchase_Terms::render( Membership_UI::policy() ) . Membership_Availability::purchase_help() );
  if ( ! self::actor() ) { echo '<p><a href="' . esc_url( wp_login_url( get_permalink( $p['product'] ) ) ) . '">' . esc_html__( 'Sign in before adding this membership', 'paid-membership' ) . '</a></p>'; }
  if ( ! $p['active'] ) { echo '<p>' . esc_html__( 'New membership sales are paused.', 'paid-membership' ) . '</p>'; } echo '</section>';
 }
 public static function cart_labels( $labels, $row ) {
  $v = self::unpack( $row[ self::CART ] ?? null );
  if ( $v ) { /* translators: %1$s: plan label, %2$d: duration in days. */ $labels[] = array( 'key' => __( 'One-time membership', 'paid-membership' ), 'value' => sprintf( _n( '%1$s: %2$d day from payment. Separate purchases do not stack unused time.', '%1$s: %2$d days from payment. Separate purchases do not stack unused time.', $v['days'], 'paid-membership' ), $v['label'], $v['days'] ) ); $labels[] = array( 'key' => __( 'Membership access policy', 'paid-membership' ), 'value' => Purchase_Terms::brief() ); }
  return $labels;
 }
 public static function records( $user = null ) {
  $user = null === $user ? get_current_user_id() : $user;
  if ( $user !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) { return new \WP_Error( 'vwpm_grants', __( 'You cannot read another account’s membership sources.', 'paid-membership' ) ); }
  return self::read_records( $user );
 }
 private static function read_records( $user ) {
  if ( ! is_int( $user ) || $user < 1 ) { return array(); }
  $v = get_user_meta( $user, Site_Memberships::key(), true );
  return '' === $v ? array() : ( is_array( $v ) && count( $v ) <= 500 ? $v : new \WP_Error( 'vwpm_grants', __( 'Membership records need administrator review.', 'paid-membership' ) ) );
 }
 public static function validate_cart( $cart ) {
  $errors = new \WP_Error(); if ( ! $cart || ! is_callable( array( $cart, 'get_cart' ) ) ) { return $errors; }
  foreach ( $cart->get_cart() as $row ) {
   $p = Site_Memberships::product_plan( (int) $row['product_id'] );
   if ( ( ! $p || is_wp_error( $p ) ) && ! Site_Memberships::product_hint( $row['product_id'] ) && empty( $row[ self::CART ] ) && ( ! is_wp_error( $p ) || 'vwpm_product_marker' !== $p->get_error_code() ) ) { continue; }
   $records = self::records();
   if ( is_wp_error( $p ) || ! $p || ! $p['active'] || ! self::actor() || ! Site_Memberships::eligible_product( $p['product'] ) || 1 !== (int) $row['quantity'] || ! empty( $row['variation_id'] ) || self::unpack( $row[ self::CART ] ?? null ) !== self::cart_terms( $p ) || is_wp_error( $records ) || count( $records ) >= 500 ) { $errors->add( 'vwpm_membership_cart', __( 'Sign in with your site account and review this membership. Its product or terms may have changed; remove it and add the current offer again. Contact the site administrator if the issue continues.', 'paid-membership' ) ); }
  }
  return $errors;
 }
 public static function classic_validation( $data, $errors ) { self::merge_errors( $errors, self::validate_cart( function_exists( 'WC' ) ? WC()->cart : null ) ); }
 public static function store_cart_errors( $errors, $cart ) { self::merge_errors( $errors, self::validate_cart( $cart ) ); }
 private static function merge_errors( $target, $errors ) { foreach ( $errors->get_error_messages() as $message ) { $target->add( 'vwpm_membership', $message ); } }
 public static function order_errors( $order, $errors ) {
  self::merge_errors( $errors, self::validate_cart( WC()->cart ) );
  foreach ( $order->get_items() as $item ) { $p = Site_Memberships::product_plan( (int) $item->get_product_id() ); if ( ! is_wp_error( $p ) && $p && ( ! $p['active'] || ! Site_Memberships::eligible_product( $p['product'] ) || ! self::actor() || (int) $order->get_customer_id() !== get_current_user_id() || 1 !== (int) $item->get_quantity() ) ) { $errors->add( 'vwpm_membership_owner', __( 'Site memberships require the signed-in customer account before payment.', 'paid-membership' ) ); } }
 }
 public static function classic_capture( $id, $data, $order ) { self::capture( $order ); }
 /** Runs only in native checkout before payment; no old/manual-order adoption. */
 public static function capture( $order ) {
  if ( ! $order instanceof \WC_Order ) { return; }
  $errors = self::validate_cart( WC()->cart ); if ( $errors->has_errors() ) { throw new \Exception( esc_html( $errors->get_error_message() ) ); }
  foreach ( $order->get_items() as $item ) {
   $p = Site_Memberships::product_plan( (int) $item->get_product_id() );
   if ( is_wp_error( $p ) ) { if ( Site_Memberships::product_hint( $item->get_product_id() ) || $item->get_meta( self::META, true ) || 'vwpm_product_marker' === $p->get_error_code() ) { throw new \Exception( esc_html( $p->get_error_message() ) ); } continue; }
   if ( ! $p ) { continue; }
   $prior = $item->get_meta( self::META, true );
   if ( $prior ) { if ( ! self::source( $order, $item ) ) { throw new \Exception( esc_html__( 'The membership source needs review before payment.', 'paid-membership' ) ); } continue; }
   $matching = false;
   if ( WC()->cart ) { foreach ( WC()->cart->get_cart() as $row ) { if ( (int) $row['product_id'] === $p['product'] && self::unpack( $row[ self::CART ] ?? null ) === self::cart_terms( $p ) ) { $matching = true; } } }
   if ( ! $matching || ! $p['active'] || ! self::actor() || (int) $order->get_customer_id() !== get_current_user_id() || $order->is_paid() || $order->get_date_paid() || ! $order->get_date_created() || $order->get_date_created()->getTimestamp() < time() - HOUR_IN_SECONDS || 1 !== (int) $item->get_quantity() ) { throw new \Exception( esc_html__( 'This membership checkout cannot be verified. Review the current offer before paying.', 'paid-membership' ) ); }
   $v = self::cart_terms( $p ); $v['order'] = $order->get_id(); $v['item'] = $item->get_id();
   $item->add_meta_data( self::META, self::signed( $v ), true ); $item->save();
  }
 }
 private static function source( $order, $item ) {
  $v = self::unpack( $item->get_meta( self::META, true ) );
  return $v && 1 === ( $v['schema'] ?? null ) && get_current_blog_id() === ( $v['site'] ?? null ) && (int) $order->get_customer_id() === ( $v['user'] ?? null ) && $order->get_id() === ( $v['order'] ?? null ) && $item->get_id() === ( $v['item'] ?? null ) && (int) $item->get_product_id() === ( $v['product'] ?? null ) && 1 === (int) $item->get_quantity() && Site_Memberships::uuid( $v['plan'] ?? null ) && is_int( $v['days'] ?? null ) && $v['days'] >= 1 && $v['days'] <= 3650 && is_string( $v['label'] ?? null ) ? $v : null;
 }
 public static function sync( $value ) {
  if ( ! function_exists( 'wc_get_order' ) ) { return; }
  $order = $value instanceof \WC_Order ? $value : wc_get_order( $value );
  if ( ! $order instanceof \WC_Order || ! $order->is_paid() || ! $order->get_date_paid() || ! $order->get_customer_id() ) { return; }
  $user = (int) $order->get_customer_id();
  if ( ! get_userdata( $user ) || ( is_multisite() && ! is_user_member_of_blog( $user ) ) ) { return; }
  $lock = \VWpaidMembership::financial_lock( 'site-grants-' . $user ); if ( ! $lock ) { return; }
  try {
   $records = self::read_records( $user ); if ( is_wp_error( $records ) ) { return; } $changed = false;
   foreach ( $order->get_items() as $item ) {
    $v = self::source( $order, $item ); if ( ! $v ) { continue; }
    $key = $order->get_id() . ':' . $item->get_id();
    if ( isset( $records[ $key ] ) ) { continue; }
    if ( count( $records ) >= 500 ) { $order->add_order_note( __( 'Site membership access needs review: the source-record limit was reached. No old records were removed.', 'paid-membership' ) ); break; }
    $start = $order->get_date_paid()->getTimestamp();
    $records[ $key ] = array( 'plan' => $v['plan'], 'label' => $v['label'], 'order' => $order->get_id(), 'item' => $item->get_id(), 'starts' => $start, 'ends' => $start + $v['days'] * DAY_IN_SECONDS ); $changed = true;
   }
   if ( $changed && false === update_user_meta( $user, Site_Memberships::key(), $records ) ) { $order->add_order_note( __( 'Payment is recorded, but membership access could not be saved. Use the captured-membership recheck action after resolving storage.', 'paid-membership' ) ); }
  } finally { \VWpaidMembership::financial_unlock( $lock ); }
 }
 public static function status( $r, $user ) {
  if ( ! is_array( $r ) || ! function_exists( 'wc_get_order' ) || ! is_int( $r['order'] ?? null ) || ! is_int( $r['item'] ?? null ) || ! is_int( $r['starts'] ?? null ) || ! is_int( $r['ends'] ?? null ) ) { return 'review'; }
  $order = wc_get_order( $r['order'] );
  if ( ! $order instanceof \WC_Order || (int) $order->get_customer_id() !== $user ) { return 'review'; }
  $item = $order->get_item( $r['item'] ); $v = $item instanceof \WC_Order_Item_Product ? self::source( $order, $item ) : null;
  if ( ! $v || $v['plan'] !== ( $r['plan'] ?? null ) || $r['ends'] !== $r['starts'] + $v['days'] * DAY_IN_SECONDS || ! $order->get_date_paid() || $r['starts'] !== $order->get_date_paid()->getTimestamp() ) { return 'review'; }
  if ( ! $order->is_paid() ) { return 'paused'; }
  $allocated = 0.0; $total_refunded = 0.0;
  // Read amounts and allocations from the same native refund set. The separate
  // aggregate cache can retain a removed refund within the mutation request.
  foreach ( $order->get_refunds() as $refund ) { $total_refunded += abs( (float) $refund->get_amount() ); foreach ( $refund->get_items( 'line_item' ) as $line ) { if ( $line->get_meta( '_refunded_item_id', true ) ) { $allocated += abs( (float) $line->get_total() ) + abs( (float) $line->get_total_tax() ); } } }
  if ( abs( (float) $order->get_qty_refunded_for_item( $item->get_id() ) ) > 0 || abs( (float) $order->get_total_refunded_for_item( $item->get_id() ) ) > 0 || $total_refunded > $allocated + 0.00001 ) { return 'paused'; }
  return time() < $r['starts'] ? 'review' : ( time() >= $r['ends'] ? 'expired' : 'active' );
 }
 public static function active_plans() {
  return array_values( array_unique( array_column( self::active_sources_v1(), 'plan' ) ) );
 }
 /** Current actor only. Each projection comes from one independently verified native source. */
 public static function active_sources_v1() {
  if ( ! self::actor() ) { return array(); }
  $records = self::records(); if ( is_wp_error( $records ) ) { return array(); }
  $out = array(); $now = time(); $user = get_current_user_id();
  foreach ( $records as $r ) {
   if ( is_array( $r ) && is_int( $r['starts'] ?? null ) && is_int( $r['ends'] ?? null ) && $r['starts'] <= $now && $r['ends'] > $now && 'active' === self::status( $r, $user ) ) {
    $out[] = array( 'plan' => $r['plan'], 'starts' => $r['starts'], 'ends' => $r['ends'] );
   }
  }
  return $out;
 }
 public static function order_actions( $actions ) { $actions['vwpm_membership_recheck'] = __( 'Recheck captured site memberships', 'paid-membership' ); return $actions; }
}
