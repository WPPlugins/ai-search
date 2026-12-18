<?php
/**
 * Weekly Insights email - plain-text template (v1.49.0).
 *
 * Flat list, ASCII only, line width ~70 chars for readability in clients
 * that strip HTML. Content mirrors the HTML template.
 *
 * @var array $data Payload from AI_Search_Insights_Mailer::build_payload().
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$summary = $data['summary'];

echo "AI Search - Weekly Summary\n";
echo str_repeat( '=', 40 ) . "\n";
printf( __( "Site: %s\n", 'ai-search' ), $data['site_name'] );
printf( __( "Window: last %d days\n\n", 'ai-search' ), (int) $data['window_days'] );

echo __( "This week\n", 'ai-search' );
echo str_repeat( '-', 40 ) . "\n";
printf( __( "Searches:      %s\n", 'ai-search' ), number_format_i18n( $summary['total'] ) );
printf( __( "Rescued by AI: %s\n", 'ai-search' ), number_format_i18n( $summary['rescued'] ) );
printf( __( "Zero results:  %s\n\n", 'ai-search' ), number_format_i18n( $summary['no_results'] ) );

if ( ! empty( $data['top_searches'] ) ) {
    echo __( "Top searches\n", 'ai-search' );
    echo str_repeat( '-', 40 ) . "\n";
    foreach ( $data['top_searches'] as $row ) {
        printf( "- %s (%s)\n", $row->query, number_format_i18n( (int) $row->hits ) );
    }
    echo "\n";
}

if ( ! empty( $data['top_missing'] ) ) {
    echo __( "Searches that returned nothing\n", 'ai-search' );
    echo str_repeat( '-', 40 ) . "\n";
    foreach ( $data['top_missing'] as $row ) {
        printf( "- %s (%s)\n", $row->query, number_format_i18n( (int) $row->hits ) );
    }
    echo "\n";
}

printf( __( "See the full report:\n%s\n\n", 'ai-search' ), $data['insights_url'] );

if ( ! empty( $data['is_free'] ) ) {
    echo str_repeat( '=', 40 ) . "\n";
    echo __( "Want better results?\n", 'ai-search' );
    echo __( "Standard adds Fast Search (cloud-hosted ranking), 10x the quota,\n", 'ai-search' );
    echo __( "the larger embedding model and priority email support.\n", 'ai-search' );
    echo __( "Try it free for 14 days:\n", 'ai-search' );
    echo $data['upgrade_url'] . "\n\n";
}

echo str_repeat( '-', 40 ) . "\n";
printf( __( "You're receiving this because you're the admin of %s.\n", 'ai-search' ), $data['site_url'] );
printf( __( "Unsubscribe: %s\n", 'ai-search' ), $data['unsub_url'] );
