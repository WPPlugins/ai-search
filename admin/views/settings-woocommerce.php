<?php
/**
 * WooCommerce Settings Tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
    echo '<div class="notice notice-error"><p>WooCommerce is not active. This tab is only available when WooCommerce is installed and activated.</p></div>';
    return;
}

// Get current settings
$woocommerce_fields = get_option( 'ai_search_woocommerce_fields', $this->get_default_woocommerce_fields() );
$available_fields = $this->get_woocommerce_fields();
$product_attributes = $this->get_product_attributes();
?>

<div class="ai-search-woocommerce-settings">
    <h2>WooCommerce Product Search Settings</h2>

    <?php if ( isset( $_GET['woocommerce_fields_saved'] ) && $_GET['woocommerce_fields_saved'] === 'true' ) : ?>
        <div class="notice notice-success is-dismissible">
            <p>WooCommerce field settings saved successfully! Remember to regenerate embeddings for products to include the new fields.</p>
        </div>
    <?php endif; ?>

    <p>Select which WooCommerce product fields should be included when generating embeddings for product searches. This helps make your product search more accurate and context-aware.</p>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'ai_search_save_woocommerce_fields' ); ?>
        <input type="hidden" name="action" value="ai_search_save_woocommerce_fields">

        <table class="form-table">
            <tbody>
                <!-- Product Content Fields -->
                <tr>
                    <th scope="row">
                        <label>Product Content</label>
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
                        <p class="description">Product descriptions and SKU to include in embeddings.</p>
                    </td>
                </tr>

                <!-- Taxonomy Fields -->
                <tr>
                    <th scope="row">
                        <label>Taxonomies</label>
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
                        <p class="description">Product categories and tags to include in embeddings.</p>
                    </td>
                </tr>

                <!-- Product Attributes -->
                <?php if ( ! empty( $product_attributes ) ) : ?>
                <tr>
                    <th scope="row">
                        <label>Product Attributes</label>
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
                        <p class="description">Product attributes like Color, Size, etc. to include in embeddings.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="Save WooCommerce Settings">
        </p>
    </form>

    <div class="ai-search-woocommerce-info" style="background: #e7f3ff; padding: 15px; border-left: 4px solid #2271b1; margin: 20px 0;">
        <h4>How WooCommerce Integration Works</h4>
        <ul style="margin: 10px 0 10px 20px;">
            <li><strong>Product Descriptions:</strong> Full and short descriptions provide context about your products.</li>
            <li><strong>SKU:</strong> Helps customers find products by their SKU codes.</li>
            <li><strong>Categories & Tags:</strong> Improves search relevance by understanding product classification.</li>
            <li><strong>Attributes:</strong> Color, size, material, etc. make searches more specific and accurate.</li>
            <li><strong>After Saving:</strong> Go to the "Generate Embeddings" tab and regenerate embeddings for the "product" post type.</li>
        </ul>
    </div>

    <div class="ai-search-woocommerce-example" style="background: #fff; padding: 15px; border: 1px solid #ccc; border-radius: 4px; margin: 20px 0;">
        <h4>Example Use Cases</h4>
        <table class="widefat">
            <thead>
                <tr>
                    <th>Customer Search</th>
                    <th>Relevant Fields</th>
                    <th>Why It Helps</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>"red summer dress"</td>
                    <td>Categories, Attributes (Color), Description</td>
                    <td>Finds dresses by color and season context</td>
                </tr>
                <tr>
                    <td>Product SKU search</td>
                    <td>Product SKU</td>
                    <td>Direct lookup for known product codes</td>
                </tr>
                <tr>
                    <td>"organic cotton shirt"</td>
                    <td>Description, Tags, Attributes (Material)</td>
                    <td>Matches based on material and product type</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
