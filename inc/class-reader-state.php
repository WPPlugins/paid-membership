<?php
/** Explicit bookmarks and opt-in private playback state; never an entitlement store. */
namespace VideoWhisper\PaidContent;
use VideoWhisper\Playback\Memory_V1;
if ( ! defined( 'ABSPATH' ) ) { exit; }
// Let an older companion plugin load its unconditional declaration first.
// Activation can load this file after plugins_loaded has already fired.
if ( did_action( 'plugins_loaded' ) ) {
	require_once __DIR__ . '/class-playback-memory-v1.php';
} else {
	add_action(
		'plugins_loaded',
		static function () {
			require_once __DIR__ . '/class-playback-memory-v1.php';
		},
		-100
	);
}
final class Reader_State {
	const LIMIT = Memory_V1::LIMIT;
	const AUDIO_ACTION = 'vwpm_audio_memory';
	public static function boot() {
		add_action( 'wp_ajax_vwpm_reader', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_post_vwpm_reader', array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_' . self::AUDIO_ACTION, array( __CLASS__, 'audio_ajax' ) );
		add_action( 'admin_post_' . self::AUDIO_ACTION, array( __CLASS__, 'audio_post' ) );
		add_shortcode( 'videowhisper_saved_content', array( __CLASS__, 'library' ) );
		add_filter( 'the_content', array( __CLASS__, 'detail' ), 1001 );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'page_assets' ), 21 );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
	}
	private static function nonce( $id ) { return wp_create_nonce( 'vwpm_reader_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id ); }
	public static function enabled( $kind = 'video' ) { return Memory_V1::enabled( $kind ); }
	/** DOM binding only; never substitutes for the request nonce or native media authorizer. */
	public static function marker( $id, $key ) { return wp_create_nonce( 'vwpm_reader_media_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id . '_' . $key ); }
	public static function saved( $id ) { return metadata_exists( 'user', get_current_user_id(), Memory_V1::key( 'saved', $id ) ); }
	public static function media( $post ) {
		if ( ! Content_Access::actor() ) { return false; }
		$verdict = Content_Access::verdict( $post ); if ( 'restricted' === $verdict ) { return false; }
		/** Full-media providers supply an opaque identity, not a media URL or an access snapshot. */
		try { $m = apply_filters( 'videowhisper_reader_media_v1', null, $post ); } catch ( \Throwable $error ) { return false; }
		if ( ! is_array( $m ) || 1 !== ( $m['v'] ?? null ) || ! is_string( $m['kind'] ?? null ) || ! is_string( $m['provider'] ?? null ) || ! is_string( $m['key'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $m['key'] ) || ! is_int( $m['duration'] ?? null ) || $m['duration'] < 1 || $m['duration'] > 604800 ) { return false; }
		if ( 'audio' === $m['kind'] && 'paid-membership' === $m['provider'] ) {
			$native = Audio_Delivery::reader_descriptor( null, $post );
			if ( ! is_array( $native ) || $native['key'] !== $m['key'] || $native['duration'] !== $m['duration'] ) { return false; }
		} elseif ( 'video' !== $m['kind'] || 'video-share-vod' !== $m['provider'] || 'allowed' !== $verdict ) { return false; }
		return array_intersect_key( $m, array_flip( array( 'v', 'kind', 'provider', 'key', 'duration' ) ) );
	}
	public static function state( $id ) {
		$id = Content_Access::id( $id ); if ( ! $id || ! Content_Access::actor() ) { return self::error( 'permission' ); }
		$post = get_post( $id ); $state = array( 'actor_id' => get_current_user_id(), 'site_id' => get_current_blog_id(), 'saved' => self::saved( $id ), 'enabled' => self::enabled(), 'generation' => Memory_V1::generation(), 'media' => null, 'progress' => null );
		if ( ! Content_Access::summary( $post ) || ( ! self::enabled() && ! self::enabled( 'audio' ) ) ) { return $state; }
		$media = self::media( $post ); if ( ! $media ) { return $state; }
		$state['enabled'] = self::enabled( $media['kind'] ); if ( ! $state['enabled'] ) { return $state; }
		$state['media'] = $media;
		$state['progress'] = Memory_V1::position( $id, $media );
		return $state;
	}
	private static function error( $key ) {
		$m = array( 'permission' => __( 'Sign in and reload this page before changing saved content.', 'paid-membership' ), 'input' => __( 'Choose a valid saved-content action and item.', 'paid-membership' ), 'unavailable' => __( 'This item is not currently available for that action.', 'paid-membership' ), 'disabled' => __( 'Enable playback memory before saving a position.', 'paid-membership' ), 'capacity' => __( 'You have reached the limit of 500 entries for this list. Remove an entry or clear playback positions before adding another.', 'paid-membership' ), 'media' => __( 'Playback changed or access could not be confirmed. Reload the item before saving a position.', 'paid-membership' ), 'busy' => __( 'Another saved-content change is in progress. Please try again shortly.', 'paid-membership' ), 'save' => __( 'The change could not be saved. Reload this page and try again.', 'paid-membership' ) );
		return new \WP_Error( 'vwpm_reader_' . $key, $m[ $key ] );
	}
	/** Input is unslashed. The current session, site and object nonce select the only writable owner. */
	public static function request( $fields ) {
		$id = is_array( $fields ) ? Content_Access::id( $fields['post_id'] ?? null, true ) : null;
		$op = $fields['op'] ?? null;
		if ( null === $id || ! Content_Access::actor() || ! is_string( $fields['nonce'] ?? null ) || ! wp_verify_nonce( $fields['nonce'], 'vwpm_reader_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id ) ) { return self::error( 'permission' ); }
		if ( ! is_string( $op ) || ! in_array( $op, array( 'state', 'saved', 'preference', 'progress', 'reset', 'clear_progress' ), true ) || ( in_array( $op, array( 'preference', 'clear_progress' ), true ) ? 0 !== $id : 0 === $id ) ) { return self::error( 'input' ); }
		if ( 'state' === $op ) { return self::state( $id ); }
		$result = Memory_V1::locked( static function () use ( $fields, $id, $op ) { return self::change( $fields, $id, $op ); } );
		return is_wp_error( $result ) && 'busy' === $result->get_error_code() ? self::error( 'busy' ) : $result;
	}
	private static function change( $fields, $id, $op ) {
		if ( 'preference' === $op ) {
			if ( ! in_array( $fields['enabled'] ?? '', array( '', '1' ), true ) ) { return self::error( 'input' ); }
			if ( isset( $fields['audio_preference'] ) && ( '1' !== $fields['audio_preference'] || ! in_array( $fields['audio_enabled'] ?? '', array( '', '1' ), true ) ) ) { return self::error( 'input' ); }
			$enabled = '1' === ( $fields['enabled'] ?? '' );
			$audio = isset( $fields['audio_preference'] ) ? '1' === ( $fields['audio_enabled'] ?? '' ) : self::enabled( 'audio' );
			if ( self::enabled() !== $enabled || self::enabled( 'audio' ) !== $audio || ! metadata_exists( 'user', get_current_user_id(), Memory_V1::key( 'preferences' ) ) ) { if ( ! Memory_V1::write( 'preferences', 0, array( 'enabled' => $enabled, 'audio_enabled' => $audio, 'generation' => wp_generate_uuid4(), 'updated' => time() ) ) ) { return self::error( 'save' ); } }
			return array( 'enabled' => $enabled, 'audio_enabled' => $audio, 'generation' => Memory_V1::generation() );
		}
		if ( in_array( $op, array( 'clear_progress', 'reset' ), true ) ) { if ( ! Memory_V1::write( 'preferences', 0, array( 'enabled' => self::enabled(), 'audio_enabled' => self::enabled( 'audio' ), 'generation' => wp_generate_uuid4(), 'updated' => time() ) ) ) { return self::error( 'save' ); } }
		if ( 'clear_progress' === $op ) { foreach ( Memory_V1::rows( 'progress', 0, 501 ) as $row ) { delete_user_meta( get_current_user_id(), $row['meta_key'] ); } return array( 'cleared' => true, 'generation' => Memory_V1::generation() ); }
		if ( 'reset' === $op ) { delete_user_meta( get_current_user_id(), Memory_V1::key( 'progress', $id ) ); return array( 'reset' => true, 'generation' => Memory_V1::generation() ); }
		if ( 'state' === $op ) { return self::state( $id ); }
		if ( 'saved' === $op ) {
			if ( ! in_array( $fields['saved'] ?? null, array( '0', '1' ), true ) ) { return self::error( 'input' ); }
			if ( '0' === $fields['saved'] ) { delete_user_meta( get_current_user_id(), Memory_V1::key( 'saved', $id ) ); return array( 'saved' => false ); }
			if ( ! Content_Access::summary( get_post( $id ) ) ) { return self::error( 'unavailable' ); }
			if ( ! Memory_V1::room( 'saved', $id ) ) { return self::error( 'capacity' ); }
			if ( ! self::saved( $id ) && ! add_user_meta( get_current_user_id(), Memory_V1::key( 'saved', $id ), wp_slash( wp_json_encode( array( 'v' => 1, 'saved_at' => time() ) ) ), true ) ) { return self::error( 'save' ); }
			return array( 'saved' => true );
		}
		$media = self::media( get_post( $id ) );
		if ( ! $media ) { return self::error( 'media' ); }
		$result = Memory_V1::save( $id, $media, $fields );
		if ( ! is_wp_error( $result ) ) { return $result; }
		$code = $result->get_error_code();
		return self::error( 'stale' === $code ? 'media' : $code );
	}
	public static function ajax() {
		Content_Workspace::private_headers();
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) { wp_send_json_error( array( 'message' => __( 'Use the saved-content controls to make this request.', 'paid-membership' ) ), 405 ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- request() verifies current actor/site/object nonce and authorization.
		$result = self::request( wp_unslash( $_POST ) );
		if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ), 'vwpm_reader_permission' === $result->get_error_code() ? 403 : 400 ); }
		wp_send_json_success( $result );
	}
	public static function handle() {
		Content_Workspace::private_headers();
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) { wp_die( esc_html__( 'Use the saved-content form to make this request.', 'paid-membership' ), '', array( 'response' => 405 ) ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- request() validates before writing; return URL has no authority.
		$fields = wp_unslash( $_POST ); $result = self::request( $fields );
		if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) ); }
		$return = is_string( $fields['return_url'] ?? null ) ? esc_url_raw( $fields['return_url'] ) : '';
		wp_safe_redirect( wp_validate_redirect( $return, self::url() ?: home_url( '/' ) ) ); exit;
	}
	public static function url( $kind = 'saved' ) { $o = Content_Access::options(); $url = Creator_Storefront::page_url( $o['p_videowhisper_content'] ?? 0 ); return $url ? add_query_arg( 'vwpm_library', 'continue' === $kind ? 'continue' : 'saved', $url ) : ''; }
	private static function return_url() {
		$url = is_singular() ? get_permalink( get_queried_object_id() ) : ( self::url() ?: home_url( '/' ) );
		foreach ( array( 'vwpm_creator', 'vwpm_series', 'vwpm_series_page', 'vwpm_reader_page' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Public read-only numeric navigation, strictly validated.
			$id = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? Content_Access::id( wp_unslash( $_GET[ $key ] ) ) : 0;
			if ( $id ) { $url = add_query_arg( $key, $id, $url ); }
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Exact public navigation allowlist.
		if ( isset( $_GET['vwpm_library'] ) && in_array( $_GET['vwpm_library'], array( 'saved', 'continue' ), true ) ) { $url = add_query_arg( 'vwpm_library', sanitize_key( wp_unslash( $_GET['vwpm_library'] ) ), $url ); }
		return $url;
	}
	private static function form_open( $op, $id ) { Content_Workspace::private_headers(); return '<form class="vwpm-reader-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwpm_reader"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="post_id" value="' . esc_attr( $id ) . '"><input type="hidden" name="nonce" value="' . esc_attr( self::nonce( $id ) ) . '"><input type="hidden" name="return_url" value="' . esc_url( self::return_url() ) . '">'; }
	public static function save_button( $id ) {
		if ( ! Content_Access::actor() ) { return ''; }
		self::assets(); $saved = self::saved( $id );
		return self::form_open( 'saved', $id ) . '<input type="hidden" name="saved" value="' . ( $saved ? '0' : '1' ) . '"><button class="ui tiny basic button" type="submit" aria-pressed="' . ( $saved ? 'true' : 'false' ) . '">' . esc_html( $saved ? __( 'Remove from saved', 'paid-membership' ) : __( 'Save for later', 'paid-membership' ) ) . '</button></form>';
	}
	private static function legacy_video_preferences() {
		$id = wp_unique_id( 'vwpm-legacy-video-memory-' );
		$html = self::form_open( 'preference', 0 ) . '<div class="vw-playback-memory-bar"><div class="ui toggle checkbox">';
		$html .= '<input type="checkbox" role="switch" id="' . esc_attr( $id ) . '" name="enabled" value="1"' . checked( self::enabled(), true, false ) . '><label for="' . esc_attr( $id ) . '"><i class="video icon" aria-hidden="true"></i> ' . esc_html__( 'Remember video playback', 'paid-membership' ) . '</label></div>';
		return $html . '<button class="ui tiny button" type="submit">' . esc_html__( 'Save preference', 'paid-membership' ) . '</button></div></form>';
	}

	private static function audio_messages() {
		return array(
			/* translators: %1$s: playback position in hours, minutes and seconds. */
			'resume' => __( 'Resume at %1$s', 'paid-membership' ),
			'reset' => __( 'Clear position', 'paid-membership' ),
			'save' => __( 'Save preference', 'paid-membership' ),
			'enabled' => __( 'Audio playback memory is on.', 'paid-membership' ),
			'disabled' => __( 'Audio playback memory is off.', 'paid-membership' ),
			'cleared' => __( 'This audio item’s saved position was cleared.', 'paid-membership' ),
			'failure' => __( 'Playback memory could not be updated. Reload this audio item and try again.', 'paid-membership' ),
		);
	}

	public static function audio_authorize( $post ) {
		$media = self::media( $post );
		return 'audio' === ( $media['kind'] ?? '' ) ? $media : false;
	}
	public static function audio_ajax() { Memory_V1::dispatch( self::AUDIO_ACTION, array( __CLASS__, 'audio_authorize' ), self::audio_messages() ); }
	public static function audio_post() { Memory_V1::dispatch( self::AUDIO_ACTION, array( __CLASS__, 'audio_authorize' ), self::audio_messages(), false ); }
	private static function audio_assets() {
		$file = dirname( __DIR__ ) . '/paid-membership.php';
		self::assets();
		wp_enqueue_style( 'videowhisper-playback-memory', plugins_url( 'interface/playback-memory.css', $file ), array(), '1.0.0' );
		wp_enqueue_script( 'videowhisper-playback-memory', plugins_url( 'interface/playback-memory.js', $file ), array(), '1.0.0', true );
	}
	public static function audio_controls( $post, $player ) {
		$media = self::audio_authorize( $post );
		if ( ! $media ) { return $player; }
		self::audio_assets();
		return '<div data-vw-memory-player>' . $player . Memory_V1::bar( $post->ID, $media, self::AUDIO_ACTION, __( 'Remember audio playback', 'paid-membership' ), self::audio_messages() ) . '</div>';
	}
	public static function workspace_links() {
		$html = ''; foreach ( array( 'saved' => __( 'Saved for later', 'paid-membership' ), 'continue' => __( 'Continue playing', 'paid-membership' ) ) as $kind => $label ) { $url = self::url( $kind ); if ( $url ) { $html .= '<a class="ui tiny button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>'; } } return $html;
	}
	public static function library( $atts = array() ) {
		Content_Workspace::private_headers(); self::assets();
		if ( ! Content_Access::actor() ) { return '<p>' . esc_html__( 'Sign in to open your saved content.', 'paid-membership' ) . '</p><a class="ui button" href="' . esc_url( wp_login_url( self::return_url() ) ) . '">' . esc_html__( 'Sign in', 'paid-membership' ) . '</a>'; }
		$atts = shortcode_atts( array( 'source' => 'saved' ), is_array( $atts ) ? $atts : array(), 'videowhisper_saved_content' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Exact private workspace presentation choice; current actor remains fixed.
		$requested = isset( $_GET['vwpm_library'] ) && is_string( $_GET['vwpm_library'] ) ? sanitize_key( wp_unslash( $_GET['vwpm_library'] ) ) : $atts['source'];
		$kind = 'continue' === $requested ? 'progress' : 'saved';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Bounded current-user pagination, no actor selector.
		$page = isset( $_GET['vwpm_reader_page'] ) && is_string( $_GET['vwpm_reader_page'] ) ? min( 1000, Content_Access::id( wp_unslash( $_GET['vwpm_reader_page'] ) ) ?: 1 ) : 1;
		$rows = Memory_V1::rows( $kind, ( $page - 1 ) * 12, 13 ); $more = count( $rows ) > 12;
		$html = '<section class="vwpm-reader-library"><h2>' . esc_html( 'saved' === $kind ? __( 'Saved for later', 'paid-membership' ) : __( 'Continue playing', 'paid-membership' ) ) . '</h2><nav>' . Creator_Storefront::navigation() . self::workspace_links() . '</nav>';
		if ( 'progress' === $kind && $rows ) {
			$html .= self::form_open( 'clear_progress', 0 ) . '<button type="submit" class="ui tiny basic button"><i class="trash alternate icon" aria-hidden="true"></i> ' . esc_html__( 'Clear all saved playback positions', 'paid-membership' ) . '</button></form>';
		}
		$html .= '<ul class="vwpm-reader-items">'; $rendered = 0;
		foreach ( array_slice( $rows, 0, 12 ) as $row ) {
			if ( ! preg_match( '/^' . preg_quote( Memory_V1::prefix( $kind . '_' ), '/' ) . '([1-9][0-9]{0,9})$/D', $row['meta_key'], $m ) ) { continue; }
			$id = (int) $m[1]; $post = get_post( $id );
			if ( 'progress' === $kind ) { $state = self::state( $id ); if ( ! $state['progress'] || $state['progress']['completed'] || $state['progress']['position'] < 1 ) { continue; } }
			if ( Content_Access::summary( $post ) ) { $html .= Content_Access::item( $post ); }
			else { $html .= '<li class="vwpm-reader-item"><span>' . esc_html__( 'This saved item is currently unavailable.', 'paid-membership' ) . '</span>' . self::save_button( $id ) . '</li>'; }
			++$rendered;
		}
		if ( ! $rendered ) { $html .= '<li>' . esc_html__( 'No available items on this page. Explore content or try an earlier page.', 'paid-membership' ) . '</li>'; }
		$html .= '</ul><nav aria-label="' . esc_attr__( 'Saved content pages', 'paid-membership' ) . '">';
		$base = 'progress' === $kind ? self::url( 'continue' ) : self::url(); $base = $base ?: get_permalink();
		if ( $page > 1 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_reader_page', $page - 1, $base ) ) . '">' . esc_html__( 'Previous saved items', 'paid-membership' ) . '</a>'; }
		if ( $more ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_reader_page', $page + 1, $base ) ) . '">' . esc_html__( 'More saved items', 'paid-membership' ) . '</a>'; }
		return $html . '</nav></section>';
	}
	public static function detail( $content ) {
		if ( ! is_singular() || ! is_main_query() || ! in_the_loop() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! Content_Access::summary( get_post() ) || ! Content_Access::actor() ) { return $content; }
		$id = get_the_ID();
		$media = class_exists( '\\VideoWhisper\\VideoShareVOD\\Video_Resume' ) ? false : self::media( get_post() );
		if ( 'video' !== ( $media['kind'] ?? '' ) ) { return $content . self::save_button( $id ); }
		self::assets( true );
		$html = '<section class="vwpm-reader-controls" data-reader-post="' . esc_attr( $id ) . '" data-reader-nonce="' . esc_attr( self::nonce( $id ) ) . '" data-reader-media-key="' . esc_attr( $media['key'] ) . '" data-reader-marker="' . esc_attr( self::marker( $id, $media['key'] ) ) . '">';
		$html .= self::save_button( $id ) . self::legacy_video_preferences() . '<div class="vwpm-reader-resume" hidden><button class="ui tiny button vwpm-reader-seek" type="button"></button><button class="ui tiny basic button vwpm-reader-reset" type="button">' . esc_html__( 'Start from the beginning', 'paid-membership' ) . '</button></div>';
		return $content . $html . '<p class="vwpm-reader-feedback" role="status" aria-live="polite"></p></section>';
	}

	public static function headers() {
		$post = get_queried_object();
		if ( Content_Access::actor() && is_singular() && $post instanceof \WP_Post && ( Content_Access::summary( $post ) || has_shortcode( $post->post_content, 'videowhisper_saved_content' ) || has_shortcode( $post->post_content, 'videowhisper_content' ) || has_shortcode( $post->post_content, 'videowhisper_creator_home' ) || has_shortcode( $post->post_content, 'videowhisper_creator_storefront' ) || has_shortcode( $post->post_content, 'videowhisper_series_directory' ) || has_shortcode( $post->post_content, 'videowhisper_series' ) ) ) { Content_Workspace::private_headers(); }
	}
	public static function page_assets() {
		if ( ! is_singular() ) { return; }
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post ) { return; }
		if ( self::audio_authorize( $post ) ) { self::audio_assets(); }
		if ( Content_Access::summary( $post ) || has_shortcode( $post->post_content, 'videowhisper_saved_content' ) || has_shortcode( $post->post_content, 'videowhisper_content' ) || has_shortcode( $post->post_content, 'videowhisper_creator_home' ) ) { self::assets(); }
	}
	public static function assets( $legacy_video = false ) {
		Series::assets(); if ( ! Content_Access::actor() ) { return; }
		$file = dirname( __DIR__ ) . '/paid-membership.php';
		wp_enqueue_style( 'semantic', plugins_url( 'interface/semantic/semantic.min.css', $file ), array(), '2.8.8-vw1' );
		if ( ! $legacy_video ) { return; }
		wp_enqueue_style( 'videowhisper-playback-memory', plugins_url( 'interface/playback-memory.css', $file ), array(), '1.0.0' );
		wp_enqueue_script( 'vwpm-reader', plugins_url( 'interface/reader-state.js', $file ), array(), '4.8.0', true );
		/* translators: %1$s: playback position in hours, minutes and seconds. */
		$resume = __( 'Resume at %1$s', 'paid-membership' );
		wp_localize_script( 'vwpm-reader', 'vwpmReader', array( 'url' => admin_url( 'admin-ajax.php' ), 'actor' => get_current_user_id(), 'site' => get_current_blog_id(), 'resume' => $resume, 'failure' => __( 'Playback memory could not be verified. Reload this item to try again.', 'paid-membership' ), 'saved' => __( 'Position saved privately.', 'paid-membership' ) ) );
	}

	public static function exporter( $items ) { $items['vwpm-reader'] = array( 'exporter_friendly_name' => __( 'MicroPayments saved content and playback positions', 'paid-membership' ), 'callback' => array( __CLASS__, 'export_data' ) ); return $items; }
	public static function eraser( $items ) { $items['vwpm-reader'] = array( 'eraser_friendly_name' => __( 'MicroPayments saved content and playback positions', 'paid-membership' ), 'callback' => array( __CLASS__, 'erase_data' ) ); return $items; }
	/** Invoked by WordPress's authorized personal-data workflow; current site's records only. */
	public static function export_data( $email, $page = 1 ) {
		$user = is_string( $email ) ? get_user_by( 'email', $email ) : false; if ( ! $user ) { return array( 'data' => array(), 'done' => true ); }
		$rows = Memory_V1::rows( '', ( max( 1, (int) $page ) - 1 ) * 25, 26, $user->ID ); $data = array();
		foreach ( array_slice( $rows, 0, 25 ) as $row ) { $data[] = array( 'group_id' => 'vwpm-reader', 'group_label' => __( 'Saved content and playback memory', 'paid-membership' ), 'item_id' => 'vwpm-reader-' . $row['umeta_id'], 'data' => array( array( 'name' => __( 'Record', 'paid-membership' ), 'value' => $row['meta_key'] ), array( 'name' => __( 'Saved state', 'paid-membership' ), 'value' => $row['meta_value'] ) ) ); }
		return array( 'data' => $data, 'done' => count( $rows ) <= 25 );
	}
	public static function erase_data( $email, $page = 1 ) {
		$user = is_string( $email ) ? get_user_by( 'email', $email ) : false; if ( ! $user ) { return array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ); }
		$rows = Memory_V1::rows( '', 0, 26, $user->ID ); $removed = false; $retained = false;
		foreach ( array_slice( $rows, 0, 25 ) as $row ) { if ( delete_user_meta( $user->ID, $row['meta_key'] ) ) { $removed = true; } else { $retained = true; } }
		return array( 'items_removed' => $removed, 'items_retained' => $retained, 'messages' => $retained ? array( __( 'Some saved-content data could not be removed. Please try again.', 'paid-membership' ) ) : array(), 'done' => count( $rows ) <= 25 );
	}
}
