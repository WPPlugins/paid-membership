<?php
/** Opt-in, site-scoped presentation over native content and subscription workflows. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Creator_Storefront {
	const CONTRACT = 1;

	public static function boot() {
		add_shortcode( 'videowhisper_creator_storefront', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'videowhisper_creator_storefront_edit', array( __CLASS__, 'editor' ) );
		add_shortcode( 'videowhisper_creators', array( __CLASS__, 'directory' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_post_vwpm_storefront_profile', array( __CLASS__, 'handle_save' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'page_assets' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'private_editor' ), 1 );
		add_filter( 'vwml_text_providers_v1', array( __CLASS__, 'translation_providers' ) );
	}

	/** Only opted-in public profile fields on an unrestricted creator home are sources. */
	public static function translation_providers( $providers ) {
		$providers['paid-membership-creators'] = array( 'label' => __( 'Public creator introductions', 'paid-membership' ), 'plugin' => 'paid-membership', 'scope' => 'user', 'format' => 'plain', 'contract' => 1, 'source' => array( __CLASS__, 'translation_source' ), 'permission' => array( __CLASS__, 'translation_permission' ) );
		return $providers;
	}
	public static function writing_languages() {
		$rows = apply_filters( 'vwml_available_languages_v1', array(), 'writing' ); $valid = array();
		foreach ( is_array( $rows ) ? array_slice( $rows, 0, 100, true ) : array() as $locale => $row ) {
			if ( is_string( $locale ) && preg_match( '/^[a-z]{2,8}(?:-[A-Za-z0-9]{2,8})*$/D', $locale ) && is_array( $row ) && is_string( $row['native_name'] ?? null ) ) { $valid[ $locale ] = $row; }
		}
		return $valid;
	}
	private static function source_language( $p ) {
		if ( is_string( $p['source_locale'] ?? null ) && '' !== $p['source_locale'] ) { return $p['source_locale']; }
		foreach ( self::writing_languages() as $locale => $row ) { if ( ! empty( $row['is_source'] ) ) { return $locale; } }
		return '';
	}
	public static function translation_source( $key ) {
		if ( ! is_string( $key ) || ! preg_match( '/^(bio|tagline):([1-9][0-9]{0,9})$/D', $key, $m ) ) { return null; }
		wp_cache_delete( 'VWpaidMembershipOptions', 'options' ); wp_cache_delete( 'alloptions', 'options' );
		$id = (int) $m[2]; clean_user_cache( $id ); wp_cache_delete( $id, 'user_meta' );
		$p = self::profile( $id ); $config = Creator_Setup::config(); $home = (int) ( $config['home_id'] ?? 0 );
		if ( $home > 0 ) { clean_post_cache( $home ); }
		if ( ! $home || ! self::page_url( $home ) || \VWpaidMembership::post_is_restricted( $home ) || ! self::profile_url( $id ) || true !== apply_filters( 'vwpm_public_creator_text_allowed_v1', true, $id, $home ) ) { return null; }
		$text = is_string( $p[ $m[1] ] ?? null ) ? $p[ $m[1] ] : '';
		$text = 'bio' === $m[1] ? sanitize_textarea_field( mb_substr( $text, 0, 2000 ) ) : sanitize_text_field( mb_substr( $text, 0, 160 ) );
		return array( 'text' => $text, 'owner_id' => $id, 'source_locale' => self::source_language( $p ), 'label' => 'bio' === $m[1] ? __( 'Creator biography', 'paid-membership' ) : __( 'Creator introduction', 'paid-membership' ) );
	}
	public static function translation_permission( $operation, $key, $source, $admin ) {
		$fresh = self::translation_source( $key );
		return $fresh && $fresh['owner_id'] === $source['owner_id'] && current_user_can( 'edit_user', $source['owner_id'] ) && ( $admin ? current_user_can( 'manage_options' ) : get_current_user_id() === $source['owner_id'] && self::eligible( $source['owner_id'] ) );
	}
	private static function translated_field( $text, $field, $id ) {
		return apply_filters( 'vwml_translate_text_v1', $text, 'paid-membership-creators', $field . ':' . $id );
	}
	private static function language_editor( $p ) {
		$choices = self::writing_languages(); if ( ! $choices ) { return ''; }
		$saved = self::source_language( $p );
		$selected = isset( $p['schema'] ) ? $saved : apply_filters( 'vwml_writing_language_v1', '' );
		$html = '<p><label for="vwpm-storefront-language">' . esc_html__( 'Writing language', 'paid-membership' ) . '</label><select id="vwpm-storefront-language" name="source_locale">';
		if ( $saved && ! isset( $choices[ $saved ] ) ) { $html .= '<option value="' . esc_attr( $saved ) . '" selected>' . esc_html( $saved ) . '</option>'; }
		foreach ( $choices as $locale => $row ) { $html .= '<option value="' . esc_attr( $locale ) . '" ' . selected( $locale, $selected, false ) . '>' . esc_html( $row['native_name'] ) . '</option>'; }
		return $html . '</select></p>';
	}

	public static function menu() {
		if ( self::eligible( get_current_user_id() ) ) { add_submenu_page( 'paid-membership', __( 'Public creator profile', 'paid-membership' ), __( 'Public profile', 'paid-membership' ), 'read', 'vwpm-storefront', array( __CLASS__, 'screen' ) ); }
	}
	public static function screen() { echo '<div class="wrap">' . self::editor() . '</div>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- editor() escapes every dynamic field.
	public static function editor_url() {
		$url = self::url( get_current_user_id() );
		return $url ? add_query_arg( 'vwpm_profile', 'edit', $url ) : admin_url( 'admin.php?page=vwpm-storefront' );
	}
	public static function workspace_link() {
		return self::eligible( get_current_user_id() ) ? '<a href="' . esc_url( self::editor_url() ) . '">' . esc_html__( 'Public creator profile', 'paid-membership' ) . '</a>' : '';
	}
	private static function query( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation, validated before use.
		if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) { return ''; }
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Public navigation only; reject any normalization before the caller's exact flag/ID allowlist.
		$raw = wp_unslash( $_GET[ $key ] );
		if ( strlen( $raw ) > 64 ) { return ''; }
		$clean = sanitize_text_field( $raw ); return $clean === $raw ? $clean : '';
	}
	private static function method() { return isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : ''; }
	private static function key() { return 'vwpm_storefront_site_' . get_current_blog_id(); }
	private static function index_key() { return 'vwpm_storefront_listed_site_' . get_current_blog_id(); }
	private static function id( $value ) { return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/^[1-9][0-9]{0,9}$/D', (string) $value ) ? (int) $value : 0; }
	private static function options() { $o = \VWpaidMembership::getOptions(); return is_array( $o ) ? $o : array(); }

	public static function eligible( $id ) {
		$o = self::options(); $user = get_userdata( $id );
		$roles = Frontend_Accounts::config()['profile_roles'];
		if ( is_array( $roles ) && $roles ) { return $user && user_can( $user, 'edit_user', $id ) && ( ! is_multisite() || is_user_member_of_blog( $id ) ) && (bool) array_intersect( $roles, $user->roles ); }
		return $user && user_can( $user, 'edit_user', $id ) && ( ! is_multisite() || is_user_member_of_blog( $id ) ) && is_string( $o['rolesSeller'] ?? null ) && \VWpaidMembership::rolesUser( $o['rolesSeller'], $user );
	}

	private static function profile( $id ) {
		$p = get_user_meta( $id, self::key(), true );
		return is_array( $p ) && 1 === ( $p['schema'] ?? null ) ? $p : array();
	}

 /** Public profile visibility remains independent from selling, publishing and paid content access. */
 public static function public_profile( $id ) { $p = self::profile( $id ); return self::eligible( $id ) && 1 === ( $p['public'] ?? null ); }
 public static function public_slug( $id ) { $p = self::profile( $id ); return is_string( $p['slug'] ?? null ) && preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/D', $p['slug'] ) ? $p['slug'] : 'creator'; }
 private static function public_links( $value ) {
  if ( ! is_array( $value ) || ! array_is_list( $value ) || count( $value ) > 3 ) { return false; }
  $out = array();
  foreach ( $value as $link ) {
   if ( ! is_array( $link ) || 2 !== count( $link ) || ! is_string( $link['label'] ?? null ) || ! is_string( $link['url'] ?? null ) || mb_strlen( $link['label'] ) > 60 || strlen( $link['url'] ) > 500 ) { return false; }
   if ( '' === $link['label'] && '' === $link['url'] ) { continue; }
   $parts = wp_parse_url( $link['url'] );
   if ( ! trim( $link['label'] ) || ! is_array( $parts ) || ! in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || preg_match( '/[\x00-\x20]/', $link['url'] ) ) { return false; }
   $label = sanitize_text_field( $link['label'] ); $url = esc_url_raw( $link['url'], array( 'https', 'http' ) );
   if ( '' === $label || '' === $url ) { return false; }
   $out[] = array( 'label' => $label, 'url' => $url );
  }
  return $out;
 }

	/** Plain personal-data projection; never includes original media or commercial grants. */
	public static function privacy_data( $id ) {
		$p = self::profile( $id ); if ( ! $p ) { return array(); }
		$out = array();
		foreach ( array( 'tagline' => __( 'Creator introduction', 'paid-membership' ), 'bio' => __( 'Creator biography', 'paid-membership' ), 'specialty' => __( 'Creative focus', 'paid-membership' ), 'website' => __( 'Creator website', 'paid-membership' ), 'location' => __( 'Public creator location', 'paid-membership' ), 'slug' => __( 'Public profile handle', 'paid-membership' ) ) as $key => $label ) {
			if ( is_string( $p[ $key ] ?? null ) && '' !== $p[ $key ] ) { $out[] = array( 'name' => $label, 'value' => sanitize_textarea_field( mb_substr( $p[ $key ], 0, 2000 ) ) ); }
		}
  $links = self::public_links( $p['public_links'] ?? array() ); if ( $links ) { $out[] = array( 'name' => __( 'Additional public links', 'paid-membership' ), 'value' => wp_json_encode( $links ) ); }
		if ( is_int( $p['avatar_post'] ?? null ) && $p['avatar_post'] > 0 ) { $out[] = array( 'name' => __( 'Public profile image item', 'paid-membership' ), 'value' => (string) $p['avatar_post'] ); }
		return $out;
	}
	public static function erase_profile( $id ) {
		$removed = delete_user_meta( $id, self::key() ); delete_user_meta( $id, self::index_key() );
		foreach ( array( 'bio', 'tagline' ) as $field ) { do_action( 'vwml_text_source_changed_v1', 'paid-membership-creators', $field . ':' . $id ); }
		return $removed;
	}

	/** Only ordinary published pages may become public navigation destinations. */
	public static function page_url( $id ) {
		$page = self::id( $id ) ? get_post( (int) $id ) : null;
		return $page && 'page' === $page->post_type && 'publish' === $page->post_status && '' === $page->post_password ? get_permalink( $page ) : '';
	}

	public static function url( $id = 0 ) {
		$config = Creator_Setup::config(); $base = self::page_url( $config['home_id'] ?? 0 );
		if ( ! $base ) { return ''; }
		if ( 'single' === ( $config['mode'] ?? '' ) ) { return ( ! $id || (int) $config['creator'] === (int) $id ) ? $base : ''; }
		return $id ? ( Creator_Profile_Pages_V2::url( (int) $id ) ?: add_query_arg( 'vwpm_creator', (int) $id, $base ) ) : $base;
	}

	public static function profile_url( $id ) {
		$p = self::profile( $id );
		return self::eligible( $id ) && 1 === ( $p['public'] ?? null ) ? self::url( $id ) : '';
	}

	/** Version 1: key/label/url/current; no account credentials or access decisions. */
	public static function navigation_items( $configured_only = true ) {
		$config = Creator_Setup::config(); if ( $configured_only && ! $config ) { return array(); }
		$o = self::options(); $items = array();
		$map = array(
			'browse' => array( $config['home_id'] ?? 0, __( 'Browse', 'paid-membership' ) ),
			'library' => array( $o['p_videowhisper_content'] ?? 0, __( 'My library', 'paid-membership' ) ),
			'subscriptions' => array( $o['p_videowhisper_client_subscriptions'] ?? 0, __( 'Subscriptions', 'paid-membership' ) ),
		);
		if ( Content_Workspace::allowed( 'creator', $o ) ) { $map['studio'] = array( $o['p_videowhisper_content_seller'] ?? 0, __( 'Studio', 'paid-membership' ) ); }
		$seen = array();
		foreach ( $map as $key => $item ) {
			$url = self::page_url( $item[0] );
			if ( ! $url || isset( $seen[ $url ] ) ) { continue; }
			$seen[ $url ] = true;
			$items[] = array( 'key' => $key, 'label' => $item[1], 'url' => $url, 'current' => is_page( (int) $item[0] ) );
		}
		if ( is_user_logged_in() && Creator_Community::enabled() && Frontend_Accounts::page( 'feed' ) ) { $items[] = array( 'key' => 'following', 'label' => __( 'Following', 'paid-membership' ), 'url' => Frontend_Accounts::page( 'feed' ), 'current' => is_page( Frontend_Accounts::config()['feed_page'] ) ); }
		if ( is_user_logged_in() && ! empty( Frontend_Accounts::config()['login'] ) && Frontend_Accounts::page( 'account' ) ) { $items[] = array( 'key' => 'account', 'label' => __( 'Account', 'paid-membership' ), 'url' => Frontend_Accounts::page( 'account' ), 'current' => is_page( Frontend_Accounts::config()['account_page'] ) ); }
		if ( $items && ! is_user_logged_in() ) { $items[] = array( 'key' => 'login', 'label' => __( 'Sign in', 'paid-membership' ), 'url' => wp_login_url( self::url() ), 'current' => false ); }
		return $items;
	}

	public static function navigation() {
		$html = '<nav class="vwpm-creator-navigation" aria-label="' . esc_attr__( 'Creator site navigation', 'paid-membership' ) . '">';
		foreach ( self::navigation_items( false ) as $item ) { $html .= '<a class="ui tiny button" href="' . esc_url( $item['url'] ) . '"' . ( $item['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['label'] ) . '</a>'; }
		return $html . '</nav>';
	}

	public static function page_assets() {
		$post = get_queried_object(); if ( ! is_singular() || ! $post instanceof \WP_Post ) { return; }
		foreach ( array( 'videowhisper_creator_home', 'videowhisper_creator_storefront', 'videowhisper_creator_storefront_edit', 'videowhisper_creators' ) as $shortcode ) { if ( has_shortcode( $post->post_content, $shortcode ) ) { self::assets(); break; } }
	}
	public static function assets() {
		Frontend_Accounts::assets();
		Content_Catalog::navigation_assets();
		wp_enqueue_style( 'vwpm-storefront', plugins_url( 'interface/creator-storefront.css', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.30.0' );
	}

	/** Optional local profile image, independently approved as a public library poster. */
	public static function avatar( $id ) {
		if ( ! self::eligible( $id ) ) { return null; }
		$p = self::profile( $id );
		if ( 1 !== ( $p['public'] ?? null ) || ! self::id( $p['avatar_post'] ?? 0 ) ) { return null; }
		$post = get_post( (int) $p['avatar_post'] );
		$poster = $post && (int) $post->post_author === (int) $id && Content_Cards::public_summary( $post, self::options() ) ? Library_Poster::resolve( $post->ID ) : null;
		return $poster ?: null;
	}

	/** A cover is an explicitly approved independent poster, never a source upload. */
	public static function descriptor( $id, $allow_basic = false ) {
		$id = self::id( $id ); if ( ! $id ) { return null; }
		$eligible = self::eligible( $id );
		$user = get_userdata( $id ); $o = self::options();
		$basic = $allow_basic && $user && ( ! is_multisite() || is_user_member_of_blog( $id ) ) && is_string( $o['rolesSeller'] ?? null ) && \VWpaidMembership::rolesUser( $o['rolesSeller'], $user );
		if ( ! $eligible && ! $basic ) { return null; }
		$p = self::profile( $id ); $public = $eligible && 1 === ( $p['public'] ?? null );
		if ( ! $public && ! $allow_basic ) { return null; }
		$user = get_userdata( $id );
		$d = array( 'schema' => self::CONTRACT, 'creator_id' => $id, 'name' => $user->display_name, 'url' => self::url( $id ), 'tagline' => '', 'bio' => '', 'cover' => null, 'avatar' => null, 'offers' => array() );
		if ( ! $public ) { return $d; }
		$d['avatar'] = self::avatar( $id );
		$d['tagline'] = is_string( $p['tagline'] ?? null ) ? sanitize_text_field( mb_substr( $p['tagline'], 0, 160 ) ) : '';
		$d['bio'] = is_string( $p['bio'] ?? null ) ? sanitize_textarea_field( mb_substr( $p['bio'], 0, 2000 ) ) : '';
		$cover = self::id( $p['cover_post'] ?? 0 ) ? get_post( (int) $p['cover_post'] ) : null;
		if ( $cover && (int) $cover->post_author === $id && Content_Cards::public_summary( $cover, self::options() ) ) { $d['cover'] = Library_Poster::resolve( $cover->ID ); }
		$d['specialty'] = is_string( $p['specialty'] ?? null ) ? sanitize_text_field( mb_substr( $p['specialty'], 0, 100 ) ) : '';
		$d['website'] = is_string( $p['website'] ?? null ) ? esc_url_raw( $p['website'], array( 'https', 'http' ) ) : '';
		 $fields = Creator_Profile_Pages_V2::config();
  $d['location'] = $fields['location'] && is_string( $p['location'] ?? null ) ? sanitize_text_field( mb_substr( $p['location'], 0, 100 ) ) : '';
  $d['public_links'] = $fields['links'] ? ( self::public_links( $p['public_links'] ?? array() ) ?: array() ) : array();
		$d['offers'] = self::offers( $id );
		return $d;
	}

	private static function offers( $id ) {
		$o = self::options(); $destination = self::page_url( $o['p_videowhisper_client_subscribe'] ?? 0 );
		if ( ! $destination ) { return array(); }
		$tiers = get_user_meta( $id, 'vw_provider_subscriptions', true ); $offers = array();
		if ( ! is_array( $tiers ) ) { return $offers; }
		$user = get_userdata( $id );
		foreach ( array_slice( $tiers, 0, 12, true ) as $key => $tier ) {
			if ( ! self::id( $key ) || ! is_array( $tier ) || ! is_string( $tier['name'] ?? null ) || ! is_scalar( $tier['price'] ?? null ) || ! preg_match( '/^[0-9]{1,10}(?:\.[0-9]{1,8})?$/D', (string) $tier['price'] ) || ! is_scalar( $tier['duration'] ?? null ) || ! in_array( (string) $tier['duration'], array( '0', '7', '14', '30', '365' ), true ) ) { continue; }
			$offers[] = array( 'name' => sanitize_text_field( mb_substr( $tier['name'], 0, 160 ) ), 'price' => (string) $tier['price'], 'currency' => is_string( $o['currency'] ?? null ) ? $o['currency'] : '', 'duration' => (int) $tier['duration'], 'url' => add_query_arg( 'creator', $user->user_login, $destination ) );
		}
		return $offers;
	}

	private static function hero( $d ) {
		$html = '<header class="vwpm-storefront-hero"><div class="vwpm-storefront-intro"><span class="vwpm-storefront-avatar" aria-hidden="true">' . ( ! empty( $d['avatar']['url'] ) ? '<img src="' . esc_url( $d['avatar']['url'] ) . '" alt="" width="64" height="64" decoding="async">' : esc_html( mb_substr( $d['name'], 0, 1 ) ) ) . '</span><span class="vwpm-storefront-eyebrow">' . esc_html__( 'Creator', 'paid-membership' ) . '</span><h2>' . esc_html( $d['name'] ) . '</h2>';
		if ( $d['tagline'] ) { $html .= '<p class="vwpm-storefront-tagline">' . esc_html( self::translated_field( $d['tagline'], 'tagline', $d['creator_id'] ) ) . '</p>'; }
		if ( $d['bio'] ) { $html .= '<p class="vwpm-storefront-bio">' . esc_html( wp_html_excerpt( self::translated_field( $d['bio'], 'bio', $d['creator_id'] ), 240, '…' ) ) . '</p>'; }
		if ( get_current_user_id() === $d['creator_id'] && self::url( $d['creator_id'] ) ) { $html .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_profile', 'edit', self::url( $d['creator_id'] ) ) ) . '">' . esc_html__( 'Edit public profile', 'paid-membership' ) . '</a>'; }
		$html .= Creator_Community::button( $d['creator_id'] );
		if ( ! empty( $d['specialty'] ) ) { $html .= '<p class="vwpm-storefront-specialty">' . esc_html( $d['specialty'] ) . '</p>'; }
		if ( ! empty( $d['website'] ) ) { $html .= '<p><a rel="nofollow ugc" href="' . esc_url( $d['website'] ) . '">' . esc_html__( 'Creator website', 'paid-membership' ) . '</a></p>'; }
  if ( ! empty( $d['location'] ) ) { $html .= '<p class="vwpm-storefront-location"><i class="map marker alternate icon" aria-hidden="true"></i>' . esc_html( $d['location'] ) . '</p>'; }
		$html .= '</div>';
		if ( ! empty( $d['cover']['url'] ) ) { $html .= '<img class="vwpm-storefront-cover" src="' . esc_url( $d['cover']['url'] ) . '" width="' . esc_attr( $d['cover']['width'] ) . '" height="' . esc_attr( $d['cover']['height'] ) . '" alt="" decoding="async">'; }
		return $html . '</header>';
	}

	private static function offer_cards( $offers ) {
		if ( ! $offers ) { return ''; }
		$html = '<section class="vwpm-storefront-offers" aria-label="' . esc_attr__( 'Creator membership offers', 'paid-membership' ) . '"><h3>' . esc_html__( 'Membership options', 'paid-membership' ) . '</h3><p>' . esc_html__( 'Review current terms and confirm your choice on the subscription page.', 'paid-membership' ) . '</p><div class="vwpm-storefront-offer-grid">';
		foreach ( $offers as $offer ) {
			$duration = array( 0 => __( 'Lifetime', 'paid-membership' ), 7 => __( '1 week', 'paid-membership' ), 14 => __( '2 weeks', 'paid-membership' ), 30 => __( '1 month', 'paid-membership' ), 365 => __( '1 year', 'paid-membership' ) );
			$html .= '<article class="vwpm-storefront-offer"><h4>' . esc_html( $offer['name'] ) . '</h4><p><strong>' . esc_html( $offer['price'] . ' ' . $offer['currency'] ) . '</strong> <span>' . esc_html( $duration[ $offer['duration'] ] ) . '</span></p>' . Purchase_Terms::render() . '<a class="ui small primary button" href="' . esc_url( $offer['url'] ) . '">' . esc_html__( 'View membership options', 'paid-membership' ) . '</a></article>';
		}
		return $html . '</div></section>';
	}

	private static function catalog( $id, $config ) {
		$atts = array( 'layout' => $config['layout'] ?? 'legacy', 'select_layout' => $config['selector'] ?? 1, 'id' => 'creator-home' );
		if ( $id ) { $atts['author_id'] = $id; }
		$kind = $config['emphasis'] ?? 'all';
		if ( in_array( $kind, array( 'video', 'picture', 'download' ), true ) ) {
			$o = 'download' === $kind ? self::options() : get_option( 'video' === $kind ? 'VWvideoShareOptions' : 'VWpictureGalleryOptions' );
			$atts['type'] = is_array( $o ) && is_string( $o['custom_post'] ?? null ) ? $o['custom_post'] : $kind;
		}
		// Native catalog controls supply enabled type tabs, shareable filters and pagination.
		return Content_Catalog::shortcode( $atts );
	}

	public static function home() {
		$config = Creator_Setup::config();
		if ( ! $config ) { return '<p>' . esc_html__( 'Creator site setup is not active.', 'paid-membership' ) . '</p>'; }
		self::assets();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public navigation.
		if ( isset( $_GET['vwpm_series_edit'] ) ) { return Series::editor(); } // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing; editor validates permissions and IDs.
		if ( 'edit' === self::query( 'vwpm_profile' ) ) { return self::editor(); }
		$id = 'single' === $config['mode'] ? (int) $config['creator'] : Creator_Profile_Pages_V2::selected();
		// A single-creator home is pinned; URL parameters cannot select a different seller.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public navigation.
		if ( ! $id && isset( $_GET['vwpm_creator'] ) ) { $id = self::id( self::query( 'vwpm_creator' ) ); if ( ! $id ) { return self::unavailable(); } }
		if ( $id ) {
			$d = self::descriptor( $id, 'single' === $config['mode'] );
			if ( ! $d ) { return self::unavailable(); }
			return '<section class="vwpm-creator-home vwpm-storefront">' . self::presentation( $d, $config ) . '</section>';
		}
		return '<section class="vwpm-creator-home vwpm-storefront"><h2>' . esc_html__( 'Discover creators and content', 'paid-membership' ) . '</h2>' . self::navigation() . '<p>' . self::workspace_link() . ' ' . Series::workspace_link() . '</p>' . self::directory() . Series::directory() . self::catalog( 0, $config ) . '</section>';
	}

 public static function presentation( $d, $config ) {
  $prefix = 'vwpm-creator-' . $d['creator_id'];
  $html = self::hero( $d ) . self::navigation() . '<nav class="vwpm-profile-links" aria-label="' . esc_attr__( 'Creator page sections', 'paid-membership' ) . '">';
  $sections = array( 'content' => array( __( 'Content', 'paid-membership' ), 'images outline' ), 'series' => array( __( 'Collections', 'paid-membership' ), 'layer group' ), 'about' => array( __( 'About', 'paid-membership' ), 'id card outline' ) );
  if ( $d['offers'] ) { $sections = array_slice( $sections, 0, 1, true ) + array( 'offers' => array( __( 'Membership options', 'paid-membership' ), 'star outline' ) ) + array_slice( $sections, 1, null, true ); }
  foreach ( $sections as $key => $section ) { $html .= '<a class="ui tiny button" href="#' . esc_attr( $prefix . '-' . $key ) . '" title="' . esc_attr( $section[0] ) . '"><i class="' . esc_attr( $section[1] ) . ' icon" aria-hidden="true"></i>' . esc_html( $section[0] ) . '</a>'; }
  $html .= '</nav><div id="' . esc_attr( $prefix . '-offers' ) . '">' . self::offer_cards( $d['offers'] ) . '</div><div id="' . esc_attr( $prefix . '-content' ) . '">' . self::catalog( $d['creator_id'], $config ) . '</div><div id="' . esc_attr( $prefix . '-series' ) . '">' . Series::directory( $d['creator_id'] ) . '</div><section id="' . esc_attr( $prefix . '-about' ) . '"><h3>' . esc_html__( 'About this creator', 'paid-membership' ) . '</h3>';
  if ( $d['bio'] ) { $html .= '<p>' . nl2br( esc_html( self::translated_field( $d['bio'], 'bio', $d['creator_id'] ) ) ) . '</p>'; }
  if ( ! empty( $d['public_links'] ) ) { $html .= '<ul class="vwpm-profile-public-links">'; foreach ( $d['public_links'] as $link ) { $html .= '<li><a href="' . esc_url( $link['url'] ) . '" rel="nofollow ugc noopener"><i class="external alternate icon" aria-hidden="true"></i>' . esc_html( $link['label'] ) . '</a></li>'; } $html .= '</ul>'; }
  return $html . '</section>';
 }

	private static function unavailable() { return '<p>' . esc_html__( 'This creator page is unavailable. Existing purchases remain in your purchase library.', 'paid-membership' ) . '</p>' . self::navigation(); }

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'creator' => '' ), is_array( $atts ) ? $atts : array(), 'videowhisper_creator_storefront' );
		$id = self::id( $atts['creator'] ); $d = $id ? self::descriptor( $id ) : null;
		if ( ! $d ) { return self::unavailable(); }
		self::assets();
		return '<section class="vwpm-storefront">' . self::presentation( $d, Creator_Setup::config() ) . '</section>';
	}

	public static function directory() {
		$config = Creator_Setup::config(); if ( 'multi' !== ( $config['mode'] ?? '' ) || ! self::url() ) { return ''; }
		self::assets();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Bounded read-only directory navigation.
		$raw = self::query( 'vwpm_creators_page' ); $page = self::id( $raw ); $page = $page ? min( 1000, $page ) : 1;
		$q = new \WP_User_Query( array( 'blog_id' => get_current_blog_id(), 'meta_key' => self::index_key(), 'meta_value' => '1', 'number' => 13, 'offset' => ( $page - 1 ) * 12, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ID', 'count_total' => false ) );
		$ids = $q->get_results(); $more = count( $ids ) > 12; $html = '';
		foreach ( array_slice( $ids, 0, 12 ) as $id ) {
			$d = self::descriptor( $id ); if ( ! $d ) { continue; }
			$types = Content_Catalog::public_types();
			$posts = $types ? get_posts( array( 'post_type' => $types, 'post_status' => 'publish', 'author' => (int) $id, 'posts_per_page' => 8, 'has_password' => false, 'orderby' => 'date', 'order' => 'DESC' ) ) : array();
			$visible = false; foreach ( $posts as $post ) { if ( Content_Cards::public_summary( $post, self::options() ) ) { $visible = true; break; } }
			if ( ! $visible ) { continue; }
			$html .= '<article class="vwpm-creator-card">';
			if ( ! empty( $d['cover']['url'] ) ) { $html .= '<img src="' . esc_url( $d['cover']['url'] ) . '" width="' . esc_attr( $d['cover']['width'] ) . '" height="' . esc_attr( $d['cover']['height'] ) . '" alt="" loading="lazy" decoding="async">'; }
			$html .= '<h3><a href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['name'] ) . '</a></h3><p>' . esc_html( self::translated_field( $d['tagline'], 'tagline', $d['creator_id'] ) ) . '</p>' . Creator_Community::button( $d['creator_id'] ) . '</article>';
		}
		$out = '<section class="vwpm-creator-directory"><h3>' . esc_html__( 'Explore creators', 'paid-membership' ) . '</h3><div class="vwpm-creator-grid">' . $html . '</div>';
		if ( '' === $html ) { $out .= '<p>' . esc_html__( 'Creators can publish a public profile from their content studio.', 'paid-membership' ) . '</p>'; }
		$out .= '<nav class="vwpm-directory-pages" aria-label="' . esc_attr__( 'Creator directory pages', 'paid-membership' ) . '">';
		if ( $page > 1 ) { $out .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_creators_page', $page - 1, self::url() ) ) . '">' . esc_html__( 'Previous creators', 'paid-membership' ) . '</a>'; }
		if ( $more && $page < 1000 ) { $out .= '<a class="ui tiny button" href="' . esc_url( add_query_arg( 'vwpm_creators_page', $page + 1, self::url() ) ) . '">' . esc_html__( 'More creators', 'paid-membership' ) . '</a>'; }
		return $out . '</nav></section>';
	}

	public static function private_editor() {
		$post = get_queried_object();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor routing.
		if ( is_singular() && ( 'edit' === self::query( 'vwpm_profile' ) || ( $post instanceof \WP_Post && has_shortcode( $post->post_content, 'videowhisper_creator_storefront_edit' ) ) ) ) { Content_Workspace::private_headers(); }
	}

	private static function fingerprint( $id ) { return hash( 'sha256', maybe_serialize( get_user_meta( $id, self::key(), true ) ) ); }

	/** Self-service only: no target user, global biography, roles or commercial grants are writable. */
	public static function save( $input ) {
		$id = get_current_user_id();
		if ( ! $id || ! self::eligible( $id ) || ! is_array( $input ) || ! is_string( $input['_wpnonce'] ?? null ) || ! wp_verify_nonce( $input['_wpnonce'], 'vwpm_storefront_' . get_current_blog_id() . '_' . $id ) ) { return new \WP_Error( 'vwpm_storefront_permission', __( 'You cannot change this creator profile. Sign in and reload the editor.', 'paid-membership' ) ); }
		if ( ! is_string( $input['revision'] ?? null ) || ! hash_equals( self::fingerprint( $id ), $input['revision'] ) ) { return new \WP_Error( 'vwpm_storefront_stale', __( 'The profile changed in another session. Reload it before saving.', 'paid-membership' ) ); }
		foreach ( array( 'tagline' => 160, 'bio' => 2000, 'cover_post' => 10 ) as $key => $limit ) { if ( ! is_string( $input[ $key ] ?? null ) || mb_strlen( $input[ $key ] ) > $limit ) { return new \WP_Error( 'vwpm_storefront_input', __( 'Review the profile fields and try again.', 'paid-membership' ) ); } }
		if ( ! in_array( $input['public'] ?? '', array( '', '1' ), true ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', $input['cover_post'] ) ) { return new \WP_Error( 'vwpm_storefront_input', __( 'Review the profile fields and try again.', 'paid-membership' ) ); }
		$cover_id = (int) $input['cover_post']; $cover = $cover_id ? get_post( $cover_id ) : null;
		if ( $cover_id && ( ! $cover || (int) $cover->post_author !== $id || ! Content_Cards::public_summary( $cover, self::options() ) || ! Library_Poster::resolve( $cover_id ) ) ) { return new \WP_Error( 'vwpm_storefront_cover', __( 'Choose one of your published items with an approved public library poster, or leave the cover empty.', 'paid-membership' ) ); }
		$before = get_user_meta( $id, self::key(), true );
		$avatar_input = $input['avatar_post'] ?? (string) ( is_array( $before ) ? ( $before['avatar_post'] ?? 0 ) : 0 );
		if ( ! is_string( $avatar_input ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,9})$/D', $avatar_input ) ) { return new \WP_Error( 'vwpm_storefront_avatar', __( 'Choose an approved public profile image, or keep initials.', 'paid-membership' ) ); }
		$avatar_id = (int) $avatar_input; $avatar = $avatar_id ? get_post( $avatar_id ) : null;
		if ( $avatar_id && ( ! $avatar || (int) $avatar->post_author !== $id || ! Content_Cards::public_summary( $avatar, self::options() ) || ! Library_Poster::resolve( $avatar_id ) ) ) { return new \WP_Error( 'vwpm_storefront_avatar', __( 'Choose one of your published items with an approved public library poster for your profile image.', 'paid-membership' ) ); }
		$previous_language = self::source_language( is_array( $before ) ? $before : array() );
		$language = $input['source_locale'] ?? $previous_language;
		if ( ! is_string( $language ) || strlen( $language ) > 35 || ( $language !== $previous_language && ! isset( self::writing_languages()[ $language ] ) ) ) { return new \WP_Error( 'vwpm_storefront_input', __( 'Choose an available writing language.', 'paid-membership' ) ); }
		$p = array( 'schema' => 1, 'public' => '1' === ( $input['public'] ?? '' ) ? 1 : 0, 'tagline' => sanitize_text_field( $input['tagline'] ), 'bio' => sanitize_textarea_field( $input['bio'] ), 'cover_post' => $cover_id, 'avatar_post' => $avatar_id );
		foreach ( array( 'specialty' => 100, 'website' => 500 ) as $field => $limit ) {
			$value = $input[ $field ] ?? ( is_array( $before ) ? ( $before[ $field ] ?? '' ) : '' );
			if ( ! is_string( $value ) || mb_strlen( $value ) > $limit ) { return new \WP_Error( 'vwpm_storefront_input', __( 'Review the public profile fields.', 'paid-membership' ) ); }
			if ( 'website' === $field && $value ) { $parts = wp_parse_url( $value ); if ( ! is_array( $parts ) || ! in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) { return new \WP_Error( 'vwpm_storefront_input', __( 'Use a complete public website URL without login credentials.', 'paid-membership' ) ); } }
			$p[ $field ] = 'website' === $field ? esc_url_raw( $value, array( 'https', 'http' ) ) : sanitize_text_field( $value );
		}
  $fields = Creator_Profile_Pages_V2::config(); $previous = is_array( $before ) ? $before : array();
  $slug = $input['profile_slug'] ?? ( is_array( $before ) ? ( $before['slug'] ?? '' ) : '' );
  if ( ! is_string( $slug ) || ( '' !== $slug && ! preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/D', $slug ) ) ) { return new \WP_Error( 'vwpm_profile_slug', __( 'Use up to 64 lowercase letters, numbers or hyphens for the public handle, or leave it empty.', 'paid-membership' ) ); }
  $p['slug'] = $slug;
  $location = $fields['location'] ? ( $input['public_location'] ?? ( $previous['location'] ?? '' ) ) : ( $previous['location'] ?? '' );
  if ( ! is_string( $location ) || mb_strlen( $location ) > 100 ) { return new \WP_Error( 'vwpm_profile_location', __( 'Review the optional public location.', 'paid-membership' ) ); }
  $p['location'] = sanitize_text_field( $location );
  $links = self::public_links( $fields['links'] ? ( $input['public_links'] ?? ( $previous['public_links'] ?? array() ) ) : ( $previous['public_links'] ?? array() ) );
  if ( false === $links ) { return new \WP_Error( 'vwpm_profile_links', __( 'Use up to three public links with a label and a complete HTTP or HTTPS address without login credentials.', 'paid-membership' ) ); }
  $p['public_links'] = $links;
		if ( $language ) { $p['source_locale'] = $language; }
		if ( $before !== $p && ! update_user_meta( $id, self::key(), wp_slash( $p ), $before ) ) { return new \WP_Error( 'vwpm_storefront_save', __( 'The profile could not be saved. Reload it and try again.', 'paid-membership' ) ); }
		if ( $p['public'] ) { update_user_meta( $id, self::index_key(), 1 ); } else { delete_user_meta( $id, self::index_key() ); }
		foreach ( array( 'bio', 'tagline' ) as $field ) { do_action( 'vwml_text_source_changed_v1', 'paid-membership-creators', $field . ':' . $id ); }
		return true;
	}

	public static function handle_save() {
		if ( 'POST' !== self::method() ) { wp_die( esc_html__( 'Use the profile form to save changes.', 'paid-membership' ), '', array( 'response' => 405 ) ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- save() verifies the action/user/site nonce before writes.
		$result = self::save( wp_unslash( $_POST ) );
		if ( is_wp_error( $result ) ) { wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) ); }
		$url = self::url( get_current_user_id() );
		wp_safe_redirect( $url ? add_query_arg( array( 'vwpm_profile' => 'edit', 'vwpm_saved' => '1' ), $url ) : admin_url( 'admin.php?page=vwpm-storefront' ) ); exit;
	}

	public static function editor() {
		Content_Workspace::private_headers(); self::assets(); $id = get_current_user_id();
		if ( ! $id || ! self::eligible( $id ) ) { return '<p>' . esc_html__( 'Sign in with an enabled creator account to edit your public profile.', 'paid-membership' ) . '</p>'; }
		$p = self::profile( $id );
		$html = '<section class="vwpm-storefront vwpm-storefront-editor"><h2>' . esc_html__( 'Your public creator profile', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Publishing this profile makes your introduction, approved cover and membership offers visible to visitors. Your account email and private content are not included.', 'paid-membership' ) . '</p>';
		$html .= '<p>' . esc_html__( 'On a single-creator site, turning this off hides the introduction, cover and membership offers. The existing basic creator home and content catalog remain available.', 'paid-membership' ) . '</p>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Informational notice; no saved state is trusted from this flag.
		if ( '1' === self::query( 'vwpm_saved' ) ) { $html .= '<p role="status">' . esc_html__( 'Profile saved. Review the public page to check its presentation.', 'paid-membership' ) . '</p>'; }
		$html .= '<form class="ui form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vwpm_storefront_profile">' . wp_nonce_field( 'vwpm_storefront_' . get_current_blog_id() . '_' . $id, '_wpnonce', true, false ) . '<input type="hidden" name="revision" value="' . esc_attr( self::fingerprint( $id ) ) . '">';
  $fields = Creator_Profile_Pages_V2::config();
  $html .= '<h3><i class="id card outline icon" aria-hidden="true"></i>' . esc_html__( 'Public details', 'paid-membership' ) . '</h3><p><label for="vwpm-profile-slug">' . esc_html__( 'Public profile handle', 'paid-membership' ) . '</label><input id="vwpm-profile-slug" name="profile_slug" maxlength="64" pattern="[a-z0-9]([a-z0-9-]{0,62}[a-z0-9])?" value="' . esc_attr( is_string( $p['slug'] ?? null ) ? $p['slug'] : '' ) . '"></p><p>' . esc_html__( 'Optional lowercase letters, numbers and hyphens. Your numeric creator identity keeps the address distinct from other creators. Readable links depend on the site settings; your account login is not changed.', 'paid-membership' ) . '</p>';
  if ( $fields['location'] ) { $html .= '<p><label for="vwpm-profile-location">' . esc_html__( 'Location (public, optional)', 'paid-membership' ) . '</label><input id="vwpm-profile-location" name="public_location" maxlength="100" value="' . esc_attr( is_string( $p['location'] ?? null ) ? $p['location'] : '' ) . '"></p><p>' . esc_html__( 'A broad location is sufficient. Leave this empty if you prefer not to share it.', 'paid-membership' ) . '</p>'; }
  if ( $fields['links'] ) {
   $html .= '<details class="vwpm-profile-links-editor"><summary><i class="linkify icon" aria-hidden="true"></i>' . esc_html__( 'Additional public links', 'paid-membership' ) . '</summary><p>' . esc_html__( 'These labels and links appear in About when you publish your profile. Leave both fields empty to remove a link.', 'paid-membership' ) . '</p>';
   for ( $i = 0; $i < 3; ++$i ) { $link = $p['public_links'][ $i ] ?? array(); $html .= '<fieldset><legend>' . esc_html__( 'Public link', 'paid-membership' ) . '</legend><p><label>' . esc_html__( 'Link label', 'paid-membership' ) . '<input name="public_links[' . esc_attr( $i ) . '][label]" maxlength="60" value="' . esc_attr( is_string( $link['label'] ?? null ) ? $link['label'] : '' ) . '"></label></p><p><label>' . esc_html__( 'Public URL', 'paid-membership' ) . '<input type="url" name="public_links[' . esc_attr( $i ) . '][url]" maxlength="500" value="' . esc_attr( is_string( $link['url'] ?? null ) ? $link['url'] : '' ) . '"></label></p></fieldset>'; }
   $html .= '</details>';
  }
		$html .= '<p><label>' . esc_html__( 'Specialty or creative focus (public)', 'paid-membership' ) . '<input type="text" name="specialty" maxlength="100" value="' . esc_attr( $p['specialty'] ?? '' ) . '"></label></p><p><label>' . esc_html__( 'Website (public)', 'paid-membership' ) . '<input type="url" name="website" maxlength="500" value="' . esc_attr( $p['website'] ?? '' ) . '"></label></p>';
		$html .= '<p><label><input type="checkbox" name="public" value="1" ' . checked( 1, $p['public'] ?? 0, false ) . '> ' . esc_html__( 'Publish my creator profile and list it in the creator directory', 'paid-membership' ) . '</label></p>';
		$html .= self::language_editor( $p );
		$html .= '<p><label for="vwpm-storefront-tagline">' . esc_html__( 'Short introduction', 'paid-membership' ) . '</label><input id="vwpm-storefront-tagline" name="tagline" maxlength="160" value="' . esc_attr( is_string( $p['tagline'] ?? null ) ? $p['tagline'] : '' ) . '"></p>';
		$html .= '<p><label for="vwpm-storefront-bio">' . esc_html__( 'About your work', 'paid-membership' ) . '</label><textarea id="vwpm-storefront-bio" name="bio" maxlength="2000" rows="5">' . esc_textarea( is_string( $p['bio'] ?? null ) ? $p['bio'] : '' ) . '</textarea></p>';
		$html .= '<p><label for="vwpm-storefront-cover">' . esc_html__( 'Promotional cover', 'paid-membership' ) . '</label><select id="vwpm-storefront-cover" name="cover_post"><option value="0">' . esc_html__( 'No cover', 'paid-membership' ) . '</option>';
		$types = Content_Catalog::public_types();
		$posts = $types ? get_posts( array( 'post_type' => $types, 'post_status' => 'publish', 'author' => $id, 'posts_per_page' => 50, 'has_password' => false ) ) : array();
		$selected_cover = self::id( $p['cover_post'] ?? 0 ) ? get_post( (int) $p['cover_post'] ) : null;
		if ( $selected_cover && (int) $selected_cover->post_author === $id && ! in_array( $selected_cover->ID, wp_list_pluck( $posts, 'ID' ), true ) ) { array_unshift( $posts, $selected_cover ); }
		foreach ( $posts as $post ) { if ( Content_Cards::public_summary( $post, self::options() ) && Library_Poster::resolve( $post->ID ) ) { $html .= '<option value="' . esc_attr( $post->ID ) . '" ' . selected( $post->ID, $p['cover_post'] ?? 0, false ) . '>' . esc_html( get_the_title( $post ) ) . '</option>'; } }
		$html .= '</select></p><p><label for="vwpm-storefront-avatar">' . esc_html__( 'Public profile image', 'paid-membership' ) . '</label><select id="vwpm-storefront-avatar" name="avatar_post"><option value="0">' . esc_html__( 'Use my initials', 'paid-membership' ) . '</option>';
		$avatar_post = self::id( $p['avatar_post'] ?? 0 ) ? get_post( (int) $p['avatar_post'] ) : null;
		if ( $avatar_post && (int) $avatar_post->post_author === $id && ! in_array( $avatar_post->ID, wp_list_pluck( $posts, 'ID' ), true ) ) { array_unshift( $posts, $avatar_post ); }
		foreach ( $posts as $post ) { if ( Content_Cards::public_summary( $post, self::options() ) && Library_Poster::resolve( $post->ID ) ) { $html .= '<option value="' . esc_attr( $post->ID ) . '" ' . selected( $post->ID, $p['avatar_post'] ?? 0, false ) . '>' . esc_html( get_the_title( $post ) ) . '</option>'; } }
		$html .= '</select></p><details><summary>' . esc_html__( 'Choose safe public imagery', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Profile images and covers use independently approved public posters. They do not publish a private video, picture or download original. To add a new image, create an item, choose an independent featured image and approve its public library poster in the native editor.', 'paid-membership' ) . '</p></details>';
		$html .= '<p>' . esc_html__( 'Covers use approved public library posters from your latest 50 published items. Approve a poster in the native content editor before choosing it here.', 'paid-membership' ) . '</p><button type="submit" class="ui primary button">' . esc_html__( 'Save public profile', 'paid-membership' ) . '</button></form>';
		if ( self::url( $id ) ) { $html .= '<p><a href="' . esc_url( self::url( $id ) ) . '">' . esc_html__( 'View creator page', 'paid-membership' ) . '</a></p>'; }
		return $html . '</section>';
	}
}
