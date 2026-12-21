<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * The base theme install functionality of the plugin.
 *
 */
class Kt_Base_Install_Hooks {

    /**
     * Initialize the class and set its properties.
     *
     */
    public function __construct() {
        add_action( 'wp_ajax_install_base_theme', array( $this, 'install_base_theme' ));
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ), 10, 1 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ), 10, 1 );
    }

    /**
     * Enqueue styles.
     *
     */
    public function enqueue_styles() {
    
        wp_enqueue_style( 'kt-base-install', plugin_dir_url( __FILE__ ) . 'assets/base-install.css',array( 'wp-admin' ), KEON_TOOLSET_VERSION . '.' . filemtime( __DIR__ . '/assets/base-install.css' ), 'all' );
    }

    /**
     * Enqueue scripts.
     *
     */
    public function enqueue_scripts() {

        wp_enqueue_script( 'kt-base-install', plugin_dir_url( __FILE__ ) . 'assets/base-install.js', array( 'jquery' ), KEON_TOOLSET_VERSION . '.' . filemtime( __DIR__ . '/assets/base-install.js' ), true );

        $base_theme = kt_get_base_theme();

        $site_link = '';
        $site_price_link = '';
        $base_theme_title = '';
        $base_theme_description = '';

        if ( $base_theme['name'] == 'Bosa' ) {
            $site_link = 'https://bosathemes.com/pricing';
            $site_price_link = 'https://bosathemes.com/bosa-pro/#pricing';
            $base_theme_title = 'Bosa Pro';
            $base_theme_description = 'Unlock pro features, enhanced functionalities, customizable options & Full Starter sites Library.';
        }
        else {
            $site_link = 'https://bosathemes.com/shoppable-pro/';
            $site_price_link = 'https://bosathemes.com/shoppable-pro/#pricing';
            $base_theme_title = 'Shoppable Pro Extension';
            $base_theme_description = 'Unlock Pro and get instant access to Full Starter Sites Library.';
        }

        $action = __( 'Install and Activate', 'keon-toolset' );
        if( kt_base_theme_installed() ){
            $action = __( 'Activate', 'keon-toolset' );
        }
        $current_theme_name = wp_get_theme()->get( 'Name' );

        // Bottom promo: the Bosa Pro banner for Bosa, the existing Pro box for other base themes.
        if ( 'Bosa' === $base_theme['name'] ) {
            $promo = '';
            if ( ! keon_toolset_theme_check( 'bosa-pro' ) ) {
                $promo = sprintf(
                    '<div class="base-pro-banner"><a href="%1$s" target="_blank" rel="noopener noreferrer"><img src="%2$s" alt="%3$s" width="1544" height="90"></a></div>',
                    esc_url( 'https://bosathemes.com/bosa-pro/#pricing' ),
                    esc_url( KEON_TEMPLATE_URL . 'assets/img/bosa-pro-popup-banner.jpg' ),
                    esc_attr__( 'Bosa Pro unlocks 200+ starter sites, full customization control, and priority support — all included.', 'keon-toolset' )
                );
            }
        } else {
            $promo = sprintf(
                '<div class="base-go-pro-bosa-prompt">
                    <div class="go-pro-description">
                        <h2 class="bosa-notice-title">' . esc_html__( 'Upgrade to', 'keon-toolset' ) . '
                            <a href="%1$s" target="_blank" class="bosa-title">%3$s</a>
                        </h2>
                        <p>%4$s</p>
                    </div>
                    <a href="%2$s" class="btn-primary" target="_blank">' . esc_html__( 'Buy Now', 'keon-toolset' ) . '</a>
                </div>',
                esc_url( $site_link ),
                esc_url( $site_price_link ),
                esc_html( $base_theme_title ),
                esc_html( $base_theme_description )
            );
        }

        // Description. For Bosa it also points at the banner below it (Pro banner shown on non-Pro themes only).
        if ( 'Bosa' === $base_theme['name'] ) {
            $description = esc_html( sprintf(
                /* translators: %s: name of the theme that is currently active. */
                __( 'Bosa & Bosa Pro are recommended for our starter sites, with every demo designed and tested using these themes. You can use %s, but some demos may look different.', 'keon-toolset' ),
                $current_theme_name
            ) );
            if ( '' !== $promo ) {
                $description .= ' ' . wp_kses(
                    sprintf(
                        /* translators: %s: name of the starter site being imported. */
                        __( 'Unlock 200+ starter sites, including %s, with Bosa Pro. Click the banner below to purchase.', 'keon-toolset' ),
                        '<span class="base-install-demo-title">' . esc_html__( 'our full library', 'keon-toolset' ) . '</span>'
                    ),
                    array( 'span' => array( 'class' => array() ) )
                );
            }
        } else {
            $description = esc_html( sprintf(
                /* translators: 1: recommended theme name, 2: name of the theme that is currently active. */
                __( '%1$s is the recommended theme for our starter sites, and every demo is designed and tested with it. You can continue with %2$s, but some demos may look different.', 'keon-toolset' ),
                $base_theme['name'],
                $current_theme_name
            ) );
        }
        wp_localize_script(
            'kt-base-install',
            'direct_install',
            array(
                'ajax_url'  => admin_url( 'admin-ajax.php' ),
                'nonce'     => wp_create_nonce( 'direct_theme_install' ),
                'base_html' => sprintf(
                    '<div class="base-install-notice-outer">
                        <div class="base-install-notice-inner">
                            <div class="base-install-prompt" >
                                <div class="base-install-content">
                                    <span class="keon-toolset-tag">%5$s</span>
                                    <h2 class="base-install-title">%1$s</h2>
                                    <p>%4$s</p>
                                </div>
                                <div class="base-install-btn">
                                    <a class="install-base-theme button button-primary">%2$s %1$s</a>
                                    <a class="close-base-notice close-base-button button">%3$s</a>
                                </div>
                            </div>
                            <div class="base-install-success">
                                <div class="base-install-content">
                                    <h2 class="base-install-title">%7$s</h2>
                                    <p class="base-install-countdown">%8$s</p>
                                </div>
                                <div class="base-install-btn">
                                    <a class="close-base-notice close-base-button button">%9$s</a>
                                </div>
                            </div>
                            %6$s
                        </div>
                    </div>',
                    esc_html( $base_theme['name'] ),
                    esc_html( $action ),
                    esc_html__( 'Continue anyway', 'keon-toolset' ),
                    $description, // Escaped above.
                    esc_html__( 'Theme', 'keon-toolset' ),
                    $promo, // Escaped above.
                    esc_html( sprintf(
                        /* translators: %s: recommended theme name. */
                        __( 'Thank you for installing %s Theme', 'keon-toolset' ),
                        $base_theme['name']
                    ) ),
                    wp_kses(
                        sprintf(
                            /* translators: %s: number of seconds. */
                            __( 'You will be taken to the import step in %s seconds.', 'keon-toolset' ),
                            '<span class="base-install-seconds">5</span>'
                        ),
                        array( 'span' => array( 'class' => array() ) )
                    ),
                    esc_html__( 'Go to import now', 'keon-toolset' )
                ),
            )
        );
    }
    /**
     *  Install base theme.
     */
    public function install_base_theme(){
        check_ajax_referer( 'direct_theme_install', 'security' );

        if( !current_user_can('manage_options') ) {
            $error = __( 'Sorry, you are not allowed to install themes on this site.', 'keon-toolset' );
            wp_send_json_error( $error );
        }

        $base_theme      = kt_get_base_theme();
        $theme_installed = kt_base_theme_installed();
        if ( ! current_user_can( 'switch_themes' ) || ( ! $theme_installed && ! current_user_can( 'install_themes' ) ) ) {
            $error = __( 'Sorry, you are not allowed to install themes on this site.', 'keon-toolset' );
            wp_send_json_error( $error );
        }

        if ( $theme_installed ) {
            switch_theme( $base_theme['slug'] );
            $current_theme = keon_toolset_get_theme_slug();
            wp_send_json_success($current_theme);
        }

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        include_once ABSPATH . 'wp-admin/includes/theme.php';

        $api = themes_api(
            'theme_information',
            array(
                'slug'   => $base_theme['slug'],
                'fields' => array( 'sections' => false ),
            )
        );
     
        if ( is_wp_error( $api ) ) {
            $status['errorMessage'] = $api->get_error_message();
            wp_send_json_error( $status['errorMessage'] );
        }

        $skin     = new WP_Ajax_Upgrader_Skin();
        $upgrader = new Theme_Upgrader( $skin );
        $result   = $upgrader->install( $api->download_link );

        if (is_wp_error($result)) {
           wp_send_json_error( $result->errors );
        }

        switch_theme( $base_theme['slug'] );
        $current_theme = keon_toolset_get_theme_slug();
        wp_send_json_success($current_theme);
        die();
    }
}

/**
 * Checks if base theme installed.
 */
function kt_base_theme_installed(){
    $base_theme = kt_get_base_theme();
    $all_themes = wp_get_themes();
    $installed_themes = array();
    foreach( $all_themes as $theme ){
        $theme_text_domain = esc_attr ( $theme->get('TextDomain') );
        $installed_themes[] = $theme_text_domain;
    }
    if( in_array( $base_theme['slug'], $installed_themes, true ) ){
        return true;
    }
    return false;
    
}

/**
 * Returns base theme.
 */
function kt_get_base_theme(){
    $theme = keon_toolset_get_theme_slug();
    $base_theme = array(
        'name' => '',
        'slug' => '',
    );
    if( strpos( $theme, 'bosa' ) !== false ){
        $base_theme['name'] = 'Bosa';
        $base_theme['slug'] = 'bosa';
    }elseif( strpos( $theme, 'shoppable' ) !== false ){
        $base_theme['name'] = 'Hello Shoppable';
        $base_theme['slug'] = 'hello-shoppable';
    }
    return $base_theme;
}

return new Kt_Base_Install_Hooks();