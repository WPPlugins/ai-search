<?php
/**
 * Term Embeddings Settings Tab View (v1.26.0)
 *
 * Lets the admin: toggle the feature, opt out of specific taxonomies,
 * and bulk-generate embeddings for terms that don't have one yet.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle settings save (master toggle + opt-out list).
if ( isset( $_POST['ai_search_save_term_settings'] ) ) {
    check_admin_referer( 'ai_search_save_term_settings' );

    $enabled = isset( $_POST['ai_search_term_embeddings_enabled'] )
        && '1' === $_POST['ai_search_term_embeddings_enabled'];
    update_option( 'ai_search_term_embeddings_enabled', $enabled );

    $disabled = isset( $_POST['ai_search_disabled_taxonomies'] ) && is_array( $_POST['ai_search_disabled_taxonomies'] )
        ? array_map( 'sanitize_key', $_POST['ai_search_disabled_taxonomies'] )
        : [];
    update_option( 'ai_search_disabled_taxonomies', $disabled );

    echo '<div class="updated"><p>' . esc_html__( 'Term embedding settings saved.', 'ai-search' ) . '</p></div>';
}

// Confirmation message after bulk regenerate.
if ( isset( $_GET['term_embeddings_generated'] ) ) {
    echo '<div class="updated"><p>' . esc_html__( 'Embeddings generated for selected terms.', 'ai-search' ) . '</p></div>';
    $processed = get_transient( 'ai_search_processed_term_names' );
    if ( $processed && is_array( $processed ) ) {
        echo '<div class="updated"><p>' . esc_html__( 'Processed terms:', 'ai-search' ) . '</p><ul>';
        foreach ( $processed as $name ) {
            echo '<li>' . esc_html( $name ) . '</li>';
        }
        echo '</ul></div>';
        delete_transient( 'ai_search_processed_term_names' );
    }
}

$enabled            = (bool) get_option( 'ai_search_term_embeddings_enabled', class_exists( 'WooCommerce' ) );
$disabled_taxonomies = (array) get_option( 'ai_search_disabled_taxonomies', [] );

// Discover eligible taxonomies: public ones attached to public post types.
$eligible_taxonomies = [];
foreach ( get_taxonomies( [ 'public' => true ], 'objects' ) as $tax ) {
    if ( $tax->name === 'post_format' ) {
        continue; // not useful for semantic search
    }
    $term_count = wp_count_terms( [ 'taxonomy' => $tax->name, 'hide_empty' => false ] );
    if ( is_wp_error( $term_count ) ) {
        $term_count = 0;
    }
    $eligible_taxonomies[ $tax->name ] = [
        'label' => $tax->labels->name,
        'slug'  => $tax->name,
        'count' => (int) $term_count,
    ];
}

// Compute status numbers.
$total_terms     = 0;
$indexed_terms   = 0;
foreach ( $eligible_taxonomies as $slug => $info ) {
    if ( in_array( $slug, $disabled_taxonomies, true ) ) {
        continue;
    }
    $total_terms += $info['count'];
}
global $wpdb;
$indexed_terms = (int) $wpdb->get_var( $wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->termmeta} WHERE meta_key = %s",
    '_ai_search_term_embedding'
) );
$pct = $total_terms > 0 ? round( ( $indexed_terms / $total_terms ) * 100 ) : 0;
?>

<h2><?php esc_html_e( 'Term Embeddings', 'ai-search' ); ?></h2>

<p style="max-width: 760px;">
    <?php esc_html_e( 'In addition to embedding each post, AI Search can generate a separate embedding for every taxonomy term (category, tag, attribute). At search time, each post gets an additive boost based on its best-matching term — so a shopper searching "trainers" surfaces products tagged "Sneakers" even when no description mentions trainers.', 'ai-search' ); ?>
</p>

<!-- Status box -->
<div style="background: #f0f6fc; border-left: 4px solid #2271b1; padding: 12px 16px; margin: 20px 0; max-width: 760px;">
    <strong style="color: #2271b1;">
        <?php
        printf(
            /* translators: 1: number of indexed terms, 2: total eligible terms, 3: percentage */
            esc_html__( '%1$d of %2$d terms have embeddings (%3$d%%).', 'ai-search' ),
            $indexed_terms,
            $total_terms,
            $pct
        );
        ?>
    </strong>
    <?php if ( $total_terms > 0 && $indexed_terms < $total_terms ) : ?>
        <p style="margin: 6px 0 0;">
            <?php esc_html_e( 'Use the "Generate Term Embeddings" button below to fill the gap. Each missing term consumes one embedding from your quota.', 'ai-search' ); ?>
        </p>
    <?php elseif ( $total_terms === 0 ) : ?>
        <p style="margin: 6px 0 0;">
            <?php esc_html_e( 'No eligible taxonomies are enabled.', 'ai-search' ); ?>
        </p>
    <?php endif; ?>
</div>

