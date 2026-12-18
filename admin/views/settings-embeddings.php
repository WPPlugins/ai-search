<?php
/**
 * Embeddings Settings Tab View
 *
 * v1.42.0: sync runs via AJAX in batches of 20 (see wp_ajax_ai_search_generate_batch),
 * so a store with 5000+ posts no longer times out mid-request. The final report
 * is assembled entirely client-side from per-batch responses; the older
 * `ai_search_generation_report` transient and `?embeddings_generated=1`
 * redirect are gone.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// v1.43.0: Smart embeddings save handler. Separate form from the AJAX
// Sync form below so a save round-trips cleanly without touching the
// sync UI state. Only persists when the plan allows it — tampered Free
// submits are silently dropped.
if ( isset( $_POST['ai_search_smart_save'] ) && check_admin_referer( 'ai_search_save_smart' ) ) {
    if ( AI_Search::plan_meets( 'standard' ) ) {
        $smart_new = ! empty( $_POST['ai_search_smart_embeddings'] );
        update_option( 'ai_search_smart_embeddings', $smart_new );
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Smart Matching setting saved.', 'ai-search' ) . '</p></div>';
    }
}
?>

<?php
// Index coverage: published items per searchable post type vs. items
// that already have an embedding (v1.29.0).
//
// v1.43.0: wrapped in a 1-hour transient and invalidated on any publish/
// delete/edit via `ai_search_bust_index_status_cache()` (registered in
// ai-search.php). On a 10k-post site the two JOIN+GROUP BY queries cost
// 500ms-2s per tab load; a cached snapshot drops that to microseconds.
global $wpdb;
$ai_status_types = get_post_types( [ 'public' => true, 'exclude_from_search' => false ], 'objects' );
unset( $ai_status_types['attachment'] );

$ai_status_cache_key = 'ai_search_index_status_v1';
$ai_status_cached    = get_transient( $ai_status_cache_key );

if ( is_array( $ai_status_cached ) && isset( $ai_status_cached['rows'], $ai_status_cached['models'] ) ) {
    $ai_status_rows     = $ai_status_cached['rows'];
    $ai_status_by_model = $ai_status_cached['models'];
} else {
    $ai_status_rows = $wpdb->get_results(
        "SELECT p.post_type,
                COUNT(*) AS total,
                SUM( CASE WHEN pm.post_id IS NULL THEN 0 ELSE 1 END ) AS indexed
         FROM {$wpdb->posts} p
         LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_ai_search_embedding'
         WHERE p.post_status = 'publish'
         GROUP BY p.post_type",
        OBJECT_K
    );

    // v1.35.0: per-model breakdown per post type. Posts embedded before 1.35
    // do not have the _ai_search_embedding_model sidecar - they show up in
    // the "unknown" bucket and get resolved the moment the user regenerates.
    $ai_model_rows = $wpdb->get_results(
        "SELECT p.post_type,
                COALESCE( mm.meta_value, '' ) AS model,
                COUNT(*) AS c
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_ai_search_embedding'
         LEFT  JOIN {$wpdb->postmeta} mm ON mm.post_id = p.ID AND mm.meta_key = '_ai_search_embedding_model'
         WHERE p.post_status = 'publish'
         GROUP BY p.post_type, model"
    );
    $ai_status_by_model = [];
    foreach ( (array) $ai_model_rows as $r ) {
        $pt      = (string) $r->post_type;
        $model   = (string) $r->model;
        $bucket  = 'unknown';
        if ( 'text-embedding-3-large' === $model ) {
            $bucket = 'large';
        } elseif ( 'text-embedding-3-small' === $model ) {
            $bucket = 'small';
        }
        if ( ! isset( $ai_status_by_model[ $pt ] ) ) {
            $ai_status_by_model[ $pt ] = [ 'large' => 0, 'small' => 0, 'unknown' => 0 ];
        }
        $ai_status_by_model[ $pt ][ $bucket ] += (int) $r->c;
    }

    set_transient( $ai_status_cache_key, [
        'rows'   => $ai_status_rows,
        'models' => $ai_status_by_model,
    ], HOUR_IN_SECONDS );
}

$ai_status_pending = 0;
?>
<div class="ai-search-panel">
<h2><?php esc_html_e( 'Index status', 'ai-search' ); ?></h2>
<table class="widefat striped ai-search-maxw">
    <thead>
        <tr>
            <th><?php esc_html_e( 'Content type', 'ai-search' ); ?></th>
            <th><?php esc_html_e( 'Indexed', 'ai-search' ); ?></th>
            <th><?php esc_html_e( 'By model', 'ai-search' ); ?></th>
            <th><?php esc_html_e( 'Needs AI sync', 'ai-search' ); ?></th>
        </tr>
    </thead>
    <tbody>
    <?php
    $ai_status_unknown_total = 0;
    foreach ( $ai_status_types as $ai_status_type ) :
        $row     = isset( $ai_status_rows[ $ai_status_type->name ] ) ? $ai_status_rows[ $ai_status_type->name ] : null;
        $total   = $row ? (int) $row->total : 0;
        $indexed = $row ? (int) $row->indexed : 0;
        $missing = max( 0, $total - $indexed );
        $ai_status_pending += $missing;
        if ( 0 === $total ) {
            continue;
        }
        $models = isset( $ai_status_by_model[ $ai_status_type->name ] )
            ? $ai_status_by_model[ $ai_status_type->name ]
            : [ 'large' => 0, 'small' => 0, 'unknown' => 0 ];
        $ai_status_unknown_total += $models['unknown'];
        ?>
        <tr>
            <td><?php echo esc_html( $ai_status_type->labels->name ); ?></td>
            <td><?php
                /* translators: 1: indexed count, 2: total count */
                printf( esc_html__( '%1$s of %2$s', 'ai-search' ), esc_html( number_format_i18n( $indexed ) ), esc_html( number_format_i18n( $total ) ) );
            ?></td>
            <td><?php
                if ( 0 === $indexed ) {
                    echo '<span class="ai-search-muted">&mdash;</span>';
                } else {
                    $parts = [];
                    if ( $models['large'] > 0 ) {
                        $parts[] = '<strong>' . esc_html( number_format_i18n( $models['large'] ) ) . '</strong> ' . esc_html__( 'on large', 'ai-search' );
                    }
                    if ( $models['small'] > 0 ) {
                        $parts[] = '<strong>' . esc_html( number_format_i18n( $models['small'] ) ) . '</strong> ' . esc_html__( 'on small', 'ai-search' );
                    }
                    if ( $models['unknown'] > 0 ) {
                        $parts[] = '<span class="ai-search-muted">' . esc_html( number_format_i18n( $models['unknown'] ) ) . ' ' . esc_html__( 'unknown', 'ai-search' ) . '</span>';
                    }
                    echo wp_kses(
                        implode( ' &middot; ', $parts ),
                        [ 'strong' => [], 'span' => [ 'class' => true ] ]
                    );
                }
            ?></td>
            <td><?php
                if ( $missing > 0 ) {
                    echo '<strong>' . esc_html( number_format_i18n( $missing ) ) . '</strong>';
                } else {
                    echo '<span class="ai-search-muted">' . esc_html__( 'Up to date', 'ai-search' ) . '</span>';
                }
            ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php if ( $ai_status_unknown_total > 0 ) : ?>
    <p class="description"><?php
        printf(
            /* translators: %s: number of posts whose embedding was made before 1.35.0 */
            esc_html__( '%s posts were indexed before this version started recording the model. Regenerate them (see the checkbox below) to fill in the "By model" column.', 'ai-search' ),
            '<strong>' . esc_html( number_format_i18n( $ai_status_unknown_total ) ) . '</strong>'
        );
    ?></p>
