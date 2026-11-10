<?php
/** Optional frontend accounts over native WordPress authentication and recovery. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Frontend_Accounts {
 const OPTION = 'vwpm_frontend_accounts_v1';
 private static $guest = '';
 public static function boot() {
  foreach ( array( 'login', 'register', 'register_fan', 'register_creator', 'recover', 'account' ) as $view ) { add_shortcode( 'videowhisper_' . $view, static function() use ( $view ) { return self::form( $view ); } ); }
  add_action( 'template_redirect', array( __CLASS__, 'prepare' ), 0 );
  add_filter( 'nonce_user_logged_out', array( __CLASS__, 'nonce_actor' ), 10, 2 );
  add_action( 'admin_post_nopriv_vwpm_account', array( __CLASS__, 'handle' ) );
  add_action( 'admin_post_vwpm_account', array( __CLASS__, 'handle' ) );
  add_filter( 'login_url', array( __CLASS__, 'login_url' ), 10, 3 );
  add_filter( 'register_url', array( __CLASS__, 'register_url' ) );
  add_filter( 'lostpassword_url', array( __CLASS__, 'recovery_url' ), 10, 2 );
  add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
  add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 260 );
  add_action( 'admin_post_vwpm_account_settings', array( __CLASS__, 'save_settings' ) );
  add_action( 'show_user_profile', array( __CLASS__, 'application_review' ) );
  add_action( 'edit_user_profile', array( __CLASS__, 'application_review' ) );
  add_action( 'profile_update', array( __CLASS__, 'review_save' ) );
  add_action( 'user_profile_update_errors', array( __CLASS__, 'review_errors' ), 10, 3 );
 }
 public static function config() {
  $saved = get_option( self::OPTION, array() );
  $defaults = array( 'login' => 0, 'register' => 0, 'captcha' => 0, 'site_key' => '', 'secret' => '', 'score' => '0.5', 'fan_role' => 'subscriber', 'creator_role' => 'contributor', 'creator_review' => 1, 'creator_requests' => 1, 'profile_roles' => array(), 'following' => 0, 'login_page' => 0, 'register_page' => 0, 'register_fan_page' => 0, 'register_creator_page' => 0, 'fan_intro' => '', 'creator_intro' => '', 'recover_page' => 0, 'account_page' => 0, 'feed_page' => 0, 'fan_page' => 0, 'creator_page' => 0, 'moderator_page' => 0, 'administrator_page' => 0 );
  $c = array_merge( $defaults, is_array( $saved ) ? array_intersect_key( $saved, $defaults ) : array() );
  foreach ( array( 'login', 'register', 'captcha', 'creator_review', 'creator_requests', 'following' ) as $key ) { $c[ $key ] = in_array( $c[ $key ], array( 1, '1' ), true ) ? 1 : 0; }
  foreach ( array_keys( $c ) as $key ) { if ( str_ends_with( $key, '_page' ) ) { $c[ $key ] = ( is_string( $c[ $key ] ) || is_int( $c[ $key ] ) ) && preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', (string) $c[ $key ] ) ? (int) $c[ $key ] : 0; } }
  foreach ( array( 'site_key', 'secret' ) as $key ) { $c[ $key ] = is_string( $c[ $key ] ) && strlen( $c[ $key ] ) <= 256 && preg_match( '/^[A-Za-z0-9_-]*$/D', $c[ $key ] ) ? $c[ $key ] : ''; }
  foreach ( array( 'fan_role', 'creator_role' ) as $key ) { $c[ $key ] = is_string( $c[ $key ] ) && strlen( $c[ $key ] ) <= 100 && get_role( $c[ $key ] ) ? $c[ $key ] : ''; }
  if ( ! is_string( $c['score'] ) || ! preg_match( '/^(?:0(?:\.[0-9]{1,3})?|1(?:\.0{1,3})?)$/D', $c['score'] ) ) { $c['score'] = '0.5'; }
  if ( ! is_array( $c['profile_roles'] ) || count( $c['profile_roles'] ) > 100 || array_filter( $c['profile_roles'], static function( $r ) { return ! is_string( $r ) || '' === $r || strlen( $r ) > 100; } ) ) { $c['profile_roles'] = array( '__invalid__' ); }
  foreach ( array( 'fan_intro', 'creator_intro' ) as $key ) { $c[ $key ] = is_string( $c[ $key ] ) && strlen( $c[ $key ] ) <= 6000 ? sanitize_textarea_field( $c[ $key ] ) : ''; }
  return $c;
 }
 private static function revision() { return hash( 'sha256', maybe_serialize( get_option( self::OPTION, array() ) ) ); }
 public static function application_key() { return 'vwpm_creator_application_' . get_current_blog_id(); }
 public static function application( $id ) { $v = get_user_meta( $id, self::application_key(), true ); return is_array( $v ) ? $v : array(); }
 public static function safe_role( $role ) {
  if ( ! is_string( $role ) || ! $role || ! ( $r = get_role( $role ) ) ) { return false; }
  foreach ( $r->capabilities as $cap => $allowed ) {
   if ( $allowed && ! in_array( $cap, array( 'read', 'edit_posts', 'delete_posts', 'upload_files', 'level_0', 'level_1' ), true ) ) { return false; }
  }
  return ! empty( $r->capabilities['read'] );
 }
 public static function page( $kind ) { $c = self::config(); return Creator_Storefront::page_url( $c[ $kind . '_page' ] ?? 0 ); }
 public static function login_url( $url, $redirect = '', $force = false ) {
  if ( $force || empty( self::config()['login'] ) || ! self::page( 'login' ) ) { return $url; }
  $return = self::local_url( $redirect ); return $return ? add_query_arg( 'return_to', $return, self::page( 'login' ) ) : self::page( 'login' );
 }
 public static function register_url( $url ) { return ! empty( self::config()['register'] ) && self::page( 'register' ) ? self::page( 'register' ) : $url; }
 public static function recovery_url( $url, $redirect = '' ) { return ! empty( self::config()['login'] ) && self::page( 'recover' ) ? self::page( 'recover' ) : $url; }
 public static function local_url( $value ) {
  if ( ! is_string( $value ) || strlen( $value ) > 2048 || '' === $value || preg_match( '/[\x00-\x20\\\\]/', $value ) ) { return ''; }
  $url = wp_validate_redirect( $value, '' ); $p = wp_parse_url( $url ); $h = wp_parse_url( home_url( '/' ) );
  if ( ! is_array( $p ) || isset( $p['user'] ) || isset( $p['pass'] ) || ( $p['scheme'] ?? '' ) !== ( $h['scheme'] ?? '' ) || strtolower( $p['host'] ?? '' ) !== strtolower( $h['host'] ?? '' ) || ( $p['port'] ?? null ) !== ( $h['port'] ?? null ) || ! str_starts_with( $p['path'] ?? '/', $h['path'] ?? '/' ) || str_contains( $p['path'] ?? '', 'wp-login.php' ) || str_contains( $p['path'] ?? '', 'admin-post.php' ) ) { return ''; }
  $path = rawurldecode( $p['path'] ?? '/' );
  if ( preg_match( '~(?:^|/)\.\.(?:/|$)|[\x00-\x1f\\\\]|%(?:2e|2f|5c)~i', $path ) ) { return ''; }
  if ( str_contains( $p['path'] ?? '', '/wp-admin' ) && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'manage_options' ) ) { return ''; }
  $query = array(); parse_str( $p['query'] ?? '', $query ); $keep = array();
  foreach ( array( 'page_id', 'p', 'post_type', 'author', 'creator', 'category_name', 'tag', 'lang', 'vwpm_creator', 'vwpm_creators_page', 'vwpm_library', 'vwpm_series', 'page' ) as $key ) {
   if ( isset( $query[ $key ] ) && is_string( $query[ $key ] ) && strlen( $query[ $key ] ) <= 200 ) { $keep[ $key ] = sanitize_text_field( $query[ $key ] ); }
  }
  // Retain content navigation only, never nonce/token or mutation parameters after login.
  $base = preg_replace( '/[?#].*$/', '', $url ); return add_query_arg( $keep, $base );
 }
 public static function dashboard( $user = null ) {
  $user = $user instanceof \WP_User ? $user : wp_get_current_user(); $c = self::config(); $o = \VWpaidMembership::getOptions();
  $kind = user_can( $user, 'manage_options' ) ? 'administrator' : ( ( user_can( $user, 'edit_others_posts' ) || \VWpaidMembership::isModerator( $user->ID, $o, $user ) ) ? 'moderator' : ( $user->ID && ( ! is_multisite() || is_user_member_of_blog( $user->ID ) ) && \VWpaidMembership::rolesUser( $o['rolesSeller'] ?? '', $user ) ? 'creator' : 'fan' ) );
  if ( self::page( $kind ) ) { return self::page( $kind ); }
  if ( 'administrator' === $kind ) { return admin_url( 'admin.php?page=vwpm-accounts' ); }
  if ( 'moderator' === $kind ) {
   foreach ( Content_Catalog::public_types() as $type ) { $post_type = get_post_type_object( $type ); if ( $post_type && user_can( $user, $post_type->cap->edit_posts ) && user_can( $user, $post_type->cap->edit_others_posts ) ) { return add_query_arg( array( 'post_type' => $type, 'post_status' => 'pending' ), admin_url( 'edit.php' ) ); } }
   return Creator_Storefront::page_url( $o['p_videowhisper_content'] ?? 0 ) ?: home_url( '/' );
  }
  $page = Creator_Storefront::page_url( $o[ 'creator' === $kind ? 'p_videowhisper_content_seller' : 'p_videowhisper_content' ] ?? 0 );
  return $page ?: ( Creator_Storefront::url() ?: home_url( '/' ) );
 }
 private static function guest_scope() { return get_current_blog_id() . ':' . ( defined( 'COOKIEHASH' ) ? COOKIEHASH : md5( (string) get_option( 'siteurl' ) ) ); }
 private static function cookie_name() { return 'vwpm_guest_' . str_replace( ':', '_', self::guest_scope() ); }
 private static function guest_token() {
  $v = self::$guest;
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact signed-cookie bytes are bounded and authenticated below; text sanitization would alter the proof.
  if ( ! $v ) { $v = isset( $_COOKIE[ self::cookie_name() ] ) && is_string( $_COOKIE[ self::cookie_name() ] ) ? wp_unslash( $_COOKIE[ self::cookie_name() ] ) : ''; }
  if ( ! is_string( $v ) || ! preg_match( '/^([a-f0-9]{64})\.([0-9]{10})\.([a-f0-9]{64})$/D', $v, $m ) || (int) $m[2] < time() - 7200 || (int) $m[2] > time() + 30 ) { return ''; }
  return hash_equals( hash_hmac( 'sha256', self::guest_scope() . ':' . $m[1] . '.' . $m[2], wp_salt( 'nonce' ) ), $m[3] ) ? $m[1] : '';
 }
 public static function nonce_actor( $uid, $action ) {
  if ( is_string( $action ) && str_starts_with( $action, 'vwpm_account_' ) && self::guest_token() ) { return hexdec( substr( hash( 'sha256', self::guest_token() ), 0, 12 ) ); }
  return $uid;
 }
 public static function prepare() {
  $post = get_queried_object(); if ( ! $post instanceof \WP_Post ) { return; }
  $found = false; foreach ( array( 'login', 'register', 'register_fan', 'register_creator', 'recover', 'account' ) as $view ) { if ( has_shortcode( $post->post_content, 'videowhisper_' . $view ) ) { $found = true; } }
  if ( ! $found ) { return; }
  Content_Workspace::private_headers();
  $c = self::config(); if ( empty( $c['login'] ) && empty( $c['register'] ) ) { return; }
  if ( is_user_logged_in() || self::guest_token() || headers_sent() ) { return; }
  $body = bin2hex( random_bytes( 32 ) ) . '.' . time();
  self::$guest = $body . '.' . hash_hmac( 'sha256', self::guest_scope() . ':' . $body, wp_salt( 'nonce' ) );
  setcookie( self::cookie_name(), self::$guest, array( 'expires' => time() + 7200, 'path' => wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
 }
 private static function error( $message ) { return new \WP_Error( 'vwpm_account', $message ); }
 private static function field( $input, $key, $max = 200 ) { return isset( $input[ $key ] ) && is_string( $input[ $key ] ) && strlen( $input[ $key ] ) <= $max ? $input[ $key ] : ''; }
 private static function throttle( $action, $identity = '' ) {
  $address = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
  $key = 'vwpm_account_rate_' . hash_hmac( 'sha256', get_current_blog_id() . ':' . $action . ':' . ( $identity ?: $address ), wp_salt( 'auth' ) );
  $count = (int) get_transient( $key ); if ( $count >= ( $identity ? 5 : 100 ) ) { return false; }
  set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS ); return true;
 }
 public static function captcha( $action, $input ) {
  $c = self::config(); if ( empty( $c['captcha'] ) ) { return true; }
  if ( '1' !== ( $input['google_consent'] ?? '' ) || ! self::field( $input, 'captcha_token', 4096 ) || ! $c['site_key'] || ! $c['secret'] ) { return false; }
  $r = wp_safe_remote_post( 'https://www.google.com/recaptcha/api/siteverify', array( 'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 16384, 'body' => array( 'secret' => $c['secret'], 'response' => $input['captcha_token'] ) ) );
  if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) { return false; }
  $data = json_decode( wp_remote_retrieve_body( $r ), true ); $date = is_array( $data ) && is_string( $data['challenge_ts'] ?? null ) ? strtotime( $data['challenge_ts'] ) : false;
  return is_array( $data ) && true === ( $data['success'] ?? null ) && is_numeric( $data['score'] ?? null ) && (float) $data['score'] <= 1 && (float) $data['score'] >= (float) $c['score'] && 'vwpm_' . $action === ( $data['action'] ?? null ) && strtolower( wp_parse_url( home_url(), PHP_URL_HOST ) ) === strtolower( is_string( $data['hostname'] ?? null ) ? $data['hostname'] : '' ) && $date && $date >= time() - 120 && $date <= time() + 30;
 }
 /** Validate the current configuration again at the write, not just at form render. */
 public static function process( $input ) {
  if ( ! is_array( $input ) ) { return self::error( __( 'Reload the account page and try again.', 'paid-membership' ) ); }
  $c = self::config(); $action = self::field( $input, 'account_action', 20 );
  if ( ! in_array( $action, array( 'login', 'register', 'register_fan', 'register_creator', 'recover', 'apply' ), true ) || ! self::field( $input, '_wpnonce' ) || ( ! is_user_logged_in() && ! self::guest_token() ) || ! wp_verify_nonce( $input['_wpnonce'], 'vwpm_account_' . $action ) ) { return self::error( __( 'Reload the account page and try again.', 'paid-membership' ) ); }
  if ( empty( $c[ in_array( $action, array( 'register', 'register_fan', 'register_creator', 'apply' ), true ) ? 'register' : 'login' ] ) ) { return self::error( __( 'This account feature is disabled. Use the site’s existing account system.', 'paid-membership' ) ); }
  if ( ! self::throttle( $action ) ) { return self::error( __( 'Too many requests. Please wait before trying again.', 'paid-membership' ) ); }
  if ( 'apply' === $action ) {
   if ( empty( $c['creator_requests'] ) ) { return self::error( __( 'This site is not accepting new creator applications.', 'paid-membership' ) ); }
   $id = get_current_user_id();
   if ( ! $id || ( is_multisite() && ! is_user_member_of_blog( $id ) ) || Content_Workspace::allowed( 'creator', \VWpaidMembership::getOptions() ) || self::application( $id ) ) { return self::error( __( 'Creator access is already available or under review. Contact the site administrator for changes.', 'paid-membership' ) ); }
   update_user_meta( $id, self::application_key(), array( 'status' => 'pending', 'requested' => time() ) ); return array( 'status' => 'application', 'redirect' => self::page( 'account' ) ?: self::dashboard() );
  }
  if ( is_user_logged_in() || ! self::captcha( $action, $input ) ) { return self::error( __( 'Account verification could not be completed. Reload the page or contact the site administrator.', 'paid-membership' ) ); }
  if ( 'login' === $action ) {
   $login = self::field( $input, 'user_login' ); $password = self::field( $input, 'user_password', 4096 );
   if ( ! $login || ! $password ) { return self::error( __( 'Enter your username or email and password.', 'paid-membership' ) ); }
   $user = wp_signon( array( 'user_login' => $login, 'user_password' => $password, 'remember' => '1' === ( $input['remember'] ?? '' ) ), is_ssl() );
   if ( is_wp_error( $user ) ) { return self::error( __( 'Sign-in failed. Check your details or request a password reset.', 'paid-membership' ) ); }
   wp_set_current_user( $user->ID );
   return array( 'status' => 'login', 'redirect' => self::local_url( self::field( $input, 'return_to', 2048 ) ) ?: self::dashboard( $user ) );
  }
  if ( 'recover' === $action ) {
   $login = self::field( $input, 'user_login' );
   if ( $login && self::throttle( 'mail', strtolower( $login ) ) ) { retrieve_password( $login ); }
   return array( 'status' => 'recovery', 'redirect' => self::page( 'recover' ) ?: home_url( '/' ) );
  }
  if ( is_multisite() || ! get_option( 'users_can_register' ) ) { return self::error( __( 'Registration uses the site’s existing registration system or is currently closed.', 'paid-membership' ) ); }
  $kind = 'register_fan' === $action ? 'fan' : ( 'register_creator' === $action ? 'creator' : self::field( $input, 'account_kind', 10 ) ); $email = self::field( $input, 'user_email', 254 ); $login = self::field( $input, 'user_login', 60 );
  if ( ! in_array( $kind, array( 'fan', 'creator' ), true ) || ( 'creator' === $kind && empty( $c['creator_requests'] ) ) || ! is_email( $email ) || ! validate_username( $login ) || ! $login || ! self::safe_role( $c['fan_role'] ) || ! self::safe_role( $c['creator_role'] ) ) { return self::error( __( 'Review the account type, username and email, or contact the administrator about registration settings.', 'paid-membership' ) ); }
  if ( ! self::throttle( 'mail', strtolower( $email ) ) ) { return self::error( __( 'Please wait before requesting another account email.', 'paid-membership' ) ); }
  $role = 'creator' === $kind && empty( $c['creator_review'] ) ? $c['creator_role'] : $c['fan_role'];
  $errors = new \WP_Error();
  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Native WordPress registration contract.
  do_action( 'register_post', $login, $email, $errors );
  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Native WordPress validation contract.
  $errors = apply_filters( 'registration_errors', $errors, $login, $email );
  if ( ! $errors instanceof \WP_Error || $errors->has_errors() ) { return self::error( __( 'The account could not be created. Check your details, sign in to an existing account or contact the site administrator.', 'paid-membership' ) ); }
  // Explicit role per insertion; never temporarily change the site's default-role policy.
  $id = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => wp_generate_password( 32, true, true ), 'role' => $role ) );
  if ( is_wp_error( $id ) ) { return self::error( __( 'The account could not be created. Check your details, sign in to an existing account or contact the site administrator.', 'paid-membership' ) ); }
  if ( 'creator' === $kind ) { update_user_meta( $id, self::application_key(), array( 'status' => empty( $c['creator_review'] ) ? 'approved' : 'pending', 'requested' => time() ) ); }
  // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Native WordPress notification lifecycle.
  do_action( 'register_new_user', $id );
  return array( 'status' => 'registered', 'redirect' => self::page( 'login' ) ?: wp_login_url() );
 }
 public static function handle() {
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact protocol-method comparison; neither normalization nor authorization is inferred from this value.
  if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( esc_html__( 'Use the account form to continue.', 'paid-membership' ), '', array( 'response' => 405 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- process() verifies the action and guest/session nonce before side effects.
  $result = self::process( wp_unslash( $_POST ) );
  if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) ); }
  wp_safe_redirect( add_query_arg( 'vwpm_account_notice', $result['status'], $result['redirect'] ) ); exit;
 }
 public static function assets() { Content_Catalog::navigation_assets(); wp_enqueue_style( 'vwpm-accounts', plugins_url( 'interface/frontend-accounts.css', dirname( __DIR__ ) . '/paid-membership.php' ), array( 'semantic' ), '4.15.0' ); }
 public static function form( $view ) {
  $registration_kind = in_array( $view, array( 'register_fan', 'register_creator' ), true ) ? substr( $view, 9 ) : '';
  $form_action = $view; if ( $registration_kind ) { $view = 'register'; }
  Content_Workspace::private_headers(); Content_Catalog::navigation_assets(); $c = self::config();
  self::assets();
  $mode = function_exists( 'fanspaysite_get_current_theme_mode' ) ? fanspaysite_get_current_theme_mode() : ( \VWpaidMembership::getOptions()['themeMode'] ?? '' );
  $mode = in_array( $mode, array( 'light', 'dark', 'auto' ), true ) ? $mode : '';
  $html = '<section class="vwpm-account ui segment" data-theme-mode="' . esc_attr( $mode ) . '" data-theme-managed="' . ( function_exists( 'fanspaysite_get_current_theme_mode' ) ? '1' : '0' ) . '">';
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Informational allowlisted notice only; never grants access.
  $notice = isset( $_GET['vwpm_account_notice'] ) && is_string( $_GET['vwpm_account_notice'] ) ? sanitize_key( wp_unslash( $_GET['vwpm_account_notice'] ) ) : '';
  $messages = array( 'registered' => __( 'Check your email to set your password, then sign in. Creator requests may still require review.', 'paid-membership' ), 'recovery' => __( 'If an account matches, a password reset email has been requested. Check your inbox and spam folder.', 'paid-membership' ), 'application' => __( 'Your creator request is waiting for site review. Content publishing rules remain separate.', 'paid-membership' ) );
  if ( isset( $messages[ $notice ] ) ) { $html .= '<p class="ui info message" role="status">' . esc_html( $messages[ $notice ] ) . '</p>'; }
  if ( is_user_logged_in() ) {
   $a = self::application( get_current_user_id() );
  $html .= '<h2><i class="user circle icon" aria-hidden="true"></i>' . esc_html__( 'Your account', 'paid-membership' ) . '</h2><p><a class="ui primary button" href="' . esc_url( self::dashboard() ) . '"><i class="arrow right icon" aria-hidden="true"></i>' . esc_html__( 'Open my dashboard', 'paid-membership' ) . '</a> <a class="ui button" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Sign out', 'paid-membership' ) . '</a></p>';
   if ( $a ) { $html .= '<p>' . esc_html( 'pending' === ( $a['status'] ?? '' ) ? __( 'Your creator application is pending review.', 'paid-membership' ) : ( 'approved' === ( $a['status'] ?? '' ) ? __( 'Your creator application was approved. Current content and publishing permissions still apply.', 'paid-membership' ) : __( 'Contact the site administrator about your creator application.', 'paid-membership' ) ) ) . '</p>'; }
   elseif ( ! empty( $c['register'] ) && ! empty( $c['creator_requests'] ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ) && ! Content_Workspace::allowed( 'creator', \VWpaidMembership::getOptions() ) ) { $html .= self::start_form( 'apply' ) . '<p>' . esc_html__( 'Already a fan? Request creator access with the same account.', 'paid-membership' ) . '</p><button class="ui button" type="submit">' . esc_html__( 'Request creator access', 'paid-membership' ) . '</button></form>'; }
   if ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) { $html .= '<p>' . esc_html__( 'Your WordPress account is signed in, but membership of this site is managed by its administrator.', 'paid-membership' ) . '</p>'; }
   $html .= Membership_UI::discovery();
   return $html . '</section>';
  }
  if ( 'account' === $view ) { $view = 'login'; $form_action = 'login'; }
  if ( empty( $c[ 'register' === $view ? 'register' : 'login' ] ) ) { return $html . '<p>' . esc_html__( 'Use the site’s existing account system. This frontend account feature is disabled.', 'paid-membership' ) . '</p></section>'; }
  if ( 'register' === $view && 'creator' === $registration_kind && empty( $c['creator_requests'] ) ) { return $html . '<p>' . esc_html__( 'This site is not accepting new creator applications.', 'paid-membership' ) . '</p></section>'; }
  if ( 'register' === $view && ! $registration_kind && self::page( 'register_fan' ) ) {
   $html .= '<h2>' . esc_html__( 'Choose your account', 'paid-membership' ) . '</h2>';
   foreach ( array( 'fan', 'creator' ) as $kind ) { if ( 'creator' === $kind && empty( $c['creator_requests'] ) ) { continue; } $url = self::page( 'register_' . $kind ); if ( ! $url ) { continue; } $html .= '<p>' . esc_html( self::introduction( $kind ) ) . '</p><a class="ui primary button" href="' . esc_url( $url ) . '">' . esc_html( 'fan' === $kind ? __( 'Join as a fan', 'paid-membership' ) : __( 'Become a creator', 'paid-membership' ) ) . '</a>'; }
   return $html . '</section>';
  }
  if ( 'register' === $view && ( is_multisite() || ! get_option( 'users_can_register' ) ) ) {
   if ( $registration_kind ) { $html .= '<h2>' . esc_html( 'fan' === $registration_kind ? __( 'Join as a fan', 'paid-membership' ) : __( 'Become a creator', 'paid-membership' ) ) . '</h2><p>' . nl2br( esc_html( self::introduction( $registration_kind ) ) ) . '</p>'; }
   return $html . '<p>' . esc_html__( 'New accounts use the network registration system or registration is currently closed.', 'paid-membership' ) . '</p>' . ( is_multisite() ? '<a class="ui button" href="' . esc_url( network_site_url( 'wp-signup.php' ) ) . '">' . esc_html__( 'Open network registration', 'paid-membership' ) . '</a>' : '' ) . '</section>';
  }
  $titles = array( 'login' => __( 'Sign in', 'paid-membership' ), 'register' => __( 'Create your account', 'paid-membership' ), 'recover' => __( 'Reset your password', 'paid-membership' ) );
  if ( $registration_kind ) { $titles['register'] = 'fan' === $registration_kind ? __( 'Join as a fan', 'paid-membership' ) : __( 'Become a creator', 'paid-membership' ); }
  $html .= '<h2><i class="user circle icon" aria-hidden="true"></i>' . esc_html( $titles[ $view ] ) . '</h2>' . self::start_form( $form_action );
  if ( 'recover' === $view ) { $html .= '<p>' . esc_html__( 'Enter your username or email to request a reset link. Use the email link to choose a password, then return here to sign in.', 'paid-membership' ) . '</p>'; }
  if ( 'register' === $view ) {
   if ( $registration_kind ) { $html .= '<p class="vwpm-role-introduction">' . nl2br( esc_html( self::introduction( $registration_kind ) ) ) . '</p><p>' . esc_html__( 'We email a link to set your password. Registration does not purchase content or approve publishing.', 'paid-membership' ) . '</p>'; }
   else { $html .= '<p>' . esc_html( ! empty( $c['creator_requests'] ) ? __( 'Use one account as a fan or creator. We email a link to set your password; registration does not purchase content or approve publishing.', 'paid-membership' ) : __( 'Create a fan account. We email a link to set your password; registration does not purchase content.', 'paid-membership' ) ) . '</p>'; }
   if ( ! $registration_kind && ! empty( $c['creator_requests'] ) ) { $html .= '<div class="field"><label for="vwpm-account-kind">' . esc_html__( 'I want to join as', 'paid-membership' ) . '</label><select id="vwpm-account-kind" name="account_kind"><option value="fan">' . esc_html__( 'Fan', 'paid-membership' ) . '</option><option value="creator">' . esc_html__( 'Creator', 'paid-membership' ) . '</option></select></div>'; }
   else { $html .= '<input type="hidden" name="account_kind" value="' . esc_attr( $registration_kind ?: 'fan' ) . '">'; }
  }
  $html .= '<div class="field"><label for="vwpm-account-login">' . esc_html( 'register' === $view ? __( 'Username', 'paid-membership' ) : __( 'Username or email', 'paid-membership' ) ) . '</label><input id="vwpm-account-login" name="user_login" type="text" autocomplete="username" maxlength="' . ( 'register' === $view ? '60' : '200' ) . '" required></div>';
  if ( 'register' === $view ) { $html .= '<div class="field"><label for="vwpm-account-email">' . esc_html__( 'Email', 'paid-membership' ) . '</label><input id="vwpm-account-email" name="user_email" type="email" autocomplete="email" maxlength="254" required></div>'; }
  if ( 'login' === $view ) { $html .= '<div class="field"><label for="vwpm-account-password">' . esc_html__( 'Password', 'paid-membership' ) . '</label><input id="vwpm-account-password" name="user_password" type="password" autocomplete="current-password" maxlength="4096" required></div><label><input type="checkbox" name="remember" value="1"> ' . esc_html__( 'Keep me signed in', 'paid-membership' ) . '</label>'; }
  if ( 'register' === $view && get_privacy_policy_url() ) { $html .= '<p><a href="' . esc_url( get_privacy_policy_url() ) . '">' . esc_html__( 'Read the site privacy policy', 'paid-membership' ) . '</a></p>'; }
  if ( ! empty( $c['captcha'] ) ) {
   $html .= '<p><label><input type="checkbox" name="google_consent" value="1" required> ' . esc_html__( 'Use Google reCAPTCHA to verify this request. Google receives browser and interaction data.', 'paid-membership' ) . '</label> <a href="https://policies.google.com/privacy">' . esc_html__( 'Google Privacy', 'paid-membership' ) . '</a> · <a href="https://policies.google.com/terms">' . esc_html__( 'Google Terms', 'paid-membership' ) . '</a></p><input type="hidden" name="captcha_token" value=""><p class="vwpm-captcha-status" role="status"></p>';
   wp_enqueue_script( 'vwpm-accounts', plugins_url( 'interface/frontend-accounts.js', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.13.0', true );
   wp_localize_script( 'vwpm-accounts', 'vwpmAccounts', array( 'siteKey' => $c['site_key'], 'failure' => __( 'Google verification is unavailable. Try again or contact the site administrator.', 'paid-membership' ), 'working' => __( 'Verifying your request…', 'paid-membership' ) ) );
  }
  $html .= '<p><button class="ui primary button" type="submit"><i class="arrow right icon" aria-hidden="true"></i>' . esc_html( $titles[ $view ] ) . '</button></p></form><nav aria-label="' . esc_attr__( 'Account pages', 'paid-membership' ) . '">';
  foreach ( $titles as $kind => $label ) { if ( $kind !== $view && self::page( $kind ) && ! empty( $c[ 'register' === $kind ? 'register' : 'login' ] ) ) { $html .= '<a href="' . esc_url( self::page( $kind ) ) . '">' . esc_html( $label ) . '</a> '; } }
  return $html . '</nav></section>';
 }
 private static function start_form( $action ) {
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only navigation; local_url() validates exact origin/path and allowlisted parameters again after authentication.
  $return = isset( $_GET['return_to'] ) && is_string( $_GET['return_to'] ) ? self::local_url( wp_unslash( $_GET['return_to'] ) ) : '';
  return '<form class="ui form vwpm-account-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-account-action="' . esc_attr( $action ) . '"><input type="hidden" name="action" value="vwpm_account"><input type="hidden" name="account_action" value="' . esc_attr( $action ) . '"><input type="hidden" name="return_to" value="' . esc_attr( $return ) . '">' . wp_nonce_field( 'vwpm_account_' . $action, '_wpnonce', true, false );
 }
 public static function default_introduction( $kind ) {
  return 'creator' === $kind ? __( 'Share your videos, pictures, audio and downloads, introduce your work and manage your creator studio. After any required review, use the content tools and monetization options enabled by this site. Publishing and paid access keep their own permissions.', 'paid-membership' ) : __( 'Discover creators, browse their public content and previews, and return to your purchases and memberships from your library. On participating multi-creator sites, follow your favorite creators for a personal feed. Paid content requires its own purchase or membership.', 'paid-membership' );
 }
 public static function introduction( $kind ) { $c = self::config(); return $c[ $kind . '_intro' ] ?: self::default_introduction( $kind ); }
 public static function toolbar( $bar ) {
  if ( is_network_admin() || ! current_user_can( 'manage_options' ) ) { return; }
  if ( ! $bar->get_node( 'videowhisper' ) ) { $bar->add_node( array( 'id' => 'videowhisper', 'title' => 'VideoWhisper' ) ); }
  if ( ! $bar->get_node( 'videowhisper-micropayments' ) ) { $bar->add_node( array( 'id' => 'videowhisper-micropayments', 'parent' => 'videowhisper', 'title' => 'MicroPayments' ) ); }
  $bar->add_node( array( 'id' => 'videowhisper-micropayments-accounts', 'parent' => 'videowhisper-micropayments', 'title' => esc_html__( 'Accounts and creators', 'paid-membership' ), 'href' => admin_url( 'admin.php?page=vwpm-accounts' ) ) );
 }
 public static function menu() { add_submenu_page( 'paid-membership', __( 'Accounts and creators', 'paid-membership' ), __( 'Accounts and creators', 'paid-membership' ), 'manage_options', 'vwpm-accounts', array( __CLASS__, 'settings' ) ); }
 public static function settings() {
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only fixed settings tab.
  $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'setup';
  if ( 'advanced' !== $tab ) { Role_Registration::screen( $tab ); return; }
  $c = self::config();
  echo '<div class="wrap">'; Role_Registration::navigation( 'advanced' );
  echo '<h1>' . esc_html__( 'Accounts and creators', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Keep these features disabled when another plugin manages accounts. Enabling them does not open WordPress registration or change existing users, content approvals or paid access.', 'paid-membership' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwpm_account_settings">';
  wp_nonce_field( 'vwpm_account_settings' ); echo '<input type="hidden" name="revision" value="' . esc_attr( self::revision() ) . '"><h2>' . esc_html__( 'Quick choices', 'paid-membership' ) . '</h2>';
  $labels = array( 'login' => __( 'Enable frontend sign-in and password recovery', 'paid-membership' ), 'register' => __( 'Enable frontend registration and creator requests', 'paid-membership' ), 'creator_requests' => __( 'Accept new creator applications (turn off for fan-only registration)', 'paid-membership' ), 'creator_review' => __( 'Review creator applications before granting the configured creator role', 'paid-membership' ), 'following' => __( 'Enable following and a private followed-creators feed on multi-creator sites', 'paid-membership' ), 'captcha' => __( 'Require optional Google reCAPTCHA v3 on these guest account forms', 'paid-membership' ) );
  if ( ! empty( $c['register'] ) && ! is_multisite() && ! get_option( 'users_can_register' ) ) { echo '<p class="notice notice-info">' . esc_html__( 'Frontend registration is enabled, but WordPress currently blocks new accounts.', 'paid-membership' ) . ' <a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Review WordPress registration', 'paid-membership' ) . '</a></p>'; }
  $o = \VWpaidMembership::getOptions(); $seller_roles = is_string( $o['rolesSeller'] ?? null ) ? array_map( 'trim', explode( ',', $o['rolesSeller'] ) ) : array();
  if ( ! empty( $c['creator_review'] ) && ( '' === ( $o['rolesSeller'] ?? '' ) || in_array( $c['fan_role'], $seller_roles, true ) ) ) { echo '<p class="notice notice-warning">' . esc_html__( 'The configured fan role already has native creator tools. Application review adds the selected role; it does not restrict permissions already allowed by your seller policy.', 'paid-membership' ) . '</p>'; }
  foreach ( $labels as $key => $label ) { echo '<p><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1" ' . checked( ! empty( $c[ $key ] ), true, false ) . '> ' . esc_html( $label ) . '</label></p>'; }
  echo '<h2>' . esc_html__( 'Registration roles and public profiles', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Only roles limited to reading, own draft editing and uploads can be selected for registration. Pending creators receive the fan role. Review remains separate from future content publishing approval.', 'paid-membership' ) . '</p>';
  foreach ( array( 'fan_role' => __( 'Fan role', 'paid-membership' ), 'creator_role' => __( 'Creator role after approval', 'paid-membership' ) ) as $key => $label ) {
   echo '<p><label>' . esc_html( $label ) . ' <select name="' . esc_attr( $key ) . '">'; foreach ( wp_roles()->roles as $role => $row ) { if ( self::safe_role( $role ) ) { echo '<option value="' . esc_attr( $role ) . '" ' . selected( $c[ $key ], $role, false ) . '>' . esc_html( translate_user_role( $row['name'] ) ) . '</option>'; } } echo '</select></label></p>';
  }
  echo '<p>' . esc_html__( 'Profile-eligible roles: leave all unchecked to retain the existing seller-role policy. Choosing roles changes public profile eligibility only; it grants no selling or publishing permission.', 'paid-membership' ) . '</p>';
  foreach ( wp_roles()->roles as $role => $row ) { echo '<label style="display:inline-block;margin:0 18px 12px 0"><input type="checkbox" name="profile_roles[]" value="' . esc_attr( $role ) . '" ' . checked( in_array( $role, $c['profile_roles'], true ), true, false ) . '> ' . esc_html( translate_user_role( $row['name'] ) ) . '</label>'; }
  echo '<h2>' . esc_html__( 'Pages and after-login destinations', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Choose existing published pages, or create the missing account pages below. A requested safe content destination takes precedence after sign-in. Otherwise the current capability-based dashboard is used.', 'paid-membership' ) . '</p>';
  $pages = array( 'login' => __( 'Sign in', 'paid-membership' ), 'register' => __( 'Registration chooser', 'paid-membership' ), 'register_fan' => __( 'Fan registration', 'paid-membership' ), 'register_creator' => __( 'Creator registration', 'paid-membership' ), 'recover' => __( 'Password recovery', 'paid-membership' ), 'account' => __( 'Account', 'paid-membership' ), 'feed' => __( 'Following feed', 'paid-membership' ), 'fan' => __( 'Fan dashboard', 'paid-membership' ), 'creator' => __( 'Creator dashboard', 'paid-membership' ), 'moderator' => __( 'Moderator dashboard', 'paid-membership' ), 'administrator' => __( 'Administrator dashboard', 'paid-membership' ) );
  foreach ( $pages as $key => $label ) { echo '<p><label>' . esc_html( $label ) . ' '; $dropdown = wp_dropdown_pages( array( 'echo' => false, 'name' => esc_attr( $key . '_page' ), 'selected' => absint( $c[ $key . '_page' ] ), 'show_option_none' => esc_html__( 'Automatic / not assigned', 'paid-membership' ), 'option_none_value' => 0 ) ); echo wp_kses( $dropdown, array( 'select' => array( 'name' => true, 'id' => true, 'class' => true ), 'option' => array( 'value' => true, 'selected' => true ) ) ); echo '</label></p>'; }
  echo '<h2>' . esc_html__( 'Registration introductions', 'paid-membership' ) . '</h2><p>' . esc_html__( 'These introductions appear on the separate role signup pages. Use plain text. Select the default checkbox to reset a role introduction when saving.', 'paid-membership' ) . '</p>';
  foreach ( array( 'fan' => __( 'Fan introduction', 'paid-membership' ), 'creator' => __( 'Creator introduction', 'paid-membership' ) ) as $kind => $label ) { echo '<p><label for="vwpm-' . esc_attr( $kind ) . '-intro">' . esc_html( $label ) . '</label><br><textarea id="vwpm-' . esc_attr( $kind ) . '-intro" name="' . esc_attr( $kind . '_intro' ) . '" rows="4" class="large-text" maxlength="1500">' . esc_textarea( self::introduction( $kind ) ) . '</textarea><label><input type="checkbox" name="' . esc_attr( $kind . '_default' ) . '" value="1" ' . checked( '' === $c[ $kind . '_intro' ], true, false ) . '> ' . esc_html__( 'Use the default introduction', 'paid-membership' ) . '</label></p>'; }
  echo '<p>' . esc_html__( 'Administrator and moderator accounts are managed only in the WordPress backend. No staff registration page is created.', 'paid-membership' ) . ' <a href="' . esc_url( admin_url( 'users.php' ) ) . '">' . esc_html__( 'Manage staff accounts', 'paid-membership' ) . '</a></p>';
  echo '<details><summary>' . esc_html__( 'Google verification settings', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Google is contacted only after the visitor checks the form consent and submits. Without configured keys, enabled verification fails closed. Other account systems and core login are not protected by this switch.', 'paid-membership' ) . '</p>';
  foreach ( array( 'site_key' => __( 'Site key', 'paid-membership' ), 'secret' => __( 'Secret key', 'paid-membership' ), 'score' => __( 'Minimum score (0–1)', 'paid-membership' ) ) as $key => $label ) { echo '<p><label>' . esc_html( $label ) . ' <input type="' . ( 'secret' === $key ? 'password' : 'text' ) . '" autocomplete="' . ( 'secret' === $key ? 'new-password' : 'off' ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( 'secret' === $key ? '' : $c[ $key ] ) . '"></label></p>'; }
  echo '<p>' . esc_html__( 'Leave the secret blank to retain it.', 'paid-membership' ) . '</p></details><p><button class="button button-primary" name="operation" value="save">' . esc_html__( 'Save these settings', 'paid-membership' ) . '</button></p><hr><p>' . esc_html__( 'Create missing published Sign in, Register, Password recovery, Account and Following feed pages using their dedicated shortcodes. Existing assigned pages are retained; this does not enable any feature.', 'paid-membership' ) . '</p><button class="button" name="operation" value="pages">' . esc_html__( 'Create missing account and feed pages', 'paid-membership' ) . '</button></form><h2>' . esc_html__( 'Related setup and application review', 'paid-membership' ) . '</h2><p><a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'WordPress registration settings', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'users.php' ) ) . '">' . esc_html__( 'Review creator applications in user profiles', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=vwpm-creator-setup' ) ) . '">' . esc_html__( 'Creator setup and native permissions', 'paid-membership' ) . '</a></p><p>' . esc_html__( 'Network sites retain native network signup and activation. Profile opt-in, follow lists and creator requests are scoped to this site. Followed content retains its native prices and audience checks. Application review does not approve future publishing. Turn off creator applications for fan-only registration on a single-creator site.', 'paid-membership' ) . '</p></div>';
 }
 public static function save_settings() {
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact protocol-method check before this administrator-only form mutation.
  if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( esc_html__( 'Use the account form to continue.', 'paid-membership' ), '', array( 'response' => 405 ) ); }
  if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot change account settings.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
  check_admin_referer( 'vwpm_account_settings' ); $input = wp_unslash( $_POST ); $c = self::config();
  if ( ! is_string( $input['revision'] ?? null ) || ! hash_equals( self::revision(), $input['revision'] ) ) { wp_die( esc_html__( 'Settings changed. Reload before saving.', 'paid-membership' ) ); }
  if ( 'pages' === ( $input['operation'] ?? '' ) ) {
   if ( ! current_user_can( 'publish_pages' ) ) { wp_die( esc_html__( 'You cannot publish account pages.', 'paid-membership' ) ); }
   $titles = array( 'login' => __( 'Sign in', 'paid-membership' ), 'register' => __( 'Registration chooser', 'paid-membership' ), 'register_fan' => __( 'Fan registration', 'paid-membership' ), 'register_creator' => __( 'Creator registration', 'paid-membership' ), 'recover' => __( 'Password recovery', 'paid-membership' ), 'account' => __( 'Account', 'paid-membership' ), 'feed' => __( 'Following feed', 'paid-membership' ) );
   foreach ( $titles as $key => $title ) { if ( self::page( $key ) ) { continue; } $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => '[videowhisper_' . ( 'feed' === $key ? 'following_feed' : $key ) . ']' ), true ); if ( ! is_wp_error( $id ) ) { $c[ $key . '_page' ] = $id; } }
  } elseif ( 'save' === ( $input['operation'] ?? '' ) ) {
   foreach ( array( 'login', 'register', 'creator_review', 'creator_requests', 'following', 'captcha' ) as $key ) { $c[ $key ] = '1' === ( $input[ $key ] ?? '' ) ? 1 : 0; }
   foreach ( array( 'fan_role', 'creator_role' ) as $key ) { if ( ! self::safe_role( $input[ $key ] ?? null ) ) { wp_die( esc_html__( 'Choose a registration role without administrative or publishing capabilities.', 'paid-membership' ) ); } $c[ $key ] = $input[ $key ]; }
   $roles = $input['profile_roles'] ?? array(); if ( ! is_array( $roles ) || count( $roles ) > 100 ) { wp_die( esc_html__( 'Review the selected profile roles.', 'paid-membership' ) ); }
   $c['profile_roles'] = array(); foreach ( $roles as $role ) { if ( ! is_string( $role ) || ! get_role( $role ) ) { wp_die( esc_html__( 'Review the selected profile roles.', 'paid-membership' ) ); } $c['profile_roles'][] = $role; }
   foreach ( array_keys( $c ) as $key ) { if ( str_ends_with( $key, '_page' ) ) { $v = $input[ $key ] ?? ''; if ( ! is_string( $v ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', $v ) || ( '0' !== $v && ! Creator_Storefront::page_url( (int) $v ) ) ) { wp_die( esc_html__( 'Choose an available published page.', 'paid-membership' ) ); } $c[ $key ] = (int) $v; } }
   foreach ( array( 'site_key', 'secret' ) as $key ) { $v = self::field( $input, $key, 256 ); if ( $v && ! preg_match( '/^[A-Za-z0-9_-]+$/D', $v ) ) { wp_die( esc_html__( 'Review the Google verification keys.', 'paid-membership' ) ); } if ( 'secret' !== $key || $v ) { $c[ $key ] = $v; } }
   foreach ( array( 'fan', 'creator' ) as $kind ) { $v = $input[ $kind . '_intro' ] ?? null; if ( ! is_string( $v ) || strlen( $v ) > 6000 || mb_strlen( $v ) > 1500 ) { wp_die( esc_html__( 'Keep each introduction within 1,500 characters.', 'paid-membership' ) ); } $c[ $kind . '_intro' ] = '1' === ( $input[ $kind . '_default' ] ?? '' ) ? '' : sanitize_textarea_field( $v ); }
   $score = self::field( $input, 'score', 5 ); if ( ! preg_match( '/^(?:0(?:\.[0-9]{1,3})?|1(?:\.0{1,3})?)$/D', $score ) ) { wp_die( esc_html__( 'Choose a minimum score between zero and one.', 'paid-membership' ) ); } $c['score'] = $score;
  } else { wp_die( esc_html__( 'Choose a valid settings action.', 'paid-membership' ) ); }
  update_option( self::OPTION, $c, false ); wp_safe_redirect( admin_url( 'admin.php?page=vwpm-accounts&tab=advanced' ) ); exit;
 }
 public static function application_review( $user ) {
  if ( ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $user->ID ) || ! self::application( $user->ID ) ) { return; }
  $a = self::application( $user->ID ); echo '<h2>' . esc_html__( 'Creator application', 'paid-membership' ) . '</h2><p>' . esc_html__( 'This application is separate from content and future-publishing approval. Approval adds the current configured low-privilege creator role; existing roles remain.', 'paid-membership' ) . '</p><p>' . esc_html( 'pending' === ( $a['status'] ?? '' ) ? __( 'Pending review', 'paid-membership' ) : __( 'Previously reviewed', 'paid-membership' ) ) . '</p>';
  /* translators: %1$s: configured creator role identifier. */
  echo '<p>' . esc_html( sprintf( __( 'Proposed role to add on approval: %1$s.', 'paid-membership' ), self::config()['creator_role'] ) ) . '</p>';
  wp_nonce_field( 'vwpm_application_' . $user->ID, 'vwpm_application_nonce' ); echo '<input type="hidden" name="vwpm_application_revision" value="' . esc_attr( hash( 'sha256', maybe_serialize( $a ) ) ) . '"><input type="hidden" name="vwpm_application_policy" value="' . esc_attr( self::revision() ) . '"><label>' . esc_html__( 'Application decision', 'paid-membership' ) . ' <select name="vwpm_application_decision"><option value="">' . esc_html__( 'Keep current status', 'paid-membership' ) . '</option><option value="approve">' . esc_html__( 'Approve creator role', 'paid-membership' ) . '</option><option value="reject">' . esc_html__( 'Decline application', 'paid-membership' ) . '</option></select></label><p>' . esc_html__( 'Use the native role controls and publishing approval controls to revoke permissions. Declining an application alone does not remove previously granted roles.', 'paid-membership' ) . '</p>';
 }
 public static function review_errors( $errors, $update, $user ) {
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verify the per-user nonce, policy and application revision before the native user save.
  $p = wp_unslash( $_POST ); $decision = $p['vwpm_application_decision'] ?? '';
  if ( '' === $decision ) { return; }
  $id = isset( $user->ID ) ? (int) $user->ID : 0; $a = self::application( $id );
  if ( ! $update || ! $a || ! in_array( $decision, array( 'approve', 'reject' ), true ) || ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $id ) || ! is_string( $p['vwpm_application_nonce'] ?? null ) || ! wp_verify_nonce( $p['vwpm_application_nonce'], 'vwpm_application_' . $id ) || ! is_string( $p['vwpm_application_revision'] ?? null ) || ! hash_equals( hash( 'sha256', maybe_serialize( $a ) ), $p['vwpm_application_revision'] ) || ! is_string( $p['vwpm_application_policy'] ?? null ) || ! hash_equals( self::revision(), $p['vwpm_application_policy'] ) || ( 'approve' === $decision && ! self::safe_role( self::config()['creator_role'] ) ) || ( is_multisite() && ! is_user_member_of_blog( $id ) ) ) { $errors->add( 'vwpm_application_review', __( 'The application, role policy or your review permission changed. Reload this user before reviewing the application.', 'paid-membership' ) ); }
 }
 public static function review_save( $id ) {
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Per-user action nonce and current capabilities are checked before mutation.
  $p = wp_unslash( $_POST ); $a = self::application( $id ); $decision = $p['vwpm_application_decision'] ?? '';
  if ( ! $a || ! in_array( $decision, array( 'approve', 'reject' ), true ) ) { return; }
  if ( ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $id ) || ! is_string( $p['vwpm_application_nonce'] ?? null ) || ! wp_verify_nonce( $p['vwpm_application_nonce'], 'vwpm_application_' . $id ) || ! is_string( $p['vwpm_application_revision'] ?? null ) || ! hash_equals( hash( 'sha256', maybe_serialize( $a ) ), $p['vwpm_application_revision'] ) || ! is_string( $p['vwpm_application_policy'] ?? null ) || ! hash_equals( self::revision(), $p['vwpm_application_policy'] ) || ( is_multisite() && ! is_user_member_of_blog( $id ) ) ) { return; }
  $role = self::config()['creator_role']; if ( 'approve' === $decision && ! self::safe_role( $role ) ) { return; }
  if ( 'approve' === $decision ) { ( new \WP_User( $id ) )->add_role( $role ); }
  $a['status'] = 'approve' === $decision ? 'approved' : 'declined'; $a['reviewed'] = time(); update_user_meta( $id, self::application_key(), $a );
 }
}
