<?php
/**
 * AI Search Setup Wizard
 * 
 * Handles the plugin setup wizard functionality
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Setup_Wizard {
    
    /**
     * Show the "Sync content" persistent nudge across every wp-admin
     * screen until the site has at least one AI Search embedding.
     *
     * Since 1.40.0 the notice is data-driven, not option-driven. We
     * don't rely on `ai_search_show_setup_wizard` or a "user dismissed"
     * flag anymore — as long as:
     *   (a) the site has indexable content, AND
     *   (b) zero embeddings exist yet,
     * the notice shows on every admin page except AI Search's own
     * screens. There is no dismiss button. The nudge disappears the
     * moment the very first embedding lands.
     *
     * DB touch is two indexed LIMIT-1 lookups (embedding-exists and
     * content-exists), each cached per-request via static locals. Cost
     * is under a millisecond on any real site.
     */
    public function show_setup_notice() {
        if ( ! is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            return;
        }

        // Only users who could actually run the sync. Editors and lower
        // just see clutter otherwise.
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Never on any AI Search screen — the user is clearly aware of
        // the plugin if they're inside its UI.
        if ( isset( $_GET['page'] ) && strpos( (string) $_GET['page'], 'ai-search' ) === 0 ) {
            return;
        }

        global $wpdb;

        static $has_embeddings = null;
        if ( $has_embeddings === null ) {
            $has_embeddings = (bool) $wpdb->get_var(
                "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = '_ai_search_embedding' LIMIT 1"
            );
        }
        if ( $has_embeddings ) {
            return;
        }

        static $has_content = null;
        if ( $has_content === null ) {
            $has_content = (bool) $wpdb->get_var(
                "SELECT 1 FROM {$wpdb->posts}
                 WHERE post_status = 'publish'
                   AND post_type NOT IN ('attachment', 'revision', 'nav_menu_item', 'oembed_cache', 'user_request', 'wp_block')
                 LIMIT 1"
            );
        }
        if ( ! $has_content ) {
            return;
        }

        $wizard_url = admin_url( 'admin.php?page=ai-search&setup=wizard' );
        $icon_url   = AI_SEARCH_URL . 'assets/icon.svg';
        ?>
        <div class="notice ai-search-persistent-notice">
            <div class="ai-search-persistent-inner">
                <img src="<?php echo esc_url( $icon_url ); ?>" alt="" class="ai-search-persistent-icon">
                <div class="ai-search-persistent-body">
                    <div class="ai-search-persistent-title">
                        <?php esc_html_e( 'One click and semantic search goes live', 'ai-search' ); ?>
                    </div>
                    <div class="ai-search-persistent-desc">
                        <?php esc_html_e( 'AI Search is installed but hasn\'t indexed your content yet. Sync once and it takes over — new posts flow automatically after that.', 'ai-search' ); ?>
                    </div>
                </div>
                <a href="<?php echo esc_url( $wizard_url ); ?>" class="ai-search-persistent-cta">
                    <?php esc_html_e( 'Sync content', 'ai-search' ); ?>
                </a>
            </div>
        </div>
        <style>
            .ai-search-persistent-notice {
                background: #fff;
                border: 1px solid #e6e2f5;
                border-left: 4px solid #231a4f;
                border-radius: 8px;
                padding: 0;
                margin: 15px 20px 15px 2px;
                box-shadow: 0 3px 14px rgba(55, 38, 150, 0.07);
                overflow: hidden;
            }
            .ai-search-persistent-inner {
                display: flex;
                align-items: center;
                gap: 18px;
                padding: 14px 20px;
                flex-wrap: wrap;
            }
            .ai-search-persistent-icon {
                width: 36px; height: 36px;
                flex-shrink: 0;
            }
            .ai-search-persistent-body {
                flex: 1;
                min-width: 220px;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }
            .ai-search-persistent-title {
                font-size: 15px;
                font-weight: 700;
                color: #231a4f;
                margin-bottom: 2px;
                line-height: 1.3;
            }
            .ai-search-persistent-desc {
                font-size: 13px;
                color: #6d6489;
                line-height: 1.45;
            }
            /* wp-admin core has `.notice a:hover { color: #135e96 }` at the
               same specificity as our selector, so tiebreaker on source
               order was inconsistent under some themes / RTL rulesets.
               Force it — the pill is a self-contained component. */
            a.ai-search-persistent-cta,
            a.ai-search-persistent-cta:hover,
            a.ai-search-persistent-cta:focus,
            a.ai-search-persistent-cta:active,
            a.ai-search-persistent-cta:visited {
                display: inline-block;
                padding: 10px 22px;
                border-radius: 999px;
                background: linear-gradient(135deg, #231a4f 0%, #f877e5 100%) !important;
                color: #fff !important;
                text-decoration: none !important;
                font-size: 13px;
                font-weight: 600;
                letter-spacing: 0.01em;
                box-shadow: 0 4px 14px rgba(55, 38, 150, 0.2);
                transition: transform 0.15s ease, box-shadow 0.2s ease;
                flex-shrink: 0;
                white-space: nowrap;
                border: 0;
                outline: 0;
            }
            a.ai-search-persistent-cta:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 18px rgba(55, 38, 150, 0.28);
            }
            @media (max-width: 782px) {
                .ai-search-persistent-cta { width: 100%; text-align: center; }
            }
        </style>
        <?php
    }

    /**
     * Show a one-shot success notice after the wizard completes.
     *
     * The welcome notice hides itself the moment setup finishes, but going
     * from "prompted everywhere" to silence is a bad landing — the user just
     * did the work and deserves the acknowledgement. This notice fills the
     * gap once, on every admin page, until the user dismisses it. Then it
     * never comes back (option flips true).
     */
    public function show_setup_success_notice() {
        if ( ! is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            return;
        }

        // Only after the wizard finishes.
        if ( ! get_option( 'ai_search_setup_completed', false ) ) {
            return;
        }

        // One-shot: user dismissed it once, we honour that.
        if ( get_option( 'ai_search_setup_success_dismissed', false ) ) {
            return;
        }

        // Don't stack on top of the completion screen (`&completed=true` on
        // the wizard route) — the completion.php view already congratulates
        // in-place, a notice above it would be duplication.
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'ai-search'
            && isset( $_GET['setup'] ) && $_GET['setup'] === 'wizard' ) {
            return;
        }

        $indexing_url = admin_url( 'admin.php?page=ai-search&tab=indexing' );

        echo '<div class="notice notice-success is-dismissible ai-search-setup-success-notice">';
        echo '<h3 style="margin-top:0;"><img src="' . esc_url( AI_SEARCH_URL . 'assets/icon.svg' ) . '" style="width:24px;height:24px;vertical-align:middle;margin-right:8px;"> ' . esc_html__( 'AI Search is ready!', 'ai-search' ) . '</h3>';
        echo '<p>' . esc_html__( 'Setup is complete — semantic search is now live on your site.', 'ai-search' ) . '</p>';
        echo '<p>' . esc_html__( 'On larger sites not everything is synced with AI yet. Check the Sync with AI tab to see how much is still pending — you can sync the rest in batches from there.', 'ai-search' ) . '</p>';
        echo '<p><a href="' . esc_url( $indexing_url ) . '" class="button button-primary">' . esc_html__( 'Open Sync with AI', 'ai-search' ) . '</a></p>';
        echo '</div>';
    }
    
    /**
     * Enqueue wizard-related scripts.
     *
     * Since 1.40.0 the persistent "Sync content" notice has no dismiss
     * button, so nothing to bind for it. Only the post-setup success
     * notice still needs a click-to-persist handler on its native "X".
     */
    public function enqueue_scripts( $hook ) {
        if ( get_option( 'ai_search_setup_completed', false )
            && ! get_option( 'ai_search_setup_success_dismissed', false ) ) {
            wp_add_inline_script( 'jquery', '
                jQuery(document).ready(function($) {
                    $(document).on("click", ".ai-search-setup-success-notice .notice-dismiss", function() {
                        $.post(ajaxurl, {
                            action: "ai_search_dismiss_setup_success",
                            nonce: "' . wp_create_nonce( 'ai_search_dismiss_setup_success' ) . '"
                        });
                    });
                });
            ' );
        }
    }

    /**
     * AJAX: persist "Skip for Now" from the welcome notice.
     *
     * Must be registered globally (from AI_Search_Admin_Manager::register_hooks),
     * not inside enqueue_scripts — that runs on admin_enqueue_scripts, which
     * does not fire on admin-ajax.php requests, so the handler would only
     * exist on page loads and clicks would silently 400.
     */
    public function ajax_dismiss_wizard() {
        check_ajax_referer( 'ai_search_dismiss_wizard', 'nonce' );
        delete_option( 'ai_search_show_setup_wizard' );
        update_option( 'ai_search_setup_completed', true );
        wp_die();
    }

    /**
     * AJAX: persist the dismissal of the "AI Search is ready" post-wizard
     * success notice. See ajax_dismiss_wizard() for why this lives outside
     * enqueue_scripts.
     */
    public function ajax_dismiss_setup_success() {
        check_ajax_referer( 'ai_search_dismiss_setup_success', 'nonce' );
        update_option( 'ai_search_setup_success_dismissed', true );
        wp_die();
    }
    
    /**
     * Display the setup screen.
     *
     * Since 1.39.0 the wizard is a single "Sync content" page — no more
     * five-step form. The provider handshake (silent register), the
     * custom-fields picker and the batched generator have all been
     * folded into one screen driven by ajax_prepare_sync +
     * ajax_generate_batch. Advanced users can still open the Content
     * and Search tabs to prune fields or tune the threshold afterwards.
     *
     * Legacy `?step=N` query params are ignored; the URL still resolves
     * to this same page so bookmarks and welcome-notice links from older
     * versions keep working.
     */
    public function display_wizard_page() {
        // Handle wizard completion — same URL contract as before.
        if ( isset( $_GET['completed'] ) && $_GET['completed'] === 'true' ) {
            delete_option( 'ai_search_show_setup_wizard' );
            update_option( 'ai_search_setup_completed', true );
            $this->display_completion_page();
            return;
        }

        $is_woo = class_exists( 'WooCommerce' );
        $scan   = $this->scan_content();

        echo '<div class="wrap ai-search-setup-wizard ai-search-sync-wrap' . ( $is_woo ? ' ai-search-wizard-woo' : '' ) . '">';
        echo '<h1>' . esc_html__( 'Sync your content with AI', 'ai-search' );
        if ( $is_woo ) {
            echo ' <span class="ai-search-woo-badge">' . esc_html__( 'WooCommerce mode', 'ai-search' ) . '</span>';
        }
        echo '</h1>';

        include plugin_dir_path( __FILE__ ) . 'views/wizard/step-sync.php';

        $this->output_wizard_styles();
        echo '</div>';
    }
    
    /**
     * Display completion page
     */
    private function display_completion_page() {
        include plugin_dir_path( __FILE__ ) . 'views/wizard/completion.php';
    }
    
    // v1.44.1 security: the legacy `complete_setup()` handler was removed.
    // It skipped CSRF verification by design (comment cited intermittent
    // nonce-expiry on step-final.php) and persisted `api_key` straight
    // from $_POST — a cross-site forged POST could silently swap the
    // site's OpenAI key for an attacker-controlled one. step-final.php was
    // deleted in v1.40.0 and no live UI calls this endpoint any more; the
    // single-screen Sync-content wizard writes settings via its own AJAX
    // path (ajax_prepare_sync + ajax_generate_batch), both nonce-checked.


    /**
     * AJAX: process a single batch of embeddings.
     *
     * Wired to two action names — `ai_search_wizard_generate_batch` for
     * historical reasons (the wizard is still the primary caller) and
     * `ai_search_generate_batch` for the Indexing tab and any future
     * surface. Both hit this exact method; there is no divergent code.
     *
     * Callers keep firing requests with an incrementing offset until
     * `done: true` comes back. Batch size is bounded so a single HTTP
     * request cannot blow past a PHP timeout, which fixes the "form POST
     * with 500+ posts" timeouts that used to plague the Indexing tab
     * (v1.42.0).
     *
     * Params (POST):
     *   nonce       string  — action `ai_search_wizard_generate`
     *   cpt         string  — post type slug, required
     *   limit       int     — max posts to process across the whole run
     *                          (default 100). Ignored when 0/negative and
     *                          regenerate=1 — the run then processes
     *                          everything in the CPT (bounded by paging).
     *   offset      int     — client progress cursor. In default mode
     *                          it's just for math; in regenerate mode it
     *                          drives the actual DB query pagination.
     *   regenerate  bool    — drop the NOT EXISTS filter and re-embed
     *                          every matching post (v1.42.0, previously
     *                          only reachable via the Indexing form).
     *   taxonomy    string  — optional taxonomy slug to filter by
     *   term_id     int     — optional term to filter by (needs taxonomy)
     *   exclude[]   int[]   — client-reported post ids to skip. Posts
     *                          without meta would otherwise be re-fetched
     *                          forever by the NOT EXISTS query (v1.27.0).
     *
     * Response shape:
     *   { success: true, data: {
     *       processed:     int,          // successful embeddings this batch
     *       skipped:       int,          // non-fatal skips this batch
     *       skipped_ids:   int[],        // ids to feed back as exclude[]
     *       ok_titles:     string[],     // human-readable success list
     *       failed:        [{id,title,code,message}, ...],
     *       offset:        int,          // next offset the caller should send
     *       done:          bool,         // true when no work remains
     *       quota_hit:     bool,         // convenience alias of error_code
     *       error_code:    string,       // fatal code, empty when clean
     *       error_message: string,       // human message for the fatal code
     *   }}
     */
    public function ajax_generate_batch() {
        check_ajax_referer( 'ai_search_wizard_generate', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized', 'ai-search' ) ], 403 );
        }

        $batch_size = 20;
        $cpt        = isset( $_POST['cpt'] ) ? sanitize_text_field( $_POST['cpt'] ) : '';
        $limit      = isset( $_POST['limit'] ) ? intval( $_POST['limit'] ) : 100;
        $offset     = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
        $regenerate = ! empty( $_POST['regenerate'] );
        $taxonomy   = isset( $_POST['taxonomy'] ) ? sanitize_text_field( $_POST['taxonomy'] ) : '';
        $term_id    = isset( $_POST['term_id'] )  ? intval( $_POST['term_id'] )  : 0;

        if ( empty( $cpt ) || ! post_type_exists( $cpt ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid post type.', 'ai-search' ) ] );
        }

        // When the client passes limit <= 0 in regenerate mode, treat it
        // as "everything in this CPT" and let pagination drive the loop.
        // Otherwise cap this batch so we never overshoot the chosen limit.
        if ( $limit > 0 ) {
            $remaining_vs_limit = max( 0, $limit - $offset );
            $this_batch         = min( $batch_size, $remaining_vs_limit );
        } else {
            $this_batch = $batch_size;
        }

        if ( $this_batch <= 0 ) {
            wp_send_json_success( [
                'processed'   => 0,
                'skipped'     => 0,
                'skipped_ids' => [],
                'ok_titles'   => [],
                'failed'      => [],
                'offset'      => $offset,
                'done'        => true,
                'quota_hit'   => false,
            ] );
        }

        // Posts the client already reported as skipped (no content, filter
        // veto). They never get meta, so without this they'd be re-fetched
        // by the NOT EXISTS query on every batch (v1.27.0).
        $exclude = isset( $_POST['exclude'] ) ? array_filter( array_map( 'intval', (array) $_POST['exclude'] ) ) : [];
        $exclude = array_slice( array_values( $exclude ), 0, 1000 );

        $query_args = [
            'numberposts' => $this_batch,
            'post_type'   => $cpt,
            'post_status' => 'publish',
        ];

        if ( $regenerate ) {
            // Every post is fair game and none drop out mid-run, so
            // pagination is real — client's $offset drives the DB cursor.
            $query_args['offset'] = $offset;
        } else {
            // Unprocessed-first mode: NOT EXISTS filter naturally shrinks
            // as posts get embedded, so we always fetch from position 0
            // and $offset is only used by the caller for progress math.
            $query_args['meta_query'] = [
                [
                    'key'     => '_ai_search_embedding',
                    'compare' => 'NOT EXISTS',
                ],
            ];
        }

        if ( ! empty( $taxonomy ) && taxonomy_exists( $taxonomy ) && $term_id > 0 ) {
            $query_args['tax_query'] = [
                [
                    'taxonomy' => $taxonomy,
                    'field'    => 'term_id',
                    'terms'    => $term_id,
                ],
            ];
        }

        if ( ! empty( $exclude ) ) {
            $query_args['post__not_in'] = $exclude;
        }

        // First batch only: also compute the real total matching the
        // filters (regenerate, taxonomy, exclude) so the progress bar
        // can show "X / actual" instead of "X / user-chosen-limit"
        // when the CPT has fewer items than the user asked for
        // (v1.42.0). posts_per_page=1 + WP_Query.found_posts is a
        // single COUNT under the hood.
        $total_pending = null;
        if ( $offset === 0 ) {
            $count_args                   = $query_args;
            $count_args['posts_per_page'] = 1;
            $count_args['fields']         = 'ids';
            $count_args['no_found_rows']  = false;
            unset( $count_args['numberposts'], $count_args['offset'] );
            $counter       = new WP_Query( $count_args );
            $total_pending = (int) $counter->found_posts;
            wp_reset_postdata();
        }

        $posts = get_posts( $query_args );

        if ( empty( $posts ) ) {
            $empty_response = [
                'processed'   => 0,
                'skipped'     => 0,
                'skipped_ids' => [],
                'ok_titles'   => [],
                'failed'      => [],
                'offset'      => $offset,
                'done'        => true,
                'quota_hit'   => false,
            ];
            if ( null !== $total_pending ) {
                $empty_response['total_pending'] = $total_pending;
            }
            // Terminal state — clean up any resume transient so a
            // future page load doesn't try to pick up an empty run.
            self::persist_sync_run_state( $cpt, [ 'done' => true ] );
            wp_send_json_success( $empty_response );
        }

        $ai_search     = AI_Search::get_instance();
        $processed     = 0;
        $skipped       = 0;
        $skipped_ids   = [];
        $ok_titles     = [];
        $failed        = [];
        $quota_hit     = false;
        $error_code    = '';
        $error_message = '';

        // Errors that will repeat for every post — stop the run and tell
        // the user why. Per-post problems (empty content, filter skip) are
        // counted and the batch carries on.
        $fatal_codes = [ 'no_token', 'no_api_key', 'invalid_token', 'invalid_api_key', 'quota_exceeded', 'http_error', 'service_unavailable', 'service_error', 'provider_error', 'invalid_response' ];

        // v1.42.0: single HTTP round-trip to the service for the whole batch
        // (previously one call per post). generate_embeddings_batch() keeps
        // the same per-post outcome shape — the loop below just projects it
        // into the response fields the JS driver expects.
        $post_by_id = [];
        $ids        = [];
        foreach ( $posts as $post ) {
            $post_by_id[ (int) $post->ID ] = $post;
            $ids[]                         = (int) $post->ID;
        }
        $batch_results = $ai_search->generate_embeddings_batch( $ids );

        // Collect the IDs that got a real embedding this batch. On Standard+
        // we hand them to Fast Search below so the cloud index stays in lock-
        // step with postmeta without the merchant having to run a second
        // button later. (v1.47.0 — previously the backfill was a separate
        // panel, which confused merchants who thought "Sync" was already
        // the complete flow.)
        $ok_ids = [];

        foreach ( $ids as $pid ) {
            $post   = $post_by_id[ $pid ];
            $result = isset( $batch_results[ $pid ] ) ? $batch_results[ $pid ] : new WP_Error( 'invalid_response', __( 'No result returned for this post.', 'ai-search' ) );

            if ( is_wp_error( $result ) ) {
                $code = $result->get_error_code();

                if ( in_array( $code, $fatal_codes, true ) ) {
                    $quota_hit     = $code === 'quota_exceeded';
                    $error_code    = $code;
                    $error_message = $result->get_error_message();
                    break;
                }

                // Non-fatal: this post can't be embedded, move on. Because
                // it stays without meta it would be re-fetched forever by
                // the NOT EXISTS query, so count it toward progress.
                $skipped++;
                $skipped_ids[] = (int) $post->ID;
                $failed[]      = [
                    'id'      => (int) $post->ID,
                    'title'   => (string) $post->post_title,
                    'code'    => (string) $code,
                    'message' => (string) $result->get_error_message(),
                ];
                continue;
            }
            $processed++;
            $ok_titles[] = (string) $post->post_title;
            $ok_ids[]    = (int) $post->ID;
        }

        // Fast Search upsert. One extra HTTP round-trip per batch, piggy-
        // backing on the embedding call so the user sees a single Sync
        // operation. sync_batch is a silent no-op for Free sites and for
        // Standard+ sites that explicitly disabled Fast Search.
        $fast_pushed  = 0;
        $fast_missing = 0;
        if ( ! empty( $ok_ids ) && class_exists( 'AI_Search_Fast_Search' ) && AI_Search_Fast_Search::is_enabled() ) {
            $fast_result  = AI_Search_Fast_Search::sync_batch( $ok_ids );
            $fast_pushed  = (int) $fast_result['pushed'];
            $fast_missing = (int) $fast_result['missing'];
        }

        $advanced = $processed + $skipped;
        $done     = $error_code === '' && (
            ( $limit > 0 && $offset + $advanced >= $limit ) ||
            count( $posts ) < $this_batch
        );

        $response = [
            'processed'     => $processed,
            'skipped'       => $skipped,
            'skipped_ids'   => $skipped_ids,
            'ok_titles'     => $ok_titles,
            'failed'        => $failed,
            'offset'        => $offset + $advanced,
            'done'          => $done,
            'quota_hit'     => $quota_hit,
            'error_code'    => $error_code,
            'error_message' => $error_message,
            // v1.47.0: Fast Search piggyback stats so the UI can tell the
            // merchant their catalogue is also live on the cloud index.
            'fast_pushed'   => $fast_pushed,
            'fast_missing'  => $fast_missing,
        ];
        // Piggy-back the real total on the first batch reply so the
        // client can rescale its progress bar denominator (v1.42.0).
        if ( null !== $total_pending ) {
            $response['total_pending'] = $total_pending;
        }

        // v1.42.0: persist run state so a browser refresh mid-sync
        // resumes where it left off. Delete on terminal states (done
        // or fatal error); otherwise refresh the 30-min TTL. This is
        // per-site (not per-user); only one admin should be syncing
        // at a time, and if two race, the last write wins.
        self::persist_sync_run_state( $cpt, [
            'cpt'           => $cpt,
            'taxonomy'      => $taxonomy,
            'term_id'       => $term_id,
            'limit'         => $limit,
            'regenerate'    => $regenerate,
            'offset'        => $offset + $advanced,
            'total_pending' => $total_pending, // null after first batch, that's fine
            'stats'         => [
                'processed' => $processed, // batch-local; accumulator lives client-side
                'skipped'   => $skipped,
            ],
            'skipped_ids'   => $skipped_ids,
            'done'          => $done,
            'error_code'    => $error_code,
        ] );

        wp_send_json_success( $response );
    }

    /**
     * Store or clear the current sync-run state so a page reload can
     * pick up the loop mid-run. State lives in a 30-minute transient
     * and holds only what the client needs to resume — no full stats
     * (the client accumulates its own copy).
     *
     * The client PATCHES this transient every batch by sending
     * `resume_processed`, `resume_ok_titles[]`, `resume_failed[]` on
     * every request (see settings-embeddings.php) so the server keeps
     * the accumulated summary even if the tab is closed.
     *
     * @since 1.42.0
     *
     * @param string $cpt   CPT being synced.
     * @param array  $patch Fields to persist.
     */
    public static function persist_sync_run_state( $cpt, array $patch ) {
        // Terminal states clean up. Everything else refreshes TTL.
        if ( ! empty( $patch['done'] ) || ! empty( $patch['error_code'] ) ) {
            delete_transient( 'ai_search_sync_run' );
            return;
        }

        // Fold in the accumulator fields the client sent on this request
        // so the transient holds the full summary if the tab closes.
        $resume_processed = isset( $_POST['resume_processed'] ) ? max( 0, (int) $_POST['resume_processed'] ) : 0;
        $resume_ok        = isset( $_POST['resume_ok_titles'] ) ? array_slice( array_map( 'strval', (array) $_POST['resume_ok_titles'] ), 0, 200 ) : [];
        $resume_failed    = isset( $_POST['resume_failed'] )    ? array_slice( (array) $_POST['resume_failed'], 0, 200 )                            : [];

        $patch['run_processed'] = $resume_processed;
        $patch['run_ok_titles'] = $resume_ok;
        $patch['run_failed']    = $resume_failed;
        $patch['updated_at']    = time();

        set_transient( 'ai_search_sync_run', $patch, 30 * MINUTE_IN_SECONDS );
    }
    
    /**
     * Snapshot everything the one-click sync page needs to render its
     * preview panel and drive the batch loop.
     *
     * Returned shape:
     *   [
     *     'post_types' => [ slug => [ 'label' => str, 'count' => int, 'pending' => int, 'fields' => [ meta_key, ... ] ], ... ],
     *     'has_woo'    => bool,
     *     'total'      => int,   // total published items across all post types
     *     'pending'    => int,   // total posts without _ai_search_embedding
     *     'estimated'  => int,   // rough embedding count if the whole thing runs
     *   ]
     *
     * Custom fields are the DISTINCT public meta_keys (not starting with
     * `_`) that actually exist on published rows of each type. We do NOT
     * touch the saved `ai_search_custom_fields_{type}` option here — that
     * belongs to auto_populate_defaults() and only fires when the user
     * hits the button.
     */
    public function scan_content() {
        global $wpdb;

        $has_woo = class_exists( 'WooCommerce' );

        $type_names = get_post_types( [ 'public' => true, 'exclude_from_search' => false ], 'names' );
        unset( $type_names['attachment'] );
        $type_names = array_values( $type_names );

        $result = [
            'post_types' => [],
            'has_woo'    => $has_woo,
            'total'      => 0,
            'pending'    => 0,
            'estimated'  => 0,
        ];

        foreach ( $type_names as $slug ) {
            $obj = get_post_type_object( $slug );
            if ( ! $obj ) continue;

            $count = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'",
                $slug
            ) );
            if ( $count === 0 ) continue;

            $pending = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->posts} p
                 WHERE p.post_type = %s AND p.post_status = 'publish'
                   AND NOT EXISTS (
                     SELECT 1 FROM {$wpdb->postmeta} m
                     WHERE m.post_id = p.ID AND m.meta_key = '_ai_search_embedding'
                   )",
                $slug
            ) );

            // Auto-detected custom fields: distinct meta_keys not starting
            // with `_`. Capped to prevent runaway UI listings on sites with
            // thousands of meta rows.
            $fields = $wpdb->get_col( $wpdb->prepare(
                "SELECT DISTINCT m.meta_key
                 FROM {$wpdb->postmeta} m
                 INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
                 WHERE p.post_type = %s AND p.post_status = 'publish'
                   AND m.meta_key NOT LIKE %s
                 ORDER BY m.meta_key
                 LIMIT 50",
                $slug,
                $wpdb->esc_like( '_' ) . '%'
            ) );

            $result['post_types'][ $slug ] = [
                'label'   => $obj->label,
                'count'   => $count,
                'pending' => $pending,
                'fields'  => array_values( array_map( 'strval', $fields ?: [] ) ),
            ];
            $result['total']     += $count;
            $result['pending']   += $pending;
            $result['estimated'] += $pending;
        }

        return $result;
    }

    /**
     * Runs on the "Sync content" button click, before the first batch
     * fires. Silently applies the defaults a first-time user would have
     * clicked through the old wizard for:
     *
     *   - Auto-populate `ai_search_custom_fields_{type}` for any post type
     *     that doesn't yet have a saved config.
     *   - Auto-enable term embeddings when Woo is active and the option
     *     hasn't been set.
     *   - Auto-register on the AI Search Service when there's no token yet.
     *
     * We only ever WRITE options that are currently unset — existing user
     * preferences are never overwritten, so an existing user hitting the
     * sync page a second time sees their pruning honoured.
     */
    public function ajax_prepare_sync() {
        check_ajax_referer( 'ai_search_wizard_generate', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized', 'ai-search' ) ], 403 );
        }

        $scan = $this->scan_content();

        // 1. Auto-register with the AI Search Service if we have no token
        //    and the user hasn't switched to OpenAI. Silent failure is
        //    fine — the caller will get a proper error from the first
        //    embedding call. Registering blindly is safer than blocking
        //    the click.
        $provider = get_option( 'ai_search_provider', 'ai_service' );
        $token    = get_option( 'ai_search_service_token', '' );
        if ( $provider === 'ai_service' && empty( $token ) ) {
            $service = new AI_Search_Service();
            $new_token = $service->register_origin();
            if ( $new_token ) {
                update_option( 'ai_search_service_token', $new_token );
            }
        }

        // 2. Auto-populate custom fields for post types without config.
        //    Use `get_option(...,'__unset__')` sentinel because an existing
        //    but deliberately-empty array is a valid user choice ("index
        //    nothing extra"), not a signal to re-populate.
        $auto_populated = [];
        foreach ( $scan['post_types'] as $slug => $meta ) {
            $option_key = "ai_search_custom_fields_{$slug}";
            $current    = get_option( $option_key, '__unset__' );
            if ( $current === '__unset__' && ! empty( $meta['fields'] ) ) {
                update_option( $option_key, $meta['fields'] );
                $auto_populated[ $slug ] = $meta['fields'];
            }
        }

        // 3. Auto-enable term embeddings on Woo sites where the toggle
        //    was never explicitly touched. Existing preference wins.
        if ( $scan['has_woo'] && get_option( 'ai_search_term_embeddings_enabled', '__unset__' ) === '__unset__' ) {
            update_option( 'ai_search_term_embeddings_enabled', true );
        }

        // 4. Ensure the searchable post types option includes everything
        //    the scan sees. Old flows saved just [ 'post', 'page' ]; this
        //    change makes any newly-indexed CPT actually reachable by the
        //    search filter.
        $searchable = array_keys( $scan['post_types'] );
        $existing   = get_option( 'ai_search_searchable_post_types', [] );
        if ( is_array( $existing ) ) {
            $searchable = array_values( array_unique( array_merge( $existing, $searchable ) ) );
        }
        update_option( 'ai_search_searchable_post_types', $searchable );

        wp_send_json_success( [
            'post_types'     => array_keys( $scan['post_types'] ),
            'plan'           => $scan['post_types'], // slug => { label, pending, ... }
            'total_pending'  => $scan['pending'],
            'auto_populated' => $auto_populated,
            'woo_terms'      => $scan['has_woo'],
        ] );
    }

    /**
     * Output wizard styles.
     *
     * Since 1.40.0 the sync page is presented as a full brand-styled
     * card (purple->pink gradient, on-brand type, circular progress
     * ring) rather than the native wp-admin form idiom used before.
     * All colours are hard-coded because the plugin has no user-facing
     * theming API and we want the sync experience to feel like the
     * marketing site, not the WP admin shell.
     */
    private function output_wizard_styles() {
        echo '<style>
            .ai-search-setup-wizard { max-width: 880px; }
            .ai-search-woo-badge { display: inline-block; margin-left: 10px; padding: 4px 10px; background: linear-gradient(135deg,#231a4f 0%,#f877e5 100%); color: #fff; font-size: 12px; font-weight: 600; border-radius: 12px; vertical-align: middle; text-transform: uppercase; letter-spacing: 0.5px; }

            /* ---- Brand card that the whole sync experience lives in ---- */
            .ai-search-sync-wrap h1 { font-size: 26px; color: #231a4f; font-weight: 700; letter-spacing: -0.01em; }
            .ai-search-sync-card {
                background: #fff;
                border: 1px solid #e6e2f5;
                border-radius: 16px;
                padding: 40px 44px;
                margin: 24px 0;
                box-shadow: 0 4px 24px rgba(55, 38, 150, 0.06);
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                color: #1e1e1e;
            }
            .ai-search-sync-intro { font-size: 16px; line-height: 1.55; color: #4a4a4a; margin: 0 0 32px 0; }
            .ai-search-sync-h2 { font-size: 12px; margin: 0 0 14px 0; text-transform: uppercase; letter-spacing: 0.14em; color: #6d6489; font-weight: 600; }

            /* ---- Preview stats: chunky pill cards, one per content type ---- */
            .ai-search-sync-pills { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin: 0 0 24px 0; }
            .ai-search-sync-pill {
                position: relative;
                padding: 16px 18px;
                background: #f9f7fd;
                border: 1px solid #ece7f8;
                border-radius: 12px;
                overflow: hidden;
                transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            }
            .ai-search-sync-pill.is-current {
                border-color: transparent;
                background: #fff;
                box-shadow: 0 6px 22px rgba(120, 40, 230, 0.14);
                transform: translateY(-1px);
            }
            .ai-search-sync-pill.is-done {
                background: #f0faf5;
                border-color: #d6efdf;
            }
            .ai-search-sync-pill-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: #6d6489; font-weight: 600; margin-bottom: 6px; }
            .ai-search-sync-pill-count { font-size: 22px; font-weight: 700; color: #231a4f; line-height: 1; letter-spacing: -0.01em; }
            .ai-search-sync-pill-pending { font-size: 12px; color: #8a83a1; margin-top: 4px; }
            .ai-search-sync-pill-check {
                position: absolute; top: 12px; right: 14px;
                width: 20px; height: 20px; border-radius: 50%;
                display: none; align-items: center; justify-content: center;
                background: #22c55e;
                color: #fff; font-size: 12px; line-height: 1;
            }
            .ai-search-sync-pill.is-done .ai-search-sync-pill-check { display: flex; }
            .ai-search-sync-pill-count-progress { display: none; margin-top: 8px; font-size: 12px; color: #6d6489; }
            .ai-search-sync-pill.is-current .ai-search-sync-pill-count-progress { display: block; }
            .ai-search-sync-pill-fields { font-size: 11px; color: #8a83a1; margin-top: 10px; line-height: 1.4; }
            .ai-search-sync-pill-fields code { background: transparent; padding: 0; color: #6d6489; font-size: 11px; font-family: "SFMono-Regular", Menlo, monospace; }
            .ai-search-sync-pill-none { font-style: italic; color: #bbb4c9; }

            /* ---- Feature strip: Woo terms + custom fields summary ---- */
            .ai-search-sync-features { display: flex; gap: 20px; flex-wrap: wrap; padding: 14px 0 0 0; border-top: 1px solid #f2eefa; font-size: 13px; color: #6d6489; margin-bottom: 24px; }
            .ai-search-sync-features span::before { content: "✓"; color: #22c55e; margin-right: 6px; font-weight: 700; }
            .ai-search-sync-features strong { color: #231a4f; font-weight: 600; }

            /* ---- Quota row ---- */
            .ai-search-sync-quota { padding: 12px 16px; background: #f4f2fa; border-radius: 10px; margin: 0 0 28px 0; font-size: 13px; color: #4a4a4a; }
            .ai-search-sync-quota.is-exhausted { background: #fcefef; color: #7a1f1f; }
            .ai-search-sync-quota p { margin: 0; }
            .ai-search-sync-quota strong { color: #231a4f; }

            /* ---- The button (brand pill) ---- */
            .ai-search-sync-actions { text-align: center; margin: 8px 0 4px 0; }
            .ai-search-sync-start {
                display: inline-block;
                padding: 16px 44px;
                border-radius: 999px;
                border: 0;
                background: linear-gradient(135deg, #231a4f 0%, #f877e5 100%);
                color: #fff;
                font-family: inherit;
                font-size: 16px;
                font-weight: 600;
                letter-spacing: 0.01em;
                cursor: pointer;
                box-shadow: 0 6px 22px rgba(55, 38, 150, 0.2);
                transition: transform 0.15s ease, box-shadow 0.2s ease;
                position: relative;
                overflow: hidden;
            }
            .ai-search-sync-start:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 10px 28px rgba(55, 38, 150, 0.24); }
            .ai-search-sync-start:disabled { opacity: 0.5; cursor: not-allowed; box-shadow: none; }
            /* When the button is an anchor (completion / done-state CTAs), wp-admin
               forces blue link colour + underline on hover. Override every link state
               so the gradient pill keeps its white text and clean look. */
            a.ai-search-sync-start,
            a.ai-search-sync-start:hover,
            a.ai-search-sync-start:focus,
            a.ai-search-sync-start:active,
            a.ai-search-sync-start:visited { color: #fff; text-decoration: none; }
            .ai-search-sync-start::after {
                content: ""; position: absolute; inset: 0;
                background: linear-gradient(120deg, transparent 30%, rgba(255,255,255,0.22) 50%, transparent 70%);
                transform: translateX(-100%);
            }
            .ai-search-sync-start:not(:disabled):hover::after { animation: ai-sync-shimmer 1.2s ease; }
            @keyframes ai-sync-shimmer {
                to { transform: translateX(100%); }
            }
            .ai-search-sync-advanced-link { display: inline-block; margin-top: 18px; font-size: 12px; color: #8a83a1; text-decoration: none; }
            .ai-search-sync-advanced-link:hover { color: #231a4f; text-decoration: underline; }

            /* ---- Circular progress ring ---- */
            .ai-search-sync-ring-wrap {
                display: none;
                justify-content: center; align-items: center;
                flex-direction: column;
                padding: 12px 0 8px 0;
            }
            .ai-search-sync-ring-wrap.is-visible { display: flex; }
            .ai-search-sync-ring { position: relative; width: 240px; height: 240px; }
            .ai-search-sync-ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
            .ai-search-sync-ring-track { stroke: #f4f2fa; stroke-width: 8; fill: none; }
            .ai-search-sync-ring-fill { stroke: url(#ai-search-ring-grad); stroke-width: 8; fill: none; stroke-linecap: round; transition: stroke-dashoffset 0.5s ease; }
            .ai-search-sync-ring-inner {
                position: absolute; inset: 0;
                display: flex; flex-direction: column; align-items: center; justify-content: center;
                text-align: center;
            }
            .ai-search-sync-ring-percent { font-size: 44px; font-weight: 700; color: #231a4f; line-height: 1; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; }
            .ai-search-sync-ring-count { font-size: 13px; color: #6d6489; margin-top: 6px; font-variant-numeric: tabular-nums; }
            .ai-search-sync-ring-label { font-size: 14px; color: #4a4a4a; margin-top: 20px; font-weight: 500; min-height: 20px; }

            /* Done state: check mark inside the ring */
            .ai-search-sync-ring-wrap.is-done .ai-search-sync-ring-fill { stroke: #22c55e; }
            .ai-search-sync-ring-wrap.is-done .ai-search-sync-ring-percent { display: none; }
            .ai-search-sync-ring-wrap.is-done .ai-search-sync-ring-count { display: none; }
            .ai-search-sync-ring-wrap.is-done .ai-search-sync-ring-check {
                display: flex; align-items: center; justify-content: center;
                width: 88px; height: 88px; border-radius: 50%;
                background: #22c55e; color: #fff;
                font-size: 44px; line-height: 1;
                animation: ai-sync-pop 0.35s ease-out;
            }
            .ai-search-sync-ring-check { display: none; }
            @keyframes ai-sync-pop {
                0% { transform: scale(0.4); opacity: 0; }
                60% { transform: scale(1.1); opacity: 1; }
                100% { transform: scale(1); }
            }

            /* Done-state CTAs */
            .ai-search-sync-done-actions { display: none; text-align: center; margin-top: 20px; }
            .ai-search-sync-done-actions.is-visible { display: block; }
            .ai-search-sync-done-actions a { text-decoration: none; }

            /* Error banner */
            .ai-search-sync-error {
                display: none;
                margin: 20px 0 0 0;
                padding: 14px 18px;
                background: #fcefef;
                border-radius: 10px;
                color: #7a1f1f;
                font-size: 13px;
            }
            .ai-search-sync-error.is-visible { display: block; }

            /* Empty / already-done states */
            .ai-search-sync-done-empty { padding: 28px 30px; background: linear-gradient(135deg, #f9f7fd 0%, #fdf4fb 100%); border-radius: 12px; text-align: center; }
            .ai-search-sync-done-empty h2 { margin: 0 0 8px 0; font-size: 20px; color: #231a4f; }
            .ai-search-sync-done-empty p { margin: 0 0 16px 0; color: #4a4a4a; font-size: 14px; }

            @media (max-width: 600px) {
                .ai-search-sync-card { padding: 24px 22px; border-radius: 12px; }
                .ai-search-sync-ring { width: 180px; height: 180px; }
                .ai-search-sync-ring-percent { font-size: 32px; }
                .ai-search-sync-start { font-size: 15px; padding: 14px 32px; }
            }
        </style>';
    }
    
}