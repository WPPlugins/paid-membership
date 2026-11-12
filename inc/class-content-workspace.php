<?php
/** Private presentation of existing history and creator-owned assets. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Content_Workspace {
	public static function private_headers() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
		if ( ! headers_sent() ) { nocache_headers(); }
	}

	public static function allowed( $scope, $options ) {
		return is_user_logged_in() && ( 'buyer' === $scope || ( 'creator' === $scope && \VWpaidMembership::rolesUser( $options['rolesSeller'] ?? '', wp_get_current_user() ) ) );
	}

	/** Null leaves the complete original mutation/announcement workflow in charge. */
	public static function maybe_render( $scope, $atts, &$legacy_context = array() ) {
		$legacy_context = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Private current-user view only; no actor selection.
		if ( 'buyer' === $scope && isset( $_GET['vwpm_library'] ) && in_array( $_GET['vwpm_library'], array( 'saved', 'continue' ), true ) ) { return Reader_State::library(); }
		$options = \VWpaidMembership::getOptions();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current-user guidance; renderer rechecks native permissions.
		if ( 'creator' === $scope && isset( $_GET['vwpm_readiness'] ) && '1' === $_GET['vwpm_readiness'] ) { return Publication_Readiness::shortcode(); }
		$options = is_array( $options ) ? $options : \VWpaidMembership::adminOptionsDefault();
		$atts = is_array( $atts ) ? $atts : array();
		$id = isset( $atts['id'] ) && is_string( $atts['id'] ) ? substr( sanitize_key( $atts['id'] ), 0, 64 ) : $scope . '-workspace';
		$id = $id ?: $scope . '-workspace';
		$id = Content_Catalog::reserve_id( $id );
		self::private_headers();
		$default_layout = Content_Catalog::layout( $atts['layout'] ?? ( $options['workspaceLayout'] ?? 'legacy' ) );
		$layout = $default_layout;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only presentation choice, never actor selection.
		$state = isset( $_GET['vwpm_catalog'][ $id ] ) && is_array( $_GET['vwpm_catalog'][ $id ] ) ? wp_unslash( $_GET['vwpm_catalog'][ $id ] ) : array();
		$show_layout = ! empty( $atts['select_layout'] ?? ( $options['catalogLayoutSelector'] ?? 1 ) );
		if ( $show_layout && isset( $state['layout'] ) ) { $layout = $state['layout']; }
		$layout = Content_Catalog::layout( $layout );
		// This explicit new source uses modern presentation without changing stored defaults.
		if ( 'buyer' === $scope && 'subscriptions' === ( $state['source'] ?? ( $atts['source'] ?? '' ) ) && 'legacy' === $layout ) { $layout = 'grid'; }
		// Existing forms keep their own nonce, role and per-object ownership checks.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Dispatch only; the existing handlers authorize mutations.
		$classic_action = 'creator' === $scope && ( ! empty( $_POST ) || isset( $_GET['bpID'] ) || isset( $_GET['peepsoID'] ) || isset( $_GET['announceID'] ) );
		if ( 'legacy' === $layout || $classic_action ) {
			$explicit_view = isset( $state['layout'] ) && is_string( $state['layout'] ) && in_array( $state['layout'], array( 'legacy', 'grid', 'list', 'feed', 'justified' ), true );
			if ( self::allowed( $scope, $options ) && ( ! empty( $atts['select_layout'] ?? ( $options['catalogLayoutSelector'] ?? 1 ) ) || 'legacy' !== $default_layout || $explicit_view || ! empty( Frontend_Accounts::config()['login'] ) || Creator_Community::enabled() || ( 'buyer' === $scope && Membership_UI::has_plans() ) ) ) {
				$legacy_context = Content_Catalog::navigation_context( array_merge( $atts, array( 'id' => $id, 'layout' => 'legacy' ) ), $scope, $id );
				$legacy_context['p']['layout'] = 'legacy';
			}
			return null;
		}
		self::private_headers();
		$atts = array_merge( array( 'menu' => 0, 'tabs' => 0, 'select_access' => 0, 'select_tags' => 0, 'select_category' => 0, 'select_order' => 0 ), $atts );
		$atts['id'] = $id;
		$atts['layout'] = Content_Catalog::layout( $layout );
		if ( 'creator' === $scope ) { unset( $atts['author_id'], $atts['ids'] ); }
		return Content_Catalog::shortcode( $atts, $scope, $id );
	}

	/** Native anchors outside a catalog root; existing Classic forms remain authoritative. */
	public static function classic_navigation( $context ) {
		if ( ! is_array( $context ) || empty( $context['p'] ) || ! is_array( $context['p'] ) || ! isset( $context['base'], $context['options'] ) ) { return ''; }
		$p = $context['p'];
		if ( ! in_array( $p['scope'] ?? '', array( 'buyer', 'creator' ), true ) || ! self::allowed( $p['scope'], $context['options'] ) ) { return ''; }
		Content_Catalog::navigation_assets();
		ob_start();
		echo '<div class="vwpm-workspace-classic" data-workspace-id="' . esc_attr( $p['id'] ) . '">';
		if ( ! empty( $p['sl'] ) ) { echo '<p>' . esc_html__( 'Return to a modern workspace view.', 'paid-membership' ) . '</p>'; }
		if ( ! empty( $p['sl'] ) ) { Content_Catalog::layouts( $p, $context['base'], false ); }
		echo self::account_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native navigation.
		if ( 'creator' === $p['scope'] ) { echo Publication_Readiness::workspace_link(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped current-user navigation.
		echo '</div>';
		if ( 'buyer' === $p['scope'] ) { echo Membership_UI::discovery(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped current-user native membership views.
		return ob_get_clean();
	}

	public static function denied( $p ) {
		$message = is_user_logged_in() ? __( 'Creator tools are not enabled for your account.', 'paid-membership' ) : __( 'Sign in to open your workspace.', 'paid-membership' );
		$html = '<div class="vwpm-catalog-fragment" data-layout="' . esc_attr( $p['layout'] ) . '"><p class="vwpm-empty">' . esc_html( $message ) . '</p>';
		if ( ! is_user_logged_in() ) { $html .= '<a class="ui tiny button vwpm-action" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>'; }
		return $html . '</div>';
	}

	private static function page_link( $key, $label, $options ) {
		$id = $options[ $key ] ?? 0;
		$page = is_numeric( $id ) && (int) $id > 0 ? get_post( (int) $id ) : null;
		if ( $page && 'page' === $page->post_type && 'publish' === $page->post_status && ! $page->post_password ) { echo '<a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( $label ) . '</a>'; }
	}

	public static function header( $p, $base, $options ) {
		$creator = 'creator' === $p['scope'];
		$included = ! $creator && 'subscriptions' === ( $p['source'] ?? '' );
		$title = $creator ? __( 'My content studio', 'paid-membership' ) : ( $included ? __( 'Included with subscriptions', 'paid-membership' ) : __( 'My purchases', 'paid-membership' ) );
		$description = $creator ? __( 'Manage your content, pricing and subscriptions.', 'paid-membership' ) : ( $included ? __( 'Browse content currently included by your creator subscriptions.', 'paid-membership' ) : __( 'Review past purchases or open an item for access options.', 'paid-membership' ) );
		echo '<header class="vwpm-workspace-header"><div><p class="vwpm-eyebrow">' . esc_html__( 'Your workspace', 'paid-membership' ) . '</p><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $description ) . '</p></div>';
		echo '<nav class="vwpm-workspace-nav" aria-label="' . esc_attr__( 'Workspace navigation', 'paid-membership' ) . '">';
		self::page_link( 'p_videowhisper_content_list', __( 'Browse content', 'paid-membership' ), $options );
		self::page_link( 'p_videowhisper_content', __( 'My purchases', 'paid-membership' ), $options );
		self::page_link( 'p_videowhisper_client_subscriptions', __( 'My subscriptions', 'paid-membership' ), $options );
		if ( \VWpaidMembership::rolesUser( $options['rolesSeller'] ?? '', wp_get_current_user() ) ) {
			self::page_link( 'p_videowhisper_content_seller', __( 'My content studio', 'paid-membership' ), $options );
			self::page_link( 'p_videowhisper_content_upload', __( 'Upload content', 'paid-membership' ), $options );
			self::page_link( 'p_videowhisper_provider_record', __( 'Record', 'paid-membership' ), $options );
			self::page_link( 'p_videowhisper_provider_subscriptions', __( 'Setup Subscriptions', 'paid-membership' ), $options );
		}
		if ( $creator ) { echo '<a href="' . esc_url( Content_Catalog::link( $base, $p, array( 'layout' => 'legacy' ) ) ) . '">' . esc_html__( 'Bulk management and announcements', 'paid-membership' ) . '</a>'; }
		if ( $creator ) { echo wp_kses( Creator_Storefront::workspace_link(), array( 'a' => array( 'href' => true ) ) ); }
		if ( $creator ) { echo Recorder_Draft::workspace_link( $options ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, owner-policy checked link.
		if ( $creator ) { echo wp_kses( Creator_Media::workspace_link(), array( 'a' => array( 'class' => true, 'href' => true ) ) ); }
		echo wp_kses( Reader_State::workspace_links(), array( 'a' => array( 'href' => true, 'class' => true ) ) );
		if ( $creator ) { echo wp_kses( Series::workspace_link(), array( 'a' => array( 'href' => true ) ) ); }
		if ( $creator ) { echo Publication_Readiness::workspace_link(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped current-user navigation.
		echo self::account_links(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native navigation.
		echo '</nav></header>';
	}


 private static function account_links() {
  $html = '';
  foreach ( array( 'feed' => __( 'Following', 'paid-membership' ), 'account' => __( 'Account', 'paid-membership' ) ) as $kind => $label ) {
   if ( Frontend_Accounts::page( $kind ) && ( 'feed' === $kind ? Creator_Community::enabled() : ! empty( Frontend_Accounts::config()['login'] ) ) ) { $html .= '<a class="ui tiny button" href="' . esc_url( Frontend_Accounts::page( $kind ) ) . '">' . esc_html( $label ) . '</a>'; }
  }
  return $html;
 }

	private static function receipt_label( $expiration ) {
		if ( -1 === $expiration ) { return __( 'Lifetime purchase record', 'paid-membership' ); }
		if ( $expiration <= time() ) { return __( 'Purchase period ended', 'paid-membership' ); }
		/* translators: %1$s: recorded purchase expiry date; the item page determines current access. */
		return sprintf( __( 'Purchase recorded until %1$s', 'paid-membership' ), wp_date( get_option( 'date_format' ), $expiration ) );
	}

	private static function unavailable( $receipt ) {
		echo '<article class="vwpm-card vwpm-card--unavailable"><div class="vwpm-card__body"><span class="vwpm-badge">' . esc_html__( 'Unavailable', 'paid-membership' ) . '</span><h3 class="vwpm-card__title">' . esc_html__( 'Unavailable content', 'paid-membership' ) . '</h3><p>' . esc_html__( 'This item is no longer listed. Your purchase record is retained.', 'paid-membership' ) . '</p><p class="vwpm-card__receipt">' . esc_html( $receipt ) . '</p></div></article>';
	}

	private static function purchases( $p, $options ) {
		$history = get_user_meta( get_current_user_id(), 'vw_client_purchase_list', true );
		$history = is_array( $history ) ? $history : array();
		$records = array();
		foreach ( $history as $id => $expiration ) {
			if ( ! preg_match( '/^[1-9][0-9]*$/D', (string) $id ) || ! is_scalar( $expiration ) || ! preg_match( '/^(?:-1|[0-9]+)$/D', (string) $expiration ) ) { continue; }
			$records[ (int) $id ] = (int) $expiration;
		}
		$records = array_slice( array_reverse( $records, true ), ( $p['page'] - 1 ) * $p['pp'], $p['pp'] + 1, true );
		$next = count( $records ) > $p['pp'];
		foreach ( array_slice( $records, 0, $p['pp'], true ) as $id => $expiration ) {
			$post = get_post( $id );
			$receipt = self::receipt_label( $expiration );
			if ( Content_Cards::public_summary( $post, $options ) ) { Content_Cards::render( $post, $options, 'buyer', $receipt ); }
			else { self::unavailable( $receipt ); }
		}
		if ( ! $records ) { echo '<p class="vwpm-empty">' . esc_html__( 'No purchases on this page. Explore content or return to an earlier page.', 'paid-membership' ) . '</p>'; }
		return $next;
	}

	private static function orders( $p, $options ) {
		if ( ! function_exists( 'wc_get_orders' ) ) { echo '<p class="vwpm-empty">' . esc_html__( 'Order history is unavailable while WooCommerce is inactive.', 'paid-membership' ) . '</p>'; return false; }
		try {
			$orders = wc_get_orders( array( 'type' => 'shop_order', 'customer_id' => get_current_user_id(), 'status' => 'completed', 'limit' => $p['pp'] + 1, 'offset' => ( $p['page'] - 1 ) * $p['pp'], 'orderby' => 'ID', 'order' => 'DESC' ) );
		} catch ( \Throwable $error ) { echo '<p class="vwpm-empty">' . esc_html__( 'Order history could not be loaded. Please try again.', 'paid-membership' ) . '</p>'; return false; }
		$orders = is_array( $orders ) ? $orders : array();
		$next = count( $orders ) > $p['pp'];
		foreach ( array_slice( $orders, 0, $p['pp'] ) as $order ) {
			if ( ! $order instanceof \WC_Order || (int) $order->get_customer_id() !== get_current_user_id() || 'completed' !== $order->get_status() ) { continue; }
			/* translators: %1$s: the current buyer's order number. */
			$title = sprintf( __( 'Order %1$s', 'paid-membership' ), $order->get_order_number() );
			echo '<article class="vwpm-card vwpm-card--order"><div class="vwpm-card__body"><span class="vwpm-badge">' . esc_html__( 'Completed order', 'paid-membership' ) . '</span><h3 class="vwpm-card__title">' . esc_html( $title ) . '</h3><ul class="vwpm-order-items">';
			$items = $order->get_items();
			foreach ( array_slice( is_array( $items ) ? $items : array(), 0, 20 ) as $item ) {
				$product = get_post( $item->get_product_id() );
				if ( $product && 'product' === $product->post_type && Content_Cards::public_summary( $product, $options ) ) { echo '<li><a href="' . esc_url( get_permalink( $product ) ) . '">' . esc_html( $product->post_title ) . '</a></li>'; }
				else { echo '<li>' . esc_html__( 'Unavailable content', 'paid-membership' ) . '</li>'; }
			}
			echo '</ul><p class="vwpm-card__receipt">' . wp_kses_post( $order->get_formatted_order_total() ) . '</p>';
			$url = $order->get_view_order_url();
			$home = wp_parse_url( home_url( '/' ) ); $parts = wp_parse_url( $url );
			if ( is_array( $parts ) && ( $parts['host'] ?? '' ) === ( $home['host'] ?? '' ) && ( $parts['scheme'] ?? '' ) === ( $home['scheme'] ?? '' ) && ( $parts['port'] ?? null ) === ( $home['port'] ?? null ) && ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) ) { echo '<a class="ui tiny button vwpm-action" href="' . esc_url( $url ) . '">' . esc_html__( 'View order', 'paid-membership' ) . '</a>'; }
			echo '</div></article>';
		}
		if ( ! $orders ) { echo '<p class="vwpm-empty">' . esc_html__( 'No completed orders on this page.', 'paid-membership' ) . '</p>'; }
		return $next;
	}

	public static function buyer( $p, $base, $options ) {
		self::private_headers();
		if ( ! self::allowed( 'buyer', $options ) ) { return self::denied( $p ); }
		$library = 'subscriptions' === $p['source'] ? Subscription_Library::page( $p, $options ) : null;
		ob_start();
		echo '<div class="vwpm-catalog-fragment" data-layout="' . esc_attr( $p['layout'] ) . '" data-page-url="' . esc_url( Content_Catalog::link( $base, $p, array() ) ) . '"' . ( null !== $library ? ' data-library-continuation="' . esc_attr( $library['continuation_pending'] ? '1' : '0' ) . '" data-library-state="' . esc_attr( $library['error'] ? 'unavailable' : ( $library['continuation_pending'] ? 'pending' : 'complete' ) ) . '"' : '' ) . '>';
		self::header( $p, $base, $options );
		Content_Catalog::layouts( $p, $base );
		echo '<nav class="vwpm-workspace-sections" aria-label="' . esc_attr__( 'Buyer workspace views', 'paid-membership' ) . '">';
		$sources = array( 'purchases' => __( 'Content purchases', 'paid-membership' ) );
		if ( function_exists( 'wc_get_orders' ) || 'orders' === $p['source'] ) { $sources['orders'] = __( 'Completed orders', 'paid-membership' ); }
		$sources['subscriptions'] = __( 'Included with subscriptions', 'paid-membership' );
		foreach ( $sources as $key => $label ) { echo '<a data-catalog-link' . ( $key === $p['source'] ? ' aria-current="true"' : '' ) . ' href="' . esc_url( Content_Catalog::link( $base, $p, array( 'source' => $key, 'page' => 1 ) ) ) . '">' . esc_html( $label ) . '</a>'; }
		echo '</nav>' . Membership_UI::discovery() . '<div class="vwpm-catalog-items">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped native membership views.

		if ( 'subscriptions' === $p['source'] ) {
			Subscription_Library::render_items( $library, $options );
		} else { $next = 'orders' === $p['source'] ? self::orders( $p, $options ) : self::purchases( $p, $options ); }
		echo '</div>';
		if ( null !== $library ) { Subscription_Library::navigation( $library, $p, $base ); }
		else { Content_Catalog::pagination( $p, $base, $next ); }
		echo '<p class="vwpm-catalog-status screen-reader-text" role="status" aria-live="polite"></p></div>';
		return ob_get_clean();
	}
}
