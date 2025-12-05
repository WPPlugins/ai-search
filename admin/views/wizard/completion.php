<?php
/**
 * Setup Wizard - Completion Page
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="wrap ai-search-wizard-success">
    <h1>
        <img src="<?php echo plugin_dir_url( dirname( dirname( __FILE__ ) ) ); ?>assets/icon.svg" style="width: 32px; height: 32px; vertical-align: middle; margin-right: 12px;">
        Setup Complete!
    </h1>
    
    <div class="notice notice-success">
        <h3>AI Search is now ready to use!</h3>
        <p>Your intelligent search system has been configured successfully. Here's what happens next:</p>
        <ul>
            <li>✅ AI Search Service is configured and ready</li>
            <li>✅ Default similarity threshold is set to 0.500</li>
            <li>🔄 Start generating embeddings for your content</li>
        </ul>
    </div>
    
    <div class="ai-search-next-steps">
        <h2>Next Steps:</h2>
        <div class="ai-search-steps-grid">
            
            <div class="ai-search-step-card">
                <h3>1. Generate Embeddings</h3>
                <p>Create AI embeddings for your existing content to make it searchable.</p>
                <a href="<?php echo admin_url( 'options-general.php?page=ai-search&tab=embeddings' ); ?>" class="button button-primary">Generate Embeddings</a>
            </div>

            <div class="ai-search-step-card">
                <h3>2. Configure Custom Fields</h3>
                <p>Select which custom fields to include in your search embeddings.</p>
                <a href="<?php echo admin_url( 'options-general.php?page=ai-search&tab=custom-fields' ); ?>" class="button button-secondary">Setup Custom Fields</a>
            </div>

            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <div class="ai-search-step-card">
                <h3>3. WooCommerce Settings</h3>
                <p>Configure product fields and attributes for enhanced product search.</p>
                <a href="<?php echo admin_url( 'options-general.php?page=ai-search&tab=woocommerce' ); ?>" class="button button-secondary">Setup WooCommerce</a>
            </div>
            <?php endif; ?>
            
        </div>
    </div>

    <style>
        .ai-search-wizard-success { max-width: 800px; }
        .ai-search-steps-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px; }
        .ai-search-step-card { padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #fff; }
        .ai-search-step-card h3 { margin-top: 0; color: #2271b1; }
        .ai-search-step-card p { margin-bottom: 15px; }
    </style>
</div>