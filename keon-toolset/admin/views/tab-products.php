<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$keon_cards = Keon_Toolset_Dashboard::products();
?>
<?php if ( empty( $keon_cards ) ) : ?>
    <p><?php esc_html_e( 'You have all Bosa products. Thank you for your support!', 'keon-toolset' ); ?></p>
<?php else : ?>
    <div class="keon-toolset-cards">
        <?php foreach ( $keon_cards as $keon_card ) : ?>
            <div class="keon-toolset-card">
                <span class="keon-toolset-tag"><?php echo esc_html( $keon_card['label'] ); ?></span>
                <h3><?php echo esc_html( $keon_card['name'] ); ?></h3>
                <p><?php echo esc_html( $keon_card['desc'] ); ?></p>
                <?php if ( ! empty( $keon_card['note'] ) ) : ?>
                    <p class="keon-toolset-card-note"><?php echo esc_html( $keon_card['note'] ); ?></p>
                <?php endif; ?>
                <?php if ( ! empty( $keon_card['button'] ) ) : ?>
                    <?php echo $keon_card['button']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Keon_Toolset_BEW_Recommendation::get_button(). ?>
                <?php elseif ( ! empty( $keon_card['url'] ) ) : ?>
                    <a class="button button-primary" href="<?php echo esc_url( $keon_card['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $keon_card['cta'] ); ?></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
