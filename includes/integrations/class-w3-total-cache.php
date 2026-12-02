<?php
/**
 * W3 Total Cache integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the W3 Total Cache page cache.
 */
class W3_Total_Cache extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'w3-total-cache';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'W3 Total Cache';
	}

	/**
	 * Whether W3 Total Cache is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return function_exists( 'w3tc_flush_all' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		w3tc_flush_all();
	}
}
