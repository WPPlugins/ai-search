<?php
/**
 * Custom Fields Settings Tab
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get all public post types
$post_types = get_post_types( [ 'public' => true ], 'objects' );
?>

<div class="ai-search-custom-fields-settings">
    <h2><?php esc_html_e( 'Custom Fields Settings', 'ai-search' ); ?></h2>

    <?php if ( isset( $_GET['custom_fields_saved'] ) && $_GET['custom_fields_saved'] === 'true' ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Custom field settings saved successfully! Remember to regenerate embeddings to include the new fields.', 'ai-search' ); ?></p>
        </div>
    <?php endif; ?>

    <p><?php esc_html_e( 'Select which custom fields should be included when generating embeddings for each post type. This allows you to include additional metadata in your AI-powered search.', 'ai-search' ); ?></p>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'ai_search_save_custom_fields' ); ?>
        <input type="hidden" name="action" value="ai_search_save_custom_fields">

        <?php foreach ( $post_types as $post_type ) : ?>
            <?php
            // Skip attachment post type
            if ( $post_type->name === 'attachment' ) {
                continue;
            }

            // Get available custom fields for this post type
            $available_fields = $this->get_custom_fields_for_post_type( $post_type->name );

            // Get currently selected fields
            $selected_fields = get_option( 'ai_search_custom_fields_' . $post_type->name, [] );

            // Skip if no custom fields exist for this post type
            if ( empty( $available_fields ) ) {
                continue;
            }
            ?>

            <div class="ai-search-custom-fields-section" style="background: #fff; padding: 15px; margin: 15px 0; border: 1px solid #ccc; border-radius: 4px;">
                <h3><?php echo esc_html( $post_type->labels->name ); ?> (<?php echo esc_html( $post_type->name ); ?>)</h3>
                <p class="description"><?php echo sprintf( esc_html__( 'Select custom fields to include in embeddings for %s.', 'ai-search' ), esc_html( strtolower( $post_type->labels->name ) ) ); ?></p>

                <fieldset style="margin: 15px 0;">
                    <?php if ( ! empty( $available_fields ) ) : ?>
                        <div style="column-count: 3; column-gap: 20px;">
                            <?php foreach ( $available_fields as $field_key ) : ?>
                                <?php
                                // Get field label (ACF support)
                                $field_label = $field_key;
                                $field_type = '';

                                if ( function_exists( 'acf_get_field' ) ) {
                                    $field_object = acf_get_field( $field_key );
                                    if ( $field_object ) {
                                        $field_label = $field_object['label'];
                                        $field_type = ' (' . $field_object['type'] . ')';
                                    }
                                }
                                ?>
                                <label style="display: block; margin: 5px 0; break-inside: avoid;">
                                    <input type="checkbox"
                                           name="custom_fields[<?php echo esc_attr( $post_type->name ); ?>][]"
                                           value="<?php echo esc_attr( $field_key ); ?>"
                                           <?php checked( in_array( $field_key, $selected_fields ) ); ?>>
                                    <strong><?php echo esc_html( $field_label ); ?></strong>
                                    <?php if ( ! empty( $field_type ) ) : ?>
                                        <span style="color: #666; font-size: 0.9em;"><?php echo esc_html( $field_type ); ?></span>
                                    <?php else : ?>
                                        <br><code style="font-size: 0.85em; color: #666;"><?php echo esc_html( $field_key ); ?></code>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <p class="description"><?php esc_html_e( 'No custom fields found for this post type.', 'ai-search' ); ?></p>
                    <?php endif; ?>
                </fieldset>

                <?php if ( ! empty( $selected_fields ) ) : ?>
                    <p style="margin: 10px 0; padding: 10px; background: #e7f3ff; border-left: 3px solid #2271b1;">
                        <strong><?php esc_html_e( 'Currently selected:', 'ai-search' ); ?></strong> <?php echo sprintf( esc_html__( '%d field(s)', 'ai-search' ), count( $selected_fields ) ); ?>
                    </p>
                <?php endif; ?>
            </div>

        <?php endforeach; ?>

        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Custom Fields Settings', 'ai-search' ); ?>">
        </p>
    </form>

    <div class="ai-search-custom-fields-info" style="background: #e7f3ff; padding: 15px; border-left: 4px solid #2271b1; margin: 20px 0;">
        <h4><?php esc_html_e( 'About Custom Fields', 'ai-search' ); ?></h4>
        <ul style="margin: 10px 0 10px 20px;">
            <li><strong><?php esc_html_e( 'What are custom fields?', 'ai-search' ); ?></strong> <?php esc_html_e( 'Additional metadata stored with your posts (created by plugins like ACF, CMB2, or manually).', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Why include them?', 'ai-search' ); ?></strong> <?php esc_html_e( 'Custom fields can contain important searchable information like event dates, locations, product details, etc.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'Performance tip:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Only select fields that contain meaningful text content relevant to search.', 'ai-search' ); ?></li>
            <li><strong><?php esc_html_e( 'After saving:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Go to the "Generate Embeddings" tab to regenerate embeddings with the new fields.', 'ai-search' ); ?></li>
        </ul>
    </div>

    <div class="ai-search-custom-fields-examples" style="background: #fff; padding: 15px; border: 1px solid #ccc; border-radius: 4px; margin: 20px 0;">
        <h4><?php esc_html_e( 'Example Use Cases', 'ai-search' ); ?></h4>
        <table class="widefat">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Post Type', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Custom Field', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Why Include It', 'ai-search' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php esc_html_e( 'Events', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'event_location, event_description', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Users can search by location or event details', 'ai-search' ); ?></td>
                </tr>
                <tr>
                    <td><?php esc_html_e( 'Recipes', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'ingredients, cooking_time, difficulty', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Find recipes by ingredients or cooking requirements', 'ai-search' ); ?></td>
                </tr>
                <tr>
                    <td><?php esc_html_e( 'Team Members', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'job_title, department, expertise', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Search staff by role, department, or skills', 'ai-search' ); ?></td>
                </tr>
                <tr>
                    <td><?php esc_html_e( 'Properties', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'bedrooms, location, price, amenities', 'ai-search' ); ?></td>
                    <td><?php esc_html_e( 'Search listings by specific property features', 'ai-search' ); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="ai-search-custom-fields-note" style="background: #fff3cd; padding: 15px; border-left: 4px solid #856404; margin: 20px 0;">
        <h4><?php esc_html_e( 'Important Notes', 'ai-search' ); ?></h4>
        <ul style="margin: 10px 0 10px 20px;">
            <li><?php esc_html_e( 'Only custom fields that are currently in use will appear in the lists above.', 'ai-search' ); ?></li>
            <li><?php esc_html_e( 'Fields starting with underscore (_) are typically internal meta fields and are excluded.', 'ai-search' ); ?></li>
            <li><?php esc_html_e( 'If you don\'t see a custom field you expect, make sure it\'s being used by at least one published post.', 'ai-search' ); ?></li>
            <li><?php esc_html_e( 'Changes only apply to newly generated or regenerated embeddings.', 'ai-search' ); ?></li>
        </ul>
    </div>
</div>
