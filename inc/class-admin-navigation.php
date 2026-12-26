<?php
/** Group native screens after WordPress has checked their capabilities. */
namespace VideoWhisper\PaidContent;

defined( 'ABSPATH' ) || exit;

final class Admin_Navigation {
	private const OPTION = 'vwpm_hidden_navigation';
	private static $sections = array();
	private static $current = '';

	public static function boot() {
		add_action( 'admin_head', array( __CLASS__, 'group' ), 99 );
		add_action( 'all_admin_notices', array( __CLASS__, 'secondary' ), 99 );
		add_action( 'admin_post_vwpm_navigation', array( __CLASS__, 'save' ) );
	}

	private static function optional() {
		return array(
			'memberships' => __( 'Site memberships', 'paid-membership' ),
			'subscriptions' => __( 'Creator subscriptions', 'paid-membership' ),
			'donations' => __( 'Donations and crowdfunding', 'paid-membership' ),
			'bundles' => __( 'Bundles', 'paid-membership' ),
			'documents' => __( 'Documents', 'paid-membership' ),
		);
	}

	private static function screens() {
		return array(
			'memberships' => array( 'tab:membership', 'tab:settings', 'tab:users', 'tab:content-membership', 'vwpm-site-memberships', 'vwpm-wallet-memberships' ),
			'subscriptions' => array( 'tab:subscriptions' ),
			'donations' => array( 'tab:donations' ),
			'bundles' => array( 'vwpm-bundles' ),
			'documents' => array( 'tab:downloads', 'tab:share', 'tab:access', 'paid-membership-upload', 'paid-membership-import' ),
		);
	}

	public static function visible( $slug ) {
		$hidden = (array) get_option( self::OPTION, array() );
		foreach ( self::screens() as $key => $pages ) {
			if ( in_array( $key, $hidden, true ) && in_array( $slug, $pages, true ) ) {
				return false;
			}
		}
		return true;
	}

	public static function preferences() {
		$hidden = (array) get_option( self::OPTION, array() );
		echo '<form class="card" style="max-width:60rem" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><h2>' . esc_html__( 'Show in navigation', 'paid-membership' ) . '</h2>';
		echo '<p>' . esc_html__( 'Choose which tools administrators see in the menus. Hiding a link keeps its direct URL, payments, renewals and customer access working. Return here to show it again.', 'paid-membership' ) . '</p>';
		wp_nonce_field( 'vwpm_navigation' );
		echo '<input type="hidden" name="action" value="vwpm_navigation">';
		foreach ( self::optional() as $key => $label ) {
			echo '<p><label><input type="checkbox" name="show[]" value="' . esc_attr( $key ) . '" ' . checked( ! in_array( $key, $hidden, true ), true, false ) . '> ' . esc_html( $label ) . '</label></p>';
		}
		submit_button( __( 'Save navigation', 'paid-membership' ) );
		echo '</form>';
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot change navigation.', 'paid-membership' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'vwpm_navigation' );
		$shown = isset( $_POST['show'] ) && is_array( $_POST['show'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['show'] ) ) : array();
		update_option( self::OPTION, array_values( array_diff( array_keys( self::optional() ), $shown ) ), false );
		wp_safe_redirect( admin_url( 'admin.php?page=paid-membership&tab=overview&navigation=saved' ) );
		exit;
	}

