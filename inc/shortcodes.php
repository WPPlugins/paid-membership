<?php
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// ini_set('display_errors', 1); //debug only

trait Shortcodes {


	static function enqueueUI() {
		wp_enqueue_script( 'jquery' );

		wp_enqueue_style( 'semantic', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/semantic/semantic.min.css' );
		wp_enqueue_script( 'semantic', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/semantic/semantic.min.js', array( 'jquery' ) );

		// fomantic ui (semantic ui upgrade fork)
	}


	static function getCurrentURLfull() {
		$currentURL  = ( @$_SERVER['HTTPS'] == 'on' ) ? 'https://' : 'http://';
		$currentURL .= $_SERVER['SERVER_NAME'];

		if ( $_SERVER['SERVER_PORT'] != '80' && $_SERVER['SERVER_PORT'] != '443' ) {
			$currentURL .= ':' . $_SERVER['SERVER_PORT'];
		}

		$currentURL .= $_SERVER['REQUEST_URI'];

		return $currentURL;
	}




	// content list

	function videowhisper_content_list( $atts ) {

		$options = get_option( 'VWpaidMembershipOptions' );

		$atts = shortcode_atts(
			array(
				'ids'             => '',
				'perpage'         => $options['perPageContent'],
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

		$id = $atts['id'];
		if ( ! $id ) {
			$id = uniqid();
		}

		self::enqueueUI();

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_content&pp=' . $atts['perpage'] . '&pr=' . $atts['perrow'] . '&collection=' . urlencode( $atts['collection'] ) . '&ob=' . $atts['order_by'] . '&cat=' . $atts['category_id'] . '&sc=' . $atts['select_category'] . '&so=' . $atts['select_order'] . '&sp=' . $atts['select_page'] . '&sn=' . $atts['select_name'] . '&sg=' . $atts['select_tags'] . '&id=' . $id . '&tags=' . urlencode( $atts['tags'] ) . '&name=' . urlencode( $atts['name'] ) . '&ids=' . urlencode( $atts['ids'] );

		$htmlCode = <<<HTMLCODE
<script type="text/javascript">
var aurl$id = '$ajaxurl';
var \$j = jQuery.noConflict();
var loader$id;

	function loadContent$id(message){

	if (message)
	if (message.length > 0)
	{
	  \$j("#videowhisperContent$id").html(message);
	}

		if (loader$id) loader$id.abort();

		loader$id = \$j.ajax({
			url: aurl$id,
			success: function(data) {
				\$j("#videowhisperContent$id").html(data);
				jQuery(".ui.dropdown").dropdown();
				jQuery(".ui.rating.readonly").rating("disable");
			}
		});
	}


	\$j(function(){
		loadContent$id();
		setInterval("loadContent$id('')", 30000);
	});

</script>

<div id="videowhisperContent$id">
 <div class="ui active inline text large loader">Loading content ... </div>
</div>

HTMLCODE;

		if ( $atts['include_css'] ) {
			$htmlCode .= '<!-- Content CSS -->' . html_entity_decode( stripslashes( $options['contentCSS'] ) );
		}

		return $htmlCode;
	}


	function vwpm_content() {
		$options = get_option( 'VWpaidMembershipOptions' );

		$perPage = (int) $_GET['pp'];
		if ( ! $perPage ) {
			$perPage = $options['perPageContent'];
		}

		$collection = sanitize_file_name( $_GET['collection'] );

		$id = sanitize_text_field( $_GET['id'] );

		$category = intval( $_GET['cat'] );

		$page   = (int) $_GET['p'];
		$offset = $page * $perPage;

		$perRow = (int) $_GET['pr'];

		// order
		$order_by = sanitize_file_name( $_GET['ob'] );
		if ( ! $order_by ) {
			$order_by = 'post_date';
		}

		// options
		$selectCategory = (int) $_GET['sc'];
		$selectOrder    = (int) $_GET['so'];
		$selectPage     = (int) $_GET['sp'];

		$selectName = (int) $_GET['sn'];
		$selectTags = (int) $_GET['sg'];

		// ids
		$ids = sanitize_text_field( $_GET['ids'] );
		if ( $ids ) {
			$id_in = explode( ',', $ids );
		}
		if ( ! is_array( $id_in ) ) {
			$id_in = array();
		}

		// tags,name search
		$tags = sanitize_text_field( $_GET['tags'] );
		$name = sanitize_file_name( $_GET['name'] );
		if ( $name == 'undefined' ) {
			$name = '';
		}
		if ( $tags == 'undefined' ) {
			$tags = '';
		}

				$post_type = array();
		$postTypes         = explode( ',', $options['postTypesPaid'] );
		foreach ( $postTypes as $postType ) {
			$post_type[] = trim( $postType );
		}

		// query
		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => $perPage,
			'offset'         => $offset,
			'order'          => 'DESC',
		);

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

			default:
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

		ob_clean();
		// output

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_content&pp=' . $perPage . '&pr=' . $perRow . '&collection=' . urlencode( $collection ) . '&sc=' . $selectCategory . '&so=' . $selectOrder . '&sn=' . $selectName . '&sg=' . $selectTags . '&sp=' . $selectPage . '&id=' . $id;

		// without page: changing goes to page 1 but selection persists
		$ajaxurlC = $ajaxurl . '&cat=' . $category . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); // sel ord
		$ajaxurlO = $ajaxurl . '&ob=' . $order_by . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name ); // sel cat

		$ajaxurlCO = $ajaxurl . '&cat=' . $category . '&ob=' . $order_by; // select tag name

		$ajaxurlA = $ajaxurl . '&cat=' . $category . '&ob=' . $order_by . '&tags=' . urlencode( $tags ) . '&name=' . urlencode( $name );

		// options
		// echo '<div class="videowhisperListOptions">';
		// $htmlCode .= '<div class="ui form"><div class="inline fields">';

		echo '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' tiny equal width form"><div class="inline fields">';

		if ( $selectCategory ) {
			echo '<div class="field">' . wp_dropdown_categories( 'show_count=0&echo=0&name=category' . esc_attr( $id ) . '&hide_empty=1&class=ui+dropdown+fluid+v-select&show_option_all=' . __( 'All', 'paid-membership' ) . '&selected=' . esc_attr( $category ) ) . '</div>';
			echo '<script>var category' . esc_attr( $id ) . ' = document.getElementById("category' . esc_attr( $id ) . '"); 			category' . esc_attr( $id ) . '.onchange = function(){aurl' . esc_attr( $id ) . '=\'' . esc_url( $ajaxurlO ) . '&cat=\'+ this.value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading category...</div>\')}
			</script>';
		}

		if ( $selectOrder ) {
			echo '<div class="field"><select class="ui dropdown v-select fluid" id="order_by' . esc_attr( $id ) . '" name="order_by' . esc_attr( $id ) . '" onchange="aurl' . esc_attr( $id ) . '=\'' . esc_url( $ajaxurlC ) . '&ob=\'+ this.value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Ordering content...</div>\')">';
			echo '<option value="">' . __( 'Order By', 'paid-membership' ) . ':</option>';
			echo '<option value="post_date"' . ( $order_by == 'post_date' ? ' selected' : '' ) . '>' . __( 'Date Added', 'paid-membership' ) . '</option>';
			// echo '<option value="download-views"' . ($order_by == 'download-views'?' selected':'') . '>' . __('Views', 'paid-membership') . '</option>';
			// echo '<option value="download-lastview"' . ($order_by == 'download-lastview'?' selected':'') . '>' . __('Viewed Recently', 'paid-membership') . '</option>';

			if ( $options['rateStarReview'] ) {
				echo '<option value="rateStarReview_rating"' . ( $order_by == 'rateStarReview_rating' ? ' selected' : '' ) . '>' . __( 'Rating', 'paid-membership' ) . '</option>';
				echo '<option value="rateStarReview_ratingNumber"' . ( $order_by == 'rateStarReview_ratingNumber' ? ' selected' : '' ) . '>' . __( 'Ratings Number', 'paid-membership' ) . '</option>';
				echo '<option value="rateStarReview_ratingPoints"' . ( $order_by == 'rateStarReview_ratingPoints' ? ' selected' : '' ) . '>' . __( 'Rate Popularity', 'paid-membership' ) . '</option>';
			}

			echo '<option value="rand"' . ( $order_by == 'rand' ? ' selected' : '' ) . '>' . __( 'Random', 'paid-membership' ) . '</option>';

			echo '</select></div>';
		}

		if ( $selectTags || $selectName ) {
			echo '<div class="field"></div>'; // separator
			if ( $selectTags ) {
				echo '<div class="field" data-tooltip="Tags, Comma Separated"><div class="ui left icon input fluid"><i class="tags icon"></i><INPUT class="videowhisperInput" type="text" size="12" name="tags" id="tags" placeholder="' . __( 'Tags', 'paid-membership' ) . '" value="' . esc_attr( htmlspecialchars( $tags ) ) . '">
					</div></div>';
			}

			if ( $selectName ) {
				echo '<div class="field"><div class="ui left corner labeled input fluid"><INPUT class="videowhisperInput" type="text" size="12" name="name" id="name" placeholder="' . __( 'Name', 'paid-membership' ) . '" value="' . esc_attr( htmlspecialchars( $name ) ) . '">
  <div class="ui left corner label">
    <i class="asterisk icon"></i>
  </div>
					</div></div>';
			}

			// search button
			echo '<div class="field" data-tooltip="Search by Tags and/or Name"><button class="ui icon button" type="submit" name="submit" id="submit" value="' . __( 'Search', 'paid-membership' ) . '" onclick="aurl' . esc_attr( $id ) . '=\'' . esc_url( $ajaxurlCO ) . '&tags=\' + document.getElementById(\'tags\').value +\'&name=\' + document.getElementById(\'name\').value; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Searching content...</div>\')"><i class="search icon"></i></button></div>';
		}

		// reload button
		if ( $selectCategory || $selectOrder || $selectTags || $selectName ) {
			echo '<div class="field"></div> <div class="field" data-tooltip="Reload"><button class="ui icon button" type="submit" name="reload" id="reload" value="' . __( 'Reload', 'paid-membership' ) . '" onclick="aurl' . esc_attr( $id ) . '=\'' . esc_url( $ajaxurlA ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Reloading content...</div>\')"><i class="sync icon"></i></button></div>';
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

				$info = '' . __( 'Title', 'paid-membership' ) . ': ' . esc_html( $item->post_title ) . "\r\n" . __( 'Age', 'paid-membership' ) . ': ' . esc_html( $age );
				// $views .= ' ' . __('views', 'paid-membership');

				$canEdit = 0;
				if ( $options['editContent'] ) {
					if ( $isAdministrator || $item->post_author == $isID ) {
						$canEdit = 1;
					}
				}

				echo '<div class="videowhisperContent">';
				echo '<a href="' . get_permalink( $item->ID ) . '" title="' . esc_attr( $info ) . '"><div class="videowhisperContentTitle">' . esc_html( $item->post_title ) . '</div></a>';

				echo '<div class="videowhisperContentType">' . ucwords( esc_html( $item->post_type ) ) . '</div>';

				echo '<div class="videowhisperContentDate">' . esc_html( $age ) . '</div>';
				// echo '<div class="videowhisperContentViews">' . $views . '</div>';

				$data  = self::contentData( $item->ID, $options );
				$price = floatval( $data['price'] );
				if ( $price ) {
					echo '<div class="videowhisperContentPrice"><div class ="ui tag label tiny ' . ( $price ? 'red' : 'green' ) . '">' . ( $price ? '<i class="money bill alternate icon"></i> ' . esc_html( $data['price'] ) : 'Free' ) . '</div></div>';
				}

				if ( $data['subscription_tier'] ) {
					echo '<div class="videowhisperContentSubscription"><div class ="ui tag label tiny orange"> <i class="lock icon"></i> ' . __( 'Subscription', 'paid-membership' ) . '</div></div>';
				}
				$ratingCode = '';
				if ( $options['rateStarReview'] ) {
					$rating = floatval( get_post_meta( $item->ID, 'rateStarReview_rating', true ) );
					$max    = 5;
					// if ($rating > 0) $ratingCode = ''; // . number_format($rating * $max,1)  . ' / ' . $max
					if ( $rating > 0 ) {
						echo '<div class="videowhisperContentRating"><div class="ui star rating readonly" data-rating="' . round( $rating * $max ) . '" data-max-rating="' . esc_attr( $max ) . '"></div></div>';
					}
				}

				if ( $pmEnabled && $canEdit ) {
					echo '<a href="' . add_query_arg( 'editID', intval( $item->ID ), get_permalink( $options['p_videowhisper_content_edit'] ) ) . '"><div class="videowhisperContentEdit"><i class="edit icon"></i> ' . __( 'Edit', 'paid-membership' ) . '</div></a>';
				}

				$imageURL = get_the_post_thumbnail_url( $item->ID, 'post-thumbnail' );
				if ( ! $imageURL ) {
					$imageURL = plugin_dir_url( dirname( __FILE__ ) ) . 'default_picture.png';
				};

				echo '<a href="' . get_permalink( $item->ID ) . '" title="' . esc_attr( $info ) . '"><IMG src="' . esc_url( $imageURL ) . '" width="' . intval( $options['thumbWidth'] ) . 'px" height="' . intval( $options['thumbHeight'] ) . 'px" ALT="' . esc_attr( $info ) . '"></a>';

				echo '</div>
					';

				$k++;
			}
		} else {
			echo __( 'No content.', 'paid-membership' );
		}

		// pagination
		if ( $selectPage ) {
			echo '<BR style="clear:both"><div class="ui form"><div class="inline fields">';

			if ( $page > 0 ) {
				echo ' <a class="ui labeled icon button" href="JavaScript: void()" onclick="aurl' . esc_attr( $id ) . '=\'' . esc_url( $ajaxurlA ) . '&p=' . intval( $page - 1 ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading previous page...</div>\'); "><i class="left arrow icon"></i> ' . __( 'Previous', 'paid-membership' ) . '</a> ';
			}

			echo '<a class="ui labeled button" href="#"> ' . __( 'Page', 'paid-membership' ) . ' ' . intval( $page + 1 ) . ' </a>';

			if ( count( $postslist ) >= $perPage ) {
				echo ' <a class="ui right labeled icon button" href="JavaScript: void()" onclick="aurl' . esc_attr( $id ) . '=\'' . esc_url( $ajaxurlA ) . '&p=' . intval( $page + 1 ) . '\'; loadContent' . esc_attr( $id ) . '(\'<div class=\\\'ui active inline text large loader\\\'>Loading next page...</div>\'); ">' . __( 'Next', 'paid-membership' ) . ' <i class="right arrow icon"></i></a> ';
			}
		}

		// output end
		die;
	}


	// ajax content :end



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


	static function packages_process( $customer_id = 0 ) {
		// process all client token package purchases

		if ( ! function_exists( 'wc_get_order_types' ) ) {
			return 'WooCommerce functions not detected!';
		}

		$htmlCode = '';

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

		$packageIDs    = array();
		$packageTokens = array();

		if ( $packages ) {
			foreach ( $packages as $package ) {
				$packageIDs[]                    = $package->ID;
				$packageTokens[ $package->ID ]   = get_post_meta( $package->ID, 'micropayments_tokens', true );
				$packageProducts[ $package->ID ] = $package;
			}
		} else {
			return 'No token packages.';
		}

		$htmlCode .= 'Packages: ' . count( $packageIDs ) . '=' . implode( ',', $packageIDs ) . ' Orders: ';

		// GET USER ORDERS completed
		$args = array(
			'numberposts' => -1,
			'meta_query'  => array(
				array(
					'key'     => 'micropayments_processed',
					'compare' => 'NOT EXISTS',
				),
			),
			'post_type'   => wc_get_order_types(),
			// 'post_status' => array_keys( wc_get_is_paid_statuses() ),
			'post_status' => 'wc-completed', // Only orders with "completed" status
		);

		if ( $customer_id ) {
			$args['meta_key']   = '_customer_user';
			$args['meta_value'] = $customer_id;
		}

		$customer_orders = get_posts( $args );

		// LOOP THROUGH ORDERS AND GET PRODUCT IDS
		if ( $customer_orders ) {
			foreach ( $customer_orders as $customer_order ) {
				$order   = wc_get_order( $customer_order->ID );
				$user_id = $order->get_user_id();

				$items = $order->get_items();

				foreach ( $items as $item ) {
					if ( in_array( $item->get_product_id(), $packageIDs ) ) {     // if product is package
						$product_id = $item->get_product_id();
						$tokens     = $packageTokens[ $product_id ];
						$product    = $packageProducts[ $product_id ];

						self::transaction( 'micropayments_package_order', $user_id, $tokens, __( 'Tokens Package', 'paid-membership' ) . ': <a href="' . get_permalink( $product_id ) . '">' . esc_html( $product->post_title ) . '</a>', null, $product_id );
						$htmlCode .= ' o' . $order . 'u' . $user_id . 'p' . $product_id . 't' . $tokens;
					}
				}

				update_post_meta( $customer_order->ID, 'micropayments_processed', 1 ); // mark order as processed by micropayments
			}
		}

		return $htmlCode;
	}


	static function subscriptions_process() {
		// process all client subscriptions

		$options = get_option( 'VWpaidMembershipOptions' );

		$htmlCode = 'Process subscriptions: ';

		$args = array(
			'meta_key'     => 'vw_client_subscriptions',
			'meta_compare' => '>',
		);

		$users = get_users( $args );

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


	static function subscription_new( $clientID, $authorID, $tier ) {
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
			return '<div class="ui orange message">' . __( 'Already subscribed!', 'paid-membership' ) . '</div>';
		}

		$subscription = $subscriptions[ $tier ];
		if ( self::balance( $clientID ) < $subscription['price'] ) {
			return '<div class="ui orange message">' . __( 'Not enough funds!', 'paid-membership' ) . '</div>';
		}

		// apply first charge
		self::transaction( 'micropayments_subscription_new', $clientID, - $subscription['price'], __( 'Subscribed to', 'paid-membership' ) . ' ' . $author->display_name, null, $subscription );

		$revenue = $subscription['price'] * $options['subscriptionRatio'];
		self::transaction( 'micropayments_subscription_new_revenue', $authorID, $revenue, __( 'New subscription from', 'paid-membership' ) . '  ' . $client->display_name, null, $subscription );

		// setup subscription
		update_user_meta( $clientID, 'vw_client_subscription_' . $authorID, $tier );

		// add to client subscriptions list
		$client_subscriptions = get_user_meta( $clientID, 'vw_client_subscriptions', true );
		if ( ! is_array( $client_subscriptions ) ) {
			$client_subscriptions = array();
		}
		$subscription['start']        = time();
		$subscription['last']         = time();
		$subscription['status']       = 'active';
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
			$user = get_userdata( $post->post_author );

			$args = array(
				'action'       => '<a href="' . bp_core_get_user_domain( $clientID ) . '">' . sanitize_text_field( $user->display_name ) . '</a> ' . __( 'subscribed to', 'paid-membership' ) . ' <a href="' . bp_core_get_user_domain( $authorID ) . '">' . sanitize_text_field( $author->display_name ) . '</a> / ' . sanitize_text_field( $subscription['name'] ),
				'component'    => 'micropayments',
				'type'         => 'subscription_new',
				'primary_link' => bp_core_get_user_domain( $authorID ),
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

		return '<div class="ui success message">' . __( 'Subscription was setup.', 'paid-membership' ) . '</div>';

		return $htmlCode;
	}


	// Shortcodes
	function videowhisper_client_subscribe( $atts ) {
		// client subscribes to provider

		$atts = shortcode_atts(
			array(
				'author_id'    => '',
				'author_login' => '',
			),
			$atts,
			'videowhisper_client_subscribe'
		);

		$options = get_option( 'VWpaidMembershipOptions' );

		// if (!is_user_logged_in()) return '<i class="gift icon"></i>' . __('Login to Subscribe!','paid-membership') . '<BR><a class="ui button qbutton" href="' . wp_login_url() . '">' . __('Login', 'paid-membership') . '</a>  <a class="ui button qbutton" href="' . wp_registration_url() . '">' . __('Register', 'paid-membership') . '</a>';

		if ( $atts['author_id'] ) {
			$author = get_userdata( intval( $atts['author_id'] ) );
		}
		if ( ! $author ) {
			if ( $atts['author_login'] ) {
				$author = get_user_by( 'login', sanitize_text_field( $atts['author_login'] ) );
			}
		}
		if ( ! $author ) {
			if ( $_GET['author'] ) {
				$author = get_user_by( 'login', sanitize_text_field( $_GET['author'] ) );
			}
		}

		self::enqueueUI();

		if ( ! $author ) {
			$htmlCode .= '<div class="ui red message"> videowhisper_client_subscribe: author not specified or found </div>';
			return $htmlCode;
		}

		$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment">';

		$userID = get_current_user_id();

		$tier = intval( $_GET['tier'] );
		if ( $tier ) {
			if ( ! wp_verify_nonce( $_GET['videowhisper'], 'subscribe' . $author->ID ) ) {
				return 'Security Error: Incorrect verification nonce!';
			};

			if ( ! $userID ) {
				$htmlCode .= '<div class="ui error message">Login is required to subscribe!</div>';
			} else {
				$htmlCode .= self::subscription_new( $userID, $author->ID, $tier );
			}
		}

		$userCode = $author->display_name;
		if ( function_exists( 'bp_core_get_user_domain' ) ) {
			$userCode = '<a href="' . bp_core_get_user_domain( $author->ID ) . '"  title="' . bp_core_get_user_displayname( $author->ID ) . '"> ' . bp_core_fetch_avatar(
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
					$client_tier         = get_user_meta( $userID, 'vw_client_subscription_' . $author->ID, true );

					$htmlCode .= '<div class="ui message" ><div class="header">My subscription: ' . esc_html( $client_subscription['name'] ) . ( $client_tier > 1 ? ' <div class="ui small label">' . __( 'tier', 'paid-membership' ) . ' ' . $client_tier . '</div>' : '' ) . ' <div class="ui green tag label">' . esc_html( $client_subscription['price'] ) . esc_html( $options['currency'] ) . ' ' . self::durationLabel( $client_subscription['duration'] ) . '</div></div> <div>' . htmlspecialchars( $client_subscription['description'] ) . '</div> </div>';
				}
			}
		}

		$htmlCode .= ' <i class="lock icon"></i>' . __( 'Premium content can be accessed by subscription.', 'paid-membership' );

		$this_page = self::getCurrentURL();

		$subscriptions = get_user_meta( $author->ID, 'vw_provider_subscriptions', true );
		if ( is_array( $subscriptions ) ) {
			foreach ( $subscriptions as $key => $subscription ) {
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message"> <div class="ui header"><b> ' . esc_html( $subscription['name'] ) . ' </b>' . ( $key > 1 ? ' <div class="ui small label"> ' . __( 'tier', 'paid-membership' ) . ' ' . $key . ' </div>' : '' ) . ' &nbsp; <div class="ui green tag small label"> <i class="unlock icon"></i>' . esc_html( $subscription['price'] ) . esc_html( $options['currency'] ) . ' ' . self::durationLabel( $subscription['duration'] ) . '</div> </div> <div>' . htmlspecialchars( $subscription['description'] ) . '</div> <a class="ui button" href="' . wp_nonce_url(
					add_query_arg(
						array(
							'author' => $author->user_login,
							'tier'   => $key,
						),
						$this_page
					),
					'subscribe' . $author->ID,
					'videowhisper'
				) . '"> <i class="unlock icon"></i> ' . __( 'Subscribe', 'paid-membership' ) . ' </a></div>';
			}
		}

		if ( is_array( $subscriptions ) ) {
			if ( count( $subscriptions ) > 1 ) {
				$htmlCode .= '<p>' . __( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . '</p>';
			}
		}

		$htmlCode .= self::poweredBy() . '</div>';

		return $htmlCode;
	}


	function videowhisper_provider_subscriptions( $atts ) {
		// providers manage subscription tiers

		$options = get_option( 'VWpaidMembershipOptions' );

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return '<i class="gift icon"></i>' . __( 'Login to Manage!', 'paid-membership' ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'paid-membership' ) . '</a>';
		}

		$userID = get_current_user_id();

		$new_tiers = intval( $_POST['new_tiers'] );
		if ( $new_tiers ) {
			$new_subscriptions = array();
			for ( $i = 1; $i <= $new_tiers; $i++ ) {
				if ( ! $_POST[ 'delete' . $i ] ) {
					$name = sanitize_text_field( $_POST[ 'name' . $i ] );
					if ( $name ) {
						$new_subscriptions[ $i ] = array(
							'name'        => $name,
							'price'       => floatval( $_POST[ 'price' . $i ] ),
							'duration'    => intval( $_POST[ 'duration' . $i ] ),
							'description' => wp_encode_emoji( sanitize_textarea_field( $_POST[ 'description' . $i ] ) ),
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
		$htmlCode .= '<form class="ui form ' . esc_attr( $options['interfaceClass'] ) . ' segment" method="post" enctype="multipart/form-data" action="' . $this_page . '"  name="adminForm">';

		for ( $i = 1; $i <= $tiers + 1; $i++ ) {
			if ( $i <= $tiers || $options['tiersMax'] > $tiers ) {
				$htmlCode .= '
<h4 class="ui dividing header">Tier ' . $i . ( $i > $tiers ? '<div class="ui label">New</div>' : '' ) . ' </h4>
<div class="three fields">
    <div class="field">
      <label>' . __( 'Name', 'paid-membership' ) . '</label>
      <input type="text" placeholder="' . __( 'Name', 'paid-membership' ) . '" name="name' . $i . '" value="' . ( $i <= $tiers ? $subscriptions[ $i ]['name'] : '' ) . '">
    </div>
    <div class="field">
      <label>Price</label>
      <input type="text" placeholder="' . __( 'Price', 'paid-membership' ) . '" name="price' . $i . '" value="' . ( $i <= $tiers ? $subscriptions[ $i ]['price'] : '' ) . '">
    </div>
    <div class="field">
      <label>' . __( 'Duration', 'paid-membership' ) . '</label>
<select class="ui fluid dropdown" name="duration' . $i . '">
            <option value="30" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 30 ? 'selected' : '' ) : '' ) . '>Monthly</option>
            <option value="365" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 365 ? 'selected' : '' ) : '' ) . '>Yearly</option>
            <option value="0" ' . ( $i <= $tiers ? ( $subscriptions[ $i ]['duration'] == 0 ? 'selected' : '' ) : '' ) . '>One Time</option>
          </select>
          </div>
   </div>
   <div class="field">
    <label>' . __( 'Description', 'paid-membership' ) . '</label>
    <textarea rows="2" name="description' . $i . '">' . ( $i <= $tiers ? htmlspecialchars( $subscriptions[ $i ]['description'] ) : '' ) . '</textarea>
  </div>' . ( $i <= $tiers ? '<div class="field"> <div class="ui checked checkbox">
  <input type="checkbox" name="delete' . $i . '">
  <label> ' . __( 'Remove', 'paid-membership' ) . ' </label>
</div></div>' : '' );
			}
		}

		$htmlCode .= '<input name="new_tiers" type="hidden" id="new_tiers" value="' . ( $tiers + 1 ) . '" />';

		$htmlCode .= '<p><input class="ui button" type="submit" name="save" id="save" value="Save" /></p>';
		$htmlCode .= '<form>';

		if ( $options['p_videowhisper_content_seller'] ) {
			$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message" > <a class="ui small compact button" href="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"><i class="boxes icon"></i>' . __( 'My Assets', 'paid-membership' ) . '</a> ' . __( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . ' </div>';
		}

		$htmlCode .= self::poweredBy();

		return $htmlCode;
	}


	function videowhisper_donate_progress( $atts ) {

		$atts = shortcode_atts(
			array(
				'postid' => '',
			),
			$atts,
			'videowhisper_donate_progress'
		);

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

				if ( function_exists( 'bp_core_get_user_domain' ) ) {
					$url = bp_core_get_user_domain( $key ) . 'activity';
				}

				$funderCode .= '<a href="' . $url . '">' . $user->display_name . '</a> <i class="user plus icon"></i> ' . $value . $options['currency'] . ' (' . round( $value * $stake / $amount, 2 ) . '%)';
			};

			$htmlCode .= ( $stake ? '<i class="chart pie icon"></i>' . __( 'Crowdfunding', 'paid-membership' ) . ' ' . $stake . '%' : '' );
			$htmlCode .= ' <i class="chart bar icon"></i>' . __( 'Funders', 'paid-membership' ) . ': ' . $funderCode;
		}

		$htmlCode .= '</div>';

		// var_dump($goal);

		return $htmlCode;
	}


