<?php
/** Reuse only a proven empty native relationship cache inside the complete Gallery guard. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Library_Gallery_Terms {

	private static $depth = 0;

	/** Modified/unknown queries and competing short circuits always use native behavior. */
	private static function exact_query( $query, $post_id, $taxonomy ) {
		global $wpdb;
		if ( ! $query instanceof \WP_Term_Query ) { return false; }
		$expected = array(
			'taxonomy' => array( $taxonomy ), 'object_ids' => array( $post_id ), 'orderby' => 'name', 'order' => 'ASC', 'hide_empty' => false,
			'include' => array(), 'exclude' => array(), 'exclude_tree' => array(), 'number' => 101, 'offset' => 0, 'fields' => 'names',
			'name' => array(), 'slug' => array(), 'term_taxonomy_id' => array(), 'hierarchical' => is_taxonomy_hierarchical( $taxonomy ),
			'search' => '', 'name__like' => '', 'description__like' => '', 'pad_counts' => false, 'get' => '', 'child_of' => 0, 'parent' => '',
			'childless' => false, 'cache_domain' => 'core', 'cache_results' => true, 'update_term_meta_cache' => false,
			'meta_query' => '', 'meta_key' => '', 'meta_value' => '', 'meta_type' => '', 'meta_compare' => '',
		);
		if ( count( $query->query_vars ) !== count( $expected ) ) { return false; }
		foreach ( $expected as $key => $value ) { if ( ! array_key_exists( $key, $query->query_vars ) || $value !== $query->query_vars[ $key ] ) { return false; } }
		// This is a comparison only, never executed SQL. Fixed core identifiers and a validated taxonomy.
		$sql = $wpdb->prepare( "SELECT DISTINCT t.term_id FROM {$wpdb->terms} AS t INNER JOIN {$wpdb->term_taxonomy} AS tt ON t.term_id = tt.term_id INNER JOIN {$wpdb->term_relationships} AS tr ON tr.term_taxonomy_id = tt.term_taxonomy_id WHERE tt.taxonomy IN (%s) AND tr.object_id IN (%d) ORDER BY t.name ASC", $taxonomy, $post_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core table identifiers; values prepared, comparison only.
		if ( ! $expected['hierarchical'] ) { $sql .= ' LIMIT 101'; }
		return preg_replace( '/\s+/', ' ', trim( $sql ) ) === preg_replace( '/\s+/', ' ', trim( $query->request ) );
	}

	private static function only_callback( $callback ) {
		global $wp_filter;
		$hook = $wp_filter['terms_pre_query'] ?? null;
		if ( ! $hook instanceof \WP_Hook ) { return false; }
		foreach ( $hook->callbacks as $callbacks ) {
			foreach ( $callbacks as $entry ) { if ( ( $entry['function'] ?? null ) !== $callback ) { return false; } }
		}
		return true;
	}

	/** Never substitutes an entitlement decision or nonempty term inventory. */
	public static function allowed( $post, $options ) {
		$guard = array( '\VideoWhisper\PictureGallery\Image_Access', 'allowed' );
		if ( ! is_callable( $guard ) ) { return false; }
		++self::$depth;
		try { return self::guarded( $post, $options, $guard ); }
		finally { --self::$depth; }
	}

	private static function guarded( $post, $options, $guard ) {
		$taxonomy = $options['custom_taxonomy'] ?? 'gallery';
		if ( 1 !== self::$depth || ! $post instanceof \WP_Post || ! is_string( $taxonomy ) || ! preg_match( '/\A[a-z0-9_-]{1,32}\z/', $taxonomy ) || ! taxonomy_exists( $taxonomy ) ) { return true === call_user_func( $guard, $post ); }
		$found = false; $cached = wp_cache_get( $post->ID, $taxonomy . '_relationships', false, $found );
		if ( ! $found || array() !== $cached ) { return true === call_user_func( $guard, $post ); }
		$actor = get_current_user_id(); $site = get_current_blog_id(); $generation = wp_cache_get_last_changed( 'terms' ); $used = false;
		$filter = null;
		$filter = static function ( $terms, $query ) use ( &$filter, &$used, $post, $taxonomy, $actor, $site, $generation ) {
			if ( null !== $terms || $used || 1 !== self::$depth || $actor !== get_current_user_id() || $site !== get_current_blog_id() || $generation !== wp_cache_get_last_changed( 'terms' ) || ! self::only_callback( $filter ) || ! self::exact_query( $query, (int) $post->ID, $taxonomy ) ) { return $terms; }
			$found = false; $cached = wp_cache_get( $post->ID, $taxonomy . '_relationships', false, $found );
			if ( ! $found || array() !== $cached ) { return $terms; }
			$used = true;
			// get_terms/get_object_terms/wp_get_object_terms filters still run and may change/veto these names.
			return array();
		};
		add_filter( 'terms_pre_query', $filter, PHP_INT_MAX, 2 );
		try { return true === call_user_func( $guard, $post ); }
		finally { remove_filter( 'terms_pre_query', $filter, PHP_INT_MAX ); }
	}
}
