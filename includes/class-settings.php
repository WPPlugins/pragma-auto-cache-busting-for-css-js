<?php
/**
 * General options and the Settings page.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * General options, their sanitizers, and the Settings page.
 */
class Settings {

	const OPTION_ENABLED             = 'pragma_acb_enabled';
	const OPTION_SCRIPTS             = 'pragma_acb_scripts';
	const OPTION_STYLES              = 'pragma_acb_styles';
	const OPTION_IN_ADMIN            = 'pragma_acb_in_admin';
	const OPTION_QUERY_PARAM         = 'pragma_acb_query_param';
	const OPTION_VERSION_SOURCE      = 'pragma_acb_version_source';
	const OPTION_ADMIN_BAR           = 'pragma_acb_admin_bar';
	const OPTION_PURGE_CACHES        = 'pragma_acb_purge_caches';
	const OPTION_MEDIA               = 'pragma_acb_media';
	const OPTION_DELETE_ON_UNINSTALL = 'pragma_acb_delete_data_on_uninstall';

	// Not form fields, so deliberately not registered in the settings group,
	// otherwise saving the form through options.php would blank them.
	const OPTION_COUNTER        = 'pragma_acb_refresh_counter';
	const OPTION_LAST_REFRESH   = 'pragma_acb_last_refresh';
	const OPTION_CONTENT_HASHES = 'pragma_acb_content_hashes';

	const DEFAULT_QUERY_PARAM = 'ver';
	const SOURCE_MTIME        = 'mtime';
	const SOURCE_CONTENT      = 'content';
	const SETTINGS_GROUP      = 'pragma_acb_settings';

	/**
	 * Default value of each switch option.
	 */
	const BOOL_DEFAULTS = array(
		self::OPTION_ENABLED             => true,
		self::OPTION_SCRIPTS             => true,
		self::OPTION_STYLES              => true,
		self::OPTION_IN_ADMIN            => false,
		self::OPTION_ADMIN_BAR           => true,
		self::OPTION_PURGE_CACHES        => true,
		self::OPTION_MEDIA               => false,
		self::OPTION_DELETE_ON_UNINSTALL => false,
	);

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	/**
	 * Reads a switch option as a strict boolean, falling back to its default.
	 *
	 * @param string $option Option key.
	 * @return bool
	 */
	public static function get_bool( $option ) {
		$default = isset( self::BOOL_DEFAULTS[ $option ] ) ? self::BOOL_DEFAULTS[ $option ] : false;

		return (bool) get_option( $option, $default );
	}

	/**
	 * The query parameter name used for the version, "ver" unless changed.
	 *
	 * @return string
	 */
	public static function get_query_param() {
		$param = self::sanitize_query_param( get_option( self::OPTION_QUERY_PARAM, self::DEFAULT_QUERY_PARAM ) );

		return '' === $param ? self::DEFAULT_QUERY_PARAM : $param;
	}

	/**
	 * What versions are worked out from: modified time (default) or file contents.
	 *
	 * @return string
	 */
	public static function get_version_source() {
		return self::sanitize_version_source( get_option( self::OPTION_VERSION_SOURCE, self::SOURCE_MTIME ) );
	}

	/**
	 * URL of the Settings page.
	 *
	 * @return string
	 */
	public static function get_page_url() {
		return Admin::page_url( Admin::PAGE_SETTINGS );
	}

