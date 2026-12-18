<?php
/**
 * Test search tab view.
 *
 * The "does this actually work" moment. Merchants who install the plugin,
 * complete the wizard, and want to feel the difference on their own
 * content come here. Three sections:
 *
 *   1. Sync status per post type — what's ready to be tested against.
 *   2. Comparison bench — same query run with and without the AI filter,
 *      side by side. Threshold slider tweaks results live.
 *   3. Plain-language explainer — the plugin works in the background;
 *      keep your theme's native search widget, results improve silently.
 *
 * @since 1.38.0
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;

// ---------------------------------------------------------------------
// Sync status per post type
// ---------------------------------------------------------------------
// One row per public post type with a count of published posts and how
// many carry the `_ai_search_embedding` meta. LEFT JOIN so unsynced
// items are included in the total.
$post_types = get_post_types( [ 'public' => true, 'exclude_from_search' => false ], 'objects' );
$sync_rows  = [];
$any_unsynced = false;
foreach ( $post_types as $slug => $obj ) {
    $total = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = %s",
        $slug
    ) );
    if ( 0 === $total ) continue;
    $synced = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(DISTINCT p.ID)
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
         WHERE p.post_status = 'publish' AND p.post_type = %s
           AND pm.meta_key = '_ai_search_embedding'",
        $slug
    ) );
    $pending = max( 0, $total - $synced );
    if ( $pending > 0 ) $any_unsynced = true;
    $sync_rows[] = [
        'slug'    => $slug,
        'label'   => $obj->labels->name ?: $slug,
        'total'   => $total,
        'synced'  => $synced,
        'pending' => $pending,
    ];
}

$current_threshold = (float) get_option( 'ai_search_similarity_threshold', 0.30 );
$ajax_nonce        = wp_create_nonce( 'ai_search_test_query' );
$ajax_url          = admin_url( 'admin-ajax.php' );
$indexing_url      = admin_url( 'admin.php?page=ai-search&tab=indexing' );
?>

<div class="ai-search-panel">
    <h2><?php esc_html_e( 'Test search on your own content', 'ai-search' ); ?></h2>
    <p class="description">
        <?php esc_html_e( 'Run any query the way a visitor would. Left column is what WordPress default search returns. Right column is what AI Search returns. The difference is what the plugin adds.', 'ai-search' ); ?>
    </p>
</div>

<!-- ============ SECTION 1: Sync status ============ -->
<div class="ai-search-panel">
    <h3 style="margin-top:0;"><?php esc_html_e( 'What is ready to test', 'ai-search' ); ?></h3>

    <table class="widefat striped" style="max-width:640px;">
        <thead>
            <tr>
                <th style="width:40%;"><?php esc_html_e( 'Content type', 'ai-search' ); ?></th>
                <th style="width:20%;"><?php esc_html_e( 'Synced', 'ai-search' ); ?></th>
                <th style="width:20%;"><?php esc_html_e( 'Pending', 'ai-search' ); ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $sync_rows as $row ) : ?>
                <tr>
                    <td><strong><?php echo esc_html( $row['label'] ); ?></strong> <span style="color:#8c8f94;">(<?php echo esc_html( $row['slug'] ); ?>)</span></td>
                    <td><?php echo number_format_i18n( $row['synced'] ); ?> / <?php echo number_format_i18n( $row['total'] ); ?></td>
                    <td>
                        <?php if ( $row['pending'] > 0 ) : ?>
                            <span style="color:#996800;font-weight:600;"><?php echo number_format_i18n( $row['pending'] ); ?></span>
                        <?php else : ?>
                            <span style="color:#00806b;">✓</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ( $row['pending'] > 0 ) : ?>
                            <a href="<?php echo esc_url( $indexing_url ); ?>" class="button button-small"><?php esc_html_e( 'Sync now', 'ai-search' ); ?></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ( $any_unsynced ) : ?>
        <div class="ai-search-note ai-search-note--warning" style="margin-top:14px;">
            <p style="margin:0;">
                <strong><?php esc_html_e( 'Some items are not synced yet.', 'ai-search' ); ?></strong>
                <?php esc_html_e( 'Test results only include synced items. If you want the Test bench below to reflect your real content, sync the pending items first.', 'ai-search' ); ?>
            </p>
        </div>
    <?php else : ?>
        <p class="description" style="margin-top:10px;">
            <?php esc_html_e( 'Everything is synced. The Test bench below reflects your entire searchable content.', 'ai-search' ); ?>
        </p>
    <?php endif; ?>
</div>

<!-- ============ SECTION 2: Test bench ============ -->
<div class="ai-search-panel">
    <h3 style="margin-top:0;"><?php esc_html_e( 'Test bench', 'ai-search' ); ?></h3>

    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:16px;">
        <input type="text" id="ai-search-test-query" placeholder="<?php esc_attr_e( 'Type a search query…', 'ai-search' ); ?>" style="flex:1 1 320px;padding:8px 12px;font-size:14px;border:1px solid #8c8f94;border-radius:4px;" />
        <button type="button" id="ai-search-test-run" class="button button-primary" style="padding:8px 20px;"><?php esc_html_e( 'Test', 'ai-search' ); ?></button>
    </div>

    <div style="margin-bottom:16px;">
        <label for="ai-search-test-threshold" style="display:block;font-size:12px;color:#50575e;margin-bottom:4px;">
            <?php esc_html_e( 'Similarity threshold', 'ai-search' ); ?>:
            <strong id="ai-search-test-threshold-output"><?php echo esc_html( round( $current_threshold * 100 ) ); ?>%</strong>
        </label>
        <input type="range" id="ai-search-test-threshold" min="10" max="100" step="1" value="<?php echo esc_attr( round( $current_threshold * 100 ) ); ?>" style="width:100%;max-width:480px;" />
        <div style="max-width:480px;display:flex;justify-content:space-between;font-size:11px;color:#8c8f94;margin-top:2px;">
            <span><?php esc_html_e( 'more results', 'ai-search' ); ?></span>
            <span><?php esc_html_e( 'stricter', 'ai-search' ); ?></span>
        </div>
    </div>

    <div id="ai-search-test-results" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="ai-search-test-col ai-search-test-col--wp">
            <h4 style="margin:0 0 8px;color:#50575e;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;"><?php esc_html_e( 'WordPress default', 'ai-search' ); ?></h4>
            <div class="ai-search-test-col__list" style="padding:14px;background:#f6f7f7;border-radius:4px;min-height:120px;color:#8c8f94;font-style:italic;">
                <?php esc_html_e( 'Run a search above to see results.', 'ai-search' ); ?>
            </div>
        </div>
        <div class="ai-search-test-col ai-search-test-col--ai">
            <h4 style="margin:0 0 8px;color:#50575e;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;"><?php esc_html_e( 'AI Search', 'ai-search' ); ?></h4>
            <div class="ai-search-test-col__list" style="padding:14px;background:#f5f0fb;border-radius:4px;min-height:120px;color:#8c8f94;font-style:italic;">
                <?php esc_html_e( 'Run a search above to see results.', 'ai-search' ); ?>
            </div>
        </div>
    </div>
</div>

<!-- ============ SECTION 3: Explainer ============ -->
<div class="ai-search-panel" style="background:#f0f6fc;border-left:4px solid #2271b1;">
    <h3 style="margin-top:0;"><?php esc_html_e( 'The plugin works in the background', 'ai-search' ); ?></h3>
    <p>
        <?php esc_html_e( "AI Search doesn't replace your theme's search UI. You can drop in our AI Search Box block for a live-typing dropdown, or keep your theme's native search widget — either way, semantic results are included automatically.", 'ai-search' ); ?>
    </p>
    <p>
        <?php esc_html_e( "Visitors won't see anything different from what your theme already renders. The AI enhances the ranking, not the interface. Same search box, better results.", 'ai-search' ); ?>
    </p>
    <p class="description" style="margin-bottom:0;">
        <?php esc_html_e( 'Even when the two columns above look identical, AI Search is still working — it just happens that the keyword results were already relevant. On descriptive or multilingual queries, the difference is bigger.', 'ai-search' ); ?>
    </p>
</div>

<style>
    #ai-search-test-results .ai-search-test-col__list ul {
        list-style: none;
        margin: 0;
        padding: 0;
    }
    #ai-search-test-results .ai-search-test-col__list li {
        padding: 8px 0;
        border-bottom: 1px solid #e0e0e6;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    #ai-search-test-results .ai-search-test-col__list li:last-child {
        border-bottom: 0;
    }
    #ai-search-test-results .ai-search-test-col__list a {
        color: #2271b1;
        text-decoration: none;
        font-weight: 500;
    }
    #ai-search-test-results .ai-search-test-col__list a:hover {
        text-decoration: underline;
    }
    #ai-search-test-results .ai-search-test-col__list li.is-new {
        background: linear-gradient(90deg, #f5f0fb 0%, transparent 100%);
        margin: 0 -14px;
        padding-left: 14px;
        padding-right: 14px;
    }
    .ai-search-mini-tag {
        display: inline-block;
        padding: 1px 6px;
        border-radius: 3px;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: #fff;
        background: linear-gradient(135deg, #241748 0%, #a03593 100%);
        margin-left: 4px;
    }
    .ai-search-mini-tag--exact   { background: #1e7e34; }
    .ai-search-mini-tag--lexical { background: #0a4b78; }
    .ai-search-test-col__list .type {
        color: #8c8f94;
        font-size: 11px;
    }
</style>

<script>
(function () {
    var input     = document.getElementById('ai-search-test-query');
    var runBtn    = document.getElementById('ai-search-test-run');
    var slider    = document.getElementById('ai-search-test-threshold');
    var output    = document.getElementById('ai-search-test-threshold-output');
    var wpCol     = document.querySelector('.ai-search-test-col--wp  .ai-search-test-col__list');
    var aiCol     = document.querySelector('.ai-search-test-col--ai  .ai-search-test-col__list');
    var nonce     = <?php echo wp_json_encode( $ajax_nonce ); ?>;
    var ajaxUrl   = <?php echo wp_json_encode( $ajax_url ); ?>;
    var i18n      = {
        empty:    <?php echo wp_json_encode( __( 'No results.', 'ai-search' ) ); ?>,
        running:  <?php echo wp_json_encode( __( 'Searching…', 'ai-search' ) ); ?>,
        error:    <?php echo wp_json_encode( __( 'Something went wrong. Try again.', 'ai-search' ) ); ?>,
        pending:  <?php echo wp_json_encode( __( 'Run a search above to see results.', 'ai-search' ) ); ?>,
        tagAi:      <?php echo wp_json_encode( 'AI' ); ?>,
        tagExact:   <?php echo wp_json_encode( __( 'Exact', 'ai-search' ) ); ?>,
        tagKeyword: <?php echo wp_json_encode( __( 'Keyword', 'ai-search' ) ); ?>,
    };

    var debounceTimer = null;

    function renderList(col, results, newIds) {
        if (!results || !results.length) {
            col.innerHTML = '<div style="color:#8c8f94;font-style:italic;">' + i18n.empty + '</div>';
            return;
        }
        var html = '<ul>';
        results.forEach(function (r) {
            var isNew = newIds && newIds.indexOf(r.id) !== -1;
            var tag = '';
            if (r.exact) {
                tag = '<span class="ai-search-mini-tag ai-search-mini-tag--exact">' + i18n.tagExact + '</span>';
            } else if (r.lexical) {
                tag = '<span class="ai-search-mini-tag ai-search-mini-tag--lexical">' + i18n.tagKeyword + '</span>';
            } else if (isNew) {
                tag = '<span class="ai-search-mini-tag">' + i18n.tagAi + '</span>';
            }
            html += '<li' + (isNew ? ' class="is-new"' : '') + '>'
                +   '<a href="' + r.url + '" target="_blank" rel="noopener">' + r.title + '</a>'
                +   '<span class="type">(' + r.type + ')</span>'
                +   tag
                + '</li>';
        });
        html += '</ul>';
        col.innerHTML = html;
    }

    function runTest() {
        var query = (input.value || '').trim();
        if (!query) return;

        var threshold = parseInt(slider.value, 10) / 100;
        var loading = '<div style="color:#8c8f94;font-style:italic;">' + i18n.running + '</div>';
        wpCol.innerHTML = loading;
        aiCol.innerHTML = loading;

        var body = new URLSearchParams();
        body.append('action',   'ai_search_test_query');
        body.append('nonce',    nonce);
        body.append('query',    query);
        body.append('threshold', threshold.toString());

        fetch(ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !json.success) {
                    wpCol.innerHTML = '<div style="color:#d63638;">' + i18n.error + '</div>';
                    aiCol.innerHTML = '';
                    return;
                }
                renderList(wpCol, json.data.wp, []);
                renderList(aiCol, json.data.ai, json.data.new_ids || []);
            })
            .catch(function () {
                wpCol.innerHTML = '<div style="color:#d63638;">' + i18n.error + '</div>';
                aiCol.innerHTML = '';
            });
    }

    runBtn.addEventListener('click', runTest);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); runTest(); }
    });

    // Slider re-runs the current query (if any) with debounce
    slider.addEventListener('input', function () {
        output.textContent = slider.value + '%';
        if ((input.value || '').trim().length < 2) return;
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(runTest, 350);
    });
})();
</script>
