<?php
/**
 * Exclusion options and the Exclusions page.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything that can be left out: pages, post types, plugins, themes, handles, and path patterns.
 */
class Exclusions {

	const OPTION_HANDLES    = 'pragma_acb_excluded_handles';
	const OPTION_POST_TYPES = 'pragma_acb_excluded_post_types';
	const OPTION_PLUGINS    = 'pragma_acb_excluded_plugins';
	const OPTION_THEMES     = 'pragma_acb_excluded_themes';
	const OPTION_PATTERNS   = 'pragma_acb_excluded_patterns';

	const SETTINGS_GROUP = 'pragma_acb_exclusions';
	const ADD_ACTION     = 'pragma_acb_exclude_post';
	const REMOVE_ACTION  = 'pragma_acb_include_posts';
	const SEARCH_ACTION  = 'pragma_acb_search_posts';
	const AJAX_ADD       = 'pragma_acb_exclude_post_ajax';
	const AJAX_REMOVE    = 'pragma_acb_include_posts_ajax';
	const AJAX_PAGE      = 'pragma_acb_pages_list';
	const IMPORT_ACTION  = 'pragma_acb_import_posts';
	const AJAX_IMPORT    = 'pragma_acb_import_posts_ajax';
	const EXPORT_ACTION  = 'pragma_acb_export_posts';
	const IMPORT_LIMIT   = 500;
	const MESSAGE_ARG    = 'pragma_acb_msg';
	const PER_PAGE       = 20;

	/**
	 * Per-request cache.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_' . self::ADD_ACTION, array( __CLASS__, 'handle_add' ) );
		add_action( 'admin_post_' . self::REMOVE_ACTION, array( __CLASS__, 'handle_remove' ) );
		add_action( 'wp_ajax_' . self::SEARCH_ACTION, array( __CLASS__, 'handle_search' ) );
		add_action( 'wp_ajax_' . self::AJAX_ADD, array( __CLASS__, 'handle_add_ajax' ) );
		add_action( 'wp_ajax_' . self::AJAX_REMOVE, array( __CLASS__, 'handle_remove_ajax' ) );
		add_action( 'wp_ajax_' . self::AJAX_PAGE, array( __CLASS__, 'handle_page_ajax' ) );
		add_action( 'admin_post_' . self::IMPORT_ACTION, array( __CLASS__, 'handle_import' ) );
		add_action( 'wp_ajax_' . self::AJAX_IMPORT, array( __CLASS__, 'handle_import_ajax' ) );
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( __CLASS__, 'handle_export' ) );
		add_action( 'update_option_' . self::OPTION_HANDLES, array( __CLASS__, 'reset' ) );
	}

	/**
	 * Clears the per-request cache.
	 */
	public static function reset() {
		self::$cache = array();
	}

	/**
	 * Reads a list option, cached per request.
	 *
	 * @param string $option Option key.
	 * @return string[]
	 */
	private static function get_list( $option ) {
		if ( ! isset( self::$cache[ $option ] ) ) {
			$value = get_option( $option, array() );

			if ( is_string( $value ) ) {
				$value = '' === $value ? array() : explode( "\n", $value );
			}

			self::$cache[ $option ] = array_values( array_filter( array_map( 'strval', (array) $value ) ) );
		}

		return self::$cache[ $option ];
	}

	/**
	 * Excluded script/style handles.
	 *
	 * @return string[]
	 */
	public static function get_handles() {
		return self::get_list( self::OPTION_HANDLES );
	}

	/**
	 * Post types excluded as a whole.
	 *
	 * @return string[]
	 */
	public static function get_post_types() {
		return self::get_list( self::OPTION_POST_TYPES );
	}

	/**
	 * Whether a whole post type is excluded.
	 *
	 * @param string $post_type Post type name.
	 * @return bool
	 */
	public static function is_post_type_excluded( $post_type ) {
		return in_array( (string) $post_type, self::get_post_types(), true );
	}

	/**
	 * Post types whose entries can still be excluded one by one.
	 *
	 * @return string[]
	 */
	public static function get_pageable_post_types() {
		return array_values( array_diff( Post_Exclusion::get_post_types(), self::get_post_types() ) );
	}

