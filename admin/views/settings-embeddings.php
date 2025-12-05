<?php
/**
 * Embeddings Settings Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( isset( $_GET['embeddings_generated'] ) ) {
    echo '<div class="updated"><p>Embeddings have been generated for selected posts!</p></div>';
    $processed_titles = get_transient( 'ai_search_processed_titles' );
    if ( $processed_titles && is_array( $processed_titles ) ) {
        echo '<div class="updated"><p>Embeddings have been generated for the following posts:</p><ul>';
        foreach ( $processed_titles as $title ) {
            echo '<li>' . esc_html( $title ) . '</li>';
        }
        echo '</ul></div>';
        delete_transient( 'ai_search_processed_titles' );
    }
}

$post_types = get_post_types( [ 'public' => true ], 'objects' );
?>

<h2>Generate Embeddings for Selected CPT</h2>
<p>Select a custom post type and click the button to generate embeddings for posts that do not yet have them.</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_generate_embeddings' ) ); ?>">
    <label for="cpt">Select Custom Post Type:</label><br>
    <select name="cpt" id="cpt">
        <?php foreach ( $post_types as $post_type ) : ?>
            <option value="<?php echo esc_attr( $post_type->name ); ?>"><?php echo esc_html( $post_type->label ); ?></option>
        <?php endforeach; ?>
    </select><br><br>

    <label for="limit">How many posts?</label><br>
    <select name="limit" id="limit">
        <?php foreach ( [50, 100, 200, 400, 600, 1000] as $count ) : ?>
            <option value="<?php echo $count; ?>"><?php echo $count; ?></option>
        <?php endforeach; ?>
    </select>
    <p><strong>Note:</strong> Selecting higher values (e.g., 400 or more) may cause timeouts or crash the server depending on your hosting limits. Use with caution.</p><br><br>

    <input type="submit" class="button button-secondary" value="Generate Embeddings" />
</form>