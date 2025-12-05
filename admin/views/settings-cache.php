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
    <h2>Cache Management</h2>

    <?php if ( isset( $_GET['cache_cleared'] ) ) : ?>
        <?php
        $cache_type = sanitize_text_field( $_GET['cache_cleared'] );
        $count = isset( $_GET['count'] ) ? intval( $_GET['count'] ) : 0;
        $message = '';

        switch ( $cache_type ) {
            case 'transients_cleared':
                $message = sprintf( 'Embedding cache (transients) cleared successfully. %d items removed.', $count );
                break;
            case 'post_meta_cleared':
                $message = sprintf( 'Post meta embeddings cleared successfully. %d items removed.', $count );
                break;
            case 'all_cache_cleared':
                $message = sprintf( 'All embedding data cleared successfully. %d items removed.', $count );
                break;
        }
        ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html( $message ); ?></p>
        </div>
    <?php endif; ?>

    <div class="ai-search-cache-stats" style="background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 4px; margin: 20px 0;">
        <h3>Current Cache Statistics</h3>
        <table class="widefat">
            <thead>
                <tr>
                    <th>Cache Type</th>
                    <th>Items Count</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Embedding Transients</strong></td>
                    <td><?php echo esc_html( $cache_stats['transients'] ); ?></td>
                    <td>Temporary cache of embedding API responses (1 month lifetime)</td>
                </tr>
                <tr>
                    <td><strong>Post Meta Embeddings</strong></td>
                    <td><?php echo esc_html( $cache_stats['post_meta'] ); ?></td>
                    <td>Permanent embeddings stored in post metadata</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="ai-search-cache-actions" style="background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 4px; margin: 20px 0;">
        <h3>Clear Cache</h3>
        <p>Choose which type of cache you want to clear. This can help if you're experiencing issues or want to regenerate embeddings.</p>

        <div style="margin: 20px 0;">
            <h4>Clear Embedding Cache (Transients)</h4>
            <p>This will clear the temporary cache of embedding API responses. Embeddings will be re-fetched from the API when needed. <strong>This is safe and recommended.</strong></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 10px 0;">
                <?php wp_nonce_field( 'ai_search_clear_cache' ); ?>
                <input type="hidden" name="action" value="ai_search_clear_cache">
                <input type="hidden" name="cache_type" value="transients">
                <button type="submit" class="button button-secondary">Clear Embedding Cache</button>
            </form>
        </div>

        <div style="margin: 20px 0; border-top: 1px solid #ddd; padding-top: 20px;">
            <h4>Clear Post Meta Embeddings</h4>
            <p>This will remove all stored embeddings from post metadata. <strong>You will need to regenerate embeddings manually after this.</strong></p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 10px 0;" onsubmit="return confirm('Are you sure? You will need to regenerate embeddings after clearing.');">
                <?php wp_nonce_field( 'ai_search_clear_cache' ); ?>
                <input type="hidden" name="action" value="ai_search_clear_cache">
                <input type="hidden" name="cache_type" value="post_meta">
                <button type="submit" class="button button-secondary">Clear Post Meta Embeddings</button>
            </form>
        </div>

        <div style="margin: 20px 0; border-top: 1px solid #ddd; padding-top: 20px; background: #fff3cd; padding: 15px; border-radius: 4px;">
            <h4 style="color: #856404;">Clear All Embedding Data</h4>
            <p style="color: #856404;"><strong>Warning:</strong> This will remove both transient cache and post meta embeddings. Use this for a complete reset.</p>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 10px 0;" onsubmit="return confirm('Are you ABSOLUTELY sure? This will clear ALL embedding data and you will need to regenerate everything.');">
                <?php wp_nonce_field( 'ai_search_clear_cache' ); ?>
                <input type="hidden" name="action" value="ai_search_clear_cache">
                <input type="hidden" name="cache_type" value="all">
                <button type="submit" class="button button-primary" style="background: #dc3545; border-color: #dc3545;">Clear All Embedding Data</button>
            </form>
        </div>
    </div>

    <div class="ai-search-cache-info" style="background: #e7f3ff; padding: 15px; border-left: 4px solid #2271b1; margin: 20px 0;">
        <h4>About Cache Management</h4>
        <ul style="margin: 10px 0 10px 20px;">
            <li><strong>Transients:</strong> Temporary cache that speeds up repeated requests. Safe to clear anytime.</li>
            <li><strong>Post Meta:</strong> Permanent storage of embeddings for each post. Clearing requires regeneration.</li>
            <li><strong>Best Practice:</strong> Only clear post meta if you've changed settings or want to force regeneration.</li>
        </ul>
    </div>
</div>