	public static function group() {
		global $submenu, $plugin_page, $submenu_file, $typenow, $pagenow;
		if ( ! current_user_can( 'manage_options' ) || empty( $submenu['paid-membership'] ) ) {
			return;
		}
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
		self::$current = 'paid-membership' === $plugin_page ? 'tab:' . $tab : $plugin_page;
		if ( ! self::$current && 'vwpm_series' === $typenow && 'edit.php' === $pagenow ) {
			self::$current = 'edit.php?post_type=vwpm_series';
		}
		$names = array(
			'overview' => __( 'Overview', 'paid-membership' ),
			'creators' => __( 'Creators', 'paid-membership' ),
			'documents' => __( 'Documents', 'paid-membership' ),
			'sales' => __( 'Monetization', 'paid-membership' ),
			'memberships' => __( 'Memberships', 'paid-membership' ),
			'operations' => __( 'Operations', 'paid-membership' ),
			'connect' => __( 'Connect', 'paid-membership' ),
		);
		$optional = self::screens();
		$map = array(
			'overview' => array( 'tab:overview', 'tab:pages', 'tab:appearance', 'paid-membership-doc' ),
			'creators' => array( 'vwpm-creator-setup', 'vwpm-creator-pages', 'vwpm-accounts', 'vwpm-storefront', 'vwpm-series-editor', 'edit.php?post_type=vwpm_series', 'tab:guest', 'tab:listings', 'vwpm-agent-assistance' ),
			'documents' => $optional['documents'],
			'sales' => array( 'tab:billing', 'tab:packages', 'tab:content', 'tab:integration', 'tab:donations', 'tab:subscriptions', 'vwpm-bundles', 'vwpm-purchase-terms' ),
			'memberships' => $optional['memberships'],
			'operations' => array( 'micropayments-transactions', 'vw-media-workflow', 'vwpm-renewal-health', 'vwpm-publication', 'vwpm-draft-releases', 'vwpm-recorder-recovery', 'vwpm-shared-wallets', 'vwpm-commerce-review', 'tab:import', 'tab:reset' ),
			'connect' => array( 'tab:connect' ),
		);
		$labels = array(
			'tab:overview' => __( 'Overview', 'paid-membership' ),
			'tab:integration' => __( 'Content Integration', 'paid-membership' ),
			'tab:pages' => __( 'Setup Pages', 'paid-membership' ),
			'tab:appearance' => __( 'Appearance', 'paid-membership' ),
			'tab:billing' => __( 'Billing Wallets', 'paid-membership' ),
			'tab:packages' => __( 'Token Packages', 'paid-membership' ),
			'tab:content' => __( 'Paid Content', 'paid-membership' ),
			'tab:listings' => __( 'Listings', 'paid-membership' ),
			'tab:guest' => __( 'Guest Upload', 'paid-membership' ),
			'tab:donations' => __( 'Donations & CrowdFunding', 'paid-membership' ),
			'tab:subscriptions' => __( 'Author Subscriptions', 'paid-membership' ),
			'tab:content-membership' => __( 'Content by Membership', 'paid-membership' ),
			'tab:import' => __( 'Import/Export Options', 'paid-membership' ),
			'tab:reset' => __( 'Reset Options', 'paid-membership' ),
			'tab:settings' => __( 'Site Membership Settings', 'paid-membership' ),
			'tab:membership' => __( 'Site Membership Levels', 'paid-membership' ),
			'tab:users' => __( 'Site Membership Users', 'paid-membership' ),
			'tab:downloads' => __( 'Document settings', 'paid-membership' ),
			'tab:share' => __( 'Sharing', 'paid-membership' ),
			'tab:access' => __( 'Access', 'paid-membership' ),
			'tab:connect' => __( 'Connect', 'paid-membership' ),
		);
		$other = array();
		$known = array_merge( ...array_values( $map ) );
		foreach ( $submenu['paid-membership'] as $row ) {
			if ( 'paid-membership' === $row[2] ) {
				continue;
			}
			if ( ! in_array( $row[2], $known, true ) ) {
				$other[] = $row;
			} elseif ( current_user_can( $row[1] ) ) {
				$labels[ $row[2] ] = wp_strip_all_tags( $row[0] );
			}
		}
		$menu = array();
		foreach ( $map as $group => $slugs ) {
			$links = array();
			foreach ( $slugs as $slug ) {
				if ( isset( $labels[ $slug ] ) && self::visible( $slug ) ) {
					$links[ $slug ] = $labels[ $slug ];
				}
			}
			if ( ! $links ) {
				continue;
			}
			$first = array_key_first( $links );
			$dest = 'overview' === $group ? 'paid-membership' : self::url( $first );
			if ( isset( $links[ self::$current ] ) ) {
				$submenu_file = $dest;
			}
			$menu[] = array( $names[ $group ], 'manage_options', $dest, $names[ $group ] );
			self::$sections[ $first ] = array( $names[ $group ], $links );
		}
		// Keep every registration and callback for dispatch, including bookmarks and integrations.
		$submenu['paid-membership'] = array_merge( $menu, $other );
	}

	private static function url( $slug ) {
		if ( 'edit.php?post_type=vwpm_series' === $slug ) {
			return $slug;
		}
		return 'admin.php?page=' . ( 0 === strpos( $slug, 'tab:' ) ? 'paid-membership&tab=' . substr( $slug, 4 ) : $slug );
	}

	public static function secondary() {
		if ( self::$current && 0 !== strpos( self::$current, 'tab:' ) ) {
			foreach ( self::$sections as $section ) {
				if ( isset( $section[1][ self::$current ] ) ) {
					self::render( self::$current );
					break;
				}
			}
		}
	}

	public static function render( $current ) {
		$active = array();
		echo '<nav class="nav-tab-wrapper wp-clearfix vwpm-primary" aria-label="MicroPayments">';
		foreach ( self::$sections as $slug => $section ) {
			$selected = isset( $section[1][ $current ] );
			if ( $selected ) {
				$active = $section[1];
			}
			echo '<a class="nav-tab' . ( $selected ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( self::url( $slug ) ) ) . '">' . esc_html( $section[0] ) . '</a>';
		}
		echo '</nav>';
		if ( count( $active ) > 1 ) {
			echo '<nav class="vwpm-secondary" style="display:flex;flex-wrap:wrap;gap:1em;padding:1em 0" aria-label="' . esc_attr__( 'Section tools', 'paid-membership' ) . '">';
			foreach ( $active as $slug => $label ) {
				echo '<a ' . ( $current === $slug ? 'aria-current="page" class="current" style="font-weight:600"' : '' ) . ' href="' . esc_url( admin_url( self::url( $slug ) ) ) . '">' . esc_html( $label ) . '</a>';
			}
			echo '</nav>';
		}
	}
}
