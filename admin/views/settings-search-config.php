<?php
/**
 * Search Configuration Tab View
 *
 * Native wp-admin styling: core components, no decorative panels.
 * All CSS lives in admin/css/admin-settings.css.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Get current settings
$similarity_threshold = get_option( 'ai_search_similarity_threshold', 0.30 );
$term_weight          = (int) get_option( 'ai_search_term_weight', 20 );

// Handle form submission
if ( isset( $_POST['similarity_threshold'] ) ) {
    check_admin_referer( 'ai_search_save_search_config' );

    update_option( 'ai_search_similarity_threshold', floatval( $_POST['similarity_threshold'] ) );

    $new_term_weight = isset( $_POST['term_weight'] ) ? intval( $_POST['term_weight'] ) : 20;
    $new_term_weight = max( 0, min( 50, $new_term_weight ) );
    update_option( 'ai_search_term_weight', $new_term_weight );

    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Search configuration saved.', 'ai-search' ) . '</p></div>';

    // Reload settings
    $similarity_threshold = get_option( 'ai_search_similarity_threshold', 0.30 );
    $term_weight          = (int) get_option( 'ai_search_term_weight', 20 );
}
?>

<form method="post" action="">
    <?php wp_nonce_field( 'ai_search_save_search_config' ); ?>

    <div class="ai-search-panel">
        <h2><?php esc_html_e( 'Similarity threshold', 'ai-search' ); ?></h2>
        <p class="description">
            <?php esc_html_e( 'How similar an AI result must be to the search before it is shown. This only affects AI results - exact and keyword matches always appear.', 'ai-search' ); ?>
        </p>

        <?php
        $current_value = $similarity_threshold;
        $context = 'settings';
        include plugin_dir_path( __FILE__ ) . 'components/threshold-slider.php';
        ?>
    </div>

    <div class="ai-search-panel">
        <h2><?php esc_html_e( 'Term boost', 'ai-search' ); ?></h2>
        <p class="description">
            <?php esc_html_e( 'How much a matching category, tag or attribute lifts an AI result\'s score. 0% switches term influence off.', 'ai-search' ); ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&tab=term-embeddings' ) ); ?>"><?php esc_html_e( 'Manage which taxonomies are indexed', 'ai-search' ); ?></a>
        </p>

        <div class="ai-search-slider-row">
            <input type="range"
                   id="term_weight"
                   name="term_weight"
                   class="ai-search-range"
                   min="0"
                   max="50"
                   step="5"
                   value="<?php echo esc_attr( $term_weight ); ?>"
                   oninput="document.getElementById('term_weight_display').textContent = this.value + '%';">
            <output id="term_weight_display" class="ai-search-range-value"><?php echo (int) $term_weight; ?>%</output>
        </div>
        <div class="ai-search-range-ends">
            <span><?php esc_html_e( '0% - off', 'ai-search' ); ?></span>
            <span><?php esc_html_e( '50% - strong', 'ai-search' ); ?></span>
        </div>
    </div>

    <p class="submit">
        <input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'ai-search' ); ?>" />
    </p>
</form>

<p class="description">
    <?php esc_html_e( 'To try different thresholds against real results, open any search page on your site while logged in - a threshold tester appears in the bottom-right corner.', 'ai-search' ); ?>
</p>
