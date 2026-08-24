<?php
/**
 * Reusable Similarity Threshold Slider Component
 *
 * @param float  $current_value Current threshold value (0.1-1.0)
 * @param string $context       'wizard' or 'settings' - determines display details
 *
 * Native wp-admin styling; shared CSS in admin/css/admin-settings.css.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$threshold_value   = isset( $current_value ) ? floatval( $current_value ) : 0.30;
$threshold_percent = round( $threshold_value * 100 );
$context           = isset( $context ) ? $context : 'settings';
?>

<div class="ai-search-threshold-slider-component">
    <input type="hidden" id="similarity_threshold" name="similarity_threshold" value="<?php echo esc_attr( $threshold_value ); ?>">

    <div class="ai-search-slider-row">
        <input type="range"
               id="similarity_threshold_display"
               class="ai-search-range"
               min="10"
               max="100"
               step="1"
               value="<?php echo esc_attr( $threshold_percent ); ?>"
               oninput="aiSearchUpdateThreshold(this.value)">
        <output id="threshold_output" class="ai-search-range-value"><?php echo esc_html( $threshold_percent ); ?>%</output>
    </div>

    <div class="ai-search-range-ends">
        <span><?php esc_html_e( '10% - broad', 'ai-search' ); ?></span>
        <span><?php esc_html_e( '100% - strict', 'ai-search' ); ?></span>
    </div>

    <p id="threshold_hint" class="description ai-search-range-hint"></p>
</div>

<script>
function aiSearchUpdateThreshold( percentValue ) {
    var decimal = Number( percentValue ) / 100;
    document.getElementById( 'similarity_threshold' ).value = decimal.toFixed( 2 );
    document.getElementById( 'threshold_output' ).textContent = percentValue + '%';
    aiSearchUpdateThresholdHint( decimal );
}

function aiSearchUpdateThresholdHint( threshold ) {
    var hint = document.getElementById( 'threshold_hint' );
    if ( ! hint ) {
        return;
    }
    if ( threshold < 0.20 ) {
        hint.textContent = "<?php echo esc_js( __( 'Very broad: almost everything loosely related will show. Expect some noise.', 'ai-search' ) ); ?>";
    } else if ( threshold < 0.45 ) {
        hint.textContent = "<?php echo esc_js( __( 'Recommended range for most sites: relevant results with good coverage.', 'ai-search' ) ); ?>";
    } else {
        hint.textContent = "<?php echo esc_js( __( 'Strict: only close matches show. Descriptive searches may return few AI results.', 'ai-search' ) ); ?>";
    }
}

document.addEventListener( 'DOMContentLoaded', function () {
    var thresholdInput = document.getElementById( 'similarity_threshold' );
    if ( thresholdInput ) {
        aiSearchUpdateThresholdHint( parseFloat( thresholdInput.value ) );
    }
} );
</script>
