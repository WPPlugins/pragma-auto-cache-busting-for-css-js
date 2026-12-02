<?php
/**
 * The Tools page: check a page, refresh, and WP-CLI usage.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the Tools page.
 */
class Tools {

	/**
	 * Renders the Tools page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		Admin::open_page( Admin::PAGE_TOOLS );
		?>
		<div class="pragma-acb-layout">
			<div class="pragma-acb-main">
				<div class="card pragma-acb-card pragma-acb-scan" data-pragma-acb-scan hidden>
					<div class="pragma-acb-field__head">
						<h2><?php esc_html_e( 'Check a page', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
						<?php Admin::tip( 'pragma-acb-scan-tip', __( 'Loads a page of this site and lists every CSS and JS file on it, with the version each one ends up with, as per your saved settings.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
					</div>
					<form class="pragma-acb-scan__form" data-pragma-acb-scan-form>
						<label class="screen-reader-text" for="pragma-acb-scan-url"><?php esc_html_e( 'Page address', 'pragma-auto-cache-busting-for-css-js' ); ?></label>
						<input type="url" class="regular-text code" id="pragma-acb-scan-url" value="<?php echo esc_attr( trailingslashit( home_url() ) ); ?>" data-pragma-acb-scan-url />
						<button type="submit" class="button button-primary" data-pragma-acb-scan-button>
							<span class="dashicons dashicons-search" aria-hidden="true"></span>
							<?php esc_html_e( 'Check page', 'pragma-auto-cache-busting-for-css-js' ); ?>
						</button>
					</form>
					<p class="pragma-acb-scan__summary" data-pragma-acb-scan-summary role="status" aria-live="polite"></p>
					<div class="pragma-acb-scan__filters" data-pragma-acb-scan-filters hidden role="group" aria-label="<?php esc_attr_e( 'Filter results', 'pragma-auto-cache-busting-for-css-js' ); ?>">
						<button type="button" class="button button-small is-pressed" aria-pressed="true" data-pragma-acb-filter="all"><?php esc_html_e( 'All', 'pragma-auto-cache-busting-for-css-js' ); ?></button>
						<button type="button" class="button button-small" aria-pressed="false" data-pragma-acb-filter="plugin"><?php esc_html_e( 'Versioned by this plugin', 'pragma-auto-cache-busting-for-css-js' ); ?></button>
						<button type="button" class="button button-small" aria-pressed="false" data-pragma-acb-filter="other"><?php esc_html_e( 'Everything else', 'pragma-auto-cache-busting-for-css-js' ); ?></button>
					</div>
					<div class="pragma-acb-scan__table-wrap">
						<table class="widefat striped pragma-acb-scan__table" data-pragma-acb-scan-table hidden>
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'File', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Handle', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Type', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Version', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Status', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
								</tr>
							</thead>
							<tbody></tbody>
						</table>
					</div>
					<noscript><p><?php esc_html_e( 'This check needs JavaScript in your browser.', 'pragma-auto-cache-busting-for-css-js' ); ?></p></noscript>
				</div>

				<div class="card pragma-acb-card">
					<div class="pragma-acb-field__head">
						<h2><?php esc_html_e( 'WP-CLI', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
						<?php Admin::tip( 'pragma-acb-cli-tip', __( 'Add the refresh command to your deployment script, so every deployment gives visitors fresh files. On multisite, add --url=<site address> to target one site.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
					</div>
					<table class="pragma-acb-cli">
						<tbody>
							<tr>
								<td><code>wp cache-busting refresh</code></td>
								<td><?php esc_html_e( 'Gives every handled file a new version.', 'pragma-auto-cache-busting-for-css-js' ); ?></td>
							</tr>
							<tr>
								<td><code>wp cache-busting status</code></td>
								<td><?php esc_html_e( 'Shows the current settings and exclusions.', 'pragma-auto-cache-busting-for-css-js' ); ?></td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<aside class="pragma-acb-side">
				<?php Refresh::render_card( Settings::get_last_refresh_label() ); ?>

				<div class="card pragma-acb-card">
					<h2><?php esc_html_e( 'Site Health', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
					<p class="pragma-acb-muted"><?php esc_html_e( 'Site Health also checks whether another plugin is changing or removing file versions.', 'pragma-auto-cache-busting-for-css-js' ); ?></p>
					<p><a class="button" href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'Open Site Health', 'pragma-auto-cache-busting-for-css-js' ); ?></a></p>
				</div>

				<?php Admin::render_review_card(); ?>
			</aside>
		</div>
		<?php
		Admin::close_page();
	}
}
