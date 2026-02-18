<?php
/**
 * Cache Management Settings Tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get cache statistics
$cache_stats = $this->get_cache_statistics();
?>

<div class="ai-search-cache-management">
    <h2><?php esc_html_e( 'Cache Management', 'ai-search' ); ?></h2>

    <?php if ( isset( $_GET['cache_cleared'] ) ) : ?>
        <?php
        $cache_type = sanitize_text_field( $_GET['cache_cleared'] );
        $count = isset( $_GET['count'] ) ? intval( $_GET['count'] ) : 0;
        $message = '';

        switch ( $cache_type ) {
            case 'transients_cleared':
                /* translators: %d: number of items removed */
                $message = sprintf( __( 'Embedding cache (transients) cleared successfully. %d items removed.', 'ai-search' ), $count );
                break;
            case 'post_meta_cleared':
                /* translators: %d: number of items removed */
                $message = sprintf( __( 'Post meta embeddings cleared successfully. %d items removed.', 'ai-search' ), $count );
                break;
            case 'all_cache_cleared':
                /* translators: %d: number of items removed */
                $message = sprintf( __( 'All embedding data cleared successfully. %d items removed.', 'ai-search' ), $count );
                break;
            case 'post_meta_filtered_cleared':
                /* translators: %d: number of items removed */
                $message = sprintf( __( 'Post meta embeddings cleared for selected posts. %d items removed.', 'ai-search' ), $count );
                break;
        }
        ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>

    <div class="ai-search-cache-stats" style="background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 4px; margin: 20px 0;">
        <h3><?php esc_html_e( 'Current Cache Statistics', 'ai-search' ); ?></h3>
        <table class="widefat">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Cache Type', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Items Count', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Description', 'ai-search' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong><?php esc_html_e( 'Embedding Transients', 'ai-search' ); ?></strong></td>
                    <td><?php echo esc_html( $cache_stats['transients'] ); ?></td>
                    <td><?php esc_html_e( 'Temporary cache of embedding API responses (1 month lifetime)', 'ai-search' ); ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e( 'Post Meta Embeddings', 'ai-search' ); ?></strong></td>
                    <td><?php echo esc_html( $cache_stats['post_meta'] ); ?></td>
                    <td><?php esc_html_e( 'Permanent embeddings stored in post metadata', 'ai-search' ); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="ai-search-cache-actions" style="background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 4px; margin: 20px 0;">
        <h3><?php esc_html_e( 'Clear Cache', 'ai-search' ); ?></h3>
        <p><?php esc_html_e( 'Choose which type of cache you want to clear. This can help if you\'re experiencing issues or want to regenerate embeddings.', 'ai-search' ); ?></p>

        <div style="margin: 20px 0;">
            <h4><?php esc_html_e( 'Clear Embedding Cache (Transients)', 'ai-search' ); ?></h4>
            <p><?php esc_html_e( 'This will clear the temporary cache of embedding API responses. Embeddings will be re-fetched from the API when needed.', 'ai-search' ); ?> <strong><?php esc_html_e( 'This is safe and recommended.', 'ai-search' ); ?></strong></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 10px 0;">
                <?php wp_nonce_field( 'ai_search_clear_cache' ); ?>
                <input type="hidden" name="action" value="ai_search_clear_cache">
                <input type="hidden" name="cache_type" value="transients">
                <button type="submit" class="button button-secondary"><?php esc_html_e( 'Clear Embedding Cache', 'ai-search' ); ?></button>
            </form>
        </div>

        <div style="margin: 20px 0; border-top: 1px solid #ddd; padding-top: 20px;">
            <h4><?php esc_html_e( 'Clear Post Meta Embeddings (All)', 'ai-search' ); ?></h4>
            <p><?php esc_html_e( 'This will remove all stored embeddings from post metadata.', 'ai-search' ); ?> <strong><?php esc_html_e( 'You will need to regenerate embeddings manually after this.', 'ai-search' ); ?></strong></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 10px 0;" onsubmit="return confirm('<?php echo esc_js( __( 'Are you sure? You will need to regenerate embeddings after clearing.', 'ai-search' ) ); ?>');">
                <?php wp_nonce_field( 'ai_search_clear_cache' ); ?>
                <input type="hidden" name="action" value="ai_search_clear_cache">
                <input type="hidden" name="cache_type" value="post_meta">
                <button type="submit" class="button button-secondary"><?php esc_html_e( 'Clear All Post Meta Embeddings', 'ai-search' ); ?></button>
            </form>
        </div>

        <div style="margin: 20px 0; border-top: 1px solid #ddd; padding-top: 20px;">
            <h4><?php esc_html_e( 'Clear Post Meta Embeddings (By Post Type / Taxonomy)', 'ai-search' ); ?></h4>
            <p><?php esc_html_e( 'Select a post type and optionally filter by taxonomy to clear embeddings only for specific posts.', 'ai-search' ); ?> <strong><?php esc_html_e( 'You will need to regenerate embeddings for these posts after clearing.', 'ai-search' ); ?></strong></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_clear_cache_filtered' ) ); ?>" id="ai-search-clear-filtered-form" onsubmit="return confirm('<?php echo esc_js( __( 'Are you sure? You will need to regenerate embeddings for these posts after clearing.', 'ai-search' ) ); ?>');">
                <?php wp_nonce_field( 'ai_search_clear_cache_filtered' ); ?>
                <?php
                $form_id = 'ai-search-clear-filtered';
                $nonce_action = 'ai_search_clear_cache_filtered';
                $button_text = __( 'Clear Embeddings for Selected', 'ai-search' );
                $button_loading_text = __( 'Clearing...', 'ai-search' );
                $show_limit = false;
                $button_class = 'button-secondary';
                include plugin_dir_path( __FILE__ ) . 'components/cpt-taxonomy-selector.php';
                ?>
            </form>
        </div>

        <div style="margin: 20px 0; border-top: 1px solid #ddd; padding-top: 20px; background: #fff3cd; padding: 15px; border-radius: 4px;">
            <h4 style="color: #856404;"><?php esc_html_e( 'Clear All Embedding Data', 'ai-search' ); ?></h4>
            <p style="color: #856404;"><strong><?php esc_html_e( 'Warning:', 'ai-search' ); ?></strong> <?php esc_html_e( 'This will remove both transient cache and post meta embeddings. Use this for a complete reset.', 'ai-search' ); ?></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 10px 0;" onsubmit="return confirm('<?php echo esc_js( __( 'Are you ABSOLUTELY sure? This will clear ALL embedding data and you will need to regenerate everything.', 'ai-search' ) ); ?>');">
                <?php wp_nonce_field( 'ai_search_clear_cache' ); ?>
                <input type="hidden" name="action" value="ai_search_clear_cache">
                <input type="hidden" name="cache_type" value="all">
                <button type="submit" class="button button-primary" style="background: #dc3545; border-color: #dc3545;"><?php esc_html_e( 'Clear All Embedding Data', 'ai-search' ); ?></button>
            </form>
        </div>
    </div>

    <div class="ai-search-cache-info" style="background: #e7f3ff; padding: 15px; border-left: 4px solid #2271b1; margin: 20px 0;">
        <h4><?php esc_html_e( 'About Cache Management', 'ai-search' ); ?></h4>
        <ul style="margin: 10px 0 10px 20px;">
            <li><strong><?php esc_html_e( 'Transients:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Temporary cache that speeds up repeated requests. Safe to clear anytime.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Post Meta:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Permanent storage of embeddings for each post. Clearing requires regeneration.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Best Practice:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Only clear post meta if you\'ve changed settings or want to force regeneration.', 'ai-search' ); ?></li>
        </ul>
    </div>
</div>
