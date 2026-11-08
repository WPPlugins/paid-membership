<?php
/** Public projections are distinct from a provider's permission to consume media. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Content_Access {
	public static function options() { $o = \VWpaidMembership::getOptions(); return is_array( $o ) ? $o : array(); }
	public static function id( $value, $zero = false ) { return ( is_int( $value ) || is_string( $value ) ) && preg_match( $zero ? '/^(?:0|[1-9][0-9]{0,9})$/D' : '/^[1-9][0-9]{0,9}$/D', (string) $value ) ? (int) $value : ( $zero ? null : 0 ); }
	public static function actor() { return is_user_logged_in() && current_user_can( 'read' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ); }
	public static function summary( $post ) {
		if ( ! $post instanceof \WP_Post ) { return false; }
		if ( Series::TYPE === $post->post_type ) { return (bool) Series::public_record( $post ); }
		return in_array( $post->post_type, Content_Catalog::public_types(), true ) && Content_Cards::public_summary( $post, self::options() );
	}
	/** No unknown provider is promoted to an affirmative playback grant. */
	public static function verdict( $post ) {
		if ( ! self::summary( $post ) ) { return 'restricted'; }
		if ( Series::TYPE === $post->post_type ) { return 'allowed'; }
		$v = get_option( 'VWvideoShareOptions', array() ); $p = get_option( 'VWpictureGalleryOptions', array() );
		if ( ! is_array( $v ) || ! is_array( $p ) ) { return 'restricted'; }
		foreach ( array( $v, $p ) as $provider ) { if ( isset( $provider['custom_post'] ) && ( ! is_string( $provider['custom_post'] ) || ! preg_match( '/^[a-z0-9_-]{1,20}$/D', $provider['custom_post'] ) ) ) { return 'restricted'; } }
		$video = 'video' === $post->post_type || $post->post_type === ( $v['custom_post'] ?? 'video' ) || metadata_exists( 'post', $post->ID, 'video-source-file' ) || metadata_exists( 'post', $post->ID, 'video-adaptive' );
		$picture = 'picture' === $post->post_type || $post->post_type === ( $p['custom_post'] ?? 'picture' ) || metadata_exists( 'post', $post->ID, '_vwpg_media' ) || metadata_exists( 'post', $post->ID, 'picture-source-file' );
		if ( $video && $picture ) { return 'restricted'; }
		try {
			if ( $video ) {
				$file = WP_PLUGIN_DIR . '/video-share-vod/video-share-vod.php'; $header = is_readable( $file ) ? get_file_data( $file, array( 'version' => 'Version' ) ) : array();
				if ( ! is_callable( array( '\\VWvideoShare', 'video_access_error' ) ) || version_compare( $header['version'] ?? '0', '3.1.10', '<' ) ) { return 'restricted'; }
				$o = \VWvideoShare::getOptions();
				return is_array( $o ) && is_string( $o['watchList'] ?? null ) && is_string( $o['custom_taxonomy'] ?? null ) && '' === \VWvideoShare::video_access_error( $post, $o ) ? 'allowed' : 'restricted';
			}
			if ( $picture ) { return Library_Gallery_Terms::allowed( $post, $p ) ? 'allowed' : 'restricted'; }
			// Other download/channel/commerce integrations retain their complete native page checks.
			return true === \VWpaidMembership::can_read_protected_post( $post->ID ) ? 'native' : 'restricted';
		} catch ( \Throwable $error ) { return 'restricted'; }
	}
	public static function poster( $post ) { return Series::TYPE === $post->post_type ? Series::cover( $post ) : Library_Poster::resolve( $post->ID ); }
	/** Titles, explicitly approved posters and native item links only; no body/source fallback. */
	public static function item( $post, $series_id = 0, $ordinal = 0 ) {
		if ( ! self::summary( $post ) ) { return '<li class="vwpm-reader-item vwpm-reader-unavailable">' . esc_html__( 'This item is currently unavailable.', 'paid-membership' ) . '</li>'; }
		$poster = self::poster( $post ); $url = get_permalink( $post ); if ( $series_id ) { $url = add_query_arg( 'vwpm_series', $series_id, $url ); }
		$html = '<li class="vwpm-reader-item">';
		if ( $ordinal ) { $html .= '<span class="vwpm-series-ordinal" aria-hidden="true">' . esc_html( $ordinal ) . '</span>'; }
		if ( $poster ) { $html .= '<img src="' . esc_url( $poster['url'] ) . '" width="' . esc_attr( $poster['width'] ) . '" height="' . esc_attr( $poster['height'] ) . '" alt="" loading="lazy" decoding="async">'; }
		$type = get_post_type_object( $post->post_type );
		$html .= '<div class="vwpm-reader-item-body"><small class="vwpm-reader-type">' . esc_html( $type ? $type->labels->singular_name : '' ) . '</small><h3><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>';
		$label = 'restricted' === self::verdict( $post ) ? __( 'View access options', 'paid-membership' ) : __( 'Open item', 'paid-membership' );
		$html .= '<a class="ui tiny button" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		if ( self::actor() ) { $html .= Reader_State::save_button( $post->ID ); }
		return $html . '</div></li>';
	}
}
