<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Service {

    private $service_url;

    /**
     * Details of the last embedding failure, or null if the last call
     * succeeded. Shape: [ 'code' => string, 'message' => string, 'status' => int|null ].
     *
     * @since 1.27.0
     * @var array|null
     */
    private $last_error = null;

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
            // Store the registered origin for mismatch detection
            update_option( 'ai_search_registered_origin', get_site_url() );
            return $body['api_token'];
        }

        return false;
    }

    /**
     * Check if the current site URL matches the registered origin.
     *
     * @return bool True if origins match or no token exists, false if mismatch
     */
    public function check_origin_match() {
        $service_token = get_option( 'ai_search_service_token' );
        if ( empty( $service_token ) ) {
            return true; // No token, no mismatch
        }

        $registered_origin = get_option( 'ai_search_registered_origin', '' );
        if ( empty( $registered_origin ) ) {
            // Legacy: token exists but no stored origin, validate via API
            $validation = $this->validate_token();
            if ( $validation && isset( $validation['origin'] ) ) {
                update_option( 'ai_search_registered_origin', $validation['origin'] );
                $registered_origin = $validation['origin'];
            } else {
                return true; // Can't determine, assume OK
            }
        }

        $current_origin = get_site_url();

        // Normalize URLs for comparison (remove trailing slashes, compare hosts)
        $registered_host = wp_parse_url( $registered_origin, PHP_URL_HOST );
        $current_host = wp_parse_url( $current_origin, PHP_URL_HOST );

        return $registered_host === $current_host;
    }

    /**
     * Get the registered origin.
     *
     * @return string The registered origin URL
     */
    public function get_registered_origin() {
        return get_option( 'ai_search_registered_origin', '' );
    }

    /**
     * Recover a fresh API token for the current site origin.
     *
     * Used when the service reports the existing token is missing from its
     * database (e.g. a DB reset on the service side). The service rotates
     * the token in place keeping all quotas intact, so we just swap it
     * locally and bust the validation/quota caches that were keyed off the
     * old token.
     *
     * @return bool True on success, false otherwise.
     */
    public function recover_token() {
        $response = wp_remote_post( $this->service_url . 'clients/recover-token', [
            'headers' => [
                'Origin' => get_site_url(),
            ],
            'timeout' => 20,
        ]);

        if ( is_wp_error( $response ) ) {
            error_log( 'AI Search: recover_token failed - ' . $response->get_error_message() );
            return false;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $status_code !== 200 || empty( $body['api_token'] ) ) {
            $error = isset( $body['error'] ) ? $body['error'] : 'unknown error';
            error_log( 'AI Search: recover_token returned ' . $status_code . ' - ' . $error );
            return false;
        }

        update_option( 'ai_search_service_token', sanitize_text_field( $body['api_token'] ) );
        update_option( 'ai_search_registered_origin', get_site_url() );

        // Old caches were keyed off the previous (now-invalid) token; clear
        // them so the next "Check connection" round-trip is fresh.
        delete_transient( 'ai_search_validation_data' );
        delete_transient( 'ai_search_validation_error' );
        delete_transient( 'ai_search_quota_data' );
        delete_transient( 'ai_search_quota_api_error' );

        return true;
    }

    /**
     * Get embedding from AI Search Service with local transient cache.
     *
     * @param string $content
     * @return array|false { embedding => [...], id => ... } or false
     */
    public function get_embedding( $content ) {
        $this->last_error = null;

        $cache_key = 'ai_service_embedding_' . md5( $content );
        $cached = get_transient( $cache_key );
        if ( $cached !== false ) {
            return $cached;
        }

        $service_token = get_option( 'ai_search_service_token' );
        if ( empty( $service_token ) ) {
            $this->set_error( 'no_token', __( 'The site is not connected to the AI Search Service (no token). Open the General tab and run the connection check.', 'ai-search' ) );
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
            $this->set_error(
                'http_error',
                sprintf(
                    /* translators: %s: transport error message (e.g. cURL error 28) */
                    __( 'Could not reach the AI Search Service: %s', 'ai-search' ),
                    $response->get_error_message()
                )
            );
            return false;
        }

        $status_code = (int) wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );
        $body = json_decode( $response_body, true );

        if ( $status_code !== 200 ) {
            $this->set_error( self::error_code_for_status( $status_code ), self::extract_error_message( $body, $status_code ), $status_code );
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
                $this->set_error( 'invalid_response', __( 'The AI Search Service returned an empty embedding.', 'ai-search' ), $status_code );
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

        $this->set_error( 'invalid_response', __( 'The AI Search Service response did not contain an embedding.', 'ai-search' ), $status_code );
        return false;
    }

    /**
     * Details of the last get_embedding() failure.
     *
     * @since 1.27.0
     *
     * @return array|null [ 'code', 'message', 'status' ] or null if the last call succeeded.
     */
    public function get_last_error() {
        return $this->last_error;
    }

    /**
     * Record (and log) an embedding failure.
     *
     * @since 1.27.0
     *
     * @param string   $code    Machine-readable code.
     * @param string   $message Human-readable message.
     * @param int|null $status  HTTP status, if any.
     */
    private function set_error( $code, $message, $status = null ) {
        $this->last_error = [
            'code'    => (string) $code,
            'message' => (string) $message,
            'status'  => $status !== null ? (int) $status : null,
        ];
        error_log( 'AI Search: embedding failed [' . $code . ( $status ? ' HTTP ' . $status : '' ) . '] ' . $message );
    }

    /**
     * Map an HTTP status from the service into a stable error code.
     *
     * @since 1.27.0
     *
     * @param int $status HTTP status code.
     * @return string
     */
    public static function error_code_for_status( $status ) {
        $status = (int) $status;
        if ( $status === 401 || $status === 403 ) {
            return 'invalid_token';
        }
        if ( $status === 402 || $status === 429 ) {
            return 'quota_exceeded';
        }
        if ( $status >= 500 ) {
            return 'service_unavailable';
        }
        return 'service_error';
    }

    /**
     * Pull a human-readable message out of a service error body.
     *
     * @since 1.27.0
     *
     * @param mixed $body   Decoded JSON body (or null).
     * @param int   $status HTTP status code.
     * @return string
     */
    public static function extract_error_message( $body, $status ) {
        $status = (int) $status;
        $detail = '';
        if ( is_array( $body ) ) {
            foreach ( [ 'error', 'message', 'detail' ] as $key ) {
                if ( ! empty( $body[ $key ] ) && is_string( $body[ $key ] ) ) {
                    $detail = $body[ $key ];
                    break;
                }
                if ( ! empty( $body[ $key ]['message'] ) && is_string( $body[ $key ]['message'] ) ) {
                    $detail = $body[ $key ]['message'];
                    break;
                }
            }
        }

        switch ( self::error_code_for_status( $status ) ) {
            case 'invalid_token':
                $base = __( 'The AI Search Service rejected this site\'s token. Use "Reconnect with new token" on the General tab.', 'ai-search' );
                break;
            case 'quota_exceeded':
                $base = __( 'Embedding quota exceeded (daily or total). Check the Quota tab; generation resumes when the quota resets.', 'ai-search' );
                break;
            case 'service_unavailable':
                $base = __( 'The AI Search Service is temporarily unavailable. Try again in a few minutes.', 'ai-search' );
                break;
            default:
                $base = __( 'The AI Search Service returned an error.', 'ai-search' );
        }

        /* translators: 1: base message, 2: HTTP status, 3: detail from the service */
        return $detail !== ''
            ? sprintf( __( '%1$s (HTTP %2$d: %3$s)', 'ai-search' ), $base, $status, $detail )
            : sprintf( __( '%1$s (HTTP %2$d)', 'ai-search' ), $base, $status );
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

    /**
     * Get quota information from AI Search Service.
     *
     * @return array|false Quota data or false on failure
     */
    public function get_quota_info() {
        $service_token = get_option( 'ai_search_service_token' );
        if ( empty( $service_token ) ) {
            $error = __( 'No service token found. Please register your site first.', 'ai-search' );
            set_transient( 'ai_search_quota_api_error', $error, 60 );
            error_log( 'AI Search: ' . $error );
            return false;
        }

        $response = wp_remote_get( $this->service_url . 'clients/quota', [
            'headers' => [
                'Authorization' => 'Bearer ' . $service_token,
                'Origin'        => get_site_url(),
            ],
            'timeout' => 20,
        ]);

        if ( is_wp_error( $response ) ) {
            $error = sprintf(
                /* translators: %s: error message */
                __( 'Connection error: %s', 'ai-search' ),
                $response->get_error_message()
            );
            set_transient( 'ai_search_quota_api_error', $error, 60 );
            error_log( 'AI Search: Quota API error - ' . $response->get_error_message() );
            return false;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $status_code !== 200 ) {
            // Try to get error message from response body
            $error_message = '';
            if ( isset( $body['error'] ) ) {
                $error_message = $body['error'];
            } elseif ( isset( $body['message'] ) ) {
                $error_message = $body['message'];
            } else {
                $error_message = sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'API returned status code %d', 'ai-search' ),
                    $status_code
                );
            }

            $error = sprintf(
                /* translators: 1: HTTP status code, 2: error message */
                __( 'API Error (Status %1$d): %2$s', 'ai-search' ),
                $status_code,
                $error_message
            );

            set_transient( 'ai_search_quota_api_error', $error, 60 );
            error_log( 'AI Search: Quota API returned status ' . $status_code . ' - ' . $error_message );
            return false;
        }

        // Validate and normalize the response
        if ( ! is_array( $body ) ) {
            $error = __( 'Invalid response format from API', 'ai-search' );
            set_transient( 'ai_search_quota_api_error', $error, 60 );
            error_log( 'AI Search: ' . $error );
            return false;
        }

        // Transform API response to expected format
        // API Response structure:
        // {
        //     "limits": { "daily": 1000, "total": 100000 },
        //     "usage": { "daily": 1, "total": 1001 },
        //     "remaining": { "daily": 999, "total": 98999 },
        //     "last_reset": "2026-01-20T17:05:03.000Z",
        //     "quotas_exceeded": { "daily": false, "total": false }
        // }
        return [
            'total_embeddings_used'  => isset( $body['usage']['total'] ) ? intval( $body['usage']['total'] ) : 0,
            'total_embeddings_limit' => isset( $body['limits']['total'] ) ? intval( $body['limits']['total'] ) : 10000,
            'daily_usage'            => isset( $body['usage']['daily'] ) ? intval( $body['usage']['daily'] ) : 0,
            'daily_limit'            => isset( $body['limits']['daily'] ) ? intval( $body['limits']['daily'] ) : 1000,
            'daily_quota_exceeded'   => isset( $body['quotas_exceeded']['daily'] ) ? (bool) $body['quotas_exceeded']['daily'] : false,
            'total_quota_exceeded'   => isset( $body['quotas_exceeded']['total'] ) ? (bool) $body['quotas_exceeded']['total'] : false,
        ];
    }
}
