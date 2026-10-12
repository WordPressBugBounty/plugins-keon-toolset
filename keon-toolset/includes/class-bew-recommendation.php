<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Recommends the BEW plugin on the Demo Import page and as a dismissible notice.
 *
 * No external requests, tracking or auto-install: buttons link to the standard
 * WordPress installer / activation actions.
 *
 * @since 2.6.0
 */
class Keon_Toolset_BEW_Recommendation {

    const SLUG         = 'bosa-elementor-for-woocommerce';
    const DISMISS_META = 'keon_toolset_bew_notice_dismissed';

    public static function init() {
        add_action( 'admin_notices', array( __CLASS__, 'render_demo_import_card' ) );
        add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
        add_action( 'wp_ajax_keon_toolset_dismiss_bew_notice', array( __CLASS__, 'ajax_dismiss' ) );
    }

    /**
     * Returns array( status, plugin file ). Status: not-installed, inactive, active.
     */
    public static function get_status() {
        if ( ! function_exists( 'get_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        foreach ( array_keys( get_plugins() ) as $file ) {
            if ( 0 === strpos( $file, self::SLUG . '/' ) ) {
                return array( is_plugin_active( $file ) ? 'active' : 'inactive', $file );
            }
        }
        return array( 'not-installed', '' );
    }

    /**
     * Returns the button markup, or an empty string if the user can't act.
     */
    public static function get_button( $status, $file ) {
        if ( 'not-installed' === $status && current_user_can( 'install_plugins' ) ) {
            $url = wp_nonce_url(
                self_admin_url( 'update.php?action=install-plugin&plugin=' . self::SLUG ),
                'install-plugin_' . self::SLUG
            );
            return '<a href="' . esc_url( $url ) . '" class="button button-primary">' . esc_html__( 'Install BEW', 'keon-toolset' ) . '</a>';
        }
        if ( 'inactive' === $status && current_user_can( 'activate_plugins' ) ) {
            $url = wp_nonce_url(
                self_admin_url( 'plugins.php?action=activate&plugin=' . $file ),
                'activate-plugin_' . $file
            );
            return '<a href="' . esc_url( $url ) . '" class="button button-primary">' . esc_html__( 'Activate BEW', 'keon-toolset' ) . '</a>';
        }
        return '';
    }

    private static function current_screen_id() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        return $screen ? $screen->id : '';
    }

    /**
     * Card at the top of Appearance > Demo Import.
     */
    public static function render_demo_import_card() {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( 'appearance_page_advanced-import' !== self::current_screen_id() || 'advanced-import' !== $page ) {
            return;
        }
        list( $status, $file ) = self::get_status();
        if ( 'active' === $status ) {
            return;
        }
        $button = self::get_button( $status, $file );
        ?>
        <style>
            .keon-toolset-bew-card{background:#fff;border:1px solid #dcdcde;border-radius:6px;margin:20px 20px 10px 0;padding:14px 18px}
            .keon-toolset-bew-card h2{margin:0 0 6px;padding:0;font-size:16px}
            .keon-toolset-bew-card p{margin:0 0 10px}
            .keon-toolset-bew-card p:last-child{margin-bottom:0}
        </style>
        <div class="keon-toolset-bew-card keon-toolset-starter-only"<?php echo ( class_exists( 'Keon_Toolset_Dashboard' ) && 'starter-sites' !== Keon_Toolset_Dashboard::current_tab() ) ? ' style="display:none"' : ''; ?>>
            <h2><?php esc_html_e( 'Build faster with BEW', 'keon-toolset' ); ?></h2>
            <p><?php esc_html_e( 'Bosa Starter Sites imports full sites. BEW adds 3,000+ Elementor kits, page, and section templates (free and Pro) inside the Elementor editor, plus WooCommerce widgets and AI content generation. Free on WordPress.org.', 'keon-toolset' ); ?></p>
            <?php if ( $button ) : ?>
                <p><?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in get_button(). ?></p>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Dismissible notice on Dashboard and Plugins screens.
     */
    public static function render_notice() {
        if ( ! in_array( self::current_screen_id(), array( 'dashboard', 'plugins' ), true ) ) {
            return;
        }
        if ( ! current_user_can( 'install_plugins' ) || get_user_meta( get_current_user_id(), self::DISMISS_META, true ) ) {
            return;
        }
        list( $status, $file ) = self::get_status();
        if ( 'active' === $status ) {
            return;
        }
        $button = self::get_button( $status, $file );
        $nonce  = wp_create_nonce( 'keon_toolset_dismiss_bew_notice' );
        ?>
        <style>
            .keon-toolset-bew-notice .button-primary{background:#f66c5e;border-color:#f66c5e;color:#fff;border-radius:4px;font-weight:600;box-shadow:none;text-shadow:none}
            .keon-toolset-bew-notice .button-primary:hover,.keon-toolset-bew-notice .button-primary:focus{background:#ce4334;border-color:#ce4334;color:#fff}
            .keon-toolset-bew-notice .button-primary,.keon-toolset-bew-notice .button:not(.button-primary){text-transform:uppercase;letter-spacing:.02em;font-size:13px}
            .keon-toolset-bew-notice .button:not(.button-primary){background:#fff;border:1px solid #8578c6;color:#1d2327;border-radius:4px;font-weight:600;box-shadow:none}
            .keon-toolset-bew-notice .button:not(.button-primary):hover,.keon-toolset-bew-notice .button:not(.button-primary):focus{background:#f3f1fc;border-color:#5b3fd1;color:#1d2327}
        </style>
        <div class="notice notice-info is-dismissible keon-toolset-bew-notice" data-nonce="<?php echo esc_attr( $nonce ); ?>">
            <p><?php esc_html_e( 'Bosa Starter Sites imports full sites. BEW v2 adds 3,000+ Elementor kits, page, and section templates inside the editor, plus WooCommerce widgets. Free on WordPress.org.', 'keon-toolset' ); ?></p>
            <?php if ( $button ) : ?>
                <p><?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in get_button(). ?></p>
            <?php endif; ?>
        </div>
        <script>
            jQuery(function($){
                $(document).on('click', '.keon-toolset-bew-notice .notice-dismiss', function(){
                    var $n = $(this).closest('.keon-toolset-bew-notice');
                    $.post(ajaxurl, { action: 'keon_toolset_dismiss_bew_notice', nonce: $n.data('nonce') });
                });
            });
        </script>
        <?php
    }

    public static function ajax_dismiss() {
        check_ajax_referer( 'keon_toolset_dismiss_bew_notice', 'nonce' );
        if ( ! current_user_can( 'install_plugins' ) ) {
            wp_send_json_error( null, 403 );
        }
        update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
        wp_send_json_success();
    }
}

Keon_Toolset_BEW_Recommendation::init();
