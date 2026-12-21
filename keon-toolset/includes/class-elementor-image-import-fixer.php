<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Keon_Toolset_Elementor_Image_Import_Fixer' ) ) {
	/**
	 * Fixes Elementor image IDs/URLs after Advanced Import mapping.
	 */
	class Keon_Toolset_Elementor_Image_Import_Fixer {

		/**
		 * Option key for imported map snapshot.
		 *
		 * @var string
		 */
		const MAP_OPTION = 'keon_toolset_ai_imported_post_ids_snapshot';

		/**
		 * Option key for imported posts with Elementor data.
		 *
		 * @var string
		 */
		const POSTS_OPTION = 'keon_toolset_ai_elementor_posts';

		/**
		 * Re-entry guard.
		 *
		 * @var array<int, bool>
		 */
		private static $processing = array();

		/**
		 * Initialize hooks.
		 *
		 * @return void
		 */
		public static function init() {
			add_filter( 'advanced_import_post_data', array( __CLASS__, 'capture_import_state' ), 999 );
			add_action( 'added_post_meta', array( __CLASS__, 'on_elementor_meta_write' ), 10, 4 );
			add_action( 'updated_post_meta', array( __CLASS__, 'on_elementor_meta_write' ), 10, 4 );
			add_action( 'advanced_import_before_complete_screen', array( __CLASS__, 'final_repair_pass' ), 5 );
			add_action( 'advanced_import_after_complete_screen', array( __CLASS__, 'cleanup_state' ), 99 );
			// A new import starts clean, even if an earlier one never reached the complete screen.
			add_action( 'advanced_import_before_theme_screen', array( __CLASS__, 'cleanup_state' ) );
			add_action( 'advanced_import_before_plugin_screen', array( __CLASS__, 'cleanup_state' ) );
		}

		/**
		 * Whether this request is an Advanced Import content or complete step.
		 * Elementor data saved at any other time is never touched.
		 *
		 * @return bool
		 */
		private static function is_import_request() {
			if ( ! wp_doing_ajax() || ! isset( $_REQUEST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of the AJAX action name; the importer verifies the nonce.
				return false;
			}
			$action = sanitize_key( wp_unslash( $_REQUEST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
			return in_array( $action, array( 'import_content', 'complete_screen' ), true );
		}

		/**
		 * Keep a snapshot while import is running.
		 *
		 * @param array $post_data Current post data.
		 * @return array
		 */
		public static function capture_import_state( $post_data ) {
			if ( ! is_array( $post_data ) ) {
				return $post_data;
			}

			$map = self::get_live_map();
			if ( ! empty( $map ) ) {
				update_option( self::MAP_OPTION, $map, false );
			}

			if ( isset( $post_data['post_id'], $post_data['meta']['_elementor_data'] ) ) {
				$posts = get_option( self::POSTS_OPTION, array() );
				if ( ! is_array( $posts ) ) {
					$posts = array();
				}
				$old_post_id = absint( $post_data['post_id'] );
				if ( $old_post_id > 0 && ! in_array( $old_post_id, $posts, true ) ) {
					$posts[] = $old_post_id;
					update_option( self::POSTS_OPTION, $posts, false );
				}
			}

			return $post_data;
		}

		/**
		 * Repair meta as soon as _elementor_data is written.
		 *
		 * @param int    $meta_id    Meta ID.
		 * @param int    $post_id    Post ID.
		 * @param string $meta_key   Meta key.
		 * @param mixed  $meta_value Meta value.
		 * @return void
		 */
		public static function on_elementor_meta_write( $meta_id, $post_id, $meta_key, $meta_value ) {
			unset( $meta_id );

			if ( '_elementor_data' !== $meta_key ) {
				return;
			}

			if ( ! self::is_import_request() ) {
				return;
			}

			$post_id = absint( $post_id );
			if ( $post_id <= 0 || isset( self::$processing[ $post_id ] ) ) {
				return;
			}

			$map = self::get_effective_map();
			if ( empty( $map ) ) {
				return;
			}

			$decoded = self::decode_elementor_data( $meta_value );
			if ( ! is_array( $decoded ) ) {
				return;
			}

			self::$processing[ $post_id ] = true;
			$changed                       = self::repair_node( $decoded, $map, '' );
			if ( $changed ) {
				update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $decoded ) ) );
				self::regenerate_css( $post_id );
			}
			unset( self::$processing[ $post_id ] );
		}

		/**
		 * Final pass before import complete screen.
		 *
		 * @return void
		 */
		public static function final_repair_pass() {
			$map   = self::get_effective_map();
			$posts = get_option( self::POSTS_OPTION, array() );

			if ( empty( $map ) || ! is_array( $posts ) || empty( $posts ) ) {
				return;
			}

			foreach ( $posts as $old_post_id ) {
				$old_post_id = absint( $old_post_id );
				if ( $old_post_id <= 0 || empty( $map[ $old_post_id ] ) ) {
					continue;
				}

				$new_post_id = absint( $map[ $old_post_id ] );
				if ( $new_post_id <= 0 || isset( self::$processing[ $new_post_id ] ) ) {
					continue;
				}

				$current = get_post_meta( $new_post_id, '_elementor_data', true );
				$decoded = self::decode_elementor_data( $current );
				if ( ! is_array( $decoded ) ) {
					continue;
				}

				self::$processing[ $new_post_id ] = true;
				$changed                          = self::repair_node( $decoded, $map, '' );
				if ( $changed ) {
					update_post_meta( $new_post_id, '_elementor_data', wp_slash( wp_json_encode( $decoded ) ) );
					self::regenerate_css( $new_post_id );
				}
				unset( self::$processing[ $new_post_id ] );
			}
		}

		/**
		 * Cleanup import state.
		 *
		 * @return void
		 */
		public static function cleanup_state() {
			delete_option( self::MAP_OPTION );
			delete_option( self::POSTS_OPTION );
		}

		/**
		 * Decode Elementor data from string or array.
		 *
		 * @param mixed $raw Raw meta value.
		 * @return array|null
		 */
		private static function decode_elementor_data( $raw ) {
			if ( is_array( $raw ) ) {
				return $raw;
			}

			if ( ! is_string( $raw ) || '' === $raw ) {
				return null;
			}

			$decoded = json_decode( wp_unslash( $raw ), true );
			if ( is_array( $decoded ) ) {
				return $decoded;
			}

			$decoded = maybe_unserialize( $raw );
			return is_array( $decoded ) ? $decoded : null;
		}

		/**
		 * Get live imported map from Advanced Import helper.
		 *
		 * @return array
		 */
		private static function get_live_map() {
			if ( ! function_exists( 'advanced_import_admin' ) ) {
				return array();
			}

			$map = advanced_import_admin()->imported_post_id();
			return is_array( $map ) ? $map : array();
		}

		/**
		 * Get map from live import or option snapshot.
		 *
		 * @return array
		 */
		private static function get_effective_map() {
			$map = self::get_live_map();
			if ( ! empty( $map ) ) {
				update_option( self::MAP_OPTION, $map, false );
				return $map;
			}

			$stored = get_option( self::MAP_OPTION, array() );
			return is_array( $stored ) ? $stored : array();
		}

		/**
		 * Recursively remap IDs/URLs in Elementor data.
		 *
		 * @param mixed  $node       Node.
		 * @param array  $map        Old->new map.
		 * @param string $currentKey Current key in parent context.
		 * @return bool
		 */
		private static function repair_node( &$node, array $map, $currentKey ) {
			if ( ! is_array( $node ) ) {
				return false;
			}

			$changed = false;

			if ( isset( $node['id'] ) && isset( $node['url'] ) ) {
				$old_id = absint( $node['id'] );
				if ( $old_id > 0 && isset( $map[ $old_id ] ) ) {
					$new_id = absint( $map[ $old_id ] );
					if ( $new_id > 0 && $new_id !== $old_id ) {
						$node['id'] = $new_id;
						$new_url    = wp_get_attachment_url( $new_id );
						if ( $new_url ) {
							$node['url'] = $new_url;
						}
						$changed = true;
					}
				}

				if ( is_string( $node['url'] ) ) {
					$mapped_url = self::map_url( $node['url'], $map );
					if ( $mapped_url && $mapped_url !== $node['url'] ) {
						$node['url'] = $mapped_url;
						$changed     = true;
					}
				}
			}

			foreach ( $node as $key => &$value ) {
				if ( is_array( $value ) ) {
					if ( self::repair_node( $value, $map, (string) $key ) ) {
						$changed = true;
					}
					continue;
				}

				if ( self::is_attachment_id_key( (string) $key ) && is_numeric( $value ) ) {
					$old_id = absint( $value );
					if ( $old_id > 0 && isset( $map[ $old_id ] ) ) {
						$new_id = absint( $map[ $old_id ] );
						if ( $new_id > 0 && $new_id !== $old_id ) {
							$value   = $new_id;
							$changed = true;
						}
					}
				}

				if ( is_string( $value ) ) {
					$mapped_url = self::map_url( $value, $map );
					if ( $mapped_url && $mapped_url !== $value ) {
						$value   = $mapped_url;
						$changed = true;
						continue;
					}

					if ( 'id' === (string) $key && is_numeric( $value ) && self::is_attachment_id_key( $currentKey ) ) {
						$old_id = absint( $value );
						if ( $old_id > 0 && isset( $map[ $old_id ] ) ) {
							$new_id = absint( $map[ $old_id ] );
							if ( $new_id > 0 && $new_id !== $old_id ) {
								$value   = (string) $new_id;
								$changed = true;
							}
						}
					}
				}
			}
			unset( $value );

			return $changed;
		}

		/**
		 * Whether a key likely stores an attachment ID.
		 *
		 * @param string $key Key name.
		 * @return bool
		 */
		private static function is_attachment_id_key( $key ) {
			$key = strtolower( $key );

			if ( in_array( $key, array( 'id', 'image_id', 'thumbnail_id', 'background_image', 'attachment_id' ), true ) ) {
				return true;
			}

			return (bool) preg_match( '/(^|_)(image|thumbnail|logo|background|icon|poster)_id$/', $key );
		}

		/**
		 * Map old URL to new URL from import map.
		 * Handles exact match and Elementor size suffix variants.
		 *
		 * @param string $url Old URL.
		 * @param array  $map Import map.
		 * @return string|null
		 */
		private static function map_url( $url, array $map ) {
			if ( '' === $url ) {
				return null;
			}

			if ( isset( $map[ $url ] ) && is_string( $map[ $url ] ) ) {
				return self::http_url( $map[ $url ] );
			}

			$raw_url = wp_unslash( $url );
			if ( isset( $map[ $raw_url ] ) && is_string( $map[ $raw_url ] ) ) {
				return self::http_url( $map[ $raw_url ] );
			}

			if ( preg_match( '/^(.*?)(-\d+x\d+)(\.[a-zA-Z0-9]+)$/', $raw_url, $m ) ) {
				$base_with_ext = $m[1] . $m[3];
				if ( isset( $map[ $base_with_ext ] ) && is_string( $map[ $base_with_ext ] ) ) {
					$new_base = $map[ $base_with_ext ];
					if ( preg_match( '/^(.*?)(\.[a-zA-Z0-9]+)$/', $new_base, $new_parts ) ) {
						return self::http_url( $new_parts[1] . $m[2] . $new_parts[2] );
					}
				}
			}

			return null;
		}

		/**
		 * Only http(s) URLs from the import map are written into Elementor data.
		 *
		 * @param string $url Mapped URL.
		 * @return string|null
		 */
		private static function http_url( $url ) {
			return ( is_string( $url ) && preg_match( '#^https?://#i', $url ) ) ? $url : null;
		}

		/**
		 * Regenerate Elementor CSS for repaired post.
		 *
		 * @param int $post_id Post ID.
		 * @return void
		 */
		private static function regenerate_css( $post_id ) {
			if ( ! class_exists( 'Elementor\Core\Files\CSS\Post' ) ) {
				return;
			}

			$post_css = new Elementor\Core\Files\CSS\Post( $post_id );
			$post_css->update();
		}
	}
}
