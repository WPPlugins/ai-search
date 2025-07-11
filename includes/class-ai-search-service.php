<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Service {

    private $service_url;

    public function __construct() {
        $this->service_url = 'http://wp-search.ai:3000/';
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
        var_dump( 'heree');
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

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( isset( $body['embeddings'][0]['embedding'], $body['embeddings'][0]['id'] ) ) {
            $result = [
                'embedding' => json_decode( $body['embeddings'][0]['embedding'] ),
                'id' => $body['embeddings'][0]['id'],
            ];
            set_transient( $cache_key, $result, MONTH_IN_SECONDS );
            return $result;
        }

        return false;
    }
}
