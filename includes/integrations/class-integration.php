<?php
/**
 * Base class for page cache integrations.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One page cache (plugin or host) that can be cleared on a manual refresh.
 *
 * To add a new cache: create a class-{name}.php file in this folder extending
 * this class, then add it to Cache_Purge::INTEGRATIONS. Each integration must
 * only call the other plugin's own public function or hook, never bundle its code.
 */
abstract class Integration {

	/**
	 * Short unique ID, e.g. "wp-rocket".
	 *
	 * @return string
	 */
	abstract public function get_id();

	/**
	 * Human-readable name shown on the settings screen. Product names are not translated.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Whether this cache is present and can be cleared on this site.
	 *
	 * @return bool
	 */
	abstract public function is_detected();

	/**
	 * Clears the whole page cache for the current site.
	 *
	 * Only called when is_detected() is true. Exceptions are caught by the caller.
	 */
	abstract public function purge();

	/**
	 * Optional hooks that must be added when the plugin loads. Most integrations need none.
	 */
	public function register_hooks() {}
}
