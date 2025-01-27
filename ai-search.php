<?php
/**
 * Plugin Name: AI Search
 * Description: Replaces the default search with an intelligent search system.
 * Version: 1.0
 * Author: samuelsilvapt
 * License: GPL2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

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
    const VERSION = '1.0';

    /**
     * OpenAI API Key.
     */
    private $api_key;

    /**
     * Threshold for similarity score.
     */
    private $similarity_threshold = 0.7;

    /**
     * Initialize the plugin.
     */
    private function __construct() {
        $this->api_key = get_option( 'ai_search_api_key', '' );
        $this->define_constants();
        $this->register_hooks();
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
     * Define constants.
     */
    private function define_constants() {
        define( 'AI_SEARCH_TABLE', $GLOBALS['wpdb']->prefix . 'ai_embeddings' );
    }

    /**
     * Register hooks.
     */
    private function register_hooks() {
        register_activation_hook( __FILE__, [ $this, 'create_table' ] );
        add_action( 'save_post', [ $this, 'generate_embedding' ] );
        add_filter( 'posts_request', [ $this, 'custom_search_query' ], 10, 2 );
        add_action( 'admin_menu', [ $this, 'register_settings_menu' ] );
    }

    /**
     * Create the embeddings table on activation.
     */
    public function create_table() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE " . AI_SEARCH_TABLE . " (
            id BIGINT NOT NULL AUTO_INCREMENT,
            post_id BIGINT NOT NULL,
            embedding LONGTEXT NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY post_id (post_id)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Generate embedding for a post.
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

        // Infer context using OpenAI
        $context = $this->infer_context( $post_title . ' ' . $post_content );

        // Combine context with content for embedding
        $content = $post_title . ' ' . $post_content . ' Context: ' . $context;
        $embedding = $this->get_embedding( $content );

        if ( $embedding ) {
            global $wpdb;

            $wpdb->replace(
                AI_SEARCH_TABLE,
                [
                    'post_id'   => $post_id,
                    'embedding' => wp_json_encode( $embedding ),
                ],
                [ '%d', '%s' ]
            );
        }
    }

    /**
     * Infer context from content using OpenAI.
     *
     * @param string $content Content to analyze.
     * @return string Inferred context.
     */
    private function infer_context( $content ) {
        // Sanitize content before sending to API
        $content = sanitize_textarea_field( $content );

        $response = wp_remote_post( 'https://api.openai.com/v1/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode([
                'model'       => 'text-davinci-003',
                'prompt'      => "Analyze the following text and infer the context. Provide relevant tags (e.g., 'winter', 'summer', 'clothing', 'casual').\n\nText: $content\n\nTags:",
                'max_tokens'  => 50,
                'temperature' => 0.7,
            ]),
        ]);

        if ( is_wp_error( $response ) ) {
            // To be improved: handle error gracefully
            //error_log( 'OpenAI API error: ' . $response->get_error_message() );
            return '';
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( ! isset( $body['choices'][0]['text'] ) ) {
            // To be improved: handle error gracefully
            //error_log( 'OpenAI API returned invalid response.' );
            return '';
        }

        return sanitize_text_field( $body['choices'][0]['text'] );
    }

    /**
     * Get embedding from OpenAI.
     *
     * @param string $content Content to embed.
     *
     * @return array|false Embedding data or false on failure.
     */
    private function get_embedding( $content ) {
        // Sanitize content before sending to API
        $content = sanitize_textarea_field( $content );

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
            // To be improved: handle error gracefully
            //error_log( 'OpenAI API error: ' . $response->get_error_message() );
            return false;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( ! isset( $body['data'][0]['embedding'] ) ) {
            // To be improved: handle error gracefully
            //error_log( 'OpenAI API returned invalid response.' );
            return false;
        }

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
    public function custom_search_query( $sql, $query ) {
        if ( ! $query->is_search || is_admin() ) {
            return $sql;
        }

        global $wpdb;
        $search_query = get_search_query();

        // Sanitize search query
        $search_query = sanitize_text_field( $search_query );

        // Infer context from search query
        $context = $this->infer_context( $search_query );

        // Combine search query with inferred context
        $query_embedding = $this->get_embedding( $search_query . ' Context: ' . $context );

        if ( ! $query_embedding ) {
            return $sql;
        }

        $posts = $wpdb->get_results( 
            $wpdb->prepare( "SELECT post_id, embedding FROM %s", AI_SEARCH_TABLE ),
            ARRAY_A
        );

        $similarities = [];
        foreach ( $posts as $post ) {
            $embedding = json_decode( $post['embedding'], true );
            $similarity = $this->calculate_similarity( $query_embedding, $embedding );

            if ( $similarity >= $this->similarity_threshold ) {
                $similarities[ $post['post_id'] ] = $similarity;
            }
        }

        arsort( $similarities );
        $sorted_ids = array_keys( $similarities );

        if ( empty( $sorted_ids ) ) {
            return "SELECT * FROM {$wpdb->posts} WHERE 1=0"; // No results.
        }

        $ids = implode( ',', array_map( 'intval', $sorted_ids ) );
        return "SELECT * FROM {$wpdb->posts} WHERE ID IN ($ids) ORDER BY FIELD(ID, $ids)";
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
        $dot_product = array_sum( array_map( function ( $x, $y ) {
            return $x * $y;
        }, $a, $b ) );

        $magnitude_a = sqrt( array_sum( array_map( function ( $x ) {
            return $x ** 2;
        }, $a ) ) );

        $magnitude_b = sqrt( array_sum( array_map( function ( $x ) {
            return $x ** 2;
        }, $b ) ) );

        return $dot_product / ( $magnitude_a * $magnitude_b );
    }

    /**
     * Register settings menu in admin.
     */
    public function register_settings_menu() {
        add_options_page(
            'AI Search Settings',
            'AI Search',
            'manage_options',
            'ai-search',
            [ $this, 'settings_page' ]
        );
    }

    /**
     * Display settings page.
     */
    public function settings_page() {
        if ( isset( $_POST['api_key'] ) ) {
            check_admin_referer( 'ai_search_save_settings' );

            update_option( 'ai_search_api_key', sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) );
            echo '<div class="updated"><p>API Key saved successfully!</p></div>';
        }

        $api_key = get_option( 'ai_search_api_key', '' );
        echo '<div class="wrap">';
        echo '<h1>AI Search Settings</h1>';
        echo '<form method="post" action="">';
        wp_nonce_field( 'ai_search_save_settings' );
        echo '<label for="api_key">OpenAI API Key:</label>'; 
        echo '<input type="text" id="api_key" name="api_key" value="' . esc_attr( $api_key ) . '" style="width: 100%; max-width: 400px;" />';
        echo '<br/><br/>';
        echo '<input type="submit" class="button-primary" value="Save Settings" />';
        echo '</form>';
        echo '</div>';
    }
}

// Initialize the plugin.
AI_Search::get_instance();
