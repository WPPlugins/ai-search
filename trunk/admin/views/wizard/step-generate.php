<?php
/**
 * Setup Wizard - Generate Embeddings Step (Step 4 of 5).
 *
 * Renders a quota-aware embedding generation form. Three display modes:
 *
 *   1. Quota exhausted (AI Service user, daily_quota_exceeded=true)
 *      — Big warning, no generate form, prominent "Skip for now" link.
 *
 *   2. OpenAI user (get_quota_data returns null)
 *      — No quota panel, no dropdown capping; user is on their own billing.
 *
 *   3. Normal (AI Service user, quota available)
 *      — Quota panel with daily + total counters, limit dropdown capped to
 *        remaining daily quota, same-quota explainer.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Quota manager is loaded on-demand (same pattern as settings-quota.php).
require_once plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'class-quota-manager.php';

// Carry-forward values from earlier wizard steps (provider, api_key, post-type
// selections, Woo field choices). These are re-emitted as hidden inputs so the
// final step can still read them.
$provider           = isset( $_POST['provider'] )   ? sanitize_text_field( $_POST['provider'] )   : 'ai_service';
$api_key            = isset( $_POST['api_key'] )    ? sanitize_text_field( $_POST['api_key'] )    : '';
$post_types         = isset( $_POST['post_types'] ) ? (array) $_POST['post_types']                : [ 'post', 'page' ];
$woocommerce_fields = isset( $_POST['woocommerce_fields'] ) ? (array) $_POST['woocommerce_fields'] : [];

// Sanitize post_types — we render them as dropdown options so they become user-visible.
$post_types = array_map( 'sanitize_text_field', $post_types );

// Load post type objects for the dropdown (label + slug).
$post_type_objects = [];
foreach ( $post_types as $pt ) {
    $obj = get_post_type_object( $pt );
    if ( $obj ) {
        $post_type_objects[ $pt ] = $obj;
    }
}

// Default selected CPT: `product` when Woo active and chosen, else first selected.
$default_cpt = '';
if ( class_exists( 'WooCommerce' ) && isset( $post_type_objects['product'] ) ) {
    $default_cpt = 'product';
} elseif ( ! empty( $post_type_objects ) ) {
    $default_cpt = array_key_first( $post_type_objects );
}

// Fetch quota data. get_quota_data() returns null for two reasons:
//   (a) user is on the openai provider (no quota to show), OR
//   (b) user is on ai_service but the quota API call failed (network/auth).
// We branch the explainer copy on provider only, so an API hiccup doesn't
// mislead an AI Service user into thinking they're on OpenAI's billing.
$quota_manager = new AI_Search_Quota_Manager();
$quota         = $quota_manager->get_quota_data();

$is_openai         = ( $provider === 'openai' );
$quota_is_known    = ( is_array( $quota ) );
$daily_remaining   = null;
$daily_exhausted   = false;

if ( $quota_is_known ) {
    $daily_remaining = max( 0, intval( $quota['daily_limit'] ) - intval( $quota['daily_usage'] ) );
    $daily_exhausted = ! empty( $quota['daily_quota_exceeded'] ) || $daily_remaining <= 0;
}

// Compute capped limit options. We never offer more than the user can actually
// spend today, so they can't accidentally blow out their quota mid-generation.
$limit_options = [];
if ( ! $quota_is_known ) {
    // We don't know the user's quota (OpenAI provider, or AI Service with a
    // transient API failure) — offer the full range and trust them.
    $limit_options = [ 50, 100, 200, 500, 1000 ];
} elseif ( $daily_exhausted ) {
    // No options; the form is suppressed below.
    $limit_options = [];
} else {
    // Cap at remaining quota minus a small safety buffer so a few publish-time
    // embeddings elsewhere don't push the last batch over the edge.
    $buffer = 10;
    $cap    = max( 1, $daily_remaining - $buffer );

    foreach ( [ 50, 100, 200, 500, 1000 ] as $opt ) {
        if ( $opt <= $cap ) {
            $limit_options[] = $opt;
        }
    }
    // If remaining is below the smallest step, offer exactly what's left.
    if ( empty( $limit_options ) ) {
        $limit_options[] = $cap;
    }
}

// Default selected limit: 200 when Woo active, otherwise the largest available
// value <= 100.
$default_limit = class_exists( 'WooCommerce' ) ? 200 : 100;
if ( ! empty( $limit_options ) && ! in_array( $default_limit, $limit_options, true ) ) {
    $default_limit = end( $limit_options );
}

$skip_url = admin_url( 'admin.php?page=ai-search&setup=wizard&step=5' );
?>

<div class="ai-search-wizard-content">
    <h2><?php esc_html_e( 'Index Your Existing Content', 'ai-search' ); ?></h2>
    <p><?php esc_html_e( 'AI Search needs to generate embeddings for your existing content before semantic search can find it. New and updated posts index automatically from here on out.', 'ai-search' ); ?></p>

    <?php if ( $quota_is_known ) : ?>
        <?php
        $daily_used    = intval( $quota['daily_usage'] );
        $daily_limit   = intval( $quota['daily_limit'] );
        $total_used    = intval( $quota['total_embeddings_used'] );
        $total_limit   = intval( $quota['total_embeddings_limit'] );
        $daily_percent = $daily_limit > 0 ? min( 100, round( ( $daily_used / $daily_limit ) * 100 ) ) : 0;
        ?>
        <div class="ai-search-quota-panel" style="margin: 20px 0; padding: 16px 20px; background: #f6f7f7; border-left: 4px solid <?php echo $daily_exhausted ? '#d63638' : '#2271b1'; ?>; border-radius: 4px;">
            <p style="margin: 0 0 8px 0;">
                <strong><?php esc_html_e( 'Your daily quota', 'ai-search' ); ?></strong> —
                <?php
                /* translators: 1: embeddings used today, 2: daily limit */
                printf( esc_html__( '%1$s of %2$s used today', 'ai-search' ),
                    '<strong>' . number_format_i18n( $daily_used ) . '</strong>',
                    '<strong>' . number_format_i18n( $daily_limit ) . '</strong>'
                );
                ?>
            </p>
            <div style="background: #e5e5e5; height: 6px; border-radius: 3px; overflow: hidden;">
                <div style="background: <?php echo $daily_exhausted ? '#d63638' : '#2271b1'; ?>; width: <?php echo esc_attr( $daily_percent ); ?>%; height: 100%;"></div>
            </div>
            <p style="margin: 8px 0 0 0; font-size: 12px; color: #666;">
                <?php
                /* translators: 1: total embeddings used, 2: total embeddings limit */
                printf( esc_html__( 'Lifetime total: %1$s of %2$s', 'ai-search' ),
                    number_format_i18n( $total_used ),
                    number_format_i18n( $total_limit )
                );
                ?>
            </p>
        </div>
    <?php endif; ?>

    <?php if ( $daily_exhausted ) : ?>
        <div style="margin: 20px 0; padding: 16px 20px; background: #fcf0f1; border-left: 4px solid #d63638; border-radius: 4px;">
            <p style="margin: 0 0 8px 0;"><strong><?php esc_html_e( 'Daily quota reached', 'ai-search' ); ?></strong></p>
            <p style="margin: 0;">
                <?php esc_html_e( 'You\'ve used all of today\'s embeddings. Indexing will pause until tomorrow — and because search queries also consume the same quota, semantic search on your site is using fallback results for the rest of the day.', 'ai-search' ); ?>
            </p>
            <p style="margin: 10px 0 0 0;">
                <?php esc_html_e( 'Skip this step and come back tomorrow to index your content, or switch to your own OpenAI API key for unlimited indexing (AI Search → General Settings).', 'ai-search' ); ?>
            </p>
        </div>
        <div class="ai-search-wizard-buttons">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&setup=wizard&step=3' ) ); ?>" class="button">&larr; <?php esc_html_e( 'Back', 'ai-search' ); ?></a>
            <a href="<?php echo esc_url( $skip_url ); ?>" class="button button-primary"><?php esc_html_e( 'Skip for now &rarr;', 'ai-search' ); ?></a>
        </div>
    <?php else : ?>

        <form id="ai-search-wizard-generate-form" method="post" action="<?php echo $skip_url; ?>">
            <?php wp_nonce_field( 'ai_search_wizard_step4' ); ?>

            <input type="hidden" name="provider" value="<?php echo esc_attr( $provider ); ?>">
            <input type="hidden" name="api_key" value="<?php echo esc_attr( $api_key ); ?>">
            <?php foreach ( $post_types as $pt ) : ?>
                <input type="hidden" name="post_types[]" value="<?php echo esc_attr( $pt ); ?>">
            <?php endforeach; ?>
            <?php foreach ( $woocommerce_fields as $f ) : ?>
                <input type="hidden" name="woocommerce_fields[]" value="<?php echo esc_attr( $f ); ?>">
            <?php endforeach; ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="ai-search-wizard-gen-cpt"><?php esc_html_e( 'Content to index:', 'ai-search' ); ?></label></th>
                    <td>
                        <select id="ai-search-wizard-gen-cpt" name="cpt">
                            <?php foreach ( $post_type_objects as $slug => $obj ) : ?>
                                <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $default_cpt, $slug ); ?>><?php echo esc_html( $obj->label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ai-search-wizard-gen-limit"><?php esc_html_e( 'How many?', 'ai-search' ); ?></label></th>
                    <td>
                        <select id="ai-search-wizard-gen-limit" name="limit">
                            <?php foreach ( $limit_options as $opt ) : ?>
                                <option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $default_limit, $opt ); ?>><?php echo esc_html( number_format_i18n( $opt ) ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ( $quota_is_known && $daily_remaining !== null ) : ?>
                            <p class="description">
                                <?php
                                /* translators: %s: remaining daily embeddings */
                                printf( esc_html__( 'Capped to stay under your remaining daily quota (%s left). Index more tomorrow or via AI Search \u2192 Generate Embeddings.', 'ai-search' ),
                                    '<strong>' . number_format_i18n( $daily_remaining ) . '</strong>'
                                );
                                ?>
                            </p>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <div style="margin: 20px 0; padding: 14px 18px; background: #f0f6fc; border-left: 3px solid #2271b1; border-radius: 4px; font-size: 13px;">
                <?php if ( $is_openai ) : ?>
                    <p style="margin: 0;">
                        <strong><?php esc_html_e( 'How usage works:', 'ai-search' ); ?></strong>
                        <?php esc_html_e( 'Each item indexed charges your OpenAI account for one embedding. Each search query also uses one embedding. OpenAI has no daily cap — only your billing applies.', 'ai-search' ); ?>
                    </p>
                <?php else : ?>
                    <p style="margin: 0;">
                        <strong><?php esc_html_e( 'How usage works:', 'ai-search' ); ?></strong>
                        <?php esc_html_e( 'Indexing and searching share the same daily quota. Each item indexed uses one embedding; each search query uses one embedding. If you run out today, indexing will pause AND semantic search will fall back to standard WordPress search until tomorrow.', 'ai-search' ); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div id="ai-search-wizard-gen-progress" style="display: none; margin: 20px 0;">
                <p style="margin: 0 0 8px 0;" id="ai-search-wizard-gen-status"></p>
                <div style="background: #e5e5e5; height: 10px; border-radius: 5px; overflow: hidden;">
                    <div id="ai-search-wizard-gen-bar" style="background: #2271b1; width: 0%; height: 100%; transition: width 0.3s ease;"></div>
                </div>
            </div>

            <div id="ai-search-wizard-gen-error" style="display: none; margin: 20px 0; padding: 14px 18px; background: #fcf0f1; border-left: 4px solid #d63638; border-radius: 4px;">
                <p style="margin: 0;" id="ai-search-wizard-gen-error-msg"></p>
            </div>

            <div class="ai-search-wizard-buttons">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&setup=wizard&step=3' ) ); ?>" class="button" id="ai-search-wizard-gen-back">&larr; <?php esc_html_e( 'Back', 'ai-search' ); ?></a>
                <button type="button" class="button" id="ai-search-wizard-gen-skip"><?php esc_html_e( 'Skip for now', 'ai-search' ); ?></button>
                <button type="button" class="button button-primary" id="ai-search-wizard-gen-start"><?php esc_html_e( 'Generate now &rarr;', 'ai-search' ); ?></button>
            </div>
        </form>

        <script>
        (function($){
            var $form     = $('#ai-search-wizard-generate-form');
            var $start    = $('#ai-search-wizard-gen-start');
            var $skip     = $('#ai-search-wizard-gen-skip');
            var $back     = $('#ai-search-wizard-gen-back');
            var $progress = $('#ai-search-wizard-gen-progress');
            var $bar      = $('#ai-search-wizard-gen-bar');
            var $status   = $('#ai-search-wizard-gen-status');
            var $error    = $('#ai-search-wizard-gen-error');
            var $errorMsg = $('#ai-search-wizard-gen-error-msg');
            var nonce     = '<?php echo esc_js( wp_create_nonce( 'ai_search_wizard_generate' ) ); ?>';
            var skipUrl   = '<?php echo esc_js( $skip_url ); ?>';

            // "Skip for now" just submits the form (form action is already step=5).
            $skip.on('click', function(e){
                e.preventDefault();
                $form.submit();
            });

            $start.on('click', function(e){
                e.preventDefault();
                startGeneration();
            });

            function startGeneration() {
                var cpt   = $('#ai-search-wizard-gen-cpt').val();
                var limit = parseInt($('#ai-search-wizard-gen-limit').val(), 10);

                $start.prop('disabled', true);
                $skip.prop('disabled', true);
                $back.addClass('disabled').attr('aria-disabled', 'true');
                $progress.show();
                $error.hide();

                skippedIds = [];
                runBatch(cpt, limit, 0, 0);
            }

            var skippedIds = [];

            function runBatch(cpt, limit, processedSoFar, offset) {
                $.post(ajaxurl, {
                    action: 'ai_search_wizard_generate_batch',
                    nonce: nonce,
                    cpt: cpt,
                    limit: limit,
                    offset: offset,
                    exclude: skippedIds
                }).done(function(response){
                    if (!response || !response.success) {
                        showError((response && response.data && response.data.message) || 'Unknown error.');
                        return;
                    }
                    var data = response.data;
                    processedSoFar += data.processed + (data.skipped || 0);
                    if (data.skipped_ids && data.skipped_ids.length) {
                        skippedIds = skippedIds.concat(data.skipped_ids);
                    }

                    var pct = Math.min(100, Math.round((processedSoFar / limit) * 100));
                    $bar.css('width', pct + '%');
                    $status.text(
                        '<?php echo esc_js( __( 'Indexed', 'ai-search' ) ); ?> ' +
                        processedSoFar + ' / ' + limit +
                        ' (' + pct + '%)'
                    );

                    if (data.quota_hit) {
                        showError(
                            '<?php echo esc_js( __( 'Daily quota hit. Indexed items are saved — come back tomorrow to finish, or visit AI Search → Generate Embeddings.', 'ai-search' ) ); ?>'
                        );
                        return;
                    }

                    if (data.error_code) {
                        showError(
                            (data.error_message || '<?php echo esc_js( __( 'Embedding generation failed.', 'ai-search' ) ); ?>') +
                            ' <?php echo esc_js( __( 'Indexed items are saved — fix the cause and continue from AI Search → Generate Embeddings.', 'ai-search' ) ); ?>'
                        );
                        return;
                    }

                    if (data.done || processedSoFar >= limit) {
                        $status.text(
                            '<?php echo esc_js( __( 'Done! Continuing to next step\u2026', 'ai-search' ) ); ?>'
                        );
                        setTimeout(function(){
                            $form.attr('action', skipUrl).submit();
                        }, 800);
                        return;
                    }

                    runBatch(cpt, limit, processedSoFar, offset + data.processed + (data.skipped || 0));
                }).fail(function(){
                    showError('<?php echo esc_js( __( 'Network error. Your progress is saved — try again from AI Search → Generate Embeddings.', 'ai-search' ) ); ?>');
                });
            }

            function showError(msg) {
                $errorMsg.text(msg);
                $error.show();
                $start.prop('disabled', false);
                $skip.prop('disabled', false);
                $back.removeClass('disabled').removeAttr('aria-disabled');
            }
        })(jQuery);
        </script>

    <?php endif; ?>
</div>
