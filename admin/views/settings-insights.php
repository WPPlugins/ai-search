<?php
/**
 * Insights Tab View (v1.31.0)
 *
 * Shows what shoppers searched for and which products the AI tier
 * surfaced for them. Only searches where AI added results the exact and
 * keyword tiers had missed are recorded, so this list is a log of the
 * plugin actually earning its keep.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;

$ai_log_table = AI_Search::log_table();

// Handle settings + clear actions (inline POST, same pattern as the
// term-embeddings tab).
if ( isset( $_POST['ai_search_save_insights'] ) ) {
    check_admin_referer( 'ai_search_save_insights' );

    update_option( 'ai_search_logging_enabled', isset( $_POST['ai_search_logging_enabled'] ) && '1' === $_POST['ai_search_logging_enabled'] );

    $retention = isset( $_POST['ai_search_log_retention_days'] ) ? (int) $_POST['ai_search_log_retention_days'] : 90;
    update_option( 'ai_search_log_retention_days', max( 1, min( 365, $retention ) ) );

    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Insights settings saved.', 'ai-search' ) . '</p></div>';
}

if ( isset( $_POST['ai_search_clear_logs'] ) ) {
    check_admin_referer( 'ai_search_clear_logs' );
    $wpdb->query( "TRUNCATE TABLE {$ai_log_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Search log cleared.', 'ai-search' ) . '</p></div>';
}

$logging_enabled = (bool) get_option( 'ai_search_logging_enabled', true );
$retention_days  = (int) get_option( 'ai_search_log_retention_days', 90 );

// Does the table exist yet? (Sites that updated rather than activated get
// it on the next load; be graceful in the meantime.)
$table_ready = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $ai_log_table ) ) === $ai_log_table );

if ( ! $table_ready ) {
    echo '<div class="notice notice-warning"><p>' . esc_html__( 'The search log is being set up. Reload this page in a moment.', 'ai-search' ) . '</p></div>';
    return;
}

$total_logged = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$ai_log_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
?>

<div class="ai-search-panel">
    <h2><?php esc_html_e( 'What AI Search is finding', 'ai-search' ); ?></h2>
    <p class="description">
        <?php esc_html_e( 'These are searches where the AI found products that exact and keyword matching had missed - in other words, searches the plugin rescued. Nothing personal is recorded: no IP addresses, no user accounts, just the query and what it returned.', 'ai-search' ); ?>
    </p>

    <?php if ( 0 === $total_logged ) : ?>
        <p><?php
            echo $logging_enabled
                ? esc_html__( 'No searches recorded yet. Once visitors search your site and the AI surfaces something new, it will show up here.', 'ai-search' )
                : esc_html__( 'Logging is currently switched off. Enable it below to start collecting searches.', 'ai-search' );
        ?></p>
    <?php else : ?>
        <p><?php
            /* translators: %s: number of recorded searches */
            printf( esc_html__( '%s searches recorded.', 'ai-search' ), '<strong>' . esc_html( number_format_i18n( $total_logged ) ) . '</strong>' );
        ?></p>
    <?php endif; ?>
</div>

<?php if ( $total_logged > 0 ) : ?>

<?php
$top_searches = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    "SELECT query, COUNT(*) AS hits, ROUND( AVG( results_total ) ) AS avg_results, MAX( created_at ) AS last_seen
     FROM {$ai_log_table}
     GROUP BY query
     ORDER BY hits DESC, last_seen DESC
     LIMIT 20"
);
?>
<div class="ai-search-panel">
    <h2><?php esc_html_e( 'Top searches', 'ai-search' ); ?></h2>
    <table class="widefat striped ai-search-maxw">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Search', 'ai-search' ); ?></th>
                <th><?php esc_html_e( 'Times', 'ai-search' ); ?></th>
                <th><?php esc_html_e( 'Avg. results', 'ai-search' ); ?></th>
                <th><?php esc_html_e( 'Last seen', 'ai-search' ); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( $top_searches as $row ) : ?>
            <tr>
                <td><strong><?php echo esc_html( $row->query ); ?></strong></td>
                <td><?php echo esc_html( number_format_i18n( $row->hits ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( (int) $row->avg_results ) ); ?></td>
                <td><?php
                    /* translators: %s: human-readable time difference, e.g. "2 hours" */
                    printf( esc_html__( '%s ago', 'ai-search' ), esc_html( human_time_diff( strtotime( $row->last_seen ), current_time( 'timestamp' ) ) ) );
                ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$recent = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    "SELECT query, results_total, tier_exact, tier_lexical, tier_ai, top_ids, created_at
     FROM {$ai_log_table}
     ORDER BY id DESC
     LIMIT 25"
);

