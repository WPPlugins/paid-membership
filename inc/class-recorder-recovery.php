<?php
/** Administrator review of retained recorder attempts; reconnect existing drafts only. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Recorder_Recovery {

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_vwpm_recorder_reconcile', array( __CLASS__, 'request' ) );
	}

	public static function menu() {
		add_submenu_page( 'paid-membership', __( 'Recorded draft recovery', 'paid-membership' ), __( 'Draft recovery', 'paid-membership' ), 'manage_options', 'vwpm-recorder-recovery', array( __CLASS__, 'screen' ) );
	}

	private static function id( $value ) {
		return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/\A[1-9][0-9]*\z/', (string) $value ) && (string) (int) $value === (string) $value ? (int) $value : 0;
	}

	private static function error() {
		return new \WP_Error( 'vwpm_recorder_recovery', __( 'This attempt is unavailable for recovery. Its receipt and media are retained.', 'paid-membership' ) );
	}

	public static function url( $owner = 0, $attachment = 0 ) {
		return add_query_arg( array( 'page' => 'vwpm-recorder-recovery', 'owner' => self::id( $owner ), 'attachment' => self::id( $attachment ) ), admin_url( 'admin.php' ) );
	}

	/** Site-local keyset page; never deserialize raw SQL values or scan media here. */
	public static function attempts( $before = 0 ) {
		if ( ! current_user_can( 'manage_options' ) ) { return self::error(); }
		if ( 0 !== $before && ! self::id( $before ) ) { return self::error(); }
		global $wpdb;
		$prefix = $wpdb->esc_like( Recorder_Draft::RECEIPT_PREFIX ) . '%';
		if ( $before ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_id, option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_id < %d ORDER BY option_id DESC LIMIT 21", $prefix, $before ), ARRAY_A );
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_id, option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 21", $prefix ), ARRAY_A );
		}
		$next = count( $rows ) > 20 ? (int) $rows[19]['option_id'] : 0;
		$items = array();
		foreach ( array_slice( $rows, 0, 20 ) as $row ) {
			if ( ! preg_match( '/\Avwpm_recorder_draft_([1-9][0-9]*)_([1-9][0-9]*)\z/', $row['option_name'], $match ) || ! self::id( $match[1] ) || ! self::id( $match[2] ) ) { continue; }
			$receipt = get_option( $row['option_name'] );
			$items[] = array( 'owner' => (int) $match[1], 'attachment' => (int) $match[2], 'state' => is_array( $receipt ) && in_array( $receipt['state'] ?? null, array( 'creating', 'interrupted', 'complete' ), true ) ? $receipt['state'] : 'unavailable' );
		}
		return array( 'items' => $items, 'next' => $next );
	}

	/** Read-only administrator descriptor. No local path, claim token or raw receipt leaves this method. */
	public static function review( $owner, $attachment ) {
		$review = self::inspect( $owner, $attachment );
		if ( is_array( $review ) ) { unset( $review['snapshot'] ); }
		return $review;
	}

	private static function inspect( $owner, $attachment ) {
		$owner = self::id( $owner ); $attachment = self::id( $attachment );
		if ( ! current_user_can( 'manage_options' ) || ! $owner || ! $attachment || ! is_user_member_of_blog( $owner ) || ! current_user_can( 'edit_post', $attachment ) ) { return self::error(); }
		$key = Recorder_Draft::RECEIPT_PREFIX . $owner . '_' . $attachment;
		$receipt = get_option( $key );
		$recording = get_post( $attachment );
		$accepted = get_post_meta( $attachment, '_vw_recorder_owner', true );
		$keys = array( 'state', 'attachment_id', 'owner_id', 'created_at', 'token', 'post_id', 'reconciled_at', 'reconciled_by' );
		if ( ! is_array( $receipt ) || array_diff( array_keys( $receipt ), $keys ) || self::id( $receipt['owner_id'] ?? 0 ) !== $owner || self::id( $receipt['attachment_id'] ?? 0 ) !== $attachment || ! is_int( $receipt['created_at'] ?? null ) || $receipt['created_at'] <= 0 || ! in_array( $receipt['state'] ?? null, array( 'creating', 'interrupted', 'complete' ), true ) || ! is_string( $receipt['token'] ?? null ) || ! preg_match( '/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/', $receipt['token'] ) || ! $recording instanceof \WP_Post || 'attachment' !== $recording->post_type || 'inherit' !== $recording->post_status || (int) $recording->post_author !== $owner || $recording->post_parent || $recording->post_password || ! is_array( $accepted ) || self::id( $accepted['user_id'] ?? 0 ) !== $owner || ! in_array( get_post_meta( $attachment, '_vw_recorder_integration', true ), array( 'video-posts-webcam-recorder', 'video-comments-webcam-recorder' ), true ) ) { return self::error(); }
		foreach ( array( 'post_id', 'reconciled_at', 'reconciled_by' ) as $field ) {
			if ( isset( $receipt[ $field ] ) && ! self::id( $receipt[ $field ] ) ) { return self::error(); }
		}
		foreach ( array( '_vw_recorder_comment_id', '_vw_recorder_buddypress_activity_id' ) as $field ) {
			if ( metadata_exists( 'post', $attachment, $field ) ) { return self::error(); }
		}
		$options = \VWpaidMembership::getOptions();
		$type = is_string( $options['custom_post'] ?? null ) ? get_post_type_object( $options['custom_post'] ) : null;
		if ( ! $type ) { return self::error(); }
		// An administrator reconciles a site-local claim across all types/statuses, independently of frontend language/query filters.
		global $wpdb;
		$posts = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} AS p INNER JOIN {$wpdb->postmeta} AS m ON p.ID = m.post_id WHERE m.meta_key = '_vwpm_recorder_claim' AND m.meta_value = %s ORDER BY p.ID ASC LIMIT 2", $receipt['token'] ) );
		$row = array( 'owner' => $owner, 'attachment' => $attachment, 'title' => $recording->post_title, 'state' => $receipt['state'], 'post_id' => 0, 'can_reconcile' => false, 'fingerprint' => '', 'snapshot' => $receipt, 'reason' => __( 'No single existing draft could be confirmed. Keep this attempt for manual review; no retry or replacement copy is available here.', 'paid-membership' ) );
		if ( 1 !== count( $posts ) ) { return $row; }
		$post = get_post( $posts[0] );
		if ( ! $post instanceof \WP_Post || $type->name !== $post->post_type || (int) $post->post_author !== $owner || (string) $attachment !== (string) get_post_meta( $post->ID, '_vwpm_recorder_attachment', true ) || ! current_user_can( 'edit_post', $post->ID ) || 'draft' !== $post->post_status || $post->post_password || ( isset( $receipt['post_id'] ) && self::id( $receipt['post_id'] ) !== $post->ID ) ) { return $row; }
		$uploads = wp_get_upload_dir();
		$root = realpath( $uploads['basedir'] ?? '' );
		$original = self::local_file( get_attached_file( $attachment, true ), $root );
		$copy = self::local_file( get_post_meta( $post->ID, 'download-source-file', true ), $root );
		if ( ! $original || ! $copy || $original === $copy || ! preg_match( '~/' . $owner . '/recorder-drafts/' . preg_quote( $receipt['token'], '~' ) . '\.[a-z0-9]+\z~', wp_normalize_path( $copy ) ) ) { return $row; }
		$source_audio = Audio_Download::inspect_local_file( $original, Recorder_Draft::MAX_BYTES );
		$copy_audio = Audio_Download::inspect_local_file( $copy, Recorder_Draft::MAX_BYTES );
		if ( ! is_array( $source_audio ) || ! is_array( $copy_audio ) || empty( $source_audio['bytes'] ) || empty( $source_audio['duration'] ) || $source_audio['bytes'] !== $copy_audio['bytes'] ) { return $row; }
		$hash = hash_file( 'sha256', $original );
		if ( ! $hash || ! hash_equals( $hash, (string) hash_file( 'sha256', $copy ) ) ) { return $row; }
		$row['post_id'] = $post->ID;
		$row['draft_title'] = $post->post_title;
		$row['can_reconcile'] = 'complete' !== $receipt['state'];
		$row['fingerprint'] = hash( 'sha256', wp_json_encode( array( $receipt, $post->to_array(), get_post_meta( $post->ID ), $recording->to_array(), $accepted, $hash, $original, $copy, $options['custom_post'] ) ) );
		$row['reason'] = $row['can_reconcile'] ? __( 'One existing draft and its separate audio copy match this recording and attempt. Reconnect the receipt to this draft after reviewing it.', 'paid-membership' ) : __( 'This receipt already points to its confirmed draft. No recovery change is needed.', 'paid-membership' );
		return $row;
	}

	/** Reject symlinked segments and require a bounded existing file under this site's uploads. */
	private static function local_file( $raw, $root ) {
		if ( ! $root || ! is_string( $raw ) || '' === $raw || strlen( $raw ) > 4096 || str_contains( $raw, chr( 0 ) ) ) { return false; }
		$base = untrailingslashit( wp_normalize_path( $root ) ); $path = wp_normalize_path( $raw );
		if ( 0 !== strpos( $path, $base . '/' ) || preg_match( '~(?:^|/)\.\.?(/|$)~', $path ) ) { return false; }
		$walk = $base;
		foreach ( explode( '/', substr( $path, strlen( $base ) + 1 ) ) as $segment ) {
			$walk .= '/' . $segment;
			if ( '' === $segment || is_link( $walk ) ) { return false; }
		}
		$resolved = realpath( $raw );
		return $resolved && wp_normalize_path( $resolved ) === $path && is_file( $resolved ) && filesize( $resolved ) > 0 && filesize( $resolved ) <= Recorder_Draft::MAX_BYTES ? $resolved : false;
	}

	/** Change only the receipt; never insert a post, copy/delete media or modify an offer. */
	public static function reconcile( $owner, $attachment, $fingerprint, $nonce, $confirmed ) {
		$owner = self::id( $owner ); $attachment = self::id( $attachment );
		if ( ! current_user_can( 'manage_options' ) || ! $owner || ! $attachment || true !== $confirmed || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_recorder_reconcile_' . $owner . '_' . $attachment ) || ! is_string( $fingerprint ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $fingerprint ) ) { return self::error(); }
		$key = Recorder_Draft::RECEIPT_PREFIX . $owner . '_' . $attachment;
		$review = self::inspect( $owner, $attachment );
		if ( is_wp_error( $review ) || ! $review['can_reconcile'] || ! hash_equals( $review['fingerprint'], $fingerprint ) ) { return self::error(); }
		$old = $review['snapshot'];
		// CAS binds the write to this inspected receipt and rejects intervening database writes.
		$new = $old; $new['state'] = 'complete'; $new['post_id'] = $review['post_id']; $new['reconciled_at'] = time(); $new['reconciled_by'] = get_current_user_id();
		global $wpdb;
		$changed = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", maybe_serialize( $new ), $key, maybe_serialize( $old ) ) );
		wp_cache_delete( $key, 'options' ); wp_cache_delete( 'alloptions', 'options' );
		if ( 1 !== $changed ) { return self::error(); }
		return array( 'post_id' => $review['post_id'] );
	}

	private static function state_label( $state ) {
		switch ( $state ) {
			case 'creating': return __( 'Started', 'paid-membership' );
			case 'interrupted': return __( 'Interrupted', 'paid-membership' );
			case 'complete': return __( 'Connected', 'paid-membership' );
			default: return __( 'Unavailable', 'paid-membership' );
		}
	}

	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot review recorded draft recovery.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
		Content_Workspace::private_headers();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only administrator selection, with object permission checks in review().
		$data = wp_unslash( $_GET );
		$owner = self::id( $data['owner'] ?? 0 ); $attachment = self::id( $data['attachment'] ?? 0 );
		echo '<div class="wrap"><h1>' . esc_html__( 'Recorded draft recovery', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Review a retained attempt and reconnect one verified existing draft. Original recordings, copies, prices, access and publishing status remain unchanged.', 'paid-membership' ) . '</p>';
		if ( $owner && $attachment ) {
			$review = self::review( $owner, $attachment );
			if ( is_wp_error( $review ) ) { echo '<div class="notice notice-warning inline"><p>' . esc_html( $review->get_error_message() ) . '</p></div>'; }
			else {
				echo '<section class="card" style="max-width:760px"><h2>' . esc_html( $review['title'] ) . '</h2><p>' . esc_html( self::state_label( $review['state'] ) ) . '</p><p>' . esc_html( $review['reason'] ) . '</p>';
				if ( $review['post_id'] ) {
					/* translators: 1: Existing draft title, 2: Existing draft ID. */
					echo '<p>' . esc_html( sprintf( __( 'Existing draft: %1$s (#%2$d).', 'paid-membership' ), $review['draft_title'], $review['post_id'] ) ) . '</p><p><a class="button" href="' . esc_url( get_edit_post_link( $review['post_id'], 'raw' ) ) . '">' . esc_html__( 'Review existing draft', 'paid-membership' ) . '</a></p>';
				}
				if ( $review['can_reconcile'] ) {
					echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwpm_recorder_reconcile"><input type="hidden" name="owner" value="' . esc_attr( $owner ) . '"><input type="hidden" name="attachment" value="' . esc_attr( $attachment ) . '"><input type="hidden" name="fingerprint" value="' . esc_attr( $review['fingerprint'] ) . '">';
					wp_nonce_field( 'vwpm_recorder_reconcile_' . $owner . '_' . $attachment, 'vwpm_reconcile_nonce' );
					echo '<p><label><input type="checkbox" name="confirm" value="1" required> ' . esc_html__( 'Reconnect this receipt to the existing draft. Do not create or publish content, change offers or remove media.', 'paid-membership' ) . '</label></p><p><button class="button button-primary" type="submit">' . esc_html__( 'Reconnect existing draft', 'paid-membership' ) . '</button></p></form>';
				}
				echo '</section>';
			}
		}
		echo '<h2>' . esc_html__( 'Find an attempt', 'paid-membership' ) . '</h2><form method="get"><input type="hidden" name="page" value="vwpm-recorder-recovery"><p><label>' . esc_html__( 'Creator user ID', 'paid-membership' ) . ' <input type="number" min="1" name="owner" required value="' . esc_attr( $owner ?: '' ) . '"></label> <label>' . esc_html__( 'Recording attachment ID', 'paid-membership' ) . ' <input type="number" min="1" name="attachment" required value="' . esc_attr( $attachment ?: '' ) . '"></label> <button class="button" type="submit">' . esc_html__( 'Review attempt', 'paid-membership' ) . '</button></p></form>';
		$page = self::attempts( isset( $data['before'] ) ? self::id( $data['before'] ) : 0 );
		if ( ! is_wp_error( $page ) ) {
			echo '<h2>' . esc_html__( 'Recent retained attempts', 'paid-membership' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Creator user ID', 'paid-membership' ) . '</th><th>' . esc_html__( 'Recording attachment ID', 'paid-membership' ) . '</th><th>' . esc_html__( 'Status', 'paid-membership' ) . '</th><th>' . esc_html__( 'Review', 'paid-membership' ) . '</th></tr></thead><tbody>';
			foreach ( $page['items'] as $item ) { echo '<tr><td>' . esc_html( $item['owner'] ) . '</td><td>' . esc_html( $item['attachment'] ) . '</td><td>' . esc_html( self::state_label( $item['state'] ) ) . '</td><td><a href="' . esc_url( self::url( $item['owner'], $item['attachment'] ) ) . '">' . esc_html__( 'Review attempt', 'paid-membership' ) . '</a></td></tr>'; }
			if ( ! $page['items'] ) { echo '<tr><td colspan="4">' . esc_html__( 'No retained attempts are shown on this page.', 'paid-membership' ) . '</td></tr>'; }
			echo '</tbody></table>';
			if ( $page['next'] ) { echo '<p><a class="button" href="' . esc_url( add_query_arg( 'before', $page['next'], self::url() ) ) . '">' . esc_html__( 'Older attempts', 'paid-membership' ) . '</a></p>'; }
		}
		echo '<p>' . esc_html__( 'Missing, changed, published, trashed or ambiguous drafts remain retained for manual review. This screen does not reset attempts or retry copies.', 'paid-membership' ) . '</p></div>';
	}

	public static function request() {
		Content_Workspace::private_headers();
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot review recorded draft recovery.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( esc_html__( 'Use the recovery review form.', 'paid-membership' ), '', array( 'response' => 405 ) ); }
		$data = wp_unslash( $_POST );
		$result = self::reconcile( $data['owner'] ?? 0, $data['attachment'] ?? 0, $data['fingerprint'] ?? null, $data['vwpm_reconcile_nonce'] ?? null, '1' === ( $data['confirm'] ?? null ) );
		if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 409 ) ); }
		wp_safe_redirect( self::url( $data['owner'], $data['attachment'] ) ); exit;
	}
}
