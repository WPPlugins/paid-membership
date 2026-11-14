<?php
/** Explicit site plans; commerce sources never become WordPress roles. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Site_Memberships {
 const OPTION = 'vwpm_site_memberships_v1';
 const RULE = '_vwpm_site_plans_v1';
 const PRODUCT = '_vwpm_site_membership_plan_v1';
 public static function boot() {
  add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
  add_action( 'save_post', array( __CLASS__, 'save_rule' ) );
  add_filter( 'the_content', array( __CLASS__, 'content' ), 0 );
  add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
  add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
 }
 public static function uuid( $id ) { return is_string( $id ) && (bool) preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $id ); }
 public static function revision() { return hash( 'sha256', maybe_serialize( get_option( self::OPTION, false ) ) ); }
 public static function config() {
  $raw = get_option( self::OPTION, false );
  if ( false === $raw ) { return array( 'schema' => 1, 'plans' => array() ); }
  if ( ! is_array( $raw ) || 1 !== ( $raw['schema'] ?? null ) || ! is_array( $raw['plans'] ?? null ) || count( $raw['plans'] ) > 20 ) { return new \WP_Error( 'vwpm_plans', __( 'Review the site membership configuration.', 'paid-membership' ) ); }
  foreach ( $raw['plans'] as $id => $p ) {
   if ( ! self::uuid( $id ) || ! is_array( $p ) || ! is_string( $p['label'] ?? null ) || strlen( $p['label'] ) > 480 || ! is_int( $p['product'] ?? null ) || $p['product'] < 1 || ! is_int( $p['days'] ?? null ) || $p['days'] < 1 || $p['days'] > 3650 || ! is_bool( $p['active'] ?? null ) ) { return new \WP_Error( 'vwpm_plans', __( 'Review the site membership configuration.', 'paid-membership' ) ); }
  }
  return $raw;
 }
 public static function plan( $id ) { $c = self::config(); return ! is_wp_error( $c ) && self::uuid( $id ) ? ( $c['plans'][ $id ] ?? null ) : null; }
 public static function product_plan( $product ) {
  $c = self::config(); if ( is_wp_error( $c ) ) { return $c; }
  $found = null;
  foreach ( $c['plans'] as $id => $p ) { if ( $p['product'] === $product ) { if ( $found ) { return new \WP_Error( 'vwpm_plans', __( 'Review duplicate membership product mappings.', 'paid-membership' ) ); } $found = array_merge( $p, array( 'id' => $id ) ); } }
  if ( $found && get_post_meta( $product, self::PRODUCT, true ) !== $found['id'] ) { return new \WP_Error( 'vwpm_product_marker', __( 'Review the membership product assignment.', 'paid-membership' ) ); }
  return $found;
 }
 public static function product_hint( $id ) { return (bool) get_post_meta( $id, self::PRODUCT, true ); }
 public static function eligible_product( $id ) {
  if ( ! function_exists( 'wc_get_product' ) ) { return false; }
  $p = wc_get_product( $id );
  // An unavailable product extension can fall back to WC_Product_Simple; it must not become a one-time plan.
  return $p && 'simple' === \WC_Product_Factory::get_product_type( $id ) && $p->is_type( 'simple' ) && $p->is_virtual() && $p->is_sold_individually() && 'publish' === $p->get_status() && is_numeric( $p->get_price() ) && (float) $p->get_price() > 0 && ! $p->get_meta( 'videowhisper_content', true );
 }
 public static function proposal( $input ) {
  if ( ! current_user_can( 'manage_options' ) || ! is_array( $input ) ) { return new \WP_Error( 'vwpm_plans', __( 'You cannot configure site plans.', 'paid-membership' ) ); }
  $c = self::config(); if ( is_wp_error( $c ) ) { return $c; }
  $id = $input['plan'] ?? null; $label = $input['label'] ?? null;
  if ( ! self::uuid( $id ) || ! is_string( $label ) || '' === trim( $label ) || mb_strlen( $label ) > 120 || strlen( $label ) > 480 || ! in_array( $input['active'] ?? null, array( '0', '1' ), true ) || ! is_string( $input['product'] ?? null ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $input['product'] ) || ! is_string( $input['days'] ?? null ) || ! preg_match( '/^[1-9][0-9]{0,3}$/D', $input['days'] ) || (int) $input['days'] > 3650 ) { return new \WP_Error( 'vwpm_plans', __( 'Review the plan label, product and duration.', 'paid-membership' ) ); }
  if ( ! isset( $c['plans'][ $id ] ) && count( $c['plans'] ) >= 20 ) { return new \WP_Error( 'vwpm_plans', __( 'The site plan limit has been reached. Pause an existing plan instead of replacing its identity.', 'paid-membership' ) ); }
  $p = array( 'label' => sanitize_text_field( $label ), 'product' => (int) $input['product'], 'days' => (int) $input['days'], 'active' => '1' === $input['active'] );
  if ( '' === $p['label'] ) { return new \WP_Error( 'vwpm_plans', __( 'Enter a readable plan label.', 'paid-membership' ) ); }
  foreach ( $c['plans'] as $other => $plan ) { if ( $other !== $id && $plan['product'] === $p['product'] ) { return new \WP_Error( 'vwpm_plans', __( 'This product already belongs to another site plan.', 'paid-membership' ) ); } }
  if ( $p['active'] && ( ! self::eligible_product( $p['product'] ) || ! current_user_can( 'edit_post', $p['product'] ) ) ) { return new \WP_Error( 'vwpm_plans', __( 'Choose an editable, published, virtual simple product with a positive price and individual sales enabled. Content-purchase products cannot also sell a site plan.', 'paid-membership' ) ); }
  $old_product = $c['plans'][ $id ]['product'] ?? 0;
  if ( ! current_user_can( 'edit_post', $p['product'] ) || ( $old_product && ! current_user_can( 'edit_post', $old_product ) ) ) { return new \WP_Error( 'vwpm_plans', __( 'You cannot edit the assigned membership products.', 'paid-membership' ) ); }
  $product = function_exists( 'wc_get_product' ) ? wc_get_product( $p['product'] ) : null;
  $witness = $product ? array( 'id' => $p['product'], 'name' => $product->get_name(), 'price' => $product->get_price(), 'currency' => get_woocommerce_currency(), 'status' => $product->get_status(), 'type' => $product->get_type(), 'virtual' => $product->is_virtual(), 'individual' => $product->is_sold_individually(), 'tax' => $product->get_tax_status(), 'tax_class' => $product->get_tax_class() ) : array( 'id' => $p['product'], 'name' => get_the_title( $p['product'] ), 'price' => '', 'currency' => '' );
  return array( 'id' => $id, 'plan' => $p, 'product' => $witness, 'revision' => self::revision(), 'fingerprint' => hash( 'sha256', maybe_serialize( array( get_current_blog_id(), get_current_user_id(), self::revision(), $id, $p, $witness ) ) ) );
 }
 public static function save( $input, $fingerprint, $nonce ) {
  if ( ! current_user_can( 'manage_options' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_site_plans' ) ) { return new \WP_Error( 'vwpm_plans', __( 'Reload and review the plan before saving.', 'paid-membership' ) ); }
  $lock = \VWpaidMembership::financial_lock( 'site-plan-config' ); if ( ! $lock ) { return new \WP_Error( 'vwpm_plans', __( 'Another plan update is running. Try again.', 'paid-membership' ) ); }
  try {
   $p = self::proposal( $input ); if ( is_wp_error( $p ) ) { return $p; }
   if ( ! is_string( $fingerprint ) || ! hash_equals( $p['fingerprint'], $fingerprint ) ) { return new \WP_Error( 'vwpm_plans', __( 'The plan or configuration changed. Preview again.', 'paid-membership' ) ); }
   if ( ! Membership_Woo::prepare_key() ) { return new \WP_Error( 'vwpm_plans', __( 'The membership signing key needs administrator review before setup can continue.', 'paid-membership' ) ); }
   $c = self::config(); $old_product = $c['plans'][ $p['id'] ]['product'] ?? 0; $c['plans'][ $p['id'] ] = $p['plan'];
   if ( get_option( self::OPTION, false ) !== $c && ! update_option( self::OPTION, $c, false ) ) { return new \WP_Error( 'vwpm_plans', __( 'The plan could not be saved.', 'paid-membership' ) ); }
   update_post_meta( $p['plan']['product'], self::PRODUCT, $p['id'] );
   if ( $old_product && $old_product !== $p['plan']['product'] && get_post_meta( $old_product, self::PRODUCT, true ) === $p['id'] ) { delete_post_meta( $old_product, self::PRODUCT ); }
   return get_post_meta( $p['plan']['product'], self::PRODUCT, true ) === $p['id'] ? true : new \WP_Error( 'vwpm_plans', __( 'The plan was saved, but its product assignment needs review. New membership checkout remains blocked.', 'paid-membership' ) );
  } finally { \VWpaidMembership::financial_unlock( $lock ); }
 }
 /** Native providers explicitly advertise this paid-gate contract; their visibility/watch rules stay in charge. */
 public static function media_types() {
  $out = array();
  foreach ( array( array( '\\VWvideoShare', 'VWvideoShareOptions', 'video' ), array( '\\VideoWhisper\\PictureGallery\\Image_Access', 'VWpictureGalleryOptions', 'picture' ) ) as $provider ) {
   if ( ! is_callable( array( $provider[0], 'site_membership_adapter_v1' ) ) || 1 !== call_user_func( array( $provider[0], 'site_membership_adapter_v1' ) ) ) { continue; }
   $o = get_option( $provider[1], array() ); $type = is_array( $o ) ? ( $o['custom_post'] ?? $provider[2] ) : null;
   if ( is_string( $type ) && preg_match( '/^[a-z0-9_-]{1,20}$/D', $type ) && post_type_exists( $type ) && ! in_array( $type, array( 'post', 'page', 'download', 'product', 'attachment' ), true ) ) { $out[] = $type; }
  }
  return array_values( array_filter( $out, static function( $type ) use ( $out ) { return 1 === count( array_keys( $out, $type, true ) ); } ) );
 }
 /** Free-owned current-source projection. Native providers still apply their complete visibility/access policy. */
 public static function active_sources_v1() { return array_merge( Membership_Woo::active_sources_v1(), Wallet_Memberships_V1::active_sources_v1() ); }
 public static function active_plans_v1() { return array_values( array_unique( array_column( self::active_sources_v1(), 'plan' ) ) ); }
 public static function types() { return array_merge( array( 'post', 'page', 'download' ), self::media_types() ); }
 /** Read-only paid-gate decision. Callers must first apply their complete native object/watch policies. */
 public static function media_access_v1( $id ) {
  $p = get_post( $id );
  return $p && in_array( $p->post_type, self::media_types(), true ) && true === \VWpaidMembership::can_read_protected_post( $p->ID );
 }
 public static function rule( $id ) {
  $p = get_post( $id ); if ( ! $p ) { return array(); }
  $v = get_post_meta( $id, self::RULE, true );
  $v = Membership_Availability::rule( $id, $v );
  if ( ! is_array( $v ) || count( $v ) > 20 || array_filter( $v, static function( $x ) { return ! self::uuid( $x ); } ) ) { return array( '__invalid__' ); }
  return array_values( array_unique( $v ) );
 }
 /** Null leaves the old native decision unchanged; no global role/capability projection. */
 public static function decision( $id, $has_native_restriction ) {
  $rules = self::rule( $id ); if ( ! $rules ) { return null; }
  $post = get_post( $id ); $u = wp_get_current_user();
  if ( $u->ID && ( (int) $post->post_author === $u->ID || \VWpaidMembership::isModerator( $u->ID, \VWpaidMembership::getOptions(), $u ) || \VWpaidMembership::isCoauthor( $u->ID, $id ) ) ) { return true; }
  if ( in_array( $post->post_type, self::types(), true ) && 'publish' === $post->post_status && ! post_password_required( $post ) && Membership_Woo::actor() && Membership_Availability::allows( $id, $rules ) ) { return true; }
  return $has_native_restriction ? null : false;
 }
 public static function boxes() { foreach ( self::types() as $type ) { add_meta_box( 'vwpm-site-plans', __( 'Site membership access', 'paid-membership' ), array( __CLASS__, 'box' ), $type, 'normal' ); } }
 public static function box( $post ) {
  if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $post->ID ) ) { echo '<p>' . esc_html__( 'Site membership rules are managed by an administrator.', 'paid-membership' ) . '</p>'; return; }
  $c = self::config(); if ( is_wp_error( $c ) ) { echo esc_html( $c->get_error_message() ); return; }
  $selected = self::rule( $post->ID );
  if ( array_diff( $selected, array_keys( $c['plans'] ) ) ) { echo '<p>' . esc_html__( 'An existing membership rule needs configuration review. Saving this post retains its rule.', 'paid-membership' ) . '</p>'; return; }
  wp_nonce_field( 'vwpm_site_rule_' . $post->ID, 'vwpm_site_rule_nonce' );
  echo '<input type="hidden" name="vwpm_site_rule_present" value="1"><input type="hidden" name="vwpm_site_rule_revision" value="' . esc_attr( hash( 'sha256', maybe_serialize( get_post_meta( $post->ID, self::RULE, true ) ) ) ) . '">';
  foreach ( $c['plans'] as $id => $p ) {
   /* translators: %d: configured plan duration in elapsed days; existing purchases retain their own terms. */
   $term = sprintf( _n( 'Configured term: %d day from payment.', 'Configured term: %d days from payment.', $p['days'], 'paid-membership' ), $p['days'] );
   echo '<p><label><input type="checkbox" name="vwpm_site_plans[]" value="' . esc_attr( $id ) . '" ' . checked( in_array( $id, $selected, true ), true, false ) . '> ' . esc_html( $p['label'] ) . '</label><br><small>' . esc_html( $p['active'] ? __( 'New sales enabled', 'paid-membership' ) : __( 'Paused for new sales; issued terms remain valid.', 'paid-membership' ) ) . '<br>' . esc_html( $term ) . '</small></p>';
  }
  Membership_Availability::box( $post );
  echo '<details><summary>' . esc_html__( 'Which access rules change?', 'paid-membership' ) . '</summary><p>' . esc_html__( 'A selected plan is an alternative to existing native paid access. On otherwise free content, selecting a plan restricts its body. No selection keeps native access unchanged. Existing roles and grants are retained.', 'paid-membership' ) . '</p></details><a href="' . esc_url( admin_url( 'admin.php?page=vwpm-site-memberships' ) ) . '">' . esc_html__( 'Configure site plans', 'paid-membership' ) . '</a>';
 }
 public static function save_rule( $id ) {
  if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) { return; }
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The shared service verifies the object nonce and capabilities before mutation.
  $in = wp_unslash( $_POST );
  if ( '1' !== ( $in['vwpm_site_rule_present'] ?? null ) ) { return; }
  Membership_Availability::error( $id, self::save_content_rule_v1( $id, $in ) );
 }
 /** Native editor service. Inputs are already unslashed; no publication or financial mutation. */
 public static function save_content_rule_v1( $id, $in ) {
  if ( ! is_int( $id ) || $id < 1 || ! is_array( $in ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $id ) || ! in_array( get_post_type( $id ), self::types(), true ) || '1' !== ( $in['vwpm_site_rule_present'] ?? null ) || ! is_string( $in['vwpm_site_rule_nonce'] ?? null ) || ! wp_verify_nonce( $in['vwpm_site_rule_nonce'], 'vwpm_site_rule_' . $id ) ) { return new \WP_Error( 'vwpm_rule_permission', __( 'Sign in as the site administrator and reload this item before changing member access.', 'paid-membership' ) ); }
  $v = $in['vwpm_site_plans'] ?? array();
  if ( ! is_array( $v ) || count( $v ) > 20 || array_filter( $v, static function( $x ) { return ! self::uuid( $x ) || ! self::plan( $x ); } ) ) { return new \WP_Error( 'vwpm_rule_plans', __( 'Choose valid site plans before saving member access.', 'paid-membership' ) ); }
  $lock = \VWpaidMembership::financial_lock( 'site-plan-rule-' . $id );
  if ( ! $lock ) { return new \WP_Error( 'vwpm_availability', __( 'Another content access update is running. Reload this item before trying again.', 'paid-membership' ) ); }
  try {
   // Discard values primed before the lock, including the AJAX before/after snapshot.
   wp_cache_delete( $id, 'post_meta' );
   // A repeated identical policy submission is a read-only success, even when the editor holds an older fingerprint.
   if ( self::unchanged_input_v1( $id, $in, $v ) ) { return true; }
   if ( ! is_string( $in['vwpm_site_rule_revision'] ?? null ) || ! hash_equals( hash( 'sha256', maybe_serialize( get_post_meta( $id, self::RULE, true ) ) ), $in['vwpm_site_rule_revision'] ) ) { return new \WP_Error( 'vwpm_rule_stale', __( 'The content access rule changed. Reload and review the saved policy.', 'paid-membership' ) ); }
   $next = Membership_Availability::save( $id, $in, array_values( array_unique( $v ) ) );
   if ( is_wp_error( $next ) ) { return $next; }
   $old = get_post_meta( $id, self::RULE, true );
   if ( $old !== $next && ! update_post_meta( $id, self::RULE, $next, $old ) ) { return new \WP_Error( 'vwpm_availability', __( 'The content access rule could not be saved. Reload and review its retained settings.', 'paid-membership' ) ); }
   return true;
  } finally { \VWpaidMembership::financial_unlock( $lock ); }
 }
 /** Compare normalized proposed access without writing, refreshing proofs or relaxing a changed policy. Caller holds the native object lock. */
 private static function unchanged_input_v1( $id, $in, $plans ) {
  if ( ! is_string( $in['vwpm_site_rule_revision'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $in['vwpm_site_rule_revision'] ) ) { return false; }
  $current = self::rule( $id ); $selected = array_values( array_unique( $plans ) ); sort( $current, SORT_STRING ); sort( $selected, SORT_STRING );
  if ( $current !== $selected ) { return false; }
  if ( ! isset( $in['vwpm_availability_present'] ) ) { return true; }
  if ( '1' !== $in['vwpm_availability_present'] || ! is_string( $in['vwpm_availability_nonce'] ?? null ) || ! wp_verify_nonce( $in['vwpm_availability_nonce'], 'vwpm_availability_' . get_current_blog_id() . '_' . $id ) || ! is_string( $in['vwpm_availability_revision'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $in['vwpm_availability_revision'] ) ) { return false; }
  $record = Membership_Availability::record( $id ); if ( is_wp_error( $record ) ) { return false; }
  $mode = $in['vwpm_availability_mode'] ?? null; $value = Membership_Availability::input_value_v1( $in );
  return in_array( $mode, array( 'off', 'calendar_utc', 'source_days' ), true ) && false !== $value && $mode === ( $record['mode'] ?? 'off' ) && $value === ( $record['value'] ?? 0 ) && ( 'calendar_utc' !== $mode || ( $in['vwpm_availability_timezone'] ?? null ) === wp_timezone_string() );
 }
 public static function has_native_restriction( $id ) {
  $roles = get_post_meta( $id, 'vwpm_roles', true );
  return (bool) get_post_meta( $id, 'micropayments_price', true ) || (bool) get_post_meta( $id, 'vw_subscription_tier', true ) || ( get_post_meta( $id, 'vw_micropay_productid', true ) && get_post_meta( $id, 'vw_micropay_price', true ) ) || ( is_array( $roles ) && ! empty( $roles ) );
 }
 public static function content( $body ) {
  $id = get_the_ID(); if ( ! self::rule( $id ) || self::has_native_restriction( $id ) || \VWpaidMembership::can_read_protected_post( $id ) ) { return $body; }
  return self::restricted_content( $id );
 }
 public static function restricted_content( $id ) { $p = get_post( $id ); return ( $p ? Audio_Download::render_sample( $p ) : '' ) . Membership_Availability::notice( $id ) . Membership_Availability::viewer_notice( $id ) . Membership_UI::offers( array( 'plans' => self::rule( $id ) ) ); }
 public static function key() { return 'vwpm_site_grants_' . get_current_blog_id() . '_v1'; }
 public static function exporters( $v ) { $v['vwpm-site-memberships'] = array( 'exporter_friendly_name' => __( 'Site memberships', 'paid-membership' ), 'callback' => array( __CLASS__, 'export' ) ); return $v; }
 public static function erasers( $v ) { $v['vwpm-site-memberships'] = array( 'eraser_friendly_name' => __( 'Site memberships', 'paid-membership' ), 'callback' => array( __CLASS__, 'erase' ) ); return $v; }
 public static function export( $email, $page = 1 ) {
  $u = get_user_by( 'email', $email ); $raw = $u ? get_user_meta( $u->ID, self::key(), true ) : array(); $raw = is_array( $raw ) ? $raw : array(); $data = array();
  foreach ( array_slice( $raw, ( max( 1, (int) $page ) - 1 ) * 20, 20, true ) as $source => $r ) { if ( ! is_array( $r ) ) { continue; } $fields = array(); foreach ( array( 'label' => __( 'Plan', 'paid-membership' ), 'order' => __( 'Order', 'paid-membership' ), 'starts' => __( 'Starts at UTC timestamp', 'paid-membership' ), 'ends' => __( 'Ends at UTC timestamp', 'paid-membership' ) ) as $key => $label ) { $fields[] = array( 'name' => $label, 'value' => is_scalar( $r[ $key ] ?? null ) ? (string) $r[ $key ] : '' ); } $data[] = array( 'group_id' => 'vwpm-site-memberships', 'group_label' => __( 'Site memberships', 'paid-membership' ), 'item_id' => 'vwpm-site-' . get_current_blog_id() . '-' . sanitize_key( $source ), 'data' => $fields ); }
  return array( 'data' => $data, 'done' => (int) $page * 20 >= count( $raw ) );
 }
 public static function erase( $email, $page = 1 ) { $u = get_user_by( 'email', $email ); $found = $u && get_user_meta( $u->ID, self::key(), true ); return array( 'items_removed' => false, 'items_retained' => (bool) $found, 'messages' => $found ? array( __( 'Membership access records are retained with commerce records. Review WooCommerce retention before removing financial or paid-access history.', 'paid-membership' ) ) : array(), 'done' => true ); }
}
