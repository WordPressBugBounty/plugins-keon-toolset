<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$keon_render_icon = function ( $ok ) {
    if ( null === $ok ) {
        return '<span class="dashicons dashicons-info-outline keon-toolset-info" aria-hidden="true"></span>';
    }
    return $ok
        ? '<span class="dashicons dashicons-yes-alt keon-toolset-ok" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'OK', 'keon-toolset' ) . '</span>'
        : '<span class="dashicons dashicons-warning keon-toolset-warn" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Warning', 'keon-toolset' ) . '</span>';
};
?>
<p><?php esc_html_e( 'These checks show whether your server is ready to import a starter site. Nothing here changes your settings.', 'keon-toolset' ); ?></p>

<h2><?php esc_html_e( 'Server', 'keon-toolset' ); ?></h2>
<table class="widefat striped keon-toolset-status">
    <thead>
        <tr>
            <th class="keon-toolset-col-icon"></th>
            <th><?php esc_html_e( 'Check', 'keon-toolset' ); ?></th>
            <th><?php esc_html_e( 'Current', 'keon-toolset' ); ?></th>
            <th><?php esc_html_e( 'Recommended', 'keon-toolset' ); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ( Keon_Toolset_Dashboard::server_checks() as $keon_row ) : ?>
            <tr>
                <td class="keon-toolset-col-icon"><?php echo $keon_render_icon( $keon_row[3] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in closure. ?></td>
                <td><?php echo esc_html( $keon_row[0] ); ?></td>
                <td>
                    <?php echo esc_html( $keon_row[1] ); ?>
                    <?php if ( false === $keon_row[3] ) : ?>
                        <br><em class="keon-toolset-hint"><?php esc_html_e( 'Ask your hosting provider to increase this value.', 'keon-toolset' ); ?></em>
                    <?php endif; ?>
                </td>
                <td><?php echo esc_html( $keon_row[2] ); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2><?php esc_html_e( 'Theme and plugins', 'keon-toolset' ); ?></h2>
<table class="widefat striped keon-toolset-status">
    <tbody>
        <?php foreach ( Keon_Toolset_Dashboard::plugin_checks() as $keon_row ) : ?>
            <tr>
                <td class="keon-toolset-col-icon"><?php echo $keon_render_icon( $keon_row[2] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in closure. ?></td>
                <td><?php echo esc_html( $keon_row[0] ); ?></td>
                <td>
                    <?php echo esc_html( $keon_row[1] ); ?>
                    <?php if ( $keon_row[3] ) : ?>
                        <br><em class="keon-toolset-hint"><?php echo esc_html( $keon_row[3] ); ?></em>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2><?php esc_html_e( 'System info', 'keon-toolset' ); ?></h2>
<p><?php esc_html_e( 'Paste this into your support request so we can help faster.', 'keon-toolset' ); ?></p>
<textarea id="keon-toolset-system-info" class="large-text code" rows="16" readonly><?php echo esc_textarea( Keon_Toolset_Dashboard::system_report() ); ?></textarea>
<p><button type="button" class="button button-primary" id="keon-toolset-copy-info"><?php esc_html_e( 'Copy system info', 'keon-toolset' ); ?></button></p>
