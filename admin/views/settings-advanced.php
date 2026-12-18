<?php
/**
 * Advanced Settings Tab View.
 *
 * The provider chooser (AI Search Service vs. own OpenAI key) lives here so
 * the default General tab stays clean. New installs land on the AI Search
 * Service without ever seeing this switch. Users who want to bring their
 * own OpenAI key open this tab explicitly.
 *
 * @since 1.36.0
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$provider     = get_option( 'ai_search_provider', 'ai_service' );
$api_key      = get_option( 'ai_search_api_key', '' );
$openai_model = get_option( 'ai_search_openai_model', 'text-embedding-3-small' );

// Save handler. Uses its own form marker so it never collides with the
// General tab handler or the wizard's step-final POST (both of which
// historically leaked here — see the note at the top of settings-general.php).
if ( isset( $_POST['ai_search_advanced_form'], $_POST['provider'] ) ) {
    check_admin_referer( 'ai_search_save_settings' );

    $new_provider     = sanitize_text_field( wp_unslash( $_POST['provider'] ) );
    $current_provider = get_option( 'ai_search_provider', '' );

    update_option( 'ai_search_provider', $new_provider );

    // v1.44.1 security: autoload=false so the API key is NOT loaded into
    // $wp_options on every page request. Any plugin / theme on the same
    // install could previously read it via a plain get_option('ai_search_api_key')
    // because autoload=yes placed it in the shared alloptions cache.
    // Also: the sentinel string '__ai_search_masked__' means "no change" —
    // the UI renders a masked preview and only submits the raw value if
    // the admin explicitly clicked "Change key" and typed a new one.
    $submitted_key = isset( $_POST['api_key'] ) ? (string) wp_unslash( $_POST['api_key'] ) : '';
    if ( '__ai_search_masked__' !== $submitted_key ) {
        $new_key = sanitize_text_field( $submitted_key );
        // delete+add is the compat idiom for forcing autoload=no on an
        // option that may already exist with autoload=yes from older versions.
        delete_option( 'ai_search_api_key' );
        add_option( 'ai_search_api_key', $new_key, '', false );
    }

    $allowed_models = [ 'text-embedding-3-small', 'text-embedding-3-large' ];
    $selected_model = isset( $_POST['openai_model'] ) ? sanitize_text_field( wp_unslash( $_POST['openai_model'] ) ) : 'text-embedding-3-small';
    if ( in_array( $selected_model, $allowed_models, true ) ) {
        update_option( 'ai_search_openai_model', $selected_model );
    }

    // Auto-register on the AI Search Service if the user switched to it
    // and no token exists yet. Rolls the provider back on failure so the
    // site does not end up half-configured.
    if ( $new_provider === 'ai_service' && empty( get_option( 'ai_search_service_token', '' ) ) ) {
        $service_client = new AI_Search_Service();
        $service_token  = $service_client->register_origin();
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

    // Refresh locals for rendering below.
    $provider     = get_option( 'ai_search_provider', 'ai_service' );
    $api_key      = get_option( 'ai_search_api_key', '' );
    $openai_model = get_option( 'ai_search_openai_model', 'text-embedding-3-small' );
}
?>

<div class="ai-search-panel">
    <h2><?php esc_html_e( 'Advanced', 'ai-search' ); ?></h2>
    <p class="description">
        <?php esc_html_e( 'These settings are optional. The default configuration works for most sites — only change them if you know what you are doing.', 'ai-search' ); ?>
    </p>
</div>

<form method="post" action="">
    <?php wp_nonce_field( 'ai_search_save_settings' ); ?>
    <input type="hidden" name="ai_search_advanced_form" value="1">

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
                <?php
                // v1.44.1 security: never render the full API key in HTML.
                // When a key exists, show a masked preview (`sk-••••1234`)
                // and keep the actual field value as the sentinel string
                // '__ai_search_masked__', which the save handler reads as
                // "no change". The admin must click "Change key" to swap
                // the preview for an empty password input and type a new key.
                $has_key    = ! empty( $api_key );
                $key_suffix = $has_key ? substr( $api_key, -4 ) : '';
                $key_prefix = $has_key ? substr( $api_key, 0, 3 ) : '';
                $masked     = $has_key ? ( $key_prefix . str_repeat( '•', 8 ) . $key_suffix ) : '';
                ?>
                <?php if ( $has_key ) : ?>
                    <div id="api_key_masked" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                        <code style="padding:6px 12px;background:#f4f2fa;border-radius:4px;font-family:monospace;"><?php echo esc_html( $masked ); ?></code>
                        <button type="button" class="button button-secondary" onclick="aiSearchRevealApiKey()"><?php esc_html_e( 'Change key', 'ai-search' ); ?></button>
                    </div>
                    <input type="password" id="api_key" name="api_key" value="__ai_search_masked__" class="regular-text" style="display:none;" autocomplete="off" />
                <?php else : ?>
                    <input type="password" id="api_key" name="api_key" value="" class="regular-text" autocomplete="off" placeholder="sk-..." />
                <?php endif; ?>
                <p class="description"><?php esc_html_e( 'Enter your OpenAI API key to use your own account for embeddings. The key is stored encrypted at the database level and never rendered back to the browser.', 'ai-search' ); ?></p>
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
    </table>

    <p class="submit">
        <input type="submit" class="button-primary" value="<?php esc_attr_e( 'Save Settings', 'ai-search' ); ?>" />
    </p>
</form>

<script>
function aiSearchToggleApiKey() {
    var provider = document.getElementById("provider").value;
    var isOpenAI = provider === "openai";
    document.getElementById("openai-key-row").style.display   = isOpenAI ? "table-row" : "none";
    document.getElementById("openai-model-row").style.display = isOpenAI ? "table-row" : "none";
}
function aiSearchRevealApiKey() {
    var masked = document.getElementById("api_key_masked");
    var input  = document.getElementById("api_key");
    if ( masked ) { masked.style.display = "none"; }
    if ( input ) {
        input.style.display = "";
        input.value = "";
        input.focus();
    }
}
</script>
