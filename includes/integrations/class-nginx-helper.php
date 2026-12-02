<?php
/**
 * Nginx Helper integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the Nginx Helper page cache.
 */
class Nginx_Helper extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'nginx-helper';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'Nginx Helper';
	}

	/**
	 * Whether Nginx Helper is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return (bool) has_action( 'rt_nginx_helper_purge_all' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		do_action( 'rt_nginx_helper_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calling another plugin's own public hook.
	}
}
