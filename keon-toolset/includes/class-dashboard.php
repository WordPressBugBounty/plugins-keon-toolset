<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tabbed dashboard around the existing Appearance > Demo Import page.
 *
 * The Starter Sites tab (default, no `tab` parameter) is the untouched importer
 * screen. The other tabs replace only the page body; the menu, slug and
 * capability are owned by the importer / this plugin and are not changed.
 *
 * @since 2.6.0
 */
class Keon_Toolset_Dashboard {

    const PAGE   = 'advanced-import';
    const SCREEN = 'appearance_page_advanced-import';

    public static function init() {
        add_action( 'current_screen', array( __CLASS__, 'maybe_replace_body' ) );
        add_action( 'admin_notices', array( __CLASS__, 'render_header' ), 1 );
        add_action( 'in_admin_header', array( __CLASS__, 'suppress_foreign_notices' ), PHP_INT_MAX );
        add_action( 'admin_init', array( __CLASS__, 'quiet_kirki_install' ), 0 );
        add_filter( 'advanced_import_welcome_message', array( __CLASS__, 'welcome_message' ) );
        add_filter( 'advanced_import_template_import_button', array( __CLASS__, 'pro_button_link' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
    }

    public static function tabs() {
        return array(
            'starter-sites'   => __( 'Starter Sites', 'keon-toolset' ),
            'getting-started' => __( 'Getting Started', 'keon-toolset' ),
            'system-status'   => __( 'System Status', 'keon-toolset' ),
            'help'            => __( 'Help', 'keon-toolset' ),
            'changelog'       => __( 'Change Log', 'keon-toolset' ),
            'products'        => __( 'Our Products', 'keon-toolset' ),
        );
    }

    public static function is_dashboard_screen() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        return $screen && self::SCREEN === $screen->id && isset( $_GET['page'] ) && self::PAGE === sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }

    public static function current_tab() {
        $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'starter-sites'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return array_key_exists( $tab, self::tabs() ) ? $tab : 'starter-sites';
    }

    public static function tab_url( $tab ) {
        $url = admin_url( 'themes.php?page=' . self::PAGE );
        return 'starter-sites' === $tab ? $url : add_query_arg( 'tab', $tab, $url );
    }

    /**
     * Every tab is rendered on the same page and switched in the browser (no page
     * reload). Our panels are printed first, then the importer's own screen is
     * wrapped as the Starter Sites panel.
     */
    public static function maybe_replace_body() {
        if ( ! self::is_dashboard_screen() ) {
            return;
        }
        add_action( self::SCREEN, array( __CLASS__, 'open_panels' ), 0 );
        add_action( self::SCREEN, array( __CLASS__, 'close_panels' ), PHP_INT_MAX );
    }

    public static function open_panels() {
        $keon_active_tab = self::current_tab();
        echo '<div class="keon-toolset-panels">';
        foreach ( self::tabs() as $slug => $label ) {
            if ( 'starter-sites' === $slug ) {
                continue;
            }
            $file = KEON_TOOLSET_PATH . 'admin/views/tab-' . $slug . '.php';
            echo '<div class="keon-toolset-panel' . ( $slug === $keon_active_tab ? ' is-active' : '' ) . '" data-tab="' . esc_attr( $slug ) . '"><div class="wrap keon-toolset-dash-body">';
            if ( file_exists( $file ) ) {
                include $file;
            }
            echo '</div></div>';
        }
        echo '<div class="keon-toolset-panel' . ( 'starter-sites' === $keon_active_tab ? ' is-active' : '' ) . '" data-tab="starter-sites">';
    }

    public static function close_panels() {
        echo '</div></div>';
    }

    /**
     * Bosa Pro banner under every tab. Shown on free Bosa-family themes only,
     * never on Bosa Pro.
     */
    public static function pro_banner() {
        if ( ! keon_toolset_theme_check( 'bosa' ) || keon_toolset_theme_check( 'bosa-pro' ) ) {
            return;
        }
        $url = add_query_arg(
            array(
                'utm_source'   => 'bosa-starter-sites',
                'utm_medium'   => 'dashboard-banner',
                'utm_campaign' => 'bosa-pro',
            ),
            'https://bosathemes.com/bosa-pro/#pricing'
        );
        ?>
        <div class="keon-toolset-pro-banner">
            <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
                <img src="<?php echo esc_url( KEON_TEMPLATE_URL . 'assets/img/bosa-pro-banner.jpg' ); ?>" alt="<?php esc_attr_e( 'Bosa Pro unlocks 200+ starter sites, full customization control, and priority support — all included.', 'keon-toolset' ); ?>" width="1544" height="90">
            </a>
        </div>
        <?php
    }

    public static function enqueue( $hook_suffix ) {
        if ( self::SCREEN !== $hook_suffix || ! self::is_dashboard_screen() ) {
            return;
        }
        wp_enqueue_style( 'keon-toolset-dashboard', KEON_TEMPLATE_URL . 'assets/dashboard.css', array( 'dashicons' ), KEON_TOOLSET_VERSION . '.' . filemtime( KEON_TOOLSET_PATH . 'assets/dashboard.css' ) );
        {
            if ( ! function_exists( 'get_plugins' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            $installed = array();
            foreach ( array_keys( get_plugins() ) as $file ) {
                $installed[] = false !== strpos( $file, '/' ) ? strtok( $file, '/' ) : basename( $file, '.php' );
            }
            wp_enqueue_script( 'keon-toolset-import-modal', KEON_TEMPLATE_URL . 'assets/import-modal.js', array(), KEON_TOOLSET_VERSION . '.' . filemtime( KEON_TOOLSET_PATH . 'assets/import-modal.js' ), true );
            wp_localize_script( 'keon-toolset-import-modal', 'keonToolsetImportModal', array(
                'installed'   => array_values( array_unique( $installed ) ),
                'names'       => array(
                    'bosa-elementor-for-woocommerce' => 'BEW',
                    'keon-toolset'                   => 'Bosa Starter Sites',
                ),
                'installText' => __( 'The demo will install the following required plugin/s:', 'keon-toolset' ),
                'noneText'    => __( 'All required plugins are already installed.', 'keon-toolset' ),
                /* translators: %s: starter site name. */
                'title'       => __( 'Import %s starter site?', 'keon-toolset' ),
                'note'        => __( 'For the best result, import on a fresh site. Your existing posts, pages and media will not be deleted or changed, and the import may take a few minutes.', 'keon-toolset' ),
            ) );
        }
        {
            wp_enqueue_script( 'keon-toolset-dashboard', KEON_TEMPLATE_URL . 'assets/dashboard.js', array(), KEON_TOOLSET_VERSION . '.' . filemtime( KEON_TOOLSET_PATH . 'assets/dashboard.js' ), true );
            wp_localize_script( 'keon-toolset-dashboard', 'keonToolsetDashboard', array(
                'copied'   => __( 'Copied!', 'keon-toolset' ),
                'newLabel' => __( 'New', 'keon-toolset' ),
            ) );
        }
    }

    /**
     * WordPress rejects a plugin activation as "unexpected output" when anything is
     * printed during it. Kirki can print database or PHP notices while it sets itself
     * up (shown on sites with debug display on), which made the demo import stop with
     * "Error activating plugin Kirki". While the importer installs Kirki, keep such
     * notices out of the response; they are still written to the error log.
     */
    public static function quiet_kirki_install() {
        if ( ! wp_doing_ajax() ) {
            return;
        }
        $action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides whether to hide notices.
        $slug   = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only decides whether to hide notices.
        if ( 'install_plugin' !== $action || 'kirki' !== $slug ) {
            return;
        }
        global $wpdb;
        $wpdb->hide_errors();
    }

    /**
     * "View Pro" opens the product page, not the direct pricing/purchase anchor.
     */
    public static function pro_button_link( $button, $item = array() ) {
        if ( is_string( $button ) && false !== strpos( $button, 'bosathemes.com/' ) ) {
            $button = str_replace( '/#pricing"', '/"', $button );
        }
        if ( is_string( $button ) && false !== strpos( $button, 'ai-demo-import' ) ) {
            $button = self::maybe_add_bew( $button, $item );
            $button = self::maybe_add_kirki( $button );
        }
        if ( is_string( $button ) && false !== strpos( $button, 'data-plugins="' ) ) {
            $button = preg_replace_callback( '/data-plugins="([^"]*)"/', array( __CLASS__, 'rename_plugins_attr' ), $button );
        }
        return $button;
    }

    /**
     * BEW is our own product, so every Elementor starter site recommends it, even
     * older demos built before BEW existed. It is added only where it can work:
     * the demo already installs Elementor, or Elementor is on the site. Other
     * plugins stay as each demo defines them.
     */
    private static function maybe_add_bew( $button, $item ) {
        $type = ( is_array( $item ) && isset( $item['type'] ) && is_string( $item['type'] ) ) ? $item['type'] : '';
        if ( false === stripos( $type, 'elementor' ) ) {
            return $button;
        }

        $plugins = array();
        if ( preg_match( '/data-plugins="([^"]*)"/', $button, $m ) ) {
            $decoded = json_decode( html_entity_decode( $m[1], ENT_QUOTES ), true );
            $plugins = is_array( $decoded ) ? $decoded : array();
        }
        $slugs = array();
        foreach ( $plugins as $plugin ) {
            if ( is_array( $plugin ) && isset( $plugin['slug'] ) ) {
                $slugs[] = $plugin['slug'];
            }
        }
        if ( in_array( 'bosa-elementor-for-woocommerce', $slugs, true ) ) {
            return $button;
        }
        if ( ! in_array( 'elementor', $slugs, true ) && ! defined( 'ELEMENTOR_VERSION' ) && ! is_dir( WP_PLUGIN_DIR . '/elementor' ) ) {
            return $button;
        }

        $plugins[] = array(
            'name' => 'BEW',
            'slug' => 'bosa-elementor-for-woocommerce',
        );
        $attr = 'data-plugins="' . esc_attr( wp_json_encode( $plugins ) ) . '"';
        if ( preg_match( '/data-plugins="[^"]*"/', $button ) ) {
            return preg_replace_callback(
                '/data-plugins="[^"]*"/',
                function () use ( $attr ) {
                    return $attr;
                },
                $button,
                1
            );
        }
        return str_replace( ' aria-label="', ' ' . $attr . ' aria-label="', $button );
    }
    /**
     * The Bosa Customizer is built on Kirki, which the Bosa themes no longer install
     * from "Get started". Every Bosa-family starter site therefore installs it with
     * the demo's other plugins (the import popup skips it when already installed).
     */
    private static function maybe_add_kirki( $button ) {
        if ( ! keon_toolset_theme_check( 'bosa' ) ) {
            return $button;
        }
        $plugins = array();
        if ( preg_match( '/data-plugins="([^"]*)"/', $button, $m ) ) {
            $decoded = json_decode( html_entity_decode( $m[1], ENT_QUOTES ), true );
            $plugins = is_array( $decoded ) ? $decoded : array();
        }
        foreach ( $plugins as $plugin ) {
            if ( is_array( $plugin ) && isset( $plugin['slug'] ) && 'kirki' === $plugin['slug'] ) {
                return $button;
            }
        }
        $plugins[] = array(
            'name' => 'Kirki',
            'slug' => 'kirki',
        );
        $attr = 'data-plugins="' . esc_attr( wp_json_encode( $plugins ) ) . '"';
        if ( preg_match( '/data-plugins="[^"]*"/', $button ) ) {
            return preg_replace_callback(
                '/data-plugins="[^"]*"/',
                function () use ( $attr ) {
                    return $attr;
                },
                $button,
                1
            );
        }
        return str_replace( ' aria-label="', ' ' . $attr . ' aria-label="', $button );
    }
    /**
     * Shows the current short names for the plugins a demo installs (popup and
     * install progress). Only the display `name` changes; slug and main file,
     * which the importer uses to install and activate, are untouched.
     */
    public static function rename_plugins_attr( $matches ) {
        $plugins = json_decode( html_entity_decode( $matches[1], ENT_QUOTES ), true );
        if ( ! is_array( $plugins ) ) {
            return $matches[0];
        }
        $names = array(
            'bosa-elementor-for-woocommerce' => 'BEW',
            'keon-toolset'                   => 'Bosa Starter Sites',
        );
        foreach ( $plugins as $i => $plugin ) {
            if ( is_array( $plugin ) && isset( $plugin['slug'], $names[ $plugin['slug'] ] ) ) {
                $plugins[ $i ]['name'] = $names[ $plugin['slug'] ];
            }
        }
        return 'data-plugins="' . esc_attr( wp_json_encode( $plugins ) ) . '"';
    }

    /**
     * Branded welcome text for the importer screen on Appearance > Demo Import.
     * The importer's own Tools page keeps its default message.
     */
    public static function welcome_message( $message ) {
        if ( ! self::is_dashboard_screen() ) {
            return $message;
        }
        return '<div class="ai-header"><h1>'
            . esc_html__( 'Welcome to Bosa Starter Sites', 'keon-toolset' )
            . '</h1><p>'
            . esc_html__( 'Pick a starter site below and import it in one click. We install the required plugins and demo content for you. For the best result, import on a fresh site and avoid importing a second starter site on top of the first.', 'keon-toolset' )
            . '</p></div>';
    }

    /**
     * Keeps this page free of notices from other themes and plugins. Only the
     * dashboard header and the BEW card (this plugin's own) are left in place.
     */
    public static function suppress_foreign_notices() {
        if ( ! self::is_dashboard_screen() ) {
            return;
        }
        global $wp_filter;
        $own = array( 'Keon_Toolset_Dashboard', 'Keon_Toolset_BEW_Recommendation' );
        foreach ( array( 'admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices' ) as $hook ) {
            if ( empty( $wp_filter[ $hook ] ) ) {
                continue;
            }
            foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
                foreach ( $callbacks as $cb ) {
                    $fn = $cb['function'];
                    if ( is_array( $fn ) ) {
                        $class = is_object( $fn[0] ) ? get_class( $fn[0] ) : $fn[0];
                        if ( in_array( $class, $own, true ) ) {
                            continue;
                        }
                    }
                    remove_action( $hook, $fn, $priority );
                }
            }
        }
    }

    /**
     * Page title and tab bar, printed above every tab. The tab bar is hidden
     * mid-import (importer `step` parameter) so nobody navigates away during an import.
     */
    public static function render_header() {
        if ( ! self::is_dashboard_screen() ) {
            return;
        }
        $current   = self::current_tab();
        $importing = isset( $_GET['step'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ?>
        <div class="keon-toolset-dash-head">
            <h1><?php esc_html_e( 'Bosa Starter Sites', 'keon-toolset' ); ?> <span class="keon-toolset-dash-version"><?php echo esc_html( 'v' . KEON_TOOLSET_VERSION ); ?></span></h1>
            <?php self::pro_banner(); ?>
            <?php if ( ! $importing ) : ?>
                <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Bosa Starter Sites sections', 'keon-toolset' ); ?>">
                    <?php foreach ( self::tabs() as $slug => $label ) : ?>
                        <a href="<?php echo esc_url( self::tab_url( $slug ) ); ?>" class="nav-tab<?php echo $slug === $current ? ' nav-tab-active' : ''; ?>"<?php echo $slug === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>
        <?php
    }

    /* ---------- Helpers used by the views ---------- */

    public static function is_bosa_theme() {
        foreach ( array( get_template(), get_stylesheet() ) as $slug ) {
            if ( 'bosa' === $slug || 0 === strpos( $slug, 'bosa-' ) ) {
                return true;
            }
        }
        return false;
    }

    public static function external_url( $url, $campaign = '' ) {
        if ( $campaign ) {
            $url = add_query_arg( array(
                'utm_source'   => 'bosa-starter-sites',
                'utm_medium'   => 'products-tab',
                'utm_campaign' => $campaign,
            ), $url );
        }
        return $url;
    }

    /**
     * Status of the importer plugin: array( status, file ).
     */
    public static function importer_status() {
        if ( ! function_exists( 'get_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        foreach ( array_keys( get_plugins() ) as $file ) {
            if ( 0 === strpos( $file, 'advanced-import/' ) ) {
                return array( is_plugin_active( $file ) ? 'active' : 'inactive', $file );
            }
        }
        return array( 'not-installed', '' );
    }

    /**
     * Server checks. Each row: label, value, recommended, ok (bool, or null for info only).
     */
    public static function server_checks() {
        $mem_wp  = wp_convert_hr_to_bytes( WP_MEMORY_LIMIT );
        $mem_ini = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
        $mem     = ( $mem_ini < 0 || $mem_wp < 0 ) ? -1 : max( $mem_wp, $mem_ini );
        $time    = (int) ini_get( 'max_execution_time' );
        $vars    = (int) ini_get( 'max_input_vars' );
        $fopen   = filter_var( ini_get( 'allow_url_fopen' ), FILTER_VALIDATE_BOOLEAN );
        $upload  = wp_max_upload_size();
        $curl    = function_exists( 'curl_version' );
        $zip     = class_exists( 'ZipArchive' );

        return array(
            array( __( 'PHP version', 'keon-toolset' ), PHP_VERSION, __( '7.4 or higher', 'keon-toolset' ), version_compare( PHP_VERSION, '7.4', '>=' ) ),
            array( __( 'WordPress version', 'keon-toolset' ), get_bloginfo( 'version' ), __( 'Latest', 'keon-toolset' ), null ),
            array( __( 'Memory limit', 'keon-toolset' ), $mem < 0 ? __( 'Unlimited', 'keon-toolset' ) : size_format( $mem ), '256 MB', $mem < 0 || $mem >= 256 * MB_IN_BYTES ),
            array( __( 'Max execution time', 'keon-toolset' ), 0 === $time ? __( 'Unlimited', 'keon-toolset' ) : $time . 's', '300s', 0 === $time || $time >= 300 ),
            array( __( 'Max upload size', 'keon-toolset' ), size_format( $upload ), '32 MB', $upload >= 32 * MB_IN_BYTES ),
            array( __( 'Max input vars', 'keon-toolset' ), (string) $vars, '3000', $vars >= 3000 ),
            array( 'allow_url_fopen', $fopen ? __( 'On', 'keon-toolset' ) : __( 'Off', 'keon-toolset' ), __( 'On', 'keon-toolset' ), $fopen ),
            array( 'cURL', $curl ? __( 'Available', 'keon-toolset' ) : __( 'Missing', 'keon-toolset' ), __( 'Available', 'keon-toolset' ), $curl ),
            array( 'ZipArchive', $zip ? __( 'Available', 'keon-toolset' ) : __( 'Missing', 'keon-toolset' ), __( 'Available', 'keon-toolset' ), $zip ),
        );
    }

    /**
     * Theme/plugin checks. Each row: label, value, ok (bool or null), note.
     */
    public static function plugin_checks() {
        $theme = wp_get_theme();
        $bosa  = self::is_bosa_theme();
        list( $importer, ) = self::importer_status();
        $importer_labels = array(
            'active'        => __( 'Active', 'keon-toolset' ),
            'inactive'      => __( 'Installed but inactive', 'keon-toolset' ),
            'not-installed' => __( 'Not installed', 'keon-toolset' ),
        );
        $elementor = defined( 'ELEMENTOR_VERSION' );
        $woo       = class_exists( 'WooCommerce' );

        return array(
            array( __( 'Active theme', 'keon-toolset' ), trim( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ), $bosa, $bosa ? '' : __( 'Not a Bosa theme. Starter sites are designed for Bosa themes.', 'keon-toolset' ) ),
            array( __( 'Importer plugin (Advanced Import)', 'keon-toolset' ), $importer_labels[ $importer ], 'active' === $importer, '' ),
            array( 'Elementor', $elementor ? __( 'Active', 'keon-toolset' ) : __( 'Not active', 'keon-toolset' ), null, '' ),
            array( 'WooCommerce', $woo ? __( 'Active', 'keon-toolset' ) : __( 'Not active', 'keon-toolset' ), null, __( 'Needed only for store starter sites.', 'keon-toolset' ) ),
        );
    }

    public static function system_report() {
        $lines   = array();
        $lines[] = 'Bosa Starter Sites: ' . KEON_TOOLSET_VERSION;
        $lines[] = 'Site URL: ' . site_url();
        $lines[] = 'Multisite: ' . ( is_multisite() ? 'Yes' : 'No' );
        $lines[] = '';
        foreach ( self::server_checks() as $row ) {
            $lines[] = $row[0] . ': ' . $row[1] . ' (recommended: ' . $row[2] . ')' . ( false === $row[3] ? ' [WARNING]' : '' );
        }
        $lines[] = '';
        foreach ( self::plugin_checks() as $row ) {
            $lines[] = $row[0] . ': ' . $row[1] . ( false === $row[2] ? ' [WARNING]' : '' );
        }
        return implode( "\n", $lines );
    }

    /**
     * Product cards for the Our Products tab, already filtered for visibility.
     */
    public static function products() {
        list( $bew_status, $bew_file ) = Keon_Toolset_BEW_Recommendation::get_status();
        $bosa_pro_theme = ( 'bosa-pro' === get_template() || 'bosa-pro' === get_stylesheet() );
        $shop_ext       = defined( 'BOSA_SHOP_EXTENSION_PRO_BASENAME' );
        $bew_pro        = class_exists( 'BEW_Pro' );

        $cards = array();
        if ( 'active' !== $bew_status ) {
            $cards[] = array(
                'name'   => 'BEW',
                'label'  => __( 'Plugin', 'keon-toolset' ),
                'class'  => 'free',
                'desc'   => __( 'Insert individual kits, page, and section templates inside Elementor: 3,000+ templates, WooCommerce widgets, and AI content generation.', 'keon-toolset' ),
                'button' => Keon_Toolset_BEW_Recommendation::get_button( $bew_status, $bew_file ),
            );
        }
        if ( ! $bew_pro ) {
            $cards[] = array(
                'name'  => 'BEW Pro',
                'label' => __( 'Plugin', 'keon-toolset' ),
                'class' => 'pro',
                'desc'  => __( 'Launch and grow your online store — or any website — faster with Elementor widgets, 3,000+ templates & AI-powered content generation, right inside the editor.', 'keon-toolset' ),
                'url'   => self::external_url( 'https://bew.bosathemes.com/pricing', 'bew-pro' ),
                'cta'   => __( 'Learn More', 'keon-toolset' ),
            );
        }
        if ( ! $bosa_pro_theme ) {
            $cards[] = array(
                'name'  => 'Bosa Pro',
                'label' => __( 'Theme', 'keon-toolset' ),
                'class' => 'pro',
                'desc'  => __( 'Premium Elementor & WooCommerce theme with 200+ pre-built websites — launch any site or online store faster, no coding required.', 'keon-toolset' ),
                'url'   => self::external_url( 'https://bosathemes.com/bosa-pro/', 'bosa-pro' ),
                'cta'   => __( 'Learn More', 'keon-toolset' ),
            );
        }
        if ( ! $shop_ext ) {
            $cards[] = array(
                'name'  => 'Bosa Shop Extension Pro',
                'label' => __( 'Plugin', 'keon-toolset' ),
                'class' => 'pro',
                'desc'  => __( 'Add variation swatches, Ajax add to cart, Ajax search, sale countdowns & more — powerful shop features that boost conversions.', 'keon-toolset' ),
                'url'   => self::external_url( 'https://bosathemes.com/bosa-shop-extension/', 'bosa-shop-extension-pro' ),
                'cta'   => __( 'Learn More', 'keon-toolset' ),
            );
        }
        if ( ! ( $bosa_pro_theme && $bew_pro && $shop_ext ) ) {
            $cards[] = array(
                'name'  => 'Bosa Pro Extension',
                'label' => __( 'All-in-one bundle', 'keon-toolset' ),
                'class' => 'bundle',
                'desc'  => __( 'Everything to launch your online store — or any website: Bosa Pro with 200+ pre-built websites, BEW with 3,000+ templates & AI content generation, and Bosa Shop Extension with conversion-boosting WooCommerce features.', 'keon-toolset' ),
                'note'  => __( 'Save up to 55% vs buying separately.', 'keon-toolset' ),
                'url'   => self::external_url( 'https://bosathemes.com/bosa-pro-extension/', 'bosa-pro-extension-bundle' ),
                'cta'   => __( 'Learn More', 'keon-toolset' ),
            );
        }
        return $cards;
    }
}

Keon_Toolset_Dashboard::init();
