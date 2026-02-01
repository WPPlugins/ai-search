<?php
/**
 * Reusable Hybrid Search Balance Slider Component
 *
 * @param bool $enabled Whether hybrid search is enabled
 * @param int $balance Current balance value (0-100, where 0 = 100% semantic, 100 = 100% keyword)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Default to 30 (70% semantic, 30% keyword) if not provided
$hybrid_enabled = isset( $enabled ) ? (bool) $enabled : false;
$hybrid_balance = isset( $balance ) ? intval( $balance ) : 30;
$semantic_weight = 100 - $hybrid_balance;
$keyword_weight = $hybrid_balance;
?>

<div class="ai-search-hybrid-component">
    <div class="ai-search-hybrid-toggle">
        <label for="hybrid_search_enabled">
            <input type="checkbox"
                   id="hybrid_search_enabled"
                   name="hybrid_search_enabled"
                   value="1"
                   <?php checked( $hybrid_enabled ); ?>
                   onchange="aiSearchToggleHybrid(this.checked)">
            <?php esc_html_e( 'Enable Hybrid Search', 'ai-search' ); ?>
        </label>
        <p class="description">
            <?php esc_html_e( 'Combines AI semantic understanding with traditional keyword matching for improved accuracy.', 'ai-search' ); ?>
        </p>
    </div>

    <div id="hybrid_settings" class="ai-search-hybrid-settings" style="<?php echo $hybrid_enabled ? '' : 'display: none;'; ?>">

        <!-- Two Column Layout -->
        <div class="ai-search-hybrid-columns">
            <!-- Left Column: AI Semantic -->
            <div class="ai-search-hybrid-column ai-search-hybrid-column-semantic">
                <div class="ai-search-hybrid-column-header">
                    <span class="ai-search-hybrid-column-icon">AI</span>
                    <span class="ai-search-hybrid-column-title"><?php esc_html_e( 'AI Semantic', 'ai-search' ); ?></span>
                </div>
                <div class="ai-search-hybrid-column-value">
                    <span id="semantic_weight_display" class="weight-value"><?php echo $semantic_weight; ?></span>
                    <span class="weight-percent">%</span>
                </div>
                <p class="ai-search-hybrid-column-desc"><?php esc_html_e( 'Understands meaning and context', 'ai-search' ); ?></p>
                <p class="ai-search-hybrid-column-example"><?php esc_html_e( '"couch" matches "sofa"', 'ai-search' ); ?></p>
            </div>

            <!-- Right Column: Keyword Match -->
            <div class="ai-search-hybrid-column ai-search-hybrid-column-keyword">
                <div class="ai-search-hybrid-column-header">
                    <span class="ai-search-hybrid-column-icon">Aa</span>
                    <span class="ai-search-hybrid-column-title"><?php esc_html_e( 'Keyword Match', 'ai-search' ); ?></span>
                </div>
                <div class="ai-search-hybrid-column-value">
                    <span id="keyword_weight_display" class="weight-value"><?php echo $keyword_weight; ?></span>
                    <span class="weight-percent">%</span>
                </div>
                <p class="ai-search-hybrid-column-desc"><?php esc_html_e( 'Boosts exact word matches', 'ai-search' ); ?></p>
                <p class="ai-search-hybrid-column-example"><?php esc_html_e( 'Title, content, categories', 'ai-search' ); ?></p>
            </div>
        </div>

        <!-- Slider -->
        <div class="ai-search-hybrid-slider-container">
            <input type="hidden" id="hybrid_balance" name="hybrid_balance" value="<?php echo esc_attr( $hybrid_balance ); ?>">
            <input type="range"
                   id="hybrid_balance_slider"
                   class="ai-search-hybrid-slider"
                   min="0"
                   max="100"
                   step="5"
                   value="<?php echo esc_attr( $hybrid_balance ); ?>"
                   oninput="aiSearchUpdateHybridBalance(this.value)">

            <div class="ai-search-hybrid-labels">
                <span><?php esc_html_e( '100% AI', 'ai-search' ); ?></span>
                <span class="recommended"><?php esc_html_e( '70/30 Recommended', 'ai-search' ); ?></span>
                <span><?php esc_html_e( '100% Keyword', 'ai-search' ); ?></span>
            </div>
        </div>

        <!-- Indicator -->
        <div id="hybrid_indicator" class="ai-search-hybrid-indicator">
            <div class="ai-search-hybrid-indicator-content">
                <span id="hybrid_indicator_icon" class="ai-search-hybrid-indicator-icon"><?php esc_html_e( 'BALANCED', 'ai-search' ); ?></span>
                <div>
                    <strong id="hybrid_indicator_label" class="ai-search-hybrid-indicator-label"><?php esc_html_e( 'Balanced Hybrid', 'ai-search' ); ?></strong>
                    <p id="hybrid_indicator_description" class="ai-search-hybrid-indicator-description"><?php esc_html_e( 'Recommended setting. AI understanding handles meaning while keywords boost exact matches.', 'ai-search' ); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function aiSearchToggleHybrid(enabled) {
    var settings = document.getElementById('hybrid_settings');
    if (settings) {
        settings.style.display = enabled ? 'block' : 'none';
    }
}

function aiSearchUpdateHybridBalance(value) {
    var balance = parseInt(value);
    var semantic = 100 - balance;
    var keyword = balance;

    document.getElementById('hybrid_balance').value = balance;
    document.getElementById('semantic_weight_display').textContent = semantic + '%';
    document.getElementById('keyword_weight_display').textContent = keyword + '%';

    // Update indicator
    aiSearchUpdateHybridIndicator(balance);
}

function aiSearchUpdateHybridIndicator(balance) {
    var icon = document.getElementById('hybrid_indicator_icon');
    var label = document.getElementById('hybrid_indicator_label');
    var description = document.getElementById('hybrid_indicator_description');
    var indicator = document.getElementById('hybrid_indicator');

    if (!icon || !label || !description || !indicator) return;

    if (balance <= 15) {
        icon.textContent = "<?php esc_html_e( 'AI ONLY', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Pure Semantic Search', 'ai-search' ); ?>";
        label.style.color = "#8b5cf6";
        description.textContent = "<?php esc_html_e( 'Relies entirely on AI understanding. Best for conceptual searches where exact words may vary.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#8b5cf6";
        indicator.style.background = "#f5f3ff";
    } else if (balance <= 40) {
        icon.textContent = "<?php esc_html_e( 'BALANCED', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Balanced Hybrid', 'ai-search' ); ?>";
        label.style.color = "#2271b1";
        description.textContent = "<?php esc_html_e( 'Recommended setting. AI understanding handles meaning while keywords boost exact matches.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#2271b1";
        indicator.style.background = "#f0f6fc";
    } else if (balance <= 60) {
        icon.textContent = "<?php esc_html_e( 'MIXED', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Equal Weight', 'ai-search' ); ?>";
        label.style.color = "#dba617";
        description.textContent = "<?php esc_html_e( 'Equal emphasis on AI and keywords. Good when both meaning and exact terms matter equally.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#dba617";
        indicator.style.background = "#fffbf0";
    } else if (balance <= 85) {
        icon.textContent = "<?php esc_html_e( 'KEYWORD+', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Keyword Focused', 'ai-search' ); ?>";
        label.style.color = "#00a32a";
        description.textContent = "<?php esc_html_e( 'Prioritizes exact keyword matches with some AI assistance. Good for technical or product searches.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#00a32a";
        indicator.style.background = "#f0fdf4";
    } else {
        icon.textContent = "<?php esc_html_e( 'KEYWORD', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Pure Keyword Match', 'ai-search' ); ?>";
        label.style.color = "#d63638";
        description.textContent = "<?php esc_html_e( 'Relies mainly on keyword matching. Best when users search for exact product names or codes.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#d63638";
        indicator.style.background = "#fff5f5";
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    var balanceInput = document.getElementById('hybrid_balance');
    if (balanceInput) {
        aiSearchUpdateHybridIndicator(parseInt(balanceInput.value));
    }
});
</script>

<style>
.ai-search-hybrid-component {
    margin: 0;
    padding: 0;
}

.ai-search-hybrid-toggle {
    margin-bottom: 15px;
}

.ai-search-hybrid-toggle label {
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
}

.ai-search-hybrid-toggle input[type="checkbox"] {
    margin-right: 8px;
}

.ai-search-hybrid-toggle .description {
    margin: 8px 0 0 24px;
    color: #666;
}

.ai-search-hybrid-settings {
    margin-top: 15px;
}

/* Two Column Layout */
.ai-search-hybrid-columns {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 25px;
}