// Resolve every referenced post in one query rather than per row.
$all_ids = [];
foreach ( $recent as $row ) {
    $all_ids = array_merge( $all_ids, AI_Search::parse_top_ids( $row->top_ids ) );
}
$titles = [];
if ( ! empty( $all_ids ) ) {
    foreach ( get_posts( [
        'post_type'        => 'any',
        'post__in'         => array_unique( $all_ids ),
        'posts_per_page'   => -1,
        'suppress_filters' => true,
    ] ) as $post ) {
        $titles[ $post->ID ] = $post->post_title;
    }
}
?>
<div class="ai-search-panel">
    <h2><?php esc_html_e( 'Recent searches', 'ai-search' ); ?></h2>
    <table class="widefat striped">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Search', 'ai-search' ); ?></th>
                <th><?php esc_html_e( 'What they saw', 'ai-search' ); ?></th>
                <th><?php esc_html_e( 'Tiers', 'ai-search' ); ?></th>
                <th><?php esc_html_e( 'When', 'ai-search' ); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( $recent as $row ) : ?>
            <tr>
                <td><strong><?php echo esc_html( $row->query ); ?></strong></td>
                <td>
                    <?php
                    $shown = [];
                    foreach ( AI_Search::parse_top_ids( $row->top_ids ) as $pid ) {
                        if ( isset( $titles[ $pid ] ) ) {
                            $shown[] = '<a href="' . esc_url( get_edit_post_link( $pid ) ) . '">' . esc_html( $titles[ $pid ] ) . '</a>';
                        } else {
                            $shown[] = '<span class="ai-search-muted">' . esc_html__( '(removed)', 'ai-search' ) . '</span>';
                        }
                    }
                    echo $shown ? wp_kses_post( implode( ', ', $shown ) ) : '<span class="ai-search-muted">&mdash;</span>';
                    ?>
                </td>
                <td class="ai-search-muted">
                    <?php
                    $parts = [];
                    if ( $row->tier_exact ) {
                        /* translators: %d: number of exact matches */
                        $parts[] = sprintf( esc_html__( '%d exact', 'ai-search' ), (int) $row->tier_exact );
                    }
                    if ( $row->tier_lexical ) {
                        /* translators: %d: number of keyword matches */
                        $parts[] = sprintf( esc_html__( '%d keyword', 'ai-search' ), (int) $row->tier_lexical );
                    }
                    if ( $row->tier_ai ) {
                        /* translators: %d: number of AI matches */
                        $parts[] = sprintf( esc_html__( '%d AI', 'ai-search' ), (int) $row->tier_ai );
                    }
                    echo esc_html( implode( ' · ', $parts ) );
                    ?>
                </td>
                <td class="ai-search-muted"><?php
                    /* translators: %s: human-readable time difference */
                    printf( esc_html__( '%s ago', 'ai-search' ), esc_html( human_time_diff( strtotime( $row->created_at ), current_time( 'timestamp' ) ) ) );
                ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php endif; ?>

<div class="ai-search-panel">
    <h2><?php esc_html_e( 'Logging', 'ai-search' ); ?></h2>

    <form method="post" action="">
        <?php wp_nonce_field( 'ai_search_save_insights' ); ?>
        <input type="hidden" name="ai_search_save_insights" value="1" />

        <p>
            <label>
                <input type="checkbox" name="ai_search_logging_enabled" value="1" <?php checked( $logging_enabled ); ?> />
                <?php esc_html_e( 'Record searches where AI Search adds results', 'ai-search' ); ?>
            </label>
        </p>

        <p>
            <label for="ai_search_log_retention_days"><?php esc_html_e( 'Keep records for', 'ai-search' ); ?></label>
            <select id="ai_search_log_retention_days" name="ai_search_log_retention_days">
                <?php foreach ( [ 30, 90, 180, 365 ] as $days ) : ?>
                    <option value="<?php echo esc_attr( $days ); ?>" <?php selected( $retention_days, $days ); ?>>
                        <?php
                        /* translators: %d: number of days */
                        printf( esc_html__( '%d days', 'ai-search' ), $days );
                        ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="description"><?php esc_html_e( 'Older records are deleted automatically once a day.', 'ai-search' ); ?></span>
        </p>

        <p class="submit">
            <input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'ai-search' ); ?>" />
        </p>
    </form>

    <?php if ( $total_logged > 0 ) : ?>
    <form method="post" action="" onsubmit="return confirm('<?php echo esc_js( __( 'Delete every recorded search? This cannot be undone.', 'ai-search' ) ); ?>');">
        <?php wp_nonce_field( 'ai_search_clear_logs' ); ?>
        <input type="hidden" name="ai_search_clear_logs" value="1" />
        <input type="submit" class="button" value="<?php esc_attr_e( 'Clear search log', 'ai-search' ); ?>" />
    </form>
    <?php endif; ?>
</div>
