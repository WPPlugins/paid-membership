<?php
/** Optional page-scoped public creator addresses. Native profile, audience and commerce owners remain authoritative. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Creator_Profile_Pages_V2 {
 const OPTION = 'vwpm_creator_profile_pages_v2';
 const ID = 'vwpm_creator_id_v2';
 const SLUG = 'vwpm_creator_slug_v2';
 private static $rules = array();
 private static $needs_refresh = false;
 public static function boot() {
  add_action( 'init', array( __CLASS__, 'rules' ), 30 );
  add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
  add_action( 'template_redirect', array( __CLASS__, 'route' ), 0 );
  add_filter( 'get_canonical_url', array( __CLASS__, 'canonical' ), 10, 2 );
  add_filter( 'redirect_canonical', array( __CLASS__, 'keep_route' ) );
  add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
  add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
  add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 143 );
  add_action( 'updated_option', array( __CLASS__, 'updated' ), 10, 3 );
  add_action( 'added_option', array( __CLASS__, 'added' ), 10, 2 );
  add_action( 'save_post_page', array( __CLASS__, 'new_page' ), 10, 3 );
  add_action( 'deleted_post', array( __CLASS__, 'deleted_post' ), 10, 2 );
  add_action( 'post_updated', array( __CLASS__, 'post_updated' ), 10, 3 );
  add_action( 'shutdown', array( __CLASS__, 'deferred_refresh' ), 100 );
  foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) { add_action( $hook, array( __CLASS__, 'meta_changed' ), 10, 4 ); }
  register_deactivation_hook( dirname( __DIR__ ) . '/paid-membership.php', array( __CLASS__, 'deactivate' ) );
  register_activation_hook( dirname( __DIR__ ) . '/paid-membership.php', array( __CLASS__, 'refresh' ) );
 }
 public static function config() {
  $v = get_option( self::OPTION, array( 'schema' => 1, 'readable' => false, 'location' => false, 'links' => true ) );
  return is_array( $v ) && 4 === count( $v ) && 1 === ( $v['schema'] ?? null ) && is_bool( $v['readable'] ?? null ) && is_bool( $v['location'] ?? null ) && is_bool( $v['links'] ?? null ) ? $v : array( 'schema' => 1, 'readable' => false, 'location' => false, 'links' => false );
 }
 public static function revision() { return hash( 'sha256', maybe_serialize( get_option( self::OPTION, false ) ) ); }
 private static function id( $value ) { return ( is_string( $value ) || is_int( $value ) ) && preg_match( '/^[1-9][0-9]{0,9}$/D', (string) $value ) ? (int) $value : 0; }
 /** A reserved path below the configured home, with a stable numeric identity and an optional public handle. */
 public static function base() {
  $setup = Creator_Setup::config();
  if ( ! self::config()['readable'] || 'multi' !== ( $setup['mode'] ?? '' ) || ! get_option( 'permalink_structure' ) ) {
   return null;
  }
  $home = (int) ( $setup['home_id'] ?? 0 );
  $permalink = Creator_Storefront::page_url( $home );
  if ( ! $permalink || 'ready' !== self::home_status( $home ) ) {
   return null;
  }
  $route = self::route_base( $home, $permalink );
  return is_array( $route ) ? $route : null;
 }

 private static function home_status( $home ) {
  if ( ! $home ) {
   return 'unassigned';
  }
  $page = get_post( $home );
  if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
   return 'missing';
  }
  if ( 'publish' !== $page->post_status || '' !== $page->post_password || \VWpaidMembership::post_is_restricted( $home ) ) {
   return 'visibility';
  }
  return has_shortcode( $page->post_content, 'videowhisper_creator_home' ) ? 'ready' : 'shortcode';
 }

 /** Return the exact route used by the frontend or the first unavailable prerequisite. */
 private static function route_base( $home, $permalink ) {
  global $wp_rewrite;
  if ( ! get_option( 'permalink_structure' ) || $wp_rewrite->using_index_permalinks() ) {
   return 'permalinks';
  }
  $uri = (int) get_option( 'page_on_front' ) === $home && 'page' === get_option( 'show_on_front' ) ? '' : get_page_uri( $home );
  if ( ! $permalink || ! is_string( $uri ) || strlen( $uri ) > 1000 ) { return 'address'; }
  $public_home = wp_parse_url( $permalink ); $native_home = wp_parse_url( home_url( $uri ? '/' . trim( $uri, '/' ) . '/' : '/' ) );
  if ( ! is_array( $public_home ) || ! is_array( $native_home ) || isset( $public_home['query'] ) || array_intersect_key( $public_home, array_flip( array( 'scheme', 'host', 'port' ) ) ) !== array_intersect_key( $native_home, array_flip( array( 'scheme', 'host', 'port' ) ) ) || trim( $public_home['path'] ?? '', '/' ) !== trim( $native_home['path'] ?? '', '/' ) ) { return 'address'; }
  $path = ( $uri ? trim( $uri, '/' ) . '/' : '' ) . 'vw-creator';
  // Existing pages own their paths. Never shadow a native child page with the creator endpoint.
  if ( get_page_by_path( $path, OBJECT, 'page' ) ) { return 'conflict'; }
  foreach ( array_merge( get_post_types( array( 'public' => true ), 'objects' ), get_taxonomies( array( 'public' => true ), 'objects' ) ) as $type ) {
   $slug = is_array( $type->rewrite ) ? trim( $type->rewrite['slug'] ?? '', '/' ) : '';
   if ( $slug && ( $slug === $path || str_starts_with( $slug, $path . '/' ) ) ) {
    return 'conflict';
   }
  }
  return array( 'home' => $home, 'path' => $path, 'url' => home_url( '/' . $path . '/' ) );
 }

 /** Describe saved settings for an administrator without applying setup. */
 public static function render_readiness( $on_setup = false ) {
  if ( ! current_user_can( 'manage_options' ) ) {
   return;
  }
  $setup = Creator_Setup::config();
  $home = (int) ( $setup['home_id'] ?? 0 );
  $mode = $setup['mode'] ?? '';
  $status = $mode ? self::home_status( $home ) : 'unassigned';
  echo '<section class="card" style="max-width:900px" aria-labelledby="vwpm-creator-home-readiness"><h2 id="vwpm-creator-home-readiness"><span class="dashicons dashicons-admin-home" aria-hidden="true"></span> ' . esc_html__( 'Creator home readiness', 'paid-membership' ) . '</h2>';
  if ( $mode ) {
   $page = $home ? get_post( $home ) : null;
   echo '<p><strong>' . esc_html( 'single' === $mode ? __( 'Single creator', 'paid-membership' ) : __( 'Multiple creators', 'paid-membership' ) ) . '</strong>';
   if ( $page && 'page' === $page->post_type ) {
    echo ' · ' . esc_html( get_the_title( $page ) );
   }
   echo '</p>';
  }

  $message = match ( $status ) {
   'unassigned' => __( 'No creator home is assigned. Choose a creator model and preview setup with the option to create missing pages selected.', 'paid-membership' ),
   'missing' => __( 'The saved creator home is unavailable. Check Pages and Trash for the original page. If the latest setup assigned it, review the undo option in Creator setup.', 'paid-membership' ),
   'visibility' => __( 'The saved page is unpublished, password protected or restricted by MicroPayments. Review its visibility and access rules before using it as a public creator home.', 'paid-membership' ),
   'shortcode' => __( 'The saved page needs the Creator home shortcode. Add it in a Shortcode block and update the page.', 'paid-membership' ),
   default => __( 'The saved creator home is published, contains the shortcode and has no native MicroPayments restriction.', 'paid-membership' ),
  };
  echo '<p>' . esc_html( $message ) . '</p>';
  if ( 'shortcode' === $status ) {
   echo '<p><code>[videowhisper_creator_home]</code></p>';
  }
  if ( in_array( $status, array( 'missing', 'visibility', 'shortcode' ), true ) ) {
   $edit_link = 'missing' !== $status ? get_edit_post_link( $home, 'raw' ) : '';
   echo '<p><a class="button" href="' . esc_url( $edit_link ?: admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html( $edit_link ? __( 'Edit creator home', 'paid-membership' ) : __( 'Review WordPress Pages', 'paid-membership' ) ) . '</a></p>';
  }
  if ( in_array( $status, array( 'unassigned', 'missing' ), true ) ) {
   echo '<p><a class="button" href="' . esc_url( Creator_Setup::url() . '#vwpm-creator-model' ) . '">' . esc_html__( 'Choose creator presentation', 'paid-membership' ) . '</a></p>';
  }
  if ( 'ready' === $status ) {
   $permalink = Creator_Storefront::page_url( $home );
   if ( $permalink ) {
    echo '<p><a class="button" href="' . esc_url( $permalink ) . '">' . esc_html__( 'Open creator home', 'paid-membership' ) . '</a></p>';
   }
   if ( 'single' === $mode ) {
    echo '<p>' . esc_html__( 'The selected creator uses the creator home address. Open it as a signed-out visitor to check the introduction and catalog.', 'paid-membership' ) . '</p>';
   } else {
    self::render_route_readiness( self::route_base( $home, $permalink ), $on_setup );
   }
  }
  echo '</section>';
 }

 private static function render_route_readiness( $route, $on_setup ) {
  $readable = self::config()['readable'];
  $message = match ( $route ) {
   'permalinks' => __( 'Readable creator addresses need standard pretty permalinks. Plain and index.php permalinks use query links for creator profiles. Review the site-wide implications before changing permalinks.', 'paid-membership' ),
   'address' => __( 'The creator home link differs from the standard WordPress page address. Review custom permalink or language settings for that page. Existing creator links use query parameters.', 'paid-membership' ),
   'conflict' => __( 'A page or content type already uses the reserved vw-creator path. Review the path before making changes. Existing creator links use query parameters.', 'paid-membership' ),
   default => $readable
    ? __( 'Readable addresses are enabled for eligible creators who publish their profiles. Check one profile in a signed-out browser before sharing its link.', 'paid-membership' )
    : __( 'The saved home supports readable creator addresses. Enable them in Creator pages to use them for opted-in profiles.', 'paid-membership' ),
  };
  echo '<h3>' . esc_html__( 'Readable creator addresses', 'paid-membership' ) . '</h3><p>' . esc_html( $message ) . '</p>';
  if ( 'permalinks' === $route ) {
   echo '<p><a class="button" href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Review permalink settings', 'paid-membership' ) . '</a></p>';
  } elseif ( 'conflict' === $route ) {
   echo '<p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html__( 'Review WordPress Pages', 'paid-membership' ) . '</a></p>';
  } elseif ( ! $readable && is_array( $route ) && $on_setup ) {
   echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwpm-creator-pages' ) ) . '">' . esc_html__( 'Open creator page settings', 'paid-membership' ) . '</a></p>';
  }
 }
 public static function url( $id ) {
  $b = self::base();
  return $b && self::id( $id ) && Creator_Storefront::public_profile( (int) $id ) ? user_trailingslashit( $b['url'] . (int) $id . '/' . Creator_Storefront::public_slug( (int) $id ) ) : '';
 }
 public static function query_vars( $vars ) { $vars[] = self::ID; $vars[] = self::SLUG; return $vars; }
 public static function rules() {
  $b = self::base(); if ( ! $b ) { return; }
  $rule = '^' . preg_quote( $b['path'], '#' ) . '/([1-9][0-9]{0,9})/([a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?)/?$';
  self::$rules[ $rule ] = true;
  add_rewrite_rule( $rule, 'index.php?page_id=' . $b['home'] . '&' . self::ID . '=$matches[1]&' . self::SLUG . '=$matches[2]', 'top' );
 }
 private static function remove_rules() {
  global $wp_rewrite;
  foreach ( array_keys( self::$rules ) as $rule ) { unset( $wp_rewrite->extra_rules_top[ $rule ] ); }
  self::$rules = array();
 }
 public static function refresh() { self::$needs_refresh = false; self::remove_rules(); self::rules(); flush_rewrite_rules( false ); }
 public static function deferred_refresh() { if ( self::$needs_refresh ) { self::refresh(); } }
 public static function meta_changed( $meta, $id, $key, $value ) {
  $c = Creator_Setup::config(); if ( $id === (int) ( $c['home_id'] ?? 0 ) && in_array( $key, array( 'vwpm_roles', 'micropayments_price', 'vw_subscription_tier', 'vw_micropay_productid', 'vw_micropay_price', '_vwpm_site_plans_v1' ), true ) ) { self::$needs_refresh = true; }
 }
 public static function deactivate() { self::$needs_refresh = false; self::remove_rules(); flush_rewrite_rules( false ); }
 public static function updated( $name, $old, $new ) {
  if ( self::OPTION === $name || ( 'VWpaidMembershipOptions' === $name && ( is_array( $old ) ? ( $old['creatorSetup'] ?? null ) : null ) !== ( is_array( $new ) ? ( $new['creatorSetup'] ?? null ) : null ) ) ) { self::$needs_refresh = true; }
 }
 public static function added( $name, $value ) { self::updated( $name, array(), $value ); }
 public static function collision_page( $post ) {
  $c = Creator_Setup::config(); $home = (int) ( $c['home_id'] ?? 0 ); if ( ! $home || ! $post instanceof \WP_Post || 'page' !== $post->post_type || ! self::config()['readable'] ) { return false; }
  $uri = (int) get_option( 'page_on_front' ) === $home && 'page' === get_option( 'show_on_front' ) ? '' : get_page_uri( $home );
  return get_page_uri( $post ) === ( $uri ? trim( $uri, '/' ) . '/' : '' ) . 'vw-creator';
 }
 public static function new_page( $id, $post, $update ) { if ( ! $update && self::collision_page( $post ) ) { self::$needs_refresh = true; } }
 public static function deleted_post( $id, $post ) { if ( self::collision_page( $post ) ) { self::$needs_refresh = true; } }
 public static function post_updated( $id, $after, $before ) {
  $c = Creator_Setup::config();
  if ( self::collision_page( $after ) || self::collision_page( $before ) || ( $id === (int) ( $c['home_id'] ?? 0 ) && array_intersect_key( $after->to_array(), array_flip( array( 'post_name', 'post_parent', 'post_status', 'post_password', 'post_content' ) ) ) !== array_intersect_key( $before->to_array(), array_flip( array( 'post_name', 'post_parent', 'post_status', 'post_password', 'post_content' ) ) ) ) ) { self::$needs_refresh = true; }
 }
 /** Read-only selection, always scoped to the current configured creator-home page. */
 public static function selected() {
  $c = Creator_Setup::config();
  return 'multi' === ( $c['mode'] ?? '' ) && is_page( (int) ( $c['home_id'] ?? 0 ) ) ? self::id( get_query_var( self::ID, '' ) ) : 0;
 }
 private static function public_selection() {
  $c = Creator_Setup::config(); if ( 'multi' !== ( $c['mode'] ?? '' ) || ! is_page( (int) ( $c['home_id'] ?? 0 ) ) ) { return 0; }
  $id = self::selected();
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only navigation; id() strictly accepts 1–10 decimal digits and public_profile() independently verifies eligibility/opt-in.
  if ( ! $id && isset( $_GET['vwpm_creator'] ) && is_string( $_GET['vwpm_creator'] ) ) { $id = self::id( wp_unslash( $_GET['vwpm_creator'] ) ); }
  return $id && Creator_Storefront::public_profile( $id ) ? $id : 0;
 }
 public static function route() {
  $raw = get_query_var( self::ID, '' ); $slug = get_query_var( self::SLUG, '' );
  if ( '' !== $raw || '' !== $slug ) {
   $b = self::base(); $id = self::selected();
   if ( ! $b || ! $id || ! is_string( $slug ) || ! preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?$/D', $slug ) || ! Creator_Storefront::public_profile( $id ) ) { nocache_headers(); wp_die( esc_html__( 'This creator page is unavailable.', 'paid-membership' ), '', array( 'response' => 404 ) ); }
   nocache_headers();
   // Only bare GET/HEAD navigation redirects. Editors, language and catalog filters retain their URLs and state.
   // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- No mutation; request query presence suppresses canonical redirects.
   if ( ! $_GET && in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) && $slug !== Creator_Storefront::public_slug( $id ) ) { if ( wp_safe_redirect( self::url( $id ), 302, 'MicroPayments' ) ) { exit; } }
   return;
  }
  $id = self::public_selection(); $url = $id ? self::url( $id ) : '';
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Redirect only an otherwise bare existing public creator query; never discard editor/filter arguments.
  if ( $url && 1 === count( $_GET ) && isset( $_GET['vwpm_creator'] ) && in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) { nocache_headers(); if ( wp_safe_redirect( $url, 302, 'MicroPayments' ) ) { exit; } }
 }
 public static function canonical( $url, $post ) { $id = self::public_selection(); $b = self::base(); return $id && $b && $post instanceof \WP_Post && $post->ID === $b['home'] ? ( self::url( $id ) ?: $url ) : $url; }
 public static function keep_route( $url ) { return self::selected() && self::base() && Creator_Storefront::public_profile( self::selected() ) ? false : $url; }
 public static function title( $parts ) { $id = self::public_selection(); if ( $id && self::base() ) { $parts['title'] = sanitize_text_field( get_userdata( $id )->display_name ); } return $parts; }
 public static function menu() { add_submenu_page( 'paid-membership', __( 'Creator page settings', 'paid-membership' ), __( 'Creator pages', 'paid-membership' ), 'manage_options', 'vwpm-creator-pages', array( __CLASS__, 'screen' ) ); }
 public static function toolbar( $bar ) { if ( current_user_can( 'manage_options' ) && $bar->get_node( 'videowhisper-micropayments' ) ) { $bar->add_node( array( 'id' => 'vwpm-creator-pages', 'parent' => 'videowhisper-micropayments', 'title' => esc_html__( 'Creator pages', 'paid-membership' ), 'href' => admin_url( 'admin.php?page=vwpm-creator-pages' ) ) ); } }
 public static function save( $in ) {
  if ( ! current_user_can( 'manage_options' ) || ! is_array( $in ) || ! is_string( $in['_wpnonce'] ?? null ) || ! wp_verify_nonce( $in['_wpnonce'], 'vwpm_creator_pages_v2' ) ) { return new \WP_Error( 'vwpm_creator_pages_permission', __( 'MicroPayments: Reload creator page settings with an administrator account.', 'paid-membership' ) ); }
  if ( ! is_string( $in['revision'] ?? null ) || ! hash_equals( self::revision(), $in['revision'] ) ) { return new \WP_Error( 'vwpm_creator_pages_stale', __( 'MicroPayments: These settings changed. Reload them before saving.', 'paid-membership' ) ); }
  $next = array( 'schema' => 1 );
  foreach ( array( 'readable', 'location', 'links' ) as $key ) { if ( ! in_array( $in[ $key ] ?? null, array( '0', '1' ), true ) ) { return new \WP_Error( 'vwpm_creator_pages_input', __( 'MicroPayments: Review the creator page options before saving.', 'paid-membership' ) ); } $next[ $key ] = '1' === $in[ $key ]; }
  if ( get_option( self::OPTION, false ) !== $next && ! update_option( self::OPTION, $next, false ) ) { return new \WP_Error( 'vwpm_creator_pages_save', __( 'MicroPayments: Creator page settings could not be saved.', 'paid-membership' ) ); }
  self::refresh(); return true;
 }
 public static function screen() {
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  echo '<div class="wrap"><h1><span class="dashicons dashicons-id-alt" aria-hidden="true"></span> ' . esc_html__( 'Creator page settings', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Configure presentation for existing opted-in creator profiles. Profile eligibility, following, memberships and publishing permissions keep their separate settings.', 'paid-membership' ) . '</p>';
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification.Missing -- save() verifies administrator capability, nonce, exact revision and allowlisted option shapes before writing.
  if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { $r = self::save( wp_unslash( $_POST ) ); echo '<div class="notice ' . ( is_wp_error( $r ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( is_wp_error( $r ) ? $r->get_error_message() : __( 'MicroPayments: Creator page settings saved. Existing profiles and access are retained.', 'paid-membership' ) ) . '</p></div>'; }
  $c = self::config();
  self::render_readiness();
  echo '<form method="post">'; wp_nonce_field( 'vwpm_creator_pages_v2' ); echo '<input type="hidden" name="revision" value="' . esc_attr( self::revision() ) . '">';
  foreach ( array( 'readable' => __( 'Use readable creator addresses on multi-creator sites', 'paid-membership' ), 'location' => __( 'Offer an optional public location field', 'paid-membership' ), 'links' => __( 'Offer up to three additional public links', 'paid-membership' ) ) as $key => $label ) { echo '<p><label><input type="hidden" name="' . esc_attr( $key ) . '" value="0"><input type="checkbox" name="' . esc_attr( $key ) . '" value="1" ' . checked( $c[ $key ], true, false ) . '> ' . esc_html( $label ) . '</label></p>'; }
  echo '<p>' . esc_html__( 'Readable addresses require standard pretty permalinks, an unrestricted creator home and an available vw-creator path below that home. Numeric creator identities prevent handle collisions. Single-creator sites retain their configured home address. Existing filtered links keep working.', 'paid-membership' ) . '</p><p><button class="button button-primary">' . esc_html__( 'Save creator page settings', 'paid-membership' ) . '</button></p></form><details><summary>' . esc_html__( 'How profiles, privacy and integrations work', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Creators choose whether to publish their profile and which optional fields to fill. Disabled fields are retained privately in profile settings. Removing role eligibility or public opt-in removes the public page; existing purchases and creator content remain. Profile images still require separately approved public posters. Public links navigate to their destinations without sending profile data to an external service.', 'paid-membership' ) . '</p><p><a href="' . esc_url( Creator_Setup::url() ) . '">' . esc_html__( 'Single-creator or multi-creator setup', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=vwpm-accounts' ) ) . '">' . esc_html__( 'Profile roles, account pages and following', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Permalink settings', 'paid-membership' ) . '</a></p></details></div>';
 }
}
Creator_Profile_Pages_V2::boot();