.ai-search-hybrid-column {
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    transition: all 0.3s ease;
}

.ai-search-hybrid-column-semantic {
    background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
    border: 2px solid #8b5cf6;
}

.ai-search-hybrid-column-keyword {
    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
    border: 2px solid #00a32a;
}

.ai-search-hybrid-column-header {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-bottom: 12px;
}

.ai-search-hybrid-column-icon {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 12px;
    color: white;
}

.ai-search-hybrid-column-semantic .ai-search-hybrid-column-icon {
    background: #8b5cf6;
}

.ai-search-hybrid-column-keyword .ai-search-hybrid-column-icon {
    background: #00a32a;
}

.ai-search-hybrid-column-title {
    font-weight: 600;
    font-size: 14px;
    color: #333;
}

.ai-search-hybrid-column-value {
    display: flex;
    align-items: baseline;
    justify-content: center;
    margin-bottom: 10px;
}

.ai-search-hybrid-column-value .weight-value {
    font-size: 48px;
    font-weight: 700;
    line-height: 1;
}

.ai-search-hybrid-column-value .weight-percent {
    font-size: 24px;
    font-weight: 600;
    margin-left: 2px;
}

.ai-search-hybrid-column-semantic .ai-search-hybrid-column-value {
    color: #8b5cf6;
}

