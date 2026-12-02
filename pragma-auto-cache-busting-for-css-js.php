<?php
/**
 * Plugin Name:       Pragma Auto Cache Busting for CSS and JS
 * Description:       Gives every local CSS and JS file a version based on the file itself, so visitors get the new file as soon as it changes, with a one-click refresh in the admin bar.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Pragma Softwares
 * Author URI:        https://www.pragmasoftwares.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pragma-auto-cache-busting-for-css-js
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PRAGMA_ACB_VERSION', '1.0.0' );
define( 'PRAGMA_ACB_FILE', __FILE__ );
define( 'PRAGMA_ACB_DIR', plugin_dir_path( __FILE__ ) );
define( 'PRAGMA_ACB_URL', plugin_dir_url( __FILE__ ) );

require_once PRAGMA_ACB_DIR . 'includes/class-admin.php';
require_once PRAGMA_ACB_DIR . 'includes/class-settings.php';
require_once PRAGMA_ACB_DIR . 'includes/class-exclusions.php';
require_once PRAGMA_ACB_DIR . 'includes/class-tools.php';
require_once PRAGMA_ACB_DIR . 'includes/class-versioner.php';
require_once PRAGMA_ACB_DIR . 'includes/class-refresh.php';
require_once PRAGMA_ACB_DIR . 'includes/class-post-exclusion.php';
require_once PRAGMA_ACB_DIR . 'includes/class-site-health.php';
require_once PRAGMA_ACB_DIR . 'includes/class-cache-purge.php';
require_once PRAGMA_ACB_DIR . 'includes/class-media.php';

Admin::init();
Settings::init();
Exclusions::init();
Versioner::init();
Refresh::init();
Post_Exclusion::init();
Site_Health::init();
Cache_Purge::init();
Media::init();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once PRAGMA_ACB_DIR . 'includes/class-cli.php';
	\WP_CLI::add_command( 'cache-busting', CLI::class );
}
