<?php
/** Configurable purchase disclosures; native payment and access decisions remain authoritative. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Purchase_Terms {
 const OPTION = 'vwpm_purchase_terms_v1';
 public static function boot() {
  add_action( 'admin_menu', array( __CLASS__, 'menu' ), 22 );
  add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 141 );
  add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product' ), 26 );
  add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'checkout' ) );
  add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'checkout_block' ) );
  add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
 }
 public static function assets() {
  if ( function_exists( 'is_product' ) && ( is_product() || is_checkout() ) ) {
   \VWpaidMembership::enqueueUI();
   wp_enqueue_style( 'vwpm-purchase-terms', plugins_url( 'interface/frontend-accounts.css', dirname( __DIR__ ) . '/paid-membership.php' ), array( 'semantic' ), '4.29.0' );
  }
 }
 public static function defaults() { return array( 'brief' => 'Review the price, access period and purchase policy before confirming.', 'expanded' => 'Access follows the offer you choose and the current payment or membership status. Contact the site about billing, cancellations or refunds.', 'site_page' => 0, 'purchase_page' => 0 ); }
 public static function config() {
  $d = self::defaults(); $r = get_option( self::OPTION, array() );
  if ( ! is_array( $r ) ) { return $d; }
  foreach ( array( 'brief' => 600, 'expanded' => 8000 ) as $k => $limit ) { if ( is_string( $r[ $k ] ?? null ) && mb_strlen( $r[ $k ] ) <= $limit ) { $d[ $k ] = sanitize_textarea_field( $r[ $k ] ); } }
  foreach ( array( 'site_page', 'purchase_page' ) as $k ) { if ( is_int( $r[ $k ] ?? null ) && $r[ $k ] >= 0 ) { $d[ $k ] = $r[ $k ]; } }
  return $d;
 }
 private static function label( $key ) {
  $c = self::config(); $d = self::defaults();
  if ( $c[ $key ] !== $d[ $key ] ) { return $c[ $key ]; }
  return 'brief' === $key ? __( 'Review the price, access period and purchase policy before confirming.', 'paid-membership' ) : __( 'Access follows the offer you choose and the current payment or membership status. Contact the site about billing, cancellations or refunds.', 'paid-membership' );
 }
 public static function brief() { return self::label( 'brief' ); }
 public static function page( $id ) { $p = $id ? get_post( $id ) : null; return $p instanceof \WP_Post && 'page' === $p->post_type && 'publish' === $p->post_status && '' === $p->post_password ? $p : null; }
 public static function url() {
  $c = self::config();
  $woo = get_option( 'woocommerce_terms_page_id', 0 ); $woo = ( is_int( $woo ) || is_string( $woo ) ) && preg_match( '/^[1-9][0-9]{0,9}$/D', (string) $woo ) ? (int) $woo : 0;
  foreach ( array( $c['purchase_page'], $c['site_page'], $woo ) as $id ) { $p = self::page( $id ); if ( $p ) { return get_permalink( $p ); } }
  foreach ( array( 'terms', 'terms-and-conditions' ) as $slug ) { $p = get_page_by_path( $slug ); if ( $p && self::page( $p->ID ) ) { return get_permalink( $p ); } }
  return '';
 }
 /** Plain administrator text plus escaped system facts; never processes shortcodes or arbitrary HTML. */
 public static function render( $facts = '' ) {
  $brief = self::label( 'brief' ); $expanded = self::label( 'expanded' ); $url = self::url();
  $html = '<div class="vwpm-purchase-terms"><p>' . esc_html( $brief ) . '</p>';
  if ( $expanded || $facts ) { $html .= '<details class="vwpm-terms-details"><summary class="ui tiny basic button"><i class="info circle icon" aria-hidden="true"></i>' . esc_html__( 'Read more about this purchase', 'paid-membership' ) . '</summary><div class="vwpm-terms-expanded">' . wpautop( esc_html( $expanded ) ) . ( $facts ? '<p>' . esc_html( $facts ) . '</p>' : '' ) . '</div></details>'; }
  if ( $url ) { $html .= '<p><a class="vwpm-complete-terms" href="' . esc_url( $url ) . '"><i class="file alternate outline icon" aria-hidden="true"></i>' . esc_html__( 'Read the complete terms', 'paid-membership' ) . '</a></p>'; }
  return $html . '</div>';
 }
 public static function product() {
  global $product;
  if ( $product && ! Site_Memberships::product_hint( $product->get_id() ) ) { echo self::render(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped disclosure markup.
 }
 public static function checkout() { echo self::render(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped disclosure markup; WooCommerce retains its own terms acceptance.
 public static function checkout_block( $content ) { return $content . self::render(); }
 public static function menu() { add_submenu_page( 'paid-membership', __( 'Purchase terms', 'paid-membership' ), __( 'Purchase terms', 'paid-membership' ), 'manage_options', 'vwpm-purchase-terms', array( __CLASS__, 'screen' ) ); }
 public static function toolbar( $bar ) { if ( current_user_can( 'manage_options' ) && $bar->get_node( 'videowhisper-micropayments' ) ) { $bar->add_node( array( 'id' => 'vwpm-purchase-terms', 'parent' => 'videowhisper-micropayments', 'title' => __( 'Purchase terms', 'paid-membership' ), 'href' => admin_url( 'admin.php?page=vwpm-purchase-terms' ) ) ); } }
 public static function revision() { return hash( 'sha256', maybe_serialize( get_option( self::OPTION, false ) ) ); }
 public static function save( $in ) {
  if ( ! current_user_can( 'manage_options' ) || ! is_array( $in ) || ! is_string( $in['_wpnonce'] ?? null ) || ! wp_verify_nonce( $in['_wpnonce'], 'vwpm_purchase_terms' ) ) { return new \WP_Error( 'vwpm_terms', __( 'Reload the purchase terms screen before saving.', 'paid-membership' ) ); }
  $r = array();
  foreach ( array( 'brief' => 600, 'expanded' => 8000 ) as $k => $limit ) { if ( ! is_string( $in[ $k ] ?? null ) || mb_strlen( $in[ $k ] ) > $limit || ( 'brief' === $k && '' === trim( $in[ $k ] ) ) ) { return new \WP_Error( 'vwpm_terms', __( 'Enter brief terms of up to 600 characters and expanded terms of up to 8000 characters.', 'paid-membership' ) ); } $r[ $k ] = sanitize_textarea_field( $in[ $k ] ); }
  foreach ( array( 'site_page', 'purchase_page' ) as $k ) {
   if ( ! is_string( $in[ $k ] ?? null ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', $in[ $k ] ) ) { return new \WP_Error( 'vwpm_terms', __( 'Choose an available public terms page.', 'paid-membership' ) ); }
   $r[ $k ] = (int) $in[ $k ]; if ( $r[ $k ] && ( ! self::page( $r[ $k ] ) || ! current_user_can( 'edit_post', $r[ $k ] ) ) ) { return new \WP_Error( 'vwpm_terms', __( 'Choose an editable published page without a password.', 'paid-membership' ) ); }
  }
  $lock = \VWpaidMembership::financial_lock( 'purchase-terms' ); if ( ! $lock ) { return new \WP_Error( 'vwpm_terms', __( 'Another terms update is running. Try again.', 'paid-membership' ) ); }
  try {
   if ( ! is_string( $in['revision'] ?? null ) || ! hash_equals( self::revision(), $in['revision'] ) ) { return new \WP_Error( 'vwpm_terms', __( 'The terms changed. Reload and review before saving.', 'paid-membership' ) ); }
   return get_option( self::OPTION, false ) === $r || update_option( self::OPTION, $r, false ) ? true : new \WP_Error( 'vwpm_terms', __( 'The purchase terms could not be saved.', 'paid-membership' ) );
  } finally { \VWpaidMembership::financial_unlock( $lock ); }
 }
 public static function screen() {
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  echo '<div class="wrap"><h1>' . esc_html__( 'Purchase terms', 'paid-membership' ) . '</h1>';
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Fixed method comparison only; save verifies current capability and nonce.
  if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { check_admin_referer( 'vwpm_purchase_terms' ); $result = self::save( wp_unslash( $_POST ) ); echo '<div class="notice ' . ( is_wp_error( $result ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( is_wp_error( $result ) ? $result->get_error_message() : __( 'Purchase terms saved.', 'paid-membership' ) ) . '</p></div>'; }
  $c = self::config(); echo '<p>' . esc_html__( 'Show a short explanation, expandable details and a link to the complete terms before membership and content purchases.', 'paid-membership' ) . '</p><form method="post">'; wp_nonce_field( 'vwpm_purchase_terms' );
  echo '<input type="hidden" name="revision" value="' . esc_attr( self::revision() ) . '"><p><label for="vwpm-terms-brief"><strong>' . esc_html__( 'Brief terms', 'paid-membership' ) . '</strong></label></p><textarea id="vwpm-terms-brief" name="brief" rows="3" class="large-text" maxlength="600" required>' . esc_textarea( self::label( 'brief' ) ) . '</textarea><p><label for="vwpm-terms-expanded"><strong>' . esc_html__( 'Expanded terms', 'paid-membership' ) . '</strong></label></p><textarea id="vwpm-terms-expanded" name="expanded" rows="6" class="large-text" maxlength="8000">' . esc_textarea( self::label( 'expanded' ) ) . '</textarea>';
  $pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ) );
  foreach ( array( 'site_page' => __( 'Site terms page', 'paid-membership' ), 'purchase_page' => __( 'Purchase terms page', 'paid-membership' ) ) as $key => $label ) {
   echo '<p><label for="vwpm-terms-' . esc_attr( $key ) . '"><strong>' . esc_html( $label ) . '</strong></label><br><select id="vwpm-terms-' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '"><option value="0">' . esc_html( 'purchase_page' === $key ? __( 'Use the site terms', 'paid-membership' ) : __( 'Use existing WooCommerce or site terms', 'paid-membership' ) ) . '</option>';
   $listed = array(); foreach ( $pages as $page ) { $listed[] = $page->ID; echo '<option value="' . esc_attr( $page->ID ) . '" ' . selected( $c[ $key ], $page->ID, false ) . '>' . esc_html( $page->post_title ) . '</option>'; }
   if ( $c[ $key ] && ! in_array( $c[ $key ], $listed, true ) ) { $page = self::page( $c[ $key ] ); echo '<option selected value="' . esc_attr( $c[ $key ] ) . '">' . esc_html( $page ? $page->post_title : __( 'Selected page needs review', 'paid-membership' ) ) . '</option>'; }
   echo '</select></p>';
  }
  submit_button( __( 'Save purchase terms', 'paid-membership' ) ); echo '</form><h2>' . esc_html__( 'Preview', 'paid-membership' ) . '</h2>' . self::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped preview markup.
  echo '<hr><p>' . esc_html__( 'Custom wording is plain text. The actual price, duration, renewal and access rules remain controlled by the selected offer and payment provider. These display settings do not change an existing purchase, record consent or replace WooCommerce checkout terms acceptance. If no purchase page is selected, the public site terms are used. Private, password-protected or missing pages are never linked.', 'paid-membership' ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=vwpm-site-memberships' ) ) . '">' . esc_html__( 'Site membership plans', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html__( 'Manage pages', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=advanced' ) ) . '">' . esc_html__( 'WooCommerce page settings', 'paid-membership' ) . '</a></p></div>';
 }
}
