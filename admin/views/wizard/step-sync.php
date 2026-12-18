<?php
/**
 * Single-screen "Sync content" view (v1.40.0 visual redesign).
 *
 * Renders a brand-styled card (wp-search.ai purple->pink gradient,
 * rounded corners, subtle shadow) with:
 *
 *   1. A pill grid, one per post type, showing total + pending counts.
 *   2. A feature strip summarising auto-detected fields and Woo terms.
 *   3. A quota row when available.
 *   4. The "Sync content" gradient pill button.
 *   5. A hidden circular progress ring that takes over once the button
 *      is pressed. The ring re-uses the same card - no reflow, the
 *      button just hides and the ring fades in.
 *   6. A "done" state with a check-mark animation and CTAs.
 *
 * Variables in scope from display_wizard_page():
 *   $scan   - result of AI_Search_Setup_Wizard::scan_content()
 *   $is_woo - class_exists( 'WooCommerce' )
 */

if ( ! defined( 'ABSPATH' ) ) exit;

require_once plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'class-quota-manager.php';

$quota_manager = new AI_Search_Quota_Manager();
$quota         = $quota_manager->get_quota_data();

$provider       = get_option( 'ai_search_provider', 'ai_service' );
$is_openai      = ( $provider === 'openai' );
$quota_is_known = is_array( $quota );

$pending_total = intval( $scan['pending'] );
$total         = intval( $scan['total'] );
$already       = max( 0, $total - $pending_total );

$advanced_url = admin_url( 'admin.php?page=ai-search&tab=content' );
$test_url     = admin_url( 'admin.php?page=ai-search&tab=test' );

// Total custom field count across all post types, for the summary line.
$field_count = 0;
foreach ( $scan['post_types'] as $meta ) {
    $field_count += count( $meta['fields'] );
}

$daily_exhausted = false;
if ( $quota_is_known ) {
    $daily_used  = intval( $quota['daily_usage'] );
    $daily_limit = intval( $quota['daily_limit'] );
    $daily_left  = max( 0, $daily_limit - $daily_used );
    $daily_exhausted = ! empty( $quota['daily_quota_exceeded'] );
    $total_left  = max( 0, intval( $quota['total_embeddings_limit'] ) - intval( $quota['total_embeddings_used'] ) );
}
?>

