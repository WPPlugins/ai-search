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

/*
 * Store status (v1.32.0): one query per figure, all counting published
 * products only - the same population the search actually looks at.
 */
global $wpdb;

$wc_total = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'"
);

$wc_indexed = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts} p
     INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_ai_search_embedding'
     WHERE p.post_type = 'product' AND p.post_status = 'publish'"
);

$wc_with_sku = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts} p
     INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_sku'
     WHERE p.post_type = 'product' AND p.post_status = 'publish' AND pm.meta_value <> ''"
);

$wc_variations = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product_variation' AND post_status = 'publish'"
);

// Products the store hides from search results.
$wc_hidden = 0;
if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
    $visibility_ids = wc_get_product_visibility_term_ids();
    if ( ! empty( $visibility_ids['exclude-from-search'] ) ) {
        $wc_hidden = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->term_relationships} tr
             INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
             WHERE tr.term_taxonomy_id = %d AND p.post_type = 'product' AND p.post_status = 'publish'",
            $visibility_ids['exclude-from-search']
        ) );
    }
}

// Term embeddings power category/tag matching for products.
$wc_terms_enabled = (bool) get_option( 'ai_search_term_embeddings_enabled', true );
$wc_terms_total   = 0;
$wc_terms_indexed = 0;
if ( $wc_terms_enabled ) {
    $wc_terms_total = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy IN ( 'product_cat', 'product_tag' )"
    );
    $wc_terms_indexed = (int) $wpdb->get_var(
        "SELECT COUNT(DISTINCT tt.term_id) FROM {$wpdb->term_taxonomy} tt
         INNER JOIN {$wpdb->termmeta} tm ON tm.term_id = tt.term_id AND tm.meta_key = '_ai_search_term_embedding'
         WHERE tt.taxonomy IN ( 'product_cat', 'product_tag' )"
    );
}

$wc_missing       = max( 0, $wc_total - $wc_indexed );
$wc_missing_terms = max( 0, $wc_terms_total - $wc_terms_indexed );
$wc_sku_enabled   = in_array( 'product_sku', (array) $woocommerce_fields, true );
?>

<div class="ai-search-panel">
    <h2><?php esc_html_e( 'Store status', 'ai-search' ); ?></h2>
    <table class="widefat striped ai-search-maxw">
        <tbody>
            <tr>
                <td><?php esc_html_e( 'Published products indexed', 'ai-search' ); ?></td>
                <td>
                    <strong><?php
                        /* translators: 1: indexed products, 2: total products */
                        printf( esc_html__( '%1$s of %2$s', 'ai-search' ), esc_html( number_format_i18n( $wc_indexed ) ), esc_html( number_format_i18n( $wc_total ) ) );
                    ?></strong>
                    <?php if ( $wc_missing > 0 ) : ?>
                        &nbsp;<a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&tab=indexing' ) ); ?>"><?php
                            /* translators: %s: number of products without an embedding */
                            printf( esc_html__( 'index the remaining %s', 'ai-search' ), esc_html( number_format_i18n( $wc_missing ) ) );
                        ?></a>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td><?php esc_html_e( 'Products with a SKU', 'ai-search' ); ?></td>
                <td>
                    <?php echo esc_html( number_format_i18n( $wc_with_sku ) ); ?>
                    <?php if ( $wc_with_sku > 0 && ! $wc_sku_enabled ) : ?>
                        &nbsp;<span class="ai-search-muted"><?php esc_html_e( 'SKU field is not included in embeddings - tick it below', 'ai-search' ); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php if ( $wc_variations > 0 ) : ?>
            <tr>
                <td><?php esc_html_e( 'Product variations', 'ai-search' ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $wc_variations ) ); ?> <span class="ai-search-muted"><?php esc_html_e( 'variation SKUs resolve to their parent product', 'ai-search' ); ?></span></td>
            </tr>
            <?php endif; ?>
            <?php if ( $wc_hidden > 0 ) : ?>
            <tr>
                <td><?php esc_html_e( 'Hidden from search', 'ai-search' ); ?></td>
                <td><?php echo esc_html( number_format_i18n( $wc_hidden ) ); ?> <span class="ai-search-muted"><?php esc_html_e( 'excluded by catalog visibility, and excluded from AI results too', 'ai-search' ); ?></span></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td><?php esc_html_e( 'Categories &amp; tags indexed', 'ai-search' ); ?></td>
                <td>
                    <?php if ( ! $wc_terms_enabled ) : ?>
                        <span class="ai-search-muted"><?php esc_html_e( 'Term embeddings are off - products cannot be found through their categories', 'ai-search' ); ?></span>
                    <?php else : ?>
                        <strong><?php
                            /* translators: 1: indexed terms, 2: total terms */
                            printf( esc_html__( '%1$s of %2$s', 'ai-search' ), esc_html( number_format_i18n( $wc_terms_indexed ) ), esc_html( number_format_i18n( $wc_terms_total ) ) );
                        ?></strong>
                        <?php if ( $wc_missing_terms > 0 ) : ?>
                            &nbsp;<a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&tab=indexing' ) ); ?>"><?php esc_html_e( 'generate the missing ones', 'ai-search' ); ?></a>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        </tbody>
    </table>

    <?php if ( $wc_total > 0 && 0 === $wc_indexed ) : ?>
        <div class="ai-search-note ai-search-note--warning">
            <p><?php esc_html_e( 'None of your products are indexed yet, so AI results will be empty. Generate embeddings from the Indexing tab to switch semantic search on for this store.', 'ai-search' ); ?></p>
        </div>
    <?php endif; ?>
