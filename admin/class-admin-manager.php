<?php
/**
 * AI Search Admin Manager
 * 
 * Handles all admin interface functionality
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Admin_Manager {
    
    /**
     * @var AI_Search_Settings_Pages
     */
    private $settings_pages;
    
    /**
     * @var AI_Search_Setup_Wizard
     */
    private $setup_wizard;

    /**
     * @var AI_Search_Post_Meta_Box
     */
    private $post_meta_box;

    /**
     * Initialize admin manager
     */
    public function __construct() {
        $this->load_dependencies();
        $this->init_components();
        $this->register_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once plugin_dir_path( __FILE__ ) . 'class-settings-pages.php';
        require_once plugin_dir_path( __FILE__ ) . 'class-setup-wizard.php';
        require_once plugin_dir_path( __FILE__ ) . 'class-post-meta-box.php';
        require_once plugin_dir_path( __FILE__ ) . 'class-deactivation-feedback.php';
    }

    /**
     * Initialize components
     */
    private function init_components() {
        $this->settings_pages = new AI_Search_Settings_Pages();
        $this->setup_wizard = new AI_Search_Setup_Wizard();
        $this->post_meta_box = new AI_Search_Post_Meta_Box();
        new AI_Search_Deactivation_Feedback();
    }
    
    /**
     * Register admin hooks
     */
    private function register_hooks() {
        add_action( 'admin_menu', [ $this, 'register_settings_menu' ] );
        // v1.49.0: insights at a glance for everyone with the dashboard.
        add_action( 'wp_dashboard_setup', [ $this, 'register_dashboard_widget' ] );
        // v1.47.0: entering any AI Search admin screen invalidates the plan /
        // quota transients, so a plan change made elsewhere (claim key, Stripe
        // webhook, support toggle) is reflected on the very next pageview
        // without the merchant having to press "Refresh quota". The next
        // $qm->get_quota_data() call in the render fetches fresh.
        add_action( 'current_screen', [ $this, 'maybe_refresh_plan_cache' ] );
        add_action( 'admin_notices', [ $this->setup_wizard, 'show_setup_notice' ] );
        add_action( 'admin_notices', [ $this->setup_wizard, 'show_setup_success_notice' ] );
        add_action( 'admin_notices', [ $this, 'show_domain_mismatch_notice' ] );
        add_action( 'admin_notices', [ $this, 'show_woocommerce_welcome_notice' ] );
        add_action( 'admin_notices', [ $this, 'show_quota_warning_banner' ] );
        add_action( 'admin_notices', [ $this, 'show_pro_upgrade_banner' ] );
        add_action( 'admin_post_ai_search_snooze_quota_banner', [ $this, 'snooze_quota_banner' ] );
        add_action( 'admin_post_ai_search_dismiss_quota_banner_forever', [ $this, 'dismiss_quota_banner_forever' ] );
        add_action( 'admin_post_ai_search_dismiss_pro_banner_forever', [ $this, 'dismiss_pro_banner_forever' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
        add_action( 'admin_enqueue_scripts', [ $this->setup_wizard, 'enqueue_scripts' ] );
        add_action( 'admin_head', [ $this, 'add_menu_icon_styles' ] );
        add_filter( 'parent_file', [ $this, 'fix_admin_parent_file' ] );
        add_filter( 'submenu_file', [ $this, 'fix_admin_submenu_file' ] );

        // Admin post actions
        // v1.42.0: the `admin_post_ai_search_generate_embeddings` form action
        // is gone — Indexing tab drives wp_ajax_ai_search_generate_batch now.
        add_action( 'admin_post_ai_search_generate_term_embeddings', [ $this->settings_pages, 'generate_term_embeddings_bulk' ] );
        add_action( 'admin_post_ai_search_clear_cache', [ $this->settings_pages, 'clear_embeddings_cache' ] );
        add_action( 'admin_post_ai_search_clear_cache_filtered', [ $this->settings_pages, 'clear_embeddings_cache_filtered' ] );
        add_action( 'admin_post_ai_search_validate_token', [ $this->settings_pages, 'validate_service_token' ] );
        add_action( 'admin_post_ai_search_recover_token', [ $this->settings_pages, 'recover_service_token' ] );
        add_action( 'admin_post_ai_search_save_custom_fields', [ $this->settings_pages, 'save_custom_fields_settings' ] );
        add_action( 'admin_post_ai_search_save_woocommerce_fields', [ $this->settings_pages, 'save_woocommerce_fields_settings' ] );
        add_action( 'admin_post_ai_search_refresh_quota', [ $this->settings_pages, 'refresh_quota_data' ] );
        add_action( 'admin_post_ai_search_claim_subscription', [ $this->settings_pages, 'handle_claim_subscription' ] );
        add_action( 'admin_post_ai_search_release_slot', [ $this->settings_pages, 'handle_release_slot' ] );
        add_action( 'admin_post_ai_search_dismiss_reindex_notice', [ $this->settings_pages, 'handle_dismiss_reindex_notice' ] );
        // v1.49.0: native Upgrade page CTA → server-to-server Stripe Session.
        add_action( 'admin_post_ai_search_start_trial', [ $this->settings_pages, 'handle_start_trial' ] );
        // v1.44.1 security: the legacy `admin_post_ai_search_complete_setup`
        // handler was CSRF-free and accepted `api_key` from POST — a
        // vulnerability that let a forged cross-site POST swap the site's
        // OpenAI key for an attacker's. The handler had no live UI caller
        // since v1.40.0 (step-final.php was removed). Registration dropped.
        add_action( 'admin_post_ai_search_reconnect_service', [ $this, 'reconnect_service' ] );

        // AJAX actions
        add_action( 'wp_ajax_ai_search_validate_token', [ $this->settings_pages, 'validate_service_token' ] );
        add_action( 'wp_ajax_ai_search_get_taxonomies', [ $this, 'ajax_get_taxonomies' ] );
        add_action( 'wp_ajax_ai_search_get_terms', [ $this, 'ajax_get_terms' ] );
        add_action( 'wp_ajax_ai_search_dismiss_woo_welcome', [ $this, 'ajax_dismiss_woo_welcome' ] );
        add_action( 'admin_post_ai_search_dismiss_blocks_notice', [ $this, 'dismiss_blocks_notice' ] );
        add_action( 'admin_post_ai_search_snooze_pro_banner', [ $this, 'snooze_pro_banner' ] );
        add_action( 'wp_ajax_ai_search_wizard_generate_batch', [ $this->setup_wizard, 'ajax_generate_batch' ] );
        // v1.42.0: generic-named alias for the Indexing tab and any future
        // surface. Same handler, same nonce, so both callers stay in sync.
        add_action( 'wp_ajax_ai_search_generate_batch', [ $this->setup_wizard, 'ajax_generate_batch' ] );
        add_action( 'wp_ajax_ai_search_fast_backfill_batch', [ 'AI_Search_Fast_Search', 'ajax_backfill_batch' ] );
        // v1.45.0 — vector format migration (v1 JSON → v2 packed binary).
        add_action( 'wp_ajax_ai_search_vector_migration_start',    [ 'AI_Search_Vector_Migration', 'ajax_start' ] );
        add_action( 'wp_ajax_ai_search_vector_migration_batch',    [ 'AI_Search_Vector_Migration', 'ajax_batch' ] );
        add_action( 'wp_ajax_ai_search_vector_migration_finalize', [ 'AI_Search_Vector_Migration', 'ajax_finalize' ] );
        add_action( 'wp_ajax_ai_search_vector_migration_dismiss',  [ 'AI_Search_Vector_Migration', 'ajax_dismiss' ] );
        add_action( 'admin_notices',                               [ 'AI_Search_Vector_Migration', 'maybe_render_done_notice' ] );
        add_action( 'wp_ajax_ai_search_wizard_prepare_sync', [ $this->setup_wizard, 'ajax_prepare_sync' ] );
        add_action( 'wp_ajax_ai_search_dismiss_wizard', [ $this->setup_wizard, 'ajax_dismiss_wizard' ] );
        add_action( 'wp_ajax_ai_search_dismiss_setup_success', [ $this->setup_wizard, 'ajax_dismiss_setup_success' ] );
        add_action( 'wp_ajax_ai_search_test_query', [ $this->settings_pages, 'ajax_test_query' ] );
    }

    /**
     * AJAX handler to get taxonomies for a post type.
     */
    public function ajax_get_taxonomies() {
        check_ajax_referer( 'ai_search_ajax' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $post_type = isset( $_POST['post_type'] ) ? sanitize_text_field( $_POST['post_type'] ) : 'post';
        $taxonomies = get_object_taxonomies( $post_type, 'objects' );

        $result = [];
        foreach ( $taxonomies as $taxonomy ) {
            if ( $taxonomy->public && $taxonomy->show_ui ) {
                $result[ $taxonomy->name ] = [
                    'label' => $taxonomy->label,
                    'name'  => $taxonomy->name,
                ];
            }
        }

        wp_send_json_success( $result );
    }

    /**
     * AJAX handler to get terms for a taxonomy.
     */
    public function ajax_get_terms() {
        check_ajax_referer( 'ai_search_ajax' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $taxonomy = isset( $_POST['taxonomy'] ) ? sanitize_text_field( $_POST['taxonomy'] ) : '';

        if ( empty( $taxonomy ) || ! taxonomy_exists( $taxonomy ) ) {
            wp_send_json_error( 'Invalid taxonomy' );
        }

        $terms = get_terms( [
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
            'number'     => 100,
        ] );

        if ( is_wp_error( $terms ) ) {
            wp_send_json_error( $terms->get_error_message() );
        }

        $result = [];
        foreach ( $terms as $term ) {
            $result[] = [
                'id'    => $term->term_id,
                'name'  => $term->name,
                'slug'  => $term->slug,
                'count' => $term->count,
            ];
        }

        wp_send_json_success( $result );
    }
    
    /**
     * Enqueue admin CSS and JS
     */
    public function enqueue_admin_assets( $hook ) {
        // v1.49.0: the Upgrade submenu has its own stylesheet and is hooked
        // under `ai-search_page_ai-search-upgrade`. Load it there only.
        if ( 'ai-search_page_ai-search-upgrade' === $hook ) {
            wp_enqueue_style(
                'ai-search-admin-upgrade',
                plugins_url( 'css/admin-upgrade.css', __FILE__ ),
                [],
                AI_SEARCH_VERSION
            );
            return;
        }

        // Only load the main settings CSS on our top-level menu page.
        if ( 'toplevel_page_ai-search' !== $hook ) {
            return;
        }

        // Enqueue WordPress pointer for compatibility with other plugins
        wp_enqueue_script( 'wp-pointer' );
        wp_enqueue_style( 'wp-pointer' );

        wp_enqueue_style(
            'ai-search-admin-settings',
            plugins_url( 'css/admin-settings.css', __FILE__ ),
            [],
            AI_SEARCH_VERSION
        );
    }

    /**
     * Drop the plan / quota transients when the admin lands on any AI Search
     * screen. Keeps the merchant's view of their subscription in lockstep
     * with the service without them having to hit "Refresh quota" — the
     * cache was built for frontend hot-path reads, not admin.
     *
     * The 6h transient still protects frontend calls (search, suggest, Fast
     * Search gate) because this hook only runs inside wp-admin.
     *
     * @since 1.47.0
     */
    public function maybe_refresh_plan_cache() {
        if ( ! function_exists( 'get_current_screen' ) ) return;
        $screen = get_current_screen();
        if ( ! $screen || empty( $screen->id ) ) return;
        // Match the top-level "AI Search" page and every submenu underneath
        // it. WordPress builds submenu screen IDs as "ai-search_page_<slug>",
        // and the top-level as "toplevel_page_ai-search" - both match this
        // substring, and no non-plugin screen uses "ai-search" as a token.
        if ( false === strpos( $screen->id, 'ai-search' ) ) return;
        delete_transient( 'ai_search_quota_data' );
        delete_transient( 'ai_search_validation_data' );
    }

    /**
     * Register settings menu in admin
     */
    public function register_settings_menu() {
        // Main menu page
        add_menu_page(
            'AI Search',                                    // Page title
            'AI Search',                                    // Menu title
            'manage_options',                               // Capability
            'ai-search',                                    // Menu slug
            [ $this->settings_pages, 'display_settings_page' ], // Callback
            AI_SEARCH_URL . 'assets/icon.svg',             // Icon
            58                                              // Position (before Settings)
        );

        // Submenu pages
        add_submenu_page(
            'ai-search',                                    // Parent slug
            'General Settings',                             // Page title
            'General Settings',                             // Menu title
            'manage_options',                               // Capability
            'ai-search',                                    // Menu slug (same as parent for first item)
            [ $this->settings_pages, 'display_settings_page' ] // Callback
        );

        // The Setup Wizard submenu only makes sense until the user has
        // walked through it. After that it's noise: the same settings live
        // in the tabs, and a permanent "Setup Wizard" item next to the
        // General/Search/Indexing surface reads like the plugin still
        // isn't configured. The wizard URL keeps working for anyone who
        // navigates to it manually.
        if ( ! get_option( 'ai_search_setup_completed', false ) ) {
            add_submenu_page(
                'ai-search',
                'Setup Wizard',
                'Setup Wizard',
                'manage_options',
                'ai-search&setup=wizard',
                [ $this->settings_pages, 'display_settings_page' ]
            );
        }

        // Upgrade submenu — Free plan only, AI Service provider only.
        //   * Paid customers already got what they were pitched, a permanent
        //     "Upgrade" item after checkout reads as unresolved status.
        //   * OpenAI (BYO key) users pay OpenAI directly and have no plan
        //     concept in our service — showing them "Upgrade — 14-day trial"
        //     would be misleading, so hide it.
        if ( 'ai_service' === get_option( 'ai_search_provider', 'ai_service' )
            && $this->is_on_free_plan() ) {
            add_submenu_page(
                'ai-search',
                __( 'Upgrade', 'ai-search' ),
                __( 'Upgrade: 14-day trial', 'ai-search' ),
                'manage_options',
                'ai-search-upgrade',
                [ $this, 'display_upgrade_page' ]
            );
        }

        add_submenu_page(
            'ai-search',
            'Ask for help! Support',
            'Ask for help! Support',
            'manage_options',
            'https://wordpress.org/support/plugin/ai-search/',
            ''
        );
    }
    
    /**
     * Whether this site is currently on the Free plan.
     *
     * Reads from the quota transient the Quota Manager keeps (6h cache) —
     * NEVER makes an HTTP call from here, because admin_menu fires on
     * every wp-admin page load and blocking the sidebar on a 20s request
     * to Railway would tank the whole dashboard. If the transient is
     * empty, default to Free: worst case the paid customer sees an
     * unnecessary "Upgrade" item until the next quota refresh — mildly
     * annoying, not broken.
     *
     * @return bool
     */
    private function is_on_free_plan() {
        $quota = get_transient( 'ai_search_quota_data' );
        if ( ! is_array( $quota ) ) {
            return true;
        }
        $plan = isset( $quota['plan'] )         ? $quota['plan']         : null;
        $sub  = isset( $quota['subscription'] ) ? $quota['subscription'] : null;
        $key  = is_array( $plan ) && isset( $plan['key'] ) ? (string) $plan['key'] : 'free';
        return ! ( 'free' !== $key && is_array( $sub ) );
    }

    /**
     * Render the Upgrade page — a full-height iframe of the pricing page
     * in embed mode so the customer never leaves wp-admin.
     */
    public function display_upgrade_page() {
        // v1.49.0: native Upgrade page replaces the iframe to
        // wp-search.ai/pricing. Two plan cards, each with a trial CTA that
        // posts to admin-post → server-to-server authenticated call to the
        // service → Stripe Checkout with prefilled email + origin=wp_admin
        // metadata. Pricing numbers are hardcoded here on purpose: the
        // marketing page keeps canonical pricing for the public, this
        // screen keeps canonical pricing for the plugin's own funnel.
        // Read the quota transient directly — the 6h cache is kept fresh by
        // maybe_refresh_plan_cache() entering this screen, and we do not
        // want to make a blocking HTTP call on every page render.
        $quota = get_transient( 'ai_search_quota_data' );
        $usage_line = '';
        if ( is_array( $quota ) && isset( $quota['usage']['used'], $quota['usage']['limit'] ) ) {
            $used  = (int) $quota['usage']['used'];
            $limit = (int) $quota['usage']['limit'];
            $usage_line = sprintf(
                /* translators: 1: embeddings used this month, 2: monthly limit */
                __( 'You have used %1$s of %2$s embeddings this month.', 'ai-search' ),
                '<strong>' . esc_html( number_format_i18n( $used ) ) . '</strong>',
                '<strong>' . esc_html( number_format_i18n( $limit ) ) . '</strong>'
            );
        }

        $error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
        $start_action_url = admin_url( 'admin-post.php' );
        ?>
        <div class="wrap ais-upgrade-wrap">
            <?php if ( 'start_trial_failed' === $error ) : ?>
            <div class="notice notice-error"><p><?php esc_html_e( 'We could not start your trial. Please try again in a minute, or use the full pricing page.', 'ai-search' ); ?></p></div>
            <?php endif; ?>

            <div class="ais-upgrade-hero">
                <p class="ais-upgrade-eyebrow"><?php esc_html_e( 'Upgrade AI Search', 'ai-search' ); ?></p>
                <h1 class="ais-upgrade-title"><?php esc_html_e( 'Pick the plan that fits your catalogue', 'ai-search' ); ?></h1>
                <?php if ( $usage_line ) : ?>
                <p class="ais-upgrade-usage"><?php echo wp_kses( $usage_line, [ 'strong' => [] ] ); ?></p>
                <?php endif; ?>
            </div>

            <div class="ais-upgrade-grid">

                <div class="ais-upgrade-card">
                    <p class="ais-upgrade-plan-name"><?php esc_html_e( 'Standard', 'ai-search' ); ?></p>
                    <p class="ais-upgrade-price"><span class="ais-upgrade-amount">&euro;19</span><span class="ais-upgrade-per">/year</span></p>
                    <p class="ais-upgrade-sub"><?php esc_html_e( 'or &euro;3/month billed immediately', 'ai-search' ); ?></p>
                    <ul class="ais-upgrade-bullets">
                        <li><?php esc_html_e( '100,000 embeddings per month', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Fast Search (cloud-hosted ranking)', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Larger embedding model (text-embedding-3-large)', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Dual-vector title + body embeddings', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Email support', 'ai-search' ); ?></li>
                    </ul>
                    <form method="post" action="<?php echo esc_url( $start_action_url ); ?>" class="ais-upgrade-cta-form">
                        <?php wp_nonce_field( 'ai_search_start_trial' ); ?>
                        <input type="hidden" name="action" value="ai_search_start_trial" />
                        <input type="hidden" name="plan" value="standard" />
                        <input type="hidden" name="cycle" value="annual" />
                        <button type="submit" class="ais-upgrade-cta"><?php esc_html_e( 'Start 14-day free trial &rarr;', 'ai-search' ); ?></button>
                    </form>
                    <p class="ais-upgrade-microcopy"><?php esc_html_e( '14-day free trial &middot; cancel any time', 'ai-search' ); ?></p>
                    <p class="ais-upgrade-alt">
                        <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'ai_search_start_trial', 'plan' => 'standard', 'cycle' => 'monthly' ], $start_action_url ), 'ai_search_start_trial' ) ); ?>"><?php esc_html_e( 'or subscribe monthly &mdash; no trial, billed today', 'ai-search' ); ?></a>
                    </p>
                </div>

                <div class="ais-upgrade-card ais-upgrade-card-pro">
                    <p class="ais-upgrade-badge"><?php esc_html_e( 'For bigger catalogues', 'ai-search' ); ?></p>
                    <p class="ais-upgrade-plan-name"><?php esc_html_e( 'Pro', 'ai-search' ); ?></p>
                    <p class="ais-upgrade-price"><span class="ais-upgrade-amount">&euro;39</span><span class="ais-upgrade-per">/year</span></p>
                    <p class="ais-upgrade-sub"><?php esc_html_e( 'or &euro;6/month billed immediately', 'ai-search' ); ?></p>
                    <ul class="ais-upgrade-bullets">
                        <li><?php esc_html_e( '1,000,000 embeddings per month', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Fast Search with priority ranking pool', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Larger embedding model (text-embedding-3-large)', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Dual-vector title + body embeddings', 'ai-search' ); ?></li>
                        <li><?php esc_html_e( 'Priority email support', 'ai-search' ); ?></li>
                    </ul>
                    <form method="post" action="<?php echo esc_url( $start_action_url ); ?>" class="ais-upgrade-cta-form">
                        <?php wp_nonce_field( 'ai_search_start_trial' ); ?>
                        <input type="hidden" name="action" value="ai_search_start_trial" />
                        <input type="hidden" name="plan" value="pro" />
                        <input type="hidden" name="cycle" value="annual" />
                        <button type="submit" class="ais-upgrade-cta"><?php esc_html_e( 'Start 14-day free trial &rarr;', 'ai-search' ); ?></button>
                    </form>
                    <p class="ais-upgrade-microcopy"><?php esc_html_e( '14-day free trial &middot; cancel any time', 'ai-search' ); ?></p>
                    <p class="ais-upgrade-alt">
                        <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'ai_search_start_trial', 'plan' => 'pro', 'cycle' => 'monthly' ], $start_action_url ), 'ai_search_start_trial' ) ); ?>"><?php esc_html_e( 'or subscribe monthly &mdash; no trial, billed today', 'ai-search' ); ?></a>
                    </p>
                </div>

            </div>

            <p class="ais-upgrade-pricing-link">
                <a href="https://wp-search.ai/pricing/" target="_blank" rel="noopener"><?php esc_html_e( 'Compare everything on the full pricing page &rarr;', 'ai-search' ); ?></a>
            </p>
        </div>
        <?php
    }

    /**
     * Get settings pages instance
     */
    public function get_settings_pages() {
        return $this->settings_pages;
    }
    
    /**
     * Get setup wizard instance
     */
    public function get_setup_wizard() {
        return $this->setup_wizard;
    }

    /**
     * Add custom CSS for menu icon sizing
     */
    public function add_menu_icon_styles() {
        ?>
        <style>
            #adminmenu #toplevel_page_ai-search img {
                width: 18px;
                height: 18px;
            }
            /* v1.43.2: paint the "Upgrade: 14-day trial" submenu item green so
               the trial CTA pops in the sidebar even to users who scan menus
               fast. Hover state is unaffected (WP's own hover tint still
               works) because we set color via !important only on default. */
            #adminmenu #toplevel_page_ai-search .wp-submenu li a[href*="ai-search-upgrade"] {
                color: #19b36a !important;
                font-weight: 600;
            }
            #adminmenu #toplevel_page_ai-search .wp-submenu li a[href*="ai-search-upgrade"]:hover,
            #adminmenu #toplevel_page_ai-search .wp-submenu li a[href*="ai-search-upgrade"]:focus,
            #adminmenu #toplevel_page_ai-search .wp-submenu li.current a[href*="ai-search-upgrade"] {
                color: #2ec867 !important;
            }
        </style>
        <?php
    }

    /**
     * Fix parent file highlight for AI Search pages
     *
     * @param string $parent_file The parent file.
     * @return string
     */
    public function fix_admin_parent_file( $parent_file ) {
        global $pagenow;

        // Ensure AI Search menu is highlighted when on our pages
        if ( $pagenow === 'admin.php' && isset( $_GET['page'] ) && strpos( $_GET['page'], 'ai-search' ) === 0 ) {
            return 'ai-search';
        }

        return $parent_file;
    }

    /**
     * Fix submenu file highlight for AI Search pages
     *
     * @param string $submenu_file The submenu file.
     * @return string
     */
    public function fix_admin_submenu_file( $submenu_file ) {
        global $pagenow;

        if ( $pagenow === 'admin.php' && isset( $_GET['page'] ) && $_GET['page'] === 'ai-search' ) {
            // If we're on the wizard, highlight the wizard submenu
            if ( isset( $_GET['setup'] ) && $_GET['setup'] === 'wizard' ) {
                return 'ai-search&setup=wizard';
            }
            // Otherwise highlight the main settings
            return 'ai-search';
        }

        return $submenu_file;
    }

    /**
     * Show admin notice when domain doesn't match registered origin.
     */
    public function show_domain_mismatch_notice() {
        // Only show to admins
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Only check if using AI Search Service (not OpenAI)
        $provider = get_option( 'ai_search_provider', 'ai_service' );
        if ( $provider !== 'ai_service' ) {
            return;
        }

        // Check if token exists
        $service_token = get_option( 'ai_search_service_token' );
        if ( empty( $service_token ) ) {
            return;
        }

        // Check if reconnection was successful
        if ( isset( $_GET['ai_search_reconnected'] ) && $_GET['ai_search_reconnected'] === 'success' ) {
            ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <strong><?php esc_html_e( 'AI Search', 'ai-search' ); ?>:</strong>
                    <?php esc_html_e( 'Successfully reconnected to AI Search Service with the new domain.', 'ai-search' ); ?>
                </p>
            </div>
            <?php
            return;
        }

        if ( isset( $_GET['ai_search_reconnected'] ) && $_GET['ai_search_reconnected'] === 'error' ) {
            ?>
            <div class="notice notice-error is-dismissible">
                <p>
                    <strong><?php esc_html_e( 'AI Search', 'ai-search' ); ?>:</strong>
                    <?php esc_html_e( 'Failed to reconnect to AI Search Service. Please try again or contact support.', 'ai-search' ); ?>
                </p>
            </div>
            <?php
            return;
        }

        $service = new AI_Search_Service();
        if ( $service->check_origin_match() ) {
            return;
        }

        $registered_origin = $service->get_registered_origin();
        $current_origin = get_site_url();
        $reconnect_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=ai_search_reconnect_service' ),
            'ai_search_reconnect_service'
        );
        ?>
        <div class="notice notice-warning">
            <p>
                <strong><?php esc_html_e( 'AI Search - Domain Mismatch Detected', 'ai-search' ); ?></strong>
            </p>
            <p>
                <?php
                printf(
                    /* translators: 1: registered domain, 2: current domain */
                    esc_html__( 'Your AI Search Service token was registered for %1$s but your site is now running on %2$s. This may cause the search to fail.', 'ai-search' ),
                    '<code>' . esc_html( $registered_origin ) . '</code>',
                    '<code>' . esc_html( $current_origin ) . '</code>'
                );
                ?>
            </p>
            <p>
                <a href="<?php echo esc_url( $reconnect_url ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Reconnect with Current Domain', 'ai-search' ); ?>
                </a>
                <span class="description" style="margin-left: 10px;">
                    <?php esc_html_e( 'This will register a new token for the current domain.', 'ai-search' ); ?>
                </span>
            </p>
        </div>
        <?php
    }

    /**
     * Handle service reconnection.
     */
    public function reconnect_service() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'Unauthorized access', 'ai-search' ) );
        }

        check_admin_referer( 'ai_search_reconnect_service' );

        // Clear old token and origin
        delete_option( 'ai_search_service_token' );
        delete_option( 'ai_search_registered_origin' );

        // Register new token
        $service = new AI_Search_Service();
        $new_token = $service->register_origin();

        if ( $new_token ) {
            // v1.48.4: clear the background-retry state so the self-heal path
            // rearms if this install ever loses the token again.
            delete_option( 'ai_search_register_retry_count' );
            delete_transient( 'ai_search_register_retry_lock' );
            wp_redirect( admin_url( 'admin.php?page=ai-search&ai_search_reconnected=success' ) );
        } else {
            wp_redirect( admin_url( 'admin.php?page=ai-search&ai_search_reconnected=error' ) );
        }
        exit;
    }

    /**
     * Show a one-time welcome notice when WooCommerce is active.
     */
    public function show_woocommerce_welcome_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        if ( ! get_option( 'ai_search_setup_completed', false ) ) {
            return;
        }

        if ( get_option( 'ai_search_woo_welcome_dismissed', false ) ) {
            return;
        }

        $settings_url = admin_url( 'admin.php?page=ai-search&tab=woocommerce' );
        $nonce        = wp_create_nonce( 'ai_search_dismiss_woo_welcome' );
        ?>
        <div class="notice notice-info is-dismissible ai-search-woo-welcome-notice" data-nonce="<?php echo esc_attr( $nonce ); ?>">
            <p>
                <strong><?php esc_html_e( 'AI Search', 'ai-search' ); ?>:</strong>
                <?php esc_html_e( 'WooCommerce detected. The plugin has been pre-configured with product-friendly defaults — short descriptions, categories, and attributes are already included in your store\'s search index.', 'ai-search' ); ?>
            </p>
            <p>
                <a href="<?php echo esc_url( $settings_url ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Review product search settings', 'ai-search' ); ?>
                </a>
            </p>
        </div>
        <script>
        (function($){
            $(document).on('click', '.ai-search-woo-welcome-notice .notice-dismiss', function(){
                var nonce = $('.ai-search-woo-welcome-notice').data('nonce');
                $.post(ajaxurl, {
                    action: 'ai_search_dismiss_woo_welcome',
                    nonce: nonce
                });
            });
        })(jQuery);
        </script>
        <?php
    }

    /**
     * AJAX handler to permanently dismiss the WooCommerce welcome notice.
     */
    public function ajax_dismiss_woo_welcome() {
        check_ajax_referer( 'ai_search_dismiss_woo_welcome', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        update_option( 'ai_search_woo_welcome_dismissed', true );
        wp_send_json_success();
    }

    /**
     * Dismiss the "search as you type" announcement on the General tab.
     *
     * A plain admin-post link rather than AJAX: the notice lives inside the
     * settings form area, and a redirect back to the tab is the simplest
     * thing that works without JavaScript.
     *
     * @since 1.33.0
     */
    public function dismiss_blocks_notice() {
        check_admin_referer( 'ai_search_dismiss_blocks_notice' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'ai-search' ) );
        }

        update_option( 'ai_search_blocks_notice_dismissed', true );

        wp_safe_redirect( admin_url( 'admin.php?page=ai-search' ) );
        exit;
    }

    /**
     * Render a small "consider upgrading to a paid plan" banner on the
     * plugin's own admin pages.
     *
     * Guardrails:
     *   - never shown outside the plugin's own screens (wp.org guidelines
     *     scold plugins that nag on Dashboard, Plugins, Users, etc.)
     *   - never to paid customers (Standard/Pro users already have plan
     *     info in the Subscription panel)
     *   - never during the first-run experience (setup wizard not done
     *     yet - the user is still figuring out the free tier)
     *   - after the user dismisses it we back off for 60 days, then it
     *     may return once
     *
     * @since 1.34.1
     */
    public function show_pro_upgrade_banner() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || false === strpos( (string) $screen->id, 'ai-search' ) ) {
            return;
        }
        // Do not stack on top of the Subscription hero after a fresh claim,
        // or the reindex reminder card - both live on the General tab and
        // deserve to be the star for that first load.
        if ( get_transient( 'ai_search_claim_success' ) ) {
            return;
        }
        if ( ! get_option( 'ai_search_setup_completed', false ) ) {
            return;
        }
        // v1.35.0: if the quota banner is going to render this request, don't
        // stack another purple upsell above/below it - the quota story is
        // more urgent and specific, let it stand alone.
        if ( $this->resolve_quota_banner_variant() ) {
            return;
        }
        // v1.35.0: permanent opt-out. The 60-day snooze is fine when the
        // user is undecided; anyone who clicks "Don't show again" has
        // decided, and we owe them silence.
        if ( get_option( 'ai_search_pro_banner_dismissed_forever', false ) ) {
            return;
        }
        $snoozed_until = (int) get_option( 'ai_search_pro_banner_snoozed_until', 0 );
        if ( $snoozed_until > time() ) {
            return;
        }
        // Skip paid customers.
        $quota = get_transient( 'ai_search_quota_data' );
        if ( is_array( $quota ) && isset( $quota['plan']['key'] ) && 'free' !== $quota['plan']['key'] ) {
            return;
        }

        $pricing_url = 'https://wp-search.ai/pricing/?utm_source=wp-admin&utm_medium=pro-banner';
        $dismiss_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=ai_search_snooze_pro_banner' ),
            'ai_search_snooze_pro_banner'
        );
        $forever_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=ai_search_dismiss_pro_banner_forever' ),
            'ai_search_dismiss_pro_banner_forever'
        );
        ?>
        <div class="ai-search-pro-banner">
            <div class="ai-search-pro-banner__icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 3 L14 10 L21 12 L14 14 L12 21 L10 14 L3 12 L10 10 Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="ai-search-pro-banner__body">
                <strong class="ai-search-pro-banner__title"><?php esc_html_e( 'Smart Matching: up to 60% better semantic results', 'ai-search' ); ?></strong>
                <span class="ai-search-pro-banner__lede">
                    <?php esc_html_e( 'LLM enriches each product with 3-5 alternative phrasings before indexing — "cheap sofa" starts matching "affordable couch". Plus text-embedding-3-large and a higher monthly cap. 14-day free trial on annual plans — launch offer 35% off for six months.', 'ai-search' ); ?>
                </span>
            </div>
            <div class="ai-search-pro-banner__actions">
                <a href="<?php echo esc_url( $pricing_url ); ?>" class="ai-search-pro-banner__cta" target="_blank" rel="noopener"><?php esc_html_e( 'See plans', 'ai-search' ); ?></a>
                <span class="ai-search-pro-banner__dismisses">
                    <a href="<?php echo esc_url( $dismiss_url ); ?>" class="ai-search-pro-banner__dismiss" aria-label="<?php esc_attr_e( 'Snooze upgrade banner for 30 days', 'ai-search' ); ?>"><?php esc_html_e( 'Not now', 'ai-search' ); ?></a>
                    <span class="ai-search-pro-banner__dismiss-sep" aria-hidden="true">&middot;</span>
                    <a href="<?php echo esc_url( $forever_url ); ?>" class="ai-search-pro-banner__dismiss ai-search-pro-banner__dismiss--forever" aria-label="<?php esc_attr_e( 'Dismiss upgrade banner permanently', 'ai-search' ); ?>"><?php esc_html_e( 'Don\'t show again', 'ai-search' ); ?></a>
                </span>
            </div>
        </div>
        <?php
    }

    /**
     * Decide which quota-warning variant, if any, should render this
     * request. Returns 'quota_warning' (>= 80% used), 'quota_exhausted'
     * (>= 100% used), or null (do not show). Also honours the preview
     * query var so the design can be reviewed on any account state.
     *
     * The 80/100 thresholds compare the WORSE of the daily and monthly
     * fractions - a store that has burned 100% of today's throttle wants
     * the same red banner as one that used up its monthly cap.
     *
     * @since 1.35.0
     *
     * @return string|null 'quota_warning' | 'quota_exhausted' | null
     */
    private function resolve_quota_banner_variant() {
        // Preview mode: any admin can force a variant with ?ai_search_preview=...
        // on a plugin page to review the design. This bypasses plan/quota
        // checks so paid customers or fresh installs can see it too.
        $preview = isset( $_GET['ai_search_preview'] ) ? sanitize_key( (string) $_GET['ai_search_preview'] ) : '';
        if ( in_array( $preview, [ 'quota_warning', 'quota_exhausted' ], true ) ) {
            return $preview;
        }

        $quota = get_transient( 'ai_search_quota_data' );
        if ( ! is_array( $quota ) ) {
            return null;
        }
        // Only nag Free plans. Paid customers already have room.
        $plan_key = isset( $quota['plan']['key'] ) ? (string) $quota['plan']['key'] : 'free';
        if ( 'free' !== $plan_key ) {
            return null;
        }

        $used_daily  = (int) ( $quota['daily_usage'] ?? 0 );
        $limit_daily = (int) ( $quota['daily_limit'] ?? 0 );
        $used_total  = (int) ( $quota['total_embeddings_used'] ?? 0 );
        $limit_total = (int) ( $quota['total_embeddings_limit'] ?? 0 );

        $daily_pct = $limit_daily > 0 ? ( $used_daily / $limit_daily ) : 0;
        $total_pct = $limit_total > 0 ? ( $used_total / $limit_total ) : 0;
        $worst     = max( $daily_pct, $total_pct );

        if ( $worst >= 1.0 ) {
            return 'quota_exhausted';
        }
        if ( $worst >= 0.8 ) {
            return 'quota_warning';
        }
        return null;
    }

    /**
     * Render the quota-warning banner when Free-plan usage approaches or
     * hits the cap. Two variants (see resolve_quota_banner_variant()),
     * both dismissable via a short (3-day) snooze because the underlying
     * situation is dynamic - a purchase reset or a fresh month can flip
     * the state on its own.
     *
     * @since 1.35.0
     */
    public function show_quota_warning_banner() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || false === strpos( (string) $screen->id, 'ai-search' ) ) {
            return;
        }
        // Do not stack on the claim-success hero or a fresh install without
        // setup. Same reasoning as show_pro_upgrade_banner().
        if ( get_transient( 'ai_search_claim_success' ) ) {
            return;
        }
        if ( ! get_option( 'ai_search_setup_completed', false ) ) {
            return;
        }
        // Snooze / permanent-dismiss respect - both ignored when previewing
        // so the design can be reviewed even after the user opted out.
        $preview = isset( $_GET['ai_search_preview'] ) ? sanitize_key( (string) $_GET['ai_search_preview'] ) : '';
        if ( ! $preview && get_option( 'ai_search_quota_banner_dismissed_forever', false ) ) {
            return;
        }
        $snoozed_until = (int) get_option( 'ai_search_quota_banner_snoozed_until', 0 );
        if ( ! $preview && $snoozed_until > time() ) {
            return;
        }

        $variant = $this->resolve_quota_banner_variant();
        if ( ! $variant ) {
            return;
        }

        $pricing_url = 'https://wp-search.ai/pricing/?utm_source=wp-admin&utm_medium=quota-banner&utm_content=' . rawurlencode( $variant );
        $dismiss_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=ai_search_snooze_quota_banner' ),
            'ai_search_snooze_quota_banner'
        );
        $forever_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=ai_search_dismiss_quota_banner_forever' ),
            'ai_search_dismiss_quota_banner_forever'
        );

        if ( 'quota_exhausted' === $variant ) {
            $title = __( 'Monthly cap reached - new content is no longer being synced with AI', 'ai-search' );
            $lede  = __( 'You have used every embedding on the Free plan. Existing search keeps working, but new posts and updates will not be searchable until you upgrade or the monthly counter resets.', 'ai-search' );
            $cta   = __( 'Upgrade to keep syncing', 'ai-search' );
        } else {
            $title = __( 'You are running low on Free-plan embeddings', 'ai-search' );
            $lede  = __( 'At the current pace you will hit the monthly cap soon. Standard raises it to 25,000/month, runs on the more precise text-embedding-3-large model, and starts with a 14-day free trial on annual plans.', 'ai-search' );
            $cta   = __( 'See Standard', 'ai-search' );
        }
        ?>
        <div class="ai-search-quota-banner ai-search-quota-banner--<?php echo esc_attr( $variant ); ?>">
            <div class="ai-search-quota-banner__icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 3 L22 20 H2 Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                    <path d="M12 10 V14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    <circle cx="12" cy="17" r="1" fill="currentColor"/>
                </svg>
            </div>
            <div class="ai-search-quota-banner__body">
                <strong class="ai-search-quota-banner__title"><?php echo esc_html( $title ); ?></strong>
                <span class="ai-search-quota-banner__lede"><?php echo esc_html( $lede ); ?></span>
            </div>
            <div class="ai-search-quota-banner__actions">
                <a href="<?php echo esc_url( $pricing_url ); ?>" class="ai-search-quota-banner__cta" target="_blank" rel="noopener"><?php echo esc_html( $cta ); ?></a>
                <span class="ai-search-quota-banner__dismisses">
                    <a href="<?php echo esc_url( $dismiss_url ); ?>" class="ai-search-quota-banner__dismiss" aria-label="<?php esc_attr_e( 'Snooze quota banner for 3 days', 'ai-search' ); ?>"><?php esc_html_e( 'Not now', 'ai-search' ); ?></a>
                    <span class="ai-search-quota-banner__dismiss-sep" aria-hidden="true">&middot;</span>
                    <a href="<?php echo esc_url( $forever_url ); ?>" class="ai-search-quota-banner__dismiss ai-search-quota-banner__dismiss--forever" aria-label="<?php esc_attr_e( 'Dismiss quota banner permanently', 'ai-search' ); ?>"><?php esc_html_e( 'Don\'t show again', 'ai-search' ); ?></a>
                </span>
            </div>
        </div>
        <?php
    }

    /**
     * Snooze the quota banner for 3 days. Short window on purpose: at 80%
     * or 100% usage, the underlying situation changes fast (a monthly
     * reset, a claim, a spike), and hiding it for 60 days like the Pro
     * banner would risk them missing a real block later.
     *
     * @since 1.35.0
     */
    public function snooze_quota_banner() {
        check_admin_referer( 'ai_search_snooze_quota_banner' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'ai-search' ) );
        }

        update_option( 'ai_search_quota_banner_snoozed_until', time() + 3 * DAY_IN_SECONDS );

        $referer = wp_get_referer();
        wp_safe_redirect( $referer ? $referer : admin_url( 'admin.php?page=ai-search' ) );
        exit;
    }

    /**
     * Permanently dismiss the quota banner. Fired from the "Don't show
     * again" link. The user has decided; respect it.
     *
     * @since 1.35.0
     */
    public function dismiss_quota_banner_forever() {
        check_admin_referer( 'ai_search_dismiss_quota_banner_forever' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'ai-search' ) );
        }

        update_option( 'ai_search_quota_banner_dismissed_forever', true );

        $referer = wp_get_referer();
        wp_safe_redirect( $referer ? $referer : admin_url( 'admin.php?page=ai-search' ) );
        exit;
    }

    /**
     * Permanently dismiss the Pro upgrade banner. Fired from the "Don't
     * show again" link that sits next to the 60-day snooze.
     *
     * @since 1.35.0
     */
    public function dismiss_pro_banner_forever() {
        check_admin_referer( 'ai_search_dismiss_pro_banner_forever' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'ai-search' ) );
        }

        update_option( 'ai_search_pro_banner_dismissed_forever', true );

        $referer = wp_get_referer();
        wp_safe_redirect( $referer ? $referer : admin_url( 'admin.php?page=ai-search' ) );
        exit;
    }

    /**
     * Snooze the Pro banner for 60 days. Not "dismiss forever" on purpose:
     * a user who declined two months ago might be in a very different
     * place now, and one gentle reappearance in that window is a fair
     * trade for the noise it would take to build a full "reminders" UI.
     *
     * @since 1.34.1
     */
    public function snooze_pro_banner() {
        check_admin_referer( 'ai_search_snooze_pro_banner' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'ai-search' ) );
        }

        update_option( 'ai_search_pro_banner_snoozed_until', time() + 30 * DAY_IN_SECONDS );

        $referer = wp_get_referer();
        wp_safe_redirect( $referer ? $referer : admin_url( 'admin.php?page=ai-search' ) );
        exit;
    }

    /**
     * Register the dashboard widget.
     *
     * Visible to anyone with edit_posts (editors / shop managers), since
     * the data is strictly aggregate — queries and counts, no personal
     * information. Admins who do not want it can always hide it via
     * Screen Options.
     *
     * @since 1.49.0
     */
    public function register_dashboard_widget() {
        if ( ! current_user_can( 'edit_posts' ) ) return;
        wp_add_dashboard_widget(
            'ai_search_insights_widget',
            __( 'AI Search &mdash; this week', 'ai-search' ),
            [ $this, 'render_dashboard_widget' ]
        );
    }

    /**
     * Render the dashboard widget.
     *
     * Three stat tiles + top-3 rescued + top-3 no-results + link to the
     * Insights tab. When logging is off, show a one-line prompt instead of
     * a blank widget.
     *
     * @since 1.49.0
     */
    public function render_dashboard_widget() {
        $logging_enabled = (bool) get_option( 'ai_search_logging_enabled', true );
        $insights_url    = admin_url( 'admin.php?page=ai-search-insights' );

        if ( ! $logging_enabled ) {
            echo '<p style="margin:0;color:#6b7280;">';
            printf(
                /* translators: %s: link to Insights tab */
                esc_html__( 'Search logging is off. %s to see what shoppers search for.', 'ai-search' ),
                '<a href="' . esc_url( $insights_url ) . '">' . esc_html__( 'Turn it on', 'ai-search' ) . '</a>'
            );
            echo '</p>';
            return;
        }

        $summary   = AI_Search::logs_summary( 7 );
        $top_three = AI_Search::top_searches_since( 7, 3 );
        $top_zero  = AI_Search::top_no_results_since( 7, 3 );

        if ( 0 === $summary['total'] ) {
            echo '<p style="margin:0;color:#6b7280;">';
            esc_html_e( 'No searches yet this week. Insights appear here once visitors use your search.', 'ai-search' );
            echo '</p>';
            return;
        }
        ?>
        <style>
            .ais-dw-tiles{display:flex;gap:10px;margin:0 0 14px;}
            .ais-dw-tile{flex:1;padding:10px 8px;border-radius:8px;background:linear-gradient(135deg,rgba(55,38,150,0.06),rgba(248,119,229,0.06));text-align:center;}
            .ais-dw-tile-n{font-size:1.4rem;font-weight:700;color:#231a4f;line-height:1;}
            .ais-dw-tile-l{margin-top:4px;font-size:0.72rem;color:#6b7280;letter-spacing:0.04em;text-transform:uppercase;font-weight:600;}
            .ais-dw-list{margin:0 0 12px;padding:0;list-style:none;}
            .ais-dw-list li{padding:6px 0;border-top:1px solid #f0edf8;display:flex;justify-content:space-between;gap:8px;font-size:0.9rem;}
            .ais-dw-list li:first-child{border-top:0;}
            .ais-dw-list li span{color:#8a83a1;font-size:0.82rem;}
            .ais-dw-head{margin:0 0 4px;font-size:0.82rem;font-weight:700;color:#372696;letter-spacing:0.06em;text-transform:uppercase;}
            .ais-dw-foot{margin:4px 0 0;}
        </style>
        <div class="ais-dw-tiles">
            <div class="ais-dw-tile">
                <div class="ais-dw-tile-n"><?php echo esc_html( number_format_i18n( $summary['total'] ) ); ?></div>
                <div class="ais-dw-tile-l"><?php esc_html_e( 'searches', 'ai-search' ); ?></div>
            </div>
            <div class="ais-dw-tile">
                <div class="ais-dw-tile-n" style="color:#372696;"><?php echo esc_html( number_format_i18n( $summary['rescued'] ) ); ?></div>
                <div class="ais-dw-tile-l"><?php esc_html_e( 'rescued by AI', 'ai-search' ); ?></div>
            </div>
            <div class="ais-dw-tile">
                <div class="ais-dw-tile-n" style="color:#f877e5;"><?php echo esc_html( number_format_i18n( $summary['no_results'] ) ); ?></div>
                <div class="ais-dw-tile-l"><?php esc_html_e( 'zero results', 'ai-search' ); ?></div>
            </div>
        </div>

        <?php if ( ! empty( $top_three ) ) : ?>
        <p class="ais-dw-head"><?php esc_html_e( 'Top searches', 'ai-search' ); ?></p>
        <ul class="ais-dw-list">
            <?php foreach ( $top_three as $row ) : ?>
            <li><strong><?php echo esc_html( $row->query ); ?></strong><span><?php
                /* translators: %s: times a search was performed */
                printf( esc_html__( '%s times', 'ai-search' ), esc_html( number_format_i18n( (int) $row->hits ) ) );
            ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <?php if ( ! empty( $top_zero ) ) : ?>
        <p class="ais-dw-head" style="color:#f877e5;"><?php esc_html_e( 'Searched but found nothing', 'ai-search' ); ?></p>
        <ul class="ais-dw-list">
            <?php foreach ( $top_zero as $row ) : ?>
            <li><strong><?php echo esc_html( $row->query ); ?></strong><span><?php
                printf( esc_html__( '%s times', 'ai-search' ), esc_html( number_format_i18n( (int) $row->hits ) ) );
            ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <p class="ais-dw-foot"><a href="<?php echo esc_url( $insights_url ); ?>"><?php esc_html_e( 'See full Insights &rarr;', 'ai-search' ); ?></a></p>
        <?php
    }
}