	function videowhisper_donate( $atts ) {
		$options = get_option( 'VWpaidMembershipOptions' );

		$atts = shortcode_atts(
			array(
				'userid' => '0',
				'wallet' => '1',
				'postid' => '',
			),
			$atts,
			'videowhisper_donate'
		);

		$userID = intval( $atts['userid'] );

		if ( $atts['postid'] ) {
			$postID = intval( $atts['postid'] );
		}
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
			return '<i class="gift icon"></i>' . __( 'Login to Donate!', 'paid-membership' ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'paid-membership' ) . '</a>';
		}

		$htmlCode = '';

		if ( $atts['wallet'] ) {
			$htmlCode .= do_shortcode( '[videowhisper_wallet] ' );
		}

		$clientID = get_current_user_id();

		$user = get_user_by( 'id', $userID );

		$userName = $user->display_name;

		$userCode = $userName;

		if ( function_exists( 'bp_core_get_user_domain' ) ) {
			$userCode = '<a href="' . bp_core_get_user_domain( $userID ) . '"  title="' . bp_core_get_user_displayname( $userID ) . '"> ' . bp_core_fetch_avatar(
				array(
					'item_id' => $userID,
					'type'    => 'thumb',
				)
			) . ' </a>';
		}

		$post = get_post( $postID );
		if ( $post ) {
			$contentCode .= '<div class="ui header">' . esc_html( $post->post_title ) . '</div> <p>' . esc_html( $post->post_excerpt ) . '</p>';
		}

