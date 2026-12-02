<?php
/**
 * WP Engine integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the WP Engine page cache.
 */
class WP_Engine extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'wp-engine';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'WP Engine';
	}

	/**
	 * Whether WP Engine is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return class_exists( 'WpeCommon' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		foreach ( array( 'purge_memcached', 'purge_varnish_cache' ) as $method ) {
			if ( method_exists( 'WpeCommon', $method ) ) {
				call_user_func( array( 'WpeCommon', $method ) );
			}
		}
	}
}