<?php endif; ?>
<?php if ( $ai_status_pending > 0 ) : ?>
    <p class="description"><?php
        /* translators: %s: number of items without an embedding */
        printf( esc_html__( '%s published items are not synced with AI yet. Sync them below - new content is synced automatically when published.', 'ai-search' ), '<strong>' . esc_html( number_format_i18n( $ai_status_pending ) ) . '</strong>' );
    ?></p>
<?php else : ?>
    <p class="description"><?php esc_html_e( 'Everything is indexed. New content is indexed automatically when published.', 'ai-search' ); ?></p>
<?php endif; ?>
</div>

<?php
// v1.43.0: Smart embeddings panel. Sits between the index-status table
// and the Sync form because it directly affects HOW new/re-synced items
// get embedded — the admin reads it in the natural flow of "what will
// Sync do when I press the button below?".
$smart_enabled = (bool) get_option( 'ai_search_smart_embeddings', false );
$smart_locked  = ! AI_Search::plan_meets( 'standard' );
?>
<div class="ai-search-panel">
    <h2 style="display:flex;align-items:center;gap:.4rem;margin-top:0;">
        <?php esc_html_e( 'Smart Matching', 'ai-search' ); ?>
        <?php if ( $smart_locked ) AI_Search::feature_lock_badge( 'standard' ); ?>
    </h2>
    <p class="description" style="margin-bottom:1rem;">
        <?php esc_html_e( 'Up to 60% better semantic results. Our LLM enriches each product with 3-5 alternative phrasings before the vector is generated — so queries like "cheap sofa" start matching products titled "affordable couch". The enrichment runs once per item at publish or sync time, then is cached forever. Zero latency added to your visitor\'s search.', 'ai-search' ); ?>
    </p>
    <form method="post" action="">
        <?php wp_nonce_field( 'ai_search_save_smart' ); ?>
        <input type="hidden" name="ai_search_smart_save" value="1">
        <div class="ai-search-field<?php echo $smart_locked ? ' is-locked' : ''; ?>" style="display:flex;align-items:flex-start;gap:.6rem;margin-bottom:1rem;">
            <input type="checkbox"
                   id="ai_search_smart_embeddings"
                   name="ai_search_smart_embeddings"
                   value="1"
                   <?php checked( $smart_enabled && ! $smart_locked ); ?>
                   <?php disabled( $smart_locked ); ?>
                   style="margin-top:3px;">
            <label for="ai_search_smart_embeddings" style="line-height:1.5;">
                <strong><?php esc_html_e( 'Enable Smart Matching for new publishes and future syncs', 'ai-search' ); ?></strong><br>
                <span class="description">
                    <?php esc_html_e( 'When on, every item published or re-synced goes through LLM enrichment before being embedded. Items already synced stay as-is until you re-sync them below (tick "Re-sync posts that are already synced").', 'ai-search' ); ?>
                </span>
            </label>
        </div>
        <?php if ( ! $smart_locked ) : ?>
            <button type="submit" class="button button-secondary"><?php esc_html_e( 'Save Smart Matching setting', 'ai-search' ); ?></button>
        <?php endif; ?>
    </form>
