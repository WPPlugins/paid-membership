<?php
/** Local full-audio delivery; public promotional samples retain their separate contract. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Audio_Delivery {

	public static function boot() {
		add_action( 'admin_post_vwpm_full_audio', array( __CLASS__, 'serve' ) );
		add_action( 'admin_post_nopriv_vwpm_full_audio', array( __CLASS__, 'serve' ) );
		add_filter( 'videowhisper_download_url_v1', array( __CLASS__, 'download_url' ), 10, 3 );
		add_filter( 'videowhisper_download_markup_v1', array( __CLASS__, 'markup' ), 10, 3 );
		add_filter( 'videowhisper_reader_media_v1', array( __CLASS__, 'reader_descriptor' ), 10, 2 );
	}

	public static function enabled() {
		$o = Content_Access::options();
		return '1' === ( $o['audioFullPlayer'] ?? '0' );
	}

	/** Mirror the complete native page decision without rendering, views or purchase side effects. */
	public static function authorized( $post, $download = false ) {
		if ( ! $post instanceof \WP_Post || $post->post_password ) { return false; }
        $review = metadata_exists( 'post', $post->ID, '_vwpm_private_origin_v1' ) && Content_Access::actor() && in_array( $post->post_status, array( 'draft', 'pending', 'private' ), true ) && current_user_can( 'edit_post', $post->ID ) && current_user_can( 'read_post', $post->ID );
        if ( 'publish' !== $post->post_status && ! $review ) { return false; }
        // Native free guest downloads remain public by policy; inline listening and memory still require a signed-in actor.
        if ( ! Content_Access::actor() && ! ( $download && ! is_user_logged_in() && metadata_exists( 'post', $post->ID, '_vwpm_private_origin_v1' ) ) ) { return false; }
		$o = Content_Access::options();
		if ( ( ! self::enabled() && ! $review && ! ( $download && metadata_exists( 'post', $post->ID, '_vwpm_private_origin_v1' ) ) ) || empty( $o['downloads'] ) || ! is_string( $o['watchList'] ?? null ) || ! is_string( $o['custom_taxonomy'] ?? null ) || ! taxonomy_exists( $o['custom_taxonomy'] ) ) { return false; }
		try {
			if ( ! Content_Policy::download_visible( $post, $o ) || true !== \VWpaidMembership::can_read_protected_post( $post->ID ) ) { return false; }
			$terms = wp_get_post_terms( $post->ID, $o['custom_taxonomy'] );
			if ( is_wp_error( $terms ) || ! is_array( $terms ) ) { return false; }
			$names = array(); $allowed = (bool) \VWpaidMembership::hasPriviledge( $o['watchList'] );
			foreach ( $terms as $term ) { if ( ! $term instanceof \WP_Term ) { return false; } $names[] = $term->name; }
			if ( ! empty( $o['role_collection'] ) ) {
				foreach ( $names as &$name ) { $name = strtolower( trim( $name ) ); } unset( $name );
				foreach ( $names as $name ) {
					if ( get_role( $name ) ) { $allowed = false; if ( \VWpaidMembership::hasRole( $name ) ) { $allowed = true; break; } }
				}
			}
			if ( in_array( 'free', $names, true ) ) { $allowed = true; }
			if ( in_array( 'registered', $names, true ) ) { $allowed = is_user_logged_in(); }
			if ( in_array( 'unpublished', $names, true ) || ! $allowed ) { return false; }
			// Native download_page() applies paid channels in addition to shortcode restrictions.
			if ( ! empty( $o['vwls_channel'] ) ) {
				foreach ( $terms as $term ) {
					$channel = get_page_by_path( $term->slug, OBJECT, 'channel' );
					if ( $channel && ( ! is_callable( array( '\\VWliveStreaming', 'userPaidAccess' ) ) || ! \VWliveStreaming::userPaidAccess( get_current_user_id(), $channel->ID ) ) ) { return false; }
				}
			}
			return true;
		} catch ( \Throwable $error ) { return false; }
	}

	/** Server-only local source; never serialize this result to a client. */
	public static function source( $post, $download = false ) {
		if ( ! self::authorized( $post, $download ) ) { return false; }
		$metadata = Audio_Download::descriptor( $post->ID );
		$path = get_post_meta( $post->ID, 'download-source-file', true );
		$o = Content_Access::options(); $root = $o['uploadsPath'] ?? null;
		if ( ! $metadata || ! is_string( $path ) || ! is_string( $root ) || strlen( $path ) > 4096 || strlen( $root ) > 4096 || str_contains( $path . $root, chr( 0 ) ) || wp_is_stream( $path ) || wp_is_stream( $root ) ) { return false; }
		$real = realpath( $path ); $base = realpath( $root ); $private = $real ? \VideoWhisper\Media\Private_Origin_V1::file( $real, (int) $post->post_author ) : false;
		if ( ! $real || ( ! $private && ! $base ) || ( ! \VideoWhisper\Media\Private_Origin_V1::file( $real, (int) $post->post_author ) && ! str_starts_with( wp_normalize_path( $real ), trailingslashit( wp_normalize_path( $base ) ) . (int) $post->post_author . '/' ) ) || ! is_file( $real ) || ! is_readable( $real ) ) { return false; }
		clearstatcache( true, $real ); $stat = @stat( $real ); // A concurrently removed file is unavailable; do not expose a local path in a warning.
		if ( ! is_array( $stat ) || $stat['size'] !== $metadata['bytes'] ) { return false; }
		$identity = array_intersect_key( $stat, array_flip( array( 'dev', 'ino', 'size', 'mtime', 'ctime' ) ) );
		$key = hash( 'sha256', wp_json_encode( array( 1, get_current_blog_id(), $post->ID, (int) $post->post_author, $real, $identity, $metadata ) ) );
		return array( 'path' => $real, 'stat' => $identity, 'metadata' => $metadata, 'key' => $key );
	}

	private static function nonce( $id, $key ) { return wp_create_nonce( 'vwpm_audio_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id . '_' . $key ); }

	public static function url( $post, $source, $download = false ) {
		return add_query_arg( array( 'action' => 'vwpm_full_audio', 'post_id' => $post->ID, 'media_key' => $source['key'], 'nonce' => self::nonce( $post->ID, $source['key'] ), 'download' => $download ? '1' : '0' ), admin_url( 'admin-post.php' ) );
	}

	public static function download_url( $url, $post, $options ) {
		$source = self::source( $post, true );
		return $source ? self::url( $post, $source, true ) : ( metadata_exists( 'post', $post->ID, '_vwpm_private_origin_v1' ) ? '' : $url );
	}

	public static function markup( $html, $post, $options ) {
		if ( ! is_string( $html ) || ! is_singular() || (int) get_queried_object_id() !== (int) $post->ID || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return $html; }
		$source = self::source( $post ); if ( ! $source ) { return $html; }
		return '<section class="vwpm-full-audio" data-reader-player="' . esc_attr( $post->ID ) . '" data-reader-kind="audio" data-reader-marker="' . esc_attr( Reader_State::marker( $post->ID, $source['key'] ) ) . '"><h3>' . esc_html__( 'Listen to the full audio', 'paid-membership' ) . '</h3><audio controls preload="none" src="' . esc_url( self::url( $post, $source ) ) . '" aria-label="' . esc_attr__( 'Full audio', 'paid-membership' ) . '"></audio></section>' . $html;
	}

	/** No path, original/sample URL or entitlement snapshot is included in reader state. */
	public static function reader_descriptor( $value, $post ) {
        if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) { return $value; }
		$source = self::source( $post );
		return $source ? array( 'v' => 1, 'kind' => 'audio', 'provider' => 'paid-membership', 'key' => $source['key'], 'duration' => $source['metadata']['duration'] ) : $value;
	}

	/** Single-range support. Multiple/unknown units are deliberately ignored; HEAD ignores Range. */
	public static function range( $header, $size, $method = 'GET', $if_range = '' ) {
		$full = array( 'status' => 200, 'start' => 0, 'length' => $size );
		if ( 'GET' !== $method || '' !== $if_range || '' === $header ) { return $full; }
		if ( ! is_string( $header ) || strlen( $header ) > 256 ) { return array( 'status' => 400 ); }
		if ( ! str_starts_with( $header, 'bytes=' ) || str_contains( $header, ',' ) ) { return $full; }
		if ( ! preg_match( '/^bytes=([0-9]*)-([0-9]*)$/D', $header, $m ) || ( '' === $m[1] && '' === $m[2] ) ) { return array( 'status' => 400 ); }
		$number = static function ( $value ) { $value = ltrim( $value, '0' ); return strlen( $value ) > 10 ? PHP_INT_MAX : (int) $value; };
		if ( '' === $m[1] ) {
			$suffix = $number( $m[2] ); if ( 0 === $suffix ) { return array( 'status' => 416 ); }
			$start = max( 0, $size - $suffix ); $end = $size - 1;
		} else {
			$start = $number( $m[1] ); $end = '' === $m[2] ? $size - 1 : $number( $m[2] );
			if ( $start >= $size ) { return array( 'status' => 416 ); }
			if ( $start > $end ) { return array( 'status' => 400 ); }
			$end = min( $end, $size - 1 );
		}
		return array( 'status' => 206, 'start' => $start, 'length' => $end - $start + 1 );
	}

	private static function stop( $status, $method ) {
        if ( ! \VideoWhisper\Media\Private_Origin_V1::discard_output() || headers_sent() ) { exit; }
		status_header( $status ); header( 'Content-Type: text/plain; charset=UTF-8' );
		if ( 'HEAD' !== $method ) { echo esc_html__( 'This audio is unavailable. Return to the item and check your access.', 'paid-membership' ); }
		exit;
	}

	/** GET/HEAD is read-only; possession of the URL never substitutes for the current native grant. */
	public static function serve() {
        if ( headers_sent() ) { exit; }
		Content_Workspace::private_headers();
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
		header( 'X-Content-Type-Options: nosniff' ); header( 'Referrer-Policy: same-origin' ); header( 'Cross-Origin-Resource-Policy: same-origin' );
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) { header( 'Allow: GET, HEAD' ); self::stop( 405, $method ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Exact current-session/site/object/source nonce verified below; GET is read-only.
		$fields = wp_unslash( $_GET ); $id = Content_Access::id( $fields['post_id'] ?? null );
		if ( ! $id || ! is_string( $fields['media_key'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $fields['media_key'] ) || ! is_string( $fields['nonce'] ?? null ) || ! in_array( $fields['download'] ?? '', array( '0', '1' ), true ) || ! wp_verify_nonce( $fields['nonce'], 'vwpm_audio_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id . '_' . $fields['media_key'] ) ) { self::stop( 403, $method ); }
		$post = get_post( $id ); $source = self::source( $post, '1' === $fields['download'] );
		if ( ! $source || ! hash_equals( $source['key'], $fields['media_key'] ) ) { self::stop( 403, $method ); }
		$range = isset( $_SERVER['HTTP_RANGE'] ) && is_string( $_SERVER['HTTP_RANGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ) : '';
		$if_range = isset( $_SERVER['HTTP_IF_RANGE'] ) && is_string( $_SERVER['HTTP_IF_RANGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_RANGE'] ) ) : '';
		$r = self::range( $range, $source['metadata']['bytes'], $method, $if_range );
		if ( 416 === $r['status'] ) { header( 'Content-Range: bytes */' . $source['metadata']['bytes'] ); }
		if ( $r['status'] >= 400 ) { self::stop( $r['status'], $method ); }
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Local canonical creator-owned media only; bounded reads, never URL wrappers.
		$stream = @fopen( $source['path'], 'rb' ); // Fail closed without a path-bearing warning if the file disappears after validation.
		if ( false === $stream ) { self::stop( 403, $method ); }
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fread,WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- WP_Filesystem has no seekable read stream; confined local audio is read in bounded chunks rather than loading up to 512 MB into memory.
		$stat = fstat( $stream );
		if ( ! is_array( $stat ) || array_intersect_key( $stat, $source['stat'] ) !== $source['stat'] || 0 !== fseek( $stream, $r['start'] ) ) { fclose( $stream ); self::stop( 403, $method ); }
		if ( ! \VideoWhisper\Media\Private_Origin_V1::discard_output() || headers_sent() ) { fclose( $stream ); exit; } // Stop if a host buffer cannot be removed.
		// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Byte-range offsets/length describe the uncompressed media; this fixed setting is request-local only.
		ini_set( 'zlib.output_compression', 'Off' );
		status_header( $r['status'] ); header( 'Content-Type: ' . $source['metadata']['mime'] ); header( 'Accept-Ranges: bytes' ); header( 'Content-Length: ' . $r['length'] );
		if ( 206 === $r['status'] ) { header( 'Content-Range: bytes ' . $r['start'] . '-' . ( $r['start'] + $r['length'] - 1 ) . '/' . $source['metadata']['bytes'] ); }
		$extension = strtolower( $source['metadata']['format'] );
		header( 'Content-Disposition: ' . ( '1' === $fields['download'] ? 'attachment' : 'inline' ) . '; filename="audio-' . $id . '.' . $extension . '"' );
		if ( 'HEAD' !== $method ) {
			$left = $r['length'];
			while ( $left > 0 && ! feof( $stream ) && ! connection_aborted() ) {
				$chunk = fread( $stream, min( 65536, $left ) ); if ( false === $chunk || '' === $chunk ) { break; }
				$left -= strlen( $chunk ); echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Verified audio bytes, exact audio MIME and nosniff; not HTML.
			}
		}
		fclose( $stream ); exit;
		// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fread,WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	}
}
Audio_Delivery::boot();
