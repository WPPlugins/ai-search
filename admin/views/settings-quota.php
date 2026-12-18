<?php
/**
 * AI Search - Quota Settings Tab
 *
 * Displays usage quota information from the AI Search Service
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Check which provider is being used
$provider = get_option( 'ai_search_provider', 'ai_service' );
$using_own_api_key = ( $provider === 'openai' );

// Initialize quota manager
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'class-quota-manager.php';
$quota_manager = new AI_Search_Quota_Manager();

// Only get quota data if using AI Search Service
if ( ! $using_own_api_key ) {
    // Get quota data (use cached if available)
    $quota_data = $quota_manager->get_quota_data();

    // Fall back to default data if no quota data available
    if ( ! $quota_data ) {
        $quota_data = $quota_manager->get_default_quota_data();
    }

    // Calculate percentages for progress bars
    $total_percentage = $quota_manager->calculate_percentage(
        $quota_data['total_embeddings_used'],
        $quota_data['total_embeddings_limit']
    );

    $daily_percentage = $quota_manager->calculate_percentage(
        $quota_data['daily_usage'],
        $quota_data['daily_limit']
    );

    // Determine status classes
    $total_status_class = $quota_manager->get_status_class( $quota_data['total_quota_exceeded'] );
    $daily_status_class = $quota_manager->get_status_class( $quota_data['daily_quota_exceeded'] );

    // Get last update info
    $has_data = $quota_manager->has_cached_data();
    $last_update = $quota_manager->get_last_update_display();
}

// Check for refresh status messages
$refresh_status = isset( $_GET['quota_refreshed'] ) ? sanitize_text_field( $_GET['quota_refreshed'] ) : '';
$error_message = get_transient( 'ai_search_quota_error' );
if ( $error_message ) {
    delete_transient( 'ai_search_quota_error' );
}

?>

<?php if ( $refresh_status === 'success' ) : ?>
    <div class="notice notice-success is-dismissible">
        <p><?php esc_html_e( 'Quota data refreshed successfully.', 'ai-search' ); ?></p>
    </div>
<?php elseif ( $refresh_status === 'error' ) : ?>
    <div class="notice notice-error is-dismissible">
        <p>
            <strong><?php esc_html_e( 'Failed to refresh quota data', 'ai-search' ); ?></strong>
        </p>
        <?php if ( $error_message ) : ?>
            <p><?php echo esc_html( $error_message ); ?></p>
        <?php else : ?>
            <p><?php esc_html_e( 'Please try again later.', 'ai-search' ); ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>



<?php if ( $using_own_api_key ) : ?>
    <!-- Using Own OpenAI API Key Message -->
    <div class="ai-search-panel">
        <div class="quota-header">
            <div>
                <h2><?php esc_html_e( 'Usage Quota', 'ai-search' ); ?></h2>
            </div>
        </div>

        <div class="ai-search-note">
            <p><strong><?php esc_html_e( 'Using Your Own OpenAI API Key', 'ai-search' ); ?></strong></p>
            <p><?php esc_html_e( 'You are currently using your own OpenAI API key. Quota management is handled directly by OpenAI.', 'ai-search' ); ?></p>
            <p>
                <?php
                printf(
                    /* translators: %s: OpenAI Platform URL */
                    esc_html__( 'To review your usage limits and billing information, please visit your %s.', 'ai-search' ),
                    '<a href="https://platform.openai.com/usage" target="_blank" rel="noopener noreferrer">' . esc_html__( 'OpenAI Platform dashboard', 'ai-search' ) . '</a>'
                );
                ?>
            </p>
            <p>
                <a href="?page=ai-search&tab=general" class="button button-secondary">
                    <?php esc_html_e( 'Switch to AI Search Service', 'ai-search' ); ?>
                </a>
            </p>
        </div>
    </div>
