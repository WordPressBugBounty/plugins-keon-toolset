<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Date-based access rule for Bosa Pro starter sites.
 *
 * This plugin contains no license code. Whether a Pro demo released after the
 * cutoff may be imported is decided by whoever provides the
 * `bosa_starter_sites_can_import_pro_demo` filter (Bosa Pro). Without that filter,
 * only demos released on or before the cutoff (or with no `released` date) can be
 * imported on Bosa Pro. Free demos are always importable, and the rule never
 * applies to themes outside the Bosa family.
 *
 * @since 2.6.0
 */

if ( ! function_exists( 'bosa_starter_sites_can_import_demo' ) ) {
    /**
     * Whether a demo from the starter site list can be imported on this site.
     *
     * @param array $demo Demo list item (`is_pro`, optional `released` date).
     * @return bool
     */
    function bosa_starter_sites_can_import_demo( $demo ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- public name shared with Bosa Pro.
        if ( empty( $demo['is_pro'] ) ) {
            return true;
        }
        if ( 'bosa-pro' !== get_template() ) {
            return false;
        }
        $released = isset( $demo['released'] ) ? strtotime( (string) $demo['released'] ) : 0;
        $allowed  = ! $released || $released <= strtotime( BOSA_STARTER_SITES_LEGACY_CUTOFF );

        return (bool) apply_filters( 'bosa_starter_sites_can_import_pro_demo', $allowed, $demo ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- public hook provided by Bosa Pro.
    }
}

class Keon_Toolset_Pro_Demo_Access {

    const RENEW_URL = 'https://bosathemes.com/bosa-pro/?utm_source=bosa-starter-sites&utm_medium=locked-demo&utm_campaign=renewal';

    public static function init() {
        add_filter( 'advanced_import_is_template_available', array( __CLASS__, 'filter_available' ), 20, 2 );
        add_filter( 'advanced_import_template_import_button', array( __CLASS__, 'locked_button' ), 20, 2 );
        add_filter( 'advanced_import_is_pro', array( __CLASS__, 'filter_is_pro' ), 20, 2 );
        // Run before the importer's own handlers: the server must refuse, not just the button.
        foreach ( array( 'demo_download_and_unzip', 'content_screen', 'import_content' ) as $action ) {
            add_action( 'wp_ajax_' . $action, array( __CLASS__, 'guard_import_request' ), 1 );
        }
    }

    private static function applies() {
        return keon_toolset_theme_check( 'bosa' );
    }

    public static function filter_available( $available, $item ) {
        if ( ! self::applies() || ! is_array( $item ) || empty( $item['is_pro'] ) ) {
            return $available;
        }
        return bosa_starter_sites_can_import_demo( $item );
    }

    /**
     * Bosa Pro has always shown its starter sites as plain (no "Premium" ribbon,
     * no Pro filter) because the importer treats every demo as free there. Keep
     * that for demos the site may import; locked demos keep their Pro look.
     */
    public static function filter_is_pro( $is_pro, $item ) {
        if ( ! $is_pro || ! self::applies() || 'bosa-pro' !== get_template() || ! is_array( $item ) ) {
            return $is_pro;
        }
        return ! bosa_starter_sites_can_import_demo( $item );
    }
    /**
     * Locked Pro demo on Bosa Pro: "Renew to Import" instead of "View Pro".
     */
    public static function locked_button( $button, $item ) {
        if ( ! self::applies() || 'bosa-pro' !== get_template() || ! is_array( $item ) || empty( $item['is_pro'] ) ) {
            return $button;
        }
        if ( bosa_starter_sites_can_import_demo( $item ) ) {
            return $button;
        }
        return '<span class="keon-toolset-locked-note"><span class="dashicons dashicons-lock" aria-hidden="true"></span>' . esc_html__( 'Released after your license expired.', 'keon-toolset' ) . '</span>'
            . '<a class="button is-button is-primary is-large button-primary keon-toolset-locked-btn" href="' . esc_url( self::RENEW_URL ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Renew to Import', 'keon-toolset' ) . '">'
            . '<span class="dashicons dashicons-lock"></span>' . esc_html__( 'Renew to Import', 'keon-toolset' ) . '</a>';
    }

    private static function flatten_urls( $value, &$out ) {
        if ( is_array( $value ) ) {
            foreach ( $value as $v ) {
                self::flatten_urls( $v, $out );
            }
        } elseif ( is_string( $value ) && '' !== $value ) {
            $out[] = untrailingslashit( esc_url_raw( $value ) );
        }
    }

    /**
     * Refuse import requests for a demo this site may not import.
     */
    public static function guard_import_request() {
        if ( ! self::applies() ) {
            return;
        }
        $posted = array();
        foreach ( array( 'template_url', 'demo_file' ) as $key ) {
            if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the importer verifies the nonce; this only refuses.
                self::flatten_urls( wp_unslash( $_POST[ $key ] ), $posted ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            }
        }
        $posted = array_filter( array_unique( $posted ) );
        if ( ! $posted ) {
            return;
        }
        $demos = apply_filters( 'advanced_import_demo_lists', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Advanced Import hook, read-only.
        if ( ! is_array( $demos ) ) {
            return;
        }
        foreach ( $demos as $demo ) {
            if ( ! is_array( $demo ) || empty( $demo['is_pro'] ) || empty( $demo['template_url'] ) ) {
                continue;
            }
            $urls = array();
            self::flatten_urls( $demo['template_url'], $urls );
            if ( array_intersect( $posted, $urls ) && ! bosa_starter_sites_can_import_demo( $demo ) ) {
                wp_send_json_error(
                    array(
                        'message' => 'bosa-pro' === get_template()
                            ? esc_html__( 'This starter site was released after your Bosa Pro license expired. Renew your license to import it.', 'keon-toolset' )
                            : esc_html__( 'This is a Bosa Pro starter site. Upgrade to Bosa Pro to import it.', 'keon-toolset' ),
                    )
                );
            }
        }
    }
}

Keon_Toolset_Pro_Demo_Access::init();