	/**
	 * Whether a resolved file belongs to an excluded plugin or theme.
	 *
	 * @param string $real_path Normalized real path of the file.
	 * @return bool
	 */
	public static function is_file_excluded( $real_path ) {
		foreach ( self::get_excluded_dirs() as $dir ) {
			if ( $real_path === $dir || 0 === strpos( $real_path, $dir . '/' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Real folders (or single-file plugin paths) of excluded plugins and themes.
	 *
	 * @return string[]
	 */
	private static function get_excluded_dirs() {
		if ( isset( self::$cache['dirs'] ) ) {
			return self::$cache['dirs'];
		}

		$dirs = array();

		foreach ( self::get_list( self::OPTION_PLUGINS ) as $slug ) {
			$real = realpath( WP_PLUGIN_DIR . '/' . $slug );
			if ( false !== $real ) {
				$dirs[] = untrailingslashit( wp_normalize_path( $real ) );
			}
		}

		foreach ( self::get_list( self::OPTION_THEMES ) as $slug ) {
			$theme = wp_get_theme( $slug );
			$real  = $theme->exists() ? realpath( $theme->get_stylesheet_directory() ) : false;
			if ( false !== $real ) {
				$dirs[] = untrailingslashit( wp_normalize_path( $real ) );
			}
		}

		self::$cache['dirs'] = $dirs;

		return $dirs;
	}

	/**
	 * Whether a URL path matches one of the excluded patterns.
	 *
	 * A pattern with "*" is matched against the whole path; one without is matched anywhere in it.
	 *
	 * @param string $url_path URL path, e.g. /wp-content/plugins/x/vendor/a.js.
	 * @return bool
	 */
	public static function matches_pattern( $url_path ) {
		if ( ! isset( self::$cache['regex'] ) ) {
			$regex = array();

			foreach ( self::get_list( self::OPTION_PATTERNS ) as $pattern ) {
				$quoted  = str_replace( '\*', '.*', preg_quote( $pattern, '#' ) );
				$regex[] = false === strpos( $pattern, '*' ) ? '#' . $quoted . '#i' : '#^' . $quoted . '$#i';
			}

			self::$cache['regex'] = $regex;
		}

		foreach ( self::$cache['regex'] as $regex ) {
			if ( preg_match( $regex, $url_path ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Registers the exclusion options.
	 */
	public static function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_POST_TYPES,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_post_types' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_PLUGINS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_plugins' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_THEMES,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_themes' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_HANDLES,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_handles' ),
				'default'           => '',
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_PATTERNS,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_patterns' ),
				'default'           => '',
			)
		);
	}

	/**
	 * Keeps only known public post types.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function sanitize_post_types( $value ) {
		return array_values( array_intersect( array_map( 'sanitize_key', (array) $value ), Post_Exclusion::get_post_types() ) );
	}

	/**
	 * Keeps only installed plugin folders (or single-file plugins).
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function sanitize_plugins( $value ) {
		return array_values( array_intersect( array_map( 'sanitize_text_field', (array) $value ), array_keys( self::get_plugin_choices() ) ) );
	}

	/**
	 * Keeps only installed themes.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function sanitize_themes( $value ) {
		return array_values( array_intersect( array_map( 'sanitize_text_field', (array) $value ), array_keys( wp_get_themes() ) ) );
	}

	/**
	 * One clean handle per line.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_handles( $value ) {
		return self::sanitize_lines( $value, '/[^A-Za-z0-9_\-\.\/@]/' );
	}

	/**
	 * One clean path pattern per line.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_patterns( $value ) {
		return self::sanitize_lines( $value, '/[^A-Za-z0-9_\-\.\/\*]/' );
	}

	/**
	 * Splits on whitespace/commas, strips disallowed characters, removes duplicates.
	 *
	 * @param mixed  $value   Raw value.
	 * @param string $disallow Regex of characters to strip.
	 * @return string
	 */
	private static function sanitize_lines( $value, $disallow ) {
		$items = array();

		foreach ( (array) preg_split( '/[\s,]+/', (string) $value ) as $part ) {
			$item = preg_replace( $disallow, '', $part );
			if ( '' !== $item ) {
				$items[] = $item;
			}
		}

		return implode( "\n", array_slice( array_unique( $items ), 0, 100 ) );
	}

	/**
	 * Active plugins (site and network), keyed by folder name or single file, minus this one.
	 *
	 * @return array[] slug => array( name, version ).
	 */
	public static function get_plugin_choices() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$own     = plugin_basename( PRAGMA_ACB_FILE );
		$all     = get_plugins();
		$choices = array();

		foreach ( array_unique( $active ) as $file ) {
			if ( $file === $own || ! isset( $all[ $file ] ) ) {
				continue;
			}

			$slug             = false === strpos( $file, '/' ) ? $file : dirname( $file );
			$choices[ $slug ] = array( $all[ $file ]['Name'], $all[ $file ]['Version'] );
		}

		uasort(
			$choices,
			function ( $a, $b ) {
				return strcasecmp( $a[0], $b[0] );
			}
		);

		return $choices;
	}

	/**
	 * Adds the entry from the submitted form to the excluded pages.
	 *
	 * The caller must have verified the nonce and capability.
	 *
	 * @return string Message key.
	 */
	private static function add_from_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by the caller.
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( ! $post_id && ! empty( $_POST['post_lookup'] ) ) {
			$lookup  = sanitize_text_field( wp_unslash( $_POST['post_lookup'] ) );
			$post_id = ctype_digit( $lookup ) ? (int) $lookup : url_to_postid( esc_url_raw( $lookup ) );
		}
		// phpcs:enable

		$post = $post_id ? get_post( $post_id ) : null;

		if ( ! $post ) {
			return 'notfound';
		}

		if ( ! in_array( $post->post_type, self::get_pageable_post_types(), true ) ) {
			return 'unsupported';
		}

		if ( get_post_meta( $post->ID, Post_Exclusion::META_KEY, true ) ) {
			return 'already';
		}

		update_post_meta( $post->ID, Post_Exclusion::META_KEY, true );

		return 'added';
	}

	/**
	 * Removes the submitted entries from the excluded pages.
	 *
	 * The caller must have verified the nonce and capability.
	 *
	 * @return int Number of entries removed.
	 */
	private static function remove_from_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by the caller.
		if ( ! empty( $_POST['single'] ) ) {
			$ids = array( absint( $_POST['single'] ) );
		} else {
			$ids = isset( $_POST['post_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['post_ids'] ) ) : array();
		}
		// phpcs:enable

		$count = 0;

		foreach ( array_filter( $ids ) as $id ) {
			if ( delete_post_meta( $id, Post_Exclusion::META_KEY ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Adds an entry, from the no-JS form post.
	 */
	public static function handle_add() {
		self::verify_request( self::ADD_ACTION );
		self::redirect( self::add_from_request() );
	}

	/**
	 * Removes entries, from the no-JS form post.
	 */
	public static function handle_remove() {
		self::verify_request( self::REMOVE_ACTION );

		$count = self::remove_from_request();
		self::redirect( $count ? 'removed' : 'nothing', $count );
	}

	/**
	 * Adds an entry over AJAX and returns the refreshed card.
	 */
	public static function handle_add_ajax() {
		self::verify_ajax( self::ADD_ACTION );
		self::send_card( self::add_from_request() );
	}

	/**
	 * Removes entries over AJAX and returns the refreshed card.
	 */
	public static function handle_remove_ajax() {
		self::verify_ajax( self::REMOVE_ACTION );

		$count = self::remove_from_request();
		self::send_card( $count ? 'removed' : 'nothing', $count );
	}

	/**
	 * Returns another page of the excluded list over AJAX. Read only.
	 */
	public static function handle_page_ajax() {
		self::verify_ajax( self::SEARCH_ACTION );
		self::send_card( '' );
	}

	/**
	 * Works out which entries a pasted line refers to: an ID, an address, a page path, or a slug.
	 *
	 * @param string $line One line from the import box.
	 * @return int[] Matching post IDs, possibly more than one for a slug shared across post types.
	 */
	private static function resolve_line( $line ) {
		$line = trim( $line, " \t\"'" );

		if ( '' === $line ) {
			return array();
		}

		if ( ctype_digit( $line ) ) {
			return array( (int) $line );
		}

		if ( preg_match( '#^(https?:)?//#i', $line ) || 0 === strpos( $line, '/' ) ) {
			$url = preg_match( '#^(https?:)?//#i', $line ) ? $line : home_url( $line );
			$id  = url_to_postid( esc_url_raw( $url ) );

			if ( $id ) {
				return array( $id );
			}

			// Not a known address, so try its path as a page path or slug below.
			$line = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
			if ( '' === $line ) {
				return array();
			}
		}

		$types = self::get_pageable_post_types();

		if ( false !== strpos( $line, '/' ) ) {
			foreach ( $types as $type ) {
				if ( is_post_type_hierarchical( $type ) ) {
					$page = get_page_by_path( $line, OBJECT, $type );
					if ( $page ) {
						return array( $page->ID );
					}
				}
			}
			$line = basename( $line );
		}

		return get_posts(
			array(
				'name'           => sanitize_title( $line ),
				'post_type'      => $types,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => 5,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
	}

	/**
	 * Excludes every entry listed in the import box. The caller must have verified the nonce and capability.
	 *
	 * @return array Counts: "added", "already", plus "missing" (lines that matched nothing) and "empty".
	 */
	private static function import_from_request() {
		// Sanitized line by line below: sanitize_textarea_field() would strip the percent-encoded
		// characters that non-English addresses use (e.g. %ce%b5), breaking those lines.
		$raw   = isset( $_POST['import_lines'] ) ? wp_check_invalid_utf8( (string) wp_unslash( $_POST['import_lines'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified by the caller; sanitized per line below.
		$lines = array();

		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( wp_strip_all_tags( $line ) );
			if ( '' !== $line ) {
				$lines[] = $line;
			}
		}

		$lines = array_slice( $lines, 0, self::IMPORT_LIMIT );
		$types = self::get_pageable_post_types();

		$result = array(
			'added'   => 0,
			'already' => 0,
			'missing' => array(),
			'empty'   => empty( $lines ),
		);

		foreach ( $lines as $line ) {
			// For CSV files, only the first column is used.
			if ( false !== strpos( $line, ',' ) ) {
				$columns = str_getcsv( $line );
				$line    = trim( (string) $columns[0] );
			}

			if ( in_array( strtolower( $line ), array( 'url', 'address', 'slug', 'id', 'link', 'page' ), true ) ) {
				continue;
			}

			$found = false;

			foreach ( self::resolve_line( $line ) as $id ) {
				$post = get_post( $id );

				if ( ! $post || ! in_array( $post->post_type, $types, true ) ) {
					continue;
				}

				$found = true;

				if ( get_post_meta( $post->ID, Post_Exclusion::META_KEY, true ) ) {
					++$result['already'];
					continue;
				}

				update_post_meta( $post->ID, Post_Exclusion::META_KEY, true );
				++$result['added'];
			}

			if ( ! $found && '' !== $line ) {
				$result['missing'][] = $line;
			}
		}

		return $result;
	}

	/**
	 * Notice for an import result.
	 *
	 * @param int      $added   Entries newly excluded.
	 * @param int      $already Entries that were already excluded.
	 * @param int      $missing Number of lines that matched nothing.
	 * @param string[] $names   Optional: the lines that matched nothing, to list a few.
	 * @return string[] array( type, text ).
	 */
	private static function import_message( $added, $already, $missing, $names = array() ) {
		/* translators: %d: number of entries. */
		$parts = array( sprintf( _n( '%d entry excluded', '%d entries excluded', $added, 'pragma-auto-cache-busting-for-css-js' ), $added ) );

		if ( $already ) {
			/* translators: %d: number of entries. */
			$parts[] = sprintf( _n( '%d was already excluded', '%d were already excluded', $already, 'pragma-auto-cache-busting-for-css-js' ), $already );
		}

		if ( $missing ) {
			/* translators: %d: number of lines. */
			$text = sprintf( _n( '%d not found', '%d not found', $missing, 'pragma-auto-cache-busting-for-css-js' ), $missing );

			if ( $names ) {
				$text .= ': ' . implode( ', ', array_slice( $names, 0, 5 ) ) . ( count( $names ) > 5 ? ', …' : '' );
			}

			$parts[] = $text;
		}

		$type = $missing ? 'warning' : ( $added ? 'success' : 'info' );

		return array( $type, implode( '; ', $parts ) . '.' );
	}

	/**
	 * Bulk import, from the no-JS form post.
	 */
	public static function handle_import() {
		self::verify_request( self::IMPORT_ACTION );

		$result = self::import_from_request();

		if ( $result['empty'] ) {
			self::redirect( 'emptyimport' );
		}

		wp_safe_redirect(
			Admin::page_url(
				Admin::PAGE_EXCLUSIONS,
				array(
					self::MESSAGE_ARG => 'imported',
					'count'           => $result['added'],
					'already'         => $result['already'],
					'missing'         => count( $result['missing'] ),
				)
			) . '#pragma-acb-pages'
		);
		exit;
	}

	/**
	 * Bulk import over AJAX, returning the refreshed card.
	 */
	public static function handle_import_ajax() {
		self::verify_ajax( self::IMPORT_ACTION );

		$result = self::import_from_request();

		if ( $result['empty'] ) {
			self::send_card( 'emptyimport' );
		}

		self::send_card( '', 0, self::import_message( $result['added'], $result['already'], count( $result['missing'] ), $result['missing'] ) );
	}

	/**
	 * Downloads the excluded entries as a plain-text list of addresses, the same format the import accepts.
	 */
	public static function handle_export() {
		self::verify_request( self::EXPORT_ACTION );

		$args           = self::excluded_posts_query_args( 1, -1 );
		$args['fields'] = 'ids';
		$host           = sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="excluded-pages-' . $host . '-' . gmdate( 'Y-m-d' ) . '.txt"' );

		foreach ( get_posts( $args ) as $id ) {
			echo esc_url_raw( (string) get_permalink( $id ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text file download, not HTML; the URL is sanitized with esc_url_raw().
		}

		exit;
	}

	/**
	 * Sends the message plus the re-rendered pages card as JSON.
	 *
	 * @param string        $message Message key.
	 * @param int           $count   Optional count for the message.
	 * @param string[]|null $note    Optional ready-made array( type, text ) instead of a message key.
	 */
	private static function send_card( $message, $count = 0, $note = null ) {
		$paged = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in verify_ajax().
		$note  = $note ? $note : self::get_message( $message, $count );

		ob_start();
		self::render_pages_card( $paged );
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'html'    => $html,
				'type'    => $note[0],
				'message' => $note[1],
				'total'   => self::count_excluded_posts(),
			)
		);
	}

	/**
	 * Capability and nonce check for the form posts.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_request( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'pragma-auto-cache-busting-for-css-js' ), 403 );
		}

		check_admin_referer( $action );
	}

	/**
	 * Capability and nonce check for the AJAX requests. Uses the same nonce as the forms.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify_ajax( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		check_ajax_referer( $action );
	}

	/**
	 * Redirects back to the Exclusions page with a message.
	 *
	 * @param string $message Message key.
	 * @param int    $count   Optional count for the message.
	 */
	private static function redirect( $message, $count = 0 ) {
		wp_safe_redirect(
			Admin::page_url(
				Admin::PAGE_EXCLUSIONS,
				array(
					self::MESSAGE_ARG => $message,
					'count'           => (int) $count,
				)
			) . '#pragma-acb-pages'
		);
		exit;
	}

	/**
	 * Live search for the "add a page" box.
	 */
	public static function handle_search() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		check_ajax_referer( self::SEARCH_ACTION );

		$term  = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
		$types = self::get_pageable_post_types();

		if ( '' === $term || empty( $types ) ) {
			wp_send_json_success( array() );
		}

		$args = array(
			'post_type'      => $types,
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => 10,
			'no_found_rows'  => true,
		);

		if ( ctype_digit( $term ) ) {
			$args['post__in'] = array( (int) $term );
		} else {
			$args['s'] = $term;
		}

		$results = array();

		foreach ( get_posts( $args ) as $post ) {
			$type      = get_post_type_object( $post->post_type );
			$results[] = array(
				'id'       => $post->ID,
				'title'    => '' !== get_the_title( $post ) ? get_the_title( $post ) : __( '(no title)', 'pragma-auto-cache-busting-for-css-js' ),
				'type'     => $type ? $type->labels->singular_name : $post->post_type,
				'excluded' => (bool) get_post_meta( $post->ID, Post_Exclusion::META_KEY, true ),
			);
		}

		wp_send_json_success( $results );
	}

	/**
	 * Renders the result message after a no-JS add/remove.
	 */
	private static function render_message() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		$message = isset( $_GET[ self::MESSAGE_ARG ] ) ? sanitize_key( $_GET[ self::MESSAGE_ARG ] ) : '';
		$count   = isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 0;
		// phpcs:enable

		if ( 'imported' === $message ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			$note = self::import_message( $count, isset( $_GET['already'] ) ? absint( $_GET['already'] ) : 0, isset( $_GET['missing'] ) ? absint( $_GET['missing'] ) : 0 );
		} else {
			$note = self::get_message( $message, $count );
		}

		if ( '' !== $note[1] ) {
			printf( '<div class="notice notice-%1$s inline"><p>%2$s</p></div>', esc_attr( $note[0] ), esc_html( $note[1] ) );
		}
	}

	/**
	 * Notice type and text for a message key.
	 *
	 * @param string $message Message key.
	 * @param int    $count   Count used by some messages.
	 * @return string[] array( type, text ), text empty if the key is unknown.
	 */
	private static function get_message( $message, $count ) {
		$messages = array(
			'added'       => array( 'success', __( 'Excluded. Files on that page now keep their original versions.', 'pragma-auto-cache-busting-for-css-js' ) ),
			/* translators: %d: number of entries. */
			'removed'     => array( 'success', sprintf( _n( '%d entry is versioned again.', '%d entries are versioned again.', $count, 'pragma-auto-cache-busting-for-css-js' ), $count ) ),
			'already'     => array( 'info', __( 'That entry is already excluded.', 'pragma-auto-cache-busting-for-css-js' ) ),
			'notfound'    => array( 'error', __( 'Sorry, no entry was found. Kindly pick one from the search results, or enter its ID or full address.', 'pragma-auto-cache-busting-for-css-js' ) ),
			'unsupported' => array( 'error', __( 'That entry\'s post type is either not public or already excluded as a whole.', 'pragma-auto-cache-busting-for-css-js' ) ),
			'nothing'     => array( 'info', __( 'Nothing was selected.', 'pragma-auto-cache-busting-for-css-js' ) ),
			'emptyimport' => array( 'info', __( 'Kindly paste at least one page address, slug, or ID, or choose a file.', 'pragma-auto-cache-busting-for-css-js' ) ),
		);

		return isset( $messages[ $message ] ) ? $messages[ $message ] : array( 'info', '' );
	}

	/**
	 * Renders the Exclusions page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$public_types   = Post_Exclusion::get_post_types();
		$excluded_types = self::get_post_types();
		$plugin_choices = self::get_plugin_choices();
		$themes         = wp_get_themes();

		Admin::open_page( Admin::PAGE_EXCLUSIONS );
		self::render_message();
		?>

		<div class="pragma-acb-layout">
			<div class="pragma-acb-main">


				<form action="options.php" method="post" class="pragma-acb-form" data-pragma-acb-form>
					<?php settings_fields( self::SETTINGS_GROUP ); ?>

					<div class="card pragma-acb-card" id="pragma-acb-post-types">
						<div class="pragma-acb-field__head">
							<h2><?php esc_html_e( 'Post types', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
							<?php Admin::tip( 'pragma-acb-types-tip', __( 'Excludes every entry of a post type, including its archive page. The "Exclude this page" box on those entries is then switched off, with a link back here.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
						</div>
						<div class="pragma-acb-grid">
							<?php
							foreach ( $public_types as $type_name ) :
								$type_object = get_post_type_object( $type_name );
								$counts      = wp_count_posts( $type_name );
								Admin::toggle(
									self::OPTION_POST_TYPES . '[]',
									in_array( $type_name, $excluded_types, true ),
									$type_object ? $type_object->labels->name : $type_name,
									'',
									array(
										'id'    => 'pragma-acb-type-' . $type_name,
										'value' => $type_name,
										/* translators: %s: number of published entries. */
										'meta'  => sprintf( __( '%s published', 'pragma-auto-cache-busting-for-css-js' ), number_format_i18n( isset( $counts->publish ) ? $counts->publish : 0 ) ),
									)
								);
							endforeach;
							?>
						</div>
					</div>

					<div class="card pragma-acb-card" id="pragma-acb-themes">
						<div class="pragma-acb-field__head">
							<h2><?php esc_html_e( 'Themes', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
							<?php Admin::tip( 'pragma-acb-themes-tip', __( 'Generally best left on, since theme files are where most day-to-day CSS and JS changes happen. Available for the rare case where a theme handles its own versions.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
						</div>
						<div class="pragma-acb-grid">
							<?php
							$excluded_themes = self::get_list( self::OPTION_THEMES );
							$active_theme    = get_stylesheet();
							$parent_theme    = get_template();
							foreach ( $themes as $slug => $theme ) {
								$meta = '';
								if ( $slug === $active_theme ) {
									$meta = __( 'Active', 'pragma-auto-cache-busting-for-css-js' );
								} elseif ( $slug === $parent_theme ) {
									$meta = __( 'Parent of active', 'pragma-auto-cache-busting-for-css-js' );
								}
								Admin::toggle(
									self::OPTION_THEMES . '[]',
									in_array( $slug, $excluded_themes, true ),
									$theme->get( 'Name' ),
									'',
									array(
										'id'    => 'pragma-acb-theme-' . sanitize_html_class( $slug ),
										'value' => $slug,
										'meta'  => $meta,
									)
								);
							}
							?>
						</div>
					</div>

					<div class="card pragma-acb-card" id="pragma-acb-plugins">
						<div class="pragma-acb-field__head">
							<h2><?php esc_html_e( 'Plugins', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
							<?php Admin::tip( 'pragma-acb-plugins-tip', __( 'CSS and JS files that belong to an excluded plugin keep their original versions. Handy if a plugin manages its own versions, or does not get along with query strings.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
						</div>
						<?php if ( empty( $plugin_choices ) ) : ?>
							<p class="pragma-acb-muted"><?php esc_html_e( 'No other active plugins.', 'pragma-auto-cache-busting-for-css-js' ); ?></p>
						<?php else : ?>
							<div class="pragma-acb-grid">
								<?php
								$excluded_plugins = self::get_list( self::OPTION_PLUGINS );
								foreach ( $plugin_choices as $slug => $plugin ) {
									Admin::toggle(
										self::OPTION_PLUGINS . '[]',
										in_array( $slug, $excluded_plugins, true ),
										$plugin[0],
										'',
										array(
											'id'    => 'pragma-acb-plugin-' . sanitize_html_class( $slug ),
											'value' => $slug,
											'meta'  => $plugin[1] ? 'v' . $plugin[1] : '',
										)
									);
								}
								?>
							</div>
						<?php endif; ?>
					</div>

					<div class="card pragma-acb-card" id="pragma-acb-files">
						<h2><?php esc_html_e( 'Specific files', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>

						<div class="pragma-acb-field">
							<div class="pragma-acb-field__head">
								<label class="pragma-acb-field__label" for="<?php echo esc_attr( self::OPTION_HANDLES ); ?>"><?php esc_html_e( 'By handle', 'pragma-auto-cache-busting-for-css-js' ); ?></label>
								<?php Admin::tip( 'pragma-acb-handles-tip', __( 'Type a script or style handle and press Enter. "Check a page" on the Tools page shows the handle of every file.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
							</div>
							<div class="pragma-acb-tags" data-pragma-acb-tags data-placeholder="my-theme-style">
								<textarea class="large-text code" rows="3" id="<?php echo esc_attr( self::OPTION_HANDLES ); ?>" name="<?php echo esc_attr( self::OPTION_HANDLES ); ?>"><?php echo esc_textarea( implode( "\n", self::get_handles() ) ); ?></textarea>
							</div>
						</div>

						<div class="pragma-acb-field">
							<div class="pragma-acb-field__head">
								<label class="pragma-acb-field__label" for="<?php echo esc_attr( self::OPTION_PATTERNS ); ?>"><?php esc_html_e( 'By path pattern', 'pragma-auto-cache-busting-for-css-js' ); ?></label>
								<?php Admin::tip( 'pragma-acb-patterns-tip', __( 'Matched against the file\'s path. Use * as a wildcard, for example */vendor/* or *.min.js. A pattern without * matches anywhere in the path.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
							</div>
							<div class="pragma-acb-tags" data-pragma-acb-tags data-allow="*" data-placeholder="*/vendor/*">
								<textarea class="large-text code" rows="3" id="<?php echo esc_attr( self::OPTION_PATTERNS ); ?>" name="<?php echo esc_attr( self::OPTION_PATTERNS ); ?>"><?php echo esc_textarea( implode( "\n", self::get_list( self::OPTION_PATTERNS ) ) ); ?></textarea>
							</div>
						</div>
					</div>

					<div class="pragma-acb-savebar" data-pragma-acb-savebar>
						<span class="pragma-acb-savebar__note" data-pragma-acb-dirty hidden><?php esc_html_e( 'You have unsaved changes.', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
						<?php submit_button( __( 'Save exclusions', 'pragma-auto-cache-busting-for-css-js' ), 'primary', 'submit', false ); ?>
					</div>
				</form>

				<?php self::render_pages_card(); ?>
			</div>

			<aside class="pragma-acb-side">
				<div class="card pragma-acb-card">
					<h2><?php esc_html_e( 'At a glance', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
					<ul class="pragma-acb-glance">
						<?php
						$glance = array(
							'post-types' => array( __( 'Post types', 'pragma-auto-cache-busting-for-css-js' ), count( $excluded_types ) ),
							'themes'     => array( __( 'Themes', 'pragma-auto-cache-busting-for-css-js' ), count( self::get_list( self::OPTION_THEMES ) ) ),
							'plugins'    => array( __( 'Plugins', 'pragma-auto-cache-busting-for-css-js' ), count( self::get_list( self::OPTION_PLUGINS ) ) ),
							'files'      => array( __( 'Handles and patterns', 'pragma-auto-cache-busting-for-css-js' ), count( self::get_handles() ) + count( self::get_list( self::OPTION_PATTERNS ) ) ),
							'pages'      => array( __( 'Pages and posts', 'pragma-auto-cache-busting-for-css-js' ), self::count_excluded_posts() ),
						);
						foreach ( $glance as $anchor => $row ) :
							?>
							<li>
								<a href="#pragma-acb-<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( $row[0] ); ?></a>
								<span class="pragma-acb-count <?php echo $row[1] ? 'has-items' : ''; ?>" data-pragma-acb-glance="<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( number_format_i18n( $row[1] ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="pragma-acb-muted"><?php esc_html_e( 'Excluded files keep the version they were registered with. Nothing else about them changes.', 'pragma-auto-cache-busting-for-css-js' ); ?></p>
				</div>

				<?php Admin::render_review_card(); ?>
			</aside>
		</div>
		<?php
		Admin::close_page();
	}

	/**
	 * Number of individually excluded entries.
	 *
	 * @return int
	 */
	private static function count_excluded_posts() {
		$query = new \WP_Query( self::excluded_posts_query_args( 1, 1 ) );

		return (int) $query->found_posts;
	}

	/**
	 * Query args for individually excluded entries.
	 *
	 * @param int $paged    Page number.
	 * @param int $per_page Items per page.
	 * @return array
	 */
	private static function excluded_posts_query_args( $paged, $per_page ) {
		return array(
			'post_type'      => Post_Exclusion::get_post_types(),
			'post_status'    => 'any',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'meta_key'       => Post_Exclusion::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin screen only, paginated.
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Same as above.
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
	}

	/**
	 * Renders the excluded pages card: add box, list with remove and bulk remove.
	 *
	 * @param int $paged Page of the list to show; read from the URL when 0.
	 */
	private static function render_pages_card( $paged = 0 ) {
		if ( ! $paged ) {
			$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pagination only.
		}

		$query = new \WP_Query( self::excluded_posts_query_args( $paged, self::PER_PAGE ) );

		// A removal can empty the last page; fall back to the one before it.
		if ( $paged > 1 && ! $query->have_posts() ) {
			$paged = max( 1, (int) $query->max_num_pages );
			$query = new \WP_Query( self::excluded_posts_query_args( $paged, self::PER_PAGE ) );
		}
		?>
		<div class="card pragma-acb-card" id="pragma-acb-pages" data-paged="<?php echo esc_attr( $paged ); ?>">
			<div class="pragma-acb-pages__notice" data-pragma-acb-pages-notice role="status" aria-live="polite"></div>
			<div class="pragma-acb-field__head">
				<h2><?php esc_html_e( 'Pages and posts', 'pragma-auto-cache-busting-for-css-js' ); ?></h2>
				<?php Admin::tip( 'pragma-acb-pages-tip', __( 'Entries excluded here, or from the "Exclude this page" box on their own edit screen. Both stay in sync.', 'pragma-auto-cache-busting-for-css-js' ) ); ?>
			</div>

			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="pragma-acb-add" data-pragma-acb-add>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ADD_ACTION ); ?>" />
				<input type="hidden" name="post_id" value="" data-pragma-acb-add-id />
				<?php wp_nonce_field( self::ADD_ACTION ); ?>
				<label class="screen-reader-text" for="pragma-acb-add-lookup"><?php esc_html_e( 'Search for a page or post to exclude', 'pragma-auto-cache-busting-for-css-js' ); ?></label>
				<div class="pragma-acb-add__field">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<input type="text" id="pragma-acb-add-lookup" name="post_lookup" class="regular-text" autocomplete="off" placeholder="<?php esc_attr_e( 'Search by title, or enter an ID or address', 'pragma-auto-cache-busting-for-css-js' ); ?>" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="pragma-acb-add-results" data-pragma-acb-add-input />
					<ul class="pragma-acb-add__results" id="pragma-acb-add-results" role="listbox" hidden data-pragma-acb-add-results></ul>
				</div>
				<button type="submit" class="button button-primary">
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
					<?php esc_html_e( 'Exclude', 'pragma-auto-cache-busting-for-css-js' ); ?>
				</button>
			</form>

			<div class="pragma-acb-pages__tools">
				<details class="pragma-acb-import">
					<summary>
						<span class="dashicons dashicons-upload" aria-hidden="true"></span>
						<?php esc_html_e( 'Bulk import', 'pragma-auto-cache-busting-for-css-js' ); ?>
					</summary>
					<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="pragma-acb-import__form" data-pragma-acb-import>
						<input type="hidden" name="action" value="<?php echo esc_attr( self::IMPORT_ACTION ); ?>" />
						<?php wp_nonce_field( self::IMPORT_ACTION ); ?>
						<div class="pragma-acb-field__head">
							<label class="pragma-acb-field__label" for="pragma-acb-import-lines"><?php esc_html_e( 'One per line: page address, slug, or ID', 'pragma-auto-cache-busting-for-css-js' ); ?></label>
							<?php
							/* translators: %d: maximum number of lines per import. */
							Admin::tip( 'pragma-acb-import-tip', sprintf( __( 'Works with any public post type. For CSV files, only the first column is read. Up to %d lines per import. The Export button gives a file in this same format.', 'pragma-auto-cache-busting-for-css-js' ), self::IMPORT_LIMIT ) );
							?>
						</div>
						<textarea id="pragma-acb-import-lines" name="import_lines" rows="6" class="large-text code" spellcheck="false" placeholder="<?php echo esc_attr( trailingslashit( home_url( 'about' ) ) . "\ncontact\n42" ); ?>" data-pragma-acb-import-lines></textarea>
						<div class="pragma-acb-import__actions">
							<span class="pragma-acb-import__file hide-if-no-js">
								<input type="file" id="pragma-acb-import-file" accept=".txt,.csv,text/plain,text/csv" data-pragma-acb-import-file />
								<label for="pragma-acb-import-file" class="button">
									<span class="dashicons dashicons-media-text" aria-hidden="true"></span>
									<?php esc_html_e( 'Choose file', 'pragma-auto-cache-busting-for-css-js' ); ?>
								</label>
								<span class="pragma-acb-muted" data-pragma-acb-import-filename></span>
							</span>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Exclude all', 'pragma-auto-cache-busting-for-css-js' ); ?></button>
						</div>
					</form>
				</details>

				<?php if ( $query->have_posts() ) : ?>
					<a class="button pragma-acb-export" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::EXPORT_ACTION ), self::EXPORT_ACTION ) ); ?>">
						<span class="dashicons dashicons-download" aria-hidden="true"></span>
						<?php esc_html_e( 'Export list', 'pragma-auto-cache-busting-for-css-js' ); ?>
					</a>
				<?php else : ?>
					<span class="pragma-acb-export-wrap">
						<button type="button" class="button pragma-acb-export" disabled aria-describedby="pragma-acb-export-note">
							<span class="dashicons dashicons-download" aria-hidden="true"></span>
							<?php esc_html_e( 'Export list', 'pragma-auto-cache-busting-for-css-js' ); ?>
						</button>
						<span class="pragma-acb-muted pragma-acb-export-note" id="pragma-acb-export-note"><?php esc_html_e( 'Available once a page is excluded.', 'pragma-auto-cache-busting-for-css-js' ); ?></span>
					</span>
				<?php endif; ?>
			</div>

			<?php if ( ! $query->have_posts() ) : ?>
				<div class="pragma-acb-empty">
					<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
					<p><?php esc_html_e( 'No pages or posts are excluded, so every page gets fresh versions.', 'pragma-auto-cache-busting-for-css-js' ); ?></p>
				</div>
			<?php else : ?>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" data-pragma-acb-bulk>
					<input type="hidden" name="action" value="<?php echo esc_attr( self::REMOVE_ACTION ); ?>" />
					<?php wp_nonce_field( self::REMOVE_ACTION ); ?>
					<div class="pragma-acb-scan__table-wrap">
						<table class="widefat striped pragma-acb-table">
							<thead>
								<tr>
									<td class="check-column"><input type="checkbox" aria-label="<?php esc_attr_e( 'Select all', 'pragma-auto-cache-busting-for-css-js' ); ?>" data-pragma-acb-select-all /></td>
									<th scope="col"><?php esc_html_e( 'Title', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Type', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Status', 'pragma-auto-cache-busting-for-css-js' ); ?></th>
									<th scope="col" class="pragma-acb-table__actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'pragma-auto-cache-busting-for-css-js' ); ?></span></th>
								</tr>
							</thead>
							<tbody>
								<?php
								foreach ( $query->posts as $post ) :
									$type_object = get_post_type_object( $post->post_type );
									$status      = get_post_status_object( $post->post_status );
									$title       = '' !== get_the_title( $post ) ? get_the_title( $post ) : __( '(no title)', 'pragma-auto-cache-busting-for-css-js' );
									?>
									<tr>
										<th scope="row" class="check-column"><input type="checkbox" name="post_ids[]" value="<?php echo esc_attr( $post->ID ); ?>" aria-label="<?php echo esc_attr( $title ); ?>" /></th>
										<td>
											<strong><a href="<?php echo esc_url( (string) get_edit_post_link( $post->ID ) ); ?>"><?php echo esc_html( $title ); ?></a></strong>
											<?php if ( 'publish' === $post->post_status ) : ?>
												<a class="pragma-acb-table__view" href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View', 'pragma-auto-cache-busting-for-css-js' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'pragma-auto-cache-busting-for-css-js' ); ?></span></a>
											<?php endif; ?>
										</td>
										<td><span class="pragma-acb-pill"><?php echo esc_html( $type_object ? $type_object->labels->singular_name : $post->post_type ); ?></span></td>
										<td><?php echo esc_html( $status ? $status->label : $post->post_status ); ?></td>
										<td class="pragma-acb-table__actions">
											<button type="submit" name="single" value="<?php echo esc_attr( $post->ID ); ?>" class="button button-small pragma-acb-remove" data-title="<?php echo esc_attr( $title ); ?>">
												<?php esc_html_e( 'Remove', 'pragma-auto-cache-busting-for-css-js' ); ?><span class="screen-reader-text"> <?php echo esc_html( $title ); ?></span>
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div class="pragma-acb-table__footer">
						<button type="submit" class="button" data-pragma-acb-bulk-button disabled><?php esc_html_e( 'Remove selected', 'pragma-auto-cache-busting-for-css-js' ); ?></button>
						<?php
						$links = paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%', Admin::page_url( Admin::PAGE_EXCLUSIONS ) ),
								'format'    => '',
								'current'   => $paged,
								'total'     => (int) $query->max_num_pages,
								'prev_text' => '&lsaquo;',
								'next_text' => '&rsaquo;',
							)
						);
						if ( $links ) {
							echo '<span class="pragma-acb-pagination">' . wp_kses_post( $links ) . '</span>';
						}
						?>
					</div>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
