<?php
/**
 * Manual "refresh all versions" action and its admin bar control.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bumps a counter that is part of every file version, so all versions change at once,
 * then clears any detected page caches so visitors actually get the new versions.
 */
class Refresh {

	const ACTION      = 'pragma_acb_refresh';
	const AJAX_ACTION = 'pragma_acb_refresh_ajax';
	const QUERY_FLAG  = 'pragma_acb_refreshed';
	const NODE_ID     = 'pragma-acb';

	/**
	 * Registers the request handlers and the admin bar node.
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_request' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'handle_ajax' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'add_admin_bar_node' ), 100 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_admin_bar_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_bar_assets' ) );
	}

	/**
	 * Gives every handled file a new version, then clears detected page caches.
	 *
	 * @param bool|null $purge Whether to clear page caches. Null follows the setting.
	 * @return string[] Names of the page caches that were cleared.
	 */
	public static function refresh( $purge = null ) {
		update_option( Settings::OPTION_COUNTER, (int) get_option( Settings::OPTION_COUNTER, 0 ) + 1 );
		update_option( Settings::OPTION_LAST_REFRESH, time() );

		Versioner::reset();
		Media::reset();

		if ( null === $purge ) {
			$purge = Settings::get_bool( Settings::OPTION_PURGE_CACHES );
		}

		$cleared = $purge ? Cache_Purge::purge_all() : array();

		/**
		 * Fires after all versions have been refreshed manually.
		 *
		 * @param string[] $cleared Names of the page caches that were cleared.
		 */
		do_action( 'pragma_acb_after_refresh', $cleared );

		return $cleared;
	}

