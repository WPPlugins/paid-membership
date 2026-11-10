<?php
/** Private, site-scoped following; native catalog access remains authoritative. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Creator_Community {
 public static function boot() {
  add_shortcode( 'videowhisper_follow_creator', array( __CLASS__, 'shortcode' ) );
  add_shortcode( 'videowhisper_following_feed', array( __CLASS__, 'feed' ) );
  add_action( 'admin_post_vwpm_follow_creator', array( __CLASS__, 'handle' ) );
  add_action( 'template_redirect', array( __CLASS__, 'headers' ), 0 );
  add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
  add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
 }
 public static function enabled() { return ! empty( Frontend_Accounts::config()['following'] ) && 'multi' === ( Creator_Setup::config()['mode'] ?? '' ); }
 private static function key() { return 'vwpm_following_site_' . get_current_blog_id(); }
 public static function following( $id = 0 ) {
  $id = $id ?: get_current_user_id(); if ( ! $id || ( is_multisite() && ! is_user_member_of_blog( $id ) ) ) { return array(); }
  $v = get_user_meta( $id, self::key(), true );
  return is_array( $v ) ? array_values( array_unique( array_filter( array_slice( $v, 0, 500 ), static function( $v ) { return is_int( $v ) && $v > 0; } ) ) ) : array();
 }
 public static function authors() {
  if ( ! self::enabled() || ! is_user_logged_in() ) { return array(); }
  $ids = self::following(); if ( $ids ) { cache_users( $ids ); update_meta_cache( 'user', $ids ); }
  return array_values( array_filter( $ids, static function( $id ) { return (bool) Creator_Storefront::profile_url( $id ); } ) );
 }
 public static function headers() {
  $post = get_queried_object();
  if ( $post instanceof \WP_Post && ( has_shortcode( $post->post_content, 'videowhisper_following_feed' ) || ( is_user_logged_in() && ( has_shortcode( $post->post_content, 'videowhisper_creator_home' ) || has_shortcode( $post->post_content, 'videowhisper_creator_storefront' ) || has_shortcode( $post->post_content, 'videowhisper_follow_creator' ) || has_shortcode( $post->post_content, 'videowhisper_creators' ) ) ) ) ) { Content_Workspace::private_headers(); Frontend_Accounts::assets(); }
 }
 private static function revision() { return hash( 'sha256', maybe_serialize( self::following() ) ); }
 public static function button( $id ) {
  if ( ! self::enabled() || ! Creator_Storefront::profile_url( $id ) || get_current_user_id() === (int) $id ) { return ''; }
  if ( ! is_user_logged_in() ) { return '<a class="ui tiny button" href="' . esc_url( wp_login_url( Creator_Storefront::profile_url( $id ) ) ) . '"><i class="user plus icon" aria-hidden="true"></i>' . esc_html__( 'Sign in to follow', 'paid-membership' ) . '</a>'; }
  Content_Workspace::private_headers();
  return self::follow_form( $id, in_array( (int) $id, self::following(), true ) );
 }
 private static function follow_form( $id, $following ) {
  return '<form class="vwpm-follow-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwpm_follow_creator"><input type="hidden" name="creator" value="' . esc_attr( $id ) . '"><input type="hidden" name="state" value="' . ( $following ? '0' : '1' ) . '"><input type="hidden" name="revision" value="' . esc_attr( self::revision() ) . '">' . wp_nonce_field( 'vwpm_follow_' . get_current_blog_id() . '_' . $id, '_wpnonce', true, false ) . '<button class="ui tiny ' . ( $following ? '' : 'primary ' ) . 'button" type="submit" aria-pressed="' . ( $following ? 'true' : 'false' ) . '"><i class="' . ( $following ? 'user check' : 'user plus' ) . ' icon" aria-hidden="true"></i>' . esc_html( $following ? __( 'Unfollow creator', 'paid-membership' ) : __( 'Follow creator', 'paid-membership' ) ) . '</button></form>';
 }
 public static function shortcode( $atts ) {
  $atts = shortcode_atts( array( 'creator' => '' ), is_array( $atts ) ? $atts : array(), 'videowhisper_follow_creator' );
  return is_string( $atts['creator'] ) && preg_match( '/^[1-9][0-9]{0,9}$/D', $atts['creator'] ) ? self::button( (int) $atts['creator'] ) : '';
 }
 public static function change( $input ) {
  if ( ! is_array( $input ) ) { return new \WP_Error( 'vwpm_follow', __( 'Reload the creator page and try again.', 'paid-membership' ) ); }
  $id = get_current_user_id(); $target = $input['creator'] ?? null;
  if ( ! self::enabled() || ! $id || ( is_multisite() && ! is_user_member_of_blog( $id ) ) || ! is_string( $target ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $target ) || (int) $target === $id || ! is_string( $input['_wpnonce'] ?? null ) || ! wp_verify_nonce( $input['_wpnonce'], 'vwpm_follow_' . get_current_blog_id() . '_' . $target ) || ! in_array( $input['state'] ?? null, array( '0', '1' ), true ) ) { return new \WP_Error( 'vwpm_follow', __( 'Reload the creator page and sign in before changing your follows.', 'paid-membership' ) ); }
  $old = self::following(); $has = in_array( (int) $target, $old, true );
  if ( '1' === $input['state'] && ! Creator_Storefront::profile_url( (int) $target ) ) { return new \WP_Error( 'vwpm_follow', __( 'This creator is not available to follow.', 'paid-membership' ) ); }
  if ( $has === ( '1' === $input['state'] ) ) { return true; }
  if ( ! is_string( $input['revision'] ?? null ) || ! hash_equals( self::revision(), $input['revision'] ) || ( ! $has && count( $old ) >= 500 ) ) { return new \WP_Error( 'vwpm_follow', __( 'Your follows changed or the limit was reached. Reload the feed before changing them.', 'paid-membership' ) ); }
  $next = '1' === $input['state'] ? array_merge( $old, array( (int) $target ) ) : array_values( array_diff( $old, array( (int) $target ) ) );
  $raw = get_user_meta( $id, self::key(), true );
  $saved = metadata_exists( 'user', $id, self::key() ) ? update_user_meta( $id, self::key(), $next, $raw ) : add_user_meta( $id, self::key(), $next, true );
  return $saved ? true : new \WP_Error( 'vwpm_follow', __( 'Your follows could not be saved. Reload and try again.', 'paid-membership' ) );
 }
 public static function handle() {
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact protocol-method comparison; current actor and nonce are checked independently.
  if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( esc_html__( 'Use the follow button to make this change.', 'paid-membership' ), '', array( 'response' => 405 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Missing -- change() verifies actor/site/creator nonce and current visibility.
  $p = wp_unslash( $_POST ); $result = self::change( $p );
  if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) ); }
  $url = Creator_Storefront::profile_url( (int) $p['creator'] ) ?: ( Frontend_Accounts::page( 'feed' ) ?: home_url( '/' ) ); wp_safe_redirect( $url ); exit;
 }
 public static function feed() {
  Content_Workspace::private_headers(); Content_Catalog::navigation_assets(); Frontend_Accounts::assets();
  $html = '<section class="vwpm-following"><h2><i class="users icon" aria-hidden="true"></i>' . esc_html__( 'Following', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Recent content from creators you follow. Following is free and does not include paid access or email notifications.', 'paid-membership' ) . '</p>';
  if ( ! self::enabled() ) { return $html . '<p>' . esc_html__( 'Following is available when enabled for a multi-creator site.', 'paid-membership' ) . '</p></section>'; }
  if ( ! is_user_logged_in() ) { return $html . '<a class="ui button" href="' . esc_url( wp_login_url( Frontend_Accounts::page( 'feed' ) ) ) . '">' . esc_html__( 'Sign in to see your feed', 'paid-membership' ) . '</a></section>'; }
  $html .= Creator_Storefront::navigation() . self::manage();
  if ( ! self::authors() ) { return $html . '<p>' . esc_html__( 'Follow a public creator to start your feed. Unavailable or hidden creators are omitted.', 'paid-membership' ) . '</p><a class="ui button" href="' . esc_url( Creator_Storefront::url() ?: home_url( '/' ) ) . '">' . esc_html__( 'Discover creators', 'paid-membership' ) . '</a></section>'; }
  return $html . Content_Catalog::shortcode( array( 'id' => 'following', 'layout' => 'feed', 'type' => 'all', 'source' => 'purchases', 'menu' => 0, 'tabs' => 0, 'select_category' => 0, 'select_access' => 0, 'select_order' => 0, 'select_tags' => 0 ), 'following' ) . '</section>';
 }
 private static function manage() {
  $ids = self::following(); if ( ! $ids ) { return ''; }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only own-list pagination with exact bounded numeric grammar; never identity or a write.
  $raw = isset( $_GET['vwpm_follow_page'] ) && is_string( $_GET['vwpm_follow_page'] ) ? wp_unslash( $_GET['vwpm_follow_page'] ) : '1';
  $page = preg_match( '/^[1-9][0-9]?$/D', $raw ) ? min( 25, (int) $raw ) : 1;
  $html = '<details class="vwpm-following-management"><summary>' . esc_html__( 'Manage followed creators', 'paid-membership' ) . '</summary><ul>';
  foreach ( array_slice( $ids, ( $page - 1 ) * 20, 20 ) as $id ) {
   $url = Creator_Storefront::profile_url( $id ); $user = $url ? get_userdata( $id ) : null;
   $label = $user ? '<a href="' . esc_url( $url ) . '">' . esc_html( $user->display_name ) . '</a>' : esc_html__( 'Unavailable creator', 'paid-membership' );
   $html .= '<li>' . $label . self::follow_form( $id, true ) . '</li>';
  }
  $html .= '</ul>'; $base = Frontend_Accounts::page( 'feed' );
  if ( $base && $page > 1 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_follow_page', $page - 1, $base ) ) . '">' . esc_html__( 'Previous creators', 'paid-membership' ) . '</a>'; }
  if ( $base && count( $ids ) > $page * 20 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_follow_page', $page + 1, $base ) ) . '">' . esc_html__( 'More creators', 'paid-membership' ) . '</a>'; }
  return $html . '</details>';
 }
 public static function exporters( $items ) { $items['vwpm-community'] = array( 'exporter_friendly_name' => __( 'Creator profiles, follows and applications', 'paid-membership' ), 'callback' => array( __CLASS__, 'export' ) ); return $items; }
 public static function erasers( $items ) { $items['vwpm-community'] = array( 'eraser_friendly_name' => __( 'Creator profiles, follows and applications', 'paid-membership' ), 'callback' => array( __CLASS__, 'erase' ) ); return $items; }
 public static function export( $email, $page = 1 ) {
  $user = get_user_by( 'email', $email ); $data = array();
  if ( $user && 1 === (int) $page ) {
   $follows = self::following( $user->ID ); $a = Frontend_Accounts::application( $user->ID ); $profile = Creator_Storefront::privacy_data( $user->ID );
   if ( $follows || $a || $profile ) {
    $fields = array_merge( $profile, array( array( 'name' => __( 'Followed creator IDs on this site', 'paid-membership' ), 'value' => implode( ', ', $follows ) ), array( 'name' => __( 'Creator application status', 'paid-membership' ), 'value' => sanitize_text_field( $a['status'] ?? '' ) ) ) );
    foreach ( array( 'requested' => __( 'Application requested (UTC)', 'paid-membership' ), 'reviewed' => __( 'Application reviewed (UTC)', 'paid-membership' ) ) as $key => $label ) { if ( is_int( $a[ $key ] ?? null ) ) { $fields[] = array( 'name' => $label, 'value' => gmdate( 'c', $a[ $key ] ) ); } }
    $data[] = array( 'group_id' => 'vwpm-community', 'group_label' => __( 'Creator community', 'paid-membership' ), 'item_id' => 'vwpm-community-' . get_current_blog_id(), 'data' => $fields );
   }
  }
  return array( 'data' => $data, 'done' => true );
 }
 public static function erase( $email, $page = 1 ) {
  $u = get_user_by( 'email', $email ); $removed = false;
  if ( $u && 1 === (int) $page ) { $removed = delete_user_meta( $u->ID, self::key() ); $removed = delete_user_meta( $u->ID, Frontend_Accounts::application_key() ) || $removed; $removed = Creator_Storefront::erase_profile( $u->ID ) || $removed; }
  return array( 'items_removed' => (bool) $removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
 }
}
