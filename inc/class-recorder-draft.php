<?php
/** Explicit owner-reviewed bridge from accepted audio to a retained download draft. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Recorder_Draft {
	const RECEIPT_PREFIX = 'vwpm_recorder_draft_';
	const MAX_BYTES = 104857600;

	public static function boot() {
		add_shortcode( 'videowhisper_recorder_drafts', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_post_vwpm_recorder_review', array( __CLASS__, 'review_request' ) );
		add_action( 'admin_post_vwpm_recorder_create', array( __CLASS__, 'create_request' ) );
		add_filter( 'media_row_actions', array( __CLASS__, 'media_actions' ), 10, 2 );
	}

	private static function id( $value ) {
		return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/\A[1-9][0-9]*\z/', (string) $value ) && (string) (int) $value === (string) $value ? (int) $value : 0;
	}

	private static function error( $message = '' ) {
		return new \WP_Error( 'vwpm_recorder_draft', $message ?: __( 'This recording is not available for a download draft.', 'paid-membership' ) );
	}

	/** Retain configured seller policy and the native capability to create this post type. */
	public static function allowed( $options = null ) {
		$options = is_array( $options ) ? $options : \VWpaidMembership::getOptions();
		$type = is_string( $options['custom_post'] ?? null ) ? get_post_type_object( $options['custom_post'] ) : null;
		return is_user_logged_in() && ! empty( $options['downloads'] ) && $type && current_user_can( $type->cap->create_posts ) && \VWpaidMembership::rolesUser( $options['rolesSeller'] ?? '', wp_get_current_user() ) && \VWpaidMembership::hasPriviledge( $options['shareList'] ?? '' );
	}

	/** Resolve stored acceptance, identity and actual local audio independently of browser events. */
	public static function review( $attachment_id ) {
		$id = self::id( $attachment_id );
		$options = \VWpaidMembership::getOptions();
		if ( ! $id || ! self::allowed( $options ) ) { return self::error(); }
		$post = get_post( $id ); $private = \VideoWhisper\Media\Private_Origin_V1::attachment( $id );
		$owner = get_post_meta( $id, '_vw_recorder_owner', true );
		$integration = get_post_meta( $id, '_vw_recorder_integration', true );
		if ( ! $post instanceof \WP_Post || 'attachment' !== $post->post_type || ( 'inherit' !== $post->post_status && ! $private ) || (int) $post->post_author !== get_current_user_id() || ! current_user_can( 'edit_post', $id ) || (int) $post->post_parent || $post->post_password || ! is_array( $owner ) || self::id( $owner['user_id'] ?? 0 ) !== get_current_user_id() || ! in_array( $integration, array( 'video-posts-webcam-recorder', 'video-comments-webcam-recorder' ), true ) ) { return self::error(); }
		// Existing comment/form/activity recordings keep their own publication and delivery owner.
		foreach ( array( '_vw_recorder_comment_id', '_vw_recorder_buddypress_activity_id' ) as $key ) {
			if ( metadata_exists( 'post', $id, $key ) ) { return self::error(); }
		}
		$uploads = wp_get_upload_dir();
		$root = realpath( $uploads['basedir'] ?? '' );
		$raw = get_attached_file( $id, true );
		$path = is_string( $raw ) && strlen( $raw ) < 4096 && ! str_contains( $raw, chr( 0 ) ) ? realpath( $raw ) : false;
		if ( ! $path || ! is_file( $path ) || is_link( $raw ) || ( ! $private && ( ! $root || 0 !== strpos( wp_normalize_path( $path ), untrailingslashit( wp_normalize_path( $root ) ) . '/' ) ) ) ) { return self::error(); }
		if ( ! class_exists( __NAMESPACE__ . '\\Audio_Download' ) || ! is_callable( array( __NAMESPACE__ . '\\Audio_Download', 'inspect_local_file' ) ) ) { return self::error( __( 'Audio metadata inspection is unavailable.', 'paid-membership' ) ); }
		$audio = Audio_Download::inspect_local_file( $path, self::MAX_BYTES );
		if ( ! is_array( $audio ) || empty( $audio['bytes'] ) || $audio['bytes'] > self::MAX_BYTES || empty( $audio['duration'] ) ) { return self::error(); }
		$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		$extensions = is_string( $options['download_extensions'] ?? null ) ? array_map( 'trim', explode( ',', strtolower( $options['download_extensions'] ) ) ) : array();
		if ( ! in_array( $extension, $extensions, true ) ) { return self::error( __( 'This audio format is not enabled in the download settings.', 'paid-membership' ) ); }
		return array( 'private' => (bool) $private, 'attachment_id' => $id, 'title' => $post->post_title, 'integration' => $integration, 'path' => $path, 'audio' => $audio, 'extension' => $extension, 'receipt_key' => self::RECEIPT_PREFIX . get_current_user_id() . '_' . $id );
	}

	private static function existing( $review ) {
		$receipt = get_option( $review['receipt_key'], null );
		if ( null === $receipt ) { return null; }
		if ( ! is_array( $receipt ) || 'complete' !== ( $receipt['state'] ?? '' ) ) { return self::error( __( 'An earlier draft attempt needs administrator review. No additional draft was created.', 'paid-membership' ) ); }
		$post = get_post( self::id( $receipt['post_id'] ?? 0 ) );
		$options = \VWpaidMembership::getOptions();
		if ( ! $post instanceof \WP_Post || ( $options['custom_post'] ?? 'download' ) !== $post->post_type || (int) $post->post_author !== get_current_user_id() || 'trash' === $post->post_status || (string) $review['attachment_id'] !== (string) get_post_meta( $post->ID, '_vwpm_recorder_attachment', true ) || ( $receipt['token'] ?? '' ) !== get_post_meta( $post->ID, '_vwpm_recorder_claim', true ) ) { return self::error( __( 'The earlier download is unavailable. Its receipt is retained and no replacement draft was created.', 'paid-membership' ) ); }
		return array( 'post_id' => $post->ID, 'reused' => true );
	}

	/** No source is moved, removed, published or priced. One durable claim prevents duplicate retries. */
	public static function create( $attachment_id, $title, $description, $nonce, $confirmed, $creator_context = null ) {
		$id = self::id( $attachment_id );
		if ( ! $id || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_recorder_draft_' . $id ) || true !== $confirmed || ! is_string( $title ) || ! is_string( $description ) || strlen( $title ) > 600 || strlen( $description ) > 12000 ) { return self::error(); }
		$review = self::review( $id );
		if ( is_wp_error( $review ) ) { return $review; }
		if ( null !== $creator_context && ! Creator_Media::context( $id, $creator_context ) ) { return self::error(); }
		$existing = self::existing( $review );
		if ( null !== $existing ) { return $existing; }
		$title = sanitize_text_field( $title );
		if ( '' === $title ) { return self::error( __( 'Enter a title before creating the draft.', 'paid-membership' ) ); }
		$options = \VWpaidMembership::getOptions();
		$directory = self::directory( $options, ! empty( $review['private'] ) );
		if ( ! $directory ) { return self::error( __( 'The download storage directory is unavailable. Ask an administrator to review the download settings.', 'paid-membership' ) ); }
		$claim = array( 'state' => 'creating', 'attachment_id' => $id, 'owner_id' => get_current_user_id(), 'created_at' => time(), 'token' => wp_generate_uuid4() );
		if ( ! add_option( $review['receipt_key'], $claim, '', false ) ) { return self::existing( $review ) ?: self::error(); }
		$destination = $directory . '/' . $claim['token'] . '.' . $review['extension'];
		$hash = hash_file( 'sha256', $review['path'] );
		$filesystem = \VWpaidMembership::filesystem();
		$copied = ! empty( $review['private'] ) ? \VideoWhisper\Media\Private_Origin_V1::copy( $review['path'], $destination ) : ( $filesystem && $filesystem->copy( $review['path'], $destination, false ) );
		if ( ! $hash || ! $copied || ! is_file( $destination ) || is_link( $destination ) || ! hash_equals( $hash, (string) hash_file( 'sha256', $destination ) ) ) {
			$claim['state'] = 'interrupted'; update_option( $review['receipt_key'], $claim, false );
			return self::error( __( 'The audio copy could not be confirmed. The original is retained; ask an administrator to review this attempt.', 'paid-membership' ) );
		}
		if ( ! is_array( Audio_Download::inspect_local_file( $destination, self::MAX_BYTES ) ) ) {
			$claim['state'] = 'interrupted'; update_option( $review['receipt_key'], $claim, false );
			return self::error( __( 'The audio copy could not be confirmed. The original is retained; ask an administrator to review this attempt.', 'paid-membership' ) );
		}
		$meta = array( 'download-source-file' => $destination, '_vwpm_recorder_attachment' => $id, '_vwpm_recorder_claim' => $claim['token'] );
		if ( ! empty( $review['private'] ) ) { $meta['_vwpm_private_origin_v1'] = array( 'v' => 1, 'site_id' => get_current_blog_id(), 'owner_id' => get_current_user_id(), 'attachment_id' => $id ); }
		if ( is_array( $creator_context ) ) { $meta['_vw_creator_media_token'] = $creator_context['token']; $meta['_vw_creator_media_attachment'] = $id; $meta['_vw_creator_media_publish_mode'] = $creator_context['publish_mode']; $meta['_vw_creator_media_source'] = $creator_context['source']; }
		$post_id = wp_insert_post( array( 'post_type' => $options['custom_post'], 'post_status' => 'draft', 'post_title' => $title, 'post_author' => get_current_user_id(), 'post_content' => str_replace( '[', '&#91;', sanitize_textarea_field( $description ) ), 'meta_input' => $meta ), true );
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			$claim['state'] = 'interrupted'; update_option( $review['receipt_key'], $claim, false );
			return self::error( __( 'The draft could not be confirmed. The original and attempt receipt are retained for administrator review.', 'paid-membership' ) );
		}
		$claim['state'] = 'complete'; $claim['post_id'] = (int) $post_id;
		if ( ! update_option( $review['receipt_key'], $claim, false ) || (string) $destination !== (string) get_post_meta( $post_id, 'download-source-file', true ) ) { return self::error( __( 'The draft receipt needs administrator review. Do not create another copy.', 'paid-membership' ) ); }
		return array( 'post_id' => (int) $post_id, 'reused' => false );
	}

	/** Use the configured site-local store, without following symlinked segments. */
	private static function directory( $options, $private = false ) {
		if ( $private ) { $scope = \VideoWhisper\Media\Private_Origin_V1::scope( get_current_user_id(), true ); $dir = $scope ? $scope . '/recorder-drafts' : ''; return $dir && ! is_link( $dir ) && ( is_dir( $dir ) || wp_mkdir_p( $dir ) ) && wp_normalize_path( (string) realpath( $dir ) ) === $dir ? $dir : false; }
		$uploads = wp_get_upload_dir();
		$root = realpath( $uploads['basedir'] ?? '' );
		$configured = $options['uploadsPath'] ?? '';
		if ( ! $root || ! is_string( $configured ) || strlen( $configured ) > 4096 || preg_match( '~(?:\\\\|\x00|(?:^|/)\.\.?(/|$))~', $configured ) ) { return false; }
		$root = untrailingslashit( wp_normalize_path( $root ) );
		$configured = untrailingslashit( wp_normalize_path( $configured ) );
		if ( 0 !== strpos( $configured, $root . '/' ) ) { return false; }
		$relative = substr( $configured, strlen( $root ) + 1 ) . '/' . get_current_user_id() . '/recorder-drafts';
		$path = $root;
		foreach ( explode( '/', $relative ) as $segment ) {
			if ( ! preg_match( '/\A[a-zA-Z0-9_ .-]+\z/', $segment ) || '.' === $segment || '..' === $segment ) { return false; }
			$path .= '/' . $segment;
			if ( is_link( $path ) || ( ! is_dir( $path ) && ! wp_mkdir_p( $path ) ) || wp_normalize_path( (string) realpath( $path ) ) !== $path ) { return false; }
		}
		return $path;
	}

	public static function review_url( $id = 0 ) {
		return add_query_arg( array( 'action' => 'vwpm_recorder_review', 'attachment_id' => self::id( $id ) ), admin_url( 'admin-post.php' ) );
	}

	private static function edit_url( $post_id ) {
		$options = \VWpaidMembership::getOptions();
		$page = get_post( self::id( $options['p_videowhisper_content_edit'] ?? 0 ) );
		if ( $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && ! $page->post_password ) { return add_query_arg( 'editID', $post_id, get_permalink( $page ) ); }
		return get_edit_post_link( $post_id, 'raw' );
	}

	public static function workspace_link( $options = null ) {
		$options = is_array( $options ) ? $options : \VWpaidMembership::getOptions();
		if ( ! self::allowed( $options ) ) { return ''; }
		$page = get_post( self::id( $options['p_videowhisper_provider_record'] ?? 0 ) );
		$url = $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && ! $page->post_password && has_shortcode( $page->post_content, 'videowhisper_recorder_drafts' ) ? get_permalink( $page ) . '#vwpm-recorder-drafts' : self::review_url();
		return '<a class="ui tiny button" href="' . esc_url( $url ) . '">' . esc_html__( 'Recorded audio drafts', 'paid-membership' ) . '</a>';
	}

	public static function media_actions( $actions, $post ) {
		if ( ! is_array( $actions ) || ! $post instanceof \WP_Post ) { return $actions; }
		$review = self::review( $post->ID );
		if ( ! is_wp_error( $review ) ) { $actions['vwpm_recorder_draft'] = '<a href="' . esc_url( self::review_url( $post->ID ) ) . '">' . esc_html__( 'Review download draft', 'paid-membership' ) . '</a>'; }
		return $actions;
	}

	public static function shortcode() {
		Content_Workspace::private_headers();
		if ( ! self::allowed() ) { return '<p>' . esc_html__( 'Sign in with a creator account that can add downloads to review recorded audio.', 'paid-membership' ) . '</p>' . self::setup_links(); }
		\VWpaidMembership::enqueueUI();
		wp_enqueue_script( 'vwpm-recorder-drafts', plugins_url( 'interface/recorder-draft.js', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.3.0', true );
		wp_localize_script( 'vwpm-recorder-drafts', 'vwpmRecorderDrafts', array( 'reviewUrl' => self::review_url(), 'reviewLabel' => __( 'Review this accepted recording as a download draft', 'paid-membership' ) ) );
		$posts = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'author' => get_current_user_id(), 'post_parent' => 0, 'posts_per_page' => 16, 'orderby' => 'ID', 'order' => 'DESC', 'meta_key' => '_vw_recorder_integration', 'meta_value' => array( 'video-posts-webcam-recorder', 'video-comments-webcam-recorder' ), 'meta_compare' => 'IN' ) );
		$html = '<section id="vwpm-recorder-drafts" class="ui segment" data-vwpm-recorder-drafts><h3>' . esc_html__( 'Recorded audio drafts', 'paid-membership' ) . '</h3><p>' . esc_html__( 'Accept an audio recording, then review it here before creating a download draft. Existing recordings and all prices remain unchanged.', 'paid-membership' ) . '</p><p data-vwpm-recorder-saved role="status" aria-live="polite"></p><ul>';
		$count = 0;
		foreach ( $posts as $post ) {
			$review = self::review( $post->ID );
			if ( is_wp_error( $review ) ) { continue; }
			++$count;
			$html .= '<li><a href="' . esc_url( self::review_url( $post->ID ) ) . '">' . esc_html( $post->post_title ) . '</a></li>';
		}
		$html .= '</ul>';
		if ( ! $count ) { $html .= '<p>' . esc_html__( 'No eligible accepted audio is shown. Record audio without attaching it to a post, comment or activity, or review its format in the download settings.', 'paid-membership' ) . '</p>'; }
		$options = \VWpaidMembership::getOptions();
		$record_page = get_post( self::id( $options['p_videowhisper_provider_record'] ?? 0 ) );
		if ( $record_page instanceof \WP_Post && 'page' === $record_page->post_type && 'publish' === $record_page->post_status && ! $record_page->post_password ) { $html .= '<a class="ui tiny button" href="' . esc_url( get_permalink( $record_page ) ) . '">' . esc_html__( 'Record audio', 'paid-membership' ) . '</a> '; }
		if ( current_user_can( 'upload_files' ) ) { $html .= '<p>' . esc_html__( 'This list shows eligible audio among your latest 16 accepted captures. Older recordings can be reviewed from Media Library.', 'paid-membership' ) . '</p><a class="ui tiny button" href="' . esc_url( admin_url( 'upload.php' ) ) . '">' . esc_html__( 'Open Media Library', 'paid-membership' ) . '</a> '; }
		$html .= '<a class="ui tiny button" href="' . esc_url( self::review_url() ) . '">' . esc_html__( 'Refresh accepted recordings', 'paid-membership' ) . '</a></section>';
		return $html . self::setup_links();
	}
	private static function setup_links() {
		if ( ! current_user_can( 'manage_options' ) ) { return ''; }
		return '<p><a class="button ui tiny button" href="' . esc_url( admin_url( 'admin.php?page=paid-membership&tab=downloads' ) ) . '">' . esc_html__( 'Review audio formats and download storage', 'paid-membership' ) . '</a> <a class="button ui tiny button" href="' . esc_url( admin_url( 'admin.php?page=paid-membership&tab=share' ) ) . '">' . esc_html__( 'Review download-sharing permissions', 'paid-membership' ) . '</a></p>';
	}

	private static function shell( $html, $response = 200 ) {
		Content_Workspace::private_headers();
		$html .= self::setup_links();
		if ( current_user_can( 'manage_options' ) ) { $html .= '<p><a href="' . esc_url( Recorder_Recovery::url() ) . '">' . esc_html__( 'Review retained draft attempts', 'paid-membership' ) . '</a></p>'; }
		wp_die( $html, esc_html__( 'Review recorded audio', 'paid-membership' ), array( 'response' => $response ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Only locally escaped review markup reaches the native shell.
	}

	public static function review_request() {
		if ( ! self::allowed() ) { self::shell( '<p>' . esc_html__( 'Sign in with a creator account that can add downloads to review recorded audio.', 'paid-membership' ) . '</p>', 403 ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only private review; creator/object permissions are independently checked.
		$id = isset( $_GET['attachment_id'] ) && is_string( $_GET['attachment_id'] ) ? self::id( wp_unslash( $_GET['attachment_id'] ) ) : 0;
		if ( ! $id ) { self::shell( self::shortcode() ); }
		$review = self::review( $id );
		if ( is_wp_error( $review ) ) { self::shell( '<p>' . esc_html( $review->get_error_message() ) . '</p>', 403 ); }
		$existing = self::existing( $review );
		if ( is_wp_error( $existing ) ) { self::shell( '<p>' . esc_html( $existing->get_error_message() ) . '</p>', 409 ); }
		if ( is_array( $existing ) ) { self::shell( self::success_html( $existing['post_id'] ) ); }
		$html = '<h1>' . esc_html__( 'Review recorded audio', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Create an unpublished download draft from a separate copy. The recording remains in Media Library. Review the cover, sample, offer and publishing status in the content editor next.', 'paid-membership' ) . '</p><p><strong>' . esc_html( $review['title'] ) . '</strong> · ' . esc_html( size_format( $review['audio']['bytes'] ) ) . '</p><p>' . esc_html__( 'The recorder original may already have a public upload URL. Creating a paid draft does not make that original private.', 'paid-membership' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwpm_recorder_create"><input type="hidden" name="attachment_id" value="' . esc_attr( $id ) . '">' . wp_nonce_field( 'vwpm_recorder_draft_' . $id, 'vwpm_recorder_nonce', true, false ) . '<p><label for="vwpm-recorder-title">' . esc_html__( 'Draft title', 'paid-membership' ) . '</label><br><input type="text" id="vwpm-recorder-title" name="title" maxlength="200" required value="' . esc_attr( $review['title'] ) . '"></p><p><label for="vwpm-recorder-description">' . esc_html__( 'Draft description', 'paid-membership' ) . '</label><br><textarea id="vwpm-recorder-description" name="description" rows="5" maxlength="4000"></textarea></p><p><label><input type="checkbox" name="confirm" value="1" required> ' . esc_html__( 'Create this draft with no price or access grant. I will review it before publishing.', 'paid-membership' ) . '</label></p><button class="button button-primary" type="submit">' . esc_html__( 'Create download draft', 'paid-membership' ) . '</button> <a href="' . esc_url( self::review_url() ) . '">' . esc_html__( 'Cancel', 'paid-membership' ) . '</a></form>';
		self::shell( $html );
	}

	private static function success_html( $post_id ) {
		return '<h1>' . esc_html__( 'Download draft ready', 'paid-membership' ) . '</h1><p>' . esc_html__( 'The existing draft is ready for review. No price, purchase or access grant was created. Your recording is retained.', 'paid-membership' ) . '</p><p><a class="button button-primary" href="' . esc_url( self::edit_url( $post_id ) ) . '">' . esc_html__( 'Review content and offer', 'paid-membership' ) . '</a></p><p><a href="' . esc_url( self::review_url() ) . '">' . esc_html__( 'Back to recorded audio', 'paid-membership' ) . '</a></p>';
	}

	public static function create_request() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { self::shell( '<p>' . esc_html__( 'Use the review form to create a draft.', 'paid-membership' ) . '</p>', 405 ); }
		$data = wp_unslash( $_POST );
		$result = self::create( $data['attachment_id'] ?? 0, $data['title'] ?? null, $data['description'] ?? null, $data['vwpm_recorder_nonce'] ?? null, '1' === ( $data['confirm'] ?? null ) );
		if ( is_wp_error( $result ) ) { self::shell( '<p>' . esc_html( $result->get_error_message() ) . '</p>', 403 ); }
		self::shell( self::success_html( $result['post_id'] ) );
	}
}
