<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Keon_Toolset_Import_Slash_Fix' ) ) {
	/**
	 * Keeps backslashes in imported post title, content and excerpt.
	 *
	 * wp_insert_post() expects slashed data and unslashes it once. Starter site
	 * posts reach it unslashed, so every backslash in block markup (for example
	 * \u003c in block attributes or font JSON) would be lost.
	 *
	 * The value handed to the advanced_import_post_data filter is remembered.
	 * When wp_insert_post() sanitizes exactly that value, it is slashed once,
	 * before kses and other save filters run. A value that arrives already
	 * slashed no longer matches, so it is never slashed twice.
	 */
	class Keon_Toolset_Import_Slash_Fix {

		/**
		 * Unslashed values of the post being imported, by field.
		 *
		 * @var array<string, string>
		 */
		private static $pending = array();

		/**
		 * Initialize hooks.
		 *
		 * @return void
		 */
		public static function init() {
			add_filter( 'advanced_import_post_data', array( __CLASS__, 'remember' ), PHP_INT_MAX );
			add_filter( 'pre_post_title', array( __CLASS__, 'slash' ), 0 );
			add_filter( 'pre_post_content', array( __CLASS__, 'slash' ), 0 );
			add_filter( 'pre_post_excerpt', array( __CLASS__, 'slash' ), 0 );
			add_filter( 'wp_insert_post_data', array( __CLASS__, 'forget' ), PHP_INT_MAX );
			add_filter( 'wp_insert_attachment_data', array( __CLASS__, 'forget' ), PHP_INT_MAX );
		}

		/**
		 * Remember the fields that contain a backslash. The data is returned unchanged.
		 *
		 * @param mixed $post_data Post data from the importer.
		 * @return mixed
		 */
		public static function remember( $post_data ) {
			self::$pending = array();
			if ( ! is_array( $post_data ) ) {
				return $post_data;
			}
			foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $field ) {
				if ( isset( $post_data[ $field ] ) && is_string( $post_data[ $field ] ) && false !== strpos( $post_data[ $field ], '\\' ) ) {
					self::$pending[ $field ] = $post_data[ $field ];
				}
			}
			return $post_data;
		}

		/**
		 * Slash a remembered value once, when wp_insert_post() sanitizes it.
		 *
		 * @param mixed $value Field value being saved.
		 * @return mixed
		 */
		public static function slash( $value ) {
			if ( empty( self::$pending ) || ! is_string( $value ) ) {
				return $value;
			}
			$field = substr( current_filter(), 4 );
			if ( isset( self::$pending[ $field ] ) && self::$pending[ $field ] === $value ) {
				unset( self::$pending[ $field ] );
				return wp_slash( $value );
			}
			return $value;
		}

		/**
		 * Drop anything left over once the post is saved.
		 *
		 * @param array $data Post data.
		 * @return array
		 */
		public static function forget( $data ) {
			self::$pending = array();
			return $data;
		}
	}
}
