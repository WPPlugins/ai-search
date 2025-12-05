<?php
/**
 * Plugin Name: AI Search
 * Description: Replaces the default search with an intelligent search system.
 * Version: 1.9.0
 * Author: samuelsilvapt
 * License: GPL2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Define plugin constants
define( 'AI_SEARCH_VERSION', '1.8.0' );
define( 'AI_SEARCH_PATH', plugin_dir_path( __FILE__ ) );
define( 'AI_SEARCH_URL', plugin_dir_url( __FILE__ ) );

// Load dependencies
require_once AI_SEARCH_PATH . 'includes/class-ai-search-service.php';
require_once AI_SEARCH_PATH . 'admin/class-admin-manager.php';


class AI_Search {

    /**
     * Singleton instance.
     *
     * @var AI_Search|null
     */
    private static $instance = null;

    /**
     * Plugin version.
     */
    const VERSION = '1.8.0';

    /**
     * OpenAI API Key.
     */
    private $api_key;

    /**
     * Threshold for similarity score.
     */
    private $similarity_threshold;

    /**
     * Admin manager instance.
     */
    private $admin_manager;

    /**
     * Initialize the plugin.
     */
    private function __construct() {
        $this->api_key = get_option( 'ai_search_api_key', '' );
        $this->similarity_threshold = get_option( 'ai_search_similarity_threshold', 0.5 );
        $this->provider = get_option( 'ai_search_provider', 'ai_service' );
        $this->service_token = get_option( 'ai_search_service_token', '' );
        $this->service_client = new AI_Search_Service();

        $this->register_hooks();
        
        // Initialize admin interface if in admin area
        if ( is_admin() ) {
            $this->admin_manager = new AI_Search_Admin_Manager();
        }

    }

    /**
     * Get the singleton instance.
     *
     * @return AI_Search
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }
    
    /**
     * Get admin manager instance
     */
    public function get_admin_manager() {
        return $this->admin_manager;
    }

    /**
     * Register hooks.
     */
    private function register_hooks() {
        // Core functionality hooks
        add_action( 'save_post', [ $this, 'generate_embedding' ] );
        add_filter( 'posts_results', [ $this, 'filter_search_results' ], 10, 2 );
        add_action( 'wp_head', [ $this, 'add_search_feedback_notice' ] );
        
        // AJAX handlers
        add_action( 'wp_ajax_ai_search_clear_feedback', [ $this, 'clear_search_feedback' ] );
        add_action( 'wp_ajax_nopriv_ai_search_clear_feedback', [ $this, 'clear_search_feedback' ] );
        
        // Admin hooks are now handled by AI_Search_Admin_Manager
    }

    /**
     * Generate embedding for a post and save it to post meta.
     *
     * @param int $post_id Post ID.
     */
    public function generate_embedding( $post_id ) {
        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }

        $post = get_post( $post_id );
        if ( 'publish' !== $post->post_status ) {
            return;
        }

        // Sanitize post title and content
        $post_title = sanitize_text_field( $post->post_title );
        $post_content = sanitize_textarea_field( $post->post_content );

        // Get custom fields for this post type
        $custom_fields_content = $this->get_custom_fields_content( $post_id, $post->post_type );

        // Combine context with content for embedding
        $content = $post_title . ' ' . $post_content . ' ' . $custom_fields_content;
        $embedding = $this->get_embedding( $content );

        if ( $embedding ) {
            update_post_meta( $post_id, '_ai_search_embedding', wp_json_encode( $embedding ) );
        }
    }

    /**
     * Get embedding from OpenAI.
     *
     * @param string $content Content to embed.
     *
     * @return array|false Embedding data or false on failure.
     */
    private function get_embedding( $content ) {
        $content = sanitize_textarea_field( $content );
        // Check for Cached Embedding
        $cached_embedding = get_transient( 'ai_search_embedding_' . md5( $content ) );
        if ( $cached_embedding ) {
            return $cached_embedding;
        }

        if ( $this->provider === 'ai_service' ) {
            // Check if we have a service token first
            $service_token = get_option( 'ai_search_service_token', '' );
            if ( empty( $service_token ) ) {
                return false; // No token available, service not registered
            }
            
            $embedding = $this->service_client->get_embedding( $content );
            if ( $embedding && ! empty( $embedding['embedding']) ) {
                return $embedding['embedding'];
            }
            return false; // Service failed, don't fallback to OpenAI without user consent
        }

        $response = wp_remote_post( 'https://api.openai.com/v1/embeddings', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode([
                'input' => $content,
                'model' => 'text-embedding-ada-002',
            ]),
        ]);

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( ! isset( $body['data'][0]['embedding'] ) ) {
            return false;
        }

        // Cache the embedding for 1 day
        set_transient( 'ai_search_embedding_' . md5( $content ), $body['data'][0]['embedding'], MONTH_IN_SECONDS );
        return $body['data'][0]['embedding'];
    }

    /**
     * Customize the search query.
     *
     * @param string $sql Original SQL query.
     * @param WP_Query $query WP_Query object.
     *
     * @return string Modified SQL query.
     */
    public function filter_search_results( $posts, $query ) {
        if ( ! $query->is_search() || is_admin() ) {
            return $posts;
        }

        $post_type = $query->get( 'post_type' );
    
        $search_query = get_search_query();
        $search_query = sanitize_text_field( $search_query );
        $query_embedding = $this->get_embedding( $search_query );
    
        if ( ! $query_embedding ) {
            return $posts;
        }
    
        $similarities = [];

        $all_posts = get_posts([
            'numberposts' => -1,
            'post_type'   => $post_type,
            'post_status' => 'publish',
            'meta_key'    => '_ai_search_embedding',
        ]);

        
        foreach ( $all_posts as $post ) {

            $embedding_json = get_post_meta( $post->ID, '_ai_search_embedding', true );
            if ( empty( $embedding_json ) ) {
                continue;
            }

            $embedding = json_decode( $embedding_json, true );
            if ( ! empty( $embedding['embedding'] ) ) {
                $embedding = $embedding['embedding'];
            }
            $similarity = $this->calculate_similarity( $query_embedding, $embedding );
            if ( $similarity >= $this->similarity_threshold ) {
                $similarities[ $post->ID ] = $similarity;
            }
        }

        if ( empty( $similarities ) ) {
            // AI Search found no results, try enhanced fallback search
            return $this->enhanced_fallback_search( $search_query, $post_type, $posts );
        }
    
        arsort( $similarities );
        $ordered_ids = array_keys( $similarities );

        $posts = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'post__in'       => $ordered_ids,
            'orderby'        => 'post__in',
            'posts_per_page' => -1,
        ]);
        
        return $posts;
    }

    /**
     * Calculate cosine similarity.
     *
     * @param array $a First vector.
     * @param array $b Second vector.
     *
     * @return float Cosine similarity.
     */
   private function calculate_similarity( $a, $b ) {

        if ( ! is_array( $a ) || ! is_array( $b ) || count( $a ) !== count( $b ) ) {
            return 0;
        }

        $dot_product = array_sum( array_map( function ( $x, $y ) {
            return $x * $y;
        }, $a, $b ) );

        $magnitude_a = sqrt( array_sum( array_map( function ( $x ) {
            return $x ** 2;
        }, $a ) ) );

        $magnitude_b = sqrt( array_sum( array_map( function ( $x ) {
            return $x ** 2;
        }, $b ) ) );

        if ( $magnitude_a === 0 || $magnitude_b === 0 ) {
            return 0;
        }

        return $dot_product / ( $magnitude_a * $magnitude_b );
    }

    /**
     * Enhanced fallback search when AI search finds no results.
     *
     * @param string $search_query The original search query.
     * @param string $post_type The post type being searched.
     * @param array $original_posts Original WordPress search results.
     * @return array Enhanced search results or informative fallback.
     */
    private function enhanced_fallback_search( $search_query, $post_type, $original_posts ) {
        // Strategy 1: If original WordPress search found results, use them
        if ( ! empty( $original_posts ) ) {
            // Add a transient to indicate fallback was used
            set_transient( 'ai_search_used_fallback', [
                'query' => $search_query,
                'type' => 'wordpress_default',
                'count' => count( $original_posts )
            ], 300 ); // 5 minutes
            
            return $original_posts;
        }
        
        // Strategy 2: Try broader WordPress search with partial matching
        $broader_results = $this->perform_broader_search( $search_query, $post_type );
        if ( ! empty( $broader_results ) ) {
            set_transient( 'ai_search_used_fallback', [
                'query' => $search_query,
                'type' => 'broader_search',
                'count' => count( $broader_results )
            ], 300 );
            
            return $broader_results;
        }
        
        // Strategy 3: Try searching posts without embeddings (not yet processed)
        $unprocessed_results = $this->search_unprocessed_posts( $search_query, $post_type );
        if ( ! empty( $unprocessed_results ) ) {
            set_transient( 'ai_search_used_fallback', [
                'query' => $search_query,
                'type' => 'unprocessed_posts',
                'count' => count( $unprocessed_results )
            ], 300 );
            
            return $unprocessed_results;
        }
        
        // Strategy 4: No results found anywhere, store info for user feedback
        set_transient( 'ai_search_no_results', [
            'query' => $search_query,
            'suggestions' => $this->generate_search_suggestions( $search_query ),
            'timestamp' => time()
        ], 300 );
        
        // Return empty array - WordPress will show its "no results" page
        return [];
    }
    
    /**
     * Perform broader search with more flexible matching.
     *
     * @param string $search_query Search query.
     * @param string $post_type Post type to search.
     * @return array Found posts.
     */
    private function perform_broader_search( $search_query, $post_type ) {
        // Split search query into individual words
        $search_words = explode( ' ', $search_query );
        $search_words = array_filter( array_map( 'trim', $search_words ) );
        
        if ( empty( $search_words ) ) {
            return [];
        }
        
        // Try searching for individual words (OR logic instead of AND)
        $args = [
            'post_type' => $post_type ?: 'any',
            'post_status' => 'publish',
            'posts_per_page' => 20,
            's' => '', // We'll use meta_query for more flexible searching
            'meta_query' => [
                'relation' => 'OR',
            ]
        ];
        
        // Add word-based searches in title and content
        foreach ( $search_words as $word ) {
            if ( strlen( $word ) >= 3 ) { // Only search words with 3+ characters
                $word_results = get_posts([
                    'post_type' => $post_type ?: 'any',
                    'post_status' => 'publish',
                    'posts_per_page' => 10,
                    's' => $word,
                ]);
                
                if ( ! empty( $word_results ) ) {
                    return $word_results;
                }
            }
        }
        
        return [];
    }
    
    /**
     * Search posts that haven't been processed for AI embeddings yet.
     *
     * @param string $search_query Search query.
     * @param string $post_type Post type to search.
     * @return array Found posts.
     */
    private function search_unprocessed_posts( $search_query, $post_type ) {
        $args = [
            'post_type' => $post_type ?: 'any',
            'post_status' => 'publish',
            'posts_per_page' => 15,
            's' => $search_query,
            'meta_query' => [
                [
                    'key' => '_ai_search_embedding',
                    'compare' => 'NOT EXISTS'
                ]
            ]
        ];
        
        return get_posts( $args );
    }
    
    /**
     * Generate search suggestions when no results are found.
     *
     * @param string $search_query Original search query.
     * @return array Suggested search terms.
     */
    private function generate_search_suggestions( $search_query ) {
        $suggestions = [];
        
        // Get common terms from existing posts
        $recent_posts = get_posts([
            'posts_per_page' => 50,
            'post_status' => 'publish'
        ]);
        
        $common_words = [];
        foreach ( $recent_posts as $post ) {
            $title_words = explode( ' ', strtolower( $post->post_title ) );
            foreach ( $title_words as $word ) {
                $word = trim( $word, '.,!?;:"()[]' );
                if ( strlen( $word ) >= 4 ) {
                    $common_words[] = $word;
                }
            }
        }
        
        // Get most frequent words
        $word_counts = array_count_values( $common_words );
        arsort( $word_counts );
        
        $suggestions = array_slice( array_keys( $word_counts ), 0, 5 );
        
        return $suggestions;
    }

    /**
     * Add search feedback notice on frontend when appropriate.
     */
    public function add_search_feedback_notice() {
        // Only show on search pages
        if ( ! is_search() ) {
            return;
        }

        $fallback_data = get_transient( 'ai_search_used_fallback' );
        $no_results_data = get_transient( 'ai_search_no_results' );

        if ( $fallback_data || $no_results_data ) {
            echo '<script>
                document.addEventListener("DOMContentLoaded", function() {
                    var searchNotice = null;
                    
                    if (' . wp_json_encode( $fallback_data ) . ') {
                        var fallback = ' . wp_json_encode( $fallback_data ) . ';
                        var message = "";
                        
                        switch(fallback.type) {
                            case "wordpress_default":
                                message = "🤖 AI Search found no results, showing WordPress search results (" + fallback.count + " found)";
                                break;
                            case "broader_search":
                                message = "🔍 AI Search found no results, showing broader search results (" + fallback.count + " found)";
                                break;
                            case "unprocessed_posts":
                                message = "⚡ AI Search found no results, showing unprocessed content (" + fallback.count + " found)";
                                break;
                        }
                        
                        searchNotice = createSearchNotice(message, "info");
                        
                        // Clear the transient after showing
                        fetch("' . admin_url( 'admin-ajax.php' ) . '", {
                            method: "POST",
                            headers: {"Content-Type": "application/x-www-form-urlencoded"},
                            body: "action=ai_search_clear_feedback&nonce=' . wp_create_nonce( 'ai_search_clear_feedback' ) . '"
                        });
                    }
                    
                    if (' . wp_json_encode( $no_results_data ) . ') {
                        var noResults = ' . wp_json_encode( $no_results_data ) . ';
                        var suggestionText = "";
                        
                        if (noResults.suggestions && noResults.suggestions.length > 0) {
                            suggestionText = "<br><strong>Try searching for:</strong> " + noResults.suggestions.slice(0, 3).join(", ");
                        }
                        
                        var message = "🤖 AI Search found no results for \"" + noResults.query + "\"" + suggestionText;
                        searchNotice = createSearchNotice(message, "warning");
                    }
                    
                    function createSearchNotice(message, type) {
                        var notice = document.createElement("div");
                        notice.style.cssText = `
                            background: ${type === "info" ? "#e7f3ff" : "#fff3cd"};
                            border: 1px solid ${type === "info" ? "#bee5eb" : "#ffeaa7"};
                            border-left: 4px solid ${type === "info" ? "#2271b1" : "#856404"};
                            color: ${type === "info" ? "#0c5460" : "#856404"};
                            padding: 12px 16px;
                            margin: 10px 0;
                            border-radius: 4px;
                            font-size: 14px;
                            line-height: 1.4;
                            position: relative;
                        `;
                        notice.innerHTML = message + `
                            <button onclick="this.parentNode.style.display=\'none\'" style="
                                position: absolute; right: 8px; top: 8px; 
                                background: none; border: none; font-size: 16px; 
                                cursor: pointer; color: inherit; opacity: 0.7;
                            ">&times;</button>
                        `;
                        
                        // Insert after the first heading or at the top of content
                        var contentArea = document.querySelector("main, .content, #content, .site-main") || document.body;
                        var firstHeading = contentArea.querySelector("h1, h2");
                        
                        if (firstHeading) {
                            firstHeading.parentNode.insertBefore(notice, firstHeading.nextSibling);
                        } else {
                            contentArea.insertBefore(notice, contentArea.firstChild);
                        }
                        
                        return notice;
                    }
                });
            </script>';

            // Clear transients after showing
            delete_transient( 'ai_search_used_fallback' );
            delete_transient( 'ai_search_no_results' );
        }
    }

    /**
     * Handle AJAX request to clear search feedback transients.
     */
    public function clear_search_feedback() {
        // Verify nonce for security
        if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'ai_search_clear_feedback' ) ) {
            wp_die( 'Security check failed' );
        }
        
        // Clear the transients
        delete_transient( 'ai_search_used_fallback' );
        delete_transient( 'ai_search_no_results' );
        
        wp_die( 'success' );
    }

}

// Plugin activation hook
register_activation_hook( __FILE__, function() {
    // Set default settings
    add_option( 'ai_search_provider', 'ai_service' );
    add_option( 'ai_search_similarity_threshold', 0.5 );
} );

// Initialize the plugin.
AI_Search::get_instance();