<!-- Settings form (toggle + opt-out) -->
<form method="post" action="">
    <?php wp_nonce_field( 'ai_search_save_term_settings' ); ?>
    <input type="hidden" name="ai_search_save_term_settings" value="1" />

    <h3><?php esc_html_e( 'Enable Term Embeddings', 'ai-search' ); ?></h3>
    <label style="font-weight: 600;">
        <input type="checkbox"
               name="ai_search_term_embeddings_enabled"
               value="1"
               <?php checked( $enabled ); ?> />
        <?php esc_html_e( 'Index taxonomy terms separately and boost results that match them.', 'ai-search' ); ?>
    </label>
    <p class="description" style="margin-left: 26px;">
        <?php esc_html_e( 'Default ON for WooCommerce stores. The boost strength is controlled by the slider on the Search Configuration tab.', 'ai-search' ); ?>
    </p>

    <h3 style="margin-top: 32px;"><?php esc_html_e( 'Eligible Taxonomies', 'ai-search' ); ?></h3>
    <p class="description">
        <?php esc_html_e( 'Uncheck a taxonomy to skip generating embeddings for its terms (useful for huge or low-value taxonomies).', 'ai-search' ); ?>
    </p>

    <?php if ( empty( $eligible_taxonomies ) ) : ?>
        <p><em><?php esc_html_e( 'No public taxonomies found on this site.', 'ai-search' ); ?></em></p>
    <?php else : ?>
        <table class="widefat striped" style="max-width: 760px;">
            <thead>
                <tr>
                    <th style="width: 50px;"><?php esc_html_e( 'Use', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Taxonomy', 'ai-search' ); ?></th>
                    <th><?php esc_html_e( 'Slug', 'ai-search' ); ?></th>
                    <th style="text-align: right;"><?php esc_html_e( 'Terms', 'ai-search' ); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( $eligible_taxonomies as $slug => $info ) :
                $checked = ! in_array( $slug, $disabled_taxonomies, true );
                ?>
                <tr>
                    <td>
                        <input type="checkbox"
                               name="ai_search_enabled_taxonomies[]"
                               value="<?php echo esc_attr( $slug ); ?>"
                               <?php checked( $checked ); ?>
                               onchange="aiSearchToggleDisabledTax(this, '<?php echo esc_js( $slug ); ?>')" />
                    </td>
                    <td><?php echo esc_html( $info['label'] ); ?></td>
                    <td><code><?php echo esc_html( $info['slug'] ); ?></code></td>
                    <td style="text-align: right;"><?php echo (int) $info['count']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Hidden inputs mirror unchecked taxonomies so the form posts an
             accurate "disabled" list even when boxes are unticked. JS keeps
             them in sync. -->
        <div id="ai-search-disabled-tax-mirror">
            <?php foreach ( $disabled_taxonomies as $slug ) : ?>
                <input type="hidden"
                       name="ai_search_disabled_taxonomies[]"
                       value="<?php echo esc_attr( $slug ); ?>"
                       data-slug="<?php echo esc_attr( $slug ); ?>" />
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p style="margin-top: 20px;">
        <button type="submit" class="button button-primary">
            <?php esc_html_e( 'Save Term Embedding Settings', 'ai-search' ); ?>
        </button>
    </p>
</form>

<!-- Bulk regenerate -->
<hr style="margin: 40px 0;" />

<h2><?php esc_html_e( 'Generate Term Embeddings', 'ai-search' ); ?></h2>
<p>
    <?php esc_html_e( 'Generates an embedding for each term that does not have one yet. Run this once after enabling the feature, and again whenever you add a lot of new terms at once.', 'ai-search' ); ?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_generate_term_embeddings' ) ); ?>">
    <?php wp_nonce_field( 'ai_search_generate_term_embeddings' ); ?>

    <table class="form-table">
        <tr>
            <th scope="row"><label for="ai-search-term-taxonomy"><?php esc_html_e( 'Taxonomy', 'ai-search' ); ?></label></th>
            <td>
                <select id="ai-search-term-taxonomy" name="taxonomy">
                    <option value=""><?php esc_html_e( '— All enabled taxonomies —', 'ai-search' ); ?></option>
                    <?php foreach ( $eligible_taxonomies as $slug => $info ) :
                        if ( in_array( $slug, $disabled_taxonomies, true ) ) {
                            continue;
                        }
                        ?>
                        <option value="<?php echo esc_attr( $slug ); ?>">
                            <?php echo esc_html( $info['label'] ); ?> (<?php echo (int) $info['count']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="ai-search-term-limit"><?php esc_html_e( 'Limit', 'ai-search' ); ?></label></th>
            <td>
                <input type="number" id="ai-search-term-limit" name="limit" value="100" min="1" max="1000" />
                <p class="description">
                    <?php esc_html_e( 'Maximum terms to process in this run. Lower this if you hit timeouts.', 'ai-search' ); ?>
                </p>
            </td>
        </tr>
    </table>

    <p>
        <button type="submit" class="button button-primary">
            <?php esc_html_e( 'Generate Term Embeddings', 'ai-search' ); ?>
        </button>
    </p>
</form>

<script>
function aiSearchToggleDisabledTax(cb, slug) {
    var mirror = document.getElementById('ai-search-disabled-tax-mirror');
    if (!mirror) return;

    if (cb.checked) {
        // Taxonomy is enabled → remove from disabled list.
        var existing = mirror.querySelector('input[data-slug="' + slug + '"]');
        if (existing) existing.remove();
    } else {
        // Taxonomy is disabled → ensure it's in the hidden list.
        var existing = mirror.querySelector('input[data-slug="' + slug + '"]');
        if (!existing) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ai_search_disabled_taxonomies[]';
            input.value = slug;
            input.setAttribute('data-slug', slug);
            mirror.appendChild(input);
        }
    }
}
</script>
