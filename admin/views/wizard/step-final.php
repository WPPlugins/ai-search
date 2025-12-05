<?php
/**
 * Setup Wizard - Final Configuration Step
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Carry forward provider selection
$provider = isset( $_POST['provider'] ) ? sanitize_text_field( $_POST['provider'] ) : 'ai_service';
$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( $_POST['api_key'] ) : '';
?>

<div class="ai-search-wizard-content">
    <h2>Final Configuration</h2>
    <p>Set your search preferences and complete the setup:</p>

    <form method="post" action="<?php echo admin_url( 'admin-post.php?action=ai_search_complete_setup' ); ?>">
        <?php wp_nonce_field( 'ai_search_complete_setup' ); ?>

        <input type="hidden" name="provider" value="<?php echo esc_attr( $provider ); ?>">
        <input type="hidden" name="api_key" value="<?php echo esc_attr( $api_key ); ?>">

        <div style="margin: 20px 0;">
            <label><strong>Search Similarity Threshold:</strong></label><br>
            <input type="range" name="similarity_threshold" min="0.5" max="1" step="0.001" value="0.650" oninput="this.nextElementSibling.value = Number(this.value).toFixed(3)">
            <output>0.650</output>
            <p><em>Higher values = more precise results. 0.650 is a good starting point.</em></p>
        </div>

        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
        <div style="margin: 20px 0;">
            <label>
                <input type="checkbox" name="enable_woocommerce" value="1" checked> 
                <strong>Enable WooCommerce Integration</strong>
            </label>
            <p><em>Include product descriptions, categories, and attributes in search.</em></p>
        </div>
        <?php endif; ?>

        <div style="margin: 20px 0;">
            <label>
                <input type="checkbox" name="generate_initial_embeddings" value="1"> 
                <strong>Generate embeddings for existing content</strong>
            </label>
            <p><em>This will generate embeddings for up to 50 of your most recent posts. You can generate more later.</em></p>
        </div>

        <div class="ai-search-wizard-buttons">
            <a href="<?php echo admin_url( 'options-general.php?page=ai-search&setup=wizard&step=2' ); ?>" class="button">← Back</a>
            <input type="submit" class="button button-primary button-hero" value="Complete Setup">
            <style>.button-hero:before { content: url("<?php echo plugin_dir_url( dirname( dirname( __FILE__ ) ) ); ?>assets/icon.svg"); display: inline-block; width: 18px; height: 18px; vertical-align: middle; margin-right: 8px; }</style>
        </div>
    </form>
</div>