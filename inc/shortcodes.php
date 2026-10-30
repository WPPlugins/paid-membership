<?php

namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// ini_set('display_errors', 1); //debug only

trait Shortcodes {

	/** Staging is scoped to the authenticated uploader, including publication. */
	static function plupload_directory( $options ) {
		$user_id = get_current_user_id();
		if ( ! $user_id || empty( $options['uploadsPath'] ) ) {
			return '';
		}
		$base = rtrim( $options['uploadsPath'], '/\\' ) . '/plupload';
		$owner = hash_hmac( 'sha256', 'paid-membership|' . $user_id, wp_salt( 'auth' ) );
		$directory = $base . '/' . $owner;
		if ( is_link( $base ) || is_link( $directory ) || ( ! is_dir( $directory ) && ! wp_mkdir_p( $directory ) ) ) {
			return '';
		}
		return $directory;
	}

	/**
	 * Safely sanitize CSS content to prevent XSS attacks
	 * 
	 * @param string $css The CSS content to sanitize
	 * @return string Sanitized CSS content
	 */
	static function sanitize_css_content($css) {
		if (empty($css)) {
			return '';
		}
		
		// Remove any potential JavaScript or harmful CSS patterns
		$css = preg_replace('/javascript\s*:/i', '', $css);
		$css = preg_replace('/expression\s*\(/i', '', $css);
		$css = preg_replace('/behavior\s*:/i', '', $css);
		$css = preg_replace('/binding\s*:/i', '', $css);
		$css = preg_replace('/@import/i', '', $css);
		$css = preg_replace('/url\s*\(\s*["\']?\s*javascript:/i', '', $css);
		$css = preg_replace('/url\s*\(\s*["\']?\s*data:/i', '', $css); // Also block data URLs
		$css = preg_replace('/<.*?>/s', '', $css); // Remove any HTML tags
		
		return $css;
	}


	/**
	 * Escape URL for JavaScript context without HTML entity encoding
	 * This prevents ampersands from being converted to &amp; which breaks AJAX requests
	 */
	static function esc_url_for_js($url) {
		// Just escape quotes and backslashes for JavaScript string context
		return addslashes($url);
	}

	static function enqueueUI() {
		$asset_version = '3.2.7';
		wp_enqueue_script( 'jquery' );

		wp_enqueue_style( 'semantic', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/semantic/semantic.min.css', array(), $asset_version );
		wp_enqueue_script( 'semantic', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/semantic/semantic.min.js', array( 'jquery' ), $asset_version, true );


		//fix rules if not present
		global $wp_rewrite;
		if (!$wp_rewrite->rules) $wp_rewrite->flush_rules( true );
	}


	static function getCurrentURLfull() {
		global $wp;
		$current_url = home_url(add_query_arg(array(), $wp->request));
		
		// Add query parameters if present
		if ( ! empty( $_SERVER['QUERY_STRING'] ) ) {
			// Sanitize the query string to prevent XSS attacks
			$query_string = sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) );
			$current_url = add_query_arg($query_string, '', $current_url);
		}
		
		return esc_url($current_url);
	}


	 static function rolesUser( $csvRoles, $user)
		{
			// user has any of the listed roles
			// if (self::rolesUser( $option['rolesDonate'], wp_get_current_user() )

			if (!$csvRoles) return true; //all allowed if not defined
			if (!$user) return false;
			if (!isset($user->roles)) return false;
			if (!is_array($user->roles)) return false;

			$roles = explode(',', $csvRoles);
			foreach ($roles as $key => $value) $roles[$key] = trim($value);

			if ( self::any_in_array( $roles, $user->roles ) ) return true;

			return false;
		}

		static function any_in_array( $array1 = null, $array2 = null ) {

			if (!is_array($array1)) return false;
			if (!is_array($array2)) return false;

			foreach ( $array1 as $value ) {
				if ( in_array( $value, $array2 ) ) {
					return true;
				}
			}
				return false;
		}




	static function isPremium($postID)
	{

		$isPremium = false;
		$isPaid = false;
		$isFree = true;

		if ( get_post_meta($postID, 'vw_subscription_tier', true) ) $isPremium = true;
		if ( get_post_meta($postID, 'micropayments_price', true) || get_post_meta($postID, 'vw_micropay_price', true) || get_post_meta($postID, 'myCRED_sell_content', true) )
		{
		$isPremium = true;
		$isPaid = true;
		}

		if ($isPremium) $isFree = false;

		//update if incorrect
		if ( $isPremium && !get_post_meta($postID, 'vw_premium', true) ) update_post_meta($postID, 'vw_premium', 1);
		if ( !$isPremium && get_post_meta($postID, 'vw_premium', true) ) delete_post_meta($postID, 'vw_premium');

		if ( $isPaid && !get_post_meta($postID, 'vw_paid', true) ) update_post_meta($postID, 'vw_paid', 1);
		if ( !$isPaid && get_post_meta($postID, 'vw_paid', true) ) delete_post_meta($postID, 'vw_paid');

		if ( $isFree && !get_post_meta($postID, 'vw_free', true) ) update_post_meta($postID, 'vw_free', 1);
		if ( !$isFree && get_post_meta($postID, 'vw_free', true) ) delete_post_meta($postID, 'vw_free');

		return $isPremium;
	}

		// ! Download Shortcodes

		static function videowhisper_downloads( $atts ) {

			$options = get_option( 'VWpaidMembershipOptions' );

			$atts = shortcode_atts(
				array(
					'perpage'         => $options['perPage'],
					'perrow'          => '',
					'collection'      => '',
					'order_by'        => '',
					'category_id'     => '',
					'select_category' => '1',
					'select_order'    => '1',
					'select_page'     => '1', // pagination
					'select_tags'     => '1',
					'select_name'     => '1',
					'include_css'     => '1',
					'tags'            => '',
					'name'            => '',
					'id'              => '',
				),
				$atts,
				'videowhisper_downloads'
			);
			// Ensure all values are properly sanitized
			$atts = array_map('sanitize_text_field', $atts);
			$atts = array_map( 'esc_attr', $atts );


			$id = $atts['id'];
			if ( ! $id ) {
				$id = uniqid();
			}

			self::enqueueUI();

			// Properly escape all parameters for URL context
			$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_downloads&pp=' . urlencode($atts['perpage']) . '&pr=' . urlencode($atts['perrow']) . '&collection=' . urlencode( $atts['collection'] ) . '&ob=' . urlencode($atts['order_by']) . '&cat=' . urlencode($atts['category_id']) . '&sc=' . urlencode($atts['select_category']) . '&so=' . urlencode($atts['select_order']) . '&sp=' . urlencode($atts['select_page']) . '&sn=' . urlencode($atts['select_name']) . '&sg=' . urlencode($atts['select_tags']) . '&id=' . urlencode($id) . '&tags=' . urlencode( $atts['tags'] ) . '&name=' . urlencode( $atts['name'] );

			$escaped_ajaxurl = esc_js($ajaxurl);
			// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Context-escaped JavaScript template.
			$htmlCode = <<<HTMLCODE
<script type="text/javascript">
var aurl{$id} = '{$escaped_ajaxurl}';
var \$j = jQuery.noConflict();
var loader{$id};

	function loadDownloads{$id}(message){

	if (message)
	if (message.length > 0)
	{
	  \$j("#videowhisperDownloads{$id}").html(message);
	}

		if (loader{$id}) loader{$id}.abort();

		loader{$id} = \$j.ajax({
			url: aurl{$id},
			success: function(data) {
				\$j("#videowhisperDownloads{$id}").html(data);
				jQuery(".ui.dropdown").dropdown();
				jQuery(".ui.rating.readonly").rating("disable");
			}
		});
	}


	\$j(function(){
		loadDownloads{$id}();
		setInterval("loadDownloads{$id}('')", 60000);
	});

</script>

<div id="videowhisperDownloads{$id}">
    Loading downloads...
</div>

HTMLCODE;

			if ( $atts['include_css'] ) {
				// Safely sanitize CSS content using our helper function
				$css_content = html_entity_decode( stripslashes( $options['downloadsCSS'] ) );
				$css_content = self::sanitize_css_content($css_content);
				
				$allowed_css = array(
					'style' => array()
				);
				$htmlCode .= '<style>' . wp_kses($css_content, $allowed_css) . '</style>';
			}

			return $htmlCode;
		}


		static function videowhisper_download( $atts ) {
			$atts = shortcode_atts( array( 'download' => '0' ), $atts, 'videowhisper_download' );
			$atts = array_map('sanitize_text_field', $atts);
			$atts = array_map( 'esc_attr', $atts );


			$download_id = intval( $atts['download'] );
			if ( ! $download_id ) {
				return 'shortcode_preview: Missing download id!';
			}

			$download = get_post( $download_id );
			if ( ! $download ) {
				return 'shortcode_preview: download #' . esc_html( $download_id ). ' not found!';
			}

			$options = self::getOptions();
			if ( $download->post_type !== ( $options['custom_post'] ?? 'download' ) || ( 'publish' !== $download->post_status && ! current_user_can( 'read_post', $download_id ) ) || ! self::can_read_protected_post( $download_id ) ) return '';
			$htmlCode = '';

			// Access Control
			$deny = '';

			// global
			if ( ! self::hasPriviledge( $options['watchList'] ) ) {
				$deny = 'Your current membership does not allow accessing downloads.';
			}

			// by collections
			$lists = wp_get_post_terms( $download_id, $options['custom_taxonomy'], array( 'fields' => 'names' ) );

			if ( ! is_array( $lists ) ) {
				if ( is_wp_error( $lists ) ) {
					echo 'Error: Can not retrieve "' . esc_html( $options['custom_taxonomy'] ) . '" terms for video post: ' . esc_html( $lists->get_error_message() );
				}

				$lists = array();
			}

			// collection role required?
			if ( $options['role_collection'] ) {
				foreach ( $lists as $key => $collection ) {
					$lists[ $key ] = $collection = strtolower( trim( $collection ) );

					// is role
					if ( get_role( $collection ) ) { // video defines access roles
						$deny = 'This download requires special membership. Your current membership: ' . esc_html( self::getRoles() ) . '.';
						if ( self::hasRole( $collection ) ) { // has required role
							$deny = '';
							break;
						}
					}
				}
			}

			// exceptions
			if ( in_array( 'free', $lists ) ) {
				$deny = '';
			}

			if ( in_array( 'registered', $lists ) ) {
				if ( is_user_logged_in() ) {
					$deny = '';
				} else {
					$deny = 'Only registered users can watch this download. Please login first.' . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';
				}
			};

			if ( in_array( 'unpublished', $lists ) ) {
				$deny = 'This download has been unpublished.';
			}

			if ( $deny ) {
				// Use wp_kses to control what HTML is allowed
				$allowed_html = array(
					'a' => array(
						'href' => array(),
						'class' => array(),
					),
					'br' => array(),
					'div' => array(
						'class' => array(),
					),
				);
				
				$htmlCode .= wp_kses(str_replace( '#info#', $deny, html_entity_decode( stripslashes( $options['accessDenied'] ) ) ), $allowed_html);
				$htmlCode .= '<br>';
				$htmlCode .= do_shortcode( '[videowhisper_download_preview download="' . esc_attr( $download_id ) . '"]' ) . self::poweredBy();
				$htmlCode .= '<!--MicroPayments/videowhisper_download:end-->';
				return $htmlCode;
			}

			// update stats
			$views = get_post_meta( $download_id, 'download-views', true );
			if ( ! $views ) {
				$views = 0;
			}
			$views++;
			update_post_meta( $download_id, 'download-views', $views );
			update_post_meta( $download_id, 'download-lastview', time() );

			// display download:
			$thumbPath = get_post_meta( $download_id, 'download-thumbnail', true );

			// download
			$downloadPath = get_post_meta( $download_id, 'download-source-file', true );
			if ( $downloadPath ) {
				if ( file_exists( $downloadPath ) ) {
					$downloadURL = self::path2url( $downloadPath );
				}
			}

			$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment">';

			$htmlCode .= '<img class="ui left floated image" src="' . esc_url( self::path2url( $thumbPath ) ) . '" width="' . intval( $options['thumbWidth'] ) . 'px" height="' . intval( $options['thumbHeight'] ) . 'px" alt="' . esc_attr( $download->post_title ) . '" />';
			$htmlCode .= '<p>' . wp_kses_post( $download->post_content ) . '</p>';

			$htmlCode .= '<div class="ui divider"></div> <A class="ui button primary" HREF="' . esc_url( $downloadURL ) . '"> <i class="cloud download icon"></i>' . esc_html__( 'Download', 'paid-membership' ) . '</A>';

			$htmlCode .= '</div>';

			return $htmlCode;
		}

		static function videowhisper_download_preview( $atts ) {
			$atts = shortcode_atts( array( 'download' => '0' ), $atts, 'videowhisper_download_preview' );
			$atts = array_map('esc_attr', $atts);

			$download_id = intval( $atts['download'] );
			if ( ! $download_id ) {
				return 'shortcode_preview: Missing download id!';
			}

			$download = get_post( $download_id );
			if ( ! $download ) {
				return 'shortcode_preview: download #' . esc_html( $download_id ) . ' not found!';
			}

			$options = get_option( 'VWpaidMembershipOptions' );

			// res
			$vWidth  = esc_attr( $options['thumbWidth'] ) ;
			$vHeight = esc_attr( $options['thumbHeight'] );

			// snap
			$imagePath = get_post_meta( $download_id, 'download-snapshot', true );
			if ( $imagePath ) {
				if ( file_exists( $imagePath ) ) {
					$imageURL = esc_url( self::path2url( $imagePath ) );
				} else {
					self::updatePostThumbnail( $update_id );
				}
			}

			if ( ! $imagePath ) {
				$imageURL = esc_url( self::path2url( dirname( plugin_dir_path( __FILE__ ) ) . 'default_picture.png' ) );
			}
				$download_url = get_permalink( $download_id );

			$htmlCode = "<a href='$download_url'><IMG SRC='$imageURL' width='$vWidth' height='$vHeight'></a>";

			return $htmlCode;
		}

		static function videowhisper_download_import( $atts ) {

			if ( ! is_user_logged_in() ) {
				return esc_html__( 'Login is required to import downloads!', 'paid-membership' );
			}

			$current_user = wp_get_current_user();

			$options = get_option( 'VWpaidMembershipOptions' );

			if ( ! $options['downloads'] ) {
				return esc_html__( 'Downloads are disabled from plugin settings!', 'paid-membership' );
			}

			if ( ! self::hasPriviledge( $options['shareList'] ) ) {
				return esc_html__( 'You do not have permissions to share downloads!', 'paid-membership' );
			}

			$atts = shortcode_atts(
				array(
					'category'    => '',
					'collection'  => '',
					'owner'       => '',
					'path'        => '',
					'prefix'      => '',
					'tag'         => '',
					'picture'     => '',
					'description' => '',
				),
				$atts,
				'videowhisper_download_import'
			);
			$atts = array_map('esc_attr', $atts);

			if ( ! $atts['path'] ) {
				return 'videowhisper_download_import: Path required!';
			}

			if ( ! file_exists( $atts['path'] ) ) {
				return 'videowhisper_download_import: Path not found!';
			}

			if ( $atts['category'] ) {
				$categories = '<input type="hidden" name="category" id="category" value="' . esc_attr( $atts['category'] ) . '"/>';
			} else {
				$categories = '<label for="category">' . esc_html__( 'Category', 'paid-membership' ) . ': </label><div class="">' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown' ) . '</div>';
			}

			if ( $atts['collection'] ) {
				$collections = '<br><label for="collection">' . esc_html__( 'collection', 'paid-membership' ) . ': </label>' . $atts['collection'] . '<input type="hidden" name="collection" id="collection" value="' . esc_attr( $atts['collection'] ) . '"/>';
			} elseif ( current_user_can( 'edit_posts' ) ) {
				$collections = '<br><label for="collection">collection(s): </label> <br> <input size="48" maxlength="64" type="text" name="collection" id="collection" value="' . esc_attr( $username ) . '"/> ' . esc_html__( '(comma separated)', 'paid-membership' );
			} else {
				$collections = '<br><label for="collection">' . esc_html__( 'collection', 'paid-membership' ) . ': </label> ' . $username . ' <input type="hidden" name="collection" id="collection" value="' . esc_attr( $username ) . '"/> ';
			}

			if ( $atts['owner'] ) {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $atts['owner'] ) . '"/>';
			} else {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $current_user->ID ) . '"/>';
			}

			if ( $atts['tag'] != '_none' ) {
				if ( $atts['tag'] ) {
					$tags = '<br><label for="collection">' . esc_html__( 'Tags', 'paid-membership' ) . ': </label>' . esc_html( $atts['tag'] ) . '<input type="hidden" name="tag" id="tag" value="' . esc_attr( $atts['tag'] ) . '"/>';
				} else {
					$tags = '<br><label for="tag">' . esc_html__( 'Tag(s)', 'paid-membership' ) . ': </label> <br> <input size="48" maxlength="64" type="text" name="tag" id="tag" value=""/> (comma separated)';
				}
			}

			if ( $atts['picture'] != '_none' ) {
				if ( $atts['picture'] ) {
					$pictures = '<input type="hidden" name="picture" id="picture" value="' . esc_attr( $atts['picture'] ) . '"/>';
				} else {
					$pictures = '<div class="field><label for="picture">' . esc_html__( 'Picture', 'paid-membership' ) . ' </label> ' . self::pictureDropdown( $current_user->ID, 0 ) . '</div>';
				}
			} else {
				$pictures = '<input type="hidden" name="picture" id="picture" value="0"/>';
			}

			if ( $atts['description'] != '_none' ) {
				if ( $atts['description'] ) {
					$descriptions = '<br><label for="description">' . esc_html__( 'Description', 'paid-membership' ) . ': </label>' . esc_html( $atts['description'] ) . '<input type="hidden" name="description" id="description" value="' . esc_attr( $atts['description'] ) . '"/>';
				} else {
					$descriptions = '<br><label for="description">' . esc_html__( 'Description', 'paid-membership' ) . ': </label> <br> <input size="48" maxlength="256" type="text" name="description" id="description" value=""/>';
				}
			}

						$url = get_permalink();

					$htmlCode .= '<h3>' . esc_html__( 'Import downloads', 'paid-membership' ) . '</h3>' . esc_html( $atts['path'] . $atts['prefix'] ) ;

				$htmlCode .= '<form action="' . esc_url( $url ) . '" method="post">';

				$htmlCode .= $categories;
				$htmlCode .= $collections;
				$htmlCode .= $tags;
				$htmlCode .= $pictures;
				$htmlCode .= $descriptions;
				$htmlCode .= $owners;

				$htmlCode .= '<br>' . wp_kses_post ( self::importFilesSelect( $atts['prefix'], self::extensions_download(), $atts['path'] ) ) ;

				$htmlCode .= '<INPUT class="button button-primary" TYPE="submit" name="import" id="import" value="Import">';

				$htmlCode .= '<INPUT class="button button-primary" TYPE="submit" name="delete" id="delete" value="Delete">';

				$htmlCode .= '</form>';

			// $htmlCode .= html_entity_decode(stripslashes($options['customCSS']));

				return $htmlCode;
		}


		static function pictureDropdown( $userID, $default ) {
			$htmlCode = '';
			$htmlCode .= '<select class="ui dropdown v-select fluid" name="picture" id="picture">';
			$htmlCode .= '<option value="0" ' . ( $default ? '' : 'selected' ) . '>' . esc_html__( 'Default', 'paid-membership' ) . '</option>';

			$optionsPictures = get_option( 'VWpictureGalleryOptions' );

			if ( $optionsPictures ) {
				$args = array(
					'post_type'      => $optionsPictures['custom_post'],
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'post_author'    => $userID,
				);

				$postslist = get_posts( $args );

				if ( count( $postslist ) > 0 ) {
					$k = 0;
					foreach ( $postslist as $item ) {
						$htmlCode .= '<option value="' . esc_attr( $item->ID ) . '" ' . ( $default == $item->ID ? 'selected' : '' ) . '>' . esc_html( $item->post_title ) . '</option>';
					}
				}
			} else {
				$htmlCode .= '<option value="0" disabled>' . esc_html__( 'Install Picture Gallery plugin', 'paid-membership' ) . '</option>';
			}

			$htmlCode .= '</select>';

			return $htmlCode;
		}


		static function videowhisper_download_upload( $atts ) {

			if ( ! is_user_logged_in() ) {
				return esc_html__( 'Login is required to add downloads!', 'paid-membership' );
			}

			$options = self::getOptions();
			
			$current_user = wp_get_current_user();
			$userName     = $options['userName'];
			if ( ! $userName ) {
				$userName = 'user_nicename';
			}
			$username = $current_user->$userName;


			if ( ! $options['downloads'] ) {
				return esc_html__( 'Downloads are disabled from plugin settings!', 'paid-membership' );
			}

			if ( ! self::hasPriviledge( $options['shareList'] ) ) {
				return esc_html__( 'You do not have permissions to share downloads!', 'paid-membership' );
			}

			$atts = shortcode_atts(
				array(
					'category'    => '',
					'collection'  => '',
					'owner'       => '',
					'tag'         => '',
					'picture'     => '',
					'description' => '',
				),
				$atts,
				'videowhisper_download_upload'
			);
			$atts = array_map('esc_attr', $atts);

			$htmlCode = '';

			self::enqueueUI();

			$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_upload';

			if ( $atts['category'] ) {
				$categories = '<input type="hidden" name="category" id="category" value="' . esc_attr( $atts['category'] ) . '"/>';
			} else {
				$categories = '<div class="field><label for="category">' . esc_html__( 'Category', 'paid-membership' ) . ' </label> ' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown+fluid' ) . '</div>';
			}

			if ( $atts['collection'] ) {
				$collections = '<label for="collection">' . esc_html__( 'collection', 'paid-membership' ) . '</label>' . esc_html( $atts['collection'] ) . '<input type="hidden" name="collection" id="collection" value="' . esc_attr( $atts['collection'] ) . '"/>';
			} elseif ( current_user_can( 'edit_users' ) ) {
				$collections = '<br><label for="collection">' . esc_html__( 'Collection(s)', 'paid-membership' ) . '</label> <br> <input size="48" maxlength="64" type="text" name="collection" id="collection" value="' . esc_attr( $username ) . '" class="text-input"/> (comma separated)';
			} else {
				$collections = '<label for="collection">' . esc_html__( 'collection', 'paid-membership' ) . '</label> ' . $username . ' <input type="hidden" name="collection" id="collection" value="' . esc_attr(  $username ) . '"/> ';
			}

			if ( $atts['owner'] ) {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $atts['owner'] ) . '"/>';
			} else {
				$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr(  $current_user->ID ) . '"/>';
			}

			if ( $atts['tag'] != '_none' ) {
				if ( $atts['tag'] ) {
					$tags = '<br><label for="collection">' . esc_html__( 'Tags', 'paid-membership' ) . '</label>' . esc_html( $atts['tag'] ) . '<input type="hidden" name="tag" id="tag" value="' . esc_attr( $atts['tag'] ) . '"/>';
				} else {
					$tags = '<br><label for="tag">' . esc_html__( 'Tag(s)', 'paid-membership' ) . '</label> <br> <input size="48" maxlength="64" type="text" name="tag" id="tag" value="" class="text-input"/> (comma separated)';
				}
			}

			if ( $atts['picture'] != '_none' ) {
				if ( $atts['picture'] ) {
					$pictures = '<input type="hidden" name="picture" id="picture" value="' . esc_attr( $atts['picture'] ) . '"/>';
				} else {
					$pictures = '<div class="field><label for="picture">' . esc_html__( 'Picture', 'paid-membership' ) . ' </label> ' . self::pictureDropdown( $current_user->ID, 0 ) . '</div>';
				}
			} else {
				$pictures = '<input type="hidden" name="picture" id="picture" value="0"/>';
			}

			if ( $atts['description'] != '_none' ) {
				if ( $atts['description'] ) {
					$descriptions = '<br><label for="description">' . esc_html__( 'Description', 'paid-membership' ) . '</label>' . $atts['description'] . '<input type="hidden" name="description" id="description" value="' . $atts['description'] . '"/>';
				} else {
					$descriptions = '<br><label for="description">' . esc_html__( 'Description', 'paid-membership' ) . '</label> <br> <input size="48" maxlength="256" type="text" name="description" id="description" value="" class="text-input"/>';
				}
			}

				$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
				$iPod = stripos( $user_agent, 'iPod' );
				$iPhone = stripos( $user_agent, 'iPhone' );
				$iPad = stripos( $user_agent, 'iPad' );
				$Android = stripos( $user_agent, 'Android' );

			if ( $iPhone || $iPad || $iPod || $Android ) {
				$mobile = true;
			} else {
				$mobile = false;
			}

			$accepts = '';

			if ( $mobile ) {
				// https://mobilehtml5.org/ts/?id=23
				$mobiles = 'capture="camera"';
				// $accepts = 'accept="image/*;capture=camera"';
				$multiples = '';
				$filedrags = '';
			} else {
				$mobiles = '';
				// $accepts = 'accept="image/*"';
				$multiples = 'multiple="multiple"';
				$filedrags = '<div id="filedrag">' . esc_html__( 'or Drag & Drop files to this upload area<br>(select rest of options first)', 'paid-membership' ) . '</div>';
			}

					wp_enqueue_script( 'vwpm-upload', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/upload.js', array( 'jquery' ), '3.2.7', true );

				$submits = '<div id="submitbutton">
	<button class="ui button" type="submit" name="upload" id="upload">' . esc_html__( 'Upload Files', 'paid-membership' ) . '</button>';

	$nonce = wp_create_nonce('vwpg_upload_nonce');

	// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Form uses pre-escaped fragments.
	$htmlCode .= <<<EOHTML
<form class="ui form" id="upload" action="{$ajaxurl}" method="POST" enctype="multipart/form-data">
<input type="hidden" id="security_nonce" name="security_nonce" value="{$nonce}">

<fieldset>
{$categories}
{$collections}
{$tags}
{$pictures}
{$descriptions}
{$owners}
<input type="hidden" id="MAX_FILE_SIZE" name="MAX_FILE_SIZE" value="128000000" />
EOHTML;

				$htmlCode .= '<legend><h3>' . esc_html__( 'Add Download: File Upload', 'paid-membership' ) . '</h3></legend><div> <label for="fileselect">' . esc_html__( 'Files to upload', 'paid-membership' ) . '</label>';

				// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Form uses pre-escaped fragments.
				$htmlCode .= <<<EOHTML
	<br><input class="ui button" type="file" id="fileselect" name="fileselect[]" {$mobiles} {$multiples} {$accepts} />
{$filedrags}
{$submits}
</div>
EOHTML;

				$htmlCode .= '<p>' . esc_html__( 'Supported Extensions', 'paid-membership' ) . ': ' . esc_html( $options['download_extensions'] ) . '</p>';

				// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Static progress markup.
				$htmlCode .= <<<EOHTML
<div id="progress"></div>

</fieldset>
</form>

<script>
jQuery(document).ready(function(){
jQuery(".ui.dropdown").dropdown();
});
</script>


<STYLE>

#filedrag
{
 height: 100px;
 border: 1px solid #AAA;
 border-radius: 9px;
 color: #333;
 background: #eee;
 padding: 5px;
 margin-top: 5px;
 text-align:center;
}

#progress
{
padding: 4px;
margin: 4px;
}

#progress div {
	position: relative;
	background: #555;
	-moz-border-radius: 9px;
	-webkit-border-radius: 9px;
	border-radius: 9px;

	padding: 4px;
	margin: 4px;

	color: #DDD;

}

#progress div > span {
	display: block;
	height: 20px;

	   -webkit-border-top-right-radius: 4px;
	-webkit-border-bottom-right-radius: 4px;
	       -moz-border-radius-topright: 4px;
	    -moz-border-radius-bottomright: 4px;
	           border-top-right-radius: 4px;
	        border-bottom-right-radius: 4px;
	    -webkit-border-top-left-radius: 4px;
	 -webkit-border-bottom-left-radius: 4px;
	        -moz-border-radius-topleft: 4px;
	     -moz-border-radius-bottomleft: 4px;
	            border-top-left-radius: 4px;
	         border-bottom-left-radius: 4px;

	background-color: rgb(43,194,83);

	background-image:
	   -webkit-gradient(linear, 0 0, 100% 100%,
	      color-stop(.25, rgba(255, 255, 255, .2)),
	      color-stop(.25, transparent), color-stop(.5, transparent),
	      color-stop(.5, rgba(255, 255, 255, .2)),
	      color-stop(.75, rgba(255, 255, 255, .2)),
	      color-stop(.75, transparent), to(transparent)
	   );

	background-image:
		-webkit-linear-gradient(
		  -45deg,
	      rgba(255, 255, 255, .2) 25%,
	      transparent 25%,
	      transparent 50%,
	      rgba(255, 255, 255, .2) 50%,
	      rgba(255, 255, 255, .2) 75%,
	      transparent 75%,
	      transparent
	   );

	background-image:
		-moz-linear-gradient(
		  -45deg,
	      rgba(255, 255, 255, .2) 25%,
	      transparent 25%,
	      transparent 50%,
	      rgba(255, 255, 255, .2) 50%,
	      rgba(255, 255, 255, .2) 75%,
	      transparent 75%,
	      transparent
	   );

	background-image:
		-ms-linear-gradient(
		  -45deg,
	      rgba(255, 255, 255, .2) 25%,
	      transparent 25%,
	      transparent 50%,
	      rgba(255, 255, 255, .2) 50%,
	      rgba(255, 255, 255, .2) 75%,
	      transparent 75%,
	      transparent
	   );

	background-image:
		-o-linear-gradient(
		  -45deg,
	      rgba(255, 255, 255, .2) 25%,
	      transparent 25%,
	      transparent 50%,
	      rgba(255, 255, 255, .2) 50%,
	      rgba(255, 255, 255, .2) 75%,
	      transparent 75%,
	      transparent
	   );

	position: relative;
	overflow: hidden;
}

#progress div.success
{
    color: #DDD;
	background: #3C6243 none 0 0 no-repeat;
}