</div>

<?php
// v1.47.0: on Standard+ the Sync button also pushes to Fast Search in the
// same batch, so the merchant has one unified action instead of two separate
// buttons that both looked necessary. The hint tells them what else is
// happening behind the scenes without demanding they understand it.
$ai_fs_hint = class_exists( 'AI_Search_Fast_Search' ) && AI_Search_Fast_Search::is_enabled();
?>
<div class="ai-search-panel">
<h2><?php esc_html_e( 'Sync content with AI', 'ai-search' ); ?></h2>
<p><?php esc_html_e( 'Pick a post type (and optionally a taxonomy) and AI Search will sync each item — every synced item becomes findable through semantic search.', 'ai-search' ); ?></p>
<?php if ( $ai_fs_hint ) : ?>
    <p class="description" style="margin:0 0 1rem 0;">
        <?php esc_html_e( 'On your plan, Sync also sends each item to our Fast Search cloud index so your visitors get sub-30ms semantic results. One click, both layers covered.', 'ai-search' ); ?>
    </p>
<?php endif; ?>

<?php
// v1.42.0: form is here for its `submit` event, not to actually POST. Inline
// JS below prevents the default and drives a batched AJAX loop instead —
// no more server-side long-running requests, no more shared-host timeouts
// on catalogues with 500+ posts.
?>
<form method="post" action="" id="ai-search-generate-form">
    <div class="ai-search-note" style="margin-bottom: 1rem;">
        <p style="margin: 0;">
            <label style="display: flex; gap: 0.5rem; align-items: flex-start; cursor: pointer;">
                <input type="checkbox" name="regenerate" value="1" style="margin-top: 3px;">
                <span>
                    <strong><?php esc_html_e( 'Re-sync posts that are already synced', 'ai-search' ); ?></strong><br>
                    <span style="color: #6c757d; font-size: 12px;">
                        <?php esc_html_e( 'Use this after upgrading your plan to re-sync existing content on the new model (Standard/Pro = text-embedding-3-large). Every post in the selected type and taxonomy will be re-synced, replacing its previous vector.', 'ai-search' ); ?>
                    </span>
                </span>
            </label>
        </p>
    </div>

    <?php
    $form_id = 'ai-search-generate';
    $nonce_action = 'ai_search_generate_batch';
    $button_text = __( 'Sync content with AI', 'ai-search' );
    $button_loading_text = __( 'Syncing…', 'ai-search' );
    $show_limit = true;
    $button_class = 'button-primary';
    include plugin_dir_path( __FILE__ ) . 'components/cpt-taxonomy-selector.php';
    ?>
