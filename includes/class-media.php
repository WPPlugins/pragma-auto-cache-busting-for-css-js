<?php
/**
 * Optional versions for media library images.
 *
 * @package Pragma_Auto_Cache_Busting
 */

namespace Pragma\AutoCacheBusting;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a file-based version to uploaded image URLs on the front end, so an image replaced
 * under the same file name shows up straight away. Off by default.
 *
 * Only the final output is touched (image src, srcset, images in post content), never
 * wp_get_attachment_url(), and never in wp-admin, REST or AJAX requests. That way core's own
 * srcset matching keeps working and the editor never saves a versioned URL into content.
 */
class Media {

	const EXTENSIONS = array( 'jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp', 'avif', 'svg', 'bmp', 'ico', 'heic' );

	/**
	 * Per-request cache of versioned URLs.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Uploads base URL path and folder, worked out once per request.
	 *
	 * @var array|null
	 */
	private static $uploads = null;

	/**
	 * Registers the output filters. Each one checks the setting before doing anything.
	 */
	public static function init() {
		add_filter( 'wp_get_attachment_image_src', array( __CLASS__, 'filter_image_src' ), 20 );
		add_filter( 'wp_calculate_image_srcset', array( __CLASS__, 'filter_srcset' ), 20 );
		add_filter( 'wp_content_img_tag', array( __CLASS__, 'filter_content_img' ), 20 );
	}

	/**
	 * Whether media versioning applies to the current request.
	 *
	 * @return bool
	 */
	private static function is_active() {
		if ( ! Settings::get_bool( Settings::OPTION_ENABLED ) || ! Settings::get_bool( Settings::OPTION_MEDIA ) ) {
			return false;
		}

		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}

		return ! Post_Exclusion::is_current_page_excluded();
	}

	/**
	 * Versions the URL in wp_get_attachment_image_src() results.
	 *
	 * @param mixed $image Image data: array( url, width, height, is_intermediate ) or false.
	 * @return mixed
	 */
	public static function filter_image_src( $image ) {
		if ( is_array( $image ) && isset( $image[0] ) && self::is_active() ) {
			$image[0] = self::version_url( $image[0] );
		}

		return $image;
	}

	/**
	 * Versions every URL in a calculated srcset.
	 *
	 * @param mixed $sources Sources keyed by width, each with a "url".
	 * @return mixed
	 */
	public static function filter_srcset( $sources ) {
		if ( ! is_array( $sources ) || ! self::is_active() ) {
			return $sources;
		}

		foreach ( $sources as $width => $source ) {
			if ( is_array( $source ) && isset( $source['url'] ) ) {
				$sources[ $width ]['url'] = self::version_url( $source['url'] );
			}
		}

		return $sources;
	}

	/**
	 * Versions the src and srcset of images in post content (WP 6.0+ filter).
	 *
	 * @param mixed $tag The finished <img> tag.
	 * @return mixed
	 */
	public static function filter_content_img( $tag ) {
		if ( ! is_string( $tag ) || '' === $tag || ! self::is_active() ) {
			return $tag;
		}

		try {
			return preg_replace_callback(
				'/\s(src|srcset)=(["\'])(.*?)\2/i',
				function ( $found ) {
					if ( 'src' === strtolower( $found[1] ) ) {
						$value = esc_url( self::version_url( html_entity_decode( $found[3], ENT_QUOTES ) ) );
					} else {
						$value = esc_attr( self::version_srcset( html_entity_decode( $found[3], ENT_QUOTES ) ) );
					}

					return ' ' . $found[1] . '=' . $found[2] . $value . $found[2];
				},
				$tag
			);
		} catch ( \Throwable $e ) {
			return $tag;
		}
	}

	/**
	 * Versions each URL in a srcset attribute value ("url 300w, url 600w").
	 *
	 * @param string $srcset Attribute value.
	 * @return string
	 */
	private static function version_srcset( $srcset ) {
		$parts = array();

		foreach ( explode( ',', $srcset ) as $candidate ) {
			$candidate = trim( $candidate );
			if ( '' === $candidate ) {
				continue;
			}

			$pieces    = preg_split( '/\s+/', $candidate, 2 );
			$pieces[0] = self::version_url( $pieces[0] );
			$parts[]   = implode( ' ', $pieces );
		}

		return implode( ', ', $parts );
	}

	/**
	 * Adds a file-based version to one uploaded image URL, or returns it unchanged.
	 *
	 * @param mixed $url Image URL.
	 * @return mixed
	 */
	public static function version_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return $url;
		}

		if ( isset( self::$cache[ $url ] ) ) {
			return self::$cache[ $url ];
		}

		$result = $url;

		try {
			$file = self::resolve_upload_file( $url );

			if ( false !== $file ) {
				$mtime = @filemtime( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file is handled just below.
				$size  = @filesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Same as above.

				if ( false !== $mtime && false !== $size ) {
					$counter = (int) get_option( Settings::OPTION_COUNTER, 0 );
					$version = substr( md5( $mtime . '|' . $size . '|' . $counter ), 0, 10 );
					$result  = add_query_arg( Settings::get_query_param(), $version, $url );
				}
			}
		} catch ( \Throwable $e ) {
			$result = $url;
		}

		self::$cache[ $url ] = $result;

		return $result;
	}

	/**
	 * Maps an uploads URL to its image file, or false to leave it alone.
	 *
	 * @param string $url Image URL.
	 * @return string|false
	 */
	private static function resolve_upload_file( $url ) {
		$uploads = self::get_uploads();
		if ( null === $uploads ) {
			return false;
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );
		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( ! is_string( $path ) || ( is_string( $host ) && '' !== $host && strtolower( $host ) !== $uploads['host'] ) ) {
			return false;
		}

		// Already versioned, or carrying its own query args we should not touch.
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		if ( is_string( $query ) && '' !== $query ) {
			return false;
		}

		$path = rawurldecode( $path );

		if ( 0 !== strpos( $path, $uploads['path'] . '/' ) ) {
			return false;
		}

		if ( ! in_array( strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ), self::EXTENSIONS, true ) ) {
			return false;
		}

		if ( Exclusions::matches_pattern( $path ) ) {
			return false;
		}

		$real = realpath( $uploads['dir'] . '/' . ltrim( substr( $path, strlen( $uploads['path'] ) ), '/' ) );

		if ( false === $real ) {
			return false;
		}

		$real = wp_normalize_path( $real );

		return 0 === strpos( $real, $uploads['dir'] . '/' ) && is_file( $real ) ? $real : false;
	}

	/**
	 * The uploads URL host and path, and real folder.
	 *
	 * @return array|null
	 */
	private static function get_uploads() {
		if ( null !== self::$uploads ) {
			return false === self::$uploads ? null : self::$uploads;
		}

		$dirs = wp_get_upload_dir();
		$real = empty( $dirs['basedir'] ) ? false : realpath( $dirs['basedir'] );
		$host = wp_parse_url( $dirs['baseurl'], PHP_URL_HOST );
		$path = wp_parse_url( $dirs['baseurl'], PHP_URL_PATH );

		if ( ! empty( $dirs['error'] ) || false === $real || ! is_string( $host ) || ! is_string( $path ) ) {
			self::$uploads = false;
			return null;
		}

		self::$uploads = array(
			'host' => strtolower( $host ),
			'path' => untrailingslashit( $path ),
			'dir'  => untrailingslashit( wp_normalize_path( $real ) ),
		);

		return self::$uploads;
	}

	/**
	 * Clears the per-request caches.
	 */
	public static function reset() {
		self::$cache   = array();
		self::$uploads = null;
	}
}
