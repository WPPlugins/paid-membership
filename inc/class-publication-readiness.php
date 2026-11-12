<?php
/** Private, read-only first-publication guidance and native release records. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Publication_Readiness {
	public static function boot() {
		add_shortcode( 'videowhisper_publication_readiness', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'toolbar' ), 280 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}
	public static function allowed() {
		if ( ! \VideoWhisper\Media\Approval_V1::member( get_current_user_id() ) ) { return false; }
		if ( current_user_can( 'manage_options' ) ) { return true; }
		$options = \VWpaidMembership::getOptions();
		return is_array( $options ) && is_string( $options['rolesSeller'] ?? null ) && Content_Workspace::allowed( 'creator', $options );
	}
	public static function menu() { add_submenu_page( 'paid-membership', __( 'First publication and release readiness', 'paid-membership' ), __( 'Publication readiness', 'paid-membership' ), 'manage_options', 'vwpm-publication', array( __CLASS__, 'screen' ) ); }
	public static function admin_assets( $hook ) {
		if ( current_user_can( 'manage_options' ) && is_string( $hook ) && str_ends_with( $hook, '_page_vwpm-publication' ) ) { self::assets(); }
	}
	private static function assets() {
		Content_Catalog::navigation_assets();
		wp_enqueue_style( 'vwpm-publication', plugins_url( 'interface/publication-readiness.css', dirname( __DIR__ ) . '/paid-membership.php' ), array(), '4.18.0' );
	}
	public static function toolbar( $bar ) {
		if ( current_user_can( 'manage_options' ) && $bar->get_node( 'videowhisper-micropayments' ) ) { $bar->add_node( array( 'id' => 'vwpm-publication', 'parent' => 'videowhisper-micropayments', 'title' => esc_html__( 'Publication readiness', 'paid-membership' ), 'href' => admin_url( 'admin.php?page=vwpm-publication' ) ) ); }
	}
	public static function workspace_link() {
		if ( ! self::allowed() ) { return ''; }
		$o = \VWpaidMembership::getOptions(); $url = Creator_Storefront::page_url( $o['p_videowhisper_content_seller'] ?? 0 );
		return $url ? '<a href="' . esc_url( add_query_arg( 'vwpm_readiness', '1', $url ) ) . '">' . esc_html__( 'First publication', 'paid-membership' ) . '</a>' : '';
	}
	private static function types() { return array_values( array_filter( Site_Memberships::types(), static function ( $t ) { return is_string( $t ) && post_type_exists( $t ) && ! in_array( $t, array( 'attachment', 'revision', 'vw_media_job' ), true ); } ) ); }
	/** Fixed site-local types and current actor; no grant enumeration or side effects. */
	public static function report( $page = 1, $type = '' ) {
		if ( ! self::allowed() ) { return new \WP_Error( 'vwpm_publication', __( 'Publication guidance is unavailable for this account.', 'paid-membership' ) ); }
		$types = self::types();
		if ( ! is_int( $page ) || $page < 1 || $page > 1000 || ! is_string( $type ) || ( '' !== $type && ! in_array( $type, $types, true ) ) ) { return new \WP_Error( 'vwpm_publication', __( 'Choose a valid content type and page.', 'paid-membership' ) ); }
		$args = array( 'post_type' => $type ? array( $type ) : $types, 'post_status' => array( 'draft', 'pending', 'future', 'private', 'publish' ), 'posts_per_page' => 13, 'offset' => ( $page - 1 ) * 12, 'orderby' => array( 'modified' => 'DESC', 'ID' => 'DESC' ), 'no_found_rows' => true );
		if ( ! current_user_can( 'manage_options' ) ) { $args['author'] = get_current_user_id(); }
		$posts = $types ? get_posts( $args ) : array(); $jobs = array();
		foreach ( \VideoWhisper\Media\Jobs_V1::list_jobs() as $job ) {
			if ( ! empty( $job['post_id'] ) && ! isset( $jobs[ $job['post_id'] ] ) && in_array( $job['state'] ?? null, array( 'queued', 'processing', 'complete', 'failed' ), true ) ) { $jobs[ $job['post_id'] ] = $job['state']; }
		}
		$items = array();
		foreach ( array_slice( $posts, 0, 12 ) as $post ) {
			// Object permission precedes titles, membership metadata and approved covers.
			if ( ! current_user_can( 'edit_post', $post->ID ) || ( ! current_user_can( 'manage_options' ) && get_current_user_id() !== (int) $post->post_author ) ) { continue; }
			$items[] = self::item( $post, $jobs[ $post->ID ] ?? '' );
		}
		return array( 'schema' => 1, 'read_only' => true, 'site_id' => get_current_blog_id(), 'page' => $page, 'has_more' => count( $posts ) > 12, 'items' => $items );
	}
	private static function item( $post, $job ) {
		$v = Membership_Availability::record( $post->ID ); $rule = Site_Memberships::rule( $post->ID );
		$plans = array(); $fits = false; $invalid = is_wp_error( $v ) || in_array( '__invalid__', $rule, true );
		foreach ( $rule as $id ) {
			$p = Site_Memberships::plan( $id );
			if ( ! $p ) { $invalid = true; continue; }
			$plans[] = $p['label'];
			if ( is_array( $v ) && 'source_days' === $v['mode'] && $p['days'] > $v['value'] ) { $fits = true; }
		}
		$release = __( 'No additional membership delay', 'paid-membership' );
		if ( $invalid ) { $release = __( 'Saved membership rules need review', 'paid-membership' ); }
		elseif ( is_array( $v ) && 'calendar_utc' === $v['mode'] ) {
			/* translators: %1$s: site-local date/time, %2$s: site timezone. */
			$release = sprintf( __( 'Calendar release: %1$s (%2$s)', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $v['value'] ), wp_timezone_string() );
		} elseif ( is_array( $v ) && 'source_days' === $v['mode'] ) {
			/* translators: %1$d: whole elapsed days after the same current membership payment. */
			$release = sprintf( _n( '%1$d day after membership payment', '%1$d days after membership payment', $v['value'], 'paid-membership' ), $v['value'] );
		}
		$status = get_post_status_object( $post->post_status ); $type = get_post_type_object( $post->post_type );
		return array( 'id' => (int) $post->ID, 'title' => $post->post_title ?: __( 'Untitled content', 'paid-membership' ), 'type' => $type ? $type->labels->singular_name : $post->post_type, 'status' => $status ? $status->label : $post->post_status, 'scheduled' => 'future' === $post->post_status ? get_post_time( 'U', true, $post ) : 0, 'job' => $job, 'plans' => $plans, 'release' => $release, 'policy_review' => $invalid, 'term_review' => is_array( $v ) && 'source_days' === $v['mode'] && ! $fits, 'sealed' => ! $v || ( is_array( $v ) && $v['sealed'] ), 'poster' => Library_Poster::resolve( $post->ID ), 'edit_url' => get_edit_post_link( $post->ID, 'raw' ), 'view_url' => 'publish' === $post->post_status && ! $post->post_password ? get_permalink( $post ) : '' );
	}
	private static function icon( $name ) { return '<i class="' . esc_attr( $name ) . ' icon" aria-hidden="true"></i>'; }
	private static function guide( $items ) {
		$o = \VWpaidMembership::getOptions();
		$draft_url = ''; $view_url = '';
		foreach ( $items as $item ) { if ( ! $draft_url && ! $item['view_url'] && $item['edit_url'] ) { $draft_url = $item['edit_url']; } if ( ! $view_url && $item['view_url'] ) { $view_url = $item['view_url']; } }
		$steps = array(
			array( 'sliders horizontal', __( '1. Check your setup', 'paid-membership' ), __( 'Confirm the creator model, native upload permissions and publishing review. Administrators can review account readiness and hosting requirements.', 'paid-membership' ), current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=vwpm-accounts&tab=readiness' ) : '' ),
			array( 'cloud upload', __( '2. Add a small first item', 'paid-membership' ), __( 'Use the native uploader or optional Media Capture. Keep the source, check its destination and return to preparation status when needed.', 'paid-membership' ), Creator_Storefront::page_url( $o['p_videowhisper_content_upload'] ?? 0 ) ),
			array( 'edit', __( '3. Review the draft', 'paid-membership' ), __( 'Open its editor below. Review the title, description, audience and price. An administrator can save site-plan rules before first publication.', 'paid-membership' ), $draft_url ),
			array( 'image', __( '4. Review public promotion separately', 'paid-membership' ), __( 'Approve an independent poster, trailer or audio sample only when you want it public. A full original is never published as a preview by this report.', 'paid-membership' ), $draft_url ),
			array( 'check circle', __( '5. Publish through native review', 'paid-membership' ), __( 'Use the native editor or assigned reviewer. Preparation, account approval and a publishing permission are separate checks.', 'paid-membership' ), $draft_url ),
			array( 'play circle', __( '6. Test the fan journey', 'paid-membership' ), __( 'Use a separate fan account to check discovery, purchase or membership, full access and return to the library. Your creator view is not a buyer test.', 'paid-membership' ), $view_url ?: Creator_Storefront::page_url( $o['p_videowhisper_content_list'] ?? 0 ) ),
		);
		echo '<details class="vwpm-publication-guide" open><summary>' . self::icon( 'map signs' ) . esc_html__( 'Your first publication', 'paid-membership' ) . '</summary><ol class="vwpm-publication-steps">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped fixed icon helper.
		foreach ( $steps as $step ) {
			echo '<li><h3>' . self::icon( $step[0] ) . esc_html( $step[1] ) . '</h3><p>' . esc_html( $step[2] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped fixed icon helper.
			if ( $step[3] ) { echo '<a class="ui tiny button" href="' . esc_url( $step[3] ) . '">' . esc_html__( 'Open this step', 'paid-membership' ) . '</a>'; }
			echo '</li>';
		}
		echo '</ol></details>';
	}
	public static function shortcode( $atts = array() ) {
		if ( ! self::allowed() ) { return '<p>' . esc_html__( 'Publication guidance is unavailable for this account.', 'paid-membership' ) . '</p>'; }
		Content_Workspace::private_headers();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only paging/filtering; identity comes from the native session.
		$in = wp_unslash( $_GET ); $page = $in['vwpm_ready_page'] ?? '1'; $type = $in['vwpm_ready_type'] ?? '';
		$page = is_string( $page ) && preg_match( '/^[1-9][0-9]{0,3}$/D', $page ) ? (int) $page : 0;
		$r = self::report( $page, $type );
		if ( is_wp_error( $r ) ) { return '<p>' . esc_html( $r->get_error_message() ) . '</p>'; }
		self::assets();
		ob_start();
		echo '<section class="vwpm-publication" aria-label="' . esc_attr__( 'Publication readiness', 'paid-membership' ) . '"><h2>' . self::icon( 'tasks' ) . esc_html__( 'First publication and release readiness', 'paid-membership' ) . '</h2><p>' . esc_html__( 'This private report reads current records. It does not publish, change access, approve public previews, retry jobs or change original media.', 'paid-membership' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped icon helper.
		echo '<nav class="vwpm-publication-actions"><a class="ui tiny button" href="#vwpm-release-timeline">' . esc_html__( 'View release timeline', 'paid-membership' ) . '</a>';
		$options = \VWpaidMembership::getOptions(); $studio = Creator_Storefront::page_url( $options['p_videowhisper_content_seller'] ?? 0 );
		if ( $studio ) { echo '<a class="ui tiny button" href="' . esc_url( $studio ) . '">' . esc_html__( 'My content studio', 'paid-membership' ) . '</a>'; }
		echo '</nav>';
		if ( current_user_can( 'manage_options' ) ) {
			$setup = Setup_Readiness::report();
			if ( is_array( $setup ) ) { foreach ( $setup['rows'] as $row ) { if ( 'review' === $row['status'] ) { echo '<p class="vwpm-ready-warning"><strong>' . esc_html__( 'Next setup review', 'paid-membership' ) . ':</strong> <a href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['label'] ) . '</a> — ' . esc_html( $row['message'] ) . '</p>'; break; } } }
		}
		self::guide( $r['items'] );
		echo '<h2 id="vwpm-release-timeline">' . self::icon( 'calendar alternate outline' ) . esc_html__( 'Release-readiness timeline', 'paid-membership' ) . '</h2><p>' . esc_html__( 'Recent editable content, up to 12 items per page. Publishing time and membership release conditions are separate. Preparation checks show only recent shared jobs; use native status tools for full delivery checks.', 'paid-membership' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped icon helper.
		$base = is_admin() ? admin_url( 'admin.php?page=vwpm-publication' ) : add_query_arg( 'vwpm_readiness', '1', get_permalink() );
		echo '<nav class="ui tiny buttons" aria-label="' . esc_attr__( 'Content type', 'paid-membership' ) . '"><a class="ui button" href="' . esc_url( $base ) . '">' . esc_html__( 'All', 'paid-membership' ) . '</a>';
		foreach ( self::types() as $kind ) { $object = get_post_type_object( $kind ); echo '<a class="ui button' . ( $type === $kind ? ' active' : '' ) . '" href="' . esc_url( add_query_arg( 'vwpm_ready_type', $kind, $base ) ) . '">' . esc_html( $object->labels->name ) . '</a>'; }
		echo '</nav><div class="vwpm-release-timeline">';
		$job_labels = array( 'queued' => __( 'Preparation queued', 'paid-membership' ), 'processing' => __( 'Preparing media', 'paid-membership' ), 'complete' => __( 'Shared preparation completed; verify playback', 'paid-membership' ), 'failed' => __( 'Preparation needs review', 'paid-membership' ) );
		foreach ( $r['items'] as $item ) {
			echo '<article class="vwpm-release-item"><div class="vwpm-release-poster">';
			if ( $item['poster'] ) { echo '<img src="' . esc_url( $item['poster']['url'] ) . '" alt="" width="160" height="90" loading="lazy">'; }
			else { echo self::icon( 'file alternate outline' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped icon helper.
			echo '</div><div><h3>' . esc_html( $item['title'] ) . '</h3><p><span class="ui tiny label">' . esc_html( $item['type'] ) . '</span> <span class="ui tiny label">' . esc_html( $item['status'] ) . '</span></p><p>' . esc_html( $job_labels[ $item['job'] ] ?? __( 'Check native media status', 'paid-membership' ) ) . '</p><p>' . esc_html( $item['release'] ) . '</p>';
			if ( $item['scheduled'] ) {
				/* translators: %1$s: site-local native scheduled publication time. */
				echo '<p>' . esc_html( sprintf( __( 'Native publication scheduled: %1$s', 'paid-membership' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $item['scheduled'] ) ) ) . '</p>';
			}
			echo '<p>' . esc_html( $item['plans'] ? implode( ', ', $item['plans'] ) : __( 'No site-plan alternative selected', 'paid-membership' ) ) . '</p>';
			if ( $item['term_review'] ) { echo '<p class="vwpm-ready-warning">' . esc_html__( 'Review the delay against the selected plans’ current terms. Existing purchases keep their own payment clock and original expiry.', 'paid-membership' ) . '</p>'; }
			if ( $item['sealed'] ) { echo '<p class="vwpm-ready-note">' . esc_html__( 'Existing or published policy: restrictive release changes remain limited by the native editor.', 'paid-membership' ) . '</p>'; }
			echo '<div class="vwpm-publication-actions">';
			if ( $item['edit_url'] ) { echo '<a class="ui tiny button" href="' . esc_url( $item['edit_url'] ) . '">' . self::icon( 'edit' ) . esc_html__( 'Review in editor', 'paid-membership' ) . '</a>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped icon helper.
			if ( $item['view_url'] ) { echo '<a class="ui tiny button" href="' . esc_url( $item['view_url'] ) . '">' . self::icon( 'external alternate' ) . esc_html__( 'Open item', 'paid-membership' ) . '</a>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped icon helper.
			echo '</div></div></article>';
		}
		if ( ! $r['items'] ) { echo '<p>' . esc_html__( 'No editable content on this page. Add a first item or choose another page or content type.', 'paid-membership' ) . '</p>'; }
		echo '</div><nav class="vwpm-publication-actions" aria-label="' . esc_attr__( 'Pagination', 'paid-membership' ) . '">';
		foreach ( array( -1 => __( 'Previous', 'paid-membership' ), 1 => __( 'Next', 'paid-membership' ) ) as $delta => $label ) {
			if ( ( -1 === $delta && $page > 1 ) || ( 1 === $delta && $r['has_more'] && $page < 1000 ) ) { echo '<a class="ui tiny button" href="' . esc_url( add_query_arg( array( 'vwpm_ready_type' => $type, 'vwpm_ready_page' => $page + $delta ), $base ) ) . '">' . esc_html( $label ) . '</a>'; }
		}
		echo '</nav><details><summary>' . esc_html__( 'About these checks and related tools', 'paid-membership' ) . '</summary><p>' . esc_html__( 'This timeline is guidance, not an access or approval decision. Native publishing, current purchases, creator tiers, site-plan terms and each media plugin remain authoritative. Public preview approval is separate from private delivery. No progress or payment records are created by this screen.', 'paid-membership' ) . '</p>';
		if ( current_user_can( 'manage_options' ) ) { echo '<p><a href="' . esc_url( admin_url( 'options-general.php?page=vw-media-workflow' ) ) . '">' . esc_html__( 'Publishing approval and preparation', 'paid-membership' ) . '</a> · <a href="' . esc_url( admin_url( 'admin.php?page=vwpm-site-memberships' ) ) . '">' . esc_html__( 'Site membership settings', 'paid-membership' ) . '</a> · <a href="' . esc_url( Creator_Setup::url() ) . '">' . esc_html__( 'Creator setup and integrations', 'paid-membership' ) . '</a></p>'; }
		echo '</details></section>';
		return ob_get_clean();
	}
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		echo '<div class="wrap">'; Role_Registration::navigation( 'publication' );
		if ( current_user_can( 'manage_options' ) ) { echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=vwpm-draft-releases' ) ) . '"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span> ' . esc_html__( 'Review draft member releases', 'paid-membership' ) . '</a></p>'; }
		echo self::shortcode(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic fields escaped in shortcode().
		echo '</div>';
	}
}
Publication_Readiness::boot();
