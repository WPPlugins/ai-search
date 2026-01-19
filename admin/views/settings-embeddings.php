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

$post_types = get_post_types( [ 'public' => true ], 'objects' );
?>

<h2><?php esc_html_e( 'Generate Embeddings for Selected CPT', 'ai-search' ); ?></h2>
<p><?php esc_html_e( 'Select a custom post type and click the button to generate embeddings for posts that do not yet have them.', 'ai-search' ); ?></p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_generate_embeddings' ) ); ?>">
    <label for="cpt"><?php esc_html_e( 'Select Custom Post Type:', 'ai-search' ); ?></label><br>
    <select name="cpt" id="cpt">
        <?php foreach ( $post_types as $post_type ) : ?>
            <option value="<?php echo esc_attr( $post_type->name ); ?>"><?php echo esc_html( $post_type->label ); ?></option>
        <?php endforeach; ?>
    </select><br><br>

    <label for="limit"><?php esc_html_e( 'How many posts?', 'ai-search' ); ?></label><br>
    <select name="limit" id="limit">
        <?php foreach ( [50, 100, 200, 400, 600, 1000] as $count ) : ?>
            <option value="<?php echo $count; ?>"><?php echo $count; ?></option>
        <?php endforeach; ?>
    </select>
    <p><strong><?php esc_html_e( 'Note:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Selecting higher values (e.g., 400 or more) may cause timeouts or crash the server depending on your hosting limits. Use with caution.', 'ai-search' ); ?></p><br><br>

    <input type="submit" class="button button-secondary" value="<?php esc_attr_e( 'Generate Embeddings', 'ai-search' ); ?>" />
</form>