.ai-search-hybrid-column-keyword .ai-search-hybrid-column-value {
    color: #00a32a;
}

.ai-search-hybrid-column-desc {
    font-size: 13px;
    color: #555;
    margin: 0 0 6px 0;
}

.ai-search-hybrid-column-example {
    font-size: 11px;
    color: #888;
    margin: 0;
    font-style: italic;
}

/* Slider Container */
.ai-search-hybrid-slider-container {
    margin-bottom: 20px;
}

.ai-search-hybrid-slider {
    width: 100%;
    margin: 10px 0;
    height: 10px;
    -webkit-appearance: none;
    background: linear-gradient(to right, #8b5cf6 0%, #2271b1 30%, #dba617 50%, #00a32a 70%, #d63638 100%);
    border-radius: 5px;
    outline: none;
}

.ai-search-hybrid-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    width: 24px;
    height: 24px;
    background: #fff;
    border: 3px solid #2271b1;
    border-radius: 50%;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.25);
    transition: transform 0.15s ease;
}

.ai-search-hybrid-slider::-webkit-slider-thumb:hover {
    transform: scale(1.1);
}

.ai-search-hybrid-slider::-moz-range-thumb {
    width: 24px;
    height: 24px;
    background: #fff;
    border: 3px solid #2271b1;
    border-radius: 50%;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.25);
}

.ai-search-hybrid-labels {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    color: #666;
    margin-top: 5px;
}

.ai-search-hybrid-labels .recommended {
    color: #2271b1;
    font-weight: 600;
}

.ai-search-hybrid-indicator {
    padding: 15px;
    border-left: 4px solid #2271b1;
    background: #f0f6fc;
    border-radius: 4px;
    margin: 15px 0;
}

.ai-search-hybrid-indicator-content {
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.ai-search-hybrid-indicator-icon {
    background: #2271b1;
    color: white;
    padding: 4px 10px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.5px;
    flex-shrink: 0;
}

.ai-search-hybrid-indicator-label {
    font-size: 14px;
    color: #2271b1;
    margin: 0 0 5px 0;
}

.ai-search-hybrid-indicator-description {
    margin: 0;
    font-size: 13px;
    color: #495057;
    line-height: 1.5;
}

</style>
