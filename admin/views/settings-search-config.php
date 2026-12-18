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

    // Fast Search toggle (v1.42.0). Only save when the class is loaded
    // AND the site actually qualifies for it - stops a Standard user
    // from flipping the value in DevTools and leaving stale state.
    if ( class_exists( 'AI_Search_Fast_Search' ) && AI_Search_Fast_Search::is_available_for_plan() ) {
        $fs_new = isset( $_POST['ai_search_fast_search_enabled'] ) ? true : false;
        update_option( AI_Search_Fast_Search::OPTION_ENABLED, $fs_new );
    }

    // v1.48.0: dual-vector body weight (dual itself is on by default — no
    // toggle in the UI; the merchant doesn't need to decide whether they
    // want "better ranking", they just need to be able to tune it).
    $dual_w_raw = isset( $_POST['ai_search_dual_body_weight'] ) ? (int) $_POST['ai_search_dual_body_weight'] : 60;
    $dual_w     = max( 30, min( 80, $dual_w_raw ) ) / 100.0;
    update_option( AI_Search::OPTION_DUAL_BODY_WEIGHT, $dual_w );
    if ( class_exists( 'AI_Search_Dual_Backfill' ) ) {
        AI_Search_Dual_Backfill::ensure_scheduled();
    }

    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Search configuration saved.', 'ai-search' ) . '</p></div>';

    // Reload settings
    $similarity_threshold = get_option( 'ai_search_similarity_threshold', 0.30 );
    $term_weight          = (int) get_option( 'ai_search_term_weight', 20 );
}

