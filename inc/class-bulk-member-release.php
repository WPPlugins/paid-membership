<?php
/** Explicit, reviewed release rules for new drafts; never schedules publication. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Bulk_Member_Release {
	const LIMIT = 20;
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 281 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}
	public static function assets( $hook ) {
		if ( ! self::allowed() || ! is_string( $hook ) || ! str_ends_with( $hook, '_page_vwpm-draft-releases' ) ) { return; }
		$file = dirname( __DIR__ ) . '/paid-membership.php';
		wp_enqueue_script( 'vwpm-bulk-member-release', plugins_url( 'interface/bulk-member-release.js', $file ), array(), '4.19.0', true );
		wp_enqueue_style( 'vwpm-bulk-member-release', plugins_url( 'interface/bulk-member-release.css', $file ), array(), '4.19.0' );
	}
	public static function allowed() { return \VideoWhisper\Media\Approval_V1::member( get_current_user_id() ) && current_user_can( 'manage_options' ); }
	public static function menu() { add_submenu_page( 'paid-membership', __( 'Review draft member releases', 'paid-membership' ), __( 'Draft release calendar', 'paid-membership' ), 'manage_options', 'vwpm-draft-releases', array( __CLASS__, 'screen' ) ); }
	public static function toolbar( $bar ) { if ( self::allowed() && $bar->get_node( 'videowhisper-micropayments' ) ) { $bar->add_node( array( 'id' => 'vwpm-draft-releases', 'parent' => 'videowhisper-micropayments', 'title' => esc_html__( 'Draft release calendar', 'paid-membership' ), 'href' => admin_url( 'admin.php?page=vwpm-draft-releases' ) ) ); } }
	private static function error() { return new \WP_Error( 'vwpm_bulk_review', __( 'The reviewed selection changed or could not be verified. Reload the draft release calendar and preview again; no batch was applied.', 'paid-membership' ) ); }
	private static function unavailable() { return new \WP_Error( 'vwpm_bulk_database', __( 'Batch saving is unavailable on this database connection. Use the native item editors, or ask your host to check the native WordPress MySQL/MariaDB connection, InnoDB tables and persistent object-cache settings. No batch was applied.', 'paid-membership' ) ); }
	private static function types() { return array_values( array_filter( Site_Memberships::types(), static function ( $t ) { return post_type_exists( $t ) && ! in_array( $t, array( 'attachment', 'revision', 'vw_media_job' ), true ); } ) ); }
	/** Eligibility never adopts old content or replaces an existing delayed policy. */
	public static function eligible( $id ) {
		if ( ! self::allowed() || ! is_int( $id ) || $id < 1 || ! current_user_can( 'edit_post', $id ) ) { return false; }
		$p = get_post( $id ); $v = Membership_Availability::record( $id ); $plans = Site_Memberships::rule( $id );
		return $p && 'draft' === $p->post_status && in_array( $p->post_type, self::types(), true ) && $v && ! is_wp_error( $v ) && ! $v['sealed'] && 'off' === $v['mode'] && $plans && ! array_filter( $plans, static function ( $plan ) { return ! Site_Memberships::plan( $plan ); } );
	}
	private static function fingerprint( $id ) {
		$p = get_post( $id, ARRAY_A );
		$meta = get_post_meta( $id );
		// Editor heartbeats and unrelated account activity do not change reviewed content or approval.
		unset( $meta['_edit_lock'] );
		$author = (int) ( $p['post_author'] ?? 0 ); $user = get_userdata( $author );
		$approval = array( \VideoWhisper\Media\Approval_V1::member( $author ), $user ? $user->roles : array(), get_user_meta( $author, 'vw_media_trust_s' . get_current_blog_id(), true ) );
		return hash( 'sha256', maybe_serialize( array( $p, $meta, get_option( 'vw_media_approval_v1' ), $approval ) ) );
	}
	private static function identity() { return hash_hmac( 'sha256', get_current_blog_id() . ':' . home_url( '/' ) . ':' . get_current_user_id() . ':' . wp_get_session_token(), wp_salt( 'auth' ) ); }
	/** Read-only proposal, bound to the site, administrator session and exact retained state. */
	public static function preview( $input ) {
		if ( ! self::allowed() || ! is_array( $input ) ) { return self::error(); }
		$ids = $input['ids'] ?? null; $mode = $input['mode'] ?? null; $interval = $input['interval'] ?? null;
		if ( ! is_array( $ids ) || ! $ids || count( $ids ) > self::LIMIT || ! in_array( $mode, array( 'calendar_utc', 'source_days' ), true ) || ! is_string( $interval ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,3})$/D', $interval ) || (int) $interval > 3650 || ( $input['timezone'] ?? null ) !== wp_timezone_string() ) { return self::error(); }
		$seen = array(); $items = array();
		foreach ( $ids as $index => $raw ) {
			if ( ! is_int( $index ) || ! is_string( $raw ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $raw ) || isset( $seen[ $raw ] ) || ! self::eligible( (int) $raw ) ) { return self::error(); }
			$seen[ $raw ] = true; $id = (int) $raw;
			$in = array( 'vwpm_availability_mode' => $mode );
			if ( 'calendar_utc' === $mode ) {
				$start = Membership_Availability::input_value_v1( array( 'vwpm_availability_mode' => $mode, 'vwpm_availability_date' => $input['date'] ?? null ) );
				if ( false === $start ) { return self::error(); }
				$base = ( new \DateTimeImmutable( '@' . $start ) )->setTimezone( wp_timezone() );
				$local = $base->setTime( 12, 0 )->modify( '+' . ( count( $items ) * (int) $interval ) . ' days' )->format( 'Y-m-d' ) . 'T' . $base->format( 'H:i' );
				$in['vwpm_availability_date'] = $local;
			} else {
				$days = $input['days'] ?? null;
				if ( ! is_string( $days ) || ! preg_match( '/^(?:0|[1-9][0-9]{0,3})$/D', $days ) ) { return self::error(); }
				$in['vwpm_availability_days'] = (string) ( (int) $days + count( $items ) * (int) $interval );
			}
			$value = Membership_Availability::input_value_v1( $in );
			$plans = Site_Memberships::rule( $id );
			if ( false === $value || ( 'source_days' === $mode && ! array_filter( $plans, static function ( $plan ) use ( $value ) { return Site_Memberships::plan( $plan )['days'] > $value; } ) ) ) { return self::error(); }
			$items[] = array( 'id' => $id, 'fingerprint' => self::fingerprint( $id ), 'input' => $in, 'value' => $value );
		}
		$data = array( 'schema' => 1, 'identity' => self::identity(), 'expires' => time() + 15 * MINUTE_IN_SECONDS, 'timezone' => wp_timezone_string(), 'plans_revision' => Site_Memberships::revision(), 'items' => $items );
		$payload = base64_encode( wp_json_encode( $data ) );
		return array( 'payload' => $payload, 'signature' => hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ), 'data' => $data );
	}
	/** InnoDB row locks serialize native publication with this short, all-or-nothing batch. */
	private static function begin() {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Fixed engine/transaction checks and bounded core-row locks; no request-derived SQL identifiers.
		$engines = $wpdb->get_col( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (%s,%s)', $wpdb->posts, $wpdb->postmeta ) );
		if ( 2 !== count( $engines ) || array_filter( $engines, static function ( $v ) { return 'innodb' !== strtolower( (string) $v ); } ) || '1' !== (string) $wpdb->get_var( 'SELECT @@autocommit' ) ) { return false; }
		// SET TRANSACTION refuses an existing transaction instead of implicitly committing somebody else's work.
		$old = $wpdb->suppress_errors( true );
		$ok = false !== $wpdb->query( 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED' ) && false !== $wpdb->query( 'START TRANSACTION' );
		$wpdb->suppress_errors( $old );
		return $ok;
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
	}
	/** Native administrator + nonce + signed exact preview; rollback on any stale or failed item. */
	public static function apply( $payload, $signature, $nonce ) {
		if ( ! self::allowed() || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_bulk_releases_' . get_current_blog_id() ) || ! is_string( $payload ) || strlen( $payload ) > 32768 || ! is_string( $signature ) || ! hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ), $signature ) ) { return self::error(); }
		$data = json_decode( base64_decode( $payload, true ) ?: '', true );
		if ( ! is_array( $data ) || 1 !== ( $data['schema'] ?? null ) || ! is_string( $data['identity'] ?? null ) || ! hash_equals( self::identity(), $data['identity'] ) || ! is_int( $data['expires'] ?? null ) || $data['expires'] < time() || $data['expires'] > time() + 15 * MINUTE_IN_SECONDS || ( $data['timezone'] ?? null ) !== wp_timezone_string() || ( $data['plans_revision'] ?? null ) !== Site_Memberships::revision() || ! is_array( $data['items'] ?? null ) || ! $data['items'] || count( $data['items'] ) > self::LIMIT ) { return self::error(); }
		global $wpdb;
		// This first adapter requires core wpdb and request-local caching; other setups keep individual native editing.
		if ( 'wpdb' !== get_class( $wpdb ) || wp_using_ext_object_cache() ) { return self::unavailable(); }
		$config_lock = \VWpaidMembership::financial_lock( 'site-plan-config' );
		if ( ! $config_lock ) { return self::error(); }
		$started = false; $committed = false; $ids = array();
		$retries = $wpdb->reconnect_retries; $errors = $wpdb->suppress_errors( true );
		// A reconnect must not retry a policy write outside this owned transaction. Restored in finally.
		$wpdb->reconnect_retries = 0;
		try {
			foreach ( $data['items'] as $item ) { if ( ! is_array( $item ) || ! is_int( $item['id'] ?? null ) || ! self::eligible( $item['id'] ) ) { return self::error(); } $ids[] = $item['id']; }
			if ( count( array_unique( $ids ) ) !== count( $ids ) ) { return self::error(); }
			if ( ! self::begin() ) { return self::unavailable(); }
			$started = true; $sorted = $ids; sort( $sorted, SORT_NUMERIC );
			foreach ( $sorted as $id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared core row lock prevents publication or post edits during the reviewed batch.
				if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $id ) ) !== $id ) { return self::error(); }
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared lock on existing object metadata, including retained availability and plan rule.
				$wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d FOR UPDATE", $id ) );
				clean_post_cache( $id );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fixed setting names; serialize native timezone/config changes until this batch ends.
			$wpdb->get_col( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name IN (%s,%s,%s) FOR UPDATE", Site_Memberships::OPTION, 'timezone_string', 'gmt_offset' ) );
			wp_cache_delete( 'alloptions', 'options' );
			foreach ( array( Site_Memberships::OPTION, 'timezone_string', 'gmt_offset' ) as $key ) { wp_cache_delete( $key, 'options' ); }
			if ( $data['plans_revision'] !== Site_Memberships::revision() || $data['timezone'] !== wp_timezone_string() ) { return self::error(); }
			foreach ( $data['items'] as $item ) {
				$id = $item['id'];
				if ( ! self::eligible( $id ) || ! is_string( $item['fingerprint'] ?? null ) || ! hash_equals( self::fingerprint( $id ), $item['fingerprint'] ) || ! is_array( $item['input'] ?? null ) || Membership_Availability::input_value_v1( $item['input'] ) !== ( $item['value'] ?? null ) ) { return self::error(); }
			}
			foreach ( $data['items'] as $item ) {
				$id = $item['id'];
				$in = $item['input'] + array( 'vwpm_site_rule_present' => '1', 'vwpm_site_rule_nonce' => wp_create_nonce( 'vwpm_site_rule_' . $id ), 'vwpm_site_rule_revision' => hash( 'sha256', maybe_serialize( get_post_meta( $id, Site_Memberships::RULE, true ) ) ), 'vwpm_site_plans' => Site_Memberships::rule( $id ), 'vwpm_availability_present' => '1', 'vwpm_availability_nonce' => wp_create_nonce( 'vwpm_availability_' . get_current_blog_id() . '_' . $id ), 'vwpm_availability_revision' => Membership_Availability::revision( $id ), 'vwpm_availability_timezone' => $data['timezone'] );
				$result = Site_Memberships::save_content_rule_v1( $id, $in );
				if ( is_wp_error( $result ) ) { return self::error(); }
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Commit only after every native save succeeded; no financial or publication mutation.
			if ( false === $wpdb->query( 'COMMIT' ) ) { return new \WP_Error( 'vwpm_bulk_unknown', __( 'The batch result could not be confirmed. Review the selected drafts in their native editors before retrying. Native publication and originals were not changed.', 'paid-membership' ) ); }
			$committed = true;
			return count( $ids );
		} finally {
			if ( $started && ! $committed ) { $wpdb->query( 'ROLLBACK' ); } // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Roll back this owned transaction only.
			foreach ( $ids as $id ) { clean_post_cache( $id ); }
			$wpdb->reconnect_retries = $retries; $wpdb->suppress_errors( $errors );
			\VWpaidMembership::financial_unlock( $config_lock );
		}
	}
	private static function table( $data ) {
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Draft', 'paid-membership' ) . '</th><th>' . esc_html__( 'Retained site plans', 'paid-membership' ) . '</th><th>' . esc_html__( 'Reviewed member release', 'paid-membership' ) . '</th></tr></thead><tbody>';
		foreach ( $data['items'] as $item ) {
			$labels = array(); foreach ( Site_Memberships::rule( $item['id'] ) as $plan ) { $labels[] = Site_Memberships::plan( $plan )['label']; }
			/* translators: %d: elapsed days from one independently current membership payment. */
			$release = 'calendar_utc' === $item['input']['vwpm_availability_mode'] ? wp_date( 'Y-m-d H:i T', $item['value'] ) : sprintf( _n( '%d day after payment', '%d days after payment', $item['value'], 'paid-membership' ), $item['value'] );
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $item['id'], 'raw' ) ) . '">' . esc_html( get_the_title( $item['id'] ) ) . '</a></td><td>' . esc_html( implode( ', ', $labels ) ) . '</td><td>' . esc_html( $release ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	public static function screen() {
		if ( ! self::allowed() ) { return; }
		nocache_headers(); $proposal = null;
		echo '<div class="wrap vwpm-bulk-release"><h1><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span> ' . esc_html__( 'Draft release calendar', 'paid-membership' ) . '</h1><p>' . esc_html__( 'Review when new drafts become available through their already selected site plans. This does not schedule WordPress publication or approve content. Native purchases, creator subscriptions, approvals and originals are retained.', 'paid-membership' ) . '</p>';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified before either POST operation below.
		$in = wp_unslash( $_POST );
		if ( isset( $in['vwpm_bulk_action'] ) ) {
			if ( ! is_string( $in['_wpnonce'] ?? null ) || ! wp_verify_nonce( $in['_wpnonce'], 'vwpm_bulk_releases_' . get_current_blog_id() ) ) { $result = self::error(); }
			elseif ( 'preview' === $in['vwpm_bulk_action'] ) { $proposal = self::preview( $in ); $result = is_wp_error( $proposal ) ? $proposal : null; }
			elseif ( 'apply' === $in['vwpm_bulk_action'] && '1' === ( $in['confirm'] ?? null ) ) { $result = self::apply( $in['payload'] ?? null, $in['signature'] ?? null, $in['_wpnonce'] ); }
			else { $result = self::error(); }
			if ( null !== $result ) {
				/* translators: %d: number of drafts whose member release rules were saved. */
				$message = is_wp_error( $result ) ? $result->get_error_message() : sprintf( _n( 'Saved the reviewed release rule on %d draft. Publish or submit it separately in its native editor.', 'Saved the reviewed release rules on %d drafts. Publish or submit them separately in their native editors.', $result, 'paid-membership' ), $result );
				echo '<div class="notice ' . ( is_wp_error( $result ) ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( $message ) . '</p></div>';
			}
		}
		if ( is_array( $proposal ) ) {
			echo '<h2>' . esc_html__( 'Review this exact selection', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Rows keep the displayed order. Each draft currently has no extra release delay. This preview expires after 15 minutes; any changed content or policy requires a new preview.', 'paid-membership' ) . '</p>'; self::table( $proposal['data'] );
			echo '<form method="post">'; wp_nonce_field( 'vwpm_bulk_releases_' . get_current_blog_id() );
			echo '<input type="hidden" name="vwpm_bulk_action" value="apply"><input type="hidden" name="payload" value="' . esc_attr( $proposal['payload'] ) . '"><input type="hidden" name="signature" value="' . esc_attr( $proposal['signature'] ) . '"><p><label><input type="checkbox" name="confirm" value="1" required> ' . esc_html__( 'I reviewed every date and selected plan. Keep these items as drafts.', 'paid-membership' ) . '</label></p>';
			submit_button( __( 'Apply reviewed release rules', 'paid-membership' ) ); echo '</form><p><a href="' . esc_url( admin_url( 'admin.php?page=vwpm-draft-releases' ) ) . '">' . esc_html__( 'Cancel and choose again', 'paid-membership' ) . '</a></p>';
		} else {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Bounded read-only native paging.
			$raw_page = isset( $_GET['release_page'] ) && is_string( $_GET['release_page'] ) ? sanitize_text_field( wp_unslash( $_GET['release_page'] ) ) : '';
			$page = preg_match( '/^[1-9][0-9]{0,2}$/D', $raw_page ) ? (int) $raw_page : 1;
			$types = self::types(); $posts = $types ? get_posts( array( 'post_type' => $types, 'post_status' => 'draft', 'posts_per_page' => 61, 'offset' => ( $page - 1 ) * 60, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'no_found_rows' => true ) ) : array();
			echo '<form method="post">'; wp_nonce_field( 'vwpm_bulk_releases_' . get_current_blog_id() );
			echo '<input type="hidden" name="vwpm_bulk_action" value="preview"><input type="hidden" name="timezone" value="' . esc_attr( wp_timezone_string() ) . '"><h2>' . esc_html__( '1. Choose eligible new drafts', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Select up to 20 items. Only new, unpublished drafts with valid site plans and no extra release delay are eligible. Assign plans in each native editor first. Selections follow the displayed order.', 'paid-membership' ) . '</p>';
			$found = 0; foreach ( array_slice( $posts, 0, 60 ) as $post ) { if ( self::eligible( $post->ID ) ) { ++$found; echo '<p><label><input type="checkbox" name="ids[]" value="' . esc_attr( $post->ID ) . '"> ' . esc_html( get_the_title( $post ) ) . '</label> <a href="' . esc_url( get_edit_post_link( $post->ID, 'raw' ) ) . '">' . esc_html__( 'Review draft', 'paid-membership' ) . '</a></p>'; } }
			if ( ! $found ) { echo '<p>' . esc_html__( 'No eligible drafts on this page. Create a new draft, assign its site plans, then return here.', 'paid-membership' ) . '</p>'; }
			echo '<h2>' . esc_html__( '2. Choose the release sequence', 'paid-membership' ) . '</h2><p><label for="vwpm-bulk-mode">' . esc_html__( 'Release rule', 'paid-membership' ) . '</label> <select name="mode" id="vwpm-bulk-mode"><option value="calendar_utc">' . esc_html__( 'On calendar dates', 'paid-membership' ) . '</option><option value="source_days">' . esc_html__( 'Days after membership payment', 'paid-membership' ) . '</option></select></p><p><label for="vwpm-bulk-date">' . esc_html__( 'First calendar release (site local time)', 'paid-membership' ) . '</label> <input id="vwpm-bulk-date" type="datetime-local" name="date"></p><p><label for="vwpm-bulk-days">' . esc_html__( 'First paid-start delay in elapsed days', 'paid-membership' ) . '</label> <input id="vwpm-bulk-days" type="number" min="0" max="3650" name="days" value="0"></p><p><label for="vwpm-bulk-interval">' . esc_html__( 'Days between rows (zero uses the same release)', 'paid-membership' ) . '</label> <input id="vwpm-bulk-interval" type="number" min="0" max="3650" name="interval" value="7"></p>';
			/* translators: %s: the configured WordPress timezone. */
			echo '<p>' . esc_html( sprintf( __( 'Calendar timezone: %s. Preview the exact dates before saving.', 'paid-membership' ), wp_timezone_string() ) ) . '</p>';
			submit_button( __( 'Preview release sequence', 'paid-membership' ), 'primary', 'submit', true, $found ? array() : array( 'disabled' => 'disabled' ) ); echo '</form><p>';
			if ( $page > 1 ) { echo '<a class="button" href="' . esc_url( add_query_arg( 'release_page', $page - 1 ) ) . '">' . esc_html__( 'Previous drafts', 'paid-membership' ) . '</a> '; }
			if ( count( $posts ) > 60 && $page < 999 ) { echo '<a class="button" href="' . esc_url( add_query_arg( 'release_page', $page + 1 ) ) . '">' . esc_html__( 'More drafts', 'paid-membership' ) . '</a>'; } echo '</p>';
		}
		echo '<details><summary>' . esc_html__( 'What changes, and what stays native?', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Calendar sequences use the same local wall time across days; ambiguous daylight-saving times are refused. Paid-start delays use each independently current payment and must fit at least one selected plan term. This screen never buys access, changes expiry, publishes, approves, edits media or replaces existing delayed/published policies. Atomic batch saving requires the native WordPress MySQL/MariaDB connection, InnoDB content tables and no persistent object-cache drop-in. Other setups keep individual native editing. If anything changes during review, the whole batch is refused.', 'paid-membership' ) . '</p></details><p><a href="' . esc_url( admin_url( 'admin.php?page=vwpm-publication' ) ) . '">' . esc_html__( 'Publication readiness', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=vwpm-site-memberships' ) ) . '">' . esc_html__( 'Review site plans and checkout', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Site timezone', 'paid-membership' ) . '</a></p></div>';
	}
}
Bulk_Member_Release::boot();