<div class="ai-search-sync-card">

    <?php if ( $pending_total === 0 && $total > 0 ) : ?>

        <div class="ai-search-sync-done-empty">
            <h2><?php esc_html_e( 'Everything is already synced.', 'ai-search' ); ?></h2>
            <p><?php
                /* translators: %s: number of items indexed */
                printf( esc_html__( '%s items are indexed with AI. New and updated content will sync automatically from now on.', 'ai-search' ), '<strong>' . number_format_i18n( $total ) . '</strong>' );
            ?></p>
            <p><a class="ai-search-sync-start" href="<?php echo esc_url( $test_url ); ?>" style="text-decoration:none;"><?php esc_html_e( 'Test your search now', 'ai-search' ); ?></a></p>
        </div>

    <?php elseif ( $total === 0 ) : ?>

        <div class="ai-search-sync-done-empty">
            <h2><?php esc_html_e( 'Nothing to sync yet.', 'ai-search' ); ?></h2>
            <p><?php esc_html_e( 'Publish some content first, then come back here.', 'ai-search' ); ?></p>
        </div>

    <?php else : ?>

        <p class="ai-search-sync-intro">
            <?php esc_html_e( 'AI Search will index every published item across every content type. Custom fields and product taxonomies are auto-detected — press the button and it starts.', 'ai-search' ); ?>
        </p>

        <div id="ai-search-sync-preview">

            <h3 class="ai-search-sync-h2"><?php esc_html_e( 'Ready to sync', 'ai-search' ); ?></h3>

            <div class="ai-search-sync-pills">
                <?php foreach ( $scan['post_types'] as $slug => $meta ) :
                    $preview_fields = array_slice( $meta['fields'], 0, 4 );
                    $more_fields    = max( 0, count( $meta['fields'] ) - count( $preview_fields ) );
                ?>
                    <div class="ai-search-sync-pill" data-cpt="<?php echo esc_attr( $slug ); ?>" data-pending="<?php echo esc_attr( $meta['pending'] ); ?>">
                        <div class="ai-search-sync-pill-check">&#10003;</div>
                        <div class="ai-search-sync-pill-label"><?php echo esc_html( $meta['label'] ); ?></div>
                        <div class="ai-search-sync-pill-count"><?php echo number_format_i18n( $meta['count'] ); ?></div>
                        <div class="ai-search-sync-pill-pending">
                            <?php
                            if ( $meta['pending'] > 0 ) {
                                /* translators: %s: number of items pending sync */
                                printf( esc_html__( '%s pending', 'ai-search' ), number_format_i18n( $meta['pending'] ) );
                            } else {
                                esc_html_e( 'already synced', 'ai-search' );
                            }
                            ?>
                        </div>
                        <div class="ai-search-sync-pill-count-progress" data-cpt-progress="<?php echo esc_attr( $slug ); ?>">0 / <?php echo number_format_i18n( $meta['pending'] ); ?></div>
                        <?php if ( ! empty( $preview_fields ) ) : ?>
                            <div class="ai-search-sync-pill-fields">
                                <?php echo esc_html( implode( ', ', $preview_fields ) ); ?>
                                <?php if ( $more_fields > 0 ) : ?>
                                    <span>+<?php echo intval( $more_fields ); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php elseif ( $slug !== 'attachment' ) : ?>
                            <div class="ai-search-sync-pill-fields ai-search-sync-pill-none"><?php esc_html_e( 'no custom fields', 'ai-search' ); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="ai-search-sync-features">
                <?php if ( $field_count > 0 ) : ?>
                    <span><strong><?php echo number_format_i18n( $field_count ); ?></strong> <?php esc_html_e( 'custom fields auto-detected', 'ai-search' ); ?></span>
                <?php endif; ?>
                <?php if ( $is_woo ) : ?>
                    <span><?php esc_html_e( 'Product categories and tags get their own vectors', 'ai-search' ); ?></span>
                <?php endif; ?>
                <span><?php esc_html_e( 'New and updated content will sync automatically', 'ai-search' ); ?></span>
            </div>

            <?php if ( $quota_is_known ) : ?>
                <div class="ai-search-sync-quota <?php echo $daily_exhausted ? 'is-exhausted' : ''; ?>">
                    <?php if ( $daily_exhausted ) : ?>
                        <p><strong><?php esc_html_e( 'Daily quota reached.', 'ai-search' ); ?></strong> <?php esc_html_e( 'Come back tomorrow to finish syncing, or switch to your own OpenAI key from the Advanced tab.', 'ai-search' ); ?></p>
                    <?php else : ?>
                        <p><?php
                            /* translators: 1: embeddings remaining this month, 2: remaining today */
                            printf( esc_html__( 'Quota available: %1$s this month, %2$s today.', 'ai-search' ),
                                '<strong>' . number_format_i18n( $total_left ) . '</strong>',
                                '<strong>' . number_format_i18n( $daily_left ) . '</strong>'
                            );
                        ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            // PREVIEW (not wired to backend yet): Smart embeddings trial offer.
            // Only pitched to Free users — Standard+ already have it.
            if ( ! AI_Search::plan_meets( 'standard' ) ) : ?>
            <div class="ai-search-smart-trial" id="ai-search-smart-trial">
                <div class="ai-search-smart-trial-sparkle">&#x2728;</div>
                <div class="ai-search-smart-trial-body">
                    <div class="ai-search-smart-trial-head">
                        <strong><?php esc_html_e( 'Boost this sync with Smart Matching', 'ai-search' ); ?></strong>
                        <span class="ai-search-smart-trial-pill"><?php esc_html_e( '14-day free trial', 'ai-search' ); ?></span>
                    </div>
                    <p class="ai-search-smart-trial-desc">
                        <?php esc_html_e( 'Up to 60% better semantic results. Our LLM enriches each item with 3-5 alternative phrasings before it is embedded — so "cheap sofa" starts matching "affordable couch", "linen trousers" matches "beige pants", and so on. One-time cost per item at sync, zero latency at search.', 'ai-search' ); ?>
                    </p>
                    <ul class="ai-search-smart-trial-perks">
                        <li><?php esc_html_e( 'Smart Matching on every item you sync', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Standard embedding model (text-embedding-3-large)', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Higher monthly quota during and after the trial', 'ai-search' ); ?></li>
                    </ul>
                    <div class="ai-search-smart-trial-actions">
                        <button type="button" class="ai-search-smart-trial-start" id="ai-search-smart-trial-start">
                            <?php esc_html_e( 'Start 14-day free trial', 'ai-search' ); ?>
                        </button>
                        <button type="button" class="ai-search-smart-trial-dismiss" id="ai-search-smart-trial-dismiss">
                            <?php esc_html_e( 'Not now', 'ai-search' ); ?>
                        </button>
                    </div>
                    <p class="ai-search-smart-trial-fine">
                        <?php esc_html_e( '14 days free on the annual plan, then €49/year. Cancel anytime from the plugin — no charge if you cancel before day 14.', 'ai-search' ); ?>
                    </p>
                </div>
            </div>
            <?php endif; ?>

            <div class="ai-search-sync-actions">
                <button type="button" class="ai-search-sync-start" id="ai-search-sync-start"<?php echo $daily_exhausted ? ' disabled' : ''; ?>>
                    <?php esc_html_e( 'Sync content', 'ai-search' ); ?>
                </button>
                <div>
                    <a href="<?php echo esc_url( $advanced_url ); ?>" class="ai-search-sync-advanced-link">
                        <?php esc_html_e( 'Only want to sync some fields? Advanced settings →', 'ai-search' ); ?>
                    </a>
                </div>
            </div>

            <?php // Inline CSS + no-op JS for the trial card. Promoted to the shared stylesheet when wiring up the trial backend. ?>
            <style>
            .ai-search-smart-trial {
                display: flex;
                gap: 16px;
                align-items: flex-start;
                background: linear-gradient(135deg, rgba(35,26,79,0.06) 0%, rgba(248,119,229,0.08) 100%);
                border: 1px solid rgba(248,119,229,0.3);
                border-radius: 14px;
                padding: 18px 20px;
                margin: 20px 0 24px;
                text-align: left;
            }
            .ai-search-smart-trial.is-hidden { display: none; }
            .ai-search-smart-trial-sparkle {
                font-size: 24px;
                line-height: 1;
                flex-shrink: 0;
                margin-top: 2px;
            }
            .ai-search-smart-trial-body { flex: 1; min-width: 0; }
            .ai-search-smart-trial-head {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 6px;
                flex-wrap: wrap;
            }
            .ai-search-smart-trial-head strong {
                font-size: 15px;
                color: #231a4f;
            }
            .ai-search-smart-trial-pill {
                display: inline-block;
                padding: 2px 10px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 600;
                letter-spacing: 0.02em;
                text-transform: uppercase;
                background-image: linear-gradient(135deg, #231a4f, #f877e5);
                color: #fff;
            }
            .ai-search-smart-trial-desc {
                margin: 0 0 8px;
                color: #4a4360;
                font-size: 13px;
                line-height: 1.55;
            }
            .ai-search-smart-trial-perks {
                margin: 0 0 12px;
                padding: 0;
                list-style: none;
                display: flex;
                gap: 12px 20px;
                flex-wrap: wrap;
                color: #4a4360;
                font-size: 12px;
            }
            .ai-search-smart-trial-perks li {
                margin: 0;
                padding-left: 18px;
                position: relative;
            }
            .ai-search-smart-trial-perks li:before {
                content: "\2713";
                color: #231a4f;
                font-weight: 700;
                position: absolute;
                left: 0;
                top: 0;
            }
            .ai-search-smart-trial-actions {
                display: flex;
                gap: 10px;
                align-items: center;
                flex-wrap: wrap;
            }
            .ai-search-smart-trial-start {
                background-image: linear-gradient(135deg, #231a4f 0%, #f877e5 100%);
                color: #fff;
                border: none;
                padding: 10px 20px;
                border-radius: 999px;
                font-weight: 600;
                font-size: 13px;
                cursor: pointer;
                box-shadow: 0 2px 6px rgba(35,26,79,0.18);
                transition: transform 0.12s ease, box-shadow 0.12s ease;
            }
            .ai-search-smart-trial-start:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(35,26,79,0.28);
            }
            .ai-search-smart-trial-dismiss {
                background: transparent;
                border: none;
                color: #777;
                font-size: 12px;
                cursor: pointer;
                padding: 10px 6px;
                text-decoration: underline;
            }
            .ai-search-smart-trial-dismiss:hover { color: #231a4f; }
            .ai-search-smart-trial-fine {
                margin: 10px 0 0;
                font-size: 11px;
                color: #777;
                line-height: 1.5;
            }
            </style>
            <script>
            (function(){
                var card = document.getElementById('ai-search-smart-trial');
                if (!card) return;
                var dismiss = document.getElementById('ai-search-smart-trial-dismiss');
                var start   = document.getElementById('ai-search-smart-trial-start');
                dismiss && dismiss.addEventListener('click', function(){
                    card.classList.add('is-hidden');
                });
                start && start.addEventListener('click', function(){
                    // Hand off to the existing Upgrade tab — it owns the
                    // Stripe checkout + trial activation flow. When the
                    // user comes back on Standard, Smart embeddings is
                    // live automatically via the gating helpers.
                    window.location.href = '<?php echo esc_js( admin_url( 'admin.php?page=ai-search&tab=upgrade&utm_source=wizard&utm_medium=smart_trial' ) ); ?>';
                });
            })();
            </script>

        </div>

        <div id="ai-search-sync-runtime" class="ai-search-sync-ring-wrap">
            <div class="ai-search-sync-ring">
                <svg viewBox="0 0 100 100">
                    <defs>
                        <linearGradient id="ai-search-ring-grad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#231a4f" />
                            <stop offset="100%" stop-color="#f877e5" />
                        </linearGradient>
                    </defs>
                    <circle class="ai-search-sync-ring-track" cx="50" cy="50" r="44"></circle>
                    <circle class="ai-search-sync-ring-fill"  cx="50" cy="50" r="44"
                            stroke-dasharray="276.46" stroke-dashoffset="276.46" id="ai-search-sync-ring-fill"></circle>
                </svg>
                <div class="ai-search-sync-ring-inner">
                    <div class="ai-search-sync-ring-percent" id="ai-search-sync-ring-percent">0%</div>
                    <div class="ai-search-sync-ring-count"   id="ai-search-sync-ring-count">0 / <?php echo intval( $pending_total ); ?></div>
                    <div class="ai-search-sync-ring-check">&#10003;</div>
                </div>
            </div>
            <div class="ai-search-sync-ring-label" id="ai-search-sync-ring-label"><?php esc_html_e( 'Getting ready…', 'ai-search' ); ?></div>
        </div>

        <div id="ai-search-sync-done-actions" class="ai-search-sync-done-actions">
            <a href="<?php echo esc_url( $test_url ); ?>" class="ai-search-sync-start"><?php esc_html_e( 'Test your search now', 'ai-search' ); ?></a>
        </div>

        <div class="ai-search-sync-error" id="ai-search-sync-error">
            <p id="ai-search-sync-error-msg"></p>
        </div>

    <?php endif; ?>
</div>

<?php if ( $pending_total > 0 ) : ?>
<script>
(function($){
    var nonce   = '<?php echo esc_js( wp_create_nonce( 'ai_search_wizard_generate' ) ); ?>';
    var doneUrl = '<?php echo esc_js( admin_url( 'admin.php?page=ai-search&setup=wizard&completed=true' ) ); ?>';

    // 2*PI*r (r=44) = 276.46 - matches the CSS stroke-dasharray value.
    var RING_LENGTH = 276.46;

    var $btn         = $('#ai-search-sync-start');
    var $preview     = $('#ai-search-sync-preview');
    var $runtime     = $('#ai-search-sync-runtime');
    var $doneActions = $('#ai-search-sync-done-actions');
    var $ringFill    = $('#ai-search-sync-ring-fill');
    var $ringPct     = $('#ai-search-sync-ring-percent');
    var $ringCount   = $('#ai-search-sync-ring-count');
    var $ringLabel   = $('#ai-search-sync-ring-label');
    var $error       = $('#ai-search-sync-error');
    var $errorMsg    = $('#ai-search-sync-error-msg');

    var plan            = null;   // [ { cpt, label, pending } ]
    var planIndex       = 0;
    var processedGlobal = 0;
    var totalGlobal     = 0;
    var skippedIds      = [];

    function updateRing(pct) {
        var offset = RING_LENGTH * (1 - Math.min(1, pct / 100));
        $ringFill.attr('stroke-dashoffset', offset);
        $ringPct.text(Math.round(pct) + '%');
    }

    function updateCount(processed, total) {
        $ringCount.text(processed + ' / ' + total);
    }

    function markPillCurrent(cpt) {
        $('.ai-search-sync-pill').removeClass('is-current');
        if (cpt) {
            $('.ai-search-sync-pill[data-cpt="' + cpt + '"]').addClass('is-current');
        }
    }

    function markPillDone(cpt) {
        $('.ai-search-sync-pill[data-cpt="' + cpt + '"]').removeClass('is-current').addClass('is-done');
    }

    function updatePillProgress(cpt, current, total) {
        $('[data-cpt-progress="' + cpt + '"]').text(current + ' / ' + total);
    }

    $btn.on('click', function(e){
        e.preventDefault();
        $btn.prop('disabled', true);
        $error.removeClass('is-visible');
        $preview.hide();
        $runtime.addClass('is-visible');
        $ringLabel.text('<?php echo esc_js( __( 'Applying defaults…', 'ai-search' ) ); ?>');

        $.post(ajaxurl, {
            action: 'ai_search_wizard_prepare_sync',
            nonce: nonce
        }).done(function(response){
            if (!response || !response.success) {
                fail((response && response.data && response.data.message) || '<?php echo esc_js( __( 'Could not prepare sync.', 'ai-search' ) ); ?>');
                return;
            }
            var data = response.data;

            plan = [];
            $.each(data.plan || {}, function(slug, meta){
                if (parseInt(meta.pending, 10) > 0) {
                    plan.push({
                        cpt:     slug,
                        label:   meta.label,
                        pending: parseInt(meta.pending, 10)
                    });
                    totalGlobal += parseInt(meta.pending, 10);
                }
            });

            if (plan.length === 0) { finish(); return; }

            planIndex       = 0;
            processedGlobal = 0;
            updateCount(0, totalGlobal);
            updateRing(0);
            runCurrentCpt();
        }).fail(function(){
            fail('<?php echo esc_js( __( 'Network error while preparing sync.', 'ai-search' ) ); ?>');
        });
    });

    function runCurrentCpt() {
        var entry = plan[planIndex];
        if (!entry) return finish();

        skippedIds = [];
        markPillCurrent(entry.cpt);
        $ringLabel.text('<?php echo esc_js( __( 'Syncing', 'ai-search' ) ); ?> ' + entry.label);
        updatePillProgress(entry.cpt, 0, entry.pending);
        runBatch(entry, 0, 0);
    }

    function runBatch(entry, cptProcessed, offset) {
        $.post(ajaxurl, {
            action:  'ai_search_wizard_generate_batch',
            nonce:   nonce,
            cpt:     entry.cpt,
            limit:   entry.pending,
            offset:  offset,
            exclude: skippedIds
        }).done(function(response){
            if (!response || !response.success) {
                fail((response && response.data && response.data.message) || '<?php echo esc_js( __( 'Sync failed mid-run.', 'ai-search' ) ); ?>');
                return;
            }
            var data     = response.data;
            var advanced = (data.processed || 0) + (data.skipped || 0);
            cptProcessed    += advanced;
            processedGlobal += advanced;

            if (data.skipped_ids && data.skipped_ids.length) {
                skippedIds = skippedIds.concat(data.skipped_ids);
            }

            var pct = totalGlobal > 0 ? (processedGlobal / totalGlobal) * 100 : 0;
            updateRing(pct);
            updateCount(processedGlobal, totalGlobal);
            updatePillProgress(entry.cpt, cptProcessed, entry.pending);

            if (data.quota_hit) {
                fail('<?php echo esc_js( __( 'Daily quota reached. Everything synced so far is saved — come back tomorrow to finish, or continue from AI Search → Sync with AI.', 'ai-search' ) ); ?>', true);
                return;
            }
            if (data.error_code) {
                fail((data.error_message || '<?php echo esc_js( __( 'Sync failed.', 'ai-search' ) ); ?>') + ' <?php echo esc_js( __( 'Synced items are saved — fix the cause and continue from AI Search → Sync with AI.', 'ai-search' ) ); ?>', true);
                return;
            }

            if (data.done || cptProcessed >= entry.pending) {
                markPillDone(entry.cpt);
                planIndex++;
                runCurrentCpt();
                return;
            }

            runBatch(entry, cptProcessed, offset + advanced);
        }).fail(function(){
            fail('<?php echo esc_js( __( 'Network hiccup. Progress is saved — try again from AI Search → Sync with AI.', 'ai-search' ) ); ?>', true);
        });
    }

    function finish() {
        updateRing(100);
        updateCount(processedGlobal, totalGlobal);
        $runtime.addClass('is-done');
        $ringLabel.text('<?php echo esc_js( __( 'All synced!', 'ai-search' ) ); ?>');
        $doneActions.addClass('is-visible');
        // v1.42.0: no more auto-redirect. The done state (check mark
        // ring + "Test your search now" CTA) stays put so the user can
        // read it and choose the next step. doneUrl is kept in scope
        // for anyone who wants to wire it into a follow-up action.
    }

    function fail(msg, keepRing) {
        $errorMsg.text(msg);
        $error.addClass('is-visible');
        if (!keepRing) {
            $runtime.removeClass('is-visible');
            $preview.show();
        }
        $btn.prop('disabled', false);
    }
})(jQuery);
</script>
<?php endif; ?>
