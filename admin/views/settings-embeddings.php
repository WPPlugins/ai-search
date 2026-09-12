<?php
/**
 * Embeddings Settings Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( isset( $_GET['embeddings_generated'] ) ) {
    $report = get_transient( 'ai_search_generation_report' );
    delete_transient( 'ai_search_generation_report' );

    if ( ! is_array( $report ) ) {
        // Report expired (5 min) or page reloaded — nothing to show.
        echo '<div class="notice notice-info"><p>' . esc_html__( 'The generation report has expired. Run Generate Embeddings again to see results.', 'ai-search' ) . '</p></div>';
    } else {
        $ok_count     = count( $report['ok'] );
        $failed_count = count( $report['failed'] );

        if ( (int) $report['requested'] === 0 ) {
            echo '<div class="notice notice-info"><p>'
                . esc_html__( 'Nothing to do: every published item of the selected type already has an embedding. To regenerate, delete existing embeddings in the Cache & Clean tab first.', 'ai-search' )
                . '</p></div>';
        } else {
            $class = $failed_count === 0 ? 'notice-success' : ( $ok_count === 0 ? 'notice-error' : 'notice-warning' );
            echo '<div class="notice ' . esc_attr( $class ) . '"><p><strong>';
            printf(
                /* translators: 1: number generated, 2: number failed, 3: number requested */
                esc_html__( 'Embedding generation finished: %1$d generated, %2$d failed (of %3$d selected).', 'ai-search' ),
                (int) $ok_count,
                (int) $failed_count,
                (int) $report['requested']
            );
            echo '</strong>';
            if ( ! empty( $report['stopped'] ) ) {
                echo ' ' . esc_html__( 'Generation was stopped early because the provider returned an error that would repeat for every item. Fix the cause below and run again — items already generated are kept.', 'ai-search' );
            }
            echo '</p></div>';
        }

        if ( $failed_count > 0 ) {
            // Group failures by error code so one root cause reads as one line.
            $groups = [];
            foreach ( $report['failed'] as $f ) {
                $code = isset( $f['code'] ) ? (string) $f['code'] : 'unknown';
                if ( ! isset( $groups[ $code ] ) ) {
                    $groups[ $code ] = [ 'message' => (string) $f['message'], 'titles' => [] ];
                }
                $groups[ $code ]['titles'][] = (string) $f['title'];
            }
            echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Why items failed:', 'ai-search' ) . '</strong></p><ul class="ai-search-list">';
            foreach ( $groups as $code => $g ) {
                $titles  = array_slice( $g['titles'], 0, 5 );
                $more    = count( $g['titles'] ) - count( $titles );
                $summary = implode( ', ', $titles );
                if ( $more > 0 ) {
                    /* translators: %d: number of additional items */
                    $summary .= ' ' . sprintf( esc_html__( 'and %d more', 'ai-search' ), (int) $more );
                }
                echo '<li><code>' . esc_html( $code ) . '</code> — ' . esc_html( $g['message'] );
                echo '<br><span class="description">' . esc_html( $summary ) . '</span></li>';
            }
            echo '</ul>';
            echo '<p class="description">' . esc_html__( 'The same details are written to the PHP error log (wp-content/debug.log when WP_DEBUG_LOG is on).', 'ai-search' ) . '</p></div>';
        }

        if ( $ok_count > 0 ) {
            echo '<details class="ai-search-maxw"><summary>';
            /* translators: %d: number of items */
            printf( esc_html__( 'Show %d generated items', 'ai-search' ), (int) $ok_count );
            echo '</summary><ul class="ai-search-list">';
            foreach ( $report['ok'] as $title ) {
                echo '<li>' . esc_html( $title ) . '</li>';
            }
            echo '</ul></details>';
        }
    }
}
?>

