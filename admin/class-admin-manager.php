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
    }

    /**
     * Initialize components
     */
    private function init_components() {
        $this->settings_pages = new AI_Search_Settings_Pages();
        $this->setup_wizard = new AI_Search_Setup_Wizard();
        $this->post_meta_box = new AI_Search_Post_Meta_Box();
    }
    
    /**
     * Register admin hooks
     */
    private function register_hooks() {
        add_action( 'admin_menu', [ $this, 'register_settings_menu' ] );
        add_action( 'admin_notices', [ $this->setup_wizard, 'show_setup_notice' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
        add_action( 'admin_enqueue_scripts', [ $this->setup_wizard, 'enqueue_scripts' ] );
        add_action( 'admin_head', [ $this, 'add_menu_icon_styles' ] );

        // Admin post actions
        add_action( 'admin_post_ai_search_generate_embeddings', [ $this->settings_pages, 'generate_selected_embeddings' ] );
        add_action( 'admin_post_ai_search_clear_cache', [ $this->settings_pages, 'clear_embeddings_cache' ] );
        add_action( 'admin_post_ai_search_validate_token', [ $this->settings_pages, 'validate_service_token' ] );
        add_action( 'admin_post_ai_search_save_custom_fields', [ $this->settings_pages, 'save_custom_fields_settings' ] );
        add_action( 'admin_post_ai_search_save_woocommerce_fields', [ $this->settings_pages, 'save_woocommerce_fields_settings' ] );
        add_action( 'admin_post_ai_search_refresh_quota', [ $this->settings_pages, 'refresh_quota_data' ] );
        add_action( 'admin_post_ai_search_complete_setup', [ $this->setup_wizard, 'complete_setup' ] );

        // AJAX actions
        add_action( 'wp_ajax_ai_search_validate_token', [ $this->settings_pages, 'validate_service_token' ] );
    }
    
    /**
     * Enqueue admin CSS and JS
     */
    public function enqueue_admin_assets( $hook ) {
        // Only load on our settings page (now it's a top-level menu)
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

        add_submenu_page(
            'ai-search',
            'Setup Wizard',
            'Setup Wizard',
            'manage_options',
            'ai-search&setup=wizard',
            [ $this->settings_pages, 'display_settings_page' ]
        );

        add_submenu_page(
            'ai-search',
            'Support Forum',
            'Support Forum',
            'manage_options',
            'https://wordpress.org/support/plugin/ai-search/',
            ''
        );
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
        </style>
        <?php
    }
}