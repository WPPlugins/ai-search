<?php
/**
 * Setup Wizard - Custom Fields Configuration Step
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Carry forward provider selection
$provider = isset( $_POST['provider'] ) ? sanitize_text_field( $_POST['provider'] ) : 'ai_service';
$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( $_POST['api_key'] ) : '';

// Get available post types
$post_types = get_post_types( [ 'public' => true ], 'objects' );
$default_searchable = [ 'post', 'page' ];
// When WooCommerce is active, include `product` in the default selection so
// shoppers benefit from semantic search immediately.
if ( class_exists( 'WooCommerce' ) ) {
    $default_searchable[] = 'product';
}
$searchable_types = apply_filters( 'ai_search_searchable_post_types', $default_searchable );
?>

<div class="ai-search-wizard-content">
    <h2>Choose Your Search Content</h2>
    <p style="background: #f0f6fc; border-left: 3px solid #2271b1; padding: 12px 15px; margin: 20px 0;">
        <strong>💡 Important:</strong> The richer and more detailed your content, the better your search results will be.
        Including more fields gives the AI more context to understand what users are looking for.
    </p>

    <form method="post" action="<?php echo admin_url( 'admin.php?page=ai-search&setup=wizard&step=4' ); ?>">
        <?php wp_nonce_field( 'ai_search_wizard_step3' ); ?>

        <input type="hidden" name="provider" value="<?php echo esc_attr( $provider ); ?>">
        <input type="hidden" name="api_key" value="<?php echo esc_attr( $api_key ); ?>">

        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
        <div style="margin: 20px 0 30px; padding: 20px; background: #fff; border-left: 4px solid #96588a; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
            <h3 style="margin-top: 0;">
                <span class="dashicons dashicons-cart" style="color: #96588a;"></span>
                WooCommerce detected — here's what shoppers search for
            </h3>
            <p>We've pre-selected the product fields that matter most for store search. Adjust if needed:</p>

            <div style="margin: 15px 0;">
                <label style="display: block; margin: 10px 0;">
                    <input type="checkbox" name="woocommerce_fields[]" value="short_description" checked>
                    <strong>Short Description</strong> <span style="color: #666;">(Recommended)</span>
                </label>
                <label style="display: block; margin: 10px 0;">
                    <input type="checkbox" name="woocommerce_fields[]" value="categories" checked>
                    <strong>Product Categories</strong> <span style="color: #666;">(Recommended)</span>
                </label>
                <label style="display: block; margin: 10px 0;">
                    <input type="checkbox" name="woocommerce_fields[]" value="attributes" checked>
                    <strong>Product Attributes</strong> <span style="color: #666;">(Recommended — Size, Color, etc.)</span>
                </label>
                <label style="display: block; margin: 10px 0;">
                    <input type="checkbox" name="woocommerce_fields[]" value="sku" checked>
                    <strong>SKU</strong> <span style="color: #666;">(Recommended)</span>
                </label>
                <label style="display: block; margin: 10px 0;">
                    <input type="checkbox" name="woocommerce_fields[]" value="tags">
                    <strong>Product Tags</strong>
                </label>
            </div>
        </div>
        <?php endif; ?>

        <h3>Content to Include in Search</h3>
        <p>Select which content types should be searchable:</p>

        <div style="margin: 20px 0;">
            <?php foreach ( $post_types as $post_type ) :
                $is_searchable = in_array( $post_type->name, $searchable_types );
                $is_recommended = in_array( $post_type->name, [ 'post', 'page' ], true )
                    || ( $post_type->name === 'product' && class_exists( 'WooCommerce' ) );
            ?>
            <label style="display: block; margin: 10px 0;">
                <input type="checkbox" name="post_types[]" value="<?php echo esc_attr( $post_type->name ); ?>" <?php checked( $is_searchable ); ?>>
                <strong><?php echo esc_html( $post_type->label ); ?></strong>
                <?php if ( $is_recommended ) : ?>
                    <span style="color: #666;">(Recommended)</span>
                <?php endif; ?>
            </label>
            <?php endforeach; ?>
        </div>

        <div style="margin: 30px 0; padding: 15px; background: #fffbf0; border-left: 3px solid #ffb900;">
            <p style="margin: 0;"><strong>Custom Fields (Advanced)</strong></p>
            <p style="margin: 10px 0 0 0;">
                You can configure custom post meta fields later in the plugin settings if needed.
                This is useful for ACF fields, custom taxonomies, and other metadata.
            </p>
        </div>

        <div class="ai-search-wizard-buttons">
            <a href="<?php echo admin_url( 'admin.php?page=ai-search&setup=wizard&step=2' ); ?>" class="button">← Back</a>
            <input type="submit" class="button button-primary" value="Continue →">
        </div>
    </form>
</div>
