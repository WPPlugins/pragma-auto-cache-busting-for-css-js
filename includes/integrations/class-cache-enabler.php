<?php
/**
 * Cache Enabler integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the Cache Enabler page cache.
 */
class Cache_Enabler extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'cache-enabler';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'Cache Enabler';
	}

	/**
	 * Whether Cache Enabler is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return (bool) has_action( 'cache_enabler_clear_site_cache' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		do_action( 'cache_enabler_clear_site_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calling another plugin's own public hook.
	}
}
