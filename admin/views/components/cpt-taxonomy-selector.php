<?php
/**
 * Reusable CPT/Taxonomy/Term Selector Component
 *
 * @param string $form_id Unique form ID for JavaScript targeting
 * @param string $nonce_action Nonce action name
 * @param string $button_text Text for the submit button
 * @param string $button_loading_text Text shown while loading
 * @param bool $show_limit Whether to show the limit dropdown (default: false)
 * @param string $button_class Additional CSS classes for the button (default: 'button-primary')
 * @param string $default_cpt Optional. Post-type slug to pre-select. When omitted, falls back to `product` if WooCommerce is active, otherwise to the first public post type.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$form_id = isset( $form_id ) ? $form_id : 'ai-search-cpt-form';
$nonce_action = isset( $nonce_action ) ? $nonce_action : 'ai_search_action';
$button_text = isset( $button_text ) ? $button_text : __( 'Submit', 'ai-search' );
$button_loading_text = isset( $button_loading_text ) ? $button_loading_text : __( 'Processing...', 'ai-search' );
$show_limit = isset( $show_limit ) ? $show_limit : false;
$button_class = isset( $button_class ) ? $button_class : 'button-primary';

$post_types = get_post_types( [ 'public' => true ], 'objects' );

// Default to `product` when WooCommerce is active and the caller didn't specify.
// Stores shouldn't have to pick "Product" from the dropdown every time.
if ( ! isset( $default_cpt ) || $default_cpt === '' ) {
    if ( class_exists( 'WooCommerce' ) && isset( $post_types['product'] ) ) {
        $default_cpt = 'product';
    } else {
        $default_cpt = '';
    }
}
?>

<table class="form-table">
    <tr>
        <th scope="row">
            <label for="<?php echo esc_attr( $form_id ); ?>-cpt"><?php esc_html_e( 'Post Type:', 'ai-search' ); ?></label>
        </th>
        <td>
            <select name="cpt" id="<?php echo esc_attr( $form_id ); ?>-cpt" class="ai-search-cpt-select">
                <?php foreach ( $post_types as $post_type ) : ?>
                    <option value="<?php echo esc_attr( $post_type->name ); ?>" <?php selected( $default_cpt, $post_type->name ); ?>><?php echo esc_html( $post_type->label ); ?></option>
                <?php endforeach; ?>
            </select>
        </td>
    </tr>
    <tr>
        <th scope="row">
            <label for="<?php echo esc_attr( $form_id ); ?>-taxonomy"><?php esc_html_e( 'Filter by Taxonomy:', 'ai-search' ); ?></label>
        </th>
        <td>
            <select name="taxonomy" id="<?php echo esc_attr( $form_id ); ?>-taxonomy" class="ai-search-taxonomy-select">
                <option value=""><?php esc_html_e( '— All (no filter) —', 'ai-search' ); ?></option>
            </select>
            <p class="description"><?php esc_html_e( 'Optional: Filter posts by a specific taxonomy.', 'ai-search' ); ?></p>
        </td>
    </tr>
    <tr class="ai-search-term-row" style="display: none;">
        <th scope="row">
            <label for="<?php echo esc_attr( $form_id ); ?>-term"><?php esc_html_e( 'Select Term:', 'ai-search' ); ?></label>
        </th>
        <td>
            <select name="term" id="<?php echo esc_attr( $form_id ); ?>-term" class="ai-search-term-select">
                <option value=""><?php esc_html_e( '— Select a term —', 'ai-search' ); ?></option>
            </select>
            <p class="description"><?php esc_html_e( 'Select a specific term to filter posts.', 'ai-search' ); ?></p>
        </td>
    </tr>
    <?php if ( $show_limit ) : ?>
    <tr>
        <th scope="row">
            <label for="<?php echo esc_attr( $form_id ); ?>-limit"><?php esc_html_e( 'How many posts?', 'ai-search' ); ?></label>
        </th>
        <td>
            <select name="limit" id="<?php echo esc_attr( $form_id ); ?>-limit">
                <?php foreach ( [50, 100, 200, 500, 1000, 2000, 3000, 5000] as $count ) : ?>
                    <option value="<?php echo $count; ?>"<?php selected( 1000, $count ); ?>><?php echo $count; ?></option>
                <?php endforeach; ?>
            </select>
            <p class="description">
                <?php esc_html_e( 'Sync runs in 20-post batches through your browser; the whole run resumes automatically if you refresh the page. Higher values just let one Sync click cover more of the catalogue.', 'ai-search' ); ?>
            </p>
        </td>
    </tr>
    <?php endif; ?>
</table>

<p class="submit">
    <button type="submit" class="button <?php echo esc_attr( $button_class ); ?> ai-search-submit-btn">
        <span class="btn-text"><?php echo esc_html( $button_text ); ?></span>
        <span class="btn-loading" style="display: none;">
            <span class="spinner is-active" style="float: none; margin: 0 5px 0 0;"></span>
            <?php echo esc_html( $button_loading_text ); ?>
        </span>
    </button>
</p>

<style>
.ai-search-submit-btn .spinner {
    visibility: visible;
    vertical-align: middle;
}
.ai-search-submit-btn.loading {
    pointer-events: none;
    opacity: 0.7;
}
.ai-search-submit-btn.loading .btn-text {
    display: none;
}
.ai-search-submit-btn.loading .btn-loading {
    display: inline-flex !important;
    align-items: center;
}
</style>

<script>
(function($) {
    var formId = '<?php echo esc_js( $form_id ); ?>';
    var cptSelect = $('#' + formId + '-cpt');
    var taxonomySelect = $('#' + formId + '-taxonomy');
    var termSelect = $('#' + formId + '-term');
    var termRow = cptSelect.closest('form').find('.ai-search-term-row');
    var submitBtn = cptSelect.closest('form').find('.ai-search-submit-btn');

    // Handle form submission - show loading state
    cptSelect.closest('form').on('submit', function() {
        submitBtn.addClass('loading').prop('disabled', true);
    });

    // Load taxonomies when post type changes
    cptSelect.on('change', function() {
        loadTaxonomies(this.value);
    });

    // Load terms when taxonomy changes
    taxonomySelect.on('change', function() {
        if (this.value) {
            loadTerms(this.value);
            termRow.show();
        } else {
            termRow.hide();
            termSelect.html('<option value=""><?php echo esc_js( __( '— Select a term —', 'ai-search' ) ); ?></option>');
        }
    });

    function loadTaxonomies(postType) {
        taxonomySelect.html('<option value=""><?php echo esc_js( __( 'Loading...', 'ai-search' ) ); ?></option>');
        termRow.hide();

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ai_search_get_taxonomies',
                post_type: postType,
                _ajax_nonce: '<?php echo wp_create_nonce( 'ai_search_ajax' ); ?>'
            },
            success: function(response) {
                if (response.success && response.data) {
                    taxonomySelect.html('<option value=""><?php echo esc_js( __( '— All (no filter) —', 'ai-search' ) ); ?></option>');
                    $.each(response.data, function(slug, tax) {
                        taxonomySelect.append('<option value="' + slug + '">' + tax.label + '</option>');
                    });
                } else {
                    taxonomySelect.html('<option value=""><?php echo esc_js( __( '— All (no filter) —', 'ai-search' ) ); ?></option>');
                }
            },
            error: function() {
                taxonomySelect.html('<option value=""><?php echo esc_js( __( '— All (no filter) —', 'ai-search' ) ); ?></option>');
            }
        });
    }

    function loadTerms(taxonomy) {
        termSelect.html('<option value=""><?php echo esc_js( __( 'Loading...', 'ai-search' ) ); ?></option>');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ai_search_get_terms',
                taxonomy: taxonomy,
                _ajax_nonce: '<?php echo wp_create_nonce( 'ai_search_ajax' ); ?>'
            },
            success: function(response) {
                if (response.success && response.data) {
                    termSelect.html('<option value=""><?php echo esc_js( __( '— All terms —', 'ai-search' ) ); ?></option>');
                    $.each(response.data, function(index, term) {
                        termSelect.append('<option value="' + term.id + '">' + term.name + ' (' + term.count + ')</option>');
                    });
                } else {
                    termSelect.html('<option value=""><?php echo esc_js( __( '— No terms found —', 'ai-search' ) ); ?></option>');
                }
            },
            error: function() {
                termSelect.html('<option value=""><?php echo esc_js( __( '— Error loading terms —', 'ai-search' ) ); ?></option>');
            }
        });
    }

    // Load taxonomies for initial post type
    loadTaxonomies(cptSelect.val());
})(jQuery);
</script>
