<?php
/**
 * WP-CLI commands.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages Pragma Auto Cache Busting for CSS and JS.
 */
class CLI {

	/**
	 * Gives every handled CSS and JS file a new version, and clears detected page caches.
	 *
	 * ## OPTIONS
	 *
	 * [--skip-cache-purge]
	 * : Only refresh versions; leave page caches alone, whatever the setting says.
	 *
	 * ## EXAMPLES
	 *
	 *     wp cache-busting refresh
	 *     wp cache-busting refresh --skip-cache-purge
	 *     wp cache-busting refresh --url=example.com/shop
	 *
	 * @when after_wp_load
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function refresh( $args, $assoc_args ) {
		$skip    = \WP_CLI\Utils\get_flag_value( $assoc_args, 'skip-cache-purge', false );
		$cleared = Refresh::refresh( $skip ? false : null );

		if ( $cleared ) {
			/* translators: %s: comma-separated names of page caches. */
			\WP_CLI::log( sprintf( __( 'Page caches cleared: %s', 'pragma-auto-cache-busting-for-css-js' ), implode( ', ', $cleared ) ) );
		}

		\WP_CLI::success( __( 'Versions refreshed. Every handled file now has a new version.', 'pragma-auto-cache-busting-for-css-js' ) );
	}

	/**
	 * Shows the current settings and exclusions.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp cache-busting status
	 *
	 * @when after_wp_load
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function status( $args, $assoc_args ) {
		$yes    = __( 'yes', 'pragma-auto-cache-busting-for-css-js' );
		$no     = __( 'no', 'pragma-auto-cache-busting-for-css-js' );
		$values = array(
			'enabled'             => Settings::get_bool( Settings::OPTION_ENABLED ) ? $yes : $no,
			'css'                 => Settings::get_bool( Settings::OPTION_STYLES ) ? $yes : $no,
			'js'                  => Settings::get_bool( Settings::OPTION_SCRIPTS ) ? $yes : $no,
			'in_admin'            => Settings::get_bool( Settings::OPTION_IN_ADMIN ) ? $yes : $no,
			'version_source'      => Settings::get_version_source(),
			'query_param'         => Settings::get_query_param(),
			'media'               => Settings::get_bool( Settings::OPTION_MEDIA ) ? $yes : $no,
			'last_manual_refresh' => Settings::get_last_refresh_label(),
			'purge_page_caches'   => Settings::get_bool( Settings::OPTION_PURGE_CACHES ) ? $yes : $no,
			'detected_caches'     => implode( ', ', Cache_Purge::get_detected_labels() ),
			'excluded_post_types' => implode( ', ', Exclusions::get_post_types() ),
			'excluded_plugins'    => implode( ', ', (array) get_option( Exclusions::OPTION_PLUGINS, array() ) ),
			'excluded_themes'     => implode( ', ', (array) get_option( Exclusions::OPTION_THEMES, array() ) ),
			'excluded_handles'    => implode( ', ', Exclusions::get_handles() ),
			'excluded_patterns'   => str_replace( "\n", ', ', (string) get_option( Exclusions::OPTION_PATTERNS, '' ) ),
		);

		$rows = array();
		foreach ( $values as $setting => $value ) {
			$rows[] = array(
				'setting' => $setting,
				'value'   => $value,
			);
		}

		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

		\WP_CLI\Utils\format_items( $format, $rows, array( 'setting', 'value' ) );
	}
}
