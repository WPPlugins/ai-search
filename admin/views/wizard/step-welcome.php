<?php
/**
 * Setup Wizard - Welcome Step
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="ai-search-wizard-content">
    <div style="display: flex; align-items: center; margin-bottom: 15px;">
        <div style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
            <img src="<?php echo plugin_dir_url( dirname( dirname( __FILE__ ) ) ); ?>assets/icon.svg" style="width: 32px; height: 32px;">
        </div>
        <div>
            <h2 style="margin: 0; color: #2271b1; font-size: 18px;">Welcome to AI Search!</h2>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;">Transform your WordPress search with AI-powered intelligence</p>
        </div>
    </div>
    
    <p>Let's get you set up in just a few simple steps.</p>
    
    <div class="ai-search-feature-list">
        <div class="ai-search-feature">
            <strong>Smart Search</strong><br>
            AI understands context and meaning
        </div>
        <div class="ai-search-feature">
            <strong>Fast Setup</strong><br>
            Ready in minutes, not hours
        </div>
        <div class="ai-search-feature">
            <strong>Free Service</strong><br>
            Up to 10,000 embeddings included
        </div>
        <div class="ai-search-feature">
            <strong>WooCommerce Ready</strong><br>
            Enhanced product search
        </div>
    </div>

    <div class="ai-search-wizard-buttons">
        <a href="<?php echo admin_url( 'options-general.php?page=ai-search&setup=wizard&step=2' ); ?>" class="button button-primary button-hero">Get Started</a>
    </div>
</div>