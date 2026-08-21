<?php
/**
 * Search Configuration Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Get current settings
$similarity_threshold = get_option( 'ai_search_similarity_threshold', 0.30 );
$hybrid_enabled = get_option( 'ai_search_hybrid_enabled', false );
$hybrid_balance = get_option( 'ai_search_hybrid_balance', 30 );
$term_weight    = (int) get_option( 'ai_search_term_weight', 20 );

// Handle form submission
if ( isset( $_POST['similarity_threshold'] ) ) {
    check_admin_referer( 'ai_search_save_search_config' );

    update_option( 'ai_search_similarity_threshold', floatval( $_POST['similarity_threshold'] ) );
    update_option( 'ai_search_hybrid_enabled', isset( $_POST['hybrid_search_enabled'] ) && $_POST['hybrid_search_enabled'] === '1' );
    update_option( 'ai_search_hybrid_balance', isset( $_POST['hybrid_balance'] ) ? intval( $_POST['hybrid_balance'] ) : 30 );

    $new_term_weight = isset( $_POST['term_weight'] ) ? intval( $_POST['term_weight'] ) : 20;
    $new_term_weight = max( 0, min( 50, $new_term_weight ) );
    update_option( 'ai_search_term_weight', $new_term_weight );

    echo '<div class="updated"><p>' . esc_html__( 'Search configuration saved successfully!', 'ai-search' ) . '</p></div>';

    // Reload settings
    $similarity_threshold = get_option( 'ai_search_similarity_threshold', 0.30 );
    $hybrid_enabled = get_option( 'ai_search_hybrid_enabled', false );
    $hybrid_balance = get_option( 'ai_search_hybrid_balance', 30 );
    $term_weight    = (int) get_option( 'ai_search_term_weight', 20 );
}
?>

<form method="post" action="">
    <?php wp_nonce_field( 'ai_search_save_search_config' ); ?>

    <!-- Search Configuration - Prominent Visual Section -->
    <div class="ai-search-threshold-container">
        <div class="ai-search-threshold-header">
            <div class="ai-search-threshold-icon">
                <img src="<?php echo AI_SEARCH_URL; ?>assets/icon.svg" alt="<?php esc_attr_e( 'AI Search', 'ai-search' ); ?>">
            </div>
            <div>
                <h2 class="ai-search-threshold-title"><?php esc_html_e( 'Search Configuration', 'ai-search' ); ?></h2>
                <p class="ai-search-threshold-subtitle"><?php esc_html_e( 'Fine-tune your search accuracy and behavior', 'ai-search' ); ?></p>
            </div>
        </div>

        <div class="ai-search-threshold-content">
            <!-- Similarity Threshold Section -->
            <h3 style="margin: 0 0 5px 0; font-size: 16px; color: #1d2327;"><?php esc_html_e( 'Similarity Threshold', 'ai-search' ); ?></h3>
            <p style="margin: 0 0 15px 0; color: #666; font-size: 13px;"><?php esc_html_e( 'Controls how closely results must match your search query', 'ai-search' ); ?></p>

            <?php
            $current_value = $similarity_threshold;
            $context = 'settings';
            include plugin_dir_path( __FILE__ ) . 'components/threshold-slider.php';
            ?>

            <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">

            <!-- Hybrid Search Section -->
            <h3 style="margin: 0 0 5px 0; font-size: 16px; color: #1d2327;"><?php esc_html_e( 'Hybrid Search', 'ai-search' ); ?></h3>
            <p style="margin: 0 0 15px 0; color: #666; font-size: 13px;"><?php esc_html_e( 'Combine AI semantic search with keyword matching for better results', 'ai-search' ); ?></p>

            <?php
            $enabled = $hybrid_enabled;
            $balance = $hybrid_balance;
            include plugin_dir_path( __FILE__ ) . 'components/hybrid-balance-slider.php';
            ?>

            <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">

            <!-- Term Embeddings Boost (v1.26.0) -->
            <h3 style="margin: 0 0 5px 0; font-size: 16px; color: #1d2327;"><?php esc_html_e( 'Term Embeddings Boost', 'ai-search' ); ?></h3>
            <p style="margin: 0 0 15px 0; color: #666; font-size: 13px;">
                <?php esc_html_e( 'How much should matching taxonomy terms boost a post\'s score? Higher = tag matches have more influence.', 'ai-search' ); ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&tab=term-embeddings' ) ); ?>">
                    <?php esc_html_e( 'Manage which taxonomies are indexed →', 'ai-search' ); ?>
                </a>
            </p>

            <div class="ai-search-term-weight-component">
                <div class="ai-search-term-weight-display">
                    <span class="ai-search-term-weight-label"><?php esc_html_e( 'Boost weight', 'ai-search' ); ?></span>
                    <span class="ai-search-term-weight-value-wrapper">
                        <span id="term_weight_display"><?php echo (int) $term_weight; ?></span><span>%</span>
                    </span>
                </div>

                <input type="range"
                       id="term_weight"
                       name="term_weight"
                       class="ai-search-term-weight-slider"
                       min="0"
                       max="50"
                       step="5"
                       value="<?php echo esc_attr( $term_weight ); ?>"
                       oninput="document.getElementById('term_weight_display').textContent = this.value;">

                <div class="ai-search-term-weight-labels">
                    <span><?php esc_html_e( '0% — Off', 'ai-search' ); ?></span>
                    <span class="recommended"><?php esc_html_e( '20% Recommended', 'ai-search' ); ?></span>
                    <span><?php esc_html_e( '50% — Strong', 'ai-search' ); ?></span>
                </div>

                <p class="description" style="margin-top: 10px;">
                    <?php esc_html_e( 'At 0%, term embeddings have no effect on ranking. At 50%, a perfect tag match adds 0.5 to the post\'s score (clamped at 1.0).', 'ai-search' ); ?>
                </p>
            </div>

            <style>
            .ai-search-term-weight-component {
                margin: 10px 0;
            }
            .ai-search-term-weight-display {
                display: flex;
                justify-content: space-between;
                align-items: baseline;
                margin-bottom: 10px;
            }
            .ai-search-term-weight-label {
                font-weight: 600;
                color: #333;
                font-size: 14px;
            }
            .ai-search-term-weight-value-wrapper {
                font-size: 28px;
                font-weight: 700;
                color: #2271b1;
            }
            .ai-search-term-weight-slider {
                width: 100%;
                height: 8px;
                -webkit-appearance: none;
                background: linear-gradient(to right, #ccc 0%, #2271b1 100%);
                border-radius: 5px;
                outline: none;
            }
            .ai-search-term-weight-slider::-webkit-slider-thumb {
                -webkit-appearance: none;
                width: 22px;
                height: 22px;
                background: #fff;
                border: 3px solid #2271b1;
                border-radius: 50%;
                cursor: pointer;
                box-shadow: 0 2px 6px rgba(0,0,0,0.25);
            }
            .ai-search-term-weight-slider::-moz-range-thumb {
                width: 22px;
                height: 22px;
                background: #fff;
                border: 3px solid #2271b1;
                border-radius: 50%;
                cursor: pointer;
            }
            .ai-search-term-weight-labels {
                display: flex;
                justify-content: space-between;
                font-size: 11px;
                color: #666;
                margin-top: 5px;
            }
            .ai-search-term-weight-labels .recommended {
                color: #2271b1;
                font-weight: 600;
            }
            </style>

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
    <input type="submit" class="button-primary" value="<?php esc_attr_e( 'Save Search Configuration', 'ai-search' ); ?>" />
</form>

<script>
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
    }
});
</script>
