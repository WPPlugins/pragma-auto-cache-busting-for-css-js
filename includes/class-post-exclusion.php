<?php
/**
 * Per-page "exclude from cache busting" box on every public post type.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets editors switch cache busting off for a single page, post, or public CPT entry.
 */
class Post_Exclusion {

	const META_KEY     = '_pragma_acb_exclude';
	const NONCE_ACTION = 'pragma_acb_save_exclusion';
	const NONCE_NAME   = 'pragma_acb_exclusion_nonce';

	/**
	 * Per-request cache of whether the current front-end page is excluded.
	 *
	 * @var bool|null
	 */
	private static $current_excluded = null;

	/**
	 * Registers the meta, the edit screen box, and the save handler.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ), 20 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Public post types that have their own front-end pages, attachments left out.
	 *
	 * @return string[]
	 */
	public static function get_post_types() {
		$types = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			)
		);

		unset( $types['attachment'] );

		/**
		 * Filters which post types get the exclusion box.
		 *
		 * @param string[] $types Post type names.
		 */
		return array_values( (array) apply_filters( 'pragma_acb_post_types', array_values( $types ) ) );
	}

	/**
	 * Registers the meta key for each post type, so the block editor saves it too.
	 */
	public static function register_meta() {
		foreach ( self::get_post_types() as $post_type ) {
			register_post_meta(
				$post_type,
				self::META_KEY,
				array(
					'type'              => 'boolean',
					'single'            => true,
					'default'           => false,
					'show_in_rest'      => true,
					'sanitize_callback' => 'rest_sanitize_boolean',
					'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}

	/**
	 * Adds the box to the side of the edit screen.
	 */
	public static function add_meta_box() {
		add_meta_box(
			'pragma-acb-exclusion',
			__( 'Pragma Cache Busting', 'pragma-auto-cache-busting-for-css-js' ),
			array( __CLASS__, 'render_meta_box' ),
			self::get_post_types(),
			'side',
			'low'
		);
	}

	/**
	 * Renders the box contents.
	 *
	 * @param \WP_Post $post Current post.
	 */
	public static function render_meta_box( $post ) {
		if ( Exclusions::is_post_type_excluded( $post->post_type ) ) {
			$type_object = get_post_type_object( $post->post_type );
			?>
			<p class="description">
				<span class="dashicons dashicons-lock" aria-hidden="true" style="font-size:16px;width:16px;height:16px;vertical-align:text-bottom;"></span>
				<?php
				printf(
					/* translators: %s: post type name, e.g. "Pages". */
					esc_html__( 'All %s are excluded in Cache Busting settings, so files here already keep their original versions.', 'pragma-auto-cache-busting-for-css-js' ),
					esc_html( $type_object ? $type_object->labels->name : $post->post_type )
				);
				?>
			</p>
			<p>
				<a href="<?php echo esc_url( Admin::page_url( Admin::PAGE_EXCLUSIONS ) . '#pragma-acb-post-types' ); ?>"><?php esc_html_e( 'Change this in Exclusions', 'pragma-auto-cache-busting-for-css-js' ); ?></a>
			</p>
			<?php
			return;
		}

		$excluded = (bool) get_post_meta( $post->ID, self::META_KEY, true );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<p>
			<label for="pragma-acb-exclude">
				<input type="checkbox" id="pragma-acb-exclude" name="pragma_acb_exclude" value="1" <?php checked( $excluded ); ?> />
				<?php esc_html_e( 'Exclude this page', 'pragma-auto-cache-busting-for-css-js' ); ?>
			</label>
		</p>
		<p class="description">
			<?php esc_html_e( 'Files on this page keep their original versions.', 'pragma-auto-cache-busting-for-css-js' ); ?>
		</p>
		<?php
	}

	/**
	 * Saves the box from the classic editor, or the block editor's meta box request.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! in_array( $post->post_type, Exclusions::get_pageable_post_types(), true ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['pragma_acb_exclude'] ) ) {
			update_post_meta( $post_id, self::META_KEY, true );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	/**
	 * Whether the page being viewed on the front end has been excluded.
	 *
	 * @return bool
	 */
	public static function is_current_page_excluded() {
		if ( null !== self::$current_excluded ) {
			return self::$current_excluded;
		}

		// Before the main query has run, we cannot know the page yet, so do not cache that answer.
		if ( is_admin() || ! did_action( 'wp' ) ) {
			return false;
		}

		$excluded       = false;
		$excluded_types = Exclusions::get_post_types();

		if ( is_singular() ) {
			$post_id  = get_queried_object_id();
			$excluded = $post_id > 0 && ( in_array( get_post_type( $post_id ), $excluded_types, true ) || (bool) get_post_meta( $post_id, self::META_KEY, true ) );
		} elseif ( $excluded_types && is_post_type_archive( $excluded_types ) ) {
			$excluded = true;
		}

		self::$current_excluded = $excluded;

		return $excluded;
	}
}
