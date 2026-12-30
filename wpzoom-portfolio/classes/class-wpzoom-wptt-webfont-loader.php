<?php
/**
 * Download webfonts locally.
 * https://make.wordpress.org/themes/2020/09/25/new-package-to-allow-locally-hosting-webfonts/
 *
 * @version 1.1.1
 * @package wptt/font-loader
 * @license https://opensource.org/licenses/MIT
 */

if ( ! class_exists( 'WPTT_WebFont_Loader' ) ) {
	/**
	 * Download webfonts locally.
	 */
	class WPTT_WebFont_Loader {

		/**
		 * The font-format.
		 *
		 * Use "woff" or "woff2".
		 * This will change the user-agent user to make the request.
		 *
		 * @access protected
		 * @since 1.0.0
		 * @var string
		 */
		protected $font_format = 'woff2';

		/**
		 * The remote URL.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $remote_url;

		/**
		 * Base path.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $base_path;

		/**
		 * Base URL.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $base_url;

		/**
		 * Subfolder name.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $subfolder_name;

		/**
		 * The fonts folder.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $fonts_folder;

		/**
		 * The local stylesheet's path.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $local_stylesheet_path;

		/**
		 * The local stylesheet's URL.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $local_stylesheet_url;

		/**
		 * The remote CSS.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $remote_styles;

		/**
		 * The final CSS.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @var string
		 */
		protected $css;

		/**
		 * Cleanup routine frequency.
		 */
		const CLEANUP_FREQUENCY = 'monthly';

		/**
		 * How long to wait before retrying a rebuild that failed.
		 *
		 * Rebuilding means one HTTP request for the remote CSS plus one download per font
		 * file. On a host that can't reach Google (firewall, DNS, no outbound HTTP) every
		 * one of those fails, so without this back-off the whole set would be retried on
		 * every single page load.
		 */
		const REBUILD_RETRY_INTERVAL = 43200; // 12 hours.

		/**
		 * How long a rebuild lock is considered valid.
		 *
		 * Keeps concurrent page views from all rebuilding the same stylesheet at once.
		 */
		const REBUILD_LOCK_TIMEOUT = 300; // 5 minutes.

		/**
		 * How long after its last sign of life a rebuild still counts as running. The lock is
		 * refreshed before each font file, and one download takes 15 seconds at most.
		 *
		 * @access protected
		 * @var int
		 */
		const REBUILD_ACTIVE_TIMEOUT = 30;

		/**
		 * Whether this request holds the rebuild lock.
		 *
		 * @access protected
		 * @var bool
		 */
		protected $has_rebuild_lock = false;

		/**
		 * Constructor.
		 *
		 * Get a new instance of the object for a new URL.
		 *
		 * @access public
		 * @since 1.1.0
		 * @param string $url The remote URL.
		 */
		public function __construct( $url = '' ) {
			$this->remote_url = $url;

			// Add a cleanup routine.
			$this->schedule_cleanup();
			add_action( 'delete_fonts_folder', array( $this, 'delete_fonts_folder' ) );
		}

		/**
		 * Get the local URL which contains the styles.
		 *
		 * Fallback to the remote URL if we were unable to write the file locally.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string
		 */
		public function get_url() {
			$local_path = $this->get_local_stylesheet_path();

			// A zero-byte cached stylesheet (left behind when the font files could not be
			// downloaded) is treated like a missing one: try to rebuild it.
			$is_empty = file_exists( $local_path ) && 0 === (int) filesize( $local_path );

			// Check if the local stylesheet exists.
			if ( $this->local_file_exists() || $is_empty ) {

				// Only attempt a rebuild if a recent one didn't already fail, and if no
				// other request is rebuilding this stylesheet right now.
				if ( ! $this->rebuild_is_throttled() && $this->create_rebuild_lock() ) {

					// Record the attempt *before* making it. A rebuild that dies half-way
					// (execution time limit, memory limit, fatal in an HTTP transport) never
					// reaches the code below, and without this it would be retried by the
					// next visitor as soon as the lock went stale.
					$this->throttle_rebuild();

					$this->has_rebuild_lock = true;

					$file_path = $this->write_stylesheet();

					// Success: forget the back-off so the next change to the fonts is
					// picked up straight away.
					if ( $file_path ) {
						$this->clear_rebuild_throttle();
					}

					$this->release_rebuild_lock();

					// Attempt to update the stylesheet. Return the local URL on success.
					if ( $file_path ) {
						return $this->get_local_stylesheet_url();
					}
				}
			}

			// Checked before the file: a rebuild that ends in between has the file ready by then.
			$is_running = $this->rebuild_is_running();

			clearstatcache( true, $local_path );

			// If a usable local file exists, return its URL.
			if ( file_exists( $local_path ) && filesize( $local_path ) > 0 ) {
				return $this->get_local_stylesheet_url();
			}

			// While another request is rebuilding it, ask page caches not to store this page: they
			// could otherwise keep the remote URL long after the local file is ready.
			if ( $is_running && ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
			}

			// Fallback to the remote URL.
			return $this->remote_url;
		}

		/**
		 * Get the local stylesheet URL.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string
		 */
		public function get_local_stylesheet_url() {
			if ( ! $this->local_stylesheet_url ) {
				$this->local_stylesheet_url = str_replace(
					$this->get_base_path(),
					$this->get_base_url(),
					$this->get_local_stylesheet_path()
				);
			}
			return $this->local_stylesheet_url;
		}

		/**
		 * Get styles with fonts downloaded locally.
		 *
		 * @access public
		 * @since 1.0.0
		 * @return string
		 */
		public function get_styles() {

			// If we already have the local file, return its contents.
			$local_stylesheet_contents = $this->get_local_stylesheet_contents();
			if ( $local_stylesheet_contents ) {
				return $local_stylesheet_contents;
			}

			// Get the remote URL contents.
			$this->remote_styles = $this->get_remote_url_contents();

			// The remote request failed, so there is nothing to rewrite. Record the empty
			// result rather than leaving $this->css unset: write_stylesheet() calls this
			// method back, and "unset" is what makes it call again (see the re-entry guard
			// there). Without this, a host that can't reach fonts.googleapis.com while
			// downloaded_font_files still holds entries recurses until PHP runs out of
			// memory.
			if ( '' === (string) $this->remote_styles ) {
				$this->css = '';

				return '';
			}

			// Get an array of locally-hosted files.
			$files = $this->get_local_files_from_css();

			// If no files were downloaded, return remote styles without caching
			if ( empty( $files ) ) {
				return $this->remote_styles;
			}

			// Convert paths to URLs.
			foreach ( $files as $remote => $local ) {
				$files[ $remote ] = str_replace(
					$this->get_base_path(),
					$this->get_base_url(),
					$local
				);
			}

			$this->css = str_replace(
				array_keys( $files ),
				array_values( $files ),
				$this->remote_styles
			);

			$this->write_stylesheet();

			return $this->css;
		}

		/**
		 * Get local stylesheet contents.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string|false Returns the remote URL contents.
		 */
		public function get_local_stylesheet_contents() {
			$local_path = $this->get_local_stylesheet_path();

			// Check if the local stylesheet exists.
			if ( $this->local_file_exists() ) {

				// Attempt to update the stylesheet. Return false on fail.
				if ( ! $this->write_stylesheet() ) {
					return false;
				}
			}
			
			// Read the file, never include it: its contents come from a remote server.
			return is_readable( $local_path ) ? file_get_contents( $local_path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		/**
		 * Get remote file contents.
		 *
		 * @access public
		 * @since 1.0.0
		 * @return string Returns the remote URL contents.
		 */
		public function get_remote_url_contents() {

			/**
			 * The user-agent we want to use.
			 *
			 * The default user-agent is the only one compatible with woff (not woff2)
			 * which also supports unicode ranges.
			 */
			$user_agent = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_10_5) AppleWebKit/603.3.8 (KHTML, like Gecko) Version/10.1.2 Safari/603.3.8';

			// Switch to a user-agent supporting woff2 if we don't need to support IE.
			if ( 'woff2' === $this->font_format ) {
				$user_agent = 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:73.0) Gecko/20100101 Firefox/73.0';
			}

			// Get the response. Keep the timeout short: this runs while a visitor waits
			// for the page, so a host that can't reach Google must fail fast.
			$response = wp_remote_get(
				$this->remote_url,
				array(
					'user-agent' => $user_agent,
					'timeout'    => 10,
				)
			);

			// Early exit if there was an error.
			if ( is_wp_error( $response ) ) {
				return;
			}

			// An error page is not a stylesheet, and it can repeat parts of the requested URL.
			if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				return;
			}

			// Get the CSS from our response.
			$contents = wp_remote_retrieve_body( $response );

			// Early exit if there was an error.
			if ( is_wp_error( $contents ) ) {
				return;
			}

			return $contents;
		}

		/**
		 * Download files mentioned in our CSS locally.
		 *
		 * @access public
		 * @since 1.0.0
		 * @return array Returns an array of remote URLs and their local counterparts.
		 */
		public function get_local_files_from_css() {
			$font_files = $this->get_remote_files_from_css();
			$stored     = get_site_option( 'downloaded_font_files', array() );
			$change     = false; // If in the end this is true, we need to update the cache option.

			// If the fonts folder don't exist, create it.
			if ( ! file_exists( $this->get_fonts_folder() ) ) {
				$this->get_filesystem()->mkdir( $this->get_fonts_folder(), FS_CHMOD_DIR );
			}

			foreach ( $font_files as $font_family => $files ) {

				// The folder path for this font-family.
				$folder_path = $this->get_fonts_folder() . '/' . $font_family;

				// If the folder doesn't exist, create it.
				if ( ! file_exists( $folder_path ) ) {
					$this->get_filesystem()->mkdir( $folder_path, FS_CHMOD_DIR );
				}

				foreach ( $files as $url ) {

					// Get the filename.
					$filename = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );

					// Only font files are saved on the server. The others stay remote in the CSS.
					if ( ! $this->is_font_filename( $filename ) ) {
						continue;
					}

					$font_path = $folder_path . '/' . $filename;

					// Check if the file already exists.
					if ( file_exists( $font_path ) ) {

						// Refresh the cached path if it is missing or stale (e.g. the
						// site was migrated and the option still holds the old absolute
						// path). Trusting a stale path breaks the path->URL conversion
						// in get_styles() and leaks filesystem paths into the CSS.
						if ( ! isset( $stored[ $url ] ) || $stored[ $url ] !== $font_path ) {
							$stored[ $url ] = $font_path;
							$change         = true;
						}

						// Since the file exists we don't need to proceed with downloading it.
						continue;
					}

					/**
					 * If we got this far, we need to download the file.
					 */

					// require file.php if the download_url function doesn't exist.
					if ( ! function_exists( 'download_url' ) ) {
						require_once wp_normalize_path( ABSPATH . '/wp-admin/includes/file.php' );
					}

					// Download file to temporary location. download_url() defaults to a
					// 300 second timeout, which would pin a PHP worker for minutes per
					// font file if fonts.gstatic.com is unreachable.
					$this->refresh_rebuild_lock();
					$tmp_path = download_url( $url, 15 );

					// Make sure there were no errors.
					if ( is_wp_error( $tmp_path ) ) {
						continue;
					}

					// Move temp file to final destination.
					$success = $this->get_filesystem()->move( $tmp_path, $font_path, true );
					if ( $success ) {
						$stored[ $url ] = $font_path;
						$change         = true;
					}
				}
			}

			// If there were changes, update the option.
			if ( $change ) {

				// Cleanup the option and then save it.
				foreach ( $stored as $url => $path ) {
					if ( ! file_exists( $path ) ) {
						unset( $stored[ $url ] );
					}
				}
				update_site_option( 'downloaded_font_files', $stored );
			}

			return $stored;
		}

		/**
		 * Whether a filename is that of a font file.
		 *
		 * The only dots allowed before the extension are those of numbered subsets (name.119.woff2), because
		 * some servers run a file like name.php.woff2 as PHP.
		 *
		 * @access protected
		 * @param string $filename The filename.
		 * @return bool
		 */
		protected function is_font_filename( $filename ) {
			return 1 === preg_match( '/\A[a-z0-9_-]+(\.[0-9]+)*\.(woff2?|ttf|otf|eot)\z/i', $filename );
		}

		/**
		 * Get font files from the CSS.
		 *
		 * @access public
		 * @since 1.0.0
		 * @return array Returns an array of font-families and the font-files used.
		 */
		public function get_remote_files_from_css() {

			// Cast: remote_styles is null when the remote request failed, which is a
			// deprecation warning on PHP 8.1+ (and this runs on every failed rebuild).
			$font_faces = explode( '@font-face', (string) $this->remote_styles );

			$result = array();

			// Loop all our font-face declarations.
			foreach ( $font_faces as $font_face ) {

				// Make sure we only process styles inside this declaration.
				$style = explode( '}', $font_face )[0];

				// Sanity check.
				if ( false === strpos( $style, 'font-family' ) ) {
					continue;
				}

				// Get an array of our font-families.
				preg_match_all( '/font-family.*?\;/', $style, $matched_font_families );

				// Get an array of our font-files.
				preg_match_all( '/url\(.*?\)/i', $style, $matched_font_files );

				// Get the font-family name.
				$font_family = 'unknown';
				if ( isset( $matched_font_families[0] ) && isset( $matched_font_families[0][0] ) ) {
					$font_family = rtrim( ltrim( $matched_font_families[0][0], 'font-family:' ), ';' );
					$font_family = trim( str_replace( array( "'", ';' ), '', $font_family ) );
					$font_family = sanitize_key( strtolower( str_replace( ' ', '-', $font_family ) ) );
				}

				// Make sure the font-family is set in our array.
				if ( ! isset( $result[ $font_family ] ) ) {
					$result[ $font_family ] = array();
				}

				// Get files for this font-family and add them to the array.
				foreach ( $matched_font_files as $match ) {

					// Sanity check.
					if ( ! isset( $match[0] ) ) {
						continue;
					}

					// Add the file URL.
					$result[ $font_family ][] = rtrim( ltrim( $match[0], 'url(' ), ')' );
				}

				// Make sure we have unique items.
				// We're using array_flip here instead of array_unique for improved performance.
				$result[ $font_family ] = array_flip( array_flip( $result[ $font_family ] ) );
			}
			return $result;
		}

		/**
		 * Write the CSS to the filesystem.
		 *
		 * @access protected
		 * @since 1.1.0
		 * @return string|false Returns the absolute path of the file on success, or false on fail.
		 */
		protected function write_stylesheet() {
			$file_path  = $this->get_local_stylesheet_path();
			$filesystem = $this->get_filesystem();

			// If the folder doesn't exist, create it.
			if ( ! file_exists( $this->get_fonts_folder() ) ) {
				$this->get_filesystem()->mkdir( $this->get_fonts_folder(), FS_CHMOD_DIR );
			}

			// If the file doesn't exist, create it. Return false if it can not be created.
			if ( ! $filesystem->exists( $file_path ) && ! $filesystem->touch( $file_path ) ) {
				return false;
			}

			// If we got this far, we need to write the file.
			// Get the CSS. This has to test for null rather than for a falsy value:
			// get_styles() calls this method back, so treating an empty string as "not
			// fetched yet" makes the two methods call each other until the memory limit
			// is hit.
			if ( null === $this->css ) {
				$this->get_styles();
			}

			// Nothing to cache: the remote request failed or none of the font files could be
			// downloaded (e.g. a host that can't reach fonts.gstatic.com). Don't leave an empty
			// stylesheet behind, so get_url() falls back to the remote Google Fonts URL.
			if ( '' === trim( (string) $this->css ) ) {
				if ( $filesystem->exists( $file_path ) && 0 === (int) $filesystem->size( $file_path ) ) {
					$filesystem->delete( $file_path );
				}
				return false;
			}

			// Put the contents in the file. Return false if that fails.
			if ( ! $filesystem->put_contents( $file_path, $this->css ) ) {
				return false;
			}

			return $file_path;
		}

		/**
		 * Get the stylesheet path.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string
		 */
		public function get_local_stylesheet_path() {
			if ( ! $this->local_stylesheet_path ) {
				$this->local_stylesheet_path = $this->get_fonts_folder() . '/' . $this->get_local_stylesheet_filename() . '.css';
			}
			return $this->local_stylesheet_path;
		}

		/**
		 * Get the local stylesheet filename.
		 *
		 * This is a hash, generated from the site-URL, the wp-content path and the URL.
		 * This way we can avoid issues with sites changing their URL, or the wp-content path etc.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string
		 */
		public function get_local_stylesheet_filename() {
			return md5( $this->get_base_url() . $this->get_base_path() . $this->remote_url );
		}

		/**
		 * Set the font-format to be used.
		 *
		 * @access public
		 * @since 1.0.0
		 * @param string $format The format to be used. Use "woff" or "woff2".
		 * @return void
		 */
		public function set_font_format( $format = 'woff2' ) {
			$this->font_format = $format;
		}

		/**
		 * The option name used to remember a failed rebuild.
		 *
		 * @access protected
		 * @return string
		 */
		protected function get_throttle_key() {
			return 'wptt_font_rebuild_failed_' . $this->get_local_stylesheet_filename();
		}

		/**
		 * The option name used to lock a rebuild.
		 *
		 * @access protected
		 * @return string
		 */
		protected function get_lock_key() {
			return 'wptt_font_rebuild_lock_' . $this->get_local_stylesheet_filename();
		}

		/**
		 * Whether a recent rebuild attempt failed.
		 *
		 * @access protected
		 * @return bool
		 */
		protected function rebuild_is_throttled() {
			$failed_at = (int) get_site_option( $this->get_throttle_key(), 0 );

			if ( ! $failed_at ) {
				return false;
			}

			// The back-off expired: allow another attempt.
			if ( ( time() - $failed_at ) >= self::REBUILD_RETRY_INTERVAL ) {
				$this->clear_rebuild_throttle();
				return false;
			}

			return true;
		}

		/**
		 * Remember that a rebuild failed, so it isn't retried on every page load.
		 *
		 * @access protected
		 * @return void
		 */
		protected function throttle_rebuild() {
			update_site_option( $this->get_throttle_key(), time() );
		}

		/**
		 * Forget a previous failure.
		 *
		 * @access protected
		 * @return void
		 */
		protected function clear_rebuild_throttle() {
			delete_site_option( $this->get_throttle_key() );
		}

		/**
		 * Claim the right to rebuild this stylesheet.
		 *
		 * Uses add_site_option() so that only the first of several concurrent requests
		 * gets through; the rest serve the remote URL instead of all downloading the same
		 * font files at the same time.
		 *
		 * @access protected
		 * @return bool True if this request may rebuild the stylesheet.
		 */
		protected function create_rebuild_lock() {
			$key = $this->get_lock_key();
			$now = time();

			if ( add_site_option( $key, $now ) ) {
				return true;
			}

			// A lock is already in place. Take it over only if it is stale, so a request
			// that died mid-rebuild can't block rebuilds forever.
			$locked_at = (int) get_site_option( $key, 0 );

			if ( $locked_at && ( $now - $locked_at ) < self::REBUILD_LOCK_TIMEOUT ) {
				return false;
			}

			update_site_option( $key, $now );

			return true;
		}

		/**
		 * Whether another request is rebuilding this stylesheet right now.
		 *
		 * @access protected
		 * @return bool
		 */
		protected function rebuild_is_running() {
			$locked_at = (int) get_site_option( $this->get_lock_key(), 0 );

			return $locked_at && ( time() - $locked_at ) < self::REBUILD_ACTIVE_TIMEOUT;
		}

		/**
		 * Show the other requests that this rebuild is still running. One that was killed, e.g.
		 * by the time limit, stops doing so and their pages can be cached again.
		 *
		 * @access protected
		 * @return void
		 */
		protected function refresh_rebuild_lock() {
			if ( $this->has_rebuild_lock ) {
				update_site_option( $this->get_lock_key(), time() );
			}
		}

		/**
		 * Release the rebuild lock.
		 *
		 * @access protected
		 * @return void
		 */
		protected function release_rebuild_lock() {
			$this->has_rebuild_lock = false;
			delete_site_option( $this->get_lock_key() );
		}

		/**
		 * Check if the local stylesheet exists.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return bool
		 */
		public function local_file_exists() {
			return ( ! file_exists( $this->get_local_stylesheet_path() ) );
		}

		/**
		 * Get the base path.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string
		 */
		public function get_base_path() {
			if ( ! $this->base_path ) {
				$this->base_path = apply_filters( 'wptt_get_local_fonts_base_path', $this->get_filesystem()->wp_content_dir() );
			}
			return $this->base_path;
		}

		/**
		 * Get the base URL.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string
		 */
		public function get_base_url() {
			if ( ! $this->base_url ) {
				$this->base_url = apply_filters( 'wptt_get_local_fonts_base_url', content_url() );
			}
			return $this->base_url;
		}

		/**
		 * Get the subfolder name.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return string
		 */
		public function get_subfolder_name() {
			if ( ! $this->subfolder_name ) {
				$this->subfolder_name = apply_filters( 'wptt_get_local_fonts_subfolder_name', 'fonts' );
			}
			return $this->subfolder_name;
		}

		/**
		 * Get the folder for fonts.
		 *
		 * @access public
		 * @return string
		 */
		public function get_fonts_folder() {
			if ( ! $this->fonts_folder ) {
				$this->fonts_folder = $this->get_base_path();
				if ( $this->get_subfolder_name() ) {
					$this->fonts_folder .= '/' . $this->get_subfolder_name();
				}
			}
			return $this->fonts_folder;
		}

		/**
		 * Schedule a cleanup.
		 *
		 * Deletes the fonts files on a regular basis.
		 * This way font files will get updated regularly,
		 * and we avoid edge cases where unused files remain in the server.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return void
		 */
		public function schedule_cleanup() {
			if ( ! is_multisite() || ( is_multisite() && is_main_site() ) ) {
				if ( ! wp_next_scheduled( 'delete_fonts_folder' ) && ! wp_installing() ) {
					wp_schedule_event( time(), self::CLEANUP_FREQUENCY, 'delete_fonts_folder' );
				}
			}
		}

		/**
		 * Delete the fonts folder.
		 *
		 * This runs as part of a cleanup routine.
		 *
		 * @access public
		 * @since 1.1.0
		 * @return bool
		 */
		public function delete_fonts_folder() {
			return $this->get_filesystem()->delete( $this->get_fonts_folder(), true );
		}

		/**
		 * Get the filesystem.
		 *
		 * @access protected
		 * @since 1.0.0
		 * @return WP_Filesystem
		 */
		protected function get_filesystem() {
			global $wp_filesystem;

			// If the filesystem has not been instantiated yet, do it here.
			if ( ! $wp_filesystem ) {
				if ( ! function_exists( 'WP_Filesystem' ) ) {
					require_once wp_normalize_path( ABSPATH . '/wp-admin/includes/file.php' );
				}
				WP_Filesystem();
			}
			return $wp_filesystem;
		}
	}
}