</form>

<?php
// v1.42.0: if a run was in flight when the page was closed, the server
// left its state in a 30-min transient. Serialise it into a global the
// JS driver picks up on DOM ready — refresh mid-sync resumes exactly
// where it stopped instead of losing the progress card.
$__sync_state = get_transient( 'ai_search_sync_run' );
if ( is_array( $__sync_state ) && ! empty( $__sync_state['cpt'] ) ) :
?>
<script>window.aiSearchSyncResume = <?php echo wp_json_encode( $__sync_state ); ?>;</script>
<?php endif; ?>

<?php // Progress + summary area, hidden until Sync is pressed. ?>
<div id="ai-search-generate-progress" class="ai-search-note" style="display:none;margin-top:1rem;">
    <p style="margin:0 0 .5rem 0;">
        <strong id="ai-search-generate-status"><?php esc_html_e( 'Starting…', 'ai-search' ); ?></strong>
        <span id="ai-search-generate-counter" style="color:#6c757d;font-size:12px;margin-left:.5rem;"></span>
    </p>
    <div style="background:#e5e5e5;border-radius:4px;height:10px;overflow:hidden;">
        <div id="ai-search-generate-bar" style="background:linear-gradient(90deg,#231a4f,#f877e5);height:100%;width:0;transition:width .25s ease;"></div>
    </div>
    <p style="margin:.5rem 0 0 0;font-size:12px;color:#6c757d;">
        <?php esc_html_e( 'You can leave this page — progress is saved after each batch. If you close the tab mid-run, come back and press Sync again to continue where it stopped.', 'ai-search' ); ?>
    </p>
</div>
<div id="ai-search-generate-summary" style="display:none;margin-top:1rem;"></div>
</div>

