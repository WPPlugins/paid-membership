<?php
/** Optional release dates on new site-plan content; never an independent grant. */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Membership_Availability {
	const META   = '_vwpm_availability_v1';
	const MARKER = '__vwpm_availability_v1__';
	private static $publishing = array();

	public static function boot() {
		add_action( 'wp_after_insert_post', array( __CLASS__, 'lifecycle' ), 20, 4 );
		add_action( 'transition_post_status', array( __CLASS__, 'publishing' ), 10, 3 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'prepublish' ), 90, 4 );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'editor_assets' ) );
		add_action( 'wp_ajax_vwpm_save_member_availability_v1', array( __CLASS__, 'ajax_save' ) );
	}

	/** Review-before-publish: a failed first policy save must never publish an unguarded body. */
	public static function prepublish( $data, $postarr, $unsanitized, $update ) {
		$id = isset( $postarr['ID'] ) && is_numeric( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		if ( ! $id || ! $update || ! in_array( $data['post_status'] ?? null, array( 'publish', 'future' ), true ) || 'publish' === get_post_status( $id ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $id ) || ! in_array( get_post_type( $id ), Site_Memberships::types(), true ) ) {
			return $data;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- This only retains a native draft; authorization and nonce are checked below, and the mutation handler checks them independently.
		$in = wp_unslash( $_POST );
		if ( '1' !== ( $in['vwpm_availability_present'] ?? null ) || '1' !== ( $in['vwpm_site_rule_present'] ?? null ) ) {
			return $data;
		}
		$v = self::record( $id );
		$plans = $in['vwpm_site_plans'] ?? array();
		$mode = $in['vwpm_availability_mode'] ?? null;
		$value = self::submitted_value( $in );
		$valid_plans = is_array( $plans ) && count( $plans ) <= 20 && ! array_filter( $plans, static function ( $plan ) { return ! Site_Memberships::uuid( $plan ) || ! Site_Memberships::plan( $plan ); } );
		$reviewed = $v && ! is_wp_error( $v ) && $valid_plans && array_values( array_unique( $plans ) ) === Site_Memberships::rule( $id ) && $mode === $v['mode'] && $value === $v['value'] && ( 'calendar_utc' !== $mode || ( $in['vwpm_availability_timezone'] ?? null ) === wp_timezone_string() );
		$reviewed = $reviewed && is_string( $in['vwpm_availability_nonce'] ?? null ) && wp_verify_nonce( $in['vwpm_availability_nonce'], 'vwpm_availability_' . get_current_blog_id() . '_' . $id ) && is_string( $in['vwpm_site_rule_nonce'] ?? null ) && wp_verify_nonce( $in['vwpm_site_rule_nonce'], 'vwpm_site_rule_' . $id ) && is_string( $in['vwpm_site_rule_revision'] ?? null ) && hash_equals( hash( 'sha256', maybe_serialize( get_post_meta( $id, Site_Memberships::RULE, true ) ) ), $in['vwpm_site_rule_revision'] ) && is_string( $in['vwpm_availability_revision'] ?? null ) && hash_equals( self::revision( $id ), $in['vwpm_availability_revision'] );
		if ( ! $reviewed ) {
			$data['post_status'] = 'draft';
			self::error( $id, new \WP_Error( 'vwpm_availability_review', __( 'This item remains a draft. Review its saved membership rules and release time, then publish.', 'paid-membership' ) ) );
		}
		return $data;
	}

	public static function publishing( $new, $old, $post ) {
		$v = self::record( $post->ID );
		if ( 'publish' === $new && 'publish' !== $old && $v && ! is_wp_error( $v ) && ! $v['sealed'] ) {
			self::$publishing[ get_current_blog_id() . ':' . $post->ID ] = true;
		}
	}

	/** Only objects created with this implementation can opt in. Old content is untouched. */
	public static function lifecycle( $id, $post, $update, $before ) {
		if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, Site_Memberships::types(), true ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		$raw = get_post_meta( $id, self::META, true );
		if ( ! $update && '' === $raw ) {
			add_post_meta( $id, self::META, array( 'schema' => 1, 'mode' => 'off', 'value' => 0, 'sealed' => 'publish' === $post->post_status, 'revision' => 1 ), true );
			return;
		}
		$record = self::record( $id );
		if ( $record && ! is_wp_error( $record ) && ! $record['sealed'] && 'publish' === $post->post_status ) {
			$record['sealed'] = true;
			update_post_meta( $id, self::META, $record, $raw );
		}
	}

	public static function record( $id ) {
		$v = get_post_meta( $id, self::META, true );
		if ( '' === $v ) {
			return null;
		}
		if ( ! is_array( $v ) || 5 !== count( $v ) || 1 !== ( $v['schema'] ?? null ) || ! in_array( $v['mode'] ?? null, array( 'off', 'calendar_utc', 'source_days' ), true ) || ! is_int( $v['value'] ?? null ) || ! is_bool( $v['sealed'] ?? null ) || ! is_int( $v['revision'] ?? null ) || $v['revision'] < 1 || ( 'off' === $v['mode'] ? 0 !== $v['value'] : ( 'source_days' === $v['mode'] ? ( $v['value'] < 0 || $v['value'] > 3650 ) : ( $v['value'] < 946684800 || $v['value'] > 4102444800 ) ) ) ) {
			return new \WP_Error( 'vwpm_availability', __( 'This content’s availability needs administrator review. Its saved policy has been retained.', 'paid-membership' ) );
		}
		return $v;
	}

	public static function revision( $id ) {
		$raw = get_post_meta( $id, self::META, true );
		// Publication seals the current policy without invalidating Gutenberg's already reviewed metabox.
		// Every save rereads the server's sealed flag; clients can never write or relax that flag.
		if ( is_array( $raw ) ) {
			unset( $raw['sealed'] );
		}
		return hash( 'sha256', maybe_serialize( $raw ) );
	}

	/** The marker makes older membership software refuse this new policy rather than ignore it. */
	public static function rule( $id, $raw ) {
		if ( '' === $raw ) {
			$raw = array();
		}
		if ( ! is_array( $raw ) ) {
			return $raw;
		}
		$marked = in_array( self::MARKER, $raw, true );
		$record = self::record( $id );
		if ( ( $marked && ! $record ) || is_wp_error( $record ) || ( $record && 'off' !== $record['mode'] && ! $marked ) ) {
			return array( '__invalid__' );
		}
		return array_values( array_filter( $raw, static function ( $value ) { return self::MARKER !== $value; } ) );
	}

	/** Same read-only condition at body, API, library and native full-media gates. */
	public static function available( $id ) {
		$v = self::record( $id );
		return ! is_wp_error( $v ) && ( ! $v || 'off' === $v['mode'] || ( 'calendar_utc' === $v['mode'] && time() >= $v['value'] ) );
	}

	/** One current source must supply the matching plan, paid start, maturity and unexpired term. */
	public static function allows( $id, $plans ) {
		$v = self::record( $id );
		if ( is_wp_error( $v ) || ! is_array( $plans ) ) { return false; }
		if ( ! $v || 'source_days' !== $v['mode'] ) {
			return self::available( $id ) && (bool) array_intersect( $plans, Site_Memberships::active_plans_v1() );
		}
		$now = time();
		foreach ( Site_Memberships::active_sources_v1() as $source ) {
			if ( in_array( $source['plan'], $plans, true ) && $source['starts'] <= $now && $now < $source['ends'] && $now >= $source['starts'] + $v['value'] * DAY_IN_SECONDS ) { return true; }
		}
		return false;
	}

	/** Shared value validation for reviewed native proposals; provides no write authority. */
	public static function input_value_v1( $in ) { return is_array( $in ) ? self::submitted_value( $in ) : false; }

	private static function submitted_value( $in ) {
		$mode = $in['vwpm_availability_mode'] ?? null;
		if ( 'off' === $mode ) { return 0; }
		if ( 'calendar_utc' === $mode ) { return self::date_value( $in['vwpm_availability_date'] ?? null ); }
		$days = $in['vwpm_availability_days'] ?? null;
		return 'source_days' === $mode && is_string( $days ) && preg_match( '/^(?:0|[1-9][0-9]{0,3})$/D', $days ) && (int) $days <= 3650 ? (int) $days : false;
	}

	private static function date_value( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D', $value ) ) {
			return false;
		}
		$zone = wp_timezone();
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, $zone );
		$errors = \DateTimeImmutable::getLastErrors();
		if ( ! $date || ( $errors && ( $errors['warning_count'] || $errors['error_count'] ) ) || $date->format( 'Y-m-d\TH:i' ) !== $value ) {
			return false;
		}
		$stamp = $date->getTimestamp();
		// Reject a repeated local time during a backward DST transition; do not silently pick an offset.
		$changes = $zone->getTransitions( $stamp - DAY_IN_SECONDS, $stamp + DAY_IN_SECONDS );
		if ( is_array( $changes ) ) {
			for ( $i = 1; $i < count( $changes ); ++$i ) {
				$overlap = $changes[ $i - 1 ]['offset'] - $changes[ $i ]['offset'];
				if ( $overlap > 0 && $stamp >= $changes[ $i ]['ts'] - $overlap && $stamp < $changes[ $i ]['ts'] + $overlap ) {
					return false;
				}
			}
		}
		return $stamp >= 946684800 && $stamp <= 4102444800 ? $stamp : false;
	}

	/** Called inside the native object rule save, after capability/nonce and under its object lock. */
	public static function save( $id, $in, $plans ) {
		$raw = get_post_meta( $id, self::META, true );
		$record = self::record( $id );
		if ( is_wp_error( $record ) ) {
			return $record;
		}
		if ( '1' === ( $in['vwpm_availability_present'] ?? null ) ) {
			if ( ! is_string( $in['vwpm_availability_nonce'] ?? null ) || ! wp_verify_nonce( $in['vwpm_availability_nonce'], 'vwpm_availability_' . get_current_blog_id() . '_' . $id ) || ! is_string( $in['vwpm_availability_revision'] ?? null ) || ! hash_equals( self::revision( $id ), $in['vwpm_availability_revision'] ) || ! in_array( $in['vwpm_availability_mode'] ?? null, array( 'off', 'calendar_utc', 'source_days' ), true ) ) {
				return new \WP_Error( 'vwpm_availability', __( 'Availability changed or could not be verified. Reload this item and review the saved settings.', 'paid-membership' ) );
			}
			$mode = $in['vwpm_availability_mode'];
			$value = self::submitted_value( $in );
			if ( false === $value || ( ! $record && 'off' !== $mode ) || ( 'calendar_utc' === $mode && ( $in['vwpm_availability_timezone'] ?? null ) !== wp_timezone_string() ) ) {
				return new \WP_Error( 'vwpm_availability', __( 'Choose a valid release setting on new content. Calendar times must be unambiguous, and delays must be whole elapsed days. Existing content keeps its original access policy.', 'paid-membership' ) );
			}
			if ( 'source_days' === $mode && $plans ) {
				$fits = false;
				foreach ( $plans as $plan_id ) { $plan = Site_Memberships::plan( $plan_id ); if ( $plan && $plan['days'] > $value ) { $fits = true; break; } }
				if ( ! $fits && ( ! $record || 'source_days' !== $record['mode'] || $value > $record['value'] ) ) {
					return new \WP_Error( 'vwpm_availability_term', __( 'This delay does not fit any selected plan’s current term. Choose fewer days or review the site plans. Existing purchased terms have not been changed.', 'paid-membership' ) );
				}
			}
			$sealed = $record && ( $record['sealed'] || ( 'publish' === get_post_status( $id ) && empty( self::$publishing[ get_current_blog_id() . ':' . $id ] ) ) );
			if ( $sealed && 'off' !== $mode && ( $mode !== $record['mode'] || $value > $record['value'] ) ) {
				return new \WP_Error( 'vwpm_availability', __( 'Published availability can be released earlier or turned off. A later or newly restrictive schedule cannot replace its issued policy.', 'paid-membership' ) );
			}
			if ( $record && ( $mode !== $record['mode'] || $value !== $record['value'] ) ) {
				$record['mode'] = $mode;
				$record['value'] = $value;
				++$record['revision'];
			}
		}
		if ( $record && 'off' !== $record['mode'] && ! $plans ) {
			return new \WP_Error( 'vwpm_availability', __( 'Select at least one site plan for scheduled content, or turn off availability before removing its plans.', 'paid-membership' ) );
		}
		if ( $record && $record !== $raw && ! update_post_meta( $id, self::META, $record, $raw ) ) {
			return new \WP_Error( 'vwpm_availability', __( 'Availability could not be saved. Reload and review this item; no original media was changed.', 'paid-membership' ) );
		}
		$marked = in_array( self::MARKER, (array) get_post_meta( $id, Site_Memberships::RULE, true ), true );
		if ( $record && ( 'off' !== $record['mode'] || $marked ) && $plans ) {
			$plans[] = self::MARKER;
		}
		return $plans;
	}

	public static function error( $id, $error ) {
		if ( is_wp_error( $error ) ) {
			set_transient( 'vwpm_availability_notice_' . get_current_user_id(), array( 'id' => $id, 'message' => $error->get_error_message() ), MINUTE_IN_SECONDS );
		}
	}

	public static function notices() {
		$key = 'vwpm_availability_notice_' . get_current_user_id();
		$v = get_transient( $key );
		if ( ! is_array( $v ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $v['id'] ?? 0 ) ) {
			return;
		}
		$screen = get_current_screen(); $post = get_post();
		if ( ! $screen || 'post' !== $screen->base || ! $post || (int) $v['id'] !== $post->ID ) { return; }
		delete_transient( $key );
		echo '<div class="notice notice-error"><p>' . esc_html( $v['message'] ) . ' <a href="' . esc_url( get_edit_post_link( $post->ID, 'raw' ) . '#vwpm-site-plans' ) . '">' . esc_html__( 'Review saved member access', 'paid-membership' ) . '</a></p></div>';
	}

	public static function box( $post ) {
		$v = self::record( $post->ID );
		if ( is_wp_error( $v ) ) {
			echo '<p>' . esc_html( $v->get_error_message() ) . '</p>';
			return;
		}
		echo '<hr><h3><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span> ' . esc_html__( 'Member availability', 'paid-membership' ) . '</h3>';
		if ( ! $v ) {
			echo '<p>' . esc_html__( 'Release dates are available on new content created with the current plugin. This existing item keeps its original access.', 'paid-membership' ) . '</p>';
			return;
		}
		echo '<input type="hidden" name="vwpm_availability_present" value="1"><input type="hidden" name="vwpm_availability_revision" value="' . esc_attr( self::revision( $post->ID ) ) . '"><input type="hidden" name="vwpm_availability_timezone" value="' . esc_attr( wp_timezone_string() ) . '">';
		wp_nonce_field( 'vwpm_availability_' . get_current_blog_id() . '_' . $post->ID, 'vwpm_availability_nonce', false );
		echo '<p><label for="vwpm-availability-mode">' . esc_html__( 'Release through site plans', 'paid-membership' ) . '</label><br><select id="vwpm-availability-mode" name="vwpm_availability_mode"><option value="off" ' . selected( $v['mode'], 'off', false ) . '>' . esc_html__( 'No additional delay', 'paid-membership' ) . '</option><option value="calendar_utc" ' . selected( $v['mode'], 'calendar_utc', false ) . disabled( $v['sealed'] && 'calendar_utc' !== $v['mode'], true, false ) . '>' . esc_html__( 'On a calendar date', 'paid-membership' ) . '</option><option value="source_days" ' . selected( $v['mode'], 'source_days', false ) . disabled( $v['sealed'] && 'source_days' !== $v['mode'], true, false ) . '>' . esc_html__( 'Days after membership payment', 'paid-membership' ) . '</option></select></p>';
		echo '<p data-vwpm-calendar><label for="vwpm-availability-date">' . esc_html__( 'Local release date and time', 'paid-membership' ) . '</label><br><input style="max-width:100%" type="datetime-local" id="vwpm-availability-date" name="vwpm_availability_date" value="' . esc_attr( 'calendar_utc' === $v['mode'] ? wp_date( 'Y-m-d\TH:i', $v['value'] ) : '' ) . '"' . ( $v['sealed'] && 'calendar_utc' === $v['mode'] ? ' max="' . esc_attr( wp_date( 'Y-m-d\TH:i', $v['value'] ) ) . '"' : '' ) . '></p>';
		echo '<p data-vwpm-source-days><label for="vwpm-availability-days">' . esc_html__( 'Elapsed days after payment', 'paid-membership' ) . '</label><br><input type="number" min="0" max="' . esc_attr( $v['sealed'] && 'source_days' === $v['mode'] ? $v['value'] : 3650 ) . '" step="1" id="vwpm-availability-days" name="vwpm_availability_days" value="' . esc_attr( 'source_days' === $v['mode'] ? $v['value'] : 0 ) . '"><br><small>' . esc_html__( 'Count each purchase from its own payment date. Days mean 24-hour periods, and access must fall before that purchase expires. Separate purchases never share age or add their terms together.', 'paid-membership' ) . '</small></p>';
		/* translators: %s: the configured WordPress timezone. */
		echo '<p>' . esc_html( sprintf( __( 'Site timezone: %s. Save member access, review the confirmed release time, then publish.', 'paid-membership' ), wp_timezone_string() ) ) . '</p>';
		echo '<div class="vwpm-availability-current">' . wp_kses_post( self::notice( $post->ID ) ) . '</div>';
		echo '<p><button type="button" class="button button-primary" data-vwpm-save-member-access="' . esc_attr( $post->ID ) . '" hidden><span class="dashicons dashicons-yes" aria-hidden="true"></span> ' . esc_html__( 'Save member access', 'paid-membership' ) . '</button> <button type="button" class="button" data-vwpm-reset-member-access hidden>' . esc_html__( 'Reset unsaved access changes', 'paid-membership' ) . '</button></p><p class="vwpm-availability-save-status" role="status" aria-live="polite"></p>';
		echo '<p class="description">' . esc_html__( 'Member access has a separate save step. An unchanged repeat save keeps the saved policy; a changed policy from another editor requires a fresh review.', 'paid-membership' ) . '</p>';
		echo '<details><summary>' . esc_html__( 'How member availability works', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Select the eligible plans first. Only the site-plan route waits for this release rule. Independent purchases, creator subscriptions, content approval and native viewing rules still apply. Rejoining starts a new source clock; an older overlapping source can expire while a newer one is still waiting. A delay must fit at least one selected plan’s current term. Published schedules can move earlier or be turned off; they cannot be moved later or enabled after unrestricted publication. Originals and membership expiry dates are retained.', 'paid-membership' ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=vwpm-site-memberships' ) ) . '">' . esc_html__( 'Review site plans and checkout', 'paid-membership' ) . '</a></p></details>';
	}

	public static function editor_assets( $hook ) {
		$screen = get_current_screen();
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && in_array( $screen->post_type, Site_Memberships::types(), true ) ) {
			wp_enqueue_style( 'vwpm-membership-availability', plugins_url( 'interface/membership-availability.css', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.21.0' );
			wp_enqueue_script( 'vwpm-membership-availability', plugins_url( 'interface/membership-availability.js', dirname( __DIR__ ) . '/paid-membership.php' ), array( 'wp-data' ), '4.21.0', true );
			wp_localize_script( 'vwpm-membership-availability', 'vwpmMemberAvailability', array(
				'url' => admin_url( 'admin-ajax.php' ),
				'dirty' => __( 'Save member access or reset its unsaved changes before saving or publishing this item.', 'paid-membership' ),
				'working' => __( 'Saving the member access policy…', 'paid-membership' ),
				'failure' => __( 'The save could not be confirmed. Reload this item to review its retained member access before trying again.', 'paid-membership' ),
			) );
		}
	}

	public static function ajax_save() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_send_json_error( array( 'message' => __( 'Use the member access editor to save this policy.', 'paid-membership' ) ), 405 );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The native shared service verifies its object nonce after shape/cookie/capability checks.
		$in = wp_unslash( $_POST );
		$id = $in['post_id'] ?? null;
		if ( ! is_string( $id ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $id ) || ! get_current_user_id() || (int) wp_validate_auth_cookie( '', 'logged_in' ) !== get_current_user_id() || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', (int) $id ) || ! is_string( $in['vwpm_availability_nonce'] ?? null ) || ! wp_verify_nonce( $in['vwpm_availability_nonce'], 'vwpm_availability_' . get_current_blog_id() . '_' . $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Sign in as the site administrator and reload this item before changing member access.', 'paid-membership' ) ), 403 );
		}
		$id = (int) $id;
		$before = hash( 'sha256', maybe_serialize( array( get_post_meta( $id, Site_Memberships::RULE, true ), get_post_meta( $id, self::META, true ) ) ) );
		$result = Site_Memberships::save_content_rule_v1( $id, $in );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		$changed = ! hash_equals( $before, hash( 'sha256', maybe_serialize( array( get_post_meta( $id, Site_Memberships::RULE, true ), get_post_meta( $id, self::META, true ) ) ) ) );
		wp_send_json_success( array(
			'changed' => $changed,
			'message' => $changed ? __( 'Member access saved. Review the release time below, then publish when ready.', 'paid-membership' ) : __( 'Member access is already saved. No access settings were changed.', 'paid-membership' ),
			'label' => trim( wp_strip_all_tags( self::notice( $id ) ) ),
			'rule_revision' => hash( 'sha256', maybe_serialize( get_post_meta( $id, Site_Memberships::RULE, true ) ) ),
			'availability_revision' => self::revision( $id ),
		) );
	}

	public static function purchase_help() {
		return '<details class="vwpm-membership-release-help"><summary><i class="calendar alternate outline icon" aria-hidden="true"></i>' . esc_html__( 'Release dates and your membership term', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Calendar items wait for the stated release date. Other items may require elapsed days after the same current eligible membership payment. An expired or refunded purchase cannot lend its age to a newer purchase; overlapping terms never stack. Rejoining has a new clock, and access can wait again when an older source expires. You still need a current eligible source when opening the item. A purchase does not extend your expiry or reserve releases after your term ends. Separate item purchases and creator subscriptions retain their own native terms.', 'paid-membership' ) . '</p></details>';
	}

	/** Own-current-source explanation only; no grant, persisted countdown or public schedule. */
	public static function viewer_notice( $id ) {
		$v = self::record( $id );
		if ( ! $v || is_wp_error( $v ) || 'source_days' !== $v['mode'] || ! Membership_Woo::actor() ) { return ''; }
		$plans = Site_Memberships::rule( $id ); $next = null; $matched = false; $now = time();
		foreach ( Site_Memberships::active_sources_v1() as $source ) {
			if ( ! in_array( $source['plan'], $plans, true ) ) { continue; }
			$matched = true; $ready = $source['starts'] + $v['value'] * DAY_IN_SECONDS;
			if ( $ready >= $source['ends'] ) { continue; }
			if ( $ready <= $now ) { return ''; }
			$next = null === $next ? $ready : min( $next, $ready );
		}
		if ( ! $matched ) { return ''; }
		Content_Workspace::private_headers();
		if ( null === $next ) {
			$text = __( 'Your current eligible purchases expire before this item’s delay ends. Buying again starts a separate clock. Review the offered term or contact the site; your existing expiry dates have not changed.', 'paid-membership' );
		} else {
			/* translators: %1$s: earliest own-source opening date/time; %2$s: site timezone. */
			$text = sprintf( __( 'Your earliest opening through a current membership is %1$s (%2$s), if that purchase remains active. This does not extend its expiry. Other native viewing rules still apply.', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ), wp_timezone_string() );
		}
		return '<p class="vwpm-availability-note vwpm-availability-own"><i class="clock outline icon" aria-hidden="true"></i><span>' . esc_html( $text ) . '</span></p>';
	}

	/** Promotional calendar date only. No account, order, source or private body is exposed. */
	public static function notice( $id ) {
		$v = self::record( $id );
		if ( ! $v || is_wp_error( $v ) || 'off' === $v['mode'] || ! Site_Memberships::rule( $id ) ) {
			return '';
		}
		if ( 'source_days' === $v['mode'] ) {
			/* translators: %d: number of elapsed 24-hour days after the current membership payment. */
			$text = sprintf( _n( 'Site plans: available %d day after payment.', 'Site plans: available %d days after payment.', $v['value'], 'paid-membership' ), $v['value'] );
			return '<p class="vwpm-availability-note"><i class="hourglass half icon" aria-hidden="true"></i><span>' . esc_html( $text ) . '</span> <span class="vwpm-availability-help" tabindex="0" role="note" title="' . esc_attr__( 'The same current eligible paid source must cover this delay and the viewing time. Separate purchases and creator subscriptions keep their native access.', 'paid-membership' ) . '"><i class="info circle icon" aria-hidden="true"></i><span class="screen-reader-text">' . esc_html__( 'Delay applies to the site-plan route only.', 'paid-membership' ) . '</span></span></p>';
		}
		/* translators: %1$s: site-local release date and time, %2$s: site timezone. */
		$text = sprintf( __( 'Site-plan release: %1$s (%2$s)', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $v['value'] ), wp_timezone_string() );
		if ( time() >= $v['value'] ) {
			/* translators: %1$s: site-local release date and time, %2$s: site timezone. */
			$text = sprintf( __( 'Released to site plans: %1$s (%2$s)', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $v['value'] ), wp_timezone_string() );
		}
		return '<p class="vwpm-availability-note"><i class="calendar alternate outline icon" aria-hidden="true"></i><span>' . esc_html( $text ) . '</span> <span class="vwpm-availability-help" tabindex="0" role="note" title="' . esc_attr__( 'A current eligible membership is still required after release. Separate purchases and creator subscriptions keep their native access.', 'paid-membership' ) . '"><i class="info circle icon" aria-hidden="true"></i><span class="screen-reader-text">' . esc_html__( 'Release applies to the site-plan route only.', 'paid-membership' ) . '</span></span></p>';
	}
}
