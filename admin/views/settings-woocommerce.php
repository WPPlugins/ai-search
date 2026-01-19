<?php
/**
 * WooCommerce Settings Tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
    echo '<div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is not active. This tab is only available when WooCommerce is installed and activated.', 'ai-search' ) . '</p></div>';
    return;
}

// Get current settings
$woocommerce_fields = get_option( 'ai_search_woocommerce_fields', $this->get_default_woocommerce_fields() );
$available_fields = $this->get_woocommerce_fields();
$product_attributes = $this->get_product_attributes();
?>

<div class="ai-search-woocommerce-settings">
    <h2><?php esc_html_e( 'WooCommerce Product Search Settings', 'ai-search' ); ?></h2>

    <?php if ( isset( $_GET['woocommerce_fields_saved'] ) && $_GET['woocommerce_fields_saved'] === 'true' ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'WooCommerce field settings saved successfully! Remember to regenerate embeddings for products to include the new fields.', 'ai-search' ); ?></p>
        </div>
    <?php endif; ?>

    <p><?php esc_html_e( 'Select which WooCommerce product fields should be included when generating embeddings for product searches. This helps make your product search more accurate and context-aware.', 'ai-search' ); ?></p>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'ai_search_save_woocommerce_fields' ); ?>
        <input type="hidden" name="action" value="ai_search_save_woocommerce_fields">

        <table class="form-table">
            <tbody>
                <!-- Product Content Fields -->
                <tr>
                    <th scope="row">
                        <label><?php esc_html_e( 'Product Content', 'ai-search' ); ?></label>
                    </th>
                    <td>
                        <fieldset>
                            <?php foreach ( $available_fields['content'] as $field_key => $field_label ) : ?>
                                <label style="display: block; margin: 5px 0;">
                                    <input type="checkbox"
                                           name="woocommerce_fields[]"
                                           value="<?php echo esc_attr( $field_key ); ?>"
                                           <?php checked( in_array( $field_key, $woocommerce_fields ) ); ?>>
                                    <?php echo esc_html( $field_label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="description"><?php esc_html_e( 'Product descriptions and SKU to include in embeddings.', 'ai-search' ); ?></p>
                    </td>
                </tr>

                <!-- Taxonomy Fields -->
                <tr>
                    <th scope="row">
                        <label><?php esc_html_e( 'Taxonomies', 'ai-search' ); ?></label>
                    </th>
                    <td>
                        <fieldset>
                            <?php foreach ( $available_fields['taxonomies'] as $field_key => $field_label ) : ?>
                                <label style="display: block; margin: 5px 0;">
                                    <input type="checkbox"
                                           name="woocommerce_fields[]"
                                           value="<?php echo esc_attr( $field_key ); ?>"
                                           <?php checked( in_array( $field_key, $woocommerce_fields ) ); ?>>
                                    <?php echo esc_html( $field_label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="description"><?php esc_html_e( 'Product categories and tags to include in embeddings.', 'ai-search' ); ?></p>
                    </td>
                </tr>

                <!-- Product Attributes -->
                <?php if ( ! empty( $product_attributes ) ) : ?>
                <tr>
                    <th scope="row">
                        <label><?php esc_html_e( 'Product Attributes', 'ai-search' ); ?></label>
                    </th>
                    <td>
                        <fieldset>
                            <?php foreach ( $product_attributes as $attribute ) : ?>
                                <?php
                                $field_key = 'attribute_' . $attribute->attribute_name;
                                ?>
                                <label style="display: block; margin: 5px 0;">
                                    <input type="checkbox"
                                           name="woocommerce_fields[]"
                                           value="<?php echo esc_attr( $field_key ); ?>"
                                           <?php checked( in_array( $field_key, $woocommerce_fields ) ); ?>>
                                    <?php echo esc_html( $attribute->attribute_label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="description"><?php esc_html_e( 'Product attributes like Color, Size, etc. to include in embeddings.', 'ai-search' ); ?></p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e( 'Save WooCommerce Settings', 'ai-search' ); ?>">
        </p>
    </form>

    <div class="ai-search-woocommerce-info" style="background: #e7f3ff; padding: 15px; border-left: 4px solid #2271b1; margin: 20px 0;">
        <h4><?php esc_html_e( 'How WooCommerce Integration Works', 'ai-search' ); ?></h4>
        <ul style="margin: 10px 0 10px 20px;">
            <li><strong><?php esc_html_e( 'Product Descriptions:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Full and short descriptions provide context about your products.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'SKU:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Helps customers find products by their SKU codes.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Categories & Tags:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Improves search relevance by understanding product classification.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Attributes:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Color, size, material, etc. make searches more specific and accurate.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'After Saving:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Go to the "Generate Embeddings" tab and regenerate embeddings for the "product" post type.', 'ai-search' ); ?></li>
        </ul>
    </div>

    <div class="ai-search-woocommerce-example" style="background: #fff; padding: 15px; border: 1px solid #ccc; border-radius: 4px; margin: 20px 0;">
        <h4><?php esc_html_e( 'Example Use Cases', 'ai-search' ); ?></h4>
        <table class="widefat">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Customer Search', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Relevant Fields', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Why It Helps', 'ai-search' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php esc_html_e( '"red summer dress"', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Categories, Attributes (Color), Description', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Finds dresses by color and season context', 'ai-search' ); ?></td>
                </tr>
                <tr>
                    <td><?php esc_html_e( 'Product SKU search', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Product SKU', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Direct lookup for known product codes', 'ai-search' ); ?></td>
                </tr>
                <tr>
                    <td><?php esc_html_e( '"organic cotton shirt"', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Description, Tags, Attributes (Material)', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Matches based on material and product type', 'ai-search' ); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