	/**
	 * Handles the refresh request from the admin bar link or the settings screen button, without JS.
	 */
	public static function handle_request() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'pragma-auto-cache-busting-for-css-js' ), 403 );
		}

		check_admin_referer( self::ACTION );

		self::refresh();

		$redirect = wp_get_referer();
		if ( ! $redirect ) {
			$redirect = Settings::get_page_url();
		}

		wp_safe_redirect( add_query_arg( self::QUERY_FLAG, '1', remove_query_arg( self::QUERY_FLAG, $redirect ) ) );
		exit;
	}

	/**
	 * Handles the one-click refresh from the settings screen or the admin bar, without a page reload.
	 */
	public static function handle_ajax() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		check_ajax_referer( self::ACTION );

		$cleared = self::refresh();

		wp_send_json_success(
			array(
				'lastRefresh' => Settings::get_last_refresh_label(),
				'cleared'     => $cleared,
			)
		);
	}

	/**
	 * Whether the current page view is the one right after a refresh. Display only.
	 *
	 * @return bool
	 */
	public static function was_just_refreshed() {
		return isset( $_GET[ self::QUERY_FLAG ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only changes a label, no state change.
	}

	/**
	 * Renders the "Refresh all versions" card used on the Settings and Tools pages.
	 *
	 * @param string $last_label Formatted time of the last refresh, or empty.
	 */
	public static function render_card( $last_label ) {
		$detected = Cache_Purge::get_detected_labels();
		$purge_on = Settings::get_bool( Settings::OPTION_PURGE_CACHES );
		?>
		<div class="card pragma-acb-card pragma-acb-refresh">
			<div class="pragma-acb-field__head">
				<h2><?php esc_html_e( 'Refresh all versions', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
				<?php Admin::tip( 'pragma-acb-refresh-tip', __( 'Not needed for everyday edits, which are picked up automatically. Use this to give every file a new version at once, for example right after a deployment, or if a visitor still sees an old file.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
			</div>

			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" data-pragma-acb-refresh-form>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
				<?php wp_nonce_field( self::ACTION ); ?>
				<button type="submit" class="button button-primary button-hero pragma-acb-refresh__button" data-pragma-acb-refresh-button>
					<span class="dashicons dashicons-update" aria-hidden="true"></span>
					<span class="pragma-acb-refresh__label"><?php esc_html_e( 'Refresh versions now', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
				</button>
			</form>

			<p class="pragma-acb-refresh__feedback" data-pragma-acb-refresh-feedback role="status" aria-live="polite"></p>

			<?php if ( Settings::get_bool( Settings::OPTION_ENABLED ) ) : ?>
				<p class="pragma-acb-refresh__auto is-on">
					<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Automatic versioning is on. Changed files get a new version on their next page load, no refresh needed.', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
				</p>
			<?php else : ?>
				<p class="pragma-acb-refresh__auto">
					<span class="dashicons dashicons-controls-pause" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Automatic versioning is paused in Settings.', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
				</p>
			<?php endif; ?>

			<p class="pragma-acb-refresh__last">
				<span class="dashicons dashicons-clock" aria-hidden="true"></span>
				<span>
					<?php esc_html_e( 'Last manual refresh:', 'pragma-auto-cache-busting-for-css-js' ); ?>
					<strong data-pragma-acb-last-refresh><?php echo '' !== $last_label ? esc_html( $last_label ) : esc_html__( 'Not yet', 'pragma-auto-cache-busting-for-css-js' ); ?></strong>
				</span>
			</p>

			<?php if ( $detected && $purge_on ) : ?>
				<p class="pragma-acb-refresh__caches">
					<span class="dashicons dashicons-database-remove" aria-hidden="true"></span>
					<span>
						<?php
						printf(
							/* translators: %s: comma-separated names of page caches, e.g. "WP Super Cache". */
							esc_html__( 'Also clears: %s', 'pragma-auto-cache-busting-for-css-js' ),
							'<strong>' . esc_html( implode( ', ', $detected ) ) . '</strong>'
						);
						?>
					</span>
				</p>
			<?php else : ?>
				<p class="pragma-acb-refresh__note">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<span>
						<?php
						if ( $detected ) {
							esc_html_e( 'Page cache clearing is switched off in Settings, so kindly clear your page cache after refreshing.', 'pragma-auto-cache-busting-for-css-js' );
						} else {
							esc_html_e( 'Using a page cache or CDN? Kindly clear it after refreshing.', 'pragma-auto-cache-busting-for-css-js' );
						}
						?>
					</span>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Nonced URL that triggers a refresh.
	 *
	 * @return string
	 */
	public static function get_refresh_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION );
	}

	/**
	 * Whether the admin bar control should show for the current user.
	 *
	 * @return bool
	 */
	private static function should_show_admin_bar() {
		return Settings::get_bool( Settings::OPTION_ADMIN_BAR ) && current_user_can( 'manage_options' );
	}

	/**
	 * Adds the "Cache Busting" node to the admin bar.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public static function add_admin_bar_node( $wp_admin_bar ) {
		if ( ! self::should_show_admin_bar() ) {
			return;
		}

		$label = self::was_just_refreshed()
			? __( 'Versions refreshed', 'pragma-auto-cache-busting-for-css-js' )
			: __( 'Cache Busting', 'pragma-auto-cache-busting-for-css-js' );

		$wp_admin_bar->add_node(
			array(
				'id'    => self::NODE_ID,
				'title' => '<span class="ab-icon" aria-hidden="true"></span><span class="ab-label">' . esc_html( $label ) . '</span>',
				'href'  => Settings::get_page_url(),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => self::NODE_ID,
				'id'     => self::NODE_ID . '-refresh',
				'title'  => esc_html__( 'Refresh CSS/JS versions now', 'pragma-auto-cache-busting-for-css-js' ),
				'href'   => self::get_refresh_url(),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'parent' => self::NODE_ID,
				'id'     => self::NODE_ID . '-settings',
				'title'  => esc_html__( 'Settings', 'pragma-auto-cache-busting-for-css-js' ),
				'href'   => Settings::get_page_url(),
			)
		);
	}

	/**
	 * Admin bar icon style and the small script that refreshes without a page reload,
	 * loaded only when the control is actually showing.
	 */
	public static function enqueue_admin_bar_assets() {
		if ( ! is_admin_bar_showing() || ! self::should_show_admin_bar() ) {
			return;
		}

		wp_add_inline_style(
			'admin-bar',
			'#wpadminbar #wp-admin-bar-' . self::NODE_ID . ' .ab-icon:before{content:"\f463";top:2px;display:inline-block;}'
			. '#wpadminbar #wp-admin-bar-' . self::NODE_ID . '.is-busy .ab-icon:before{animation:pragma-acb-bar-spin .8s linear infinite;}'
			. '#wpadminbar #wp-admin-bar-' . self::NODE_ID . '.is-done .ab-icon:before{content:"\f147";color:#68de7c;}'
			. '#wpadminbar #wp-admin-bar-' . self::NODE_ID . '.is-failed .ab-icon:before{content:"\f534";color:#f86368;}'
			. '@keyframes pragma-acb-bar-spin{to{transform:rotate(360deg);}}'
			. '@media (prefers-reduced-motion:reduce){#wpadminbar #wp-admin-bar-' . self::NODE_ID . '.is-busy .ab-icon:before{animation:none;}}'
		);

		wp_enqueue_script( 'pragma-acb-admin-bar', PRAGMA_ACB_URL . 'assets/js/admin-bar.js', array(), filemtime( PRAGMA_ACB_DIR . 'assets/js/admin-bar.js' ), true );

		wp_localize_script(
			'pragma-acb-admin-bar',
			'pragmaAcbBar',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX_ACTION,
				'nonce'   => wp_create_nonce( self::ACTION ),
				'nodeId'  => self::NODE_ID,
				'i18n'    => array(
					'refreshing' => __( 'Refreshing…', 'pragma-auto-cache-busting-for-css-js' ),
					'refreshed'  => __( 'Versions refreshed', 'pragma-auto-cache-busting-for-css-js' ),
					'reload'     => __( 'Done. Reload this page to see it', 'pragma-auto-cache-busting-for-css-js' ),
					'failed'     => __( 'Refresh failed, kindly try again', 'pragma-auto-cache-busting-for-css-js' ),
				),
			)
		);
	}
}
