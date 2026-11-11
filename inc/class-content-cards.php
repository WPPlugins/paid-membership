<?php
/** Read-only public summaries and owner-only management cards. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Content_Cards {

	/** A summary is not a grant to consume a post or its media. */
	public static function public_summary( $post, $options ) {
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || $post->post_password || ! is_post_type_viewable( $post->post_type ) ) { return false; }
		$taxonomies = array( $options['custom_taxonomy'] ?? '' );
		foreach ( array( 'VWvideoShareOptions', 'VWpictureGalleryOptions' ) as $key ) {
			$provider = get_option( $key );
			if ( is_array( $provider ) && is_string( $provider['custom_taxonomy'] ?? null ) ) { $taxonomies[] = $provider['custom_taxonomy']; }
		}
		foreach ( $taxonomies as $taxonomy ) {
			if ( is_string( $taxonomy ) && taxonomy_exists( $taxonomy ) && has_term( 'unpublished', $taxonomy, $post ) ) { return false; }
		}
		if ( 'product' === $post->post_type && taxonomy_exists( 'product_visibility' ) && has_term( 'exclude-from-catalog', 'product_visibility', $post ) ) { return false; }
		return true;
	}

	public static function price( $post, $options ) {
		$amount = 0;
		$unit = is_scalar( $options['currency'] ?? null ) ? (string) $options['currency'] : '';
		switch ( $options['paid_handler'] ?? '' ) {
			case 'micropayments': $amount = get_post_meta( $post->ID, 'micropayments_price', true ); break;
			case 'mycred':
				$sale = get_post_meta( $post->ID, 'myCRED_sell_content', true );
				$amount = is_array( $sale ) ? ( $sale['price'] ?? 0 ) : 0;
				break;
			case 'woocommerce':
				$id = get_post_meta( $post->ID, 'vw_micropay_productid', true );
				$product = is_numeric( $id ) && (int) $id > 0 ? get_post( (int) $id ) : null;
				$amount = $product && 'product' === $product->post_type ? get_post_meta( $product->ID, '_price', true ) : 0;
				$unit = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
				break;
		}
		if ( ! is_numeric( $amount ) || ! is_finite( (float) $amount ) || (float) $amount <= 0 ) { return ''; }
		/* translators: %1$s: formatted amount, %2$s: configured credit unit or WooCommerce currency code. */
		return trim( sprintf( __( '%1$s %2$s', 'paid-membership' ), number_format_i18n( (float) $amount, 2 ), $unit ) );
	}

	public static function edit_url( $post, $options ) {
		$user = wp_get_current_user();
		$id = $options['p_videowhisper_content_edit'] ?? 0;
		$page = is_numeric( $id ) && (int) $id > 0 ? get_post( (int) $id ) : null;
		if ( empty( $options['editContent'] ) || ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status || ! $user->ID || ! \VWpaidMembership::rolesUser( $options['rolesSeller'] ?? '', $user ) || ( (int) $post->post_author !== (int) $user->ID && ! in_array( 'administrator', $user->roles, true ) ) ) { return ''; }
		return add_query_arg( 'editID', $post->ID, get_permalink( $page ) );
	}

	private static function creator( $post, $owner = false ) {
		$user = get_userdata( $post->post_author );
		$name = $user ? $user->display_name : __( 'Creator unavailable', 'paid-membership' );
		$initial = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 );
		$avatar = $user ? Creator_Storefront::avatar( (int) $user->ID ) : null;
		echo '<div class="vwpm-card__creator"><span class="vwpm-card__avatar" aria-hidden="true">' . ( $avatar ? '<img src="' . esc_url( $avatar['url'] ) . '" width="40" height="40" loading="lazy" decoding="async" alt="">' : esc_html( $initial ) ) . '</span><span>';
		if ( $user ) { echo '<a class="vwpm-card__creator-name" href="' . esc_url( Creator_Storefront::profile_url( $user->ID ) ?: get_author_posts_url( $user->ID ) ) . '">' . esc_html( $name ) . '</a>'; }
		else { echo esc_html( $name ); }
		$date = get_the_date( '', $post );
		if ( $owner ) {
			/* translators: %1$s: the asset's last modified date. */
			$date = sprintf( __( 'Updated %1$s', 'paid-membership' ), get_the_modified_date( '', $post ) );
		}
		echo '<time datetime="' . esc_attr( $owner ? get_post_modified_time( 'c', true, $post ) : get_post_time( 'c', true, $post ) ) . '">' . esc_html( $date ) . '</time></span></div>';
	}

	private static function rating( $post ) {
		$value = get_post_meta( $post->ID, 'rateStarReview_rating', true );
		$count = get_post_meta( $post->ID, 'rateStarReview_ratingNumber', true );
		if ( ! is_numeric( $value ) || $value <= 0 || $value > 1 ) { return; }
		$count = is_numeric( $count ) ? max( 0, (int) $count ) : 0;
		/* translators: %1$s: rating out of five, %2$s: number of ratings. */
		$label = sprintf( _n( 'Rated %1$s out of 5 (%2$s rating)', 'Rated %1$s out of 5 (%2$s ratings)', $count, 'paid-membership' ), number_format_i18n( (float) $value * 5, 1 ), number_format_i18n( $count ) );
		$stars = (int) round( (float) $value * 5 );
		echo '<span class="vwpm-card__rating" aria-label="' . esc_attr( $label ) . '"><span aria-hidden="true">' . esc_html( str_repeat( '★', $stars ) . str_repeat( '☆', 5 - $stars ) ) . '</span><span aria-hidden="true">' . esc_html( number_format_i18n( $count ) ) . '</span></span>';
	}

	/** Dimensions only: no source paths or body media are included in a card. */
	public static function aspect( $post, $poster = false ) {
		$vod = get_option( 'VWvideoShareOptions' ); $gallery = get_option( 'VWpictureGalleryOptions' );
		$video_type = is_array( $vod ) && is_string( $vod['custom_post'] ?? null ) ? $vod['custom_post'] : 'video';
		$picture_type = is_array( $gallery ) && is_string( $gallery['custom_post'] ?? null ) ? $gallery['custom_post'] : 'picture';
		if ( ! in_array( $post->post_type, array( $video_type, $picture_type ), true ) ) { return 4 / 3; }
		$prefix = $video_type === $post->post_type ? 'video' : 'picture';
		$width = get_post_meta( $post->ID, $prefix . '-width', true ); $height = get_post_meta( $post->ID, $prefix . '-height', true );
		if ( ! is_numeric( $width ) || ! is_numeric( $height ) || $width <= 0 || $height <= 0 ) {
			$meta = $poster ?: wp_get_attachment_metadata( get_post_thumbnail_id( $post ) );
			$width = is_array( $meta ) ? ( $meta['width'] ?? 0 ) : 0; $height = is_array( $meta ) ? ( $meta['height'] ?? 0 ) : 0;
		}
		return is_numeric( $width ) && is_numeric( $height ) && $width > 0 && $height > 0 && is_finite( (float) $width / (float) $height ) ? max( .35, min( 3, (float) $width / (float) $height ) ) : 4 / 3;
	}

	/** Provider owns voting, identity, category eligibility and any payment workflow. */
	public static function social( $post, $options ) {
		if ( empty( $options['rateStarReview'] ) ) { return; }
		$stars = ! empty( $options['listingStars'] ?? 1 ); $likes = ! empty( $options['listingLikes'] ?? 1 );
		if ( is_callable( array( '\\VWrateStarReview', 'listing_summary' ) ) ) {
			echo \VWrateStarReview::listing_summary( $post->ID, array( 'stars' => $stars, 'likes' => $likes ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Provider returns context-escaped listing markup.
		} elseif ( $stars ) { self::rating( $post ); }
	}

	/** Only the VOD provider's explicitly approved independent public clip. */
	public static function hover_preview( $post, $options ) {
		if ( empty( $options['listingHoverPreview'] ?? 1 ) || ! self::public_summary( $post, $options ) || ! is_callable( array( '\\VideoWhisper\\VideoShareVOD\\Public_Preview', 'resolve' ) ) ) { return; }
		$preview = \VideoWhisper\VideoShareVOD\Public_Preview::resolve( $post->ID );
		if ( ! is_array( $preview ) || ! is_string( $preview['url'] ?? null ) ) { return; }
		echo '<video class="vwpm-hover-preview" data-vwpm-preview="' . esc_url( $preview['url'] ) . '" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"></video>';
	}

	/** Only a public projection, or a verified current owner's management projection. */
	public static function render( $post, $options, $scope = 'public', $receipt = '' ) {
		if ( ! $post instanceof \WP_Post ) { return; }
		$owner = 'creator' === $scope && get_current_user_id() && (int) $post->post_author === get_current_user_id() && \VWpaidMembership::rolesUser( $options['rolesSeller'] ?? '', wp_get_current_user() );
		if ( 'creator' === $scope && ! $owner ) { return; }
		if ( ! $owner && ! self::public_summary( $post, $options ) ) { return; }
		$type = get_post_type_object( $post->post_type );
		if ( ! $type ) { return; }
		$url = get_permalink( $post );
		$edit = self::edit_url( $post, $options );
		$published = self::public_summary( $post, $options );
		// A live offer price is not the buyer's historical payment amount or grant.
		$price = 'buyer' === $scope ? '' : self::price( $post, $options );
		$tier = 'buyer' === $scope ? 0 : get_post_meta( $post->ID, 'vw_subscription_tier', true );
		$roles = 'buyer' === $scope ? array() : get_post_meta( $post->ID, 'vwpm_roles', true );
		$poster = Library_Poster::resolve( $post->ID );
		$aspect = self::aspect( $post, $poster );
		echo '<article class="videowhisperContent vwpm-card" data-content-id="' . esc_attr( $post->ID ) . '" data-vwpm-aspect="' . esc_attr( (string) $aspect ) . '" style="--vwpm-aspect:' . esc_attr( (string) $aspect ) . '">';
		self::creator( $post, $owner );
		echo '<div class="vwpm-card__preview">';
		if ( $published ) { echo '<a href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">'; }
		// Prefer an explicitly published preview; preserve established merchandising elsewhere.
		$image = $poster ? $poster['url'] : get_the_post_thumbnail_url( $post, 'post-thumbnail' );
		if ( $image ) { echo '<img class="vwpm-card__image" src="' . esc_url( $image ) . '" alt="" loading="lazy" decoding="async">'; }
		else { echo '<span class="vwpm-card__placeholder" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span>'; }
		if ( $published ) { self::hover_preview( $post, $options ); }
		if ( $published ) { echo '</a>'; }
		$audio = Audio_Download::descriptor( $post );
		echo '<span class="vwpm-card__type">' . esc_html( $audio ? __( 'Audio', 'paid-membership' ) : $type->labels->singular_name ) . '</span>';
		$duration = get_post_meta( $post->ID, 'video-duration', true );
		if ( 'video' === $post->post_type && is_numeric( $duration ) && $duration > 0 && $duration < 604800 ) { echo '<span class="vwpm-card__duration">' . esc_html( gmdate( $duration >= 3600 ? 'H:i:s' : 'i:s', (int) $duration ) ) . '</span>'; }
		echo '</div><div class="vwpm-card__body"><h3 class="vwpm-card__title">';
		if ( $published ) { echo '<a href="' . esc_url( $url ) . '">' . esc_html( $post->post_title ) . '</a>'; }
		else { echo esc_html( $post->post_title ); }
		echo '</h3>';
		echo Audio_Download::render_metadata( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped descriptor markup.
		echo Audio_Download::render_sample( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Approved, escaped independent sample only.
		echo wp_kses_post( Membership_Availability::notice( $post->ID ) );
		$site_plans = Site_Memberships::rule( $post->ID );
		$has_offers = $site_plans || $price || ( is_numeric( $tier ) && $tier > 0 ) || ( is_array( $roles ) && $roles ) || $owner;
		if ( $has_offers ) { echo '<div class="vwpm-card__offers">'; }
		if ( $site_plans ) { echo '<span class="vwpm-badge">' . esc_html__( 'Site membership', 'paid-membership' ) . '</span>'; }
		if ( $price ) { echo '<span class="vwpm-badge vwpm-badge--price">' . esc_html( $price ) . '</span>'; }
		if ( is_numeric( $tier ) && $tier > 0 ) { echo '<span class="vwpm-badge">' . esc_html__( 'Subscription', 'paid-membership' ) . '</span>'; }
		if ( is_array( $roles ) && $roles ) { echo '<span class="vwpm-badge">' . esc_html__( 'Members only', 'paid-membership' ) . '</span>'; }
		if ( $owner ) { $status = get_post_status_object( $post->post_status ); echo '<span class="vwpm-badge vwpm-badge--status">' . esc_html( $status ? $status->label : $post->post_status ) . '</span>'; }
		if ( $has_offers ) { echo '</div>'; }
		if ( $receipt ) { echo '<p class="vwpm-card__receipt">' . esc_html( $receipt ) . '</p>'; }
		self::social( $post, $options );
		echo '<div class="vwpm-card__actions">';
		if ( $published ) { echo '<a class="ui tiny button vwpm-action" href="' . esc_url( $url ) . '">' . esc_html__( 'View item', 'paid-membership' ) . '<span aria-hidden="true"> →</span></a>'; }
		if ( $edit && ( $owner || 'public' === $scope ) ) { echo '<a class="ui tiny basic button vwpm-action vwpm-action--secondary" href="' . esc_url( $edit ) . '">' . '<i class="edit outline icon" aria-hidden="true"></i>' . esc_html__( 'Edit', 'paid-membership' ) . '</a>'; }
		echo '</div></div></article>';
	}
}
