<?php
/** Administrator-reviewed creator presentation. Commerce and ownership stay native. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Creator_Setup {
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_shortcode( 'videowhisper_creator_home', array( __CLASS__, 'home' ) );
		add_shortcode( 'videowhisper_creator_navigation', array( __CLASS__, 'navigation' ) );
	}
	public static function menu() { add_submenu_page( 'paid-membership', __( 'Creator site setup', 'paid-membership' ), __( 'Creator setup', 'paid-membership' ), 'manage_options', 'vwpm-creator-setup', array( __CLASS__, 'screen' ) ); }
	public static function url() { return admin_url( 'admin.php?page=vwpm-creator-setup' ); }
	private static function raw() {
		$value = get_option( 'VWpaidMembershipOptions', false );
		return false === $value || is_array( $value ) ? $value : new \WP_Error( 'vwpm_setup_options', __( 'The current settings need administrator review before setup can continue.', 'paid-membership' ) );
	}
	public static function config() {
		$options = self::raw();
		$v = is_array( $options ) && isset( $options['creatorSetup'] ) && is_array( $options['creatorSetup'] ) ? $options['creatorSetup'] : array();
		foreach ( array( 'mode', 'creator', 'emphasis', 'layout', 'selector' ) as $key ) { if ( ! isset( $v[ $key ] ) || ! is_scalar( $v[ $key ] ) ) { return array(); } }
		if ( ! in_array( $v['mode'], array( 'single', 'multi' ), true ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', (string) $v['creator'] ) || ! in_array( $v['emphasis'], array( 'all', 'video', 'picture', 'download' ), true ) || ! in_array( (string) $v['selector'], array( '0', '1' ), true ) ) { return array(); }
		$v['layout'] = Content_Catalog::layout( $v['layout'] );
		$v['home_id'] = isset( $v['home_id'] ) && is_scalar( $v['home_id'] ) && preg_match( '/^[1-9][0-9]*$/D', (string) $v['home_id'] ) ? (int) $v['home_id'] : 0;
		return $v;
	}
	private static function seller( $id, $options ) {
		$user = get_userdata( $id );
		return $user && is_array( $options ) && is_string( $options['rolesSeller'] ?? null ) && ( ! is_multisite() || is_user_member_of_blog( $id ) ) && \VWpaidMembership::rolesUser( $options['rolesSeller'], $user );
	}
	public static function choices( $input ) {
		$keys = array( 'mode', 'creator', 'emphasis', 'layout', 'selector', 'pages' );
		foreach ( $keys as $key ) {
			if ( ! is_array( $input ) || ! isset( $input[ $key ] ) || ! is_scalar( $input[ $key ] ) ) { return new \WP_Error( 'vwpm_setup_choices', __( 'Choose valid setup options.', 'paid-membership' ) ); }
		}
		$v = array_map( 'strval', array_intersect_key( $input, array_flip( $keys ) ) );
		if ( ! in_array( $v['mode'], array( 'single', 'multi' ), true ) || ! in_array( $v['layout'], array( 'legacy', 'grid', 'list', 'feed', 'justified' ), true ) || ! in_array( $v['emphasis'], array( 'all', 'video', 'picture', 'download' ), true ) || ! in_array( $v['selector'], array( '0', '1' ), true ) || ! in_array( $v['pages'], array( '0', '1' ), true ) || strlen( $v['creator'] ) > 10 || ! preg_match( '/^(?:0|[1-9][0-9]*)$/D', $v['creator'] ) ) { return new \WP_Error( 'vwpm_setup_choices', __( 'Choose valid setup options.', 'paid-membership' ) ); }
		$options = \VWpaidMembership::getOptions();
		if ( 'single' === $v['mode'] && ! self::seller( (int) $v['creator'], $options ) ) { return new \WP_Error( 'vwpm_setup_creator', __( 'Select an existing site member who already has creator tools enabled.', 'paid-membership' ) ); }
		$types = array_map( 'trim', explode( ',', (string) ( $options['postTypesPaid'] ?? '' ) . ',' . (string) ( $options['postTypesPopular'] ?? '' ) ) );
		$type = self::content_type( $v['emphasis'], $options );
		if ( 'all' !== $v['emphasis'] && ( ! post_type_exists( $type ) || ! in_array( $type, $types, true ) ) ) { return new \WP_Error( 'vwpm_setup_type', __( 'Enable the selected content type in plugin settings before choosing it here.', 'paid-membership' ) ); }
		if ( 'multi' === $v['mode'] ) { $v['creator'] = '0'; }
		return $v;
	}
	private static function content_type( $kind, $options ) {
		if ( 'download' === $kind ) { return is_string( $options['custom_post'] ?? null ) ? $options['custom_post'] : 'download'; }
		$provider = get_option( 'video' === $kind ? 'VWvideoShareOptions' : 'VWpictureGalleryOptions' );
		return is_array( $provider ) && is_string( $provider['custom_post'] ?? null ) ? $provider['custom_post'] : $kind;
	}
	private static function definitions() {
		$pages = array(
			'home' => array( '', __( 'Creator home', 'paid-membership' ), '[videowhisper_creator_home]' ),
			'p_videowhisper_content' => array( 'p_videowhisper_content', __( 'My purchases', 'paid-membership' ), '[videowhisper_content layout="grid"]' ),
			'p_videowhisper_content_seller' => array( 'p_videowhisper_content_seller', __( 'My content studio', 'paid-membership' ), '[videowhisper_content_seller layout="grid"]' ),
			'p_videowhisper_content_upload' => array( 'p_videowhisper_content_upload', __( 'Upload content', 'paid-membership' ), '[videowhisper_content_upload]' ),
			'p_videowhisper_content_edit' => array( 'p_videowhisper_content_edit', __( 'Edit Content', 'paid-membership' ), '[videowhisper_content_edit]' ),
			'p_videowhisper_my_wallet' => array( 'p_videowhisper_my_wallet', __( 'My Wallet', 'paid-membership' ), '[videowhisper_my_wallet]' ),
			'p_videowhisper_client_subscriptions' => array( 'p_videowhisper_client_subscriptions', __( 'My subscriptions', 'paid-membership' ), '[videowhisper_client_subscriptions]' ),
			'p_videowhisper_provider_subscriptions' => array( 'p_videowhisper_provider_subscriptions', __( 'Setup Subscriptions', 'paid-membership' ), '[videowhisper_provider_subscriptions]' ),
		);
		if ( shortcode_exists( 'videowhisper_recorder' ) ) { $pages['p_videowhisper_provider_record'] = array( 'p_videowhisper_provider_record', __( 'Add Recording', 'paid-membership' ), '[videowhisper_recorder][videowhisper_recorder_drafts]' ); }
		if ( shortcode_exists( 'videowhisper_creator_media' ) ) { $pages['p_videowhisper_creator_media'] = array( 'p_videowhisper_creator_media', __( 'Create content', 'paid-membership' ), '[videowhisper_create_content]' ); }
		return $pages;
	}
	private static function page_digest( $page ) {
		return $page instanceof \WP_Post ? hash( 'sha256', wp_json_encode( array_intersect_key( $page->to_array(), array_flip( array( 'ID', 'post_author', 'post_title', 'post_name', 'post_content', 'post_status', 'post_password', 'post_parent', 'post_modified_gmt' ) ) ) ) ) : '';
	}
	/** Read-only proposal; referenced pages and settings contribute to freshness. */
	public static function propose( $input ) {
		if ( ! current_user_can( 'manage_options' ) ) { return new \WP_Error( 'vwpm_setup_permission', __( 'You cannot manage creator site setup.', 'paid-membership' ) ); }
		$choices = self::choices( $input ); $raw = self::raw();
		if ( is_wp_error( $choices ) ) { return $choices; }
		if ( is_wp_error( $raw ) ) { return $raw; }
		$page_type = get_post_type_object( 'page' );
		if ( '1' === $choices['pages'] && ( ! $page_type || ! current_user_can( $page_type->cap->create_posts ) || ! current_user_can( $page_type->cap->publish_posts ) ) ) { return new \WP_Error( 'vwpm_setup_permission', __( 'Your account cannot create and publish setup pages.', 'paid-membership' ) ); }
		$options = is_array( $raw ) ? $raw : array(); $config = self::config(); $pages = array(); $witnesses = array();
		foreach ( self::definitions() as $role => $definition ) {
			$id = 'home' === $role ? ( $config['home_id'] ?? 0 ) : ( $options[ $definition[0] ] ?? 0 );
			$page = is_scalar( $id ) && ctype_digit( (string) $id ) ? get_post( (int) $id ) : null;
			if ( $id && ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) ) { return new \WP_Error( 'vwpm_setup_page', __( 'A configured page is missing or unavailable. Review the Pages settings before setup continues.', 'paid-membership' ) ); }
			if ( ! $page && '1' === $choices['pages'] ) {
				$existing = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'draft', 'publish', 'private', 'pending' ), 'posts_per_page' => 2, 'meta_key' => '_vwpm_setup_page', 'meta_value' => $role ) );
				if ( count( $existing ) > 1 ) { return new \WP_Error( 'vwpm_setup_page', __( 'Several setup pages match this task. Review them in Pages before continuing.', 'paid-membership' ) ); }
				if ( $existing ) {
					$page = $existing[0];
					if ( 'draft' !== $page->post_status || $page->post_content !== $definition[2] || (int) $page->post_author !== get_current_user_id() || $page->post_title !== $definition[1] || $page->post_password ) { return new \WP_Error( 'vwpm_setup_page', __( 'A retained setup page has changed. Review it in Pages instead of replacing it.', 'paid-membership' ) ); }
				}
			}
			$pages[ $role ] = array( 'key' => $definition[0], 'title' => $definition[1], 'content' => $definition[2], 'id' => $page ? $page->ID : 0, 'action' => $id ? 'retain' : ( '1' === $choices['pages'] ? ( $page ? 'resume' : 'create' ) : 'skip' ) );
			$witnesses[ $role ] = self::page_digest( $page );
		}
		return array( 'choices' => $choices, 'pages' => $pages, 'fingerprint' => hash( 'sha256', serialize( array( get_current_blog_id(), $raw, $witnesses ) ) ) );
	}
	/** Atomic settings replacement retains concurrent unrelated edits. */
	private static function replace( $before, $after ) {
		if ( false === $before ) { return add_option( 'VWpaidMembershipOptions', $after, '', false ); }
		global $wpdb;
		$changed = false === $after
			? $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = BINARY %s", 'VWpaidMembershipOptions', maybe_serialize( $before ) ) )
			: $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s", maybe_serialize( $after ), 'VWpaidMembershipOptions', maybe_serialize( $before ) ) );
		wp_cache_delete( 'VWpaidMembershipOptions', 'options' ); wp_cache_delete( 'alloptions', 'options' );
		return 1 === $changed;
	}
	public static function apply( $input, $fingerprint, $nonce ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_creator_setup_apply' ) ) { return new \WP_Error( 'vwpm_setup_permission', __( 'The setup request is not authorized. Review the preview and try again.', 'paid-membership' ) ); }
		$lock = wp_generate_uuid4();
		if ( ! add_option( 'vwpm_creator_setup_lock', array( 'token' => $lock, 'time' => time() ), '', false ) ) { return new \WP_Error( 'vwpm_setup_busy', __( 'Another setup operation is in progress. If it was interrupted, ask an administrator to review the setup lock.', 'paid-membership' ) ); }
		try {
			$plan = self::propose( $input );
			if ( is_wp_error( $plan ) ) { return $plan; }
			if ( ! is_string( $fingerprint ) || ! hash_equals( $plan['fingerprint'], $fingerprint ) ) { return new \WP_Error( 'vwpm_setup_stale', __( 'Settings or pages changed after the preview. Review a fresh preview before saving.', 'paid-membership' ) ); }
			$before = self::raw(); $seed = \VWpaidMembership::adminOptionsDefault(); $after = is_array( $before ) && $before ? $before : $seed;
			$config = $plan['choices']; unset( $config['pages'] ); $config['schema'] = 1;
			$created = array(); $token = wp_generate_uuid4();
			foreach ( $plan['pages'] as $role => $page ) {
				$id = $page['id'];
				if ( 'create' === $page['action'] ) {
					$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_author' => get_current_user_id(), 'post_title' => $page['title'], 'post_content' => $page['content'], 'post_name' => 'vwpm-' . sanitize_title( $role ), 'meta_input' => array( '_vwpm_setup_page' => $role ) ), true );
					if ( is_wp_error( $id ) || ! $id ) { return new \WP_Error( 'vwpm_setup_create', __( 'A setup page could not be created. Completed draft pages are retained so setup can resume.', 'paid-membership' ) ); }
				}
				if ( in_array( $page['action'], array( 'create', 'resume' ), true ) ) { $created[ $id ] = array( 'role' => $role, 'before_publish' => self::page_digest( get_post( $id ) ) ); }
				if ( 'home' === $role ) { $config['home_id'] = $id; }
				elseif ( ! in_array( $page['action'], array( 'retain', 'skip' ), true ) ) { $after[ $page['key'] ] = $id; }
			}
			if ( empty( $after['p_videowhisper_content_list'] ) && ! empty( $config['home_id'] ) ) { $after['p_videowhisper_content_list'] = $config['home_id']; }
			$after['creatorSetup'] = $config; $previous = array(); $expected = array();
			$owned = array_merge( array( 'creatorSetup', 'p_videowhisper_content_list' ), array_filter( array_column( $plan['pages'], 'key' ) ) );
			foreach ( $owned as $key ) {
				if ( array_key_exists( $key, $after ) && ( ! is_array( $before ) || ! array_key_exists( $key, $before ) || $before[ $key ] !== $after[ $key ] ) ) {
					$previous[ $key ] = array( 'exists' => is_array( $before ) && array_key_exists( $key, $before ), 'value' => is_array( $before ) ? ( $before[ $key ] ?? null ) : null ); $expected[ $key ] = $after[ $key ];
				}
			}
			if ( ! $previous && ! $created ) { return $config; }
			$after['creatorSetupUndo'] = array( 'token' => $token, 'previous' => $previous, 'expected' => $expected, 'pages' => $created, 'time' => time(), 'options_existed' => false !== $before, 'initial_empty' => ! $before, 'defaults_hash' => hash( 'sha256', serialize( $seed ) ) );
			if ( ! self::replace( $before, $after ) ) { return new \WP_Error( 'vwpm_setup_stale', __( 'Settings changed while setup was saving. Draft pages were retained; review a fresh preview to resume.', 'paid-membership' ) ); }
			foreach ( $created as $id => $witness ) {
				if ( self::page_digest( get_post( $id ) ) === $witness['before_publish'] ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) ); }
				update_post_meta( $id, '_vwpm_setup_receipt', $token );
			}
			$current = self::raw(); $updated = $current;
			if ( is_array( $updated ) && ( $updated['creatorSetupUndo']['token'] ?? '' ) === $token ) {
				foreach ( $created as $id => $witness ) { $updated['creatorSetupUndo']['pages'][ $id ]['published'] = self::page_digest( get_post( $id ) ); }
				self::replace( $current, $updated );
			}
			if ( ! empty( $config['home_id'] ) ) { clean_post_cache( (int) $config['home_id'] ); }
			return $config;
		} finally {
			$held = get_option( 'vwpm_creator_setup_lock' );
			if ( is_array( $held ) && ( $held['token'] ?? '' ) === $lock ) { delete_option( 'vwpm_creator_setup_lock' ); }
		}
	}
	public static function undo( $token, $nonce ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_creator_setup_undo' ) ) { return new \WP_Error( 'vwpm_setup_permission', __( 'The undo request is not authorized.', 'paid-membership' ) ); }
		$lock = wp_generate_uuid4();
		if ( ! add_option( 'vwpm_creator_setup_lock', array( 'token' => $lock, 'time' => time() ), '', false ) ) { return new \WP_Error( 'vwpm_setup_busy', __( 'Another setup operation is in progress. If it was interrupted, ask an administrator to review the setup lock.', 'paid-membership' ) ); }
		try { return self::undo_locked( $token ); }
		finally { $held = get_option( 'vwpm_creator_setup_lock' ); if ( is_array( $held ) && ( $held['token'] ?? '' ) === $lock ) { delete_option( 'vwpm_creator_setup_lock' ); } }
	}
	private static function undo_locked( $token ) {
		$before = self::raw(); $receipt = is_array( $before ) ? ( $before['creatorSetupUndo'] ?? null ) : null;
		if ( ! self::valid_receipt( $receipt ) || ! is_string( $token ) || ! hash_equals( $receipt['token'], $token ) ) { return new \WP_Error( 'vwpm_setup_undo', __( 'There is no matching setup change to undo.', 'paid-membership' ) ); }
		foreach ( $receipt['expected'] as $key => $value ) { if ( ! array_key_exists( $key, $before ) || $before[ $key ] !== $value ) { return new \WP_Error( 'vwpm_setup_undo', __( 'A setup field was edited later. Keep that edit and review the settings manually instead of overwriting it.', 'paid-membership' ) ); } }
		$after = $before;
		foreach ( $receipt['previous'] as $key => $field ) { if ( $field['exists'] ) { $after[ $key ] = $field['value']; } else { unset( $after[ $key ] ); } }
		unset( $after['creatorSetupUndo'] );
		if ( ! empty( $receipt['initial_empty'] ) && hash_equals( $receipt['defaults_hash'] ?? '', hash( 'sha256', serialize( $after ) ) ) ) { $after = empty( $receipt['options_existed'] ) ? false : array(); }
		if ( ! self::replace( $before, $after ) ) { return new \WP_Error( 'vwpm_setup_stale', __( 'Settings changed during undo. Review them and try again.', 'paid-membership' ) ); }
		$restored = self::config();
		foreach ( array_unique( array( (int) ( $before['creatorSetup']['home_id'] ?? 0 ), (int) ( $restored['home_id'] ?? 0 ) ) ) as $home_id ) { if ( $home_id ) { clean_post_cache( $home_id ); } }
		foreach ( $receipt['pages'] as $id => $page ) {
			$candidate = get_post( (int) $id );
			if ( $candidate instanceof \WP_Post && 'page' === $candidate->post_type && ! empty( $page['published'] ) && self::page_digest( $candidate ) === $page['published'] && get_post_meta( $id, '_vwpm_setup_receipt', true ) === $token && ! self::page_in_use( $id ) && current_user_can( 'edit_post', $id ) ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); }
		}
		return true;
	}
	/** Imported or damaged settings cannot turn presentation undo into a broad preset. */
	private static function valid_receipt( $r ) {
		if ( ! is_array( $r ) || ! is_string( $r['token'] ?? null ) || ! preg_match( '/^[a-f0-9-]{36}$/D', $r['token'] ) || ! is_array( $r['previous'] ?? null ) || ! is_array( $r['expected'] ?? null ) || ! is_array( $r['pages'] ?? null ) || count( $r['previous'] ) > 12 || count( $r['pages'] ) > 12 || array_keys( $r['previous'] ) !== array_keys( $r['expected'] ) || ! is_bool( $r['initial_empty'] ?? null ) || ! is_bool( $r['options_existed'] ?? null ) || ! is_string( $r['defaults_hash'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $r['defaults_hash'] ) ) { return false; }
		$allowed = array_merge( array( 'creatorSetup', 'p_videowhisper_content_list', 'p_videowhisper_provider_record' ), array_filter( array_column( self::definitions(), 0 ) ) );
		foreach ( $r['previous'] as $key => $field ) {
			if ( ! in_array( $key, $allowed, true ) || ! is_array( $field ) || ! is_bool( $field['exists'] ?? null ) || ! array_key_exists( 'value', $field ) ) { return false; }
			if ( 'creatorSetup' === $key ) { if ( ! is_array( $r['expected'][ $key ] ) || ( $field['exists'] && ! is_array( $field['value'] ) ) ) { return false; } }
			elseif ( ! is_int( $r['expected'][ $key ] ) || $r['expected'][ $key ] < 1 || ( $field['exists'] && ! is_scalar( $field['value'] ) ) ) { return false; }
		}
		foreach ( $r['pages'] as $id => $page ) {
			if ( ! preg_match( '/^[1-9][0-9]*$/D', (string) $id ) || ! is_array( $page ) || ! is_string( $page['role'] ?? null ) || ! in_array( $page['role'], array_merge( array( 'home' ), $allowed ), true ) || ! is_string( $page['before_publish'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $page['before_publish'] ) || ( isset( $page['published'] ) && ( ! is_string( $page['published'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $page['published'] ) ) ) ) { return false; }
		}
		return true;
	}
	private static function page_in_use( $id ) {
		if ( in_array( (int) $id, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ), (int) get_option( 'wp_page_for_privacy_policy' ) ), true ) ) { return true; }
		// Custom block navigation can contain nested or dynamic page references.
		// Retain published pages conservatively instead of guessing those references.
		if ( post_type_exists( 'wp_navigation' ) && get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' ) ) ) { return true; }
		return (bool) get_posts( array( 'post_type' => 'nav_menu_item', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_menu_item_object_id', 'meta_value' => (int) $id ) );
	}
	public static function navigation() {
		$config = self::config(); $options = \VWpaidMembership::getOptions(); $links = array();
		$ids = array( (int) ( $config['home_id'] ?? 0 ) => __( 'Browse content', 'paid-membership' ), (int) ( $options['p_videowhisper_content'] ?? 0 ) => __( 'My purchases', 'paid-membership' ), (int) ( $options['p_videowhisper_client_subscriptions'] ?? 0 ) => __( 'My subscriptions', 'paid-membership' ) );
		if ( Content_Workspace::allowed( 'creator', $options ) ) { $ids[ (int) ( $options['p_videowhisper_content_seller'] ?? 0 ) ] = __( 'My content studio', 'paid-membership' ); }
		foreach ( $ids as $id => $label ) { $page = $id ? get_post( $id ) : null; if ( $page && 'page' === $page->post_type && 'publish' === $page->post_status && ! $page->post_password ) { $links[] = '<a class="ui tiny button" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $label ) . '</a>'; } }
		return '<nav class="vwpm-creator-navigation" aria-label="' . esc_attr__( 'Creator site navigation', 'paid-membership' ) . '">' . implode( ' ', $links ) . '</nav>';
	}
	public static function home() {
		$config = self::config(); $options = \VWpaidMembership::getOptions();
		if ( empty( $config['mode'] ) ) { return '<p>' . esc_html__( 'Creator site setup is not active.', 'paid-membership' ) . '</p>'; }
		$atts = array( 'layout' => Content_Catalog::layout( $config['layout'] ?? 'legacy' ), 'select_layout' => (int) ( $config['selector'] ?? 1 ), 'id' => 'creator-home' );
		$title = __( 'Discover creators and content', 'paid-membership' );
		if ( 'single' === $config['mode'] ) {
			$creator = (int) ( $config['creator'] ?? 0 );
			if ( ! self::seller( $creator, $options ) ) { return '<p>' . esc_html__( 'This creator page is unavailable. Existing purchases remain in your purchase library.', 'paid-membership' ) . '</p>' . self::navigation(); }
			$atts['author_id'] = $creator; $title = get_the_author_meta( 'display_name', $creator );
		}
		if ( in_array( $config['emphasis'] ?? '', array( 'video', 'picture', 'download' ), true ) ) { $atts['type'] = self::content_type( $config['emphasis'], $options ); }
		Content_Catalog::navigation_assets();
		$html = '<section class="vwpm-creator-home"><h2>' . esc_html( $title ) . '</h2>' . self::navigation() . Content_Catalog::shortcode( $atts );
		// Offer editing remains the native creator workflow; browsing never processes a purchase.
		return $html . '</section>';
	}
	private static function hidden( $choices ) {
		foreach ( $choices as $key => $value ) { echo '<input type="hidden" name="choices[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">'; }
	}
	private static function field_definitions() {
		return array(
			'mode' => array( __( 'Creator mode', 'paid-membership' ), array( 'single' => __( 'Single creator', 'paid-membership' ), 'multi' => __( 'Multiple creators', 'paid-membership' ) ) ),
			'emphasis' => array( __( 'Content emphasis', 'paid-membership' ), array( 'all' => __( 'All enabled content', 'paid-membership' ), 'video' => __( 'Videos', 'paid-membership' ), 'picture' => __( 'Pictures', 'paid-membership' ), 'download' => __( 'Downloads and audio', 'paid-membership' ) ) ),
			'layout' => array( __( 'Home catalog layout', 'paid-membership' ), array( 'legacy' => __( 'Styled tiles', 'paid-membership' ), 'grid' => __( 'Cards', 'paid-membership' ), 'list' => __( 'List', 'paid-membership' ), 'feed' => __( 'Creator feed', 'paid-membership' ), 'justified' => __( 'Justified', 'paid-membership' ) ) ),
		);
	}
	private static function preview( $plan ) {
		echo '<section class="card" style="max-width:900px"><h2>' . esc_html__( 'Review before applying', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Only the creator-home presentation and the page references listed here will change. The site homepage, menus, permissions and payment settings stay as configured.', 'paid-membership' ) . '</p><dl>';
		$current = self::config();
		foreach ( self::field_definitions() as $key => $field ) {
			$old = $field[1][ $current[ $key ] ?? '' ] ?? __( 'Not configured', 'paid-membership' );
			/* translators: %1$s: previous setting label; %2$s: proposed setting label. */
			$change = sprintf( __( 'Previous: %1$s. Proposed: %2$s.', 'paid-membership' ), $old, $field[1][ $plan['choices'][ $key ] ] );
			echo '<dt><strong>' . esc_html( $field[0] ) . '</strong></dt><dd>' . esc_html( $change ) . '</dd>';
		}
		if ( 'single' === $plan['choices']['mode'] ) { echo '<dt><strong>' . esc_html__( 'Featured creator', 'paid-membership' ) . '</strong></dt><dd>' . esc_html( get_the_author_meta( 'display_name', (int) $plan['choices']['creator'] ) ) . '</dd>'; }
		echo '<dt><strong>' . esc_html__( 'Show layout selector', 'paid-membership' ) . '</strong></dt><dd>' . esc_html( '1' === $plan['choices']['selector'] ? __( 'Yes', 'paid-membership' ) : __( 'No', 'paid-membership' ) ) . '</dd></dl><table class="widefat"><thead><tr><th>' . esc_html__( 'Page', 'paid-membership' ) . '</th><th>' . esc_html__( 'Change', 'paid-membership' ) . '</th></tr></thead><tbody>';
		$actions = array( 'retain' => __( 'Keep existing page and content', 'paid-membership' ), 'create' => __( 'Create and publish this shortcode page', 'paid-membership' ), 'resume' => __( 'Resume retained draft and publish it', 'paid-membership' ), 'skip' => __( 'Leave this page unconfigured', 'paid-membership' ) );
		foreach ( $plan['pages'] as $page ) {
			echo '<tr><td>' . esc_html( $page['title'] );
			if ( $page['id'] ) { echo '<br><a href="' . esc_url( get_edit_post_link( $page['id'], 'raw' ) ) . '">' . esc_html( get_the_title( $page['id'] ) ) . '</a>'; }
			echo '</td><td>' . esc_html( $actions[ $page['action'] ] ) . '</td></tr>';
		}
		echo '</tbody></table><p>' . esc_html__( 'Undo restores the previous setup fields. Created pages are retained; unedited pages return to draft only when no later assignment or custom block navigation needs to be preserved. Only the latest setup change can be undone.', 'paid-membership' ) . '</p><form method="post">'; self::hidden( $plan['choices'] ); wp_nonce_field( 'vwpm_creator_setup_apply' );
		echo '<input type="hidden" name="setup_action" value="apply"><input type="hidden" name="fingerprint" value="' . esc_attr( $plan['fingerprint'] ) . '">'; submit_button( __( 'Apply reviewed setup', 'paid-membership' ) ); echo '</form></section>';
	}
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot manage creator site setup.', 'paid-membership' ) ); }
		$key = 'vwpm_creator_setup_draft_' . get_current_blog_id(); $saved = get_user_meta( get_current_user_id(), $key, true );
		$choices = array_merge( array( 'mode' => 'multi', 'creator' => '0', 'emphasis' => 'all', 'layout' => 'legacy', 'selector' => '1', 'pages' => empty( self::config() ) ? '1' : '0' ), is_array( $saved ) && $saved ? $saved : self::config() );
		$result = null; $plan = null;
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$post = wp_unslash( $_POST ); $action = isset( $post['setup_action'] ) && is_string( $post['setup_action'] ) ? $post['setup_action'] : '';
			$nonce = isset( $post['_wpnonce'] ) && is_string( $post['_wpnonce'] ) ? $post['_wpnonce'] : '';
			if ( 'apply' === $action ) { $result = self::apply( $post['choices'] ?? null, $post['fingerprint'] ?? null, $nonce ); }
			elseif ( 'undo' === $action ) { $result = self::undo( $post['token'] ?? null, $nonce ); }
			elseif ( wp_verify_nonce( $nonce, 'vwpm_creator_setup_preview' ) ) {
				if ( 'skip' === $action ) { delete_user_meta( get_current_user_id(), $key ); $result = true; }
				elseif ( 'preview' === $action ) {
					$input = $post['choices'] ?? null;
					if ( is_array( $input ) && isset( $post['creator_override'] ) && is_string( $post['creator_override'] ) && '' !== $post['creator_override'] ) { $input['creator'] = $post['creator_override']; }
					$plan = self::propose( $input );
					if ( is_wp_error( $plan ) ) { $result = $plan; $plan = null; } else { $choices = $plan['choices']; update_user_meta( get_current_user_id(), $key, $choices ); }
				}
			} else { $result = new \WP_Error( 'vwpm_setup_nonce', __( 'The setup form expired. Review your choices and try again.', 'paid-membership' ) ); }
			if ( null !== $result && ! is_wp_error( $result ) ) { delete_user_meta( get_current_user_id(), $key ); $choices = array_merge( $choices, self::config() ); }
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Creator site setup', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Choose a creator presentation, review the exact changes, then apply them. You can leave and resume the preview.', 'paid-membership' ) . '</p>';
		if ( null !== $result ) { echo '<div class="notice ' . ( is_wp_error( $result ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( is_wp_error( $result ) ? $result->get_error_message() : __( 'The setup action is complete. Review the resulting pages and prerequisites below.', 'paid-membership' ) ) . '</p></div>'; }
		if ( $plan ) { self::preview( $plan ); }
		Creator_Onboarding::section();
		self::form( $choices ); self::next_steps(); echo '</div>';
	}
	private static function form( $choices ) {
		echo '<form method="post" class="card" style="max-width:900px"><h2>' . esc_html__( 'Choose presentation', 'paid-membership' ) . '</h2>'; wp_nonce_field( 'vwpm_creator_setup_preview' );
		echo '<input type="hidden" name="setup_action" value="preview">';
		foreach ( self::field_definitions() as $key => $field ) {
			echo '<p><label for="vwpm-setup-' . esc_attr( $key ) . '"><strong>' . esc_html( $field[0] ) . '</strong></label><br><select id="vwpm-setup-' . esc_attr( $key ) . '" name="choices[' . esc_attr( $key ) . ']">';
			foreach ( $field[1] as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $choices[ $key ], $value, false ) . '>' . esc_html( $label ) . '</option>'; } echo '</select></p>';
		}
		echo '<p><label for="vwpm-setup-creator"><strong>' . esc_html__( 'Existing creator for single-creator mode', 'paid-membership' ) . '</strong></label><br><select id="vwpm-setup-creator" name="choices[creator]"><option value="0">' . esc_html__( 'Select a creator', 'paid-membership' ) . '</option>';
		$users = get_users( array( 'number' => 200, 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ) ) ); $selected = get_userdata( (int) $choices['creator'] );
		if ( $selected ) { array_unshift( $users, $selected ); } $seen = array(); $options = \VWpaidMembership::getOptions();
		foreach ( $users as $user ) {
			if ( isset( $seen[ $user->ID ] ) || ! self::seller( $user->ID, $options ) ) { continue; } $seen[ $user->ID ] = true;
			/* translators: %1$s: public creator name; %2$d: existing user ID. */
			$label = sprintf( __( '%1$s (ID %2$d)', 'paid-membership' ), $user->display_name, $user->ID );
			echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( $choices['creator'], (string) $user->ID, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><details><summary>' . esc_html__( 'Choose a creator outside this list', 'paid-membership' ) . '</summary><p>' . esc_html__( 'The list shows up to 200 site members and the saved creator. Enter another existing creator ID if needed.', 'paid-membership' ) . '</p><label for="vwpm-setup-creator-id">' . esc_html__( 'Existing creator ID', 'paid-membership' ) . '</label> <input id="vwpm-setup-creator-id" name="creator_override" type="number" min="1" step="1"></details>';
		foreach ( array( 'selector' => __( 'Show layout choices on the creator home', 'paid-membership' ), 'pages' => __( 'Create missing pages and publish the listed shortcode pages', 'paid-membership' ) ) as $key => $label ) { echo '<p><input type="hidden" name="choices[' . esc_attr( $key ) . ']" value="0"><label><input type="checkbox" name="choices[' . esc_attr( $key ) . ']" value="1" ' . checked( $choices[ $key ], '1', false ) . '> ' . esc_html( $label ) . '</label></p>'; }
		echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Preview changes', 'paid-membership' ) . '</button></p></form>';
		echo '<form method="post">'; wp_nonce_field( 'vwpm_creator_setup_preview' );
		echo '<input type="hidden" name="setup_action" value="skip"><p><button class="button" type="submit">' . esc_html__( 'Skip setup', 'paid-membership' ) . '</button></p></form>';
	}
	private static function next_steps() {
		$current = self::raw(); $receipt = is_array( $current ) ? ( $current['creatorSetupUndo'] ?? array() ) : array();
		if ( self::valid_receipt( $receipt ) ) {
			echo '<form method="post" class="card" style="max-width:900px"><h2>' . esc_html__( 'Undo latest setup', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Restore previous setup fields. Created pages, later page assignments and page edits are retained. Later edits to a setup field block undo so they can be reviewed.', 'paid-membership' ) . '</p>'; wp_nonce_field( 'vwpm_creator_setup_undo' );
			echo '<input type="hidden" name="setup_action" value="undo"><input type="hidden" name="token" value="' . esc_attr( $receipt['token'] ) . '"><button class="button" type="submit">' . esc_html__( 'Undo latest setup', 'paid-membership' ) . '</button></form>';
		}
		echo '<section class="card" style="max-width:900px"><h2>' . esc_html__( 'Complete your creator journey', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Existing publishing and seller approval rules still apply. Review creator permissions, content types, wallet/provider configuration and the initial offer before inviting buyers. Setup does not create prices or enable payments.', 'paid-membership' ) . '</p><p>';
		$links = array( 'admin.php?page=paid-membership&tab=content' => __( 'Review content and creator settings', 'paid-membership' ), 'admin.php?page=paid-membership&tab=pages' => __( 'Review pages', 'paid-membership' ), 'admin.php?page=paid-membership&tab=billing' => __( 'Review wallet setup', 'paid-membership' ), 'admin.php?page=paid-membership&tab=downloads' => __( 'Review audio formats and download storage', 'paid-membership' ), 'admin.php?page=paid-membership&tab=share' => __( 'Review download-sharing permissions', 'paid-membership' ), 'options-reading.php' => __( 'Choose the site homepage', 'paid-membership' ) );
		foreach ( $links as $path => $label ) { echo '<a class="button" href="' . esc_url( admin_url( $path ) ) . '">' . esc_html( $label ) . '</a> '; }
		echo '</p>' . wp_kses( self::navigation(), array( 'nav' => array( 'class' => true, 'aria-label' => true ), 'a' => array( 'class' => true, 'href' => true ) ) ) . '</section>';
	}
}