<?php else : ?>
    <!-- AI Search Service Quota Display -->
    <div class="ai-search-panel">
        <div class="quota-header">
            <div>
                <h2><?php esc_html_e( 'AI Search Service Quota', 'ai-search' ); ?></h2>
                <div class="quota-last-updated">
                    <?php
                    if ( $has_data ) {
                        echo esc_html( $last_update );
                    } else {
                        esc_html_e( 'Click refresh to load current quota data', 'ai-search' );
                    }
                    ?>
                </div>
            </div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'ai_search_refresh_quota', 'ai_search_quota_nonce' ); ?>
                <input type="hidden" name="action" value="ai_search_refresh_quota">
                <button type="submit" class="button">
                    <span class="dashicons dashicons-update"></span>
                    <?php esc_html_e( 'Refresh Quota', 'ai-search' ); ?>
                </button>
            </form>
        </div>

        <!-- Monthly Embeddings Quota (resets automatically each month) -->
        <div class="quota-item <?php echo esc_attr( $total_status_class ); ?>">
            <div class="quota-label">
                <span><?php esc_html_e( 'This month', 'ai-search' ); ?></span>
                <span class="quota-status">
                    <?php
                    echo $quota_data['total_quota_exceeded']
                        ? esc_html__( 'Quota Exceeded', 'ai-search' )
                        : esc_html__( 'Active', 'ai-search' );
                    ?>
                </span>
            </div>
            <div class="quota-values">
                <?php
                printf(
                    esc_html__( '%s / %s embeddings used', 'ai-search' ),
                    '<strong>' . number_format( $quota_data['total_embeddings_used'] ) . '</strong>',
                    '<strong>' . number_format( $quota_data['total_embeddings_limit'] ) . '</strong>'
                );
                ?>
            </div>
            <div class="quota-progress-bar">
                <div class="quota-progress-fill" style="width: <?php echo esc_attr( min( $total_percentage, 100 ) ); ?>%">
                    <?php if ( $total_percentage >= 15 ) : ?>
                        <span><?php echo esc_html( round( $total_percentage ) ); ?>%</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Daily Usage Quota -->
        <div class="quota-item <?php echo esc_attr( $daily_status_class ); ?>">
            <div class="quota-label">
                <span><?php esc_html_e( 'Daily Usage', 'ai-search' ); ?></span>
                <span class="quota-status">
                    <?php
                    echo $quota_data['daily_quota_exceeded']
                        ? esc_html__( 'Quota Exceeded', 'ai-search' )
                        : esc_html__( 'Active', 'ai-search' );
                    ?>
                </span>
            </div>
            <div class="quota-values">
                <?php
                printf(
                    esc_html__( '%s / %s embeddings today', 'ai-search' ),
                    '<strong>' . number_format( $quota_data['daily_usage'] ) . '</strong>',
                    '<strong>' . number_format( $quota_data['daily_limit'] ) . '</strong>'
                );
                ?>
            </div>
            <div class="quota-progress-bar">
                <div class="quota-progress-fill" style="width: <?php echo esc_attr( min( $daily_percentage, 100 ) ); ?>%">
                    <?php if ( $daily_percentage >= 15 ) : ?>
                        <span><?php echo esc_html( round( $daily_percentage ) ); ?>%</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ( $quota_data['daily_quota_exceeded'] || $quota_data['total_quota_exceeded'] ) : ?>
            <!-- Warning Message -->
            <div class="quota-info quota-warning">
                <p><strong><?php esc_html_e( 'Quota Limit Reached', 'ai-search' ); ?></strong></p>
                <?php if ( $quota_data['daily_quota_exceeded'] ) : ?>
                    <p><?php esc_html_e( 'Daily quota exceeded. New embeddings will be available tomorrow.', 'ai-search' ); ?></p>
                <?php endif; ?>
                <?php if ( $quota_data['total_quota_exceeded'] ) : ?>
                    <p><?php esc_html_e( 'Total quota exceeded. Consider upgrading your plan or using your own OpenAI API key.', 'ai-search' ); ?></p>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <!-- Info Message -->
            <div class="ai-search-note">
                <p><strong><?php esc_html_e( 'About Your Quota', 'ai-search' ); ?></strong></p>
                <p><?php esc_html_e( 'The AI Search Service provides a monthly quota of embeddings. Usage resets automatically every month.', 'ai-search' ); ?></p>
                <p><?php esc_html_e( 'If you need more embeddings, please get in touch with us.', 'ai-search' ); ?></p>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
