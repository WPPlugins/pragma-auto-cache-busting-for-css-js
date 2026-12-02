<?php
/**
 * Cloudflare integration, through the official Cloudflare plugin only.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clears the Cloudflare cache by asking the official Cloudflare plugin to do it.
 *
 * We never call the Cloudflare API ourselves, since that would need a stored API
 * token and outbound requests. The Cloudflare plugin already has both.
 */
class Cloudflare extends Integration {

	/**
	 * Our own action, which the Cloudflare plugin is asked to listen to.
	 */
	const PURGE_ACTION = 'pragma_acb_cloudflare_purge';

	/**
	 * Short unique ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return 'cloudflare';
	}

	/**
	 * Name shown on the settings screen.
	 *
	 * @return string
	 */
	public function get_label() {
		return 'Cloudflare';
	}

	/**
	 * The Cloudflare plugin builds its list of "purge everything" actions from this
	 * filter while it loads, so it has to be added as early as our plugin loads.
	 */
	public function register_hooks() {
		add_filter( 'cloudflare_purge_everything_actions', array( $this, 'add_purge_action' ) );
	}

	/**
	 * Adds our action to the Cloudflare plugin's purge triggers.
	 *
	 * @param mixed $actions Existing action names.
	 * @return mixed
	 */
	public function add_purge_action( $actions ) {
		if ( is_array( $actions ) ) {
			$actions[] = self::PURGE_ACTION;
		}

		return $actions;
	}

	/**
	 * Whether the Cloudflare plugin is active on this site.
	 *
	 * @return bool
	 */
	public function is_detected() {
		return has_action( self::PURGE_ACTION ) || null !== $this->get_hooks_object();
	}

	/**
	 * Clears the whole Cloudflare cache for this site's zone.
	 */
	public function purge() {
		if ( has_action( self::PURGE_ACTION ) ) {
			do_action( 'pragma_acb_cloudflare_purge' ); // Same value as self::PURGE_ACTION, written out so the hook name is a literal.
			return;
		}

		// Fallback when the Cloudflare plugin loaded before our filter was added
		// (for example, network-activated while we are activated per site).
		$hooks = $this->get_hooks_object();
		if ( null !== $hooks ) {
			$hooks->purgeCacheEverything();
		}
	}

	/**
	 * The Cloudflare plugin's own hooks object, if it is loaded.
	 *
	 * @return object|null
	 */
	private function get_hooks_object() {
		if ( empty( $GLOBALS['cloudflareHooks'] ) || ! is_object( $GLOBALS['cloudflareHooks'] ) ) {
			return null;
		}

		return method_exists( $GLOBALS['cloudflareHooks'], 'purgeCacheEverything' ) ? $GLOBALS['cloudflareHooks'] : null;
	}
}
