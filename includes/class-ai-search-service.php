<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Service {

    private $service_url;

    public function __construct() {
        $this->service_url = 'https://ai-search-service-production.up.railway.app/';
    }

    /**
     * Register the current site origin and store token.
     */
    public function register_origin() {
        
        $response = wp_remote_post( $this->service_url . 'clients/register-origin', [
            'headers' => [
                'Origin' => get_site_url(),
                'Authorization' => 'Bearer ' . 'your-secret-token',
            ],
            'timeout' => 20,
        ]);

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( isset( $body['api_token'] ) ) {
            update_option( 'ai_search_service_token', sanitize_text_field( $body['api_token'] ) );
            return $body['api_token'];
        }

        return false;
    }

    /**
     * Get embedding from AI Search Service with local transient cache.
     *
     * @param string $content
     * @return array|false { embedding => [...], id => ... } or false
     */
    public function get_embedding( $content ) {

        $cache_key = 'ai_service_embedding_' . md5( $content );
        $cached = get_transient( $cache_key );
        if ( $cached !== false ) {
            return $cached;
        }

        $service_token = get_option( 'ai_search_service_token' );
        if ( empty( $service_token ) ) {
            return false;
        }

        $response = wp_remote_post( $this->service_url . 'embeddings', [
            'headers' => [
                'Authorization' => 'Bearer ' . $service_token,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode([ 'texts' => [ $content ] ]),
            'timeout' => 20,
        ]);

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );
        $body = json_decode( $response_body, true );

        if ( $status_code !== 200 ) {
            return false;
        }

        if ( isset( $body['embeddings'][0]['embedding'] ) ) {
            $embedding = $body['embeddings'][0]['embedding'];

            // Check if embedding is a string that needs decoding or already an array
            if ( is_string( $embedding ) ) {
                $result = json_decode( $embedding, true );
            } else {
                $result = $embedding;
            }

            if ( ! is_array( $result ) || empty( $result ) ) {
                return false;
            }

            // Prepare the return value with both embedding and id/index
            $return_value = [
                'embedding' => $result,
                'id' => isset( $body['embeddings'][0]['id'] ) ? $body['embeddings'][0]['id'] : ( isset( $body['embeddings'][0]['index'] ) ? $body['embeddings'][0]['index'] : 0 )
            ];

            set_transient( $cache_key, $return_value, MONTH_IN_SECONDS );
            return $return_value;
        }

        return false;
    }

    /**
     * Validate the current service token.
     *
     * @return array|false Validation result or false on failure
     */
    public function validate_token() {
        $service_token = get_option( 'ai_search_service_token' );
        if ( empty( $service_token ) ) {
            return false;
        }

        $response = wp_remote_post( $this->service_url . 'clients/validate', [
            'headers' => [
                'Origin' => get_site_url(),
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode([
                'token' => $service_token,
                'origin' => get_site_url()
            ]),
            'timeout' => 20,
        ]);

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        return $body;
    }
}
