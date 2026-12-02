<?php
/**
 * WP Super Cache integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the WP Super Cache page cache.
 */
class WP_Super_Cache extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'wp-super-cache';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'WP Super Cache';
	}

	/**
	 * Whether WP Super Cache is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return function_exists( 'wp_cache_clear_cache' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		// On multisite, clear only this site's cache, not the whole network's.
		wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );
	}
}