		$vw_donations = get_post_meta( $postID, 'vw_donations', true );
		if ( $vw_donations == 'crowdfunding' || $vw_donations == 'goal' ) {
			$goal = get_post_meta( $postID, 'goal', true );
			if ( is_array( $goal ) ) {
				$contentCode .= '<div class="ui header">' . esc_html( $goal['name'] ) . ' ' . esc_html( $goal['current'] ) . '/' . esc_html( $goal['amount'] ) . ' ' . esc_html( $options['currency'] ) . '</div>	' . esc_html( $goal['description'] ) . '</p>';
			}
		}

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_donate';

		$htmlCode .= '<div id="modal_result" class="ui modal">
<i class="close icon"></i>
  <div class="ui header">' . __( 'Donate', 'paid-membership' ) . '</div>
  <div id="content_result" class="content">X</div>
  <div class="actions">
    <div class="ui cancel button"><i class="close icon"></i></div>
  </div>
</div>

<div id="modal_donate" class="ui modal">
<i class="close icon"></i>
  <div class="header">' . __( 'Donate', 'paid-membership' ) . '</div>
  <div class="content">
    <p>' . $userCode . ' </p>

<div class="ui center aligned segment">
  <div class="ui right labeled input">
  <label for="amount" class="ui label"><i class="gift icon"></i></label>
  <input type="text" id="amount" value="5" disabled="">
  <div class="ui basic label">' . $options['currency'] . '</div>
   </div>
</div>

<p><div class="ui labeled slider" id="slider-1"></div></p>
 ' . $contentCode . '
  </div>
  </p>
  <div class="actions">
    <div class="ui orange approve button"><i class="gift icon"></i> ' . __( 'Donate', 'paid-membership' ) . '</div>
    <div class="ui cancel button"><i class="close icon"></i> ' . __( 'Cancel', 'paid-membership' ) . '</div>
  </div>
</div>
<button class="ui ' . esc_attr( $options['interfaceClass'] ) . ' orange button" onclick="jQuery(\'#modal_donate\').modal({onApprove : function() {

jQuery.ajax({
  method: \'POST\',
  url: \'' . $ajaxurl . '\',
  data: { amount: jQuery(\'#amount\').val(), clientID: \'' . $clientID . '\', userID:  \'' . $userID . '\', postID:  \'' . $postID . '\'}
})
  .done( function( msg )
  {
	  jQuery(\'#modal_result\').modal(\'show\');
	  jQuery(\'#content_result\').html( msg );
  });

}}).modal(\'show\');"><i class="gift icon"></i>
' . ( $vw_donations == 'crowdfunding' ? __( 'Fund', 'paid-membership' ) : __( 'Donate to', 'paid-membership' ) ) . ' ' . $userName . '</button>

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



	function vwpm_donate() {
		$options = get_option( 'VWpaidMembershipOptions' );

		ob_clean();

		$amount   = floatval( $_POST['amount'] );
		$clientID = intval( $_POST['clientID'] );
		$userID   = intval( $_POST['userID'] );
		$postID   = intval( $_POST['postID'] );

		if ( ! $amount || ! $clientID || ! $userID ) {
			echo 'Missing parameter error!';
			exit;
		};

		$current_user = wp_get_current_user();
		if ( $current_user->ID != $clientID ) {
			echo 'Only logged in user can send donation!';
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
		$postCode = ' <a href="' . get_permalink( $postID ) . '">' . esc_html( $post->post_type ) . ' ' . esc_html( $post->post_title ) . '</a>';

		$tlabels      = array(
			'Donation' => __( 'Donation', 'paid-membership' ),
			'donated'  => __( 'donated', 'paid-membership' ),
		);
		$vw_donations = get_post_meta( $postID, 'vw_donations', true );
		if ( $vw_donations == 'crowdfunding' ) {
			$tlabels = array(
				'Donation' => __( 'Funding', 'paid-membership' ),
				'donated'  => __( 'funded', 'paid-membership' ),
			);
		}

		if ( self::balance( $clientID ) < $amount ) {
			echo __( 'Not enough funds available to make donation!', 'paid-membership' );
			exit;
		}

		// transactions
		self::transaction( 'micropayments_donation', $clientID, - $amount, $tlabels['Donation'] . ' for ' . sanitize_text_field( $user->display_name ) . ' on ' . $postCode );
		self::transaction( 'micropayments_donation', $userID, $amount, $tlabels['Donation'] . ' from ' . sanitize_text_field( $current_user->display_name ) . ' on ' . $postCode );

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
		echo esc_html( $tlabels['Donation'] ) . ' ' . __( 'completed', 'paid-membership' ) . esc_html( ": $amount " ) . esc_html( $options['currency'] ) . ' @ ' . esc_html( $user->display_name ) . ' .';
		echo '<p>' . __( 'Reload page to see update!', 'paid-membership' ) . '</p>';
		echo '</div>';
		// BuddyPress Activity
		if ( function_exists( 'bp_activity_add' ) ) {
			// sender
			$args        = array(
				'action'       => '<a href="' . bp_core_get_user_domain( $clientID ) . 'activity">' . $current_user->display_name . '</a> ' . sanitize_text_field( $tlabels['donated'] ) . ' ' . sanitize_text_field( $amount ) . ' ' . $options['currency'] . ' to ' . '<a href="' . bp_core_get_user_domain( $userID ) . 'activity">' . sanitize_text_field( $user->display_name ) . '</a> ' . ' on ' . $postCode,
				'component'    => 'micropayments',
				'type'         => 'donation',
				'primary_link' => get_permalink( $postID ),
				'user_id'      => $clientID,
				'item_id'      => $postID,
				'content'      => '<a href="' . get_permalink( $postID ) . '">' . get_the_post_thumbnail( $postID, array( 150, 150 ), array( 'class' => 'ui small rounded middle aligned spaced image' ) ) . '</a> ' . $post->post_excerpt,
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
			$newPrice = floatval( $data['price'] );

			if ( $options['paid_handler'] == 'micropayments' ) {
				if ( $newPrice > 0 ) {
					update_post_meta( $postID, 'micropayments_price', $newPrice );
					update_post_meta( $postID, 'micropayments_duration', $data['priceExpire'] );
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
					if ( ! array_key_exists( 'priceExpire', $data ) ) {
						$data['priceExpire'] = 0;
					}

					$mCa = array(
						'status'       => 'enabled',
						'price'        => $newPrice,
						'button_label' => 'Buy Now', // default button label
						'expire'       => $data['priceExpire'],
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
				if ( $vw_micropay_productid ) {
					$productPost = get_post( $vw_micropay_productid );
				}
				if ( ! $productPost ) {
					$product = array();
				} else {
					$product_id = $vw_micropay_productid;
				}

				if ( $newPrice > 0 ) {
					// update product
					$product['post_title']   = sanitize_text_field( $post->post_title );
					$product['post_author']  = intval( $post->post_author );
					$product['post_content'] = wp_filter_post_kses( $post->post_content );
					$product['post_excerpt'] = wp_trim_excerpt( wp_filter_post_kses( $post->post_content ) );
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
								'action'       => '<a href="' . bp_core_get_user_domain( $post->post_author ) . '">' . sanitize_text_field( $user->display_name ) . '</a> ' . __( 'added a new product', 'paid-membership' ) . ': <a href="' . get_permalink( $product_id ) . '">' . $product['post_title'] . '</a>',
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

						$htmlCode .= __( 'Product was updated.', 'paid-membership' ) . '<br>';
					} else {
						$htmlCode .= 'Error updating product.';
					}
				} else {
					if ( $product_id ) {
						wp_delete_post( $product_id );
						$htmlCode .= 'Product was removed.<br>';
					}

					update_post_meta( $postID, 'vw_micropay_price', 0 );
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

		return $htmlCode;
	}


	static function contentData( $postID, $options = null ) {
		if ( ! $options ) {
			$options = get_option( 'VWpaidMembershipOptions' );
		}

		$data = array();

		if ( $options['paid_handler'] == 'micropayments' ) {
			$price = get_post_meta( $postID, 'micropayments_price', true );
			if ( $price ) {
				$data['price'] = number_format( $price, 2 );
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
				$data['price']       = number_format( $mCa['price'], 2 );
				$data['priceExpire'] = $mCa['expire'];
			} else {
				$data['price']       = 0;
				$data['priceExpire'] = 0;
			}
		}

		if ( $options['paid_handler'] == 'woocommerce' ) {
			$vw_micropay_productid = get_post_meta( $postID, 'vw_micropay_productid', true );

			$product_id = 0;
			if ( $vw_micropay_productid ) {
				$productPost = get_post( $vw_micropay_productid );
			}
			if ( ! $productPost ) {
				$product = array();
			} else {
				$product_id = $vw_micropay_productid;
			}

			$data['price']      = number_format( get_post_meta( $product_id, '_price', true ), 2 );
			$data['product_id'] = $product_id;
		}

		$data['donations'] = get_post_meta( $postID, 'vw_donations', true );

		$data['goal'] = get_post_meta( $postID, 'goal', true );

		// $data['roles'] = get_post_meta( $postID, 'vwpm_roles', true );
		$data['subscription_tier'] = get_post_meta( $postID, 'vw_subscription_tier', true );

		return $data;
	}


	function videowhisper_content_edit( $atts ) {
		// Edit Content

		$options = get_option( 'VWpaidMembershipOptions' );
		self::enqueueUI();

		// checks
		if ( ! is_user_logged_in() ) {
			return 'Only registered users can edit their content!' . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'paid-membership' ) . '</a>';
		}

		$postID = (int) $_GET['editID'];
		$saveID = (int) $_POST['saveID'];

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

		if ( $post->post_author != $current_user->ID && ! in_array( 'administrator', $current_user->roles ) ) {
			return 'Only owner and administrator can edit content!';
		}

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

		$htmlCode .= '<H4>Editing ' . ucwords( $post->post_type ) . ' #' . $post->ID . ': ' . $post->post_title . '</H4>';

		$newPrice = number_format( $_POST['price'], 2 );

		if ( $saveID ) {
			if ( ! wp_verify_nonce( $_GET['verify'], 'editContent' . $postID ) ) {
				return 'Incorrect content saving nonce!';
			}

			$htmlCode .= self::contentEdit(
				$post,
				array(
					'price'            => $newPrice,
					'priceExpire'      => intval( $_POST['duration'] ),
					'goal_amount'      => floatval( $_POST['goal_amount'] ),
					'goal_stake'       => floatval( $_POST['goal_stake'] ),
					'goal_name'        => sanitize_text_field( $_POST['goal_name'] ),
					'goal_description' => wp_encode_emoji( sanitize_textarea_field( $_POST['goal_description'] ) ),
				),
				$options
			);

			$title          = sanitize_text_field( $_POST['title'] );
			$status         = sanitize_file_name( $_POST['status'] );
			$comment_status = sanitize_file_name( $_POST['comment_status'] );

			$description = wp_encode_emoji( sanitize_textarea_field( $_POST['description'] ) );

			$category_id = intval( $_POST['category'] );

			$tag = sanitize_text_field( $_POST['tag'] );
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

			update_post_meta( $postID, 'vw_donations', sanitize_file_name( $_POST['donations'] ) );

			update_post_meta( $postID, 'vw_subscription_tier', intval( $_POST['subscription_tier'] ) );
		}

		$data = self::contentData( $postID, $options );

		$this_page = self::getCurrentURL();

		$htmlCode .= '<form class="ui form ' . esc_attr( $options['interfaceClass'] ) . ' segment" method="post" enctype="multipart/form-data" action="' . wp_nonce_url( add_query_arg( 'editID', $postID, $this_page ), 'editContent' . $postID, 'verify' ) . '"  name="adminForm">';

		$htmlCode .= '<h5>' . __( 'Title', 'paid-membership' ) . '</h5>
			<input name="title" type="text" id="title" value="' . esc_attr( $post->post_title ) . '" size="48" maxlength="128" />';

		$categories = wp_get_post_categories( $postID, array( 'fields' => 'ids' ) );
		if ( count( $categories ) ) {
			$category_id = $categories[0];
		}

		$htmlCode .= '<div class="field"><label for="category">' . __( 'Category', 'paid-membership' ) . ' </label>' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown+v-select&selected=' . $category_id ) . '</div>';

		$htmlCode .= '<div class="field"><label for="tag">' . __( 'Tag(s)', 'paid-membership' ) . '</label><input size="48" maxlength="64" type="text" name="tag" value="' . implode( ', ', wp_get_post_tags( $postID, array( 'fields' => 'names' ) ) ) . '" id="tag" class="text-input"/></div>';

		$htmlCode .= '<div class="field"><label for="description">' . __( 'Description', 'paid-membership' ) . ' </label><textarea rows="2" name="description" id="description" class="text-input" />' . htmlspecialchars( $post->post_content ) . '</textarea></div>';

		$htmlCode .= '<div class="field"><label for="comment_status">' . __( 'Comments', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="comment_status" id="comment_status"/>
			<option value="open" ' . ( $post->comment_status == 'open' ? 'selected' : '' ) . '>' . __( 'Open', 'paid-membership' ) . '</option>
			<option value="closed" ' . ( $post->comment_status == 'closed' ? 'selected' : '' ) . '>' . __( 'Closed', 'paid-membership' ) . '</option>
			</select></div>';

		if ( $post->post_status == 'pending' ) {
			$htmlCode .= '<div class="field"><label for="status">' . __( 'Status', 'paid-membership' ) . '</label>' . __( 'Pending Review', 'paid-membership' ) . '</div>';
		}
		$htmlCode .= '<div class="field"><label for="status">' . __( 'Status', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="status" id="status"/>
			<option value="publish" ' . ( $post->post_status == 'publish' ? 'selected' : '' ) . '>' . __( 'Public', 'paid-membership' ) . '</option>
			<option value="private" ' . ( $post->post_status == 'private' ? 'selected' : '' ) . '>' . __( 'Private', 'paid-membership' ) . '</option>
			<option value="draft" ' . ( $post->post_status == 'draft' ? 'selected' : '' ) . '>' . __( 'Draft', 'paid-membership' ) . '</option>
			<option value="trash" ' . ( $post->post_status == 'trash' ? 'selected' : '' ) . '>' . __( 'Trash', 'paid-membership' ) . '* </option>
			</select>' . __( 'Move item to Trash for removal. Trash can be permanently removed by admins.', 'paid-membership' ) . '</div>';

		// <option value="pending" ' .($post->post_status=='pending'?'selected':'') . '>' . __('Pending Review', 'paid-membership') . '</option>

		$htmlCode .= '<div class="ui horizontal divider">' . __( 'Monetization', 'paid-membership' ) . '</div>';

		$htmlCode     .= '<div class="field"><label for="subscription_tier">' . __( 'Subscription Tier', 'paid-membership' ) . '</label><select class="ui fluid dropdown" name="subscription_tier" >
            <option value="0" ' . ( $data['subscription_tier'] == 0 ? 'selected' : '' ) . '>' . __( 'None', 'paid-membership' ) . '</option>';
		$subscriptions = get_user_meta( $post->post_author, 'vw_provider_subscriptions', true );
		if ( is_array( $subscriptions ) ) {
			foreach ( $subscriptions as $key => $subscription ) {
				$htmlCode .= '<option value="' . esc_attr( $key ) . '" ' . ( $data['subscription_tier'] == $key ? 'selected' : '' ) . '>#' . esc_html( $key ) . ' ' . esc_html( $subscription['name'] ) . '</option>';
			}
		}
		$htmlCode .= '</select>
			' . __( 'Higher tier subscriptions include access to content from lower tiers.', 'paid-membership' ) . ( $options['p_videowhisper_provider_subscriptions'] ? ' <a href="' . get_permalink( $options['p_videowhisper_provider_subscriptions'] ) . '"><i class="lock icon"></i>' . __( 'Setup Subscriptions', 'paid-membership' ) . '</a>' : '' ) . '
			</div>
			<script>
jQuery(document).ready(function(){
jQuery(".ui.dropdown").dropdown();
});
</script>';

		if ( $donationsEnabled ) {
			$htmlCode .= '<div class="field"><label for="donations">' . __( 'Donations', 'paid-membership' ) . '</label><select class="ui dropdown v-select" name="donations" id="donations"/>
			<option value="donations" ' . ( $data['donations'] == 'donations' ? 'selected' : '' ) . '>' . __( 'Enabled', 'paid-membership' ) . '</option>
			<option value="disabled" ' . ( $data['donations'] == 'disabled' ? 'selected' : '' ) . '>' . __( 'Disabled', 'paid-membership' ) . '</option>
			<option value="goal" ' . ( $data['donations'] == 'goal' ? 'selected' : '' ) . '>' . __( 'Goal', 'paid-membership' ) . '</option>
			<option value="crowdfunding" ' . ( $data['donations'] == 'crowdfunding' ? 'selected' : '' ) . '>' . __( 'Crowdfunding', 'paid-membership' ) . '</option>
			</select>' . __( 'Goal will show progress and Crowdfunding will also publicly list all funders.', 'paid-membership' ) . '</div>';

			$htmlCode .= '<div class="field"><label for="goal_amount">' . __( 'Goal Amount', 'paid-membership' ) . '</label>
			<input name="goal_amount" type="text" id="goal_amount" value="' . ( $data['goal'] ? esc_attr( $data['goal']['amount'] ) : 0 ) . '" size="6" maxlength="6" />
			</div>';

			$htmlCode .= '<div class="field"><label for="goal_name">' . __( 'Goal Name', 'paid-membership' ) . '</label>
			<input name="goal_name" type="text" id="goal_name" value="' . ( $data['goal'] ? esc_attr( $data['goal']['name'] ) : '' ) . '" size="48" maxlength="128" />
			</div>';

			$htmlCode .= '<div class="field"><label for="goal_description">' . __( 'Goal Description', 'paid-membership' ) . ' </label><textarea rows="2" name="goal_description" id="goal_description" class="text-input" />' . htmlspecialchars( $data['goal'] ? $data['goal']['description'] : '' ) . '</textarea></div>';

			$htmlCode .= '<div class="field"><label for="goal_stake">' . __( 'Crowdfunding Stake', 'paid-membership' ) . ' %</label>
			<input name="goal_stake" type="text" id="goal_stake" value="' . ( $data['goal'] ? esc_attr( $data['goal']['stake'] ) : 100 ) . '" size="6" maxlength="6" />' . __( 'Crowdfunding percent for backers.', 'paid-membership' ) . '(0-100)
			</div>';
		}

		$htmlCode .= '<div class="field"><label for="price">' . __( 'Sell Price', 'paid-membership' ) . '</label>
			<input name="price" type="text" id="price" value="' . esc_attr( $data['price'] ) . '" size="6" maxlength="6" />
			' . __( 'Users need to pay this price to access this content. Set 0 for free access.', 'paid-membership' ) . '</div>';

		if ( in_array( $options['paid_handler'], array( 'mycred', 'micropayments' ) ) ) {
			$htmlCode .= '<div class="field"><label for="duration">' . __( 'Access Duration', 'paid-membership' ) . '</label>
			<input name="duration" type="text" id="duration" value="' . esc_attr( $data['priceExpire'] ) . '" size="6" maxlength="6" /> hours.
			' . __( 'Set 720 for 30 days, 336 for 2 weeks, 168 for 1 week, 24 for 1 day, 0 for unlimited time access (one time fee).', 'paid-membership' ) . '</div>';
		}

		$htmlCode .= '<input class="ui compact" name="saveID" type="hidden" id="saveID" value="' . $postID . '" />';

		$htmlCode .= '<p><input class="ui button" type="submit" name="save" id="save" value="Save" /></p>';

		$htmlCode .= '<div class="ui horizontal divider">' . __( 'More', 'paid-membership' ) . '</div>';

		if ( class_exists( '\PeepSoActivity' ) ) {
			$htmlCode .= '<a class="ui small button" data-tooltip="' . __( 'Announce', 'paid-membership' ) . '" href="' . add_query_arg( 'peepsoID', $postID, get_permalink( $options['p_videowhisper_content_seller'] ) ) . '"><i class="bullhorn icon"></i> ' . __( 'PeepSo Stream', 'paid-membership' ) . '</a>';
		}
		if ( function_exists( 'bp_activity_add' ) ) {
			$htmlCode .= '<a class="ui small button" data-tooltip="' . __( 'Announce', 'paid-membership' ) . '" href="' . add_query_arg( 'bpID', $postID, get_permalink( $options['p_videowhisper_content_seller'] ) ) . '"><i class="bullhorn icon"></i> ' . __( 'BuddyPress Activity', 'paid-membership' ) . '</a>';
		}

		if ( $options['p_videowhisper_content_seller'] ) {
			$htmlCode .= '<a class="ui small button" href="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"><i class="boxes icon"></i>' . __( 'My Assets', 'paid-membership' ) . '</a>';
		}
		if ( $options['p_videowhisper_provider_subscriptions'] ) {
			$htmlCode .= ' <a class="ui small button" href="' . get_permalink( $options['p_videowhisper_provider_subscriptions'] ) . '"><i class="lock icon"></i>' . __( 'Setup Subscriptions', 'paid-membership' ) . '</a>';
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

		return $htmlCode;
	}


	function videowhisper_content_seller( $atts ) {
		// My Assets

		self::enqueueUI();

		// checks
		if ( ! is_user_logged_in() ) {
			return 'Only registered users can manage their content!' . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'paid-membership' ) . '</a>';
		}

		$options      = get_option( 'VWpaidMembershipOptions' );
		$current_user = wp_get_current_user();
		$userID       = $current_user->ID;

		if ( ! $options['postTypesPaid'] ) {
			return 'No paid post types configured from plugin settings!';
		}

		$post_type = array();
		$postTypes = explode( ',', $options['postTypesPaid'] );
		foreach ( $postTypes as $postType ) {
			$post_type[] = trim( $postType );
		}

		$htmlCode .= '<h4 class="ui ' . esc_attr( $options['interfaceClass'] ) . ' header">' . __( 'My Digital Content Assets', 'paid-membership' ) . '</h4>';

		// announce form

		if ( $_GET['peepsoID'] || $_GET['bpID'] ) {
			$announceType = '';

			if ( $peepsoID = intval( $_GET['peepsoID'] ) ) {
				$announceID   = $peepsoID;
				$announceType = 'peepso';
			};

			if ( $bpID = intval( $_GET['bpID'] ) ) {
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

				$htmlCode .= '<form class="ui form ' . $options['interfaceClass'] . ' segment" method="post" enctype="multipart/form-data" action="' . wp_nonce_url( add_query_arg( 'announceID', $announceID, $this_page ), 'announce' . $postID, 'verify' ) . '"  name="authorForm">';

				if ( $announceID > 0 ) {
					// default
					$format  = '%1$s: <a href="%2$s">%3$s</a>.';
					$content = sprintf( $format, ucwords( $sPost->post_type ), get_permalink( $announceID ), $sPost->post_title ) . ' ' . wp_trim_excerpt( wp_filter_post_kses( $sPost->post_content ) );
				} else {
					$content = '';
				}

				$htmlCode .= '<h5>' . __( 'Text', 'paid-membership' ) . '</h5>';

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
  <label>' . __( 'Include Thumbnail', 'paid-membership' ) . '</label>
</div>' . $thumbnailCode;
				}

				$htmlCode .= '<br><label>' . __( 'Mention Other Assets', 'paid-membership' ) . ':</label> <select class="ui fluid search dropdown" multiple="" id="include" name="include[]" ><option value="">Include</option>';

				$args = array(
					'author'      => $current_user->ID,
					'post_type'   => $post_type,
					'orderby'     => 'modified',
					'order'       => 'DESC',
					'post_status' => array( 'publish' ),
				);

				if ( $announceID > 0 ) {
					$args['post__not_in'] = array( $announceID );
				}

				$iPosts = get_posts( $args );
				if ( $iPosts ) {
					foreach ( $iPosts as $iPost ) {
						$htmlCode .= '<option value="' . $iPost->ID . '">' . ucwords( $iPost->post_type ) . ': ' . $iPost->post_title . '</option>';
					}
				}
				$htmlCode .= '</select>';

				$htmlCode .= '<input class="ui compact" name="announceID" type="hidden" id="saveID" value="' . $announceID . '" />';
				$htmlCode .= '<input class="ui compact" name="announce" type="hidden" id="announce" value="' . $announceType . '" />';

				$htmlCode .= '<p><input class="ui button" type="submit" name="save" id="save" value="' . __( 'Post to Feed', 'paid-membership' ) . '" /></p>';

				$htmlCode .= '</form>';
			}
		}

		// announce
		if ( $_POST['announce'] ) {
			if ( $announceID = intval( $_GET['announceID'] ) ) {
				if ( $announceID > 0 ) {
					$sPost = get_post( $announceID );
					if ( ! $sPost ) {
						return 'Post not found: ' . $peepsoID;
					}
					if ( $sPost->post_author != $current_user->ID ) {
						return 'Not your post!';
					}
				}

				$announce = sanitize_file_name( $_POST['announce'] );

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
				$content = wp_kses( $_POST['contentUpdate'], $allowed_tags );

				$thumbnailCode = '';

				if ( $announceID > 0 ) {
					// include thumb
					$thumbnail = boolval( $_POST['thumbnail'] );
					if ( $thumbnail ) {
						$thumbnailCode = '<a href="' . get_permalink( $announceID ) . '">' . get_the_post_thumbnail( $announceID, array( 150, 150 ), array( 'class' => 'ui small rounded spaced image' ) ) . '</a>';
					}
				}

				// include more posts
				if ( is_array( $_POST['include'] ) ) {
					foreach ( $_POST['include'] as $includeP ) {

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
							'action'       => '<a href="' . bp_core_get_user_domain( $sPost ? $sPost->post_author : $current_user->ID ) . 'activity">' . $user->display_name . '</a> ' . $content,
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

				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment">' . __( 'Posted Activity', 'paid-membership' ) . ':<br><I>' . $content . $thumbnailCode . '</I>' . '</div>';
			}
		}

		// edits

		if ( $_POST['save'] ) {
			if ( is_array( $_POST['selected'] ) ) {
				$price = floatval( $_POST['price'] );

				foreach ( $_POST['selected'] as $selected ) {
					$sPost = get_post( intval( $selected ) );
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

		if ( $_POST['set_subscription'] ) {
			if ( is_array( $_POST['selected'] ) ) {
				$subscription_tier = intval( $_POST['subscription_tier'] );

				foreach ( $_POST['selected'] as $selected ) {
					$sPost = get_post( intval( $selected ) );
					if ( ! $sPost ) {
						return 'Content post not found!';
					}
					if ( $sPost->post_author != $userID ) {
						return 'Not your content!';
					}
					update_post_meta( $sPost->ID, 'vw_subscription_tier', $subscription_tier );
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
			$htmlCode .= '<form class="ui form" method="post" enctype="multipart/form-data" action="' . $this_page . '"  name="adminForm">';

			// console.log(\'selectAll\');

			$htmlCode .= '<table class="ui celled striped padded table ' . $options['interfaceClass'] . '">
<thead>
    <tr>
    <th> <div class="ui fitted checkbox"><input type="checkbox" id="selectAll" name="selectAll" onchange="jQuery(\':checkbox[id=selected]\').prop(\'checked\', this.checked)"><label></label></div> </th>
    <th>' . __( 'Asset', 'paid-membership' ) . '</th>
    <th>' . __( 'Type', 'paid-membership' ) . ' / ' . __( 'Status', 'paid-membership' ) . ' / ' . __( 'Updated', 'paid-membership' ) . '</th>
    <th>' . __( 'Monetization', 'paid-membership' ) . '</th>
    <th>' . __( 'Action', 'paid-membership' ) . '</th>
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
				$htmlCode .= '<td>' . ( intval( $data['subscription_tier'] ) ? '<div>' . __( 'Subscription', 'paid-membership' ) . ' #' . $data['subscription_tier'] . '</div>' : '' ) . ( floatval( $data['price'] ) ? '<div>' . __( 'Price', 'paid-membership' ) . ': ' . $data['price'] . '</div>' : '' ) . ( $data['donations'] ? '<div>' . ucwords( $data['donations'] ) . '</div>' : '' ) . '</td>';
				$htmlCode .= '<td> <a class="ui tiny compact button" href="' . add_query_arg( 'editID', get_the_id(), get_permalink( $options['p_videowhisper_content_edit'] ) ) . '"><i class="edit icon"></i> ' . __( 'Edit', 'paid-membership' ) . '</a>';

				// shout
				if ( class_exists( '\PeepSoActivity' ) ) {
					$htmlCode .= '<br><a class="ui tiny compact button" data-tooltip="' . __( 'Announce', 'paid-membership' ) . '" href="' . add_query_arg( 'peepsoID', get_the_id(), $this_page ) . '"><i class="bullhorn icon"></i> ' . __( 'Post Update', 'paid-membership' ) . '</a>';
				}
				if ( function_exists( 'bp_activity_add' ) ) {
					$htmlCode .= '<br><a class="ui tiny compact button" data-tooltip="' . __( 'Announce', 'paid-membership' ) . '" href="' . add_query_arg( 'bpID', get_the_id(), $this_page ) . '"><i class="bullhorn icon"></i> ' . __( 'Post Update', 'paid-membership' ) . '</a>';
				}

				$htmlCode .= '</td>';

				$htmlCode .= '</tr>';
			endwhile;
			$htmlCode .= '</tbody>
  <tfoot>
  <tr><th colspan="5">';

			$subscriptionsCode = '<div style="min-width:150px; display:inline-block;"> <select class="ui fluid dropdown" name="subscription_tier" >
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
jQuery(".ui.dropdown").dropdown();
});
</script>';

			$htmlCode .= '<div class="field inline">  <button class="ui labeled icon button" name="set_subscription" id="set_subscription" value="set_subscription" type="submit"><i class="lock icon"></i> ' . __( 'Set Subscription', 'paid-membership' ) . '</button> ' . $subscriptionsCode . ' </div>';

			$htmlCode .= '<div class="field inline">  <button class="ui labeled icon button" name="save" id="save" value="save" type="submit"><i class="cart icon"></i> ' . __( 'Set Price', 'paid-membership' ) . '</button> <div class="ui right labeled input"><input name="price" type="text" id="price" value="0" size="6" maxlength="6" /> <div class="ui basic label">' . $options['currency'] . '</div> </div> </div>';

			$htmlCode .= get_previous_posts_link( '<i class="arrow left icon"></i>' . 'Previous Page' );
			$htmlCode .= get_next_posts_link( 'Next Page' . '<i class="arrow right icon"></i>', $postslist->max_num_pages );

			$htmlCode .= '</th>
  </tr></tfoot></table>';

			$htmlCode .= '</form><br>';

			wp_reset_postdata();
	 else :
		 $htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message">' . __( 'You have no digital content assets, yet.', 'paid-membership' ) . '</div>';
	 endif;

	 // shout
	 if ( class_exists( '\PeepSoActivity' ) ) {
		 $htmlCode .= '<br><a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . __( 'PeepSo', 'paid-membership' ) . '" href="' . add_query_arg( 'peepsoID', -1, $this_page ) . '"><i class="bullhorn icon"></i> ' . __( 'Post Update', 'paid-membership' ) . '</a>';
	 }
	 if ( function_exists( 'bp_activity_add' ) ) {
		 $htmlCode .= '<br><a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" data-tooltip="' . __( 'BuddyPress', 'paid-membership' ) . '" href="' . add_query_arg( 'bpID', -1, $this_page ) . '"><i class="bullhorn icon"></i> ' . __( 'Post Update', 'paid-membership' ) . '</a>';
	 }

	 if ( $options['p_videowhisper_content_upload'] ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . get_permalink( $options['p_videowhisper_content_upload'] ) . '"><i class="upload icon"></i>' . __( 'Upload New Content', 'paid-membership' ) . '</a>';
	 }

	 if ( $options['p_videowhisper_provider_record'] ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . get_permalink( $options['p_videowhisper_provider_record'] ) . '"><i class="video icon"></i>' . __( 'Record', 'paid-membership' ) . '</a>';
	 }

	 if ( $options['p_videowhisper_provider_subscriptions'] ) {
		 $htmlCode .= ' <a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' small button" href="' . get_permalink( $options['p_videowhisper_provider_subscriptions'] ) . '"><i class="lock icon"></i>' . __( 'Setup Subscriptions', 'paid-membership' ) . '</a>';
	 }

	 $htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message">' . __( 'This page displays your digital content assets.', 'paid-membership' ) . '</div>';

	 $htmlCode .= self::poweredBy();

	 return $htmlCode;
	}


	function videowhisper_content_upload( $atts ) {

		$options = get_option( 'VWpaidMembershipOptions' );

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . __( 'Login is required to upload content!', 'paid-membership' ) . '</div>';
		}

		$current_user = wp_get_current_user();
		$userName     = sanitize_text_field( $options['userName'] );
		if ( ! $userName ) {
			$userName = 'user_nicename';
		}
		$username = $current_user->$userName;

		if ( ! self::hasPriviledge( $options['shareList'] ) ) {
			return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . __( 'You do not have permissions to share content!', 'video-share-vod' ) . '</div>';
		}

		$atts = shortcode_atts(
			array(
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

		self::enqueueUI();

		// plupload + jquery ui  widget
		wp_enqueue_script( 'jquery' );
		wp_enqueue_script( 'jquery-ui-core' );
		wp_enqueue_script( 'jquery-ui-button' );
		wp_enqueue_script( 'jquery-ui-progressbar' );
		wp_enqueue_script( 'jquery-ui-widget' );
		wp_enqueue_script( 'plupload' );

		wp_enqueue_style( 'jquery-ui-css', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui/jquery-ui.min.css' );
		wp_enqueue_style( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/css/jquery.ui.plupload.css' );
		wp_enqueue_script( 'plupload2-widget', dirname( plugin_dir_url( __FILE__ ) ) . '/interface/jquery.ui.plupload/jquery.ui.plupload.min.js', array( 'plupload' ) );

		if ( $atts['category'] ) {
			$categories = '<input type="hidden" name="category" id="category" value="' . esc_attr( $atts['category'] ) . '"/>';
		} else {
			$categories = '<div class="field"><label for="category">' . __( 'Category', 'video-share-vod' ) . ' </label>' . wp_dropdown_categories( 'show_count=0&echo=0&name=category&hide_empty=0&class=ui+dropdown' ) . '</div>';
		}

		if ( $atts['playlist'] ) {
			$playlists = '<div class="field"><label for="playlist">' . __( 'List', 'video-share-vod' ) . ' </label>' . $esc_html( atts['playlist'] ) . '<input type="hidden" name="playlist" id="playlist" value="' . $atts['playlist'] . '"/></div>';
		} elseif ( current_user_can( 'edit_users' ) ) {
			$playlists = '<div class="field"><label for="playlist">' . __( 'List(s)', 'video-share-vod' ) . ': </label> <input size="48" maxlength="64" type="text" name="playlist" id="playlist" value="' . $username . '" class="text-input" placehoder="(comma separated)"/> ';
		} else {
			$playlists = '<div class="field"><label for="playlist">' . __( 'List', 'video-share-vod' ) . ' </label> ' . esc_html( $username ) . ' <input type="hidden" name="playlist" id="playlist" value="' . esc_attr( $username ) . '"/></div> ';
		}

		if ( $atts['owner'] ) {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . esc_attr( $atts['owner'] ) . '"/>';
		} else {
			$owners = '<input type="hidden" name="owner" id="owner" value="' . intval( $current_user->ID ) . '"/>';
		}

		if ( $atts['tag'] != '_none' ) {
			if ( $atts['tag'] ) {
				$tags = '<div class="field"><label for="playlist">' . __( 'Tags', 'video-share-vod' ) . ' </label>' . esc_html( $atts['tag'] ) . '<input type="hidden" name="tag" id="tag" value="' . esc_attr( $atts['tag'] ) . '"/></div>';
			} else {
				$tags = '<div class="field"><label for="tag">' . __( 'Tag(s)', 'video-share-vod' ) . ' </label><input size="48" maxlength="64" type="text" name="tag" id="tag" value="" class="text-input" placeholder="comma separated tags, for all files that will be uploaded"/></div>';
			}
		}

		if ( $atts['description'] != '_none' ) {
			if ( $atts['description'] ) {
				$descriptions = '<div class="field"><label for="description">' . __( 'Description', 'video-share-vod' ) . ' </label>' . esc_attr( $atts['description'] ) . '<input type="hidden" name="description" id="description" value="' . $atts['description'] . '"/></div>';
			} else {
				$descriptions = '<div class="field"><label for="description">' . __( 'Description', 'video-share-vod' ) . ' </label><textarea rows="2" name="description" id="description" class="text-input" placeholder="description, for all files that will be uploaded"/></textarea></div>';
			}
		}

		if ( $atts['picture'] != '_none' ) {
			if ( $atts['picture'] ) {
				$pictures = '<input type="hidden" name="picture" id="picture" value="' . esc_attr( $atts['picture'] ) . '"/>';
			} else {
				$pictures = '<div class="field><label for="picture">' . __( 'Default Picture', 'paid-membership' ) . ' </label> ' . self::pictureDropdown( $current_user->ID, 0 ) . __( 'A previously uploaded picture can be associated to document uploads. Most content types like videos, pictures have own thumbnails.', 'paid-membership' ) . ' </div>';
			}
		} else {
			$pictures = '<input type="hidden" name="picture" id="picture" value="0"/>';
		}

		$htmlCode       = '';
		$interfaceClass = $options['interfaceClass'];

		if ( $_POST['upload'] == 'VideoWhisper' ) {
			$htmlCode .= '<div class ="ui message"> ' . __( 'Submission Results', 'video-share-vod' ) . ':';

			$category_id = intval( $_POST['category'] );
			$owner_id    = intval( $_POST['owner'] );
			$description = wp_encode_emoji( sanitize_text_field( $_POST['description'] ) );
			$picture     = intval( $_POST['picture'] );

			// if csv sanitize as array
			$playlist = sanitize_text_field( $_POST['playlist'] );
			if ( strpos( $playlist, ',' ) !== false ) {
				$playlists = explode( ',', $playlist );
				foreach ( $playlists as $key => $value ) {
					$playlists[ $key ] = sanitize_file_name( trim( $value ) );
				}
				$playlist = $playlists;
			}

			$tag = sanitize_text_field( $tag );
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
				return '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . __( 'Only admin can upload for other users!', 'paid-membership' ) . '</div>';
			}
			if ( ! $owner_id ) {
				$owner = $current_user->ID;
			}

			if ( ! $playlist ) {
				$playlist = $current_user->user_nicename;
			}

			$uploader_count = intval( $_POST['uploader_count'] );
			// $htmlCode .= '<br>Files: ' . $uploader_count;

			$targetDir = sanitize_text_field( $options['uploadsPath'] ) . '/plupload/';
			if ( ! file_exists( $options['uploadsPath'] ) ) {
				mkdir( $options['uploadsPath'] );
			}
			if ( ! file_exists( $targetDir ) ) {
				mkdir( $targetDir );
			}

			if ( $uploader_count > 0 ) {
				for ( $i = 0; $i < $uploader_count; $i++ ) {
					$name   = sanitize_file_name( $_POST[ 'uploader_' . $i . '_name' ] );
					$status = sanitize_text_field( $_POST[ 'uploader_' . $i . '_status' ] );

					$el    = array_shift( explode( '.', $name ) );
					$title = ucwords( str_replace( '-', ' ', $el ) );

					$path = $targetDir . $name;

					if ( file_exists( $path ) ) {
						$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );

						// handle downloads using internal MicroPayments - Downloads feature
						if ( in_array( $ext, self::extensions_download() ) ) {
							if ( $options['downloads'] ) {
								$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . self::importFile( $path, $title, $owner, $playlist, $category_id, $tag, $description, $picture ) . '</div>';
							} else {
								'<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Downloads are disabled from plugin settings. </div>';
							}
						}

						// VideoShareVOD plugin
						if ( class_exists( 'VWvideoShare' ) ) {
							if ( in_array( $ext, \VWvideoShare::extensions_video() ) ) {
								$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . \VWvideoShare::importFile( $path, $title, $owner_id, $playlist, $category_id, $tag, $description ) . '</div>';
							}
						}

						// Picture Gallery plugin
						if ( class_exists( 'VWpictureGallery' ) ) {
							if ( in_array( $ext, \VWpictureGallery::extensions_picture() ) ) {
								$htmlCode .= '<div class="ui segment ' . $interfaceClass . '">' . \VWpictureGallery::importFile( $path, $title, $owner_id, $playlist, $category_id, $tag, $description ) . '</div>';
							}
						}
					} else {
						$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'Missing upload: ' . $name . ' Upload can fail due to restricted filename (like extra dots or special characters), unsupported extension, incorrect upload path configuration or folder permissions, web hosting upload restrictions or upload timeout.</div>';
					}
				}
			} else {
				$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'No uploads received with form submission: uploader_count=0 . Try using Start Upload button from widget or a different browser.' . '</div>';

				foreach ( $_POST as $name => $value ) {
					$htmlCode .= '<br> - ' . esc_html( stripslashes( $name ) ) . ' = ';
					$htmlCode .= nl2br( esc_html( stripslashes( $value ) ) );
				}
			}

			if ( $options['p_videowhisper_content_seller'] ) {
				$htmlCode .= '<p> ' . ' <a class="ui label small" href="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"><i class="boxes icon"></i>' . __( 'My Assets', 'paid-membership' ) . '</a> ' . __( 'Details for each item can be later edited individually from assets page.', 'paid-membership' ) . '</p>';
			}

			$htmlCode .= '</div><h4 class="ui header">Add more:</H4>';
		}

		// file types support

		$mime_types = '';
		if ( $options['downloads'] ) {
			$mime_types .= ( $mime_types ? ', ' : '' ) . '{title : "Documents", extensions : "' . implode( ',', self::extensions_download() ) . '"}';
		}
		if ( class_exists( 'VWvideoShare' ) ) {
			$mime_types .= ( $mime_types ? ', ' : '' ) . '{title : "Videos", extensions : "' . implode( ',', \VWvideoShare::extensions_video() ) . '"}';
		}
		if ( class_exists( 'VWpictureGallery' ) ) {
			$mime_types .= ( $mime_types ? ', ' : '' ) . '{title : "Pictures", extensions : "' . implode( ',', \VWpictureGallery::extensions_picture() ) . '"}';
		}
		if ( ! $mime_types ) {
			return $htmlCode . '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment orange">' . 'To support uploads, enable Downloads or VideoShareVOD / Picture Gallery plugins!' . '</div>';
		}

		$ajaxurl = admin_url() . 'admin-ajax.php?action=vwpm_plupload';

		$thisPage = self::getCurrentURLfull();

		if ( $options['p_videowhisper_content_seller'] ) {
			$info = '<p> ' . ' <a class="ui label small" href="' . get_permalink( $options['p_videowhisper_content_seller'] ) . '"><i class="boxes icon"></i>' . __( 'My Assets', 'paid-membership' ) . '</a> ' . __( 'Details for each item can be later edited individually from assets page.', 'paid-membership' ) . '</p>';
		}

		$t_files   = __( 'Add Files', 'paid-membership' );
		$t_details = __( 'Add Common Details', 'paid-membership' );
		$t_submit  = __( 'Submit', 'paid-membership' );

		$htmlCode .= <<<HTMLCODE
<form class="ui $interfaceClass form" id="uploaderForm" method="post" action="$thisPage">
<h4 class="ui header"><i class="file video icon"></i> 1. $t_files</H4>

	<div id="uploader">
		<p>PLupload could not be loaded or your browser doesn't have Flash, Silverlight or HTML5 support.</p>
	</div>

<h4 class="ui header"><i class="list icon"></i> 2. $t_details</H4>

<fieldset>
$info
$categories
$playlists
$tags
$descriptions
$owners
$pictures
</fieldset>



<h4 class="ui header"><i class="save icon"></i> 3. $t_submit</H4>
<input type="hidden" id="upload" name="upload" value="VideoWhisper" />

<input  class="ui button" type="submit" value="Submit" />

</form>

<script type="text/javascript">
// Initialize the widget when the DOM is ready
jQuery(function() {
	jQuery("#uploader").plupload({

		// General settings
		runtimes : 'html5,flash,silverlight,html4',
		url : '$ajaxurl',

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
		return $htmlCode;
	}


	// ajax handler for plupload
	function vwpm_plupload() {

		$options = get_option( 'VWpaidMembershipOptions' );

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
		if ( $_SERVER['REQUEST_METHOD'] == 'OPTIONS' ) {
			exit; // finish preflight CORS requests here
		}

		if ( ! is_user_logged_in() ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 201, "message": "User login required for upload."}, "id" : "id"}' );
			exit;
		}

		// Settings
		$targetDir = sanitize_text_field( $options['uploadsPath'] ) . '/plupload';
		// $targetDir = 'uploads';
		$cleanupTargetDir = true; // Remove old files
		$maxFileAge       = 6 * 3600; // Temp file age in seconds 6h

		// Create target dir
		if ( ! file_exists( $options['uploadsPath'] ) ) {
			mkdir( $options['uploadsPath'] );
		}

		if ( ! file_exists( $options['uploadsPath'] ) ) {
			@mkdir( $options['uploadsPath'] );
		}

		if ( ! file_exists( $targetDir ) ) {
			@mkdir( $targetDir );
		}

		// Get a file name
		if ( isset( $_REQUEST['name'] ) ) {
			$fileName = sanitize_file_name( $_REQUEST['name'] );
		} elseif ( ! empty( $_FILES ) ) {
			$fileName = sanitize_file_name( $_FILES['file']['name'] );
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

		// Chunking might be enabled
		$chunk  = isset( $_REQUEST['chunk'] ) ? intval( $_REQUEST['chunk'] ) : 0;
		$chunks = isset( $_REQUEST['chunks'] ) ? intval( $_REQUEST['chunks'] ) : 0;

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
					@unlink( $tmpfilePath );
				}
			}
			closedir( $dir );
		}

		// Open temp file
		if ( ! $out = @fopen( "{$filePath}.part", $chunks ? 'ab' : 'wb' ) ) {
			die( '{"jsonrpc" : "2.0", "error" : {"code": 102, "message": "Failed to open output stream."}, "id" : "id"}' );
		}

		if ( ! empty( $_FILES ) ) {
			if ( $_FILES['file']['error'] || ! is_uploaded_file( $_FILES['file']['tmp_name'] ) ) {
				die( '{"jsonrpc" : "2.0", "error" : {"code": 103, "message": "Failed to move uploaded file."}, "id" : "id"}' );
			}

			// Read binary input stream and append it to temp file
			if ( ! $in = @fopen( $_FILES['file']['tmp_name'], 'rb' ) ) {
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

		// Check if file has been uploaded
		if ( ! $chunks || $chunk == $chunks - 1 ) {
			// Strip the temp .part suffix off
			rename( "{$filePath}.part", $filePath );
			// completed
		}

		// Return Success JSON-RPC response
		die( '{"jsonrpc" : "2.0", "result" : null, "id" : "id"}' );
	}


	function videowhisper_content( $atts ) {

		self::enqueueUI();

		// checks
		if ( ! is_user_logged_in() ) {
			return 'Only registered users can own content!' . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'paid-membership' ) . '</a>';
		}

		$options      = get_option( 'VWpaidMembershipOptions' );
		$current_user = wp_get_current_user();

		$htmlCode .= '<h4>' . __( 'My Purchased Items', 'paid-membership' ) . '</h4>';

		if ( function_exists( 'wc_get_order_types' ) ) {
			// GET USER ORDERS (COMPLETED + PROCESSING)
			$customer_orders = get_posts(
				array(
					'numberposts' => -1,
					'meta_key'    => '_customer_user',
					'meta_value'  => $current_user->ID,
					'post_type'   => wc_get_order_types(),
					'post_status' => 'wc-completed', // Only orders with "completed" status
				// 'post_status' => array_keys( wc_get_is_paid_statuses()),
				)
			);

			$purchasedProduct = 0;

			// LOOP THROUGH ORDERS AND GET PRODUCT IDS
			if ( ! $customer_orders ) {
				$htmlCode .= 'No purchases, yet.';
			} else {
				$product_ids = array();
				foreach ( $customer_orders as $customer_order ) {
					$order = wc_get_order( $customer_order->ID );
					$items = $order->get_items();
					foreach ( $items as $item ) {
						$product_id = $item->get_product_id();    // https://docs.woocommerce.com/wc-apidocs/class-WC_Order_Item_Product.html
						$product    = get_post( $product_id );
						$htmlCode  .= '<a class="ui button small" href="' . get_permalink( $product_id ) . '"> <i class="box icon"></i> ' . esc_html( $product->post_title ) . '</a> <i class="money bill alternate icon"></i>' . $item->get_total() . '<br>';
					}
				}
			}
		} else {
			$htmlCode .= 'WooCommerce is required for purchase list.';
		}

		$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' message">' . __( 'This page displays your digital content purchases, for easy access.', 'paid-membership' ) . '</div>' . self::poweredBy();

		return $htmlCode;
	}


	function videowhisper_wallet( $atts ) {
		$options = get_option( 'VWpaidMembershipOptions' );

		if ( ! is_user_logged_in() ) {
			return __( '<a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login for Wallet', 'paid-membership' ) );
		}

		$current_user = wp_get_current_user();

		// process any package purchases for this user
		self::packages_process( $current_user->ID );

		$htmlCode = '
<a class="ui ' . esc_attr( $options['interfaceClass'] ) . ' labeled button" tabindex="0" href="' . get_permalink( $options['p_videowhisper_my_wallet'] ) . '">
  <div class="ui green button">
    <i class="money bill alternate icon"></i>
  </div>
  <div class="ui left pointing label label">
  ' . self::balance( $current_user->ID ) . '
  </div>
</a>';

		return $htmlCode;
	}


	function videowhisper_my_wallet( $atts ) {
		$options = get_option( 'VWpaidMembershipOptions' );

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return __( 'Login to manage wallet!', 'paid-membership' ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'paid-membership' ) . '</a>';
		}

		$user_ID = get_current_user_id();

		// process any package purchases for this user
		self::packages_process( $user_ID );

		$htmlCode .= '<div class="ui green ' . esc_attr( $options['interfaceClass'] ) . ' segment form">';
		$htmlCode .= '<h4>' . __( 'Active balance', 'paid-membership' ) . ': ' . self::balance( $user_ID ) . '</h4>';
		$htmlCode .= __( 'All Balances', 'paid-membership' ) . ': ' . self::balances( $user_ID );
		$htmlCode .= '</div>';

		if ( shortcode_exists( 'mycred_buy_form' ) ) {
			$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment form"><h4>MyCred</h4>' . do_shortcode( '[mycred_buy_form]' ) . '</div>';

			$htmlCode .= '<script>
var $jQ = jQuery.noConflict();
$jQ(document).ready(function(){
$jQ(":submit.btn").addClass("ui button");
$jQ("[name=mycred_buy]").addClass("ui dropdown v-select");
});
</script>';
		}

		if ( shortcode_exists( 'woo-wallet' ) ) {
			$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment form"><h4>TeraWallet - WooCommerce</h4>' . do_shortcode( '[woo-wallet]' ) . '</div>';
		};

		return $htmlCode;
	}


	function videowhisper_membership_buy( $atts ) {

		$options = get_option( 'VWpaidMembershipOptions' );

		self::enqueueUI();

		if ( ! is_user_logged_in() ) {
			return stripslashes( $options['loginMessage'] ) . '<BR><a class="ui button primary qbutton" href="' . wp_login_url() . '">' . __( 'Login', 'paid-membership' ) . '</a>  <a class="ui button secondary qbutton" href="' . wp_registration_url() . '">' . __( 'Register', 'paid-membership' ) . '</a>';
		}

		$user_ID = get_current_user_id();

		$memberships = $options['memberships'];

		$htmlCode .= '<div class="ui ' . esc_attr( $options['interfaceClass'] ) . ' segment form">';

		// setup membership
		if ( isset( $_POST['membership_id'] ) ) {
			$membership_id = (int) $_POST['membership_id'];
			if ( $memberships[ $membership_id ] ) {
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
		if ( $_GET['cancel_membership'] == '1' ) {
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
			if ( $membership['recurring'] ) {
				$htmlCode .= '<BR><a href="' . add_query_arg( 'cancel_membership', '1', $current_url ) . '" class="ui button">Cancel Automated Renewal</a><BR>';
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
					$htmlCode .= '<form class="paid_membership_listing ui ' . esc_attr( $options['interfaceClass'] ) . ' segment" action="' . esc_url( $current_url ) . '" method="post">';
					$htmlCode .= '<h4>' . esc_html( $membership['label'] ) . '</h4>';
					$htmlCode .= 'Role: ' . esc_html( $membership['role'] );
					$htmlCode .= '<br>Duration: ' . esc_html( $membership['expire'] ) . ' days';
					$htmlCode .= '<br>' . ( $membership['recurring'] ? 'Automated Renewal' : 'One Time' );
					$htmlCode .= '<br>Price: ' . esc_html( $membership['price'] );
					$htmlCode .= '<input id="membership_id" name="membership_id" type="hidden" value="' . $i . '">';
					$htmlCode .= '<br><input class="ui button qbutton" id="submit" name="submit" type="submit" value="Buy Now">';
					$htmlCode .= '</form>';
				}
			}

			$htmlCode .= html_entity_decode( stripslashes( $options['customCSS'] ) );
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
		$htmlCode .= ' until ' . date( 'M j G:i:s T Y', $membership['expires'] ) . '';

		$htmlCode .= ', ' . ( $membership['recurring'] ? 'recurring' : 'no renew' );
		if ( $membership['lastCharge'] ) {
			$htmlCode .= ', last paid ' . date( 'M j G:i:s T Y', $membership['lastCharge'] ) . '';
		}

		return $htmlCode;
	}


}