</div>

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
                        <fieldset><div class="ai-search-checkgrid">
                            <?php foreach ( $available_fields['content'] as $field_key => $field_label ) : ?>
                                <label class="ai-search-checkcard ai-search-checkcard--simple">
                                    <input type="checkbox"
                                           name="woocommerce_fields[]"
                                           value="<?php echo esc_attr( $field_key ); ?>"
                                           <?php checked( in_array( $field_key, $woocommerce_fields ) ); ?>>
                                    <?php echo esc_html( $field_label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div></fieldset>
                        <p class="description"><?php esc_html_e( 'Product descriptions and SKU to include in embeddings.', 'ai-search' ); ?></p>
                    </td>
                </tr>

                <!-- Taxonomy Fields -->
                <tr>
                    <th scope="row">
                        <label><?php esc_html_e( 'Taxonomies', 'ai-search' ); ?></label>
                    </th>
                    <td>
                        <fieldset><div class="ai-search-checkgrid">
                            <?php foreach ( $available_fields['taxonomies'] as $field_key => $field_label ) : ?>
                                <label class="ai-search-checkcard ai-search-checkcard--simple">
                                    <input type="checkbox"
                                           name="woocommerce_fields[]"
                                           value="<?php echo esc_attr( $field_key ); ?>"
                                           <?php checked( in_array( $field_key, $woocommerce_fields ) ); ?>>
                                    <?php echo esc_html( $field_label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div></fieldset>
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
                        <fieldset><div class="ai-search-checkgrid">
                            <?php foreach ( $product_attributes as $attribute ) : ?>
                                <?php
                                $field_key = 'attribute_' . $attribute->attribute_name;
                                ?>
                                <label class="ai-search-checkcard ai-search-checkcard--simple">
                                    <input type="checkbox"
                                           name="woocommerce_fields[]"
                                           value="<?php echo esc_attr( $field_key ); ?>"
                                           <?php checked( in_array( $field_key, $woocommerce_fields ) ); ?>>
                                    <?php echo esc_html( $attribute->attribute_label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div></fieldset>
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

    <div class="ai-search-note">
        <h4><?php esc_html_e( 'How WooCommerce Integration Works', 'ai-search' ); ?></h4>
        <ul class="ai-search-list">
            <li><strong><?php esc_html_e( 'Product Descriptions:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Full and short descriptions provide context about your products.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'SKU:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Helps customers find products by their SKU codes.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Categories & Tags:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Improves search relevance by understanding product classification.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Attributes:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Color, size, material, etc. make searches more specific and accurate.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'After Saving:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Go to the "Generate Embeddings" tab and regenerate embeddings for the "product" post type.', 'ai-search' ); ?></li>
        </ul>
    </div>

    <div class="ai-search-panel">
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
