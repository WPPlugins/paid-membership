<?php
// Options & Admin Backend

namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// ini_set('display_errors', 1); //debug only

trait Options {

	// ! Admin Side

		// left menu
	function admin_menu() {

		add_menu_page( 'MicroPayments', 'MicroPayments', 'manage_options', 'paid-membership', array( 'VWpaidMembership', 'adminOptions' ), 'dashicons-awards', 83 );

		add_submenu_page( 'paid-membership', 'MicroPayments', 'Settings', 'manage_options', 'paid-membership', array( 'VWpaidMembership', 'adminOptions' ) );

		$options = get_option( 'VWpaidMembershipOptions' );

		if ( $options['downloads'] ) {
			add_submenu_page( 'paid-membership', 'MicroPayments', 'Downloads Add', 'manage_options', 'paid-membership-upload', array( 'VWpaidMembership', 'adminUpload' ) );
			add_submenu_page( 'paid-membership', 'MicroPayments', 'Downloads Import', 'manage_options', 'paid-membership-import', array( 'VWpaidMembership', 'adminImport' ) );
		}

		add_submenu_page( 'paid-membership', 'MicroPayments', 'Documentation', 'manage_options', 'paid-membership-doc', array( 'VWpaidMembership', 'adminDocs' ) );
	}

		// top bar menu w. user menu

	function admin_bar_menu( $wp_admin_bar ) {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$options = get_option( 'VWpaidMembershipOptions' );

		// plugin-install.php?s=videowhisper&tab=search&type=term

		if ( current_user_can( 'editor' ) || current_user_can( 'administrator' ) ) {

			// find VideoWhisper menu
			$nodes = $wp_admin_bar->get_nodes();
			if ( ! $nodes ) {
				$nodes = array();
			}
			$found = 0;
			foreach ( $nodes as $node ) {
				if ( $node->title == 'VideoWhisper' ) {
					$found = 1;
				}
			}

			if ( ! $found ) {
				$wp_admin_bar->add_node(
					array(
						'id'    => 'videowhisper',
						'title' => 'VideoWhisper',
						'href'  => admin_url( 'plugin-install.php?s=videowhisper&tab=search&type=term' ),
					)
				);

				// more VideoWhisper menus

				$wp_admin_bar->add_node(
					array(
						'parent' => 'videowhisper',
						'id'     => 'videowhisper-add',
						'title'  => __( 'Add Plugins', 'paid-membership' ),
						'href'   => admin_url( 'plugin-install.php?s=videowhisper&tab=search&type=term' ),
					)
				);

				$wp_admin_bar->add_node(
					array(
						'parent' => 'videowhisper',
						'id'     => 'videowhisper-contact',
						'title'  => __( 'Contact Support', 'paid-membership' ),
						'href'   => 'https://videowhisper.com/tickets_submit.php?topic=WordPress+Plugins+' . urlencode( $_SERVER['HTTP_HOST'] ),
					)
				);
			}

			$menu_id = 'videowhisper';

			$wp_admin_bar->add_node(
				array(
					'parent' => $menu_id,
					'id'     => $menu_id . '-micropayments',
					'title'  => __( 'MicroPayments', 'paid-membership' ),
					'href'   => admin_url( 'admin.php?page=paid-membership' ),
				)
			);

				$wp_admin_bar->add_node(
					array(
						'parent' => $menu_id . '-micropayments',
						'id'     => $menu_id . '-micropayments-pages',
						'title'  => __( 'Frontend Pages', 'paid-membership' ),
						'href'   => admin_url( 'admin.php?page=paid-membership&tab=pages' ),
					)
				);

			$wp_admin_bar->add_node(
				array(
					'parent' => $menu_id . '-micropayments',
					'id'     => $menu_id . '-micropayments-content',
					'title'  => __( 'Paid Content', 'paid-membership' ),
					'href'   => admin_url( 'admin.php?page=paid-membership&tab=content' ),
				)
			);

					$wp_admin_bar->add_node(
						array(
							'parent' => $menu_id . '-micropayments',
							'id'     => $menu_id . '-micropayments-packages',
							'title'  => __( 'Token Packages', 'paid-membership' ),
							'href'   => admin_url( 'admin.php?page=paid-membership&tab=packages' ),
						)
					);

					$wp_admin_bar->add_node(
						array(
							'parent' => $menu_id . '-micropayments',
							'id'     => $menu_id . '-micropayments-donations',
							'title'  => __( 'Donations Funding', 'paid-membership' ),
							'href'   => admin_url( 'admin.php?page=paid-membership&tab=donations' ),
						)
					);

				$wp_admin_bar->add_node(
					array(
						'parent' => $menu_id . '-micropayments',
						'id'     => $menu_id . '-micropayments-doc',
						'title'  => __( 'Documentation', 'paid-membership' ),
						'href'   => admin_url( 'admin.php?page=paid-membership-doc' ),
					)
				);

		}

		$current_user = wp_get_current_user();

		// show wallet page if user has a balance
		if ( $options['p_videowhisper_my_wallet'] ) {
			if ( self::balance( $current_user->ID ) ) {
				$wp_admin_bar->add_node(
					array(
						'parent' => 'my-account-with-avatar',
						'id'     => 'videowhisper_my_wallet',
						'title'  => __( 'My Wallet', 'paid-membership' ),
						'href'   => get_permalink( $options['p_videowhisper_my_wallet'] ),
					)
				);
			}
		}

	}



