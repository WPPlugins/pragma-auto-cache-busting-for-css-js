<?php
/**
 * Proxy Cache Purge (Varnish / Nginx proxy cache) integration.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the whole proxy cache through Proxy Cache Purge.
 */
class Proxy_Cache_Purge extends Integration {

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'proxy-cache-purge';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'Proxy Cache Purge';
	}

	/**
	 * Whether Proxy Cache Purge is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return class_exists( 'VarnishPurger' ) && method_exists( 'VarnishPurger', 'purge_url' ) && method_exists( 'VarnishPurger', 'the_home_url' );
	}

	/**
	 * Clears the whole cache. A "?vhp-regex" URL is the plugin's own "everything under this path" purge.
	 */
	public function purge() {
		\VarnishPurger::purge_url( \VarnishPurger::the_home_url() . '/?vhp-regex' );
	}
}