#progress div.failed
{
 	color: #DDD;
	background: #682C38 none 0 0 no-repeat;
}
</STYLE>
EOHTML;

			// $htmlCode .= html_entity_decode(stripslashes($options['customCSS']));

				return $htmlCode;
		}



		static function videowhisper_postdownloads( $atts ) {

			$options = get_option( 'VWpaidMembershipOptions' );

			$atts = shortcode_atts(
				array(
					'post'    => '',
					'perpage' => '8',
					'path'    => '',
				),
				$atts,
				'videowhisper_postdownloads'
			);
			$atts = array_map('esc_attr', $atts);

			if ( ! $atts['post'] ) {
				return 'No post id was specified, to manage post associated downloads.';
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This only toggles frontend display state.
			if ( ! empty( $_GET['collection_upload'] ) ) {
				$htmlCode .= '<A class="ui button" href="' . esc_url( remove_query_arg( 'collection_upload' ) ) . '">Done Uploading Downloads</A>';
			} else {
				$htmlCode .= '<div class="w-actionbox color_alternate"><h3>Manage Downloads</h3>';

				$channel = get_post( $atts['post'] );

				if ( $atts['path'] ) {
					$htmlCode .= '<p>Available ' . esc_html( $channel->post_title ) . ' downloads: ' . self::importFilesCount( sanitize_text_field( $channel->post_title ), self::extensions_download(), $atts['path'] ) . '</p>';
				}

				$link  = add_query_arg( array( 'collection_import' => sanitize_text_field( $channel->post_title ) ), get_permalink() );
				$link2 = add_query_arg( array( 'collection_upload' => sanitize_text_field( $channel->post_title ) ), get_permalink() );

				if ( $atts['path'] ) {
					$htmlCode .= ' <a class="ui button" href="' . esc_url($link) . '">Import</a> ';
				}
				$htmlCode .= ' <a class="ui button" href="' . esc_url($link2) . '">Upload</a> ';

				$htmlCode .= '</div>';
			}

			$htmlCode .= '<h4>Downloads</h4>';

			$htmlCode .= do_shortcode( '[videowhisper_downloads perpage="' . esc_attr( $atts['perpage'] ) . '" collection="' . esc_attr( $channel->post_name ) . '"]' );

			return $htmlCode;
		}


		static function videowhisper_postdownloads_process( $atts ) {

			$atts = shortcode_atts(
				array(
					'post'      => '',
					'post_type' => '',
					'path'      => '',
				),
				$atts,
				'videowhisper_postdownloads_process'
			);
			$atts = array_map('esc_attr', $atts);

			self::importFilesClean();

			$htmlCode = '';

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This only selects which upload form to render.
			if ( $channel_upload = isset( $_GET['collection_upload'] ) ? sanitize_file_name( wp_unslash( $_GET['collection_upload'] ) ) : '' ) {
				$htmlCode .= do_shortcode( '[videowhisper_download_upload collection="' . esc_attr( $channel_upload ). '"]' );
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This only selects which import form to render.
			if ( $channel_name = isset( $_GET['collection_import'] ) ? sanitize_file_name( wp_unslash( $_GET['collection_import'] ) ) : '' ) {
				$options = get_option( 'VWpaidMembershipOptions' );

				$url = add_query_arg( array( 'collection_import' => $channel_name ), get_permalink() );

				$htmlCode .= '<form id="videowhisperImport" name="videowhisperImport" action="' . esc_url( $url ) . '" method="post">';

				$htmlCode .= '<h3>Import <b>' . esc_html( $channel_name ) . '</b> Downloads to Collection</h3>';

				$htmlCode .= self::importFilesSelect( $channel_name, self::extensions_download(), $atts['path'] );

				$htmlCode .= '<input type="hidden" name="collection" id="collection" value="' . esc_attr( $channel_name ) . '">';

				// same category as post
					if ( $atts['post'] ) {
						$postID = $atts['post'];
					} else { // search by name
						$post_ids = get_posts(
							array(
								'name'           => $channel_name,
								'post_type'      => $atts['post_type'] ? $atts['post_type'] : 'any',
								'post_status'    => 'any',
								'posts_per_page' => 1,
								'fields'         => 'ids',
								'no_found_rows'  => true,
							)
						);
						$postID = ! empty( $post_ids ) ? absint( $post_ids[0] ) : 0;
					}

				if ( $postID ) {
					$cats = wp_get_post_categories( $postID );
					if ( count( $cats ) ) {
						$category = array_pop( $cats );
					}
					$htmlCode .= '<input type="hidden" name="category" id="category" value="' . esc_attr( $category ) . '">';
				}

				$htmlCode .= '<INPUT class="ui g-btn type_primary button button-primary" TYPE="submit" name="import" id="import" value="Import">';

				$htmlCode .= ' <INPUT class="ui g-btn type_primary button button-primary" TYPE="submit" name="delete" id="delete" value="Delete">';

				$htmlCode .= '</form>';
			}

			return $htmlCode;
		}

		// download shortcodes: end


	// content list
	static function videowhisper_content_list( $atts ) {

		$options = self::getOptions();

		$atts = shortcode_atts(
			array(
				'menu'            => sanitize_text_field( $options['listingsMenu'] ?? 'auto' ),
				'ids'             => '',
				'perpage'         => $options['perPageContent'],
				'perrow'          => '',
				'collection'      => '',
				'order_by'        => '',
				'category_id'     => '',
				'tabs' 			  => sanitize_text_field( $options['listingsTabs'] ?? 'auto' ),
				'select_type'     => '1',
				'select_access'   => '1',
				'select_category' => '1',
				'select_order'    => '1',
				'select_page'     => '1', // pagination
				'select_tags'     => '1',
				'select_name'     => '1',
				'include_css'     => '1',
				'tags'            => '',
				'name'            => '',
				'id'              => '',
				'author_id' 	  => '',
			),
			$atts,
			'videowhisper_content_list'
		);
		$atts = array_map( 'esc_attr', $atts );

		$id = $atts['id'];
		if ( ! $id ) {
			$id = uniqid();
		}

		self::enqueueUI();

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_content&menu=' . $atts['menu'] . '&pp=' . $atts['perpage'] . '&pr=' . $atts['perrow'] . '&collection=' . urlencode( $atts['collection'] ) . '&ob=' . $atts['order_by'] . '&cat=' . $atts['category_id'] . '&tabs=' . $atts['tabs'] . '&st=' . $atts['select_type']. '&sa=' . $atts['select_access']. '&sc=' . $atts['select_category'] . '&so=' . $atts['select_order'] . '&sp=' . $atts['select_page'] . '&sn=' . $atts['select_name'] . '&sg=' . $atts['select_tags'] . '&id=' . $id . '&tags=' . urlencode( $atts['tags'] ) . '&name=' . urlencode( $atts['name'] ) . '&ids=' . urlencode( $atts['ids'] ) ;

		if ($atts['author_id']) $ajaxurl .= '&author_id=' . intval($atts['author_id']);

		// Escape for JavaScript context without HTML entity encoding
		$escaped_ajaxurl = self::esc_url_for_js($ajaxurl);
			// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Context-escaped JavaScript template.
			$htmlCode = <<<HTMLCODE
<script type="text/javascript">
var aurl{$id} = '{$escaped_ajaxurl}';
var \$j = jQuery.noConflict();
var loader{$id};

	function loadContent{$id}(message){

	if (message)
	if (message.length > 0)
	{
	  \$j("#videowhisperContent{$id}").html(message);
	}

		if (loader{$id}) loader{$id}.abort();

		loader{$id} = \$j.ajax({
			url: aurl{$id},
			success: function(data) {
				\$j("#videowhisperContent{$id}").html(data);
				jQuery(".ui.dropdown:not(.multi,.fpsDropdown)").dropdown();
				jQuery(".ui.rating.readonly").rating("disable");
			}
		});
	}


	\$j(function(){
		loadContent{$id}();
		setInterval("loadContent{$id}('')", 30000);
	});

</script>

<div id="videowhisperContent{$id}">
 <div class="ui active inline text large loader">Loading content ... </div>
</div>

HTMLCODE;

		if ( $atts['include_css'] ) {
			$htmlCode .= '<!-- Content CSS -->' .'<STYLE>' .  html_entity_decode( stripslashes( $options['contentCSS'] ) ) . '</STYLE>';
		}

		//once per day check for new content not marked as premium/free
		if ( self::timeTo('updatePremium', 86400 ) ) self::updatePremium($options);

		return $htmlCode;
	}

	static function updatePremium($options)
	{
		//checks for new unmarked content

		//all paid content types
		$post_type = array();
		$postTypes         = explode( ',', $options['postTypesPaid'] );
		foreach ( $postTypes as $postType ) {
			$post_type[] = trim( $postType );
		}

	// query
	$args = array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'numberposts'      => 100,
	);

		// Not premium or free = not marked, yet. This daily maintenance query is
		// capped at 100 posts and needs the two existence checks to find new items.
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Intentional, bounded maintenance query over plugin-owned post metadata.
	$args['meta_query'] = array(
		'relation'    => 'AND',
		array(
			'key'     => 'vw_premium',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => 'vw_free',
			'compare' => 'NOT EXISTS',
		)
	);

	// get items
	$postslist = get_posts( $args );
	// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_query

	foreach ( $postslist as $post ) {
		self::isPremium($post->ID);
	}

	}

	static function vwpm_content() {

		$options = self::getOptions();
		// This public AJAX endpoint only reads published content.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A nonce is not required for read-only public filters.

		ob_clean();
		// output

		echo '<!-- vwpm_content AJAX -->';

		$perPage = isset( $_GET['pp'] ) ? absint( wp_unslash( $_GET['pp'] ) ) : 0;
		if ( ! $perPage ) {
			$perPage = absint( $options['perPageContent'] );
		}
		$perPage = min( $perPage, 100 );

		$collection = isset( $_GET['collection'] ) ? sanitize_file_name( wp_unslash( $_GET['collection'] ) ) : '';

		$id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '';

		$menu = isset( $_GET['menu'] ) ? sanitize_key( wp_unslash( $_GET['menu'] ) ) : 'auto';
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$isMobile = (bool) preg_match( '#\b(ip(hone|od|ad)|android|opera m(ob|in)i|windows (phone|ce)|blackberry|tablet|s(ymbian|eries60|amsung)|p(laybook|alm|rofile/midp|laystation portable)|nokia|fennec|htc[\-_]|mobile|up\.browser|[1-4][0-9]{2}x[1-4][0-9]{2})\b#i', $user_agent );
		if ( $menu == 'auto' && $isMobile )  $menu = false;		//auto disables on mobile

		$category = isset( $_GET['cat'] ) ? absint( wp_unslash( $_GET['cat'] ) ) : 0;

		$page = isset( $_GET['p'] ) ? absint( wp_unslash( $_GET['p'] ) ) : 0;
		$offset = $page * $perPage;

		$perRow = isset( $_GET['pr'] ) ? min( absint( wp_unslash( $_GET['pr'] ) ), 12 ) : 0;

			// Order only by the core date field or metadata exposed by the rating integration.
			$allowed_orderby = array(
				'post_date',
				'rand',
				'rateStarReview_rating',
				'rateStarReview_ratingNumber',
				'rateStarReview_ratingPoints',
			);
			$order_by = isset( $_GET['ob'] ) ? sanitize_key( wp_unslash( $_GET['ob'] ) ) : '';
			if ( ! in_array( $order_by, $allowed_orderby, true ) ) {
				$order_by = 'post_date';
			}

		// options
		$tabs = isset( $_GET['tabs'] ) ? sanitize_key( wp_unslash( $_GET['tabs'] ) ) : 'auto';
		if ( $tabs == 'auto' && $isMobile )  $tabs = false;		//auto disables on mobile

		$selectType = isset( $_GET['st'] ) ? absint( wp_unslash( $_GET['st'] ) ) : 0;
		$selectAccess = isset( $_GET['sa'] ) ? absint( wp_unslash( $_GET['sa'] ) ) : 0;

		$selectCategory = isset( $_GET['sc'] ) ? absint( wp_unslash( $_GET['sc'] ) ) : 0;
		$selectOrder = isset( $_GET['so'] ) ? absint( wp_unslash( $_GET['so'] ) ) : 0;
		$selectPage = isset( $_GET['sp'] ) ? absint( wp_unslash( $_GET['sp'] ) ) : 0;

		$selectName = isset( $_GET['sn'] ) ? absint( wp_unslash( $_GET['sn'] ) ) : 0;
		$selectTags = isset( $_GET['sg'] ) ? absint( wp_unslash( $_GET['sg'] ) ) : 0;


		// ids
		$id_in = [];
		$ids = isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '';
		if ( $ids ) {
			$id_in = array_filter( array_map( 'absint', explode( ',', $ids ) ) );
		}

		if ( ! is_array( $id_in ) ) {
			$id_in = array();
		}

		// tags,name search
		$tags = isset( $_GET['tags'] ) ? sanitize_text_field( wp_unslash( $_GET['tags'] ) ) : '';
		$name = isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '';
		if ( $name == 'undefined' ) {
			$name = '';
		}
		if ( $tags == 'undefined' ) {
			$tags = '';
		}

		$author_id = isset( $_GET['author_id'] ) ? absint( wp_unslash( $_GET['author_id'] ) ) : 0;

			//tabs
		$tabType = isset( $_GET['ttype'] ) ? sanitize_key( wp_unslash( $_GET['ttype'] ) ) : '';
		$tabAccess = isset( $_GET['tacc'] ) ? sanitize_key( wp_unslash( $_GET['tacc'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		//selected type
		if ( $tabType && $tabType !='all' ) $post_type = trim($tabType);
		else
		{
			//all paid content types
			$post_type = array();

			if ($tabType =='all' ) $postTypes = explode( ',', $options['postTypesPaid'] );
			else $postTypes = explode( ',', $options['postTypesPopular'] );
			if (!count($postTypes)) $postTypes = explode( ',', $options['postTypesPaid']); //fallback to all

			foreach ( $postTypes as $postType ) {
				$post_type[] = trim( $postType );
			}
		}

			// The public browser caps results at 100. These explicit access, taxonomy,
			// and rating filters are the documented content-discovery controls.
			// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_query,WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Intentional, bounded queries using registered metadata and taxonomies.
			// query
		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => $perPage,
			'offset'         => $offset,
			'order'          => 'DESC',
		);

		if ($author_id) $args['author'] = $author_id;

		if ( $ids ) {
			$args['post__in'] = $id_in;
		}

		switch ( $order_by ) {
			case 'post_date':
				$args['orderby'] = 'post_date';
				break;

			case 'rand':
				$args['orderby'] = 'rand';
				break;

			case 'rateStarReview_rating':
			case 'rateStarReview_ratingNumber':
			case 'rateStarReview_ratingPoints':
				$args['orderby']  = 'meta_value_num';
				$args['meta_key'] = $order_by;
				break;
		}

		if ( $collection ) {
			// Handle collection as custom taxonomy query
			$options = self::getOptions();
			if ( ! empty( $options['custom_taxonomy'] ) ) {
				if ( ! isset( $args['tax_query'] ) ) {
					$args['tax_query'] = array( 'relation' => 'AND' );
				}
				$args['tax_query'][] = array(
					'taxonomy' => $options['custom_taxonomy'],
					'field'    => 'slug',
					'terms'    => $collection,
				);
			}
		}

		if ( $category ) {
			$args['cat'] = $category;
		}

		if ( $tags ) {
			$tagList = explode( ',', $tags );
			foreach ( $tagList as $key => $value ) {
				$tagList[ $key ] = trim( $tagList[ $key ] );
			}

			if ( ! isset( $args['tax_query'] ) ) {
				$args['tax_query'] = array( 'relation' => 'AND' );
			}
			
			$args['tax_query'][] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'slug',
				'operator' => 'AND',
				'terms'    => $tagList,
			);
		}

		if ( $name ) {
			$args['s'] = $name;
		}

		switch ( $tabAccess )
		{
			case 'subscription':
				$args['meta_query'] = array(
					'relation'    => 'AND',
					array(
						'key'     => 'vw_subscription_tier',
						'compare' => 'EXISTS',
					)
					/*,
					array(
						'key'     => 'vw_subscription_tier',
						'value'   => '0',
						'compare' => '!=',
					)
					*/
				);



				break;

				case 'paid':

					$args['meta_query'] = array(
						'relation'    => 'AND',
						array(
							'key'     => 'vw_paid',
							'compare' => 'EXISTS',
						)
					);
					/*
					$args['meta_query'] = array(
						'relation'    => 'OR',
						array(
							'key'     => 'micropayments_price',
							'compare' => 'EXISTS',
						),
						array(
							'key'     => 'vw_micropay_price',
							'compare' => 'EXISTS',
						),
						array(
							'key'     => 'myCRED_sell_content',
							'compare' => 'EXISTS',
						)
					);*/
					break;

					case 'premium':

						$args['meta_query'] = array(
							'relation'    => 'AND',
							array(
								'key'     => 'vw_premium',
								'compare' => 'EXISTS',
							)
						);

						/*
						$args['meta_query'] = array(
							'relation'    => 'OR',
							array(
								'key'     => 'vw_subscription_tier',
								'compare' => 'EXISTS',
							),
							array(
								'key'     => 'micropayments_price',
								'compare' => 'EXISTS',
							),
							array(
								'key'     => 'vw_micropay_price',
								'compare' => 'EXISTS',
							),
							array(
								'key'     => 'myCRED_sell_content',
								'compare' => 'EXISTS',
							)
						);
						*/

						break;

				case 'free':

					$args['meta_query'] = array(
						'relation'    => 'AND',
						array(
							'key'     => 'vw_free',
							'compare' => 'EXISTS',
						)
					);
					/*
					$args['meta_query'] = array(
						'relation'    => 'AND',
						array(
							'key'     => 'vw_subscription_tier',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => 'micropayments_price',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => 'vw_micropay_price',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => 'myCRED_sell_content',
							'compare' => 'NOT EXISTS',
						)
					);
					*/
					break;

			default:
			//no access args
			break;
		}

		// user permissions
		$isAdministrator = 0;
		$isID = 0;
		$pmEnabled = 0;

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
			// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_query,WordPress.DB.SlowDBQuery.slow_db_query_tax_query

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_content&menu=' . $menu . '&pp=' . $perPage . '&pr=' . $perRow . '&collection=' . urlencode( $collection ) . '&ob=' . $order_by . '&tabs=' . $tabs . '&st=' . $selectType . '&sa=' . $selectAccess . '&sc=' . $selectCategory . '&so=' . $selectOrder . '&sn=' . $selectName . '&sg=' . $selectTags . '&sp=' . $selectPage . '&id=' . $id;

		if ($author_id) $ajaxurl .= '&author_id=' . $author_id;

		// without page: changing goes to page 1 but selection persists
		$ajaxurlC = $ajaxurl . '&ttype=' . $tabType . '&tacc=' . $tabAccess . '&cat=' . $category . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); // sel ord
		$ajaxurlO = $ajaxurl . '&ttype=' . $tabType . '&tacc=' . $tabAccess . '&ob=' . $order_by . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); // sel cat

		$ajaxurlCO = $ajaxurl . '&ttype=' . $tabType . '&tacc=' . $tabAccess . '&cat=' . $category . '&ob=' . $order_by; // select tag name

		$ajaxurlA = $ajaxurl . '&ttype=' . $tabType . '&tacc=' . $tabAccess . '&cat=' . $category . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); //reload, page


		$ajaxurlT = $ajaxurl . '&tacc=' . $tabAccess . '&cat=' . $category . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); //type
		$ajaxurlAC = $ajaxurl . '&ttype=' . $tabType . '&cat=' . $category . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); //access

	// The dynamic values emitted below are escaped for their HTML, attribute, URL,
	// or JavaScript-string context before this markup is assembled.
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
	//start tabs
if ( $tabs && ( $selectType || $selectAccess) ) {

echo '<div class="ui tabular menu small stackable">';

	if ($selectType)
	{
	echo '<a class="' . ( $tabType ? '' : 'active' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlT ) . '&ttype=\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading content', 'paid-membership' ) . '...</div>\')">' . esc_html__( 'Popular', 'paid-membership' ) . '</a> ';

	if ( class_exists( 'VWvideoShare' ) )  echo '<a class="' . ( $tabType == 'all' ? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlT ) . '&ttype=' . 'all'  . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading content', 'paid-membership' ) . '...</div>\')">' . esc_html__( 'All', 'paid-membership' ) . '</a> ';

	if ( class_exists( 'VWvideoShare' ) )  echo '<a class="' . ( $tabType == 'video' ? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlT ) . '&ttype=' . 'video'  . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading content', 'paid-membership' ) . '...</div>\')">' . esc_html__( 'Videos', 'paid-membership' ) . '</a> ';

	if ( class_exists( 'VWpictureGallery' ) )  echo '<a class="' . ( $tabType == 'picture' ? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlT ) . '&ttype=' . 'picture'  . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading content', 'paid-membership' ) . '...</div>\')">' . esc_html__( 'Pictures', 'paid-membership' ) . '</a> ';

	if ( class_exists( 'WooCommerce' ) ) echo '<a class="' . ( $tabType == 'product' ? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlT ) . '&ttype=' . 'product'  . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading content', 'paid-membership' ) . '...</div>\')">' . esc_html__( 'Products', 'paid-membership' ) . '</a> ';
	}

	//right access menu
	if ($selectAccess)
	{
	echo '<div class="right menu">';

		foreach ( [  esc_html__( 'premium', 'paid-membership' ), esc_html__( 'subscription', 'paid-membership' ), esc_html__( 'paid', 'paid-membership' ), esc_html__( 'free', 'paid-membership' ) ] as $access ) {
			echo '<a class="' . ( $tabAccess == $access? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlAC ) . '&tacc=' . esc_attr( $access ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading content', 'paid-membership' ) . '...</div>\')">' . esc_html( ucwords($access) ) . '</a> ';
		}

		echo '<a class="' . ( $tabAccess ? '' : 'active' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlAC ) . '&tacc=\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading content', 'paid-membership' ) . '...</div>\')">' . esc_html__( 'Any', 'paid-membership' ) . '</a> ';
	echo '</div>';
	}

echo '</div>';

} 

