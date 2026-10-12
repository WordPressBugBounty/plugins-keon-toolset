<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * The change log is read from the Changelog section of readme.txt, so it only
 * needs to be maintained in one place. A "= 2.6.0 =" heading starts a release;
 * any other "= Label =" heading inside a release (Added, Updated, Fixed...) is a
 * group label for the bullets that follow.
 */
$keon_releases = array();
$keon_readme   = KEON_TOOLSET_PATH . 'readme.txt';
$keon_contents = is_readable( $keon_readme ) ? file_get_contents( $keon_readme ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.

if ( $keon_contents && preg_match( '/^==\s*Changelog\s*==\s*$(.*?)(?=^==\s[^=]|\z)/ms', str_replace( "\r\n", "\n", $keon_contents ), $keon_section ) ) {
    $keon_version = null;
    $keon_group   = '';
    foreach ( explode( "\n", $keon_section[1] ) as $keon_line ) {
        $keon_line = trim( $keon_line );
        if ( preg_match( '/^=\s*(.+?)\s*=$/', $keon_line, $keon_m ) ) {
            if ( preg_match( '/^v?\d+(\.\d+)+/i', $keon_m[1] ) ) {
                $keon_version                   = $keon_m[1];
                $keon_group                     = '';
                $keon_releases[ $keon_version ] = array();
            } elseif ( null !== $keon_version ) {
                $keon_group = $keon_m[1];
            }
        } elseif ( null !== $keon_version && preg_match( '/^[*-]\s*(.+)$/', $keon_line, $keon_m ) ) {
            $keon_releases[ $keon_version ][ $keon_group ][] = $keon_m[1];
        }
    }
}
?>
<?php if ( empty( $keon_releases ) ) : ?>
    <p><?php esc_html_e( 'The change log is not available.', 'keon-toolset' ); ?></p>
<?php else : ?>
    <div class="keon-toolset-changelog">
        <?php
        $keon_first = true;
        foreach ( $keon_releases as $keon_version => $keon_groups ) :
            $keon_is_current = ltrim( strtolower( (string) $keon_version ), 'v' ) === (string) KEON_TOOLSET_VERSION;
            ?>
            <details class="keon-toolset-cl-release"<?php echo $keon_first ? ' open' : ''; ?>>
                <summary>
                    <span class="keon-toolset-cl-version"><?php echo esc_html( 'v' . ltrim( (string) $keon_version, 'vV' ) ); ?></span>
                    <?php if ( $keon_is_current ) : ?>
                        <span class="keon-toolset-cl-current"><?php esc_html_e( 'Current', 'keon-toolset' ); ?></span>
                    <?php endif; ?>
                </summary>
                <div class="keon-toolset-cl-body">
                    <?php foreach ( $keon_groups as $keon_label => $keon_items ) : ?>
                        <?php if ( '' !== $keon_label ) : ?>
                            <span class="keon-toolset-cl-chip keon-toolset-cl-chip-<?php echo esc_attr( sanitize_html_class( strtolower( $keon_label ) ) ); ?>"><?php echo esc_html( $keon_label ); ?></span>
                        <?php endif; ?>
                        <ul>
                            <?php foreach ( $keon_items as $keon_item ) : ?>
                                <li><?php echo esc_html( $keon_item ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </div>
            </details>
            <?php
            $keon_first = false;
        endforeach;
        ?>
    </div>
<?php endif; ?>