	function settings_link( $links ) {
		$settings_link = '<a href="admin.php?page=paid-membership">' . __( 'Settings' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}


	function adminDocs() {      ?>
<div class="wrap">
<div id="icon-options-general" class="icon32"><br></div>
	<h2>Paid Membership, Content, Downloads by VideoWhisper</h2>
</div>

<a href="https://ppvscript.com/micropayments/" class="button" > MicroPayments Plugin Homepage </a>  
<a href="<?php echo admin_url( 'admin.php?page=paid-membership' ); ?>" class="button" >Plugin Setup & Settings </a>

<p> If you find this plugin idea useful or interesting, <a href="https://profiles.wordpress.org/videowhisper/#content-plugins">leave a review</a> to help us drive more resources into further development and improvements. After posting a review, you can also <a href="https://videowhisper.com/tickets_submit.php">submit a ticket</a> with review link to VideoWhisper support, to claim a gift.</p>

<p> If you need changes, extra features or permission to remove any developer references, <a href="https://videowhisper.com/tickets_submit.php">submit a ticket</a>. </p>

	
<h3>Shortcodes</h3>

<h4>[videowhisper_my_wallet]</h4>
Shows user wallet(s) and options to buy credits/tokens. Available in a page after Setup Pages.

<h4>[videowhisper_wallet]</h4>
Shows wallet button with current balance, linking to My Wallet page.

<h4>[videowhisper_donate userid="" wallet="1"]</h4>
Show a button to allow donation for that user (by user ID). Also shows wallet button with current balance. 

<h4>[videowhisper_membership_buy]</h4>
Shows membership info and upgrade options for user. Available in a page after Setup Pages.

<h3>Content Shortcodes</h3>

<h4>[videowhisper_content_upload category="" playlist=""  owner=""  tag=""  description="" picture=""]</h4>
Plupload multi uploader, allows uploading various types of files, depeding on active options and plugins (downloads, VideoShareVOD, Picture Gallery).

<h4>[videowhisper_content_list ids="" category_id="" order_by="" perpage="" perrow="" select_category="1" select_tags="1" select_name="1" select_order="1" select_page="1" include_css="1" id=""]</h4>
Display all paid content types as configured in backed. Can include a filtered list of id numbers as csv in "id".

<h4>[videowhisper_content_edit]</h4>
Creates a page to edit content price and settings. Content id is passed by GET parameter editID.

<h4>[videowhisper_content]</h4>
Pages lists all WooCommerce products purchased by current user. For accessing paid content.


<h3>Downloads Shortcodes</h3>

		<h4>[videowhisper_downloads collections="" category_id="" order_by="" perpage="" perrow="" select_category="1" select_tags="1" select_name="1" select_order="1" select_page="1" include_css="1" id=""]</h4>
		Displays downloads list. Loads and updates by AJAX. Optional parameters: download collection name, maximum downloads per page, maximum downloads per row.
		<br>order_by: post_date / download-views / download-lastview
		<br>select attributes enable controls to select category, order, page
		<br>include_css: includes the styles (disable if already loaded once on same page)
		<br>id is used to allow multiple instances on same page (leave blank to generate)

		<h4>[videowhisper_download_upload collection="" category="" owner="" picture=""]</h4>
		Displays interface to upload downloads.
		<br>collection: If not defined owner name is used as collection for regular users. Admins with edit_users capability can write any collection name. Multiple collections can be provided as comma separated values.
		<br>category: If not define a dropdown is listed.
		<br>owner: User is default owner. Only admins with edit_users capability can use different.

	   <h4>[videowhisper_download_import path="" collection="" category="" owner=""]</h4>
		Displays interface to import downloads.
		<br>path: Path where to import from.
		<br>collection: If not defined owner name is used as collection for regular users. Admins with edit_users capability can write any collection name. Multiple collections can be provided as comma separated values.
		<br>category: If not define a dropdown is listed.
		<br>owner: User is default owner. Only admins with edit_users capability can use different.

		<h4>[videowhisper_download download="0" player="" width=""]</h4>
		Displays video player. Video post ID is required.
		<br>Player: html5/html5-mobile/strobe/strobe-rtmp/html5-hls/ blank to use settings & detection
		<br>Width: Force a fixed width in pixels (ex: 640) and height will be adjusted to maintain aspect ratio. Leave blank to use video size.

		<h4>[videowhisper_download_preview video="0"]</h4>
		Displays video preview (thumbnail) with link to download post. download post ID is required.

	<h4>[videowhisper_postdownloads post="post id"]</h4>
		Manage post associated downloads. Required: post

	<h4>[videowhisper_postdownloads_process post="" post_type=""]</h4>
		Process post associated downloads (needs to be on same page with [videowhisper_postdownloads] for that to work).

		<?php
	}


		// ! Feature Pages and Menus

	static function setupPagesList( $options = null ) {

		if ( ! $options ) {
			$options = get_option( 'VWpaidMembershipOptions' );
		}

		// shortcode pages
		 $pages = array(
			 'videowhisper_my_wallet'              => 'My Wallet',
			 'videowhisper_content_list'           => 'Content',
			 'videowhisper_content'                => 'My Content',
			 'videowhisper_content_seller'         => 'My Assets',
			 'videowhisper_content_upload'         => 'Content Upload',
			 'videowhisper_content_edit'           => 'Edit Content',
			 'videowhisper_membership_buy'         => 'Membership',
			 'videowhisper_provider_subscriptions' => 'Setup Subscriptions',
			 'videowhisper_client_subscribe'       => 'Subscribe to Author',
		 );

		 if ( $options['downloads'] ) {
			 $pages['videowhisper_downloads']       = 'Downloads';
			 $pages['videowhisper_download_upload'] = 'Add Download';

		 }

		 if ( shortcode_exists( 'videowhisper_html5recorder' ) ) {
			 $pages['videowhisper_provider_record'] = 'Add Recording';
		 }

			return $pages;
	}

	static function setupPagesContent( $options = null ) {

		if ( ! $options ) {
			$options = get_option( 'VWpaidMembershipOptions' );
		}

		if ( $options['p_videowhisper_content_seller'] ) {
			return array(
				'videowhisper_provider_record' => '[videowhisper_html5recorder exiturl="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"]',
			);
		} else {
			return array();
		}

	}


	static function setupPages() {
		$options = get_option( 'VWpaidMembershipOptions' );
		if ( $options['disableSetupPages'] ) {
			return;
		}

		$pages = self::setupPagesList();

		$noMenu = array( 'videowhisper_content_edit', 'videowhisper_client_subscribe' );

		$parents = array(
			'videowhisper_my_wallet'              => array( 'Client', 'Client Dashboard', 'Channels', 'Videos' ),
			'videowhisper_content'                => array( 'Client', 'Client Dashboard', 'Channels', 'Videos' ),
			'videowhisper_content_list'           => array( 'Webcams', 'Channels', 'Videos', 'Client', 'Client Dashboard' ),
			'videowhisper_membership_buy'         => array( 'Peformer', 'Provider', 'Performer Dashboard', 'Channels', 'Videos' ),
			'videowhisper_content_seller'         => array( 'Peformer', 'Provider', 'Performer Dashboard', 'Channels', 'Videos' ),
			'videowhisper_content_upload'         => array( 'Peformer', 'Provider', 'Performer Dashboard', 'Channels', 'Videos' ),
			'videowhisper_download_upload'        => array( 'Peformer', 'Provider', 'Performer Dashboard', 'Channels', 'Videos' ),
			'videowhisper_provider_subscriptions' => array( 'Peformer', 'Provider', 'Performer Dashboard', 'Channels', 'Videos' ),
			'videowhisper_provider_record'        => array( 'Peformer', 'Provider', 'Performer Dashboard', 'Channels', 'Videos' ),
		);

		$duplicate = array();

		// create a menu and add pages
		$menu_name   = 'VideoWhisper';
		$menu_exists = wp_get_nav_menu_object( $menu_name );

		if ( ! $menu_exists ) {
			$menu_id = wp_create_nav_menu( $menu_name );
		} else {
			$menu_id = $menu_exists->term_id;
		}

		// create pages if not created or existant
		foreach ( $pages as $key => $value ) {

			$pid = $options[ 'p_' . $key ];
			if ( $pid ) {
				$page = get_post( $pid );
			}
			if ( ! $page ) {
				$pid = 0;
			}

			// custom content (not shortcode) - updates each time as it uses previous pages in latest $options
			$content = self::setupPagesContent( $options );

			if ( ! $pid ) {
				// page exists (by shortcode title)
				global $wpdb;
				$pidE = $wpdb->get_var( "SELECT ID FROM $wpdb->posts WHERE post_name = '" . $value . "'" );

				if ( $pidE ) {
					$pid = $pidE;
				} else {

					$page                   = array();
					$page['post_type']      = 'page';
					$page['post_parent']    = 0;
					$page['post_status']    = 'publish';
					$page['post_title']     = $value;
					$page['comment_status'] = 'closed';

					if ( array_key_exists( $key, $content ) ) {
						$page['post_content'] = $content[ $key ]; // custom content
					} else {
						$page['post_content'] = '[' . $key . ']';
					}

					$pid = wp_insert_post( $page );
				}

				$options[ 'p_' . $key ] = $pid;
				$link                   = get_permalink( $pid );

				// get updated menu
				$menuItems = wp_get_nav_menu_items( $menu_id, array( 'output' => ARRAY_A ) );

				// find if menu exists, to update
				$foundID = 0;
				foreach ( $menuItems as $menuitem ) {
					if ( $menuitem->title == $value ) {
						$foundID = $menuitem->ID;
						break;
					}
				}

				if ( ! in_array( $key, $noMenu ) ) {
					if ( $menu_id ) {
						// select menu parent
						$parentID = 0;
						if ( array_key_exists( $key, $parents ) ) {
							foreach ( $parents[ $key ] as $parent ) {
								foreach ( $menuItems as $menuitem ) {
									if ( $menuitem->title == $parent ) {
										$parentID = $menuitem->ID;
										break 2;
									}
								}
							}
						}
							// update menu for page
							wp_update_nav_menu_item(
								$menu_id,
								$foundID,
								array(
									'menu-item-title'     => $value,
									'menu-item-url'       => $link,
									'menu-item-status'    => 'publish',
									'menu-item-object-id' => $pid,
									'menu-item-object'    => 'page',
									'menu-item-type'      => 'post_type',
									'menu-item-parent-id' => $parentID,
								)
							);

						// duplicate menu, only first time for main menu
						if ( ! $foundID ) {
							if ( ! $parentID ) {
								if ( intval( $updateID ) ) {
									if ( in_array( $key, $duplicate ) ) {
										wp_update_nav_menu_item(
											$menu_id,
											0,
											array(
												'menu-item-title'  => $value,
												'menu-item-url'    => $link,
												'menu-item-status' => 'publish',
												'menu-item-object-id' => $pid,
												'menu-item-object' => 'page',
												'menu-item-type'   => 'post_type',
												'menu-item-parent-id' => $updateID,
											)
										);
									}
								}
							}
						}
					}
				}
			}
		}

		update_option( 'VWpaidMembershipOptions', $options );
	}


		// ! Options

	static function extensions_download() {
		 // allowed file extensions
		$options = self::getOptions();

		if ( $options['download_extensions'] ) {
			$extensions = explode( ',', $options['download_extensions'] );

			if ( is_array( $extensions ) ) {
				foreach ( $extensions as $key => $value ) {
					$extensions[ $key ] = trim( $value );
				}
				return $extensions;
			}
		}

		return array();
	}


	function adminOptionsDefault() {
		$upload_dir = wp_upload_dir();
		$root_url   = plugins_url();
		$root_ajax  = admin_url( 'admin-ajax.php?action=vmls&task=' );

		return array(

			'tiersMax'            => 3,
			'subscriptionRatio'   => 0.8,

			'donationMin'         => '1',
			'donationMax'         => '31',
			'donationDefault'     => '5',
			'donationStep'        => '2',

			'currency'            => 'tk$',
			'currencyLong'        => 'tokens',

			'jquery_theme'        => 'base',
			'interfaceClass'      => '',
			'userName'            => 'user_nicename',

			'downloads'           => '',
			'download_extensions' => 'pdf,doc,docx,odt,rtf,tex,txt,ppt,pptx,key,odp,xls,xlsx,csv,sql,zip,tar,gz,rar,psd,ttf,otf,fon,fnt',
			'custom_post'         => 'download',
			'custom_taxonomy'     => 'collection',

			'rateStarReview'      => '1',

			'editContent'         => 'all',

			'vwls_collection'     => '1',

			'importPath'          => '/home/[your-account]/public_html/streams/',
			'importClean'         => '45',
			'deleteOnImport'      => '1',

			'vwls_channel'        => '1',

			'postTemplate'        => '+plugin',
			'taxonomyTemplate'    => '+plugin',

			'pictureWidth'        => '',

			'thumbWidth'          => '256',
			'thumbHeight'         => '256',

			'perPage'             => '8',
			'perPageContent'      => '8',

			'shareList'           => 'Super Admin, Administrator, Editor, Author, Contributor',
			'publishList'         => 'Super Admin, Administrator, Editor, Author',

			'role_collection'     => '1',

			'watchList'           => 'Super Admin, Administrator, Editor, Author, Contributor, Subscriber, Guest',
			'accessDenied'        => '<h3>Access Denied</h3>
<p>#info#</p>',

			'uploadsPath'         => $upload_dir['basedir'] . '/vw_downloads',

			'wallet'              => 'WooWallet',
			'walletMulti'         => '2',

			'freeRole'            => 'subscriber',
			'memberships'         => unserialize( 'a:3:{i:0;a:5:{s:5:"label";s:5:"Basic";s:4:"role";s:5:"Basic";s:5:"price";s:1:"8";s:6:"expire";s:2:"30";s:9:"recurring";s:1:"1";}i:1;a:5:{s:5:"label";s:8:"Standard";s:4:"role";s:8:"Standard";s:5:"price";s:2:"10";s:6:"expire";s:2:"30";s:9:"recurring";s:1:"1";}i:2;a:5:{s:5:"label";s:7:"Premium";s:4:"role";s:7:"Premium";s:5:"price";s:2:"12";s:6:"expire";s:2:"30";s:9:"recurring";s:1:"1";}}' ),

			'disableSetupPages'   => '0',
			'paid_handler'        => 'woocommerce',
			'postTypesRoles'      => 'page, post, channel, webcam, conference, presentation, videochat, video, picture, download, room',
			'postTypesPaid'       => 'post, channel, webcam, conference, presentation, videochat, video, picture, download, room',
			'postTypesEdit'       => 'post, channel, conference, presentation, videochat, video, picture, download, room',
			'postTypesDonate'     => 'post, channel, conference, presentation, videochat, video, picture, download, room',

			'loginMessage'        => 'Upgrading membership is only available for existing users. Please <a class="ui button" href="' . wp_registration_url() . ' ">register</a> or <a class="ui button" href="' . wp_login_url() . ' ">login</a>!',
			'visitorMessage'      => 'This content is only available for registered members.',
			'roleMessage'         => 'This content is not available for your current membership.',
			'paidMessage'         => 'This content is available after purchase.',
			'customCSS'           => '
<style type="text/css">
<!--
.paid_membership_listing
{
padding: 5px;
margin: 5px;
border: solid 1px #AAA;
}


-->
</style>',
			'downloadsCSS'        => '
<style type="text/css">
<!--

			.videowhisperDownload
{
position: relative;
display:inline-block;

border:1px solid #aaa;
background-color:#777;
padding: 0px;
margin: 2px;

width: 256;
height: 256;
}

.videowhisperDownload:hover {
	border:1px solid #fff;
}

.videowhisperDownload IMG
{
padding: 0px;
margin: 0px;
border: 0px;
}

.videowhisperDownloadTitle
{
position: absolute;
top:0px;
left:0px;
margin:8px;
font-size: 14px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperDownloadEdit
{
position: absolute;
top:34px;
right:0px;
margin:8px;
font-size: 11px;
color: #FFF;
text-shadow:1px 1px 1px #333;
background: rgba(0, 100, 255, 0.7);
padding: 3px;
border-radius: 3px;
}

.videowhisperDownloadDuration
{
position: absolute;
bottom:5px;
left:0px;
margin:8px;
font-size: 14px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperDownloadDate
{
position: absolute;
bottom:5px;
right:0px;
margin: 8px;
font-size: 11px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperDownloadViews
{
position: absolute;
bottom:16px;
right:0px;
margin: 8px;
font-size: 10px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperDownloadRating
{
position: absolute;
bottom: 5px;
left:5px;
font-size: 15px;
color: #FFF;
text-shadow:1px 1px 1px #333;
z-index: 10;
}
-->
</style>			',

			'contentCSS'          => '
<style type="text/css">
<!--

.videowhisperContent
{
position: relative;
display:inline-block;

border:1px solid #aaa;
background-color:#777;
padding: 0px;
margin: 2px;

width: 256px;
height: 256px;
overflow:hidden;
}

.videowhisperContent:hover {
border:1px solid #fff;
}

.videowhisperContent IMG
{
display: block;
padding: 0px;
margin: 0px;
border: 0px;
min-width: 265px;
min-height: 265px;
width: auto;
height: auto;
}

.videowhisperContentTitle
{
position: absolute;
top:0px;
left:0px;
margin:8px;
font-size: 14px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperContentType
{
position: absolute;
top:20px;
left:0px;
margin:8px;
font-size: 12px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperContentSubscription
{
position: absolute;
top:10px;
right:0px;
margin:2px;
font-size: 11px;
}

.videowhisperContentPrice
{
position: absolute;
top:35px;
right:0px;
margin:2px;
font-size: 11px;
}


.videowhisperContentEdit
{
position: absolute;
top:50px;
left:0px;
margin:8px;
font-size: 11px;
color: #FFF;
text-shadow:1px 1px 1px #333;
background: rgba(0, 100, 255, 0.7);
padding: 3px;
border-radius: 3px;
}

.videowhisperContentDuration
{
position: absolute;
bottom:5px;
left:0px;
margin:8px;
font-size: 14px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperContentDate
{
position: absolute;
bottom:5px;
right:0px;
margin: 8px;
font-size: 11px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperContentViews
{
position: absolute;
bottom:16px;
right:0px;
margin: 8px;
font-size: 10px;
color: #FFF;
text-shadow:1px 1px 1px #333;
}

.videowhisperContentRating
{
position: absolute;
bottom: 5px;
left:5px;
font-size: 15px;
color: #FFF;
text-shadow:1px 1px 1px #333;
z-index: 10;
}
-->
</style>			
',
			'videowhisper'        => 1,

		);

	}


	function getOptions() {
		 $options = get_option( 'VWpaidMembershipOptions' );
		if ( ! $options ) {
			$options = self::adminOptionsDefault();
		}

		return $options;
	}


	function getAdminOptions() {

		$adminOptions = self::adminOptionsDefault();

		$options = get_option( 'VWpaidMembershipOptions' );
		if ( ! empty( $options ) ) {
			foreach ( $options as $key => $option ) {
				$adminOptions[ $key ] = $option;
			}
		}

		update_option( 'VWpaidMembershipOptions', $adminOptions );
		return $adminOptions;
	}



	function adminOptions() {
		$options        = self::getAdminOptions();
		$optionsDefault = self::adminOptionsDefault();

		if ( isset( $_POST ) ) {
			if ( ! empty( $_POST ) ) {
				$nonce = $_REQUEST['_wpnonce'];
				if ( ! wp_verify_nonce( $nonce, 'vwsec' ) ) {
					echo 'Invalid nonce!';
					exit;
				}

				foreach ( $options as $key => $value ) {
					if ( isset( $_POST[ $key ] ) ) {
						$options[ $key ] = trim( sanitize_textarea_field( $_POST[ $key ] ) );
					}
				}
				update_option( 'VWpaidMembershipOptions', $options );

			}
		}

		// self::setupPages();

		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'overview';

		?>
<div class="wrap">
<div id="icon-options-general" class="icon32"><br></div>
<h2>MicroPayments - Paid Membership, Content, Downloads by VideoWhisper</h2>
</div>

<nav class="nav-tab-wrapper wp-clearfix" aria-label="Secondary menu">
	<a href="admin.php?page=paid-membership&tab=overview" class="nav-tab <?php echo $active_tab == 'overview' ? 'nav-tab-active' : ''; ?>">Overview</a>
	<a href="admin.php?page=paid-membership&tab=integration" class="nav-tab <?php echo $active_tab == 'integration' ? 'nav-tab-active' : ''; ?>">Content Integration</a>

	<a href="admin.php?page=paid-membership&tab=pages" class="nav-tab <?php echo $active_tab == 'pages' ? 'nav-tab-active' : ''; ?>">Setup Pages</a>

	<a href="admin.php?page=paid-membership&tab=appearance" class="nav-tab <?php echo $active_tab == 'appearance' ? 'nav-tab-active' : ''; ?>">Appearance</a>

	
	<a href="admin.php?page=paid-membership&tab=billing" class="nav-tab <?php echo $active_tab == 'billing' ? 'nav-tab-active' : ''; ?>">Billing Wallets</a>
	<a href="admin.php?page=paid-membership&tab=packages" class="nav-tab <?php echo $active_tab == 'packages' ? 'nav-tab-active' : ''; ?>">Token Packages</a>


	<a href="admin.php?page=paid-membership&tab=content" class="nav-tab <?php echo $active_tab == 'content' ? 'nav-tab-active' : ''; ?>">Paid Content</a>
	
	<a href="admin.php?page=paid-membership&tab=donations" class="nav-tab <?php echo $active_tab == 'donations' ? 'nav-tab-active' : ''; ?>">Donations & CrowdFunding</a>
	<a href="admin.php?page=paid-membership&tab=subscriptions" class="nav-tab <?php echo $active_tab == 'subscriptions' ? 'nav-tab-active' : ''; ?>">Author Subscriptions</a>

	
	<a href="admin.php?page=paid-membership&tab=content-membership" class="nav-tab <?php echo $active_tab == 'content-membership' ? 'nav-tab-active' : ''; ?>">Content by Membership</a>	
	
	<a href="admin.php?page=paid-membership&tab=import" class="nav-tab <?php echo $active_tab == 'import' ? 'nav-tab-active' : ''; ?>">Import/Export Options</a>

	<a href="admin.php?page=paid-membership&tab=settings" class="nav-tab <?php echo $active_tab == 'settings' ? 'nav-tab-active' : ''; ?>">Site Membership Settings</a>
	<a href="admin.php?page=paid-membership&tab=membership" class="nav-tab <?php echo $active_tab == 'membership' ? 'nav-tab-active' : ''; ?>">Site Membership Levels</a>
	<a href="admin.php?page=paid-membership&tab=users" class="nav-tab <?php echo $active_tab == 'users' ? 'nav-tab-active' : ''; ?>">Site Membership Users</a>

		<a href="admin.php?page=paid-membership&tab=downloads" class="nav-tab <?php echo $active_tab == 'downloads' ? 'nav-tab-active' : ''; ?>">Downloads</a>
		<a href="admin.php?page=paid-membership&tab=share" class="nav-tab <?php echo $active_tab == 'share' ? 'nav-tab-active' : ''; ?>">Downloads Share</a>
		<a href="admin.php?page=paid-membership&tab=access" class="nav-tab <?php echo $active_tab == 'access' ? 'nav-tab-active' : ''; ?>">Downloads Access</a>

</nav>

<form method="post" action="<?php echo wp_nonce_url( 'admin.php?page=paid-membership&tab=' . esc_attr( $active_tab ), 'vwsec' ); ?>">
		<?php

		switch ( $active_tab ) {

			case 'integration':
				$hideSubmit = 1;
				?>
<h3>Content Integration</h3>
This plugin can generically manage custom posts as <a href="admin.php?page=paid-membership&tab=content">configured</a>. Additionally, can provide advanced integration for some content types implement by specific <a href="plugin-install.php?s=videowhisper&tab=search&type=term">VideoWhisper plugins</a>.

<h4>Video Share VOD</h4>
<a target="_plugin" href="https://videosharevod.com/">VideoShareVOD Plugin</a> enables uploading, converting and managing videos. 
				<?php
				if ( is_plugin_active( 'video-share-vod/video-share-vod.php' ) ) {
					echo 'Detected:  <a href="admin.php?page=video-share">Configure</a> | <a href="https://videosharevod.com/features/quick-start-tutorial/">Tutorial</a>';
				} else {
					echo 'Not detected. Please install and activate <a target="_videosharevod" href="https://wordpress.org/plugins/video-share-vod/">VideoShareVOD Plugin</a> from <a href="plugin-install.php?s=videowhisper&tab=search&type=term">Plugins > Add New</a>!';
				}
				?>

<h4>Webcam Recorder</h4>
				<?php
				if ( is_plugin_active( 'video-posts-webcam-recorder/videoposts.php' ) ) {
					echo 'Detected:  <a href="admin.php?page=recorder">Configure</a>';
				} else {
					echo 'Not detected. Please install and activate <a target="_videosharevod" href="https://wordpress.org/plugins/video-posts-webcam-recorder/">Webcam Recorder Plugin</a> from <a href="plugin-install.php?s=videowhisper&tab=search&type=term">Plugins > Add New</a>!';
				}
				?>


				<?php

				break;

			case 'packages':
				$hideSubmit = 1;
				?>
<h3>Token Packages</h3>

Add custom token packages as WooCommerce products. When buying the product, user gets the custom amount of tokens. This enables custom exchange ratios, volume discounts, other offers.

				<?php
				// add new tokens package
				if ( isset( $_POST['package_name'] ) ) {
					if ( $_POST['package_name'] !='' ) {
										 $product = array();

							$product['post_title']   = sanitize_text_field( $_POST['package_name'] );
							$product['post_author']  = get_current_user_id();
							$product['post_content'] = sanitize_textarea_field( $_POST['package_description'] );
							$product['post_excerpt'] = wp_trim_excerpt( sanitize_textarea_field( $_POST['package_description'] ) );
							$product['post_type']    = 'product';
							$product['post_status']  = 'publish';

							$product_id = wp_insert_post( $product );

						if ( $product_id ) {
							update_post_meta( $product_id, 'micropayments_tokens', floatval( $_POST['package_tokens'] ) );
							update_post_meta( $product_id, '_price', floatval( $_POST['package_price'] ) );
							update_post_meta( $product_id, '_regular_price', floatval( $_POST['package_price'] ) );

							wp_set_object_terms( $product_id, 'simple', 'product_type' );
							update_post_meta( $product_id, '_visibility', 'visible' );
							update_post_meta( $product_id, '_stock_status', 'instock' );
							update_post_meta( $product_id, '_virtual', 'yes' );
							update_post_meta( $product_id, '_purchase_note', '' );

							update_post_meta( $product_id, '_sku', 'micropayments_tokens' );
							update_post_meta( $product_id, '_product_attributes', array() );
							update_post_meta( $product_id, '_sold_individually', '' );
							update_post_meta( $product_id, '_manage_stock', 'no' );
							update_post_meta( $product_id, '_backorders', 'no' );
						}
					}
				}
				?>
<h3>Add New Token Package</h3>

<h4>Name</h4>
<input name="package_name" type="text" id="package_name" size="64" maxlength="128" value=""/>

<h4>Description (optional)</h4>
<textarea name="package_description" id="package_description" cols="100" rows="2"></textarea>

<h4>Tokens</h4>
<input name="package_tokens" type="text" id="package_tokens" size="6" maxlength="10" value="10"/><?php echo esc_html( $options['currency'] ); ?>

<h4>Price</h4>
<input name="package_price" type="text" id="package_price" size="6" maxlength="10" value="10"/>

				<?php
				submit_button( __( 'Add Package', 'paid-membership' ) );

				?>

<h3>Packages</h3>
				<?php

				$packages = get_posts(
					array(
						'numberposts' => -1,
						'meta_query'  => array(
							array(
								'key'     => 'micropayments_tokens',
								'compare' => 'EXISTS',
							),
						),
						'post_type'   => 'product',
						'post_status' => 'publish',
					)
				);

				if ( ! $packages ) {
					echo 'No token packages published, yet.';
				} else {
					foreach ( $packages as $package ) {
										echo '<a class="secondary button" href="' . get_permalink( intval( $package->ID ) ) . '">' . esc_html( $package->post_title ) . '</a> ';
										echo '<a href="post.php?action=edit&post=' . esc_html( $package->ID ) . '"><span class="dashicons dashicons-edit"></span></a> ';
										echo esc_html( get_post_meta( intval( $package->ID ) ), 'micropayments_tokens', true ) . esc_html( $options['currency'] );
										echo ' = ' . esc_html( get_post_meta( intval( $package->ID ) ), '_price', true );
										echo '<br>';
					}
				}
				?>
*<span class="dashicons dashicons-edit"></span> When editing a product, enable Screen Options > Custom Fields checkbox to be able to edit "micropayments_tokens" field.

<h4>Process Packages</h4>
				<?php
				echo esc_html( self::packages_process() );

				break;

			case 'subscriptions':
				?>
<h3>Author Subscriptions</h3>		
Authors can setup subscriptions and content that can be accessed with these subscriptions. <a href="admin.php?page=paid-membership&tab=pages">Setup Pages</a> to enable: <a href="<?php echo get_permalink( $options['p_videowhisper_provider_subscriptions'] ); ?>">Setup Subscriptions</a>, <a href="<?php echo get_permalink( intval( $options['p_videowhisper_content_seller'] ) ); ?>">My Assets</a> for sellers to assign content to tiers.

<h4>Maximum Tiers</h4>
<input name="tiersMax" type="text" id="tiersMax" size="5" maxlength="10" value="<?php echo esc_attr( $options['tiersMax'] ); ?>"/>
<br>Maximum subscription tiers an author can setup.

<h4>Author Subscription Earnings Ratio</h4>
<input name="subscriptionRatio" type="text" id="subscriptionRatio" size="5" maxlength="10" value="<?php echo esc_attr( $options['subscriptionRatio'] ); ?>"/>
<br>Ratio author gets from subscription payments (between 0 and 1.0). Remaining amount is site profit as spent by client and not being given to author.
<br>Example: Set 0.8 if you want author to get 80% from client payment. 

<h4>Process Subscriptions</h4>
Subscriptions are processed by WP cron, daily and each time when accessing this section, with output.
<br>
				<?php

				echo esc_html( self::subscriptions_process() );

				break;

			case 'overview':
				$hideSubmit = 1;

				?>
<h3>Overview</h3>
<strong>MicroPayments - Paid Author Subscriptions, Content, Downloads, Membership</strong>: Sell subscription to author content, membership, content access or downloads with micropayments. Reduce billing fees, processing time and friction with micropayments using virtual wallet credits/tokens. Authors can accept donations, setup donation goals, crowdfunding for each content item. Credits/tokens can be purchased with real money using TeraWallet for WooCommerce or MyCred - multiple billing gateways supported. Control access to content (including custom posts) by site membership, author subscription. Sell digital assets (videos, pictures, documents, custom posts) as WooCommerce products. Upload files for membership/paid downloads from dedicated frontend pages. Micropayments allows users to do low value transactions from site wallet, without using a billing site each time. Increase user spending with easy instant payments, low friction, low billing fees, deposits on site. Leave a review if you find this free plugin idea useful and would like more updates!  <a href='https://wordpress.org/support/plugin/paid-membership/reviews/#new-post'>Review Plugin</a> |  <a href='https://ppvscript.com/micropayments/'>Plugin Homepage</a> | <a href='https://videowhisper.com/tickets_submit.php?topic=paid-membership'>Contact Developers</a>

<br><br>To use these features:
<br><a class="button secondary" href="admin.php?page=paid-membership&tab=pages">Setup MicroPayments Pages</a>
<br><a class="button secondary" href="admin.php?page=paid-membership&tab=billing">Setup Billing Wallets</a>

<p>If you find this plugin idea useful or interesting, <a href="https://profiles.wordpress.org/videowhisper/#content-plugins">leave a review</a> to help us drive more resources into further development and improvements. After posting a review, you can also <a href="https://videowhisper.com/tickets_submit.php">submit a ticket</a> with review link to VideoWhisper support, to claim a gift.</p>

<p>Plugin is free to use and developed, improved by VideoWhisper and customer funding.
VideoWhisper clients (that have a full mode license and/or active hosting) also have permission to remove developer notices, attribution. <a href="https://videowhisper.com/tickets_submit.php?topic=MicroPayments+Attribution">Ask How</a></p>


<h3>Turnkey Feature Plugins</h3>
<ul>
	<LI><a href="https://paidvideochat.com">Paid Videochat</a> Run a turnkey pay per minute videochat site where performers can archive live shows or upload videos for their fans.</LI>
	<LI><a href="https://broadcastlivevideo.com">Broadcast Live Video</a> Broadcast live video channels from webcam, IP cameras, desktop/mobile encoder apps. Archive these videos, import and publish on site.</LI>
	<LI><a href="https://wordpress.org/plugins/video-share-vod/">Video Share VOD</a> Video sharing site.</LI>
<LI><a href="https://wordpress.org/plugins/picture-gallery/">Picture Gallery</a> Picture sharing site.</LI>

	 <li><a href="https://woocommerce.com/?aff=18336&amp;cid=2828082">WooCommerce</a> : <em>ecommerce</em> platform</li>
	 <li><a href="https://buddypress.org/">BuddyPress</a> : <em>community</em> (member profiles, activity streams, user groups, messaging)</li>
	 <li><a href="https://www.buddyboss.com/platform/">BuddyBoss</a> : <em>BuddyPress fork</em>, available as free platform and premium Pro</li> 	
	 <li><a href="https://woocommerce.com/products/sensei/?aff=18336&amp;cid=2828082">Sensei LMS</a> : <em>learning</em> management system</li>
	 <li><a href="https://bbpress.org/">bbPress</a>: clean discussion <em>forums</em></li>
</ul>

<h3>Feature Integration Plugins (Recommended)</h3>
<UL>
<li><a href="https://wordpress.org/plugins/rate-star-review/" title="Rate Star Review - AJAX Reviews for Content with Star Ratings">Rate Star Review – AJAX Reviews for Content with Star Ratings</a> plugin, integrated for content reviews and ratings.</li>
<li><a href="https://wordpress.org/plugins/mycred/">myCRED</a> and/or <a href="https://wordpress.org/plugins/woo-wallet/">WooCommerce TeraWallet</a>, integrated for tips.  Configure as described in Tips settings tab.</li>
</UL>

<h3>Premium Plugins / Addons</h3>
<ul>
	<LI><a href="http://themeforest.net/popular_item/by_category?category=wordpress&ref=videowhisper">Premium Themes</a> Professional WordPress themes.</LI>
	<LI><a href="https://woocommerce.com/products/woocommerce-memberships/?aff=18336&amp;cid=2828082">WooCommerce Memberships</a> Setup paid membership as products. Leveraged with Subscriptions plugin allows membership subscriptions.</LI>

	<LI><a href="https://woocommerce.com/products/woocommerce-subscriptions/?aff=18336&amp;cid=2828082">WooCommerce Subscriptions</a> Setup subscription products, content. Leverages Membership plugin to setup membership subscriptions.</LI>

<li><a href="https://woocommerce.com/products/woocommerce-bookings/?aff=18336&amp;cid=2828082">WooCommerce Bookings</a> Setup booking products with calendar, <a href="https://woocommerce.com/products/bookings-availability/?aff=18336&amp;cid=2828082">availability</a>, <a href="https://woocommerce.com/products/woocommerce-deposits/?aff=18336&amp;cid=2828082">booking deposits</a>, confirmations for 1 on 1 or group bookings. Include performer room link.</li>

	<LI><a href="https://woocommerce.com/products/follow-up-emails/?aff=18336&amp;cid=2828082">WooCommerce Follow Up</a> Follow Up by emails and twitter automatically, drip campaigns.</LI>

		<LI><a href="https://woocommerce.com/products/product-vendors/?aff=18336&amp;cid=2828082">WooCommerce Product Vendors</a> Allow multiple vendors to sell via your site and in return take a commission on sales. Leverage with <a href="https://woocommerce.com/products/woocommerce-product-reviews-pro/?aff=18336&amp;cid=2828082">Product Reviews Pro</a>.</LI>


	<LI><a href="https://updraftplus.com/?afref=924">Updraft Plus</a> Automated WordPress backup plugin. Free for local storage. For production sites external backups are recommended (premium).</LI>
</ul>

<h3>VideoWhisper</h3>
VideoWhisper provides WordPress plugin development, hosting, software and hosting for live video streaming, conferencing and VOD sites.
Contact for consultation, clarifications, suggestions or custom development evaluation.
<br>

<a class="button" href='https://videowhisper.com/tickets_submit.php?topic=MicroPayments+WordPress+Plugin'>Contact Technical Support</a>
				<?php

				break;

			case 'import':
				?>
<h3><?php _e( 'Import Options', 'paid-membership' ); ?></h3>
Import/Export plugin settings and options.
				<?php
				if ( $importConfig = sanitize_textarea_field( $_POST['importConfig'] ) ) {
					echo '<br>Importing: ';
					$optionsImport = parse_ini_string( stripslashes( $importConfig ), false );

					foreach ( $optionsImport as $key => $value ) {
						echo '<br> - ' . esc_html( $key ) . '  =  ' . esc_html( $value );
						$options[ $key ] = sanitize_text_field( $value );
					}
					update_option( 'VWpaidMembershipOptions', $options );
				}
				?>
<h4>Import Plugin Settings</h4>
<textarea name="importConfig" id="importConfig" cols="120" rows="12"></textarea>
<br>Quick fill settings as option = "value".

<h4>Export Current Plugin Settings</h4>
<textarea readonly cols="120" rows="12">[Plugin Settings]
				<?php
				foreach ( $options as $key => $value ) {
					if ( ! strstr( $key, 'videowhisper' ) ) {
						if ( ! is_array( $value ) ) {
							echo "\n" . esc_html( $key ) . ' = ' . '"' . esc_html( htmlentities( stripslashes( $value ) ) ) . '"';
						} else {
							echo "\n" . esc_html( $key ) . ' = ' . '"' . esc_html( htmlentities( stripslashes( serialize( $value ) ) ) );
						}
					}
				}
				?>
			</textarea>

<h4>Export Default Plugin Settings</h4>
<textarea readonly cols="120" rows="10">[Plugin Settings]
				<?php
				foreach ( $optionsDefault as $key => $value ) {
					if ( ! strstr( $key, 'videowhisper' ) ) {
								echo esc_html( "\n$key = " . '"' . htmlentities( stripslashes( $value ) ) . '"' );
					}
				}
				?>
			</textarea>

<h5>Warning: Saving will set settings provided in Import Plugin Settings box.</h5>
				<?php
				break;

			case 'pages':
				?>
<h3><?php _e( 'Setup Pages', 'paid-membership' ); ?></h3>
				<?php
				if ( isset($_POST['submit']) ) {
					echo '<p>Saving pages setup.</p>';
					self::setupPages();
				}

				submit_button( __( 'Update Pages', 'live-streaming' ) );
				?>

<h4>Setup Pages</h4>
<select name="disableSetupPages" id="disableSetupPages">
  <option value="0" <?php echo $options['disableSetupPages'] ? '' : 'selected'; ?>>Yes</option>
  <option value="1" <?php echo $options['disableSetupPages'] ? 'selected' : ''; ?>>No</option>
</select>
<br>Create pages for main functionality. Also creates a menu with these pages (VideoWhisper) that can be added to themes. If you delete the pages this option recreates these if not disabled.


<h3>Feature Pages</h3>
				<?php

				$pages = self::setupPagesList();

				// get all pages
				$args   = array(
					'sort_order'   => 'asc',
					'sort_column'  => 'post_title',
					'hierarchical' => 1,
					'post_type'    => 'page',
				);
				$sPages = get_pages( $args );

				foreach ( $pages as $shortcode => $title ) {
					$pid = sanitize_text_field( $options[ 'p_' . $shortcode ] );
					if ( $pid != '' ) {

						echo '<h4>' . esc_html( $title ) . '</h4>';
						echo '<select name="p_' . esc_attr( $shortcode ) . '" id="p_' . esc_attr( $shortcode ) . '">';
						echo '<option value="0">Undefined: Reset</option>';
						foreach ( $sPages as $sPage ) {
							echo '<option value="' . esc_attr( $sPage->ID ) . '" ' . ( ( $pid == $sPage->ID ) ? 'selected' : '' ) . '>' . esc_attr( $sPage->ID ) . '. ' . esc_html( $sPage->post_title ) . ' - ' . esc_html( $sPage->post_status ) . '</option>' . "\r\n";
						}
						echo '</select><br>';
						if ( $pid ) {
							echo '<a href="' . get_permalink( $pid ) . '">view</a> | ';
						}
						if ( $pid ) {
							echo '<a href="post.php?post=' . esc_attr( $pid ) . '&action=edit">edit</a> | ';
						}
						echo 'Default content: [' . esc_html( $shortcode ) . ']';

					}
				}

				echo '<h3>MicroPayments Frontend Feature Pages</h3>';

				$noMenu = array( 'videowhisper_content_edit', 'videowhisper_client_subscribe' );

				foreach ( $pages as $shortcode => $title ) {
					if ( ! in_array( $shortcode, $noMenu ) ) {
							$pid = sanitize_text_field( $options[ 'p_' . $shortcode ] );
						if ( $pid ) {
							$url = get_permalink( $pid );
							echo '<p> - ' . esc_html( $title ) . ':<br>';
							echo '<a href="' . esc_attr( $url ) . '">' . esc_html( $url ) . '</a></p>';

						}
					}
				}

				break;

			case 'appearance':
				?>
<h4>Interface Class(es)</h4>
<input name="interfaceClass" type="text" id="interfaceClass" size="30" maxlength="128" value="<?php echo esc_attr( $options['interfaceClass'] ); ?>"/>
<br>Extra class to apply to interface (using Semantic UI). Use inverted when theme uses a dark mode (a dark background with white text) or for contrast. Ex: inverted
<br>Some common Semantic UI classes: inverted = dark mode or contrast, basic = no formatting, secondary/tertiary = greys, red/orange/yellow/olive/green/teal/blue/violet/purple/pink/brown/grey/black = colors . Multiple classes can be combined, divided by space. Ex: inverted, basic pink, secondary green, secondary


<h4>Plupload jQuery UI Theme</h4>

<select name="jquery_theme" id="jquery_theme">
				<?php
				$themes = array( 'base', 'black-tie', 'blitzer', 'cupertino', 'dark-hive', 'dot-luv', 'eggplant', 'excite-bike', 'flick', 'hot-sneaks', 'humanity', 'le-frog', 'mint-choc', 'overcast', 'pepper-grinder', 'redmond', 'smoothness', 'south-street', 'start', 'sunny', 'swanky-purse', 'trontastic', 'ui-darkness', 'ui-lightness', 'vader' );

				foreach ( $themes as $theme ) {
					echo '<option value="' . esc_attr( $theme ) . '"' . ( $options['jquery_theme'] == $theme ? 'selected' : '' ) . '>' . esc_html( $theme ) . '</option>';
				}

				?>
</select>
<br>To preview default jQuery UI themes, see Gallery in <a href="https://jqueryui.com/themeroller/">jQuery UI ThemeRoller</a>.



				<?php

				break;

			case 'downloads':
				$options['custom_post']     = preg_replace( '/[^\da-z]/i', '', strtolower( $options['custom_post'] ) );
				$options['custom_taxonomy'] = preg_replace( '/[^\da-z]/i', '', strtolower( $options['custom_taxonomy'] ) );

				?>
<h3><?php _e( 'Downloads', 'paid-membership' ); ?></h3>
Enable downloads: uploading content (files) that can be accessed by membership or sold.

<h4>Downloads</h4>
<select name="downloads" id="downloads">
  <option value="0" <?php echo ( ! $options['downloads'] ? 'selected' : '' ); ?>>Disabled</option>
  <option value="1" <?php echo ( $options['downloads'] ? 'selected' : '' ); ?>>Enabled</option>
</select>

<h4>Extensions Allowed</h4>
<textarea name="download_extensions" id="download_extensions" cols="100" rows="3"><?php echo esc_textarea( $options['download_extensions'] ); ?></textarea>
<br>Depending on server configuration, allowing frontend users to upload files can result in security risks. Do not allow script extensions like php.
<br>Default: <?php echo esc_html( $optionsDefault['download_extensions'] ); ?>

<h4>Download Post Name</h4>
<input name="custom_post" type="text" id="custom_post" size="12" maxlength="32" value="<?php echo esc_attr( $options['custom_post'] ); ?>"/>
<br>Custom post name for downloads (only alphanumeric, lower case). Will be used for download urls. Ex: download
<br><a href="options-permalink.php">Save permalinks</a> to activate new url scheme.
<br>Warning: Changing post type name at runtime will hide previously added items. Previous posts will only show when their post type name is restored.

<h4>Download Post Taxonomy Name</h4>
<input name="custom_taxonomy" type="text" id="custom_taxonomy" size="12" maxlength="32" value="<?php echo esc_attr( $options['custom_taxonomy'] ); ?>"/>
<br>Special taxonomy for organising downloads. Ex: collection


<h4>Download Post Template Filename</h4>
<input name="postTemplate" type="text" id="postTemplate" size="20" maxlength="64" value="<?php echo esc_attr( $options['postTemplate'] ); ?>"/>
<br>Template file located in current theme folder, that should be used to render webcam post page. Ex: page.php, single.php
				<?php
				if ( $options['postTemplate'] != '+plugin' ) {
					$single_template = get_template_directory() . '/' . sanitize_text_field( $options['postTemplate'] );
					echo '<br>' . esc_html( $single_template ) . ' : ';
					if ( file_exists( $single_template ) ) {
						echo 'Found.';
					} else {
						echo 'Not Found! Use another theme file!';
					}
				}
				?>
<br>Set "+plugin" to use a template provided by this plugin, instead of theme templates.


<h4>Collection Template Filename</h4>
<input name="taxonomyTemplate" type="text" id="taxonomyTemplate" size="20" maxlength="64" value="<?php echo esc_attr( $options['taxonomyTemplate'] ); ?>"/>
<br>Template file located in current theme folder, that should be used to render collection post page. Ex: page.php, single.php
				<?php
				if ( $options['postTemplate'] != '+plugin' ) {
					$single_template = get_template_directory() . '/' . sanitize_text_field( $options['taxonomyTemplate'] );
					echo '<br>' . esc_html( $single_template ) . ' : ';
					if ( file_exists( $single_template ) ) {
						echo 'Found.';
					} else {
						echo 'Not Found! Use another theme file!';
					}
				}

				$current_user = wp_get_current_user();
				?>
<br>Set "+plugin" to use a template provided by this plugin, instead of theme templates.

<h4>Username</h4>
<select name="userName" id="userName">
  <option value="display_name" <?php echo $options['userName'] == 'display_name' ? 'selected' : ''; ?>>Display Name (<?php echo esc_html( $current_user->display_name ); ?>)</option>
  <option value="user_login" <?php echo $options['userName'] == 'user_login' ? 'selected' : ''; ?>>Login (<?php echo esc_html( $current_user->user_login ); ?>)</option>
  <option value="user_nicename" <?php echo $options['userName'] == 'user_nicename' ? 'selected' : ''; ?>>Nicename (<?php echo esc_html( $current_user->user_nicename ); ?>)</option>
  <option value="ID" <?php echo $options['userName'] == 'ID' ? 'selected' : ''; ?>>ID (<?php echo esc_html( $current_user->ID ); ?>)</option>
</select>
<br>Used for default user collection. Your username with current settings:
				<?php
				$userName = sanitize_text_field( $options['userName'] );
				if ( ! $userName ) {
					$userName = 'user_nicename';
				}
				echo esc_html( $username = $current_user->$userName );
				?>

<h4><?php _e( 'Uploads Path', 'picture-gallery' ); ?></h4>
<p><?php _e( 'Path where video files will be stored. Make sure you use a location outside plugin folder to avoid losing files on updates and plugin uninstallation.', 'paid-membership' ); ?></p>
<input name="uploadsPath" type="text" id="uploadsPath" size="80" maxlength="256" value="<?php echo esc_attr( $options['uploadsPath'] ); ?>"/>
<br>Ex: /home/-your-account-/public_html/wp-content/uploads/vw_downloads
<br>If you ever decide to change this, previous files must remain in old location.

<h3><?php _e( 'Plugin Integrations', 'paid-membership' ); ?></h3>
<h4><a target="_plugin" href="https://wordpress.org/plugins/rate-star-review/">Rate Star Review</a> - Enable Reviews</h4>
				<?php
				if ( is_plugin_active( 'rate-star-review/rate-star-review.php' ) ) {
					echo 'Detected:  <a href="admin.php?page=rate-star-review">Configure</a>';
				} else {
					echo 'Not detected. Please install and activate Rate Star Review by VideoWhisper.com from <a href="plugin-install.php">Plugins > Add New</a>!';
				}
				?>
<BR><select name="rateStarReview" id="rateStarReview">
  <option value="0" <?php echo $options['rateStarReview'] ? '' : 'selected'; ?>>No</option>
  <option value="1" <?php echo $options['rateStarReview'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>Enables Rate Star Review integration. Shows star ratings on listings and review form, reviews on item pages.


<h4><?php _e( 'Show VideoWhisper Powered by', 'paid-membership' ); ?></h4>
<select name="videowhisper" id="videowhisper">
  <option value="0" <?php echo $options['videowhisper'] ? '' : 'selected'; ?>>No</option>
  <option value="1" <?php echo $options['videowhisper'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>
				<?php
				_e(
					'Show a mention that items were posted with VideoWhisper plugin.
',
					'paid-membership'
				);
				?>
				<?php

				break;

			case 'share':
				// ! share options
				?>
<h3><?php _e( 'Download Sharing', 'paid-membership' ); ?></h3>

<h4><?php _e( 'Users allowed to upload and share files', 'paid-membership' ); ?></h4>
<textarea name="shareList" cols="64" rows="2" id="shareList"><?php echo esc_textarea( $options['shareList'] ); ?></textarea>
<BR><?php _e( 'Who can share downloads: comma separated Roles, user Emails, user ID numbers.', 'paid-membership' ); ?>
<BR><?php _e( '"Guest" will allow everybody including guests (unregistered users).', 'paid-membership' ); ?>

<h4><?php _e( 'Users allowed to directly publish downloads', 'paid-membership' ); ?></h4>
<textarea name="publishList" cols="64" rows="2" id="publishList"><?php echo esc_textarea( $options['publishList'] ); ?></textarea>
<BR><?php _e( 'Users not in this list will add downloads as "pending".', 'paid-membership' ); ?>
<BR><?php _e( 'Who can publish items: comma separated Roles, user Emails, user ID numbers.', 'paid-membership' ); ?>
<BR><?php _e( '"Guest" will allow everybody including guests (unregistered users).', 'paid-membership' ); ?>


<h4><?php _e( 'Default Downloads Per Page', 'paid-membership' ); ?></h4>
<input name="perPage" type="text" id="perPage" size="3" maxlength="3" value="<?php echo esc_attr( $options['perPage'] ); ?>"/>


<h4><?php _e( 'Thumbnail Width', 'paid-membership' ); ?></h4>
<input name="thumbWidth" type="text" id="thumbWidth" size="4" maxlength="4" value="<?php echo esc_attr( $options['thumbWidth'] ); ?>"/>

<h4><?php _e( 'Thumbnail Height', 'paid-membership' ); ?></h4>
<input name="thumbHeight" type="text" id="thumbHeight" size="4" maxlength="4" value="<?php echo esc_attr( $options['thumbHeight'] ); ?>"/>


<h4>Downloads Listings CSS</h4>
				<?php
				$options['downloadsCSS'] = htmlentities( stripslashes( $options['downloadsCSS'] ) );

				?>
<textarea name="downloadsCSS" id="downloadsCSS" cols="100" rows="8"><?php echo esc_textarea( $options['downloadsCSS'] ); ?></textarea>
<br>Default:<br><textarea readonly cols="100" rows="3"><?php echo esc_textarea( $optionsDefault['downloadsCSS'] ); ?></textarea>

				<?php
				break;

			case 'access':
				// ! vod options
				$options['accessDenied'] = htmlentities( stripslashes( $options['accessDenied'] ) );

				?>
<h3>Membership / Content On Demand</h3>

<h4>Members allowed to access download</h4>
<textarea name="watchList" cols="64" rows="3" id="watchList"><?php echo esc_textarea( $options['watchList'] ); ?></textarea>
<BR>Global download access list: comma separated Roles, user Emails, user ID numbers. Ex: <i>Subscriber, Author, submit.ticket@videowhisper.com, 1</i>
<BR>"Guest" will allow everybody including guests (unregistered users) to access downloads.

<h4>Role collections</h4>
Enables access by role collections: Assign download to a collection that is a role name.
<br><select name="role_collection" id="role_collection">
  <option value="1" <?php echo $options['role_collection'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['role_collection'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Multiple roles can be assigned to same download. User can have any of the assigned roles, to watch. If user has required role, access is granted even if not in global access list.
<br>Downloads without role collections are accessible as per global download access.

<h4>Exceptions</h4>
Assign downloads to these collections:
<br><b>free</b> : Anybody can watch, including guests.
<br><b>registered</b> : All members can watch.
<br><b>unpublished</b> : Download is not accessible.

<h4>Access denied message</h4>
<textarea name="accessDenied" cols="64" rows="3" id="accessDenied"><?php echo esc_textarea( $options['accessDenied'] ); ?>
</textarea>
<BR>HTML info, shows with preview if user does not have access to access download.
<br>Including #info# will mention rule that was applied.

<h4>Frontend Contend Edit</h4>
<select name="editContent" id="editContent">
  <option value="0" <?php echo $options['editContent'] ? '' : 'selected'; ?>>No</option>
  <option value="all" <?php echo $options['editContent'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>Allow owner and admin to edit content options for videos, from frontend. This will show an edit button on listings that can be edited by current user.


				<?php
				break;

			break;

			case 'settings':
				$options['loginMessage'] = htmlspecialchars( stripslashes( $options['loginMessage'] ) );

				$options['visitorMessage'] = htmlspecialchars( stripslashes( $options['visitorMessage'] ) );
				$options['roleMessage']    = htmlspecialchars( stripslashes( $options['roleMessage'] ) );

				?>
<h3>Membership Settings</h3>
Configure general membership settings.

<h4>Login Message</h4>
<textarea name="loginMessage" id="loginMessage" cols="100" rows="3"><?php echo esc_textarea( $options['loginMessage'] ); ?></textarea>
<br>Message for site visitors when trying to access membership upgrade without login.

<h4>Free Role</h4>
<input name="freeRole" type="text" id="freeRole" size="16" maxlength="64" value="<?php echo esc_attr( $options['freeRole'] ); ?>"/>
<BR>Role when membership expires. Ex: subscriber

<h4>Membership Listings CSS</h4>
				<?php
				$options['customCSS'] = htmlentities( stripslashes( $options['customCSS'] ) );

				?>
<textarea name="customCSS" id="customCSS" cols="100" rows="8"><?php echo esc_textarea( $options['customCSS'] ); ?></textarea>
<br>Default:<br><textarea readonly cols="100" rows="3"><?php echo esc_textarea( $optionsDefault['customCSS'] ); ?></textarea>

				<?php
				break;

			case 'content-membership';
				?>
<h3>Content Access by Membership</h3>
Configure content access by membership.

<h4>Content Types for Role Access</h4>
<input name="postTypesRoles" type="text" id="postTypesRoles" size="100" maxlength="250" value="<?php echo esc_attr( $options['postTypesRoles'] ); ?>"/>
<BR>Comma separated content/post types. Ex: page, post, video, picture, download
<BR>A special metabox will show up when editing these content types from backend, to configure access by membership.

<h4>Visitor Message</h4>
<textarea name="visitorMessage" id="visitorMessage" cols="100" rows="3"><?php echo esc_textarea( $options['visitorMessage'] ); ?></textarea>
<br>Message for site visitors when trying to access content that requires login.

<h4>Role Message</h4>
<textarea name="roleMessage" id="roleMessage" cols="100" rows="3"><?php echo esc_textarea( $options['roleMessage'] ); ?></textarea>
<br>Message for site users when trying to access content that requires specific membership.


				<?php
				break;

			case 'membership':
				$memberships = $options['memberships'];

				if ( isset($_POST['importMemberships']) ) {
					echo 'Importing Memberships... Save if everything shows fine.';
					$memberships = unserialize( stripslashes( sanitize_textarea_field( $_POST['importMemberships'] ) ) );
				}

				if ( isset($_POST['label_new']) ) {
					$i = count( $memberships );

					foreach ( array( 'label', 'role', 'price', 'expire', 'recurring' ) as $varName ) {
						if ( isset( $_POST[ $varName . '_new' ] ) ) {
							$memberships[ $i ][ $varName ] = sanitize_text_field( $_POST[ $varName . '_new' ] );
						}
					}
				}

				if ( isset($_GET['add']) ) {
					$i = '_new';

					?>

					 <h3>Add New Membership </h3>
										 Label <input name="label<?php echo esc_attr( $i ); ?>" type="text" id="label<?php echo esc_attr( $i ); ?>" size="16" maxlength="64" value="Membership"/>
					 <BR>Role <input name="role<?php echo esc_attr( $i ); ?>" type="text" id="role<?php echo esc_attr( $i ); ?>" size="16" maxlength="64" value="Author"/>
					 <BR>Price <input name="price<?php echo esc_attr( $i ); ?>" type="text" id="price<?php echo esc_attr( $i ); ?>" size="4" maxlength="10" value="5"/>
					 <BR>Expire <input name="expire<?php echo esc_attr( $i ); ?>" type="text" id="expire<?php echo esc_attr( $i ); ?>" size="4" maxlength="10" value="30"/> days
					 <BR>Recurring <select name="recurring<?php echo esc_attr( $i ); ?>" id="recurring<?php echo esc_attr( $i ); ?>">
					  <option value="1" selected>Yes</option>
					  <option value="0" >No</option>
					</select>

					<?php
				} else {
					?>
<br><a class="button" href="admin.php?page=paid-membership&tab=membership&add=1">Add New Membership</a>

					 <h3>Current Memberships</h3>
					<?php

					if ( ! is_array( $memberships ) ) {
						echo 'No memberships defined!';
						$memberships = array();
					} else {
						foreach ( $memberships as $i => $membership ) {
							if ( isset( $_POST[ 'delete' . $i ] ) ) {
								unset( $memberships[ $i ] );
							} else {

								foreach ( array( 'label', 'role', 'price', 'expire', 'recurring' ) as $varName ) {
									if ( isset( $_POST[ $varName . $i ] ) ) {
										$memberships[ $i ][ $varName ] = sanitize_text_field( $_POST[ $varName . $i ] );
									}
								}

								?>
					 <h4>Membership # <?php echo intval( $i + 1 ); ?> </h4>
					 Label <input name="label<?php echo esc_attr( $i ); ?>" type="text" id="label<?php echo esc_attr( $i ); ?>" size="16" maxlength="64" value="<?php echo esc_attr( $memberships[ $i ]['label'] ); ?>"/>
					 <BR>Role <input name="role<?php echo esc_attr( $i ); ?>" type="text" id="role<?php echo esc_attr( $i ); ?>" size="16" maxlength="64" value="<?php echo esc_attr( $memberships[ $i ]['role'] ); ?>"/>
					 <BR>Price <input name="price<?php echo esc_attr( $i ); ?>" type="text" id="price<?php echo esc_attr( $i ); ?>" size="4" maxlength="10" value="<?php echo esc_attr( $memberships[ $i ]['price'] ); ?>"/>
					 <BR>Expire <input name="expire<?php echo esc_attr( $i ); ?>" type="text" id="expire<?php echo esc_attr( $i ); ?>" size="4" maxlength="10" value="<?php echo esc_attr( $memberships[ $i ]['expire'] ); ?>"/> days
					 <BR>Recurring <select name="recurring<?php echo esc_attr( $i ); ?>" id="recurring<?php echo esc_attr( $i ); ?>">
  <option value="1" <?php echo $memberships[ $i ]['recurring'] == '1' ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $memberships[ $i ]['recurring'] == '0' ? 'selected' : ''; ?>>No</option>
</select>
					<BR>Delete <input name="delete<?php echo esc_attr( $i ); ?>" type="checkbox" id="delete<?php echo esc_attr( $i ); ?>" />
								<?php
							}
						}
					}

						$options['memberships'] = $memberships;
					update_option( 'VWpaidMembershipOptions', $options );
				}

				?>

				<p>
				Recurring: Auto renew membership when it expires (if credits are available).
				<br>Label: Label to show to users.
				</p>

				<H4>Current Memberships Data (Export)</H4>
				<textarea readonly cols="120" rows="3"><?php echo esc_html( htmlspecialchars( serialize( $memberships ) ) ); ?></textarea>

				<H4>Default Memberships Data</H4>
				<textarea readonly cols="120" rows="3"><?php echo esc_html( htmlspecialchars( serialize( $optionsDefault['memberships'] ) ) ); ?></textarea>
				<?php

				// echo '<br>m: ';
				// var_dump($optionsDefault['memberships']);

				?>
				;

				<H4>Import Memberships Data</H4>
				<textarea cols="120" name="importMemberships" id="importMemberships" rows="4"></textarea>
				<br>If everything shows fine after import, Save Changes to apply.

				<?php
				break;

			case 'billing':
				?>
<h3>Billing Settings</h3>
Payments (real money) go into accounts configured by site owner, setup with billing gateways (like Paypal, Zombaio, Stripe).
<BR>Documentation:  <a target="_read" href="https://paidvideochat.com/features/pay-per-view-ppv/#billing">billing features and gateways</a>, <a target="_read" href="https://paidvideochat.com/features/quick-setup-tutorial/#ppv">billing setup</a>.


<h4>Active Wallet</h4>
<select name="wallet" id="wallet">
  <option value="MyCred" <?php echo $options['wallet'] == 'MyCred' ? 'selected' : ''; ?>>MyCred</option>
  <option value="WooWallet" <?php echo $options['wallet'] == 'WooWallet' ? 'selected' : ''; ?>>TeraWallet (WooCommerce)</option>
</select>

<h4>Multi Wallet</h4>
<select name="walletMulti" id="walletMulti">
  <option value="0" <?php echo $options['walletMulti'] == '0' ? 'selected' : ''; ?>>Disabled</option>
  <option value="1" <?php echo $options['walletMulti'] == '1' ? 'selected' : ''; ?>>Show</option>
  <option value="2" <?php echo $options['walletMulti'] == '2' ? 'selected' : ''; ?>>Manual</option>
  <option value="3" <?php echo $options['walletMulti'] == '3' ? 'selected' : ''; ?>>Auto</option>
</select>
<BR>Show will display balances for available wallets, manual will allow transferring to active wallet, auto will automatically transfer all to active wallet.

<h4>Credits/Tokens Currency Label</h4>
<input name="currency" type="text" id="currency" size="8" maxlength="12" value="<?php echo esc_attr( $options['currency'] ); ?>"/>

				<?php

				submit_button();
				?>

<h3>TeraWallet - WooCommerce Wallet (WooWallet)</h3>
				<?php
				if ( is_plugin_active( 'woo-wallet/woo-wallet.php' ) ) {
					echo 'TeraWallet (WooWallet) Plugin Detected';

					if ( $GLOBALS['woo_wallet'] ) {
						$wooWallet = $GLOBALS['woo_wallet'];
						$userID    = get_current_user_id();

						if ( $wooWallet->wallet ) {
							echo '<br>Testing balance: You have: ' . esc_html( $wooWallet->wallet->get_wallet_balance( $userID ) );
						} else {
							echo '<br>Wallet not available, yet. Configure?';
						}

						?>
	<ul>
		<li><a class="secondary button" href="admin.php?page=woo-wallet">User Credits History & Adjust</a></li>
		<li><a class="secondary button" href="users.php">User List with Balance</a></li>
	</ul>
						<?php

					} else {
						echo 'Error: woo_wallet not found!';
					}
				} else {
					echo 'Not detected. Please install and activate <a target="_plugin" href="https://wordpress.org/plugins/woo-wallet/">WooCommerce Wallet</a> from <a href="plugin-install.php">Plugins > Add New</a>!';
				}

				?>
WooCommerce Wallet plugin is based on WooCommerce plugin and allows customers to store their money in a digital wallet. The customers can add money to their wallet using various payment methods set by the admin, available in WooCommerce. The customers can also use the wallet money for purchasing products from the WooCommerce store.
<br> + Configure WooCommerce payment gateways from <a target="_gateways" href="admin.php?page=wc-settings&tab=checkout">WooCommerce > Settings, Payments tab</a>.
<br> + Enable payment gateways from <a target="_gateways" href="admin.php?page=woo-wallet-settings">Woo Wallet Settings</a>.
<br> + Setup a page for users to buy credits with shortcode [woo-wallet]. My Wallet section is also available in WooCommerce My Account page (/my-account).
<br> + Also enable paying with Wallet for WooCommerce products from <a href="admin.php?page=wc-settings&tab=checkout">WooCommerce > Settings, Payments tab</a>.


<h3>myCRED Wallet (MyCred)</h3>

<h4>1) myCRED</h4>
				<?php
				if ( is_plugin_active( 'mycred/mycred.php' ) ) {
					echo 'MyCred Plugin Detected';
				} else {
					echo 'Not detected. Please install and activate <a target="_mycred" href="https://wordpress.org/plugins/mycred/">myCRED</a> from <a href="plugin-install.php">Plugins > Add New</a>!';
				}

				if ( function_exists( 'mycred_get_users_balance' ) ) {
					echo '<br>Testing balance: You have ' . mycred_get_users_balance( get_current_user_id() ) . ' ' . esc_html( htmlspecialchars( $options['currencyLong'] ) ) . '.';
					?>
	<ul>
		<li><a class="secondary button" href="admin.php?page=mycred">Transactions Log</a></li>
		<li><a class="secondary button" href="users.php">User Credits History & Adjust</a></li>
	</ul>
					<?php
				}
				?>
<a target="_mycred" href="https://wordpress.org/plugins/mycred/">myCRED</a> is a stand alone adaptive points management system that lets you award / charge your users for interacting with your WordPress powered website. The Buy Content add-on allows you to sell any publicly available post types, including webcam posts created by this plugin. You can select to either charge users to view the content or pay the post's author either the whole sum or a percentage.

	<br> + After installing and enabling myCRED, activate these <a href="admin.php?page=mycred-addons">addons</a>: buyCRED, Sell Content are required and optionally Notifications, Statistics or other addons, as desired for project.

	<br> + Configure in <a href="admin.php?page=mycred-settings ">Core Setting > Format > Decimals</a> at least 2 decimals to record fractional token usage. With 0 decimals, any transactions under 1 token will not be recorded.




<h4>2) myCRED buyCRED Module</h4>
				<?php
				if ( class_exists( 'myCRED_buyCRED_Module' ) ) {
					echo 'Detected';
					?>
	<ul>
		<li><a class="secondary button" href="edit.php?post_type=buycred_payment">Pending Payments</a></li>
		<li><a class="secondary button" href="admin.php?page=mycred-purchases-mycred_default">Purchase Log</a> - If you enable BuyCred separate log for purchases.</li>
		<li><a class="secondary button" href="edit-comments.php">Troubleshooting Logs</a> - MyCred logs troubleshooting information as comments.</li>
	</ul>
					<?php
				} else {
					echo 'Not detected. Please install and activate myCRED with <a href="admin.php?page=mycred-addons">buyCRED addon</a>!';
				}
				?>

<p> + myCRED <a href="admin.php?page=mycred-addons">buyCRED addon</a> should be enabled and at least 1 <a href="admin.php?page=mycred-gateways">payment gateway</a> configured, for users to be able to buy credits.
<br> + Setup a page for users to buy credits with shortcode <a target="mycred" href="http://codex.mycred.me/shortcodes/mycred_buy_form/">[mycred_buy_form]</a>.
<br> + Also "Thank You Page" should be set to "Webcams" and "Cancellation Page" to "Buy Credits" from <a href="admin.php?page=mycred-settings">buyCred settings</a>.</p>
<p>Troubleshooting: If you experience issues with IPN tests, check recent access logs (recent Visitors from CPanel) to identify exact requests from billing site, right after doing a test.</p>
<h4>3) myCRED Sell Content Module</h4>
				<?php
				if ( class_exists( 'myCRED_Sell_Content_Module' ) ) {
					echo 'Detected';
				} else {
					echo 'Not detected. Please install and activate myCRED with <a href="admin.php?page=mycred-addons">Sell Content addon</a>!';
				}
				?>
<p>
myCRED <a href="admin.php?page=mycred-addons">Sell Content addon</a> should be enabled as it's required to enable certain stat shortcodes. Optionally select "<?php echo esc_attr( ucwords( $options['custom_post'] ) ); ?>" - I Manually Select as Post Types you want to sell in <a href="admin.php?page=mycred-settings">Sell Content settings tab</a> so access to webcams can be sold from backend. You can also configure payout to content author from there (Profit Share) and expiration, if necessary.


<h3>Brave Tips and Rewards in Cryptocurrencies</h3>
<a href="https://brave.com/vid857">Brave</a> is a special build of the popular Chrome browser, focused on privacy and speed, already used by millions. Users get airdrops and rewards from ads they are willing to watch and content creators (publishers) like site owners get tips and automated revenue from visitors. This is done in $BAT and can be converted to other cryptocurrencies like Bitcoin or withdrawn in USD, EUR.
	<p>How to receive contributions and tips for your site:
	<br>+ Get the <a href="https://brave.com/vid857">Brave Browser</a>. You will get a browser wallet, airdrops and get to see how tips and contributions work.
	<br>+ Join <a href="https://creators.brave.com/">Brave Creators Publisher Program</a> and add your site(s) as channels. If you have an established site, you may have automated contributions or tips already available from site users that accessed using Brave. Your site(s) will show with a Verified Publisher badge in Brave browser and users know they can send you tips directly.
	<br>+ Add a new channel as new website, get <a href="https://wordpress.org/plugins/brave-payments-verification/">Brave Payments Verification</a> plugin for your WP site and copy the verification code to Settings > Brave Payments Verification.
	<br>+ You can setup and connect an Uphold wallet to receive your earnings and be able to withdraw to bank account or different wallet. You can select to receive your deposits in various currencies and cryptocurrencies (USD, EUR, BAT, BTC, ETH and many more).
</p>
				<?php

				$hideSubmit = 1;

				break;

			case 'users':
				?>
<h3>Users</h3>
Users with membership managed with this plugin:
<br>
				<?php

				if ( $delete_membership = intval( $_GET['delete_membership'] ) ) {
					delete_user_meta( $delete_membership, 'vw_paid_membership' );
					echo 'Deleted membership for: ' . esc_html( $delete_membership );
				}

				self::membership_update_all();

				$users = get_users(
					array(
						'meta_key' => 'vw_paid_membership',
						'fields'   => 'ID',
					)
				);

				if ( count( $users ) ) {
					foreach ( $users as $user ) {
						$user_info = get_userdata( $user );
						echo '<br>' . esc_html( $user_info->user_login ) . ' : ';
						echo self::membership_info( $user );
						echo ' - <a href="admin.php?page=paid-membership&tab=users&delete_membership=' . esc_attr( $user_info->ID ) . '">Delete Membership</a>';
					}
				} else {
					echo '<BR>Currently, no users have paid membership setup with this plugin.';
				}

				$hideSubmit = 1;

				break;

			case 'donations':
				?>
<h3>Donations & CrowdFunding</h3>
Show a Donate/Fund button on content pages (blog posts, videos, pictures), for authors to receive donations or crowdfunding.
When editing own content (digital asset) author can configure donations as: Enabled, Disabled, Goal, CrowdFunding.


<h4>Donate Content Types</h4>
<input name="postTypesDonate" type="text" id="postTypesDonate" size="100" maxlength="250" value="<?php echo esc_attr( $options['postTypesDonate'] ); ?>"/>
<BR>Comma separated content/post types. Ex: page, post, video, picture, download, webcam, channel
<BR>User will see a button to Donate and own Wallet to add funds.

<h4>Donation Default Value</h4>
<input name="donationDefault" type="text" id="donationDefault" size="5" maxlength="10" value="<?php echo esc_attr( $options['donationDefault'] ); ?>"/>
<br>Donation dialog shows as slider.

<h4>Donation Minimum</h4>
<input name="donationMin" type="text" id="donationMin" size="5" maxlength="10" value="<?php echo esc_attr( $options['donationMin'] ); ?>"/>

<h4>Donation Maximum</h4>
<input name="donationMax" type="text" id="donationMax" size="5" maxlength="10" value="<?php echo esc_attr( $options['donationMax'] ); ?>"/>

<h4>Donation Step</h4>
<input name="donationStep" type="text" id="donationStep" size="5" maxlength="10" value="<?php echo esc_attr( $options['donationStep'] ); ?>"/>

<h3>Enable Site Tips and Automated Revenue in Cryptocurrencies with Brave</h3>
<a href="https://brave.com/vid857">Brave</a> is a special build of the popular Chrome browser, focused on privacy and speed, already used by millions. Users get airdrops and rewards from ads they are willing to watch and content creators (publishers) like site owners get tips and automated revenue from visitors. This is done in $BAT and can be converted to other cryptocurrencies like Bitcoin or withdrawn in USD, EUR.
	<p>How to receive contributions and tips for your site:
	<br>+ Get the <a href="https://brave.com/vid857">Brave Browser</a>. You will get a browser wallet, airdrops and get to see how tips and contributions work.
	<br>+ Join <a href="https://creators.brave.com/">Brave Creators Publisher Program</a> and add your site(s) as channels. If you have an established site, you may have automated contributions or tips already available from site users that accessed using Brave. Your site(s) will show with a Verified Publisher badge in Brave browser and users know they can send you tips directly.
	<br>+ You can setup and connect an Uphold wallet to receive your earnings and be able to withdraw to bank account or different wallet. You can select to receive your deposits in various currencies and cryptocurrencies (USD, EUR, BAT, BTC, ETH and many more).
</p>

				<?php

				break;

			case 'content':
				$options['paidMessage'] = htmlspecialchars( stripslashes( $options['paidMessage'] ) );

				?>
<h3>Paid Content</h3>
Enable content (posts) that require purchase with micropayments for access. <a href="admin.php?page=paid-membership&tab=pages">Setup Pages</a> to enable a <a href="<?php echo get_permalink( $options['p_videowhisper_content_seller'] ); ?>">My Assets</a> pages for sellers to setup pricing and  <a href="<?php echo get_permalink( $options['p_videowhisper_content'] ); ?>">My Content</a> page for buyers to easily access their purchases. <a href="<?php echo get_permalink( $options['p_videowhisper_content_list'] ); ?>">Content</a> page aggregates the digital content (post types) available for sale.

<h4>Paid Content Handling : WooCommerce / MyCRED / MicroPayments (internal)</h4>
<select name="paid_handler" id="paid_handler">
  <option value="micropayments" <?php echo $options['paid_handler'] == 'micropayments' ? 'selected' : ''; ?>>MicroPayments</option>
  <option value="woocommerce" <?php echo $options['paid_handler'] == 'woocommerce' ? 'selected' : ''; ?>>WooCommerce</option>
  <option value="mycred" <?php echo $options['paid_handler'] == 'mycred' ? 'selected' : ''; ?>>MyCred</option>
  <option value="none" <?php echo $options['paid_handler'] == 'none' ? 'selected' : ''; ?>>None</option>
</select>
<br> - MicroPayments: Micropayments plugin (by VideoWhisper) shows a buy button, manages transfer using internal handler. Allows configuring access price and duration.
<br> - WooCommerce: MicroPayments plugin creates a WooCommerce product for each item (custom post). Client buys the product and gets access to content. Useful for adding multiple items to cart. Requires <a href="https://woocommerce.com/?aff=18336&amp;cid=2828082">WooCommerce</a>.  Does not support access durations (all purchases are lifetime).
<br> - MyCred: MicroPayments plugin sets a price in MyCred Sell Content addon. Requires <a target="_mycred" href="https://wordpress.org/plugins/mycred/">myCRED</a> with Sell Content <a href="admin.php?page=mycred-addons">addon</a> enabled and configured for that content type. Select "I Manually Select" for Post Types you want to sell in <a href="admin.php?page=mycred-settings">Sell Content settings tab</a> so access to those item can be sold from backend. You can also configure payout to content author from that section (Profit Share) and expiration, if necessary.

				<?php
				if ( $options['paid_handler'] == 'mycred' ) {
					if ( class_exists( 'myCRED_Sell_Content_Module' ) ) {
						echo '<br>myCRED Sell Content Addon Detected';
					} else {
						echo '<br>myCRED Sell Content Addon  NOT detected. Please install and activate myCRED with <a href="admin.php?page=mycred-addons">Sell Content Addon</a>!';
					}
				}
				?>


<h4>Paid Content Types</h4>
<input name="postTypesPaid" type="text" id="postTypesPaid" size="100" maxlength="250" value="<?php echo esc_attr( $options['postTypesPaid'] ); ?>"/>
<BR>Comma separated content/post types. Ex: page, post, video, picture, download, webcam, channel
<br>

<h4>Edit Content Types</h4>
<input name="postTypesEdit" type="text" id="postTypesEdit" size="100" maxlength="250" value="<?php echo esc_attr( $options['postTypesEdit'] ); ?>"/>
<BR>Comma separated content/post types. Ex: page, post, video, picture, download, webcam, channel
<BR>Owner will see an Edit button on content page to edit price. Owner will see own content, even if for configured sale.


<h4>Content Listings CSS</h4>
				<?php
				$options['contentCSS'] = htmlentities( stripslashes( $options['contentCSS'] ) );

				?>
<textarea name="contentCSS" id="contentCSS" cols="100" rows="8"><?php echo esc_textarea( $options['contentCSS'] ); ?></textarea>
<br>Default:<br><textarea readonly cols="100" rows="3"><?php echo esc_textarea( $optionsDefault['contentCSS'] ); ?></textarea>


<h4><?php _e( 'Default Content Listings Per Page', 'paid-membership' ); ?></h4>
<input name="perPageContent" type="text" id="perPageContent" size="3" maxlength="3" value="<?php echo esc_attr( $options['perPageContent'] ); ?>"/>



<h4>Paid Content Message</h4>
<textarea name="paidMessage" id="paidMessage" cols="100" rows="3"><?php echo esc_textarea( $options['paidMessage'] ); ?></textarea>
<br>Message for site users when trying to access content that requires purchase.


<h4>WooCommerce Content Products</h4>
				<?php
				$posts = get_posts(
					array(
						'meta_key'         => 'vw_micropay_productid',
						'post_type'        => 'any',
						'post_status'      => 'any',
						'orderby'          => 'date',
						'order'            => 'DESC',
						'suppress_filters' => true,
					)
				);

				foreach ( $posts as $post ) {
					$product_id = get_post_meta( $post->ID, 'vw_micropay_productid', true );
					$price      = get_post_meta( $post->ID, 'vw_micropay_price', true );

					echo '<p>';
					echo '<a target="_content" href="' . get_post_permalink( $post->ID ) . '">' . ucwords( esc_html( $post->post_type ) ) . ': ' . esc_html( $post->post_name ) . '</a> ';
					echo ' Price: ' . esc_html( $price ) . ', <a target="_product" href="' . get_permalink( $product_id ) . '">Product #' . esc_html( $product_id ) . '</a>';
					echo '</p>';
				}
				?>
<h4>MyCred Sell Content</h4>
				<?php
				$posts = get_posts(
					array(
						'meta_key'         => 'myCRED_sell_content',
						'post_type'        => 'any',
						'post_status'      => 'any',
						// 'post_type'     => array ( 'post', 'page', 'presentation', 'channel', 'webcam', 'video'),
						'orderby'          => 'date',
						'order'            => 'DESC',
						'suppress_filters' => true,
					)
				);

				foreach ( $posts as $post ) {
					$meta = get_post_meta( $post->ID, 'myCRED_sell_content', true );
					echo '<p>';
					echo '<a target="_content" href="' . get_post_permalink( $post->ID ) . '">' . ucwords( esc_html( $post->post_type ) ) . ': ' . esc_html( $post->post_name ) . '</a> ';
					echo ' Price: ' . esc_html( $meta['price'] ) . ', Duration: ' . ( $meta['expire'] ? ( esc_html( $meta['expire'] ) . ' h' ) : 'unlimited' ) . ', ' . ( $meta['recurring'] ? 'recurring.' : 'one time fee.' );
					echo '</p>';
				}

				break;
		}

		if ( ! $hideSubmit ) {
			submit_button();
		}
		echo '</form>';

	}


	static function adminUpload() {
		?>
		<div class="wrap">
		<?php screen_icon(); ?>
		<h2>Upload / Downloads / MicroPayments - Paid Membership/Content/Downloads by VideoWhisper.com</h2>
		<?php
			echo do_shortcode( '[videowhisper_download_upload]' );
		?>
		Use this page to upload one or multiple downloads to server. Configure category, collections and then choose files or drag and drop files to upload area.
		<br>Collection(s): Assign downloads to multiple collections, as comma separated values. Ex: subscriber, premium

		</div>
		<?php
	}


	static function adminImport() {
		 $options = self::getOptions();

		if ( isset( $_POST ) ) {
			if ( ! empty( $_POST ) ) {
						$nonce = $_REQUEST['_wpnonce'];
				if ( ! wp_verify_nonce( $nonce, 'vwsec' ) ) {
					echo 'Invalid nonce!';
					exit;
				}

				foreach ( $options as $key => $value ) {
					if ( isset( $_POST[ $key ] ) ) {
						$options[ $key ] = trim( sanitize_textarea_field( $_POST[ $key ] ) );
					}
				}
				update_option( 'VWpaidMembershipOptions', $options );
			}
		}

		screen_icon();
		?>
<h2>Import / Downloads / MicroPayments - Paid Membership/Content/Downloads by VideoWhisper.com</h2>
	Use this to mass import any number of files already existent on server, as downloads.

		<?php
		if ( file_exists( sanitize_text_field( $options['importPath'] ) ) ) {
			echo do_shortcode( '[videowhisper_downloads_import path="' . esc_attr( $options['importPath'] ) . '"]' );
		} else {
			echo 'Import folder not found on server: ' . esc_html( $options['importPath'] );
		}
		?>
<h3>Import Settings</h3>
<form method="post" action="<?php echo wp_nonce_url( $_SERVER['REQUEST_URI'], 'vwsec' ); ?>">
<h4>Import Path</h4>
<p>Server path to import downloads from</p>
<input name="importPath" type="text" id="importPath" size="100" maxlength="256" value="<?php echo esc_attr( $options['importPath'] ); ?>"/>
<br>Ex: /home/[youraccount]/public_html/streams/
<h4>Delete Original on Import</h4>
<select name="deleteOnImport" id="deleteOnImport">
  <option value="1" <?php echo $options['deleteOnImport'] ? 'selected' : ''; ?>>Yes</option>
  <option value="0" <?php echo $options['deleteOnImport'] ? '' : 'selected'; ?>>No</option>
</select>
<br>Remove original file after copy to new location.
<h4>Import Clean</h4>
<p>Delete downloads older than:</p>
<input name="importClean" type="text" id="importClean" size="5" maxlength="8" value="<?php echo esc_attr( $options['importClean'] ); ?>"/>days
<br>Set 0 to disable automated cleanup. Cleanup does not occur more often than 10h to prevent high load.
		<?php submit_button(); ?>
</form>
		<?php

	}


}
