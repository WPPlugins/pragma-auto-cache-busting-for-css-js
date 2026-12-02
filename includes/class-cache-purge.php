<?php
/**
 * Loads the page cache integrations and clears them on a manual refresh.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

use Pragma\AutoCacheBusting\Integrations\Integration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registry of page cache integrations. Each one lives in its own file under
 * includes/integrations/, so adding or removing a cache is a one-file change
 * plus one line in INTEGRATIONS below.
 */
class Cache_Purge {

	/**
	 * Integration file slug (includes/integrations/class-{slug}.php) => class name.
	 */
	const INTEGRATIONS = array(
		'wp-rocket'         => 'WP_Rocket',
		'litespeed-cache'   => 'LiteSpeed_Cache',
		'w3-total-cache'    => 'W3_Total_Cache',
		'wp-super-cache'    => 'WP_Super_Cache',
		'wp-fastest-cache'  => 'WP_Fastest_Cache',
		'wp-optimize'       => 'WP_Optimize',
		'siteground'        => 'SiteGround',
		'breeze'            => 'Breeze',
		'nginx-helper'      => 'Nginx_Helper',
		'cache-enabler'     => 'Cache_Enabler',
		'hummingbird'       => 'Hummingbird',
		'proxy-cache-purge' => 'Proxy_Cache_Purge',
		'spinupwp'          => 'SpinupWP',
		'wp-engine'         => 'WP_Engine',
		'kinsta'            => 'Kinsta',
		'cloudflare'        => 'Cloudflare',
	);

	/**
	 * Loaded integration objects.
	 *
	 * @var Integration[]|null
	 */
	private static $integrations = null;

	/**
	 * Loads every integration and lets each add the hooks it needs at load time.
	 */
	public static function init() {
		foreach ( self::get_integrations() as $integration ) {
			try {
				$integration->register_hooks();
			} catch ( \Throwable $e ) {
				continue;
			}
		}
	}

	/**
	 * All known integrations, detected or not.
	 *
	 * @return Integration[]
	 */
	public static function get_integrations() {
		if ( null !== self::$integrations ) {
			return self::$integrations;
		}

		require_once PRAGMA_ACB_DIR . 'includes/integrations/class-integration.php';

		$integrations = array();

		foreach ( self::INTEGRATIONS as $slug => $class ) {
			$file = PRAGMA_ACB_DIR . 'includes/integrations/class-' . $slug . '.php';

			if ( ! is_readable( $file ) ) {
				continue;
			}

			require_once $file;

			$fqcn = __NAMESPACE__ . '\\Integrations\\' . $class;

			if ( class_exists( $fqcn ) ) {
				$integrations[] = new $fqcn();
			}
		}

		/**
		 * Lets other plugins or hosts add their own integration.
		 *
		 * Each item must extend Pragma\AutoCacheBusting\Integrations\Integration.
		 *
		 * @param Integration[] $integrations Loaded integrations.
		 */
		$integrations = apply_filters( 'pragma_acb_integrations', $integrations );

		self::$integrations = array_values(
			array_filter(
				is_array( $integrations ) ? $integrations : array(),
				function ( $item ) {
					return $item instanceof Integration;
				}
			)
		);

		return self::$integrations;
	}

	/**
	 * Integrations detected on this site.
	 *
	 * @return Integration[]
	 */
	public static function get_detected() {
		$detected = array();

		foreach ( self::get_integrations() as $integration ) {
			try {
				if ( $integration->is_detected() ) {
					$detected[] = $integration;
				}
			} catch ( \Throwable $e ) {
				continue;
			}
		}

		return $detected;
	}

	/**
	 * Names of the page caches detected on this site.
	 *
	 * @return string[]
	 */
	public static function get_detected_labels() {
		return array_map(
			function ( $integration ) {
				return $integration->get_label();
			},
			self::get_detected()
		);
	}

	/**
	 * Clears every detected page cache. One failing integration never stops the others.
	 *
	 * @return string[] Labels of the caches that were cleared without an error.
	 */
	public static function purge_all() {
		$cleared = array();

		foreach ( self::get_detected() as $integration ) {
			try {
				$integration->purge();
				$cleared[] = $integration->get_label();
			} catch ( \Throwable $e ) {
				continue;
			}
		}

		return $cleared;
	}
}
