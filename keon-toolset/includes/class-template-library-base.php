<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Keon_Toolset_Template_Library_Base' ) ) {

    /**
     * Base Class For Keon Toolset for common template's functions
     * @since 1.0.0
     *
     */
    class Keon_Toolset_Template_Library_Base{

        /**
         * Gets an instance of this object.
         * Prevents duplicate instances which avoid artefacts and improves performance.
         *
         * @static
         * @access public
         * @since 1.1.4
         * @return object
         */
        public static function get_instance() {

            // Store the instance locally to avoid private static replication
            static $instance = null;

            // Only run these methods if they haven't been ran previously
            if ( null === $instance ) {
                $instance = new self();
            }

            // Always return the instance
            return $instance;

        }

        /**
         * Run Block
         *
         * @access public
         * @since 1.0.0
         * @return void
         */
        public function run(){

            $theme_slug = keon_toolset_get_theme_slug();
            switch ( $theme_slug ):
                case 'gutener':
                case 'gutener-charity-ngo':
                case 'gutener-pro':
                case 'gutener-pro-child':
                case 'gutener-medical':
                case 'blog-gutener':
                case 'gutener-consultancy':
                case 'gutener-business':
                case 'gutener-corporate':
                case 'gutener-education':
                case 'gutener-corporate-business':
                    add_filter( 'gutentor_advanced_import_templates', array( $this, 'add_keon_template' ) );
                    break;
                default:
                    break;
            endswitch;

        }
        /**
         * Load block library
         * Used for blog template loading
         *
         * @since      1.1.4
         *
         * @param $templates_list array
         * @return array
         */
        public function add_keon_template( $templates_list ){
            $theme_slug = keon_toolset_get_theme_slug();
            // Get the blocks and templates list. The old GitLab project (19904886) no
            // longer exists; the same files live in the demos repo (Pages first, GitLab fallback).
            // A list is cached only when it was fetched and is not empty.
            $keon_template_lists = get_transient( 'keon_toolset_template_lists' );
            if( empty( $keon_template_lists ) ){
                $keon_template_lists = Keon_Toolset_Demos_CDN::fetch_json( 'gutener/templatelist.json' );
                if( empty( $keon_template_lists ) ){
                    return $templates_list; // Bail early
                }
                set_transient( 'keon_toolset_template_lists', $keon_template_lists, DAY_IN_SECONDS );
            }
            $theme_temp_state_list = get_transient( 'keon_toolset_template_state_list' );
            if( empty( $theme_temp_state_list ) ){
                $temp_state_lists      = Keon_Toolset_Demos_CDN::fetch_json( 'gutener/template_state.json' );
                $theme_temp_state_list = isset( $temp_state_lists[$theme_slug] ) ? $temp_state_lists[$theme_slug] : array();
                if( empty( $theme_temp_state_list ) || !is_array( $theme_temp_state_list ) ){
                    return $templates_list; // Bail early
                }
                set_transient( 'keon_toolset_template_state_list', $theme_temp_state_list, DAY_IN_SECONDS );
            }
            
            foreach( $theme_temp_state_list as &$temp_list ){
                    if( !is_array( $temp_list ) ){
                        $temp_pos = array_search( $temp_list, array_column( $keon_template_lists,'title' ) );
                        if( !$temp_pos === FALSE || $temp_pos == 0 ){
                            $keon_template_lists[$temp_pos]['is_pro'] = false;
                        }
                    }
                }
            return array_merge_recursive( Keon_Toolset_Demos_CDN::rewrite_list( $keon_template_lists ), $templates_list );
        }

    }
}
Keon_Toolset_Template_Library_Base::get_instance()->run();