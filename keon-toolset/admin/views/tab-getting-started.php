<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$keon_starter_url = Keon_Toolset_Dashboard::tab_url( 'starter-sites' );
$keon_status_url  = Keon_Toolset_Dashboard::tab_url( 'system-status' );
?>
<p class="keon-toolset-intro"><?php esc_html_e( 'Import a complete, ready-made website for your Bosa theme in one click, then replace the content with your own.', 'keon-toolset' ); ?></p>

<ol class="keon-toolset-steps">
    <li>
        <h3><a href="<?php echo esc_url( $keon_starter_url ); ?>"><?php esc_html_e( 'Choose a starter site', 'keon-toolset' ); ?></a></h3>
        <p><?php esc_html_e( 'Browse the free and Pro starter sites and pick the one that fits your project.', 'keon-toolset' ); ?></p>
    </li>
    <li>
        <h3><?php esc_html_e( 'Install the required plugins', 'keon-toolset' ); ?></h3>
        <p><?php esc_html_e( 'The plugins a starter site needs are offered automatically during the import.', 'keon-toolset' ); ?></p>
    </li>
    <li>
        <h3><?php esc_html_e( 'Import, then customize', 'keon-toolset' ); ?></h3>
        <p><?php esc_html_e( 'Edit the imported pages with Elementor or the block editor and add your own content.', 'keon-toolset' ); ?></p>
    </li>
</ol>

<div class="keon-toolset-box">
    <h3><?php esc_html_e( 'Before you import', 'keon-toolset' ); ?></h3>
    <ul>
        <li><?php esc_html_e( 'Import on a fresh WordPress install for the cleanest result.', 'keon-toolset' ); ?></li>
        <li><?php esc_html_e( "Don't import a second starter site on top of the first.", 'keon-toolset' ); ?></li>
        <li><?php esc_html_e( 'Back up your site first if it already has content.', 'keon-toolset' ); ?></li>
        <li>
            <?php
            printf(
                /* translators: %s: link to the System Status tab. */
                esc_html__( 'If an import fails, check the %s tab.', 'keon-toolset' ),
                '<a href="' . esc_url( $keon_status_url ) . '">' . esc_html__( 'System Status', 'keon-toolset' ) . '</a>'
            );
            ?>
        </li>
    </ul>
</div>

<p>
    <a href="<?php echo esc_url( 'https://bosathemes.com/docs/bosa/how-to-getting-started/how-to-import-demos/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Import guide', 'keon-toolset' ); ?></a>
    &nbsp;|&nbsp;
    <a href="<?php echo esc_url( 'https://bosathemes.com/bosa-demos/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See all demos', 'keon-toolset' ); ?></a>
</p>

<p><a href="<?php echo esc_url( $keon_starter_url ); ?>" class="button button-primary button-hero"><?php esc_html_e( 'Browse Starter Sites', 'keon-toolset' ); ?></a></p>