if ( ! function_exists( 'wptt_get_webfont_styles' ) ) {
	/**
	 * Get styles for a webfont.
	 *
	 * This will get the CSS from the remote API,
	 * download any fonts it contains,
	 * replace references to remote URLs with locally-downloaded assets,
	 * and finally return the resulting CSS.
	 *
	 * @since 1.0.0
	 *
	 * @param string $url    The URL of the remote webfont.
	 * @param string $format The font-format. If you need to support IE, change this to "woff".
	 *
	 * @return string Returns the CSS.
	 */
	function wptt_get_webfont_styles( $url, $format = 'woff2' ) {
		$font = new WPTT_WebFont_Loader( $url );
		$font->set_font_format( $format );
		return $font->get_styles();
	}
}

if ( ! function_exists( 'wptt_get_webfont_url' ) ) {
	/**
	 * Get a stylesheet URL for a webfont.
	 *
	 * @since 1.1.0
	 *
	 * @param string $url    The URL of the remote webfont.
	 * @param string $format The font-format. If you need to support IE, change this to "woff".
	 *
	 * @return string Returns the CSS.
	 */
	function wptt_get_webfont_url( $url, $format = 'woff2' ) {
		$font = new WPTT_WebFont_Loader( $url );
		$font->set_font_format( $format );
		return $font->get_url();
	}
}
