<?php
/**
 * Rewrites the "ver" query arg of local CSS/JS files.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Swaps "ver" for a hash of the file. Any failure returns the original src untouched.
 */
class Versioner {

	/**
	 * Per-request cache of resolved versions, keyed by file path.
	 *
	 * @var array
	 */
	private static $versions = array();

	/**
	 * Per-request cache of URL path prefix to disk directory mappings.
	 *
	 * @var array|null
	 */
	private static $bases = null;

	/**
	 * Stored content hashes (path => "mtime|size|hash"), loaded on first use.
	 *
	 * @var array|null
	 */
	private static $content_hashes = null;

	/**
	 * Whether content hashes changed in this request and need saving.
	 *
	 * @var bool
	 */
	private static $content_dirty = false;

	/**
	 * Registers the loader filters.
	 */
	public static function init() {
		add_filter( 'script_loader_src', array( __CLASS__, 'filter_script_src' ), 20, 2 );
		add_filter( 'style_loader_src', array( __CLASS__, 'filter_style_src' ), 20, 2 );
		// Script modules (WP 6.5+), used for both module tags and the import map.
		add_filter( 'script_module_loader_src', array( __CLASS__, 'filter_script_src' ), 20, 2 );
	}

	/**
	 * Filter callback for script URLs.
	 *
	 * @param mixed  $src    Script URL, normally a string, but other plugins can pass anything.
	 * @param string $handle Script handle.
	 * @return mixed
	 */
	public static function filter_script_src( $src, $handle = '' ) {
		return self::maybe_version( $src, $handle, Settings::OPTION_SCRIPTS );
	}

	/**
	 * Filter callback for stylesheet URLs.
	 *
	 * @param mixed  $src    Stylesheet URL, normally a string, but other plugins can pass anything.
	 * @param string $handle Style handle.
	 * @return mixed
	 */
	public static function filter_style_src( $src, $handle = '' ) {
		return self::maybe_version( $src, $handle, Settings::OPTION_STYLES );
	}

	/**
	 * Replaces the "ver" arg with a file-based version, or returns $src untouched.
	 *
	 * @param mixed  $src        Asset URL.
	 * @param string $handle     Asset handle.
	 * @param string $type_option Option key that switches this asset type on or off.
	 * @return mixed
	 */
	private static function maybe_version( $src, $handle, $type_option ) {
		// Some plugins register non-string srcs (arrays, false, null). Leave those alone.
		if ( ! is_string( $src ) || '' === $src ) {
			return $src;
		}

		try {
			if ( ! Settings::get_bool( Settings::OPTION_ENABLED ) || ! Settings::get_bool( $type_option ) ) {
				return $src;
			}

			if ( is_admin() && ! Settings::get_bool( Settings::OPTION_IN_ADMIN ) ) {
				return $src;
			}

			if ( Post_Exclusion::is_current_page_excluded() ) {
				return $src;
			}

			$handle = is_string( $handle ) ? $handle : '';

			// No "ver" arg means the asset was registered with a null version on purpose.
			$query = wp_parse_url( $src, PHP_URL_QUERY );
			if ( ! is_string( $query ) ) {
				return $src;
			}
			wp_parse_str( $query, $args );
			if ( ! isset( $args['ver'] ) ) {
				return $src;
			}

			if ( '' !== $handle && in_array( $handle, Exclusions::get_handles(), true ) ) {
				return $src;
			}

			$url_path = wp_parse_url( $src, PHP_URL_PATH );
			if ( is_string( $url_path ) && Exclusions::matches_pattern( rawurldecode( $url_path ) ) ) {
				return $src;
			}

			/**
			 * Lets developers skip versioning for a specific asset.
			 *
			 * @param bool   $skip   Whether to skip this asset. Default false.
			 * @param string $handle Asset handle.
			 * @param string $src    Asset URL.
			 */
			if ( apply_filters( 'pragma_acb_skip', false, $handle, $src ) ) {
				return $src;
			}

			$file_path = self::resolve_path( $src );
			if ( false === $file_path || Exclusions::is_file_excluded( $file_path ) ) {
				return $src;
			}

			$version = self::get_file_version( $file_path );
			if ( false === $version ) {
				return $src;
			}

			/**
			 * Filters the final version string for an asset.
			 *
			 * @param string $version   File-based version hash.
			 * @param string $handle    Asset handle.
			 * @param string $file_path Absolute path of the file on disk.
			 */
			$version = apply_filters( 'pragma_acb_version', $version, $handle, $file_path );

			if ( ! is_scalar( $version ) || '' === (string) $version ) {
				return $src;
			}

			$param = Settings::get_query_param();

			// With a custom parameter name, drop "ver" so the URL never carries both.
			if ( 'ver' !== $param ) {
				$src = remove_query_arg( 'ver', $src );
			}

			return add_query_arg( $param, rawurlencode( (string) $version ), $src );
		} catch ( \Throwable $e ) {
			return $src;
		}
	}

