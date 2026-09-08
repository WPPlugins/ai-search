<?php
/**
 * Setup Wizard - Welcome Step
 *
 * When WooCommerce is active, the copy and feature-card ordering switch to a
 * store-first narrative. Non-Woo sites see the original generic welcome.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$is_woo = class_exists( 'WooCommerce' );
?>

<div class="ai-search-wizard-content">
    <div style="display: flex; align-items: center; margin-bottom: 15px;">
        <div style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
            <img src="<?php echo AI_SEARCH_URL; ?>assets/icon.svg" style="width: 32px; height: 32px;">
        </div>
        <div>
            <?php if ( $is_woo ) : ?>
                <h2 style="margin: 0; color: #96588a; font-size: 18px;"><?php esc_html_e( 'Welcome to AI Search for WooCommerce!', 'ai-search' ); ?></h2>
                <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;"><?php esc_html_e( 'Semantic search for WordPress — help users find what they are looking for, every time.', 'ai-search' ); ?></p>
            <?php else : ?>
                <h2 style="margin: 0; color: #2271b1; font-size: 18px;"><?php esc_html_e( 'Welcome to AI Search!', 'ai-search' ); ?></h2>
                <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;"><?php esc_html_e( 'Transform your WordPress search with AI-powered intelligence', 'ai-search' ); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <p><?php esc_html_e( "Let's get you set up in just a few simple steps.", 'ai-search' ); ?></p>

    <div class="ai-search-feature-list">
        <?php if ( $is_woo ) : ?>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'Smart Product Search', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'Shoppers find what they mean, not just what they type', 'ai-search' ); ?>
            </div>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'WooCommerce-Ready Defaults', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'SKUs, attributes, and categories pre-configured', 'ai-search' ); ?>
            </div>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'Fast Setup', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'Live in minutes, not hours', 'ai-search' ); ?>
            </div>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'Free to Start', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'Up to 10,000 embeddings included', 'ai-search' ); ?>
            </div>
        <?php else : ?>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'Smart Search', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'AI understands context and meaning', 'ai-search' ); ?>
            </div>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'Fast Setup', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'Ready in minutes, not hours', 'ai-search' ); ?>
            </div>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'Free Service', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'Up to 10,000 embeddings included', 'ai-search' ); ?>
            </div>
            <div class="ai-search-feature">
                <strong><?php esc_html_e( 'WooCommerce Ready', 'ai-search' ); ?></strong><br>
                <?php esc_html_e( 'Enhanced product search', 'ai-search' ); ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="ai-search-wizard-buttons">
        <a href="<?php echo admin_url( 'admin.php?page=ai-search&setup=wizard&step=2' ); ?>" class="button button-primary button-hero"><?php esc_html_e( 'Get Started', 'ai-search' ); ?></a>
    </div>
</div>
