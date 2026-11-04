<?php
/** Shared frontend object and publication policy. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Content_Policy {
	/** Frontend seller access does not grant editing arbitrary WordPress objects. */
	public static function editable( $post, $options ) {
		if ( ! $post instanceof \WP_Post || ! is_user_logged_in() ) { return false; }
		$raw = is_string( $options['postTypesPaid'] ?? null ) ? $options['postTypesPaid'] : '';
		$raw .= ',' . ( is_string( $options['postTypesEdit'] ?? null ) ? $options['postTypesEdit'] : '' );
		$types = array_map( 'trim', explode( ',', $raw ) );
		return in_array( $post->post_type, $types, true ) && \VWpaidMembership::rolesUser( $options['rolesSeller'] ?? '', wp_get_current_user() ) && ( (int) $post->post_author === get_current_user_id() || current_user_can( 'manage_options' ) );
	}

	/** Use the supplying plugin's publication policy, including Gallery capabilities. */
	public static function can_publish( $post, $options ) {
		if ( ! self::editable( $post, $options ) ) { return false; }
		if ( current_user_can( 'manage_options' ) ) { return true; }
		if ( class_exists( '\VWpictureGallery' ) ) {
			$gallery = \VWpictureGallery::getOptions();
			if ( $post->post_type === ( $gallery['custom_post'] ?? 'picture' ) ) {
				return \VWpictureGallery::hasPriviledge( $gallery['publishList'] ?? '' ) && class_exists( '\VideoWhisper\PictureGallery\Upload_Service' ) && \VideoWhisper\PictureGallery\Upload_Service::can_publish_type();
			}
		}
		if ( class_exists( '\VWvideoShare' ) ) {
			$video = \VWvideoShare::getOptions();
			if ( $post->post_type === ( $video['custom_post'] ?? 'video' ) ) { return (bool) \VWvideoShare::hasPriviledge( $video['publishList'] ?? '' ); }
		}
		if ( $post->post_type === ( $options['custom_post'] ?? 'download' ) ) { return (bool) \VWpaidMembership::hasPriviledge( $options['publishList'] ?? '' ); }
		$type = get_post_type_object( $post->post_type );
		return $type && current_user_can( $type->cap->publish_posts );
	}

	/** Moderated sellers can submit for review, but cannot publish by forging a form. */
	public static function edit_status( $post, $requested, $options ) {
		if ( ! is_string( $requested ) || ! in_array( $requested, array( 'publish', 'pending', 'private', 'draft', 'trash' ), true ) ) { return $post->post_status; }
		if ( 'publish' === $requested && ! self::can_publish( $post, $options ) ) { return 'publish' === $post->post_status ? 'publish' : 'pending'; }
		return $requested;
	}

	/** Approved moderated media must use its supplying plugin's review workflow. */
	public static function edit_details( $post, $options ) {
		return self::editable( $post, $options ) && ( 'publish' !== $post->post_status || self::can_publish( $post, $options ) );
	}

	/** Public activity must never summarize a hidden, passworded or foreign object. */
	public static function announceable( $post, $options ) {
		return self::editable( $post, $options ) && (int) $post->post_author === get_current_user_id() && Content_Cards::public_summary( $post, $options );
	}

	/** Native visibility is independent from commerce and collection permissions. */
	public static function download_visible( $post, $options ) {
		if ( ! $post instanceof \WP_Post || $post->post_type !== ( $options['custom_post'] ?? 'download' ) ) { return false; }
		$owner = self::editable( $post, $options );
		$taxonomy = $options['custom_taxonomy'] ?? '';
		if ( $taxonomy && taxonomy_exists( $taxonomy ) && has_term( 'unpublished', $taxonomy, $post ) && ! $owner && ! current_user_can( 'edit_post', $post->ID ) ) { return false; }
		if ( post_password_required( $post ) && ! $owner && ! current_user_can( 'edit_post', $post->ID ) ) { return false; }
		return ( 'publish' === $post->post_status && is_post_publicly_viewable( $post ) ) || $owner || current_user_can( 'read_post', $post->ID );
	}
}
