<?php
/**
 * Setup Wizard - Completion Page
 *
 * Shown once, right after the sync loop finishes. Confirms indexing is
 * live and points at the Test Search tab so the user can immediately
 * try a query and feel the plugin doing its job.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$test_url     = admin_url( 'admin.php?page=ai-search&tab=test' );
$indexing_url = admin_url( 'admin.php?page=ai-search&tab=indexing' );
?>

<div class="wrap ai-search-wizard-success">
    <h1>
        <img src="<?php echo esc_url( AI_SEARCH_URL . 'assets/icon.svg' ); ?>" style="width: 32px; height: 32px; vertical-align: middle; margin-right: 12px;">
        <?php esc_html_e( 'AI Search is ready!', 'ai-search' ); ?>
    </h1>

    <div class="notice notice-success" style="padding: 14px 18px;">
        <p style="margin: 0 0 8px 0; font-size: 14px;">
            <strong><?php esc_html_e( 'Done — semantic search is live on your site.', 'ai-search' ); ?></strong>
        </p>
        <p style="margin: 0;">
            <?php esc_html_e( 'New and updated content will sync automatically from here. If anything is still pending (very large catalogues), the Sync with AI tab picks up where the sync left off.', 'ai-search' ); ?>
        </p>
    </div>

    <p style="margin-top: 24px;">
        <a href="<?php echo esc_url( $test_url ); ?>" class="button button-primary button-hero">
            <?php esc_html_e( 'Test your search now', 'ai-search' ); ?>
        </a>
        <a href="<?php echo esc_url( $indexing_url ); ?>" style="margin-left: 12px; font-size: 13px; color: #555;">
            <?php esc_html_e( 'See what\'s still pending →', 'ai-search' ); ?>
        </a>
    </p>

    <style>
        .ai-search-wizard-success { max-width: 720px; }
    </style>
</div>
