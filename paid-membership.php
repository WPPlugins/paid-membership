<?php
/*
Plugin Name: MicroPayments - Fans Paysite: Paid Creator Subscriptions, Digital Assets, Wallet
Plugin URI: https://fanspaysite.com/
Description: Build a fans paysite for one or many creators, with digital content sales, memberships, creator subscriptions and frontend workspaces.
Version: 4.30.16
Requires at least: 6.9
Requires PHP: 8.2
Author: VideoWhisper.com
Author URI: https://videowhisper.com/
Contributors: videowhisper, VideoWhisper.com
Domain Path: /languages/
Text Domain: paid-membership
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once __DIR__ . '/inc/class-videowhisper-connect.php';
require_once __DIR__ . '/inc/class-managed-media-cleanup.php';
require_once __DIR__ . '/inc/fanspaysite-connect.php';
\VideoWhisper\Connect\MicroPayments\CRM_Connection::boot( __FILE__ );

require_once plugin_dir_path( __FILE__ ) . '/inc/class-private-origin-v1.php';
require_once __DIR__ . '/inc/class-suite-admin-navigation-v1.php';
require_once __DIR__ . '/inc/class-media-approval-v1.php';
require_once __DIR__ . '/inc/class-media-jobs-v1.php';
require_once __DIR__ . '/inc/class-media-privacy-v1.php';
require_once __DIR__ . '/inc/class-media-privacy-admin.php';
require_once __DIR__ . '/inc/class-media-workflow-admin.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-commerce-context.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-commerce-review.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-library-poster.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-library-gallery-terms.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-content-cards.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-subscription-library.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-content-workspace.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-content-catalog.php';
require_once __DIR__ . '/inc/class-catalog-block.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-content-policy.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-setup.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-storefront.php';
require_once __DIR__ . '/inc/class-creator-profile-pages-v2.php';
require_once __DIR__ . '/inc/class-frontend-accounts.php';
require_once __DIR__ . '/inc/class-creator-community.php';
require_once __DIR__ . '/inc/class-role-registration.php';
require_once __DIR__ . '/inc/class-setup-readiness.php';
require_once __DIR__ . '/inc/class-publication-readiness.php';
require_once __DIR__ . '/inc/class-agent-assistance-v1.php';
require_once __DIR__ . '/inc/class-editorial-review-v1.php';
require_once __DIR__ . '/inc/class-membership-review.php';
require_once __DIR__ . '/inc/class-site-memberships.php';
require_once __DIR__ . '/inc/class-membership-availability.php';
require_once __DIR__ . '/inc/class-bulk-member-release.php';
require_once __DIR__ . '/inc/class-membership-woo.php';
require_once __DIR__ . '/inc/class-woo-token-packages.php';
require_once __DIR__ . '/inc/class-membership-wallet-v1.php';
require_once __DIR__ . '/inc/class-reconciliation-evidence-v1.php';
require_once __DIR__ . '/inc/class-financial-review-v1.php';
require_once __DIR__ . '/inc/class-wallet-credit-v1.php';
require_once __DIR__ . '/inc/class-managed-call-wallet-v1.php';
add_filter( 'wp_privacy_personal_data_exporters', array( \VideoWhisper\PaidContent\Managed_Call_Wallet_V1::class, 'event_ticket_privacy' ) );
add_filter( 'wp_privacy_personal_data_erasers', static fn( $callbacks ) => \VideoWhisper\PaidContent\Managed_Call_Wallet_V1::event_ticket_privacy( $callbacks, true ) );
require_once __DIR__ . '/inc/class-wallet-credit-ui-v1.php';
require_once __DIR__ . '/inc/class-wallet-credit-investigation-v1.php';
require_once __DIR__ . '/inc/class-wallet-membership-ui.php';
require_once __DIR__ . '/inc/class-wallet-renewal-health.php';
require_once __DIR__ . '/inc/class-membership-ui.php';
require_once __DIR__ . '/inc/class-purchase-terms.php';
require_once __DIR__ . '/inc/class-bundle-offers-v1.php';
\VideoWhisper\PaidContent\Purchase_Terms::boot();
\VideoWhisper\PaidContent\Site_Memberships::boot();
\VideoWhisper\PaidContent\Membership_Availability::boot();
add_action( 'before_woocommerce_init', array( '\\VideoWhisper\\PaidContent\\Membership_Woo', 'compatibility' ) );
add_action( 'init', array( '\\VideoWhisper\\PaidContent\\Membership_Woo', 'boot' ), 5 );
\VideoWhisper\PaidContent\Membership_UI::boot();
require_once plugin_dir_path( __FILE__ ) . '/inc/class-content-access.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-series.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-reader-state.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-audio-download.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-audio-delivery.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-recorder-draft.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-recorder-recovery.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-media.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-onboarding.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/shortcodes.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/options.php';

use VideoWhisper\PaidContent;

if ( ! class_exists( 'VWpaidMembership' ) ) {
	class VWpaidMembership {


		use VideoWhisper\PaidContent\Shortcodes;
		use VideoWhisper\PaidContent\Options;

		public function __construct() {
		}

		 function VWpaidMembership() {
			// old constructor
				self::__construct();
		}

		// ! Plugin Hooks
		function init() {
			// add_action('wp_loaded', array('VWpaidMembership','setupPages'));
			self::download_post();
		}

		/**
		 * Return WordPress' configured filesystem implementation.
		 *
		 * @return WP_Filesystem_Base|false
		 */
		static function filesystem() {
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			global $wp_filesystem;
			if ( ! $wp_filesystem && ! WP_Filesystem() ) {
				return false;
			}

			return $wp_filesystem;
		}

		/**
		 * Move a file through the active WordPress filesystem transport.
		 *
		 * @param string $source Source path.
		 * @param string $destination Destination path.
		 * @return bool
		 */
		static function filesystem_move( $source, $destination ) {
			$filesystem = self::filesystem();
			return $filesystem ? $filesystem->move( $source, $destination, true ) : false;
		}

		/**
		 * Delete a file through WordPress' filesystem API.
		 *
		 * @param string $file File path.
		 * @return bool
		 */
		static function delete_file( $file ) {
			if ( ! function_exists( 'wp_delete_file' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			return wp_delete_file( $file );
		}

		/**
		 * Return the version used to namespace cached transaction-table reads.
		 *
		 * A versioned cache makes invalidation safe for all list-table pages without
		 * relying on a persistent-cache implementation supporting group flushes.
		 *
		 * @return string
		 */
		public static function transaction_cache_version() {
			$group   = 'paid_membership_transactions';
			$version = wp_cache_get( 'version', $group );

			if ( false === $version ) {
				$version = (string) microtime( true );
				wp_cache_add( 'version', $version, $group );
			}

			return (string) $version;
		}

		/**
		 * Invalidate cached transaction-table reads after a wallet transaction.
		 *
		 * @return void
		 */
		public static function invalidate_transaction_cache() {
			wp_cache_set( 'version', (string) microtime( true ), 'paid_membership_transactions' );
		}


		static function activation() {
			wp_schedule_event( time(), 'daily', 'cron_membership_update' );
			wp_schedule_event( time(), 'daily', 'cron_subscriptions_process' );
			wp_schedule_event( time(), 'daily', 'cron_packages_process' );
		}


		static function deactivation() {
			wp_clear_scheduled_hook( 'cron_membership_update' );
			wp_clear_scheduled_hook( 'cron_subscriptions_process' );
			wp_clear_scheduled_hook( 'cron_packages_process' );
		}
		

//BuddyPress

static function bp_after_activity_post_form()
{
	$options = self::getOptions();
	$current_user = wp_get_current_user();
	
	if ($options['buddypressPost'] ?? false ) if (self::rolesUser( $options['rolesSeller'], $current_user ) ) 
	{
	
	 self::enqueueUI();
	
		 if ( $options['p_videowhisper_content_upload'] ) {
			 echo ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . esc_url( get_permalink( $options['p_videowhisper_content_upload'] ) ) . '"><i class="upload icon"></i>' . esc_html__( 'Upload New Content', 'paid-membership' ) . '</a>';
		 }

		 if ( $options['p_videowhisper_content_seller'] ) {
			 echo '<a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . esc_attr__( 'Share available content to activity feed', 'paid-membership' ) . '" href="' . esc_url( add_query_arg( 'bpID', -1, get_permalink( $options['p_videowhisper_content_seller'] ) ) ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Share Content', 'paid-membership' ) . '</a>';
		 }
		 
 }
	 
	 
}

	static function bp_setup_nav() {
			 global $bp; // Keep global for domain access
			 
			 // Use BuddyPress function to get displayed user ID if available
			 if ( function_exists( 'bp_displayed_user_id' ) ) {
				$userID = bp_displayed_user_id();
			 } else {
				// Fallback to global variable access
				if ( !isset( $bp->displayed_user ) ) return;
				if ( !isset( $bp->displayed_user->id ) ) return;
				$userID = $bp->displayed_user->id;
			 }
			 
			 // Only proceed if we have a valid user ID
			 if ( !$userID ) return;
			 
			 // Ensure we have the displayed_user object for domain access
			 if ( !isset( $bp->displayed_user ) ) return;
			 
			 $user = get_userdata( $userID );
			 $options = self::getOptions();
	
			if ($options['buddypressProfile'] ?? false ) if (self::rolesUser( $options['rolesSeller'], $user ) )
			{
					
			bp_core_new_nav_item(
				array(
					'name'                    => 'Content',
					'slug'                    => 'content',
					'screen_function'         => array( 'VWpaidMembership', 'bp_content_screen' ),
					'position'                => 40,
					'show_for_displayed_user' => true,
					'parent_url'              => $bp->displayed_user->domain,
					'parent_slug'             => $bp->profile->slug,
					'default_subnav_slug'     => 'content',
				)
			);
			
			bp_core_new_nav_item(
				array(
					'name'                    => 'Subscribe',
					'slug'                    => 'subscribe',
					'screen_function'         => array( 'VWpaidMembership', 'bp_subscribe_screen' ),
					'position'                => 40,
					'show_for_displayed_user' => true,
					'parent_url'              => $bp->displayed_user->domain,
					'parent_slug'             => $bp->profile->slug,
					'default_subnav_slug'     => 'subscribe',
				)
			);
			
			}

			if ($options['buddypressStats'] ?? false ) if (self::rolesUser( $options['rolesSeller'], $user ) )
			{
			bp_core_new_nav_item(
				array(
					'name'                    => 'Stats',
					'slug'                    => 'stats',
					'screen_function'         => array( 'VWpaidMembership', 'bp_stats_screen' ),
					'position'                => 40,
					'show_for_displayed_user' => true,
					'parent_url'              => $bp->displayed_user->domain,
					'parent_slug'             => $bp->profile->slug,
					'default_subnav_slug'     => 'stats',
				)
			);

			}

			
		}

		static function bp_stats_screen() {
			add_action( 'bp_template_title', array( 'VWpaidMembership', 'bp_stats_title' ) );
			add_action( 'bp_template_content', array( 'VWpaidMembership', 'bp_stats_content' ) );
			bp_core_load_template( 'buddypress/members/single/plugins' );
		}

		static function bp_stats_title() {
				echo esc_html__( 'Creator Stats', 'paid-membership' );
		}

		static function bp_stats_content() {
			// Use BuddyPress function to get displayed user ID if available
			if ( function_exists( 'bp_displayed_user_id' ) ) {
				$userID = bp_displayed_user_id();
			} else {
				// Fallback to global variable access
				global $bp;
				if ( !isset( $bp->displayed_user ) ) return;
				if ( !isset( $bp->displayed_user->id ) ) return;
				$userID = $bp->displayed_user->id;
			}
			
			// Only proceed if we have a valid user ID
			if ( !$userID ) return;
			
			echo do_shortcode( '[videowhisper_creator_stats creator_id="' . intval( $userID ) . '"]' );
		}

		static function bp_content_screen() {

			// Add title and content here - last is to call the members plugin.php template.

			add_action( 'bp_template_title', array( 'VWpaidMembership', 'bp_content_title' ) );
			add_action( 'bp_template_content', array( 'VWpaidMembership', 'bp_content_content' ) );
			bp_core_load_template( 'buddypress/members/single/plugins' );			
		}


		static function bp_subscribe_screen() {

			// Add title and content here - last is to call the members plugin.php template.
			
			add_action( 'bp_template_title', array( 'VWpaidMembership', 'bp_subscribe_title' ) );
			add_action( 'bp_template_content', array( 'VWpaidMembership', 'bp_subscribe_content' ) );
			bp_core_load_template( 'buddypress/members/single/plugins' );
		}


		static function bp_content_title() {
				echo esc_html__( 'Author Content', 'paid-membership' );
		}

		static function bp_subscribe_title() {
				echo esc_html__( 'Subscribe to Author', 'paid-membership' );
		}


		static function bp_content_content() {

			// Use BuddyPress function to get displayed user ID if available
			if ( function_exists( 'bp_displayed_user_id' ) ) {
				$userID = bp_displayed_user_id();
			} else {
				// Fallback to global variable access
				global $bp;
				if ( !isset( $bp->displayed_user ) ) return;
				if ( !isset( $bp->displayed_user->id ) ) return;
				$userID = $bp->displayed_user->id;
			}
			
			// Only proceed if we have a valid user ID
			if ( !$userID ) return;

			echo do_shortcode( '[videowhisper_content_list menu="0" author_id="' . intval( $userID ) . '"]' ); //select_order="0" select_category="0" select_tags="0" select_name="0"

		}


		static function bp_subscribe_content() {

			// Use BuddyPress function to get displayed user ID if available
			if ( function_exists( 'bp_displayed_user_id' ) ) {
				$userID = bp_displayed_user_id();
			} else {
				// Fallback to global variable access
				global $bp;
				if ( !isset( $bp->displayed_user ) ) return;
				if ( !isset( $bp->displayed_user->id ) ) return;
				$userID = $bp->displayed_user->id;
			}
			
			// Only proceed if we have a valid user ID
			if ( !$userID ) return;

			echo do_shortcode( '[videowhisper_client_subscribe author_id="' . intval( $userID ) . '"]' );

		}


		static function plugins_loaded() {
			// New network sites have not run this plugin's activation hook.
			if ( ! is_array( get_option( 'VWpaidMembershipOptions' ) ) || ! get_option( 'VWpaidMembershipOptions' ) ) {
				self::getAdminOptions();
			}
				
			// admin users
			add_filter( 'manage_users_columns', array( 'VWpaidMembership', 'manage_users_columns' ) );
			add_action( 'manage_users_custom_column', array( 'VWpaidMembership', 'manage_users_custom_column' ), 10, 3 );
			add_filter( 'manage_users_sortable_columns', array( 'VWpaidMembership', 'manage_users_sortable_columns' ) );
			add_action( 'pre_user_query', array( 'VWpaidMembership', 'pre_user_query' ) );
	
			// settings link in plugins view
			$plugin = plugin_basename( __FILE__ );
			add_filter( "plugin_action_links_$plugin", array( 'VWpaidMembership', 'settings_link' ) );

			$options = self::getOptions();
			
			add_filter( 'next_posts_link_attributes', array( 'VWpaidMembership', 'posts_link_attributes' ) );
			add_filter( 'previous_posts_link_attributes', array( 'VWpaidMembership', 'posts_link_attributes' ) );

			// shortcodes
			add_shortcode( 'videowhisper_packages_process', array( 'VWpaidMembership', 'videowhisper_packages_process' ) );

			add_shortcode( 'videowhisper_content_upload_guest', array( 'VWpaidMembership', 'videowhisper_content_upload_guest' ) );

			add_shortcode( 'videowhisper_transactions', array( 'VWpaidMembership', 'videowhisper_transactions' ) );

			add_shortcode( 'videowhisper_creator_stats', array( 'VWpaidMembership', 'videowhisper_creator_stats' ) );

			add_shortcode( 'videowhisper_client_subscribe', array( 'VWpaidMembership', 'videowhisper_client_subscribe' ) );
			add_shortcode( 'videowhisper_client_subscriptions', array( 'VWpaidMembership', 'videowhisper_client_subscriptions' ) );
				
			add_shortcode( 'videowhisper_provider_subscriptions', array( 'VWpaidMembership', 'videowhisper_provider_subscriptions' ) );

			add_shortcode( 'videowhisper_content_upload', array( 'VWpaidMembership', 'videowhisper_content_upload' ) );
			add_shortcode( 'videowhisper_content_list', array( 'VWpaidMembership', 'videowhisper_content_list' ) );

			add_shortcode( 'videowhisper_content_seller', array( 'VWpaidMembership', 'videowhisper_content_seller' ) ); // seller list
			add_shortcode( 'videowhisper_content', array( 'VWpaidMembership', 'videowhisper_content' ) ); // buyer list

			add_shortcode( 'videowhisper_membership_buy', array( 'VWpaidMembership', 'videowhisper_membership_buy' ) );
			add_shortcode( 'videowhisper_content_edit', array( 'VWpaidMembership', 'videowhisper_content_edit' ) );
			add_shortcode( 'videowhisper_my_wallet', array( 'VWpaidMembership', 'videowhisper_my_wallet' ) );

			add_shortcode( 'videowhisper_wallet', array( 'VWpaidMembership', 'videowhisper_wallet' ) );
			add_shortcode( 'videowhisper_donate', array( 'VWpaidMembership', 'videowhisper_donate' ) );
			add_shortcode( 'videowhisper_donate_progress', array( 'VWpaidMembership', 'videowhisper_donate_progress' ) );

			//buddypress / BuddyBoss
			if ( function_exists( 'bp_is_active' ) ) {
				
				//bp_activity_post_form_options - in form
				add_action ( "bp_after_activity_post_form", array( 'VWpaidMembership', 'bp_after_activity_post_form' ) ); //after form

				add_action( 'bp_setup_nav', array( 'VWpaidMembership', 'bp_setup_nav' ) );

				if ( bp_is_active( 'activity' ) ) {
					add_action( 'bp_register_activity_actions', array( 'VWpaidMembership', 'bp_register_activity_actions' ) );
				}
			}

			// woocommerce product_info //https://businessbloomer.com/woocommerce-visual-hook-guide-single-product-page/
			add_action( 'woocommerce_before_add_to_cart_form', array( 'VWpaidMembership', 'product_info' ) );

			// membership content
			if ( $options['hidePostThumbnail'] ?? false ) add_filter( 'post_thumbnail_html', array( 'VWpaidMembership', 'post_thumbnail_html' ), 10, 3);

			add_action( 'add_meta_boxes', array( 'VWpaidMembership', 'add_meta_boxes' ) );
			add_action( 'save_post', array( 'VWpaidMembership', 'save_post' ) );

			add_filter( 'the_content', array( 'VWpaidMembership', 'protect_content_early' ), 0 );
			add_filter( 'get_the_excerpt', array( 'VWpaidMembership', 'protect_excerpt' ), 1000, 2 );
			add_filter( 'woocommerce_short_description', array( 'VWpaidMembership', 'protect_short_description' ), 1000 );
			add_filter( 'woocommerce_product_get_description', array( 'VWpaidMembership', 'protect_product_description' ), 1000, 2 );
			add_filter( 'woocommerce_product_get_short_description', array( 'VWpaidMembership', 'protect_product_description' ), 1000, 2 );
			add_action( 'rest_api_init', array( 'VWpaidMembership', 'protect_rest_types' ), 100 );
			add_filter( 'the_content', array( 'VWpaidMembership', 'the_content' ), 1000 ); // high priority to run at end

			// downloads
			add_action( 'before_delete_post', array( 'VWpaidMembership', 'download_delete' ) );
			add_filter( 'is_protected_meta', array( 'VWpaidMembership', 'protect_managed_download_meta' ), 10, 3 );

			// download post page
			if ( $options['downloads'] ) {
				add_filter( 'the_content', array( 'VWpaidMembership', 'download_page' ) );
			}

			// ! download shortcodes
			add_shortcode( 'videowhisper_downloads', array( 'VWpaidMembership', 'videowhisper_downloads' ) );
			add_shortcode( 'videowhisper_download', array( 'VWpaidMembership', 'videowhisper_download' ) );
			add_shortcode( 'videowhisper_download_preview', array( 'VWpaidMembership', 'videowhisper_download_preview' ) );

			add_shortcode( 'videowhisper_download_upload', array( 'VWpaidMembership', 'videowhisper_download_upload' ) );
			add_shortcode( 'videowhisper_download_import', array( 'VWpaidMembership', 'videowhisper_download_import' ) );

			add_shortcode( 'videowhisper_postdownloads', array( 'VWpaidMembership', 'videowhisper_postdownloads' ) );
			add_shortcode( 'videowhisper_postdownloads_process', array( 'VWpaidMembership', 'videowhisper_postdownloads_process' ) );

			// ! widgets
			//wp_register_sidebar_widget( 'videowhisper_downloads', 'downloads', array( 'VWpaidMembership', 'widget_downloads' ), array( 'description' => 'List downloads and updates using AJAX.' ) );
			//wp_register_widget_control( 'videowhisper_downloads', 'videowhisper_downloads', array( 'VWpaidMembership', 'widget_downloads_options' ) );

			// plupload
			add_action( 'wp_ajax_vwpm_plupload', array( 'VWpaidMembership', 'vwpm_plupload' ) );
			add_action( 'wp_ajax_nopriv_vwpm_plupload', array( 'VWpaidMembership', 'vwpm_plupload' ) );

			// donate ajax
			add_action( 'wp_ajax_vwpm_donate', array( 'VWpaidMembership', 'vwpm_donate' ) );
			add_action( 'wp_ajax_nopriv_vwpm_donate', array( 'VWpaidMembership', 'vwpm_donate' ) );

			// content ajax
			add_action( 'wp_ajax_vwpm_content', array( 'VWpaidMembership', 'vwpm_content' ) );
			add_action( 'wp_ajax_nopriv_vwpm_content', array( 'VWpaidMembership', 'vwpm_content' ) );

			// ! downloads ajax

			// ajax downloads
			add_action( 'wp_ajax_vwpm_downloads', array( 'VWpaidMembership', 'vwpm_downloads' ) );
			add_action( 'wp_ajax_nopriv_vwpm_downloads', array( 'VWpaidMembership', 'vwpm_downloads' ) );

			// upload downloads
			add_action( 'wp_ajax_vwpm_upload', array( 'VWpaidMembership', 'vwpm_upload' ) );
			
			// check db
				$db_current_version = '2.4.8';

			$db_installed_ver = get_option( 'vw_micropayments_db' );

			if ( $db_installed_ver != $db_current_version ) {
				global $wpdb;

				$table_transactions = $wpdb->prefix . 'vw_micropay_transactions';
				
				$wpdb->flush();

				$sql = "
CREATE TABLE `$table_transactions` (
  `transaction_id` bigint(20) UNSIGNED NOT NULL auto_increment,
  `blog_id` bigint(20) UNSIGNED NOT NULL DEFAULT 1,
  `user_id` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `type` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance` decimal(10,2) NOT NULL,
  `currency` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `details` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `post_id` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `initiator_id` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `date` timestamp NOT NULL DEFAULT current_timestamp(),
	   PRIMARY KEY (`transaction_id`),
	   KEY `user_id` (`user_id`),
	   KEY `blog_id` (`blog_id`),
	   KEY `date` (`date`),
	   KEY `user_date` (`user_id`,`date`),
	   KEY `user_type_date` (`user_id`,`type`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='MicroPayments Transactions 2021@videowhisper.com' AUTO_INCREMENT=1;
";
				require_once ABSPATH . 'wp-admin/includes/upgrade.php';
				dbDelta( $sql );

				if ( ! $db_installed_ver ) {
					add_option( 'vw_micropayments_db', $db_current_version );
				} else {
					update_option( 'vw_micropayments_db', $db_current_version );
				}

				$wpdb->flush();
				
				//end updating db
				}

			
		}
		
		static function post_thumbnail_html( $html, $post_id, $post_image_id ) 
		{
			return is_single() ? '' : $html;
		}

		static function bp_register_activity_actions() {
			bp_activity_set_action(
				/*
				 your component's id : same value as the "component" field you will use in
			the {$wpdb->prefix}bp_activity MySQL table */
				'micropayments',
				/*
				 your component's activity type :
				- same value as the "type" field you will use in the {$wpdb->prefix}bp_activity MySQL table
				- it will be used in the value attribute of the plugin option in the activity selectbox
				*/
				'donation',
				/*
				 your component's caption :
				- it will be displayed to the user in the activity selectbox
				*/
				esc_html__( 'Made a Donation', 'paid-membership' )
			);

				bp_activity_set_action(
					'micropayments',
					'product_new',
					esc_html__( 'Added a product', 'paid-membership' )
				);

				bp_activity_set_action(
					'micropayments',
					'content_new',
					esc_html__( 'Added content', 'paid-membership' )
				);

				bp_activity_set_action(
					'micropayments',
					'subscription_new',
					esc_html__( 'Subscribed to author ', 'paid-membership' )
				);
		}


		/** Keep managed download fields out of generic post-meta editing. */
		static function protect_managed_download_meta( $protected, $key, $type ) {
			return $protected || ( 'post' === $type && is_string( $key ) && in_array( strtolower( $key ), array( 'download-source-file', 'download-thumbnail', '_vwpm_managed_source_file' ), true ) );
		}

		static function download_delete( $download_id ) {
			$options = get_option( 'VWpaidMembershipOptions' );
			$root    = $options['uploadsPath'] ?? '';
			if ( get_post_type( $download_id ) !== ( $options['custom_post'] ?? '' ) || ! is_string( $root ) || '' === $root ) {
				return;
			}

			// An old editable source field alone cannot establish file ownership.
			$source  = get_post_meta( $download_id, 'download-source-file', true );
			$managed = get_post_meta( $download_id, '_vwpm_managed_source_file', true );
			if ( is_string( $managed ) && '' !== $managed && $source === $managed ) {
				\VideoWhisper\MicroPayments\Managed_Media_Cleanup::delete( $managed, $root );
			}

			$thumb = untrailingslashit( wp_normalize_path( $root ) ) . '/' . absint( $download_id ) . '_thumbDownload.jpg';
			$saved = get_post_meta( $download_id, 'download-thumbnail', true );
			if ( is_string( $saved ) && wp_normalize_path( $saved ) === $thumb ) {
				\VideoWhisper\MicroPayments\Managed_Media_Cleanup::delete( $thumb, $root );
			}
		}


		static function archive_template( $archive_template ) {
			global $post;

			$options = get_option( 'VWpaidMembershipOptions' );

			if ( get_query_var( 'taxonomy' ) != $options['custom_taxonomy'] ) {
				return $archive_template;
			}

			if ( $options['taxonomyTemplate'] == '+plugin' ) {
				$archive_template_new = dirname( __FILE__ ) . '/taxonomy-collection.php';
				if ( file_exists( $archive_template_new ) ) {
					return $archive_template_new;
				}
			}

			$archive_template_new = get_template_directory() . '/' . sanitize_text_field( $options['taxonomyTemplate'] );
			if ( file_exists( $archive_template_new ) ) {
				return $archive_template_new;
			} else {
				return $archive_template;
			}
		}


		static function posts_link_attributes() {
				  return 'class="ui button small"';
		}

		// ! Widgets

		static function widgetSetupOptions() {
			$widgetOptions = array(
				'title'           => '',
				'perpage'         => '8',
				'perrow'          => '',
				'collection'      => '',
				'order_by'        => '',
				'category_id'     => '',
				'select_category' => '1',
				'select_tags'     => '1',
				'select_name'     => '1',
				'select_order'    => '1',
				'select_page'     => '1',
				'include_css'     => '0',

			);

			$options = get_option( 'VWpaidMembershipWidgetOptions' );

			if ( ! empty( $options ) ) {
				foreach ( $options as $key => $option ) {
					$widgetOptions[ $key ] = $option;
				}
			}

			update_option( 'VWpaidMembershipWidgetOptions', $widgetOptions );

			return $widgetOptions;
		}


		static function widget_downloads_options( $args = array(), $params = array() ) {

			$options = self::widgetSetupOptions();

			if ( isset( $_POST['vwpm_widget_options_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vwpm_widget_options_nonce'] ) ), 'vwpm_widget_options' ) ) {
				foreach ( $options as $key => $value ) {
					if ( isset( $_POST[ $key ] ) ) {
						$options[ sanitize_key( $key ) ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
					}
				}
					update_option( 'VWpaidMembershipWidgetOptions', $options );
			}
			?>
			<?php wp_nonce_field( 'vwpm_widget_options', 'vwpm_widget_options_nonce' ); ?>

			<?php esc_html_e( 'Title', 'paid-membership' ); ?>:<br />
	<input type="text" class="widefat" name="title" value="<?php echo esc_attr( stripslashes( $options['title'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Collection', 'paid-membership' ); ?>:<br />
	<input type="text" class="widefat" name="collection" value="<?php echo esc_attr( stripslashes( $options['collection'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Category ID', 'paid-membership' ); ?>:<br />
	<input type="text" class="widefat" name="category_id" value="<?php echo esc_attr( stripslashes( $options['category_id'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Order By', 'paid-membership' ); ?>:<br />
	<select name="order_by" id="order_by">
	  <option value="post_date" <?php selected( $options['order_by'], 'post_date' ); ?>><?php esc_html_e( 'Date', 'paid-membership' ); ?></option>
		<option value="download-views" <?php selected( $options['order_by'], 'download-views' ); ?>><?php esc_html_e( 'Views', 'paid-membership' ); ?></option>
		<option value="download-lastview" <?php selected( $options['order_by'], 'download-lastview' ); ?>><?php esc_html_e( 'Recently Watched', 'paid-membership' ); ?></option>
</select><br /><br />

			<?php esc_html_e( 'Downloads per Page', 'paid-membership' ); ?>:<br />
	<input type="text" class="widefat" name="perpage" value="<?php echo esc_attr( stripslashes( $options['perpage'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Downloads per Row', 'paid-membership' ); ?>:<br />
	<input type="text" class="widefat" name="perrow" value="<?php echo esc_attr( stripslashes( $options['perrow'] ) ); ?>" />
	<br /><br />

			<?php esc_html_e( 'Category Selector', 'paid-membership' ); ?>:<br />
	<select name="select_category" id="select_category">
  <option value="1" <?php echo $options['select_category'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_category'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Tags Selector', 'paid-membership' ); ?>:<br />
	<select name="select_tags" id="select_order">
  <option value="1" <?php echo $options['select_tags'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_tags'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Name Selector', 'paid-membership' ); ?>:<br />
	<select name="select_name" id="select_name">
  <option value="1" <?php echo $options['select_name'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_name'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Order Selector', 'paid-membership' ); ?>:<br />
	<select name="select_order" id="select_order">
  <option value="1" <?php echo $options['select_order'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_order'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Page Selector', 'paid-membership' ); ?>:<br />
	<select name="select_page" id="select_page">
  <option value="1" <?php echo $options['select_page'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['select_page'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />

			<?php esc_html_e( 'Include CSS', 'paid-membership' ); ?>:<br />
	<select name="include_css" id="include_css">
  <option value="1" <?php echo $options['include_css'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['include_css'] ? '' : 'selected'; ?>>No</option>
</select><br /><br />
			<?php
		}


		static function widget_downloads( $args = array(), $params = array() ) {

			$options = get_option( 'VWpaidMembershipWidgetOptions' );

			echo esc_html( stripslashes( $args['before_widget'] ) );

			echo esc_html( stripslashes( $args['before_title'] ) );
			echo esc_html( stripslashes( esc_html( $options['title'] ) ) );
			echo esc_html( stripslashes( $args['after_title'] ) );

			echo do_shortcode( '[videowhisper_downloads collection="' . esc_attr( $options['collection'] ) . '" category_id="' . esc_attr( $options['category_id'] ) . '" order_by="' . esc_attr( $options['order_by'] ) . '" perpage="' . esc_attr( $options['perpage'] ) . '" perrow="' . esc_attr( $options['perrow'] ) . '" select_category="' . esc_attr( $options['select_category'] ) . '" select_order="' . esc_attr( $options['select_order'] ) . '" select_page="' . esc_attr( $options['select_page'] ) . '" include_css="' . esc_attr( $options['include_css'] ) . '"]' );

			echo esc_html( stripslashes( $args['after_widget'] ) );
		}


		// widgets:end


		// ! AJAX implementation
		static function scripts() {
			wp_enqueue_script( 'jquery' );
		}


		static function vwpm_downloads() {
			$options = get_option( 'VWpaidMembershipOptions' );

			// This public AJAX endpoint only reads published download data.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A nonce is not required for read-only public filters.
			$get = static function ( $key ) { return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? wp_unslash( (string) $_GET[ $key ] ) : ''; };
			$perPage = absint( $get( 'pp' ) );
			if ( ! $perPage ) {
				$perPage = absint( $options['perPage'] );
			}
			$perPage = min( $perPage, 100 );

			$collection = sanitize_file_name( $get( 'collection' ) );

			$id = self::downloads_id( $get( 'id' ) );

			$category = absint( $get( 'cat' ) );

			$page   = absint( $get( 'p' ) );
			$offset = $page * $perPage;

			$perRow = min( absint( $get( 'pr' ) ), 12 );

			// order
			$allowed_orderby = array( 'post_date', 'download-views', 'download-lastview', 'rateStarReview_rating', 'rateStarReview_ratingNumber', 'rateStarReview_ratingPoints', 'rand' );
			$order_index = array_search( strtolower( sanitize_text_field( $get( 'ob' ) ) ), array_map( 'strtolower', $allowed_orderby ), true );
			$order_by = false === $order_index ? 'post_date' : $allowed_orderby[ $order_index ];

			// options
			$selectCategory = absint( $get( 'sc' ) );
			$selectOrder    = absint( $get( 'so' ) );
			$selectPage     = absint( $get( 'sp' ) );

			$selectName = absint( $get( 'sn' ) );
			$selectTags = absint( $get( 'sg' ) );

			// tags,name search
			$tags = sanitize_text_field( $get( 'tags' ) );
			$name = sanitize_text_field( $get( 'name' ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
			if ( $name == 'undefined' ) {
				$name = '';
			}
			if ( $tags == 'undefined' ) {
				$tags = '';
			}

				// The public browser caps results at 100. Its explicit metadata and tag
				// filters are user-selected content-discovery controls.
				// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Intentional, bounded public filters over registered metadata and taxonomies.
				// query
			$args = array(
				'post_type'      => $options['custom_post'],
				'post_status'    => 'publish',
				'posts_per_page' => $perPage,
				'offset'         => $offset,
				'order'          => 'DESC',
			);

			switch ( $order_by ) {
				case 'post_date':
					$args['orderby'] = 'post_date';
					break;

				case 'rand':
					$args['orderby'] = 'rand';
					break;

					case 'download-views':
					case 'download-lastview':
					case 'rateStarReview_rating':
					case 'rateStarReview_ratingNumber':
					case 'rateStarReview_ratingPoints':
						$args['orderby']  = 'meta_value_num';
						$args['meta_key'] = $order_by;
					break;
			}

			if ( $collection ) {
				$args['collection'] = $collection;
			}

			if ( $category ) {
				$args['category'] = $category;
			}

			if ( $tags ) {
				$tagList = explode( ',', $tags );
				foreach ( $tagList as $key => $value ) {
					$tagList[ $key ] = trim( $tagList[ $key ] );
				}

				$args['tax_query'] = array(
					array(
						'taxonomy' => 'post_tag',
						'field'    => 'slug',
						'operator' => 'AND',
						'terms'    => $tagList,
					),
				);
			}

			if ( $name ) {
				$args['s'] = $name;
			}

			// user permissions
			if ( is_user_logged_in() ) {
				$current_user = wp_get_current_user();
				if ( in_array( 'administrator', $current_user->roles ) ) {
					$isAdministrator = 1;
				}
				$isID = $current_user->ID;

				if ( is_plugin_active( 'paid-membership/paid-membership.php' ) ) {
					$pmEnabled = 1;
				}
			}

			// get items

				$postslist = get_posts( $args );
				// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_tax_query

			ob_clean();
			// output

			$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_downloads&pp=' . $perPage . '&pr=' . $perRow . '&collection=' . urlencode( $collection ) . '&sc=' . $selectCategory . '&so=' . $selectOrder . '&sn=' . $selectName . '&sg=' . $selectTags . '&sp=' . $selectPage . '&id=' . $id;

			// without page: changing goes to page 1 but selection persists
			$ajaxurlC = $ajaxurl . '&cat=' . $category . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); // sel ord
			$ajaxurlO = $ajaxurl . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); // sel cat

			$ajaxurlCO = $ajaxurl . '&cat=' . $category . '&ob=' . $order_by; // select tag name

			$ajaxurlA = $ajaxurl . '&cat=' . $category . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name );
			$url_json = static function ( $url ) { return self::frontend_json( esc_url_raw( $url ) ); };
			$loading_json = static function ( $message ) { return self::frontend_json( '<div class="ui active inline text large loader">' . esc_html( $message ) . '</div>' ); };

			// options
			// echo '<div class="videowhisperListOptions">';

			// $htmlCode .= '<div class="ui form"><div class="inline fields">';
			echo '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' tiny equal width form"><div class="inline fields">';

			if ( $selectCategory ) {
				echo '<div class="field">' . wp_dropdown_categories( 'show_count=0&echo=0&name=category' . esc_attr( $id ) . '&hide_empty=1&class=ui+dropdown+fluid&show_option_all=' . esc_html__( 'All', 'paid-membership' ) . '&selected=' . esc_attr( $category ) ) . '</div>';
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- downloads_id() strictly allows identifier characters; other script values are HEX-encoded JSON, not HTML.
				echo '<script>var category' . $id . ' = document.getElementById(' . self::frontend_json( 'category' . $id ) . '); category' . $id . '.onchange = function(){aurl' . $id . '=' . $url_json( $ajaxurlO . '&cat=' ) . '+encodeURIComponent(this.value); loadDownloads' . $id . '(' . $loading_json( __( 'Loading category...', 'paid-membership' ) ) . ')}
			</script>';
			}

			if ( $selectOrder ) {
				$change = 'aurl' . $id . '=' . $url_json( $ajaxurlC . '&ob=' ) . '+encodeURIComponent(this.value); loadDownloads' . $id . '(' . $loading_json( __( 'Ordering downloads...', 'paid-membership' ) ) . ')';
				echo '<div class="field"><select class="ui dropdown v-select fluid" id="order_by' . esc_attr( $id ) . '" name="order_by' . esc_attr( $id ) . '" onchange="' . esc_attr( $change ) . '">';
				echo '<option value="">' . esc_html__( 'Order By', 'paid-membership' ) . ':</option>';
				echo '<option value="post_date"' . ( $order_by == 'post_date' ? ' selected' : '' ) . '>' . esc_html__( 'Date Added', 'paid-membership' ) . '</option>';
				echo '<option value="download-views"' . ( $order_by == 'download-views' ? ' selected' : '' ) . '>' . esc_html__( 'Views', 'paid-membership' ) . '</option>';
				echo '<option value="download-lastview"' . ( $order_by == 'download-lastview' ? ' selected' : '' ) . '>' . esc_html__( 'Viewed Recently', 'paid-membership' ) . '</option>';

				if ( $options['rateStarReview'] ) {
					echo '<option value="rateStarReview_rating"' . ( $order_by == 'rateStarReview_rating' ? ' selected' : '' ) . '>' . esc_html__( 'Rating', 'paid-membership' ) . '</option>';
					echo '<option value="rateStarReview_ratingNumber"' . ( $order_by == 'rateStarReview_ratingNumber' ? ' selected' : '' ) . '>' . esc_html__( 'Ratings Number', 'paid-membership' ) . '</option>';
					echo '<option value="rateStarReview_ratingPoints"' . ( $order_by == 'rateStarReview_ratingPoints' ? ' selected' : '' ) . '>' . esc_html__( 'Rate Popularity', 'paid-membership' ) . '</option>';
				}

				echo '<option value="rand"' . ( $order_by == 'rand' ? ' selected' : '' ) . '>' . esc_html__( 'Random', 'paid-membership' ) . '</option>';

				echo '</select></div>';
			}

			if ( $selectTags || $selectName ) {
				echo '<div class="field"></div>'; // separator

				if ( $selectTags ) {
					echo '<div class="field" data-tooltip="Tags, Comma Separated"><div class="ui left icon input fluid"><i class="tags icon"></i><INPUT class="videowhisperInput" type="text" size="12" name="tags" id="tags" placeholder="' . esc_html__( 'Tags', 'paid-membership' ) . '" value="' . esc_attr( $tags ) . '">
					</div></div>';
				}

				if ( $selectName ) {
					echo '<div class="field"><div class="ui left corner labeled input fluid"><INPUT class="videowhisperInput" type="text" size="12" name="name" id="name" placeholder="' . esc_html__( 'Name', 'paid-membership' ) . '" value="' . esc_attr( $name ) . '">
  <div class="ui left corner label">
    <i class="asterisk icon"></i>
  </div>
					</div></div>';
				}

				// search button
				$search = 'var tags=document.getElementById("tags"),name=document.getElementById("name");aurl' . $id . '=' . $url_json( $ajaxurlCO . '&tags=' ) . '+encodeURIComponent(tags?tags.value:"")+"&name="+encodeURIComponent(name?name.value:"");loadDownloads' . $id . '(' . $loading_json( __( 'Searching downloads...', 'paid-membership' ) ) . ')';
				echo '<div class="field" data-tooltip="Search by Tags and/or Name"><button class="ui icon button" type="submit" name="submit" id="submit" value="' . esc_html__( 'Search', 'paid-membership' ) . '" onclick="' . esc_attr( $search ) . '"><i class="search icon"></i></button></div>';
			}

			// reload button
			if ( $selectCategory || $selectOrder || $selectTags || $selectName ) {
				$reload = 'aurl' . $id . '=' . $url_json( $ajaxurlA ) . ';loadDownloads' . $id . '(' . $loading_json( __( 'Reloading downloads...', 'paid-membership' ) ) . ')';
				echo '<div class="field"></div> <div class="field" data-tooltip="Reload"><button class="ui icon button" type="submit" name="reload" id="reload" value="' . esc_html__( 'Reload', 'paid-membership' ) . '" onclick="' . esc_attr( $reload ) . '"><i class="sync icon"></i></button></div>';
			}

			echo '</div></div>';

			// list
			if ( count( $postslist ) > 0 ) {
				$k = 0;
				foreach ( $postslist as $item ) {
					if ( $perRow ) {
						if ( $k ) {
							if ( $k % $perRow == 0 ) {
														echo '<br>';
							}
						}
					}

						$views = get_post_meta( $item->ID, 'download-views', true );
					if ( ! $views ) {
						$views = 0;
					}

					$age = self::humanAge( time() - strtotime( $item->post_date ) );

					$info   = '' . esc_html__( 'Title', 'paid-membership' ) . ': ' . esc_attr( $item->post_title ) . "\r\n" . esc_html__( 'Age', 'paid-membership' ) . ': ' . esc_attr( $age ) . "\r\n" . esc_html__( 'Views', 'paid-membership' ) . ': ' . esc_attr( $views );
					$views .= ' ' . esc_html__( 'views', 'paid-membership' );

					$canEdit = 0;
					if ( $options['editContent'] ) {
						if ( $isAdministrator || $item->post_author == $isID ) {
							$canEdit = 1;
						}
					}

						echo '<div class="videowhisperDownload">';
						echo '<a href="' . esc_url( get_permalink( $item->ID ) ) . '" title="' . esc_attr( $info ) . '"><div class="videowhisperDownloadTitle">' . esc_html( $item->post_title ) . '</div></a>';
					echo '<div class="videowhisperDownloadDate">' . esc_html( $age ) . '</div>';
					echo '<div class="videowhisperDownloadViews">' . esc_html( $views ) . '</div>';

					$ratingCode = '';
					if ( $options['rateStarReview'] ) {
						$rating = floatval( get_post_meta( $item->ID, 'rateStarReview_rating', true ) );
						$max    = 5;

						if ( $rating > 0 ) {
							echo '<div class="videowhisperDownloadRating"><div class="ui star rating readonly" data-rating="' . esc_attr( round( $rating * $max ) ) . '" data-max-rating="' . esc_attr( $max ) . '"></div></div>';
						}
					}

					if ( $pmEnabled && $canEdit ) {
						echo '<a href="' . esc_url( add_query_arg( 'editID', $item->ID, get_permalink( $options['p_videowhisper_content_edit'] ) ) ) . '"><div class="videowhisperDownloadEdit">' . esc_html__( 'EDIT', 'paid-membership' ) . '</div></a>';
					}

					$post_featured_image = '';
					$noCache = '?nocache=' . time();

					$imagePath = get_post_meta( $item->ID, 'download-thumbnail', true );
					if ( ! $imagePath || ! file_exists( $imagePath ) ) { // video thumbnail?
						$imagePath = plugin_dir_path( __FILE__ ) . 'default_picture.png';
						self::updatePostThumbnail( $item->ID );
					} else // what about featured image?
						{
						$post_thumbnail_id = get_post_thumbnail_id( $item->ID );
						if ( $post_thumbnail_id ) {
							$post_featured_image = wp_get_attachment_image_src( $post_thumbnail_id, 'featured_preview' );
						}

						if ( ! $post_featured_image ) {
							self::updatePostThumbnail( $item->ID );
						}
					}

						echo '<a href="' . esc_url( get_permalink( $item->ID ) ) . '" title="' . esc_attr( $info ) . '"><IMG src="' . esc_url( self::path2url( $imagePath ) . $noCache ) . '" width="' . esc_attr( $options['thumbWidth'] ) . 'px" height="' . esc_attr( $options['thumbHeight'] ) . 'px" ALT="' . esc_attr( $info ) . '"></a>';

					echo '</div>
					';

					$k++;
				}
			} else {
				echo esc_html__( 'No downloads.', 'paid-membership' );
			}

			// pagination
			if ( $selectPage ) {
				echo '<BR style="clear:both"><div class="ui form"><div class="inline fields">';

				if ( $page > 0 ) {
					$previous = 'aurl' . $id . '=' . $url_json( $ajaxurlA . '&p=' . ( $page - 1 ) ) . ';loadDownloads' . $id . '(' . $loading_json( __( 'Loading previous page...', 'paid-membership' ) ) . ');return false;';
					echo ' <a class="ui labeled icon button" href="#" onclick="' . esc_attr( $previous ) . '"><i class="left arrow icon"></i> ' . esc_html__( 'Previous', 'paid-membership' ) . '</a> ';
				}

				echo '<a class="ui labeled button" href="#"> ' . esc_html__( 'Page', 'paid-membership' ) . ' ' . intval( $page + 1 ) . ' </a>';

				if ( count( $postslist ) >= $perPage ) {
					$next = 'aurl' . $id . '=' . $url_json( $ajaxurlA . '&p=' . ( $page + 1 ) ) . ';loadDownloads' . $id . '(' . $loading_json( __( 'Loading next page...', 'paid-membership' ) ) . ');return false;';
					echo ' <a class="ui right labeled icon button" href="#" onclick="' . esc_attr( $next ) . '">' . esc_html__( 'Next', 'paid-membership' ) . ' <i class="right arrow icon"></i></a> ';
				}
			}

			// output end
			die;
		}


		// ajax:end


	


			static function generateName( $fn ) {
				$ext = strtolower( pathinfo( $fn, PATHINFO_EXTENSION ) );

				// unpredictable name
				return md5( uniqid( $fn, true ) ) . '.' . $ext;
			}
			
		static function vwpm_upload() {
			ob_clean();

			echo 'Upload completed... ';

			$options = get_option( 'VWpaidMembershipOptions' );
			if ( ! $options['downloads'] ) {
				return esc_html__( 'Downloads are disabled from plugin settings!', 'paid-membership' );
			}

			$security_nonce = isset( $_SERVER['HTTP_X_SECURITY_NONCE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_SECURITY_NONCE'] ) ) : '';
			if ( ! $security_nonce || ! wp_verify_nonce( $security_nonce, 'vwpg_upload_nonce' ) ) {
				wp_die('Security check failed');
			}
			
			$current_user = wp_get_current_user();

			if ( ! is_user_logged_in() ) {
				echo 'Login required!';
				exit;
			}

			$owner = isset( $_SERVER['HTTP_X_OWNER'] ) ? absint( wp_unslash( $_SERVER['HTTP_X_OWNER'] ) ) : absint( wp_unslash( $_POST['owner'] ?? 0 ) );

			if ( $owner && ! current_user_can( 'edit_users' ) && $owner != $current_user->ID ) {
				echo 'Only admin can upload for others!';
				exit;
			}
			if ( ! $owner ) {
				$owner = $current_user->ID;
			}

			$collection = isset( $_SERVER['HTTP_X_COLLECTION'] ) ?
				sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_COLLECTION'] ) ) :
				sanitize_text_field( wp_unslash( $_POST['collection'] ?? '' ) );

			// if csv sanitize as array
			if ( strpos( $collection, ',' ) !== false ) {
				$collections = explode( ',', $collection );
				foreach ( $collections as $key => $value ) {
					$collections[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$collection = $collections;
			}

			if ( ! $collection ) {
				echo 'Collection required!';
				exit;
			}

			$category = isset( $_SERVER['HTTP_X_CATEGORY'] ) ? sanitize_file_name( wp_unslash( $_SERVER['HTTP_X_CATEGORY'] ) ) : sanitize_file_name( wp_unslash( $_POST['category'] ?? '' ) );

			$picture = isset( $_SERVER['HTTP_X_PICTURE'] ) ? sanitize_file_name( wp_unslash( $_SERVER['HTTP_X_PICTURE'] ) ) : sanitize_file_name( wp_unslash( $_POST['picture'] ?? '' ) );

			$tag = isset( $_SERVER['HTTP_X_TAG'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_TAG'] ) ) : sanitize_text_field( wp_unslash( $_POST['tag'] ?? '' ) );

			// if csv sanitize as array
			if ( strpos( $tag, ',' ) !== false ) {
				$tags = explode( ',', $tag );
				foreach ( $tags as $key => $value ) {
					$tags[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$tag = $tags;
			}

			$description = isset( $_SERVER['HTTP_X_DESCRIPTION'] ) ? sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_X_DESCRIPTION'] ) ) : sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );

			$dir = sanitize_text_field( $options['uploadsPath'] );
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/uploads';
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/';

			ob_clean();
			$fn = isset( $_SERVER['HTTP_X_FILENAME'] ) ? sanitize_file_name( wp_unslash( $_SERVER['HTTP_X_FILENAME'] ) ) : false;

			$path = '';

			if ( $fn ) { // filename
				$ext = strtolower( pathinfo( $fn, PATHINFO_EXTENSION ) );
				if ( ! in_array( $ext, self::extensions_download() ) ) {
					echo 'Extension not allowed: ' . esc_html( $ext );
					exit;
				}

				// AJAX call
				$rawdata = $GLOBALS['HTTP_RAW_POST_DATA'] ?? null;
				if ( ! $rawdata ) {
					$rawdata = file_get_contents( 'php://input' );
				}

				if ( ! $rawdata ) {
					echo 'Raw post data missing!';
					exit;
				}

				$path       = $dir . self::generateName( $fn );
				$filesystem = self::filesystem();
				if ( ! $filesystem || ! $filesystem->put_contents( $path, $rawdata, FS_CHMOD_FILE ) ) {
					echo esc_html__( 'The upload could not be written to the configured directory.', 'paid-membership' );
					exit;
				}

				$el    = array_shift( explode( '.', $fn ) );
				$title = ucwords( str_replace( '-', ' ', sanitize_file_name( $el ) ) );

				echo esc_html( $title ) . ' ';

				echo wp_kses_post( self::importFile( $path, $title, $owner, $collection, $category, $tag, $description, $picture ) );
			} else {
				// form submit
				if ( ! isset( $_FILES['fileselect'] ) || ! is_array( $_FILES['fileselect'] ) ) {
					wp_die( esc_html__( 'No files were received.', 'paid-membership' ) );
				}

				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each uploaded file is validated with is_uploaded_file() before use.
				$files = $_FILES['fileselect'];

				if ( $files['error'] ?? false ) {
					if ( is_array( $files['error'] ) ) {
						foreach ( $files['error'] as $id => $err ) {
							if ( $err == UPLOAD_ERR_OK ) {
								$fn = $files['name'][ $id ];

								$ext = strtolower( pathinfo( $fn, PATHINFO_EXTENSION ) );
								if ( ! in_array( $ext, self::extensions_download() ) ) {
									echo 'Extension not allowed: ' . esc_html( $ext );
									exit;
								}

								$path = $dir . self::generateName( $fn );
								if ( ! is_uploaded_file( $files['tmp_name'][ $id ] ) || ! self::filesystem_move( $files['tmp_name'][ $id ], $path ) ) {
									$htmlCode .= esc_html__( 'The uploaded file could not be saved.', 'paid-membership' );
									continue;
								}
								$title = ucwords( str_replace( '-', ' ', sanitize_file_name( array_shift( explode( '.', $fn ) ) ) ) );

								echo esc_html( $title ) . ' ';

								echo wp_kses_post( self::importFile( $path, $title, $owner, $collection, $category, $picture ) ) . '<br>';
							}
						}
					}
				}
			}

			die;
		}


		public static function importFile( $path, $name, $owner, $collections, $category = '', $tags = '', $description = '', $picture = '', &$post_id = null, $guest = false) {

			if (!$guest)
			{
				if ( ! $owner ) {
					return '<br>Missing owner! Specify owner id or guest mode.';
				}
				if ( ! $collections ) {
					return '<br>Missing collections!';
				}
			}

			if (!$owner) $owner = 0;
			if (!$collections) $collections = 'Guest';
			$picture = intval( $picture );
			$htmlCode = '';

			$options = get_option( 'VWpaidMembershipOptions' );
			if ( ! self::hasPriviledge( $options['shareList'] ) ) {
				return '<br>' . esc_html__( 'You do not have permissions to share downloads!', 'paid-membership' );
			}

			if ( ! file_exists( $path ) ) {
				return "<br>$name: File missing: $path";
			}


			// handle one or many collections
			$collection = '';

			if ( is_array( $collections ) ) {
				$collection = sanitize_file_name( current( $collections ) );
			} else {
				$collection = sanitize_file_name( $collections );
			}

			if ( ! $collection ) {
				return '<br>Missing collection!';
			}

			$htmlCode .= 'File import: ';

			// uploads/owner/collection/src/file
			$dir = sanitize_text_field( $options['uploadsPath'] );
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/' . $owner;
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			$dir .= '/' . $collection;
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}

			// $dir .= '/src';
			// if (!file_exists($dir)) wp_mkdir_p($dir);

			if ( ! $ztime = filemtime( $path ) ) {
				$ztime = time();
			}

			$ext     = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			$newFile = md5( uniqid( $owner, true ) ) . '.' . $ext;
			$newPath = $dir . '/' . $newFile;

			// $htmlCode .= "<br>Importing $name as $newFile ... ";

			if ( $options['deleteOnImport'] ) {
				if ( ! self::filesystem_move( $path, $newPath ) ) {
					$htmlCode .= 'Rename failed. Trying copy ...';
					if ( ! copy( $path, $newPath ) ) {
						$htmlCode .= 'Copy also failed. Import failed!';
						return $htmlCode;
					}
					// else $htmlCode .= 'Copy success ...';

					if ( ! self::delete_file( $path ) ) {
						$htmlCode .= 'Removing original file failed!';
					}
				}
			} else {
				// just copy
				if ( ! copy( $path, $newPath ) ) {
					$htmlCode .= 'Copy failed. Import failed!';
					return $htmlCode;
				}
			}

			// $htmlCode .= 'Moved source file ...';

			$timeZone = get_option( 'gmt_offset' ) * 3600;
			$postdate = gmdate( 'Y-m-d H:i:s', $ztime + $timeZone );

			$post = array(
				'post_name'    => $name,
				'post_title'   => $name,
				'post_author'  => $owner,
				'post_type'    => $options['custom_post'],
				'post_status'  => 'publish',
				// 'post_date'   => $postdate,
				'post_content' => str_replace( '[', '&#91;', (string) $description ),
			);

			if ( ! self::hasPriviledge( $options['publishList'] ) ) {
				$post['post_status'] = 'pending';
			}

			$post_id = wp_insert_post( $post );
			if ( $post_id ) {
				update_post_meta( $post_id, 'download-source-file', $newPath );
				add_post_meta( $post_id, '_vwpm_managed_source_file', wp_slash( $newPath ), true );

				wp_set_object_terms( $post_id, $collections, $options['custom_taxonomy'] );

				if ( $tags ) {
					wp_set_object_terms( $post_id, $tags, 'post_tag' );
				}

				if ( $category ) {
					wp_set_post_categories( $post_id, array( $category ) );
				}

				update_post_meta( $post_id, 'download-picture', $picture );

				self::updatePostThumbnail( $post_id, true, false );

				if ( $post['post_status'] == 'pending' ) {
					$htmlCode .= esc_html__( 'Download was submitted and is pending approval.', 'paid-membership' );
				} else {
					$htmlCode .= '<br>' . esc_html__( 'Download was published', 'paid-membership' ) . ': <a href=' . get_post_permalink( $post_id ) . '> #' . $post_id . ' ' . $name . '</a>';
				}
			} else {
				$htmlCode .= '<br>Picture post creation failed!';
			}

			return $htmlCode . ' .';
		}


		static function imagecreatefromfile( $filename ) {
			if ( ! file_exists( $filename ) ) {
				throw new InvalidArgumentException( 'File "' . esc_html( $filename ) . '" not found.' );
			}

			switch ( strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
				case 'jpeg':
				case 'jpg':
					return $img = @imagecreatefromjpeg( $filename );
				break;

				case 'png':
					return $img = @imagecreatefrompng( $filename );
				break;

				case 'gif':
					return $img = @imagecreatefromgif( $filename );
				break;

				default:
					throw new InvalidArgumentException( 'File "' . esc_html( $filename ) . '" is not valid jpg, png or gif image.' );
				break;
			}

			return $img;
		}


		static function generateThumbnail( $src, $dest, $post_id = 0 ) {
			// png with alpha
			if ( ! file_exists( $src ) ) {
				return;
			}

			$options = get_option( 'VWpaidMembershipOptions' );

			// generate thumb
			$thumbWidth  = $options['thumbWidth'];
			$thumbHeight = $options['thumbHeight'];

			$srcImage = self::imagecreatefromfile( $src );
			if ( ! $srcImage ) {
				return;
			}

			list($width, $height) = @getimagesize( $src );
			if ( ! $width ) {
				return;
			}

			$destImage = imagecreatetruecolor( $thumbWidth, $thumbHeight );
			imagealphablending( $destImage, false );
			imagesavealpha( $destImage, true );
			$transparent = imagecolorallocatealpha( $destImage, 255, 255, 255, 127 );
			imagefilledrectangle( $destImage, 0, 0, $thumbWidth, $thumbHeight, $transparent );

			imagecopyresampled( $destImage, $srcImage, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height );
			imagepng( $destImage, $dest );

			if ( $post_id ) {
				update_post_meta( $post_id, 'download-thumbnail', $dest );
				if ( $width ) {
					update_post_meta( $post_id, 'download-width', $width );
				}
				if ( $height ) {
					update_post_meta( $post_id, 'download-height', $height );
				}
			}

			// return source dimensions
			return array( $width, $height );
		}


		static function updatePostThumbnail( $post_id, $overwrite = false, $verbose = false ) {
			$options = self::getOptions();

			// update post image
			$picture = get_post_meta( $post_id, 'download-picture', true );

			if ( $picture ) {
				$imagePath = get_post_meta( intval( $picture ), 'picture-source-file', true );
			} else $imagePath = '';

			if ( ! $imagePath ) {
				$imagePath = plugin_dir_path( __FILE__ ) . 'default_picture.png';
			}

			$thumbPath = get_post_meta( $post_id, 'download-thumbnail', true );

			if ( $verbose ) {
				echo '<br>' . esc_html( "Updating thumbnail ($post_id, $imagePath,  $thumbPath) uploadsPath=" ) . esc_html( $options['uploadsPath'] );
			}

			if ( ! $imagePath ) {
				return;
			}
			if ( ! file_exists( $imagePath ) ) {
				return;
			}
			if ( filesize( $imagePath ) < 5 ) {
				return; // too small
			}

			if ( $overwrite || ! $thumbPath || ! file_exists( $thumbPath ) ) {
				// $path =  dirname($imagePath);
				// $thumbPath =  $path . '/' . $post_id . '_thumbDownload.jpg';
				$thumbPath = sanitize_text_field( $options['uploadsPath'] ) . '/' . $post_id . '_thumbDownload.jpg';

				list($width, $height) = self::generateThumbnail( $imagePath, $thumbPath, $post_id );
				if ( ! $width ) {
					return;
				}

				$thumbPath = get_post_meta( $post_id, 'picture-thumbnail', true );
			}

			if ( ! get_the_post_thumbnail( $post_id ) ) { // insert if missing
				$wp_filetype = wp_check_filetype( basename( $thumbPath ), null );

				$attachment = array(
					'guid'           => $thumbPath,
					'post_mime_type' => $wp_filetype['type'],
					'post_title'     => preg_replace( '/\.[^.]+$/', '', basename( $thumbPath, '.jpg' ) ),
					'post_content'   => '',
					'post_status'    => 'inherit',
				);

				// Insert the attachment.
				$attach_id = wp_insert_attachment( $attachment, $thumbPath, $post_id );
				set_post_thumbnail( $post_id, $attach_id );
			} else // just update
				{
				$attach_id = get_post_thumbnail_id( $post_id );
				// $thumbPath = get_attached_file($attach_id);
			}

			// Make sure that this file is included, as wp_generate_attachment_metadata() depends on it.
			include_once ABSPATH . 'wp-admin/includes/image.php';

			if ( file_exists( $thumbPath ) ) {
				if ( filesize( $thumbPath ) > 5 ) {
					// Generate the metadata for the attachment, and update the database record.
					$attach_data = wp_generate_attachment_metadata( $attach_id, $thumbPath );
					wp_update_attachment_metadata( $attach_id, $attach_data );

					if ( $verbose ?? false ) {
						// Attachment metadata is intentionally not rendered or logged in production.
					}

					if ( $width ?? false ) {
						update_post_meta( $post_id, 'picture-width', $width );
					}
					if ( $height ?? false ) {
						update_post_meta( $post_id, 'picture-height', $height );
					}
				}
			}
		}

		// !permission functions

		// if any key matches any listing
		static function inList( $keys, $data ) {
			if ( ! $keys ) {
				return 0;
			}

			$list = explode( ',', strtolower( trim( $data ) ) );

			foreach ( $keys as $key ) {
				foreach ( $list as $listing ) {
					if ( strtolower( trim( $key ) ) == trim( $listing ) ) {
						return 1;
					}
				}
			}

					return 0;
		}

		static function hasPriviledge( $csv ) {
			// determines if user is in csv list (role, id, email)

			if ( strpos( $csv, 'Guest' ) !== false ) {
				return 1;
			}

			if ( is_user_logged_in() ) {
				$current_user = wp_get_current_user();

				// access keys : roles, #id, email
				if ( $current_user ) {
					$userkeys   = $current_user->roles;
					$userkeys[] = $current_user->ID;
					$userkeys[] = $current_user->user_email;
				}

				if ( self::inList( $userkeys, $csv ) ) {
					return 1;
				}
			}

			return 0;
		}

		static function hasRole( $role ) {

			if ( ! is_user_logged_in() ) {
				return false;
			}

			$current_user = wp_get_current_user();

			$role = strtolower( $role );

			if ( in_array( $role, $current_user->roles ) ) {
				return true;
			} else {
				return false;
			}
		}


		static function getRoles() {
			if ( ! is_user_logged_in() ) {
				return 'None';
			}

			$current_user = wp_get_current_user();

			return implode( ', ', $current_user->roles );
		}

		static function poweredBy() {
			// Use static variable to track if it's been called already
			static $already_included = false;
			
			if ($already_included) {
				return '<!--poweredBy-already-included-->';
			}
			
			$already_included = true;
			$options = self::getOptions();
			
			$htmlCode = '';
			$state = 'block';
			if (!$options['videowhisper']) {
				$state = 'none';
			}
			
			$htmlCode .= '<div id="VideoWhisper" style="display: ' . esc_attr($state) . ';"><div class="ui ' . esc_attr($options['interfaceClass']) . ' message tiny"><i class="question icon"></i>This featured is powered by the free <a href="https://wordpress.org/plugins/paid-membership/">MicroPayments/FansPaysite: Wallet, Creator Subscriptions, Digital Assets, Membership</a> .</div></div>';
			
			$htmlCode .= self::scriptThemeMode($options);
			
			return $htmlCode;
		}


		// ! Custom Post Page

		static function single_template( $single_template ) {

			if ( ! is_single() ) {
				return $single_template;
			}

			$options = get_option( 'VWpaidMembershipOptions' );

			$postID = get_the_ID();
			if ( get_post_type( $postID ) != $options['custom_post'] ) {
				return $single_template;
			}

			if ( $options['postTemplate'] == '+plugin' ) {
				$single_template_new = dirname( __FILE__ ) . '/template-picture.php';
				if ( file_exists( $single_template_new ) ) {
					return $single_template_new;
				}
			}

			$single_template_new = get_template_directory() . '/' . sanitize_text_field( $options['postTemplate'] );

			if ( file_exists( $single_template_new ) ) {
				return $single_template_new;
			} else {
				return $single_template;
			}
		}



		static function download_page( $content ) {
			if ( ! is_single() ) {
				return $content;
			}
			$postID = get_the_ID();

			$options = self::getOptions();
			$addCode   = '';
			$current_user = wp_get_current_user();

			if ( get_post_type( $postID ) != $options['custom_post'] ) {
				return $content;
			}

			if ( $options['pictureWidth'] ) {
				$wCode = ' width="' . esc_attr( trim( $options['pictureWidth'] ) ) . '"';
			} else {
				$wCode = '';
			}

			$addCode .= '' . '[videowhisper_download download="' . intval( $postID ) . '" embed="1"' . $wCode . ']';

				// collection
				$terms = get_the_terms( $postID, $options['custom_taxonomy'] );

			if ( $terms && ! is_wp_error( $terms ) ) {
					$addCode .= '<div class="w-actionbox">';
					foreach ( $terms as $term ) {
						$channel_id = 0;
						if ( class_exists( 'VWliveStreaming' ) && ! empty( $options['vwls_channel'] ) ) {
							$channel = get_page_by_path( $term->slug, OBJECT, 'channel' );
							$channel_id = $channel ? $channel->ID : 0;
						}

						if ( $channel_id ) {
							$channel_url = get_permalink( $channel_id );
							$addCode .= ' <a title="' . esc_attr( esc_html__( 'Channel', 'paid-membership' ) ) . ': ' . esc_attr( $term->name ) . '" class="ui button" href="' . esc_url( $channel_url ) . '">' . esc_html( sanitize_text_field( $term->name ) ) . ' ' . esc_html__( 'Channel', 'paid-membership' ) . '</a> ';
							$addCode .= ' <a title="' . esc_attr( esc_html__( 'Channel', 'paid-membership' ) ) . ': ' . esc_attr( $term->name ) . '" class="ui videowhisper_playlist_channel button g-btn type_red size_small mk-button dark-color mk-shortcode two-dimension small" href="' . esc_url( $channel_url ) . '">' . esc_html( $term->name ) . ' ' . esc_html__( 'Channel', 'paid-membership' ) . '</a> ';

							if ( ! VWliveStreaming::userPaidAccess( $current_user->ID, $channel_id ) ) {
								return '<h4>' . esc_html__( 'Paid Channel Item', 'paid-membership' ) . '</h4><p>' . esc_html__( 'This video is only accessible after paying for channel', 'paid-membership' ) . ': <a class="button" href="' . esc_url( $channel_url ) . '">' . esc_html( sanitize_text_field( $term->slug ) ) . '</a></p>';
							}
						}

					$addCode .= ' <a title="' . esc_attr( esc_html__( 'Collection', 'paid-membership' ) ) . ': ' . esc_attr( $term->name ) . '" class="ui button" href="' . esc_url( get_term_link( $term->slug, $options['custom_taxonomy'] ) ) . '">' . esc_html( sanitize_text_field( $term->name ) ) . '</a> ';
				}
				$addCode .= '</div>';
			}

			$views = get_post_meta( $postID, 'download-views', true );
			if ( ! $views ) {
				$views = 0;
			}

			$addCode .= '<div class="videowhisper_views">' . esc_html__( 'Download Views', 'paid-membership' ) . ': ' . esc_html( $views ) . '</div>';

			// ! show reviews
			if ( $options['rateStarReview'] ) {
				// tab : reviews
				if ( shortcode_exists( 'videowhisper_review' ) ) {
					$addCode .= '<h3>' . esc_html__( 'My Review', 'paid-membership' ) . '</h3>' . do_shortcode( '[videowhisper_review content_type="picture" post_id="' . intval( $postID ) . '" content_id="' . intval( $postID ) . '"]' );
				} else {
					$addCode .= esc_html__( 'Warning: shortcodes missing. Plugin', 'paid-membership' ) . ' <a target="_plugin" href="https://wordpress.org/plugins/rate-star-review/">' . esc_html__( 'Rate Star Review', 'paid-membership' ) . '</a> ' . esc_html__( 'should be installed and enabled or feature disabled.', 'paid-membership' );
				}

				if ( shortcode_exists( 'videowhisper_reviews' ) ) {
					$addCode .= '<h3>' . esc_html__( 'Reviews', 'paid-membership' ) . '</h3>' . do_shortcode( '[videowhisper_reviews post_id="' . intval( $postID ) . '"]' );
				}
			}

			return $addCode . $content;
		}


		// end: download page

		// Register Custom Post Type
		static function download_post() {

			$options = get_option( 'VWpaidMembershipOptions' );

			// only if missing
			if ( post_type_exists( $options['custom_post'] ?? 'download' ) ) {
				return;
			}

			if ( $options['downloads'] ?? false ) {
				if ( ! post_type_exists( $options['custom_post'] ) ) {
					$labels = array(
						'name'                     => _x( 'Downloads', 'Post Type General Name', 'paid-membership' ),
						'singular_name'            => _x( 'Download', 'Post Type Singular Name', 'paid-membership' ),
						'menu_name'                => esc_html__( 'Downloads', 'paid-membership' ),
						'parent_item_colon'        => esc_html__( 'Parent Download:', 'paid-membership' ),
						'all_items'                => esc_html__( 'All Downloads', 'paid-membership' ),
						'view_item'                => esc_html__( 'View Download', 'paid-membership' ),
						'add_new_item'             => esc_html__( 'Add New Download', 'paid-membership' ),
						'add_new'                  => esc_html__( 'New Download', 'paid-membership' ),
						'edit_item'                => esc_html__( 'Edit Download', 'paid-membership' ),
						'update_item'              => esc_html__( 'Update Download', 'paid-membership' ),
						'search_items'             => esc_html__( 'Search Downloads', 'paid-membership' ),
						'not_found'                => esc_html__( 'No Downloads found', 'paid-membership' ),
						'not_found_in_trash'       => esc_html__( 'No Downloads found in Trash', 'paid-membership' ),

						// BuddyPress Activity
						'bp_activity_admin_filter' => esc_html__( 'New download published', 'paid-membership' ),
						'bp_activity_front_filter' => esc_html__( 'Downloads', 'paid-membership' ),
							/* translators: 1: Author name, 2: Download URL. */
							'bp_activity_new_post'     => __( '%1$s posted a new <a href="%2$s">download</a>', 'paid-membership' ),
							/* translators: 1: Author name, 2: Download URL, 3: Site name. */
							'bp_activity_new_post_ms'  => __( '%1$s posted a new <a href="%2$s">download</a>, on the site %3$s', 'paid-membership' ),

					);

					$args = array(
						'label'               => esc_html__( 'download', 'paid-membership' ),
						'description'         => esc_html__( 'Downloads', 'paid-membership' ),
						'labels'              => $labels,
						'supports'            => array( 'title', 'editor', 'author', 'thumbnail', 'comments', 'custom-fields', 'page-attributes', 'buddypress-activity' ),
						'taxonomies'          => array( 'category', 'post_tag' ),
						'hierarchical'        => false,
						'public'              => true,
						'show_ui'             => true,
						'show_in_menu'        => true,
						'show_in_nav_menus'   => true,
						'show_in_admin_bar'   => true,
						'menu_position'       => 6,
						'can_export'          => true,
						'has_archive'         => true,
						'exclude_from_search' => false,
						'publicly_queryable'  => true,
						'menu_icon'           => 'dashicons-paperclip',
						'capability_type'     => 'post',
					);

					// BuddyPress Activity
					if ( function_exists( 'bp_is_active' ) ) {
						if ( bp_is_active( 'activity' ) ) {
											$args['bp_activity'] = array(
												'component_id' => buddypress()->activity->id,
												'action_id' => 'new_download',
												'contexts' => array( 'activity', 'member' ),
												'position' => 41,
											);
						}
					}

					register_post_type( $options['custom_post'], $args );

					// Add new taxonomy, make it hierarchical (like categories)
					$labels = array(
						'name'              => _x( 'Collections', 'taxonomy general name', 'paid-membership' ),
						'singular_name'     => _x( 'Collection', 'taxonomy singular name', 'paid-membership' ),
						'search_items'      => esc_html__( 'Search Collections', 'paid-membership' ),
						'all_items'         => esc_html__( 'All Collections', 'paid-membership' ),
						'parent_item'       => esc_html__( 'Parent Collection', 'paid-membership' ),
						'parent_item_colon' => esc_html__( 'Parent Collection:', 'paid-membership' ),
						'edit_item'         => esc_html__( 'Edit Collection', 'paid-membership' ),
						'update_item'       => esc_html__( 'Update Collection', 'paid-membership' ),
						'add_new_item'      => esc_html__( 'Add New Collection', 'paid-membership' ),
						'new_item_name'     => esc_html__( 'New Collection Name', 'paid-membership' ),
						'menu_name'         => esc_html__( 'Collections', 'paid-membership' ),
					);

					$args = array(
						'hierarchical'          => true,
						'labels'                => $labels,
						'show_ui'               => true,
						'show_admin_column'     => true,
						'update_count_callback' => '_update_post_term_count',
						'query_var'             => true,
						'rewrite'               => array( 'slug' => $options['custom_taxonomy'] ),
					);
					register_taxonomy( $options['custom_taxonomy'], array( $options['custom_post'] ), $args );
				}
			}
		}


		// ! Content Access by Membership
		static function add_meta_boxes() {

			$options = get_option( 'VWpaidMembershipOptions' );

			$postTypes = explode( ',', $options['postTypesRoles'] );

			foreach ( $postTypes as $postType ) {
				if ( post_type_exists( trim( $postType ) ) ) {
					add_meta_box(
						'videowhisper_paid_membership',           // Unique ID
						'Requires Membership / Role by MicroPayments plugin',  // Box title
						array( 'VWpaidMembership', 'meta_box_html' ),  // Content callback, must be of type callable
						trim( $postType )                   // Post type
					);
				}
			}
		}


		static function meta_box_html( $post ) {

			$postRoles = get_post_meta( $post->ID, 'vwpm_roles', true );

			// var_dump($postRoles);

			if ( ! $postRoles ) {
				$postRoles = array();
			}

			$checkedCode0 = '';
			if ( empty( $postRoles ) ) {
				$checkedCode0 = 'checked';
			}

			$checkedCode1 = '';
			if ( in_array( 'any-member', $postRoles ) ) {
				$checkedCode1 = 'checked';
			}

			wp_nonce_field( 'vwpm_save_roles', 'vwpm_roles_nonce' );
			?>
	<div>
	<input type="checkbox" id="vwpmRoles0" name="vwpmRoles[]" value="" class="postbox" <?php echo esc_attr( $checkedCode0 ); ?>>
	<label for="vwpmRoles0">No (Visitor) - Leave other boxes unchecked to activate this.</label>
	</div>
	<div>
	<input type="checkbox" id="vwpmRoles1" name="vwpmRoles[]" value="any-member" class="postbox" <?php echo esc_attr( $checkedCode1 ); ?>>
	<label for="vwpmRoles1">Any (Member) - Any registered member, indifferent of role.</label>
	</div>
			<?php

			global $wp_roles;
			$all_roles = $wp_roles->roles;

			foreach ( $all_roles as $roleName => $role ) {
				$roleLabel = sanitize_text_field( $role['name'] );

				$checkedCode = '';
				if ( in_array( $roleName, $postRoles ) ) {
					$checkedCode = 'checked';
				}
				?>
<div>
<input type="checkbox" id="vwpmRoles<?php echo esc_attr( $roleName ); ?>" name="vwpmRoles[]" value="<?php echo esc_attr( $roleName ); ?>" class="postbox" <?php echo esc_attr( $checkedCode ); ?>>
<label for="vwpmRoles<?php echo esc_html( $roleName ); ?>"><?php echo esc_html( $roleName ); ?> (<?php echo esc_html( $roleLabel ); ?>) </label>
</div>
				<?php
			}

			?>
	Use content Update button to save changes. Create new roles from <A href="admin.php?page=paid-membership&tab=membership">MicroPayments - Membership & Content : Site Membership Levels</a>.
			<?php
		}


		static function save_post( $post_id ) {
			if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}

			$posted_roles = wp_unslash( $_POST );
			$nonce = isset( $posted_roles['vwpm_roles_nonce'] ) ? sanitize_text_field( $posted_roles['vwpm_roles_nonce'] ) : '';
			if ( ! $nonce || ! wp_verify_nonce( $nonce, 'vwpm_save_roles' ) ) {
				return;
			}

			if ( array_key_exists( 'vwpmRoles', $posted_roles ) ) {
				$vwpmRoles = (array) $posted_roles['vwpmRoles'];

				if ( ! is_array( $vwpmRoles ) ) {
					$vwpmRoles = array();
				}

				foreach ( $vwpmRoles as $key => $value ) {
					$vwpmRoles[ sanitize_text_field( $key ) ] = sanitize_file_name( $value );
					if ( ! $vwpmRoles[ sanitize_text_field( $key ) ] ) {
						unset( $vwpmRoles[ sanitize_text_field( $key ) ] );
					}
				}

				update_post_meta( $post_id, 'vwpm_roles', $vwpmRoles );
			}
		}


		static function durationLabel( $days, $recurring = 1 ) {
			
			switch ( $recurring )
			{
				case 1:
			
			switch ( $days ) {
				case 0:
					return esc_html__( 'One time', 'paid-membership' );

				case 7:
					return esc_html__( 'Weekly', 'paid-membership' );

				case 14:
					return esc_html__( 'Biweekly', 'paid-membership' );

				case 30:
					return esc_html__( 'Monthly', 'paid-membership' );

				case 365:
					return esc_html__( 'Yearly', 'paid-membership' );

				default:
					return sprintf( ___( 'Each %s Days', 'paid-membership' ), $days );
			}
				case 0:
					switch ( $days ) {
				case 0:
					return esc_html__( 'Lifetime', 'paid-membership' );

				case 7:
					return esc_html__( '1 Week', 'paid-membership' );

				case 14:
					return esc_html__( '2 Weeks', 'paid-membership' );

				case 30:
					return esc_html__( '1 Month', 'paid-membership' );

				case 365:
					return esc_html__( '1 Year', 'paid-membership' );

				default:
					return sprintf( ___( '%s Days', 'paid-membership' ), $days );
			}
				}
		}

		/** Show only recorded payment data. The active offer can change after checkout. */
		private static function item_receipt_details( $buyer, $post_id, $until ) {
			$receipt = get_user_meta( $buyer, 'vwpm_purchase_payment_' . $post_id, true );
			$details = array();
			if ( is_array( $receipt ) && 'complete' === ( $receipt['status'] ?? '' )
				&& is_numeric( $receipt['amount'] ?? null ) && is_finite( (float) $receipt['amount'] ) && $receipt['amount'] > 0 ) {
				/* translators: %s: original amount paid from the buyer's wallet, formatted for this locale. */
				$details[] = sprintf( __( 'Wallet payment of %s', 'paid-membership' ), number_format_i18n( (float) $receipt['amount'], 2 ) );
			}
			if ( $until > 0 ) {
				/* translators: %s: local access expiration date, time and time zone. */
				$details[] = sprintf( __( 'Access until %s', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) . ' T', $until ) );
			} elseif ( -1 === $until ) {
				$details[] = __( 'Access has no expiry date.', 'paid-membership' );
			}
			return $details ? '<div class="vwpm-item-receipt">' . esc_html( implode( ' · ', $details ) ) . '</div>' : '';
		}

		static function humanHours( $hours ) {
			if ( ! $hours ) {
				return esc_html__( 'lifetime', 'paid-membership' );
			}
			return $hours . ' ' . esc_html__( 'hours', 'paid-membership' );
		}

		static function the_comments_hide($comments)
		{
			return [];
		}

		static function limitComments($postID, $options = null)
		{
			if ( ! $options ) {
				$options = self::getOptions();
			}

			if ($options['commentsLimit'] ?? false) 
			{

			//get post owner id : author can add unlimited comments
			$post = get_post($postID);
			if (get_current_user_id() == $post->post_author ) return '<div class="ui message">' . esc_html__( 'As content owner, you can add unlimited comments.', 'paid-membership' ) . '</div>';  //author can post unlimited comments

			//comments limit
			$commentsLimit = intval($options['commentsLimit']);

			//count user comments
			$args = array(
				'user_id' => get_current_user_id(),
				'post_id' => $postID,
			);

			//get number of comments for $args 
			$comments = get_comments($args);
			$commentsCount = count($comments);

			if ($commentsCount >= $commentsLimit) {
				add_filter( 'comments_open', '__return_false' );
				return '<div class="ui warning message" ><i class="comments icon"></i>' . esc_html__( 'You can not add more comments. Comments limit:', 'paid-membership' ) . ' ' . $commentsLimit . '</div>';
			}

			}

			return; //no limit 
		}

		static function hideComments($postID, $options = null)
		{
			if ( ! $options ) {
				$options = self::getOptions();
			}

			if ($options['commentsAccess'] ?? false) return '<div class="ui message"><i class="comments icon"></i>' . esc_html__( 'Comments are shown.', 'paid-membership' ) . '</div>';

			add_filter( 'the_comments', array( 'VWpaidMembership', 'the_comments_hide') );
			add_filter( 'comments_open', '__return_false' );

			return '<div class="ui message"><i class="comments icon"></i>' . esc_html__( 'Comments are also hidden, with content.', 'paid-membership' ) . '</div>';
		}

		/** Whether a post carries a local access restriction. */
		static function post_is_restricted( $post_id ) {
			$roles = get_post_meta( $post_id, 'vwpm_roles', true );
			return (bool) \VideoWhisper\PaidContent\Site_Memberships::rule( $post_id )
				|| (bool) get_post_meta( $post_id, 'micropayments_price', true )
				|| (bool) get_post_meta( $post_id, 'vw_subscription_tier', true )
				|| ( get_post_meta( $post_id, 'vw_micropay_productid', true ) && get_post_meta( $post_id, 'vw_micropay_price', true ) )
				|| ( is_array( $roles ) && ! empty( $roles ) );
		}

		/** Check access without rendering content or performing a purchase. */
		static function can_read_protected_post( $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post ) return true;
			// Products created by this plugin may contain a copy of the protected post.
			$linked = 'product' === $post->post_type ? (int) get_post_meta( $post_id, 'videowhisper_content', true ) : 0;
			if ( $linked && $linked !== (int) $post_id && 'product' !== get_post_type( $linked ) && self::post_is_restricted( $linked ) ) return self::can_read_protected_post( $linked );
			$price = get_post_meta( $post_id, 'micropayments_price', true );
			$tier = get_post_meta( $post_id, 'vw_subscription_tier', true );
			$product = get_post_meta( $post_id, 'vw_micropay_productid', true );
			$wc_price = get_post_meta( $post_id, 'vw_micropay_price', true );
			$roles = get_post_meta( $post_id, 'vwpm_roles', true );
			$paid = (bool) $price;
			$woo = $product && $wc_price;
			$restricted_roles = is_array( $roles ) && ! empty( $roles );
			$site_decision = \VideoWhisper\PaidContent\Site_Memberships::decision( $post_id, $paid || $tier || $woo || $restricted_roles );
			if ( null !== $site_decision ) return $site_decision;
			if ( ! $paid && ! $tier && ! $woo && ! $restricted_roles ) return true;

			$user = wp_get_current_user();
			if ( ! $user->ID ) return false;
			$options = self::getOptions();
			if ( (int) $post->post_author === (int) $user->ID || self::isModerator( $user->ID, $options, $user ) || self::isCoauthor( $user->ID, $post_id ) ) return true;
				if ( $tier && self::subscription_allows( $user->ID, (int) $post->post_author, $tier ) ) return true;
			if ( $paid ) {
				$purchase = (int) get_user_meta( $user->ID, 'vw_client_purchase_' . $post_id, true );
				return -1 === $purchase || $purchase >= time() || \VideoWhisper\PaidContent\Bundle_Offers_V1::allows( $post_id );
			}
			if ( $woo ) {
				if ( ! function_exists( 'wc_get_orders' ) ) return false;
				$orders = wc_get_orders( array( 'limit' => -1, 'customer_id' => $user->ID, 'status' => 'completed' ) );
				foreach ( $orders as $order ) {
						if ( ! $order instanceof WC_Order || (int) $order->get_customer_id() !== (int) $user->ID || 'completed' !== $order->get_status() ) continue;
					foreach ( $order->get_items() as $item ) {
						if ( (int) $product === (int) $item->get_product_id() ) return true;
					}
				}
				return false;
			}
			if ( $tier ) return false;
			return in_array( 'any-member', $roles, true ) || (bool) array_intersect( $roles, $user->roles );
		}

		/** Hide content before blocks and shortcodes run outside the purchase page. */
		static function protect_content_early( $content ) {
			if ( ( ! is_singular() || is_feed() || get_queried_object_id() !== get_the_ID() || 'product' === get_post_type( get_the_ID() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) && ! self::can_read_protected_post( get_the_ID() ) ) return '';
			if ( str_contains( $content, '[' ) ) {
				$post = get_post();
				if ( $post && $post->post_type === ( self::getOptions()['custom_post'] ?? 'download' ) &&
					! user_can( (int) $post->post_author, 'unfiltered_html' ) ) {
					// Preserve block metadata. Only the rendered fragments can supply a shortcode.
					$fragments = wp_html_split( $content );
					foreach ( $fragments as &$fragment ) {
						if ( ! str_starts_with( $fragment, '<!--' ) ) {
							$fragment = str_replace( '[', '&#91;', $fragment );
						}
					}
					return implode( '', $fragments );
				}
			}
			return $content;
		}

		static function protect_excerpt( $excerpt, $post = null ) {
			$post = get_post( $post );
			return $post && ! self::can_read_protected_post( $post->ID ) ? '' : $excerpt;
		}

		static function protect_short_description( $description ) {
			return self::can_read_protected_post( get_the_ID() ) ? $description : '';
		}

		static function protect_product_description( $description, $product ) {
			return self::can_read_protected_post( $product->get_id() ) ? $description : '';
		}

		static function protect_rest_types() {
			foreach ( get_post_types( array( 'show_in_rest' => true ), 'names' ) as $post_type ) {
				add_filter( 'rest_prepare_' . $post_type, array( 'VWpaidMembership', 'protect_rest_response' ), 1000, 3 );
			}
		}

		static function protect_rest_response( $response, $post, $request ) {
			if ( ! $post || self::can_read_protected_post( $post->ID ) ) return $response;
			// Core already authorizes edit context; retain editing for users allowed to edit this post.
			if ( 'edit' === $request->get_param( 'context' ) && current_user_can( 'edit_post', $post->ID ) ) return $response;
			$data = $response->get_data();
			foreach ( array( 'content', 'excerpt' ) as $field ) {
				if ( isset( $data[ $field ] ) && is_array( $data[ $field ] ) ) {
					if ( array_key_exists( 'rendered', $data[ $field ] ) ) $data[ $field ]['rendered'] = '';
					if ( array_key_exists( 'raw', $data[ $field ] ) ) $data[ $field ]['raw'] = '';
					if ( array_key_exists( 'protected', $data[ $field ] ) ) $data[ $field ]['protected'] = true;
				}
			}
			$response->set_data( $data );
			return $response;
		}

		/** Presentation only: native content and purchase decisions remain in the caller. */
		private static function regular_access_notice( $post_id, $options, $coauthor = false ) {
			if ( function_exists( 'wc_get_product' ) ) {
				$commerce_page = (int) $post_id === (int) get_queried_object_id() && (
					( function_exists( 'is_cart' ) && is_cart() ) ||
					( function_exists( 'is_checkout' ) && is_checkout() ) ||
					( function_exists( 'is_account_page' ) && is_account_page() ) ||
					has_block( 'woocommerce/cart', $post_id ) || has_block( 'woocommerce/checkout', $post_id )
				);
				if ( 'product' === get_post_type( $post_id ) || $commerce_page ) { return ''; }
			}
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small segment"> <i class="unlock icon"></i>' . ( $coauthor ? esc_html__( 'Accessing as coauthor.', 'paid-membership' ) : esc_html__( 'Accessing as moderator.', 'paid-membership' ) ) . ' ' . esc_html__( 'This content is free.', 'paid-membership' ) . '</div>';
		}

		static function the_content( $content ) {
			$bundle_id = get_the_ID();
			$bundle_guard = \VideoWhisper\PaidContent\Bundle_Offers_V1::guard( $bundle_id );
			if ( $bundle_guard ) { return '<p>' . esc_html( $bundle_guard ) . '</p>'; }
			$site_offers = '';
			if ( \VideoWhisper\PaidContent\Site_Memberships::rule( get_the_ID() ) ) {
				if ( self::can_read_protected_post( get_the_ID() ) ) { return $content; }
				$site_offers = \VideoWhisper\PaidContent\Site_Memberships::restricted_content( get_the_ID() );
				if ( ! \VideoWhisper\PaidContent\Site_Memberships::has_native_restriction( get_the_ID() ) ) { return $site_offers; }
			}

			// ! content page

			if ( ! is_single() && ! is_page() ) {
				return $content; // listings
			}

			$postID = get_the_ID();
			$type = get_post_type( $postID );

			$options = self::getOptions();

			$preContent  = $site_offers . \VideoWhisper\PaidContent\Bundle_Offers_V1::introduction( $postID ) . \VideoWhisper\PaidContent\Bundle_Offers_V1::listing( array( 'item' => $postID ) );
			$preContent2 = '';
			$afterContent = '';

			$current_user = wp_get_current_user();


			//if paid content type, check if premium
			$postTypes = explode( ',', $options['postTypesPaid'] );
			foreach ( $postTypes as $postType ) if ( $type == trim( $postType ) ) self::isPremium($postID);

			//donations
			$vw_donations = get_post_meta( $postID, 'vw_donations', true );

			// donate for content
			if ( $options['postTypesDonate'] ) {
				if ( $vw_donations != 'disabled' ) {
					$author = get_post_field( 'post_author', $postID );

					$postTypes = explode( ',', $options['postTypesDonate'] );
					foreach ( $postTypes as $postType ) {
						if ( $type == trim( $postType ) ) {
							self::enqueueUI();
							$preContent .= do_shortcode( '[videowhisper_donate userid="' . $author . '"]' );

							if ( $vw_donations == 'goal' || $vw_donations == 'crowdfunding' ) {
								$preContent2 .= do_shortcode( '[videowhisper_donate_progress postid="' . $postID . '"]' );
							}
							break;
						}
					}
				}
			}

					//subscribe to content
		if ( $options['postTypesSubscribe'] ?? false ) {
			$author = get_post_field( 'post_author', $postID );
			//get author login
			$creator = get_the_author_meta( 'user_login', $author );

			//check if author has subscriptions defined
			$subscriptions = get_user_meta( $author, 'vw_provider_subscriptions', true );

			if ($subscriptions)
			{
			$postTypes = explode( ',', $options['postTypesDonate'] );
			foreach ( $postTypes as $postType ) 
				if ( $type == trim( $postType ) )
				{
			$preContent .= '<a class="ui ' . esc_attr($options['interfaceClass']) . ' button tiny compact pink" href="' . esc_url(add_query_arg( 'creator', urlencode($creator) , get_permalink( $options['p_videowhisper_client_subscribe'] ) )) . '"><i class="unlock icon"></i>' . esc_html__( 'Subscribe', 'paid-membership' ) .  '</a>';
				break;
				}
			}
		}
				//authors box
				if ( $options['postTypesAuthors'] ) {	
	
					$postTypes = explode( ',', $options['postTypesAuthors'] );
					foreach ( $postTypes as $postType ) {
						if ( $type == trim( $postType ) ) {

							$afterContent .= '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small segment">' . esc_html__( 'Author', 'paid-membership' ) . ': <i class="user md icon"></i>';

							$authorID = get_post_field( 'post_author', $postID );
							if (function_exists('bp_core_get_userlink')) $afterContent .= bp_core_get_userlink( $authorID );
							else $afterContent.= '<a href="' . get_author_posts_url( $authorID ) . '">' . get_the_author_meta( 'display_name', $authorID ) . '</a>';

							//remove this user as coauthor, also checking wp nonce
							if ( isset( $_GET['removeCoauthor'], $_GET['nonce'] ) && absint( wp_unslash( $_GET['removeCoauthor'] ) ) === (int) $postID ) {
								$remove_coauthor_nonce = sanitize_text_field( wp_unslash( $_GET['nonce'] ) );
								if ( wp_verify_nonce( $remove_coauthor_nonce, 'removeCoauthor' ) ) {
									$coauthors = get_post_meta( $postID, 'vw_coauthors', true );
									if (!is_array($coauthors)) $coauthors = array();
									if (isset($coauthors[$current_user->ID])) unset($coauthors[$current_user->ID]);
									update_post_meta( $postID, 'vw_coauthors', $coauthors );
									$afterContent .= '<br>' . esc_html__( 'You removed yourself from coauthors.', 'paid-membership' );
								}
							}

							$coauthors = get_post_meta( $postID, 'vw_coauthors', true );
							if (!is_array($coauthors)) $coauthors = array();

							if (count($coauthors))
							{
								$afterContent .= '<br>' . esc_html__( 'Coauthors', 'paid-membership' ) . ': ';
								foreach ($coauthors as $coauthorID => $coauthorPercent)
								{
									$afterContent .= '<i class="user md icon"></i>';
									if (function_exists('bp_core_get_userlink')) $afterContent .= bp_core_get_userlink( $coauthorID );
									else $afterContent.= '<a href="' . get_author_posts_url( $coauthorID ) . '">' . get_the_author_meta( 'display_name', $coauthorID ) . '</a>';
									$afterContent .= ' '. esc_html($coauthorPercent) . '%, ';
								}
								$afterContent = substr($afterContent, 0, -2);

								//if current user is coauthor add a link to remove himself, from this page, also using wp nonce
								//if (in_array($current_user->ID, array_keys($coauthors)))
								if (self::isCoauthor($current_user->ID , $postID))
								{
									$nonce = wp_create_nonce('removeCoauthor');
									$removeUrl = esc_url(add_query_arg( 
										array( 
											'removeCoauthor' => $postID, 
											'coauthorID' => $current_user->ID, 
											'nonce' => $nonce 
										), 
										get_permalink( $postID ) 
									));
									$afterContent .= '<br><a href="' . $removeUrl . '"><i class="delete icon"></i>' . esc_html__( 'Remove me as coauthor', 'paid-membership' ) . '</a>';
								}
							}

						

							$afterContent .= '</div>';
						} 
					}
				}
	


			// edit content
			if ( $current_user->ID && $options['postTypesEdit'] && ( $options['p_videowhisper_content_edit'] ?? false )) {
				$author = get_post_field( 'post_author', $postID );

				if ( $author == $current_user->ID ) {

					$postTypes = explode( ',', $options['postTypesEdit'] );
					foreach ( $postTypes as $postType ) {
						if ( $type == trim( $postType ) ) {
							self::enqueueUI();
							$preContent .= '<a class="ui ' . esc_attr($options['interfaceClass']) . ' button tiny compact" href="' . esc_url(add_query_arg( 'editID', $postID, get_permalink( $options['p_videowhisper_content_edit'] ) )) . '"><i class="edit icon"></i> ' . esc_html__( 'Edit', 'paid-membership' ) . ' ' . esc_html(ucwords( $type )) . ' </a>';

							if ( $options['p_videowhisper_content_seller'] ) {
								$preContent .= ' <a class="ui ' . esc_attr($options['interfaceClass']) . ' button tiny compact" href="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"><i class="boxes icon"></i>' . esc_html__( 'My Assets', 'paid-membership' ) . '</a> ';
							}

							// owner gets content
							if ( ! strstr( $content, $preContent ) ) {
								return $preContent . $preContent2 . $content . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small message"><i class="user md icon"></i>' . esc_html__( 'You are the owner of this content.', 'paid-membership' ). '</div>' . $afterContent . self::poweredBy();
							} else {
								return '<!-- VideoWhisper.com MicroPayments : Duplicate Filter Detected -->' . $content;
							}
						}
					}
				}
			}

			//external manage: display content and buying options as restrictions are externally managed
			$externalManage  = 0 ;
			$postTypes = explode( ',', $options['postTypesExternal'] );
			foreach ( $postTypes as $postType ) if ( $type == trim( $postType ) ) $externalManage = 1;


			// subscription to author required 
			$content_tier = get_post_meta( $postID, 'vw_subscription_tier', true );
			if ( $content_tier ) {
				$authorID = get_post_field( 'post_author', $postID );

				if ( $current_user ) {
					$client_tier = get_user_meta( $current_user->ID, 'vw_client_subscription_' . $authorID, true );
				} else {
					$client_tier = 0;
				}

					if ( self::subscription_allows( $current_user->ID, (int) $authorID, $content_tier ) ) { // Higher tiers include lower content while the grant remains valid.
					$afterContent .= self::limitComments($postID, $options); //also limit comments
					$afterContent = '<div class="ui ' . esc_attr($options['interfaceClass']) . ' message"><i class="unlock icon"></i>' . esc_html__( 'You have access to this content, by subscription.', 'paid-membership' ). '</div>' . $afterContent;
					return $preContent . $preContent2 . $content . $afterContent . self::poweredBy();
				}

				// else show subscription info
				$subscriptions = get_user_meta( $authorID, 'vw_provider_subscriptions', true );

				self::enqueueUI();

				$author   = get_userdata( $authorID );
				$userCode = $author->display_name ? $author->display_name : $author->user_login;
				if ( function_exists( 'bp_members_get_user_url' ) ) {
					$userCode = '<a href="' . bp_members_get_user_url( $author->ID ) . '"  title="' . bp_core_get_user_displayname( $author->ID ) . '"> ' . bp_core_fetch_avatar(
						array(
							'item_id' => $author->ID,
							'type'    => 'full',
							'class'   => 'ui middle aligned tiny rounded image',
						)
					) . ' ' . $author->display_name . ' </a>';
				}

				$preContent3 = '<div class="ui ' . esc_attr($options['interfaceClass']) . ' orange segment"> <i class="lock icon"></i> ' . esc_html__( 'This content is available with author subscription.', 'paid-membership' ) . '<br>' . $userCode;
				if ( is_array( $subscriptions ) && array_key_exists( $content_tier, $subscriptions ) ) {
					$preContent3 .= '<div class="header">' . esc_html($subscriptions[ $content_tier ]['name']) . ( $content_tier > 1 ? ' <div class="ui small label">(' . esc_html__( 'tier', 'paid-membership' ) . ' ' . esc_html($content_tier) . ')</div>' : '' ) . ' <div class="ui green tag label"> <i class="unlock icon"></i>' . esc_html($subscriptions[ $content_tier ]['price']) . esc_html($options['currency']) . ' ' . esc_html(self::durationLabel( $subscriptions[ $content_tier ]['duration'] )) . '</div></div> <div>' . htmlspecialchars( $subscriptions[ $content_tier ]['description'] ) . '</div>';
				} else {
					$preContent3 .= '</h4>';
				}

				if ( $options['p_videowhisper_client_subscribe'] ) {
					$preContent3 .= '<br><a class="ui ' . esc_attr($options['interfaceClass']) . ' button" href="' . esc_url(add_query_arg( 'creator', urlencode($author->user_login), get_permalink( $options['p_videowhisper_client_subscribe'] ) )) . '"><i class="unlock icon"></i>' . esc_html__( 'See Subscriptions', 'paid-membership' ) . '</a>';
				}

				$preContent3 .= '</div>';

				$preContent2 = $preContent3 . $preContent2;
				
				// do not returt yet, as content could be purchased
			}

			$requiresPurchase = 0;
			
			// micropayments paid content
			$mPriceM = get_post_meta( $postID, 'micropayments_price', true );
			if ( $mPriceM ) {
				$mPrice = number_format( $mPriceM, 2, '.', ''  );
			} else {
				$mPrice = 0;
			}

			if ( $mPrice ) {
				
				self::enqueueUI();

				$requiresPurchase = 1;

				$mDuration = intval( get_post_meta( $postID, 'micropayments_duration', true ) ); // hours
				if ( \VideoWhisper\PaidContent\Bundle_Offers_V1::allows( $postID ) && self::can_read_protected_post( $postID ) ) {
					$afterContent .= self::limitComments( $postID, $options );
					return $preContent . $preContent2 . $content . '<p>' . esc_html__( 'Your current bundle supplies wallet access to this item. Its own expiry and other viewing requirements still apply.', 'paid-membership' ) . '</p>' . $afterContent . self::poweredBy();
				}

				if ( 0 == $current_user->ID ) { 

					//hide comments
					$afterContent .= self::hideComments($postID, $options);

					// visitor gets login button
					return $preContent . $preContent2 . '<div class="ui segment vwpm-item-offer"> <i class="shopping cart icon"></i> &nbsp; ' . esc_html($options['paidMessage']) . '<div> ' . esc_html__( 'Access Price', 'paid-membership' ) . ': ' . esc_html($mPrice) . ' ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) . '</div><a class="ui button primary qbutton" href="' . esc_url(wp_login_url()) . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . esc_url(wp_registration_url()) . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>' . '</div>' . $afterContent . self::poweredBy();
				}


					  if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['purchaseID'], $_POST['verifyPurchase'] ) && is_scalar( $_POST['purchaseID'] ) && is_scalar( $_POST['verifyPurchase'] ) && absint( wp_unslash( $_POST['purchaseID'] ) ) === (int) $postID ) {
					//start purchase
						$purchase_nonce = sanitize_text_field( wp_unslash( $_POST['verifyPurchase'] ) );
					if ( ! wp_verify_nonce( $purchase_nonce, 'purchase' . $postID ) ) {
						
						$afterContent .= self::hideComments($postID, $options); //also hide comments

						return 'Security Error: Incorrect verification nonce!';
					}

						if ( ! self::rolesUser( $options['rolesBuyer'], $current_user ) ) { return esc_html__( 'Buyer features are not enabled for your role.', 'paid-membership' ); }
						$purchase_lock = self::financial_lock( 'purchase:' . $current_user->ID . ':' . $postID );
						if ( ! $purchase_lock ) { return esc_html__( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' ); }
						$bundle_lock = \VideoWhisper\PaidContent\Bundle_Offers_V1::lock( $postID );
						if ( false === $bundle_lock ) { self::financial_unlock( $purchase_lock ); return esc_html__( 'This offer is being reviewed. Reload before purchasing.', 'paid-membership' ); }
						try {
						// Recheck ownership from storage after waiting for the purchase locks.
						wp_cache_delete( $current_user->ID, 'user_meta' );
						$bundle_guard = \VideoWhisper\PaidContent\Bundle_Offers_V1::guard( $postID );
						if ( $bundle_guard ) { return esc_html( $bundle_guard ); }
					//detect purchase, avoid duplicate
				$clientPurchase = intval( get_user_meta( $current_user->ID, 'vw_client_purchase_' . $postID, true ) ); // get purchase expiration
				if ( $clientPurchase > 0 ) {
					if ( $clientPurchase < time() ) 
					{  // expired
						if ( \VideoWhisper\PaidContent\Bundle_Offers_V1::TYPE !== get_post_type( $postID ) ) { delete_user_meta( $current_user->ID, 'vw_client_purchase_' . $postID ); }
						$clientPurchase = 0;
					}
				}
				
				//already purchased: return
					if ($clientPurchase) {
						$afterContent .= self::limitComments($postID, $options); //also hide comments
						return $preContent . $preContent2 . $content . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' message"><i class="shopping cart icon"></i>' . esc_html__('You already purchased this content.', 'paid-membership') . self::item_receipt_details( $current_user->ID, $postID, $clientPurchase ) . '</div>' . $afterContent .  self::poweredBy();
					}

					//check balance
					if ( self::balance( $current_user->ID ) < $mPrice ) {
						self::enqueueUI();

						$afterContent .= self::hideComments($postID, $options); //also hide comments
						return $preContent . $preContent2 . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' segment red warning"> <i class="shopping cart icon"></i>' . esc_html__( 'Insufficient funds!', 'paid-membership' ) . '</div>' . $afterContent . self::poweredBy();
					}
						$authorID = get_post_field( 'post_author', $postID );
						
					//ratio paid to author (rest is site profit)
					$contentRatio = round( $options['contentRatio'], 3) ;
					if (!$contentRatio) $contentRatio = 1;

					$receivable =  $mPrice * $contentRatio;
					$remaining = $receivable; //all amount if there's no coauthors
					
					// transactions
							$receipt_key = 'vwpm_purchase_payment_' . $postID;
							$receipt = get_user_meta( $current_user->ID, $receipt_key, true );
							if ( is_array( $receipt ) && 'complete' !== ( $receipt['status'] ?? '' ) ) { return esc_html__( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' ); }
							$receipt = array( 'status' => 'processing', 'amount' => (float) $mPrice, 'created_gmt' => time() );
							if ( false === update_user_meta( $current_user->ID, $receipt_key, $receipt ) ) { return esc_html__( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' ); }
							$debit = self::transaction( 'micropayments_purchase', $current_user->ID, - $mPrice, 'Purchase of <a href="' . get_permalink( $postID ) . '">#' . $postID . '</a> ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) );
							if ( true !== $debit ) { return esc_html__( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' ); }
							$receipt['status'] = 'debited';
							update_user_meta( $current_user->ID, $receipt_key, $receipt );
							// A confirmed payer keeps access even if a later recipient leg fails.
							$newPurchase = $mDuration ? time() + $mDuration * 3600 : -1;
							if ( false === update_user_meta( $current_user->ID, 'vw_client_purchase_' . $postID, $newPurchase ) ) { return esc_html__( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' ); }
							$purchases = get_user_meta( $current_user->ID, 'vw_client_purchase_list', true );
							$purchases = is_array( $purchases ) ? $purchases : array();
							$purchases[ $postID ] = $newPurchase;
							update_user_meta( $current_user->ID, 'vw_client_purchase_list', $purchases );
							$settlement_failed = false;

						//coauthors
						$coauthors = get_post_meta( $postID, 'vw_coauthors', true );
						if (!is_array($coauthors)) $coauthors = array();

						$coauthorsTotal = 0;
						if (count($coauthors)) foreach ($coauthors as $coauthorID => $coauthorPercent)
						{
								if ( ! is_numeric( $coauthorPercent ) || $coauthorPercent < 0 || $coauthorPercent > 100 || ! get_userdata( (int) $coauthorID ) ) { continue; }
								$coreceivable = round( $receivable * $coauthorPercent / 100, 2 );

								if ( $coauthorsTotal + $coreceivable <= $receivable ) // A full coauthor allocation is also valid.
							{
								$credit = self::transaction( 'micropayments_cosale', (int) $coauthorID, $coreceivable, ' Coauthor ' . esc_html($coauthorPercent) . '% sale to ' . esc_html($current_user->display_name) . ' of <a href="' . get_permalink( $postID ) . '">#' . esc_html($postID) . '</a> ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) );
								if ( true !== $credit ) { self::record_settlement_failure( $current_user->ID, (int) $coauthorID, $coreceivable, 'purchase-coauthor-' . $postID ); $settlement_failed = true; }

							$coauthorsTotal += $coreceivable;
							$remaining -= $coreceivable; //reduce remaining
							}
						}
			
							$credit = self::transaction( 'micropayments_sale', $authorID, $remaining, ' Sale to ' . esc_html($current_user->display_name) . ' of <a href="' . get_permalink( $postID ) . '">#' . esc_html($postID) . '</a> ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) . ( $coauthorsTotal ? ' - Coauthors: ' . esc_html($coauthorsTotal) : '' ) );
							if ( true !== $credit ) { self::record_settlement_failure( $current_user->ID, $authorID, $remaining, 'purchase-author-' . $postID ); $settlement_failed = true; }
							if ( $settlement_failed ) { $afterContent .= '<p>' . esc_html__( 'Your payment was confirmed. A recipient payment needs administrator review; your access is retained.', 'paid-membership' ) . '</p>'; }
							$receipt['status'] = 'complete';
							$receipt['settlement_pending'] = $settlement_failed;
							update_user_meta( $current_user->ID, $receipt_key, $receipt );
						} finally { if ( $bundle_lock ) { self::financial_unlock( $bundle_lock ); } self::financial_unlock( $purchase_lock ); }
						
				} //end pruchase

					// owner gets content without purchasing
					$authorID = get_post_field( 'post_author', $postID );
				if ( $current_user->ID == $authorID ) {
					return $preContent . $preContent2 . $content . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small segment"> <i class="user md icon"></i>' . esc_html__( 'Accessing as content owner.', 'paid-membership' ) . '<br><i class="shopping cart icon"></i>' . esc_html__( 'Other users can see this content after purchasing access.', 'paid-membership' ) . ( isset($mPrice) ?  ' ' . esc_html__( 'Access Price', 'paid-membership' ) . ': ' . esc_html($mPrice) . ' ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) : '' ) . '</div>' . $afterContent . self::poweredBy();
				}
				
				if (self::isModerator($current_user->ID , $options , $current_user)) return $preContent . $preContent2 . $content . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small segment"> <i class="user md icon"></i>' . esc_html__( 'Accessing as moderator.', 'paid-membership' ) . '<br><i class="shopping cart icon"></i>' . esc_html__( 'Other users can see this content after purchasing access.', 'paid-membership' ) . ( isset($mPrice) ?  ' ' . esc_html__( 'Access Price', 'paid-membership' ) . ': ' . esc_html($mPrice) . ' ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) : '' ) . '</div>' . $afterContent . self::poweredBy();

				if (self::isCoauthor($current_user->ID , $postID)) return $preContent . $preContent2 . $content . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small segment"> <i class="user md icon"></i>' . esc_html__( 'Accessing as coauthor.', 'paid-membership' ) . '<br><i class="shopping cart icon"></i>' . esc_html__( 'Other users can see this content after purchasing access.', 'paid-membership' ) . ( isset($mPrice) ?  ' ' . esc_html__( 'Access Price', 'paid-membership' ) . ': ' . esc_html($mPrice) . ' ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) : '' ) . '</div>' . $afterContent . self::poweredBy();
				
				//detect purchase, again after buying
				$clientPurchase = intval( get_user_meta( $current_user->ID, 'vw_client_purchase_' . $postID, true ) ); // get purchase expiration
				if ( $clientPurchase > 0 ) {
					if ( $clientPurchase < time() ) 
					{  // expired
						if ( \VideoWhisper\PaidContent\Bundle_Offers_V1::TYPE !== get_post_type( $postID ) ) { delete_user_meta( $current_user->ID, 'vw_client_purchase_' . $postID ); }
						$clientPurchase = 0;
					}
				}
				

				//buyer gets content
				if ( $clientPurchase ) {
					$afterContent .= self::limitComments($postID, $options); //also limit comments
					return $preContent . $preContent2 . $content . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' message"> <i class="shopping cart icon"></i>' . esc_html__( 'You purchased this content.', 'paid-membership' ) . self::item_receipt_details( $current_user->ID, $postID, $clientPurchase ) . '</div>' . $afterContent . self::poweredBy();
				} else {

					//hide comments
					$afterContent .= self::hideComments($postID, $options);

					//rest get buy button
					if ( self::balance( $current_user->ID ) < $mPrice ) {
						$buttonCode = '<div class="ui label">' . esc_html__( 'Insufficient Funds', 'paid-membership' ) . '</div>';
					} else {
									$buttonCode = '<form method="post" action="' . esc_url( get_permalink( $postID ) ) . '"><input type="hidden" name="purchaseID" value="' . esc_attr( $postID ) . '">' . wp_nonce_field( 'purchase' . $postID, 'verifyPurchase', true, false ) . \VideoWhisper\PaidContent\Purchase_Terms::render() . \VideoWhisper\PaidContent\Bundle_Offers_V1::purchase_fields( $postID ) . '<button class="ui primary button" type="submit"><i class="shopping cart icon"></i>' . esc_html__( 'Purchase Access', 'paid-membership' ) . '</button></form>';
					}
					
					if (! self::rolesUser( $options['rolesBuyer'], $current_user ) ) $buttonCode = 'Buyer features not enabled for your role!';

					//user buy button
					return $preContent . $preContent2 . '<div class="ui segment vwpm-item-offer"> <i class="shopping cart icon"></i> &nbsp; ' . esc_html($options['paidMessage']) . '<p><strong>' . esc_html__( 'Access Price', 'paid-membership' ) . ': ' . esc_html($mPrice) . ' ' . esc_html__( 'Duration', 'paid-membership' ) . ': ' . esc_html(self::humanHours( $mDuration )) . '</strong></p>' . do_shortcode( '[videowhisper_wallet]' ) . ' ' . $buttonCode . '</div>' . $afterContent . self::poweredBy();
				}
			}

			// woocommerce paid content
			if ( $options['paid_handler'] == 'woocommerce' ) { // only if enabled to prevent extra load
				if ( function_exists( 'wc_get_order' ) ) { // only if woocommerce available
					$product_id = get_post_meta( $postID, 'vw_micropay_productid', true );
					$price      = get_post_meta( $postID, 'vw_micropay_price', true );

					if ( $product_id && $price ) { // paid item
						
						$requiresPurchase = 1;
						
						if ( 0 == $current_user->ID ) { // visitor
							self::enqueueUI();
							$afterContent .= self::hideComments($postID, $options); //also hide comments
							return $preContent . $preContent2 . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' segment red warning"> <i class="shopping cart icon"></i> ' . esc_html($options['paidMessage']) . '<p><a class="ui button" href="' . esc_url(get_permalink( $product_id )) . '"><i class="shopping cart icon"></i> ' . esc_html__( 'View Product', 'paid-membership' ) . '</a></p>' . '<BR><a class="ui button primary qbutton" href="' . esc_url(wp_login_url()) . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . esc_url(wp_registration_url()) . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>' . '</div>' . $afterContent . self::poweredBy();
						}

						// owner gets content without purchasing
						$authorID = get_post_field( 'post_author', $postID );
						if ( $current_user->ID == $authorID ) {
							return $preContent . $preContent2 . $content . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small segment"> <i class="shopping cart icon"></i>' . esc_html__( 'Other users can see your content after purchasing access product.', 'paid-membership' ) . '<p><a class="ui button" href="' . esc_url(get_permalink( $product_id )) . '"><i class="shopping cart icon"></i> ' . esc_html__( 'View Product', 'paid-membership' ) . '</a></p>' . '</div>' . $afterContent . self::poweredBy();
						}

						// Use the same purchase decision for the single view and other output.
						$purchasedProduct = self::can_read_protected_post( $postID );

						if ( $purchasedProduct ) {
							$afterContent .= self::limitComments($postID, $options); //also limit comments
							return $preContent . $preContent2 . $content . '<div class="ui message"><i class="shopping cart icon"></i>' . esc_html__( 'You purchased this content product.', 'paid-membership' ) . '</div>' . $afterContent . self::poweredBy();
						} else {
							self::enqueueUI();
							$afterContent .= self::hideComments($postID, $options); //also hide comments
							return $preContent . $preContent2 . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' segment red warning"> <i class="shopping cart icon"></i> ' . esc_html($options['paidMessage']) . '<br><a class="ui button" href="' . esc_url(get_permalink( $product_id )) . '"><i class="shopping cart icon"></i>' . esc_html__( 'Buy Product', 'paid-membership' ) . '</a></div>' . $afterContent . self::poweredBy();
						}
					}
				}
			}

			// if requires subscription and not purchased
			if ( $content_tier) 
			{
				if (self::isModerator($current_user->ID , $options , $current_user)) return $preContent . $preContent2 . $content . $afterContent . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small segment"> <i class="unlock icon"></i>' . esc_html__( 'Accessing as moderator.', 'paid-membership' ) . ' ' . esc_html__( 'Other users can see this content with subscription.', 'paid-membership' ) . '</div>' . self::poweredBy(); //moderator can access

				if (self::isCoauthor($current_user->ID , $postID)) return $preContent . $preContent2 . $content . $afterContent . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' small segment"> <i class="unlock icon"></i>' . esc_html__( 'Accessing as coauthor.', 'paid-membership' ) . ' ' . esc_html__( 'Other users can see this content with subscription.', 'paid-membership' ) . '</div>' . self::poweredBy(); //moderator can access

				$afterContent .= self::hideComments($postID, $options); //also hide comments (if not owner/moderator/coauthor)
				return $preContent . $preContent2 . ( ( $externalManage && !$requiresPurchase) ? $content : '' ) . $afterContent . self::poweredBy();
			}

			//regular content

			//moderators and coauthors are not limited by role or comments
			if (self::isModerator($current_user->ID , $options , $current_user)) return $preContent . $preContent2 . $content . $afterContent . self::regular_access_notice( $postID, $options ) . self::poweredBy(); //moderator can access

			if (self::isCoauthor($current_user->ID , $postID)) return $preContent . $preContent2 . $content . $afterContent . self::regular_access_notice( $postID, $options, true ) . self::poweredBy(); //coauthor can access

			//limit comments for everybody else
			$afterContent .= self::limitComments($postID, $options); //also limit comments (if not owner/moderator/coauthor)

			// add progress
			$preContent .= $preContent2;

			// role access

			$postRoles = get_post_meta( $postID, 'vwpm_roles', true );

			// return $content .'...'. $postRoles;

			if ( ! $postRoles ) {
				return $preContent . $content . $afterContent ;
			}
			if ( ! is_array( $postRoles ) ) {
				return $preContent . $content . $afterContent;
			}
			if ( empty( $postRoles ) ) {
				return $preContent . $content . $afterContent;
			}

			if ( ! is_user_logged_in() ) {
				self::hideComments($postID, $options); //also hide comments
				return '<div class="ui ' . esc_attr($options['interfaceClass']) . ' segment red warning">' . esc_html($options['visitorMessage']) . '<BR><a class="ui button primary qbutton" href="' . esc_url(wp_login_url()) . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . esc_url(wp_registration_url()) . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>' . self::poweredBy();
			} else {
				if ( in_array( 'any-member', $postRoles ) ) {
					return $preContent . $content . $afterContent;
				}

				$current_user = wp_get_current_user();

				if ( self::any_in_array( $postRoles, $current_user->roles ) ) {
					return $preContent . $content . $afterContent;
				} else {
					self::enqueueUI();
					$preContent .= self::hideComments($postID, $options); //also hide comments
					return $preContent . '<div class="ui ' . esc_attr($options['interfaceClass']) . ' segment red warning">' . esc_html($options['roleMessage']) . self::poweredBy();
				}
			}

			// otherwise return content
			if ( ! strstr( $content, $preContent ) ) {
				return $preContent . $content . $afterContent;
			} else {
				return '<!-- VideoWhisper.com MicroPayments : Duplicate Filter Detected -->' . $content;
			}
		}


		static function get_current_user_role() {
			global $wp_roles;
			$current_user = wp_get_current_user();
			$roles        = $current_user->roles;
			$role         = array_shift( $roles );
			return isset( $wp_roles->role_names[ $role ] ) ? translate_user_role( $wp_roles->role_names[ $role ] ) : false;
		}


		static function getCurrentURL() {
			global $wp;
			
			// Get current URL path and query string
			$current_url = home_url(add_query_arg(array(), $wp->request));
			
			// If protocol doesn't match current request, fix it
			if (is_ssl() && strpos($current_url, 'https://') !== 0) {
				$current_url = str_replace('http://', 'https://', $current_url);
			}
			
			// Remove any query string to match original behavior
			$current_url = strtok($current_url, '?');
			
			return $current_url;
		}


		static function humanAge( $t ) {
			if ( $t < 30 ) {
				return 'NOW';
			}
			return sprintf( '%d%s%d%s%d%s', floor( $t / 86400 ), 'd ', floor( $t / 3600 ) % 24, 'h ', floor( $t / 60 ) % 60, 'm' );
		}


		static function humanFilesize( $bytes, $decimals = 2 ) {
			$sz     = 'BKMGTP';
			$factor = floor( ( strlen( $bytes ) - 1 ) / 3 );
			return sprintf( "%.{$decimals}f", $bytes / pow( 1024, $factor ) ) . @$sz[ $factor ];
		}


		static function path2url( $file, $Protocol = 'http://' ) {
			if ( is_ssl() && $Protocol == 'http://' ) {
				$Protocol = 'https://';
			}

			$url = home_url( '/', ( 'https://' === $Protocol || is_ssl() ) ? 'https' : 'http' );

			// on godaddy hosting uploads is in different folder like /var/www/clients/ ..
			$upload_dir = wp_upload_dir();
			if ( strstr( $file, $upload_dir['basedir'] ) ) {
				return $upload_dir['baseurl'] . str_replace( $upload_dir['basedir'], '', $file );
			}

			// folder under WP path
			include_once ABSPATH . 'wp-admin/includes/file.php';
			if ( strstr( $file, get_home_path() ) ) {
				return get_home_url() . str_replace( get_home_path(), '/', $file );
			}

			$document_root = wp_normalize_path( ABSPATH );
			$normalized_file = wp_normalize_path( $file );
			if ( 0 === strpos( $normalized_file, $document_root ) ) {
				return trailingslashit( $url ) . ltrim( str_replace( $document_root, '', $normalized_file ), '/' );
			}

			return $url . $file;
		}


		static function product_info() {
			global $product;

			$product_id = $product->get_id();

			$contentID = get_post_meta( $product_id, 'videowhisper_content', true );

			if ( $contentID ) {
					echo '<p><a class="ui button" href="' . esc_url( get_permalink( $contentID ) ) . '">Access Content</a></p>';
			}
		}


		// ! Shortcodes


		// ! Membership Processing

			static function membership_update_all() {
				// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Daily membership processing intentionally selects users carrying plugin membership metadata.
				$users = get_users(
				array(
					'meta_key' => 'vw_paid_membership',
					'fields'   => 'ID',
				)
				);
				// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key

			foreach ( $users as $user ) {
				self::membership_update( $user );
			}
		}


		// update membership: process recurring / end
		static function membership_update( $user_ID ) {
			$membership = get_user_meta( $user_ID, 'vw_paid_membership', true );

			if ( $membership['expires'] > time() ) {
				return 0; // still valid
			}

			// end if not recurring
			if ( ! $membership['recurring'] ) {
				self::membership_end( $user_ID );
				return 0;
			}

			// recurr
			if ( self::membership_apply( $membership, $user_ID ) ) {
				$membership['lastCharge'] = time();
				$membership['expires']    = time() + ( $membership['expire'] * 86400 );

				update_user_meta( $user_ID, 'vw_paid_membership', $membership );

				return 1;
			} else {
				self::membership_end( $user_ID );
				return 0;
			}
		}


		static function membership_end( $user_ID ) {
			$options = get_option( 'VWpaidMembershipOptions' );
			if ( ! $options['freeRole'] ) {
				return;
			}

			// create role if missing
			if ( ! get_role( $options['freeRole'] ) ) {
				add_role( $options['freeRole'], ucwords( $options['freeRole'] ), array( 'read' => true ) );
			}

			$user_ID = wp_update_user(
				array(
					'ID'   => $user_ID,
					'role' => $options['freeRole'],
				)
			);

			delete_user_meta( $user_ID, 'vw_paid_membership' );
		}


		static function membership_cancel( $user_ID ) {
			$membership = get_user_meta( $user_ID, 'vw_paid_membership', true );

			if ( ! $membership ) {
				return;
			}
			if ( ! $membership['recurring'] ) {
				return;
			}

			$membership['recurring'] = 0;
			update_user_meta( $user_ID, 'vw_paid_membership', $membership );
		}


		static function membership_setup( $membership, $user_ID ) {
			if ( self::membership_apply( $membership, $user_ID ) ) {
				$membership['firstCharge'] = time();
				$membership['lastCharge']  = time();
				$membership['expires']     = time() + ( $membership['expire'] * 86400 );

				update_user_meta( $user_ID, 'vw_paid_membership', $membership );

				return 1;
			} else {
				return 0;
			}
		}


		static function membership_apply( $membership, $user_ID ) {
				if ( ! is_array( $membership ) || ! is_numeric( $membership['price'] ?? null ) || ! is_finite( (float) $membership['price'] ) || $membership['price'] < 0 || ! is_string( $membership['role'] ?? null ) || ! $membership['role'] || ! get_userdata( $user_ID ) ) { return 0; }
			$balance = self::balance( $user_ID );
			if ( $membership['price'] > $balance ) {
				return 0;
			}
				$debit = self::transaction( 'paid_membership', $user_ID, - $membership['price'], $membership['label'] . '- Paid Membership Fee.', null, $membership );
				if ( true !== $debit ) { return 0; }

			// create role if missing
			if ( ! get_role( $membership['role'] ) ) {
				add_role( $membership['role'], ucwords( $membership['role'] ), array( 'read' => true ) );
			}

			$user_ID = wp_update_user(
				array(
					'ID'   => $user_ID,
					'role' => $membership['role'],
				)
			);

				return is_wp_error( $user_ID ) ? 0 : 1;
		}


		// ! Billing Integration: MyCred, WooWallet, MicroPayments (internal)
		
		static function micropayments_transaction ($userID, $type, $amount, $details = '', $postID = 0, $initiatorID = 0)
		{
			/*
  `transaction_id` bigint(20) UNSIGNED NOT NULL,
  `blog_id` bigint(20) UNSIGNED NOT NULL DEFAULT 1,
  `user_id` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `type` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance` decimal(10,2) NOT NULL,
  `currency` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `details` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `post_id` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `initiator_id` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `date` timestamp NOT NULL DEFAULT current_timestamp()
				*/
				
				$options = self::getOptions();
				
				global $wpdb;
				$table_transactions = esc_sql( $wpdb->prefix . 'vw_micropay_transactions' );

						if ( ! is_numeric( $amount ) || ! is_finite( (float) $amount ) || ! get_userdata( $userID ) ) { return false; }
						$amount = round( (float) $amount, 2 );
						if ( 0.0 === $amount ) { return false; }
						$lock = self::financial_lock( 'wallet:' . (int) $userID );
						if ( ! $lock ) { return false; }
						try {
						// A different request may have changed this account while we waited.
						wp_cache_delete( $userID, 'user_meta' );
						$current_balance = (float) get_user_meta( $userID, 'micropayments_balance', true );
						$newBalance      = number_format( $current_balance + $amount, 2, '.', '' );
						if ( ! is_finite( (float) $newBalance ) || (float) $newBalance < 0 || abs( (float) $newBalance ) > 99999999.99 ) { return false; }

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Inserts into the plugin's custom transaction table use wpdb's typed insert API.
						$inserted = $wpdb->insert($table_transactions, [
					'blog_id' => get_current_blog_id(),
					'user_id' => $userID,
					'type' => $type,
					'amount' => $amount,
					'balance' => $newBalance,
					'currency' => $options['currency'],
					'details' => $details,
					'post_id' => $postID,
					'initiator_id' => $initiatorID
				], [
					'%d', '%d', '%s', '%f', '%f', '%s', '%s', '%d', '%d'
					]);
						if ( 1 !== $inserted || ! $wpdb->insert_id ) { return false; }
						$transaction_id = (int) $wpdb->insert_id;
						// Retain the ledger row on a partial failure for manual reconciliation.
						if ( false === update_user_meta( $userID, 'micropayments_balance', $newBalance ) ) { self::invalidate_transaction_cache(); return false; }
					self::invalidate_transaction_cache();
				
						return $transaction_id;
						} finally { self::financial_unlock( $lock ); }
				
		}
		
			static function micropayments_balance( $userID = 0) {

			if ( ! $userID ) {
				
				if (!is_user_logged_in()) return 0;
				$userID = get_current_user_id();
			}
			
				return round ( floatval(get_user_meta($userID, 'micropayments_balance', true)), 2 );;
			}



		static function balances( $userID, $options = null ) {
			// get html code listing balances
			if ( ! $options ) {
				$options = get_option( 'VWpaidMembershipOptions' );
			}
			
			if ( ! $options['walletMulti'] ) {
				return ''; // disabled
			}

			$htmlCode = '<!--VideoWhisper.com/MicroPayments/balances-->';

			$balances = self::walletBalances( $userID, '', $options );

				$is_transfer_post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
				$walletTransfer = $is_transfer_post && isset( $_POST['walletTransfer'] ) && is_string( $_POST['walletTransfer'] ) ? sanitize_text_field( wp_unslash( $_POST['walletTransfer'] ) ) : '';
				$walletTransfer2 = $is_transfer_post && isset( $_POST['walletTransfer2'] ) && is_string( $_POST['walletTransfer2'] ) ? sanitize_text_field( wp_unslash( $_POST['walletTransfer2'] ) ) : '';
				$wallet_transfer_nonce = isset( $_POST['vwpm_wallet_nonce'] ) && is_string( $_POST['vwpm_wallet_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vwpm_wallet_nonce'] ) ) : '';

			global $wp;
			foreach ( $balances as $key => $value ) {
				$htmlCode .= '<br>';
				if ($key == $options['wallet']) $htmlCode .= '<i class="money bill alternate outline icon"></i> ';
				else $htmlCode .= '<i class="money alternate bill icon"></i> ';
					
				$htmlCode .= esc_html($key) . ': ' . esc_html($value) ;

				if ( $options['walletMulti'] == 2 && $walletTransfer != $key && $options['wallet'] != $key && $value > 0 ) {
						$htmlCode .= '<form method="post"><input type="hidden" name="walletTransfer" value="' . esc_attr( $key ) . '">' . wp_nonce_field( 'vwpm_wallet_transfer_' . $key . '_' . $options['wallet'], 'vwpm_wallet_nonce', true, false ) . '<button type="submit" class="ui button compact tiny">' . esc_html__( 'Transfer to', 'paid-membership' ) . ' ' . esc_html( $options['wallet'] ) . '</button></form>';
				}
				
				if ($options['wallet2'] && $options['walletMulti'] == 2 && $walletTransfer2 != $key && $options['wallet2'] != $key && $value > 0 ) {
						$htmlCode .= '<form method="post"><input type="hidden" name="walletTransfer2" value="' . esc_attr( $key ) . '">' . wp_nonce_field( 'vwpm_wallet_transfer_' . $key . '_' . $options['wallet2'], 'vwpm_wallet_nonce', true, false ) . '<button type="submit" class="ui button compact tiny">' . esc_html__( 'Transfer to', 'paid-membership' ) . ' ' . esc_html( $options['wallet2'] ) . '</button></form>';
				}
				
				//transfer to primary or auto
				$can_transfer_to_primary = $walletTransfer === $key && wp_verify_nonce( $wallet_transfer_nonce, 'vwpm_wallet_transfer_' . $key . '_' . $options['wallet'] );
				if ( $can_transfer_to_primary || ( $value > 0 && $options['walletMulti'] == 3 && $options['wallet'] != $key && $options['wallet2'] != $key ) ) {
						$transfer = self::walletTransfer( $key, $options['wallet'], get_current_user_id(), $options );
						$htmlCode .= true === $transfer ? ' ' . esc_html__( 'Transferred to active balance.', 'paid-membership' ) . ' (' . esc_html( $options['wallet'] ) . ')' : ' ' . esc_html__( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' );
				}
				
				//transfer to secondary
				if ( $walletTransfer2 === $key && wp_verify_nonce( $wallet_transfer_nonce, 'vwpm_wallet_transfer_' . $key . '_' . $options['wallet2'] ) ) {
						$transfer = self::walletTransfer( $key, $options['wallet2'], get_current_user_id(), $options );
						$htmlCode .= true === $transfer ? ' ' . esc_html__( 'Transferred to secondary balance.', 'paid-membership' ) . ' (' . esc_html( $options['wallet2'] ) . ')' : ' ' . esc_html__( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' );
				}

			}

			return $htmlCode;
		}


		static function walletBalances( $userID, $view = 'view', $options = null ) {
			$balances = array();
			if ( ! $userID ) {
				return $balances;
			}
			
			//micropayments: snapshot in user meta
			$balances['MicroPayments'] = number_format( floatval ( get_user_meta($userID, 'micropayments_balance', true) ), 2, '.', '' );

			// woowallet
			if ( PaidContent\Commerce_Context::provider_allowed( 'WooWallet' ) && ( $GLOBALS['woo_wallet'] ?? false ) ) {
				$wooWallet             = $GLOBALS['woo_wallet'];
				if($wooWallet->wallet) $balances['WooWallet'] = $wooWallet->wallet->get_wallet_balance( $userID, $view );
			}

			// mycred
			if ( PaidContent\Commerce_Context::provider_allowed( 'MyCred' ) && function_exists( 'mycred_get_users_balance' ) ) {
				$balances['MyCred'] = mycred_get_users_balance( $userID );
			}

			return $balances;
		}


		static function walletTransfer( $source, $destination, $userID, $options = null ) {
			// transfer balance from a wallet to another wallet
			if ( ! PaidContent\Commerce_Context::provider_allowed( $source ) || ! PaidContent\Commerce_Context::provider_allowed( $destination ) ) { return new WP_Error( 'vwpm_wallet_scope', __( 'This wallet requires administrator review before a payment can be made.', 'paid-membership' ) ); }

			if ( $source == $destination ) {
					return new WP_Error( 'vwpm_transfer_wallet', __( 'Choose two different wallets for a transfer.', 'paid-membership' ) );
			}

			if ( ! $options ) {
				$options = get_option( 'VWpaidMembershipOptions' );
			}

			$balances = self::walletBalances( $userID, '', $options );

				if ( ! isset( $balances[ $source ], $balances[ $destination ] ) || ! is_numeric( $balances[ $source ] ) || $balances[ $source ] <= 0 ) { return new WP_Error( 'vwpm_transfer_balance', __( 'The transfer balance could not be confirmed.', 'paid-membership' ) ); }
				$amount = (float) $balances[ $source ];
				$entry = esc_html__( 'Wallet balance transfer', 'paid-membership' ) . " $source - $destination.";
				$debit = self::walletTransaction( $source, -$amount, $userID, $entry, 'wallet_transfer' );
				if ( true !== $debit ) { return $debit; }
				$credit = self::walletTransaction( $destination, $amount, $userID, $entry, 'wallet_transfer' );
				if ( true !== $credit ) { self::record_settlement_failure( $userID, $userID, $amount, 'wallet-transfer-' . $source . '-' . $destination ); }
				return $credit;
		}


			/** Confirm one wallet leg. Never infer success from an absent/unknown provider. */
			static function walletTransaction( $wallet, $amount, $user_id, $entry, $ref, $ref_id = null, $data = null ) {
				$error = new WP_Error( 'vwpm_payment_unconfirmed', __( 'Payment could not be confirmed. Contact the site administrator before trying again.', 'paid-membership' ) );
				if ( ! is_numeric( $amount ) || ! is_finite( (float) $amount ) || ! is_numeric( $user_id ) || (int) $user_id <= 0 || (float) $user_id !== (float) (int) $user_id || ! get_userdata( (int) $user_id ) ) { return $error; }
				$amount = (float) $amount;
				$user_id = (int) $user_id;
				if ( 0.0 === $amount ) { return true; } // A deliberately free action needs no provider.
				if ( ! PaidContent\Commerce_Context::provider_allowed( $wallet ) ) { return new WP_Error( 'vwpm_wallet_scope', __( 'This wallet requires administrator review before a payment can be made.', 'paid-membership' ) ); }
				$provider_lock = null;
				if ( is_multisite() && 'network' === PaidContent\Commerce_Context::provider_scope( $wallet ) ) { $provider_lock = self::financial_lock( 'provider:' . $wallet . ':' . $user_id, true ); if ( ! $provider_lock ) { return $error; } }
				try {
					if ( 'MicroPayments' === $wallet ) {
						$result = self::micropayments_transaction( $user_id, $ref, $amount, $entry );
						return is_int( $result ) && $result > 0 ? true : $error;
					}
					if ( 'MyCred' === $wallet ) {
						$function = $amount > 0 ? 'mycred_add' : 'mycred_subtract';
						if ( ! function_exists( $function ) ) { return $error; }
						// myCred accepts a signed subtraction and documents a boolean result.
						$result = $function( $ref, $user_id, $amount, $entry, $ref_id, $data );
						if ( false === $result ) { return new WP_Error( 'vwpm_payment_declined', $error->get_error_message() ); }
						return true === $result ? true : $error;
					}
					if ( 'WooWallet' === $wallet ) {
						$provider = $GLOBALS['woo_wallet']->wallet ?? null;
						$method = $amount > 0 ? 'credit' : 'debit';
						if ( ! is_object( $provider ) || ! is_callable( array( $provider, $method ) ) ) { return $error; }
						$result = $provider->$method( $user_id, abs( $amount ), $entry );
						if ( false === $result ) { return new WP_Error( 'vwpm_payment_declined', $error->get_error_message() ); }
						// TeraWallet returns a transaction ID, not an arbitrary truthy value.
						return ( is_int( $result ) || ( is_string( $result ) && ctype_digit( $result ) ) ) && (int) $result > 0 ? true : $error;
					}
				} catch ( \Throwable $exception ) { return $error; }
				finally { if ( $provider_lock ) { self::financial_unlock( $provider_lock ); } } // Do not expose private provider messages.
				return $error;
			}

			/** Serialize this plugin's writers; not a distributed transaction with other wallets. */
			static function financial_lock( $identity, $network = false ) {
				global $wpdb;
				$token = 'vwpm:' . hash( 'sha256', ( $network ? 'network:' . $wpdb->base_prefix : get_current_blog_id() ) . ':' . (string) $identity );
				$token = substr( $token, 0, 64 );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared advisory lock; no request SQL fragments.
				return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $token ) ) ? $token : false;
			}

			static function financial_unlock( $token ) {
				global $wpdb;
				if ( ! is_string( $token ) || ! preg_match( '/^vwpm:[a-f0-9]{59}$/D', $token ) ) { return; }
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Release only the connection's matching prepared lock.
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $token ) );
			}

			/** One bounded private record per failed recipient leg; never truncate older financial evidence. */
			static function record_settlement_failure( $payer_id, $recipient_id, $amount, $reference ) {
				if ( ! get_userdata( (int) $payer_id ) || ! get_userdata( (int) $recipient_id ) || ! is_numeric( $amount ) || ! is_finite( (float) $amount ) || $amount <= 0 ) { return false; }
				return add_user_meta( (int) $payer_id, 'vwpm_settlement_failure', array( 'site_id' => get_current_blog_id(), 'recipient_id' => (int) $recipient_id, 'amount' => (float) $amount, 'reference' => substr( sanitize_key( (string) $reference ), 0, 128 ), 'created_gmt' => time(), 'status' => 'pending' ), false );
			}


		static function option( $option )
		{
			$options = self::getOptions();

			if ( isset($options[$option]) ) return $options[$option];
			else return '';
		}
		
		static function balance( $userID = 0, $live = false, $options = null ) {
			// get user balance (as value), current user if not provided
			// $live also estimates active (incomplete) session costs for client

			if ( ! $userID ) {
				
				if (!is_user_logged_in()) return 0;
				$userID = get_current_user_id();
			}

			if ( ! $options ) {
				$options = self::getOptions();
			}

			$balance = 0;

			$balances = self::walletBalances( $userID, '', $options );

			if ( $options['wallet'] ) {
				if ( array_key_exists( $options['wallet'], $balances ) ) {
					$balance = $balances[ $options['wallet'] ];
				}
			}

			if ( $live ) { // live ppv costs estimation
					$temp = get_user_meta( $userID, 'vw_ppv_temp', true );
				$balance  = $balance - $temp; // deduct temporary charge
			}

			return $balance;
		}


		static function transaction( $ref = 'paid_membership', $user_id = 1, $amount = 0, $entry = 'MicroPayments', $ref_id = null, $data = null, $options = null ) {
			// ref = explanation ex. ppv_client_payment
			// entry = explanation ex. PPV client payment in room.
			// utils: ref_id (int|string|array) , data (int|string|array|object)

			if ( ! $options ) {
				$options = get_option( 'VWpaidMembershipOptions' );
			}

			// active wallet
				$wallet = is_array( $options ) && ! empty( $options['wallet'] ) ? $options['wallet'] : 'MicroPayments';
						
				return self::walletTransaction( $wallet, $amount, $user_id, $entry, $ref, $ref_id, $data );
		}
	
	
	static function timeTo( $action, $expire = 60, $options = '' ) {
			// if $action was already done in last $expire, return false

			if ( ! $options ) {
				$options = self::getOptions();
			}

			$cleanNow = false;

			$ztime = time();

			$lastClean = 0;

			// saves in specific folder
			$timersPath = $options['uploadsPath'];
			if ( ! file_exists( $timersPath ) ) {
					wp_mkdir_p( $timersPath );
			}
			$timersPath .= '/_timers/';
			if ( ! file_exists( $timersPath ) ) {
					wp_mkdir_p( $timersPath );
			}

				$lastCleanFile = $timersPath . $action . '.txt';
				$filesystem    = self::filesystem();
				if ( ! $filesystem ) {
					return false;
				}

				if ( ! file_exists( $dir = dirname( $lastCleanFile ) ) ) {
						wp_mkdir_p( $dir );
				} elseif ( file_exists( $lastCleanFile ) ) {
					$lastClean = $filesystem->get_contents( $lastCleanFile );
			}

			if ( ! $lastClean ) {
				$cleanNow = true;
			} elseif ( $ztime - $lastClean > $expire ) {
				$cleanNow = true;
			}

				if ( $cleanNow ) {
					$filesystem->put_contents( $lastCleanFile, (string) $ztime, FS_CHMOD_FILE );
			}

				return $cleanNow;

		}



		static function template_redirect()
		{
			//fix rewrite rules if 404 but page exists (instead of saving permalinks manually from backend)
			if (is_404())	
			{
			global $wp_query, $wp_rewrite;
			$page_slug = $wp_query->query_vars['name'];
			if ($page_slug) 
				{ 
					
				$page = get_page_by_path($page_slug);
			    if ($page) 
			    {
				    if (self::timeTo('fix_rewrite_rules'))  //rate limit to prevent resource abuse

				    {
					    $wp_rewrite->flush_rules(true); 					    
						    wp_safe_redirect( get_permalink( $page->ID ) );
						exit();
					 }
					echo '<!-- VideoWhisper/MicroPayments template_redirect is_404 --> <h4>Page exists but rewrite rules missing. Contact site administrator to save permalinks or troubleshoot!</h4>';
			    }
			    
				}				
			}	
		}
			
	}


}


