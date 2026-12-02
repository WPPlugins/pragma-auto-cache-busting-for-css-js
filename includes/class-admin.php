<?php
/**
 * Admin menu, shared page chrome, assets, and small UI helpers.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the "Cache Busting" menu and its pages.
 */
class Admin {

	const PAGE_SETTINGS   = 'pragma-auto-cache-busting-for-css-js';
	const PAGE_EXCLUSIONS = 'pragma-cache-busting-exclusions';
	const PAGE_TOOLS      = 'pragma-cache-busting-tools';

	/**
	 * Hook suffixes of our pages, filled when the menu is registered.
	 *
	 * @var string[]
	 */
	private static $hooks = array();

	/**
	 * Registers admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PRAGMA_ACB_FILE ), array( __CLASS__, 'add_settings_link' ) );
	}

	/**
	 * A small, quiet review card at the bottom of the sidebar, on this plugin's own pages only.
	 */
	public static function render_review_card() {
		?>
		<div class="card pragma-acb-card pragma-acb-review">
			<p>
				<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
				<span>
					<?php
					printf(
						/* translators: %s: link to the plugin's reviews page on WordPress.org. */
						esc_html__( 'Enjoying Pragma Cache Busting? A short review on %s would really help us.', 'pragma-auto-cache-busting-for-css-js' ),
						'<a href="https://wordpress.org/support/plugin/pragma-auto-cache-busting-for-css-js/reviews/#new-post" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WordPress.org', 'pragma-auto-cache-busting-for-css-js' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'pragma-auto-cache-busting-for-css-js' ) . '</span></a>'
					);
					?>
				</span>
			</p>
		</div>
		<?php
	}

	/**
	 * URL of one of our pages.
	 *
	 * @param string $page   One of the PAGE_* constants.
	 * @param array  $args   Extra query args.
	 * @return string
	 */
	public static function page_url( $page = self::PAGE_SETTINGS, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Adds the top-level menu and its sub-pages.
	 */
	public static function register_menu() {
		$title = __( 'Cache Busting', 'pragma-auto-cache-busting-for-css-js' );

		self::$hooks[] = add_menu_page( $title, $title, 'manage_options', self::PAGE_SETTINGS, array( Settings::class, 'render_page' ), 'dashicons-update', 81 );
		self::$hooks[] = add_submenu_page( self::PAGE_SETTINGS, $title, __( 'Settings', 'pragma-auto-cache-busting-for-css-js' ), 'manage_options', self::PAGE_SETTINGS, array( Settings::class, 'render_page' ) );
		self::$hooks[] = add_submenu_page( self::PAGE_SETTINGS, __( 'Exclusions', 'pragma-auto-cache-busting-for-css-js' ), __( 'Exclusions', 'pragma-auto-cache-busting-for-css-js' ), 'manage_options', self::PAGE_EXCLUSIONS, array( Exclusions::class, 'render_page' ) );
		self::$hooks[] = add_submenu_page( self::PAGE_SETTINGS, __( 'Tools', 'pragma-auto-cache-busting-for-css-js' ), __( 'Tools', 'pragma-auto-cache-busting-for-css-js' ), 'manage_options', self::PAGE_TOOLS, array( Tools::class, 'render_page' ) );
	}

	/**
	 * Adds a "Settings" shortcut next to Activate/Deactivate on the Plugins screen.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public static function add_settings_link( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Settings', 'pragma-auto-cache-busting-for-css-js' ) ) );

		return $links;
	}

	/**
	 * Enqueues admin CSS/JS on our own pages only.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, self::$hooks, true ) ) {
			return;
		}

		wp_enqueue_style( 'pragma-acb-admin', PRAGMA_ACB_URL . 'assets/css/admin-settings.css', array(), filemtime( PRAGMA_ACB_DIR . 'assets/css/admin-settings.css' ) );
		wp_enqueue_script( 'pragma-acb-admin', PRAGMA_ACB_URL . 'assets/js/admin-settings.js', array(), filemtime( PRAGMA_ACB_DIR . 'assets/js/admin-settings.js' ), true );

		wp_localize_script(
			'pragma-acb-admin',
			'pragmaAcbAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'refreshAction' => Refresh::AJAX_ACTION,
				'refreshNonce'  => wp_create_nonce( Refresh::ACTION ),
				'searchAction'  => Exclusions::SEARCH_ACTION,
				'searchNonce'   => wp_create_nonce( Exclusions::SEARCH_ACTION ),
				'addAction'     => Exclusions::AJAX_ADD,
				'removeAction'  => Exclusions::AJAX_REMOVE,
				'pageAction'    => Exclusions::AJAX_PAGE,
				'importAction'  => Exclusions::AJAX_IMPORT,
				'homeUrl'       => trailingslashit( home_url() ),
				'excluded'      => implode( ',', Exclusions::get_handles() ),
				'queryParam'    => Settings::get_query_param(),
				'i18n'          => array(
					'active'         => __( 'Active', 'pragma-auto-cache-busting-for-css-js' ),
					'paused'         => __( 'Paused', 'pragma-auto-cache-busting-for-css-js' ),
					'refreshing'     => __( 'Refreshing…', 'pragma-auto-cache-busting-for-css-js' ),
					'refreshed'      => __( 'Done. Every handled file now has a new version.', 'pragma-auto-cache-busting-for-css-js' ),
					'refreshFailed'  => __( 'Sorry, the refresh did not go through. Kindly reload the page and try again.', 'pragma-auto-cache-busting-for-css-js' ),
					/* translators: %s: comma-separated names of page caches. */
					'clearedCaches'  => __( 'Done. Every handled file now has a new version, and these page caches were cleared: %s.', 'pragma-auto-cache-busting-for-css-js' ),
					/* translators: %s: script or style handle, or a file pattern. */
					'removeTag'      => __( 'Remove %s', 'pragma-auto-cache-busting-for-css-js' ),
					'scanning'       => __( 'Checking the page…', 'pragma-auto-cache-busting-for-css-js' ),
					'scanFailed'     => __( 'Sorry, that page could not be loaded. Kindly check the address and try again.', 'pragma-auto-cache-busting-for-css-js' ),
					'scanSameSite'   => __( 'Kindly enter an address on this site only.', 'pragma-auto-cache-busting-for-css-js' ),
					'scanNone'       => __( 'No CSS or JS files were found on that page.', 'pragma-auto-cache-busting-for-css-js' ),
					/* translators: 1: number of files found, 2: number of files versioned by this plugin. */
					'scanSummary'    => __( '%1$d files found, %2$d versioned by this plugin.', 'pragma-auto-cache-busting-for-css-js' ),
					'statusPlugin'   => __( 'Versioned by this plugin', 'pragma-auto-cache-busting-for-css-js' ),
					'statusCore'     => __( 'WordPress core', 'pragma-auto-cache-busting-for-css-js' ),
					'statusExternal' => __( 'External', 'pragma-auto-cache-busting-for-css-js' ),
					'statusOther'    => __( 'Original version', 'pragma-auto-cache-busting-for-css-js' ),
					'statusNone'     => __( 'No version', 'pragma-auto-cache-busting-for-css-js' ),
					'typeCss'        => __( 'CSS', 'pragma-auto-cache-busting-for-css-js' ),
					'typeJs'         => __( 'JS', 'pragma-auto-cache-busting-for-css-js' ),
					'searching'      => __( 'Searching…', 'pragma-auto-cache-busting-for-css-js' ),
					'noMatches'      => __( 'No matching entries found.', 'pragma-auto-cache-busting-for-css-js' ),
					'alreadyAdded'   => __( 'Already excluded', 'pragma-auto-cache-busting-for-css-js' ),
					/* translators: %s: page or post title. */
					'confirmRemove'  => __( 'Remove "%s" from exclusions? Its files will get fresh versions again.', 'pragma-auto-cache-busting-for-css-js' ),
					'confirmBulkOne' => __( 'Remove the selected entry from exclusions? Its files will get fresh versions again.', 'pragma-auto-cache-busting-for-css-js' ),
					/* translators: %d: number of selected entries, always more than one. */
					'confirmBulk'    => __( 'Remove %d selected entries from exclusions? Their files will get fresh versions again.', 'pragma-auto-cache-busting-for-css-js' ),
					'requestFailed'  => __( 'Sorry, that did not go through. Kindly reload the page and try again.', 'pragma-auto-cache-busting-for-css-js' ),
					'saving'         => __( 'Saving…', 'pragma-auto-cache-busting-for-css-js' ),
					'saved'          => __( 'Settings saved.', 'pragma-auto-cache-busting-for-css-js' ),
					'emptyAdd'       => __( 'Kindly search for a page or post first.', 'pragma-auto-cache-busting-for-css-js' ),
					'emptyImport'    => __( 'Kindly paste at least one page address, slug, or ID, or choose a file.', 'pragma-auto-cache-busting-for-css-js' ),
				),
			)
		);
	}

	/**
	 * Opens a page: the shared header with status badge and tabs.
	 *
	 * @param string $current Current PAGE_* constant.
	 */
	public static function open_page( $current ) {
		$enabled = Settings::get_bool( Settings::OPTION_ENABLED );
		$tabs    = array(
			self::PAGE_SETTINGS   => array( __( 'Settings', 'pragma-auto-cache-busting-for-css-js' ), 'admin-generic' ),
			self::PAGE_EXCLUSIONS => array( __( 'Exclusions', 'pragma-auto-cache-busting-for-css-js' ), 'dismiss' ),
			self::PAGE_TOOLS      => array( __( 'Tools', 'pragma-auto-cache-busting-for-css-js' ), 'admin-tools' ),
		);
		?>
		<div class="wrap pragma-acb-settings">
			<div class="pragma-acb-header">
				<div class="pragma-acb-header__title">
					<span class="pragma-acb-header__icon dashicons dashicons-update" aria-hidden="true"></span>
					<div>
						<h1><?php esc_html_e( 'Pragma Auto Cache Busting for CSS and JS', 'pragma-auto-cache-busting-for-css-js' ); ?></h1>
						<p class="pragma-acb-header__tagline"><?php esc_html_e( 'Changed a CSS or JS file? Visitors get the new one on their next visit, automatically.', 'pragma-auto-cache-busting-for-css-js' ); ?></p>
					</div>
				</div>
				<span class="pragma-acb-status <?php echo $enabled ? 'is-active' : 'is-paused'; ?>" data-pragma-acb-status aria-live="polite">
					<span class="pragma-acb-status__dot" aria-hidden="true"></span>
					<span class="pragma-acb-status__text"><?php echo $enabled ? esc_html__( 'Active', 'pragma-auto-cache-busting-for-css-js' ) : esc_html__( 'Paused', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
				</span>
			</div>

			<nav class="pragma-acb-tabs" aria-label="<?php esc_attr_e( 'Cache Busting pages', 'pragma-auto-cache-busting-for-css-js' ); ?>">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<a href="<?php echo esc_url( self::page_url( $slug ) ); ?>" class="pragma-acb-tabs__item <?php echo $slug === $current ? 'is-current' : ''; ?>" <?php echo $slug === $current ? 'aria-current="page"' : ''; ?>>
						<span class="dashicons dashicons-<?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span>
						<?php echo esc_html( $tab[0] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php settings_errors(); ?>

			<?php if ( Refresh::was_just_refreshed() ) : ?>
				<div class="notice notice-success inline">
					<p><?php esc_html_e( 'Versions refreshed. Every handled file now has a new version.', 'pragma-auto-cache-busting-for-css-js' ); ?></p>
				</div>
			<?php endif; ?>
		<?php
	}

	/**
	 * Closes a page opened with open_page().
	 */
	public static function close_page() {
		echo '</div>';
	}

	/**
	 * Renders an info icon with a tooltip. Kept outside labels so clicking it never toggles a field.
	 *
	 * @param string $id   Unique tooltip ID.
	 * @param string $text Tooltip text.
	 */
	public static function tip( $id, $text ) {
		?>
		<span class="pragma-acb-tip">
			<button type="button" class="pragma-acb-tip__button" aria-describedby="<?php echo esc_attr( $id ); ?>">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php esc_html_e( 'More information', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
			</button>
			<span class="pragma-acb-tip__bubble" role="tooltip" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $text ); ?></span>
		</span>
		<?php
	}

	/**
	 * Renders a toggle switch, a real checkbox underneath.
	 *
	 * @param string $name    Input name.
	 * @param bool   $checked Whether it is on.
	 * @param string $label   Visible label.
	 * @param string $tip     Optional tooltip text.
	 * @param array  $args    Optional: "id", "value", "class", "meta" (small text after the label).
	 */
	public static function toggle( $name, $checked, $label, $tip = '', $args = array() ) {
		$id = isset( $args['id'] ) ? $args['id'] : $name;
		?>
		<div class="pragma-acb-field pragma-acb-field--switch <?php echo esc_attr( isset( $args['class'] ) ? $args['class'] : '' ); ?>">
			<label class="pragma-acb-switch" for="<?php echo esc_attr( $id ); ?>">
				<input type="checkbox" role="switch" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( isset( $args['value'] ) ? $args['value'] : '1' ); ?>" <?php checked( $checked ); ?> />
				<span class="pragma-acb-switch__track" aria-hidden="true"><span class="pragma-acb-switch__thumb"></span></span>
				<span class="pragma-acb-switch__label"><?php echo esc_html( $label ); ?></span>
				<?php if ( ! empty( $args['meta'] ) ) : ?>
					<span class="pragma-acb-switch__meta"><?php echo esc_html( $args['meta'] ); ?></span>
				<?php endif; ?>
			</label>
			<?php
			if ( '' !== $tip ) {
				self::tip( $id . '-tip', $tip );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Active plugins that overlap with this one, with a short note for each.
	 *
	 * @return array[] Each item has "name" and "note".
	 */
	public static function get_overlapping_plugins() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$same_job = __( 'It versions files too, so the two would do the same work twice. This plugin already covers this, along with exclusions, page cache clearing and content-based versions, so we would recommend deactivating it.', 'pragma-auto-cache-busting-for-css-js' );
		$rewrites = __( 'It also changes file versions, so the two would overwrite each other. This plugin already covers this, with automatic and one-click versions, so we would recommend deactivating it.', 'pragma-auto-cache-busting-for-css-js' );
		$strips   = __( 'It removes version parameters from file URLs, which cancels out this plugin. We would recommend deactivating it.', 'pragma-auto-cache-busting-for-css-js' );

		$known = array(
			'version-assets/version-assets.php' => array( 'Version Assets', $same_job ),
			'cachebuster/cachebuster.php'       => array( 'Cachebuster', $same_job ),
			'prevent-browser-caching/prevent-browser-caching.php' => array( 'Prevent Browser Caching', $rewrites ),
			'disable-css-js-cache/disable-css-js-cache.php' => array( 'Disable CSS JS Cache', $rewrites ),
			'wp-remove-query-strings-from-static-resources/wp-remove-query-strings-from-static-resources.php' => array( 'WP Remove Query Strings From Static Resources', $strips ),
			'remove-query-strings-from-static-resources/remove-query-strings.php' => array( 'Remove Query Strings From Static Resources', $strips ),
		);

		$active = array();

		foreach ( $known as $file => $info ) {
			if ( is_plugin_active( $file ) ) {
				$active[] = array(
					'name' => $info[0],
					'note' => $info[1],
				);
			}
		}

		return $active;
	}
}