// Dual embeddings status for the UI (v1.48.0)
$dual_enabled      = AI_Search::is_dual_enabled();
$dual_body_percent = (int) round( ( (float) get_option( AI_Search::OPTION_DUAL_BODY_WEIGHT, AI_Search::DUAL_BODY_WEIGHT_DEFAULT ) ) * 100 );
$dual_progress     = class_exists( 'AI_Search_Dual_Backfill' )
    ? AI_Search_Dual_Backfill::progress()
    : [ 'total' => 0, 'done' => 0, 'pending' => 0, 'percent' => 0 ];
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
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&tab=term-embeddings' ) ); ?>"><?php esc_html_e( 'Manage which taxonomies are synced', 'ai-search' ); ?></a>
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

    <?php
    // v1.42.0 / v1.46.0: Fast Search (Standard + Pro tiers, cloud-hosted
    // candidate generation). The section renders always so merchants
    // understand what they can unlock; the checkbox is only enabled on
    // plans that qualify. Defaults to on for qualifying plans so Standard
    // sites get the better path without having to toggle anything.
    $fs_available = class_exists( 'AI_Search_Fast_Search' ) && AI_Search_Fast_Search::is_available_for_plan();
    $fs_enabled   = class_exists( 'AI_Search_Fast_Search' ) && (bool) get_option( AI_Search_Fast_Search::OPTION_ENABLED, $fs_available );
    ?>
    <div class="ai-search-panel" style="margin-top: 30px; border-top: 1px solid #dcdcde; padding-top: 24px;">
        <h2 style="margin: 0 0 6px; font-size: 15px; letter-spacing: 0.02em;">
            <?php esc_html_e( 'Fast Search (cloud)', 'ai-search' ); ?>
            <span style="display:inline-block;margin-left:8px;padding:2px 10px;font-size:11px;background:linear-gradient(135deg,#231a4f 0%,#f877e5 100%);color:#fff;border-radius:99px;letter-spacing:0.05em;">STANDARD+</span>
        </h2>
        <p style="margin: 0 0 14px; color: #555; font-size: 13px; line-height: 1.55;">
            <?php esc_html_e( 'Move semantic ranking off your server and onto our Postgres+pgvector cluster. Sub-30ms search on catalogues of any size, keyword tier and visibility rules still applied by WordPress. If our service is ever down, your site silently falls back to the local pipeline. Included on Standard and Pro.', 'ai-search' ); ?>
        </p>
        <label style="display: inline-flex; align-items: center; gap: 10px; <?php echo $fs_available ? '' : 'opacity: 0.55; cursor: not-allowed;'; ?>">
            <input type="checkbox"
                   name="ai_search_fast_search_enabled"
                   value="1"
                   <?php checked( $fs_enabled, true ); ?>
                   <?php disabled( ! $fs_available ); ?> />
            <span><?php esc_html_e( 'Fast Search is on for this site', 'ai-search' ); ?></span>
        </label>
        <?php if ( ! $fs_available ) : ?>
            <p style="margin: 10px 0 0; color: #8a83a1; font-size: 12px;">
                <?php
                printf(
                    /* translators: %s: link to the Upgrade tab */
                    esc_html__( 'Fast Search is included on the %s plan and above.', 'ai-search' ),
                    '<a href="' . esc_url( admin_url( 'admin.php?page=ai-search&tab=upgrade' ) ) . '"><strong>Standard</strong></a>'
                );
                ?>
            </p>
        <?php else : ?>
            <p style="margin: 10px 0 0; color: #8a83a1; font-size: 12px;">
                <?php esc_html_e( 'New posts sync automatically. For your existing catalogue, run the one-time backfill on the Sync with AI tab.', 'ai-search' ); ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="ai-search-panel" style="margin-top: 30px; border-top: 1px solid #dcdcde; padding-top: 24px;">
        <h2 style="margin: 0 0 6px; font-size: 15px; letter-spacing: 0.02em;">
            <?php esc_html_e( 'Advanced ranking (beta)', 'ai-search' ); ?>
            <span style="display:inline-block;margin-left:8px;padding:2px 10px;font-size:11px;background:#f0f0f1;color:#3a3e46;border-radius:99px;letter-spacing:0.05em;border:1px solid #dcdcde;">v1.48</span>
        </h2>
        <p style="margin: 0 0 14px; color: #555; font-size: 13px; line-height: 1.55;">
            <?php esc_html_e( 'Every post is indexed as two embeddings — one for title and categories, one for the description — and ranked by a weighted combination of both. Helps intent queries like "something warm for winter" and cross-lingual searches ("sapatilhas" matching sneakers). Exact-match searches are unaffected. Enabled on every site by default; the body-weight slider lets you shift the balance when it matters.', 'ai-search' ); ?>
        </p>

        <div style="margin-top: 6px;">
            <label style="font-weight: 600; font-size: 13px;" for="ai-search-dual-weight-slider">
                <?php esc_html_e( 'Body weight', 'ai-search' ); ?>
                <span id="ai-search-dual-weight-value" style="color: #2271b1;"><?php echo esc_html( $dual_body_percent ); ?>%</span>
            </label>
            <input type="range"
                   id="ai-search-dual-weight-slider"
                   name="ai_search_dual_body_weight"
                   min="30" max="80" step="5"
                   value="<?php echo esc_attr( $dual_body_percent ); ?>"
                   style="width: 100%; max-width: 520px; display: block; margin-top: 6px;" />
            <p style="margin: 6px 0 0; color: #8a83a1; font-size: 12px;">
                <?php esc_html_e( 'Higher = description matters more. Lower = title and categories matter more. Default 60% works well for product catalogues.', 'ai-search' ); ?>
            </p>
            <script>
            (function(){
                var slider = document.getElementById('ai-search-dual-weight-slider');
                var out    = document.getElementById('ai-search-dual-weight-value');
                if ( slider && out ) slider.addEventListener('input', function(){ out.textContent = slider.value + '%'; });
            })();
            </script>
        </div>

        <?php if ( $dual_enabled && $dual_progress['total'] > 0 ) : ?>
            <div id="ai-search-dual-progress" style="margin-top: 22px; padding: 14px 16px; background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 4px;">
                <p style="margin: 0 0 10px; font-size: 13px; color: #3a3e46;">
                    <strong><?php esc_html_e( 'Backfill progress:', 'ai-search' ); ?></strong>
                    <span id="ai-search-dual-progress-text">
                        <?php
                        printf(
                            /* translators: 1: done, 2: total, 3: percent */
                            esc_html__( '%1$d of %2$d products indexed (%3$d%%)', 'ai-search' ),
                            (int) $dual_progress['done'],
                            (int) $dual_progress['total'],
                            (int) $dual_progress['percent']
                        );
                        ?>
                    </span>
                </p>
                <div style="height: 8px; background: #e6e2f5; border-radius: 99px; overflow: hidden;">
                    <div id="ai-search-dual-progress-bar"
                         style="height: 100%; width: <?php echo (int) $dual_progress['percent']; ?>%; background: #2271b1; transition: width 220ms ease;"></div>
                </div>
                <?php if ( $dual_progress['pending'] > 0 ) : ?>
                    <button type="button" class="button button-secondary" id="ai-search-dual-run-batch" style="margin-top: 10px;">
                        <?php esc_html_e( 'Run next batch now', 'ai-search' ); ?>
                    </button>
                    <span id="ai-search-dual-batch-status" style="margin-left: 10px; color: #8a83a1; font-size: 12px;"></span>
                <?php else : ?>
                    <p style="margin: 8px 0 0; color: #46795a; font-size: 12px;">
                        <?php esc_html_e( 'All products are indexed. New publishes will dual-write automatically.', 'ai-search' ); ?>
                    </p>
                <?php endif; ?>
                <script>
                (function(){
                    var btn    = document.getElementById('ai-search-dual-run-batch');
                    var status = document.getElementById('ai-search-dual-batch-status');
                    var text   = document.getElementById('ai-search-dual-progress-text');
                    var bar    = document.getElementById('ai-search-dual-progress-bar');
                    if ( ! btn ) return;
                    btn.addEventListener('click', function(){
                        btn.disabled = true;
                        status.textContent = '<?php echo esc_js( __( 'Running…', 'ai-search' ) ); ?>';
                        var fd = new FormData();
                        fd.append('action', 'ai_search_dual_backfill_batch');
                        fd.append('_wpnonce', '<?php echo esc_js( wp_create_nonce( 'ai_search_dual_backfill' ) ); ?>');
                        fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
                            .then(function(r){ return r.json(); })
                            .then(function(j){
                                btn.disabled = false;
                                if ( ! j || ! j.success ) {
                                    status.textContent = '<?php echo esc_js( __( 'Error — try again.', 'ai-search' ) ); ?>';
                                    return;
                                }
                                text.textContent = j.data.done + ' of ' + j.data.total + ' products indexed (' + j.data.percent + '%)';
                                bar.style.width = j.data.percent + '%';
                                if ( j.data.pending === 0 ) {
                                    btn.style.display = 'none';
                                    status.textContent = '<?php echo esc_js( __( 'Done.', 'ai-search' ) ); ?>';
                                } else {
                                    status.textContent = '<?php echo esc_js( __( 'Click again to continue.', 'ai-search' ) ); ?>';
                                }
                            })
                            .catch(function(){
                                btn.disabled = false;
                                status.textContent = '<?php echo esc_js( __( 'Network error.', 'ai-search' ) ); ?>';
                            });
                    });
                })();
                </script>
            </div>
        <?php else : ?>
            <p style="margin: 18px 0 0; color: #8a83a1; font-size: 12px;">
                <?php esc_html_e( 'Publish or sync some posts to start building the dual pair.', 'ai-search' ); ?>
            </p>
        <?php endif; ?>
    </div>

    <p class="submit">
        <input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'ai-search' ); ?>" />
    </p>
</form>

<p class="description">
    <?php
    /* translators: 1: link opening, 2: link close */
    printf(
        esc_html__( 'To try different thresholds against real results, use the %1$sTest search tab%2$s — same slider inside wp-admin, no frontend widget.', 'ai-search' ),
        '<a href="' . esc_url( admin_url( 'admin.php?page=ai-search&tab=test' ) ) . '">',
        '</a>'
    );
    ?>
</p>
