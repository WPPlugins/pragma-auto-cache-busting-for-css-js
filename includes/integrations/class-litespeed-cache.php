<?php
/**
 * LiteSpeed Cache integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the LiteSpeed Cache page cache.
 */
class LiteSpeed_Cache extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'litespeed-cache';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'LiteSpeed Cache';
	}

	/**
	 * Whether LiteSpeed Cache is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return (bool) has_action( 'litespeed_purge_all' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calling another plugin's own public hook.
	}
}
