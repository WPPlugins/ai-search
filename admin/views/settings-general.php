<?php
/**
 * General Settings Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Get current settings
$provider = get_option( 'ai_search_provider', 'ai_service' );
$api_key = get_option( 'ai_search_api_key', '' );
$service_token = get_option( 'ai_search_service_token', '' );
$similarity_threshold = get_option( 'ai_search_similarity_threshold', 0.5 );
$badge_public = get_option( 'ai_search_badge_public', false );

// Handle connection check messages
if ( isset( $_GET['token_validation'] ) ) {
    $validation_status = sanitize_text_field( $_GET['token_validation'] );

    if ( $validation_status === 'success' ) {
        $validation_data = get_transient( 'ai_search_validation_data' );
        if ( $validation_data ) {
            echo '<div class="notice notice-success"><p><strong>' . esc_html__( 'Connection successful!', 'ai-search' ) . '</strong> ' . esc_html__( 'AI Search Service is working correctly.', 'ai-search' ) . '</p>';
            if ( isset( $validation_data['client'] ) ) {
                $client = $validation_data['client'];
                $used_total = intval( $client['used_total'] ?? 0 );
                $total_limit = intval( $client['total_limit'] ?? 10000 );
                $remaining = $total_limit - $used_total;
                echo '<p>' . sprintf( esc_html__( 'Embeddings used: %1$s / %2$s (%3$s remaining)', 'ai-search' ), '<strong>' . esc_html( number_format( $used_total ) ) . '</strong>', esc_html( number_format( $total_limit ) ), esc_html( number_format( $remaining ) ) ) . '</p>';
            }
            echo '</div>';
            delete_transient( 'ai_search_validation_data' );
        }
    } elseif ( $validation_status === 'invalid' ) {
        $error_data = get_transient( 'ai_search_validation_error' );
        echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Connection failed!', 'ai-search' ) . '</strong></p>';
        if ( $error_data && isset( $error_data['details'] ) ) {
            echo '<p>' . esc_html( $error_data['details'] ) . '</p>';
        }
        echo '</div>';
        delete_transient( 'ai_search_validation_error' );
    } elseif ( $validation_status === 'error' ) {
        echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Connection failed!', 'ai-search' ) . '</strong> ' . esc_html__( 'Unable to reach AI Search Service. Please try again later.', 'ai-search' ) . '</p></div>';
    } elseif ( $validation_status === 'no_token' ) {
        echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Not registered.', 'ai-search' ) . '</strong> ' . esc_html__( 'Please save your settings to register with the AI Search Service.', 'ai-search' ) . '</p></div>';
    }
}

// Handle form submission
if ( isset( $_POST['provider'], $_POST['api_key'], $_POST['similarity_threshold'] ) ) {
    check_admin_referer( 'ai_search_save_settings' );
    
    $new_provider = sanitize_text_field( $_POST['provider'] );
    $current_provider = get_option( 'ai_search_provider', '' );
    
    // Save the basic settings
    update_option( 'ai_search_provider', $new_provider );
    update_option( 'ai_search_api_key', sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) );
    update_option( 'ai_search_similarity_threshold', floatval( $_POST['similarity_threshold'] ) );
    
    // Save badge public visibility option
    update_option( 'ai_search_badge_public', isset( $_POST['badge_public'] ) && $_POST['badge_public'] === '1' );
    
    // Handle AI service registration
    $service_client = new AI_Search_Service();
    if ( $new_provider === 'ai_service' && empty( get_option( 'ai_search_service_token', '' ) ) ) {
        $service_token = $service_client->register_origin();
        if ( $service_token ) {
            update_option( 'ai_search_service_token', $service_token );
            echo '<div class="updated"><p>' . esc_html__( 'Settings saved successfully! AI Search Service registered.', 'ai-search' ) . '</p></div>';
        } else {
            update_option( 'ai_search_provider', $current_provider );
            echo '<div class="error"><p><strong>' . esc_html__( 'AI Search Service is temporarily unavailable.', 'ai-search' ) . '</strong> ' . esc_html__( 'Please try again later or use your own OpenAI API key instead.', 'ai-search' ) . '</p></div>';
        }
    } else {
        echo '<div class="updated"><p>' . esc_html__( 'Settings saved successfully!', 'ai-search' ) . '</p></div>';
    }
}
?>

<form method="post" action="">
    <?php wp_nonce_field( 'ai_search_save_settings' ); ?>

    <label for="provider"><strong><?php esc_html_e( 'AI Provider:', 'ai-search' ); ?></strong></label><br>
    <select id="provider" name="provider" onchange="aiSearchToggleApiKey()">
        <option value="ai_service"<?php selected( $provider, 'ai_service' ); ?>><?php esc_html_e( 'AI Search Service (Free up to 10,000 embeddings/site)', 'ai-search' ); ?></option>
        <option value="openai"<?php selected( $provider, 'openai' ); ?>><?php esc_html_e( 'Use your own OpenAI API Key', 'ai-search' ); ?></option>
    </select>
    <p><em><?php esc_html_e( 'Choose between using our external service (no API key needed) or managing embeddings yourself with an OpenAI key. No personal data is stored or used for other purposes.', 'ai-search' ); ?></em></p>

    <br/><br/>

    <div id="openai-key-container" style="display: <?php echo ( $provider === 'openai' ? 'block' : 'none' ); ?>;">
        <label for="api_key"><?php esc_html_e( 'OpenAI API Key:', 'ai-search' ); ?></label><br>
        <input type="text" id="api_key" name="api_key" value="<?php echo esc_attr( $api_key ); ?>" style="width: 100%; max-width: 400px;" />
    </div>

    <div id="service-token-container" style="display: <?php echo ( $provider === 'ai_service' ? 'block' : 'none' ); ?>;">
        <?php if ( ! empty( $service_token ) ) : ?>
        <div class="ai-search-connection-status" style="background: #f0f6fc; padding: 15px; border-radius: 4px; border-left: 4px solid #2271b1;">
            <p style="margin: 0 0 10px 0;"><strong><?php esc_html_e( 'Status:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Registered with AI Search Service', 'ai-search' ); ?></p>
            <button type="button" id="check-connection-btn" class="button button-secondary"><?php esc_html_e( 'Check Connection', 'ai-search' ); ?></button>
            <span id="connection-spinner" style="display: none; margin-left: 10px;"><?php esc_html_e( 'Checking...', 'ai-search' ); ?></span>
        </div>
        <?php else : ?>
        <div class="ai-search-connection-status" style="background: #fff3cd; padding: 15px; border-radius: 4px; border-left: 4px solid #856404;">
            <p style="margin: 0;"><strong><?php esc_html_e( 'Status:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Not registered. Save settings to register automatically.', 'ai-search' ); ?></p>
        </div>
        <?php endif; ?>
    </div>

    <br/><br/>

    <label for="badge_public">
        <input type="checkbox" id="badge_public" name="badge_public" value="1" <?php checked( $badge_public, true ); ?> />
        <strong><?php esc_html_e( 'Display AI Search badge on frontend search results', 'ai-search' ); ?></strong>
    </label>
    <p><em><?php esc_html_e( 'Shows a visual badge on search results to indicate they were found using AI-powered semantic search. When enabled, all website visitors will see the badge. When disabled (default), only logged-in editors and administrators can see it - useful for testing before making it public.', 'ai-search' ); ?></em></p>

    <br/><br/>

    <!-- Similarity Threshold - Prominent Visual Section -->
    <div class="ai-search-threshold-container">
        <div class="ai-search-threshold-header">
            <div class="ai-search-threshold-icon">
                <img src="<?php echo AI_SEARCH_URL; ?>assets/icon.svg" alt="<?php esc_attr_e( 'AI Search', 'ai-search' ); ?>">
            </div>
            <div>
                <h2 class="ai-search-threshold-title"><?php esc_html_e( 'Similarity Threshold', 'ai-search' ); ?></h2>
                <p class="ai-search-threshold-subtitle"><?php esc_html_e( 'The most important setting - controls search accuracy', 'ai-search' ); ?></p>
            </div>
        </div>

        <div class="ai-search-threshold-content">
            <div class="ai-search-threshold-value-row">
                <label for="similarity_threshold"><?php esc_html_e( 'Current Value:', 'ai-search' ); ?></label>
                <div class="ai-search-threshold-value-display">
                    <output id="threshold_output"><?php echo round( $similarity_threshold * 100 ); ?>%</output>
                </div>
            </div>

            <input type="hidden" id="similarity_threshold" name="similarity_threshold" value="<?php echo esc_attr( $similarity_threshold ); ?>">
            <input type="range" id="similarity_threshold_display" class="ai-search-threshold-slider" min="20" max="100" step="1" value="<?php echo esc_attr( round( $similarity_threshold * 100 ) ); ?>"
                   oninput="var decimal = Number(this.value) / 100; document.getElementById('similarity_threshold').value = decimal.toFixed(3); document.getElementById('threshold_output').textContent = this.value + '%'; updateThresholdDemo(decimal); updateThresholdIndicator(decimal)">

            <div class="ai-search-threshold-labels">
                <span><?php esc_html_e( '20% - More Results', 'ai-search' ); ?></span>
                <span class="recommended"><?php esc_html_e( '30-50% Recommended', 'ai-search' ); ?></span>
                <span><?php esc_html_e( '100% - Exact Match', 'ai-search' ); ?></span>
            </div>

            <div id="threshold_indicator" class="ai-search-threshold-indicator">
                <div class="ai-search-threshold-indicator-content">
                    <span id="indicator_icon" class="ai-search-threshold-indicator-icon"><?php esc_html_e( 'BALANCED', 'ai-search' ); ?></span>
                    <div>
                        <strong id="indicator_label" class="ai-search-threshold-indicator-label"><?php esc_html_e( 'Balanced Search', 'ai-search' ); ?></strong>
                        <p id="indicator_description" class="ai-search-threshold-indicator-description"><?php esc_html_e( 'Good balance between precision and coverage - finds relevant results without being too strict.', 'ai-search' ); ?></p>
                    </div>
                </div>
            </div>

            <div class="ai-search-threshold-info">
                <p>
                    <strong><?php esc_html_e( 'How it works:', 'ai-search' ); ?></strong> <?php esc_html_e( 'This threshold defines the minimum similarity score (0-1) required for a post to appear in search results. Higher values mean stricter matching and more precise results. Lower values return more results but may include less relevant matches.', 'ai-search' ); ?>
                </p>
            </div>
        </div>
    </div>

    <br/><br/>

    <!-- Interactive threshold demonstration -->
    <div class="ai-search-threshold-demo">
        <div class="ai-search-demo-header">
            <div class="ai-search-demo-icon">
                <img src="<?php echo AI_SEARCH_URL; ?>assets/icon.svg" alt="<?php esc_attr_e( 'AI Search', 'ai-search' ); ?>">
            </div>
            <div>
                <h4 class="ai-search-demo-title"><?php esc_html_e( 'Interactive Demo: Threshold Impact', 'ai-search' ); ?></h4>
                <p class="ai-search-demo-subtitle"><?php esc_html_e( 'See how threshold changes affect search results in real-time', 'ai-search' ); ?></p>
            </div>
        </div>

        <div class="ai-search-demo-query">
            <div class="ai-search-demo-query-header">
                <span class="ai-search-demo-query-badge"><?php esc_html_e( 'SEARCH', 'ai-search' ); ?></span>
                <span class="ai-search-demo-query-text"><?php esc_html_e( '"I want something to use in the summer"', 'ai-search' ); ?></span>
            </div>
            <p><?php esc_html_e( 'This query will match products based on summer-related keywords and context', 'ai-search' ); ?></p>
        </div>

        <div id="demo-results" style="margin-top: 15px;"></div>
    </div>

    <br/><br/>
    <input type="submit" class="button-primary" value="<?php esc_attr_e( 'Save Settings', 'ai-search' ); ?>" />
</form>

<script>
function aiSearchToggleApiKey() {
    var provider = document.getElementById("provider").value;
    document.getElementById("openai-key-container").style.display = (provider === "openai") ? "block" : "none";
    document.getElementById("service-token-container").style.display = (provider === "ai_service") ? "block" : "none";
}

function updateThresholdIndicator(threshold) {
    var thresholdValue = parseFloat(threshold);
    var icon = document.getElementById("indicator_icon");
    var label = document.getElementById("indicator_label");
    var description = document.getElementById("indicator_description");
    var indicator = document.getElementById("threshold_indicator");

    if (thresholdValue < 0.3) {
        icon.textContent = "BROAD";
        label.textContent = "Very Broad Search";
        label.style.color = "#d63638";
        description.textContent = "Returns many results but may include less relevant matches. Good for discovery but can be noisy.";
        indicator.style.borderLeftColor = "#d63638";
        indicator.style.background = "#fff5f5";
    } else if (thresholdValue < 0.5) {
        icon.textContent = "BALANCED";
        label.textContent = "Balanced Search";
        label.style.color = "#2271b1";
        description.textContent = "Good balance between precision and coverage - finds relevant results without being too strict.";
        indicator.style.borderLeftColor = "#2271b1";
        indicator.style.background = "#f0f6fc";
    } else if (thresholdValue < 0.7) {
        icon.textContent = "PRECISE";
        label.textContent = "Precise Search";
        label.style.color = "#dba617";
        description.textContent = "Returns more targeted results with higher relevance. May miss some edge cases.";
        indicator.style.borderLeftColor = "#dba617";
        indicator.style.background = "#fffbf0";
    } else {
        icon.textContent = "STRICT";
        label.textContent = "Very Strict Matching";
        label.style.color = "#00a32a";
        description.textContent = "Only shows highly relevant results. May return fewer matches but with maximum precision.";
        indicator.style.borderLeftColor = "#00a32a";
        indicator.style.background = "#f0fdf4";
    }
}

// Sample clothing store products with simulated similarity scores for "I want something to use in the summer"
var demoProducts = [
    { name: "Lightweight Cotton T-Shirt", category: "Tops", description: "Breathable cotton tee perfect for hot summer days", similarity: 0.92 },
    { name: "Linen Beach Shorts", category: "Bottoms", description: "Comfortable linen shorts ideal for summer beach activities", similarity: 0.89 },
    { name: "Sun Hat with UV Protection", category: "Accessories", description: "Wide-brim hat to protect from summer sun rays", similarity: 0.87 },
    { name: "Floral Summer Dress", category: "Dresses", description: "Light and airy dress perfect for summer parties", similarity: 0.85 },
    { name: "Sandals for Beach Walking", category: "Footwear", description: "Comfortable sandals great for summer walks", similarity: 0.82 },
    { name: "Swimwear Bikini Set", category: "Swimwear", description: "Stylish bikini for summer swimming and sunbathing", similarity: 0.80 },
    { name: "Cooling Sports Shirt", category: "Sportswear", description: "Moisture-wicking shirt for summer workouts", similarity: 0.78 },
    { name: "Denim Jacket", category: "Outerwear", description: "Classic denim jacket for casual outings", similarity: 0.65 },
    { name: "Wool Winter Coat", category: "Outerwear", description: "Warm coat designed for cold winter weather", similarity: 0.45 },
    { name: "Heavy Winter Boots", category: "Footwear", description: "Insulated boots for snow and cold conditions", similarity: 0.42 },
    { name: "Thermal Underwear", category: "Underwear", description: "Heat-retaining underwear for cold temperatures", similarity: 0.38 }
];

function updateThresholdDemo(threshold) {
    var resultsContainer = document.getElementById("demo-results");
    var thresholdValue = parseFloat(threshold);
    
    // Filter products based on threshold
    var filteredProducts = demoProducts.filter(function(product) {
        return product.similarity >= thresholdValue;
    });
    
    // Header with threshold indicator
    var html = "<div style=\"background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);\">";
    html += "<div style=\"display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f1f1f1;\">";
    html += "<h5 style=\"margin: 0; color: #2271b1; font-size: 16px;\"> Search Results</h5>";
    
    // Threshold indicator
    var thresholdColor = thresholdValue >= 0.8 ? "#00a32a" : thresholdValue >= 0.6 ? "#dba617" : "#d63638";
    var thresholdLabel = thresholdValue >= 0.8 ? "HIGH PRECISION" : thresholdValue >= 0.6 ? "BALANCED" : "LOW PRECISION";
    html += "<div style=\"display: flex; align-items: center;\">";
    html += "<span style=\"background: " + thresholdColor + "; color: white; padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; margin-right: 10px;\">" + thresholdLabel + "</span>";
    html += "<span style=\"font-weight: bold; color: #333;\">Threshold: " + thresholdValue.toFixed(3) + "</span>";
    html += "</div>";
    html += "</div>";
    
    if (filteredProducts.length === 0) {
        html += "<div style=\"text-align: center; padding: 40px; background: #fff2f2; border: 2px dashed #d63638; border-radius: 8px;\">";
        html += "<div style=\"font-size: 24px; font-weight: bold; color: #d63638; margin-bottom: 10px;\">NO RESULTS</div>";
        html += "<h4 style=\"color: #d63638; margin: 0;\">No Results Found</h4>";
        html += "<p style=\"color: #666; margin: 5px 0 0 0;\">Threshold too high! Try lowering it to see more results.</p>";
        html += "</div>";
    } else {
        // Results grid
        html += "<div style=\"display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; margin-bottom: 20px;\">";
        filteredProducts.forEach(function(product) {
            var scoreColor = product.similarity >= 0.8 ? "#00a32a" : product.similarity >= 0.7 ? "#dba617" : "#d63638";
            var scoreBg = product.similarity >= 0.8 ? "#e8f5e8" : product.similarity >= 0.7 ? "#fff8e1" : "#ffebee";

            html += "<div style=\"padding: 15px; border: 1px solid #e1e1e1; border-radius: 8px; background: white; transition: all 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-left: 4px solid " + scoreColor + ";\">";
            html += "<div style=\"display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;\">";
            html += "<h6 style=\"margin: 0; color: #333; font-size: 14px; font-weight: bold; line-height: 1.3;\">" + product.name + "</h6>";
            html += "<span style=\"background: " + scoreBg + "; color: " + scoreColor + "; padding: 2px 6px; border-radius: 12px; font-size: 10px; font-weight: bold; white-space: nowrap; margin-left: 8px;\">" + (product.similarity * 100).toFixed(0) + "%</span>";
            html += "</div>";
            html += "<div style=\"display: inline-block; background: #f8f9fa; color: #666; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-bottom: 8px;\">" + product.category + "</div>";
            html += "<p style=\"margin: 0; color: #555; font-size: 12px; line-height: 1.4;\">" + product.description + "</p>";
            html += "</div>";
        });
        html += "</div>";
        
        // Results summary
        var resultCount = filteredProducts.length;
        var totalCount = demoProducts.length;
        html += "<div style=\"background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #2271b1;\">";
        html += "<div style=\"display: flex; justify-content: space-between; align-items: center;\">";
        html += "<div>";
        html += "<strong style=\"color: #2271b1;\">Found " + resultCount + " of " + totalCount + " products</strong><br>";
        if (thresholdValue < 0.6) {
            html += "<span style=\"color: #d63638; font-size: 12px;\">WARNING: Low threshold - may include irrelevant results</span>";
        } else if (thresholdValue > 0.85) {
            html += "<span style=\"color: #dba617; font-size: 12px;\">INFO: High precision - very specific results only</span>";
        } else {
            html += "<span style=\"color: #00a32a; font-size: 12px;\">OPTIMAL: Balance of precision and coverage</span>";
        }
        html += "</div>";
        
        // Performance indicator
        var performance = (resultCount / totalCount * 100);
        var perfColor = performance > 60 ? "#d63638" : performance > 30 ? "#dba617" : "#00a32a";
        html += "<div style=\"text-align: center;\">";
        html += "<div style=\"font-size: 24px; color: " + perfColor + ";\">" + Math.round(performance) + "%</div>";
        html += "<div style=\"font-size: 10px; color: #666;\">RECALL RATE</div>";
        html += "</div>";
        html += "</div>";
        html += "</div>";
    }
    
    html += "</div>";
    resultsContainer.innerHTML = html;
}

document.addEventListener("DOMContentLoaded", function() {
    // Initialize demo with current threshold
    var thresholdInput = document.getElementById("similarity_threshold");
    if (thresholdInput) {
        var decimalValue = parseFloat(thresholdInput.value);
        updateThresholdDemo(decimalValue);
        updateThresholdIndicator(decimalValue);
    }
    
    var checkConnectionBtn = document.getElementById("check-connection-btn");
    if (checkConnectionBtn) {
        checkConnectionBtn.addEventListener("click", function() {
            var spinner = document.getElementById("connection-spinner");
            checkConnectionBtn.disabled = true;
            spinner.style.display = "inline";

            // Create a form and submit it
            var form = document.createElement("form");
            form.method = "POST";
            form.action = "<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_validate_token' ) ); ?>";

            var nonceField = document.createElement("input");
            nonceField.type = "hidden";
            nonceField.name = "_wpnonce";
            nonceField.value = "<?php echo wp_create_nonce( 'ai_search_validate_token' ); ?>";

            form.appendChild(nonceField);
            document.body.appendChild(form);
            form.submit();
        });
    }
});
</script>