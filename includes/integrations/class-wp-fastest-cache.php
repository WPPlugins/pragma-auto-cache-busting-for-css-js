<?php
/**
 * WP Fastest Cache integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the WP Fastest Cache page cache.
 */
class WP_Fastest_Cache extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'wp-fastest-cache';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'WP Fastest Cache';
	}

	/**
	 * Whether WP Fastest Cache is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return (bool) has_action( 'wpfc_clear_all_cache' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		do_action( 'wpfc_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calling another plugin's own public hook.
	}
}
