<?php
/** Provider-owned immutable bundles over native per-content purchase receipts. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Bundle_Offers_V1 {
	const META = '_vwpm_bundle_v1';
	const INDEX = '_vwpm_bundle_item_v1';
	const TYPE = 'vwpm_bundle';
	private static $writing = false;
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'type' ) );
		add_filter( 'update_post_metadata', array( __CLASS__, 'protect_meta' ), 99, 5 );
		add_filter( 'add_post_metadata', array( __CLASS__, 'protect_meta' ), 99, 5 );
		add_filter( 'delete_post_metadata', array( __CLASS__, 'protect_meta' ), 99, 5 );
		add_filter( 'update_post_metadata_by_mid', array( __CLASS__, 'protect_mid' ), 99, 4 );
		add_filter( 'delete_post_metadata_by_mid', array( __CLASS__, 'protect_mid' ), 99, 2 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'protect_post' ), 99, 4 );
		add_filter( 'pre_delete_post', array( __CLASS__, 'retain' ), 99, 3 );
		add_filter( 'pre_trash_post', array( __CLASS__, 'retain' ), 99, 3 );
		add_shortcode( 'videowhisper_bundle', array( __CLASS__, 'summary' ) );
		add_shortcode( 'videowhisper_bundle_offers', array( __CLASS__, 'listing' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 23 );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ), 1 );
	}
	public static function type() { register_post_type( self::TYPE, array( 'label' => __( 'Reviewed bundles', 'paid-membership' ), 'public' => true, 'show_ui' => false, 'show_in_rest' => false, 'exclude_from_search' => true, 'rewrite' => false, 'query_var' => true, 'supports' => array( 'title' ), 'map_meta_cap' => true, 'capability_type' => 'post', 'capabilities' => array( 'create_posts' => 'do_not_allow' ) ) ); }
	public static function headers() { if ( is_singular( self::TYPE ) ) { if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); } nocache_headers(); } }
	public static function error() { return new \WP_Error( 'vwpm_bundle', __( 'This offer needs a fresh review. Reload its terms and current access before proceeding. Existing purchases are retained.', 'paid-membership' ) ); }
	public static function admin() { return is_user_logged_in() && current_user_can( 'manage_options' ) && current_user_can( 'publish_posts' ) && ( ! is_multisite() || is_user_member_of_blog( get_current_user_id() ) ); }
	private static function id( $v ) { return ( is_int( $v ) || is_string( $v ) ) && preg_match( '/^[1-9][0-9]{0,9}$/D', (string) $v ) ? (int) $v : 0; }
	private static function sign( $value ) { return hash_hmac( 'sha256', get_current_blog_id() . '|' . get_current_user_id() . '|' . wp_get_session_token() . '|' . $value, wp_salt( 'nonce' ) ); }
	/** Native wallet only; other providers need separate financial qualification. */
	public static function native_wallet() { $o = \VWpaidMembership::getOptions(); return 'MicroPayments' === ( $o['wallet'] ?: 'MicroPayments' ); }
	/** Resolution checks access gates; later payout/author changes cannot revoke a purchased snapshot. */
	public static function wallet_item( $id ) {
		$p = get_post( $id ); $price = get_post_meta( $id, 'micropayments_price', true );
		if ( ! $p || self::TYPE === $p->post_type || ! is_post_publicly_viewable( $p ) || 'publish' !== $p->post_status || $p->post_password || ! is_numeric( $price ) || ! is_finite( (float) $price ) || (float) $price <= 0 ) { return false; }
		foreach ( array( 'vw_subscription_tier', 'vwpm_roles', '_vwpm_site_plans_v1', 'vw_micropay_productid', 'vw_micropay_price', 'myCRED_sell_content' ) as $key ) { if ( get_post_meta( $id, $key, true ) ) { return false; } }
		return $p;
	}
	/** New sales additionally require the reviewed single seller and no coauthor allocation. */
	public static function eligible( $id, $seller = 0 ) {
		$p = self::wallet_item( $id );
		return $p && ( ! $seller || (int) $p->post_author === $seller ) && get_userdata( (int) $p->post_author ) && ! get_post_meta( $id, 'vw_coauthors', true ) ? $p : false;
	}
	private static function snapshot( $items ) {
		if ( ! is_array( $items ) || ! $items || count( $items ) > 200 || array_values( $items ) !== $items || count( array_unique( $items, SORT_REGULAR ) ) !== count( $items ) ) { return false; }
		$rows = array(); $seller = 0;
		foreach ( $items as $id ) {
			if ( ! is_int( $id ) || ! self::id( $id ) ) { return false; } $p = self::eligible( $id, $seller );
			if ( ! $p || ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'read_post', $id ) ) { return false; } $seller = (int) $p->post_author;
			$rows[] = array( 'id' => $id, 'author' => $seller, 'type' => $p->post_type, 'title' => $p->post_title, 'price' => get_post_meta( $id, 'micropayments_price', true ), 'duration' => get_post_meta( $id, 'micropayments_duration', true ) );
		}
		return array( 'seller' => $seller, 'hash' => hash( 'sha256', wp_json_encode( $rows ) ) );
	}
	/** Signed preview is read-only. Callers must display every frozen item and full price. */
	public static function prepare( $f ) {
		if ( ! self::admin() || ! self::native_wallet() || ! is_array( $f ) || array_diff( array_keys( $f ), array( 'items', 'title', 'price', 'hours', 'nonce' ) ) || ! is_string( $f['nonce'] ?? null ) || ! wp_verify_nonce( $f['nonce'], 'vwpm_bundle_review' ) || ! is_string( $f['title'] ?? null ) || '' === trim( $f['title'] ) || strlen( $f['title'] ) > 200 || sanitize_text_field( $f['title'] ) !== $f['title'] || ! is_string( $f['price'] ?? null ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,5})\.[0-9]{2}$/D', $f['price'] ) || (float) $f['price'] <= 0 || ! is_string( $f['hours'] ?? null ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,4})$/D', $f['hours'] ) ) { return self::error(); }
		$snapshot = self::snapshot( $f['items'] ?? null ); $o = \VWpaidMembership::getOptions(); if ( ! $snapshot || ! is_string( $o['currency'] ?? null ) || '' === $o['currency'] || strlen( $o['currency'] ) > 20 ) { return self::error(); }
		$r = array( 'v' => 1, 'site' => get_current_blog_id(), 'items' => $f['items'], 'seller' => $snapshot['seller'], 'title' => $f['title'], 'price' => $f['price'], 'hours' => (int) $f['hours'], 'currency' => $o['currency'], 'snapshot' => $snapshot['hash'], 'expires' => time() + 900 ); $encoded = base64_encode( wp_json_encode( $r ) );
		return array( 'terms' => $r, 'review' => $encoded, 'signature' => self::sign( $encoded ) );
	}
	public static function approve( $f ) {
		if ( ! self::admin() || ! self::native_wallet() || ! is_array( $f ) || array_diff( array_keys( $f ), array( 'review', 'signature', 'nonce', 'confirm' ) ) || '1' !== ( $f['confirm'] ?? null ) || ! is_string( $f['nonce'] ?? null ) || ! wp_verify_nonce( $f['nonce'], 'vwpm_bundle_review' ) || ! is_string( $f['review'] ?? null ) || strlen( $f['review'] ) > 12000 || ! is_string( $f['signature'] ?? null ) || ! hash_equals( self::sign( $f['review'] ), $f['signature'] ) ) { return self::error(); }
		$r = json_decode( base64_decode( $f['review'], true ) ?: '', true, 8 ); if ( ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site'] ?? null ) || ! is_int( $r['expires'] ?? null ) || $r['expires'] < time() ) { return self::error(); }
		$lock = \VWpaidMembership::financial_lock( 'bundle-approve:' . hash( 'sha256', $f['review'] ) ); if ( ! $lock ) { return self::error(); }
		try {
			$s = self::snapshot( $r['items'] ?? null ); $o = \VWpaidMembership::getOptions(); if ( ! $s || $r['seller'] !== $s['seller'] || ! hash_equals( $s['hash'], $r['snapshot'] ) || $r['currency'] !== $o['currency'] ) { return self::error(); }
			$approval = hash( 'sha256', $f['review'] . '|' . get_current_user_id() );
			$existing = get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'draft' ), 'meta_key' => '_vwpm_bundle_approval_v1', 'meta_value' => $approval, 'numberposts' => 1, 'fields' => 'ids' ) ); if ( $existing ) { return $existing[0]; }
			foreach ( $r['items'] as $item ) { if ( count( self::for_item( $item ) ) >= 200 ) { return self::error(); } }
			self::$writing = true;
			$id = wp_insert_post( wp_slash( array( 'post_type' => self::TYPE, 'post_status' => 'draft', 'post_title' => $r['title'], 'post_author' => $r['seller'], 'post_content' => '[videowhisper_bundle]' ) ), true ); if ( is_wp_error( $id ) || ! $id ) { return self::error(); }
			unset( $r['expires'], $r['snapshot'] ); $r['created'] = time();
			add_post_meta( $id, self::META, $r, true ); add_post_meta( $id, '_vwpm_bundle_approval_v1', $approval, true );
			update_post_meta( $id, 'micropayments_price', $r['price'] ); update_post_meta( $id, 'micropayments_duration', $r['hours'] );
			foreach ( $r['items'] as $item ) { add_post_meta( $id, self::INDEX, (string) $item ); }
			if ( self::record( $id ) !== $r || get_post_meta( $id, '_vwpm_bundle_approval_v1', true ) !== $approval || get_post_meta( $id, self::INDEX, false ) !== array_map( 'strval', $r['items'] ) || get_post_meta( $id, 'micropayments_price', true ) !== $r['price'] || (int) get_post_meta( $id, 'micropayments_duration', true ) !== $r['hours'] ) { return self::error(); }
			$published = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true );
			return is_wp_error( $published ) || 'publish' !== get_post_status( $id ) ? self::error() : $id;
		} finally { self::$writing = false; \VWpaidMembership::financial_unlock( $lock ); }
	}
	public static function record( $id ) {
		$p = get_post( $id ); $rows = get_post_meta( $id, self::META, false ); $r = 1 === count( $rows ) ? $rows[0] : null;
		if ( ! $p || self::TYPE !== $p->post_type || ! is_array( $r ) || 1 !== ( $r['v'] ?? null ) || get_current_blog_id() !== ( $r['site'] ?? null ) || ! is_int( $r['seller'] ?? null ) || $r['seller'] < 1 || ! is_array( $r['items'] ?? null ) || ! $r['items'] || count( $r['items'] ) > 200 || count( array_unique( $r['items'], SORT_REGULAR ) ) !== count( $r['items'] ) || ! is_string( $r['price'] ?? null ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,5})\.[0-9]{2}$/D', $r['price'] ) || (float) $r['price'] <= 0 || ! is_int( $r['hours'] ?? null ) || $r['hours'] < 0 || $r['hours'] > 99999 || ! is_string( $r['currency'] ?? null ) || '' === $r['currency'] || strlen( $r['currency'] ) > 20 || ! is_string( $r['title'] ?? null ) || strlen( $r['title'] ) > 200 || ! is_int( $r['created'] ?? null ) ) { return false; }
		foreach ( $r['items'] as $item ) { if ( ! is_int( $item ) || ! self::id( $item ) ) { return false; } } return $r;
	}
	public static function for_item( $id ) { return get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'draft' ), 'meta_key' => self::INDEX, 'meta_value' => (string) $id, 'numberposts' => 200, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) ); }
	public static function receipt( $offer ) { $expiry = get_user_meta( get_current_user_id(), 'vw_client_purchase_' . $offer, true ); return ( is_int( $expiry ) || ( is_string( $expiry ) && preg_match( '/^(?:-1|[0-9]+)$/D', $expiry ) ) ) && ( -1 === (int) $expiry || (int) $expiry >= time() ); }
	public static function allows( $id ) {
		if ( ! is_user_logged_in() || ( is_multisite() && ! is_user_member_of_blog( get_current_user_id() ) ) || ! self::wallet_item( $id ) ) { return false; }
		foreach ( self::for_item( $id ) as $offer ) { $r = self::record( $offer ); if ( $r && in_array( (int) $id, $r['items'], true ) && self::receipt( $offer ) ) { return true; } } return false;
	}
	public static function withdraw( $id, $nonce ) {
		if ( ! self::admin() || ! current_user_can( 'edit_post', $id ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_bundle_withdraw_' . $id ) || ! self::record( $id ) ) { return self::error(); }
		$lock = self::lock( $id ); if ( ! $lock ) { return self::error(); }
		try { self::$writing = true; $ok = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true ); return ! is_wp_error( $ok ) && 'draft' === get_post_status( $id ) ? true : self::error(); } finally { self::$writing = false; \VWpaidMembership::financial_unlock( $lock ); }
	}
	public static function lock( $id ) { return self::TYPE === get_post_type( $id ) ? \VWpaidMembership::financial_lock( 'bundle-offer:' . $id ) : null; }
	private static function owned( $r ) { $owned = array(); foreach ( $r['items'] as $id ) { if ( ! self::eligible( $id, $r['seller'] ) ) { return false; } if ( \VWpaidMembership::can_read_protected_post( $id ) ) { $owned[] = $id; } } return $owned; }
	public static function quote( $id ) {
		$r = self::record( $id ); if ( ! $r || ! is_user_logged_in() ) { return false; } $owned = self::owned( $r ); if ( false === $owned ) { return false; }
		$q = array( 'offer' => (int) $id, 'terms' => hash( 'sha256', wp_json_encode( $r ) ), 'owned' => $owned, 'expires' => time() + 600 ); $value = base64_encode( wp_json_encode( $q ) ); return array( 'value' => $value, 'signature' => self::sign( $value ), 'owned' => count( $owned ) );
	}
	/** Check again while holding the native purchase and offer locks immediately before debit. */
	public static function guard( $id ) {
		if ( self::TYPE !== get_post_type( $id ) ) { return ''; } $r = self::record( $id ); $o = \VWpaidMembership::getOptions();
		if ( ! $r || 'publish' !== get_post_status( $id ) || ! self::native_wallet() || $o['currency'] !== $r['currency'] || get_post_meta( $id, 'micropayments_price', true ) !== $r['price'] || (int) get_post_meta( $id, 'micropayments_duration', true ) !== $r['hours'] || (int) get_post_field( 'post_author', $id ) !== $r['seller'] ) { return self::error()->get_error_message(); }
		if ( self::receipt( $id ) ) { return ''; }
		$payment = get_user_meta( get_current_user_id(), 'vwpm_purchase_payment_' . $id, true );
		if ( is_array( $payment ) && 'complete' !== ( $payment['status'] ?? '' ) ) { return __( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' ); }
		$owned = self::owned( $r ); if ( false === $owned ) { return self::error()->get_error_message(); }
		if ( count( $owned ) === count( $r['items'] ) ) { return __( 'All items are currently available to you. No bundle purchase is needed.', 'paid-membership' ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- Native checkout nonce is verified before its debit; signed quote additionally binds terms, actor/session and current ownership.
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['purchaseID'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification.Missing -- Bounded strict quote schema and HMAC are checked below.
			$f = wp_unslash( $_POST ); $value = $f['bundle_quote'] ?? null; $signature = $f['bundle_signature'] ?? null;
			if ( '1' !== ( $f['bundle_ack'] ?? null ) || ! is_string( $value ) || strlen( $value ) > 12000 || ! is_string( $signature ) || ! hash_equals( self::sign( $value ), $signature ) ) { return self::error()->get_error_message(); }
			$q = json_decode( base64_decode( $value, true ) ?: '', true, 8 );
			if ( ! is_array( $q ) || (int) $id !== ( $q['offer'] ?? null ) || hash( 'sha256', wp_json_encode( $r ) ) !== ( $q['terms'] ?? null ) || $owned !== ( $q['owned'] ?? null ) || ! is_int( $q['expires'] ?? null ) || $q['expires'] < time() ) { return self::error()->get_error_message(); }
		}
		return '';
	}
	public static function purchase_fields( $id ) {
		if ( self::TYPE !== get_post_type( $id ) ) { return ''; } $quote = self::quote( $id ); if ( ! $quote ) { return ''; }
		return '<input type="hidden" name="bundle_quote" value="' . esc_attr( $quote['value'] ) . '"><input type="hidden" name="bundle_signature" value="' . esc_attr( $quote['signature'] ) . '"><p><label><input type="checkbox" name="bundle_ack" value="1" required> ' . esc_html__( 'I reviewed the fixed item list, full bundle price and duration. Already owned items do not reduce this price or receive automatic credit.', 'paid-membership' ) . '</label></p>';
	}
	public static function introduction( $id ) { return self::TYPE === get_post_type( $id ) ? self::summary( array( 'id' => $id ) ) : ''; }
	public static function summary( $atts = array() ) {
		$id = self::id( $atts['id'] ?? get_the_ID() ); $r = self::record( $id ); if ( ! $r ) { return ''; } $html = '<section class="vwpm-bundle"><h2>' . esc_html( $r['title'] ) . '</h2><p>' . esc_html( $r['price'] . ' ' . $r['currency'] ) . ' · ' . esc_html( \VWpaidMembership::humanHours( $r['hours'] ) ) . '</p><p>' . esc_html__( 'This offer contains a fixed set of items. Future episodes are not included. Existing individual purchases and other viewing requirements remain in effect.', 'paid-membership' ) . '</p><ul>';
		foreach ( $r['items'] as $item ) { $p = get_post( $item );
			/* translators: %1$d: Numeric content identifier. */
			$label = sprintf( __( 'Included item #%1$d', 'paid-membership' ), $item );
			// The public scope stays identical for guests and buyers, including cached shortcode pages.
			// Native item pages resolve titles, media and access; this widget never renders a personal title copy.
			$url = $p && 'publish' === $p->post_status && ! $p->post_password && is_post_publicly_viewable( $p ) ? add_query_arg( array( 'p' => $item, 'post_type' => $p->post_type ), home_url( '/' ) ) : '';
			$html .= '<li>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label ) ) . '</li>';
		}
		return $html . '</ul><p>' . esc_html__( 'Partial ownership uses the displayed full price without automatic credit. If all items are currently available, checkout stops. Native wallet credits and refunds follow the site’s separate policy; no automatic refund or renewal is created by this bundle.', 'paid-membership' ) . '</p></section>';
	}
	public static function listing( $atts = array() ) {
		$id = self::id( $atts['item'] ?? get_the_ID() ); $html = '';
		foreach ( self::for_item( $id ) as $offer ) { $r = self::record( $offer ); if ( $r && 'publish' === get_post_status( $offer ) && self::eligible( $id, $r['seller'] ) ) { $html .= '<p><a class="ui basic button" href="' . esc_url( get_permalink( $offer ) ) . '"><i class="boxes icon" aria-hidden="true"></i>' . esc_html( $r['title'] ) . ' · ' . esc_html( $r['price'] . ' ' . $r['currency'] ) . '</a></p>'; } } return $html;
	}
	public static function protect_meta( $check, $id, $key, $value, $extra = null ) {
		if ( ! self::$writing && ! $id && in_array( $key, array( self::META, self::INDEX, '_vwpm_bundle_approval_v1' ), true ) ) { return false; }
		if ( self::$writing || self::TYPE !== get_post_type( $id ) || ! metadata_exists( 'post', $id, self::META ) ) { return $check; }
		return in_array( $key, array( self::META, self::INDEX, '_vwpm_bundle_approval_v1', 'micropayments_price', 'micropayments_duration', 'vw_coauthors', 'vw_subscription_tier', 'vwpm_roles', '_vwpm_site_plans_v1', 'vw_micropay_productid', 'vw_micropay_price' ), true ) ? false : $check;
	}
	public static function protect_mid( $check, $mid, $value = null, $new_key = false ) {
		if ( self::$writing ) { return $check; } $row = get_metadata_by_mid( 'post', $mid );
		if ( ! $row ) { return $check; }
		if ( false === self::protect_meta( null, (int) $row->post_id, $row->meta_key, $value ) || ( is_string( $new_key ) && false === self::protect_meta( null, (int) $row->post_id, $new_key, $value ) ) ) { return false; }
		return $check;
	}
	public static function protect_post( $data, $postarr, $unsanitized = array(), $update = false ) {
		$id = self::id( $postarr['ID'] ?? 0 ); if ( self::$writing || ! $id || self::TYPE !== get_post_type( $id ) ) { return $data; } $p = get_post( $id );
		foreach ( array( 'post_type', 'post_author', 'post_title', 'post_content', 'post_status', 'post_password' ) as $key ) { $data[ $key ] = wp_slash( $p->$key ); } return $data;
	}
	public static function retain( $check, $post, $extra = null ) { return $post instanceof \WP_Post && self::TYPE === $post->post_type ? false : $check; }
	public static function menu() { add_submenu_page( 'paid-membership', __( 'Reviewed bundles', 'paid-membership' ), __( 'Reviewed bundles', 'paid-membership' ), 'manage_options', 'vwpm-bundles', array( __CLASS__, 'screen' ) ); }
	public static function screen() {
		if ( ! self::admin() ) { return; } $result = null;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Native nonce and object permissions checked by withdraw().
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['offer'], $_POST['_wpnonce'] ) && is_string( $_POST['offer'] ) && is_string( $_POST['_wpnonce'] ) ) { $result = self::withdraw( self::id( wp_unslash( $_POST['offer'] ) ), wp_unslash( $_POST['_wpnonce'] ) ); }
		echo '<div class="wrap"><h1>' . esc_html__( 'Reviewed bundles', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Immutable offers use native MicroPayments checkout and receipts. Withdraw an offer to stop new sales while retaining purchased scope and expiry. New terms require a new reviewed offer.', 'paid-membership' ) . '</p>';
		self::create_screen();
		if ( null !== $result ) { echo '<div class="notice notice-info"><p>' . esc_html( is_wp_error( $result ) ? $result->get_error_message() : __( 'Offer withdrawn. Existing purchases are retained.', 'paid-membership' ) ) . '</p></div>'; }
		foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 100 ) ) as $post ) { $r = self::record( $post->ID ); if ( ! $r ) { continue; } echo '<section class="card"><h2>' . esc_html( $r['title'] ) . '</h2><p>' . esc_html( $r['price'] . ' ' . $r['currency'] ) . ' · ' . esc_html( \VWpaidMembership::humanHours( $r['hours'] ) ) . ' · ' . esc_html( get_post_status_object( $post->post_status )->label ) . '</p><p><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html__( 'View native offer', 'paid-membership' ) . '</a></p>'; if ( 'publish' === $post->post_status ) { echo '<form method="post"><input type="hidden" name="offer" value="' . esc_attr( $post->ID ) . '">'; wp_nonce_field( 'vwpm_bundle_withdraw_' . $post->ID ); echo '<button class="button" type="submit">' . esc_html__( 'Withdraw from new sales', 'paid-membership' ) . '</button></form>'; } echo '</section>'; }
		echo '<p>' . esc_html__( 'At most 100 recent offers are listed here. Season selection can be supplied by an extension using the documented review contract. No individual purchase, wallet balance or membership is edited on this screen.', 'paid-membership' ) . '</p></div>';
	}
	private static function create_screen() {
		$result = null;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification.Missing -- Services verify actor, exact fields and native review nonce.
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['bundle_op'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification.Missing -- Deliberately unslashed, strictly parsed below.
			$f = wp_unslash( $_POST );
			if ( 'preview' === ( $f['bundle_op'] ?? null ) ) {
				$raw = $f['items'] ?? null; $ids = array();
				if ( is_string( $raw ) && strlen( $raw ) <= 2400 && preg_match( '/^[1-9][0-9]{0,9}(?:[ ,\r\n]+[1-9][0-9]{0,9})*$/D', $raw ) ) { foreach ( preg_split( '/[ ,\r\n]+/', $raw ) as $id ) { $ids[] = (int) $id; } }
				$result = self::prepare( array( 'items' => $ids, 'title' => $f['title'] ?? null, 'price' => $f['price'] ?? null, 'hours' => $f['hours'] ?? null, 'nonce' => $f['nonce'] ?? null ) );
			} elseif ( 'approve' === ( $f['bundle_op'] ?? null ) ) { $result = self::approve( array( 'review' => $f['review'] ?? null, 'signature' => $f['signature'] ?? null, 'nonce' => $f['nonce'] ?? null, 'confirm' => $f['confirm'] ?? null ) ); }
		}
		echo '<section><h2>' . esc_html__( 'Create a reviewed bundle', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Group existing published, single-seller wallet items into a fixed offer. Enter their native content IDs or use a compatible series selector. Free MicroPayments can create and manage these offers independently.', 'paid-membership' ) . '</p>';
		if ( is_wp_error( $result ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>'; }
		elseif ( is_int( $result ) ) { echo '<p><a href="' . esc_url( get_permalink( $result ) ) . '">' . esc_html__( 'Approved native offer', 'paid-membership' ) . '</a></p>'; }
		if ( is_array( $result ) && isset( $result['terms'] ) ) {
			$t = $result['terms']; echo '<section class="card"><h3>' . esc_html( $t['title'] ) . '</h3><p>' . esc_html( $t['price'] . ' ' . $t['currency'] ) . ' · ' . esc_html( \VWpaidMembership::humanHours( $t['hours'] ) ) . '</p>';
			$seller = get_userdata( $t['seller'] );
			/* translators: %1$s: Seller public display name; %2$d: Seller account identifier. */
			echo '<p><strong>' . esc_html( sprintf( __( 'Seller: %1$s (#%2$d)', 'paid-membership' ), $seller ? $seller->display_name : '', $t['seller'] ) ) . '</strong></p><ol>';
			foreach ( $t['items'] as $item ) { echo '<li>' . esc_html( get_the_title( $item ) ) . ' #' . esc_html( $item ) . '</li>'; }
			echo '</ol><form method="post"><input type="hidden" name="bundle_op" value="approve"><input type="hidden" name="nonce" value="' . esc_attr( wp_create_nonce( 'vwpm_bundle_review' ) ) . '"><input type="hidden" name="review" value="' . esc_attr( $result['review'] ) . '"><input type="hidden" name="signature" value="' . esc_attr( $result['signature'] ) . '"><p><label><input type="checkbox" name="confirm" value="1" required> ' . esc_html__( 'I approve this exact item list, seller, full price and duration. Partial owners receive no automatic discount or credit; new episodes are excluded.', 'paid-membership' ) . '</label></p><button class="button button-primary" type="submit">' . esc_html__( 'Approve and publish new offer', 'paid-membership' ) . '</button></form></section>';
		}
		echo '<details><summary>' . esc_html__( 'Choose content IDs and offer terms', 'paid-membership' ) . '</summary><form method="post"><input type="hidden" name="bundle_op" value="preview"><input type="hidden" name="nonce" value="' . esc_attr( wp_create_nonce( 'vwpm_bundle_review' ) ) . '"><p><label>' . esc_html__( 'Offer title', 'paid-membership' ) . '<br><input name="title" maxlength="200" required></label></p><p><label>' . esc_html__( 'Native content IDs, separated by commas (up to 200)', 'paid-membership' ) . '<br><textarea name="items" maxlength="2400" required></textarea></label></p><p><label>' . esc_html__( 'Full price in native wallet units', 'paid-membership' ) . '<br><input name="price" inputmode="decimal" placeholder="9.00" pattern="[0-9]+\.[0-9]{2}" required></label></p><p><label>' . esc_html__( 'Duration in hours (0 means lifetime)', 'paid-membership' ) . '<br><input name="hours" type="number" min="0" max="99999" value="0" required></label></p><button class="button" type="submit">' . esc_html__( 'Preview exact offer', 'paid-membership' ) . '</button></form></details></section>';
	}
}
Bundle_Offers_V1::boot();
