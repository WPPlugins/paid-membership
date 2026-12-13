<?php
/** Shared storage and controls for independently authorized, private playback. */
namespace VideoWhisper\Playback;

if ( ! defined( 'ABSPATH' ) ) { exit; }

// Keep the declaration conditional even when PHP precompiles both plugin files.
if ( ! class_exists( Memory_V1::class, false ) ) {

final class Memory_V1 {
	const LIMIT = 500;

	// Keep the original account/site keys so both upgrade orders retain history.
	public static function prefix( $kind = '' ) { return 'vwpm_reader_s' . get_current_blog_id() . '_' . $kind; }
	public static function key( $kind, $id = 0 ) { return self::prefix( $kind ) . ( $id ? '_' . $id : '' ); }

	public static function read( $kind, $id = 0, $user = 0 ) {
		$raw = get_user_meta( $user ?: get_current_user_id(), self::key( $kind, $id ), true );
		$value = is_string( $raw ) && strlen( $raw ) <= 8192 ? json_decode( $raw, true, 12 ) : null;
		return is_array( $value ) && 1 === ( $value['v'] ?? null ) ? $value : array();
	}

	public static function write( $kind, $id, $record, $user = 0 ) {
		return update_user_meta( $user ?: get_current_user_id(), self::key( $kind, $id ), wp_slash( wp_json_encode( array_merge( array( 'v' => 1 ), $record ) ) ) );
	}

	public static function rows( $kind, $offset = 0, $limit = 13, $user = 0 ) {
		global $wpdb;
		if ( ! in_array( $kind, array( 'saved', 'progress', '' ), true ) ) { return array(); }
		$prefix = self::prefix( $kind ? $kind . '_' : '' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded account and site lookup for private history.
		return $wpdb->get_results( $wpdb->prepare( "SELECT umeta_id,meta_key,meta_value FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key LIKE %s ORDER BY umeta_id DESC LIMIT %d OFFSET %d", $user ?: get_current_user_id(), $wpdb->esc_like( $prefix ) . '%', min( self::LIMIT + 1, max( 1, $limit ) ), min( 25000, max( 0, $offset ) ) ), ARRAY_A );
	}

	public static function room( $kind, $id ) {
		return metadata_exists( 'user', get_current_user_id(), self::key( $kind, $id ) ) || count( self::rows( $kind, 0, self::LIMIT ) ) < self::LIMIT;
	}

	public static function generation( $record = null ) {
		$record = $record ?? self::read( 'preferences' );
		return is_string( $record['generation'] ?? null ) && wp_is_uuid( $record['generation'] ) ? $record['generation'] : '';
	}

	public static function enabled( $kind, $record = null ) {
		$record = $record ?? self::read( 'preferences' );
		return in_array( $kind, array( 'video', 'audio' ), true ) && true === ( $record[ 'audio' === $kind ? 'audio_enabled' : 'enabled' ] ?? false ) && '' !== self::generation( $record );
	}

	/** Shared lock also coordinates requests from previous plugin versions. */
	public static function locked( $operation, $user = 0 ) {
		$lock = self::prefix( 'lock_' . ( $user ?: get_current_user_id() ) );
		$value = array( 'token' => wp_generate_uuid4(), 'expires' => time() + 120 );
		$old = get_option( $lock );
		if ( is_array( $old ) && is_int( $old['expires'] ?? null ) && $old['expires'] < time() ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare exact bytes so an expired lock cannot delete a replacement.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND BINARY option_value=BINARY %s", $lock, maybe_serialize( $old ) ) );
			wp_cache_delete( $lock, 'options' );
		}
		if ( ! add_option( $lock, $value, '', false ) ) { return new \WP_Error( 'busy' ); }
		try { return $operation(); }
		finally { if ( get_option( $lock ) === $value ) { delete_option( $lock ); } }
	}

	public static function set_preference( $kind, $enabled, $user = 0, $refresh = false ) {
		$before = self::read( 'preferences', 0, $user );
		if ( ! $refresh && $enabled === self::enabled( $kind, $before ) && self::generation( $before ) ) { return true; }
		$video = 'video' === $kind ? $enabled : self::enabled( 'video', $before );
		$audio = 'audio' === $kind ? $enabled : self::enabled( 'audio', $before );
		return (bool) self::write( 'preferences', 0, array( 'enabled' => $video, 'audio_enabled' => $audio, 'generation' => wp_generate_uuid4(), 'updated' => time() ), $user );
	}

	public static function position( $id, $media ) {
		$p = self::read( 'progress', $id );
		if ( ( $p['media_key'] ?? '' ) !== $media['key'] || ! is_numeric( $p['position'] ?? null ) || ! is_finite( (float) $p['position'] ) || $p['position'] < 0 || $p['position'] > $media['duration'] || ! is_int( $p['updated'] ?? null ) || ! is_bool( $p['completed'] ?? null ) ) { return null; }
		return array_intersect_key( $p, array_flip( array( 'position', 'completed', 'updated' ) ) );
	}

	public static function save( $id, $media, $fields ) {
		if ( ! self::enabled( $media['kind'] ) ) { return new \WP_Error( 'disabled' ); }
		if ( ! is_string( $fields['generation'] ?? null ) || ! hash_equals( self::generation(), $fields['generation'] ) || ! is_string( $fields['media_key'] ?? null ) || ! hash_equals( $media['key'], $fields['media_key'] ) ) { return new \WP_Error( 'stale' ); }
		foreach ( array( 'position', 'duration' ) as $key ) {
			if ( ! is_string( $fields[ $key ] ?? null ) || strlen( $fields[ $key ] ) > 20 || ! preg_match( '/^[0-9]{1,6}(?:\.[0-9]{1,6})?$/D', $fields[ $key ] ) ) { return new \WP_Error( 'input' ); }
		}
		$position = (float) $fields['position'];
		$duration = (float) $fields['duration'];
		$end = min( $duration, $media['duration'] );
		if ( $duration < 1 || abs( $duration - $media['duration'] ) > max( 2, $media['duration'] * .01 ) || $position > $end + 1 ) { return new \WP_Error( 'stale' ); }
		if ( ! self::room( 'progress', $id ) ) { return new \WP_Error( 'capacity' ); }
		$record = array( 'kind' => $media['kind'], 'position' => min( $position, $media['duration'] ), 'duration' => $media['duration'], 'media_key' => $media['key'], 'completed' => $position >= $end - min( 2, $end * .02 ), 'updated' => time() );
		if ( ! self::write( 'progress', $id, $record ) && self::read( 'progress', $id ) !== array_merge( array( 'v' => 1 ), $record ) ) { return new \WP_Error( 'save' ); }
		return array( 'saved' => true, 'completed' => $record['completed'] );
	}

	private static function nonce_action( $action, $id ) { return $action . '_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id; }

	private static function state( $id, $media ) {
		$enabled = self::enabled( $media['kind'] );
		$position = self::position( $id, $media );
		return array( 'enabled' => $enabled, 'generation' => self::generation(), 'media' => $media, 'progress' => $enabled ? $position : null, 'has_position' => null !== $position );
	}

	/** Both providers supply a fresh positive native decision for the selected item. */
	public static function request( $fields, $action, $authorize ) {
		$id = $fields['post_id'] ?? null;
		if ( ! is_string( $id ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $id ) || ! is_string( $fields['nonce'] ?? null ) || ! wp_verify_nonce( $fields['nonce'], self::nonce_action( $action, $id ) ) ) { return new \WP_Error( 'permission' ); }
		$id = (int) $id;
		$op = $fields['op'] ?? 'preference';
		if ( ! in_array( $op, array( 'state', 'preference', 'progress', 'reset' ), true ) ) { return new \WP_Error( 'input' ); }
		$change = static function () use ( $fields, $id, $op, $authorize ) {
			$media = $authorize( get_post( $id ) );
			if ( ! $media ) { return new \WP_Error( 'permission' ); }
			if ( 'state' === $op ) { return self::state( $id, $media ); }
			if ( 'progress' === $op ) { return self::save( $id, $media, $fields ); }
			$remember = $fields['remember'] ?? '';
			if ( 'preference' === $op && ! in_array( $remember, array( '', '1' ), true ) ) { return new \WP_Error( 'input' ); }
			$reset = 'reset' === $op;
			if ( ! self::set_preference( $media['kind'], $reset ? self::enabled( $media['kind'] ) : '1' === $remember, 0, $reset ) ) { return new \WP_Error( 'save' ); }
			if ( $reset && metadata_exists( 'user', get_current_user_id(), self::key( 'progress', $id ) ) && ! delete_user_meta( get_current_user_id(), self::key( 'progress', $id ) ) ) { return new \WP_Error( 'save' ); }
			return self::state( $id, $media );
		};
		return 'state' === $op ? $change() : self::locked( $change );
	}

	public static function private_headers() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard page cache exclusion contract.
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! headers_sent() ) { nocache_headers(); }
	}

	public static function dispatch( $action, $authorize, $messages, $ajax = true ) {
		self::private_headers();
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Scoped session nonce and native authorization are checked in request().
		$fields = 'POST' === $method ? wp_unslash( $_POST ) : array();
		$result = 'POST' === $method ? self::request( $fields, $action, $authorize ) : new \WP_Error( 'method' );
		if ( is_wp_error( $result ) ) {
			$code = $result->get_error_code();
			$status = 'method' === $code ? 405 : ( 'permission' === $code ? 403 : 400 );
			$message = $messages[ $code ] ?? $messages['failure'];
			if ( $ajax ) { wp_send_json_error( array( 'code' => $code, 'message' => $message ), $status ); }
			wp_die( esc_html( $message ), '', array( 'response' => absint( $status ) ) );
		}
		if ( $ajax ) { wp_send_json_success( $result ); }
		wp_safe_redirect( get_permalink( (int) $fields['post_id'] ) ?: home_url( '/' ) );
		exit;
	}

	/** Labels come from the provider's text domain. The fallback is an ordinary POST form. */
	public static function bar( $id, $media, $action, $label, $messages ) {
		$kind = $media['kind'];
		$input = wp_unique_id( $action . '-' );
		$html = '<form class="vw-playback-memory-bar" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-vw-memory="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-media-kind="' . esc_attr( $kind ) . '" data-has-position="' . ( self::position( $id, $media ) ? '1' : '0' ) . '" data-messages="' . esc_attr( wp_json_encode( $messages ) ) . '">';
		$html .= '<input type="hidden" name="action" value="' . esc_attr( $action ) . '"><input type="hidden" name="post_id" value="' . esc_attr( $id ) . '"><input type="hidden" name="nonce" value="' . esc_attr( wp_create_nonce( self::nonce_action( $action, $id ) ) ) . '">';
		$icon = 'audio' === $kind ? 'headphones' : 'video';
		$html .= '<div class="ui toggle checkbox"><input type="checkbox" role="switch" id="' . esc_attr( $input ) . '" name="remember" value="1"' . checked( self::enabled( $kind ), true, false ) . '><label for="' . esc_attr( $input ) . '"><i class="' . esc_attr( $icon ) . ' icon" aria-hidden="true"></i> ' . esc_html( $label ) . '</label></div>';
		$html .= '<button class="ui tiny button" data-memory-submit type="submit">' . esc_html( $messages['save'] ) . '</button>';
		$html .= '<span class="vw-playback-memory-actions" hidden><button class="ui tiny basic button" type="button" data-memory-seek></button><button class="ui tiny basic button" type="button" data-memory-reset>' . esc_html( $messages['reset'] ) . '</button></span><span class="vw-playback-memory-feedback" role="status" aria-live="polite"></span></form>';
		return $html;
	}
}
}
