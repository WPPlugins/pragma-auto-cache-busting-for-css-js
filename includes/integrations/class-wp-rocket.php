<?php
/**
 * WP Rocket integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the WP Rocket page cache.
 */
class WP_Rocket extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'wp-rocket';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'WP Rocket';
	}

	/**
	 * Whether WP Rocket is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return function_exists( 'rocket_clean_domain' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		rocket_clean_domain();
	}
}
