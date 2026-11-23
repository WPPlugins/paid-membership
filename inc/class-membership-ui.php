<?php
/** Native setup and fan views for explicit one-time site plans. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Membership_UI {
 public static function boot() {
  add_action( 'template_redirect', array( __CLASS__, 'prepare' ), 0 );
  add_action( 'admin_menu', array( __CLASS__, 'menu' ), 21 );
  add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 140 );
  add_shortcode( 'videowhisper_site_memberships', array( __CLASS__, 'offers' ) );
  add_shortcode( 'videowhisper_my_memberships', array( __CLASS__, 'history' ) );
 }
 public static function prepare() {
  $p = get_queried_object(); if ( ! $p instanceof \WP_Post ) { return; }
  if ( has_shortcode( $p->post_content, 'videowhisper_renewal_health' ) || has_shortcode( $p->post_content, 'videowhisper_wallet_memberships' ) ) { Content_Workspace::private_headers(); }
  if ( Site_Memberships::rule( $p->ID ) || has_shortcode( $p->post_content, 'videowhisper_site_memberships' ) || has_shortcode( $p->post_content, 'videowhisper_my_memberships' ) || ( 'product' === $p->post_type && Site_Memberships::product_hint( $p->ID ) ) ) { Content_Workspace::private_headers(); }
 }
 private static function open( $class ) {
  Content_Catalog::navigation_assets();
  wp_enqueue_style( 'vwpm-accounts', plugins_url( 'interface/frontend-accounts.css', dirname( __DIR__ ) . '/paid-membership.php' ), array( 'semantic' ), '4.29.0' );
  $managed = function_exists( 'fanspaysite_get_current_theme_mode' ); $mode = $managed ? fanspaysite_get_current_theme_mode() : ( \VWpaidMembership::getOptions()['themeMode'] ?? '' );
  $mode = in_array( $mode, array( 'light', 'dark', 'auto' ), true ) ? $mode : '';
  return '<section class="vwpm-account ' . esc_attr( $class ) . '" data-theme-mode="' . esc_attr( $mode ) . '" data-theme-managed="' . ( $managed ? '1' : '0' ) . '">';
 }
 public static function menu() { add_submenu_page( 'paid-membership', __( 'Site membership plans', 'paid-membership' ), __( 'Site membership plans', 'paid-membership' ), 'manage_options', 'vwpm-site-memberships', array( __CLASS__, 'screen' ) ); }
 public static function toolbar( $bar ) { if ( current_user_can( 'manage_options' ) && $bar->get_node( 'videowhisper' ) ) { $bar->add_node( array( 'id' => 'vwpm-site-memberships', 'parent' => 'videowhisper-micropayments', 'title' => __( 'Site membership plans', 'paid-membership' ), 'href' => admin_url( 'admin.php?page=vwpm-site-memberships' ) ) ); } }
 public static function terms( $days ) { /* translators: %d: number of days. */ return sprintf( _n( 'One payment for %d day from payment. Separate purchases do not stack unused time. No automatic renewal.', 'One payment for %d days from payment. Separate purchases do not stack unused time. No automatic renewal.', $days, 'paid-membership' ), $days ); }
 public static function policy() { return __( 'Any refund of a membership line pauses that source; an unallocated order refund pauses membership sources on that order. Cancelled, failed or unpaid orders provide no membership access. Independent native purchases and grants remain separate. Pausing a plan stops new sales and retains issued terms.', 'paid-membership' ); }
 public static function screen() {
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  $c = Site_Memberships::config(); echo '<div class="wrap"><h1>' . esc_html__( 'Site membership plans', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Sell a one-time fan site membership through native WooCommerce checkout. Start paused, review the product and terms, then explicitly enable new sales. Existing wallet memberships, creator subscriptions, item purchases, staff roles and originals stay separate.', 'paid-membership' ) . '</p>';
  echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwpm-wallet-memberships' ) ) . '"><span class="dashicons dashicons-update" aria-hidden="true"></span> ' . esc_html__( 'Configure optional wallet renewals', 'paid-membership' ) . '</a> ' . esc_html__( 'Fans must separately review and authorize a wallet offer; creating a site plan does not enroll them.', 'paid-membership' ) . '</p>';
  if ( ! function_exists( 'wc_get_product' ) ) { echo '<div class="notice notice-info"><p>' . esc_html__( 'Activate WooCommerce to configure these optional site plans. Existing native wallet and content workflows remain available.', 'paid-membership' ) . ' <a href="https://wordpress.org/plugins/woocommerce/">WooCommerce</a></p></div>'; }
  if ( is_wp_error( $c ) ) { echo '<p>' . esc_html( $c->get_error_message() ) . '</p></div>'; return; }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only fixed plan editor selection.
  $edit = isset( $_GET['plan'] ) && is_string( $_GET['plan'] ) ? sanitize_text_field( wp_unslash( $_GET['plan'] ) ) : '';
  $id = Site_Memberships::uuid( $edit ) && isset( $c['plans'][ $edit ] ) ? $edit : wp_generate_uuid4(); $fields = array( 'plan' => $id, 'label' => $c['plans'][ $id ]['label'] ?? '', 'product' => (string) ( $c['plans'][ $id ]['product'] ?? '' ), 'days' => (string) ( $c['plans'][ $id ]['days'] ?? 30 ), 'active' => ! empty( $c['plans'][ $id ]['active'] ) ? '1' : '0' );
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact HTTP method comparison; native capability and action nonce are checked independently.
  if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
   check_admin_referer( 'vwpm_site_plans' );
   // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Native action nonce checked immediately above.
   $in = wp_unslash( $_POST ); $p = Site_Memberships::proposal( $in );
   if ( ! is_wp_error( $p ) ) { $fields = array_intersect_key( $in, $fields ); }
   if ( ! is_wp_error( $p ) && 'apply' === ( $in['operation'] ?? null ) ) { $p = Site_Memberships::save( $in, $in['fingerprint'] ?? null, $in['_wpnonce'] ?? null ); }
   if ( is_wp_error( $p ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $p->get_error_message() ) . '</p></div>'; }
   elseif ( true === $p ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Plan saved. Existing issued access and other permissions are retained.', 'paid-membership' ) . '</p></div>'; $c = Site_Memberships::config(); }
   else {
    /* translators: %1$d: WooCommerce product ID, %2$s: product name, %3$s: configured product price, %4$s: store currency code. */
    $product_review = sprintf( __( 'Product %1$d: %2$s. Current price: %3$s %4$s before checkout adjustments.', 'paid-membership' ), $p['product']['id'], $p['product']['name'], $p['product']['price'], $p['product']['currency'] );
    echo '<p>' . esc_html( $product_review ) . '</p>';
    echo '<section class="card"><h2>' . esc_html__( 'Review this plan', 'paid-membership' ) . '</h2><p><strong>' . esc_html( $p['plan']['label'] ) . '</strong></p><p>' . esc_html( self::terms( $p['plan']['days'] ) ) . '</p><p>' . esc_html( $p['plan']['active'] ? __( 'New membership sales: enabled', 'paid-membership' ) : __( 'New membership sales: paused', 'paid-membership' ) ) . '</p><p>' . esc_html( self::policy() ) . '</p><form method="post">'; wp_nonce_field( 'vwpm_site_plans' );
    foreach ( array( 'plan', 'label', 'product', 'days', 'active' ) as $k ) { echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $in[ $k ] ) . '">'; }
    echo '<input type="hidden" name="fingerprint" value="' . esc_attr( $p['fingerprint'] ) . '"><button class="button button-primary" name="operation" value="apply">' . esc_html__( 'Apply reviewed plan', 'paid-membership' ) . '</button></form></section>';
   }
  }
  echo '<h2>' . esc_html__( 'Create or edit a plan', 'paid-membership' ) . '</h2><form method="post">'; wp_nonce_field( 'vwpm_site_plans' );
  echo '<input type="hidden" name="plan" value="' . esc_attr( $fields['plan'] ) . '"><p><label>' . esc_html__( 'Plan label', 'paid-membership' ) . ' <input name="label" maxlength="120" required value="' . esc_attr( $fields['label'] ) . '"></label></p><p><label>' . esc_html__( 'WooCommerce product ID', 'paid-membership' ) . ' <input name="product" list="vwpm-membership-products" inputmode="numeric" required value="' . esc_attr( $fields['product'] ) . '"></label></p><p><label>' . esc_html__( 'Duration in days', 'paid-membership' ) . ' <input name="days" type="number" min="1" max="3650" required value="' . esc_attr( $fields['days'] ) . '"></label></p><input type="hidden" name="active" value="0"><p><label><input name="active" type="checkbox" value="1" ' . checked( '1', $fields['active'], false ) . '> ' . esc_html__( 'Enable new sales for this plan', 'paid-membership' ) . '</label></p><button class="button button-primary" name="operation" value="preview">' . esc_html__( 'Preview plan', 'paid-membership' ) . '</button></form>';
  echo '<h2>' . esc_html__( 'Configured plans', 'paid-membership' ) . '</h2><ul>';
  foreach ( $c['plans'] as $key => $p ) { echo '<li><a href="' . esc_url( add_query_arg( array( 'page' => 'vwpm-site-memberships', 'plan' => $key ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $p['label'] ) . '</a> — ' . esc_html( self::terms( $p['days'] ) ) . ' ' . esc_html( $p['active'] ? __( 'Enabled', 'paid-membership' ) : __( 'Paused', 'paid-membership' ) ) . '</li>'; }
  echo '</ul>';
  if ( function_exists( 'wc_get_products' ) ) {
   echo '<datalist id="vwpm-membership-products">';
   foreach ( wc_get_products( array( 'status' => 'publish', 'type' => 'simple', 'limit' => 30, 'orderby' => 'date', 'order' => 'DESC' ) ) as $candidate ) {
    if ( Site_Memberships::eligible_product( $candidate->get_id() ) ) { echo '<option value="' . esc_attr( $candidate->get_id() ) . '" label="' . esc_attr( $candidate->get_name() ) . '"></option>'; }
   }
   echo '</datalist><p class="description">' . esc_html__( 'Choose a recent eligible product by name or enter its ID, then preview the price and access term before applying. New sales remain paused until you enable them.', 'paid-membership' ) . '</p><p><a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Create a WooCommerce product', 'paid-membership' ) . '</a></p>';
  }
  echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwpm-purchase-terms' ) ) . '">' . esc_html__( 'Customize purchase terms', 'paid-membership' ) . '</a></p>';
  echo '<details><summary><span class="dashicons dashicons-editor-help" aria-hidden="true"></span> ' . esc_html__( 'Publishing and release-date workflow', 'paid-membership' ) . '</summary><ol><li>' . esc_html__( 'Review and enable the plan, then create a new post or media item as a draft.', 'paid-membership' ) . '</li><li>' . esc_html__( 'In Site membership access, select plans and an optional release date. Save member access, review the confirmed timezone and publish only after native approval.', 'paid-membership' ) . '</li><li>' . esc_html__( 'Fans can discover approved previews before release. The current membership, native visibility and release date are checked again when full content is requested. Separate purchases remain separate.', 'paid-membership' ) . '</li></ol><p><a href="' . esc_url( admin_url( 'post-new.php' ) ) . '">' . esc_html__( 'Create draft content', 'paid-membership' ) . '</a></p></details>';
  echo '<h2>' . esc_html__( 'Connect checkout and content', 'paid-membership' ) . '</h2><ol><li>' . esc_html__( 'Create a published, virtual simple WooCommerce product with a positive price and individual sales enabled. Taxes, coupons and payment methods remain WooCommerce settings.', 'paid-membership' ) . '</li><li>' . esc_html__( 'Preview and enable its plan here. Use the Site membership access box on a post, page or native download to explicitly select eligible plans. Compatible Video Share VOD and Picture Gallery releases also support explicit plan rules; their native visibility and viewing policies still apply.', 'paid-membership' ) . '</li><li>' . esc_html__( 'Add [videowhisper_site_memberships] for offers and [videowhisper_my_memberships] for the signed-in fan’s source history. Account pages and checkout must stay outside full-page caching.', 'paid-membership' ) . '</li><li>' . esc_html__( 'Check sign-in, terms, native classic/Blocks checkout, a confirmed test payment and a refund with separate test users before inviting fans. Old/manual orders are not adopted; the native order action can recheck only captured sources.', 'paid-membership' ) . '</li></ol>' . wp_kses_post( Purchase_Terms::render( self::policy() ) ) . '<p><a href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'WooCommerce products', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ) . '">' . esc_html__( 'Payment settings', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=vwpm-accounts&tab=membership' ) ) . '">' . esc_html__( 'Review native membership sources', 'paid-membership' ) . '</a></p><details><summary>' . esc_html__( 'Access and retention details', 'paid-membership' ) . '</summary><p>' . esc_html__( 'This adapter requires WooCommerce. It uses native order APIs and a captured pre-payment plan snapshot, not a return-page claim. Grants have their own order/item, site/customer and fixed term; no global role is added or removed. Source status and refunds are rechecked locally when access is read. Records survive plan pause and plugin deactivation; erasure retains paid-access records for commerce-policy review. No new gateway credentials or external service are stored.', 'paid-membership' ) . '</p></details></div>';
 }
 public static function offers( $atts = array() ) {
  Content_Workspace::private_headers(); Content_Catalog::navigation_assets(); $c = Site_Memberships::config(); if ( is_wp_error( $c ) ) { return '<p>' . esc_html__( 'Site memberships are currently unavailable.', 'paid-membership' ) . '</p>'; }
  $only = is_array( $atts['plans'] ?? null ) ? $atts['plans'] : array(); $html = self::open( 'vwpm-site-memberships' ) . '<h2>' . esc_html__( 'Site memberships', 'paid-membership' ) . '</h2>';
  $active = Membership_Woo::actor() ? Site_Memberships::active_plans_v1() : array();
  foreach ( $c['plans'] as $id => $p ) {
   if ( ! $p['active'] || ( $only && ! in_array( $id, $only, true ) ) || ! Site_Memberships::eligible_product( $p['product'] ) ) { continue; }
   $product = wc_get_product( $p['product'] ); $url = Membership_Woo::actor() ? get_permalink( $p['product'] ) : wp_login_url( get_permalink( $p['product'] ) );
   if ( in_array( $id, $active, true ) ) { $html .= '<p class="ui positive message"><i class="check circle icon" aria-hidden="true"></i>' . esc_html__( 'You have a current membership in this plan. Individual items may still await release or approval. Review your original expiry in membership history before buying again.', 'paid-membership' ) . '</p>'; }
   $cover = $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), 'medium_large', false, array( 'class' => 'vwpm-offer-cover', 'loading' => 'lazy', 'alt' => '' ) ) : '';
   $html .= '<article class="ui segment">' . wp_kses_post( $cover ) . '<h3><i class="id card outline icon" aria-hidden="true"></i>' . esc_html( $p['label'] ) . '</h3><p>' . esc_html( self::terms( $p['days'] ) ) . '</p><p>' . wp_kses_post( $product->get_price_html() ) . '</p>' . Purchase_Terms::render( self::policy() ) . Membership_Availability::purchase_help() . '<a class="ui primary button" href="' . esc_url( $url ) . '"><i class="arrow right icon" aria-hidden="true"></i>' . esc_html( Membership_Woo::actor() ? __( 'Review product and checkout', 'paid-membership' ) : __( 'Sign in to review this offer', 'paid-membership' ) ) . '</a></article>';
  }
  return $html . '<p>' . esc_html__( 'Membership plans do not approve creator publishing or replace other content-provider requirements. Contact the site if no current offer is available.', 'paid-membership' ) . '</p></section>';
 }
 public static function has_plans() { $c = Site_Memberships::config(); return ! is_wp_error( $c ) && ! empty( $c['plans'] ); }
 public static function discovery() {
  $c = Site_Memberships::config(); if ( is_wp_error( $c ) || ! $c['plans'] || ! Membership_Woo::actor() ) { return ''; }
  $html = '<section class="vwpm-membership-discovery"><h3><i class="id card outline icon" aria-hidden="true"></i>' . esc_html__( 'Site memberships and access', 'paid-membership' ) . '</h3><p>' . esc_html__( 'Site plans, creator subscriptions and individual purchases are separate offers. Your membership history shows current source status and original expiry.', 'paid-membership' ) . '</p>';
  $html .= '<details><summary class="ui small button"><i class="tags icon" aria-hidden="true"></i>' . esc_html__( 'Browse site plans', 'paid-membership' ) . '</summary>' . self::offers() . '</details><details><summary class="ui small button"><i class="history icon" aria-hidden="true"></i>' . esc_html__( 'My site memberships', 'paid-membership' ) . '</summary>' . self::history() . '</details>';
  return $html . '</section>';
 }
 /** Presentation only: project independently verified current sources without stacking or changing terms. */
 private static function current_status() {
  $groups = array();
  foreach ( array( 'order' => Membership_Woo::active_sources_v1(), 'wallet' => Wallet_Memberships_V1::active_sources_v1() ) as $kind => $sources ) {
   foreach ( $sources as $source ) {
    $id = $source['plan'];
    if ( ! isset( $groups[ $id ] ) ) { $groups[ $id ] = array( 'ends' => $source['ends'], 'kinds' => array() ); }
    $groups[ $id ]['ends'] = max( $groups[ $id ]['ends'], $source['ends'] ); $groups[ $id ]['kinds'][ $kind ] = true;
   }
  }
  $html = '<section class="vwpm-current-memberships" aria-label="' . esc_attr__( 'Current membership status', 'paid-membership' ) . '"><h3><i class="id card outline icon" aria-hidden="true"></i>' . esc_html__( 'Current membership status', 'paid-membership' ) . '</h3>';
  if ( ! $groups ) { return array( 'active' => false, 'html' => $html . '<p>' . esc_html__( 'No current paid membership term could be verified. Check the source history below; separate item purchases keep their own access.', 'paid-membership' ) . '</p></section>' ); }
  uasort( $groups, static function( $a, $b ) { return $b['ends'] <=> $a['ends']; } );
  foreach ( array_slice( $groups, 0, 20, true ) as $id => $group ) {
   $plan = Site_Memberships::plan( $id ); $label = is_array( $plan ) && is_string( $plan['label'] ?? null ) ? $plan['label'] : __( 'Site membership', 'paid-membership' );
   $kind = count( $group['kinds'] ) > 1 ? __( 'Verified order and wallet terms', 'paid-membership' ) : ( isset( $group['kinds']['wallet'] ) ? __( 'Verified wallet-funded term', 'paid-membership' ) : __( 'Verified order-funded term', 'paid-membership' ) );
   $html .= '<article class="ui segment vwpm-current-term"><h4><i class="check circle outline icon" aria-hidden="true"></i>' . esc_html( $label ) . '</h4><p><strong>' . esc_html__( 'Active now', 'paid-membership' ) . '</strong> · ' . esc_html( $kind ) . '</p>';
   /* translators: %1$s: last expiry among independently verified currently active terms, in the site's timezone. */
   $html .= '<p>' . esc_html( sprintf( __( 'Current paid access through %1$s.', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) . ' T', $group['ends'] ) ) ) . '</p></article>';
  }
  if ( count( $groups ) > 20 ) {
   /* translators: %1$d: number of current plans displayed; %2$d: total number of verified current plans. */
   $html .= '<p>' . esc_html( sprintf( __( 'Showing %1$d of %2$d current memberships. All original sources remain in your history.', 'paid-membership' ), 20, count( $groups ) ) ) . '</p>';
  }
  $html .= '<details><summary><i class="info circle icon" aria-hidden="true"></i>' . esc_html__( 'Paid access and future funding', 'paid-membership' ) . '</summary><p>' . esc_html__( 'This summary uses currently verified paid terms. An expired original order does not cancel a separate current wallet term. Future wallet funding may be stopped or held while its already paid term remains active. Check wallet renewal controls below for future funding status. Content visibility, release dates and approval rules still apply; independent purchases stay separate.', 'paid-membership' ) . '</p><p>' . esc_html__( 'Overlapping sources are shown through their latest current expiry, without adding days together or changing any source.', 'paid-membership' ) . '</p></details></section>';
  return array( 'active' => true, 'html' => $html );
 }
 /** Use the configured native login route, including optional frontend/authentication filters. */
 public static function sign_in() {
  Content_Catalog::navigation_assets();
  $page = get_queried_object(); $return = $page instanceof \WP_Post ? get_permalink( $page ) : home_url( '/' );
  return '<p><a class="ui small primary button" href="' . esc_url( wp_login_url( $return ) ) . '"><i class="sign in alternate icon" aria-hidden="true"></i>' . esc_html__( 'Sign in', 'paid-membership' ) . '</a></p>';
 }
 public static function history() {
  Content_Workspace::private_headers(); if ( ! Membership_Woo::actor() ) { return '<p>' . esc_html__( 'Sign in to see your site memberships.', 'paid-membership' ) . '</p>' . self::sign_in(); }
  $current = self::current_status(); $records = Membership_Woo::records();
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Bounded read-only current-user history pagination.
  $raw = isset( $_GET['vwpm_membership_page'] ) && is_string( $_GET['vwpm_membership_page'] ) ? sanitize_text_field( wp_unslash( $_GET['vwpm_membership_page'] ) ) : '1'; $page = preg_match( '/^[1-9][0-9]?$/D', $raw ) ? min( 25, (int) $raw ) : 1;
  $labels = array( 'active' => __( 'Active', 'paid-membership' ), 'paused' => __( 'Paused by order or refund status', 'paid-membership' ), 'expired' => __( 'Expired', 'paid-membership' ), 'review' => __( 'Source needs review', 'paid-membership' ) ); $html = self::open( 'vwpm-my-memberships' ) . '<h2><i class="history icon" aria-hidden="true"></i>' . esc_html__( 'My site memberships', 'paid-membership' ) . '</h2>' . $current['html'] . '<details class="vwpm-membership-source-history"' . ( ! $current['active'] || $page > 1 ? ' open' : '' ) . '><summary><i class="history icon" aria-hidden="true"></i>' . esc_html__( 'Original order history', 'paid-membership' ) . '</summary><p>' . esc_html__( 'These statuses describe each original order term. Your current membership status above also checks independently verified wallet-funded terms.', 'paid-membership' ) . '</p>';
  if ( is_wp_error( $records ) ) { return $html . '<p>' . esc_html( $records->get_error_message() ) . '</p></details></section>' . Wallet_Membership_UI::panel(); }
  if ( ! $records ) { $html .= '<p>' . esc_html__( 'No captured site membership purchases yet. Your existing wallet memberships and item purchases keep their separate history.', 'paid-membership' ) . '</p>'; }
  foreach ( array_slice( array_reverse( $records, true ), ( $page - 1 ) * 20, 20 ) as $r ) {
   if ( ! is_array( $r ) ) { continue; } $status = Membership_Woo::status( $r, get_current_user_id() ); $html .= '<article class="ui segment"><h3><i class="id card outline icon" aria-hidden="true"></i>' . esc_html( is_string( $r['label'] ?? null ) ? $r['label'] : '' ) . '</h3><p>' . esc_html( $labels[ $status ] ) . '</p>';
   if ( is_int( $r['ends'] ?? null ) ) { /* translators: %s: local date/time when access ends. */ $html .= '<p>' . esc_html( sprintf( __( 'Original term ends: %s', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $r['ends'] ) ) ) . '</p>'; }
   $order = function_exists( 'wc_get_order' ) && is_int( $r['order'] ?? null ) ? wc_get_order( $r['order'] ) : null;
   if ( $order instanceof \WC_Order && (int) $order->get_customer_id() === get_current_user_id() ) { $html .= '<a class="ui tiny button" href="' . esc_url( $order->get_view_order_url() ) . '">' . '<i class="receipt icon" aria-hidden="true"></i>' . esc_html__( 'View your order', 'paid-membership' ) . '</a>'; }
   $html .= '</article>';
  }
  if ( $page > 1 ) { $html .= '<a class="ui button" href="' . esc_url( add_query_arg( 'vwpm_membership_page', $page - 1 ) ) . '">' . esc_html__( 'Previous page', 'paid-membership' ) . '</a>'; }
  if ( $page * 20 < count( $records ) ) { $html .= '<a class="ui button" href="' . esc_url( add_query_arg( 'vwpm_membership_page', $page + 1 ) ) . '">' . esc_html__( 'Next page', 'paid-membership' ) . '</a>'; }
  return $html . '</details></section>' . Wallet_Membership_UI::panel();
 }
}
