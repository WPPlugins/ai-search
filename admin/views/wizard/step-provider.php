<?php
/**
 * Setup Wizard - Provider Selection Step
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="ai-search-wizard-content">
    <h2>Choose Your AI Provider</h2>
    <p>Select how you want to generate AI embeddings for your content:</p>

    <form method="post" action="<?php echo admin_url( 'options-general.php?page=ai-search&setup=wizard&step=3' ); ?>">
        <?php wp_nonce_field( 'ai_search_wizard_step2' ); ?>

        <div class="ai-search-provider-option selected" data-provider="ai_service">
            <label>
                <input type="radio" name="provider" value="ai_service" checked> 
                <strong>AI Search Service (Recommended)</strong>
            </label>
            <p>Free service with up to 10,000 embeddings per site. No API key required - we handle everything for you!</p>
            <ul style="margin: 10px 0 0 30px;">
                <li>✅ No setup required</li>
                <li>✅ Automatic registration</li>
                <li>✅ 10,000 free embeddings</li>
                <li>✅ Enterprise support available</li>
            </ul>
        </div>

        <div class="ai-search-provider-option" data-provider="openai">
            <label>
                <input type="radio" name="provider" value="openai"> 
                <strong>Your Own OpenAI API Key</strong>
            </label>
            <p>Use your own OpenAI account for unlimited embeddings (usage charges apply).</p>
            <div id="openai-key-input" style="display: none; margin-top: 15px;">
                <label>OpenAI API Key:</label><br>
                <input type="text" name="api_key" placeholder="sk-..." style="width: 100%; max-width: 400px; margin-top: 5px;">
            </div>
        </div>

        <div class="ai-search-wizard-buttons">
            <a href="<?php echo admin_url( 'options-general.php?page=ai-search&setup=wizard&step=1' ); ?>" class="button">← Back</a>
            <input type="submit" class="button button-primary" value="Continue →">
        </div>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    $(".ai-search-provider-option").on("click", function() {
        $(".ai-search-provider-option").removeClass("selected");
        $(this).addClass("selected");
        $(this).find("input[type=radio]").prop("checked", true);
        
        if ($(this).data("provider") === "openai") {
            $("#openai-key-input").slideDown();
        } else {
            $("#openai-key-input").slideUp();
        }
    });
});
</script>