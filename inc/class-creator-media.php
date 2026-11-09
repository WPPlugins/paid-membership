<?php
/** Optional audio destination for the shared Recorder creator workflow. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Creator_Media {
 public static function boot() {
  add_action( 'init', array( __CLASS__, 'approval' ), 99 );
  add_filter( 'videowhisper_creator_media_providers_v1', array( __CLASS__, 'register' ) );
  add_shortcode( 'videowhisper_create_content', array( __CLASS__, 'shortcode' ) );
 }
 public static function mode() { $o = \VWpaidMembership::getOptions(); return \VideoWhisper\Media\Approval_V1::mode( get_current_user_id(), 'direct' === ( $o['creatorPublishMode'] ?? '' ) ? 'direct' : 'review' ); }
 public static function approval() {
  $o = \VWpaidMembership::getOptions(); \VideoWhisper\Media\Approval_V1::register( 'paid-membership', $o['custom_post'] ?? 'download', static function( $post ) { return self::allowed(); }, static function( $post ) { return ! get_post_meta( $post->ID, '_vwpm_private_origin_v1', true ) || is_array( Audio_Download::descriptor( $post->ID ) ); }, null, array( __CLASS__, 'mode' ) );
 }
 private static function error() { return new \WP_Error( 'vwpm_creator_media', __( 'This audio is unavailable for the selected content workflow. Existing media and attempts are retained.', 'paid-membership' ) ); }
 public static function allowed() { return Recorder_Draft::allowed() && current_user_can( 'upload_files' ); }
 public static function register( $providers ) {
  if ( ! is_array( $providers ) ) { return array(); }
  $o = \VWpaidMembership::getOptions(); $type = get_post_type_object( $o['custom_post'] ?? 'download' ); if ( ! $type ) { return $providers; }
  $providers['paid-membership'] = array( 'label' => __( 'Audio download', 'paid-membership' ), 'kind' => 'audio', 'private_origin' => (bool) \VideoWhisper\Media\Private_Origin_V1::root(), 'post_type' => $type->name, 'publish_mode' => self::mode(), 'preflight_v1' => array( __CLASS__, 'preflight' ), 'requirements_v1' => self::requirements(), 'allowed' => array( __CLASS__, 'allowed' ), 'create' => array( __CLASS__, 'create' ), 'resolve' => array( __CLASS__, 'resolve' ), 'publish' => array( __CLASS__, 'publish' ), 'settings_url' => Creator_Setup::url(), 'upload_url' => self::page_url( 'p_videowhisper_content_upload' ) );
  return $providers;
 }
 /** Read-only advice; native source and publishing checks remain authoritative. */
 public static function requirements() {
  $o = \VWpaidMembership::getOptions(); $formats = is_string( $o['download_extensions'] ?? null ) ? substr( sanitize_text_field( $o['download_extensions'] ), 0, 300 ) : '';
  /* translators: %1$s: Native enabled download extensions. */
  return sprintf( __( 'Enabled download formats: %1$s. Your audio must also pass the native media and ownership checks.', 'paid-membership' ), $formats );
 }
 public static function preflight( $attachment, $ctx, $phase = 'dispatch' ) {
  if ( ! self::context( $attachment, $ctx ) ) { return self::error(); }
  $post = get_post( $attachment );
  if ( ! $post instanceof \WP_Post || 'attachment' !== $post->post_type || (int) $post->post_author !== get_current_user_id() || ! current_user_can( 'edit_post', $post->ID ) ) { return self::error(); }
  $path = get_attached_file( $post->ID, true ); $o = \VWpaidMembership::getOptions();
  $formats = is_string( $o['download_extensions'] ?? null ) ? array_map( 'trim', explode( ',', strtolower( $o['download_extensions'] ) ) ) : array();
  if ( ! is_string( $path ) || ! in_array( strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ), $formats, true ) ) { return new \WP_Error( 'vwpm_creator_format', __( 'This audio format is not enabled in the download settings.', 'paid-membership' ) ); }
  if ( 'dispatch' === $phase ) { $review = Recorder_Draft::review( $attachment ); if ( is_wp_error( $review ) ) { return $review; } }
  return true;
 }
 public static function context( $attachment, $ctx ) {
  return self::allowed() && ( is_int( $attachment ) || is_string( $attachment ) ) && is_array( $ctx ) && 1 === ( $ctx['schema'] ?? null ) && get_current_user_id() === ( $ctx['owner_id'] ?? null ) && get_current_blog_id() === ( $ctx['blog_id'] ?? null ) && is_int( $ctx['attachment_id'] ?? null ) && $ctx['attachment_id'] > 0 && (string) $attachment === (string) $ctx['attachment_id'] && 'audio' === ( $ctx['kind'] ?? '' ) && 'paid-membership' === ( $ctx['provider'] ?? 'paid-membership' ) && in_array( $ctx['source'] ?? '', array( 'upload', 'recording' ), true ) && in_array( $ctx['publish_mode'] ?? '', array( 'review', 'direct' ), true ) && is_string( $ctx['token'] ?? null ) && 1 === preg_match( '/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/', $ctx['token'] );
 }
 public static function create( $attachment, $ctx ) {
  if ( ! self::context( $attachment, $ctx ) || ! is_string( $ctx['title'] ?? null ) || ! is_string( $ctx['description'] ?? null ) ) { return self::error(); }
  $found = self::resolve( $attachment, $ctx ); if ( null !== $found ) { return $found; }
  $result = Recorder_Draft::create( $attachment, $ctx['title'], $ctx['description'], wp_create_nonce( 'vwpm_recorder_draft_' . $attachment ), true, $ctx );
  if ( is_wp_error( $result ) ) { return $result; }
  return self::resolve( $attachment, $ctx ) ?: self::error();
 }
 public static function resolve( $attachment, $ctx ) {
  if ( ! self::context( $attachment, $ctx ) ) { return self::error(); }
  $source = Recorder_Draft::review( $attachment ); if ( is_wp_error( $source ) ) { return $source; }
  global $wpdb;
  $ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} AS p INNER JOIN {$wpdb->postmeta} AS m ON p.ID = m.post_id WHERE m.meta_key = '_vw_creator_media_token' AND m.meta_value = %s ORDER BY p.ID ASC LIMIT 2", $ctx['token'] ) );
  if ( $wpdb->last_error ) { return self::error(); }
  if ( ! $ids ) { return null; } if ( 1 !== count( $ids ) ) { return self::error(); }
  $p = get_post( $ids[0] ); $o = \VWpaidMembership::getOptions();
  if ( ! $p instanceof \WP_Post || ( $o['custom_post'] ?? 'download' ) !== $p->post_type || (int) $p->post_author !== get_current_user_id() || ! current_user_can( 'edit_post', $p->ID ) || ! in_array( $p->post_status, array( 'draft', 'pending', 'publish', 'private' ), true ) || (string) $attachment !== (string) get_post_meta( $p->ID, '_vw_creator_media_attachment', true ) || $ctx['publish_mode'] !== get_post_meta( $p->ID, '_vw_creator_media_publish_mode', true ) ) { return self::error(); }
  $audio = Audio_Download::descriptor( $p->ID );
  if ( ! is_array( $audio ) ) { return self::error(); }
  return array( 'post_id' => $p->ID, 'post_type' => $p->post_type, 'status' => $p->post_status, 'ready' => true, 'edit_url' => self::edit_url( $p->ID ), 'view_url' => 'publish' === $p->post_status ? get_permalink( $p ) : '' );
 }
	public static function publish( $id, $ctx ) {
  if ( ! is_array( $ctx ) || ! self::context( $ctx['attachment_id'] ?? 0, $ctx ) ) { return self::error(); }
  $result = self::resolve( $ctx['attachment_id'], $ctx );
  if ( is_wp_error( $result ) || ! is_array( $result ) || (string) $id !== (string) $result['post_id'] ) { return self::error(); }
  $p = get_post( $id ); $type = get_post_type_object( $p->post_type ); $o = \VWpaidMembership::getOptions();
  if ( ! $type || ! current_user_can( $type->cap->publish_posts ) || ! current_user_can( 'edit_post', $id ) || 'direct' !== $ctx['publish_mode'] || 'direct' !== self::mode() || 'direct' !== get_post_meta( $id, '_vw_creator_media_publish_mode', true ) || ! in_array( $p->post_status, array( 'draft', 'publish' ), true ) ) { return new \WP_Error( 'vwpm_creator_review', __( 'Your audio draft is retained for review. This account or publication setting does not permit direct publication.', 'paid-membership' ), array( 'review_needed' => true, 'result' => $result ) ); }
  if ( 'publish' !== $p->post_status ) { $updated = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true ); if ( is_wp_error( $updated ) ) { return $updated; } }
  return self::resolve( $ctx['attachment_id'], $ctx );
 }
 private static function page_url( $key ) { $o = \VWpaidMembership::getOptions(); $id = $o[ $key ] ?? 0; $p = is_scalar( $id ) ? get_post( (int) $id ) : null; return $p instanceof \WP_Post && 'page' === $p->post_type && 'publish' === $p->post_status && ! $p->post_password ? get_permalink( $p ) : ''; }
 public static function edit_url( $id ) { $url = self::page_url( 'p_videowhisper_content_edit' ); return $url ? add_query_arg( 'editID', (int) $id, $url ) : get_edit_post_link( $id, 'raw' ); }
 public static function workspace_link() {
  if ( ! self::allowed() || ! shortcode_exists( 'videowhisper_creator_media' ) ) { return ''; }
  $url = self::page_url( 'p_videowhisper_creator_media' );
  if ( ! $url && class_exists( '\VideoWhisper\Recorder\Creator_Media' ) ) { $url = \VideoWhisper\Recorder\Creator_Media::url(); }
  return $url ? '<a class="ui tiny primary button" href="' . esc_url( $url ) . '">' . esc_html__( 'Create content', 'paid-membership' ) . '</a>' : '';
 }
 public static function shortcode() {
  Content_Workspace::private_headers();
  if ( ! self::allowed() ) { return '<p>' . esc_html__( 'Sign in with a creator account allowed to add downloads to use this workspace.', 'paid-membership' ) . '</p>'; }
  if ( shortcode_exists( 'videowhisper_creator_media' ) ) {
   $html = do_shortcode( '[videowhisper_creator_media]' );
   $upload = self::page_url( 'p_videowhisper_content_upload' );
   if ( $upload ) { $html .= '<p><a class="ui tiny button" href="' . esc_url( $upload ) . '">' . esc_html__( 'Upload documents or other content', 'paid-membership' ) . '</a></p>'; }
   return $html;
  }
  $html = '<p>' . esc_html__( 'Enable the optional Media Capture plugin for the combined upload and recording workspace. Existing content upload and editing remain available.', 'paid-membership' ) . '</p>';
  $upload = self::page_url( 'p_videowhisper_content_upload' ); if ( $upload ) { $html .= '<p><a class="ui tiny button" href="' . esc_url( $upload ) . '">' . esc_html__( 'Upload content', 'paid-membership' ) . '</a></p>'; }
  if ( current_user_can( 'manage_options' ) ) { $html .= '<p><a href="' . esc_url( current_user_can( 'install_plugins' ) ? admin_url( 'plugin-install.php?tab=plugin-information&plugin=video-posts-webcam-recorder' ) : 'https://wordpress.org/plugins/video-posts-webcam-recorder/' ) . '">' . esc_html__( 'Review the optional Media Capture integration', 'paid-membership' ) . '</a></p>'; }
  return $html;
 }
}
