<?php
/** Published catalog queries and rendering; never performs commerce mutations. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Content_Catalog {
	private static $sequence = 0;
	private static $instances = array();

	private static function options() {
		$options = \VWpaidMembership::getOptions();
		return is_array( $options ) ? $options : \VWpaidMembership::adminOptionsDefault();
	}

	private static function scalar( $value, $default = '' ) {
		return is_string( $value ) || is_numeric( $value ) ? (string) $value : $default;
	}

	private static function types( $options, $scope = 'public' ) {
		$raw = self::scalar( $options['postTypesPaid'] ?? '' );
		if ( 'creator' !== $scope ) { $raw .= ',' . self::scalar( $options['postTypesPopular'] ?? '' ); }
		$types = array_map( 'sanitize_key', array_map( 'trim', explode( ',', $raw ) ) );
		if ( 'creator' !== $scope && class_exists( '\WooCommerce' ) ) { $types[] = 'product'; }
		return array_values( array_filter( array_unique( $types ), static function ( $type ) use ( $scope ) {
			return $type && ( 'creator' === $scope ? post_type_exists( $type ) : is_post_type_viewable( $type ) );
		} ) );
	}

	/** Public presentation types use the same native catalog allowlist. */
	public static function public_types() { return self::types( self::options() ); }

	/** Normalize only documented read parameters; no post status or actor selector. */
	public static function normalize( $input, $options, $scope = 'public' ) {
		$input = is_array( $input ) ? $input : array();
		$p = array();
		foreach ( array( 'menu' => 'auto', 'tabs' => 'auto', 'collection' => '', 'id' => 'catalog', 'tags' => '', 'name' => '', 'ttype' => '', 'tacc' => '', 'ob' => 'post_date', 'ids' => '' ) as $key => $default ) {
			$p[ $key ] = sanitize_text_field( substr( self::scalar( $input[ $key ] ?? $default, $default ), 0, in_array( $key, array( 'ids', 'tags' ), true ) ? 4096 : 200 ) );
		}
		$p['id'] = substr( sanitize_key( $p['id'] ), 0, 64 ) ?: 'catalog';
		$p['pp'] = max( 1, min( 100, absint( self::scalar( $input['pp'] ?? ( $options['perPageContent'] ?? 8 ), '8' ) ) ) );
		$p['pr'] = min( 12, absint( self::scalar( $input['pr'] ?? 0 ) ) );
		$p['page'] = max( 1, min( 10000, absint( self::scalar( $input['page'] ?? 1, '1' ) ) ) );
		foreach ( array( 'cat', 'author_id' ) as $key ) { $p[ $key ] = absint( self::scalar( $input[ $key ] ?? 0 ) ); }
		foreach ( array( 'st', 'sa', 'sc', 'so', 'sp', 'sn', 'sg' ) as $key ) { $p[ $key ] = empty( $input[ $key ] ) || ! is_scalar( $input[ $key ] ) ? 0 : 1; }
		$p['scope'] = in_array( $scope, array( 'public', 'creator', 'buyer', 'following' ), true ) ? $scope : 'public';
		if ( 'creator' === $p['scope'] && 'all' === $p['ttype'] ) { $p['ttype'] = ''; }
		$p['sl'] = ! empty( $input['sl'] ?? ( $options['catalogLayoutSelector'] ?? 1 ) ) && is_scalar( $input['sl'] ?? ( $options['catalogLayoutSelector'] ?? 1 ) ) ? 1 : 0;
		$p['layout'] = self::layout( $input['layout'] ?? ( $options['catalogLayout'] ?? 'legacy' ) );
		$p['status'] = sanitize_key( self::scalar( $input['status'] ?? '' ) );
		if ( ! in_array( $p['status'], array( '', 'publish', 'draft', 'pending', 'private', 'future', 'auto-draft', 'inherit', 'trash' ), true ) ) { $p['status'] = ''; }
		$p['source'] = 'orders' === ( $input['source'] ?? '' ) ? 'orders' : ( 'buyer' === $p['scope'] && 'subscriptions' === ( $input['source'] ?? '' ) ? 'subscriptions' : 'purchases' );
		if ( 'subscriptions' === $p['source'] && 'legacy' === $p['layout'] ) { $p['layout'] = 'grid'; }
		$p['cursor'] = 'subscriptions' === $p['source'] ? self::scalar( $input['cursor'] ?? '' ) : '';
		if ( 'creator' === $p['scope'] ) { $p['author_id'] = get_current_user_id(); }
		$p['types'] = self::types( $options, $p['scope'] );
		$p['invalid'] = false;
		if ( 'subscriptions' === $p['source'] && ( strlen( $p['cursor'] ) > 2048 || ( isset( $input['cursor'] ) && ! is_string( $input['cursor'] ) ) ) ) { $p['invalid'] = true; }
		foreach ( array( 'ids', 'author_id', 'ttype', 'tacc', 'collection', 'cat', 'tags', 'name', 'ob', 'pp', 'pr', 'page' ) as $key ) { if ( isset( $input[ $key ] ) && ! is_scalar( $input[ $key ] ) ) { $p['invalid'] = true; } }
		if ( strlen( self::scalar( $input['ids'] ?? '' ) ) > 4096 || ( ! empty( $input['author_id'] ) && ! preg_match( '/^[1-9][0-9]*$/D', self::scalar( $input['author_id'] ) ) ) ) { $p['invalid'] = true; }
		if ( $p['ttype'] && 'all' !== $p['ttype'] && ! in_array( $p['ttype'], $p['types'], true ) ) { $p['invalid'] = true; }
		if ( ! in_array( $p['tacc'], array( '', 'premium', 'subscription', 'paid', 'free' ), true ) ) { $p['tacc'] = ''; }
		$p['id_list'] = array();
		if ( '' !== $p['ids'] ) {
			foreach ( array_slice( explode( ',', $p['ids'] ), 0, 200 ) as $id ) {
				if ( ! preg_match( '/^[1-9][0-9]*$/D', trim( $id ) ) ) { $p['invalid'] = true; continue; }
				$p['id_list'][] = absint( $id );
			}
			$p['id_list'] = array_values( array_unique( $p['id_list'] ) );
			if ( ! $p['id_list'] ) { $p['invalid'] = true; }
		}
		$sorts = array( 'post_date', 'rand', 'rateStarReview_rating', 'rateStarReview_ratingNumber', 'rateStarReview_ratingPoints' );
		if ( $p['cat'] ) {
			foreach ( array_slice( $sorts, 2 ) as $sort ) { $sorts[] = $sort . '_category' . $p['cat']; }
		}
		$map = array_combine( array_map( 'strtolower', $sorts ), $sorts );
		$p['ob'] = $map[ strtolower( $p['ob'] ) ] ?? 'post_date';
		if ( 'subscriptions' === $p['source'] ) { $p['ob'] = 'post_date'; }
		foreach ( array( 'tags', 'name' ) as $key ) { if ( 'undefined' === $p[ $key ] ) { $p[ $key ] = ''; } }
		return $p;
	}

	public static function layout( $value ) {
		return is_string( $value ) && in_array( $value, array( 'legacy', 'grid', 'list', 'feed', 'justified' ), true ) ? $value : 'legacy';
	}

	public static function reserve_id( $value ) {
		$id = substr( sanitize_key( self::scalar( $value ) ), 0, 64 ) ?: 'catalog-' . ++self::$sequence;
		$base_id = $id; $suffix = 1;
		while ( isset( self::$instances[ $id ] ) ) { $ending = '-' . ++$suffix; $id = substr( $base_id, 0, 64 - strlen( $ending ) ) . $ending; }
		self::$instances[ $id ] = true;
		return $id;
	}

	/** Only catalog state and core routing survive in generated navigation URLs. */
	private static function page_url( $value = '' ) {
		global $wp;
		$fallback = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' . ( $wp->request ?? '' ) );
		// Keep a creator selected by the optional pretty route when generating native listing controls.
		$profile = class_exists( __NAMESPACE__ . '\\Creator_Profile_Pages_V2' ) ? Creator_Profile_Pages_V2::selected() : 0;
		if ( $profile ) { $fallback = Creator_Profile_Pages_V2::url( $profile ) ?: $fallback; }
		$routing = array( 'page_id', 'p', 'lang', 's', 'post_type', 'author', 'author_name', 'cat', 'category_name', 'tag', 'tag_id', 'taxonomy', 'term', 'year', 'monthnum', 'day', 'm', 'w', 'paged', 'vwpm_creator' );
		if ( '' === self::scalar( $value ) && ! wp_doing_ajax() ) {
			$route = array();
			foreach ( $routing as $key ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve bounded native read-only routing, never purchase/action parameters.
				if ( isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ) { $route[ $key ] = sanitize_text_field( substr( (string) wp_unslash( $_GET[ $key ] ), 0, 200 ) ); }
			}
			if ( isset( $route['vwpm_creator'] ) && ! preg_match( '/^[1-9][0-9]{0,9}$/D', $route['vwpm_creator'] ) ) { unset( $route['vwpm_creator'] ); }
			$value = add_query_arg( $route, $fallback ?: home_url( '/' ) );
		}
		$url = wp_validate_redirect( self::scalar( $value ), $fallback ?: home_url( '/' ) );
		$home = wp_parse_url( home_url( '/' ) ); $parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ( $parts['scheme'] ?? '' ) !== ( $home['scheme'] ?? '' ) || strtolower( $parts['host'] ?? '' ) !== strtolower( $home['host'] ?? '' ) || ( $parts['port'] ?? null ) !== ( $home['port'] ?? null ) || str_contains( $parts['path'] ?? '', '/wp-admin/' ) || str_contains( $parts['path'] ?? '', '/wp-login.php' ) ) { $url = $fallback ?: home_url( '/' ); $parts = wp_parse_url( $url ); }
		$query = array(); parse_str( $parts['query'] ?? '', $query );
		$keep = array();
		foreach ( $routing as $key ) { if ( isset( $query[ $key ] ) && is_scalar( $query[ $key ] ) ) { $keep[ $key ] = sanitize_text_field( substr( (string) $query[ $key ], 0, 200 ) ); } }
		if ( isset( $keep['vwpm_creator'] ) && ! preg_match( '/^[1-9][0-9]{0,9}$/D', $keep['vwpm_creator'] ) ) { unset( $keep['vwpm_creator'] ); }
		$state = isset( $query['vwpm_catalog'] ) && is_array( $query['vwpm_catalog'] ) ? $query['vwpm_catalog'] : array();
		foreach ( array_slice( $state, 0, 20, true ) as $id => $fields ) {
			if ( ! is_array( $fields ) ) { continue; }
			foreach ( array( 'page', 'type', 'access', 'category', 'order', 'tags', 'name', 'layout', 'status', 'source', 'cursor' ) as $key ) {
				if ( isset( $fields[ $key ] ) && is_scalar( $fields[ $key ] ) ) { $keep['vwpm_catalog'][ substr( sanitize_key( $id ), 0, 64 ) ][ $key ] = sanitize_text_field( substr( (string) $fields[ $key ], 0, 'cursor' === $key ? 2048 : 200 ) ); }
			}
		}
		$base = preg_replace( '/[?#].*$/', '', $url );
		return add_query_arg( $keep, $base );
	}

	private static function state( $p ) {
		return array( 'page' => $p['page'], 'type' => $p['ttype'], 'access' => $p['tacc'], 'category' => $p['cat'], 'order' => $p['ob'], 'tags' => $p['tags'], 'name' => $p['name'], 'layout' => $p['layout'], 'status' => $p['status'], 'source' => $p['source'], 'cursor' => $p['cursor'] ?? '' );
	}

	public static function link( $base, $p, $changes ) {
		if ( ! array_key_exists( 'cursor', $changes ) && ( array_intersect( array_keys( $changes ), array( 'source', 'type', 'access', 'category', 'order', 'tags', 'name', 'collection' ) ) || ( isset( $changes['page'] ) && 1 === (int) $changes['page'] ) ) ) { $changes['cursor'] = ''; }
		$query = array(); parse_str( wp_parse_url( $base, PHP_URL_QUERY ) ?: '', $query );
		$query['vwpm_catalog'][ $p['id'] ] = array_merge( self::state( $p ), $changes );
		return add_query_arg( $query, preg_replace( '/[?#].*$/', '', $base ) );
	}

	/** Shared bounded SQL query, with hidden candidates removed before pagination. */
	private static function query( $p, $options ) {
		if ( $p['invalid'] ) { return array(); }
		if ( 'following' === $p['scope'] && ! Creator_Community::authors() ) { return array(); }
		$creator = 'creator' === $p['scope'];
		if ( $creator && ! Content_Workspace::allowed( 'creator', $options ) ) { return array(); }
		$types = $p['ttype'] && 'all' !== $p['ttype'] ? array( $p['ttype'] ) : array_intersect( $p['types'], array_map( 'trim', explode( ',', self::scalar( $options[ ( $creator || 'all' === $p['ttype'] ) ? 'postTypesPaid' : 'postTypesPopular' ] ?? '' ) ) ) );
		if ( ! $types ) { return array(); }
		$args = array( 'post_type' => array_values( $types ), 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $p['pp'] + 1, 'offset' => ( $p['page'] - 1 ) * $p['pp'], 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'suppress_filters' => false );
		if ( $creator ) {
			$args['author'] = get_current_user_id();
			$args['post_status'] = $p['status'] ? array( $p['status'] ) : array( 'publish', 'draft', 'pending', 'private', 'future', 'auto-draft', 'inherit' );
			$args['orderby'] = array( 'modified' => 'DESC', 'ID' => 'DESC' );
			unset( $args['has_password'] );
		}
		if ( $p['author_id'] ) { $args['author'] = $p['author_id']; }
		if ( 'following' === $p['scope'] ) { unset( $args['author'] ); $args['author__in'] = Creator_Community::authors(); }
		if ( $p['id_list'] ) { $args['post__in'] = $p['id_list']; }
		if ( 'rand' === $p['ob'] ) { $args['orderby'] = 'RAND(' . abs( crc32( wp_date( 'Y-m-d' ) . ':' . get_current_blog_id() ) ) . ')'; }
		elseif ( 'post_date' !== $p['ob'] ) { $args['meta_key'] = $p['ob']; $args['orderby'] = array( 'meta_value_num' => 'DESC', 'ID' => 'DESC' ); }
		if ( $p['cat'] ) { $args['cat'] = $p['cat']; }
		if ( $p['name'] ) { $args['s'] = $p['name']; $args['search_columns'] = array( 'post_title' ); }
		$tax = array( 'relation' => 'AND' );
		$collection_taxonomy = sanitize_key( self::scalar( $options['custom_taxonomy'] ?? '' ) );
		if ( $p['collection'] ) { if ( ! taxonomy_exists( $collection_taxonomy ) ) { return array(); } $tax[] = array( 'taxonomy' => $collection_taxonomy, 'field' => 'slug', 'terms' => $p['collection'] ); }
		if ( $p['tags'] ) { $tax[] = array( 'taxonomy' => 'post_tag', 'field' => 'slug', 'operator' => 'AND', 'terms' => array_slice( array_map( 'trim', explode( ',', $p['tags'] ) ), 0, 50 ) ); }
		$provider_taxonomies = array( $collection_taxonomy );
		foreach ( array( 'VWvideoShareOptions', 'VWpictureGalleryOptions' ) as $key ) { $provider = get_option( $key ); if ( is_array( $provider ) ) { $provider_taxonomies[] = sanitize_key( self::scalar( $provider['custom_taxonomy'] ?? '' ) ); } }
		foreach ( $creator ? array() : array_unique( $provider_taxonomies ) as $taxonomy ) {
			if ( $taxonomy && taxonomy_exists( $taxonomy ) ) { $tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'name', 'terms' => 'unpublished', 'operator' => 'NOT IN' ); }
		}
		if ( ! $creator && in_array( 'product', $types, true ) && taxonomy_exists( 'product_visibility' ) ) { $tax[] = array( 'taxonomy' => 'product_visibility', 'field' => 'slug', 'terms' => array( 'exclude-from-catalog' ), 'operator' => 'NOT IN' ); }
		if ( count( $tax ) > 1 ) { $args['tax_query'] = $tax; }
		$markers = array( 'subscription' => 'vw_subscription_tier', 'paid' => 'vw_paid', 'premium' => 'vw_premium', 'free' => 'vw_free' );
		if ( isset( $markers[ $p['tacc'] ] ) ) { $args['meta_query'] = array( array( 'key' => $markers[ $p['tacc'] ], 'compare' => 'EXISTS' ) ); }
		// phpcs:ignore WordPress.DB.SlowDBQuery -- Bounded documented catalog taxonomy/offer/rating filters.
		$posts = ( new \WP_Query( $args ) )->posts;
		return array_values( array_filter( $posts, static function ( $post ) use ( $types, $creator, $args ) { return $post instanceof \WP_Post && ( ! isset( $args['author__in'] ) || in_array( (int) $post->post_author, $args['author__in'], true ) ) && in_array( $post->post_type, $types, true ) && ( $creator ? ( (int) $post->post_author === get_current_user_id() && in_array( $post->post_status, $args['post_status'], true ) ) : ( 'publish' === $post->post_status && '' === $post->post_password ) ); } ) );
	}

	public static function navigation_assets() {
		$root = plugins_url( '/', dirname( __DIR__ ) . '/paid-membership.php' );
		wp_enqueue_style( 'semantic', $root . 'interface/semantic/semantic.min.css', array(), '2.8.8-vw1' );
		wp_enqueue_style( 'vwpm-content-catalog', $root . 'interface/content-catalog.css', array( 'semantic' ), '4.17.0' );
	}

	private static function assets() {
		self::navigation_assets();
		Audio_Download::enqueue_assets();
		$options = self::options();
		if ( ! empty( $options['rateStarReview'] ) && ( ! empty( $options['listingStars'] ?? 1 ) || ! empty( $options['listingLikes'] ?? 1 ) ) && is_callable( array( '\\VWrateStarReview', 'enqueue_listing_assets' ) ) ) { \VWrateStarReview::enqueue_listing_assets(); }
		$root = plugins_url( '/', dirname( __DIR__ ) . '/paid-membership.php' );
		wp_enqueue_script( 'semantic', $root . 'interface/semantic/semantic.min.js', array( 'jquery' ), '4.0.0', true );
		wp_enqueue_script( 'vwpm-category-search', $root . 'interface/category-search.js', array( 'semantic' ), '4.20.0', true );
		wp_enqueue_script( 'vwpm-content-catalog', $root . 'interface/content-catalog.js', array( 'vwpm-category-search' ), '4.20.0', true );
	}

	/** Build the same normalized read-only state for rendered catalogs and native navigation. */
	public static function navigation_context( $atts, $scope = 'public', $reserved_id = null ) {
		$options = self::options();
		$atts = shortcode_atts( array( 'layout' => $options['catalogLayout'] ?? 'legacy', 'status' => '', 'source' => 'purchases', 'type' => '', 'menu' => $options['listingsMenu'] ?? 'auto', 'ids' => '', 'perpage' => $options['perPageContent'] ?? 8, 'perrow' => '', 'collection' => '', 'order_by' => '', 'category_id' => '', 'tabs' => $options['listingsTabs'] ?? 'auto', 'select_layout' => $options['catalogLayoutSelector'] ?? 1, 'select_type' => 1, 'select_access' => 1, 'select_category' => 1, 'select_order' => 1, 'select_page' => 1, 'select_tags' => 1, 'select_name' => 1, 'include_css' => 1, 'tags' => '', 'name' => '', 'id' => '', 'author_id' => '', 'refresh' => 0 ), $atts, 'videowhisper_content_list' );
		$map = array( 'type' => 'ttype', 'select_layout' => 'sl', 'perpage' => 'pp', 'perrow' => 'pr', 'order_by' => 'ob', 'category_id' => 'cat', 'select_type' => 'st', 'select_access' => 'sa', 'select_category' => 'sc', 'select_order' => 'so', 'select_page' => 'sp', 'select_name' => 'sn', 'select_tags' => 'sg' );
		$input = $atts; foreach ( $map as $from => $to ) { $input[ $to ] = $atts[ $from ]; }
		$id = null !== $reserved_id ? $reserved_id : self::reserve_id( $atts['id'] );
		$input['id'] = $id;
		$defaults = self::normalize( $input, $options, $scope );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only, instance-scoped filters.
		$state = isset( $_GET['vwpm_catalog'][ $id ] ) && is_array( $_GET['vwpm_catalog'][ $id ] ) ? wp_unslash( $_GET['vwpm_catalog'][ $id ] ) : array();
		foreach ( array( 'page' => 'page', 'type' => 'ttype', 'access' => 'tacc', 'category' => 'cat', 'order' => 'ob', 'tags' => 'tags', 'name' => 'name', 'layout' => 'layout', 'status' => 'status', 'source' => 'source', 'cursor' => 'cursor' ) as $from => $to ) {
			if ( 'layout' === $from && empty( $defaults['sl'] ) ) { continue; }
			if ( isset( $state[ $from ] ) ) { $input[ $to ] = $state[ $from ]; }
		}
		$p = self::normalize( $input, $options, $scope );
		// Frontend navigation preserves other catalog instances, not purchase/nonce parameters.
		$base = self::page_url();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public catalog state only.
		if ( isset( $_GET['vwpm_catalog'] ) && is_array( $_GET['vwpm_catalog'] ) ) { $base = self::page_url( add_query_arg( 'vwpm_catalog', wp_unslash( $_GET['vwpm_catalog'] ), $base ) ); }
		return array( 'atts' => $atts, 'defaults' => $defaults, 'p' => $p, 'base' => $base, 'options' => $options );
	}

	public static function shortcode( $atts, $scope = 'public', $reserved_id = null ) {
		$context = self::navigation_context( $atts, $scope, $reserved_id );
		$atts = $context['atts']; $defaults = $context['defaults']; $p = $context['p']; $base = $context['base']; $options = $context['options'];
		self::assets();
		$refresh = min( 3600, absint( self::scalar( $atts['refresh'] ) ) );
		$config = array_intersect_key( $defaults, array_flip( array( 'scope', 'layout', 'status', 'source', 'cursor', 'menu', 'tabs', 'collection', 'id', 'tags', 'name', 'ttype', 'tacc', 'ob', 'ids', 'pp', 'pr', 'cat', 'author_id', 'st', 'sa', 'sc', 'so', 'sp', 'sn', 'sg', 'sl' ) ) );
		if ( 'creator' === $scope ) { unset( $config['author_id'], $config['ids'] ); }
		$theme_managed = function_exists( 'fanspaysite_get_current_theme_mode' );
		$theme_mode = $theme_managed ? fanspaysite_get_current_theme_mode() : '';
		$theme_mode = $theme_mode ?: ( $options['themeMode'] ?? '' );
		$theme_mode = in_array( $theme_mode, array( 'light', 'dark', 'auto' ), true ) ? $theme_mode : '';
		$html = '<div class="vwpm-catalog' . ( 'public' !== $scope ? ' vwpm-workspace' : '' ) . '" id="videowhisperContent' . esc_attr( $p['id'] ) . '" data-layout="' . esc_attr( $p['layout'] ) . '" data-scope="' . esc_attr( $p['scope'] ) . '" data-catalog-id="' . esc_attr( $p['id'] ) . '" data-theme-mode="' . esc_attr( $theme_mode ) . '" data-theme-managed="' . esc_attr( $theme_managed ? '1' : '0' ) . '" data-endpoint="' . esc_url( admin_url( 'admin-ajax.php?action=vwpm_content' ) ) . '" data-query="' . esc_attr( wp_json_encode( $config ) ) . '" data-refresh="' . esc_attr( $refresh >= 30 ? $refresh : 0 ) . '">' . self::render( $p, $base, $options ) . '</div>';
		if ( ! empty( $atts['include_css'] ) && is_scalar( $options['contentCSS'] ?? '' ) ) { $html .= '<style>' . \VWpaidMembership::sanitize_css_content( html_entity_decode( stripslashes( (string) $options['contentCSS'] ) ) ) . '</style>'; }
		return $html;
	}

	public static function ajax() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public catalog; actor comes from WordPress.
		$input = wp_unslash( $_GET );
		$input['page'] = min( 9999, absint( self::scalar( $input['p'] ?? 0 ) ) ) + 1;
		$base = self::page_url( $input['page_url'] ?? '' );
		$options = self::options();
		$scope = isset( $input['scope'] ) && is_string( $input['scope'] ) && in_array( $input['scope'], array( 'public', 'buyer', 'creator', 'following' ), true ) ? $input['scope'] : 'public';
		$p = self::normalize( $input, $options, $scope );
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		echo self::render( $p, $base, $options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Context-escaped renderer.
		wp_die();
	}

	/** Same renderer for initial HTML and legacy AJAX transport. */
	public static function render( $p, $base, $options ) {
		if ( 'following' === $p['scope'] ) {
			Content_Workspace::private_headers();
			if ( ! is_user_logged_in() || ! Creator_Community::enabled() ) { return '<p>' . esc_html__( 'Sign in to view your followed-creators feed.', 'paid-membership' ) . '</p>'; }
		}
		if ( in_array( $p['scope'], array( 'buyer', 'creator' ), true ) ) {
			Content_Workspace::private_headers();
			if ( ! Content_Workspace::allowed( $p['scope'], $options ) ) { return Content_Workspace::denied( $p ); }
			if ( 'buyer' === $p['scope'] ) { return Content_Workspace::buyer( $p, $base, $options ); }
		}
		$items = self::query( $p, $options ); $has_next = count( $items ) > $p['pp']; $items = array_slice( $items, 0, $p['pp'] );
		$access = array( '' => __( 'Any', 'paid-membership' ), 'premium' => __( 'Premium', 'paid-membership' ), 'subscription' => __( 'Subscription', 'paid-membership' ), 'paid' => __( 'Paid', 'paid-membership' ), 'free' => __( 'Free', 'paid-membership' ) );
		$types = array( '' => __( 'Popular', 'paid-membership' ), 'all' => __( 'All', 'paid-membership' ) );
		if ( 'creator' === $p['scope'] ) { $types = array( '' => __( 'All types', 'paid-membership' ) ); }
		foreach ( $p['types'] as $type ) { $types[ $type ] = get_post_type_object( $type )->labels->name; }
		$orders = array( 'post_date' => __( 'Added Recently', 'paid-membership' ), 'rand' => __( 'Random', 'paid-membership' ) );
		if ( ! empty( $options['rateStarReview'] ) ) { $orders += array( 'rateStarReview_rating' => __( 'Rating', 'paid-membership' ), 'rateStarReview_ratingNumber' => __( 'Ratings Number', 'paid-membership' ), 'rateStarReview_ratingPoints' => __( 'Rate Popularity', 'paid-membership' ) ); }
		if ( $p['cat'] && ! empty( $options['rateStarReview'] ) ) {
			foreach ( array_slice( $orders, 2, null, true ) as $key => $label ) {
				/* translators: %1$s: rating sort label. */
				$orders[ $key . '_category' . $p['cat'] ] = sprintf( __( '%1$s in Category', 'paid-membership' ), $label );
			}
		}
		ob_start();
		echo '<div class="vwpm-catalog-fragment" data-layout="' . esc_attr( $p['layout'] ) . '" data-page-url="' . esc_url( self::link( $base, $p, array() ) ) . '">';
		if ( in_array( $p['scope'], array( 'buyer', 'creator' ), true ) ) { Content_Workspace::header( $p, $base, $options ); }
		self::layouts( $p, $base );
		if ( is_user_logged_in() ) { if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); } if ( ! headers_sent() ) { nocache_headers(); } }
		$use_tabs = $p['tabs'] && '0' !== $p['tabs'];
		$use_menu = $p['menu'] && '0' !== $p['menu'];
		if ( $use_tabs && ( $p['st'] || $p['sa'] ) ) {
			echo '<div class="vwpm-catalog-tabs">';
			foreach ( array( array( 'type', 'ttype', $types, $p['st'] ), array( 'access', 'tacc', $access, $p['sa'] ) ) as $group ) {
				if ( ! $group[3] ) { continue; }
				echo '<nav class="ui ' . ( count( $group[2] ) > 6 ? 'mini' : 'tiny' ) . ' compact buttons vwpm-filter-buttons" aria-label="' . esc_attr( 'type' === $group[0] ? __( 'Content types', 'paid-membership' ) : __( 'Access', 'paid-membership' ) ) . '">';
				foreach ( $group[2] as $key => $label ) { echo '<a class="ui button ' . ( (string) $key === $p[ $group[1] ] ? 'active' : '' ) . '"' . ( (string) $key === $p[ $group[1] ] ? ' aria-current="true"' : '' ) . ' data-catalog-link href="' . esc_url( self::link( $base, $p, array( $group[0] => $key, 'page' => 1 ) ) ) . '">' . wp_kses_post( self::control_icon( $group[0] . '-' . $key ) ) . esc_html( $label ) . '</a>'; }
				echo '</nav>';
			}
			echo '</div>';
		}
		echo '<form class="ui small form vwpm-catalog-filters" method="get" action="' . esc_url( preg_replace( '/\?.*$/', '', $base ) ) . '">';
		$carry = array(); parse_str( wp_parse_url( self::link( $base, $p, array( 'page' => 1 ) ), PHP_URL_QUERY ) ?: '', $carry );
		$shown = array();
		echo '<div class="vwpm-catalog-main-filters">';
		if ( 'creator' === $p['scope'] ) {
			$shown[] = 'status';
			$statuses = array( '' => __( 'Current content', 'paid-membership' ) );
			foreach ( array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ) as $key ) { $status = get_post_status_object( $key ); if ( $status ) { $statuses[ $key ] = $status->label; } }
			self::select( $p, 'status', __( 'Publication status', 'paid-membership' ), $statuses );
		}
		if ( $use_menu ) {
			if ( $p['sc'] ) { $shown[] = 'category'; self::categories( $p ); }
			if ( $p['so'] ) { $shown[] = 'order'; self::select( $p, 'order', __( 'Order By', 'paid-membership' ), $orders ); }
		}
		foreach ( array( array( 'type', 'st', __( 'Type', 'paid-membership' ), $types ), array( 'access', 'sa', __( 'Access', 'paid-membership' ), $access ), array( 'order', 'so', __( 'Order By', 'paid-membership' ), $orders ) ) as $field ) {
			if ( ! $p[ $field[1] ] || ( $use_tabs && in_array( $field[0], array( 'type', 'access' ), true ) ) || ( $use_menu && 'order' === $field[0] ) ) { continue; }
			$shown[] = $field[0]; self::select( $p, $field[0], $field[2], $field[3] );
		}
		if ( $p['sc'] && ! $use_menu ) { $shown[] = 'category'; self::categories( $p ); }
		foreach ( array( 'tags' => 'sg', 'name' => 'sn' ) as $key => $flag ) {
			if ( ! $p[ $flag ] ) { continue; } $shown[] = $key;
			$label = 'tags' === $key ? __( 'Tags', 'paid-membership' ) : __( 'Name', 'paid-membership' );
			echo '<label class="field vwpm-search-field" for="vwpm-' . esc_attr( $p['id'] . '-' . $key ) . '">' . wp_kses_post( self::control_icon( $key ) ) . esc_html( $label ) . '<input id="vwpm-' . esc_attr( $p['id'] . '-' . $key ) . '" type="search" name="' . esc_attr( 'vwpm_catalog[' . $p['id'] . '][' . $key . ']' ) . '" value="' . esc_attr( $p[ $key ] ) . '"></label>';
		}
		foreach ( $shown as $key ) { unset( $carry['vwpm_catalog'][ $p['id'] ][ $key ] ); }
		self::hidden( $carry );
		if ( $shown ) { echo '<button class="ui tiny button" type="submit">' . wp_kses_post( self::control_icon( 'search' ) ) . esc_html__( 'Search', 'paid-membership' ) . '</button>'; }
		echo '</div><div class="vwpm-catalog-items"' . ( $p['pr'] ? ' style="--vwpm-columns:' . esc_attr( $p['pr'] ) . '"' : '' ) . '>';
		foreach ( $items as $item ) { if ( 'legacy' === $p['layout'] ) { self::card( $item, $options ); } else { Content_Cards::render( $item, $options, $p['scope'] ); } }
		if ( ! $items ) { echo '<p>' . esc_html__( 'No content.', 'paid-membership' ) . '</p>'; }
		echo '</div>';
		if ( $p['sp'] ) {
			echo '<nav class="vwpm-catalog-pagination" aria-label="' . esc_attr__( 'Content pagination', 'paid-membership' ) . '">';
			if ( $p['page'] > 1 ) { echo '<a class="ui button" data-catalog-link rel="prev" href="' . esc_url( self::link( $base, $p, array( 'page' => $p['page'] - 1 ) ) ) . '">' . wp_kses_post( self::control_icon( 'previous' ) ) . esc_html__( 'Previous', 'paid-membership' ) . '</a>'; }
			/* translators: %1$d: current catalog page number. */
			echo '<span aria-current="page">' . esc_html( sprintf( __( 'Page %1$d', 'paid-membership' ), $p['page'] ) ) . '</span>';
			if ( $has_next ) { echo '<a class="ui button" data-catalog-link rel="next" href="' . esc_url( self::link( $base, $p, array( 'page' => $p['page'] + 1 ) ) ) . '">' . esc_html__( 'Next', 'paid-membership' ) . wp_kses_post( self::control_icon( 'next' ) ) . '</a>'; }
			echo '</nav>';
		}
		echo '</form><p class="vwpm-catalog-status screen-reader-text" role="status" aria-live="polite"></p></div>';
		return ob_get_clean();
	}

	/** Internal rendering contract shared with the two actor-bound workspaces. */
	public static function layouts( $p, $base, $enhance = true ) {
		if ( empty( $p['sl'] ) ) { return; }
		$labels = array( 'legacy' => __( 'Styled tiles', 'paid-membership' ), 'grid' => __( 'Cards', 'paid-membership' ), 'list' => __( 'List', 'paid-membership' ), 'feed' => __( 'Creator feed', 'paid-membership' ), 'justified' => __( 'Justified', 'paid-membership' ) );
		if ( in_array( $p['scope'], array( 'buyer', 'creator' ), true ) ) { $labels['legacy'] = __( 'Classic view', 'paid-membership' ); }
		if ( 'buyer' === $p['scope'] && 'subscriptions' === $p['source'] ) { unset( $labels['legacy'] ); }
		echo '<nav class="ui tiny compact buttons vwpm-layout-switcher" aria-label="' . esc_attr__( 'Listing layout', 'paid-membership' ) . '">';
		foreach ( $labels as $key => $label ) {
			$enhance_link = $enhance && ( 'legacy' !== $key || in_array( $p['scope'], array( 'public', 'following' ), true ) );
			echo '<a class="ui button vwpm-layout-choice' . ( $key === $p['layout'] ? ' active' : '' ) . '"' . ( $enhance_link ? ' data-catalog-link' : '' ) . ( $key === $p['layout'] ? ' aria-current="true"' : '' ) . ' href="' . esc_url( self::link( $base, $p, array( 'layout' => $key ) ) ) . '">' . wp_kses_post( self::control_icon( 'layout-' . $key ) ) . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	}

	public static function pagination( $p, $base, $has_next ) {
		echo '<nav class="vwpm-catalog-pagination" aria-label="' . esc_attr__( 'Content pagination', 'paid-membership' ) . '">';
		if ( $p['page'] > 1 ) { echo '<a class="ui tiny button vwpm-action" data-catalog-link rel="prev" href="' . esc_url( self::link( $base, $p, array( 'page' => $p['page'] - 1 ) ) ) . '">' . wp_kses_post( self::control_icon( 'previous' ) ) . esc_html__( 'Previous', 'paid-membership' ) . '</a>'; }
		/* translators: %1$d: current catalog page number. */
		echo '<span aria-current="page">' . esc_html( sprintf( __( 'Page %1$d', 'paid-membership' ), $p['page'] ) ) . '</span>';
		if ( $has_next ) { echo '<a class="ui tiny button vwpm-action" data-catalog-link rel="next" href="' . esc_url( self::link( $base, $p, array( 'page' => $p['page'] + 1 ) ) ) . '">' . esc_html__( 'Next', 'paid-membership' ) . wp_kses_post( self::control_icon( 'next' ) ) . '</a>'; }
		echo '</nav>';
	}

	private static function categories( $p ) {
		$categories = array( 0 => __( 'All Categories', 'paid-membership' ) );
		foreach ( get_categories( array( 'number' => 100, 'hide_empty' => true ) ) as $cat ) { $categories[ $cat->term_id ] = $cat->name; }
		if ( $p['cat'] && ! isset( $categories[ $p['cat'] ] ) ) { $cat = get_term( $p['cat'], 'category' ); if ( $cat instanceof \WP_Term ) { $categories[ $cat->term_id ] = $cat->name; } }
		self::select( $p, 'category', __( 'Category', 'paid-membership' ), $categories );
	}

	/** Decorative Fomantic icons keep the translated control label as its accessible name. */
	private static function control_icon( $key ) {
		$icons = array(
			'layout-legacy' => 'th large', 'layout-grid' => 'th', 'layout-list' => 'list', 'layout-feed' => 'stream', 'layout-justified' => 'images',
			'type-' => 'fire', 'type-all' => 'layer group', 'type-post' => 'file alternate', 'type-video' => 'video', 'type-picture' => 'image',
			'type-download' => 'download', 'type-channel' => 'broadcast tower', 'type-webcam' => 'camera', 'type-forum' => 'comments',
			'type-topic' => 'comment alternate', 'type-message' => 'envelope', 'type-reply' => 'reply', 'type-product' => 'shopping bag',
			'access-' => 'filter', 'access-premium' => 'gem', 'access-subscription' => 'users', 'access-paid' => 'lock', 'access-free' => 'unlock',
			'category' => 'folder open', 'order' => 'sort amount down', 'type' => 'layer group', 'access' => 'key', 'status' => 'clipboard check',
			'tags' => 'tags', 'name' => 'font', 'search' => 'search', 'previous' => 'angle left', 'next' => 'angle right',
		);
		$icon = $icons[ $key ] ?? 'file';
		return '<i class="' . esc_attr( $icon ) . ' icon" aria-hidden="true"></i>';
	}

	private static function select( $p, $key, $label, $choices ) {
		$value = self::state( $p )[ $key ];
		$search = 'category' === $key;
		echo '<label class="field" for="vwpm-' . esc_attr( $p['id'] . '-' . $key ) . '">' . wp_kses_post( self::control_icon( $key ) ) . esc_html( $label ) . '<select class="ui compact' . ( $search ? ' search vwpm-category-control' : '' ) . ' dropdown" id="vwpm-' . esc_attr( $p['id'] . '-' . $key ) . '" name="' . esc_attr( 'vwpm_catalog[' . $p['id'] . '][' . $key . ']' ) . '"';
		if ( $search ) { echo ' data-vwpm-category-search data-vwpm-error="' . esc_attr__( 'Category search is unavailable. Choose a loaded category or reload to try again.', 'paid-membership' ) . '" data-vwpm-label="' . esc_attr__( 'Category', 'paid-membership' ) . '" data-vwpm-endpoint="' . esc_url( rest_url( 'wp/v2/categories' ) ) . '" data-vwpm-all="' . esc_attr__( 'All Categories', 'paid-membership' ) . '" title="' . esc_attr__( 'Type at least two characters to search public categories.', 'paid-membership' ) . '"'; }
		echo '>';
		foreach ( $choices as $id => $text ) { echo '<option value="' . esc_attr( $id ) . '" ' . selected( (string) $value, (string) $id, false ) . '>' . esc_html( $text ) . '</option>'; }
		echo '</select></label>';
	}

	private static function hidden( $fields, $prefix = '' ) {
		foreach ( $fields as $key => $value ) {
			$name = $prefix ? $prefix . '[' . $key . ']' : $key;
			if ( is_array( $value ) ) { self::hidden( $value, $name ); }
			else { echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">'; }
		}
	}

	private static function card( $item, $options ) {
		$audio = Audio_Download::descriptor( $item );
		$age = \VWpaidMembership::humanAge( time() - strtotime( $item->post_date ) );
		$image = get_the_post_thumbnail_url( $item->ID, 'post-thumbnail' ) ?: plugins_url( 'default_picture.png', dirname( __DIR__ ) . '/paid-membership.php' );
		$price = 0;
		switch ( $options['paid_handler'] ?? '' ) {
			case 'micropayments': $price = get_post_meta( $item->ID, 'micropayments_price', true ); break;
			case 'mycred': $sale = get_post_meta( $item->ID, 'myCRED_sell_content', true ); $price = is_array( $sale ) ? ( $sale['price'] ?? 0 ) : 0; break;
			case 'woocommerce': $product_id = absint( self::scalar( get_post_meta( $item->ID, 'vw_micropay_productid', true ) ) ); $product = $product_id ? get_post( $product_id ) : null; $price = $product && 'product' === $product->post_type ? get_post_meta( $product->ID, '_price', true ) : 0; break;
		}
		$url = get_permalink( $item->ID );
		echo '<article class="videowhisperContent" data-content-id="' . esc_attr( $item->ID ) . '"><a href="' . esc_url( $url ) . '"><div class="videowhisperContentTitle">' . esc_html( wp_trim_words( $item->post_title, 5 ) ) . '</div></a><div class="videowhisperContentType">' . esc_html( $audio ? __( 'Audio', 'paid-membership' ) : get_post_type_object( $item->post_type )->labels->singular_name ) . '</div><div class="videowhisperContentDate">' . esc_html( $age ) . '</div>';
		if ( is_numeric( $price ) && is_finite( (float) $price ) && (float) $price > 0 ) { echo '<div class="videowhisperContentPrice"><span class="ui tag label tiny red">' . esc_html( number_format( (float) $price, 2, '.', '' ) ) . '</span></div>'; }
		if ( get_post_meta( $item->ID, 'vw_subscription_tier', true ) ) { echo '<div class="videowhisperContentSubscription"><span class="ui tag label tiny orange">' . esc_html__( 'Subscription', 'paid-membership' ) . '</span></div>'; }
		if ( ! empty( $options['rateStarReview'] ) ) { echo '<div class="videowhisperContentRating">'; Content_Cards::social( $item, $options ); echo '</div>'; }
		$edit_page_id = absint( self::scalar( $options['p_videowhisper_content_edit'] ?? 0 ) );
		$edit_page = $edit_page_id ? get_post( $edit_page_id ) : null;
		$user = wp_get_current_user();
		if ( ! empty( $options['editContent'] ) && $edit_page && 'page' === $edit_page->post_type && 'publish' === $edit_page->post_status && $user->ID && ( (int) $item->post_author === (int) $user->ID || in_array( 'administrator', $user->roles, true ) ) && \VWpaidMembership::rolesUser( $options['rolesSeller'] ?? '', $user ) ) {
			echo '<a class="ui tiny button videowhisperContentEdit" href="' . esc_url( add_query_arg( 'editID', $item->ID, get_permalink( $edit_page ) ) ) . '">' . esc_html__( 'Edit', 'paid-membership' ) . '</a>';
		}
		// Preserve existing paid title/poster merchandising, never serialize body or unapproved clips.
		echo '<a class="vwpm-preview-link" href="' . esc_url( $url ) . '"><img class="videowhisperPreviewImg" src="' . esc_url( $image ) . '" width="' . esc_attr( absint( self::scalar( $options['thumbWidth'] ?? 256 ) ) ) . '" height="' . esc_attr( absint( self::scalar( $options['thumbHeight'] ?? 256 ) ) ) . '" alt="' . esc_attr( $item->post_title ) . '" loading="lazy">';
		Content_Cards::hover_preview( $item, $options );
		echo '</a>';
		echo wp_kses_post( Membership_Availability::notice( $item->ID ) );
		if ( $audio ) {
			echo '<div class="vwpm-legacy-audio">';
			echo Audio_Download::render_metadata( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped descriptor markup.
			echo Audio_Download::render_sample( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Approved independent sample, outside navigation link.
			echo '</div>';
		}
		echo '</article>';
	}
}
