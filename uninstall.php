<?php
/**
 * Removes all plugin data, only on sites that opted in. Each multisite site uses its own opt-in.
 *
 * @package Pragma_Auto_Cache_Busting
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes this plugin's options on the current site, if that site opted in.
 */
function pragma_acb_uninstall_site() {
	if ( ! get_option( 'pragma_acb_delete_data_on_uninstall', false ) ) {
		return;
	}

	$options = array(
		'pragma_acb_enabled',
		'pragma_acb_scripts',
		'pragma_acb_styles',
		'pragma_acb_in_admin',
		'pragma_acb_excluded_handles',
		'pragma_acb_excluded_post_types',
		'pragma_acb_excluded_plugins',
		'pragma_acb_excluded_themes',
		'pragma_acb_excluded_patterns',
		'pragma_acb_query_param',
		'pragma_acb_version_source',
		'pragma_acb_content_hashes',
		'pragma_acb_admin_bar',
		'pragma_acb_purge_caches',
		'pragma_acb_media',
		'pragma_acb_refresh_counter',
		'pragma_acb_last_refresh',
		'pragma_acb_delete_data_on_uninstall',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	delete_post_meta_by_key( '_pragma_acb_exclude' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $pragma_acb_site_id ) {
		switch_to_blog( $pragma_acb_site_id );
		pragma_acb_uninstall_site();
		restore_current_blog();
	}
} else {
	pragma_acb_uninstall_site();
}
