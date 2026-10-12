<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Recommends the Bosa theme (WordPress.org) when no Bosa-family theme is active.
 *
 * Bosa family = any theme slug that is `bosa` or starts with `bosa-`
 * (bosa-pro, bosa-agency, bosa-medical-center, ...). Child themes count through
 * their parent. No external requests, no auto-install; the button uses the
 * standard WordPress theme installer / activation action.
 *
 * BEW can take over this recommendation: when it ships its own, it should return
 * true from the `keon_toolset_bew_recommends_bosa_theme` filter (or define the
 * BEW_RECOMMENDS_BOSA_THEME constant) so users never see two notices.
 *
 * @since 2.6.0
 */
class Keon_Toolset_Theme_Recommendation {

    const SLUG         = 'bosa';
    const DISMISS_META = 'keon_toolset_theme_notice_dismissed';

    public static function init() {
        add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
        add_action( 'wp_ajax_keon_toolset_dismiss_theme_notice', array( __CLASS__, 'ajax_dismiss' ) );
    }

    public static function is_family_slug( $slug ) {
        return self::SLUG === $slug || 0 === strpos( (string) $slug, self::SLUG . '-' );
    }

    public static function is_family_active() {
        return self::is_family_slug( get_template() ) || self::is_family_slug( get_stylesheet() );
    }

    /**
     * Slug of an installed (inactive) Bosa-family theme to offer for activation, or ''.
     * The free `bosa` theme is preferred.
     */
    private static function installed_family_theme() {
        $themes = wp_get_themes();
        if ( isset( $themes[ self::SLUG ] ) ) {
            return self::SLUG;
        }
        foreach ( array_keys( $themes ) as $slug ) {
            if ( self::is_family_slug( $slug ) ) {
                return $slug;
            }
        }
        return '';
    }

    /**
     * The meta stores the timestamp the notice is hidden until. A legacy value of 1
     * (permanent dismissal) is honoured.
     */
    private static function is_snoozed() {
        $until = (int) get_user_meta( get_current_user_id(), self::DISMISS_META, true );
        return 1 === $until || $until > time();
    }

    private static function bew_recommends() {
        return (bool) apply_filters( 'keon_toolset_bew_recommends_bosa_theme', defined( 'BEW_RECOMMENDS_BOSA_THEME' ) && BEW_RECOMMENDS_BOSA_THEME );
    }

    public static function render_notice() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'themes' ), true ) ) {
            return;
        }
        if ( self::is_family_active() || self::bew_recommends() ) {
            return;
        }
        if ( ! current_user_can( 'switch_themes' ) || self::is_snoozed() ) {
            return;
        }

        $installed = self::installed_family_theme();
        $button    = '';
        if ( $installed && current_user_can( 'switch_themes' ) ) {
            $url    = wp_nonce_url( admin_url( 'themes.php?action=activate&stylesheet=' . rawurlencode( $installed ) ), 'switch-theme_' . $installed );
            $button = '<a href="' . esc_url( $url ) . '" class="button button-primary">' . esc_html__( 'Activate Bosa', 'keon-toolset' ) . '</a>';
        } elseif ( current_user_can( 'install_themes' ) ) {
            $url    = wp_nonce_url( self_admin_url( 'update.php?action=install-theme&theme=' . self::SLUG ), 'install-theme_' . self::SLUG );
            $button = '<a href="' . esc_url( $url ) . '" class="button button-primary">' . esc_html__( 'Install Bosa', 'keon-toolset' ) . '</a>';
        }
        $nonce = wp_create_nonce( 'keon_toolset_dismiss_theme_notice' );
        ?>
        <style>
            .keon-toolset-theme-notice .button-primary{background:#f66c5e;border-color:#f66c5e;color:#fff;border-radius:4px;font-weight:600;box-shadow:none;text-shadow:none}
            .keon-toolset-theme-notice .button-primary:hover,.keon-toolset-theme-notice .button-primary:focus{background:#ce4334;border-color:#ce4334;color:#fff}
            .keon-toolset-theme-notice .button-primary,.keon-toolset-theme-notice .button:not(.button-primary){text-transform:uppercase;letter-spacing:.02em;font-size:13px}
            .keon-toolset-theme-notice .button:not(.button-primary){background:#fff;border:1px solid #8578c6;color:#1d2327;border-radius:4px;font-weight:600;box-shadow:none}
            .keon-toolset-theme-notice .button:not(.button-primary):hover,.keon-toolset-theme-notice .button:not(.button-primary):focus{background:#f3f1fc;border-color:#5b3fd1;color:#1d2327}
        </style>
        <div class="notice notice-info is-dismissible keon-toolset-theme-notice" data-nonce="<?php echo esc_attr( $nonce ); ?>">
            <button type="button" class="button-link keon-toolset-later" style="position:absolute;top:12px;right:48px;text-decoration:none;color:#50575e"><?php esc_html_e( 'Maybe later', 'keon-toolset' ); ?></button>
            <h3 style="margin:.9em 0 .4em;font-size:16px;font-weight:600"><?php esc_html_e( 'Get the most from Bosa Starter Sites with the Bosa theme.', 'keon-toolset' ); ?></h3>
            <p><?php esc_html_e( 'Bosa is a free, fast Elementor and WooCommerce theme made for these starter sites, so every demo looks and works as designed.', 'keon-toolset' ); ?></p>
            <p style="margin:14px 0 12px">
                <?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
                <a href="<?php echo esc_url( 'https://bosathemes.com/bosa/' ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'Learn More', 'keon-toolset' ); ?></a>
            </p>
        </div>
        <script>
            jQuery(function($){
                function snooze($n, mode){
                    $.post(ajaxurl, { action: 'keon_toolset_dismiss_theme_notice', nonce: $n.data('nonce'), mode: mode });
                }
                $(document).on('click', '.keon-toolset-theme-notice .notice-dismiss', function(){
                    snooze($(this).closest('.keon-toolset-theme-notice'), 'close');
                });
                $(document).on('click', '.keon-toolset-theme-notice .keon-toolset-later', function(){
                    var $n = $(this).closest('.keon-toolset-theme-notice');
                    snooze($n, 'later');
                    $n.fadeOut(150);
                });
            });
        </script>
        <?php
    }

    public static function ajax_dismiss() {
        check_ajax_referer( 'keon_toolset_dismiss_theme_notice', 'nonce' );
        if ( ! current_user_can( 'switch_themes' ) ) {
            wp_send_json_error( null, 403 );
        }
        // "Maybe later" hides it for 7 days; the close (X) for about a month.
        $mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'close'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
        $days = 'later' === $mode ? 7 : 30;
        update_user_meta( get_current_user_id(), self::DISMISS_META, time() + $days * DAY_IN_SECONDS );
        wp_send_json_success();
    }
}

Keon_Toolset_Theme_Recommendation::init();
