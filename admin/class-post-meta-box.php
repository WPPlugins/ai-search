<?php
/**
 * AI Search Post Meta Box
 *
 * Displays AI Search status and controls in the post editor
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Post_Meta_Box {

    /**
     * Initialize meta box
     */
    public function __construct() {
        add_action( 'add_meta_boxes', [ $this, 'register_meta_box' ] );
        add_action( 'wp_ajax_ai_search_regenerate_embedding', [ $this, 'ajax_regenerate_embedding' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
    }

    /**
     * Register meta box for all searchable post types
     */
    public function register_meta_box() {
        $post_types = get_post_types( [ 'public' => true ], 'names' );

        foreach ( $post_types as $post_type ) {
            add_meta_box(
                'ai_search_status',
                __( 'AI Search Status', 'ai-search' ),
                [ $this, 'render_meta_box' ],
                $post_type,
                'side',
                'default'
            );
        }
    }

    /**
     * Render meta box content
     */
    public function render_meta_box( $post ) {
        // Check if post has embedding
        $embedding = get_post_meta( $post->ID, '_ai_search_embedding', true );
        $has_embedding = ! empty( $embedding );

        // Get the AI Search instance to generate preview content
        $ai_search = AI_Search::get_instance();

        ?>
        <div class="ai-search-meta-box">
            <?php if ( $post->post_status !== 'publish' ) : ?>
                <div class="ai-search-status-notice" style="background: #fff3cd; border-left: 3px solid #ffc107; padding: 10px; margin-bottom: 15px;">
                    <p style="margin: 0;">
                        <strong><?php esc_html_e( 'Not Ready', 'ai-search' ); ?></strong>
                    </p>
                    <p style="margin: 5px 0 0 0; font-size: 12px;">
                        <?php esc_html_e( 'Embeddings are only generated for published posts. Publish this post to enable AI Search.', 'ai-search' ); ?>
                    </p>
                </div>
            <?php elseif ( $has_embedding ) : ?>
                <?php
                // v1.35.0: show the model + when it was generated so the user
                // can confirm at a glance whether this post was indexed on the
                // model their plan is actually paying for. Pre-1.35.0 posts
                // won't have the sibling meta; fall back to inferring from
                // the vector length so old data still reads accurately.
                $stored_model = get_post_meta( $post->ID, '_ai_search_embedding_model', true );
                $generated_at = (int) get_post_meta( $post->ID, '_ai_search_embedding_generated_at', true );

                if ( ! $stored_model ) {
                    $decoded_vec  = json_decode( (string) $embedding, true );
                    $stored_model = AI_Search::infer_embedding_model( is_array( $decoded_vec ) ? $decoded_vec : [] );
                }
                ?>
                <div class="ai-search-status-notice" style="background: #d4edda; border-left: 3px solid #28a745; padding: 10px; margin-bottom: 15px;">
                    <p style="margin: 0;">
                        <strong><?php esc_html_e( 'Ready for AI Search', 'ai-search' ); ?></strong>
                    </p>
                    <p style="margin: 5px 0 0 0; font-size: 12px;">
                        <?php esc_html_e( 'This post has an embedding and will appear in AI-powered search results.', 'ai-search' ); ?>
                    </p>
                    <p style="margin: 8px 0 0 0; font-size: 11px; color: #495057;">
                        <?php
                        if ( $stored_model ) {
                            echo esc_html__( 'Model:', 'ai-search' )
                                . ' <code style="font-size:11px;background:transparent;padding:0;">'
                                . esc_html( $stored_model ) . '</code>';
                        } else {
                            esc_html_e( 'Model: unknown (regenerate to record)', 'ai-search' );
                        }
                        if ( $generated_at ) {
                            echo ' &middot; ' . esc_html( sprintf(
                                /* translators: %s: relative time, e.g. "3 days" */
                                __( 'indexed %s ago', 'ai-search' ),
                                human_time_diff( $generated_at, time() )
                            ) );
                        }
                        ?>
                    </p>
                </div>
            <?php else : ?>
                <div class="ai-search-status-notice" style="background: #f8d7da; border-left: 3px solid #dc3545; padding: 10px; margin-bottom: 15px;">
                    <p style="margin: 0;">
                        <strong><?php esc_html_e( 'No Embedding', 'ai-search' ); ?></strong>
                    </p>
                    <p style="margin: 5px 0 0 0; font-size: 12px;">
                        <?php esc_html_e( 'This post does not have an embedding. Click "Generate Embedding" below.', 'ai-search' ); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if ( $post->post_status === 'publish' ) : ?>
                <!-- Content Quality Indicator -->
                <?php
                $preview_content = $this->get_embedding_preview( $post->ID );
                $content_quality = $this->assess_content_quality( $preview_content );
                ?>
                <div style="margin-bottom: 15px; padding: 12px; background: <?php echo esc_attr( $content_quality['bg_color'] ); ?>; border-left: 3px solid <?php echo esc_attr( $content_quality['border_color'] ); ?>; border-radius: 4px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <strong><?php esc_html_e( 'Content Quality', 'ai-search' ); ?></strong>
                        <span style="background: <?php echo esc_attr( $content_quality['badge_color'] ); ?>; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">
                            <?php echo esc_html( $content_quality['label'] ); ?>
                        </span>
                    </div>
                    <p style="margin: 0; font-size: 12px; color: #495057;">
                        <?php echo esc_html( $content_quality['message'] ); ?>
                    </p>
                    <div style="margin-top: 8px; font-size: 11px; color: #6c757d;">
                        <?php
                        printf(
                            esc_html__( 'Word count: %d | Character count: %d', 'ai-search' ),
                            $content_quality['word_count'],
                            $content_quality['char_count']
                        );
                        ?>
                    </div>
                </div>

                <!-- Preview of content used for embedding -->
                <details style="margin-bottom: 15px;">
                    <summary style="cursor: pointer; font-weight: 600; margin-bottom: 10px;">
                        <?php esc_html_e( 'View Embedding Content', 'ai-search' ); ?>
                    </summary>
                    <div style="background: #f8f9fa; padding: 10px; border-radius: 4px; font-size: 12px; max-height: 200px; overflow-y: auto;">
                        <?php
                        if ( ! empty( $preview_content ) ) {
                            echo '<p style="margin: 0; white-space: pre-wrap; word-break: break-word;">' . esc_html( $preview_content ) . '</p>';
                        } else {
                            echo '<p style="margin: 0; color: #6c757d;">' . esc_html__( 'No content available for embedding.', 'ai-search' ) . '</p>';
                        }
                        ?>
                    </div>
                    <p style="margin: 10px 0 0 0; font-size: 11px; color: #6c757d;">
                        <?php esc_html_e( 'This is the text that will be converted into an AI embedding. It includes the title, content, and any configured custom fields (HTML and shortcodes removed).', 'ai-search' ); ?>
                    </p>
                </details>

                <!-- Regenerate button -->
                <div style="margin-top: 15px;">
                    <button type="button" id="ai-search-regenerate-btn" class="button button-primary button-large" style="width: 100%;" data-post-id="<?php echo esc_attr( $post->ID ); ?>" data-nonce="<?php echo wp_create_nonce( 'ai_search_regenerate_' . $post->ID ); ?>">
                        <span class="dashicons dashicons-update" style="vertical-align: middle;"></span>
                        <?php esc_html_e( 'Regenerate Embedding', 'ai-search' ); ?>
                    </button>

                    <div id="ai-search-regenerate-message" style="margin-top: 10px; padding: 8px; border-radius: 4px; display: none;"></div>

                    <p style="margin: 10px 0 0 0; font-size: 11px; color: #6c757d;">
                        <?php esc_html_e( 'Click this to regenerate the AI embedding for this post. Use this after changing content or custom fields.', 'ai-search' ); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Assess content quality for embedding
     */
    private function assess_content_quality( $content ) {
        $word_count = str_word_count( $content );
        $char_count = strlen( $content );

        // Determine quality level based on content length
        if ( $word_count < 50 ) {
            return [
                'label'        => __( 'Poor', 'ai-search' ),
                'message'      => __( 'Very limited content. Add more text, descriptions, or configure custom fields to improve search accuracy.', 'ai-search' ),
                'bg_color'     => '#f8d7da',
                'border_color' => '#dc3545',
                'badge_color'  => '#dc3545',
                'word_count'   => $word_count,
                'char_count'   => $char_count,
            ];
        } elseif ( $word_count < 150 ) {
            return [
                'label'        => __( 'Fair', 'ai-search' ),
                'message'      => __( 'Basic content available. Consider adding more details or custom fields for better search results.', 'ai-search' ),
                'bg_color'     => '#fff3cd',
                'border_color' => '#ffc107',
                'badge_color'  => '#ffc107',
                'word_count'   => $word_count,
                'char_count'   => $char_count,
            ];
        } elseif ( $word_count < 300 ) {
            return [
                'label'        => __( 'Good', 'ai-search' ),
                'message'      => __( 'Solid content for AI search. The embedding should provide accurate search results.', 'ai-search' ),
                'bg_color'     => '#d1ecf1',
                'border_color' => '#17a2b8',
                'badge_color'  => '#17a2b8',
                'word_count'   => $word_count,
                'char_count'   => $char_count,
            ];
        } else {
            return [
                'label'        => __( 'Excellent', 'ai-search' ),
                'message'      => __( 'Rich, detailed content. This will generate a high-quality embedding for precise search results.', 'ai-search' ),
                'bg_color'     => '#d4edda',
                'border_color' => '#28a745',
                'badge_color'  => '#28a745',
                'word_count'   => $word_count,
                'char_count'   => $char_count,
            ];
        }
    }

    /**
     * Get preview of content that will be used for embedding
     */
    private function get_embedding_preview( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return '';
        }

        // Get title
        $content = sanitize_text_field( $post->post_title );

        // Get post content (stripped of HTML and shortcodes)
        $post_content = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
        $post_content = preg_replace( '/\s+/', ' ', trim( $post_content ) );
        $content .= ' ' . $post_content;

        // Get custom fields
        $custom_fields = get_option( 'ai_search_custom_fields_' . $post->post_type, [] );
        if ( ! empty( $custom_fields ) && is_array( $custom_fields ) ) {
            foreach ( $custom_fields as $field_key ) {
                $field_value = get_post_meta( $post_id, $field_key, true );
                if ( ! empty( $field_value ) && is_string( $field_value ) ) {
                    $clean_value = wp_strip_all_tags( strip_shortcodes( $field_value ) );
                    $clean_value = preg_replace( '/\s+/', ' ', trim( $clean_value ) );

                    if ( ! empty( $clean_value ) ) {
                        $content .= ' ' . $clean_value;
                    }
                }
            }
        }

        // Get WooCommerce fields if applicable
        if ( $post->post_type === 'product' && class_exists( 'WooCommerce' ) ) {
            $woo_fields = get_option( 'ai_search_woocommerce_fields', [] );
            if ( ! empty( $woo_fields ) && is_array( $woo_fields ) ) {
                $product = wc_get_product( $post_id );
                if ( $product ) {
                    foreach ( $woo_fields as $woo_field ) {
                        switch ( $woo_field ) {
                            case 'short_description':
                                $desc = $product->get_short_description();
                                if ( ! empty( $desc ) ) {
                                    $desc = wp_strip_all_tags( strip_shortcodes( $desc ) );
                                    $desc = preg_replace( '/\s+/', ' ', trim( $desc ) );
                                    $content .= ' ' . $desc;
                                }
                                break;
                            case 'categories':
                                $categories = wp_get_post_terms( $post_id, 'product_cat', [ 'fields' => 'names' ] );
                                if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) {
                                    $content .= ' ' . implode( ' ', $categories );
                                }
                                break;
                            case 'tags':
                                $tags = wp_get_post_terms( $post_id, 'product_tag', [ 'fields' => 'names' ] );
                                if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) {
                                    $content .= ' ' . implode( ' ', $tags );
                                }
                                break;
                            case 'sku':
                                $sku = $product->get_sku();
                                if ( ! empty( $sku ) ) {
                                    $content .= ' ' . $sku;
                                }
                                break;
                        }
                    }
                }
            }
        }

        return trim( $content );
    }

    /**
     * AJAX handler for regenerate embedding request
     */
    public function ajax_regenerate_embedding() {
        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;

        if ( ! $post_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid post ID', 'ai-search' ) ] );
        }

        check_ajax_referer( 'ai_search_regenerate_' . $post_id, 'nonce' );

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to edit this post', 'ai-search' ) ] );
        }

        // Check if post is published
        $post = get_post( $post_id );
        if ( ! $post || $post->post_status !== 'publish' ) {
            wp_send_json_error( [
                'message' => __( 'Only published posts can have embeddings generated.', 'ai-search' )
            ] );
        }

        // Delete existing embedding to force regeneration
        delete_post_meta( $post_id, '_ai_search_embedding' );

        // Generate embedding
        $ai_search = AI_Search::get_instance();
        $result    = $ai_search->generate_embedding( $post_id );

        if ( ! is_wp_error( $result ) && ! empty( get_post_meta( $post_id, '_ai_search_embedding', true ) ) ) {
            wp_send_json_success( [
                'message' => __( 'Embedding regenerated successfully!', 'ai-search' )
            ] );
        }

        $reason = is_wp_error( $result )
            ? $result->get_error_message()
            : __( 'The AI provider did not return an embedding.', 'ai-search' );

        wp_send_json_error( [
            'code'    => is_wp_error( $result ) ? $result->get_error_code() : 'provider_error',
            /* translators: %s: reason the embedding could not be generated */
            'message' => sprintf( __( 'Failed to regenerate embedding: %s', 'ai-search' ), $reason ),
        ] );
    }

    /**
     * Enqueue scripts for meta box
     */
    public function enqueue_scripts( $hook ) {
        if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ] ) ) {
            return;
        }

        // Add AJAX handler for regenerate button (vanilla JS)
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var btn = document.getElementById('ai-search-regenerate-btn');
            if (!btn) return;

            var postId = btn.dataset.postId;
            var nonce = btn.dataset.nonce;
            var message = document.getElementById('ai-search-regenerate-message');
            var icon = btn.querySelector('.dashicons');
            var originalText = btn.innerHTML;

            btn.addEventListener('click', function(e) {
                e.preventDefault();

                // Disable button and show loading
                btn.disabled = true;
                icon.style.animation = 'rotation 1s infinite linear';
                btn.innerHTML = originalText + ' <?php echo esc_js( __( 'Generating...', 'ai-search' ) ); ?>';

                // Create FormData
                var formData = new FormData();
                formData.append('action', 'ai_search_regenerate_embedding');
                formData.append('post_id', postId);
                formData.append('nonce', nonce);

                // Send AJAX request
                fetch(ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        message.innerHTML = data.data.message;
                        message.style.display = 'block';
                        message.style.background = '#d4edda';
                        message.style.color = '#155724';
                        message.style.border = '1px solid #c3e6cb';

                        // Reload page after 1 second
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        message.innerHTML = data.data.message;
                        message.style.display = 'block';
                        message.style.background = '#f8d7da';
                        message.style.color = '#721c24';
                        message.style.border = '1px solid #f5c6cb';

                        btn.disabled = false;
                        icon.style.animation = '';
                        btn.innerHTML = originalText;
                    }
                })
                .catch(error => {
                    message.innerHTML = '<?php echo esc_js( __( 'An error occurred. Please try again.', 'ai-search' ) ); ?>';
                    message.style.display = 'block';
                    message.style.background = '#f8d7da';
                    message.style.color = '#721c24';
                    message.style.border = '1px solid #f5c6cb';

                    btn.disabled = false;
                    icon.style.animation = '';
                    btn.innerHTML = originalText;
                });
            });
        });
        </script>
        <style>
        @keyframes rotation {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        </style>
        <?php
    }
}
