<?php
/** Reviewed role-specific account pages; never grants content or staff permissions. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Role_Registration {
 public static function navigation( $active = 'setup' ) {
  echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Creator setup steps', 'paid-membership' ) . '">';
  $tabs = array( 'model' => __( '1. Creator model', 'paid-membership' ), 'setup' => __( '2. Registration pages', 'paid-membership' ), 'readiness' => __( '3. Readiness', 'paid-membership' ), 'membership' => __( '4. Membership review', 'paid-membership' ), 'advanced' => __( 'Advanced accounts', 'paid-membership' ) );
  $advanced = $tabs['advanced']; unset( $tabs['advanced'] );
  $tabs['publication'] = __( '5. First publication', 'paid-membership' ); $tabs['advanced'] = $advanced;
  foreach ( $tabs as $key => $label ) { $url = 'publication' === $key ? admin_url( 'admin.php?page=vwpm-publication' ) : ( 'model' === $key ? Creator_Setup::url() : add_query_arg( array( 'page' => 'vwpm-accounts', 'tab' => $key ), admin_url( 'admin.php' ) ) ); echo '<a class="nav-tab' . ( $active === $key ? ' nav-tab-active' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>'; }
  echo '</nav>';
 }
 private static function raw() { return get_option( Frontend_Accounts::OPTION, false ); }
 public static function page_definitions( $policy ) {
  $d = array( 'login' => array( __( 'Sign in', 'paid-membership' ), '[videowhisper_login]' ), 'register' => array( __( 'Choose your account', 'paid-membership' ), '[videowhisper_register]' ), 'register_fan' => array( __( 'Join as a fan', 'paid-membership' ), '[videowhisper_register_fan]' ), 'recover' => array( __( 'Reset your password', 'paid-membership' ), '[videowhisper_recover]' ), 'account' => array( __( 'Your account', 'paid-membership' ), '[videowhisper_account]' ) );
  if ( 'both' === $policy ) { $d['register_creator'] = array( __( 'Become a creator', 'paid-membership' ), '[videowhisper_register_creator]' ); }
  return $d;
 }
 private static function digest( $page ) { return $page instanceof \WP_Post ? hash( 'sha256', maybe_serialize( array_intersect_key( $page->to_array(), array_flip( array( 'ID', 'post_author', 'post_status', 'post_title', 'post_name', 'post_content', 'post_password', 'post_modified_gmt' ) ) ) ) ) : ''; }
 public static function choices( $input ) {
  if ( ! is_array( $input ) || ! is_string( $input['policy'] ?? null ) || ! in_array( $input['policy'], array( 'existing', 'fan', 'both' ), true ) || ! in_array( $input['login'] ?? null, array( '0', '1' ), true ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Choose valid account setup options.', 'paid-membership' ) ); }
  $out = array( 'policy' => $input['policy'], 'login' => $input['login'] );
  foreach ( array( 'fan', 'creator' ) as $kind ) {
   $v = $input[ $kind . '_intro' ] ?? ''; if ( ! is_string( $v ) || strlen( $v ) > 6000 || mb_strlen( $v ) > 1500 ) { return new \WP_Error( 'vwpm_role_setup', __( 'Keep each introduction within 1,500 characters.', 'paid-membership' ) ); }
   $out[ $kind . '_intro' ] = '1' === ( $input[ $kind . '_default' ] ?? '' ) ? '' : sanitize_textarea_field( $v );
  }
  $mode = Creator_Setup::config()['mode'] ?? '';
  if ( ! in_array( $mode, array( 'single', 'multi' ), true ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Choose the single-creator or multi-creator model in step 1 first.', 'paid-membership' ) ); }
  if ( 'single' === $mode && 'both' === $out['policy'] ) { return new \WP_Error( 'vwpm_role_setup', __( 'Single-creator setup offers fan registration. Choose a multi-creator model before setting up creator applications here.', 'paid-membership' ) ); }
  $out['mode'] = $mode; return $out;
 }
 public static function propose( $input ) {
  if ( ! current_user_can( 'manage_options' ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'You cannot configure account pages.', 'paid-membership' ) ); }
  $v = self::choices( $input ); if ( is_wp_error( $v ) ) { return $v; }
  $raw = self::raw(); if ( false !== $raw && ! is_array( $raw ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Review the current account settings before setup.', 'paid-membership' ) ); }
  $c = Frontend_Accounts::config(); $pages = array(); $witness = array();
  if ( 'existing' !== $v['policy'] ) {
   $type = get_post_type_object( 'page' ); if ( ! $type || ! current_user_can( $type->cap->create_posts ) || ! current_user_can( $type->cap->publish_posts ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'You cannot create and publish setup pages.', 'paid-membership' ) ); }
   foreach ( self::page_definitions( $v['policy'] ) as $kind => $d ) {
    $id = $c[ $kind . '_page' ]; $page = $id ? get_post( $id ) : null;
    if ( $id && ! Creator_Storefront::page_url( $id ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'An assigned account page is unavailable. Review its assignment in Advanced accounts.', 'paid-membership' ) ); }
    $action = $id ? 'retain' : 'create';
    if ( ! $id ) {
     // phpcs:ignore WordPress.DB.SlowDBQuery -- At most two task-owned page candidates; no broad content scan.
     $found = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'draft', 'publish', 'private', 'pending' ), 'posts_per_page' => 2, 'meta_key' => '_vwpm_role_setup_page', 'meta_value' => $kind ) );
     if ( count( $found ) > 1 ) { return new \WP_Error( 'vwpm_role_setup', __( 'Several retained account pages match. Review them in Pages before continuing.', 'paid-membership' ) ); }
     if ( $found ) { $page = $found[0]; if ( 'draft' !== $page->post_status || $page->post_content !== $d[1] || $page->post_password || (int) $page->post_author !== get_current_user_id() ) { return new \WP_Error( 'vwpm_role_setup', __( 'A retained account page has changed. Assign it explicitly or review it in Pages.', 'paid-membership' ) ); } $id = $page->ID; $action = 'resume'; }
    }
    $pages[ $kind ] = array( 'id' => $id, 'title' => $d[0], 'content' => $d[1], 'action' => $action ); $witness[ $kind ] = self::digest( $page );
   }
  }
  return array( 'choices' => $v, 'pages' => $pages, 'fingerprint' => hash( 'sha256', maybe_serialize( array( get_current_blog_id(), get_current_user_id(), $raw, Creator_Setup::config(), $v, $witness ) ) ) );
 }
 private static function replace( $before, $after ) {
  if ( false === $before ) { return add_option( Frontend_Accounts::OPTION, $after, '', false ); }
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact prepared compare-and-swap of one owned option; invalidate its native caches below.
  $n = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s", maybe_serialize( $after ), Frontend_Accounts::OPTION, maybe_serialize( $before ) ) );
  wp_cache_delete( Frontend_Accounts::OPTION, 'options' ); wp_cache_delete( 'alloptions', 'options' ); return 1 === $n;
 }
 public static function apply( $input, $fingerprint, $nonce ) {
  if ( ! current_user_can( 'manage_options' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_role_setup_apply' ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Reload and review account setup before saving.', 'paid-membership' ) ); }
  $lock = wp_generate_uuid4();
  if ( ! add_option( 'vwpm_role_setup_lock', array( 'token' => $lock, 'time' => time() ), '', false ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Account setup is already running. Review the retained pages after an interrupted operation before retrying.', 'paid-membership' ) ); }
  try {
   $plan = self::propose( $input ); if ( is_wp_error( $plan ) ) { return $plan; }
   if ( ! is_string( $fingerprint ) || ! hash_equals( $plan['fingerprint'], $fingerprint ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'The setup choices, creator model, settings or pages changed. Review a fresh preview.', 'paid-membership' ) ); }
   $before = self::raw(); $after = is_array( $before ) ? $before : array(); $v = $plan['choices'];
   $updates = array( 'login' => 'existing' === $v['policy'] ? 0 : (int) $v['login'], 'register' => 'existing' === $v['policy'] ? 0 : 1, 'fan_intro' => $v['fan_intro'], 'creator_intro' => $v['creator_intro'] );
   if ( 'existing' !== $v['policy'] ) { $updates['creator_requests'] = 'both' === $v['policy'] ? 1 : 0; }
   $created = array();
   foreach ( $plan['pages'] as $kind => $page ) {
    $id = $page['id'];
    if ( 'create' === $page['action'] ) { $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $page['title'], 'post_content' => $page['content'], 'post_author' => get_current_user_id(), 'meta_input' => array( '_vwpm_role_setup_page' => $kind ) ), true ); if ( is_wp_error( $id ) || ! $id ) { return new \WP_Error( 'vwpm_role_setup', __( 'A page could not be created. Finished draft pages are retained; preview again to resume.', 'paid-membership' ) ); } }
    if ( 'retain' !== $page['action'] ) { $updates[ $kind . '_page' ] = $id; $created[ $id ] = self::digest( get_post( $id ) ); }
   }
   $previous = array(); $expected = array(); foreach ( $updates as $key => $value ) { if ( ! array_key_exists( $key, $after ) || $after[ $key ] !== $value ) { $previous[ $key ] = array( 'exists' => array_key_exists( $key, $after ), 'value' => $after[ $key ] ?? null ); $expected[ $key ] = $value; $after[ $key ] = $value; } }
   if ( ! $expected && ! $created ) { return true; }
   $after['setup_undo'] = array( 'schema' => 1, 'previous' => $previous, 'expected' => $expected );
   if ( ! self::replace( $before, $after ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Account settings changed while saving. Draft pages were retained; review a new preview.', 'paid-membership' ) ); }
   foreach ( $created as $id => $digest ) { if ( hash_equals( $digest, self::digest( get_post( $id ) ) ) ) { $r = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true ); if ( is_wp_error( $r ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Settings were saved, but a page still needs publication. Review its assignment in Advanced accounts.', 'paid-membership' ) ); } } }
   return true;
  } finally { $held = get_option( 'vwpm_role_setup_lock' ); if ( is_array( $held ) && ( $held['token'] ?? '' ) === $lock ) { delete_option( 'vwpm_role_setup_lock' ); } }
 }
 public static function undo( $nonce ) {
  if ( ! current_user_can( 'manage_options' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_role_setup_undo' ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'You cannot undo this setup.', 'paid-membership' ) ); }
  $before = self::raw(); $r = is_array( $before ) ? ( $before['setup_undo'] ?? null ) : null;
  $allowed = array_merge( array( 'login', 'register', 'creator_requests', 'fan_intro', 'creator_intro' ), array_map( static function( $k ) { return $k . '_page'; }, array_keys( self::page_definitions( 'both' ) ) ) );
  if ( ! is_array( $r ) || 1 !== ( $r['schema'] ?? null ) || ! is_array( $r['previous'] ?? null ) || ! is_array( $r['expected'] ?? null ) || count( $r['expected'] ) > 11 || array_keys( $r['previous'] ) !== array_keys( $r['expected'] ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'No matching account setup can be undone.', 'paid-membership' ) ); }
  $after = $before;
  foreach ( $r['expected'] as $key => $value ) {
   $prior = $r['previous'][ $key ]; if ( ! in_array( $key, $allowed, true ) || ! is_array( $prior ) || ! is_bool( $prior['exists'] ?? null ) || ! array_key_exists( 'value', $prior ) || ! array_key_exists( $key, $before ) || $before[ $key ] !== $value || ( ! is_scalar( $value ) ) || ( $prior['exists'] && ! is_scalar( $prior['value'] ) ) ) { return new \WP_Error( 'vwpm_role_setup', __( 'Account setup was edited later. Review the current settings instead of overwriting them.', 'paid-membership' ) ); }
   if ( $prior['exists'] ) { $after[ $key ] = $prior['value']; } else { unset( $after[ $key ] ); }
  }
  unset( $after['setup_undo'] ); return self::replace( $before, $after ) ? true : new \WP_Error( 'vwpm_role_setup', __( 'Settings changed during undo. Reload before retrying.', 'paid-membership' ) );
 }
 public static function screen( $tab = 'setup', $result = null, $input = null ) {
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  if ( 'readiness' === $tab ) { Setup_Readiness::screen(); return; }
  if ( 'membership' === $tab ) { Membership_Review::screen(); return; }
  // Native admin.php owns the screen and asset lifecycle for preview/apply POSTs.
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact HTTP method comparison; independent native capability and nonces guard all mutations.
  if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
   check_admin_referer( 'vwpm_role_setup_preview' );
   // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The native preview nonce was checked; apply/undo also check their own action nonce.
   $input = wp_unslash( $_POST ); $op = $input['operation'] ?? '';
   if ( ! in_array( $op, array( 'preview', 'apply', 'undo' ), true ) ) { $result = new \WP_Error( 'vwpm_role_setup', __( 'Choose a valid setup action.', 'paid-membership' ) ); }
   else { $result = 'apply' === $op ? self::apply( $input, $input['fingerprint'] ?? null, $input['action_nonce'] ?? null ) : ( 'undo' === $op ? self::undo( $input['action_nonce'] ?? null ) : self::propose( $input ) ); }
  }
  echo '<div class="wrap">'; self::navigation( 'setup' ); echo '<h1>' . esc_html__( 'Registration pages', 'paid-membership' ) . '</h1>';
  $c = Frontend_Accounts::config(); $mode = Creator_Setup::config()['mode'] ?? ''; $v = is_array( $input ) ? self::choices( $input ) : null;
  if ( ! is_array( $v ) ) { $v = array( 'policy' => empty( $c['register'] ) ? 'existing' : ( empty( $c['creator_requests'] ) || 'single' === $mode ? 'fan' : 'both' ), 'login' => (string) $c['login'], 'fan_intro' => $c['fan_intro'], 'creator_intro' => $c['creator_intro'] ); }
  echo '<p>' . esc_html__( 'Choose the creator model in step 1, then decide which account pages to set up. Staff accounts stay in the WordPress backend.', 'paid-membership' ) . '</p><p><strong>' . esc_html( 'single' === $mode ? __( 'Single creator: fans can register; the creator is managed by an administrator.', 'paid-membership' ) : ( 'multi' === $mode ? __( 'Multiple creators: offer separate fan signup and creator application pages.', 'paid-membership' ) : __( 'Select your creator model in step 1 before applying account setup.', 'paid-membership' ) ) ) . '</strong></p>';
  if ( is_wp_error( $result ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>'; } elseif ( true === $result ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Account setup saved. Existing users, staff, content permissions, payments and originals are unchanged.', 'paid-membership' ) . '</p></div>'; }
  if ( is_array( $result ) && isset( $result['fingerprint'] ) ) { self::preview( $result ); }
  echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=vwpm-accounts' ) ) . '"><input type="hidden" name="action" value="vwpm_role_setup">'; wp_nonce_field( 'vwpm_role_setup_preview' );
  echo '<h2>' . esc_html__( 'Choose your account system', 'paid-membership' ) . '</h2><p><label>' . esc_html__( 'Registration pages', 'paid-membership' ) . ' <select name="policy">';
  foreach ( array( 'existing' => __( 'Use an existing account system; no new pages', 'paid-membership' ), 'fan' => __( 'Dedicated fan registration', 'paid-membership' ), 'both' => __( 'Separate fan and creator registration', 'paid-membership' ) ) as $key => $label ) { if ( 'both' === $key && 'single' === $mode ) { continue; } echo '<option value="' . esc_attr( $key ) . '" ' . selected( $v['policy'], $key, false ) . '>' . esc_html( $label ) . '</option>'; }
  echo '</select></label></p><input type="hidden" name="login" value="0"><p><label><input type="checkbox" name="login" value="1" ' . checked( '1' === $v['login'], true, false ) . '> ' . esc_html__( 'Use MicroPayments sign-in and password-recovery pages', 'paid-membership' ) . '</label></p><p>' . esc_html__( 'Choosing an existing account system disables MicroPayments signup and login. Dedicated signup still respects WordPress registration and native network signup; this wizard never opens public registration automatically.', 'paid-membership' ) . '</p>';
  echo '<h2>' . esc_html__( 'Explain each account', 'paid-membership' ) . '</h2>';
  foreach ( array( 'fan' => __( 'Fan introduction', 'paid-membership' ), 'creator' => __( 'Creator introduction', 'paid-membership' ) ) as $kind => $label ) { $default = Frontend_Accounts::default_introduction( $kind ); echo '<p><label for="vwpm-' . esc_attr( $kind ) . '-intro">' . esc_html( $label ) . '</label><br><textarea id="vwpm-' . esc_attr( $kind ) . '-intro" class="large-text" rows="4" name="' . esc_attr( $kind . '_intro' ) . '" maxlength="1500">' . esc_textarea( $v[ $kind . '_intro' ] ?: $default ) . '</textarea><label><input type="checkbox" name="' . esc_attr( $kind . '_default' ) . '" value="1" ' . checked( '' === $v[ $kind . '_intro' ], true, false ) . '> ' . esc_html__( 'Use the default introduction (reset when applied)', 'paid-membership' ) . '</label></p>'; }
  echo '<button class="button button-primary" name="operation" value="preview">' . esc_html__( 'Preview account setup', 'paid-membership' ) . '</button></form><h2>' . esc_html__( 'After setup', 'paid-membership' ) . '</h2><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwpm-accounts&tab=readiness' ) ) . '">' . esc_html__( 'Check account and creator readiness', 'paid-membership' ) . '</a> <a href="' . esc_url( admin_url( 'users.php' ) ) . '">' . esc_html__( 'Manage administrator and moderator accounts', 'paid-membership' ) . '</a></p><p>' . esc_html__( 'Only fan and creator signup pages are provided. Creator role approval, public-profile eligibility and content publishing approval remain separate settings. Uncheck the default-introduction box to use your own plain text. Existing assigned pages and their content are retained; edit them in Pages when needed.', 'paid-membership' ) . '</p>';
  if ( is_array( self::raw()['setup_undo'] ?? null ) ) { echo '<details><summary>' . esc_html__( 'Undo the latest account setup', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Restore only unchanged settings from the last setup. Created pages, users and content are retained.', 'paid-membership' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin.php?page=vwpm-accounts' ) ) . '"><input type="hidden" name="action" value="vwpm_role_setup"><input type="hidden" name="operation" value="undo">'; wp_nonce_field( 'vwpm_role_setup_preview' ); echo '<input type="hidden" name="action_nonce" value="' . esc_attr( wp_create_nonce( 'vwpm_role_setup_undo' ) ) . '"><button class="button">' . esc_html__( 'Restore previous account settings', 'paid-membership' ) . '</button></form></details>'; }
  echo '</div>';
 }
 private static function preview( $plan ) {
  echo '<section class="card" style="max-width:900px"><h2>' . esc_html__( 'Review before applying', 'paid-membership' ) . '</h2><p>' . esc_html__( 'This applies only the account toggles, introductions and missing page assignments shown below. It does not change WordPress registration, roles, content approval, wallet settings or prices.', 'paid-membership' ) . '</p><p><strong>' . esc_html__( 'Account system:', 'paid-membership' ) . '</strong> ' . esc_html( 'existing' === $plan['choices']['policy'] ? __( 'Existing system; MicroPayments signup/login disabled', 'paid-membership' ) : ( 'both' === $plan['choices']['policy'] ? __( 'Separate fan and creator signup', 'paid-membership' ) : __( 'Fan signup only', 'paid-membership' ) ) ) . '</p><p>' . esc_html( '1' === $plan['choices']['login'] && 'existing' !== $plan['choices']['policy'] ? __( 'MicroPayments sign-in and recovery: enabled', 'paid-membership' ) : __( 'MicroPayments sign-in and recovery: disabled', 'paid-membership' ) ) . '</p><ul>';
  foreach ( $plan['pages'] as $page ) { $actions = array( 'retain' => __( 'Retain assigned page', 'paid-membership' ), 'create' => __( 'Create and publish missing page', 'paid-membership' ), 'resume' => __( 'Resume retained draft', 'paid-membership' ) ); echo '<li>' . esc_html( $page['title'] ) . ': ' . esc_html( $actions[ $page['action'] ] ) . '</li>'; }
  echo '</ul>'; foreach ( array( 'fan', 'creator' ) as $kind ) { echo '<p><strong>' . esc_html( 'fan' === $kind ? __( 'Fan introduction', 'paid-membership' ) : __( 'Creator introduction', 'paid-membership' ) ) . '</strong><br>' . nl2br( esc_html( $plan['choices'][ $kind . '_intro' ] ?: Frontend_Accounts::default_introduction( $kind ) ) ) . '</p>'; }
  echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=vwpm-accounts' ) ) . '"><input type="hidden" name="action" value="vwpm_role_setup"><input type="hidden" name="operation" value="apply">'; wp_nonce_field( 'vwpm_role_setup_preview' ); echo '<input type="hidden" name="action_nonce" value="' . esc_attr( wp_create_nonce( 'vwpm_role_setup_apply' ) ) . '"><input type="hidden" name="fingerprint" value="' . esc_attr( $plan['fingerprint'] ) . '">'; foreach ( $plan['choices'] as $key => $value ) { echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">'; } foreach ( array( 'fan', 'creator' ) as $kind ) { if ( '' === $plan['choices'][ $kind . '_intro' ] ) { echo '<input type="hidden" name="' . esc_attr( $kind . '_default' ) . '" value="1">'; } } echo '<button class="button button-primary">' . esc_html__( 'Apply this account setup', 'paid-membership' ) . '</button></form></section>';
 }
}
