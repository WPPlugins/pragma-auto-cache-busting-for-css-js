<?php
/**
 * Kinsta integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the Kinsta page cache.
 */
class Kinsta extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'kinsta';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'Kinsta';
	}

	/**
	 * Whether Kinsta is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return null !== $this->get_purger();
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		$purger = $this->get_purger();
		if ( null !== $purger ) {
			$purger->purge_complete_caches();
		}
	}

	/**
	 * Kinsta's own purge object, set up by its must-use plugin on Kinsta hosting.
	 *
	 * @return object|null
	 */
	private function get_purger() {
		if ( empty( $GLOBALS['kinsta_cache'] ) || ! is_object( $GLOBALS['kinsta_cache'] ) ) {
			return null;
		}

		$cache = $GLOBALS['kinsta_cache'];

		if ( empty( $cache->kinsta_cache_purge ) || ! method_exists( $cache->kinsta_cache_purge, 'purge_complete_caches' ) ) {
			return null;
		}

		return $cache->kinsta_cache_purge;
	}
}