//start menu
if ( $menu ) {
			echo '
<style>
	.vwItemsSidebar {
    grid-area: sidebar;
  }

  .vwItemsContent {
    grid-area: content;
  }

.vwItemsWrapper {
    display: grid;
    grid-gap: 4px;
    grid-template-columns: auto 120px;
    grid-template-areas: "content sidebar";
    color: #444;
  }

  .ui .title { height: auto !important; background-color: inherit !important}
  .ui .content {margin: 0 !important; }
  .vwItemsSidebar .accordion {padding: 0 !important; }
  .vwItemsSidebar .menu { max-width: 120px !important;}

  /* Hide sidebar on narrow screens */
@media (max-width: 768px) {
    .vwItemsSidebar {
        display: none;
    }

    /* Adjust the grid-template-areas to only show the content area on narrow screens */
    .vwItemsWrapper {
        grid-template-columns: auto; /* Use a single column layout */
        grid-template-areas: "content"; /* Only display the content area */
    }
}

 </style>
 <div class="vwItemsWrapper">
 <div class="vwItemsSidebar">';

			if ( $selectCategory ) {
				echo '
<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' accordion small basic compact segment">

  <div class="active title">
    <i class="dropdown icon"></i>
    ' . esc_html__( 'Category', 'paid-membership' ) . ' ' . ( esc_html( $category ) ? '<i class="check icon small"></i>' : '' ) . '
  </div>
  <div class="active content">
  <div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' vertical menu small compact">
  ';
				echo '  <a class="' . ( $category == 0 ? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlO ) . '&cat=0\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading category', 'paid-membership' ) . '...</div>\')">' . esc_html__( 'All Categories', 'paid-membership' ) . '</a> ';

				$categories = get_categories( array( 'taxonomy' => 'category' ) );
				foreach ( $categories as $cat ) {
					echo '  <a class="' . ( $category == $cat->term_id ? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlO ) . '&cat=' . esc_attr( $cat->term_id ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Loading category', 'paid-membership' ) . '...</div>\')">' . esc_html( $cat->name ) . '</a> ';
				}

				echo '</div>

  </div>
</div>';
			}

			if ( $selectOrder ) {

				$optionsOrders = array(
					'post_date'  => esc_html__( 'Added Recently', 'paid-membership' ),
					'rand'       => esc_html__( 'Random', 'paid-membership' ),
				);

				if ( $options['rateStarReview'] ) {
					$optionsOrders['rateStarReview_rating']       = esc_html__( 'Rating', 'paid-membership' );
					$optionsOrders['rateStarReview_ratingNumber'] = esc_html__( 'Ratings Number', 'paid-membership' );
					$optionsOrders['rateStarReview_ratingPoints'] = esc_html__( 'Rate Popularity', 'paid-membership' );

					if ( $category ) {
						$optionsOrders[ 'rateStarReview_rating_category' . $category ]       = esc_html__( 'Rating', 'paid-membership' ) . ' ' . esc_html__( 'in Category', 'paid-membership' );
						$optionsOrders[ 'rateStarReview_ratingNumber_category' . $category ] = esc_html__( 'Ratings Number', 'paid-membership' ) . ' ' . esc_html__( 'in Category', 'paid-membership' );
						$optionsOrders[ 'rateStarReview_ratingPoints_category' . $category ] = esc_html__( 'Rate Popularity', 'paid-membership' ) . ' ' . esc_html__( 'in Category', 'paid-membership' );
					}
				}

				echo '
<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' accordion small basic compact segment">

  <div class="title ' . esc_attr( $options['interfaceClass'] ) . '">
    <i class="dropdown icon"></i>
    ' . esc_html__( 'Order By', 'paid-membership' ) . ' ' . ( $order_by != 'default' ? '<i class="check icon small"></i>' : '' ) . '
  </div>
  <div class="' . ( $order_by != 'default' ? 'active' : '' ) . ' content">
  <div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' vertical menu small">
  ';

				foreach ( $optionsOrders as $key => $value ) {
					echo '  <a class="' . ( $order_by == $key ? 'active' : '' ) . ' item" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlC ) . '&ob=' . esc_attr( $key ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>' . esc_html__( 'Ordering Rooms', 'paid-membership' ) . '...</div>\')">' . esc_html( $value ) . '</a> ';
				}

				echo '</div>

  </div>
</div>';

			}

			echo '
<PRE style="display: none"><SCRIPT language="JavaScript">
jQuery(document).ready(function()
{
jQuery(".ui.accordion").accordion({exclusive:false});
});
</SCRIPT></PRE>
';
			echo '</div><div class="vwItemsContent">';
		}

		//end menu

		// options
		// echo '<div class="videowhisperListOptions">';
		// $htmlCode .= '<div class="ui form"><div class="inline fields">';

		echo '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' tiny equal width form"><div class="inline fields tiny">';


 if (!$tabs)
 {
	//display tab options as dropdowns 

	if ( $selectType ) {
	echo '<div class="field">';
	echo '<select class="ui dropdown v-select fluid" id="ttype' . esc_attr( $id ) . '" name="ttype' . esc_attr( $id ) . '" onchange="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlT ) . '&ttype=\'+ this.value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading content...</div>\')">';
	echo '<option value="">' . esc_html__( 'Type', 'paid-membership' ) . '</option>';
	echo '<option value="all"' . ( $tabType == 'all' ? ' selected' : '' ) . '>' . esc_html__( 'All', 'paid-membership' ) . '</option>';
	if ( class_exists( 'VWvideoShare' ) )  echo '<option value="video"' . ( $tabType == 'video' ? ' selected' : '' ) . '>' . esc_html__( 'Videos', 'paid-membership' ) . '</option>';
	if ( class_exists( 'VWpictureGallery' ) ) echo '<option value="picture"' . ( $tabType == 'picture' ? ' selected' : '' ) . '>' . esc_html__( 'Pictures', 'paid-membership' ) . '</option>';
	if ( class_exists( 'WooCommerce' ) ) echo '<option value="product"' . ( $tabType == 'product' ? ' selected' : '' ) . '>' . esc_html__( 'Products', 'paid-membership' ) . '</option>';
	echo '</select>';
	echo '</div>';
	}

	if ( $selectAccess ) {
	echo '<div class="field">';
	echo '<select class="ui dropdown v-select fluid" id="tacc' . esc_attr( $id ) . '" name="tacc' . esc_attr( $id ) . '" onchange="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlAC ) . '&tacc=\'+ this.value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading content...</div>\')">';
	echo '<option value="">' . esc_html__( 'Access', 'paid-membership' ) . '</option>';
	foreach ( [  esc_html__( 'premium', 'paid-membership' ), esc_html__( 'subscription', 'paid-membership' ), esc_html__( 'paid', 'paid-membership' ), esc_html__( 'free', 'paid-membership' ) ] as $access ) {
		echo '<option value="' . esc_attr( $access ) . '"' . ( $tabAccess == $access ? ' selected' : '' ) . '>' . esc_html( ucwords($access) ) . '</option>';
	}
	echo '<option value="">' . esc_html__( 'Any', 'paid-membership' ) . '</option>';
	echo '</select>';
	echo '</div>';
	}
}


		if ( $selectCategory && ! $menu ) {
			echo '<div class="field">' . wp_dropdown_categories( 'show_count=0&echo=0&name=category' . esc_attr( $id ) . '&hide_empty=1&class=ui+dropdown+fluid+v-select&show_option_all=' . esc_html__( 'All', 'paid-membership' ) . '&selected=' . esc_attr( $category ) ) . '</div>';
			echo '<script>var category' . esc_attr( $id ) . ' = document.getElementById("category' . esc_attr( $id ) . '"); 			category' . esc_attr( $id ) . '.onchange = function(){aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlO ) . '&cat=\'+ this.value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading category...</div>\')}
			</script>';
		}

		if ( $selectOrder && ! $menu ) {
			echo '<div class="field"><select class="ui dropdown v-select fluid" id="order_by' . esc_attr( $id ) . '" name="order_by' . esc_attr( $id ) . '" onchange="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlC ) . '&ob=\'+ this.value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Ordering content...</div>\')">';
			echo '<option value="">' . esc_html__( 'Order By', 'paid-membership' ) . ':</option>';
			echo '<option value="post_date"' . ( $order_by == 'post_date' ? ' selected' : '' ) . '>' . esc_html__( 'Date Added', 'paid-membership' ) . '</option>';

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
				echo '<div class="field" data-tooltip="Tags, Comma Separated"><div class="ui left icon input fluid"><i class="tags icon"></i><INPUT class="videowhisperInput" type="text" size="12" name="tags" id="tags" placeholder="' . esc_html__( 'Tags', 'paid-membership' ) . '" value="' . esc_attr( htmlspecialchars( $tags ) ) . '">
					</div></div>';
			}

			if ( $selectName ) {
				echo '<div class="field"><div class="ui left corner labeled input fluid"><INPUT class="videowhisperInput" type="text" size="12" name="name" id="name" placeholder="' . esc_html__( 'Name', 'paid-membership' ) . '" value="' . esc_attr( htmlspecialchars( $name ) ) . '">
  <div class="ui left corner label">
    <i class="asterisk icon"></i>
  </div>
					</div></div>';
			}

			// search button
			echo '<div class="field" data-tooltip="Search by Tags and/or Name"><button class="ui icon button tiny" type="submit" name="submit" id="submit" value="' . esc_html__( 'Search', 'paid-membership' ) . '" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlCO ) . '&tags=\' + document.getElementById(\'tags\').value +\'&name=\' + document.getElementById(\'name\').value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Searching content...</div>\')"><i class="search icon"></i></button></div>';
		}

		// reload button
		if ( $selectCategory || $selectOrder || $selectTags || $selectName ) {
			echo '<div class="field"></div> <div class="field" data-tooltip="Reload"><button class="ui icon button tiny" type="submit" name="reload" id="reload" value="' . esc_html__( 'Reload', 'paid-membership' ) . '" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlA ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Reloading content...</div>\')"><i class="sync icon"></i></button></div>';
		}
		echo '</div></div>';

		// list CONTENT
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

				// $views = get_post_meta($item->ID, 'download-views', true) ;
				// if (!$views) $views = 0;

				$age = self::humanAge( time() - strtotime( $item->post_date ) );

				$info = '' . esc_html__( 'Title', 'paid-membership' ) . ': ' . esc_html( $item->post_title ) . "\r\n" . esc_html__( 'Age', 'paid-membership' ) . ': ' . esc_html( $age );
				// $views .= ' ' . esc_html__('views', 'paid-membership');

				$canEdit = 0;
				if ( $options['editContent'] ?? false ) {
					if ( $isAdministrator || ( $isID && $item->post_author == $isID ) ) {
						$canEdit = 1;
					}
				}

				//preview v

				$imageURL = get_the_post_thumbnail_url( $item->ID, 'post-thumbnail' );
				if ( ! $imageURL ) {
					$imageURL = plugin_dir_url( dirname( __FILE__ ) ) . '/default_picture.png';
				};
				$previewCode = '<IMG class="videowhisperPreviewImg" src="' . esc_url( $imageURL ) . '" width="' . intval( $options['thumbWidth'] ) . 'px" height="' . intval( $options['thumbHeight'] ) . 'px" ALT="' . esc_attr( $info ) . '">';

						// get preview video
						$previewVideo  = '';

						if (!$isMobile)
						{

						$videoID = $item->ID;

						//PaidVideochat
						$video_teaser = get_post_meta(  $item->ID, 'video_teaser', true );
						if ($video_teaser) $videoID = $video_teaser;

						//Video Share VOD
						$videoAdaptive = get_post_meta( $videoID, 'video-adaptive', true );
						if ( is_array( $videoAdaptive ) ) 
							if ( array_key_exists( 'preview', $videoAdaptive ) ) 
								if ( $videoAdaptive['preview'] ?? false) 
									if ( $videoAdaptive['preview']['file'] ?? false) 
										if ( file_exists( $videoAdaptive['preview']['file'] ) ) {
											$previewVideo = $videoAdaptive['preview']['file'];
										} 
						
						if ($previewVideo)	$previewCode = '<video class="videowhisperPreviewVideo" muted poster="' . esc_url( $imageURL ) . '" preload="none"><source src="' . esc_url( self::path2url( $previewVideo ) ) . '" type="video/mp4">' . $previewCode . '</video>'; //previously escaped original $previewCode

						}
													
				echo '<div class="videowhisperContent">';
					echo '<a href="' . esc_url( get_permalink( $item->ID ) ) . '" title="' . esc_attr( $info ) . '"><div class="videowhisperContentTitle">' . esc_html( wp_trim_words( $item->post_title, 5) ) . '</div></a>';

				echo '<div class="videowhisperContentType">' . esc_html( ucwords( $item->post_type ) ) . '</div>';

				echo '<div class="videowhisperContentDate">' . esc_html( $age ) . '</div>';
				// echo '<div class="videowhisperContentViews">' . $views . '</div>';

				$data  = self::contentData( $item->ID, $options );
				$price = floatval( $data['price'] );
				if ( $price ) {
					echo '<div class="videowhisperContentPrice"><div class ="ui tag label tiny ' . ( $price ? 'red' : 'green' ) . '">' . ( $price ? '<i class="money bill alternate icon"></i> ' . esc_html( $data['price'] ) : 'Free' ) . '</div></div>';
				}

				if ( $data['subscription_tier'] ) {
					echo '<div class="videowhisperContentSubscription"><div class ="ui tag label tiny orange"> <i class="lock icon"></i> ' . esc_html__( 'Subscription', 'paid-membership' ) . '</div></div>';
				}
				$ratingCode = '';
				if ( $options['rateStarReview'] ) {
					$rating = floatval( get_post_meta( $item->ID, 'rateStarReview_rating', true ) );
					$max    = 5;
					// if ($rating > 0) $ratingCode = ''; // . number_format($rating * $max,1)  . ' / ' . $max
					if ( $rating > 0 ) {
						echo '<div class="videowhisperContentRating"><div class="ui yellow star rating readonly" data-rating="' . esc_attr( round( $rating * $max ) ) . '" data-max-rating="' . esc_attr( $max ) . '"></div></div>';
					}
				}

				if ( $pmEnabled && $canEdit ) {
					echo '<a href="' . esc_url( add_query_arg( 'editID', intval( $item->ID ), get_permalink( $options['p_videowhisper_content_edit'] ) ) ) . '"><div class="videowhisperContentEdit"><i class="edit icon"></i> ' . esc_html__( 'Edit', 'paid-membership' ) . '</div></a>';
				}

					echo '<a href="' . esc_url( get_permalink( $item->ID ) ) . '" title="' . esc_attr( $info ) . '">' . $previewCode . '</a>';

				echo '</div>
					';

				$k++;
			}
		} else {
			echo esc_html__( 'No content.', 'paid-membership' );
		}

		// pagination
		if ( $selectPage ) {
			echo '<BR style="clear:both"><div class="ui form"><div class="inline fields">';

			if ( $page > 0 ) {
				echo ' <a class="ui labeled icon button" href="JavaScript: void()" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlA ) . '&p=' . intval( $page - 1 ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading previous page...</div>\'); "><i class="left arrow icon"></i> ' . esc_html__( 'Previous', 'paid-membership' ) . '</a> ';
			}

			echo '<a class="ui labeled button" href="#"> ' . esc_html__( 'Page', 'paid-membership' ) . ' ' . intval( $page + 1 ) . ' </a>';

			if ( count( $postslist ) >= $perPage ) {
				echo ' <a class="ui right labeled icon button" href="JavaScript: void()" onclick="aurl' . esc_attr( $id ) . '=\'' . self::esc_url_for_js( $ajaxurlA ) . '&p=' . intval( $page + 1 ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading next page...</div>\'); ">' . esc_html__( 'Next', 'paid-membership' ) . ' <i class="right arrow icon"></i></a> ';
			}
		}

		//close layout with menu
		if ( $menu ) echo '</div></div>';

		echo '
		<PRE style="display: none"><SCRIPT language="JavaScript">
		jQuery(document).ready(function()
		{
	
		var hHandlers = jQuery(".videowhisperContent").hover( hoverVideoWhisperContent, outVideoWhisperContent );
		
		function hoverVideoWhisperContent(e) {
		   var vid = jQuery(\'video\', this).get(0);
		   if (vid) vid.play();
		}
		
		function outVideoWhisperContent(e) {
			 var vid = jQuery(\'video\', this).get(0);
			 if (vid) vid.pause();
		}
		});
		</SCRIPT></PRE>
		';
			echo self::scriptThemeMode($options);
			// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

		// output end
		die;
	}


static function scriptThemeMode($options)
{
	$theme_mode = '';
	
	//check if using the FansPaysite theme and apply the dynamic theme mode
	if (function_exists('fanspaysite_get_current_theme_mode')) $theme_mode = fanspaysite_get_current_theme_mode();
	else $theme_mode = '';

	if (!$theme_mode) $theme_mode = $options['themeMode'] ?? '';

	if (!$theme_mode) return '<!-- No theme mode -->';

		$fanspaysite_active = function_exists('fanspaysite_get_current_theme_mode');

		// JavaScript function to apply the theme mode
		return '<script>
		(function () {
		var micropaymentsFansPaysiteActive = ' . ( $fanspaysite_active ? 'true' : 'false' ) . ';
		function micropaymentsSetConfiguredTheme(theme) {
				if (theme === "auto") {
					if (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) {
						document.body.dataset.theme = "dark";
				} else {
					document.body.dataset.theme = "";
				}
			} else {
				document.body.dataset.theme = theme;
			}

				if (document.body.dataset.theme == "dark")
				{
					if (!micropaymentsFansPaysiteActive) {
						jQuery("body").find(".ui").addClass("inverted");
					}
					jQuery("body").addClass("inverted");
				}else
				{
					if (!micropaymentsFansPaysiteActive) {
						jQuery("body").find(".ui").removeClass("inverted");
					}
					jQuery("body").removeClass("inverted");
				}

		}

		micropaymentsSetConfiguredTheme("' . esc_js($theme_mode) . '");
		})();

		</script>';
	}


	// subscribe to authors

	static function subscription_terminate( $clientID, $authorID ) {
		delete_user_meta( $clientID, 'vw_client_subscription_' . $authorID );

		$client_subscriptions = get_user_meta( $clientID, 'vw_client_subscriptions', true );
		if ( ! is_array( $client_subscriptions ) ) {
			$client_subscriptions = array();
		}
		unset( $client_subscriptions[ $authorID ] );
		update_user_meta( $clientID, 'vw_client_subscriptions', $client_subscriptions );

		$provider_subscribers = get_user_meta( $authorID, 'vw_provider_subscribers', true );
		if ( ! is_array( $provider_subscribers ) ) {
			$provider_subscribers = array();
		}
		unset( $provider_subscribers[ $clientID ] );
		update_user_meta( $authorID, 'vw_provider_subscribers', $provider_subscribers );

		// buddypress/buddyboss friendship
		if ( function_exists( 'friends_remove_friend' ) ) {
			friends_remove_friend( $clientID, $authorID );
		}
	}


	static function packages_process( $customer_id = 0, $verbose = 0 ) {
		// process all client token package purchases

		if ( ! function_exists( 'wc_get_order_types' ) || ! function_exists( 'wc_get_orders' ) || ! function_exists( 'wc_get_products' ) ) {
			return 'WooCommerce functions not detected!';
		}

		$htmlCode = '';

			// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- WooCommerce's product data API is required to locate package products by their plugin metadata.
			$packages = wc_get_products(array(
			'limit'        => -1, // Retrieves all products
			'status'       => 'publish',
			'type'         => 'simple', // Add if you are looking for a specific type of product, e.g., 'simple', 'variable', etc.
			'meta_key'     => 'micropayments_tokens', // Specify the meta key to check for existence.
			'meta_value'   => '', // Required if 'meta_compare' is used.
			'meta_compare' => 'EXISTS' // Ensures only products with this meta key are returned.
			));
			// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value

		$packageIDs    = array();
		$packageTokens = array();

		if ( $packages ) {
			foreach ( $packages as $package ) {
				$packageID =  $package->get_id();
				$packageIDs[]                    = $packageID;
				$packageTokens[$packageID ]   = $package->get_meta('micropayments_tokens');
				$packageProducts[ $packageID ] = $package;
			//	if ($verbose) $htmlCode .= 'Package #'  . $packageID . ' '. $package->get_name() . ' = ' . $packageTokens[ $packageID ] . 'tokens, ';
			//	if ($verbose) var_dump($package);
			}
		} else {
			return 'No token packages.';
			if ($verbose) $htmlCode .= ' Query Args: '. wp_json_encode($args);
		}

		$htmlCode .= "\n" . count( $packageIDs ) . ' Package IDs: ' . implode( ',', $packageIDs ) .  "\n" . ' Orders: ';

		// GET USER ORDERS completed
		$args = array(
			'limit'        => -1, // Get all orders
			'orderby'      => 'date',
			'order'        => 'DESC',
			/*
			'meta_query'  => array(
				array(
					'key'     => 'micropayments_processed',
					'compare' => 'NOT EXISTS',
				),
			),*/
			// Only add customer user meta query if $customer_id is set
			'post_type'   => 'shop_order',
			'post_status' => 'wc-completed',
		);

		if ( $customer_id ) {
			// If customer ID is set, filter by customer ID
		    $args['customer'] = $customer_id;

			/*
			$args['meta_query'][] = array(
				'key'   => '_customer_user',
				'value' => $customer_id,
			);
			*/
		}

		$customer_orders = wc_get_orders( $args );

		// Filter orders to find those without 'micropayments_processed' meta key
		$customer_orders = array_filter($customer_orders, function ($order) {
			return !$order->get_meta('micropayments_processed', true);
		});

		// LOOP THROUGH ORDERS AND GET PRODUCT IDS
		if ( $customer_orders && is_array( $customer_orders ) ) {
			foreach ( $customer_orders as $customer_order ) {
				$order_id =  $customer_order->get_id(); //$customer_order->ID;
				$order   = wc_get_order( $order_id );
				$user_id = $order->get_user_id(); //$order->user_id;

				if ($verbose) $htmlCode .= 'Order #' . $order_id . ' by user #' . $user_id . ' ' ;

				if ( $order->get_meta('micropayments_processed') )
				{
					if ($verbose) $htmlCode .= ' = skipped because already processed! ';
					break;
				}

				if (!$user_id)
				{
					$htmlCode .= 'Unable to process: No user id for order #' . $order_id . ' ';
					$order->update_meta_data( 'micropayments_processed', 1 ); // mark order as processed by micropayments
					$order->update_meta_data( 'micropayments_skipped', 'no user id' ); // mark as skipped due to error (no user id)
					$order->save();
					break;
				}

				$items = $order->get_items();
				if ($verbose) $htmlCode .= 'contains ' . count( $items ) . ' order items: ';

				foreach ( $items as $item ) {
					$product_name = $item->get_name();
    				$product_id = $item->get_product_id();
					if ($verbose) $htmlCode .= 'Item #' . $item->get_id() . ' ' . $product_name . ' #' . $product_id . ', ';

					if ( $product_id && in_array( $product_id, $packageIDs ) ) {     // if product is package
						$tokens     = $packageTokens[ $product_id ];
						$product    = $packageProducts[ $product_id ];

						self::transaction( 'micropayments_package_order', $user_id, $tokens, esc_html__( 'Tokens Package', 'paid-membership' ) . ': <a href="' . $product->get_permalink() . '">' . esc_html( $product_name ) . '</a> ' . esc_html__( 'Order', 'paid-membership' ) . ' #' . $order_id , null, $product_id );
						if ($verbose) $htmlCode .= 'Transaction: ' . $tokens . 'tokens allocated for user #' . $user_id . '. ';
						$order->update_meta_data( 'micropayments_processed', 1 ); // mark order as processed by micropayments
						$order->save();

					} else {
						if ($verbose) $htmlCode .= 'No package for product #' . $product_id . ', ';
						$order->update_meta_data( 'micropayments_processed', 1 ); // mark order as processed by micropayments
						$order->update_meta_data( 'micropayments_skipped', 'no package' ); // mark as skipped due to error (not package)
						$order->save();
					}
				}

				//update_post_meta( $customer_order->ID, 'micropayments_processed', 1 );
			}
		} else {
			$htmlCode .= 'No orders to process.';
			if ($verbose) $htmlCode .= "\n" . 'Query args: '. wp_json_encode($args);
		}

		return $htmlCode;
	}


	static function subscriptions_process() {
		// process all client subscriptions

		$options = get_option( 'VWpaidMembershipOptions' );

		$htmlCode = 'Process subscriptions: ';

		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Daily subscription processing must locate users with the plugin's subscription metadata.
		$args = array(
			'meta_key'     => 'vw_client_subscriptions',
			'meta_compare' => '>',
		);

		$users = get_users( $args );
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key

		if ( $users ) {
			if ( is_array( $users ) ) {
				if ( count( $users ) ) {
					$htmlCode .= 'Users with subscriptions: ' . count( $users );
					foreach ( $users as $user ) {
						$htmlCode .= self::subscriptions_process_user( $user->ID, $options );
					}
				}
			}
		}

		if ( ! $users ) {
			$htmlCode .= 'No users subscribed, yet.';
		}

		return $htmlCode;
	}


	static function subscriptions_process_user( $clientID, $options = null ) {
		// process subscriptions for client

		if ( ! $options ) {
			$options = get_option( 'VWpaidMembershipOptions' );
		}

		$htmlCode = ' (c' . $clientID;

		$client_subscriptions = get_user_meta( $clientID, 'vw_client_subscriptions', true );
		if ( ! is_array( $client_subscriptions ) ) {
			return $htmlCode;
		}

		foreach ( $client_subscriptions as $authorID => $subscription ) {
			$htmlCode .= ' a' . $authorID;

			if ( $subscription['duration'] == 0 ) {
				break; // one time, no need to process
			}

			$duration = $subscription['duration'] * 86400; // days to seconds
			if ( $subscription['last'] + $duration > time() ) {
				break; // due date later, not yet
			}

			// if ( in_array($subscription['status'], ['cancelled', 'failed']) ) break;

			if ( $subscription['status'] == 'cancel' ) {
				self::subscription_terminate( $clientID, $authorID );
				$htmlCode .= 'cancel';
				// $client_subscriptions[$authorID]['status'] = 'cancelled';
				break;
			}

			if ( self::balance( $clientID ) < $subscription['price'] ) {
				self::subscription_terminate( $clientID, $authorID );
				$htmlCode .= 'fail';
				// $client_subscriptions[$authorID]['status'] = 'failed';
				break;
			}

			// apply new charge
			self::transaction( 'micropayments_subscription', $clientID, - $subscription['price'], 'Subscription renewal for' . ' ' . $author->display_name, null, $subscription );

			$revenue = $subscription['price'] * $options['subscriptionRatio'];
			self::transaction( 'micropayments_subscription_revenue', $authorID, $revenue, 'Subscription renewal from' . ' ' . $client->display_name, null, $subscription );

						$subscription['last'] = time();
			$subscription['totalCharge']     += $subscription['price'];
			$subscription['totalRevenue']    += $revenue;

			$client_subscriptions[ $authorID ] = $subscription;

			$htmlCode .= 'renew';
			// ($subscription['last'] + $duration) . '/' . time() . '/' . $duration
			// var_dump($subscription);
		}

		$htmlCode .= ')';

		update_user_meta( $clientID, 'vw_client_subscriptions', $client_subscriptions );

		return $htmlCode;
	}


	static function subscription_new( $clientID, $authorID, $tier, $recurring = 1 ) {
		$options = get_option( 'VWpaidMembershipOptions' );

		$htmlCode = '';

		$subscriptions = get_user_meta( $authorID, 'vw_provider_subscriptions', true );
		if ( ! is_array( $subscriptions ) ) {
			return 'No subscriptions available!';
		}
		if ( ! array_key_exists( $tier, $subscriptions ) ) {
			return 'Tier does not exist!';
		}

		$author = get_userdata( $authorID );
		if ( ! $author ) {
			return 'Author does not exist!';
		}

		$client = get_userdata( $clientID );
		if ( ! $client ) {
			return 'Client does not exist!';
		}

		if ( get_user_meta( $clientID, 'vw_client_subscription_' . $authorID, true ) ) {
			return '<div class="ui orange message">' . esc_html__( 'Already subscribed!', 'paid-membership' ) . '</div>';
		}

		$subscription = $subscriptions[ $tier ];
		if ( self::balance( $clientID ) < $subscription['price'] ) {
			return '<div class="ui orange message">' . esc_html__( 'Not enough funds!', 'paid-membership' ) . '</div>';
		}

		// apply first charge
		self::transaction( 'micropayments_subscription_new', $clientID, - $subscription['price'], esc_html__( 'Subscribed to', 'paid-membership' ) . ' ' . $author->display_name, null, $subscription );

		$revenue = $subscription['price'] * $options['subscriptionRatio'];
		self::transaction( 'micropayments_subscription_new_revenue', $authorID, $revenue, esc_html__( 'New subscription from', 'paid-membership' ) . '  ' . $client->display_name, null, $subscription );

		// setup subscription
		update_user_meta( $clientID, 'vw_client_subscription_' . $authorID, $tier );

		// add to client subscriptions list
		$client_subscriptions = get_user_meta( $clientID, 'vw_client_subscriptions', true );
		if ( ! is_array( $client_subscriptions ) ) {
			$client_subscriptions = array();
		}
		$subscription['start']        = time();
		$subscription['last']         = time();

		if ($recurring) $subscription['status']       = 'active';
		else $subscription['status']       = 'cancel';

		$subscription['totalCharge']  = $subscription['price'];
		$subscription['totalRevenue'] = $revenue;

		$client_subscriptions[ $authorID ] = $subscription;
		update_user_meta( $clientID, 'vw_client_subscriptions', $client_subscriptions );

		// add to provider subscribers list
		$provider_subscribers = get_user_meta( $authorID, 'vw_provider_subscribers', true );
		if ( ! is_array( $provider_subscribers ) ) {
			$provider_subscribers = array();
		}
		$provider_subscribers[ $clientID ] = $tier;
		update_user_meta( $authorID, 'vw_provider_subscribers', $provider_subscribers );

		// BuddyPress Activity
		if ( function_exists( 'bp_activity_add' ) ) {

			$args = array(
				'action'       => '<a href="' . bp_members_get_user_url( $clientID ) . '">' . sanitize_text_field( $client->display_name ) . '</a> ' . esc_html__( 'subscribed to', 'paid-membership' ) . ' <a href="' . bp_members_get_user_url( $authorID ) . '">' . sanitize_text_field( $author->display_name ) . '</a> / ' . sanitize_text_field( $subscription['name'] ),
				'component'    => 'micropayments',
				'type'         => 'subscription_new',
				'primary_link' => bp_members_get_user_url( $authorID ),
				'user_id'      => $clientID,
				'item_id'      => $authorID,
				'content'      => '',
			);

			$activity_id = bp_activity_add( $args );
		}

		// buddypress/buddyboss friendship
		if ( function_exists( 'friends_add_friend' ) ) {
			friends_add_friend( $clientID, $authorID, true );
		}

		return '<div class="ui success message">' . esc_html__( 'Subscription was setup.', 'paid-membership' ) . '</div>';

		return $htmlCode;
	}

	static function subscription_cancel( $clientID, $authorID )
	{

			$options = self::getOptions();

			$htmlCode = '';

			$author = get_userdata( $authorID );
			if ( ! $author ) {
				return 'Author does not exist!';
			}
			$client = get_userdata( $clientID );
			if ( ! $client ) {
				return 'Client does not exist!';
			}

			$client_subscription = '';

			$client_subscriptions = get_user_meta( $clientID, 'vw_client_subscriptions', true );

			if ( is_array( $client_subscriptions ) )
				if ( array_key_exists( $authorID, $client_subscriptions ) )
					$client_subscription = $client_subscriptions[ $authorID ];

			if ( !$client_subscription ) return '<div class="ui orange message">' . esc_html__( 'Subscription not found!', 'paid-membership' ) . '</div>';

	//update subscription
			$client_subscription['status'] = 'cancel';
			$client_subscription['cancelDate'] = time();

			$client_subscriptions[$authorID] = $client_subscription;
			update_user_meta( $clientID, 'vw_client_subscriptions', $client_subscriptions );	//update client subscriptions

			return '<div class="ui message">' . esc_html__('Renewal was cancelled.', 'paid-membership') . '</div>';
	}

	// Shortcodes

	static function videowhisper_client_subscriptions( $atts )
	{

		self::enqueueUI();
		$options = self::getOptions();

		//list client subscriptions

		$atts = shortcode_atts(
			array(
				'client_id'    => get_current_user_id(),
			),
			$atts,
			'videowhisper_client_subscriptions'
		);
		$atts = array_map( 'esc_attr', $atts );

		$userID = intval($atts['client_id']);

		if (!$userID) return '<i class="lock icon"></i>' . esc_html__( 'Login to Manage!', 'paid-membership' ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';


		$htmlCode = '';

		$client = get_userdata( $userID );
		if (!$client)
		{
			$htmlCode .= '<div class="ui red message"> videowhisper_client_subscriptions: user #' . $userID . ' not specified or found </div>';
			return $htmlCode;
		}

			$client_subscriptions = get_user_meta( $userID, 'vw_client_subscriptions', true );
			if ( is_array( $client_subscriptions ) ) {

						$this_page = self::getCurrentURL();

				foreach ( $client_subscriptions as $authorID => $client_subscription)  {

					$author = get_userdata( $authorID );
					if (!$author){
							$htmlCode .= '<div class="ui red message"> Author #' . $authorID . ' not found </div>';
							break;
					}

					$client_tier         = intval( get_user_meta( $userID, 'vw_client_subscription_' . $authorID, true ) );

					$manageCode = '<br>' . esc_html__('Until', 'paid-membership') . ' '. wp_date("F j, Y, g:i a", $client_subscription['last'] + $client_subscription['duration'] * 86400) . '. ' .  ( $client_subscription['status'] == 'active' ? ' <div class="ui label">' . esc_html__('Recurring', 'paid-membership') . '</div> <a class="ui small button" href="' . wp_nonce_url(
					add_query_arg(
						array(
							'creator' => $author->user_login,
							'cancel_tier'   => $client_tier,
						),
						$this_page
					), 'cancel' . $authorID,
					'videowhisper'
				) . '"> <i class="close icon"></i> ' . esc_html__( 'Cancel', 'paid-membership' ) . ' </a>' : '<div class="ui label">' . esc_html__('One Time', 'paid-membership') . '</div>' );

				$userCode = $author->display_name;
		if ( function_exists( 'bp_members_get_user_url' ) ) {
			$userCode = '<a href="' . bp_members_get_user_url( $authorID ) . '"  title="' . bp_core_get_user_displayname( $authorID ) . '"> ' . bp_core_fetch_avatar(
				array(
					'item_id' => $authorID,
					'type'    => 'full',
					'class'   => 'ui middle aligned small rounded image',
				)
			) . ' ' . $author->display_name . ' </a>';
		}


					$htmlCode .= '<div class="ui message" ><div class="header">' . $userCode . ' : ' . esc_html( $client_subscription['name'] ) . ( $client_tier > 1 ? ' <div class="ui small label">' . esc_html__( 'tier', 'paid-membership' ) . ' ' . $client_tier . '</div>' : '' ) . ' <div class="ui green tag label">' . esc_html( $client_subscription['price'] ) . esc_html( $options['currency'] ) . ' ' . self::durationLabel( $client_subscription['duration'] ) . '</div></div> <div>' . htmlspecialchars( $client_subscription['description'] ) . $manageCode .  '</div> </div>';
				}
			}
			else $htmlCode .= '<div class="ui message"> <i class="lock icon"></i> ' . esc_html__( 'You have no subscriptions, yet. If you subscribe to any creators, your subscriptions will show here.', 'paid-membership' ) . '</div>';

	return $htmlCode;


	}

	static function videowhisper_creator_stats( $atts)
	{
		//subscriber and monetization stats for creator

		$atts = shortcode_atts(
			array(
				'creator_id'    => 0,
				'creator_login' => '',
			),
			$atts,
			'videowhisper_creator_stats'
		);
		$atts = array_map( 'esc_attr', $atts ); //expecting shortcode attributes

		$options = self::getOptions();

		if ( $atts['creator_id'] ?? false && $atts['creator_id'] ) {
			$creator = get_userdata( intval( $atts['creator_id'] ) );
		} else $creator = false;

		if ( ! $creator ) {
			if ( $atts['creator_login'] ?? false && $atts['creator_login'] ) {
				$creator = get_user_by( 'login', sanitize_text_field( $atts['creator_login'] ) );
			}
		}

		if ( ! $creator ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a read-only public profile selector.
			$creator_login = isset( $_GET['creator'] ) ? sanitize_user( wp_unslash( $_GET['creator'] ), true ) : '';
			if ( $creator_login ) {
				$creator = get_user_by( 'login', $creator_login );
			}
		}

		if ( ! $creator )
		if ( self::rolesUser( $options['rolesSeller'], wp_get_current_user() ) )
		{
			$creator = wp_get_current_user(); //current user is seller
		}

		self::enqueueUI();
		$htmlCode = '';

		if ( ! $creator ) {
			$htmlCode .= '<div class="ui red message"> videowhisper_creator_stats: creator not specified or found <br>This shortcode shows creator subscription and monetization stats.</div>';
			return $htmlCode;
		}

		$htmlCode .= '<div class="ui header">' . esc_html( $creator->display_name ) . ': ' . esc_html__('Stats', 'paid-membership') . '</div>';


		$creatorID = $creator->ID;

		$metaName = 'vw_client_subscription_' . $creatorID;
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Creator statistics intentionally filter subscribers by this creator-specific metadata key.
		$subscriptions = get_users( array(
			'meta_key'     => $metaName,
			'meta_compare' => '>',
		) );
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key

		//create a list of subscribers for each tier, where user meta value is the tier
		$subscriptionTiers = array();
		if ( $subscriptions ) {
			foreach ( $subscriptions as $subscriber ) {
				$tier = intval( get_user_meta( $subscriber->ID, $metaName, true ) );
				if ( ! array_key_exists( $tier, $subscriptionTiers ) ) {
					$subscriptionTiers[ $tier ] = array();
				}
				$subscriptionTiers[ $tier ][] = $subscriber;
			}
		}

		//get tier info
		$tiers = get_user_meta( $creatorID, 'vw_provider_subscriptions', true );

		//list tier name and subscriber usernames (logins) comma separated with link to bp profile if available

		$htmlCode .= '<div class="ui header">' . esc_html__('Subscribers', 'paid-membership') . '</div>';
		$htmlCode .= '<p>' . esc_html__('Total', 'paid-membership') . ': ' . count( $subscriptions ) . '</p>';
	
		if ( $tiers ) 
			foreach ( $tiers as $tier => $tierInfo ) {
				$htmlCode .= '<div class="ui segment ' . esc_attr( $options['interfaceClass'] ) . '">';
				$htmlCode .= '<span class="ui header">' . esc_html( $tierInfo['name'] ) . '</span>';
				$htmlCode .= ' &nbsp; <div class="ui green tag small label"> <i class="unlock icon"></i>' . esc_html( $tierInfo['price'] ) . esc_html( $options['currency'] ) . ' ' . self::durationLabel( $tierInfo['duration'] ) . '</div>'  . ( $tier > 1 ? ' <div class="ui small label">' . esc_html__( 'tier', 'paid-membership' ) . ' ' . $tier . '</div> ' : '' ) . '</br>';

				$sk = 0;
				if ( array_key_exists( $tier, $subscriptionTiers ) ) {
					foreach ( $subscriptionTiers[ $tier ] as $subscriber ) {
						if ( $sk ) $htmlCode .= ', ';
						if ( function_exists( 'bp_members_get_user_url' ) && ( function_exists( 'bp_core_get_user_displayname' ) ) ) 
						{
							$htmlCode .= '<a href="' . bp_members_get_user_url( $subscriber->ID ) . '">' . bp_core_get_user_displayname( $subscriber->ID ) . '</a> ';
						} else {
							$htmlCode .= $subscriber->user_login;
						}
						$sk++;
					}
				}
				if (!$sk) $htmlCode .= esc_html__('No subscribers', 'paid-membership');
				else $htmlCode .= ' (' . $sk . ')';
				$htmlCode .= '</div>';
			}

	if ($options['statsEarnings'] ?? false  && $options['wallet'] == 'MicroPayments') {

		$htmlCode .= '<div class="ui header">' . esc_html__('Earnings', 'paid-membership') . '</div>';

		global $wpdb;
			$table_transactions = esc_sql( $wpdb->prefix . 'vw_micropay_transactions' );

		// `date` timestamp  NOT NULL DEFAULT CURRENT_TIMESTAMP,
		$timeframes = [
				esc_html__('Last 24h', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', time() - 86400) . '"',
				esc_html__('Last 7 days', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', time() - 7 * 86400) . '"',
				esc_html__('Past 30 days', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', time() - 30 * 86400) . '"',
				esc_html__('Past 12 Months', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', time() - 365 * 86400) . '"',
				esc_html__('Previous Month', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', strtotime('first day of last month')) . '" AND `date` < "' . wp_date('Y-m-d H:i:s', strtotime('first day of this month')) . '"',
				esc_html__('Month to Date', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', strtotime('first day of this month')) . '"',
				esc_html__('Previous Year', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', strtotime('first day of January last year')) . '" AND `date` < "' . wp_date('Y-m-d H:i:s', strtotime('first day of January this year')) . '"',
				esc_html__('Year to Date', 'paid-membership') => ' AND `date` > "' . wp_date('Y-m-d H:i:s', strtotime('first day of January this year')) . '"',
			esc_html__('All Time', 'paid-membership') => '',
		];

		$earnings = [
			'micropayments_subscription_new_revenue' => esc_html__('Subscriptions', 'paid-membership'),
			'micropayments_sale' => esc_html__('Digital Sales', 'paid-membership'),
			'micropayments_cosale' => esc_html__('Digital Co-Sales', 'paid-membership'),
			'micropayments_donation_receive' => esc_html__('Donations', 'paid-membership'),
			'ppm_private_earn' => esc_html__('Private Videochat', 'paid-membership'),
			'ppm_group_earn' => esc_html__('Group Videochat', 'paid-membership'),
			'ppv_tip_earning' => esc_html__('Videochat Tips', 'paid-membership'),
			'paid_message_earn' => esc_html__('Paid Messages', 'paid-membership'),
			'rate_vote_earn' => esc_html__('Paid Votes', 'paid-membership'),
			'support_conversation_answered' => esc_html__('Support Conversations', 'paid-membership'),
			'support_message_answered' => esc_html__('Support Messages', 'paid-membership'),
		];

		//create an array with earnings of each type for each timeframe
		$earningsData = [];
		$transaction_cache_version = \VWpaidMembership::transaction_cache_version();
		foreach ( $earnings as $type => $label ) {
			$earningsData[ $label ] = [];
			foreach ( $timeframes as $timeframe => $timeframeSQL ) {
					$cache_key = 'earnings_' . md5( $transaction_cache_version . $creatorID . $type . $timeframe );
					$amount = wp_cache_get( $cache_key, 'paid_membership_transactions' );
					if ( false === $amount ) {
						// The table name derives only from $wpdb->prefix; values use placeholders.
						// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- This version-cached custom-table query uses a table name derived exclusively from $wpdb->prefix.
						$amount = $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM $table_transactions WHERE type = %s AND user_id = %d" . $timeframeSQL, $type, $creatorID ) );
						wp_cache_set( $cache_key, $amount, 'paid_membership_transactions' );
					}
					$earningsData[ $label ][ $timeframe ] = $amount;

				//$htmlCode .= '<br>' . $label . ' ' . $timeframe . ': ' . esc_html( $earningsData[ $label ][ $timeframe ] ) . ' :: ' . $wpdb->last_query;
			}
		}

		
		//display a semantic ui table with earnings data but only for types of data that have earnings
		$htmlCode .= '<table class="ui table striped selectable celled stacking ' . esc_attr( $options['interfaceClass'] ) . '">';
		$htmlCode .= '<thead><tr><th>' . esc_html__('Type', 'paid-membership') . '</th>';
		foreach ( $timeframes as $timeframe => $timeframeSQL ) {
			$htmlCode .= '<th>' . $timeframe . '</th>';
		}
		$htmlCode .= '</tr></thead>';
		$htmlCode .= '<tbody>';
		foreach ( $earningsData as $label => $earnings ) {
			if ($options['statsEarnings'] == 'all' || array_sum( $earnings ) ) {
				$htmlCode .= '<tr><td>' . $label . '</td>';
				foreach ( $earnings as $timeframe => $amount ) {
					$htmlCode .= '<td>' . esc_html( $amount ) . '</td>';
				}
				$htmlCode .= '</tr>';
			}
		}
		//include a row with total earnings for each timeframe
		$htmlCode .= '<thead><th>' . esc_html__('Total', 'paid-membership') . '</th>';
		foreach ( $timeframes as $timeframe => $timeframeSQL ) {
			$total = 0;
			foreach ( $earningsData as $label => $earnings ) {
				$total += $earnings[ $timeframe ];
			}
			$htmlCode .= '<th>' . esc_html( $total ) . '</th>';
		}
		$htmlCode .= '</thead>';

		$htmlCode .= '</tbody>';
		$htmlCode .= '</table>';
		
	}

		return $htmlCode;
	}

	static function videowhisper_client_subscribe( $atts ) {
		// client subscribes to provider

		$atts = shortcode_atts(
			array(
				'author_id'    => '',
				'author_login' => '',
			),
			$atts,
			'videowhisper_client_subscribe'
		);
		$atts = array_map( 'esc_attr', $atts );

		$options = self::getOptions();

		// if (!is_user_logged_in()) return '<i class="gift icon"></i>' . esc_html__('Login to Subscribe!','paid-membership') . '<BR><a class="ui button qbutton" href="' . wp_login_url() . '">' . esc_html__('Login', 'paid-membership') . '</a>  <a class="ui button qbutton" href="' . wp_registration_url() . '">' . esc_html__('Register', 'paid-membership') . '</a>';

		if ( $atts['author_id'] ?? false) {
			$author = get_userdata( intval( $atts['author_id'] ) );
		} else $author = false;

		if ( ! $author ) {
			if ( $atts['author_login'] ?? false) {
				$author = get_user_by( 'login', sanitize_text_field( $atts['author_login'] ) );
			}
		}

		if ( ! $author ) {
			$author_login = isset( $_GET['author'] ) ? sanitize_user( wp_unslash( $_GET['author'] ), true ) : '';
			if ( $author_login ) {
				$author = get_user_by( 'login', $author_login );
			}
		}

		if ( ! $author ) {
			$creator_login = isset( $_GET['creator'] ) ? sanitize_user( wp_unslash( $_GET['creator'] ), true ) : '';
			if ( $creator_login ) {
				$author = get_user_by( 'login', $creator_login );
			}
		}

		self::enqueueUI();
		$htmlCode = '';

		if ( ! $author ) {
			$htmlCode .= '<div class="ui red message"> videowhisper_client_subscribe: author not specified or found <br>This shortcode enables clients to subscribe to a specific creator that should be identified by parameters and has no functionality when accessed directly.</div>';
			return $htmlCode;
		}

		$this_page = self::getCurrentURL();


		$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment">';

		$userID = get_current_user_id();

		//new subscription
		$tier = isset( $_GET['tier'] ) ? absint( wp_unslash( $_GET['tier'] ) ) : 0;
		if ( $tier ) {
			$subscription_nonce = isset( $_GET['videowhisper'] ) ? sanitize_text_field( wp_unslash( $_GET['videowhisper'] ) ) : '';
			if ( ! wp_verify_nonce( $subscription_nonce, 'subscribe' . $author->ID ) ) {
				return 'Security Error: Incorrect verification nonce!';
			};

			if (! self::rolesUser( $options['rolesBuyer'], wp_get_current_user() ) ) return 'Buyer features are not enabled for your role!';

			if ( ! $userID ) {
				$htmlCode .= '<div class="ui error message">Login is required to subscribe!</div>';
			} else {
				$recurring = isset( $_GET['recurring'] ) ? absint( wp_unslash( $_GET['recurring'] ) ) : 0;
				$htmlCode .= self::subscription_new( $userID, $author->ID, $tier, $recurring );
			}
		}

		//cancel subscription renewal
		$cancel_tier = isset( $_GET['cancel_tier'] ) ? absint( wp_unslash( $_GET['cancel_tier'] ) ) : 0;
		if ( $cancel_tier ) {
			$cancel_nonce = isset( $_GET['videowhisper'] ) ? sanitize_text_field( wp_unslash( $_GET['videowhisper'] ) ) : '';
			if ( ! wp_verify_nonce( $cancel_nonce, 'cancel' . $author->ID ) ) {
				return 'Security Error: Incorrect verification nonce!';
			};

		if ( ! $userID ) {
				$htmlCode .= '<div class="ui error message">Login is required to manage subscriptions!</div>';
			} else {
				$htmlCode .= self::subscription_cancel( $userID, $author->ID );
			}
		}

		$userCode = $author->display_name;
		if ( function_exists( 'bp_members_get_user_url' ) ) {
			$userCode = '<a href="' . bp_members_get_user_url( $author->ID ) . '"  title="' . bp_core_get_user_displayname( $author->ID ) . '"> ' . bp_core_fetch_avatar(
				array(
					'item_id' => $author->ID,
					'type'    => 'full',
					'class'   => 'ui middle aligned small rounded image',
				)
			) . ' ' . $author->display_name . ' </a>';
		}

		$htmlCode .= $userCode;

		if ( $userID ) {
			$client_subscriptions = get_user_meta( $userID, 'vw_client_subscriptions', true );
			if ( is_array( $client_subscriptions ) ) {
				if ( array_key_exists( $author->ID, $client_subscriptions ) ) {
					$client_subscription = $client_subscriptions[ $author->ID ];
					$client_tier         = intval( get_user_meta( $userID, 'vw_client_subscription_' . $author->ID, true ) );

					$manageCode = '<br>' . esc_html__('Until', 'paid-membership') . ' '. wp_date("F j, Y, g:i a", $client_subscription['last'] + $client_subscription['duration'] * 86400) . '. ' .  ( $client_subscription['status'] == 'active' ? ' <div class="ui label">' . esc_html__('Recurring', 'paid-membership') . '</div> <a class="ui small button" href="' . wp_nonce_url(
					add_query_arg(
						array(
							'creator' => $author->user_login,
							'cancel_tier'   => $client_tier,
						),
						$this_page
					), 'cancel' . $author->ID,
					'videowhisper'
				) . '"> <i class="close icon"></i> ' . esc_html__( 'Cancel', 'paid-membership' ) . ' </a>' : '<div class="ui label">' . esc_html__('One Time', 'paid-membership') . '</div>' );

					$htmlCode .= '<div class="ui message" ><div class="header">My subscription: ' . esc_html( $client_subscription['name'] ) . ( $client_tier > 1 ? ' <div class="ui small label">' . esc_html__( 'tier', 'paid-membership' ) . ' ' . $client_tier . '</div>' : '' ) . ' <div class="ui green tag label">' . esc_html( $client_subscription['price'] ) . esc_html( $options['currency'] ) . ' ' . self::durationLabel( $client_subscription['duration'] ) . '</div></div> <div>' . htmlspecialchars( $client_subscription['description'] ) . $manageCode .  '</div> </div>';
				}
			}
		}

		$htmlCode .= ' &nbsp; <i class="lock icon"></i>' . esc_html__( 'Premium content can be accessed by subscription.', 'paid-membership' );

		$subscriptions = get_user_meta( $author->ID, 'vw_provider_subscriptions', true );

		if ( is_array( $subscriptions ) ) {
			foreach ( $subscriptions as $key => $subscription ) {
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message"> <div class="ui header"><b> ' . esc_html( $subscription['name'] ) . ' </b>' . ( $key > 1 ? ' <div class="ui small label"> ' . esc_html__( 'tier', 'paid-membership' ) . ' ' . $key . ' </div>' : '' ) . ' &nbsp; <div class="ui green tag small label"> <i class="unlock icon"></i>' . esc_html( $subscription['price'] ) . esc_html( $options['currency'] ) . ' ' . self::durationLabel( $subscription['duration'] ) . '</div> </div> <div>' . htmlspecialchars( $subscription['description'] ) . '</div>' . ( $subscription['duration']>0 ? ' <a class="ui button" href="' . wp_nonce_url(
					add_query_arg(
						array(
							'creator' => $author->user_login,
							'tier'   => $key,
							'recurring' => 1,
						),
						$this_page
					),
					'subscribe' . $author->ID,
					'videowhisper'
				) . '"> <i class="unlock icon"></i> ' . esc_html__( 'Subscribe', 'paid-membership' ) . ' ' . self::durationLabel( $subscription['duration'] )  .  ' </a>' : '' ). ' <a class="ui button" href="' . wp_nonce_url(
					add_query_arg(
						array(
							'creator' => $author->user_login,
							'tier'   => $key,
							'recurring' => 0,
						),
						$this_page
					),
					'subscribe' . $author->ID,
					'videowhisper'
				) . '"> <i class="unlock icon"></i> ' . esc_html__( 'Buy', 'paid-membership' ) . ' ' . self::durationLabel( $subscription['duration'], 0 ) . ' </a></div>';
			}
		}

		if ( is_array( $subscriptions ) ) {
			if ( count( $subscriptions ) > 1 ) {
				$htmlCode .= '<p>' . esc_html__( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . '</p>';
			}
		}

		$htmlCode .= self::poweredBy() . '</div>';
		$htmlCode .= '<!--MicroPayments/videowhisper_client_subscribe:end-->';

		return $htmlCode;
	}


	static function videowhisper_provider_subscriptions( $atts ) {
		// providers manage subscription tiers

		$options = get_option( 'VWpaidMembershipOptions' );

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return '<i class="gift icon"></i>' . esc_html__( 'Login to Manage!', 'paid-membership' ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';
		}

		$current_user = wp_get_current_user();

		if (! self::rolesUser( $options['rolesSeller'], $current_user ) )
		{
			$roles = '';
			foreach ( $current_user->roles as $role )
			{
				$roles .= esc_html( $role ) . ' ';
			}

			return 'Seller features not enabled for your role! ' . $roles;
		}

		$subscriptionMin = floatval( $options['subscriptionMin'] );
		$subscriptionMax = floatval( $options['subscriptionMax'] );
		$limitsInfo = $subscriptionMin . ( $subscriptionMax ? "-$subscriptionMax" : '+') ;

		$userID = get_current_user_id();

		$htmlCode = '';
		$htmlCode .= '<!--videowhisper_provider_subscriptions:start-->';
		//$htmlCode .= json_encode( $_POST );

		$posted_subscriptions = isset( $_POST ) ? wp_unslash( $_POST ) : array();
		$subscription_nonce = isset( $posted_subscriptions['vwpm_provider_subscriptions_nonce'] ) ? sanitize_text_field( $posted_subscriptions['vwpm_provider_subscriptions_nonce'] ) : '';
		$new_tiers = isset( $posted_subscriptions['new_tiers'] ) ? absint( $posted_subscriptions['new_tiers'] ) : 0;
		if ( $new_tiers && wp_verify_nonce( $subscription_nonce, 'vwpm_provider_subscriptions' ) ) {
			$new_tiers = min( $new_tiers, absint( $options['tiersMax'] ) + 1 );
			$new_subscriptions = array();
			for ( $i = 1; $i <= $new_tiers; $i++ ) {
				if ( ! isset( $posted_subscriptions[ 'delete' . $i ] )  ) {
					$name = isset( $posted_subscriptions[ 'name' . $i ] ) ? sanitize_text_field( $posted_subscriptions[ 'name' . $i ] ) : '';

					if ( $name ) {
						$price = isset( $posted_subscriptions[ 'price' . $i ] ) ? (float) $posted_subscriptions[ 'price' . $i ] : 0;
						if ($price < $subscriptionMin) $price = $subscriptionMin;
						if ($subscriptionMax) if ($price > $subscriptionMax) $price = $subscriptionMax;

						$new_subscriptions[ $i ] = array(
							'name'        => $name,
							'price'       => $price,
							'duration'    => isset( $posted_subscriptions[ 'duration' . $i ] ) ? absint( $posted_subscriptions[ 'duration' . $i ] ) : 0,
							'description' => wp_encode_emoji( isset( $posted_subscriptions[ 'description' . $i ] ) ? sanitize_textarea_field( $posted_subscriptions[ 'description' . $i ] ) : '' ),
						);
					}
				}
			}
			update_user_meta( $userID, 'vw_provider_subscriptions', $new_subscriptions );
		}

		$tiers         = 0;
		$subscriptions = get_user_meta( $userID, 'vw_provider_subscriptions', true );
		if ( is_array( $subscriptions ) ) {
			$tiers = count( $subscriptions );
		}


		$this_page = self::getCurrentURL();

		$htmlCode .= '<form class="ui form ' . esc_attr( $options['interfaceClass'] ) . ' segment" method="post" enctype="multipart/form-data" action="' . $this_page . '" name="adminForm">';
		$htmlCode .= wp_nonce_field( 'vwpm_provider_subscriptions', 'vwpm_provider_subscriptions_nonce', true, false );

		for ( $i = 1; $i <= $tiers + 1; $i++ ) {
			if ( $i <= $tiers || $options['tiersMax'] > $tiers ) {
				$htmlCode .= '
<h4 class="ui dividing header ' . esc_attr( $options['interfaceClass'] ) . '">Tier ' . $i . ( $i > $tiers ? '<div class="ui label">New</div>' : '' ) . ' </h4>
<div class="three fields">
    <div class="field">
      <label>' . esc_html__( 'Name', 'paid-membership' ) . '</label>
      <input type="text" placeholder="' . esc_html__( 'Name', 'paid-membership' ) . '" id="name' . $i . '" name="name' . $i . '" value="' . ( $i <= $tiers ? $subscriptions[ $i ]['name'] : '' ) . '">
    </div>
    <div class="field">
      <label>' . esc_html__('Price', 'paid-membership') . ' </label>
      <div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' right labeled input"> <input type="text" placeholder="' . esc_html__( 'Price', 'paid-membership' ) . ' (' . $limitsInfo . ')" id="price' . $i . '" name="price' . $i . '" value="' . ( $i <= $tiers ? $subscriptions[ $i ]['price'] : '' ) . '"> <div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' basic label">' . esc_html( $options['currency'] ) . ' </div> </div>
    </div>
    <div class="field">
      <label>' . esc_html__( 'Duration', 'paid-membership' ) . '</label>
<select class="ui fluid dropdown v-select" name="duration' . $i . '">
            <option value="7" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 7 ? 'selected' : '' ) : '' ) . '>1 Week</option>
            <option value="14" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 14 ? 'selected' : '' ) : '' ) . '>2 Weeks</option>
            <option value="30" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 30 ? 'selected' : '' ) : '' ) . '>1 Month</option>
            <option value="365" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 365 ? 'selected' : '' ) : '' ) . '>1 Year</option>
            <option value="0" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 0 ? 'selected' : '' ) : '' ) . '>Lifetime</option>
          </select>
          </div>
   </div>
   <div class="field">
    <label>' . esc_html__( 'Description', 'paid-membership' ) . '</label>
    <textarea rows="2" name="description' . $i . '">' . ( $i <= $tiers ? htmlspecialchars( $subscriptions[ $i ]['description'] ) : '' ) . '</textarea>
  </div>' . ( $i <= $tiers ? '<div class="field"> <div class="ui checked checkbox">
  <input type="checkbox" name="delete' . $i . '">
  <label> ' . esc_html__( 'Remove', 'paid-membership' ) . ' </label>
</div></div>' : '' );
			}
		}

			$htmlCode .= '<input name="new_tiers" type="hidden" id="new_tiers" value="' . esc_attr( $tiers + 1 ) . '" />';

		$htmlCode .= '<p><input class="ui button" type="submit" name="save" id="save" value="Save" /></p>';
			$htmlCode .= '</form>';

		if ( $options['p_videowhisper_content_seller'] ?? false ) {
			$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message" > <a class="ui compact button tiny" href="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"><i class="boxes icon"></i>' . esc_html__( 'My Assets', 'paid-membership' ) . '</a> ' . esc_html__( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . ' </div>';
		}

		$htmlCode .= self::poweredBy();
		$htmlCode .= '<!--MicroPayments/videowhisper_provider_subscriptions:end-->';

		return $htmlCode;
	}


	static function videowhisper_donate_progress( $atts ) {

		$atts = shortcode_atts(
			array(
				'postid' => '',
			),
			$atts,
			'videowhisper_donate_progress'
		);
		$atts = array_map( 'esc_attr', $atts ); 

		if ( $atts['postid'] ) {
			$postID = intval( $atts['postid'] );
		}
		if ( ! $postID ) {
			$postID = get_the_ID();
		}

		if ( ! $postID ) {
			return 'videowhisper_donate_progress: postid parameter required to display progress!';
		}

		$options = get_option( 'VWpaidMembershipOptions' );

		$vw_donations = get_post_meta( $postID, 'vw_donations', true );

		self::enqueueUI();

		$htmlCode = '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment">';

		$goal = get_post_meta( $postID, 'goal', true );
		if ( ! is_array( $goal ) ) {
			$goal = array(
				'ix'          => 0,
				'name'        => '',
				'description' => '',
				'amount'      => 0,
				'current'     => 0,
				'cumulated'   => 0,
				'funders'     => array(),
			);
		}
		if ( ! is_array( $goal['funders'] ) ) {
			$goal['funders'] = array();
		}

		$amount = $goal['amount'];
		if ( ! $amount ) {
			$amount = 1000;
		}
				$htmlCode .= '<div class="ui header">' . $goal['name'] . ' ' . $goal['current'] . '/' . $goal['amount'] . ' ' . $options['currency'] . '</div>
<div class="ui indicating progress" data-value="' . $goal['current'] . '" data-total="' . $goal['amount'] . '" id="vw_progress">
  <div class="bar">
  <div class="progress"></div>
  </div>
</div>
<p>' . $goal['description'] . '</p>
<script>
jQuery(document).ready(function(){
jQuery("#vw_progress").progress();
});
</script>
';

		if ( $vw_donations == 'crowdfunding' ) {
			$funderCode = '';

			$stake = 100;
			if ( array_key_exists( 'stake', $goal ) ) {
				$stake = $goal['stake'];
			}

			foreach ( $goal['funders'] as $key => $value ) {
				$user        = get_userdata( $key );
				$funderCode .= $funderCode ? ', ' : '';

				if ( function_exists( 'bp_members_get_user_url' ) ) {
					$url = bp_members_get_user_url( $key ) . 'activity';
				}

				$funderCode .= '<a href="' . $url . '">' . $user->display_name . '</a> <i class="user plus icon"></i> ' . $value . $options['currency'] . ' (' . round( $value * $stake / $amount, 2 ) . '%)';
			};

			$htmlCode .= ( $stake ? '<i class="chart pie icon"></i>' . esc_html__( 'Crowdfunding', 'paid-membership' ) . ' ' . $stake . '%' : '' );
			$htmlCode .= ' <i class="chart bar icon"></i>' . esc_html__( 'Funders', 'paid-membership' ) . ': ' . $funderCode;
		}

		$htmlCode .= '</div>';

		// var_dump($goal);

		return $htmlCode;
	}


	static function videowhisper_donate( $atts ) {
		$options = self::getOptions();

		$atts = shortcode_atts(
			array(
				'userid' => '0',
				'wallet' => '1',
				'postid' => '',
			),
			$atts,
			'videowhisper_donate'
		);
		$atts = array_map( 'sanitize_text_field', $atts );
		$atts = array_map( 'esc_attr', $atts );


		$userID = intval( $atts['userid'] );

		if ( $atts['postid'] ) {
			$postID = intval( $atts['postid'] );
		} else $postID = 0;

		if ( ! $postID ) {
			$postID = get_the_ID();
		}

		if ( ! $userID ) {
			// try current post owner
			if ( $postID ) {
				$userID = get_post_field( 'post_author', $postID );
			}
		}

		self::enqueueUI();

		if ( ! $userID ) {
			return 'videowhisper_donate: Donation recipient "userid" parameter is required!';
		}

		if ( ! is_user_logged_in() ) {
			return '<span><i class="ui gift icon"></i> &nbsp;' . esc_html__( 'Login to Donate', 'paid-membership' ) . ': <a class="ui button primary qbutton tiny compact" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton tiny compact" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a> </span>';
		}

		// donation roles
		if (! self::rolesUser( $options['rolesDonate'], wp_get_current_user() ) ) return ;

		$htmlCode = '';

		if ( $atts['wallet'] ) {
			$htmlCode .= do_shortcode( '[videowhisper_wallet] ' );
		}

		$clientID = get_current_user_id();

		$user = get_user_by( 'id', $userID );

		$userName = $user->display_name;

		$userCode = esc_html($userName);
		$contentCode = '';

		if ( function_exists( 'bp_members_get_user_url' ) ) {
			$userCode = '<a href="' . esc_url(bp_members_get_user_url( $userID )) . '"  title="' . esc_attr(bp_core_get_user_displayname( $userID )) . '"> ' . bp_core_fetch_avatar(
				array(
					'item_id' => $userID,
					'type'    => 'thumb',
				)
			) . ' </a>';
		}

		$post = get_post( $postID );

		if ( $post ) {
			$contentCode .= '<div class="ui header">' . esc_html( $post->post_title ) . '</div> <p>' . esc_html( self::can_read_protected_post( $postID ) ? $post->post_excerpt : '' ) . '</p>';
		}

		$vw_donations = get_post_meta( $postID, 'vw_donations', true );
		if ( $vw_donations == 'crowdfunding' || $vw_donations == 'goal' ) {
			$goal = get_post_meta( $postID, 'goal', true );
			if ( is_array( $goal ) ) {
				$contentCode .= '<div class="ui header">' . esc_html( $goal['name'] ) . ' ' . esc_html( $goal['current'] ) . '/' . esc_html( $goal['amount'] ) . ' ' . esc_html( $options['currency'] ) . '</div>	' . esc_html( $goal['description'] ) . '</p>';
			}
		}

		$ajaxurl = esc_url(admin_url( 'admin-ajax.php?action=vwpm_donate' ));
		$clientID = esc_js($clientID);
		$userID = esc_js($userID);
		$postID = esc_js($postID);

		// Create a nonce for donation security
		$donation_nonce = wp_create_nonce('vw_donation_' . $clientID . '_' . $userID);
		
		$htmlCode .= '<div id="modal_result" class="ui modal">
<i class="close icon"></i>
  <div class="ui header">' . esc_html__( 'Donate', 'paid-membership' ) . '</div>
  <div id="content_result" class="content">X</div>
  <div class="actions">
	<div class="ui cancel button"><i class="close icon"></i></div>
  </div>
</div>

<div id="modal_donate" class="ui modal">
<i class="close icon"></i>
  <div class="header">' . esc_html__( 'Donate', 'paid-membership' ) . '</div>
  <div class="content">
	<p>' . $userCode . ' </p>

<div class="ui center aligned segment">
  <div class="ui right labeled input">
  <label for="amount" class="ui label"><i class="gift icon"></i></label>
  <input type="text" id="amount" value="5" disabled="">
  <div class="ui basic label">' . esc_html($options['currency']) . '</div>
   </div>
</div>

<p><div class="ui labeled slider" id="slider-1"></div></p>
 ' . $contentCode . '
  </div>
  </p>
  <div class="actions">
	<div class="ui orange approve button"><i class="gift icon"></i> ' . esc_html__( 'Donate', 'paid-membership' ) . '</div>
	<div class="ui cancel button"><i class="close icon"></i> ' . esc_html__( 'Cancel', 'paid-membership' ) . '</div>
  </div>
</div>
<button class="ui ' . esc_attr( $options['interfaceClass'] ) . ' orange button tiny compact" onclick="jQuery(\'#modal_donate\').modal({onApprove : function() {

jQuery.ajax({
  method: \'POST\',
  url: \'' . self::esc_url_for_js($ajaxurl) . '\',
  data: { 
	  amount: jQuery(\'#amount\').val(), 
	  clientID: \'' . esc_js($clientID) . '\', 
	  userID: \'' . esc_js($userID) . '\', 
	  postID: \'' . esc_js($postID) . '\',
	  donation_nonce: \'' . esc_js($donation_nonce) . '\'
  }
})
  .done( function( msg )
  {
	  jQuery(\'#modal_result\').modal(\'show\');
	  jQuery(\'#content_result\').html( msg );
  });

}}).modal(\'show\');"><i class="gift icon"></i>
' . ( $vw_donations == 'crowdfunding' ? esc_html__( 'Fund', 'paid-membership' ) : esc_html__( 'Donate to', 'paid-membership' ) ) . ' ' . $userName . '</button>

<script>
jQuery(document).ready(function(){
const slider1 = jQuery(\'#slider-1\');
slider1.slider({
    min: ' . $options['donationMin'] . ',
    max: ' . $options['donationMax'] . ',
    start: ' . $options['donationDefault'] . ',
    step: ' . $options['donationStep'] . ',
	smooth: true,
	showLabelTicks: true,
    onChange: () => { jQuery(\'#amount\').val(slider1.slider(\'get value\')) },
  });
});
</script>
';

		return $htmlCode;
	}



	static function vwpm_donate() {
		$options = get_option( 'VWpaidMembershipOptions' );
		$donation_data = wp_unslash( $_POST );

		ob_clean();

		// A donation is always a finite, strictly positive amount. Do not rely on
		// the client-side slider for this: direct AJAX requests can bypass it.
		$amount = 0;
		if ( isset( $donation_data['amount'] ) && is_scalar( $donation_data['amount'] ) && is_numeric( $donation_data['amount'] ) ) {
			$amount = (float) $donation_data['amount'];
		}
		$clientID = isset( $donation_data['clientID'] ) ? absint( $donation_data['clientID'] ) : 0;
		$userID   = isset( $donation_data['userID'] ) ? absint( $donation_data['userID'] ) : 0;
		$postID   = isset( $donation_data['postID'] ) ? absint( $donation_data['postID'] ) : 0;

		if ( ! is_finite( $amount ) || $amount <= 0 ) {
			echo esc_html__( 'Donation amount must be greater than zero.', 'paid-membership' );
			exit;
		}

		if ( ! $clientID || ! $userID ) {
			echo 'Missing parameter error!';
			exit;
		};

		// Verify user is logged in and matches the client ID
		$current_user = wp_get_current_user();
		if ( $current_user->ID != $clientID ) {
			echo 'Only logged in user can send donation!';
			exit;
		}

		// Add CSRF protection - require a valid nonce
		$donation_nonce = isset( $donation_data['donation_nonce'] ) ? sanitize_text_field( $donation_data['donation_nonce'] ) : '';
		if ( ! $donation_nonce || ! wp_verify_nonce( $donation_nonce, 'vw_donation_' . $clientID . '_' . $userID ) ) {
			echo 'Security check failed!';
			exit;
		}

		if (! self::rolesUser( $options['rolesDonate'], $current_user ) )
		{
			echo 'Donations not enabled for your role!';
			exit;
		}

		$user = get_userdata( $userID );
		if ( ! $user ) {
			echo esc_html( "User #$userID not found!" );
			exit;
		}

		$post = get_post( $postID );
		if ( ! $post ) {
			echo esc_html( "Post #$postID not found!" );
			exit;
		}
		$postCode = ' <a href="' . esc_url( get_permalink( $postID ) ) . '">' . esc_html( $post->post_type ) . ' ' . esc_html( $post->post_title ) . '</a>';

		$tlabels      = array(
			'Donation' => esc_html__( 'Donation', 'paid-membership' ),
			'donated'  => esc_html__( 'donated', 'paid-membership' ),
		);
		$vw_donations = get_post_meta( $postID, 'vw_donations', true );
		if ( $vw_donations == 'crowdfunding' ) {
			$tlabels = array(
				'Donation' => esc_html__( 'Funding', 'paid-membership' ),
				'donated'  => esc_html__( 'funded', 'paid-membership' ),
			);
		}

		if ( self::balance( $clientID ) < $amount ) {
			echo esc_html__( 'Not enough funds available to make donation!', 'paid-membership' );
			exit;
		}


		//ratio paid to author (rest is site profit)
		$donationRatio = round( $options['donationRatio'], 3) ;
		if (!$donationRatio) $donationRatio = 1;


		// transactions
		self::transaction( 'micropayments_donation', $clientID, - $amount, $tlabels['Donation'] . ' for ' . sanitize_text_field( $user->display_name ) . ' on ' . $postCode );
		self::transaction( 'micropayments_donation_receive', $userID, ( $amount * $donationRatio ), $tlabels['Donation'] . ' from ' . sanitize_text_field( $current_user->display_name ) . ' on ' . $postCode );

		// goal
		$goal = get_post_meta( $postID, 'goal', true );
		if ( ! is_array( $goal ) ) {
			$goal = array(
				'ix'          => 0,
				'name'        => '',
				'description' => '',
				'amount'      => 0,
				'current'     => 0,
				'cumulated'   => 0,
				'funders'     => array(),
			);
		}
		if ( ! is_array( $goal['funders'] ) ) {
			$goal['funders'] = array();
		}

		$found = 0;
		foreach ( $goal['funders'] as $key => $value ) {
			if ( $key == $clientID ) {
				$goal['funders'][ $clientID ] += $amount;
				$found                         = 1;
			}
		}

		if ( ! $found ) {
			$goal['funders'][ $clientID ] = $amount;
		}

		$goal['current']   += $amount;
		$goal['cumulated'] += $amount;

		update_post_meta( $postID, 'goal', $goal );

		echo '<div class="ui segment">';
		echo esc_html( $tlabels['Donation'] ) . ' ' . esc_html__( 'completed', 'paid-membership' ) . esc_html( ": $amount " ) . esc_html( $options['currency'] ) . ' @ ' . esc_html( $user->display_name ) . ' .';
		echo '<p>' . esc_html__( 'Reload page to see update!', 'paid-membership' ) . '</p>';
		echo '</div>';
		// BuddyPress Activity
		if ( function_exists( 'bp_activity_add' ) ) {
			// sender
			$args        = array(
				'action'       => '<a href="' . bp_members_get_user_url( $clientID ) . 'activity">' . $current_user->display_name . '</a> ' . sanitize_text_field( $tlabels['donated'] ) . ' ' . sanitize_text_field( $amount ) . ' ' . $options['currency'] . ' to ' . '<a href="' . bp_members_get_user_url( $userID ) . 'activity">' . sanitize_text_field( $user->display_name ) . '</a> ' . ' on ' . $postCode,
				'component'    => 'micropayments',
				'type'         => 'donation',
				'primary_link' => get_permalink( $postID ),
				'user_id'      => $clientID,
				'item_id'      => $postID,
				'content'      => '<a href="' . get_permalink( $postID ) . '">' . get_the_post_thumbnail( $postID, array( 150, 150 ), array( 'class' => 'ui small rounded middle aligned spaced image' ) ) . '</a> ' . ( self::post_is_restricted( $postID ) ? '' : $post->post_excerpt ),
			);
			$activity_id = bp_activity_add( $args );

			// recipient
		}

		exit;
	}


	static function contentEdit( $post, $data, $options = null ) {
		if ( ! $options ) {
			$options = get_option( 'VWpaidMembershipOptions' );
		}

		$postID = $post->ID;

		$htmlCode = '';

		// goal
		if ( array_key_exists( 'goal_amount', $data ) ) {
			$goal = get_post_meta( $postID, 'goal', true );
			if ( ! is_array( $goal ) ) {
				$goal = array(
					'ix'          => 0,
					'name'        => '',
					'description' => '',
					'amount'      => 0,
					'stake'       => 100,
					'current'     => 0,
					'cumulated'   => 0,
					'funders'     => array(),
				);
			}

			$goal['amount']      = floatval( $data['goal_amount'] );
			$goal['name']        = $data['goal_name'];
			$goal['description'] = $data['goal_description'];
			$goal['stake']       = $data['goal_stake'];

			update_post_meta( $postID, 'goal', $goal );
		}

		// price
		if ( array_key_exists( 'price', $data ) ) {
			// price
			$newPrice     = floatval( $data['price'] );
			$priceExpire  = array_key_exists( 'priceExpire', $data ) ? absint( $data['priceExpire'] ) : absint( get_post_meta( $postID, 'micropayments_duration', true ) );

			if ( $options['paid_handler'] == 'micropayments' ) {
				if ( $newPrice > 0 ) {
					update_post_meta( $postID, 'micropayments_price', $newPrice );
					update_post_meta( $postID, 'micropayments_duration', $priceExpire );
				} else {
					delete_post_meta( $postID, 'micropayments_price' );
					delete_post_meta( $postID, 'micropayments_duration' );
					$htmlCode .= 'Content is now free.<br>';
				}
			} elseif ( get_post_meta( $postID, 'micropayments_price', true ) ) {
				delete_post_meta( $postID, 'micropayments_price' );
				delete_post_meta( $postID, 'micropayments_duration' );
			}

			// mycred sell content setup
			if ( $options['paid_handler'] == 'mycred' ) {
				if ( $newPrice > 0 ) {
					$mCa = array(
						'status'       => 'enabled',
						'price'        => $newPrice,
						'button_label' => 'Buy Now', // default button label
						'expire'       => $priceExpire,
						'recurring'    => 0,
					);

					update_post_meta( $postID, 'myCRED_sell_content', $mCa );
				} else {
					delete_post_meta( $postID, 'myCRED_sell_content' );
					$htmlCode .= 'Content is now free.<br>';
				}
			} elseif ( get_post_meta( $postID, 'myCRED_sell_content', true ) ) {
				delete_post_meta( $postID, 'myCRED_sell_content' ); // not using mycred
			}

			// mycred end

			// woocommerce product setup
			if ( $options['paid_handler'] == 'woocommerce' ) {
				$vw_micropay_productid = get_post_meta( $postID, 'vw_micropay_productid', true );

				$product_id = 0;
				$productPost = null;
				if ( $vw_micropay_productid ) {
					$productPost = get_post( $vw_micropay_productid );
				}
				// only ever update/delete a linked WooCommerce product, never another post type
				if ( ! $productPost || 'product' !== $productPost->post_type ) {
					$product = array();
				} else {
					$product_id = $vw_micropay_productid;
				}

				if ( $newPrice > 0 ) {
					// update product
					$product['post_title']   = sanitize_text_field( $post->post_title );
					$product['post_author']  = intval( $post->post_author );
					// The product is public; never copy the paid post into its description.
					if ( ! $product_id ) {
						$product['post_content'] = '';
						$product['post_excerpt'] = '';
					}
					$product['post_type']    = 'product';
					$product['post_status']  = 'publish';

					if ( $product_id ) {
						$product['ID'] = $product_id;
						$product_id    = wp_update_post( $product ); // updates this post (page) with no id
					} else {
						$product_id = wp_insert_post( $product );

						// BuddyPress Activity
						if ( function_exists( 'bp_activity_add' ) ) {
							$user = get_userdata( $post->post_author );

							$args = array(
								'action'       => '<a href="' . bp_members_get_user_url( $post->post_author ) . '">' . sanitize_text_field( $user->display_name ) . '</a> ' . esc_html__( 'added a new product', 'paid-membership' ) . ': <a href="' . get_permalink( $product_id ) . '">' . $product['post_title'] . '</a>',
								'component'    => 'micropayments',
								'type'         => 'product_new',
								'primary_link' => get_permalink( $product_id ),
								'user_id'      => intval( $post->post_author ),
								'item_id'      => intval( $product_id ),
								'content'      => '<a href="' . get_permalink( $product_id ) . '">' . get_the_post_thumbnail( $product_id, array( 150, 150 ), array( 'class' => 'ui small rounded middle aligned spaced image' ) ) . '</a> ' . $product['post_excerpt'],
							);

							$activity_id = bp_activity_add( $args );
						}
					}

					if ( $product_id ) {
						update_post_meta( $product_id, 'videowhisper_content', $postID );

						// woocommerce product meta
						wp_set_object_terms( $product_id, 'simple', 'product_type' );
						update_post_meta( $product_id, '_visibility', 'visible' );
						update_post_meta( $product_id, '_stock_status', 'instock' );
						// update_post_meta( $product_id, 'total_sales', '0' );
						// update_post_meta( $product_id, '_downloadable', 'no' );
						update_post_meta( $product_id, '_virtual', 'yes' );
						// update_post_meta( $product_id, '_regular_price', '' );
						// update_post_meta( $product_id, '_sale_price', '' );
						update_post_meta( $product_id, '_purchase_note', '' );
						// update_post_meta( $product_id, '_featured', 'no' );
						// update_post_meta( $post_id, '_weight', '11' );
						// update_post_meta( $post_id, '_length', '11' );
						// update_post_meta( $post_id, '_width', '11' );
						// update_post_meta( $post_id, '_height', '11' );
						update_post_meta( $product_id, '_sku', 'content' . $postID );
						update_post_meta( $product_id, '_product_attributes', array() );
						// update_post_meta( $post_id, '_sale_price_dates_from', '' );
						// update_post_meta( $post_id, '_sale_price_dates_to', '' );
						update_post_meta( $product_id, '_price', $newPrice );
						update_post_meta( $product_id, '_sold_individually', '' );
						update_post_meta( $product_id, '_manage_stock', 'no' );
						// wc_update_product_stock($post_id, $single['qty'], 'set');
						update_post_meta( $product_id, '_backorders', 'no' );

						// thumb & images
						$post_thumbnail_id = get_post_thumbnail_id( $postID );

						$args = array(
							'post_type'   => 'attachment',
							'numberposts' => -1,
							'posts_per_page' => -1,
							'post_status' => 'any',
							'post_parent' => $postID,
						);

						$attachmentIDs = '';
						$attachments   = get_posts( $args );
						if ( $attachments ) {
							foreach ( $attachments as $attachment ) {
								$attachmentIDs .= ( $attachmentIDs ? ',' : '' ) . $attachment->ID;
								if ( ! $post_thumbnail_id ) {
									   $post_thumbnail_id = $attachment->ID;
								}
							}
						}

						if ( $post_thumbnail_id ) {
							set_post_thumbnail( $product_id, $post_thumbnail_id );
						}
						update_post_meta( $product_id, '_product_image_gallery', $attachmentIDs );

						// update product categories
						$categories = wp_get_post_categories( $postID );
						if ( count( $categories ) ) {
							$tags = array();

							foreach ( $categories as $prod_cat ) {
								if ( ! term_exists( $prod_cat->name, 'product_cat' ) ) {
									   $term = wp_insert_term( $prod_cat->name, 'product_cat' );
									if ( is_array( $term ) ) {
										array_push( $tags, $term['term_id'] );
									}
								} else {
									$term_s = get_term_by( 'name', $prod_cat->name, 'product_cat' );
									array_push( $tags, $term_s->term_id );
								}
							}
							wp_set_post_categories( $product_id, $tags );
						}

						// copy tags
						$tags = wp_get_post_tags( $postID, array( 'fields' => 'ids' ) );
						wp_set_post_tags( $product_id, $tags );

						// update post
						update_post_meta( $postID, 'vw_micropay_productid', $product_id );
						update_post_meta( $postID, 'vw_micropay_price', $newPrice );

						$htmlCode .= esc_html__( 'Product was updated.', 'paid-membership' ) . '<br>';
					} else {
						$htmlCode .= 'Error updating product.';
					}
				} else {
					if ( $product_id ) {
						wp_delete_post( $product_id );
						$htmlCode .= 'Product was removed.<br>';
					}

					//update_post_meta( $postID, 'vw_micropay_price', 0 );
					delete_post_meta( $postID, 'vw_micropay_price');
					$product_id = 0;
				}

				if ( $product_id ) {
					$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment"> <a class="ui button" href="' . get_permalink( $product_id ) . '"><i class="shopping cart icon"></i> View Product</a> </div>';
				}
			} elseif ( get_post_meta( $postID, 'vw_micropay_productid', true ) ) {
				delete_post_meta( $postID, 'vw_micropay_productid' );
			}
			// woocommerce end

			// price end
		}

		self::isPremium($postID); //update premium content marker

		return $htmlCode;
	}


	public static function contentData( $postID, $options = null ) {

		if ( ! $options ) {
			$options = get_option( 'VWpaidMembershipOptions' );
		}

		$data = array();

		if ( $options['paid_handler'] == 'micropayments' ) {
			$price = get_post_meta( $postID, 'micropayments_price', true );
			if ( $price ) {
				$data['price'] = number_format( $price, 2, '.', ''  );
			} else {
				$data['price'] = 0;
			}

			$expire = get_post_meta( $postID, 'micropayments_duration', true );
			if ( $expire ) {
				$data['priceExpire'] = intval( $expire );
			} else {
				$data['priceExpire'] = 0;
			}
		}

		if ( $options['paid_handler'] == 'mycred' ) {
			$mCa = get_post_meta( $postID, 'myCRED_sell_content', true );
			if ( $mCa ) {
				$data['price']       = number_format( $mCa['price'], 2, '.', ''  );
				$data['priceExpire'] = $mCa['expire'];
			} else {
				$data['price']       = 0;
				$data['priceExpire'] = 0;
			}
		}

		$data['currency'] = $options['currency'];

		if ( $options['paid_handler'] == 'woocommerce' ) {
			$vw_micropay_productid = get_post_meta( $postID, 'vw_micropay_productid', true );

			$product_id = 0;
			if ( $vw_micropay_productid ) {
				$productPost = get_post( $vw_micropay_productid );
			} else $productPost = 0;
			
			if ( ! $productPost ) {
				$product = array();
			} else {
				$product_id = $vw_micropay_productid;
			}

			$data['price']      = number_format( get_post_meta( $product_id, '_price', true ), 2, '.', ''  );
			$data['product_id'] = $product_id;
		}

		$data['donations'] = get_post_meta( $postID, 'vw_donations', true );

		$data['goal'] = get_post_meta( $postID, 'goal', true );

		// $data['roles'] = get_post_meta( $postID, 'vwpm_roles', true );
		$data['subscription_tier'] = get_post_meta( $postID, 'vw_subscription_tier', true );

		return $data;
	}

	        //! frontend shortcode toolbox

    	/**
		 * Retrieves the best guess of the client's actual IP address.
		 * Takes into account numerous HTTP proxy headers due to variations
		 * in how different ISPs handle IP addresses in headers between hops.
		 */
			static function get_ip_address() {
			$ip_keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR' );
			foreach ( $ip_keys as $key ) {
				if ( array_key_exists( $key, $_SERVER ) === true ) {
						foreach ( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) ) as $ip ) {
						// trim for safety measures
						$ip = trim( $ip );
						// attempt to validate IP
						if ( self::validate_ip( $ip ) ) {
							return $ip;
						}
					}
				}
			}

				return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : false;
		}

        /**
		 * Ensures an ip address is both a valid IP and does not fall within
		 * a private network range.
		 */
		static function validate_ip( $ip ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
				return false;
			}
			return true;
		}

	static function handle_upload( $file, $destination ) {
        // ex $_FILE['myfile']

        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
        }

        $movefile = wp_handle_upload( $file, array( 'test_form' => false ) );

        if ( $movefile && ! isset( $movefile['error'] ) ) {
            if ( ! $destination ) {
                return 0;
            }
								self::filesystem_move( $movefile['file'], $destination );
            return 0;
        } else {
            /*
             * Error generated by _wp_handle_upload()
             * @see _wp_handle_upload() in wp-admin/includes/file.php
             */
            return $movefile['error']; // return error
        }

    }

	static function cleanAttachments( $id, $unlink = false ) {

        $htmlCode = '';

        $media = get_children(
            array(
                'post_parent' => $id,
                'post_type'   => 'attachment',
            )
        );

        if ( empty( $media ) ) {
            return $htmlCode;
        }

        foreach ( $media as $file ) {

            if ( $unlink ) {
                $filename  = get_attached_file( $file->ID );
              //  $htmlCode .= " Removing $filename #" . $file->ID;
                if ( file_exists( $filename ) ) {
									self::delete_file( $filename );
                }
            }

            wp_delete_attachment( $file->ID );
        }

        return $htmlCode;
    }

	public static function addFeaturedImage( $postID, $options)
    {
        //adds 'featured_image' upload to post

        $htmlCode = '';
		$edit_nonce = isset( $_GET['verify'] ) ? sanitize_text_field( wp_unslash( $_GET['verify'] ) ) : '';
		if ( ! $edit_nonce || ! wp_verify_nonce( $edit_nonce, 'editContent' . $postID ) ) {
			return $htmlCode;
		}

        //clean attachments
        if ( isset( $_POST['remove_images'] ) ) {
        $htmlCode .= self::cleanAttachments($postID, true);
        }

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload fields are validated with is_uploaded_file() before use.
		$featured_image = isset( $_FILES['featured_image'] ) && is_array( $_FILES['featured_image'] ) ? $_FILES['featured_image'] : array();
		if ( isset( $featured_image['tmp_name'], $featured_image['name'] ) && is_uploaded_file( $featured_image['tmp_name'] ) ) {
			$filename = $featured_image['tmp_name'];
			$featured_filename = sanitize_file_name( $featured_image['name'] );

			$ext = strtolower( pathinfo( $featured_filename, PATHINFO_EXTENSION ) );
			$allowed = array( 'jpg', 'jpeg', 'png', 'gif' );
			if ( ! in_array( $ext, $allowed, true ) ) {
                return 'Unsupported file extension!';
            }

            list($width, $height) = getimagesize( $filename );

            if ( $width && $height ) {

                    $dir = $options['uploadsPath'];
                    if ( ! file_exists( $dir ) ) {
                        wp_mkdir_p( $dir );
                    }

                    $dir .= '/images' ;
                    if ( ! file_exists( $dir ) ) {
                        wp_mkdir_p( $dir );
                    }

                    $dir .= '/';

                // save file
				$destination = "$dir/" . $featured_filename;
                // copy source

				$errorUp = self::handle_upload( $featured_image, $destination ); // handle trough wp_handle_upload()
                if ( $errorUp ) {
                    $htmlCode .= '<br>' . 'Error uploading ' . esc_html( $filename . ':' . $errorUp );
                }

                if ( file_exists( $destination ) ) {

                    if ( $postID ) {
                        update_post_meta( $postID, 'featured_image', $destination );
                    }

                    // update post image

                    if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
                        require ABSPATH . 'wp-admin/includes/image.php';
                    }

                    $wp_filetype = wp_check_filetype( basename( $destination ), null );

                    $attachment = array(
                        'guid'           => $destination,
                        'post_mime_type' => $wp_filetype['type'],
						'post_title'     => sanitize_title( $featured_filename ),
                        'post_content'   => '',
                        'post_status'    => 'inherit',
                    );

                    $attach_id = wp_insert_attachment( $attachment, $destination, $postID );
                    set_post_thumbnail( $postID, $attach_id );

                    // update post imaga data
                    $attach_data = wp_generate_attachment_metadata( $attach_id, $destination );
                    wp_update_attachment_metadata( $attach_id, $attach_data );

                    if ( ! file_exists( $destination ) ) {
                        $htmlCode .= esc_html__( 'ERROR: Missing ', 'paid-membership' ) . $destination;
                    }

                } else {
                    $htmlCode .= esc_html__( 'ERROR: Upload copy failed. File does not exist ', 'paid-membership' ) . $destination;
                }
            } else {
                $htmlCode .= esc_html__( 'ERROR: Could not retrieve image size for ', 'paid-membership' ) . $filename;
            }
        }

        return $htmlCode;
    }



	static function videowhisper_content_edit( $atts ) {
		// Edit Content

		$options = self::getOptions();
		self::enqueueUI();
		$content_edit_data = wp_unslash( $_POST );

		// checks
		if ( ! is_user_logged_in() ) {
			return 'Only registered users can edit their content!' . '<BR><a class="ui button primary qbutton small" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton small" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';
		}

		$postID = isset( $_GET['editID'] ) ? absint( wp_unslash( $_GET['editID'] ) ) : 0;
		$saveID = isset( $content_edit_data['saveID'] ) ? absint( $content_edit_data['saveID'] ) : 0;

		if ( ! $postID ) {
			$postID = $saveID;
		}
		if ( ! $postID ) {
			return 'This is a system page for editing content, called from other sections. Content ID is required!';
		}

		$post = get_post( $postID );
		if ( ! $post ) {
			return 'Content not found!';
		}

		if ( $saveID ) {
			if ( $postID != $saveID ) {
				return 'Incorrect ID!';
			}
		}

		$current_user = wp_get_current_user();

		if (! self::rolesUser( $options['rolesSeller'], $current_user ) ) return 'Seller features not enabled for your role!';

		if ( $post->post_author != $current_user->ID && ! in_array( 'administrator', $current_user->roles ) ) {
			return 'Only owner and administrator can edit content!';
		}

		$htmlCode = '<!--VideoWhisper.com/MicroPayments/videowhisper_content_edit-->';


				$donationsEnabled = 0;
		$type                     = get_post_type( $postID );
		$postTypes                = explode( ',', $options['postTypesDonate'] );
		foreach ( $postTypes as $postType ) {
			if ( $type == trim( $postType ) ) {
				$donationsEnabled = 1;
				break;
			}
		}

		// everything fine: edit

		$htmlCode .= '<H4>' . esc_html__( 'Editing', 'paid-membership' ) . ' ' . ucwords( $post->post_type ) . ' #' . $post->ID . ': ' . $post->post_title . '</H4>';

		$newPrice = number_format( isset( $content_edit_data['price'] ) ? (float) $content_edit_data['price'] : 0, 2, '.', '' );

		//content price limits
		$contentMin = floatval( $options['contentMin'] );
		$contentMax = floatval( $options['contentMax'] );
		$priceRangeInfo = $contentMin . ( $contentMax ? "-$contentMax" : '+') ;

		if ($contentMax) $newPrice = min($newPrice, $contentMax);
		$newPrice = max($newPrice, $contentMin);

		if ( $saveID ) {
			$edit_nonce = isset( $_GET['verify'] ) ? sanitize_text_field( wp_unslash( $_GET['verify'] ) ) : '';
			if ( ! $edit_nonce || ! wp_verify_nonce( $edit_nonce, 'editContent' . $postID ) ) {
				return 'Incorrect content saving nonce!';
			}

			$htmlCode .= self::contentEdit(
				$post,
				array(
					'price'            => $newPrice,
					'priceExpire'      => isset( $content_edit_data['duration'] ) ? absint( $content_edit_data['duration'] ) : 0,
					'goal_amount'      => isset( $content_edit_data['goal_amount'] ) ? (float) $content_edit_data['goal_amount'] : 0,
					'goal_stake'       => isset( $content_edit_data['goal_stake'] ) ? (float) $content_edit_data['goal_stake'] : 0,
					'goal_name'        => isset( $content_edit_data['goal_name'] ) ? sanitize_text_field( $content_edit_data['goal_name'] ) : '',
					'goal_description' => wp_encode_emoji( isset( $content_edit_data['goal_description'] ) ? sanitize_textarea_field( $content_edit_data['goal_description'] ) : '' ),
				),
				$options
			);

			//coauthors

			//remove
			if ( isset( $content_edit_data['coauthorRemove'] ) && is_array( $content_edit_data['coauthorRemove'] ) ) {
				$coauthors = get_post_meta( $postID, 'vw_coauthors', true );
				if (!$coauthors) $coauthors = array();

				foreach ( array_map( 'absint', $content_edit_data['coauthorRemove'] ) as $coauthorID ) {
					unset($coauthors[$coauthorID]);
					$htmlCode .= '<div>' . esc_html__( 'Coauthor removed:', 'paid-membership' ) .  '#' .  esc_html( $coauthorID ) . '</div>';
				}
				update_post_meta( $postID, 'vw_coauthors', $coauthors );
			}

			//add
			$coauthor = isset( $content_edit_data['coauthor'] ) ? trim( sanitize_text_field( $content_edit_data['coauthor'] ) ) : '';
			$coauthor_percent = isset( $content_edit_data['coauthor_percent'] ) ? absint( $content_edit_data['coauthor_percent'] ) : 0;

			if ($coauthor && $coauthor_percent )
			{
				if (is_email($coauthor)) $coauthorUser = get_user_by( 'email', $coauthor );
				else $coauthorUser = get_user_by( 'login', $coauthor );

				if (!$coauthorUser) $htmlCode .= '<div>' . esc_html__( 'Coauthor user not found:', 'paid-membership' ) . ' ' .  $coauthor . '</div>';
				else
				{
					$coauthors = get_post_meta( $postID, 'vw_coauthors', true );
					if (!$coauthors) $coauthors = array();
					$coauthors[$coauthorUser->ID] = $coauthor_percent;

					$totalPercent = 0;
					foreach ($coauthors as $coauthorID => $coauthorPercent)
					{
						$totalPercent += $coauthorPercent;
					}

					if ($totalPercent > 100) $htmlCode .= '<div>' . esc_html__( 'Total coauthor percent exceeds 100%:', 'paid-membership' ) . ' ' .  $totalPercent . '</div>';
					else
					{
						update_post_meta( $postID, 'vw_coauthors', $coauthors );
						$htmlCode .= '<div>' . esc_html__( 'Coauthor added:', 'paid-membership' ) . ' ' .  $coauthor . ':' . $coauthor_percent . '%</div>';
					}
				}
			}




			$title = isset( $content_edit_data['title'] ) ? sanitize_text_field( $content_edit_data['title'] ) : '';
			$status = isset( $content_edit_data['status'] ) ? sanitize_key( $content_edit_data['status'] ) : $post->post_status;
			$comment_status = isset( $content_edit_data['comment_status'] ) ? sanitize_key( $content_edit_data['comment_status'] ) : $post->comment_status;
			$comment_status = in_array( $comment_status, array( 'open', 'closed' ), true ) ? $comment_status : $post->comment_status;

			$description = isset( $content_edit_data['description'] ) ? wp_kses_post( $content_edit_data['description'] ) : '';

			$category_id = isset( $content_edit_data['category'] ) ? absint( $content_edit_data['category'] ) : 0;

			$tag = isset( $content_edit_data['tag'] ) ? sanitize_text_field( $content_edit_data['tag'] ) : '';
			if ( strpos( $tag, ',' ) !== false ) {
				$tags = explode( ',', $tag );
				foreach ( $tags as $key => $value ) {
					$tags[ $key ] = sanitize_text_field( trim( $value ) );
				}
				$tag = $tags;
			} else {
				$tag = sanitize_text_field( trim( $tag ) );
			}

			wp_update_post(
				array(
					'ID'             => $postID,
					'post_title'     => $title,
					'post_content'   => $description,
					'post_status'    => $status,
					'comment_status' => $comment_status,
				)
			);

			if ( $tag ) {
				wp_set_post_tags( $postID, $tag );
			}

			if ( $category_id ) {
				wp_set_post_categories( $postID, array( $category_id ) );
			}

			// Extra taxonomies
			if ( $options['editExtraTaxonomies'] ?? 1 ) {
				$extra_taxonomies = get_object_taxonomies( $type, 'objects' );
				foreach ( $extra_taxonomies as $tax_slug => $tax_object ) {
					if ( in_array( $tax_slug, array( 'category', 'post_tag' ), true ) ) {
						continue;
					}
					if ( ! $tax_object->public ) {
						continue;
					}
					$tax_key = 'taxonomy_' . $tax_slug;
					if ( isset( $content_edit_data[ $tax_key ] ) ) {
						$term_ids = array_map( 'absint', (array) $content_edit_data[ $tax_key ] );
						wp_set_object_terms( $postID, $term_ids, $tax_slug );
					} else {
						wp_set_object_terms( $postID, array(), $tax_slug );
					}
				}
			}

			update_post_meta( $postID, 'vw_donations', isset( $content_edit_data['donations'] ) ? sanitize_key( $content_edit_data['donations'] ) : '' );

			$subscription_tier = isset( $content_edit_data['subscription_tier'] ) ? absint( $content_edit_data['subscription_tier'] ) : 0;
			if ( $subscription_tier )
			{
				update_post_meta( $postID, 'vw_subscription_tier', $subscription_tier );
			}
			else
			{
				delete_post_meta( $postID, 'vw_subscription_tier' );
			}

			self::isPremium($postID); //update premium marker

			$htmlCode .= self::addFeaturedImage( $postID, $options );

			$post = get_post( $postID );
		}

		$data = self::contentData( $postID, $options );

		$this_page = self::getCurrentURL();
		//$htmlCode.= 'Debug getCurrentURL: ' . self::getCurrentURL() . ' getCurrentURLfull: ' . self::getCurrentURLfull() . '<br>';


		$htmlCode .= '<form class="ui form ' . esc_attr( $options['interfaceClass'] ) . ' segment" method="post" enctype="multipart/form-data" action="' . wp_nonce_url( add_query_arg( 'editID', $postID, $this_page ), 'editContent' . $postID, 'verify' ) . '"  name="adminForm">';

		$htmlCode .= '<h5>' . esc_html__( 'Title', 'paid-membership' ) . '</h5>
			<input name="title" type="text" id="title" value="' . esc_attr( $post->post_title ) . '" size="48" maxlength="128" />';

		$category_id = 1;
		$categories = wp_get_post_categories( $postID, array( 'fields' => 'ids' ) );
		if ( count( $categories ) ) {
			$category_id = $categories[0];
		}

		$htmlCode .= '<div class="field"><label for="category">' . esc_html__( 'Category', 'paid-membership' ) . ' </label>' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown+v-select&selected=' . $category_id ) . '</div>';

		$htmlCode .= '<div class="field"><label for="tag">' . esc_html__( 'Tag(s)', 'paid-membership' ) . '</label><input size="48" maxlength="64" type="text" name="tag" value="' . implode( ', ', wp_get_post_tags( $postID, array( 'fields' => 'names' ) ) ) . '" id="tag" class="text-input"/></div>';

		// Extra taxonomies
		if ( $options['editExtraTaxonomies'] ?? 1 ) {
			$extra_taxonomies = get_object_taxonomies( $type, 'objects' );
			foreach ( $extra_taxonomies as $tax_slug => $tax_object ) {
				if ( in_array( $tax_slug, array( 'category', 'post_tag' ), true ) ) {
					continue;
				}
				if ( ! $tax_object->public ) {
					continue;
				}
				$tax_limit = intval( $options['editTaxonomyLimit'] ?? 50 );
				$all_terms = get_terms( array( 'taxonomy' => $tax_slug, 'hide_empty' => false ) );
				if ( is_wp_error( $all_terms ) || empty( $all_terms ) ) {
					continue;
				}
				if ( $tax_limit > 0 && count( $all_terms ) > $tax_limit ) {
					continue;
				}
				$current_term_ids = wp_get_object_terms( $postID, $tax_slug, array( 'fields' => 'ids' ) );
				if ( is_wp_error( $current_term_ids ) ) {
					$current_term_ids = array();
				}
				$tax_label = ! empty( $tax_object->labels->singular_name ) ? $tax_object->labels->singular_name : $tax_slug;
				$htmlCode .= '<div class="field"><label>' . esc_html( $tax_label ) . '</label>';
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment" style="max-height:180px;overflow-y:auto;padding:0.5em 1em;">';
				foreach ( $all_terms as $term ) {
					$checked = in_array( $term->term_id, $current_term_ids, true ) ? 'checked' : '';
					$indent  = ( $tax_object->hierarchical && $term->parent ) ? '&mdash; ' : '';
					$htmlCode .= '<div class="ui checkbox"><input type="checkbox" name="taxonomy_' . esc_attr( $tax_slug ) . '[]" value="' . esc_attr( $term->term_id ) . '" ' . $checked . '> <label>' . $indent . esc_html( $term->name ) . '</label></div> ';
				}
				$htmlCode .= '</div></div>';
			}
		}

		$htmlCode .= '<div class="field"><label for="description">' . esc_html__( 'Description Content', 'paid-membership' ) . ' </label>';

		$tinymce_options = array(
			'plugins'          => 'lists,link,textcolor,hr',
			'toolbar1'         => 'cut,copy,paste,|,undo,redo,|,fontsizeselect,forecolor,backcolor,bold,italic,underline,strikethrough',
			'toolbar2'         => 'alignleft,aligncenter,alignright,alignjustify,blockquote,hr,bullist,numlist,link,unlink',
			'fontsize_formats' => '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt',
		);

		ob_start();
		wp_editor(
			$post->post_content,
			'description',
			 array(
				'textarea_rows' => 5,
				'media_buttons' => false,
				'teeny'         => true,
				'wpautop'       => false,
				'tinymce'       => $tinymce_options,
			)
		);
		$htmlCode .= ob_get_clean();
		$htmlCode .= '</div>';

		//upload featured image
		$htmlCode .= '<div class="field"><label>' . esc_html__( 'Featured Image (Optional)', 'paid-membership' ) . '</label>';
		$htmlCode .= '<input type="file" name="featured_image" id="featured_image" placeholder="Featured Image">';
		if ($postID > 0 && has_post_thumbnail($postID)) {
			$htmlCode .= '<br>' . get_the_post_thumbnail($postID, 'thumbnail'); //show current featured image first

				// Also list other post attachment thumbnails. Filter the featured image in
				// PHP to avoid an exclusionary query against a potentially large post set.
				$featured_image_id = get_post_thumbnail_id( $postID );
				$attachments = get_posts( array( 'post_type' => 'attachment', 'posts_per_page' => -1, 'post_parent' => $postID ) );
				if ($attachments) {
					foreach ($attachments as $attachment) {
						if ( $featured_image_id && (int) $attachment->ID === (int) $featured_image_id ) {
							continue;
						}
						$htmlCode .= ' ' . wp_get_attachment_image($attachment->ID, 'thumbnail');
				}
			}

			$htmlCode .= '<br><div class="ui checkbox"><input type="checkbox" name="remove_images" value="1"> <label>' . esc_html__( 'Remove Image(s)', 'paid-membership' ). '</label></div>';
		}

		$htmlCode .= '</div>';

		$htmlCode .= '<div class="field"><label for="comment_status">' . esc_html__( 'Comments', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="comment_status" id="comment_status"/>
			<option value="open" ' . ( $post->comment_status == 'open' ? 'selected' : '' ) . '>' . esc_html__( 'Open', 'paid-membership' ) . '</option>
			<option value="closed" ' . ( $post->comment_status == 'closed' ? 'selected' : '' ) . '>' . esc_html__( 'Closed', 'paid-membership' ) . '</option>
			</select></div>';

		if ( $post->post_status == 'pending' ) {
			$htmlCode .= '<div class="field"><label for="status">' . esc_html__( 'Status', 'paid-membership' ) . '</label>' . esc_html__( 'Pending Review', 'paid-membership' ) . '</div>';
		}
		$htmlCode .= '<div class="field"><label for="status">' . esc_html__( 'Status', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="status" id="status"/>
			<option value="publish" ' . ( $post->post_status == 'publish' ? 'selected' : '' ) . '>' . esc_html__( 'Public', 'paid-membership' ) . '</option>
			<option value="private" ' . ( $post->post_status == 'private' ? 'selected' : '' ) . '>' . esc_html__( 'Private', 'paid-membership' ) . '</option>
			<option value="draft" ' . ( $post->post_status == 'draft' ? 'selected' : '' ) . '>' . esc_html__( 'Draft', 'paid-membership' ) . '</option>
			<option value="trash" ' . ( $post->post_status == 'trash' ? 'selected' : '' ) . '>' . esc_html__( 'Trash', 'paid-membership' ) . '* </option>
			</select>' . esc_html__( 'Move item to Trash for removal. Trash can be permanently removed by admins.', 'paid-membership' ) . '</div>';

		// <option value="pending" ' .($post->post_status=='pending'?'selected':'') . '>' . esc_html__('Pending Review', 'paid-membership') . '</option>

		$htmlCode .= '<div class="ui horizontal divider">' . esc_html__( 'Monetization', 'paid-membership' ) . '</div>';


//subscription tier
		$htmlCode     .= '<div class="field"><label for="subscription_tier">' . esc_html__( 'Subscription Tier', 'paid-membership' ) . '</label><select class="ui fluid dropdown v-select" name="subscription_tier" >
            <option value="0" ' . ( $data['subscription_tier'] == 0 ? 'selected' : '' ) . '>' . esc_html__( 'None', 'paid-membership' ) . '</option>';
		$subscriptions = get_user_meta( $post->post_author, 'vw_provider_subscriptions', true );
		if ( is_array( $subscriptions ) ) {
			foreach ( $subscriptions as $key => $subscription ) {
				$htmlCode .= '<option value="' . esc_attr( $key ) . '" ' . ( $data['subscription_tier'] == $key ? 'selected' : '' ) . '>#' . esc_html( $key ) . ' ' . esc_html( $subscription['name'] ) . '</option>';
			}
		}
		$htmlCode .= '</select>
			' . esc_html__( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . ( $options['p_videowhisper_provider_subscriptions'] ? ' <a href="' . get_permalink( $options['p_videowhisper_provider_subscriptions'] ) . '"><i class="lock icon"></i>' . esc_html__( 'Setup Subscriptions', 'paid-membership' ) . '</a>' : '' ) . '
			</div>
			<script>
jQuery(document).ready(function(){
	jQuery(".ui.dropdown:not(.multi,.fpsDropdown)").dropdown();
});
</script>';

		//price

		$htmlCode .= '<div class="field"><label for="price">' . esc_html__( 'Sell Price', 'paid-membership' ) . '</label>
			<div class="ui right labeled input"> <input name="price" type="text" id="price" value="' . esc_attr( $data['price'] ) . '" size="6" maxlength="6" /><div class="ui label">' .  esc_html( $options['currency'] )  .' <small>[' . $priceRangeInfo . ']</small></div></div>'. esc_html__( 'Users need to pay this price to access this content. Set 0 for free access or by subscription. An individual price can also be configured for subscription items: If content is part of a subscription tier, client can opt to get the author subscription instead of purchasing content individually.', 'paid-membership' ) . '</div>';

		if ( in_array( $options['paid_handler'], array( 'mycred', 'micropayments' ) ) ) {
			$htmlCode .= '<div class="field"><label for="duration">' . esc_html__( 'Access Duration', 'paid-membership' ) . '</label>
			<input name="duration" type="text" id="duration" value="' . esc_attr( $data['priceExpire'] ) . '" size="6" maxlength="6" /> hours.
			' . esc_html__( 'Set 720 for 30 days, 336 for 2 weeks, 168 for 1 week, 24 for 1 day, 0 for unlimited time access (one time fee).', 'paid-membership' ) . '</div>';
		}

		//Co-Authors
		if ( $options['paid_handler'] ==  'micropayments' )
		{
			$coauthors = get_post_meta( $postID, 'vw_coauthors', true );
			if (!$coauthors) $coauthors = array();

			if (count($coauthors))
			{
				$htmlCode .= '<div class="field"><label for="coauthor">' . esc_html__( 'Coauthors', 'paid-membership' ) . '</label>';
				$totalPercent = 0;
				foreach ($coauthors as $coauthorID => $coauthorPercent)
				{
					$user = get_user_by( 'id', $coauthorID );
					if ($user)
						$coauthorName = $user->user_login;
					else
						$coauthorName ='Error: Not Found #' . $coauthorID;

					$htmlCode .= '<div class="ui checkbox"><input type="checkbox" id="coauthorRemove" name="coauthorRemove[]" value="' . $coauthorID . '"> <label> ' . esc_html($coauthorName) . ': ' . $coauthorPercent . '%</label></div><br>' ;

					$totalPercent += $coauthorPercent;
				}
				$htmlCode .= '<br>' . esc_html__( 'Check and save to remove coauthors. Total distributed:', 'paid-membership' ) .' '. $totalPercent . '%</div>';
				$htmlCode .= '<div>';
			}

			//add coauthor with 2 fields: couauthor username/email & ratio/percent of earning
			$htmlCode .= '<div class="field"><label for="coauthor">' . esc_html__( 'Add New Coauthor', 'paid-membership' ) . '</label>
			<input name="coauthor" type="text" id="coauthor" value="" size="20" maxlength="64" placeholder="' . esc_html__( 'Username or email of user', 'paid-membership' ) . '" /> ' . esc_html__( 'Username or email of user to share earnings with.', 'paid-membership' ) . '<br><div class="ui right labeled input"> <input name="coauthor_percent" type="text" id="coauthor_percent" value="" size="6" maxlength="3" placeholder="' . esc_html__( 'Percent', 'paid-membership' ) . ' 1-100" /><div class="ui label">% <small>[1-100]</small></div></div> ' . esc_html__( 'Percent of earnings to share with coauthor. Sum of all coauthor percents should not be over 100.', 'paid-membership' ) . '</div>';
		}
		//donations

		if ( $donationsEnabled ) {
			$htmlCode .= '<div class="field"><label for="donations">' . esc_html__( 'Donations', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="donations" id="donations" onchange="showDonationOptions(this.value)"/>
			<option value="donations" ' . ( $data['donations'] == 'donations' ? 'selected' : '' ) . '>' . esc_html__( 'Enabled', 'paid-membership' ) . '</option>
			<option value="disabled" ' . ( $data['donations'] == 'disabled' ? 'selected' : '' ) . '>' . esc_html__( 'Disabled', 'paid-membership' ) . '</option>
			<option value="goal" ' . ( $data['donations'] == 'goal' ? 'selected' : '' ) . '>' . esc_html__( 'Goal', 'paid-membership' ) . '</option>
			<option value="crowdfunding" ' . ( $data['donations'] == 'crowdfunding' ? 'selected' : '' ) . '>' . esc_html__( 'Crowdfunding', 'paid-membership' ) . '</option>
			</select>' . esc_html__( 'Goal will show progress and Crowdfunding will also publicly list all funders.', 'paid-membership' ) . '</div>';

			$htmlCode .= '<div class="field" id="goal_amount_f" style="display:'. ( !in_array($data['donations'], ['goal', 'crowdfunding'] ) ? 'none' : 'block' ) .'"><label for="goal_amount">' . esc_html__( 'Goal Amount', 'paid-membership' ) . '</label>
			<input name="goal_amount" type="text" id="goal_amount" value="' . ( $data['goal'] ? esc_attr( $data['goal']['amount'] ) : 0 ) . '" size="6" maxlength="6" />
			</div>';

			$htmlCode .= '<div class="field" id="goal_name_f" style="display:'. ( !in_array($data['donations'], ['goal', 'crowdfunding'] ) ? 'none' : 'block' ) .'"><label for="goal_name" >' . esc_html__( 'Goal Name', 'paid-membership' ) . '</label>
			<input name="goal_name" type="text" id="goal_name" value="' . ( $data['goal'] ? esc_attr( $data['goal']['name'] ) : '' ) . '" size="48" maxlength="128" />
			</div>';

			$htmlCode .= '<div class="field" id="goal_description_f" style="display:'. ( !in_array($data['donations'], ['goal', 'crowdfunding'] ) ? 'none' : 'block' ) .'"><label for="goal_description">' . esc_html__( 'Goal Description', 'paid-membership' ) . ' </label><textarea rows="2" name="goal_description" id="goal_description" class="text-input" />' . htmlspecialchars( $data['goal'] ? $data['goal']['description'] : '' ) . '</textarea></div>';

			$htmlCode .= '<div class="field" id="goal_stake_f" style="display:'. ( !in_array($data['donations'], ['crowdfunding'] ) ? 'none' : 'block' ) .'"><label for="goal_stake">' . esc_html__( 'Crowdfunding Stake', 'paid-membership' ) . ' %</label>
			<input name="goal_stake" type="text" id="goal_stake" value="' . ( $data['goal'] ? esc_attr( $data['goal']['stake'] ) : 100 ) . '" size="6" maxlength="6" />' . esc_html__( 'Crowdfunding percent for backers.', 'paid-membership' ) . '(0-100)
			</div>';

				$htmlCode .= '<SCRIPT>function showDonationOptions(value)
			{

				if (value == "donations")
				{
					    document.getElementById("goal_amount_f").style.display =  "none";
					    document.getElementById("goal_name_f").style.display =  "none";
					    document.getElementById("goal_description_f").style.display =  "none";
					    document.getElementById("goal_stake_f").style.display =  "none";

				}

				if (value == "disabled")
				{
				   		document.getElementById("goal_amount_f").style.display =  "none";
					    document.getElementById("goal_name_f").style.display =  "none";
					    document.getElementById("goal_description_f").style.display =  "none";
					    document.getElementById("goal_stake_f").style.display =  "none";
				}

				if (value == "goal")
				{
				    	document.getElementById("goal_amount_f").style.display =  "block";
					    document.getElementById("goal_name_f").style.display =  "block";
					    document.getElementById("goal_description_f").style.display =  "block";
					    document.getElementById("goal_stake_f").style.display =  "none";
				}

				if (value == "crowdfunding")
				{
				    	document.getElementById("goal_amount_f").style.display =  "block";
					    document.getElementById("goal_name_f").style.display =  "block";
					    document.getElementById("goal_description_f").style.display =  "block";
					    document.getElementById("goal_stake_f").style.display =  "block";
				}
			}
			</SCRIPT>';

		}

		$htmlCode .= '<input class="ui compact" name="saveID" type="hidden" id="saveID" value="' . $postID . '" />';

		$htmlCode .= '<p><input class="ui button" type="submit" name="save" id="save" value="Save" /></p>';

		$htmlCode .= '<div class="ui horizontal divider">' . esc_html__( 'More', 'paid-membership' ) . '</div>';

		if ( class_exists( '\PeepSoActivity' ) ) {
			$htmlCode .= '<a class="ui small button" data-tooltip="' . esc_html__( 'Announce', 'paid-membership' ) . '" href="' . add_query_arg( 'peepsoID', $postID, get_permalink( $options['p_videowhisper_content_seller'] ) ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'PeepSo Stream', 'paid-membership' ) . '</a>';
		}
		if ( function_exists( 'bp_activity_add' ) ) {
			$htmlCode .= '<a class="ui small button" data-tooltip="' . esc_html__( 'Share this on your activity feed', 'paid-membership' ) . '" href="' . add_query_arg( 'bpID', $postID, get_permalink( $options['p_videowhisper_content_seller'] ) ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Share to Feed', 'paid-membership' ) . '</a>';
		}

		if ( $options['p_videowhisper_content_seller'] ) {
			$htmlCode .= '<a class="ui small button" href="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"><i class="boxes icon"></i>' . esc_html__( 'My Assets', 'paid-membership' ) . '</a>';
		}
		if ( $options['p_videowhisper_provider_subscriptions'] ) {
			$htmlCode .= ' <a class="ui small button" href="' . get_permalink( $options['p_videowhisper_provider_subscriptions'] ) . '"><i class="lock icon"></i>' . esc_html__( 'Setup Subscriptions', 'paid-membership' ) . '</a>';
		}

		$htmlCode .= '</form>';

		// preview content
		$post_thumbnail_id = get_post_thumbnail_id( $postID );
		if ( $postID ) {
			$post_featured_image = wp_get_attachment_image_src( $post_thumbnail_id, 'thumbnail' );
		}

		if ( $post_featured_image ) {
			$htmlCode .= '<IMG class="ui small rounded middle aligned spaced image" SRC ="' . $post_featured_image[0] . '" WIDTH="' . $post_featured_image[1] . '" HEIGHT="' . $post_featured_image[2] . '">';
		}

		if ( array_key_exists( 'product_id', $data ) ) {
			if ( $data['product_id'] ) {
				$htmlCode .= '<a class="ui button" href="' . get_permalink( $data['product_id'] ) . '"><i class="cart icon"></i> View Product</A>';
			}
		}

		$htmlCode .= '<a class="ui button" href="' . get_permalink( $postID ) . '"><i class="zoom-in icon"></i> View Content</A><br>' . wp_trim_excerpt( $post->post_content ) . '<br>';

		$htmlCode .= self::poweredBy();
		$htmlCode .= '<!--/VideoWhisper.com/MicroPayments/videowhisper_content_edit:end-->';

		return $htmlCode;
	}


	static function videowhisper_content_seller( $atts ) {
		// My Assets

		self::enqueueUI();

		// checks
		if ( ! is_user_logged_in() ) {
			return 'Only registered users can manage their content!' . '<BR><a class="ui button primary qbutton small" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton small" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';
		}

		$options      = get_option( 'VWpaidMembershipOptions' );
		$content_seller_data = wp_unslash( $_POST );

		$htmlCode = '<!--VideoWhisper.com/MicroPayments/videowhisper_content_seller-->';
		$current_user = wp_get_current_user();
		$userID       = $current_user->ID;

		if (! self::rolesUser( $options['rolesSeller'], $current_user ) )
		{
			$roles = '';
			foreach ( $current_user->roles as $role )
			{
				$roles .= esc_html( $role ) . ' ';
			}

			return 'Seller features not enabled for your role! ' . $roles;

		}


		if ( ! $options['postTypesPaid'] ) {
			return 'No paid post types configured from plugin settings!';
		}

		$post_type = array();
		$postTypes = explode( ',', $options['postTypesPaid'] );
		foreach ( $postTypes as $postType ) {
			$post_type[] = trim( $postType );
		}

		$htmlCode .= '<h4 class="ui ' . esc_attr( $options['interfaceClass'] ) . ' header">' . esc_html__( 'My Digital Content Assets', 'paid-membership' ) . '</h4>';

		// announce form

		if ( isset($_GET['peepsoID']) || isset($_GET['bpID']) ) {
			$announceType = '';

			if ( $peepsoID = intval( $_GET['peepsoID'] ?? 0 ) ) {
				$announceID   = $peepsoID;
				$announceType = 'peepso';
			};

			if ( $bpID = intval( $_GET['bpID'] ?? 0 ) ) {
				$announceID   = $bpID;
				$announceType = 'bp';
			};

			if ( $announceID && $announceType ) {
				$thumbnailCode = '';
				$thumbID       = 0;

				if ( $announceID > 0 ) {
					$sPost = get_post( $announceID );
					if ( ! $sPost ) {
						return 'Post not found: ' . $peepsoID;
					}
					if ( $sPost->post_author != $current_user->ID ) {
						return 'Not your post!';
					}

					$thumbnailCode = '<a href="' . get_permalink( $announceID ) . '">' . get_the_post_thumbnail( $announceID, array( 150, 150 ), array( 'class' => 'ui small rounded middle aligned spaced image' ) ) . '</a>';

					$thumbID = get_post_thumbnail_id( $announceID );
				}

				$this_page = self::getCurrentURL();

				$htmlCode .= '<form class="ui form ' . $options['interfaceClass'] . ' segment" method="post" enctype="multipart/form-data" action="' . wp_nonce_url( add_query_arg( 'announceID', $announceID, $this_page ), 'announce' . $announceID, 'verify' ) . '"  name="authorForm">';

				if ( $announceID > 0 ) {
					// default
					$format  = '%1$s: <a href="%2$s">%3$s</a>.';
					$content = sprintf( $format, ucwords( $sPost->post_type ), get_permalink( $announceID ), $sPost->post_title ) . ( self::post_is_restricted( $announceID ) ? '' : ' ' . wp_trim_excerpt( wp_filter_post_kses( $sPost->post_content ) ) );
				} else {
					$content = '';
				}

				$htmlCode .= '<h5><i class="bullhorn icon"></i> ' . esc_html__( 'Post Update', 'paid-membership' ) . '</h5>';

				$tinymce_options = array(
					'plugins'  => 'link,textcolor',
					'toolbar1' => 'cut,copy,paste,|,undo,redo,|,bold,italic,underline,strikethrough,link,unlink',
				);

				ob_start();
				wp_editor(
					$content,
					'contentUpdate',
					$settings = array(
						'textarea_rows' => 3,
						'media_buttons' => false,
						'teeny'         => true,
						'wpautop'       => false,
						'tinymce'       => $tinymce_options,
					)
				);
				$htmlCode    .= '<div class="ui field" >' . ob_get_clean() . '</div>';

				if ( $announceID > 0 && $thumbID ) {
					   $htmlCode .= '<div class="ui checkbox checked">
  <input type="checkbox" checked="" name="thumbnail">
  <label>' . esc_html__( 'Include Thumbnail', 'paid-membership' ) . '</label>
</div>' . $thumbnailCode;
				}

				$htmlCode .= '<br><label>' . esc_html__( 'Mention Other Assets', 'paid-membership' ) . ':</label> <select class="ui fluid search dropdown multi" multiple="" id="include" name="include[]" ><option value="">Include</option>';

				$args = array(
					'author'      => $current_user->ID,
					'post_type'   => $post_type,
					'orderby'     => 'modified',
					'order'       => 'DESC',
					'post_status' => array( 'publish' ),
					'posts_per_page' => -1,
				);

				$iPosts = get_posts( $args );
				if ( $iPosts ) {
					foreach ( $iPosts as $iPost ) {
						if ( $announceID > 0 && (int) $iPost->ID === (int) $announceID ) {
							continue;
						}
						$htmlCode .= '<option value="' . $iPost->ID . '">' . ucwords( $iPost->post_type ) . ': ' . $iPost->post_title . '</option>';
					}
				}
				$htmlCode .= '</select>';

				$htmlCode .= '<input class="ui compact" name="announceID" type="hidden" id="saveID" value="' . $announceID . '" />';
				$htmlCode .= '<input class="ui compact" name="announce" type="hidden" id="announce" value="' . $announceType . '" />';

				$htmlCode .= '<p><input class="ui button" type="submit" name="save" id="save" value="' . esc_html__( 'Post to Feed', 'paid-membership' ) . '" /></p>';

				$htmlCode .= '</form>';
			}
		}

			// announce
			$announce_id = isset( $_GET['announceID'] ) ? absint( wp_unslash( $_GET['announceID'] ) ) : 0;
			$announce_nonce = isset( $_GET['verify'] ) ? sanitize_text_field( wp_unslash( $_GET['verify'] ) ) : '';
			if ( isset( $content_seller_data['announce'] ) && $announce_id && wp_verify_nonce( $announce_nonce, 'announce' . $announce_id ) ) {
				if ( $announceID = $announce_id ) {
				if ( $announceID > 0 ) {
					$sPost = get_post( $announceID );
					if ( ! $sPost ) {
						return 'Post not found: ' . $peepsoID;
					}
					if ( $sPost->post_author != $current_user->ID ) {
						return 'Not your post!';
					}
				}

					$announce = sanitize_key( $content_seller_data['announce'] );

				// text
				// allowed tags
				$allowedtags = array(
					'a'          => array(
						'href'  => true,
						'title' => true,
					),
					'abbr'       => array(
						'title' => true,
					),
					'acronym'    => array(
						'title' => true,
					),
					'b'          => array(),
					'blockquote' => array(
						'cite' => true,
					),
					'cite'       => array(),
					'code'       => array(),
					'del'        => array(
						'datetime' => true,
					),
					'em'         => array(),
					'i'          => array(),
					'q'          => array(
						'cite' => true,
					),
					'strike'     => array(),
					'strong'     => array(),

					'ul'         => array(),
					'ol'         => array(),
					'li'         => array(),

					'span'       => array(
						'style' => array(),
					),

					'p'          => array(
						'style' => array(),
					),
				);
					$content = wp_kses( $content_seller_data['contentUpdate'] ?? '', $allowedtags );

				$thumbnailCode = '';

				if ( $announceID > 0 ) {
					// include thumb
						$thumbnail = ! empty( $content_seller_data['thumbnail'] );
					if ( $thumbnail ) {
						$thumbnailCode = '<a href="' . get_permalink( $announceID ) . '">' . get_the_post_thumbnail( $announceID, array( 150, 150 ), array( 'class' => 'ui small rounded spaced image' ) ) . '</a>';
					}
				}

				// include more posts
					if ( isset( $content_seller_data['include'] ) && is_array( $content_seller_data['include'] ) ) {
						foreach ( $content_seller_data['include'] as $includeP ) {

						$include = intval( $includeP );

						$iPost = get_post( $include );
						if ( $iPost ) {
							   $thumbID = get_post_thumbnail_id( $include );

							if ( $thumbID ) {
								$thumbnailCode .= ' <a href="' . get_permalink( $include ) . '">' . get_the_post_thumbnail(
									$include,
									array( 150, 150 ),
									array(
										'class' => 'ui small rounded spaced image',
										'alt'   => ucwords( $iPost->post_type ) . ': ' . $iPost->post_title,
										'title' => ucwords( $iPost->post_type ) . ': ' . $iPost->post_title,
									)
								) . '</a>';
							} else {
								$thumbnailCode .= ' <a href="' . get_permalink( $include ) . '">' . sanitize_text_field( ucwords( $iPost->post_type ) ) . ': ' . sanitize_text_field( $iPost->post_title ) . '</a>';
							}
						}
					}
				}

				if ( $announce == 'peepso' ) {
					$act    = \PeepSoActivity::get_instance();
					$act_id = $act->add_post( $current_user->ID, $current_user->ID, $content . $thumbnailCode, array( 'show_preview' => 1 ) );
				}

				if ( $announce == 'bp' ) {
					if ( function_exists( 'bp_activity_add' ) ) {
						$args = array(
							'action'       => '<a href="' . bp_members_get_user_url( $sPost ? $sPost->post_author : $current_user->ID ) . 'activity">' . $user->display_name . '</a> ' . $content,
							'component'    => 'micropayments',
							'type'         => 'content_new',
							'primary_link' => get_permalink( $announceID ),
							'user_id'      => $sPost ? $sPost->post_author : $current_user->ID,
							'item_id'      => $announceID,
							'content'      => $thumbnailCode,
						);

						$activity_id = bp_activity_add( $args );
					}
				}

				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment"><i class="bullhorn icon"></i> ' . esc_html__( 'Posted Update', 'paid-membership' ) . ':<br><I>' . $content . $thumbnailCode . '</I>' . '</div>';
			}
		}






		// edits

			$content_seller_nonce = isset( $content_seller_data['vwpm_content_seller_nonce'] ) ? sanitize_text_field( $content_seller_data['vwpm_content_seller_nonce'] ) : '';
			if ( isset( $content_seller_data['save'] ) && wp_verify_nonce( $content_seller_nonce, 'vwpm_content_seller' ) ) {

			//content price limits
			$contentMin = floatval( $options['contentMin'] );
			$contentMax = floatval( $options['contentMax'] );

			if ( isset( $content_seller_data['selected'] ) && is_array( $content_seller_data['selected'] ) ) {
				$price = isset( $content_seller_data['price'] ) ? (float) $content_seller_data['price'] : 0;

				if ($contentMax) $price = min($price, $contentMax);
				$price = max($price, $contentMin);

				foreach ( array_map( 'absint', $content_seller_data['selected'] ) as $selected ) {
					$sPost = get_post( $selected );
					if ( ! $sPost ) {
						return 'Content post not found!';
					}
					if ( $sPost->post_author != $userID ) {
						return 'Not your content!';
					}

					self::contentEdit( $sPost, array( 'price' => $price ), $options );
				}
			}
		}

			if ( isset( $content_seller_data['set_subscription'] ) && wp_verify_nonce( $content_seller_nonce, 'vwpm_content_seller' ) ) {
			if ( isset( $content_seller_data['selected'] ) && is_array( $content_seller_data['selected'] ) ) {
				$subscription_tier = isset( $content_seller_data['subscription_tier'] ) ? absint( $content_seller_data['subscription_tier'] ) : 0;

				foreach ( array_map( 'absint', $content_seller_data['selected'] ) as $selected ) {
					$sPost = get_post( $selected );
					if ( ! $sPost ) {
						return 'Content post not found!';
					}
					if ( $sPost->post_author != $userID ) {
						return 'Not your content!';
					}

					if ($subscription_tier)
					{
						update_post_meta( $sPost->ID, 'vw_subscription_tier', $subscription_tier );

					}
					else
					{
						delete_post_meta( $sPost->ID, 'vw_subscription_tier' );
					}

					self::isPremium($sPost->ID); //update premium marker

				}
			}
		}

		$args = array(
			'author'         => $current_user->ID,
			'post_type'      => $post_type,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'posts_per_page' => 15,
			'post_status'    => array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private', 'inherit', 'trash' ),
			'paged'          => ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1,
		);

		$this_page = remove_query_arg( array( 'peepsoID', 'bpID' ), self::getCurrentURL() );

		/*
		$htmlCode .=  '<form class="ui form segment" method="post" enctype="multipart/form-data" action="' . $this_page .'"  name="adminForm">';

		$htmlCode .=  '<h5>Type</h5>
		<input name="price" type="text" id="price" value="'.$oldPrice.'" size="6" maxlength="6" />

		$htmlCode .=  '<p><input class="ui button" type="submit" name="save" id="save" value="Save" /></p>
		</form>';

		*/

		$postslist = new \WP_Query( $args );

		if ( $postslist->have_posts() ) :
			$htmlCode .= '<form class="ui form" method="post" enctype="multipart/form-data" action="' . esc_url( $this_page ) . '"  name="adminForm">';
			$htmlCode .= wp_nonce_field( 'vwpm_content_seller', 'vwpm_content_seller_nonce', true, false );

			// console.log(\'selectAll\');

			$htmlCode .= '<table class="ui celled striped padded table ' . $options['interfaceClass'] . '">
<thead>
    <tr>
    <th> <div class="ui fitted checkbox"><input type="checkbox" id="selectAll" name="selectAll" onchange="jQuery(\':checkbox[id=selected]\').prop(\'checked\', this.checked)"><label></label></div> </th>
    <th>' . esc_html__( 'Asset', 'paid-membership' ) . '</th>
    <th>' . esc_html__( 'Type', 'paid-membership' ) . ' / ' . esc_html__( 'Status', 'paid-membership' ) . ' / ' . esc_html__( 'Updated', 'paid-membership' ) . '</th>
    <th>' . esc_html__( 'Monetization', 'paid-membership' ) . '</th>
    <th>' . esc_html__( 'Action', 'paid-membership' ) . '</th>
    </tr>
</thead>
<tbody>';

			while ( $postslist->have_posts() ) :
				$postslist->the_post();

				$data = self::contentData( get_the_id(), $options );

				$htmlCode .= '<tr>';

				$htmlCode .= '<td> <div class="ui fitted checkbox"><input type="checkbox" id="selected" name="selected[]" value="' . get_the_id() . '"> <label></label> </div> </td>';

				$htmlCode .= '<td> <a href="' . get_permalink() . '" >' . get_the_post_thumbnail( get_the_id(), array( 150, 150 ), array( 'class' => 'ui small rounded middle aligned spaced image' ) ) . '<i class="box icon"></i> ' . get_the_title() . '</a></td>';
				$htmlCode .= '<td>' . get_post_type() . '<br>' . get_post_status() . ' <br>' . get_post_modified_time( 'M d, Y g:i a' ) . ' </td>';
				$htmlCode .= '<td>' . ( intval( $data['subscription_tier'] ) ? '<div>' . esc_html__( 'Subscription', 'paid-membership' ) . ' #' . $data['subscription_tier'] . '</div>' : '' ) . ( floatval( $data['price'] ) ? '<div>' . esc_html__( 'Price', 'paid-membership' ) . ': ' . $data['price'] . '</div>' : '' ) . ( $data['donations'] ? '<div>' . ucwords( $data['donations'] ) . '</div>' : '' ) . '</td>';
				$htmlCode .= '<td> <a class="ui tiny compact button" href="' . add_query_arg( 'editID', get_the_id(), get_permalink( $options['p_videowhisper_content_edit'] ) ) . '"><i class="edit icon"></i> ' . esc_html__( 'Edit', 'paid-membership' ) . '</a>';

				// shout
				if ( class_exists( '\PeepSoActivity' ) ) {
					$htmlCode .= '<br><a class="ui tiny compact button" data-tooltip="' . esc_html__( 'Announce', 'paid-membership' ) . '" href="' . add_query_arg( 'peepsoID', get_the_id(), $this_page ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Post Update', 'paid-membership' ) . '</a>';
				}
				if ( function_exists( 'bp_activity_add' ) ) {
					$htmlCode .= '<br><a class="ui tiny compact button" data-tooltip="' . esc_html__( 'Announce', 'paid-membership' ) . '" href="' . add_query_arg( 'bpID', get_the_id(), $this_page ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Post Update', 'paid-membership' ) . '</a>';
				}

				$htmlCode .= '</td>';

				$htmlCode .= '</tr>';
			endwhile;
			$htmlCode .= '</tbody>
  <tfoot>
  <tr><th colspan="5">';

			$subscriptionsCode = '<div style="min-width:150px; display:inline-block;"> <select class="ui fluid dropdown v-select" name="subscription_tier" >
            <option value="0">None</option>';
			$subscriptions     = get_user_meta( $userID, 'vw_provider_subscriptions', true );
			if ( is_array( $subscriptions ) ) {
				foreach ( $subscriptions as $key => $subscription ) {
						 $subscriptionsCode .= '<option value="' . $key . '">#' . $key . ' ' . $subscription['name'] . '</option>';
				}
			}
			$subscriptionsCode .= '</select></div>
			<script>
jQuery(document).ready(function(){

jQuery(".ui.dropdown:not(.multi,.fpsDropdown)").dropdown();
jQuery(".ui.dropdown.multi").dropdown({
		clearable: true,
		maxSelections: 3
	  });
});

</script>';

			$htmlCode .= '<div class="field inline">  <button class="ui ' . esc_attr( $options['interfaceClass'] ) . ' labeled icon button" name="set_subscription" id="set_subscription" value="set_subscription" type="submit"><i class="lock icon"></i> ' . esc_html__( 'Set Subscription', 'paid-membership' ) . '</button> ' . $subscriptionsCode . ' </div>';

			$htmlCode .= '<div class="field inline">  <button class="ui ' . esc_attr( $options['interfaceClass'] ) . ' labeled icon button" name="save" id="save" value="save" type="submit"><i class="cart icon"></i> ' . esc_html__( 'Set Price', 'paid-membership' ) . '</button> <div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' right labeled input"><input name="price" type="text" id="price" value="0" size="6" maxlength="6" /> <div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' basic label">' . esc_html( $options['currency'] ) . '</div> </div> </div>';

			$htmlCode .= get_previous_posts_link( '<i class="arrow left icon"></i>' . 'Previous Page' );
			$htmlCode .= get_next_posts_link( 'Next Page' . '<i class="arrow right icon"></i>', $postslist->max_num_pages );

			$htmlCode .= '</th>
  </tr></tfoot></table>';

			$htmlCode .= '</form><br>';

			wp_reset_postdata();
	 else :
		 $htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message">' . esc_html__( 'You have no digital content assets, yet.', 'paid-membership' ) . '</div>';
	 endif;

	 // shout
	 if ( class_exists( '\PeepSoActivity' ) ) {
		 $htmlCode .= '<br><a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . esc_html__( 'PeepSo', 'paid-membership' ) . '" href="' . add_query_arg( 'peepsoID', -1, $this_page ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Post Update', 'paid-membership' ) . '</a>';
	 }
	 if ( function_exists( 'bp_activity_add' ) ) {
		 $htmlCode .= '<br><a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . esc_html__( 'Share available content to activity feed', 'paid-membership' ) . '" href="' . add_query_arg( 'bpID', -1, get_permalink( $options['p_videowhisper_content_seller'] ) ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Share Content', 'paid-membership' ) . '</a>';
	 }

	 if ( $options['p_videowhisper_content_upload'] ?? false ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . get_permalink( $options['p_videowhisper_content_upload'] ) . '"><i class="upload icon"></i>' . esc_html__( 'Upload New Content', 'paid-membership' ) . '</a>';
	 }

	 if ( $options['p_videowhisper_provider_record'] ?? false ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . get_permalink( $options['p_videowhisper_provider_record'] ) . '"><i class="video icon"></i>' . esc_html__( 'Record', 'paid-membership' ) . '</a>';
	 }

	 if ( $options['p_videowhisper_provider_subscriptions'] ?? false ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . get_permalink( $options['p_videowhisper_provider_subscriptions'] ) . '"><i class="lock icon"></i>' . esc_html__( 'Setup Subscriptions', 'paid-membership' ) . '</a>';
	 }

	 $htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message">' . esc_html__( 'This page displays your digital content assets.', 'paid-membership' ) . '</div>';

	 $htmlCode .= self::poweredBy();
	 $htmlCode .= '<!--/VideoWhisper.com/MicroPayments/videowhisper_content_seller:end-->';

	 return $htmlCode;
	}

	static function filename2title($filename, $options = null)
	{
		$filename = sanitize_title( $filename );
		//remove extension if any
		$filename = preg_replace('/\.[^.]*$/', '', $filename);

		//replace - and _ with spaces
		$filename = str_replace(array('-', '_'), ' ', $filename);

		//removed duplicate spaces
		$filename = preg_replace('/\s+/', ' ', $filename);

		if (!$options) $options = self::getOptions();

		//remove csv words defined in $options['titleClean'], only whole words with separators from filename like an space word space , case insensitive
		if ($options['titleClean']?? '')
		{
			$cleanWords = explode(',', $options['titleClean']);
			foreach ($cleanWords as $cleanWord)
			{
				$filename = preg_replace('/\b' . preg_quote($cleanWord, '/') . '\b/i', '', $filename);
			}
		}

		if ($options['titleSize'] ?? 0)
		{
			$filename = substr($filename, 0, $options['titleSize']);
		}

		return $filename;  
	}

	static function videowhisper_content_upload_guest( $atts ) {

        //visitor picture upload form shortcode (secure & simple)
        $options = self::getOptions();

        $atts = shortcode_atts(
            array(
                'category'    => '',
                'gallery'     => '',
                'owner'       => '',
                'tag'         => '',
                'description' => '',
                'terms'   => get_permalink( $options['termsPage'] ?? 0 ),
                'email' => '',
            ),
            $atts,
            'videowhisper_content_upload_guest'
        );

		//securet $atts
		$atts = array_map('esc_attr', $atts);
		$atts['terms'] = esc_url($atts['terms']);
		$atts['email'] = sanitize_email($atts['email']);

        $current_user = wp_get_current_user();
        $userID = $current_user->ID;
        $username = 'Guest';
        $useremail = '';

		$ownerID = $userID;
		if ( $atts['owner'] ) $ownerID = intval( $atts['owner'] );

        if ($userID)
        {
        $userName     = $options['userName'];
        if ( ! $userName ) {
        $userName = 'user_nicename';
        }
        $username = $current_user->$userName;
        $useremail = $current_user->user_email;
        }

		if (!$userID && !$options['visitorUpload'])
		{
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message">' . esc_html__( 'Please login to upload content. Visitor uploads are currently disabled from backend settings.', 'paid-membership' ) .'<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a></div>';
		}

        self::enqueueUI();
        $htmlCode  = '';
		$error     = '';
        $status     = '';

	// file types support
	$extensions = array();
	if ( class_exists( 'VWvideoShare' ) ) $extensions = array_merge( $extensions, \VWvideoShare::extensions_video() );
	if ( class_exists( 'VWpictureGallery' ) ) $extensions = array_merge( $extensions, \VWpictureGallery::extensions_picture() );
	if ( $options['downloads'] ) $extensions = array_merge( $extensions, self::extensions_download() );

//process upload form
	$guest_upload_data = wp_unslash( $_POST );
	$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'post' === $request_method ) {

	    $email = isset( $guest_upload_data['email'] ) ? sanitize_email( $guest_upload_data['email'] ) : '';

	    $terms = isset( $guest_upload_data['terms'] ) ? sanitize_text_field( $guest_upload_data['terms'] ) : '';
    if ( ! $terms ) {
        $error .= '<li>' . esc_html__( 'Accepting Terms of Use is required.',  'paid-membership' ) . '</li>';
    }

		$guest_upload_nonce = isset( $_GET['videowhisper'] ) ? sanitize_text_field( wp_unslash( $_GET['videowhisper'] ) ) : '';
		if ( ! $guest_upload_nonce || ! wp_verify_nonce( $guest_upload_nonce, 'vw_upload' ) ) {
        $error .= '<li>' . esc_html__( 'Nonce incorrect for content upload.',  'paid-membership' ) . '</li>';
    }

	    if ( $options['uploadsIPlimit'] ?? false ) {
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- IP upload limits require an exact match against the plugin's uploader metadata.
	        $users = get_posts(
            array(
                'meta_key'     => 'ip_uploader',
                'meta_value'   => self::get_ip_address(),
                'meta_compare' => '=',
            )
	        );
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	        if ( count( $users ) >= intval( $options['uploadsIPlimit'] ) ) {
            $error .= '<li>' . esc_html__( 'Uploads per IP limit reached.',  'paid-membership' ) . ' #' . count( $users ) . '</li>';
        }
    }

    if ( !$email) $error .= '<li>Please specify an email address for this submission!</li>';

//recaptcha
if ( $options['recaptchaSite'] ?? false) {

	    if ( isset( $guest_upload_data['recaptcha_response'] ) ) {
	        if ( $guest_upload_data['recaptcha_response'] ) {
	            // Build POST request:
	            $recaptcha_response = sanitize_text_field( $guest_upload_data['recaptcha_response'] );

            // Make and decode POST request:
            // $recaptcha = file_get_contents('https://www.google.com/recaptcha/api/siteverify' . '?secret=' . $options['recaptchaSecret'] . '&response=' . $recaptcha_response);
            // $recaptchaD = json_decode($recaptcha);
            $response   = wp_remote_get( 'https://www.google.com/recaptcha/api/siteverify' . '?secret=' . $options['recaptchaSecret'] . '&response=' . $recaptcha_response );
            $body       = wp_remote_retrieve_body( $response );
            $recaptchaD = json_decode( $body );

            // Take action based on the score returned:
            if ( $recaptchaD->score >= 0.3 ) {
                // Verified
                $htmlCode .= '<!-- VideoWhisper reCAPTCHA v3 score: ' . $recaptchaD->score . '-->';

            } else {
                // Not verified - show form error
                $error .= '<li>Google reCAPTCHA v3 Failed. Score: ' . $recaptchaD->score . ' . Try again or using a different browser!</li>';
            }
        } else {
            $error .= '<li>Google reCAPTCHA v3 empty. Make sure you have JavaScript enabled or try a different browser!</li>';
        }
    } else {
        $error .= '<li>Google reCAPTCHA v3 missing. Make sure you have JavaScript enabled or try a different browser!</li>';
    }
}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The upload array is validated below and then passed to wp_handle_upload().
	$guest_file = isset( $_FILES['fileselect'] ) && is_array( $_FILES['fileselect'] ) ? $_FILES['fileselect'] : array();
	if ( empty( $guest_file['name'] ) || empty( $guest_file['tmp_name'] ) || ! is_uploaded_file( $guest_file['tmp_name'] ) ) {
		$error .= '<li>Please select a file to upload!</li>';
	}

//process upload if no error
if (!$error)
{
    $dir = sanitize_text_field( $options['uploadsPath'] );
    if ( ! file_exists( $dir ) ) {
        wp_mkdir_p( $dir );
    }
    $dir .= '/uploads';
    if ( ! file_exists( $dir ) ) {
        wp_mkdir_p( $dir );
    }
    $dir .= '/_guest';
    if ( ! file_exists( $dir ) ) {
        wp_mkdir_p( $dir );
    }

	    $filename = sanitize_file_name( $guest_file['name'] );
    $ext     = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );

	if ( ! count($extensions) ) {
		$error .=  '<li>' . 'No content type is currently supported for upload. To support uploads, enable Downloads feature to support documents and/or <a href="https://videosharevod.com">VideoShareVOD</a> / <a href="https://wordpress.org/plugins/picture-gallery/">Picture Gallery</a> plugins!' . '</li>';
	}

	if ( ! in_array( $ext , $extensions ) )  $error .= '<li>' . 'Unsupported extension: ' . esc_html( $ext . ' / ' . implode( ',', $extensions) ) . '</li>';

    if (!$error)
    {
    $newpath = $dir . self::generateName( $filename );

	    $errorUp = self::handle_upload( $guest_file, $newpath ); // handle trough wp_handle_upload()
	if ( $errorUp ) $error .= '<li>' . 'Error uploading ' . esc_html( $filename . ':' . $errorUp ) . '</li>';


    if (!$error)
    {
    //fields
	    $title = isset( $guest_upload_data['title'] ) ? sanitize_text_field( $guest_upload_data['title'] ) : '';
    if (!$title) $title = self::filename2title($filename);

	    $owner = isset( $guest_upload_data['owner'] ) ? absint( $guest_upload_data['owner'] ) : 0;
	    $category = isset( $guest_upload_data['category'] ) ? absint( $guest_upload_data['category'] ) : 0;
	    $tag = isset( $guest_upload_data['tag'] ) ? sanitize_text_field( $guest_upload_data['tag'] ) : '';

	    $gallery = isset( $guest_upload_data['gallery'] ) ? sanitize_text_field( $guest_upload_data['gallery'] ) : '';
 		// if csv sanitize as array
        if ( strpos( $gallery, ',' ) !== false ) {
            $galleries = explode( ',', $gallery );
            foreach ( $galleries as $key => $value ) {
                $galleries[ $key ] = sanitize_file_name( trim( $value ) );
            }
            $gallery = $galleries;
        }
        if ( ! $gallery ) $gallery = 'Guest';

	    $description = isset( $guest_upload_data['description'] ) ? sanitize_textarea_field( $guest_upload_data['description'] ) : '';

	//
	if ($options['userTitle'] ?? false)
		{
			$prefix = $username;
			switch ($options['userTitle'])
			{
				case 'username':
					$prefix = $username;
					break;
				case 'display_name':
						$prefix = $current_user->display_name;
						break;
				case 'user_login':
						$prefix = $current_user->user_login;
				break;
				case 'user_nicename':
					$prefix = $current_user->user_nicename;
					break;
				case '5':
					$prefix = substr($username, 0, 5);
				break;
			}
			$prefix .= ' - ';

			$title = $prefix . $title;
		}

    $postID = 0;
	$handleCode = '';

	if ( file_exists( $newpath ) ) {
		$ext = strtolower( pathinfo( $newpath, PATHINFO_EXTENSION ) );

		$handled = 0;
		$interfaceClass = esc_attr( $options['interfaceClass'] );

		//guest imports

		// VideoShareVOD plugin
		if ( class_exists( 'VWvideoShare' ) ) {
			if ( in_array( $ext, \VWvideoShare::extensions_video() ) ) {
				$handleCode .= '<div class="ui segment ' . $interfaceClass . '">' . \VWvideoShare::importFile( $newpath, $title, $userID, $gallery, $category, $tag, $description, $postID, true ) . '</div>';
				$handled = 'video';
			}
		}

		// Picture Gallery plugin
		if ( class_exists( 'VWpictureGallery' ) ) {
			if ( in_array( $ext, \VWpictureGallery::extensions_picture() ) ) {
				$handleCode .= '<div class="ui segment ' . $interfaceClass . '">' . \VWpictureGallery::importFile( $newpath, $title, $userID, $gallery, $category, $tag, $description, $postID, true ) . '</div>';
				$handled = 'picture';
			}
		}

	   // handle downloads using internal MicroPayments - Downloads feature
		if ( in_array( $ext, self::extensions_download() ) ) {
			if ( $options['downloads'] ) {
				$handleCode .= '<div class="ui segment ' . $interfaceClass . '">' . self::importFile( $newpath, $title, $userID, $gallery, $category, $tag, $description, 0, $postID, true ) . '</div>';
				$handled = 'download';
			} else {
				$error .= '<li>' . 'Downloads / documents content are disabled from plugin settings.</li>';
			}
		}

		if (!$handled) $error .= '<li>' . 'Extension not handled by current plugins, options: ' . $ext . '</li>';
	}




    if ($postID)
    {
        update_post_meta( $postID, 'ip_uploader', self::get_ip_address() );
        update_post_meta( $postID, 'email_uploader', $email );

		if ( $options['guestStatus'] )
		{
	    $post = array( 'ID' => $postID, 'post_status' => trim($options['guestStatus']) );
        wp_update_post($post);
		}

       // $link = get_edit_post_link( $postID );
        $link = get_admin_url() . 'post.php?post=' . $postID . '&action=edit&classic-editor';

	    if ($options['moderatorEmail'] ?? false) wp_mail( $options['moderatorEmail'], $options['guestSubject'] , $options['guestText'] . ' ' . $link );

        //show success message
        $htmlCode .= '<div class="ui segment">';
        $htmlCode .= ( $options['guestMessage'] ?? false ) ? $options['guestMessage'] : $handleCode . '<br>Your upload is under review.';
        $htmlCode .= '</div>';

		//handle monetization if $ownerID is available
		if ($ownerID)
		{
			$post = get_post($postID);
			if ($post)
			{

			$htmlCode .= self::contentEdit(
			$post,
			array(
				'price'            => number_format( isset( $guest_upload_data['price'] ) ? (float) $guest_upload_data['price'] : 0, 2, '.', '' ),
				'priceExpire'      => isset( $guest_upload_data['duration'] ) ? absint( $guest_upload_data['duration'] ) : 0,
				'goal_amount'      => isset( $guest_upload_data['goal_amount'] ) ? (float) $guest_upload_data['goal_amount'] : 0,
				'goal_stake'       => isset( $guest_upload_data['goal_stake'] ) ? (float) $guest_upload_data['goal_stake'] : 0,
				'goal_name'        => isset( $guest_upload_data['goal_name'] ) ? sanitize_text_field( $guest_upload_data['goal_name'] ) : '',
				'goal_description' => wp_encode_emoji( isset( $guest_upload_data['goal_description'] ) ? sanitize_textarea_field( $guest_upload_data['goal_description'] ) : '' ),
			),
			$options
		);

				update_post_meta( $postID, 'vw_donations', isset( $guest_upload_data['donations'] ) ? sanitize_key( $guest_upload_data['donations'] ) : '' );

				$subscription_tier = isset( $guest_upload_data['subscription_tier'] ) ? absint( $guest_upload_data['subscription_tier'] ) : 0;
				if ( $subscription_tier )
				{
					update_post_meta( $postID, 'vw_subscription_tier', $subscription_tier );

			}
			else
			{
				delete_post_meta( $postID, 'vw_subscription_tier' );
			}

			self::isPremium($postID); //update premium marker

			} else $error .= '<li>' .' Error: Could not find post to apply monetization options. #' . $postID . '</li>';
		}

    }
    else
    {
        $error .= '<li>' . 'Error importing (no post ID returned): ' . esc_html( $filename . " / $newpath, $title, $owner, $gallery, $category, $tag, $description ") . '</li>';
		if ($handleCode) $error .= '<li">' . $handleCode . '</li>';
    }

    }
    }
}

//end upload process
}

//upload form

if ( 'post' !== $request_method || $error != '' ) {

    $this_page = get_permalink();
    $recaptchaInput = '';
    $recaptchaCode = '';

    if ( $options['recaptchaSite'] ?? false ) {
		wp_enqueue_script( 'google-recaptcha-v3', 'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $options['recaptchaSite'] ), array(), '3.2.7', false );

        $recaptchaInput = '<input type="hidden" name="recaptcha_response" id="recaptchaResponse">';

        $recaptchaCode = '<script>
function onSubmitClick(e) {

document.getElementById("loadingMessage").style.visibility = "visible";
document.getElementById("submitButton").disabled = true;

grecaptcha.ready(function() {
  grecaptcha.execute("' . $options['recaptchaSite'] . '", {action: "register"}).then(function(token) {
  var recaptchaResponse = document.getElementById("recaptchaResponse");
  recaptchaResponse.value = token;
  console.log("VideoWhisper Upload: Google reCaptcha v3 updated", token);
  var videowhisperUploadForm = document.getElementById("videowhisperUploadForm");
  videowhisperUploadForm.submit();
  });
});
}
</script>
<noscript>JavaScript is required to use <a href="https://videowhisper.com/">VideoWhisper Picture Uploader</a>. Contact <a href="https://consult.videowhisper.com/">VideoWhisper</a> for clarifications.</noscript>
';
    } else {
        // recaptcha disabled
        $recaptchaCode.= '<script>
function onSubmitClick(e) {

document.getElementById("loadingMessage").style.visibility = "visible";
document.getElementById("submitButton").disabled = true;

console.log("VideoWhisper Upload: Google reCaptcha v3 disabled");
  var videowhisperUploadForm = document.getElementById("videowhisperUploadForm");
  videowhisperUploadForm.submit();

}
</script>
<noscript>JavaScript is required to use <a href="https://videowhisper.com/">VideoWhisper Picture Uploader</a>. Contact <a href="https://consult.videowhisper.com/">VideoWhisper</a> for clarifications.</noscript>
';
    }

        //prefill or input fields
        if ( $atts['category'] ) {
            $categories = '<input type="hidden" name="category" id="category" value="' . $atts['category'] . '"/>';
        } else {
            $categories = '<div class="field><label for="category">' . esc_html__( 'Category', 'paid-membership' ) . ' </label> ' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown+fluid&selected=' . ( isset( $guest_upload_data['category'] ) ? absint( $guest_upload_data['category'] ) : 0 ) ) . '</div>';
        }

		if ($options['userTitle'] ?? false)
		{
			$prefix = $username;
			switch ($options['userTitle'])
			{
				case 'username':
					$prefix = $username;
					break;
				case 'display_name':
					$prefix = $current_user->display_name;
					break;
				case 'user_login':
						$prefix = $current_user->user_login;
				break;
				case 'user_nicename':
					$prefix = $current_user->user_nicename;
					break;
				case '5':
					$prefix = substr($username, 0, 5);
				break;
			}
			$prefix .= ' - ';

			$title = '<div class="field><label for="title">' . esc_html__( 'Title', 'paid-membership' ) . '</label><br/><div class="ui labeled input">
			<div class="ui label">
			 ' . $prefix . '
			</div><input size="48" maxlength="64" type="text" name="title" id="title" value="' . ( isset( $guest_upload_data['title'] ) ? sanitize_text_field( $guest_upload_data['title'] ) : '' ) . '" placeholder="' . esc_html__( 'Title', 'paid-membership' ) . '" class="text-input"/></div></div>';
		}
		else
        $title = '<div class="field><label for="title">' . esc_html__( 'Title', 'paid-membership' ) . '</label> <br> <input size="48" maxlength="64" type="text" name="title" id="title" value="' . ( isset( $guest_upload_data['title'] ) ? sanitize_text_field( $guest_upload_data['title'] ) : '' ) . '" placeholder="' . esc_html__( 'Title', 'paid-membership' ) . '" class="text-input"/></div>';


        if ( $atts['gallery'] ) {
            $galleries = '<input type="hidden" name="gallery" id="gallery" value="' . $atts['gallery'] . '"/>';
        } elseif ( current_user_can( 'edit_users' ) ) {
            $galleries = '<br><label for="gallery">' . esc_html__( 'Gallery(s)', 'paid-membership' ) . '</label> <br> <input size="48" maxlength="64" type="text" name="gallery" id="gallery" value="' . $username . '" class="text-input" placeholder="' . esc_html__( 'Gallery(s)', 'paid-membership' ) . ' ('. esc_html__( 'comma separated', 'paid-membership' ) . ')"/>';
        } else {
            $galleries = '<input type="hidden" name="gallery" id="gallery" value="' . $username . '"/>';
        }

        if ( $atts['owner'] ) {
            $owners = '<input type="hidden" name="owner" id="owner" value="' . $atts['owner'] . '"/>';
        } else {
            $owners = '<input type="hidden" name="owner" id="owner" value="' . $userID . '"/>';
        }

        if ( $atts['email'] || ($userID && $useremail) ) {
            $emails = '<input type="hidden" name="email" id="email" value="' . ( $atts['email'] ? $atts['email'] : $useremail ) . '"/>';
        } else {
            $emails = '<label for="email">' . esc_html__( 'Email', 'paid-membership' ) . '</label><input input size="48" maxlength="64" type="text" name="email" id="email" value="' . ( isset( $guest_upload_data['email'] ) ? sanitize_email( $guest_upload_data['email'] ) : $useremail ) . '" placeholder="' . esc_html__( 'Email', 'paid-membership' ) . '"/> ';
        }

        if ( $atts['tag'] != '_none' ) {
            if ( $atts['tag'] ) {
                $tags = '<input type="hidden" name="tag" id="tag" value="' . $atts['tag'] . '"/>';
            } else {
                $tags = '<br><label for="tag">' . esc_html__( 'Tag(s)', 'paid-membership' ) . '</label> <br> <input size="48" maxlength="64" type="text" name="tag" id="tag" value="' . ( isset( $guest_upload_data['tag'] ) ? sanitize_text_field( $guest_upload_data['tag'] ) : '' ) . '" class="text-input" placeholder="' . esc_html__( 'Tag(s)', 'paid-membership' ) .' (' . esc_html__( 'comma separated', 'paid-membership' ) . ')"/>';
            }
        }

        if ( $atts['description'] != '_none' ) {
            if ( $atts['description'] ) {
                $descriptions = '<input type="hidden" name="description" id="description" value="' . $atts['description'] . '"/>';
            } else {
                $descriptions = '<div class="field><label for="description">' . esc_html__( 'Description', 'paid-membership' ) . '</label><textarea name="description" id="description" cols="72" rows="3" placeholder="' . esc_html__( 'Description', 'paid-membership' ) . '">' . ( isset( $guest_upload_data['description'] ) ? sanitize_textarea_field( $guest_upload_data['description'] ) : '' ) . '</textarea></div>';
            }
        }

    $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
    $iPod 	 = stripos( $user_agent, 'iPod' );
    $iPhone  = stripos( $user_agent, 'iPhone' );
    $iPad    = stripos( $user_agent, 'iPad' );
    $Android = stripos( $user_agent, 'Android' );

    if ( $iPhone || $iPad || $iPod || $Android ) {
        $mobile = true;
    } else {
        $mobile = false;
    }

        $actionURL =  wp_nonce_url( $this_page, 'vw_upload', 'videowhisper' ) ;

        $htmlCode .= '<form class="ui ' . $options['interfaceClass'] . ' form ' . $status . '" method="post" enctype="multipart/form-data" action="' .  $actionURL  . '" id="videowhisperUploadForm" name="videowhisperUploadForm">';

        if ( $error ) {
            $htmlCode .= '<div class="ui message">
    <div class="header">' . esc_html__( 'Could not submit upload', 'paid-membership' ) . ':</div>
    <ul class="list">
    ' . $error . '
    </ul>
    </div>';
        }



if ($ownerID)
{
	//monetization options code if logged in user or guest upload with ownerID
		$monetizationCode ='';

	//content price limits
		$contentMin = floatval( $options['contentMin'] );
		$contentMax = floatval( $options['contentMax'] );
		$priceRangeInfo = $contentMin . ( $contentMax ? "-$contentMax" : '+') ;

		$monetizationCode .= '<div class="ui horizontal divider">' . esc_html__( 'Monetization', 'paid-membership' ) . '</div>';

//subscription tier
		$monetizationCode     .= '<div class="field"><label for="subscription_tier">' . esc_html__( 'Subscription Tier', 'paid-membership' ) . '</label><select class="ui fluid dropdown v-select" name="subscription_tier" >
            <option value="0">' . esc_html__( 'None', 'paid-membership' ) . '</option>';
		$subscriptions = get_user_meta( $ownerID, 'vw_provider_subscriptions', true );
		if ( is_array( $subscriptions ) ) {
			foreach ( $subscriptions as $key => $subscription ) {
				$monetizationCode .= '<option value="' . esc_attr( $key ) . '">#' . esc_html( $key ) . ' ' . esc_html( $subscription['name'] ) . '</option>';
			}
		}
		$monetizationCode .= '</select>
			' . esc_html__( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . ( $options['p_videowhisper_provider_subscriptions'] ? ' <a href="' . get_permalink( $options['p_videowhisper_provider_subscriptions'] ) . '"><i class="lock icon"></i>' . esc_html__( 'Setup Subscriptions', 'paid-membership' ) . '</a>' : '' ) . '
			</div>
			<script>
jQuery(document).ready(function(){
	jQuery(".ui.dropdown:not(.multi,.fpsDropdown)").dropdown();
});
</script>';

		//price

		$monetizationCode .= '<div class="field"><label for="price">' . esc_html__( 'Sell Price', 'paid-membership' ) . '</label>
			<div class="ui right labeled input"> <input name="price" type="text" id="price" value="0" size="6" maxlength="6" /><div class="ui label">' .  esc_html( $options['currency'] )  .' [' . $priceRangeInfo . ']</div></div>'. esc_html__( 'Users need to pay this price to access this content. Set 0 for free access or by subscription. An individual price can also be configured for subscription items: If content is part of a subscription tier, client can opt to get the author subscription instead of purchasing content individually.', 'paid-membership' ) . '</div>';

		if ( in_array( $options['paid_handler'], array( 'mycred', 'micropayments' ) ) ) {
			$monetizationCode .= '<div class="field"><label for="duration">' . esc_html__( 'Access Duration', 'paid-membership' ) . '</label>
			<input name="duration" type="text" id="duration" value="0" size="6" maxlength="6" /> hours.
			' . esc_html__( 'Set 720 for 30 days, 336 for 2 weeks, 168 for 1 week, 24 for 1 day, 0 for unlimited time access (one time fee).', 'paid-membership' ) . '</div>';
		}

		//donations
		if ( $options['postTypesDonate'] ) {
			$monetizationCode .= '<div class="field"><label for="donations">' . esc_html__( 'Donations', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="donations" id="donations" onchange="showDonationOptions(this.value)"/>
			<option value="donations">' . esc_html__( 'Enabled', 'paid-membership' ) . '</option>
			<option value="disabled">' . esc_html__( 'Disabled', 'paid-membership' ) . '</option>
			<option value="goal">' . esc_html__( 'Goal', 'paid-membership' ) . '</option>
			<option value="crowdfunding" >' . esc_html__( 'Crowdfunding', 'paid-membership' ) . '</option>
			</select>' . esc_html__( 'Goal will show progress and Crowdfunding will also publicly list all funders.', 'paid-membership' ) . '</div>';

			$monetizationCode .= '<div class="field" id="goal_amount_f" style="display:none"><label for="goal_amount">' . esc_html__( 'Goal Amount', 'paid-membership' ) . '</label>
			<input name="goal_amount" type="text" id="goal_amount" value="" size="6" maxlength="6" />
			</div>';

			$monetizationCode .= '<div class="field" id="goal_name_f" style="display:none"><label for="goal_name">' . esc_html__( 'Goal Name', 'paid-membership' ) . '</label>
			<input name="goal_name" type="text" id="goal_name" value="" size="48" maxlength="128" />
			</div>';

			$monetizationCode .= '<div class="field" id="goal_description_f" style="display:none"><label for="goal_description">' . esc_html__( 'Goal Description', 'paid-membership' ) . ' </label><textarea rows="2" name="goal_description" id="goal_description" class="text-input" /></textarea></div>';

			$monetizationCode .= '<div class="field" id="goal_stake_f" style="display:none"><label for="goal_stake">' . esc_html__( 'Crowdfunding Stake', 'paid-membership' ) . ' %</label>
			<input name="goal_stake" type="text" id="goal_stake" value="" size="6" maxlength="6" />' . esc_html__( 'Crowdfunding percent for backers.', 'paid-membership' ) . '(0-100)
			</div>';

			$monetizationCode .= '<SCRIPT>function showDonationOptions(value)
			{

				if (value == "donations")
				{
					    document.getElementById("goal_amount_f").style.display =  "none";
					    document.getElementById("goal_name_f").style.display =  "none";
					    document.getElementById("goal_description_f").style.display =  "none";
					    document.getElementById("goal_stake_f").style.display =  "none";

				}

				if (value == "disabled")
				{
				   		document.getElementById("goal_amount_f").style.display =  "none";
					    document.getElementById("goal_name_f").style.display =  "none";
					    document.getElementById("goal_description_f").style.display =  "none";
					    document.getElementById("goal_stake_f").style.display =  "none";
				}

				if (value == "goal")
				{
				    	document.getElementById("goal_amount_f").style.display =  "block";
					    document.getElementById("goal_name_f").style.display =  "block";
					    document.getElementById("goal_description_f").style.display =  "block";
					    document.getElementById("goal_stake_f").style.display =  "none";
				}

				if (value == "crowdfunding")
				{
				    	document.getElementById("goal_amount_f").style.display =  "block";
					    document.getElementById("goal_name_f").style.display =  "block";
					    document.getElementById("goal_description_f").style.display =  "block";
					    document.getElementById("goal_stake_f").style.display =  "block";
				}
			}
			</SCRIPT>';
		}
	}



    //    $htmlCode .= '<fieldset>';


	if (count($extensions)) $extensionInfo = esc_html__( 'Supported file types', 'paid-membership' ) . ': ' . implode(", ", $extensions);
	else $extensionInfo = 'Error: No file types are supported for upload. Administrator should enable Downloads feature to support documents and/or <a href="https://videosharevod.com">VideoShareVOD</a> / <a href="https://wordpress.org/plugins/picture-gallery/">Picture Gallery</a> plugins!';

	$htmlCode .= '<div class="ui horizontal divider">' . esc_html__( 'File', 'paid-membership' ) . '</div>';

	$htmlCode .= '<div class="field"> <label for="fileselect">' . esc_html__( 'File to upload', 'paid-membership' ) . '</label><input class="ui button" type="file" id="fileselect" name="fileselect" $mobiles /><br><small>' . $extensionInfo . '</small></div>';

	$htmlCode .= '<div class="ui horizontal divider">' . esc_html__( 'Details', 'paid-membership' ) . '</div>';

// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Form uses pre-escaped fragments.
$htmlCode .= <<<HTMLCODE
        $title
        $categories
        $galleries
        $tags
        $descriptions
        $owners
        $emails
        $monetizationCode
        </fieldset>
        HTMLCODE;

		$htmlCode .= '<div class="ui horizontal divider">' . esc_html__( 'Upload', 'paid-membership' ) . '</div>';

         $htmlCode .= '<div class="field">
         <div class="ui toggle checkbox">
           <input type="checkbox" name="terms" ' . ( isset( $terms ) && $terms ? 'checked' : '' ) . ' tabindex="0" class="hidden">
           <label>' . esc_html__( 'I accept the Terms of Use', 'paid-membership' ) . ' </label>
         </div>
         <a class="ui tiny button" target="terms" href="' . $atts['terms'] . '"> <i class="clipboard list icon"></i> ' . esc_html__( 'Review', 'paid-membership' ) . '</a>
       </div>';

	     $htmlCode .= $recaptchaInput;

		 $htmlCode .=  '<div id="loadingMessage" class="field" style="visibility:hidden;"><i class="spinner loading icon"></i>' . esc_html__( 'Uploading. Please wait...', 'paid-membership' ) . '</div>';

         $htmlCode .= '<div class="field">
         <input type="button" id="submitButton" name="submitButton" onclick="onSubmitClick()" class="ui submit button" value="' . esc_html__( 'Upload', 'paid-membership' ) . '" />
         </div>';

         //end form
         $htmlCode .= '</div>';

       // $htmlCode .= '</fieldset>';

       //terms checkbox
       $htmlCode .= '</form> <script>
			jQuery(document).ready(function(){
jQuery(".ui.checkbox").checkbox();
});
			</script>';

        $htmlCode .= $recaptchaCode;
     }

        //$htmlCode .= '<style type="text/css">' . html_entity_decode( stripslashes( $options['customCSS'] ) ) . '</style>';

        return $htmlCode;

    }


	static function videowhisper_content_upload( $atts ) {

		$options = self::getOptions();
		$assets_page_id = absint( $options['p_videowhisper_content_seller'] ?? 0 );
		$subscriptions_page_id = absint( $options['p_videowhisper_provider_subscriptions'] ?? 0 );
		$tags = '';
		$descriptions = '';

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'Login is required to upload content!', 'paid-membership' ) . '</div>';
		}

		$current_user = wp_get_current_user();
		if (! self::rolesUser( $options['rolesSeller'], $current_user ) ) return 'Seller features not enabled for your role!';

		$userName     = sanitize_text_field( $options['userName'] );
		if ( ! $userName ) {
			$userName = 'user_nicename';
		}
		$username = $current_user->$userName;

		if ( ! self::hasPriviledge( $options['shareList'] ) ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'You do not have permissions to share content!', 'paid-membership' ) . '</div>';
		}

		$upload_form_data = wp_unslash( $_POST );

		$atts = shortcode_atts(
			array(
				'multi_select'    => '1',
				'category'    => '',
				'playlist'    => '',
				'owner'       => '',
				'tag'         => '',
				'description' => '',
				'picture'     => '',
			),
			$atts,
			'videowhisper_content_upload'
		);

		$multi_selection = 'true';
		if ( !$atts['multi_select'] || $atts['multi_select'] == '0' ) $multi_selection = 'false';

		self::enqueueUI();

		// plupload + jquery ui  widget
		wp_enqueue_script( 'jquery' );
		wp_enqueue_script( 'jquery-ui-core' );
		wp_enqueue_script( 'jquery-ui-button' );
		wp_enqueue_script( 'jquery-ui-progressbar' );
		wp_enqueue_script( 'jquery-ui-widget' );
		wp_enqueue_script( 'plupload' );

		wp_enqueue_style( 'jquery-ui-css', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui/jquery-ui.min.css', array(), '3.2.7' );
		wp_enqueue_style( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/css/jquery.ui.plupload.css', array(), '3.2.7' );
		wp_enqueue_script( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/jquery.ui.plupload.min.js', array( 'plupload' ), '3.2.7', true );

		if ( $atts['category'] ) {
			$categories = '<input type="hidden" name="category" id="category" value="' . esc_attr( $atts['category'] ) . '"/>';
		} else {
			$categories = '<div class="field"><label for="category">' . esc_html__( 'Category', 'paid-membership' ) . ' </label>' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown' ) . '</div>';
		}

		if ( $atts['playlist'] ) {
			$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'List', 'paid-membership' ) . ' </label>' . esc_html( $atts['playlist'] ) . '<input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $atts['playlist'] ) . '"/></div>';
		} elseif ( current_user_can( 'edit_users' ) ) {
			$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'List(s)', 'paid-membership' ) . ': </label> <input size="48" maxlength="64" type="text" name="playlist" id="playlist" value="' . esc_attr( $username ) . '" class="text-input" placehoder="(comma separated)"/> ';
		} else {
			$playlists = '<div class="field"><label for="playlist">' . esc_html__( 'List', 'paid-membership' ) . ' </label> ' . esc_html( $username ) . ' <input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $username ) . '"/></div> ';
		}

		if ( $atts['owner'] ) {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $atts['owner'] ) . '"/>';
		} else {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . intval( $current_user->ID ) . '"/>';
		}

		if ( $atts['tag'] != '_none' ) {
			if ( $atts['tag'] ) {
				$tags = '<div class="field"><label for="playlist">' . esc_html__( 'Tags', 'paid-membership' ) . ' </label>' . esc_html( $atts['tag'] ) . '<input type="hidden" name="tag" id="tag" value="' . esc_attr( $atts['tag'] ) . '"/></div>';
			} else {
				$tags = '<div class="field"><label for="tag">' . esc_html__( 'Tag(s)', 'paid-membership' ) . ' </label><input size="48" maxlength="64" type="text" name="tag" id="tag" value="" class="text-input" placeholder="comma separated tags, for all files that will be uploaded"/></div>';
			}
		}

		if ( $atts['description'] != '_none' ) {
			if ( $atts['description'] ) {
				$descriptions = '<div class="field"><label for="description">' . esc_html__( 'Description', 'paid-membership' ) . ' </label>' . esc_attr( $atts['description'] ) . '<input type="hidden" name="description" id="description" value="' . esc_attr( $atts['description'] ) . '"/></div>';
			} else {
				$descriptions = '<div class="field"><label for="description">' . esc_html__( 'Description', 'paid-membership' ) . ' </label><textarea rows="2" name="description" id="description" class="text-input" placeholder="description, for all files that will be uploaded"/></textarea></div>';
			}
		}

		if ( $atts['picture'] != '_none' ) {
			if ( $atts['picture'] ) {
				$pictures = '<input type="hidden" name="picture" id="picture" value="' . esc_attr( $atts['picture'] ) . '"/>';
			} else {
				$pictures = '<div class="field"><label for="picture">' . esc_html__( 'Default Picture', 'paid-membership' ) . ' </label> ' . self::pictureDropdown( $current_user->ID, 0 ) . esc_html__( 'A previously uploaded picture can be associated to document uploads. Most content types like videos, pictures have own thumbnails.', 'paid-membership' ) . ' </div>';
			}
		} else {
			$pictures = '<input type="hidden" name="picture" id="picture" value="0"/>';
		}


//monetization
		$monetizationCode ='';

	//content price limits
		$contentMin = floatval( $options['contentMin'] );
		$contentMax = floatval( $options['contentMax'] );
		$priceRangeInfo = $contentMin . ( $contentMax ? "-$contentMax" : '+') ;

		$monetizationCode .= '<div class="ui horizontal divider">' . esc_html__( 'Monetization', 'paid-membership' ) . '</div>';

//subscription tier
		$monetizationCode     .= '<div class="field"><label for="subscription_tier">' . esc_html__( 'Subscription Tier', 'paid-membership' ) . '</label><select class="ui fluid dropdown v-select" name="subscription_tier" >
            <option value="0">' . esc_html__( 'None', 'paid-membership' ) . '</option>';
		$subscriptions = get_user_meta( $current_user->ID, 'vw_provider_subscriptions', true );
		if ( is_array( $subscriptions ) ) {
			foreach ( $subscriptions as $key => $subscription ) {
				$monetizationCode .= '<option value="' . esc_attr( $key ) . '">#' . esc_html( $key ) . ' ' . esc_html( $subscription['name'] ) . '</option>';
			}
		}
		$monetizationCode .= '</select>
			' . esc_html__( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . ( $subscriptions_page_id ? ' <a href="' . esc_url( get_permalink( $subscriptions_page_id ) ) . '"><i class="lock icon"></i>' . esc_html__( 'Setup Subscriptions', 'paid-membership' ) . '</a>' : '' ) . '
			</div>
			<script>
jQuery(document).ready(function(){
	jQuery(".ui.dropdown:not(.multi,.fpsDropdown)").dropdown();
});
</script>';

		//price

		$monetizationCode .= '<div class="field"><label for="price">' . esc_html__( 'Sell Price', 'paid-membership' ) . '</label>
			<div class="ui right labeled input"> <input name="price" type="text" id="price" value="0" size="6" maxlength="6" /><div class="ui label">' .  esc_html( $options['currency'] )  .' [' . $priceRangeInfo . ']</div></div>'. esc_html__( 'Users need to pay this price to access this content. Set 0 for free access or by subscription. An individual price can also be configured for subscription items: If content is part of a subscription tier, client can opt to get the author subscription instead of purchasing content individually.', 'paid-membership' ) . '</div>';

		if ( in_array( $options['paid_handler'], array( 'mycred', 'micropayments' ) ) ) {
			$monetizationCode .= '<div class="field"><label for="duration">' . esc_html__( 'Access Duration', 'paid-membership' ) . '</label>
			<input name="duration" type="text" id="duration" value="0" size="6" maxlength="6" /> hours.
			' . esc_html__( 'Set 720 for 30 days, 336 for 2 weeks, 168 for 1 week, 24 for 1 day, 0 for unlimited time access (one time fee).', 'paid-membership' ) . '</div>';
		}

		//donations
		if ( $options['postTypesDonate'] ) {
			$monetizationCode .= '<div class="field"><label for="donations">' . esc_html__( 'Donations', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="donations" id="donations" onchange="showDonationOptions(this.value)"/>
			<option value="donations">' . esc_html__( 'Enabled', 'paid-membership' ) . '</option>
			<option value="disabled">' . esc_html__( 'Disabled', 'paid-membership' ) . '</option>
			<option value="goal">' . esc_html__( 'Goal', 'paid-membership' ) . '</option>
			<option value="crowdfunding" >' . esc_html__( 'Crowdfunding', 'paid-membership' ) . '</option>
			</select>' . esc_html__( 'Goal will show progress and Crowdfunding will also publicly list all funders.', 'paid-membership' ) . '</div>';

			$monetizationCode .= '<div class="field" id="goal_amount_f" style="display:none"><label for="goal_amount">' . esc_html__( 'Goal Amount', 'paid-membership' ) . '</label>
			<input name="goal_amount" type="text" id="goal_amount" value="" size="6" maxlength="6" />
			</div>';

			$monetizationCode .= '<div class="field" id="goal_name_f" style="display:none"><label for="goal_name">' . esc_html__( 'Goal Name', 'paid-membership' ) . '</label>
			<input name="goal_name" type="text" id="goal_name" value="" size="48" maxlength="128" />
			</div>';

			$monetizationCode .= '<div class="field" id="goal_description_f" style="display:none"><label for="goal_description">' . esc_html__( 'Goal Description', 'paid-membership' ) . ' </label><textarea rows="2" name="goal_description" id="goal_description" class="text-input" /></textarea></div>';

			$monetizationCode .= '<div class="field" id="goal_stake_f" style="display:none"><label for="goal_stake">' . esc_html__( 'Crowdfunding Stake', 'paid-membership' ) . ' %</label>
			<input name="goal_stake" type="text" id="goal_stake" value="" size="6" maxlength="6" />' . esc_html__( 'Crowdfunding percent for backers.', 'paid-membership' ) . '(0-100)
			</div>';

			$monetizationCode .= '<SCRIPT>function showDonationOptions(value)
			{

				if (value == "donations")
				{
					    document.getElementById("goal_amount_f").style.display =  "none";
					    document.getElementById("goal_name_f").style.display =  "none";
					    document.getElementById("goal_description_f").style.display =  "none";
					    document.getElementById("goal_stake_f").style.display =  "none";

				}

				if (value == "disabled")
				{
				   		document.getElementById("goal_amount_f").style.display =  "none";
					    document.getElementById("goal_name_f").style.display =  "none";
					    document.getElementById("goal_description_f").style.display =  "none";
					    document.getElementById("goal_stake_f").style.display =  "none";
				}

				if (value == "goal")
				{
				    	document.getElementById("goal_amount_f").style.display =  "block";
					    document.getElementById("goal_name_f").style.display =  "block";
					    document.getElementById("goal_description_f").style.display =  "block";
					    document.getElementById("goal_stake_f").style.display =  "none";
				}

				if (value == "crowdfunding")
				{
				    	document.getElementById("goal_amount_f").style.display =  "block";
					    document.getElementById("goal_name_f").style.display =  "block";
					    document.getElementById("goal_description_f").style.display =  "block";
					    document.getElementById("goal_stake_f").style.display =  "block";
				}
			}
			</SCRIPT>';
		}


		$htmlCode       = '';
		$interfaceClass = esc_attr( $options['interfaceClass'] );

		$upload_nonce = isset( $upload_form_data['vwpm_content_upload_nonce'] ) ? sanitize_text_field( $upload_form_data['vwpm_content_upload_nonce'] ) : '';
		if ( isset( $upload_form_data['upload'] ) && 'VideoWhisper' === sanitize_text_field( $upload_form_data['upload'] ) && wp_verify_nonce( $upload_nonce, 'vwpm_content_upload' ) ) {
			$htmlCode .= '<div class ="ui message"> ' . esc_html__( 'Submission Results', 'paid-membership' ) . ':';

			$category_id = isset( $upload_form_data['category'] ) ? absint( $upload_form_data['category'] ) : 0;
			$owner_id    = isset( $upload_form_data['owner'] ) ? absint( $upload_form_data['owner'] ) : get_current_user_id();
			$description = wp_encode_emoji( isset( $upload_form_data['description'] ) ? sanitize_textarea_field( $upload_form_data['description'] ) : '' );
			$picture     = isset( $upload_form_data['picture'] ) ? absint( $upload_form_data['picture'] ) : 0;

			// if csv sanitize as array
			$playlist = isset( $upload_form_data['playlist'] ) ? sanitize_text_field( $upload_form_data['playlist'] ) : '';
			if ( strpos( $playlist, ',' ) !== false ) {
				$playlists = explode( ',', $playlist );
				foreach ( $playlists as $key => $value ) {
					$playlists[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$playlist = $playlists;
			}

			$tag = isset( $upload_form_data['tag'] ) ? sanitize_text_field( $upload_form_data['tag'] ) : '';
			if ( strpos( $tag, ',' ) !== false ) {
				$tags = explode( ',', $tag );
				foreach ( $tags as $key => $value ) {
					$tags[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$tag = $tags;
			} else {
				$tag = sanitize_file_name( trim( $tag ) );
			}

			// checks
			if ( $owner_id && ! current_user_can( 'edit_users' ) && $owner_id != $current_user->ID ) {
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . esc_html__( 'Only admin can upload for other users!', 'paid-membership' ) . '</div>';
			}
			if ( ! $owner_id ) {
				$owner_id = $current_user->ID;
			}
			$owner = $owner_id;

			if ( ! $playlist ) {
				$playlist = $current_user->user_nicename;
			}

			$uploader_count = isset( $upload_form_data['uploader_count'] ) ? absint( $upload_form_data['uploader_count'] ) : 0;
			// $htmlCode .= '<br>Files: ' . $uploader_count;

			$targetDir = self::plupload_directory( $options );
			if ( ! $targetDir ) {
				return '<p>' . esc_html__( 'Unable to prepare the upload directory.', 'paid-membership' ) . '</p>';
			}
			$targetDir .= '/';
			if ( ! file_exists( $options['uploadsPath'] ) ) {
				wp_mkdir_p( $options['uploadsPath'] );
			}
			if ( ! file_exists( $targetDir ) ) {
				wp_mkdir_p( $targetDir );
			}

			if ( $uploader_count > 0 ) {
				for ( $i = 0; $i < $uploader_count; $i++ ) {
					$name_key   = 'uploader_' . $i . '_name';
					$name   = isset( $upload_form_data[ $name_key ] ) ? sanitize_file_name( $upload_form_data[ $name_key ] ) : '';
					if ( ! $name ) {
						continue;
					}

						$name_parts = explode( '.', $name );
						$el         = array_shift( $name_parts );
					$title = self::filename2title($el);

					$path = $targetDir . $name;

					if ( is_file( $path ) && ! is_link( $path ) ) {
						$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );

						$post_id = 0;

						$handled = 0;

						// VideoShareVOD plugin
						if ( class_exists( 'VWvideoShare' ) ) {
							if ( in_array( $ext, \VWvideoShare::extensions_video() ) ) {
								$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . \VWvideoShare::importFile( $path, $title, $owner_id, $playlist, $category_id, $tag, $description, $post_id ) . '</div>';
								$handled = 'video';
							}
						}

						// Picture Gallery plugin
						if ( class_exists( 'VWpictureGallery' ) ) {
							if ( in_array( $ext, \VWpictureGallery::extensions_picture() ) ) {
								$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . \VWpictureGallery::importFile( $path, $title, $owner_id, $playlist, $category_id, $tag, $description, $post_id ) . '</div>';
								$handled = 'picture';
							}
						}

					   // handle downloads using internal MicroPayments - Downloads feature
						if ( in_array( $ext, self::extensions_download() ) ) {
							if ( $options['downloads'] ) {
								$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . self::importFile( $path, $title, $owner, $playlist, $category_id, $tag, $description, $picture, $post_id ) . '</div>';
								$handled = 'download';
							} else {
								$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Downloads are disabled from plugin settings. </div>';
							}
						}

						if (!$handled) $htmlCode .= 'Error: Extension not handled: ' . $ext;


						if ($post_id)
						{
							$post = get_post($post_id);
							if ($post)
							{

							$htmlCode .= self::contentEdit(
							$post,
							array(
								'price'            => number_format( isset( $upload_form_data['price'] ) ? (float) $upload_form_data['price'] : 0, 2, '.', '' ),
								'priceExpire'      => isset( $upload_form_data['duration'] ) ? absint( $upload_form_data['duration'] ) : 0,
								'goal_amount'      => isset( $upload_form_data['goal_amount'] ) ? (float) $upload_form_data['goal_amount'] : 0,
								'goal_stake'       => isset( $upload_form_data['goal_stake'] ) ? (float) $upload_form_data['goal_stake'] : 0,
								'goal_name'        => isset( $upload_form_data['goal_name'] ) ? sanitize_text_field( $upload_form_data['goal_name'] ) : '',
								'goal_description' => wp_encode_emoji( isset( $upload_form_data['goal_description'] ) ? sanitize_textarea_field( $upload_form_data['goal_description'] ) : '' ),
							),
							$options
						);

							update_post_meta( $post_id, 'vw_donations', isset( $upload_form_data['donations'] ) ? sanitize_key( $upload_form_data['donations'] ) : '' );

							$subscription_tier = isset( $upload_form_data['subscription_tier'] ) ? absint( $upload_form_data['subscription_tier'] ) : 0;
							if ( $subscription_tier )
							{
								update_post_meta( $post_id, 'vw_subscription_tier', $subscription_tier );

							}
							else
							{
								delete_post_meta( $post_id, 'vw_subscription_tier' );
							}

							self::isPremium($post_id); //update premium marker

							} else $htmlCode .= ' Error: Could not find post #' . $post_id ;

						} else ' Error: No post id for item #' . $i;


					} else {
						$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Missing upload: ' . $name . ' Upload can fail due to restricted filename (like extra dots or special characters), unsupported extension, incorrect upload path configuration or folder permissions, web hosting upload restrictions or upload timeout.</div>';
					}
				}
			} else {
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'No uploads received with form submission: uploader_count=0 . Try using Start Upload button from widget or a different browser.' . '</div>';

				foreach ( $upload_form_data as $name => $value ) {
					$htmlCode .= '<br> - ' . esc_html( $name ) . ' = ';
					$htmlCode .= nl2br( esc_html( is_scalar( $value ) ? $value : wp_json_encode( $value ) ) );
				}
			}

			if ( $assets_page_id ) {
				$htmlCode .= '<p> ' . ' <a class="ui label small" href="' . esc_url( get_permalink( $assets_page_id ) ) . '"><i class="boxes icon"></i>' . esc_html__( 'My Assets', 'paid-membership' ) . '</a> ' . esc_html__( 'Details for each item can be later edited individually from assets page.', 'paid-membership' ) . '</p>';
			}

			$htmlCode .= '</div><h4 class="ui header">Add more:</H4>';
		}

		// file types support
		$extensions = array();

		$mime_types = '';

		if ( class_exists( 'VWvideoShare' ) ) {
			$mime_types .= ( $mime_types ? ', ' : '' ) . '{title : "Videos", extensions : "' . implode( ',', \VWvideoShare::extensions_video() ) . '"}';
			$extensions = array_merge( $extensions, \VWvideoShare::extensions_video() );
		}

		if ( class_exists( 'VWpictureGallery' ) ) {
			$mime_types .= ( $mime_types ? ', ' : '' ) . '{title : "Pictures", extensions : "' . implode( ',', \VWpictureGallery::extensions_picture() ) . '"}';
			$extensions = array_merge( $extensions, \VWpictureGallery::extensions_picture() );
		}

		if ( $options['downloads'] ) {
			$mime_types .= ( $mime_types ? ', ' : '' ) . '{title : "Documents", extensions : "' . implode( ',', self::extensions_download() ) . '"}';
			$extensions = array_merge( $extensions, self::extensions_download() );

		}

		if ( ! $mime_types ) {
			return $htmlCode . '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'No content type is currently supported for upload. To support uploads, enable Downloads feature and/or <a href="https://videosharevod.com">VideoShareVOD</a> / <a href="https://wordpress.org/plugins/picture-gallery/">Picture Gallery</a> plugins!' . '</div>';
		}

		$ajaxurl = add_query_arg( array( 'action' => 'vwpm_plupload', '_wpnonce' => wp_create_nonce( 'vwpm_content_upload' ) ), admin_url( 'admin-ajax.php' ) );
		$upload_nonce_field = wp_nonce_field( 'vwpm_content_upload', 'vwpm_content_upload_nonce', true, false );

		$thisPage = esc_url( self::getCurrentURLfull() );
		$info = '';

		if ( $assets_page_id ) {
			$info = '<p> ' . ' <a class="ui label small" href="' . esc_url( get_permalink( $assets_page_id ) ) . '"><i class="boxes icon"></i>' . esc_html__( 'My Assets', 'paid-membership' ) . '</a> ' . esc_html__( 'Details for each item can be later edited individually from assets page.', 'paid-membership' ) . '</p>';
		}

		$t_files   = esc_html__( 'Add Files', 'paid-membership' );
		$t_details = esc_html__( 'Add Common Details', 'paid-membership' );
		$t_submit  = esc_html__( 'Save Content', 'paid-membership' );
		$t_extensions = esc_html__( 'Supported file types', 'paid-membership' ) . ': ' . implode(", ", $extensions);


		// phpcs:ignore PluginCheck.CodeAnalysis.Heredoc.NotAllowed -- Uploader uses pre-escaped fragments.
		$htmlCode .= <<<HTMLCODE
<form class="ui $interfaceClass form" id="uploaderForm" method="post" action="$thisPage">
	$upload_nonce_field
<h4 class="ui header"><i class="file video icon"></i> 1. $t_files</H4>
	<div id="uploader">
		<p>PLupload could not be loaded or your browser doesn't have Flash, Silverlight or HTML5 support.</p>
	</div>
<small>$t_extensions</small>
<h4 class="ui header"><i class="list icon"></i> 2. $t_details</H4>

<fieldset>
$info
$categories
$playlists
$tags
$descriptions
$owners
$pictures
$monetizationCode
</fieldset>



<h4 class="ui header"><i class="save icon"></i> 3. $t_submit</H4>
<input type="hidden" id="upload" name="upload" value="VideoWhisper" />

<input class="ui button primary" type="submit" value="$t_submit" />

</form>

<script type="text/javascript">
// Initialize the widget when the DOM is ready
jQuery(function() {
	jQuery("#uploader").plupload({

		// General settings
		runtimes : 'html5,flash,silverlight,html4',
		url : '$ajaxurl',
		multi_selection: $multi_selection,

		// User can upload no more then 20 files in one go (sets multiple_queues to false)
		max_file_count: 20,

		chunk_size: '1mb',
		max_retries: 5,

		filters : {
			// Maximum file size
			max_file_size : '6000mb',

			// Specify what files to browse for
			mime_types: [
				$mime_types
			],
			prevent_duplicates: true
		},

		// Rename files by clicking on their titles
		rename: true,

		// Sort files
		sortable: true,

		// Enable ability to drag'n'drop files onto the widget (currently only HTML5 supports that)
		dragdrop: true,

		// Views to activate
		views: {
			list: true,
			thumbs: true, // Show thumbs
			active: 'thumbs'
		},

	});


//	$('#uploader').plupload('notify', 'info', "This might be obvious, but you need to click 'Add Files' to add some files.");


jQuery('#uploader').on('error', function(event, args) {
			jQuery('#uploader').plupload('notify', 'error', args.error.message);
			//console.log(args, event);
							});

//	$('#uploader').plupload.ua = navigator.userAgent;

	// Handle the case when form was submitted before uploading has finished
	jQuery('#uploaderForm').submit(function(e) {

		// Files in queue upload them first
		if (jQuery('#uploader').plupload('getFiles').length > 0) {

			// When all files are uploaded submit form
			jQuery('#uploader').on('complete', function() {
				console.log('Plupload Complete. Submitting form ...');

				jQuery('#uploaderForm')[0].submit();
			});

			jQuery('#uploader').plupload('start');
			console.log('Uploading files ...');

		} else {
			alert("You must have at least one file in the queue.");
		}

		e.preventDefault();

		return false; // Keep the form from submitting
	});
});
</script>

HTMLCODE;


 // shout

 	 if ( $assets_page_id ) {
		 $htmlCode .= '<hr><a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . esc_html__( 'My Digital Content Assets', 'paid-membership' ) . '" href="' . esc_url( get_permalink( $assets_page_id ) ) . '"><i class="boxes icon"></i>' . esc_html__( 'My Assets', 'paid-membership' ) . '</a>';
	 }

	 if ( $assets_page_id && class_exists( '\PeepSoActivity' ) ) {
		 $htmlCode .= '<a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . esc_html__( 'PeepSo', 'paid-membership' ) . '" href="' . esc_url( add_query_arg( 'peepsoID', -1, get_permalink( $assets_page_id ) ) ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Post Update', 'paid-membership' ) . '</a>';
	 }
	 if ( $assets_page_id && function_exists( 'bp_activity_add' ) ) {
		 $htmlCode .= '<a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . esc_html__( 'Share available content to activity feed', 'paid-membership' ) . '" href="' . esc_url( add_query_arg( 'bpID', -1, get_permalink( $assets_page_id ) ) ) . '"><i class="bullhorn icon"></i> ' . esc_html__( 'Share Content', 'paid-membership' ) . '</a>';
	 }


	 if ( $options['p_videowhisper_provider_record'] ?? false ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . get_permalink( $options['p_videowhisper_provider_record'] ) . '"><i class="video icon"></i>' . esc_html__( 'Record', 'paid-membership' ) . '</a>';
	 }

	 if ( $subscriptions_page_id ?? false ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . esc_url( get_permalink( $subscriptions_page_id ) ) . '"><i class="lock icon"></i>' . esc_html__( 'Setup Subscriptions', 'paid-membership' ) . '</a>';
	 }

	 $htmlCode .= self::poweredBy();
	 $htmlCode .= '<!--videowhisper_content_upload:end-->';

		return $htmlCode;
	}


	// ajax handler for plupload
	static function vwpm_plupload() {

		$options = get_option( 'VWpaidMembershipOptions' );
		$plupload_request = wp_unslash( $_REQUEST );
		$request_method   = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- AJAX nonce is verified above and the upload array is validated before its temporary file is read.
		$plupload_file = isset( $_FILES['file'] ) && is_array( $_FILES['file'] ) ? $_FILES['file'] : array();

		// Make sure file is not cached (as it happens for example on iOS devices)
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s' ) . ' GMT' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		header( 'Cache-Control: post-check=0, pre-check=0', false );
		header( 'Pragma: no-cache' );

		// Support CORS
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method' );
		header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE' );
		header( 'Allow: GET, POST, OPTIONS, PUT, DELETE' );

		// other CORS headers if any...
		if ( 'options' === $request_method ) {
			exit; // finish preflight CORS requests here
		}

		if ( ! is_user_logged_in() ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 201, "message": "User login required for upload."}, "id" : "id"}' );
			exit;
		}

		$upload_nonce = isset( $plupload_request['_wpnonce'] ) ? sanitize_text_field( $plupload_request['_wpnonce'] ) : '';
		if ( ! $upload_nonce || ! wp_verify_nonce( $upload_nonce, 'vwpm_content_upload' ) ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 202, "message": "Security check failed."}, "id" : "id"}' );
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! self::hasPriviledge( $options['shareList'] ?? '' ) || ! self::rolesUser( $options['rolesSeller'] ?? '', wp_get_current_user() ) ) {
			wp_send_json_error( array( 'message' => 'Upload access denied.' ), 403 );
		}

		// Settings
		$targetDir = self::plupload_directory( $options );
		if ( ! $targetDir ) {
			wp_send_json_error( array( 'message' => 'Unable to prepare the upload directory.' ), 500 );
		}
		// $targetDir = 'uploads';
		$cleanupTargetDir = true; // Remove old files
		$maxFileAge       = 6 * 3600; // Temp file age in seconds 6h

		// Create target dir
		if ( ! file_exists( $options['uploadsPath'] ) ) {
			wp_mkdir_p( $options['uploadsPath'] );
		}

		if ( ! file_exists( $options['uploadsPath'] ) ) {
			wp_mkdir_p( $options['uploadsPath'] );
		}

		if ( ! file_exists( $targetDir ) ) {
			wp_mkdir_p( $targetDir );
		}

		// Get a file name
		if ( isset( $plupload_request['name'] ) ) {
			$fileName = sanitize_file_name( $plupload_request['name'] );
		} elseif ( ! empty( $plupload_file['name'] ) ) {
			$fileName = sanitize_file_name( $plupload_file['name'] );
		} else {
			$fileName = uniqid( 'file_' );
		}

		// double check extension server side
		$ext = strtolower( pathinfo( $fileName, PATHINFO_EXTENSION ) );

		$extensions = array();
		if ( $options['downloads'] ) {
			$extensions = array_merge( $extensions, self::extensions_download() );
		}
		if ( class_exists( 'VWvideoShare' ) ) {
			$extensions = array_merge( $extensions, \VWvideoShare::extensions_video() );
		}
		if ( class_exists( 'VWpictureGallery' ) ) {
			$extensions = array_merge( $extensions, \VWpictureGallery::extensions_picture() );
		}

		if ( ! in_array( $ext, $extensions ) ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 203, "message": "File extension is not supported. (' . esc_html( $ext ) . '/' . esc_html( implode( ',', $extensions ) ) . ' )"}, "id" : "id"}' );
			exit;
		}

		$filePath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
		if ( is_link( $filePath ) || is_link( $filePath . '.part' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid upload path.' ), 400 );
		}

		// Chunking might be enabled
		$chunk  = isset( $plupload_request['chunk'] ) ? absint( $plupload_request['chunk'] ) : 0;
		$chunks = isset( $plupload_request['chunks'] ) ? absint( $plupload_request['chunks'] ) : 0;

		// Remove old temp files
		if ( $cleanupTargetDir ) {
			if ( ! is_dir( $targetDir ) || ! $dir = opendir( $targetDir ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 100, "message": "Failed to open temp directory. ' . esc_html( $targetDir ) . '"}, "id" : "id"}' );
			}

			while ( ( $file = readdir( $dir ) ) !== false ) {
				$tmpfilePath = $targetDir . DIRECTORY_SEPARATOR . $file;

				// If temp file is current file proceed to the next
				if ( $tmpfilePath == "{$filePath}.part" ) {
					continue;
				}

				// Remove temp file if it is older than the max age and is not the current file
				if ( preg_match( '/\.part$/', $file ) && ( filemtime( $tmpfilePath ) < time() - $maxFileAge ) ) {
						self::delete_file( $tmpfilePath );
				}
			}
			closedir( $dir );
		}

			// WordPress' filesystem API has no streaming append/read methods. This
			// bounded chunk loop keeps uploads memory-safe after validating the path.
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.WP.AlternativeFunctions.file_system_operations_fread,WordPress.WP.AlternativeFunctions.file_system_operations_fwrite,WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			// Open temp file
		if ( ! $out = @fopen( "{$filePath}.part", $chunks ? 'ab' : 'wb' ) ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 102, "message": "Failed to open output stream."}, "id" : "id"}' );
		}

		if ( ! empty( $plupload_file ) ) {
			if ( ! isset( $plupload_file['error'], $plupload_file['tmp_name'] ) || $plupload_file['error'] || ! is_uploaded_file( $plupload_file['tmp_name'] ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 103, "message": "Failed to move uploaded file."}, "id" : "id"}' );
			}

			// Read binary input stream and append it to temp file
			if ( ! $in = @fopen( $plupload_file['tmp_name'], 'rb' ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Failed to open input stream."}, "id" : "id"}' );
			}
		} else {
			if ( ! $in = @fopen( 'php://input', 'rb' ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Failed to open input stream."}, "id" : "id"}' );
			}
		}

		while ( $buff = fread( $in, 4096 ) ) {
			fwrite( $out, $buff );
		}

		@fclose( $out );
			@fclose( $in );
			// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.WP.AlternativeFunctions.file_system_operations_fread,WordPress.WP.AlternativeFunctions.file_system_operations_fwrite,WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		// Check if file has been uploaded
		if ( ! $chunks || $chunk == $chunks - 1 ) {
			// Strip the temp .part suffix off
				self::filesystem_move( "{$filePath}.part", $filePath );
			// completed
		}

		// Return Success JSON-RPC response
		die( '{"jsonrpc" : "2.0", "result" : null, "id" : "id"}' );
	}


	static function videowhisper_content( $atts ) {

		//list content purchased by user, by MicroPayments and/or WooCommerce products
		self::enqueueUI();

		// checks
		if ( ! is_user_logged_in() ) {
			return 'Only registered users can own content!' . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';
		}

		$options      = get_option( 'VWpaidMembershipOptions' );

		$htmlCode = '';
		$current_user = wp_get_current_user();


		//$htmlCode .= '<h3 class="ui ' . $options['interfaceClass'] . ' header">' . esc_html__( 'My Purchased Items', 'paid-membership' ) . '</h3>';


		$purchaseCode = '';

		//MicroPayments
		$purchases = get_user_meta( $current_user->ID, 'vw_client_purchase_list', true );
		if (!is_array($purchases)) $purchases = array();

		foreach ( $purchases as $product_id => $purchase_expiration )
		{
		$product = get_post($product_id);
		$purchaseCode  .= '<a class="ui button small" href="' . esc_url( get_permalink( $product_id ) ) . '"> <i class="box icon"></i> ' . esc_html( $product->post_title ) . '</a> <i class="calendar icon"></i>' . ( $purchase_expiration == -1 ?  esc_html__('Lifetime', 'paid-membership')  : ' ' . esc_html__('until', 'paid-membership') . ' ' . wp_date("D M j G:i:s T Y", $purchase_expiration ) ) . '<br>';
		}

			//WooCommerce
			if ( function_exists( 'wc_get_order_types' ) ) {
				// GET USER ORDERS (COMPLETED + PROCESSING)
				// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- WooCommerce stores the order customer in its documented metadata.
				$customer_orders = get_posts(
				array(
					'numberposts' => -1,
					'posts_per_page' => -1,
					'meta_key'    => '_customer_user',
					'meta_value'  => $current_user->ID,
					'post_type'   => wc_get_order_types(),
					'post_status' => 'wc-completed', // Only orders with "completed" status
				// 'post_status' => array_keys( wc_get_is_paid_statuses()),
				)
				);
				// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value

				$purchasedProduct = 0;

			// LOOP THROUGH ORDERS AND GET PRODUCT IDS
			if ( ! $customer_orders ) {
				//$htmlCode .= 'No purchases, yet.';
			} else {
				$product_ids = array();
				foreach ( $customer_orders as $customer_order ) {
					$order = wc_get_order( $customer_order->ID );
					$items = $order->get_items();
					foreach ( $items as $item ) {
						$product_id = $item->get_product_id();    // https://docs.woocommerce.com/wc-apidocs/class-WC_Order_Item_Product.html
						$product    = get_post( $product_id );
						$purchaseCode  .= '<a class="ui button small" href="' . get_permalink( $product_id ) . '"> <i class="box icon"></i> ' . esc_html( $product->post_title ) . '</a> <i class="money bill alternate icon"></i>' . $item->get_total() . '<br>';
					}
				}
			}
		} else {
			// $htmlCode .= 'WooCommerce is required for purchase list.';
		}

		if ($purchaseCode) $htmlCode .= $purchaseCode;
		else $htmlCode .= '<div class="ui message"> <i class="shopping cart icon"></i> ' . esc_html__('No purchases, yet. This section displays your digital content purchases, for easy access.', 'paid-membership') . '</div>';

		return $htmlCode;
	}

	static function videowhisper_wallet( $atts ) {
		$options = get_option( 'VWpaidMembershipOptions' );

		if ( ! is_user_logged_in() ) {
			return  '<a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' button primary qbutton tiny compact" href="' . wp_login_url() . '">' . esc_html__( 'Login for Wallet', 'paid-membership' )  . '</a>';
		}

		$current_user = wp_get_current_user();

		// process any package purchases for this user
		self::packages_process( $current_user->ID );

		$htmlCode = '
<a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' labeled button tiny compact" tabindex="0" href="' . get_permalink( $options['p_videowhisper_my_wallet'] ) . '">
  <div class="ui green button tiny compact">
    <i class="money bill alternate icon"></i>
  </div>
  <div class="ui left pointing label label tiny compact">
  ' . self::balance( $current_user->ID ) . '
  </div>
</a>';

		return $htmlCode;
	}

	static function videowhisper_packages_process($atts)
	{
		$options = self::getOptions();

		$atts = shortcode_atts(
			array(
				'user_id' 	  => 0,
				'verbose' 	  => 1,
			),
			$atts,
			'videowhisper_packages_process'
		);
		$atts = array_map( 'esc_attr', $atts );

		$uid = intval( $atts['user_id'] ?? 0 );
		if ($uid == '-1') $uid = get_current_user_id();
		$verbose = intval( $atts['verbose'] ?? 0 );

		$info  = self::packages_process( $uid, $verbose);

		if ($verbose) return '<!-- videowhisper_packages_process: ' . $info . ' -->';
		else return '';
	}

	static function videowhisper_my_wallet( $atts ) {
		$options = self::getOptions();

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return esc_html__( 'Login to manage wallet!', 'paid-membership' ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';
		}

		$htmlCode = '';
		$user_ID = get_current_user_id();

		// process any package purchases for this user
		self::packages_process( $user_ID );

		$htmlCode .= '<div class="ui green ' . esc_attr( $options['interfaceClass'] ) . ' segment form">';
		$htmlCode .= '<h4>' . esc_html__( 'Active balance', 'paid-membership' ) . ': ' . self::balance( $user_ID ) . '</h4>';
		if ($options['walletMulti']) $htmlCode .= esc_html__( 'All Balances', 'paid-membership' ) . ': ' . self::balances( $user_ID );
		$htmlCode .= '</div>';

	//accordion

		$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment">';
		$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' fluid accordion">';


		//token packages
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The parameters below only control accordion display state.
		if ( shortcode_exists( 'products' ) && function_exists('wc_get_products') )
		if ( !($options['rolesPackages'] ?? false) || self::rolesUser( $options['rolesPackages'], wp_get_current_user() ) )
		{
			$active = 'active';

			//deactivate if other used
			if ( isset( $_GET['orderby'] ) || isset( $_GET['paged'] ) ) $active = '';
			if ( isset( $_GET['page'] ) || get_query_var( 'page' ) ) $active = '';
			if ( isset( $_GET['wallet_action'] ) || get_query_var( 'wallet_action' ) ) $active = '';

					// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- WooCommerce's product data API locates token packages via their plugin metadata.
					$packages = wc_get_products(array(
					'limit'        => -1, // Retrieves all products
					'status'       => 'publish',
					'type'         => 'simple', // Add if you are looking for a specific type of product, e.g., 'simple', 'variable', etc.
					'meta_key'     => 'micropayments_tokens', // Specify the meta key to check for existence.
					'meta_value'   => '', // Required if 'meta_compare' is used.
					'meta_compare' => 'EXISTS' // Ensures only products with this meta key are returned.
					));
					// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value

			if ( $packages || !empty( $packages ) ) {
				$IDs = '';
				foreach ( $packages as $package ) $IDs .= ($IDs ? ',' : '') . intval( $package->get_id() );

			$htmlCode .= '<div class="ui ' . $active . ' title"><i class="dropdown icon"></i>' . esc_html__( 'Token Packages', 'paid-membership' ) . '</div>
			<div class="' .$active . ' content" style="overflow: auto">
			' . do_shortcode( '[products ids="' . $IDs . '"]' ) . '
			</div>';
				}
		}

		if ( shortcode_exists( 'videowhisper_transactions' ) ) {

			$active = '';
			if ( isset($_GET['orderby']) || isset($_GET['paged']) ) $active = 'active';

			$htmlCode .= '<div class="ui ' . $active . ' title"><i class="dropdown icon"></i>' . esc_html__( 'MicroPayments: Transactions', 'paid-membership' ) . '</div>
			<div class="' .$active . ' content" style="overflow: auto">
			' . do_shortcode( '[videowhisper_transactions user_id="' . $user_ID . '"]' ) . '
			</div>';
		};


		if ( shortcode_exists( 'mycred_buy_form' ) ) {

			$active = '';
			if ( isset( $_GET['page'] ) || get_query_var( 'page' ) ) $active = 'active';

			$htmlCode .= '<div class="ui ' . $active . ' title"><i class="dropdown icon"></i>' . esc_html__( 'MyCred: Transactions', 'paid-membership' ) . '</div>
			<div class="' .$active . ' content" style="overflow: auto">'
			. do_shortcode( '[mycred_buy_form]' ) .
			 '</div>';

			$htmlCode .= '<script>
var $jQ = jQuery.noConflict();
$jQ(document).ready(function(){
$jQ(":submit.btn").addClass("ui button");
$jQ("[name=mycred_buy]").addClass("ui dropdown v-select");
});
</script>';
		}

		if ( shortcode_exists( 'woo-wallet' ) ) {

			$active = '';
			if ( isset($_GET['wallet_action']) || get_query_var( 'wallet_action' ) ) $active = 'active';

			$htmlCode .= '<div class="ui ' . $active . ' title"><i class="dropdown icon"></i>' . esc_html__( 'TeraWallet: Transactions', 'paid-membership' ) . '</div>
			<div class="' .$active . ' content" style="overflow: auto">'
			 . do_shortcode( '[woo-wallet]' ) .
			'</div>';
		};

			$htmlCode .= '</div>
				</div>
<script>
var $jQ = jQuery.noConflict();
$jQ(document).ready(function(){
$jQ(".ui.accordion").accordion();
});
</script>
<STYLE>
.ui.title, .ui.label, .ui.compact.button{
  height: auto !important;
}
</STYLE>';

			return $htmlCode;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}


	static function videowhisper_membership_buy( $atts ) {

		$options = self::getOptions();

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return stripslashes( $options['loginMessage'] ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . esc_html__( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . esc_html__( 'Register', 'paid-membership' ) . '</a>';
		}

		$htmlCode = '';

		$user_ID = get_current_user_id();

		$memberships = $options['memberships'];

		$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment form">';

		// setup membership
			$membership_nonce = isset( $_POST['vwpm_membership_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vwpm_membership_nonce'] ) ) : '';
			if ( isset( $_POST['membership_id'] ) && wp_verify_nonce( $membership_nonce, 'vwpm_membership_buy' ) ) {
				$membership_id = absint( wp_unslash( $_POST['membership_id'] ) );
				if ( isset( $memberships[ $membership_id ] ) ) {
				$membership = $memberships[ $membership_id ];

				if ( current_user_can( 'administrator' ) ) {
					$htmlCode .= '<h4>Error: Administrators can not purchase different role as that can disable backend access!</h4>';
				} elseif ( ! self::membership_setup( $membership, $user_ID ) ) {
					$htmlCode .= '<h4>Error: Your balance does not cover this membership!</h4>';
				} else {
					$htmlCode .= '<h4>Membership was activated: ' . $membership['label'] . '</h4>';
				}
			}
		}

		// cancel current membership
			$cancel_membership_nonce = isset( $_GET['vwpm_cancel_membership_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['vwpm_cancel_membership_nonce'] ) ) : '';
			if ( isset( $_GET['cancel_membership'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['cancel_membership'] ) ) && wp_verify_nonce( $cancel_membership_nonce, 'vwpm_cancel_membership' ) ) {
			self::membership_cancel( $user_ID );
			$htmlCode .= '<h4>Membership was cancelled: automated renewal will no longer occur!</h4>';
		}

		global $wp;
		$current_url = add_query_arg( $wp->query_string, '', home_url( $wp->request ) );

		// current user membership
		$memInfo = self::membership_info( $user_ID );
		if ( $memInfo ) {
			$htmlCode .= 'Current Membership: ' . $memInfo;
		}

		$membership = get_user_meta( $user_ID, 'vw_paid_membership', true );
		if ( $membership ) {
			if ( $membership['recurring'] ?? false) {
				$cancel_url = wp_nonce_url( add_query_arg( 'cancel_membership', '1', $current_url ), 'vwpm_cancel_membership', 'vwpm_cancel_membership_nonce' );
				$htmlCode .= '<BR><a href="' . esc_url( $cancel_url ) . '" class="ui button">Cancel Automated Renewal</a><BR>';
			}
		}

		$htmlCode .= '<BR>Current Role: ' . self::get_current_user_role();
		$htmlCode .= '<BR>Current Balance: ' . self::balance( $user_ID );

		if ( count( $memberships ) ) {
			$htmlCode .= '<BR><h4>Select Your Membership</h4>';
			if ( ! is_array( $memberships ) ) {
				$htmlCode .= 'No memberships defined, yet!';
			} else {
				foreach ( $memberships as $i => $membership ) {
					$htmlCode .= '<form class="paid_membership_listing ui ' . esc_attr( $options['interfaceClass'] ) . ' segment" action="' . esc_url_raw( $current_url ) . '" method="post">';
					$htmlCode .= '<h4>' . esc_html( $membership['label'] ) . '</h4>';
					$htmlCode .= 'Role: ' . esc_html( $membership['role'] );
					$htmlCode .= '<br>Duration: ' . esc_html( $membership['expire'] ) . ' days';
					$htmlCode .= '<br>' . ( isset($membership['recurring']) && $membership['recurring'] ? 'Automated Renewal' : 'One Time' );
					$htmlCode .= '<br>Price: ' . esc_html( $membership['price'] );
					$htmlCode .= '<input id="membership_id" name="membership_id" type="hidden" value="' . $i . '">';
					$htmlCode .= wp_nonce_field( 'vwpm_membership_buy', 'vwpm_membership_nonce', true, false );
					$htmlCode .= '<br><input class="ui button qbutton" id="submit" name="submit" type="submit" value="Buy Now">';
					$htmlCode .= '</form>';
				}
			}

			$htmlCode .= '<STYLE>' . html_entity_decode( stripslashes( $options['customCSS'] ) ) . '</STYLE>';
		} else {
			$htmlCode .= 'No memberships were setup from backend.';
		}

		$htmlCode .= '</div>';

		return $htmlCode;
	}


	static function membership_info( $user_ID ) {
		$membership = get_user_meta( $user_ID, 'vw_paid_membership', true );
		if ( ! $membership ) {
			return;
		}

		$htmlCode .= '<B>' . $membership['label'] . '</B> : ';
		$htmlCode .= ' ' . $membership['role'];
		$htmlCode .= ', ' . $membership['expire'] . ' days';
		$htmlCode .= ' until ' . wp_date( 'M j G:i:s T Y', $membership['expires'] ) . '';

		$htmlCode .= ', ' . ( isset($membership['recurring']) && $membership['recurring'] ? 'recurring' : 'no renew' );
		if ( $membership['lastCharge'] ) {
			$htmlCode .= ', last paid ' . wp_date( 'M j G:i:s T Y', $membership['lastCharge'] ) . '';
		}

		return $htmlCode;
	}


static function videowhisper_transactions( $atts ) {

		//MicroPayments wallet transactions

		$options = get_option( 'VWpaidMembershipOptions' );

		$atts = shortcode_atts(
			array(

				'user_id' 	  => 0,
			),
			$atts,
			'videowhisper_transactions'
		);
		$atts = array_map( 'esc_attr', $atts );

		if (!$atts['user_id']) return 'user_id required';

		self::enqueueUI();

 require_once(ABSPATH . 'wp-admin/includes/screen.php');
  require_once(ABSPATH . 'wp-admin/includes/class-wp-screen.php');
  require_once(ABSPATH . 'wp-admin/includes/template.php');


   // wp_enqueue_style( 'admin-css', admin_url( 'css/wp-admin.css' ), array(), '1.0' );

   //https://core.trac.wordpress.org/browser/trunk/src/wp-admin/css/list-tables.css

$tableCSS = '<STYLE>
.wp-list-table a {
        transition: none;
}

        .wp-list-table .column-primary .toggle-row {
                display: none;
        }

.widefat th.sortable,
.widefat th.sorted {
        padding: 0;
}
th.sortable a,
th.sorted a {
        display: block;
        overflow: hidden;
        padding: 8px;
}
.fixed .column-comments.sortable a,
.fixed .column-comments.sorted a {
        padding: 8px 0;
}
th.sortable a span,
th.sorted a span {
        float: left;
        cursor: pointer;
}
th.sorted .sorting-indicator,
th.desc:hover span.sorting-indicator,
th.desc a:focus span.sorting-indicator,
th.asc:hover span.sorting-indicator,
th.asc a:focus span.sorting-indicator {
        visibility: visible;
}

.tablenav-pages .current-page {
        margin: 0 2px 0 0;
        padding-top: 5px;
        padding-bottom: 5px;
        font-size: 13px;
        text-align: center;
}
.tablenav .total-pages {
        margin-right: 2px;
}
.tablenav #table-paging {
        margin-left: 2px;
}
.tablenav {
        clear: both;
        height: 30px;
        margin: 6px 0 4px;
        vertical-align: middle;
}
.tablenav.themes {
        max-width: 98%;
}
.tablenav .tablenav-pages {
        float: right;
        margin: 3px 0 9px;
}
.tablenav .no-pages,
.tablenav .one-page .pagination-links {
        display: none;
}
.tablenav .tablenav-pages .button,
.tablenav .tablenav-pages .tablenav-pages-navspan {
        display: inline-block;
        vertical-align: baseline;
        min-width: 28px;
        min-height: 28px;
        margin: 0;
        padding: 0 4px;
        font-size: 16px;
        line-height: 1.5;
        text-align: center;
}
.tablenav .displaying-num {
        margin-right: 7px;
}
.tablenav .one-page .displaying-num {
        display: inline-block;
        margin: 5px 0;
}
.tablenav .actions {
        overflow: hidden;
        padding: 2px 8px 0 0;
}
.wp-filter .actions {
        display: inline-block;
        vertical-align: middle;
}
.tablenav .delete {
        margin-right: 20px;
}
/* This view-switcher is still used on multisite. */
.tablenav .view-switch {
        float: right;
        margin: 0 5px;
        padding-top: 3px;
}
.sorting-indicator {
        display: block;
        visibility: hidden;
        width: 10px;
        height: 4px;
        margin-top: 8px;
        margin-left: 7px;
}
.sorting-indicator:before {
        content: "\f142";
        font: normal 20px/1 dashicons;
        speak: none;
        display: inline-block;
        padding: 0;
        top: -4px;
        left: -8px;
        color: #444;
        line-height: 10px;
        position: relative;
        vertical-align: top;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-decoration: none !important;
        color: #444;
}

</STYLE>';

//fix request for pagination
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- This only normalizes a front-end list-table page number.
if ( ! isset( $_REQUEST['paged'] ) ) {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$page_path   = explode( '/page/', $request_uri, 2 );
	$page_segment = isset( $page_path[1] ) ? strtok( $page_path[1], '/' ) : '';
	$page_number  = absint( $page_segment );
	$_REQUEST['paged'] = $page_number > 1 ? $page_number : '';
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended
		//transactions table
	      $transactionsTable = new TransactionsTableFront();

	      $transactionsTable->setUser( intval( $atts['user_id'] ) );

		  $transactionsTable->prepare_items();

		  ob_start();
		  $transactionsTable->display();
		  $tableCode = ob_get_clean();

		  return $tableCode . $tableCSS;

		}

}


// WP_List_Table is not loaded automatically so we need to load it in our application
if ( ! class_exists( 'WP_List_Table' ) )
{
   require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}


class TransactionsTableFront extends \WP_List_Table
{
	public $user_id = 0;

	 public function setUser(int $user_id): void
    {
        $this->user_id = $user_id;
    }

	 public function getUser(): int
    {
        return intval($this->user_id);
    }

    /**
     * Prepare the items for the table to process
     *
     * @return Void
     */
    public function prepare_items()
    {
        $columns = $this->get_columns();
        $hidden = $this->get_hidden_columns();
        $sortable = $this->get_sortable_columns();

        $data = $this->table_data();

		$perPage = $this->get_items_per_page('records_per_page', 10);
		$currentPage = $this->get_pagenum();
        $totalItems = self::record_count();

        $this->set_pagination_args( array(
            'total_items' => $totalItems,
            'per_page'    => $perPage
        ) );

		$data = self::get_records($perPage, $currentPage);

        $this->_column_headers = array($columns, $hidden, $sortable);
        $this->items = $data;
    }

    /**
     * Override the parent columns method. Defines the columns to use in your listing table
     *
     * @return Array
     */
    public function get_columns()
    {
        $columns = array(
            'transaction_id' => 'Transaction ID',
            'amount'        => 'Amount',
            'date'      => 'Date',
            'details' => 'Details',
            'balance'    => 'End Balance',
        );

        return $columns;
    }

  /**
     * Define which columns are hidden
     *
     * @return Array
     */
    public function get_hidden_columns()
    {
        return array();
    }

	/**
     * Define what data to show on each column of the table
     *
     * @param  Array $item        Data
     * @param  String $column_name - Current column name
     *
     * @return Mixed
     */
    public function column_default( $item, $column_name )
    {
        switch( $column_name ) {
            case 'transaction_id':
            case 'amount':
            case 'date':
            case 'details':
            case 'balance':

                return $item[ $column_name ];

	              default:
	                return esc_html( wp_json_encode( $item ) );
        }
    }


    /**
     * Define the sortable columns
     *
     * @return Array
     */
    public function get_sortable_columns()
    {
        return array('transaction_id' => array('transaction_id', false), 'date' => array('date', false), 'amount' => array('amount', false),  'balance' => array('balance', false) );
    }


/**
* Returns the count of records in the database.
* * @return null|string
*/
public function record_count()
{
    global $wpdb;

    $table_transactions = esc_sql( $wpdb->prefix . 'vw_micropay_transactions' );
	// The table identifier is derived exclusively from WordPress' database prefix.
	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.NotPrepared -- WordPress 5.7 does not support %i placeholders.
    $sql = "SELECT COUNT(*) FROM $table_transactions";

	$sql .= $wpdb->prepare(' WHERE user_id = %d', $this->getUser());

		// The remaining dynamic SQL is assembled with typed placeholders above.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The dynamic table identifier is safely derived from $wpdb->prefix for WordPress 5.7 compatibility.
		$cache_key = 'front_count_' . md5( \VWpaidMembership::transaction_cache_version() . $sql );
		$cached = wp_cache_get( $cache_key, 'paid_membership_transactions' );
		if ( false !== $cached ) {
			return $cached;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared -- This custom transaction table read is version-cached and its table identifier was safely derived above.
		$result = $wpdb->get_var( $sql );
		wp_cache_set( $cache_key, $result, 'paid_membership_transactions' );
		return $result;
}


	/**
     * Get the table data
     *
     * @return Array
     */
    public function get_records($per_page = 20, $page_number = 1)
    {
        $data = array();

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

	global $wpdb;
	$table_transactions = esc_sql( $wpdb->prefix . 'vw_micropay_transactions' );

	// The table identifier is derived exclusively from WordPress' database prefix.
	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.NotPrepared -- WordPress 5.7 does not support %i placeholders.
	$sql = "SELECT * FROM $table_transactions";
	$sql .= $wpdb->prepare(' WHERE user_id = %d', $this->getUser());

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- This is a read-only front-end transaction list.
	$allowed_orderby = array( 'transaction_id', 'date', 'amount', 'balance' );
	$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( $_REQUEST['orderby'] ) ) : '';
	$order = isset( $_REQUEST['order'] ) ? strtoupper( sanitize_key( wp_unslash( $_REQUEST['order'] ) ) ) : 'ASC';
	if ( in_array( $orderby, $allowed_orderby, true ) ) {
		$sql .= ' ORDER BY ' . $orderby;
		$sql .= ' ' . ( in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'ASC' );
	} else {
		$sql .= ' ORDER BY date DESC';
	}

	$sql .= $wpdb->prepare(' LIMIT %d OFFSET %d', $per_page, ($page_number - 1) * $per_page);

		// The remaining dynamic SQL is assembled with typed placeholders above.
		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.NotPrepared -- The dynamic table identifier is safely derived from $wpdb->prefix for WordPress 5.7 compatibility.
		$cache_key = 'front_records_' . md5( \VWpaidMembership::transaction_cache_version() . $sql );
		$result = wp_cache_get( $cache_key, 'paid_membership_transactions' );
		if ( false === $result ) {
			// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.NotPrepared -- This version-cached query uses only a prefix-derived table identifier, typed placeholders, and whitelisted sort fragments.
			$result = $wpdb->get_results( $sql, 'ARRAY_A' );
			wp_cache_set( $cache_key, $result, 'paid_membership_transactions' );
		}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

    return $result;

	}

}
