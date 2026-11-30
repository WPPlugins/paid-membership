<?php
/**
 * Provide native Connect to the WordPress.org edition of FansPaysite.
 *
 * @package PaidMembership
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		if ( 'fanspaysite' !== get_template() || ! defined( 'FANSPAYSITE_CONNECT_PLUGIN_TRANSPORT' ) ||
			class_exists( \VideoWhisper\Connect\FansPaysite\CRM_Connection::class, false ) ) {
			return;
		}

		require_once __DIR__ . '/class-fanspaysite-connect.php';
		\VideoWhisper\Connect\FansPaysite\CRM_Connection::boot();
		add_action( 'fanspaysite_connect_render', array( \VideoWhisper\Connect\FansPaysite\CRM_Connection::class, 'render_native' ) );
	}
);
