<?php
/**
 * SpinupWP integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the SpinupWP page cache.
 */
class SpinupWP extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'spinupwp';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'SpinupWP';
	}

	/**
	 * Whether SpinupWP is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return function_exists( 'spinupwp_purge_site' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		spinupwp_purge_site();
	}
}
