<?php
/**
 * Site Health check.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a test to Tools → Site Health about anything cancelling our versions.
 */
class Site_Health {

	/**
	 * Registers the test.
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'register_test' ) );
	}

	/**
	 * Adds our direct test.
	 *
	 * @param array $tests Site Health tests.
	 * @return array
	 */
	public static function register_test( $tests ) {
		$tests['direct']['pragma_acb'] = array(
			'label' => __( 'Pragma Cache Busting', 'pragma-auto-cache-busting-for-css-js' ),
			'test'  => array( __CLASS__, 'run_test' ),
		);

		return $tests;
	}

	/**
	 * Runs the test.
	 *
	 * @return array
	 */
	public static function run_test() {
		$result = array(
			'label'       => __( 'CSS and JS files get fresh versions automatically', 'pragma-auto-cache-busting-for-css-js' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Performance', 'pragma-auto-cache-busting-for-css-js' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html__( 'Pragma Cache Busting is active, so visitors get changed CSS and JS files on their next page load.', 'pragma-auto-cache-busting-for-css-js' ) . '</p>',
			'actions'     => sprintf( '<p><a href="%s">%s</a></p>', esc_url( Settings::get_page_url() ), esc_html__( 'Cache Busting settings', 'pragma-auto-cache-busting-for-css-js' ) ),
			'test'        => 'pragma_acb',
		);

		if ( ! Settings::get_bool( Settings::OPTION_ENABLED ) ) {
			$result['status']      = 'recommended';
			$result['label']       = __( 'Pragma Cache Busting is paused', 'pragma-auto-cache-busting-for-css-js' );
			$result['description'] = '<p>' . esc_html__( 'The plugin is active but switched off in its settings, so changed files may not reach visitors until their browser cache expires.', 'pragma-auto-cache-busting-for-css-js' ) . '</p>';

			return $result;
		}

		$overlaps = Admin::get_overlapping_plugins();

		if ( $overlaps ) {
			$items = '';
			foreach ( $overlaps as $overlap ) {
				$items .= '<li>' . sprintf(
					/* translators: 1: plugin name, 2: short explanation. */
					esc_html__( 'The %1$s plugin: %2$s', 'pragma-auto-cache-busting-for-css-js' ),
					'<strong>' . esc_html( $overlap['name'] ) . '</strong>',
					esc_html( $overlap['note'] )
				) . '</li>';
			}

			$result['status']      = 'recommended';
			$result['label']       = __( 'Another plugin is also handling CSS and JS versions', 'pragma-auto-cache-busting-for-css-js' );
			$result['description'] = '<p>' . esc_html__( 'The following active plugins overlap with Pragma Cache Busting:', 'pragma-auto-cache-busting-for-css-js' ) . '</p><ul>' . $items . '</ul>';
		}

		return $result;
	}
}
