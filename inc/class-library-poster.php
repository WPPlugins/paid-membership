<?php
/** Explicitly published, independent previews for subscription-library cards. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Library_Poster {

	const META_KEY = '_vwpm_library_poster_v1';
	const MAX_BYTES = 12582912;
	const MAX_PIXELS = 20000000;
	private static $errors = array();

	public static function register() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ), 10, 2 );
		add_action( 'save_post', array( __CLASS__, 'save_post' ), 30, 3 );
		add_filter( 'redirect_post_location', array( __CLASS__, 'redirect' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	private static function id( $id ) {
		return ( is_int( $id ) || is_string( $id ) ) && preg_match( '/\A[1-9][0-9]*\z/', (string) $id ) && (string) (int) $id === (string) $id ? (int) $id : 0;
	}

	private static function error() {
		return new \WP_Error( 'vwpm_public_preview', __( 'The public preview could not be saved. Choose an independent JPEG or PNG featured image and try again.', 'paid-membership' ) );
	}

	private static function editable( $post ) {
		if ( ! $post instanceof \WP_Post || ! get_current_user_id() || in_array( $post->post_type, array( 'attachment', 'revision' ), true ) ) { return false; }
		$options = \VWpaidMembership::getOptions();
		$types = ( is_string( $options['postTypesPaid'] ?? null ) ? $options['postTypesPaid'] : '' ) . ',' . ( is_string( $options['postTypesEdit'] ?? null ) ? $options['postTypesEdit'] : '' );
		return in_array( $post->post_type, array_map( 'trim', explode( ',', $types ) ), true ) && ( current_user_can( 'edit_post', $post->ID ) || Content_Policy::edit_details( $post, $options ) );
	}

	/** No directory creation or remote/attachment-URL filters on a read. */
	private static function uploads() {
		$uploads = wp_get_upload_dir();
		if ( ! is_array( $uploads ) || ! empty( $uploads['error'] ) || ! is_string( $uploads['basedir'] ?? null ) || strlen( $uploads['basedir'] ) > 4096 || str_contains( $uploads['basedir'], chr( 0 ) ) || ! is_string( $uploads['baseurl'] ?? null ) || strlen( $uploads['baseurl'] ) > 4096 || str_contains( $uploads['baseurl'], chr( 0 ) ) ) { return false; }
		$root = realpath( $uploads['basedir'] );
		$url = wp_parse_url( $uploads['baseurl'] ); $home = wp_parse_url( home_url( '/' ) );
		if ( ! $root || ! is_dir( $root ) || ! is_array( $url ) || ! is_array( $home ) || ! in_array( $url['scheme'] ?? '', array( 'http', 'https' ), true ) || strtolower( $url['host'] ?? '' ) !== strtolower( $home['host'] ?? '' ) || ( $url['scheme'] ?? '' ) !== ( $home['scheme'] ?? '' ) || (int) ( $url['port'] ?? ( 'https' === $url['scheme'] ? 443 : 80 ) ) !== (int) ( $home['port'] ?? ( 'https' === ( $home['scheme'] ?? '' ) ? 443 : 80 ) ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['query'] ) || isset( $url['fragment'] ) || preg_match( '~(?:\\\\|\x00|(?:^|/)\.\.?(/|$)|%(?:2e|2f|5c))~i', $url['path'] ?? '' ) ) { return false; }
		return array( 'root' => untrailingslashit( wp_normalize_path( $root ) ), 'url' => untrailingslashit( $uploads['baseurl'] ) );
	}

	private static function canonical( $path ) {
		if ( ! is_string( $path ) || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) ) { return false; }
		$real = realpath( $path );
		return $real && is_file( $real ) ? wp_normalize_path( $real ) : false;
	}

	/** Explicit promotion cannot reuse a known body original or Gallery-owned attachment. */
	private static function independent( $post, $attachment, $source, $uploads ) {
		if ( metadata_exists( 'post', $attachment->ID, '_vwpg_attachment_owner' ) ) { return false; }
		$sources = array( $source );
		$metadata = wp_get_attachment_metadata( $attachment->ID );
		if ( is_array( $metadata ) && ! empty( $metadata['original_image'] ) ) {
			if ( ! is_string( $metadata['original_image'] ) || basename( $metadata['original_image'] ) !== $metadata['original_image'] ) { return false; }
			$original = self::canonical( dirname( $source ) . '/' . $metadata['original_image'] );
			if ( $original ) { $sources[] = $original; }
		}
		foreach ( array( 'picture-source-file', 'video-source-file', 'download-source-file' ) as $key ) {
			$body = get_post_meta( $post->ID, $key, true );
			if ( $body && ! is_string( $body ) ) { return false; }
			$body_path = self::canonical( $body );
			// Recognize a direct uploads URL only for equality checks; never fetch or publish that URL.
			if ( ! $body_path && is_string( $body ) && 0 === strpos( $body, $uploads['url'] . '/' ) ) {
				$relative = wp_parse_url( substr( $body, strlen( $uploads['url'] ) ), PHP_URL_PATH );
				$body_path = is_string( $relative ) ? self::canonical( $uploads['root'] . '/' . ltrim( rawurldecode( $relative ), '/' ) ) : false;
			}
			if ( $body_path && in_array( $body_path, $sources, true ) ) { return false; }
		}
		$media = get_post_meta( $post->ID, '_vwpg_media', true );
		if ( $media ) {
			if ( ! is_array( $media ) ) { return false; }
			$options = get_option( 'VWpictureGalleryOptions' );
			$managed = is_array( $options ) && is_string( $options['uploadsPath'] ?? null ) && strlen( $options['uploadsPath'] ) <= 4096 && ! str_contains( $options['uploadsPath'], chr( 0 ) ) ? realpath( $options['uploadsPath'] ) : false;
			$roots = array( 'uploads' => $uploads['root'], 'managed' => $managed ? wp_normalize_path( $managed ) : false );
			foreach ( array( 'original', 'master' ) as $key ) {
				$record = $media[ $key ] ?? null;
				if ( ! is_array( $record ) || ! is_string( $record['root'] ?? null ) || empty( $roots[ $record['root'] ] ) || ! is_string( $record['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $roots[ $record['root'] ] ), $record['root_id'] ) || ! is_string( $record['path'] ?? null ) || preg_match( '~(^/|\\\\|(^|/)\.\.?(?:/|$)|\x00)~', $record['path'] ) ) { return false; }
				if ( in_array( self::canonical( $roots[ $record['root'] ] . '/' . $record['path'] ), $sources, true ) ) { return false; }
			}
		}
		return true;
	}

	private static function featured( $post, $uploads ) {
		$id = self::id( get_post_meta( $post->ID, '_thumbnail_id', true ) );
		$attachment = $id ? get_post( $id ) : null;
		$attached = $id ? get_post_meta( $id, '_wp_attached_file', true ) : null;
		if ( ! is_string( $attached ) || strlen( $attached ) > 4096 || str_contains( $attached, chr( 0 ) ) ) { return false; }
		$source = $attachment instanceof \WP_Post && 'attachment' === $attachment->post_type ? self::canonical( get_attached_file( $id, true ) ) : false;
		if ( ! $source || 0 !== strpos( $source, $uploads['root'] . '/' ) || 0 === strpos( $source, $uploads['root'] . '/vwpm-public-previews/' ) || ! self::independent( $post, $attachment, $source, $uploads ) ) { return false; }
		return array( 'attachment' => $attachment, 'source' => $source );
	}

	/** Validate only our small public derivative; never decode/hash a private original. */
	public static function resolve( $post_id ) {
		$id = self::id( $post_id ); $post = $id ? get_post( $id ) : null;
		$record = $id ? get_post_meta( $id, self::META_KEY, true ) : null;
		if ( ! $post instanceof \WP_Post || ! is_array( $record ) || 1 !== ( $record['v'] ?? null ) || 'independent_public_preview' !== ( $record['purpose'] ?? null ) || ! self::id( $record['approved_by'] ?? null ) || ! is_int( $record['approved_at'] ?? null ) || $record['approved_at'] < 1 || get_current_blog_id() !== ( $record['site_id'] ?? null ) || $id !== ( $record['post_id'] ?? null ) || ! self::id( $record['attachment_id'] ?? null ) || $record['attachment_id'] !== self::id( get_post_meta( $id, '_thumbnail_id', true ) ) || ! is_string( $record['sha256'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $record['sha256'] ) || ! is_int( $record['width'] ?? null ) || ! is_int( $record['height'] ?? null ) || $record['width'] < 1 || $record['height'] < 1 || $record['width'] > 480 || $record['height'] > 270 || 'image/jpeg' !== ( $record['mime'] ?? null ) ) { return false; }
		$uploads = self::uploads();
		if ( ! $uploads || ! is_string( $record['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $uploads['root'] ), $record['root_id'] ) || ! is_string( $record['file'] ?? null ) || ! preg_match( '/\Avwpm-public-previews\/site-' . get_current_blog_id() . '\/post-' . $id . '-' . $record['attachment_id'] . '-[a-f0-9-]{36}\.jpg\z/', $record['file'] ) ) { return false; }
		$featured = self::featured( $post, $uploads );
		if ( ! $featured || ! is_string( $record['source_path_sha256'] ?? null ) || ! hash_equals( $record['source_path_sha256'], hash( 'sha256', $featured['source'] ) ) ) { return false; }
		$path = self::canonical( $uploads['root'] . '/' . $record['file'] );
		if ( ! $path || $path !== $uploads['root'] . '/' . $record['file'] || filesize( $path ) > 1048576 || ! hash_equals( $record['sha256'], hash_file( 'sha256', $path ) ) ) { return false; }
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A damaged public image falls back to the placeholder.
		$size = @getimagesize( $path );
		if ( ! $size || $size[0] !== $record['width'] || $size[1] !== $record['height'] || ( $size['mime'] ?? '' ) !== $record['mime'] ) { return false; }
		return array( 'url' => $uploads['url'] . '/' . $record['file'], 'width' => $record['width'], 'height' => $record['height'] );
	}

	/** Only an explicit authorized save publishes a new, separate public image. */
	public static function set( $post_id, $approved, $nonce ) {
		$actor = get_current_user_id(); $site = get_current_blog_id();
		$id = self::id( $post_id ); $post = $id ? get_post( $id ) : null;
		if ( ! is_bool( $approved ) || ! self::editable( $post ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_library_poster_' . $id ) || $actor !== get_current_user_id() || $site !== get_current_blog_id() ) { return self::error(); }
		if ( ! $approved ) { delete_post_meta( $id, self::META_KEY ); return true; }
		$uploads = self::uploads();
		$featured = $uploads ? self::featured( $post, $uploads ) : false;
		if ( ! $featured || ( (int) $featured['attachment']->post_author !== $actor && ! current_user_can( 'edit_post', $featured['attachment']->ID ) ) ) { return self::error(); }
		$source = $featured['source'];
		if ( filesize( $source ) > self::MAX_BYTES || ! is_readable( $source ) ) { return self::error(); }
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- User-selected malformed images return a generic error.
		$size = @getimagesize( $source );
		if ( ! $size || ! in_array( $size['mime'] ?? '', array( 'image/jpeg', 'image/png', 'image/webp' ), true ) || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS ) { return self::error(); }
		$before = get_post_meta( $id, self::META_KEY, true ); $source_hash = hash_file( 'sha256', $source );
		if ( is_array( $before ) && is_string( $before['source_sha256'] ?? null ) && hash_equals( $before['source_sha256'], $source_hash ) && self::resolve( $id ) ) { return true; }
		if ( is_multisite() && ! get_site_option( 'upload_space_check_disabled' ) && get_upload_space_available() < 1048576 ) { return self::error(); }
		$folder = $uploads['root'] . '/vwpm-public-previews/site-' . $site;
		if ( ! wp_mkdir_p( $folder ) || wp_normalize_path( realpath( $folder ) ) !== $folder ) { return self::error(); }
		$file = 'vwpm-public-previews/site-' . $site . '/post-' . $id . '-' . $featured['attachment']->ID . '-' . wp_generate_uuid4() . '.jpg';
		$target = $uploads['root'] . '/' . $file;
		if ( file_exists( $target ) ) { return self::error(); }
		$committed = false;
		try {
			$editor = wp_get_image_editor( $source );
			$resize = $size[0] > 480 || $size[1] > 270;
			if ( is_wp_error( $editor ) || ( $resize && is_wp_error( $editor->resize( 480, 270, false ) ) ) || is_wp_error( $editor->set_quality( 82 ) ) ) { return self::error(); }
			$saved = $editor->save( $target, 'image/jpeg' );
			if ( is_wp_error( $saved ) || self::canonical( $saved['path'] ?? '' ) !== $target || ! is_file( $target ) || filesize( $target ) > 1048576 ) { return self::error(); }
			if ( is_multisite() ) { clean_dirsize_cache( $target ); }
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Validate newly created bytes before recording approval.
			$output = @getimagesize( $target );
			if ( ! $output || 'image/jpeg' !== ( $output['mime'] ?? '' ) || $output[0] < 1 || $output[1] < 1 || $output[0] > 480 || $output[1] > 270 || $actor !== get_current_user_id() || $site !== get_current_blog_id() || ! self::editable( get_post( $id ) ) || (int) $featured['attachment']->ID !== self::id( get_post_meta( $id, '_thumbnail_id', true ) ) || ! hash_equals( $source_hash, hash_file( 'sha256', $source ) ) || ! self::independent( get_post( $id ), $featured['attachment'], $source, $uploads ) ) { return self::error(); }
			$record = array( 'v' => 1, 'site_id' => $site, 'post_id' => $id, 'attachment_id' => (int) $featured['attachment']->ID, 'file' => $file, 'root_id' => hash( 'sha256', $uploads['root'] ), 'source_path_sha256' => hash( 'sha256', $source ), 'source_sha256' => $source_hash, 'sha256' => hash_file( 'sha256', $target ), 'width' => $output[0], 'height' => $output[1], 'mime' => 'image/jpeg', 'approved_by' => $actor, 'approved_at' => time(), 'purpose' => 'independent_public_preview' );
			$exists = metadata_exists( 'post', $id, self::META_KEY );
			if ( $actor !== get_current_user_id() || $site !== get_current_blog_id() ) { return self::error(); }
			$committed = $exists ? false !== update_post_meta( $id, self::META_KEY, $record, $before ) : false !== add_post_meta( $id, self::META_KEY, $record, true );
			return $committed ? true : self::error();
		} catch ( \Throwable $error ) { return self::error(); }
		finally {
			// Only this operation's unique derivative is disposable; originals/shared previews are retained.
			if ( ! $committed && is_file( $target ) && self::canonical( $target ) === $target ) { wp_delete_file( $target ); if ( is_multisite() ) { clean_dirsize_cache( $target ); } }
		}
	}

	public static function form( $post, $context = 'frontend' ) {
		if ( ! self::editable( $post ) ) { return ''; }
		return '<div class="vwpm-public-preview"><input type="hidden" name="vwpm_library_poster_form" value="' . esc_attr( $context ) . '"><input type="hidden" name="vwpm_library_poster_nonce" value="' . esc_attr( wp_create_nonce( 'vwpm_library_poster_' . $post->ID ) ) . '"><label><input type="checkbox" name="vwpm_library_poster" value="1"' . checked( (bool) self::resolve( $post->ID ), true, false ) . '> ' . esc_html__( 'Show a public preview in subscription libraries', 'paid-membership' ) . '</label><p class="description">' . esc_html__( 'Choose an independent promotional featured image. Saving this option publishes a small copy that anyone with its link can view. Do not use private content as the featured image.', 'paid-membership' ) . '</p><p class="description">' . esc_html__( 'Turning this off stops using the preview in new cards. Previously shared or cached copies may remain public.', 'paid-membership' ) . '</p></div>';
	}

	/** Called after the frontend editor has finished its authorized featured-image upload. */
	public static function frontend_save( $post_id, $data ) {
		if ( ! is_array( $data ) || ! isset( $data['vwpm_library_poster_form'] ) ) { return true; }
		if ( 'frontend' !== $data['vwpm_library_poster_form'] || ( isset( $data['vwpm_library_poster'] ) && '1' !== $data['vwpm_library_poster'] ) ) { return self::error(); }
		return self::set( $post_id, isset( $data['vwpm_library_poster'] ), $data['vwpm_library_poster_nonce'] ?? '' );
	}

	public static function add_meta_box( $type, $post ) {
		if ( self::editable( $post ) ) { add_meta_box( 'vwpm-library-poster', __( 'Public preview', 'paid-membership' ), array( __CLASS__, 'meta_box' ), $type, 'side' ); }
	}

	public static function meta_box( $post ) { echo self::form( $post, 'native' ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- All dynamic fields escaped in form(). */ }

	public static function save_post( $post_id, $post, $update ) {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! isset( $_POST['vwpm_library_poster_form'] ) || ! is_string( $_POST['vwpm_library_poster_form'] ) || 'native' !== wp_unslash( $_POST['vwpm_library_poster_form'] ) ) { return; }
		// The native editor needs its own object capability in addition to the common setter.
		$nonce = isset( $_POST['vwpm_library_poster_nonce'] ) && is_string( $_POST['vwpm_library_poster_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vwpm_library_poster_nonce'] ) ) : '';
		$valid = ! isset( $_POST['vwpm_library_poster'] ) || ( is_string( $_POST['vwpm_library_poster'] ) && '1' === wp_unslash( $_POST['vwpm_library_poster'] ) );
		$result = $valid && current_user_can( 'edit_post', $post_id ) ? self::set( $post_id, isset( $_POST['vwpm_library_poster'] ), $nonce ) : self::error();
		if ( is_wp_error( $result ) ) { self::$errors[ $post_id ] = true; }
	}

	public static function redirect( $location, $post_id ) { return isset( self::$errors[ $post_id ] ) ? add_query_arg( 'vwpm_preview_error', '1', $location ) : $location; }

	public static function notice() {
		$screen = get_current_screen();
		$id = isset( $_GET['post'] ) && is_string( $_GET['post'] ) ? self::id( wp_unslash( $_GET['post'] ) ) : 0;
		if ( $screen && 'post' === $screen->base && isset( $_GET['vwpm_preview_error'] ) && '1' === $_GET['vwpm_preview_error'] && $id && current_user_can( 'edit_post', $id ) ) { echo '<div class="notice notice-error"><p>' . esc_html( self::error()->get_error_message() ) . '</p></div>'; }
	}
}
