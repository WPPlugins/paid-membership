<?php
/** Creator-owned curated references; a series never grants access to its items. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Series {
	const TYPE = 'vwpm_series';
	const META = '_vwpm_series_v1';
	const LIMIT = 200;
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_shortcode( 'videowhisper_series', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'videowhisper_series_editor', array( __CLASS__, 'editor' ) );
		add_shortcode( 'videowhisper_series_directory', array( __CLASS__, 'directory_shortcode' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'meta_box' ) );
		add_action( 'admin_post_vwpm_series', array( __CLASS__, 'handle' ) );
		add_filter( 'the_content', array( __CLASS__, 'raw_content' ), 0 );
		add_filter( 'the_content', array( __CLASS__, 'content' ), 20 );
		add_action( 'transition_post_status', array( __CLASS__, 'publication' ), 10, 3 );
		add_filter( 'the_content', array( __CLASS__, 'sequence_navigation' ), 1002 );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'page_assets' ), 20 );
	}
	public static function register() {
		register_post_type( self::TYPE, array( 'labels' => array( 'name' => __( 'Creator series', 'paid-membership' ), 'singular_name' => __( 'Creator series', 'paid-membership' ), 'add_new_item' => __( 'Add creator series', 'paid-membership' ), 'edit_item' => __( 'Edit creator series', 'paid-membership' ) ), 'public' => true, 'show_in_rest' => false, 'show_ui' => true, 'show_in_menu' => 'paid-membership', 'has_archive' => 'creator-series', 'rewrite' => array( 'slug' => 'creator-series' ), 'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => true ) );
	}
	private static function creator() { $t = get_post_type_object( self::TYPE ); return Content_Access::actor() && $t && current_user_can( $t->cap->create_posts ) && Creator_Storefront::eligible( get_current_user_id() ); }
	private static function editable( $post ) { return $post instanceof \WP_Post && self::TYPE === $post->post_type && Content_Access::actor() && current_user_can( 'edit_post', $post->ID ) && ( ( (int) $post->post_author === get_current_user_id() && Creator_Storefront::eligible( get_current_user_id() ) ) || current_user_can( 'manage_options' ) ); }
	private static function query( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor/directory navigation; caller validates the exact ID/keyword.
		if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) { return ''; }
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Reject normalization before the exact caller allowlist.
		$raw = wp_unslash( $_GET[ $key ] ); $clean = sanitize_text_field( $raw ); return strlen( $raw ) <= 160 && $raw === $clean ? $clean : '';
	}
	public static function editor_url( $id = 0 ) { $home = Creator_Storefront::url( get_current_user_id() ); return $home ? add_query_arg( 'vwpm_series_edit', $id ?: 'new', $home ) : add_query_arg( array( 'page' => 'vwpm-series-editor', 'vwpm_series_edit' => $id ?: 'new' ), admin_url( 'admin.php' ) ); }
	public static function workspace_link() { return self::creator() ? '<a href="' . esc_url( self::editor_url() ) . '">' . esc_html__( 'Manage collections and series', 'paid-membership' ) . '</a>' : ''; }
	public static function menu() { if ( self::creator() ) { add_submenu_page( 'paid-membership', __( 'Collections and series', 'paid-membership' ), __( 'Series editor', 'paid-membership' ), 'read', 'vwpm-series-editor', array( __CLASS__, 'screen' ) ); } }
	public static function screen() { echo '<div class="wrap">' . self::editor() . '</div>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- editor() escapes dynamic values.
	public static function meta_box( $post ) { if ( self::editable( $post ) ) { add_meta_box( 'vwpm-series-items', __( 'Items and order', 'paid-membership' ), array( __CLASS__, 'meta_box_html' ), self::TYPE ); } }
	public static function meta_box_html( $post ) { echo '<p>' . esc_html__( 'Use the series editor to choose existing items, their order and an approved cover. Editing this container does not publish, price or grant access to any item.', 'paid-membership' ) . '</p><a class="button" href="' . esc_url( self::editor_url( $post->ID ) ) . '">' . esc_html__( 'Open series editor', 'paid-membership' ) . '</a>'; }
	public static function record( $post ) {
		if ( ! $post instanceof \WP_Post || self::TYPE !== $post->post_type ) { return false; }
		$raw = get_post_meta( $post->ID, self::META, true ); $r = is_string( $raw ) && strlen( $raw ) <= 32768 ? json_decode( $raw, true, 12 ) : null;
		if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site_id'] ?? null ) || (int) $post->post_author !== ( $r['owner_id'] ?? null ) || ! in_array( $r['kind'] ?? '', array( 'series', 'collection' ), true ) || ! in_array( $r['visibility'] ?? '', array( 'draft', 'pending', 'publish' ), true ) || ! is_string( $r['description'] ?? null ) || mb_strlen( $r['description'] ) > 2000 || ! is_array( $r['items'] ?? null ) || count( $r['items'] ) > self::LIMIT || array_values( $r['items'] ) !== $r['items'] || ! is_string( $r['revision'] ?? null ) || ! wp_is_uuid( $r['revision'] ) || null === Content_Access::id( $r['cover_post'] ?? null, true ) ) { return false; }
		foreach ( $r['items'] as $id ) { if ( ! is_int( $id ) || ! Content_Access::id( $id ) ) { return false; } }
		return count( array_unique( $r['items'] ) ) === count( $r['items'] ) ? $r : false;
	}
	public static function public_record( $post ) { $r = self::record( $post ); return $r && 'publish' === $post->post_status && '' === $post->post_password && 'publish' === $r['visibility'] && Creator_Storefront::eligible( (int) $post->post_author ) ? $r : false; }
	public static function cover( $post ) {
		$r = self::public_record( $post ); $item = $r && $r['cover_post'] ? get_post( $r['cover_post'] ) : null;
		return $item && (int) $item->post_author === (int) $post->post_author && in_array( $item->ID, $r['items'], true ) && Content_Access::summary( $item ) ? Library_Poster::resolve( $item->ID ) : false;
	}
	public static function revision( $post ) { return $post instanceof \WP_Post ? hash( 'sha256', wp_json_encode( array( $post->ID, $post->post_author, $post->post_status, $post->post_title, $post->post_modified_gmt, get_post_meta( $post->ID, self::META, true ) ) ) ) : 'new'; }
	private static function error( $key = 'input' ) {
		$messages = array( 'permission' => __( 'You cannot edit this series. Sign in and review your creator permissions.', 'paid-membership' ), 'input' => __( 'Review the series fields, item selection and publication choice.', 'paid-membership' ), 'stale' => __( 'This series changed after the form was opened. Reload it before saving.', 'paid-membership' ), 'items' => __( 'Choose up to 200 distinct items that belong to this creator and are available in their native editor.', 'paid-membership' ), 'cover' => __( 'Choose a published selected item with an approved public library poster, or use no cover.', 'paid-membership' ), 'save' => __( 'The changes were retained where possible, but the series needs review in its editor before publication.', 'paid-membership' ), 'busy' => __( 'Another series change is being saved. Try again after it finishes.', 'paid-membership' ) );
		return new \WP_Error( 'vwpm_series_' . $key, $messages[ $key ] );
	}
	public static function save( $fields ) {
		$id = is_array( $fields ) ? Content_Access::id( $fields['series_id'] ?? null, true ) : null; $post = $id ? get_post( $id ) : null;
		if ( null === $id || ( $id ? ! self::editable( $post ) : ! self::creator() ) || ! is_string( $fields['_wpnonce'] ?? null ) || ! wp_verify_nonce( $fields['_wpnonce'], 'vwpm_series_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id ) ) { return self::error( 'permission' ); }
		if ( ! is_string( $fields['revision'] ?? null ) || ! hash_equals( self::revision( $post ), $fields['revision'] ) ) { return self::error( 'stale' ); }
		foreach ( array( 'title' => 160, 'description' => 2000, 'item_ids' => 2200 ) as $key => $limit ) { if ( ! is_string( $fields[ $key ] ?? null ) || mb_strlen( $fields[ $key ] ) > $limit ) { return self::error(); } }
		if ( '' === trim( $fields['title'] ) || ! in_array( $fields['kind'] ?? '', array( 'series', 'collection' ), true ) || ! in_array( $fields['publication'] ?? '', array( 'draft', 'publish' ), true ) || null === Content_Access::id( $fields['cover_post'] ?? null, true ) ) { return self::error(); }
		$ids = '' === trim( $fields['item_ids'] ) ? array() : array_map( 'trim', explode( ',', $fields['item_ids'] ) );
		if ( count( $ids ) > self::LIMIT || ( 'publish' === $fields['publication'] && ! $ids ) ) { return self::error( 'items' ); }
		$owner = $post ? (int) $post->post_author : get_current_user_id(); $types = Content_Catalog::public_types();
		foreach ( $ids as &$item_id ) {
			$item_id = Content_Access::id( $item_id ); $item = $item_id ? get_post( $item_id ) : null;
			if ( ! $item || (int) $item->post_author !== $owner || ! in_array( $item->post_type, $types, true ) || ! current_user_can( 'edit_post', $item->ID ) || ! in_array( $item->post_status, array( 'publish', 'draft', 'pending', 'private', 'future' ), true ) ) { return self::error( 'items' ); }
		} unset( $item_id );
		if ( count( array_unique( $ids ) ) !== count( $ids ) ) { return self::error( 'items' ); }
		$cover = (int) $fields['cover_post'];
		if ( $cover && ( ! in_array( $cover, $ids, true ) || ! Content_Access::summary( get_post( $cover ) ) || ! Library_Poster::resolve( $cover ) ) ) { return self::error( 'cover' ); }
		if ( $post && metadata_exists( 'post', $id, self::META ) && ! self::record( $post ) ) { return self::error( 'save' ); }
		if ( ! $post ) { $id = wp_insert_post( wp_slash( array( 'post_type' => self::TYPE, 'post_status' => 'draft', 'post_author' => $owner, 'post_title' => sanitize_text_field( $fields['title'] ), 'post_content' => '' ) ), true ); if ( is_wp_error( $id ) || ! $id ) { return self::error( 'save' ); } $post = get_post( $id ); }
		$lock = 'vwpm_series_lock_' . $id; $token = wp_generate_uuid4();
		if ( ! add_option( $lock, $token, '', false ) ) { return self::error( 'busy' ); }
		try {
			$fresh = get_post( $id ); if ( ! self::editable( $fresh ) || ( 'new' !== $fields['revision'] && ! hash_equals( self::revision( $fresh ), $fields['revision'] ) ) ) { return self::error( 'stale' ); }
			$t = get_post_type_object( self::TYPE ); $publication = 'publish' === $fields['publication'] ? ( current_user_can( $t->cap->publish_posts ) ? 'publish' : 'pending' ) : 'draft';
			$r = array( 'v' => 1, 'site_id' => get_current_blog_id(), 'owner_id' => $owner, 'kind' => $fields['kind'], 'visibility' => $publication, 'description' => sanitize_textarea_field( $fields['description'] ), 'items' => $ids, 'cover_post' => $cover, 'revision' => wp_generate_uuid4() );
			$old = get_post_meta( $id, self::META, true ); $json = wp_slash( wp_json_encode( $r ) );
			$saved = metadata_exists( 'post', $id, self::META ) ? update_post_meta( $id, self::META, $json, $old ) : add_post_meta( $id, self::META, $json, true );
			if ( ! $saved ) { return self::error( 'save' ); }
			$updated = wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => sanitize_text_field( $fields['title'] ), 'post_status' => $publication ) ), true );
			return is_wp_error( $updated ) || ! $updated ? self::error( 'save' ) : array( 'post_id' => $id, 'status' => $publication );
		} finally { if ( get_option( $lock ) === $token ) { delete_option( $lock ); } }
	}
	public static function handle() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) { wp_die( esc_html__( 'Use the series form to save changes.', 'paid-membership' ), '', array( 'response' => 405 ) ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- save() verifies the actor/site/object-specific nonce.
		$result = self::save( wp_unslash( $_POST ) );
		if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) ); }
		wp_safe_redirect( self::editor_url( $result['post_id'] ) ); exit;
	}
	public static function assets( $edit = false ) {
		wp_enqueue_style( 'vwpm-reader-series', plugins_url( 'interface/reader-series.css', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.7.0' );
		if ( $edit ) {
			wp_enqueue_script( 'vwpm-series-editor', plugins_url( 'interface/series-editor.js', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.6.0', true );
			wp_localize_script( 'vwpm-series-editor', 'vwpmSeriesEditor', array( 'up' => __( 'Move up', 'paid-membership' ), 'down' => __( 'Move down', 'paid-membership' ), 'remove' => __( 'Remove', 'paid-membership' ), 'none' => __( 'No cover', 'paid-membership' ) ) );
		}
	}
	public static function page_assets() {
		$post = get_queried_object(); if ( ! is_singular() || ! $post instanceof \WP_Post ) { return; }
		if ( self::TYPE === $post->post_type || has_shortcode( $post->post_content, 'videowhisper_creator_home' ) || has_shortcode( $post->post_content, 'videowhisper_series' ) || has_shortcode( $post->post_content, 'videowhisper_series_editor' ) || has_shortcode( $post->post_content, 'videowhisper_series_directory' ) ) { self::assets( '' !== self::query( 'vwpm_series_edit' ) || has_shortcode( $post->post_content, 'videowhisper_series_editor' ) ); }
	}
	public static function headers() {
		$post = get_queried_object();
		if ( is_singular() && $post instanceof \WP_Post && ( '' !== self::query( 'vwpm_series_edit' ) || has_shortcode( $post->post_content, 'videowhisper_series_editor' ) || ( self::TYPE === $post->post_type && is_user_logged_in() ) ) ) { Content_Workspace::private_headers(); }
	}
	public static function render( $post ) {
		$r = self::public_record( $post ); if ( ! $r && self::editable( $post ) ) { $r = self::record( $post ); }
		if ( ! $r ) { return '<p>' . esc_html__( 'This series is currently unavailable.', 'paid-membership' ) . '</p>'; }
		self::assets(); $page = min( 10, Content_Access::id( self::query( 'vwpm_series_page' ) ) ?: 1 ); $offset = ( $page - 1 ) * 20;
		$html = '<section class="vwpm-series"><p class="vwpm-reader-eyebrow">' . esc_html( 'series' === $r['kind'] ? _x( 'Series', 'curated group type', 'paid-membership' ) : _x( 'Collection', 'curated group type', 'paid-membership' ) ) . '</p>';
		$cover = self::cover( $post ); if ( $cover ) { $html .= '<img class="vwpm-series-cover" src="' . esc_url( $cover['url'] ) . '" width="' . esc_attr( $cover['width'] ) . '" height="' . esc_attr( $cover['height'] ) . '" alt="" decoding="async">'; }
		$html .= '<p>' . nl2br( esc_html( $r['description'] ) ) . '</p><p>' . esc_html__( 'Some items may require a separate purchase or an active creator membership.', 'paid-membership' ) . '</p>';
		if ( self::editable( $post ) ) { $html .= '<a class="ui tiny button" href="' . esc_url( self::editor_url( $post->ID ) ) . '">' . esc_html__( 'Edit items and order', 'paid-membership' ) . '</a>'; }
		$html .= '<ol class="vwpm-reader-items" start="' . esc_attr( $offset + 1 ) . '">';
		foreach ( array_slice( $r['items'], $offset, 20 ) as $i => $id ) { $item = get_post( $id ); $html .= $item && (int) $item->post_author === (int) $post->post_author ? Content_Access::item( $item, $post->ID, $offset + $i + 1 ) : Content_Access::item( null ); }
		if ( ! $r['items'] ) { $html .= '<li>' . esc_html__( 'No items have been selected.', 'paid-membership' ) . '</li>'; }
		$html .= '</ol><nav aria-label="' . esc_attr__( 'Series pages', 'paid-membership' ) . '">';
		if ( $page > 1 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_page', $page - 1, get_permalink( $post ) ) ) . '">' . esc_html__( 'Previous items', 'paid-membership' ) . '</a>'; }
		if ( count( $r['items'] ) > $offset + 20 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_page', $page + 1, get_permalink( $post ) ) ) . '">' . esc_html__( 'More items', 'paid-membership' ) . '</a>'; }
		return $html . '</nav></section>';
	}
	public static function raw_content( $content ) { return self::TYPE === get_post_type() ? '' : $content; }
	public static function publication( $new_status, $old_status, $post ) {
		if ( $new_status === $old_status || ! self::editable( $post ) ) { return; }
		$r = self::record( $post ); $type = get_post_type_object( self::TYPE );
		if ( ! $r || ! $type ) { return; }
		$visibility = in_array( $new_status, array( 'publish', 'future' ), true ) ? ( current_user_can( $type->cap->publish_posts ) ? 'publish' : '' ) : ( in_array( $new_status, array( 'draft', 'pending', 'private' ), true ) ? ( 'pending' === $new_status ? 'pending' : 'draft' ) : '' );
		if ( ! $visibility || $visibility === $r['visibility'] ) { return; }
		$old = get_post_meta( $post->ID, self::META, true ); $r['visibility'] = $visibility; $r['revision'] = wp_generate_uuid4();
		update_post_meta( $post->ID, self::META, wp_slash( wp_json_encode( $r ) ), $old );
	}
	public static function content( $content ) { return is_singular( self::TYPE ) && is_main_query() && in_the_loop() && ! is_feed() && ! is_embed() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? self::render( get_post() ) : $content; }
	public static function shortcode( $atts ) { $atts = shortcode_atts( array( 'id' => '' ), is_array( $atts ) ? $atts : array(), 'videowhisper_series' ); return self::render( get_post( Content_Access::id( $atts['id'] ) ) ); }
	public static function directory_shortcode( $atts ) { $atts = shortcode_atts( array( 'creator' => '0' ), is_array( $atts ) ? $atts : array(), 'videowhisper_series_directory' ); $owner = Content_Access::id( $atts['creator'], true ); return null === $owner ? '' : self::directory( $owner ); }
	public static function directory( $owner = 0 ) {
		self::assets(); $page = min( 1000, Content_Access::id( self::query( 'vwpm_series_directory_page' ) ) ?: 1 );
		$args = array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 12, 'paged' => $page, 'orderby' => 'ID', 'order' => 'DESC' ); if ( $owner ) { $args['author'] = $owner; }
		$q = new \WP_Query( $args ); $html = '';
		foreach ( $q->posts as $post ) { if ( self::public_record( $post ) ) { $html .= Content_Access::item( $post ); } }
		if ( ! $html && $page === 1 && (int) $q->max_num_pages <= 1 ) { return ''; }
		if ( ! $html ) { $html = '<li>' . esc_html__( 'No available collections on this page. Try another page.', 'paid-membership' ) . '</li>'; }
		$out = '<section class="vwpm-series-directory"><h3>' . esc_html__( 'Collections and series', 'paid-membership' ) . '</h3><ul class="vwpm-reader-items vwpm-series-grid">' . $html . '</ul>';
		$base = get_permalink(); if ( $owner && Creator_Storefront::url( $owner ) ) { $base = Creator_Storefront::url( $owner ); }
		if ( $page > 1 ) { $out .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_directory_page', $page - 1, $base ) ) . '">' . esc_html__( 'Previous collections', 'paid-membership' ) . '</a>'; }
		if ( $page < (int) $q->max_num_pages ) { $out .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_directory_page', $page + 1, $base ) ) . '">' . esc_html__( 'More collections', 'paid-membership' ) . '</a>'; }
		return $out . '</section>';
	}
	public static function sequence_navigation( $content ) {
		if ( ! is_singular() || ! is_main_query() || ! in_the_loop() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return $content; }
		$id = Content_Access::id( self::query( 'vwpm_series' ) ); $parent = $id ? get_post( $id ) : null; $r = self::public_record( $parent ); $post = get_post();
		if ( ! $r || ! $post || (int) $post->post_author !== (int) $parent->post_author || ! Content_Access::summary( $post ) ) { return $content; }
		$index = array_search( $post->ID, $r['items'], true ); if ( false === $index ) { return $content; }
		$html = '<nav class="vwpm-series-navigation" aria-label="' . esc_attr__( 'Series navigation', 'paid-membership' ) . '"><a class="ui tiny button" href="' . esc_url( get_permalink( $parent ) ) . '">' . esc_html__( 'Back to collection', 'paid-membership' ) . '</a>';
		foreach ( array( -1, 1 ) as $direction ) {
			for ( $i = $index + $direction; isset( $r['items'][ $i ] ); $i += $direction ) {
				$item = get_post( $r['items'][ $i ] ); if ( ! $item || (int) $item->post_author !== (int) $parent->post_author || ! Content_Access::summary( $item ) ) { continue; }
				$html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series', $id, get_permalink( $item ) ) ) . '">' . esc_html( -1 === $direction ? __( 'Previous item', 'paid-membership' ) : __( 'Next item', 'paid-membership' ) ) . '</a>'; break;
			}
		}
		return $content . $html . '</nav>';
	}
	public static function editor() {
		Content_Workspace::private_headers(); self::assets( true );
		$raw_id = self::query( 'vwpm_series_edit' ); $id = 'new' === $raw_id || '' === $raw_id ? 0 : Content_Access::id( $raw_id ); $post = $id ? get_post( $id ) : null;
		if ( ( $id && ! self::editable( $post ) ) || ( ! $id && ! self::creator() ) || ( ! $id && ! in_array( $raw_id, array( '', 'new' ), true ) ) ) { return '<p>' . esc_html( self::error( 'permission' )->get_error_message() ) . '</p>'; }
		$r = $post ? self::record( $post ) : false; if ( $post && metadata_exists( 'post', $id, self::META ) && ! $r ) { return '<p>' . esc_html( self::error( 'save' )->get_error_message() ) . '</p>'; }
		$r = $r ?: array( 'kind' => 'series', 'items' => array(), 'description' => '', 'cover_post' => 0 ); $owner = $post ? (int) $post->post_author : get_current_user_id();
		$html = '<section class="vwpm-series-editor"><h2>' . esc_html__( 'Build a collection or series', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Choose your existing content, arrange the order and review publication. Items retain their own prices, permissions and native playback or download pages.', 'paid-membership' ) . '</p><form class="ui form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwpm_series"><input type="hidden" name="series_id" value="' . esc_attr( $id ) . '"><input type="hidden" name="revision" value="' . esc_attr( self::revision( $post ) ) . '">' . wp_nonce_field( 'vwpm_series_' . get_current_blog_id() . '_' . get_current_user_id() . '_' . $id, '_wpnonce', true, false );
		$html .= '<p><label for="vwpm-series-title">' . esc_html__( 'Title', 'paid-membership' ) . '</label><input id="vwpm-series-title" name="title" maxlength="160" required value="' . esc_attr( $post ? $post->post_title : '' ) . '"></p><p><label for="vwpm-series-kind">' . esc_html__( 'Presentation', 'paid-membership' ) . '</label><select id="vwpm-series-kind" name="kind">';
		foreach ( array( 'series' => _x( 'Series', 'curated group type', 'paid-membership' ), 'collection' => _x( 'Collection', 'curated group type', 'paid-membership' ) ) as $key => $label ) { $html .= '<option value="' . esc_attr( $key ) . '"' . selected( $r['kind'], $key, false ) . '>' . esc_html( $label ) . '</option>'; }
		$html .= '</select></p><p><label for="vwpm-series-description">' . esc_html__( 'Public introduction', 'paid-membership' ) . '</label><textarea id="vwpm-series-description" name="description" rows="3" maxlength="2000">' . esc_textarea( $r['description'] ) . '</textarea></p><h3>' . esc_html__( 'Selected items, in order', 'paid-membership' ) . '</h3><ol class="vwpm-series-selection">';
		foreach ( $r['items'] as $item_id ) { $item = get_post( $item_id ); $label = $item && (int) $item->post_author === $owner && current_user_can( 'edit_post', $item_id ) ? get_the_title( $item ) : __( 'Item unavailable', 'paid-membership' ); $html .= '<li data-series-id="' . esc_attr( $item_id ) . '"><span>' . esc_html( $label ) . '</span></li>'; }
		$html .= '</ol><details class="vwpm-series-id-fallback"><summary>' . esc_html__( 'Edit the item order without JavaScript', 'paid-membership' ) . '</summary><label for="vwpm-series-ids">' . esc_html__( 'Content IDs, separated by commas in the desired order', 'paid-membership' ) . '</label><textarea name="item_ids" id="vwpm-series-ids" rows="2">' . esc_textarea( implode( ',', $r['items'] ) ) . '</textarea></details><p><label for="vwpm-series-cover">' . esc_html__( 'Approved promotional cover', 'paid-membership' ) . '</label><select id="vwpm-series-cover" name="cover_post"><option value="0">' . esc_html__( 'No cover', 'paid-membership' ) . '</option>';
		foreach ( $r['items'] as $item_id ) { $item = get_post( $item_id ); if ( $item && (int) $item->post_author === $owner && Content_Access::summary( $item ) && Library_Poster::resolve( $item_id ) ) { $html .= '<option value="' . esc_attr( $item_id ) . '"' . selected( $r['cover_post'], $item_id, false ) . '>' . esc_html( get_the_title( $item ) ) . '</option>'; } }
		$html .= '</select></p><p><label for="vwpm-series-publication">' . esc_html__( 'Publication', 'paid-membership' ) . '</label><select id="vwpm-series-publication" name="publication"><option value="draft"' . selected( $post && in_array( $post->post_status, array( 'publish', 'pending' ), true ) ? 'publish' : 'draft', 'draft', false ) . '>' . esc_html__( 'Keep as draft', 'paid-membership' ) . '</option><option value="publish"' . selected( $post && in_array( $post->post_status, array( 'publish', 'pending' ), true ) ? 'publish' : 'draft', 'publish', false ) . '>' . esc_html__( 'Publish when permitted, otherwise submit for review', 'paid-membership' ) . '</option></select></p><button class="ui primary button" type="submit">' . esc_html__( 'Save reviewed series', 'paid-membership' ) . '</button></form>';
		if ( $post ) { $html .= '<p><a href="' . esc_url( 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ) ) . '">' . esc_html__( 'View collection page', 'paid-membership' ) . '</a></p>'; }
		$types = Content_Catalog::public_types(); $page = min( 1000, Content_Access::id( self::query( 'vwpm_series_picker_page' ) ) ?: 1 );
		$items = $types ? new \WP_Query( array( 'post_type' => $types, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'author' => $owner, 'posts_per_page' => 20, 'paged' => $page, 'orderby' => 'ID', 'order' => 'DESC' ) ) : null;
		$html .= '<h3>' . esc_html__( 'Choose existing content', 'paid-membership' ) . '</h3><p>' . esc_html__( 'Save your current order before changing picker pages. The picker shows twenty items per page. Publication does not expose draft or private item titles to visitors. Hidden items remain anonymous placeholders until available.', 'paid-membership' ) . '</p><ul class="vwpm-series-picker">';
		foreach ( $items ? $items->posts : array() as $item ) { if ( ! current_user_can( 'edit_post', $item->ID ) ) { continue; } $approved = Content_Access::summary( $item ) && Library_Poster::resolve( $item->ID ); $html .= '<li><span>' . esc_html( get_the_title( $item ) ) . ' <small>' . esc_html( $item->ID . ' · ' . ( get_post_status_object( $item->post_status )->label ?? '' ) ) . '</small></span><button type="button" class="ui tiny button vwpm-series-add" data-item-id="' . esc_attr( $item->ID ) . '" data-item-title="' . esc_attr( get_the_title( $item ) ) . '" data-cover="' . esc_attr( $approved ? '1' : '0' ) . '">' . esc_html__( 'Add item', 'paid-membership' ) . '</button></li>'; }
		$html .= '</ul><nav aria-label="' . esc_attr__( 'Content picker pages', 'paid-membership' ) . '">';
		if ( $page > 1 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_picker_page', $page - 1, self::editor_url( $id ) ) ) . '">' . esc_html__( 'Previous content', 'paid-membership' ) . '</a>'; }
		if ( $items && $page < (int) $items->max_num_pages ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_picker_page', $page + 1, self::editor_url( $id ) ) ) . '">' . esc_html__( 'More content', 'paid-membership' ) . '</a>'; }
		$html .= '</nav><h3>' . esc_html__( 'Your existing series', 'paid-membership' ) . '</h3><ul>';
		$manage_page = min( 1000, Content_Access::id( self::query( 'vwpm_series_manage_page' ) ) ?: 1 );
		$existing = new \WP_Query( array( 'post_type' => self::TYPE, 'post_status' => array( 'draft', 'pending', 'publish', 'private' ), 'author' => get_current_user_id(), 'posts_per_page' => 20, 'paged' => $manage_page, 'orderby' => 'ID', 'order' => 'DESC' ) );
		foreach ( $existing->posts as $series ) { $html .= '<li><a href="' . esc_url( self::editor_url( $series->ID ) ) . '">' . esc_html( get_the_title( $series ) ) . '</a></li>'; }
		$html .= '</ul>';
		if ( $manage_page > 1 ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_manage_page', $manage_page - 1, self::editor_url( $id ) ) ) . '">' . esc_html__( 'Previous series', 'paid-membership' ) . '</a>'; }
		if ( $manage_page < (int) $existing->max_num_pages ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_series_manage_page', $manage_page + 1, self::editor_url( $id ) ) ) . '">' . esc_html__( 'More series', 'paid-membership' ) . '</a>'; }
		return $html . '</section>';
	}
}
