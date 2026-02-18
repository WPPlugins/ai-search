<?php
/**
 * Embeddings Settings Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( isset( $_GET['embeddings_generated'] ) ) {
    echo '<div class="updated"><p>' . esc_html__( 'Embeddings have been generated for selected posts!', 'ai-search' ) . '</p></div>';
    $processed_titles = get_transient( 'ai_search_processed_titles' );
    if ( $processed_titles && is_array( $processed_titles ) ) {
        echo '<div class="updated"><p>' . esc_html__( 'Embeddings have been generated for the following posts:', 'ai-search' ) . '</p><ul>';
        foreach ( $processed_titles as $title ) {
            echo '<li>' . esc_html( $title ) . '</li>';
        }
        echo '</ul></div>';
        delete_transient( 'ai_search_processed_titles' );
    }
}
?>

<h2><?php esc_html_e( 'Generate Embeddings for Selected CPT', 'ai-search' ); ?></h2>
<p><?php esc_html_e( 'Select a custom post type and optionally filter by taxonomy/category to generate embeddings for posts that do not yet have them.', 'ai-search' ); ?></p>
<p class="description" style="background: #fff8e1; border-left: 4px solid #ffb300; padding: 10px 12px; margin: 10px 0 20px;">
    <strong><?php esc_html_e( 'Note:', 'ai-search' ); ?></strong>
    <?php
    printf(
        /* translators: %s: link to Cache tab */
        esc_html__( 'This only generates embeddings for posts that don\'t have them yet. To regenerate existing embeddings, first delete them in the %s tab.', 'ai-search' ),
        '<a href="' . esc_url( admin_url( 'admin.php?page=ai-search&tab=cache' ) ) . '">' . esc_html__( 'Cache & Clean', 'ai-search' ) . '</a>'
    );
    ?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_generate_embeddings' ) ); ?>" id="ai-search-generate-form">
    <?php wp_nonce_field( 'ai_search_generate_embeddings' ); ?>
    <?php
    $form_id = 'ai-search-generate';
    $nonce_action = 'ai_search_generate_embeddings';
    $button_text = __( 'Generate Embeddings', 'ai-search' );
    $button_loading_text = __( 'Generating...', 'ai-search' );
    $show_limit = true;
    $button_class = 'button-primary';
    include plugin_dir_path( __FILE__ ) . 'components/cpt-taxonomy-selector.php';
    ?>
</form>
