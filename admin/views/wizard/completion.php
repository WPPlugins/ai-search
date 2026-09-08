<?php
/**
 * Setup Wizard - Completion Page
 *
 * Shown once, right after the last wizard step. Keep it terse: the user
 * has just clicked through five screens, they don't need a second grid
 * of "next steps". One congratulation, one honest note that indexing
 * may still be in progress on larger sites, one CTA into the tab that
 * lets them do more.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$indexing_url = admin_url( 'admin.php?page=ai-search&tab=indexing' );
?>

<div class="wrap ai-search-wizard-success">
    <h1>
        <img src="<?php echo esc_url( AI_SEARCH_URL . 'assets/icon.svg' ); ?>" style="width: 32px; height: 32px; vertical-align: middle; margin-right: 12px;">
        <?php esc_html_e( 'AI Search is ready!', 'ai-search' ); ?>
    </h1>

    <div class="notice notice-success" style="padding: 14px 18px;">
        <p style="margin: 0 0 8px 0; font-size: 14px;">
            <strong><?php esc_html_e( 'Setup complete — semantic search is live on your site.', 'ai-search' ); ?></strong>
        </p>
        <p style="margin: 0;">
            <?php esc_html_e( 'On larger sites not everything is indexed yet. Check the Indexing tab to see how many posts still need embeddings — you can generate the rest in batches from there.', 'ai-search' ); ?>
        </p>
    </div>

    <p style="margin-top: 24px;">
        <a href="<?php echo esc_url( $indexing_url ); ?>" class="button button-primary button-hero">
            <?php esc_html_e( 'Open the Indexing tab', 'ai-search' ); ?>
        </a>
    </p>

    <style>
        .ai-search-wizard-success { max-width: 720px; }
    </style>
</div>