<?php
// Index coverage: published items per searchable post type vs. items
// that already have an embedding (v1.29.0).
global $wpdb;
$ai_status_types = get_post_types( [ 'public' => true, 'exclude_from_search' => false ], 'objects' );
unset( $ai_status_types['attachment'] );
$ai_status_rows = $wpdb->get_results(
    "SELECT p.post_type,
            COUNT(*) AS total,
            SUM( CASE WHEN pm.post_id IS NULL THEN 0 ELSE 1 END ) AS indexed
     FROM {$wpdb->posts} p
     LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_ai_search_embedding'
     WHERE p.post_status = 'publish'
     GROUP BY p.post_type",
    OBJECT_K
);
$ai_status_pending = 0;

// v1.35.0: per-model breakdown per post type. Posts embedded before 1.35
// do not have the _ai_search_embedding_model sidecar - they show up in
// the "unknown" bucket and get resolved the moment the user regenerates.
$ai_model_rows = $wpdb->get_results(
    "SELECT p.post_type,
            COALESCE( mm.meta_value, '' ) AS model,
            COUNT(*) AS c
     FROM {$wpdb->posts} p
     INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_ai_search_embedding'
     LEFT  JOIN {$wpdb->postmeta} mm ON mm.post_id = p.ID AND mm.meta_key = '_ai_search_embedding_model'
     WHERE p.post_status = 'publish'
     GROUP BY p.post_type, model"
);
$ai_status_by_model = [];
foreach ( (array) $ai_model_rows as $r ) {
    $pt      = (string) $r->post_type;
    $model   = (string) $r->model;
    $bucket  = 'unknown';
    if ( 'text-embedding-3-large' === $model ) {
        $bucket = 'large';
    } elseif ( 'text-embedding-3-small' === $model ) {
        $bucket = 'small';
    }
    if ( ! isset( $ai_status_by_model[ $pt ] ) ) {
        $ai_status_by_model[ $pt ] = [ 'large' => 0, 'small' => 0, 'unknown' => 0 ];
    }
    $ai_status_by_model[ $pt ][ $bucket ] += (int) $r->c;
}
?>
<div class="ai-search-panel">
<h2><?php esc_html_e( 'Index status', 'ai-search' ); ?></h2>
<table class="widefat striped ai-search-maxw">
    <thead>
        <tr>
            <th><?php esc_html_e( 'Content type', 'ai-search' ); ?></th>
            <th><?php esc_html_e( 'Indexed', 'ai-search' ); ?></th>
            <th><?php esc_html_e( 'By model', 'ai-search' ); ?></th>
            <th><?php esc_html_e( 'Needs AI sync', 'ai-search' ); ?></th>
        </tr>
    </thead>
    <tbody>
    <?php
    $ai_status_unknown_total = 0;
    foreach ( $ai_status_types as $ai_status_type ) :
        $row     = isset( $ai_status_rows[ $ai_status_type->name ] ) ? $ai_status_rows[ $ai_status_type->name ] : null;
        $total   = $row ? (int) $row->total : 0;
        $indexed = $row ? (int) $row->indexed : 0;
        $missing = max( 0, $total - $indexed );
        $ai_status_pending += $missing;
        if ( 0 === $total ) {
            continue;
        }
        $models = isset( $ai_status_by_model[ $ai_status_type->name ] )
            ? $ai_status_by_model[ $ai_status_type->name ]
            : [ 'large' => 0, 'small' => 0, 'unknown' => 0 ];
        $ai_status_unknown_total += $models['unknown'];
        ?>
        <tr>
            <td><?php echo esc_html( $ai_status_type->labels->name ); ?></td>
            <td><?php
                /* translators: 1: indexed count, 2: total count */
                printf( esc_html__( '%1$s of %2$s', 'ai-search' ), esc_html( number_format_i18n( $indexed ) ), esc_html( number_format_i18n( $total ) ) );
            ?></td>
            <td><?php
                if ( 0 === $indexed ) {
                    echo '<span class="ai-search-muted">&mdash;</span>';
                } else {
                    $parts = [];
                    if ( $models['large'] > 0 ) {
                        $parts[] = '<strong>' . esc_html( number_format_i18n( $models['large'] ) ) . '</strong> ' . esc_html__( 'on large', 'ai-search' );
                    }
                    if ( $models['small'] > 0 ) {
                        $parts[] = '<strong>' . esc_html( number_format_i18n( $models['small'] ) ) . '</strong> ' . esc_html__( 'on small', 'ai-search' );
                    }
                    if ( $models['unknown'] > 0 ) {
                        $parts[] = '<span class="ai-search-muted">' . esc_html( number_format_i18n( $models['unknown'] ) ) . ' ' . esc_html__( 'unknown', 'ai-search' ) . '</span>';
                    }
                    echo wp_kses(
                        implode( ' &middot; ', $parts ),
                        [ 'strong' => [], 'span' => [ 'class' => true ] ]
                    );
                }
            ?></td>
            <td><?php
                if ( $missing > 0 ) {
                    echo '<strong>' . esc_html( number_format_i18n( $missing ) ) . '</strong>';
                } else {
                    echo '<span class="ai-search-muted">' . esc_html__( 'Up to date', 'ai-search' ) . '</span>';
                }
            ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php if ( $ai_status_unknown_total > 0 ) : ?>
    <p class="description"><?php
        printf(
            /* translators: %s: number of posts whose embedding was made before 1.35.0 */
            esc_html__( '%s posts were indexed before this version started recording the model. Regenerate them (see the checkbox below) to fill in the "By model" column.', 'ai-search' ),
            '<strong>' . esc_html( number_format_i18n( $ai_status_unknown_total ) ) . '</strong>'
        );
    ?></p>
