<?php
/** Audio metadata and deliberately published samples; download commerce is unchanged. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Audio_Download {
	const META_KEY = '_vwpm_audio_metadata_v1';
	const SAMPLE_KEY = '_vwpm_audio_sample_v1';
	const MAX_SOURCE_BYTES = 536870912;
	const MAX_SAMPLE_BYTES = 8388608;
	const MAX_SAMPLE_SECONDS = 60;
	private static $errors = array();
	private static $samples = array();

	public static function boot() {
		add_action( 'added_post_meta', array( __CLASS__, 'source_changed' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'source_changed' ), 10, 4 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'source_changed' ), 10, 4 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ), 10, 2 );
		add_action( 'save_post', array( __CLASS__, 'save_post' ), 45, 3 );
		add_filter( 'redirect_post_location', array( __CLASS__, 'redirect' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'clean_post_cache', array( __CLASS__, 'clear_cache' ) );
		add_filter( 'the_content', array( __CLASS__, 'detail_content' ), 99 );
	}

	public static function clear_cache( $id ) { unset( self::$samples[ get_current_blog_id() . ':' . (int) $id ] ); }

	private static function id( $value ) {
		return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/\A[1-9][0-9]*\z/', (string) $value ) && (string) (int) $value === (string) $value ? (int) $value : 0;
	}

	private static function post( $value ) {
		$id = $value instanceof \WP_Post ? (int) $value->ID : self::id( $value );
		$post = $id ? get_post( $id ) : null;
		$options = \VWpaidMembership::getOptions();
		return $post instanceof \WP_Post && $post->post_type === ( $options['custom_post'] ?? 'download' ) ? $post : false;
	}

	private static function editable( $post ) {
		return $post && get_current_user_id() && ( current_user_can( 'edit_post', $post->ID ) || Content_Policy::edit_details( $post, \VWpaidMembership::getOptions() ) );
	}

	private static function canonical( $path ) {
		if ( ! is_string( $path ) || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) ) { return false; }
		$real = realpath( $path );
		return $real && is_file( $real ) && is_readable( $real ) ? wp_normalize_path( $real ) : false;
	}

	/** Native imports and the recorder adapter use this site's creator-owned directory. */
	private static function source( $post ) {
		$options = \VWpaidMembership::getOptions(); $base = $options['uploadsPath'] ?? '';
		if ( ! is_string( $base ) || strlen( $base ) > 4096 || str_contains( $base, chr( 0 ) ) ) { return false; }
		$root = realpath( $base ); $owner = self::id( $post->post_author );
		$path = self::canonical( get_post_meta( $post->ID, 'download-source-file', true ) );
		if ( ! $owner || ! $path || ( ! \VideoWhisper\Media\Private_Origin_V1::file( $path, $owner ) && ( ! $root || ! str_starts_with( $path, untrailingslashit( wp_normalize_path( $root ) ) . '/' . $owner . '/' ) ) ) ) { return false; }
		$bytes = filesize( $path );
		return $bytes > 0 && $bytes <= self::MAX_SOURCE_BYTES ? array( 'path' => $path, 'bytes' => $bytes, 'mtime' => filemtime( $path ) ) : false;
	}

	private static function formats() {
		return array( 'mp3' => array( 'audio/mpeg', 'MP3' ), 'm4a' => array( 'audio/mp4', 'M4A' ), 'ogg' => array( 'audio/ogg', 'OGG' ), 'opus' => array( 'audio/ogg', 'Opus' ), 'wav' => array( 'audio/wav', 'WAV' ), 'flac' => array( 'audio/flac', 'FLAC' ), 'webm' => array( 'audio/webm', 'WebM' ) );
	}

	/** Server-only reader. Callers must authorize and confine paths before calling. */
	public static function inspect_local_file( $path, $max_bytes = self::MAX_SOURCE_BYTES ) {
		$path = self::canonical( $path );
		if ( ! $path || ! is_int( $max_bytes ) || $max_bytes < 1 || $max_bytes > self::MAX_SOURCE_BYTES ) { return false; }
		$bytes = filesize( $path ); $ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ); $formats = self::formats();
		if ( $bytes < 1 || $bytes > $max_bytes || ! isset( $formats[ $ext ] ) ) { return false; }
		if ( ! function_exists( 'wp_read_audio_metadata' ) ) { require_once ABSPATH . 'wp-admin/includes/media.php'; }
		$raw_audio = false; $raw_video = true; $raw_duration = 0; $raw_format = ''; $raw_codec = '';
		$observer = static function ( $metadata, $file, $format, $raw ) use ( $path, &$raw_audio, &$raw_video, &$raw_duration, &$raw_format, &$raw_codec ) {
			if ( wp_normalize_path( $file ) === $path && is_array( $raw ) ) { $raw_audio = ! empty( $raw['audio'] ); $raw_video = ! empty( $raw['video'] ); $raw_duration = $raw['playtime_seconds'] ?? 0; $raw_format = $raw['fileformat'] ?? ''; $raw_codec = $raw['audio']['dataformat'] ?? ''; }
			return $metadata;
		};
		add_filter( 'wp_read_audio_metadata', $observer, PHP_INT_MAX, 4 );
		try { $metadata = wp_read_audio_metadata( $path ); }
		catch ( \Throwable $error ) { return false; }
		finally { remove_filter( 'wp_read_audio_metadata', $observer, PHP_INT_MAX ); }
		if ( ! $raw_audio || $raw_video || ! is_array( $metadata ) || ! is_numeric( $raw_duration ) || ! is_finite( (float) $raw_duration ) || $raw_duration <= 0 || $raw_duration > 604800 ) { return false; }
		$mime = $metadata['mime_type'] ?? '';
		// Core identifies Ogg Opus with a codec parameter; confirm the actual container/codec.
		if ( 'audio/ogg; codecs=opus' === $mime && 'ogg' === $raw_format && 'opus' === $raw_codec ) { $mime = 'audio/ogg'; }
		$aliases = array( 'audio/x-wav' => 'audio/wav', 'audio/wave' => 'audio/wav', 'audio/x-flac' => 'audio/flac', 'application/ogg' => 'audio/ogg' );
		$mime = $aliases[ $mime ] ?? $mime;
		if ( 'webm' === $ext && 'video/webm' === $mime ) { $mime = 'audio/webm'; }
		if ( $mime !== $formats[ $ext ][0] ) { return false; }
		return array( 'kind' => 'audio', 'duration' => (int) ceil( $raw_duration ), 'bytes' => (int) $bytes, 'format' => $formats[ $ext ][1], 'extension' => $ext, 'mime' => $mime );
	}

	public static function source_changed( $meta_id, $id, $key, $value ) {
		if ( 'download-source-file' === $key ) { self::refresh_metadata( $id ); self::clear_cache( $id ); }
	}

	/** Refresh only during an authorized write; catalog reads never analyze full files. */
	public static function refresh_metadata( $id ) {
		$post = self::post( $id );
		if ( ! self::editable( $post ) ) { return false; }
		$source = self::source( $post );
		$metadata = $source ? self::inspect_local_file( $source['path'] ) : false;
		if ( ! $metadata ) { delete_post_meta( $post->ID, self::META_KEY ); return false; }
		$record = array_merge( $metadata, array( 'v' => 1, 'site_id' => get_current_blog_id(), 'post_id' => (int) $post->ID, 'source_path_sha256' => hash( 'sha256', $source['path'] ), 'mtime' => $source['mtime'] ) );
		update_post_meta( $post->ID, self::META_KEY, $record );
		return true;
	}

	/** Only safe presentation metadata leaves this method; no original path/URL. */
	public static function descriptor( $id ) {
		$post = self::post( $id );
		if ( ! $post || ( ! self::editable( $post ) && ! Content_Cards::public_summary( $post, \VWpaidMembership::getOptions() ) ) ) { return false; }
		$r = get_post_meta( $post->ID, self::META_KEY, true ); $formats = self::formats();
		if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site_id'] ?? null ) || (int) $post->ID !== ( $r['post_id'] ?? null ) || 'audio' !== ( $r['kind'] ?? null ) || ! is_int( $r['duration'] ?? null ) || $r['duration'] < 1 || $r['duration'] > 604800 || ! is_int( $r['bytes'] ?? null ) || $r['bytes'] < 1 || $r['bytes'] > self::MAX_SOURCE_BYTES || ! is_string( $r['extension'] ?? null ) || ! isset( $formats[ $r['extension'] ] ) || ( $r['mime'] ?? '' ) !== $formats[ $r['extension'] ][0] || ( $r['format'] ?? '' ) !== $formats[ $r['extension'] ][1] || ! is_int( $r['mtime'] ?? null ) || ! is_string( $r['source_path_sha256'] ?? null ) ) { return false; }
		$source = self::source( $post );
		if ( ! $source || $source['bytes'] !== $r['bytes'] || $source['mtime'] !== $r['mtime'] || ! hash_equals( $r['source_path_sha256'], hash( 'sha256', $source['path'] ) ) ) { return false; }
		return array_intersect_key( $r, array_flip( array( 'kind', 'duration', 'bytes', 'format', 'mime' ) ) );
	}

	public static function render_metadata( $id ) {
		$d = self::descriptor( $id );
		if ( ! $d ) { return ''; }
		$duration = $d['duration'] >= 3600 ? sprintf( '%d:%02d:%02d', (int) floor( $d['duration'] / 3600 ), (int) floor( $d['duration'] % 3600 / 60 ), $d['duration'] % 60 ) : gmdate( 'i:s', $d['duration'] );
		/* translators: %1$s: audio format, %2$s: formatted duration, %3$s: formatted file size. */
		$label = sprintf( __( '%1$s audio · %2$s · %3$s', 'paid-membership' ), $d['format'], $duration, size_format( $d['bytes'] ) );
		return '<p class="vwpm-audio-metadata">' . esc_html( $label ) . '</p>';
	}

	private static function uploads() {
		$uploads = wp_get_upload_dir();
		if ( ! is_array( $uploads ) || ! empty( $uploads['error'] ) || ! is_string( $uploads['basedir'] ?? null ) || ! is_string( $uploads['baseurl'] ?? null ) || strlen( $uploads['basedir'] ) > 4096 || strlen( $uploads['baseurl'] ) > 4096 || str_contains( $uploads['basedir'] . $uploads['baseurl'], chr( 0 ) ) ) { return false; }
		$root = realpath( $uploads['basedir'] ); $url = wp_parse_url( $uploads['baseurl'] ); $home = wp_parse_url( home_url( '/' ) );
		if ( ! $root || ! is_dir( $root ) || ! is_array( $url ) || ! is_array( $home ) || ! in_array( $url['scheme'] ?? '', array( 'https', 'http' ), true ) || ( $url['scheme'] ?? '' ) !== ( $home['scheme'] ?? '' ) || strtolower( $url['host'] ?? '' ) !== strtolower( $home['host'] ?? '' ) || (int) ( $url['port'] ?? ( 'https' === $url['scheme'] ? 443 : 80 ) ) !== (int) ( $home['port'] ?? ( 'https' === ( $home['scheme'] ?? '' ) ? 443 : 80 ) ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['query'] ) || isset( $url['fragment'] ) || preg_match( '~(?:\\\\|\x00|(?:^|/)\.\.?(/|$)|%(?:2e|2f|5c))~i', $url['path'] ?? '' ) ) { return false; }
		return array( 'root' => untrailingslashit( wp_normalize_path( $root ) ), 'url' => untrailingslashit( $uploads['baseurl'] ) );
	}

	private static function source_identity( $source ) {
		return hash( 'sha256', $source['path'] . '|' . $source['bytes'] . '|' . $source['mtime'] );
	}

	private static function sample_source( $post, $attachment_id, $uploads ) {
		$attachment = get_post( $attachment_id );
		$path = $attachment instanceof \WP_Post && 'attachment' === $attachment->post_type ? self::canonical( get_attached_file( $attachment_id, true ) ) : false;
		if ( ! $path || ! str_starts_with( $path, $uploads['root'] . '/' ) || str_starts_with( $path, $uploads['root'] . '/vwpm-audio-samples/' ) || str_starts_with( $path, $uploads['root'] . '/vwpm-public-previews/' ) ) { return false; }
		$original = self::source( $post );
		if ( ! $original || $path === $original['path'] ) { return false; }
		$bytes = filesize( $path );
		if ( $bytes < 1 || $bytes > self::MAX_SAMPLE_BYTES ) { return false; }
		$hash = hash_file( 'sha256', $path );
		if ( $bytes === $original['bytes'] && hash_equals( $hash, hash_file( 'sha256', $original['path'] ) ) ) { return false; }
		return array( 'path' => $path, 'attachment' => $attachment, 'bytes' => $bytes, 'hash' => $hash, 'original_identity' => self::source_identity( $original ) );
	}

	private static function error() {
		return new \WP_Error( 'vwpm_audio_sample', __( 'The audio sample could not be saved. Choose a separate audio attachment up to 60 seconds and 8 MB, then approve its public use.', 'paid-membership' ) );
	}

	/** Explicit authorized approval publishes a unique copy; original downloads stay retained. */
	public static function set_sample( $post_id, $attachment_id, $approved, $nonce ) {
		$id = self::id( $post_id ); $post = self::post( $id ); $actor = get_current_user_id(); $site = get_current_blog_id();
		if ( ! is_bool( $approved ) || ! self::editable( $post ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_audio_sample_' . $id ) ) { return self::error(); }
		self::clear_cache( $id );
		if ( ! $approved ) { delete_post_meta( $id, self::SAMPLE_KEY ); return true; }
		if ( ! self::refresh_metadata( $id ) ) { return self::error(); }
		$uploads = self::uploads(); $attachment_id = self::id( $attachment_id );
		$source = $uploads && $attachment_id ? self::sample_source( $post, $attachment_id, $uploads ) : false;
		if ( ! $source || ( (int) $source['attachment']->post_author !== $actor && ! current_user_can( 'edit_post', $attachment_id ) ) ) { return self::error(); }
		$metadata = self::inspect_local_file( $source['path'], self::MAX_SAMPLE_BYTES );
		if ( ! $metadata || $metadata['duration'] > self::MAX_SAMPLE_SECONDS ) { return self::error(); }
		$before = get_post_meta( $id, self::SAMPLE_KEY, true );
		if ( is_array( $before ) && $attachment_id === ( $before['attachment_id'] ?? null ) && $source['hash'] === ( $before['sha256'] ?? null ) && self::resolve_sample( $id, true ) ) { return true; }
		if ( is_multisite() && ! get_site_option( 'upload_space_check_disabled' ) && get_upload_space_available() < $source['bytes'] ) { return self::error(); }
		$folder = $uploads['root'] . '/vwpm-audio-samples/site-' . $site;
		if ( ! wp_mkdir_p( $folder ) || wp_normalize_path( realpath( $folder ) ) !== $folder ) { return self::error(); }
		$file = 'vwpm-audio-samples/site-' . $site . '/post-' . $id . '-' . wp_generate_uuid4() . '.' . $metadata['extension'];
		$target = $uploads['root'] . '/' . $file; $committed = false;
		if ( file_exists( $target ) ) { return self::error(); }
		try {
			if ( ! copy( $source['path'], $target ) || ! hash_equals( $source['hash'], hash_file( 'sha256', $target ) ) || $actor !== get_current_user_id() || $site !== get_current_blog_id() || ! self::editable( self::post( $id ) ) ) { return self::error(); }
			$current = self::sample_source( $post, $attachment_id, $uploads );
			if ( ! $current || $source['hash'] !== $current['hash'] || $source['original_identity'] !== $current['original_identity'] ) { return self::error(); }
			$record = array( 'v' => 1, 'site_id' => $site, 'post_id' => $id, 'attachment_id' => $attachment_id, 'file' => $file, 'root_id' => hash( 'sha256', $uploads['root'] ), 'source_path_sha256' => hash( 'sha256', $source['path'] ), 'original_identity' => $source['original_identity'], 'sha256' => $source['hash'], 'bytes' => $source['bytes'], 'extension' => $metadata['extension'], 'mime' => $metadata['mime'], 'duration' => $metadata['duration'], 'approved_by' => $actor, 'approved_at' => time(), 'purpose' => 'independent_public_audio_sample' );
			$committed = metadata_exists( 'post', $id, self::SAMPLE_KEY ) ? false !== update_post_meta( $id, self::SAMPLE_KEY, $record, $before ) : false !== add_post_meta( $id, self::SAMPLE_KEY, $record, true );
			return $committed ? true : self::error();
		} catch ( \Throwable $error ) { return self::error(); }
		finally {
			if ( ! $committed && is_file( $target ) && self::canonical( $target ) === $target ) { wp_delete_file( $target ); }
			if ( is_multisite() && is_file( $target ) ) { clean_dirsize_cache( $target ); }
			self::clear_cache( $id );
		}
	}

	/** Only the immutable bounded copy is hashed; no private-original fallback. */
	public static function resolve_sample( $post_id, $editor = false ) {
		$post = self::post( $post_id );
		if ( ! $post || ( $editor ? ! self::editable( $post ) : ! Content_Cards::public_summary( $post, \VWpaidMembership::getOptions() ) ) ) { return false; }
		$id = (int) $post->ID; $key = get_current_blog_id() . ':' . $id;
		if ( array_key_exists( $key, self::$samples ) ) { return self::$samples[ $key ]; }
		self::$samples[ $key ] = false;
		$r = get_post_meta( $id, self::SAMPLE_KEY, true ); $formats = self::formats();
		if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site_id'] ?? null ) || $id !== ( $r['post_id'] ?? null ) || 'independent_public_audio_sample' !== ( $r['purpose'] ?? null ) || ! self::id( $r['attachment_id'] ?? null ) || ! self::id( $r['approved_by'] ?? null ) || ! is_int( $r['approved_at'] ?? null ) || $r['approved_at'] < 1 || ! is_int( $r['duration'] ?? null ) || $r['duration'] < 1 || $r['duration'] > self::MAX_SAMPLE_SECONDS || ! is_int( $r['bytes'] ?? null ) || $r['bytes'] < 1 || $r['bytes'] > self::MAX_SAMPLE_BYTES || ! is_string( $r['extension'] ?? null ) || ! isset( $formats[ $r['extension'] ] ) || ( $r['mime'] ?? '' ) !== $formats[ $r['extension'] ][0] || ! is_string( $r['sha256'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $r['sha256'] ) ) { return false; }
		$uploads = self::uploads(); $original = self::source( $post );
		if ( ! $uploads || ! $original || ( $r['original_identity'] ?? '' ) !== self::source_identity( $original ) || ! is_string( $r['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $uploads['root'] ), $r['root_id'] ) || ! is_string( $r['file'] ?? null ) || ! preg_match( '/\Avwpm-audio-samples\/site-' . get_current_blog_id() . '\/post-' . $id . '-[a-f0-9-]{36}\.' . preg_quote( $r['extension'], '/' ) . '\z/', $r['file'] ) ) { return false; }
		$path = self::canonical( $uploads['root'] . '/' . $r['file'] );
		if ( ! $path || $path !== $uploads['root'] . '/' . $r['file'] || filesize( $path ) !== $r['bytes'] || ! hash_equals( $r['sha256'], hash_file( 'sha256', $path ) ) ) { return false; }
		return self::$samples[ $key ] = array( 'url' => $uploads['url'] . '/' . $r['file'], 'mime' => $r['mime'], 'duration' => $r['duration'] );
	}

	public static function enqueue_assets() {
		$plugin = dirname( __DIR__ ) . '/paid-membership.php';
		wp_enqueue_style( 'vwpm-audio-download', plugins_url( 'interface/audio-download.css', $plugin ), array(), '4.3.0' );
		wp_enqueue_script( 'vwpm-audio-download', plugins_url( 'interface/audio-download.js', $plugin ), array(), '4.3.0', true );
	}

	public static function render_sample( $post_id ) {
		$post = self::post( $post_id ); $sample = $post ? self::resolve_sample( $post->ID ) : false;
		if ( ! $sample ) { return ''; }
		self::enqueue_assets();
		/* translators: %1$s: content title. */
		$label = sprintf( __( 'Audio sample for %1$s', 'paid-membership' ), get_the_title( $post ) );
		/* translators: %1$s: approved sample duration in minutes and seconds. */
		$sample_label = sprintf( __( 'Public audio sample (%1$s)', 'paid-membership' ), gmdate( 'i:s', $sample['duration'] ) );
		return '<div class="vwpm-audio-sample"><span class="vwpm-audio-sample__label">' . esc_html( $sample_label ) . '</span><audio class="vwpm-audio-sample__player" controls preload="none" aria-label="' . esc_attr( $label ) . '" src="' . esc_url( $sample['url'] ) . '"><a href="' . esc_url( $sample['url'] ) . '">' . esc_html__( 'Open the public audio sample', 'paid-membership' ) . '</a></audio></div>';
	}

	/** Add only public merchandising; never replace the native access or download result. */
	public static function detail_content( $content ) {
		static $rendering = false;
		$options = \VWpaidMembership::getOptions();
		if ( $rendering || ! is_string( $content ) || ! is_main_query() || ! in_the_loop() || ! is_singular( $options['custom_post'] ?? 'download' ) ) { return $content; }
		$post = self::post( get_the_ID() );
		if ( ! $post || ( ! self::editable( $post ) && ! Content_Cards::public_summary( $post, $options ) ) || str_contains( $content, 'data-vwpm-audio-detail="' . $post->ID . '"' ) ) { return $content; }
		$rendering = true;
		try {
			$summary = self::render_metadata( $post ) . self::render_sample( $post );
			return $summary ? '<div class="vwpm-audio-detail" data-vwpm-audio-detail="' . esc_attr( $post->ID ) . '">' . $summary . '</div>' . $content : $content;
		} finally { $rendering = false; }
	}

	public static function form( $post_id, $context = 'frontend' ) {
		$post = self::post( $post_id );
		if ( ! self::editable( $post ) ) { return ''; }
		$record = get_post_meta( $post->ID, self::SAMPLE_KEY, true );
		$attachment = is_array( $record ) ? self::id( $record['attachment_id'] ?? null ) : 0;
		return '<div class="vwpm-audio-settings"><input type="hidden" name="vwpm_audio_form" value="' . esc_attr( $context ) . '"><input type="hidden" name="vwpm_audio_nonce" value="' . esc_attr( wp_create_nonce( 'vwpm_audio_sample_' . $post->ID ) ) . '"><label>' . esc_html__( 'Audio sample attachment ID', 'paid-membership' ) . '<input type="number" min="1" step="1" name="vwpm_audio_attachment" value="' . esc_attr( $attachment ?: '' ) . '"></label><p><label><input type="checkbox" name="vwpm_audio_approved" value="1"' . checked( (bool) $record, true, false ) . '> ' . esc_html__( 'Publish this independent audio sample', 'paid-membership' ) . '</label></p><p class="description">' . esc_html__( 'Choose a separate audio attachment up to 60 seconds and 8 MB. Saving publishes a copy that anyone with its link can play. Do not choose the full paid download.', 'paid-membership' ) . '</p><p class="description">' . esc_html__( 'Turning this off stops new listings from using the sample. Shared or cached copies may remain public.', 'paid-membership' ) . '</p><p class="description">' . esc_html__( 'Saving also refreshes audio duration, format and size from the local download. Existing purchases, access rules and the original file are retained.', 'paid-membership' ) . '</p></div>';
	}

	public static function frontend_save( $post_id, $data ) {
		if ( ! is_array( $data ) || ! isset( $data['vwpm_audio_form'] ) ) { return true; }
		if ( 'frontend' !== $data['vwpm_audio_form'] || ( isset( $data['vwpm_audio_approved'] ) && '1' !== $data['vwpm_audio_approved'] ) ) { return self::error(); }
		$result = self::set_sample( $post_id, $data['vwpm_audio_attachment'] ?? '', isset( $data['vwpm_audio_approved'] ), $data['vwpm_audio_nonce'] ?? '' );
		if ( ! is_wp_error( $result ) ) { self::refresh_metadata( $post_id ); }
		return $result;
	}

	public static function add_meta_box( $type, $post ) {
		if ( self::editable( self::post( $post ) ) ) { add_meta_box( 'vwpm-audio-download', __( 'Audio download and sample', 'paid-membership' ), array( __CLASS__, 'meta_box' ), $type, 'side' ); }
	}

	public static function meta_box( $post ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- All dynamic fields escaped by form().
		echo self::form( $post, 'native' );
	}

	public static function save_post( $id, $post, $update ) {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! isset( $_POST['vwpm_audio_form'] ) || ! is_string( $_POST['vwpm_audio_form'] ) || 'native' !== wp_unslash( $_POST['vwpm_audio_form'] ) ) { return; }
		$nonce = isset( $_POST['vwpm_audio_nonce'] ) && is_string( $_POST['vwpm_audio_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vwpm_audio_nonce'] ) ) : '';
		$attachment = isset( $_POST['vwpm_audio_attachment'] ) && is_string( $_POST['vwpm_audio_attachment'] ) ? wp_unslash( $_POST['vwpm_audio_attachment'] ) : '';
		$valid = ! isset( $_POST['vwpm_audio_approved'] ) || ( is_string( $_POST['vwpm_audio_approved'] ) && '1' === wp_unslash( $_POST['vwpm_audio_approved'] ) );
		$result = $valid && current_user_can( 'edit_post', $id ) ? self::set_sample( $id, $attachment, isset( $_POST['vwpm_audio_approved'] ), $nonce ) : self::error();
		if ( is_wp_error( $result ) ) { self::$errors[ $id ] = true; }
		else { self::refresh_metadata( $id ); }
	}

	public static function redirect( $location, $id ) { return isset( self::$errors[ $id ] ) ? add_query_arg( 'vwpm_audio_error', '1', $location ) : $location; }

	public static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only error display, no state change.
		$id = isset( $_GET['post'] ) && is_string( $_GET['post'] ) ? self::id( wp_unslash( $_GET['post'] ) ) : 0;
		if ( $id && isset( $_GET['vwpm_audio_error'] ) && self::editable( self::post( $id ) ) ) { echo '<div class="notice notice-error"><p>' . esc_html( self::error()->get_error_message() ) . '</p></div>'; }
	}
}
