<?php
/**
 * General Settings Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Get current settings
$provider = get_option( 'ai_search_provider', 'ai_service' );
$api_key = get_option( 'ai_search_api_key', '' );
$service_token = get_option( 'ai_search_service_token', '' );
$badge_public = get_option( 'ai_search_badge_public', false );
$openai_model = get_option( 'ai_search_openai_model', 'text-embedding-3-small' );

// Handle token recovery messages. Render before the validation notice so
// when both query params are present (success path triggers an automatic
// re-validation) the recovery banner sits above the live "Connection
// successful" details.
if ( isset( $_GET['token_recovery'] ) ) {
    $recovery_status = sanitize_text_field( $_GET['token_recovery'] );
    if ( $recovery_status === 'success' ) {
        echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Token recovered!', 'ai-search' ) . '</strong> ' . esc_html__( 'A fresh API token was issued for this site. Your existing usage limits and quotas were preserved.', 'ai-search' ) . '</p></div>';
    } elseif ( $recovery_status === 'failed' ) {
        echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Token recovery failed.', 'ai-search' ) . '</strong> ' . esc_html__( 'Could not issue a new token. Please try again in a few minutes or contact support.', 'ai-search' ) . '</p></div>';
    }
}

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

        // The service returns error: "Invalid token" specifically when the
        // token isn't found in its DB (vs. "Origin mismatch" which has its
        // own dedicated reconnect flow). Offer one-click recovery only for
        // that case so we don't show a misleading button for other errors.
        $is_invalid_token = $error_data && isset( $error_data['error'] ) && $error_data['error'] === 'Invalid token';
        if ( $is_invalid_token ) {
            $recover_url = wp_nonce_url(
                admin_url( 'admin-post.php?action=ai_search_recover_token' ),
                'ai_search_recover_token'
            );
            echo '<p>' . esc_html__( 'Your token is no longer recognized by the service. You can reconnect by issuing a fresh token — your usage limits and quotas will be preserved.', 'ai-search' ) . '</p>';
            echo '<p><a href="' . esc_url( $recover_url ) . '" class="button button-primary">' . esc_html__( 'Reconnect with new token', 'ai-search' ) . '</a></p>';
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
if ( isset( $_POST['provider'], $_POST['api_key'] ) ) {
    check_admin_referer( 'ai_search_save_settings' );

    $new_provider = sanitize_text_field( $_POST['provider'] );
    $current_provider = get_option( 'ai_search_provider', '' );

    // Save the basic settings
    update_option( 'ai_search_provider', $new_provider );
    update_option( 'ai_search_api_key', sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) );

    // Save badge public visibility option
    update_option( 'ai_search_badge_public', isset( $_POST['badge_public'] ) && $_POST['badge_public'] === '1' );

    // Save OpenAI model selection
    $allowed_models = [ 'text-embedding-3-small', 'text-embedding-3-large' ];
    $selected_model = isset( $_POST['openai_model'] ) ? sanitize_text_field( $_POST['openai_model'] ) : 'text-embedding-3-small';
    if ( in_array( $selected_model, $allowed_models, true ) ) {
        update_option( 'ai_search_openai_model', $selected_model );
    }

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

    // Reload settings to display updated values
    $provider = get_option( 'ai_search_provider', 'ai_service' );
    $api_key = get_option( 'ai_search_api_key', '' );
    $service_token = get_option( 'ai_search_service_token', '' );
    $badge_public = get_option( 'ai_search_badge_public', false );
    $openai_model = get_option( 'ai_search_openai_model', 'text-embedding-3-small' );
}
?>

<?php
// Blocks shipped in 1.33.0 and are entirely opt-in, which means a store
// can update and never discover the headline feature. Announce it once,
// dismissible, and only while it has not been dismissed.
if ( ! get_option( 'ai_search_blocks_notice_dismissed', false ) ) :
?>
<div class="ai-search-panel ai-search-panel--highlight">
    <h2><?php esc_html_e( 'New: search as you type', 'ai-search' ); ?></h2>
    <p>
        <?php esc_html_e( 'AI Search now includes two optional blocks that show results while your visitors type, without sending them to a results page first:', 'ai-search' ); ?>
    </p>
    <ul class="ai-search-list">
        <li><strong><?php esc_html_e( 'AI Search Box', 'ai-search' ); ?></strong> &mdash; <?php esc_html_e( 'a search field with a live dropdown showing thumbnail, title and price.', 'ai-search' ); ?></li>
        <li><strong><?php esc_html_e( 'AI Search Button', 'ai-search' ); ?></strong> &mdash; <?php esc_html_e( 'a search icon for your header that opens a full-screen search overlay.', 'ai-search' ); ?></li>
    </ul>
    <p class="description">
        <?php esc_html_e( 'Add one from the block editor: click the + button and search for "AI Search". Typing costs no embeddings - only a pause in typing triggers a single AI request.', 'ai-search' ); ?>
    </p>
    <p>
        <a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Open the editor', 'ai-search' ); ?></a>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ai_search_dismiss_blocks_notice' ), 'ai_search_dismiss_blocks_notice' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Dismiss', 'ai-search' ); ?></a>
    </p>
</div>
<?php endif; ?>

<form method="post" action="">
    <?php wp_nonce_field( 'ai_search_save_settings' ); ?>

    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="provider"><?php esc_html_e( 'AI Provider', 'ai-search' ); ?></label>
            </th>
            <td>
                <select id="provider" name="provider" onchange="aiSearchToggleApiKey()">
                    <option value="ai_service"<?php selected( $provider, 'ai_service' ); ?>><?php esc_html_e( 'AI Search Service (Free)', 'ai-search' ); ?></option>
                    <option value="openai"<?php selected( $provider, 'openai' ); ?>><?php esc_html_e( 'Your own OpenAI API Key', 'ai-search' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'Choose between using our free service (no API key needed) or your own OpenAI key.', 'ai-search' ); ?></p>
            </td>
        </tr>

        <tr id="openai-key-row" style="display: <?php echo ( $provider === 'openai' ? 'table-row' : 'none' ); ?>;">
            <th scope="row">
                <label for="api_key"><?php esc_html_e( 'OpenAI API Key', 'ai-search' ); ?></label>
            </th>
            <td>
                <input type="text" id="api_key" name="api_key" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text" />
                <p class="description"><?php esc_html_e( 'Enter your OpenAI API key to use your own account for embeddings.', 'ai-search' ); ?></p>
            </td>
        </tr>

        <tr id="openai-model-row" style="display: <?php echo ( $provider === 'openai' ? 'table-row' : 'none' ); ?>;">
            <th scope="row">
                <label for="openai_model"><?php esc_html_e( 'Embedding Model', 'ai-search' ); ?></label>
            </th>
            <td>
                <select id="openai_model" name="openai_model">
                    <option value="text-embedding-3-small" <?php selected( $openai_model, 'text-embedding-3-small' ); ?>><?php esc_html_e( 'text-embedding-3-small (Recommended)', 'ai-search' ); ?></option>
                    <option value="text-embedding-3-large" <?php selected( $openai_model, 'text-embedding-3-large' ); ?>><?php esc_html_e( 'text-embedding-3-large (Higher quality)', 'ai-search' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'The small model offers great performance at lower cost. The large model provides higher accuracy but costs more. Changing model requires regenerating all embeddings.', 'ai-search' ); ?></p>
            </td>
        </tr>

        <tr id="service-status-row" style="display: <?php echo ( $provider === 'ai_service' ? 'table-row' : 'none' ); ?>;">
            <th scope="row"><?php esc_html_e( 'Service Status', 'ai-search' ); ?></th>
            <td>
                <?php if ( ! empty( $service_token ) ) : ?>
                <div class="ai-search-note">
                    <p><strong><?php esc_html_e( 'Status:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Registered with AI Search Service', 'ai-search' ); ?></p>
                    <button type="button" id="check-connection-btn" class="button button-secondary"><?php esc_html_e( 'Check Connection', 'ai-search' ); ?></button>
                    <span id="connection-spinner" style="display: none; margin-left: 10px;"><?php esc_html_e( 'Checking...', 'ai-search' ); ?></span>
                </div>
                <?php else : ?>
                <div class="ai-search-note ai-search-note--warning">
                    <p><strong><?php esc_html_e( 'Status:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Not registered. Save settings to register automatically.', 'ai-search' ); ?></p>
                </div>
                <?php endif; ?>
            </td>
        </tr>

        <tr>
            <th scope="row"><?php esc_html_e( 'Display Options', 'ai-search' ); ?></th>
            <td>
                <label for="badge_public">
                    <input type="checkbox" id="badge_public" name="badge_public" value="1" <?php checked( $badge_public, true ); ?> />
                    <?php esc_html_e( 'Show AI Search badge to all visitors', 'ai-search' ); ?>
                </label>
                <p class="description"><?php esc_html_e( 'When disabled, only editors and administrators see the badge on search results.', 'ai-search' ); ?></p>
            </td>
        </tr>
    </table>

    <p class="submit">
        <input type="submit" class="button-primary" value="<?php esc_attr_e( 'Save Settings', 'ai-search' ); ?>" />
    </p>
</form>

<script>
function aiSearchToggleApiKey() {
    var provider = document.getElementById("provider").value;
    var isOpenAI = provider === "openai";
    document.getElementById("openai-key-row").style.display = isOpenAI ? "table-row" : "none";
    document.getElementById("openai-model-row").style.display = isOpenAI ? "table-row" : "none";
    document.getElementById("service-status-row").style.display = (provider === "ai_service") ? "table-row" : "none";
}

document.addEventListener("DOMContentLoaded", function() {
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
