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
     * Show setup wizard notice
     */
    public function show_setup_notice() {
        // Only show on admin pages, not during AJAX requests
        if ( ! is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            return;
        }

        // Check if we should show the wizard
        if ( ! get_option( 'ai_search_show_setup_wizard', false ) ) {
            return;
        }
        
        // Don't show if setup was already completed
        if ( get_option( 'ai_search_setup_completed', false ) ) {
            delete_option( 'ai_search_show_setup_wizard' );
            return;
        }

        // Don't show on the wizard page itself
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'ai-search' && isset( $_GET['setup'] ) ) {
            return;
        }

        $wizard_url = admin_url( 'options-general.php?page=ai-search&setup=wizard' );
        
        echo '<div class="notice notice-info is-dismissible ai-search-setup-notice">';
        echo '<h3><img src="' . AI_SEARCH_URL . 'assets/icon.svg" style="width: 24px; height: 24px; vertical-align: middle; margin-right: 8px;"> Welcome to AI Search!</h3>';
        echo '<p>Thank you for installing AI Search! Let\'s set up your intelligent search system in just a few minutes.</p>';
        echo '<p><a href="' . esc_url( $wizard_url ) . '" class="button button-primary">Start Setup Wizard</a> ';
        echo '<a href="#" class="button ai-search-dismiss-setup">Skip for Now</a></p>';
        echo '</div>';
    }
    
    /**
     * Enqueue wizard scripts
     */
    public function enqueue_scripts( $hook ) {
        // Only enqueue on admin pages
        if ( ! get_option( 'ai_search_show_setup_wizard', false ) ) {
            return;
        }

        wp_add_inline_script( 'jquery', '
            jQuery(document).ready(function($) {
                $(".ai-search-dismiss-setup").on("click", function(e) {
                    e.preventDefault();
                    $.post(ajaxurl, {
                        action: "ai_search_dismiss_wizard",
                        nonce: "' . wp_create_nonce( 'ai_search_dismiss_wizard' ) . '"
                    });
                    $(".ai-search-setup-notice").fadeOut();
                });
            });
        ' );

        // Add AJAX handler for dismissing wizard
        add_action( 'wp_ajax_ai_search_dismiss_wizard', function() {
            check_ajax_referer( 'ai_search_dismiss_wizard', 'nonce' );
            delete_option( 'ai_search_show_setup_wizard' );
            update_option( 'ai_search_setup_completed', true );
            wp_die();
        });
    }
    
    /**
     * Display setup wizard page
     */
    public function display_wizard_page() {
        // Handle wizard completion
        if ( isset( $_GET['completed'] ) && $_GET['completed'] === 'true' ) {
            delete_option( 'ai_search_show_setup_wizard' );
            update_option( 'ai_search_setup_completed', true );
            $this->display_completion_page();
            return;
        }

        $step = isset( $_GET['step'] ) ? intval( $_GET['step'] ) : 1;
        
        echo '<div class="wrap ai-search-setup-wizard">';
        echo '<h1>AI Search Setup Wizard</h1>';
        
        // Progress indicator
        echo '<div class="ai-search-progress">';
        echo '<div class="ai-search-progress-bar">';
        echo '<div class="ai-search-progress-fill" style="width: ' . ( ( $step / 3 ) * 100 ) . '%"></div>';
        echo '</div>';
        echo '<p>Step ' . $step . ' of 3</p>';
        echo '</div>';

        if ( $step === 1 ) {
            include plugin_dir_path( __FILE__ ) . 'views/wizard/step-welcome.php';
        } elseif ( $step === 2 ) {
            include plugin_dir_path( __FILE__ ) . 'views/wizard/step-provider.php';
        } elseif ( $step === 3 ) {
            include plugin_dir_path( __FILE__ ) . 'views/wizard/step-final.php';
        }

        // Wizard styles
        $this->output_wizard_styles();
        echo '</div>';
    }
    
    /**
     * Display completion page
     */
    private function display_completion_page() {
        include plugin_dir_path( __FILE__ ) . 'views/wizard/completion.php';
    }
    
    /**
     * Complete setup wizard
     */
    public function complete_setup() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'Unauthorized access', 'ai-search' ) );
        }

        check_admin_referer( 'ai_search_complete_setup' );

        // Save settings
        $provider = sanitize_text_field( $_POST['provider'] ?? 'ai_service' );
        $api_key = sanitize_text_field( $_POST['api_key'] ?? '' );
        $similarity_threshold = floatval( $_POST['similarity_threshold'] ?? 0.65 );
        
        update_option( 'ai_search_provider', $provider );
        update_option( 'ai_search_api_key', $api_key );
        update_option( 'ai_search_similarity_threshold', $similarity_threshold );

        // Handle AI service registration
        if ( $provider === 'ai_service' ) {
            $service_client = new AI_Search_Service();
            $service_token = $service_client->register_origin();
            if ( $service_token ) {
                update_option( 'ai_search_service_token', $service_token );
            }
        }

        // Setup WooCommerce if enabled
        if ( isset( $_POST['enable_woocommerce'] ) && class_exists( 'WooCommerce' ) ) {
            update_option( 'ai_search_woocommerce_fields', [
                'product_description',
                'product_short_description',
                'product_categories',
                'product_tags'
            ]);
        }

        // Generate initial embeddings if requested
        if ( isset( $_POST['generate_initial_embeddings'] ) ) {
            $this->generate_initial_embeddings();
        }

        // Mark setup as complete
        delete_option( 'ai_search_show_setup_wizard' );
        
        // Also set a flag that setup was completed to prevent re-showing
        update_option( 'ai_search_setup_completed', true );

        wp_redirect( admin_url( 'options-general.php?page=ai-search&setup=wizard&completed=true' ) );
        exit;
    }
    
    /**
     * Generate initial embeddings during setup
     */
    private function generate_initial_embeddings() {
        $posts = get_posts([
            'numberposts' => 50,
            'post_status' => 'publish',
            'meta_query'  => [
                [
                    'key'     => '_ai_search_embedding',
                    'compare' => 'NOT EXISTS'
                ]
            ]
        ]);

        // Get AI_Search instance to use generate_embedding method
        $ai_search = AI_Search::get_instance();
        foreach ( $posts as $post ) {
            $ai_search->generate_embedding( $post->ID );
        }
    }
    
    /**
     * Output wizard styles
     */
    private function output_wizard_styles() {
        echo '<style>
            .ai-search-setup-wizard { max-width: 700px; }
            .ai-search-progress { margin: 20px 0; }
            .ai-search-progress-bar { width: 100%; height: 10px; background: #f1f1f1; border-radius: 5px; margin-bottom: 10px; }
            .ai-search-progress-fill { height: 100%; background: #2271b1; border-radius: 5px; transition: width 0.3s ease; }
            .ai-search-wizard-content { background: #fff; padding: 30px; border: 1px solid #ddd; border-radius: 8px; margin: 20px 0; }
            .ai-search-wizard-buttons { text-align: center; margin-top: 30px; }
            .ai-search-wizard-buttons .button { margin: 0 10px; }
            .ai-search-feature-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
            .ai-search-feature { padding: 15px; border: 1px solid #ddd; border-radius: 5px; text-align: center; }
            .ai-search-provider-option { padding: 20px; margin: 15px 0; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
            .ai-search-provider-option:hover, .ai-search-provider-option.selected { border-color: #2271b1; background: #f8f9fa; }
            .ai-search-provider-option input[type="radio"] { margin-right: 10px; }
        </style>';
    }
    
    /**
     * Plugin activation handler
     */
    public static function activate_plugin() {
        // Set flag to show setup wizard
        update_option( 'ai_search_show_setup_wizard', true );
        
        // Set default settings
        add_option( 'ai_search_provider', 'ai_service' );
        add_option( 'ai_search_similarity_threshold', 0.5 );
        
        // Set activation redirect flag
        update_option( 'ai_search_activation_redirect', true );
    }
}