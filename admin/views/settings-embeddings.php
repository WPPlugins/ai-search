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
            echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Why items failed:', 'ai-search' ) . '</strong></p><ul style="list-style:disc;margin-left:20px;">';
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
            echo '<details style="margin:10px 0;"><summary>';
            /* translators: %d: number of items */
            printf( esc_html__( 'Show %d generated items', 'ai-search' ), (int) $ok_count );
            echo '</summary><ul style="list-style:disc;margin-left:20px;">';
            foreach ( $report['ok'] as $title ) {
                echo '<li>' . esc_html( $title ) . '</li>';
            }
            echo '</ul></details>';
        }
    }
}
?>

<h2><?php esc_html_e( 'Generate Embeddings for Selected CPT', 'ai-search' ); ?></h2>
<p><?php esc_html_e( 'Select a custom post type and optionally filter by taxonomy/category to generate embeddings for posts that do not yet have them.', 'ai-search' ); ?></p>
<p class="description" style="background: #fff8e1; border-left: 4px solid #ffb300; padding: 10px 12px; margin: 10px 0 20px;">
    <strong><?php esc_html_e( 'Note:', 'ai-search' ); ?></strong>
    <?php
    printf(
        /* translators: %s: link to Cache tab */
        esc_html__( 'This only generates embeddings for posts that don\'t have them yet. To regenerate existing embeddings, first delete them in the %s tab.', 'ai-search' ),
        '<a href="' . esc_url( admin_url( 'admin.php?page=ai-search&tab=cache' ) ) . '">' . esc_html__( 'Cache & Clean', 'ai-search' ) . '</a>'
    );
    ?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_generate_embeddings' ) ); ?>" id="ai-search-generate-form">
    <?php wp_nonce_field( 'ai_search_generate_embeddings' ); ?>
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