<script>
(function($){
    var nonce = '<?php echo esc_js( wp_create_nonce( 'ai_search_wizard_generate' ) ); ?>';

    var $form     = $('#ai-search-generate-form');
    var $btn      = $form.find('.ai-search-submit-btn');
    var $progress = $('#ai-search-generate-progress');
    var $bar      = $('#ai-search-generate-bar');
    var $status   = $('#ai-search-generate-status');
    var $counter  = $('#ai-search-generate-counter');
    var $summary  = $('#ai-search-generate-summary');

    // Per-run stats accumulated across all AJAX batches so we can show
    // one summary at the end instead of a page reload (v1.42.0).
    var stats;
    var skippedIds;
    // Progress denominator. Starts as the user's chosen limit and gets
    // narrowed on the first batch response if the CPT actually has less
    // pending than the limit — so "18 / 1000" becomes "18 / 18".
    var progressTotal;

    function resetStats() {
        stats = {
            processed:     0,
            skipped:       0,
            fast_pushed:   0,
            ok_titles:     [],
            failed:        [],
            error_code:    '',
            error_message: '',
            quota_hit:     false
        };
        skippedIds = [];
    }

    function updateProgress(done, total) {
        var pct = total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 0;
        $bar.css('width', pct + '%');
        $counter.text(done + ' / ' + total + '  (' + pct + '%)');
    }

    $form.on('submit', function(e){
        e.preventDefault();
        e.stopImmediatePropagation();

        resetStats();
        $summary.hide().empty();

        var cpt        = $('#ai-search-generate-cpt').val();
        var taxonomy   = $('#ai-search-generate-taxonomy').val() || '';
        var termId     = parseInt($('#ai-search-generate-term').val(), 10) || 0;
        var limit      = parseInt($('#ai-search-generate-limit').val(), 10) || 100;
        var regenerate = $form.find('input[name="regenerate"]:checked').length > 0;

        if (!cpt) {
            alert('<?php echo esc_js( __( 'Please pick a post type first.', 'ai-search' ) ); ?>');
            $btn.removeClass('loading').prop('disabled', false);
            return;
        }

        $btn.addClass('loading').prop('disabled', true);
        $status.text('<?php echo esc_js( __( 'Syncing…', 'ai-search' ) ); ?>');
        progressTotal = limit;
        updateProgress(0, progressTotal);
        $progress.show();

        runBatch({
            cpt:        cpt,
            taxonomy:   taxonomy,
            term_id:    termId,
            limit:      limit,
            regenerate: regenerate ? 1 : 0,
            offset:     0
        });
    });

    function runBatch(cfg) {
        $.post(ajaxurl, {
            action:            'ai_search_generate_batch',
            nonce:             nonce,
            cpt:               cfg.cpt,
            limit:             cfg.limit,
            offset:            cfg.offset,
            regenerate:        cfg.regenerate,
            taxonomy:          cfg.taxonomy,
            term_id:           cfg.term_id,
            exclude:           skippedIds,
            // Echo the accumulator back so the server-side resume
            // transient always holds the full running total, not just
            // whatever the last batch happened to process.
            resume_processed:  stats.processed,
            resume_ok_titles:  stats.ok_titles,
            resume_failed:     stats.failed
        }).done(function(response){
            if (!response || !response.success) {
                var msg = (response && response.data && response.data.message)
                    ? response.data.message
                    : '<?php echo esc_js( __( 'Sync failed mid-run.', 'ai-search' ) ); ?>';
                stats.error_code    = 'ajax_error';
                stats.error_message = msg;
                finish();
                return;
            }
            var d = response.data;

            // First batch tells us the actual matching total. Narrow the
            // denominator when the CPT holds fewer than the user's limit.
            if (typeof d.total_pending === 'number' && d.total_pending >= 0) {
                progressTotal = Math.max(1, Math.min(cfg.limit, d.total_pending));
            }

            stats.processed   += (d.processed   || 0);
            stats.skipped     += (d.skipped     || 0);
            stats.fast_pushed += (d.fast_pushed || 0);
            if (d.ok_titles && d.ok_titles.length) {
                // Cap what we keep in memory so a 10k-post run doesn't
                // balloon the browser tab. We only show the first 50
                // titles in the summary anyway.
                if (stats.ok_titles.length < 200) {
                    stats.ok_titles = stats.ok_titles.concat(d.ok_titles).slice(0, 200);
                }
            }
            if (d.failed && d.failed.length) {
                stats.failed = stats.failed.concat(d.failed).slice(0, 200);
            }
            if (d.skipped_ids && d.skipped_ids.length) {
                skippedIds = skippedIds.concat(d.skipped_ids);
                if (skippedIds.length > 1000) {
                    skippedIds = skippedIds.slice(-1000);
                }
            }

            var advanced = (d.processed || 0) + (d.skipped || 0);
            cfg.offset += advanced;
            updateProgress(cfg.offset, progressTotal);

            if (d.error_code) {
                stats.error_code    = d.error_code;
                stats.error_message = d.error_message || '';
                stats.quota_hit     = !!d.quota_hit;
                finish();
                return;
            }

            if (d.done) {
                finish();
                return;
            }

            runBatch(cfg);
        }).fail(function(){
            stats.error_code    = 'network_error';
            stats.error_message = '<?php echo esc_js( __( 'Network hiccup. Try Sync again to resume — items already synced are kept.', 'ai-search' ) ); ?>';
            finish();
        });
    }

    function finish() {
        $btn.removeClass('loading').prop('disabled', false);

        // The user picks a limit (50/100/…/1000) but the CPT may hold
        // fewer than that. When the server says "done" before we hit
        // the limit, re-scale the bar to the real work total so a run
        // that processed 18/18 doesn't display 18/1000 (2%).
        var okCount     = stats.processed;
        var failedCount = stats.failed.length;
        var totalTried  = okCount + failedCount;
        var realTotal   = Math.max(1, totalTried);
        $bar.css('width', '100%');
        $counter.text(totalTried + ' / ' + realTotal + '  (100%)');
        var html = '';

        var cls;
        var msg;
        if (stats.error_code) {
            cls = 'notice-error';
            msg = '<?php echo esc_js( __( 'Sync stopped early.', 'ai-search' ) ); ?> ' + escapeHtml(stats.error_message || stats.error_code);
        } else if (totalTried === 0) {
            cls = 'notice-info';
            msg = '<?php echo esc_js( __( 'Nothing to do: every published item of the selected type is already synced.', 'ai-search' ) ); ?>';
        } else if (failedCount === 0) {
            cls = 'notice-success';
            msg = '<?php echo esc_js( __( 'Sync finished successfully.', 'ai-search' ) ); ?>';
        } else if (okCount === 0) {
            cls = 'notice-error';
            msg = '<?php echo esc_js( __( 'Every item failed to sync — check the details below.', 'ai-search' ) ); ?>';
        } else {
            cls = 'notice-warning';
            msg = '<?php echo esc_js( __( 'Sync finished with some failures.', 'ai-search' ) ); ?>';
        }
        html += '<div class="notice ' + cls + '"><p><strong>' + msg + '</strong> ';
        html += '(<?php echo esc_js( __( 'synced', 'ai-search' ) ); ?>: ' + okCount;
        html += ', <?php echo esc_js( __( 'failed', 'ai-search' ) ); ?>: ' + failedCount + ')';
        if (stats.fast_pushed > 0) {
            html += '<br><span class="description"><?php echo esc_js( __( 'Also pushed to Fast Search:', 'ai-search' ) ); ?> ' + stats.fast_pushed + '</span>';
        }
        html += '</p></div>';

        if (failedCount > 0) {
            var groups = {};
            $.each(stats.failed, function(_, f){
                var code = f.code || 'unknown';
                if (!groups[code]) groups[code] = { message: f.message || '', titles: [] };
                groups[code].titles.push(f.title || ('#' + f.id));
            });
            html += '<div class="notice notice-error"><p><strong><?php echo esc_js( __( 'Why items failed:', 'ai-search' ) ); ?></strong></p><ul class="ai-search-list">';
            $.each(groups, function(code, g){
                var titles = g.titles.slice(0, 5);
                var more   = g.titles.length - titles.length;
                var summary = titles.map(escapeHtml).join(', ');
                if (more > 0) summary += ' <?php echo esc_js( __( 'and', 'ai-search' ) ); ?> ' + more + ' <?php echo esc_js( __( 'more', 'ai-search' ) ); ?>';
                html += '<li><code>' + escapeHtml(code) + '</code> — ' + escapeHtml(g.message);
                html += '<br><span class="description">' + summary + '</span></li>';
            });
            html += '</ul></div>';
        }

        if (okCount > 0 && stats.ok_titles.length > 0) {
            var shownTitles = stats.ok_titles.slice(0, 50);
            html += '<details class="ai-search-maxw"><summary>';
            html += '<?php echo esc_js( __( 'Show synced items', 'ai-search' ) ); ?> (' + shownTitles.length + (stats.ok_titles.length > 50 ? '+' : '') + ')';
            html += '</summary><ul class="ai-search-list">';
            $.each(shownTitles, function(_, t){ html += '<li>' + escapeHtml(t) + '</li>'; });
            html += '</ul></details>';
        }

        $summary.html(html).show();
        $status.text('<?php echo esc_js( __( 'Done.', 'ai-search' ) ); ?>');
    }

    function escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Auto-resume: if the server left a run state in the transient,
    // rehydrate the accumulator and keep the loop going from the last
    // offset. Same flow as clicking Sync, minus the form read (we use
    // the saved config).
    $(function(){
        if (!window.aiSearchSyncResume || !window.aiSearchSyncResume.cpt) return;
        var r = window.aiSearchSyncResume;

        resetStats();
        stats.processed = parseInt(r.run_processed, 10) || 0;
        stats.ok_titles = Array.isArray(r.run_ok_titles) ? r.run_ok_titles.slice(0, 200) : [];
        stats.failed    = Array.isArray(r.run_failed)    ? r.run_failed.slice(0, 200)    : [];
        skippedIds      = Array.isArray(r.skipped_ids)   ? r.skipped_ids.slice(-1000)    : [];

        var savedLimit = parseInt(r.limit, 10) || 100;
        var savedTotal = (typeof r.total_pending === 'number') ? r.total_pending : null;
        progressTotal  = savedTotal !== null
            ? Math.max(1, Math.min(savedLimit, savedTotal))
            : savedLimit;

        var doneCount = stats.processed + stats.failed.length;
        $btn.addClass('loading').prop('disabled', true);
        $status.text('<?php echo esc_js( __( 'Resuming previous sync…', 'ai-search' ) ); ?>');
        updateProgress(doneCount, progressTotal);
        $progress.show();

        runBatch({
            cpt:        String(r.cpt),
            taxonomy:   String(r.taxonomy || ''),
            term_id:    parseInt(r.term_id, 10) || 0,
            limit:      savedLimit,
            regenerate: r.regenerate ? 1 : 0,
            offset:     parseInt(r.offset, 10) || 0
        });
    });
})(jQuery);
</script>

<?php
// v1.47.0: the standalone "Push to Fast Search" panel is gone - Sync with AI
// now pushes to the cloud index in the same batch, so there's no second
// button to confuse merchants. The AJAX handler for direct backfill is
// still registered (wp_ajax_ai_search_fast_backfill_batch) for future
// surfaces (CLI, support tooling) that may want to drive it directly.