// Actions and Filters
if ( class_exists( 'VWpaidMembership' ) ) {
	PaidContent\Woo_Token_Packages::register();
	PaidContent\Commerce_Context::register();
	PaidContent\Commerce_Review::register();
	PaidContent\Library_Poster::register();
	PaidContent\Creator_Setup::boot();
	PaidContent\Creator_Storefront::boot();
	PaidContent\Frontend_Accounts::boot();
	PaidContent\Creator_Community::boot();
	PaidContent\Series::boot();
	PaidContent\Reader_State::boot();
	PaidContent\Audio_Download::boot();
	PaidContent\Recorder_Draft::boot();
	PaidContent\Creator_Media::boot();
	PaidContent\Creator_Onboarding::boot();
	PaidContent\Recorder_Recovery::boot();
	register_activation_hook( __FILE__, static function() { ( new VWpaidMembership() )->activation(); } );
	register_deactivation_hook( __FILE__, static function() { ( new VWpaidMembership() )->deactivation(); } );

	add_action( 'init', static function() { ( new VWpaidMembership() )->init(); } );
	add_action( 'plugins_loaded', static function() { ( new VWpaidMembership() )->plugins_loaded(); } );
	add_action( 'template_redirect', static function() { ( new VWpaidMembership() )->template_redirect(); } );

	add_action( 'cron_membership_update', array( 'VWpaidMembership', 'membership_update_all' ) );
	add_action( 'cron_subscriptions_process', array( 'VWpaidMembership', 'subscriptions_process' ) );
	add_action( 'cron_packages_process', array( 'VWpaidMembership', 'packages_process' ), 10, 0 );

	// Register the parent before extension submenus so WordPress derives matching page hooks.
	add_action( 'admin_menu', static function() { ( new VWpaidMembership() )->admin_menu(); }, 9 );
	add_action( 'admin_bar_menu', static function( $wp_admin_bar ) { ( new VWpaidMembership() )->admin_bar_menu( $wp_admin_bar ); }, 100 );
}

?>
