<?php
/**
 * Reusable Similarity Threshold Slider Component
 *
 * @param float $current_value Current threshold value (0.1-1.0)
 * @param string $context 'wizard' or 'settings' - determines styling and features
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Default to 0.65 if not provided
$threshold_value = isset( $current_value ) ? floatval( $current_value ) : 0.65;
$threshold_percent = round( $threshold_value * 100 );
$context = isset( $context ) ? $context : 'settings';
?>

<div class="ai-search-threshold-slider-component">
    <?php if ( $context === 'settings' ) : ?>
        <div class="ai-search-threshold-value-row">
            <label for="similarity_threshold"><?php esc_html_e( 'Current Value:', 'ai-search' ); ?></label>
            <div class="ai-search-threshold-value-display">
                <output id="threshold_output"><?php echo $threshold_percent; ?>%</output>
            </div>
        </div>
    <?php endif; ?>

    <input type="hidden" id="similarity_threshold" name="similarity_threshold" value="<?php echo esc_attr( $threshold_value ); ?>">
    <input type="range"
           id="similarity_threshold_display"
           class="ai-search-threshold-slider"
           min="10"
           max="100"
           step="1"
           value="<?php echo esc_attr( $threshold_percent ); ?>"
           oninput="aiSearchUpdateThreshold(this.value)">

    <div class="ai-search-threshold-labels">
        <span><?php esc_html_e( '10% - Very Broad', 'ai-search' ); ?></span>
        <span class="recommended"><?php esc_html_e( '65% Recommended', 'ai-search' ); ?></span>
        <span><?php esc_html_e( '100% - Exact Match', 'ai-search' ); ?></span>
    </div>

    <?php if ( $context === 'wizard' ) : ?>
        <div class="ai-search-threshold-output">
            <output id="threshold_output"><?php echo number_format( $threshold_value, 2 ); ?></output>
        </div>
    <?php endif; ?>

    <div id="threshold_indicator" class="ai-search-threshold-indicator">
        <div class="ai-search-threshold-indicator-content">
            <span id="indicator_icon" class="ai-search-threshold-indicator-icon"><?php esc_html_e( 'BALANCED', 'ai-search' ); ?></span>
            <div>
                <strong id="indicator_label" class="ai-search-threshold-indicator-label"><?php esc_html_e( 'Balanced Search', 'ai-search' ); ?></strong>
                <p id="indicator_description" class="ai-search-threshold-indicator-description"><?php esc_html_e( 'Recommended setting. Good balance between precision and coverage - finds relevant results without being too strict.', 'ai-search' ); ?></p>
            </div>
        </div>
    </div>

    <div class="ai-search-threshold-info">
        <p>
            <strong><?php esc_html_e( 'Guidelines:', 'ai-search' ); ?></strong>
            <?php esc_html_e( '10-30% (Very Broad) | 30-60% (Broad) | 60-70% (Balanced) | 70-80% (Precise) | 80%+ (Very Strict)', 'ai-search' ); ?>
        </p>
        <p style="font-size: 12px; color: #666;">
            <?php esc_html_e( 'This threshold controls how closely results must match your search query. Higher values mean more precise results but fewer matches. Lower values return more results but may include less relevant content.', 'ai-search' ); ?>
        </p>
    </div>
</div>

<script>
function aiSearchUpdateThreshold(percentValue) {
    var decimal = Number(percentValue) / 100;
    document.getElementById('similarity_threshold').value = decimal.toFixed(2);
    document.getElementById('threshold_output').textContent = <?php echo $context === 'wizard' ? 'decimal.toFixed(2)' : "percentValue + '%'"; ?>;

    // Update indicator
    aiSearchUpdateThresholdIndicator(decimal);

    // Update demo if available (only in settings)
    if (typeof updateThresholdDemo === 'function') {
        updateThresholdDemo(decimal);
    }
}

function aiSearchUpdateThresholdIndicator(threshold) {
    var thresholdValue = parseFloat(threshold);
    var icon = document.getElementById("indicator_icon");
    var label = document.getElementById("indicator_label");
    var description = document.getElementById("indicator_description");
    var indicator = document.getElementById("threshold_indicator");

    if (!icon || !label || !description || !indicator) return;

    if (thresholdValue < 0.30) {
        icon.textContent = "<?php esc_html_e( 'VERY BROAD', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Very Broad Search', 'ai-search' ); ?>";
        label.style.color = "#8B0000";
        description.textContent = "<?php esc_html_e( 'Returns almost everything, even loosely related content. Useful when semantic scores are generally low.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#8B0000";
        indicator.style.background = "#fff0f0";
    } else if (thresholdValue < 0.60) {
        icon.textContent = "<?php esc_html_e( 'BROAD', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Broad Search', 'ai-search' ); ?>";
        label.style.color = "#d63638";
        description.textContent = "<?php esc_html_e( 'Returns many results including loosely related content. Good for exploratory search but may include less relevant matches.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#d63638";
        indicator.style.background = "#fff5f5";
    } else if (thresholdValue < 0.70) {
        icon.textContent = "<?php esc_html_e( 'BALANCED', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Balanced Search', 'ai-search' ); ?>";
        label.style.color = "#2271b1";
        description.textContent = "<?php esc_html_e( 'Recommended setting. Good balance between precision and coverage - finds relevant results without being too strict.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#2271b1";
        indicator.style.background = "#f0f6fc";
    } else if (thresholdValue < 0.80) {
        icon.textContent = "<?php esc_html_e( 'PRECISE', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Precise Search', 'ai-search' ); ?>";
        label.style.color = "#dba617";
        description.textContent = "<?php esc_html_e( 'Returns more targeted results with higher relevance. Good for specific searches where precision matters.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#dba617";
        indicator.style.background = "#fffbf0";
    } else {
        icon.textContent = "<?php esc_html_e( 'STRICT', 'ai-search' ); ?>";
        label.textContent = "<?php esc_html_e( 'Very Strict Matching', 'ai-search' ); ?>";
        label.style.color = "#00a32a";
        description.textContent = "<?php esc_html_e( 'Only shows highly similar results. May return fewer matches but with maximum precision. Best for exact searches.', 'ai-search' ); ?>";
        indicator.style.borderLeftColor = "#00a32a";
        indicator.style.background = "#f0fdf4";
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    var thresholdInput = document.getElementById('similarity_threshold');
    if (thresholdInput) {
        aiSearchUpdateThresholdIndicator(parseFloat(thresholdInput.value));
    }
});
</script>

<style>
.ai-search-threshold-slider-component {
    margin: 20px 0;
}

.ai-search-threshold-value-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.ai-search-threshold-value-display {
    font-size: 18px;
    font-weight: 600;
    color: #2271b1;
}

.ai-search-threshold-slider {
    width: 100%;
    margin: 10px 0;
}

.ai-search-threshold-labels {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    color: #666;
    margin-bottom: 15px;
}

.ai-search-threshold-labels .recommended {
    color: #2271b1;
    font-weight: 600;
}

.ai-search-threshold-output {
    text-align: center;
    font-size: 16px;
    font-weight: 600;
    color: #2271b1;
    margin: 10px 0;
}

.ai-search-threshold-indicator {
    padding: 15px;
    border-left: 4px solid #2271b1;
    background: #f0f6fc;
    border-radius: 4px;
    margin: 15px 0;
}

.ai-search-threshold-indicator-content {
    display: flex;
    align-items: flex-start;
    gap: 15px;
}

.ai-search-threshold-indicator-icon {
    background: #2271b1;
    color: white;
    padding: 4px 10px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.5px;
    flex-shrink: 0;
}

.ai-search-threshold-indicator-label {
    font-size: 14px;
    color: #2271b1;
    margin: 0 0 5px 0;
}

.ai-search-threshold-indicator-description {
    margin: 0;
    font-size: 13px;
    color: #495057;
    line-height: 1.5;
}

.ai-search-threshold-info {
    margin-top: 15px;
    padding: 12px;
    background: #f8f9fa;
    border-radius: 4px;
    font-size: 12px;
    color: #495057;
}

.ai-search-threshold-info p {
    margin: 5px 0;
}
</style>