	/**
	 * Short hash of the file's mtime and size (or its contents) plus the refresh counter.
	 *
	 * @param string $file_path Absolute file path.
	 * @return string|false
	 */
	private static function get_file_version( $file_path ) {
		if ( isset( self::$versions[ $file_path ] ) ) {
			return self::$versions[ $file_path ];
		}

		$mtime = @filemtime( $file_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file is a normal case here, handled just below.
		$size  = @filesize( $file_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Same as above.

		if ( false === $mtime || false === $size ) {
			self::$versions[ $file_path ] = false;
			return false;
		}

		$basis = $mtime . '|' . $size;

		if ( Settings::SOURCE_CONTENT === Settings::get_version_source() ) {
			$basis = self::get_content_hash( $file_path, $basis );
			if ( false === $basis ) {
				self::$versions[ $file_path ] = false;
				return false;
			}
		}

		$counter = (int) get_option( Settings::OPTION_COUNTER, 0 );

		self::$versions[ $file_path ] = substr( md5( $basis . '|' . $counter ), 0, 10 );

		return self::$versions[ $file_path ];
	}

	/**
	 * Content hash of a file, re-read only when its mtime or size changes.
	 *
	 * Hashes live in one non-autoloaded option, read once per request (in this mode only)
	 * and saved at shutdown only when something changed.
	 *
	 * @param string $file_path Absolute file path.
	 * @param string $stat      "mtime|size" of the file right now.
	 * @return string|false
	 */
	private static function get_content_hash( $file_path, $stat ) {
		if ( null === self::$content_hashes ) {
			$stored               = get_option( Settings::OPTION_CONTENT_HASHES, array() );
			self::$content_hashes = is_array( $stored ) ? $stored : array();
		}

		// Kept small on purpose, since it is read on every page load in this mode:
		// a 12-character key per file, and the first 16 characters of its content hash.
		$key = substr( md5( $file_path ), 0, 12 );

		if ( isset( self::$content_hashes[ $key ] ) && 0 === strpos( self::$content_hashes[ $key ], $stat . '|' ) ) {
			return substr( self::$content_hashes[ $key ], strlen( $stat ) + 1 );
		}

		$hash = md5_file( $file_path );
		if ( false === $hash ) {
			return false;
		}

		$hash = substr( $hash, 0, 16 );

		unset( self::$content_hashes[ $key ] );
		self::$content_hashes[ $key ] = $stat . '|' . $hash;

		if ( ! self::$content_dirty ) {
			self::$content_dirty = true;
			add_action( 'shutdown', array( __CLASS__, 'save_content_hashes' ) );
		}

		return $hash;
	}

	/**
	 * Saves changed content hashes, keeping only the 1000 most recently hashed files (roughly 50 KB at most).
	 */
	public static function save_content_hashes() {
		if ( ! self::$content_dirty || ! is_array( self::$content_hashes ) ) {
			return;
		}

		update_option( Settings::OPTION_CONTENT_HASHES, array_slice( self::$content_hashes, -1000, null, true ), false );
		self::$content_dirty = false;
	}

	/**
	 * Maps a local .css/.js URL to its file on disk.
	 *
	 * @param string $src Asset URL.
	 * @return string|false Absolute file path, or false if it should be skipped.
	 */
	private static function resolve_path( $src ) {
		$host = wp_parse_url( $src, PHP_URL_HOST );
		$path = wp_parse_url( $src, PHP_URL_PATH );

		if ( ! is_string( $path ) || '' === $path ) {
			return false;
		}

		if ( is_string( $host ) && '' !== $host && ! in_array( strtolower( $host ), self::get_local_hosts(), true ) ) {
			return false;
		}

		$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		if ( 'css' !== $extension && 'js' !== $extension ) {
			return false;
		}

		$path = rawurldecode( $path );

		foreach ( self::get_bases() as $base ) {
			$prefix = $base['url_path'] . '/';

			if ( 0 !== strpos( $path, $prefix ) ) {
				continue;
			}

			$candidate = $base['dir'] . '/' . ltrim( substr( $path, strlen( $prefix ) ), '/' );
			$real      = realpath( $candidate );

			if ( false === $real || ! is_file( $real ) ) {
				continue;
			}

			$real = wp_normalize_path( $real );

			if ( ! self::is_allowed_location( $real ) ) {
				return false;
			}

			return $real;
		}

		return false;
	}

	/**
	 * Real path must be inside an allowed folder and not core. Also blocks "../" tricks.
	 *
	 * @param string $real Normalized real path.
	 * @return bool
	 */
	private static function is_allowed_location( $real ) {
		$abspath = self::real_dir( ABSPATH );

		// Core files only change on a WordPress update and already carry the WP version.
		foreach ( array( WPINC, 'wp-admin' ) as $core_dir ) {
			$core = self::real_dir( ABSPATH . $core_dir );
			if ( '' !== $core && 0 === strpos( $real, $core . '/' ) ) {
				return false;
			}
		}

		foreach ( array( WP_PLUGIN_DIR, WP_CONTENT_DIR, $abspath ) as $root ) {
			$root = self::real_dir( $root );
			if ( '' !== $root && 0 === strpos( $real, $root . '/' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Normalized real path of a directory, without the trailing slash.
	 *
	 * @param string $dir Directory path.
	 * @return string Empty string if it does not exist.
	 */
	private static function real_dir( $dir ) {
		$real = realpath( $dir );

		return false === $real ? '' : untrailingslashit( wp_normalize_path( $real ) );
	}

	/**
	 * Hosts that count as "this site".
	 *
	 * @return string[]
	 */
	private static function get_local_hosts() {
		$hosts = array();

		foreach ( array( home_url(), site_url(), content_url(), plugins_url() ) as $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( is_string( $host ) && '' !== $host ) {
				$hosts[] = strtolower( $host );
			}
		}

		return array_values( array_unique( $hosts ) );
	}

	/**
	 * URL path prefixes and their folders, longest first. Works for subdirectory installs and multisite.
	 *
	 * @return array[] Each item has "url_path" and "dir".
	 */
	private static function get_bases() {
		if ( null !== self::$bases ) {
			return self::$bases;
		}

		$pairs = array(
			array( plugins_url(), WP_PLUGIN_DIR ),
			array( content_url(), WP_CONTENT_DIR ),
			array( site_url(), ABSPATH ),
		);

		if ( is_multisite() ) {
			$pairs[] = array( network_site_url(), ABSPATH );
		}

		$bases = array();

		foreach ( $pairs as $pair ) {
			$url_path = wp_parse_url( $pair[0], PHP_URL_PATH );
			$url_path = is_string( $url_path ) ? untrailingslashit( $url_path ) : '';

			$bases[] = array(
				'url_path' => $url_path,
				'dir'      => untrailingslashit( wp_normalize_path( $pair[1] ) ),
			);
		}

		usort(
			$bases,
			function ( $a, $b ) {
				return strlen( $b['url_path'] ) - strlen( $a['url_path'] );
			}
		);

		self::$bases = $bases;

		return self::$bases;
	}

	/**
	 * Clears the per-request caches, used after a manual refresh in the same request.
	 */
	public static function reset() {
		self::$versions = array();
	}
}
