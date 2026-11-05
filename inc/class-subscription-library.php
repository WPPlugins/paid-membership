<?php
/** Current-actor subscription benefits; no billing, media serialization or grant writes. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Subscription_Library {

	const BATCH_SIZE = 50;
	const MAX_BATCHES = 10;
	const CURSOR_TTL = 1800;

	private static function result() {
		return array( 'items' => array(), 'has_next' => false, 'has_previous' => false, 'continuation_pending' => false, 'direction' => 'next', 'next_cursor' => '', 'previous_cursor' => '', 'continue_cursor' => '', 'examined' => 0, 'batches' => 0, 'error' => '', 'actor_id' => get_current_user_id(), 'site_id' => get_current_blog_id() );
	}

	/** A cursor is navigation data, never a grant; boundaries stay opaque to the browser. */
	private static function binding( $p ) {
		$fields = array_intersect_key( $p, array_flip( array( 'id', 'scope', 'source', 'pp', 'types', 'ttype', 'author_id', 'ids', 'id_list', 'cat', 'tags', 'name', 'collection', 'ob', 'invalid' ) ) );
		$policy = array();
		foreach ( array( 'VWpaidMembershipOptions', 'VWvideoShareOptions', 'VWpictureGalleryOptions' ) as $key ) {
			$options = get_option( $key );
			$policy[ $key ] = is_array( $options ) ? array_intersect_key( $options, array_flip( array( 'postTypesPaid', 'custom_post', 'custom_taxonomy', 'watchList', 'vod_role_playlist', 'vwls_channel', 'role_gallery', 'roleModerators' ) ) ) : null;
		}
		return hash( 'sha256', wp_json_encode( array( 1, get_current_blog_id(), get_current_user_id(), hash( 'sha256', wp_get_session_token() ), $fields, $policy ) ) );
	}

	private static function crypto_ready() {
		return function_exists( 'openssl_encrypt' ) && function_exists( 'openssl_decrypt' ) && function_exists( 'openssl_get_cipher_methods' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );
	}

	private static function key() {
		return hash_hmac( 'sha256', 'vwpm-subscription-library-cursor-v1', wp_salt( 'auth' ), true );
	}

	private static function encode_cursor( $p, $direction, $boundary ) {
		try {
			$iv = random_bytes( 12 );
			$tag = '';
			$plain = wp_json_encode( array( 'v' => 1, 'expires' => time() + self::CURSOR_TTL, 'direction' => $direction, 'boundary' => $boundary ) );
			$cipher = openssl_encrypt( $plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, self::binding( $p ), 16 );
			if ( false === $cipher || 16 !== strlen( $tag ) ) { return ''; }
			$data = rtrim( strtr( base64_encode( $iv . $tag . $cipher ), '+/', '-_' ), '=' );
			return $data . '.' . hash_hmac( 'sha256', $data, self::key() );
		} catch ( \Throwable $error ) { return ''; }
	}

	private static function decode_cursor( $p, $token ) {
		if ( ! is_string( $token ) || strlen( $token ) > 2048 || ! preg_match( '/\A([A-Za-z0-9_-]+)\.([a-f0-9]{64})\z/', $token, $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[1], self::key() ), $parts[2] ) ) { return false; }
		$data = base64_decode( strtr( $parts[1], '-_', '+/' ), true );
		if ( false === $data || strlen( $data ) < 29 ) { return false; }
		try {
			$plain = openssl_decrypt( substr( $data, 28 ), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr( $data, 0, 12 ), substr( $data, 12, 16 ), self::binding( $p ) );
			$value = is_string( $plain ) ? json_decode( $plain, true, 8 ) : null;
		} catch ( \Throwable $error ) { return false; }
		if ( ! is_array( $value ) || 1 !== ( $value['v'] ?? null ) || ! is_int( $value['expires'] ?? null ) || $value['expires'] <= time() || $value['expires'] > time() + self::CURSOR_TTL || ! in_array( $value['direction'] ?? '', array( 'next', 'previous' ), true ) || ! self::valid_boundary( $value['boundary'] ?? null ) ) { return false; }
		return $value;
	}

	private static function valid_boundary( $boundary ) {
		if ( ! is_array( $boundary ) || ! is_int( $boundary['id'] ?? null ) || $boundary['id'] <= 0 || ! is_string( $boundary['date'] ?? null ) || ! preg_match( '/\A([0-9]{4})-([0-9]{2})-([0-9]{2}) ([0-9]{2}):([0-9]{2}):([0-9]{2})\z/', $boundary['date'], $parts ) ) { return false; }
		// Preserve the native legacy GMT sentinel while rejecting malformed signed data.
		return '0000-00-00 00:00:00' === $boundary['date'] || ( wp_checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1], $boundary['date'] ) && (int) $parts[4] < 24 && (int) $parts[5] < 60 && (int) $parts[6] < 60 );
	}

	private static function boundary( $post ) {
		return array( 'date' => $post->post_date_gmt, 'id' => (int) $post->ID );
	}

	private static function provider_options( $key, $class ) {
		$options = get_option( $key );
		if ( is_array( $options ) && $options ) { return $options; }
		if ( ! is_array( $options ) && false !== $options && null !== $options ) { return array( '_vwpm_invalid_claim' => true ); }
		if ( is_callable( array( $class, 'getOptions' ) ) ) {
			try { $options = $class::getOptions(); } catch ( \Throwable $error ) { return array( '_vwpm_invalid_claim' => true ); }
		}
		return is_array( $options ) ? $options : ( false === $options || null === $options ? array() : array( '_vwpm_invalid_claim' => true ) );
	}

	private static function valid_provider_type( $options ) {
		return empty( $options['_vwpm_invalid_claim'] ) && ( ! array_key_exists( 'custom_post', $options ) || ( is_string( $options['custom_post'] ) && (bool) preg_match( '/\A[a-z0-9_-]{1,20}\z/', $options['custom_post'] ) ) );
	}

	/** Enumerate key names only in the exact current-site model, including manual grants. */
	private static function authors() {
		global $wpdb;
		$prefix = substr( Commerce_Context::key( 'vw_client_subscription_1' ), 0, -1 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core table, prepared owner/prefix; values use the scoped metadata API below.
		$keys = $wpdb->get_col( $wpdb->prepare( "SELECT meta_key FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key LIKE %s", get_current_user_id(), $wpdb->esc_like( $prefix ) . '%' ) );
		if ( $wpdb->last_error ) { throw new \RuntimeException( 'subscription_library_authors' ); }
		$authors = array();
		foreach ( $keys as $key ) {
			if ( ! preg_match( '/\A' . preg_quote( $prefix, '/' ) . '([1-9][0-9]*)\z/', $key, $match ) || strlen( $match[1] ) > strlen( (string) PHP_INT_MAX ) || (string) (int) $match[1] !== $match[1] ) { continue; }
			$id = (int) $match[1];
			if ( ! isset( $authors[ $id ] ) && get_userdata( $id ) && true === \VWpaidMembership::subscription_allows( get_current_user_id(), $id, 1 ) ) {
				$tier = get_user_meta( get_current_user_id(), 'vw_client_subscription_' . $id, true );
				if ( is_numeric( $tier ) && (int) $tier > 0 ) { $authors[ $id ] = (int) $tier; }
			}
		}
		return $authors;
	}

	/** A tier grant and the complete owning provider verdict are separate requirements. */
	private static function eligible( $post, $options, $providers, &$grants ) {
		if ( ! Content_Cards::public_summary( $post, $options ) || 'product' === $post->post_type ) { return false; }
		$tier = get_post_meta( $post->ID, 'vw_subscription_tier', true );
		if ( ! ( is_int( $tier ) || is_string( $tier ) ) || ! preg_match( '/\A[1-9][0-9]*\z/', (string) $tier ) || strlen( (string) $tier ) > strlen( (string) PHP_INT_MAX ) || (string) (int) $tier !== (string) $tier || ! (int) $post->post_author ) { return false; }
		$grant_key = $post->post_author . ':' . $tier;
		if ( ! array_key_exists( $grant_key, $grants ) ) {
			try { $grants[ $grant_key ] = true === \VWpaidMembership::subscription_allows( get_current_user_id(), (int) $post->post_author, (int) $tier ); } catch ( \Throwable $error ) { $grants[ $grant_key ] = false; }
		}
		if ( ! $grants[ $grant_key ] ) { return false; }
		$video = 'video' === $post->post_type || $post->post_type === ( $providers['video']['custom_post'] ?? 'video' ) || metadata_exists( 'post', $post->ID, 'video-source-file' ) || metadata_exists( 'post', $post->ID, 'video-adaptive' );
		$picture = 'picture' === $post->post_type || $post->post_type === ( $providers['picture']['custom_post'] ?? 'picture' ) || metadata_exists( 'post', $post->ID, 'picture-source-file' ) || metadata_exists( 'post', $post->ID, '_vwpg_media' );
		if ( $video && $picture ) { return false; }
		try {
			if ( $video ) {
				if ( ! $providers['vod_ready'] || ! is_callable( array( '\VWvideoShare', 'video_access_error' ) ) ) { return false; }
				if ( ! is_string( $providers['video']['watchList'] ?? null ) || ! is_string( $providers['video']['custom_taxonomy'] ?? null ) || ! isset( $providers['video']['vod_role_playlist'] ) || ! is_scalar( $providers['video']['vod_role_playlist'] ) ) { return false; }
				return '' === \VWvideoShare::video_access_error( $post, $providers['video'] );
			}
			if ( $picture ) {
				return Library_Gallery_Terms::allowed( $post, $providers['picture'] );
			}
			return true === \VWpaidMembership::can_read_protected_post( $post->ID );
		} catch ( \Throwable $error ) { return false; }
	}

	/** Fixed-size keyset query. Filters are scoped to this exact WP_Query instance. */
	private static function candidates( $p, $options, $types, $authors, $boundary, $direction ) {
		global $wpdb;
		$args = array( 'post_type' => $types, 'post_status' => 'publish', 'has_password' => false, 'author__in' => array_keys( $authors ), 'posts_per_page' => self::BATCH_SIZE, 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'orderby' => 'none', 'suppress_filters' => false, 'meta_query' => array( array( 'key' => 'vw_subscription_tier', 'value' => array( 1, max( $authors ) ), 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ) ) );
		if ( $p['id_list'] ) { $args['post__in'] = $p['id_list']; }
		if ( $p['cat'] ) { $args['cat'] = $p['cat']; }
		if ( $p['name'] ) { $args['s'] = $p['name']; $args['search_columns'] = array( 'post_title' ); }
		if ( $p['tags'] ) { $args['tag_slug__and'] = array_slice( array_map( 'trim', explode( ',', $p['tags'] ) ), 0, 50 ); }
		if ( $p['collection'] ) {
			$taxonomy = is_string( $options['custom_taxonomy'] ?? null ) ? sanitize_key( $options['custom_taxonomy'] ) : '';
			if ( ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) { return array(); }
			$args['tax_query'] = array( array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $p['collection'] ) );
		}
		$query = new \WP_Query();
		$where = static function ( $sql, $current ) use ( $query, $boundary, $direction, $wpdb ) {
			if ( $current !== $query || ! $boundary ) { return $sql; }
			if ( 'previous' === $direction ) {
				return $sql . $wpdb->prepare( " AND ({$wpdb->posts}.post_date_gmt > %s OR ({$wpdb->posts}.post_date_gmt = %s AND {$wpdb->posts}.ID > %d))", $boundary['date'], $boundary['date'], $boundary['id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core table identifier only; boundary values are prepared.
			}
			return $sql . $wpdb->prepare( " AND ({$wpdb->posts}.post_date_gmt < %s OR ({$wpdb->posts}.post_date_gmt = %s AND {$wpdb->posts}.ID < %d))", $boundary['date'], $boundary['date'], $boundary['id'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core table identifier only; boundary values are prepared.
		};
		$order = static function ( $sql, $current ) use ( $query, $direction, $wpdb ) {
			if ( $current !== $query ) { return $sql; }
			return 'previous' === $direction ? "{$wpdb->posts}.post_date_gmt ASC, {$wpdb->posts}.ID ASC" : "{$wpdb->posts}.post_date_gmt DESC, {$wpdb->posts}.ID DESC";
		};
		add_filter( 'posts_where', $where, 1000, 2 );
		add_filter( 'posts_orderby', $order, 1000, 2 );
		try {
			$posts = $query->query( $args );
			if ( $wpdb->last_error ) { throw new \RuntimeException( 'subscription_library_query' ); }
		} finally {
			remove_filter( 'posts_where', $where, 1000 );
			remove_filter( 'posts_orderby', $order, 1000 );
		}
		return is_array( $posts ) ? $posts : array();
	}

	/** Internal result contract; all actor and site authority comes from WordPress. */
	public static function page( $p, $options ) {
		$result = self::result();
		if ( ! is_user_logged_in() || 'buyer' !== ( $p['scope'] ?? '' ) || 'subscriptions' !== ( $p['source'] ?? '' ) ) { $result['error'] = 'not_allowed'; return $result; }
		if ( ! empty( $p['invalid'] ) ) { $result['error'] = 'invalid_query'; return $result; }
		$cursor = $p['cursor'] ?? '';
		if ( '' !== $cursor && ! self::crypto_ready() ) { $result['error'] = 'navigation_unavailable'; return $result; }
		$state = '' === $cursor ? array( 'direction' => 'next', 'boundary' => null ) : self::decode_cursor( $p, $cursor );
		if ( false === $state ) { $result['error'] = 'invalid_cursor'; return $result; }
		$direction = $state['direction'];
		$result['direction'] = $direction;
		try { $authors = self::authors(); } catch ( \Throwable $error ) { $result['error'] = 'query_unavailable'; return $result; }
		if ( $p['author_id'] ) { $authors = array_intersect_key( $authors, array( $p['author_id'] => true ) ); }
		if ( ! $authors ) { return $result; }
		if ( ! self::crypto_ready() ) { $result['error'] = 'navigation_unavailable'; return $result; }
		$paid_types = is_string( $options['postTypesPaid'] ?? null ) ? array_map( 'sanitize_key', array_map( 'trim', explode( ',', $options['postTypesPaid'] ) ) ) : array();
		$types = array_values( array_filter( array_intersect( $p['types'], $paid_types ), static function ( $type ) { return 'product' !== $type && is_post_type_viewable( $type ); } ) );
		if ( $p['ttype'] && 'all' !== $p['ttype'] ) { $types = array_values( array_intersect( $types, array( $p['ttype'] ) ) ); }
		if ( ! $types ) { return $result; }
		$vod_file = WP_PLUGIN_DIR . '/video-share-vod/video-share-vod.php';
		$vod_header = is_readable( $vod_file ) ? get_file_data( $vod_file, array( 'version' => 'Version' ) ) : array();
		$providers = array( 'video' => self::provider_options( 'VWvideoShareOptions', '\VWvideoShare' ), 'picture' => self::provider_options( 'VWpictureGalleryOptions', '\VWpictureGallery' ), 'vod_ready' => version_compare( $vod_header['version'] ?? '0', '3.1.10', '>=' ) );
		// A malformed registration cannot demote unknown media to generic commerce.
		if ( ! self::valid_provider_type( $providers['video'] ) || ! self::valid_provider_type( $providers['picture'] ) ) { $result['error'] = 'provider_unavailable'; return $result; }
		$boundary = $state['boundary']; $found = array(); $seen = array(); $grants = array(); $exhausted = false;
		try {
			for ( $batch = 0; $batch < self::MAX_BATCHES && count( $found ) <= $p['pp']; ++$batch ) {
				$posts = self::candidates( $p, $options, $types, $authors, $boundary, $direction );
				if ( get_current_user_id() !== $result['actor_id'] || get_current_blog_id() !== $result['site_id'] ) { $result['error'] = 'context_changed'; return $result; }
				++$result['batches'];
				foreach ( $posts as $post ) {
					++$result['examined'];
					if ( ! $post instanceof \WP_Post || ! self::valid_boundary( self::boundary( $post ) ) ) { $result['error'] = 'query_unavailable'; return $result; }
					$boundary = self::boundary( $post );
					$allowed = ! isset( $seen[ $post->ID ] ) && in_array( $post->post_type, $types, true ) && self::eligible( $post, $options, $providers, $grants );
					if ( get_current_user_id() !== $result['actor_id'] || get_current_blog_id() !== $result['site_id'] ) { $result['error'] = 'context_changed'; return $result; }
					if ( $allowed ) { $found[] = $post; $seen[ $post->ID ] = true; }
					if ( count( $found ) > $p['pp'] ) { break; }
				}
				if ( count( $posts ) < self::BATCH_SIZE ) { $exhausted = true; break; }
			}
		} catch ( \Throwable $error ) { $result['error'] = 'query_unavailable'; return $result; }
		$lookahead = count( $found ) > $p['pp'];
		$items = array_slice( $found, 0, $p['pp'] );
		$result['items'] = 'previous' === $direction ? array_reverse( $items ) : $items;
		$has_more = $lookahead ? true : ( $exhausted ? false : null );
		$edge = $items ? self::boundary( end( $items ) ) : $boundary;
		$result['continuation_pending'] = null === $has_more;
		if ( 'next' === $direction ) {
			$result['has_next'] = $has_more;
			$result['has_previous'] = $state['boundary'] ? null : false;
			if ( true === $has_more ) { $result['next_cursor'] = self::encode_cursor( $p, 'next', $edge ); }
			if ( $state['boundary'] && $result['items'] ) { $result['previous_cursor'] = self::encode_cursor( $p, 'previous', self::boundary( $result['items'][0] ) ); }
			elseif ( $state['boundary'] ) { $result['previous_cursor'] = self::encode_cursor( $p, 'previous', $state['boundary'] ); }
		} else {
			$result['has_previous'] = $has_more;
			$result['has_next'] = null;
			if ( true === $has_more ) { $result['previous_cursor'] = self::encode_cursor( $p, 'previous', $edge ); }
			if ( $result['items'] ) { $result['next_cursor'] = self::encode_cursor( $p, 'next', self::boundary( $result['items'][ count( $result['items'] ) - 1 ] ) ); }
			else { $result['next_cursor'] = self::encode_cursor( $p, 'next', $state['boundary'] ); }
		}
		if ( $result['continuation_pending'] && $edge ) { $result['continue_cursor'] = self::encode_cursor( $p, $direction, $edge ); }
		if ( ( true === $has_more || $result['continuation_pending'] ) && '' === ( $result['continue_cursor'] ?: ( 'next' === $direction ? $result['next_cursor'] : $result['previous_cursor'] ) ) ) { $result = self::result(); $result['error'] = 'navigation_unavailable'; }
		return $result;
	}

	/** Approved independent public previews only; never body media or featured-image fallback. */
	public static function render_items( $result, $options ) {
		if ( ! is_user_logged_in() || get_current_user_id() !== ( $result['actor_id'] ?? 0 ) || get_current_blog_id() !== ( $result['site_id'] ?? 0 ) ) { return; }
		foreach ( $result['items'] as $post ) {
			$type = get_post_type_object( $post->post_type );
			if ( ! $type || ! Content_Cards::public_summary( $post, $options ) ) { continue; }
			$creator = get_userdata( $post->post_author );
			$poster = Library_Poster::resolve( $post->ID );
			$aspect = Content_Cards::aspect( $post, $poster );
			$url = get_permalink( $post ); $creator_url = $creator ? get_author_posts_url( $creator->ID ) : '';
			if ( get_current_user_id() !== $result['actor_id'] || get_current_blog_id() !== $result['site_id'] ) { return; }
			echo '<article class="videowhisperContent vwpm-card" data-content-id="' . esc_attr( $post->ID ) . '" data-vwpm-aspect="' . esc_attr( (string) $aspect ) . '" style="--vwpm-aspect:' . esc_attr( (string) $aspect ) . '"><div class="vwpm-card__creator">';
			if ( $creator ) { echo '<a class="vwpm-card__creator-name" href="' . esc_url( $creator_url ) . '">' . esc_html( $creator->display_name ) . '</a>'; }
			echo '</div><div class="vwpm-card__preview">';
			if ( $poster ) { echo '<img class="vwpm-card__image" src="' . esc_url( $poster['url'] ) . '" width="' . esc_attr( $poster['width'] ) . '" height="' . esc_attr( $poster['height'] ) . '" alt="" loading="lazy" decoding="async">'; }
			else { echo '<span class="vwpm-card__placeholder" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span>'; }
			Content_Cards::hover_preview( $post, $options );
			echo '<span class="vwpm-card__type">' . esc_html( Audio_Download::descriptor( $post ) ? __( 'Audio', 'paid-membership' ) : $type->labels->singular_name ) . '</span></div><div class="vwpm-card__body"><h3 class="vwpm-card__title"><a href="' . esc_url( $url ) . '">' . esc_html( $post->post_title ) . '</a></h3><p class="vwpm-badge">' . esc_html__( 'Included with subscriptions', 'paid-membership' ) . '</p>';
			Content_Cards::social( $post, $options );
			echo Audio_Download::render_metadata( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safe audio presentation after the existing access decision.
			echo Audio_Download::render_sample( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Explicitly approved independent public sample only.
			echo '<div class="vwpm-card__actions"><a class="ui tiny button vwpm-action" href="' . esc_url( $url ) . '">' . esc_html__( 'View item', 'paid-membership' ) . '<span aria-hidden="true"> →</span></a></div></div></article>';
		}
		if ( $result['error'] ) {
			if ( 'invalid_cursor' === $result['error'] ) { $message = __( 'This link is no longer valid. Start again to check your current subscriptions.', 'paid-membership' ); }
			elseif ( in_array( $result['error'], array( 'navigation_unavailable', 'provider_unavailable' ), true ) ) { $message = __( 'This view is unavailable. Please contact the site administrator.', 'paid-membership' ); }
			else { $message = __( 'This view could not be loaded. Start again, or contact the site administrator if it keeps happening.', 'paid-membership' ); }
			echo '<p class="vwpm-empty">' . esc_html( $message ) . '</p>';
		}
		elseif ( ! $result['items'] && ! $result['continuation_pending'] ) { echo '<p class="vwpm-empty">' . esc_html__( 'No included content is available in this view right now.', 'paid-membership' ) . '</p>'; }
		if ( $result['continuation_pending'] ) { echo '<p class="vwpm-empty">' . esc_html__( 'More items need to be checked for subscription access.', 'paid-membership' ) . '</p>'; }
	}

	public static function navigation( $result, $p, $base ) {
		echo '<nav class="vwpm-catalog-pagination" aria-label="' . esc_attr__( 'Subscription library navigation', 'paid-membership' ) . '">';
		if ( $result['previous_cursor'] ) {
			$label = true === $result['has_previous'] ? __( 'Previous', 'paid-membership' ) : __( 'Check newer items', 'paid-membership' );
			echo '<a class="ui tiny button vwpm-action" data-catalog-link rel="prev" href="' . esc_url( Content_Catalog::link( $base, $p, array( 'cursor' => $result['previous_cursor'], 'page' => max( 1, $p['page'] - 1 ) ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '<span aria-current="page">' . esc_html__( 'Included with subscriptions', 'paid-membership' ) . '</span>';
		if ( $result['next_cursor'] ) {
			$label = true === $result['has_next'] ? __( 'Next', 'paid-membership' ) : __( 'Check older items', 'paid-membership' );
			echo '<a class="ui tiny button vwpm-action" data-catalog-link' . ( true === $result['has_next'] ? ' rel="next"' : '' ) . ' href="' . esc_url( Content_Catalog::link( $base, $p, array( 'cursor' => $result['next_cursor'], 'page' => $p['page'] + 1 ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		if ( $result['continue_cursor'] ) { echo '<a class="ui tiny button vwpm-action" data-catalog-link data-library-continue href="' . esc_url( Content_Catalog::link( $base, $p, array( 'cursor' => $result['continue_cursor'], 'page' => $p['page'] ) ) ) . '">' . esc_html__( 'Continue checking', 'paid-membership' ) . '</a>'; }
		echo '<a class="ui tiny button vwpm-action" data-catalog-link href="' . esc_url( Content_Catalog::link( $base, $p, array( 'cursor' => '', 'page' => 1 ) ) ) . '">' . esc_html__( 'Start again', 'paid-membership' ) . '</a></nav>';
	}
}
