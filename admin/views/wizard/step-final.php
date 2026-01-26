<?php
/**
 * Setup Wizard - Final Configuration Step
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Carry forward provider selection and custom fields configuration
$provider = isset( $_POST['provider'] ) ? sanitize_text_field( $_POST['provider'] ) : 'ai_service';
$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( $_POST['api_key'] ) : '';
$post_types = isset( $_POST['post_types'] ) ? $_POST['post_types'] : [ 'post', 'page' ];
$woocommerce_fields = isset( $_POST['woocommerce_fields'] ) ? $_POST['woocommerce_fields'] : [];
?>

<div class="ai-search-wizard-content">
    <h2>Final Configuration</h2>
    <p>Set your search preferences and complete the setup:</p>

    <form method="post" action="<?php echo admin_url( 'admin-post.php?action=ai_search_complete_setup' ); ?>">
        <?php wp_nonce_field( 'ai_search_complete_setup' ); ?>

        <input type="hidden" name="provider" value="<?php echo esc_attr( $provider ); ?>">
        <input type="hidden" name="api_key" value="<?php echo esc_attr( $api_key ); ?>">

        <?php foreach ( $post_types as $post_type ) : ?>
        <input type="hidden" name="post_types[]" value="<?php echo esc_attr( $post_type ); ?>">
        <?php endforeach; ?>

        <?php foreach ( $woocommerce_fields as $field ) : ?>
        <input type="hidden" name="woocommerce_fields[]" value="<?php echo esc_attr( $field ); ?>">
        <?php endforeach; ?>

        <div style="margin: 20px 0;">
            <label><strong>Search Similarity Threshold:</strong></label>
            <?php
            // Preserve threshold if coming back from a later step, otherwise use saved option or default
            $current_value = isset( $_POST['similarity_threshold'] )
                ? floatval( $_POST['similarity_threshold'] )
                : get_option( 'ai_search_similarity_threshold', 0.65 );
            $context = 'wizard';
            include plugin_dir_path( dirname( __FILE__ ) ) . 'components/threshold-slider.php';
            ?>
        </div>


        <div style="margin: 20px 0;">
            <label>
                <input type="checkbox" name="generate_initial_embeddings" value="1"> 
                <strong>Generate embeddings for existing content</strong>
            </label>
            <p><em>This will generate embeddings for up to 50 of your most recent posts. You can generate more later.</em></p>
        </div>

        <div class="ai-search-wizard-buttons">
            <a href="<?php echo admin_url( 'options-general.php?page=ai-search&setup=wizard&step=3' ); ?>" class="button">← Back</a>
            <input type="submit" class="button button-primary button-hero" value="Complete Setup">
            <style>.button-hero:before { content: url("<?php echo AI_SEARCH_URL; ?>assets/icon.svg"); display: inline-block; width: 18px; height: 18px; vertical-align: middle; margin-right: 8px; }</style>
        </div>
    </form>
</div>