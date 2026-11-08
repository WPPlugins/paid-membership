<?php
/** Reviewed creator capture and listing choices, separate from commerce setup.
 * @package PaidMembership
 */
namespace VideoWhisper\PaidContent;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Quick presets never grant roles, create pages or configure payments. */
final class Creator_Onboarding {
	private const OPTION = 'VWpaidMembershipOptions';
	private const TTL = 1800;

	public static function boot() {
		add_action( 'admin_post_vwpm_creator_quick', array( __CLASS__, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}
	public static function enqueue() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only asset selection.
		if ( current_user_can( 'manage_options' ) && isset( $_GET['page'] ) && is_string( $_GET['page'] ) && 'vwpm-creator-setup' === $_GET['page'] ) {
			wp_enqueue_script( 'vwpm-creator-onboarding', plugins_url( 'interface/creator-onboarding.js', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '1.0.0', true );
		}
	}
	private static function fields() {
		$layouts = array( 'legacy', 'grid', 'list', 'feed', 'justified' );
		return array( 'creatorPublishMode' => array( 'review', 'direct' ), 'catalogLayout' => $layouts, 'workspaceLayout' => $layouts, 'catalogLayoutSelector' => array( '0', '1' ) );
	}
	private static function choices( $input ) {
		if ( ! is_array( $input ) || array_diff( array_keys( $input ), array_keys( self::fields() ) ) ) { return false; }
		$out = array();
		foreach ( self::fields() as $key => $values ) {
			if ( ! is_string( $input[ $key ] ?? null ) || ! in_array( $input[ $key ], $values, true ) ) { return false; }
			$out[ $key ] = $input[ $key ];
		}
		return $out;
	}
	private static function key() { return 'vwpm_creator_quick_' . get_current_blog_id(); }
	private static function error( $code = 'invalid' ) {
		$messages = array(
			'permission' => __( 'You cannot change creator quick setup.', 'paid-membership' ),
			'invalid' => __( 'The quick setup request is unavailable. Preview your choices again.', 'paid-membership' ),
			'stale' => __( 'Settings changed after this preview. Preview the current choices again before saving.', 'paid-membership' ),
			'options' => __( 'The current settings need administrator review before quick setup can continue.', 'paid-membership' ),
		);
		return new \WP_Error( 'vwpm_creator_quick_' . $code, $messages[ $code ] ?? $messages['invalid'] );
	}
	/** Read actual option bytes so a cached or concurrent setting cannot be overwritten. */
	private static function raw() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exact, bounded option read is the CAS witness; option/cache filters are not write authority.
		$bytes = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s LIMIT 1", self::OPTION ) );
		if ( null === $bytes ) { return array( 'exists' => false, 'bytes' => null, 'value' => false ); }
		wp_cache_delete( self::OPTION, 'options' ); wp_cache_delete( 'alloptions', 'options' );
		$value = get_option( self::OPTION, false );
		// Native loading must agree exactly with the read witness; filtered or changed settings need review.
		if ( ! is_array( $value ) || maybe_serialize( $value ) !== $bytes ) { return self::error( 'options' ); }
		return array( 'exists' => true, 'bytes' => $bytes, 'value' => $value );
	}
	private static function fingerprint( $raw ) { return hash( 'sha256', serialize( array( get_current_blog_id(), $raw['exists'], $raw['bytes'] ) ) ); }
	private static function selected( $raw ) {
		$options = is_array( $raw['value'] ) ? $raw['value'] : array();
		$defaults = array( 'creatorPublishMode' => 'review', 'catalogLayout' => 'legacy', 'workspaceLayout' => 'legacy', 'catalogLayoutSelector' => '1' );
		foreach ( self::fields() as $key => $values ) { $value = $options[ $key ] ?? $defaults[ $key ]; $defaults[ $key ] = is_scalar( $value ) && in_array( (string) $value, $values, true ) ? (string) $value : $defaults[ $key ]; }
		return $defaults;
	}
	private static function seal( $proposal ) {
		unset( $proposal['seal'] );
		return hash_hmac( 'sha256', serialize( $proposal ), wp_salt( 'nonce' ) );
	}
	private static function pending() {
		$p = get_user_meta( get_current_user_id(), self::key(), true );
		if ( ! is_array( $p ) || 1 !== ( $p['schema'] ?? null ) || get_current_user_id() !== ( $p['owner'] ?? null ) || get_current_blog_id() !== ( $p['blog'] ?? null ) || ! is_int( $p['expires'] ?? null ) || $p['expires'] < time() || ! is_string( $p['token'] ?? null ) || ! preg_match( '/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/', $p['token'] ) || ! self::choices( $p['choices'] ?? null ) || ! self::choices( $p['current'] ?? null ) || ! is_string( $p['fingerprint'] ?? null ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $p['fingerprint'] ) || ! is_string( $p['seal'] ?? null ) || ! hash_equals( self::seal( $p ), $p['seal'] ) ) { return null; }
		return $p;
	}
	/** Store only this actor/blog's presentation proposal, never a copy of payment settings. */
	public static function propose( $input, $nonce ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_creator_quick_preview' ) ) { return self::error( 'permission' ); }
		$choices = self::choices( $input ); $raw = self::raw();
		if ( ! $choices ) { return self::error(); }
		if ( is_wp_error( $raw ) ) { return $raw; }
		$p = array( 'schema' => 1, 'owner' => get_current_user_id(), 'blog' => get_current_blog_id(), 'token' => wp_generate_uuid4(), 'expires' => time() + self::TTL, 'choices' => $choices, 'current' => self::selected( $raw ), 'fingerprint' => self::fingerprint( $raw ) );
		$p['seal'] = self::seal( $p );
		if ( ! update_user_meta( get_current_user_id(), self::key(), $p ) ) { return self::error(); }
		return $p;
	}
	/** Replace only reviewed keys, guarded by exact current database bytes. */
	public static function apply( $token, $nonce ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_string( $token ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vwpm_creator_quick_save_' . $token ) ) { return self::error( 'permission' ); }
		$p = self::pending();
		if ( ! $p || ! hash_equals( $p['token'], $token ) ) { return self::error(); }
		$raw = self::raw();
		if ( is_wp_error( $raw ) ) { return $raw; }
		if ( ! hash_equals( $p['fingerprint'], self::fingerprint( $raw ) ) ) { return self::error( 'stale' ); }
		$before = $raw['value']; $after = is_array( $before ) ? $before : \VWpaidMembership::adminOptionsDefault();
		foreach ( $p['choices'] as $key => $value ) { $after[ $key ] = $value; }
		if ( ! current_user_can( 'manage_options' ) ) { return self::error( 'permission' ); }
		if ( $raw['exists'] && $before === $after ) { $changed = true; }
		elseif ( ! $raw['exists'] ) { $changed = add_option( self::OPTION, $after, '', false ); }
		else {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Native-option compare-and-swap prevents overwriting concurrent unrelated edits.
			$changed = 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=BINARY %s", maybe_serialize( $after ), self::OPTION, $raw['bytes'] ) );
			wp_cache_delete( self::OPTION, 'options' ); wp_cache_delete( 'alloptions', 'options' );
		}
		if ( ! $changed ) { return self::error( 'stale' ); }
		delete_user_meta( get_current_user_id(), self::key(), $p );
		return true;
	}
	/** Separate admin-post route keeps these forms out of the existing creator-home form. */
	public static function handle() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot change creator quick setup.', 'paid-membership' ), '', array( 'response' => 403 ) ); }
		$post = wp_unslash( $_POST );
		$action = is_string( $post['quick_action'] ?? null ) ? $post['quick_action'] : '';
		$nonce = is_string( $post['_wpnonce'] ?? null ) ? $post['_wpnonce'] : '';
		if ( 'preview' === $action ) { $result = self::propose( $post['quick'] ?? null, $nonce ); }
		elseif ( 'save' === $action ) { $result = self::apply( $post['token'] ?? null, $nonce ); }
		else { $result = self::error(); }
		$status = is_wp_error( $result ) ? $result->get_error_code() : ( 'save' === $action ? 'saved' : 'preview' );
		update_user_meta( get_current_user_id(), self::key() . '_notice', $status );
		wp_safe_redirect( admin_url( 'admin.php?page=vwpm-creator-setup#vwpm-creator-quick' ) );
		exit;
	}
	private static function labels() {
		return array( 'creatorPublishMode' => __( 'New audio publication', 'paid-membership' ), 'catalogLayout' => __( 'Public catalog layout', 'paid-membership' ), 'workspaceLayout' => __( 'Buyer and creator workspace layout', 'paid-membership' ), 'catalogLayoutSelector' => __( 'Show frontend layout selector', 'paid-membership' ) );
	}
	private static function texts() {
		$layouts = array( 'legacy' => __( 'Styled tiles', 'paid-membership' ), 'grid' => __( 'Cards', 'paid-membership' ), 'list' => __( 'List', 'paid-membership' ), 'feed' => __( 'Creator feed', 'paid-membership' ), 'justified' => __( 'Justified', 'paid-membership' ) );
		return array( 'creatorPublishMode' => array( 'review' => __( 'Review before publishing', 'paid-membership' ), 'direct' => __( 'Publish directly when permitted', 'paid-membership' ) ), 'catalogLayout' => $layouts, 'workspaceLayout' => $layouts, 'catalogLayoutSelector' => array( '0' => __( 'Hidden', 'paid-membership' ), '1' => __( 'Visible', 'paid-membership' ) ) );
	}
	private static function action( $stage, $token = '' ) {
		echo '<input type="hidden" name="action" value="vwpm_creator_quick"><input type="hidden" name="quick_action" value="' . esc_attr( $stage ) . '">';
		wp_nonce_field( 'save' === $stage ? 'vwpm_creator_quick_save_' . $token : 'vwpm_creator_quick_preview' );
		if ( $token ) { echo '<input type="hidden" name="token" value="' . esc_attr( $token ) . '">'; }
	}
	/** Root inserts this section between the selected creator-home preview and its form. */
	public static function section() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$raw = self::raw(); $labels = self::labels(); $texts = self::texts(); $p = self::pending();
		echo '<section id="vwpm-creator-quick" class="card" style="max-width:900px"><h2>' . esc_html__( 'Capture and listing quick setup', 'paid-membership' ) . '</h2>';
		$notice = get_user_meta( get_current_user_id(), self::key() . '_notice', true );
		if ( is_string( $notice ) && '' !== $notice ) {
			delete_user_meta( get_current_user_id(), self::key() . '_notice', $notice );
			if ( 'saved' === $notice ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Reviewed quick setup saved.', 'paid-membership' ) . '</p></div>'; }
			elseif ( 'preview' !== $notice ) { $code = str_replace( 'vwpm_creator_quick_', '', $notice ); echo '<div class="notice notice-error"><p>' . esc_html( self::error( $code )->get_error_message() ) . '</p></div>'; }
		}
		if ( is_wp_error( $raw ) ) { echo '<p>' . esc_html( $raw->get_error_message() ) . '</p></section>'; return; }
		if ( $p ) {
			$stale = ! hash_equals( $p['fingerprint'], self::fingerprint( $raw ) );
			echo '<h3>' . esc_html__( 'Review quick setup changes', 'paid-membership' ) . '</h3><table class="widefat striped"><thead><tr><th>' . esc_html_x( 'Setting', 'setup comparison column', 'paid-membership' ) . '</th><th>' . esc_html_x( 'Current', 'setup comparison column', 'paid-membership' ) . '</th><th>' . esc_html_x( 'Selected', 'setup comparison column', 'paid-membership' ) . '</th></tr></thead><tbody>';
			$current = self::selected( $raw );
			foreach ( $p['choices'] as $key => $value ) { echo '<tr><th>' . esc_html( $labels[ $key ] ) . '</th><td>' . esc_html( $texts[ $key ][ $current[ $key ] ] ) . '</td><td>' . esc_html( $texts[ $key ][ $value ] ) . '</td></tr>'; }
			echo '</tbody></table>';
			if ( $stale ) { echo '<p>' . esc_html( self::error( 'stale' )->get_error_message() ) . '</p>'; }
			else { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; self::action( 'save', $p['token'] ); echo '<p><button class="button button-primary">' . esc_html__( 'Save reviewed quick setup', 'paid-membership' ) . '</button></p></form>'; }
		}
		echo '<p>' . esc_html__( 'Publication mode applies only to new audio from the unified creator-media workflow. Review is the default. Direct publication still requires the creator’s existing native and configured publishing permissions. Existing drafts, uploads, purchases and access rules remain unchanged.', 'paid-membership' ) . '</p><form method="post" class="vwpm-creator-quick-fields" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		self::action( 'preview' );
		echo '<p>' . esc_html__( 'Presets fill these fields only. Preview the changes before saving.', 'paid-membership' ) . '</p><p>';
		foreach ( array( array( __( 'Review-first', 'paid-membership' ), array( 'creatorPublishMode' => 'review' ) ), array( __( 'Fast testing', 'paid-membership' ), array( 'creatorPublishMode' => 'direct', 'catalogLayoutSelector' => '1' ) ) ) as $preset ) { echo '<button type="button" class="button" data-vwpm-quick-preset="' . esc_attr( wp_json_encode( $preset[1] ) ) . '">' . esc_html( $preset[0] ) . '</button> '; }
		echo '</p><p class="description">' . esc_html__( 'Fast testing selects direct publication and visible layout choices. It does not change roles, prices, wallets or existing content.', 'paid-membership' ) . '</p>';
		$selected = $p ? $p['choices'] : self::selected( $raw );
		foreach ( $labels as $key => $label ) { echo '<p><label><strong>' . esc_html( $label ) . '</strong><br><select name="quick[' . esc_attr( $key ) . ']">'; foreach ( $texts[ $key ] as $value => $text ) { echo '<option value="' . esc_attr( $value ) . '"' . selected( $selected[ $key ], (string) $value, false ) . '>' . esc_html( $text ) . '</option>'; } echo '</select></label></p>'; }
		echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Preview quick setup', 'paid-membership' ) . '</button></p></form>';
        echo '<section class="card" style="max-width:900px"><h2>' . esc_html__( 'Private media readiness', 'paid-membership' ) . '</h2><p>' . esc_html__( 'New audio and video can use private originals outside the web root. Existing files keep their current storage and access settings.', 'paid-membership' ) . '</p><ul>';
        echo '<li>' . esc_html( \VideoWhisper\Media\Private_Origin_V1::root() ? __( 'Private storage is configured.', 'paid-membership' ) : __( 'Private storage needs hosting setup before it can be selected.', 'paid-membership' ) ) . '</li>';
        echo '<li>' . esc_html( \VideoWhisper\Media\Private_Origin_V1::tools() ? __( 'WebM preparation tools are available. Each recording is checked before it is marked ready.', 'paid-membership' ) : __( 'Recorder WebM needs host-configured FFmpeg and FFprobe before playback preparation can complete.', 'paid-membership' ) ) . '</li></ul><p>' . esc_html__( 'Use Add media, Review and Save in the creator workspace. Set the price and audience in the destination editor. Samples and posters must be separate files approved for public use.', 'paid-membership' ) . '</p><details><summary>' . esc_html__( 'Hosting requirements', 'paid-membership' ) . '</summary><p>' . esc_html__( 'Configure VIDEOWHISPER_PRIVATE_MEDIA_ROOT outside every public web root, with access for the site’s PHP service. For recorder WebM, configure VIDEOWHISPER_FFMPEG_BINARY and VIDEOWHISPER_FFPROBE_BINARY as local executable paths. Confirm that no hosting alias serves the private folder. Failed preparation retains the original privately for review and retry.', 'paid-membership' ) . '</p><p>' . esc_html__( 'Private delivery currently supports native progressive audio and video. Private HLS, remote storage and automatic migration of older public files need separate qualification.', 'paid-membership' ) . '</p></details></section>';
        echo '<p>' . esc_html__( 'Recorder audio requires WebM in Downloads file extensions and WordPress upload settings. Existing extension restrictions are retained; review them before recording.', 'paid-membership' ) . '</p>';
		self::links();
		echo '</section>';
	}
	private static function links() {
		if ( ! function_exists( 'is_plugin_active' ) ) { require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
		echo '<details><summary>' . esc_html__( 'Optional integrations and advanced settings', 'paid-membership' ) . '</summary><p>' . esc_html__( 'MicroPayments works independently. These links do not install plugins, activate them or create accounts.', 'paid-membership' ) . '</p><p>';
		foreach ( array( array( 'video-posts-webcam-recorder', 'videoposts.php', 'Recorder', 'admin.php?page=recorder-setup' ), array( 'video-share-vod', 'video-share-vod.php', 'Video Share VOD', 'admin.php?page=video-share-creator' ), array( 'picture-gallery', 'picture-gallery.php', 'Picture Gallery', 'admin.php?page=picture-gallery' ), array( 'rate-star-review', 'rate-star-review.php', 'Rate Star Review', 'admin.php?page=rate-star-review' ) ) as $plugin ) {
			$active = is_plugin_active( $plugin[0] . '/' . $plugin[1] );
			$url = $active ? admin_url( $plugin[3] ) : ( current_user_can( 'install_plugins' ) && wp_is_file_mod_allowed( 'plugins' ) ? self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $plugin[0] ) : 'https://wordpress.org/plugins/' . $plugin[0] . '/' );
			/* translators: %1$s: optional plugin name; %2$s: current active or inactive status. */
			$text = sprintf( __( '%1$s: %2$s', 'paid-membership' ), $plugin[2], $active ? __( 'Active setup', 'paid-membership' ) : __( 'Not active', 'paid-membership' ) );
			echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a> ';
		}
		echo '</p><p>';
		foreach ( array( 'downloads' => __( 'Audio formats and download storage', 'paid-membership' ), 'share' => __( 'Sharing and publishing permissions', 'paid-membership' ), 'billing' => __( 'Wallet and billing settings', 'paid-membership' ), 'listings' => __( 'Listing controls', 'paid-membership' ) ) as $tab => $label ) { echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=paid-membership&tab=' . $tab ) ) . '">' . esc_html( $label ) . '</a> '; }
		echo '</p></details>';
	}
}
