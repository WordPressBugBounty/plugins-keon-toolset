<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$keon_cards = array(
    array( __( 'Guides', 'keon-toolset' ), __( 'Documentation', 'keon-toolset' ), __( 'Step-by-step guides for Bosa themes and starter sites.', 'keon-toolset' ), 'https://bosathemes.com/docs/bosa/', __( 'Read the docs', 'keon-toolset' ) ),
    array( __( 'Community', 'keon-toolset' ), __( 'Support forum', 'keon-toolset' ), __( 'Ask a question on the WordPress.org support forum.', 'keon-toolset' ), 'https://wordpress.org/support/plugin/keon-toolset/', __( 'Get support', 'keon-toolset' ) ),
    array( __( 'Premium', 'keon-toolset' ), __( 'Technical Support', 'keon-toolset' ), __( 'Premium users of any Bosa product, including Bosa Pro, BEW Pro, and Bosa Shop Extension Pro, can submit a support ticket directly to our core support team.', 'keon-toolset' ), 'https://bosathemes.com/account/', __( 'Submit a Ticket', 'keon-toolset' ) ),
    array( __( 'Feedback', 'keon-toolset' ), __( 'Rate the plugin', 'keon-toolset' ), __( 'Enjoying Bosa Starter Sites? A quick review helps us a lot.', 'keon-toolset' ), 'https://wordpress.org/support/plugin/keon-toolset/reviews/#new-post', __( 'Leave a review', 'keon-toolset' ) ),
);
?>
<div class="keon-toolset-cards">
    <?php foreach ( $keon_cards as $keon_card ) : ?>
        <div class="keon-toolset-card">
            <span class="keon-toolset-tag"><?php echo esc_html( $keon_card[0] ); ?></span>
            <h3><?php echo esc_html( $keon_card[1] ); ?></h3>
            <p><?php echo esc_html( $keon_card[2] ); ?></p>
            <a class="button" href="<?php echo esc_url( $keon_card[3] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $keon_card[4] ); ?></a>
        </div>
    <?php endforeach; ?>
</div>
