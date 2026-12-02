<?php
/**
 * Hummingbird integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the Hummingbird page cache.
 */
class Hummingbird extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'hummingbird';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'Hummingbird';
	}

	/**
	 * Whether Hummingbird is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return (bool) has_action( 'wphb_clear_page_cache' );
	}

	/**
	 * Clears the whole page cache.
	 */
	public function purge() {
		do_action( 'wphb_clear_page_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calling another plugin's own public hook.
	}
}