	/**
	 * Last manual refresh, formatted in the site's date and time format.
	 *
	 * @return string Empty string if never refreshed.
	 */
	public static function get_last_refresh_label() {
		$last_refresh = (int) get_option( self::OPTION_LAST_REFRESH, 0 );

		if ( $last_refresh <= 0 ) {
			return '';
		}

		return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last_refresh );
	}

	/**
	 * Registers the general options with their sanitize callbacks.
	 */
	public static function register_settings() {
		foreach ( self::BOOL_DEFAULTS as $option => $default ) {
			register_setting(
				self::SETTINGS_GROUP,
				$option,
				array(
					'type'              => 'boolean',
					'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ),
					'default'           => $default,
				)
			);
		}

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_QUERY_PARAM,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_query_param_option' ),
				'default'           => self::DEFAULT_QUERY_PARAM,
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_VERSION_SOURCE,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_version_source' ),
				'default'           => self::SOURCE_MTIME,
			)
		);
	}

	/**
	 * Stores switches as '1'/'0', since saving false to a never-saved option is skipped by WordPress.
	 *
	 * @param mixed $value Raw submitted value.
	 * @return string
	 */
	public static function sanitize_checkbox( $value ) {
		return $value ? '1' : '0';
	}

	/**
	 * Keeps a parameter name to lowercase letters, digits, "_" and "-".
	 *
	 * @param mixed $value Raw value.
	 * @return string Empty string if nothing valid is left.
	 */
	public static function sanitize_query_param( $value ) {
		$value = strtolower( trim( (string) $value ) );

		return substr( preg_replace( '/[^a-z0-9_\-]/', '', $value ), 0, 20 );
	}

	/**
	 * Sanitize callback for the parameter name option, falling back to "ver".
	 *
	 * @param mixed $value Raw submitted value.
	 * @return string
	 */
	public static function sanitize_query_param_option( $value ) {
		$param = self::sanitize_query_param( $value );

		return '' === $param ? self::DEFAULT_QUERY_PARAM : $param;
	}

	/**
	 * Only "mtime" or "content".
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_version_source( $value ) {
		return self::SOURCE_CONTENT === $value ? self::SOURCE_CONTENT : self::SOURCE_MTIME;
	}

	/**
	 * Renders the Settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$param      = self::get_query_param();
		$source     = self::get_version_source();
		$last_label = self::get_last_refresh_label();

		Admin::open_page( Admin::PAGE_SETTINGS );

		foreach ( Admin::get_overlapping_plugins() as $overlap ) :
			?>
			<div class="notice notice-warning inline">
				<p>
					<?php
					printf(
						/* translators: 1: plugin name, 2: short explanation. */
						esc_html__( 'The "%1$s" plugin is also active. %2$s', 'pragma-auto-cache-busting-for-css-js' ),
						esc_html( $overlap['name'] ),
						esc_html( $overlap['note'] )
					);
					?>
				</p>
			</div>
			<?php
		endforeach;
		?>

		<div class="pragma-acb-layout">

			<div class="pragma-acb-main">
				<form action="options.php" method="post" class="pragma-acb-form" data-pragma-acb-form>
					<?php settings_fields( self::SETTINGS_GROUP ); ?>

					<div class="card pragma-acb-card">
						<h2><?php esc_html_e( 'What to version', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>

						<?php
						Admin::toggle(
							self::OPTION_ENABLED,
							self::get_bool( self::OPTION_ENABLED ),
							__( 'Enable cache busting', 'pragma-auto-cache-busting-for-css-js' ),
							__( 'Gives local CSS and JS files a version based on the file itself. Switch off to pause the plugin without deactivating it.', 'pragma-auto-cache-busting-for-css-js' ),
							array( 'class' => 'pragma-acb-field--primary' )
						);
						?>

						<div class="pragma-acb-dependent" data-pragma-acb-dependent>
							<div class="pragma-acb-inline-fields" role="group" aria-label="<?php esc_attr_e( 'File types', 'pragma-auto-cache-busting-for-css-js' ); ?>">
								<?php
								Admin::toggle( self::OPTION_STYLES, self::get_bool( self::OPTION_STYLES ), __( 'CSS files', 'pragma-auto-cache-busting-for-css-js' ) );
								Admin::toggle( self::OPTION_SCRIPTS, self::get_bool( self::OPTION_SCRIPTS ), __( 'JS files', 'pragma-auto-cache-busting-for-css-js' ) );
								?>
							</div>
							<?php
							Admin::toggle(
								self::OPTION_MEDIA,
								self::get_bool( self::OPTION_MEDIA ),
								__( 'Also version images from the media library', 'pragma-auto-cache-busting-for-css-js' ),
								__( 'Off by default. Helps when you replace an image but keep its file name, since browsers would otherwise keep showing the old one. Covers featured images, galleries, srcset and images in post content. If your images are served by an offload or CDN plugin, kindly test this first.', 'pragma-auto-cache-busting-for-css-js' )
							);
							Admin::toggle(
								self::OPTION_IN_ADMIN,
								self::get_bool( self::OPTION_IN_ADMIN ),
								__( 'Also apply inside wp-admin', 'pragma-auto-cache-busting-for-css-js' ),
								__( 'Off by default, since visitors only see the front end. Switch on if you also change CSS or JS used in the admin area.', 'pragma-auto-cache-busting-for-css-js' )
							);
							?>
							<p class="pragma-acb-muted pragma-acb-inline-link">
								<span class="dashicons dashicons-dismiss" aria-hidden="true"></span>
								<span>
									<?php
									printf(
										/* translators: %s: link to the Exclusions page. */
										esc_html__( 'Need to leave out a page, post type, plugin, theme, or file? Head over to %s.', 'pragma-auto-cache-busting-for-css-js' ),
										'<a href="' . esc_url( Admin::page_url( Admin::PAGE_EXCLUSIONS ) ) . '">' . esc_html__( 'Exclusions', 'pragma-auto-cache-busting-for-css-js' ) . '</a>'
									);
									?>
								</span>
							</p>
						</div>
					</div>

					<div class="card pragma-acb-card pragma-acb-dependent" data-pragma-acb-dependent>
						<h2><?php esc_html_e( 'Versioning', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>

						<div class="pragma-acb-field">
							<div class="pragma-acb-field__head">
								<span class="pragma-acb-field__label" id="pragma-acb-source-label"><?php esc_html_e( 'Version based on', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
								<?php Admin::tip( 'pragma-acb-source-tip', __( 'Modified time is the quickest and suits most sites. Choose file contents if your deployments (Git, rsync, FTP) re-upload every file, since that changes every modified time even for files that did not change.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
							</div>
							<div class="pragma-acb-segmented" role="radiogroup" aria-labelledby="pragma-acb-source-label">
								<?php
								$sources = array(
									self::SOURCE_MTIME   => array( __( 'Modified time', 'pragma-auto-cache-busting-for-css-js' ), __( 'Fastest', 'pragma-auto-cache-busting-for-css-js' ) ),
									self::SOURCE_CONTENT => array( __( 'File contents', 'pragma-auto-cache-busting-for-css-js' ), __( 'Exact', 'pragma-auto-cache-busting-for-css-js' ) ),
								);
								foreach ( $sources as $value => $labels ) :
									?>
									<label class="pragma-acb-segmented__option">
										<input type="radio" name="<?php echo esc_attr( self::OPTION_VERSION_SOURCE ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $source, $value ); ?> />
										<span class="pragma-acb-segmented__label"><?php echo esc_html( $labels[0] ); ?> <small><?php echo esc_html( $labels[1] ); ?></small></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="pragma-acb-field">
							<div class="pragma-acb-field__head">
								<label class="pragma-acb-field__label" for="<?php echo esc_attr( self::OPTION_QUERY_PARAM ); ?>"><?php esc_html_e( 'Version parameter name', 'pragma-auto-cache-busting-for-css-js' ); ?></label>
								<?php Admin::tip( 'pragma-acb-param-tip', __( 'We would recommend "ver", which WordPress itself uses, since some optimisation plugins and CDN rules look for it. With any other name, "ver" is removed so a URL never carries both.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
							</div>
							<div class="pragma-acb-param">
								<input type="text" class="code" id="<?php echo esc_attr( self::OPTION_QUERY_PARAM ); ?>" name="<?php echo esc_attr( self::OPTION_QUERY_PARAM ); ?>" value="<?php echo esc_attr( $param ); ?>" maxlength="20" spellcheck="false" autocomplete="off" pattern="[a-zA-Z0-9_\-]+" aria-describedby="pragma-acb-preview" data-pragma-acb-param />
								<div class="pragma-acb-param__presets" role="group" aria-label="<?php esc_attr_e( 'Quick picks', 'pragma-auto-cache-busting-for-css-js' ); ?>">
									<?php foreach ( array( 'ver', 'v' ) as $preset ) : ?>
										<button type="button" class="button button-small" data-pragma-acb-preset="<?php echo esc_attr( $preset ); ?>"><?php echo esc_html( $preset ); ?></button>
									<?php endforeach; ?>
								</div>
							</div>
							<p class="pragma-acb-preview" id="pragma-acb-preview">
								<span class="pragma-acb-preview__label"><?php esc_html_e( 'Preview', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
								<code>…/style.css?<mark data-pragma-acb-preview-param><?php echo esc_html( $param ); ?></mark>=1a2b3c4d5e</code>
							</p>
						</div>
					</div>

					<div class="card pragma-acb-card" id="pragma-acb-page-caches">
						<h2><?php esc_html_e( 'Page caches', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
						<?php
						Admin::toggle(
							self::OPTION_PURGE_CACHES,
							self::get_bool( self::OPTION_PURGE_CACHES ),
							__( 'Clear page caches when refreshing versions', 'pragma-auto-cache-busting-for-css-js' ),
							__( 'When you click Refresh, the plugin also asks your caching plugin or host to clear its page cache, so visitors get the new versions straight away. It never clears anything on its own; everyday file changes do not touch your page cache.', 'pragma-auto-cache-busting-for-css-js' )
						);
						$detected_caches = Cache_Purge::get_detected_labels();
						?>
						<div class="pragma-acb-field">
							<div class="pragma-acb-field__head">
								<span class="pragma-acb-field__label"><?php esc_html_e( 'Detected on this site', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
								<?php Admin::tip( 'pragma-acb-caches-tip', __( 'Supported: WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache, WP-Optimize, SiteGround Speed Optimizer, Breeze, Nginx Helper, Cache Enabler, Hummingbird, Proxy Cache Purge, SpinupWP, WP Engine, Kinsta, and Cloudflare (through its official plugin).', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
							</div>
							<?php if ( $detected_caches ) : ?>
								<p class="pragma-acb-pills">
									<?php foreach ( $detected_caches as $cache_label ) : ?>
										<span class="pragma-acb-pill pragma-acb-pill--plugin"><?php echo esc_html( $cache_label ); ?></span>
									<?php endforeach; ?>
								</p>
							<?php else : ?>
								<p class="pragma-acb-muted"><?php esc_html_e( 'No supported page cache found. If your site uses another cache or a CDN, kindly clear it after refreshing.', 'pragma-auto-cache-busting-for-css-js' ); ?></p>
							<?php endif; ?>
						</div>
					</div>

					<div class="card pragma-acb-card">
						<h2><?php esc_html_e( 'Admin bar and cleanup', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
						<?php
						Admin::toggle(
							self::OPTION_ADMIN_BAR,
							self::get_bool( self::OPTION_ADMIN_BAR ),
							__( 'Show refresh option in the admin bar', 'pragma-auto-cache-busting-for-css-js' ),
							__( 'Adds a "Cache Busting" menu to the admin bar, on the front end and in wp-admin, for administrators only.', 'pragma-auto-cache-busting-for-css-js' )
						);
						Admin::toggle(
							self::OPTION_DELETE_ON_UNINSTALL,
							self::get_bool( self::OPTION_DELETE_ON_UNINSTALL ),
							__( 'Delete all plugin data on uninstall', 'pragma-auto-cache-busting-for-css-js' ),
							__( 'Off by default, so reinstalling the plugin brings your settings back. Switch on only if you would like everything removed for good, including exclusions.', 'pragma-auto-cache-busting-for-css-js' )
						);
						?>
					</div>

					<div class="pragma-acb-savebar" data-pragma-acb-savebar>
						<span class="pragma-acb-savebar__note" data-pragma-acb-dirty hidden><?php esc_html_e( 'You have unsaved changes.', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
						<?php submit_button( __( 'Save changes', 'pragma-auto-cache-busting-for-css-js' ), 'primary', 'submit', false ); ?>
					</div>
				</form>
			</div>

			<aside class="pragma-acb-side">
				<?php Refresh::render_card( $last_label ); ?>

				<div class="card pragma-acb-card">
					<h2><?php esc_html_e( 'How it works', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
					<ol class="pragma-acb-steps">
						<li><?php esc_html_e( 'You edit a CSS or JS file.', 'pragma-auto-cache-busting-for-css-js' ); ?></li>
						<li><?php esc_html_e( 'Its version changes along with it.', 'pragma-auto-cache-busting-for-css-js' ); ?></li>
						<li><?php esc_html_e( 'Browsers fetch the new file. Unchanged files stay cached.', 'pragma-auto-cache-busting-for-css-js' ); ?></li>
					</ol>
					<p class="pragma-acb-muted">
						<?php
						printf(
							/* translators: %s: link to the Tools page. */
							esc_html__( 'Want to see it at work? Try %s on the Tools page.', 'pragma-auto-cache-busting-for-css-js' ),
							'<a href="' . esc_url( Admin::page_url( Admin::PAGE_TOOLS ) ) . '">' . esc_html__( 'Check a page', 'pragma-auto-cache-busting-for-css-js' ) . '</a>'
						);
						?>
					</p>
				</div>

				<?php Admin::render_review_card(); ?>
			</aside>
		</div>
		<?php
		Admin::close_page();
	}
}