<?php endif; ?>
<?php if ( $ai_status_pending > 0 ) : ?>
    <p class="description"><?php
        /* translators: %s: number of items without an embedding */
        printf( esc_html__( '%s published items are not searchable by AI yet. Generate their embeddings below - new content is indexed automatically when published.', 'ai-search' ), '<strong>' . esc_html( number_format_i18n( $ai_status_pending ) ) . '</strong>' );
    ?></p>
<?php else : ?>
    <p class="description"><?php esc_html_e( 'Everything is indexed. New content is indexed automatically when published.', 'ai-search' ); ?></p>
<?php endif; ?>
</div>

<div class="ai-search-panel">
<h2><?php esc_html_e( 'Post embeddings', 'ai-search' ); ?></h2>
<p><?php esc_html_e( 'Select a custom post type and optionally filter by taxonomy/category to generate embeddings for posts.', 'ai-search' ); ?></p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_generate_embeddings' ) ); ?>" id="ai-search-generate-form">
    <?php wp_nonce_field( 'ai_search_generate_embeddings' ); ?>

    <?php
    // v1.35.0: single form now handles both "index the missing ones" (default)
    // and "re-embed everything on the current model" (checkbox). The old
    // two-step ritual (Tools > clear, then Indexing > generate) is still
    // available for anyone who wants it, but this covers the common case
    // right after upgrading plans without leaving the tab.
    ?>
    <div class="ai-search-note" style="margin-bottom: 1rem;">
        <p style="margin: 0;">
            <label style="display: flex; gap: 0.5rem; align-items: flex-start; cursor: pointer;">
                <input type="checkbox" name="regenerate" value="1" style="margin-top: 3px;">
                <span>
                    <strong><?php esc_html_e( 'Regenerate posts that already have an embedding', 'ai-search' ); ?></strong><br>
                    <span style="color: #6c757d; font-size: 12px;">
                        <?php esc_html_e( 'Use this after upgrading your plan to re-embed existing content on the new model (Standard/Pro = text-embedding-3-large). Every post in the selected type and taxonomy will be re-embedded, replacing its previous vector.', 'ai-search' ); ?>
                    </span>
                </span>
            </label>
        </p>
    </div>

    <?php
    $form_id = 'ai-search-generate';
    $nonce_action = 'ai_search_generate_embeddings';
    $button_text = __( 'Generate Embeddings', 'ai-search' );
    $button_loading_text = __( 'Generating...', 'ai-search' );
    $show_limit = true;
    $button_class = 'button-primary';
    include plugin_dir_path( __FILE__ ) . 'components/cpt-taxonomy-selector.php';
    ?>
</form>
</div>
