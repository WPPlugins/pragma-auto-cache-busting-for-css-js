<?php
/**
 * WP-Optimize integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the WP-Optimize page cache.
 */
class WP_Optimize extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'wp-optimize';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'WP-Optimize';
	}

	/**
	 * Whether WP-Optimize is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return class_exists( 'WPO_Page_Cache' ) && method_exists( 'WPO_Page_Cache', 'instance' ) && method_exists( 'WPO_Page_Cache', 'purge' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		\WPO_Page_Cache::instance()->purge();
	}
}
