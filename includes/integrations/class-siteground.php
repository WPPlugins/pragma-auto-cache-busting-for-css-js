<?php
/**
 * SiteGround Speed Optimizer integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the SiteGround Speed Optimizer page cache.
 */
class SiteGround extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'siteground';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'SiteGround Speed Optimizer';
	}

	/**
	 * Whether SiteGround Speed Optimizer is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return function_exists( 'sg_cachepress_purge_everything' ) || function_exists( 'sg_cachepress_purge_cache' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		if ( function_exists( 'sg_cachepress_purge_everything' ) ) {
			sg_cachepress_purge_everything();
			return;
		}

		sg_cachepress_purge_cache();
	}
}
