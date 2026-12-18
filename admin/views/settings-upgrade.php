<?php
/**
 * Upgrade / Subscription tab view.
 *
 * Home for everything plan-related that used to live at the top of the
 * General tab. Moved out in 1.37.0 because a big "Activate a paid plan"
 * panel above every other setting made first-time visitors on the Free
 * plan wonder whether the plugin worked at all without upgrading. The
 * General tab now stays clean; this tab is where you go when you want
 * to talk about money.
 *
 * Contents:
 *   - "Activation successful" hero (one-shot, after a claim POST)
 *   - "Re-sync your content" reminder card (paid + pending regen)
 *   - Release-success / claim-error notices
 *   - Subscription panel:
 *       Free  → activation key input + pricing link
 *       Paid  → current plan, renewal date, manage/move buttons
 *
 * @since 1.37.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$claim_success = get_transient( 'ai_search_claim_success' );
if ( $claim_success && is_array( $claim_success ) ) {
    delete_transient( 'ai_search_claim_success' );
    $welcome_label = isset( $claim_success['plan_label'] ) && $claim_success['plan_label'] !== ''
        ? $claim_success['plan_label']
        : __( 'a paid plan', 'ai-search' );
    ?>
    <div class="ais-hero">
        <div class="ais-hero__bg" aria-hidden="true"></div>
        <div class="ais-hero__eyebrow"><?php esc_html_e( 'Activation successful', 'ai-search' ); ?></div>
        <h2 class="ais-hero__title"><?php
            /* translators: %s: plan name (Standard/Pro) */
            printf( esc_html__( 'Welcome to AI Search %s.', 'ai-search' ), esc_html( $welcome_label ) );
        ?></h2>
        <p class="ais-hero__lede">
            <?php esc_html_e( 'Your subscription is live. Two things just changed on this site:', 'ai-search' ); ?>
        </p>

        <div class="ais-hero__grid">
            <div class="ais-hero__card">
                <div class="ais-hero__card-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 20 L10 14 L14 18 L20 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M14 8 H20 V14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="ais-hero__card-title"><?php esc_html_e( 'A better model', 'ai-search' ); ?></div>
                <div class="ais-hero__card-body">
                    <?php esc_html_e( 'Your catalogue is now synced with text-embedding-3-large - twice the descriptive resolution, materially better on multilingual queries.', 'ai-search' ); ?>
                </div>
            </div>
            <div class="ais-hero__card">
                <div class="ais-hero__card-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 7 H20 M4 12 H20 M4 17 H14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="18" cy="17" r="4" stroke="currentColor" stroke-width="2"/>
                        <path d="M18 15 V17 L19.5 18.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="ais-hero__card-title"><?php esc_html_e( 'More capacity', 'ai-search' ); ?></div>
                <div class="ais-hero__card-body">
                    <?php esc_html_e( 'Your monthly embedding cap and daily throttle both went up. See the General tab for the new numbers.', 'ai-search' ); ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// Resolve the current plan once. Same pattern the General tab used
// before 1.37.0 — quota_info calls the AI Search Service (5-min cache).
$sub_service = new AI_Search_Service();
$sub_quota   = $sub_service->get_quota_info();
$sub_plan    = is_array( $sub_quota ) && isset( $sub_quota['plan'] )         ? $sub_quota['plan']         : null;
$sub_sub     = is_array( $sub_quota ) && isset( $sub_quota['subscription'] ) ? $sub_quota['subscription'] : null;
$plan_key    = is_array( $sub_plan ) && isset( $sub_plan['key'] )   ? (string) $sub_plan['key']   : 'free';
$plan_label  = is_array( $sub_plan ) && isset( $sub_plan['label'] ) ? (string) $sub_plan['label'] : ucfirst( $plan_key );
$is_paid     = ( 'free' !== $plan_key ) && is_array( $sub_sub );

// Auto-dismiss the reindex reminder once every indexed post is on the
// paid model. Same guard as before; cheap indexed COUNT(*).
if ( $is_paid && get_option( 'ai_search_upgrade_pending_reindex', false ) ) {
    global $wpdb;
    $ais_needs_regen = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
         LEFT JOIN {$wpdb->postmeta} mm
           ON mm.post_id = pm.post_id
          AND mm.meta_key = '_ai_search_embedding_model'
         WHERE pm.meta_key = '_ai_search_embedding'
           AND ( mm.meta_value IS NULL OR mm.meta_value != 'text-embedding-3-large' )"
    );
    if ( 0 === $ais_needs_regen ) {
        delete_option( 'ai_search_upgrade_pending_reindex' );
    }
}

if ( $is_paid && get_option( 'ai_search_upgrade_pending_reindex', false ) ) : ?>
    <div class="ais-reindex-card">
        <div class="ais-reindex-card__icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 1 1-3-6.7"/>
                <polyline points="21 3 21 9 15 9"/>
            </svg>
        </div>
        <div class="ais-reindex-card__body">
            <h3 class="ais-reindex-card__title"><?php esc_html_e( 'One last step: re-sync your content with AI', 'ai-search' ); ?></h3>
            <p>
                <?php esc_html_e( 'Content you synced on the Free plan was fingerprinted with a smaller model. Re-sync now so every item benefits from the bigger, more precise one you just upgraded to.', 'ai-search' ); ?>
            </p>
            <p class="ais-reindex-card__meta">
                <?php esc_html_e( 'It runs in the background and does not disrupt live search. Larger catalogues can take a few minutes.', 'ai-search' ); ?>
            </p>
            <p class="ais-reindex-card__actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&tab=indexing' ) ); ?>" class="button button-primary ais-reindex-card__cta">
                    <?php esc_html_e( 'Sync content with AI', 'ai-search' ); ?>
                </a>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ai_search_dismiss_reindex_notice' ), 'ai_search_dismiss_reindex_notice' ) ); ?>"
                   class="ais-reindex-card__dismiss"><?php esc_html_e( 'Remind me later', 'ai-search' ); ?></a>
            </p>
        </div>
    </div>
<?php endif; ?>

<?php
$release_success = get_transient( 'ai_search_release_success' );
if ( $release_success ) {
    delete_transient( 'ai_search_release_success' );
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'This site is back on the Free plan. Paste the same activation key on another WordPress install to use it there.', 'ai-search' ) . '</p></div>';
}
$claim_error = get_transient( 'ai_search_claim_error' );
if ( $claim_error && is_array( $claim_error ) ) {
    delete_transient( 'ai_search_claim_error' );
    echo '<div class="notice notice-error is-dismissible"><p><strong>' . esc_html__( 'Activation failed.', 'ai-search' ) . '</strong> ' . esc_html( $claim_error['message'] ) . '</p></div>';
}
?>

<div class="ai-search-panel ai-search-panel--highlight">
    <?php if ( $is_paid ) :
        $status_key   = isset( $sub_sub['status'] ) ? (string) $sub_sub['status'] : '';
        $cycle_key    = isset( $sub_sub['billing_cycle'] ) ? (string) $sub_sub['billing_cycle'] : 'monthly';
        $period_end   = isset( $sub_sub['current_period_end'] ) ? (string) $sub_sub['current_period_end'] : '';
        $will_cancel  = ! empty( $sub_sub['cancel_at_period_end'] );
        $period_ts    = $period_end ? strtotime( $period_end ) : 0;
        $period_human = $period_ts ? date_i18n( get_option( 'date_format' ), $period_ts ) : '';

        $cycle_labels = [
            'monthly' => __( 'monthly', 'ai-search' ),
            'annual'  => __( 'annual', 'ai-search' ),
        ];
    ?>
        <h2><?php
            printf(
                /* translators: %s: plan name (Standard/Pro) */
                esc_html__( 'You are on the %s plan.', 'ai-search' ),
                esc_html( $plan_label )
            );
        ?></h2>
        <p>
            <?php if ( 'trialing' === $status_key && $period_human ) :
                printf(
                    /* translators: %s: end of trial */
                    esc_html__( 'Free trial - your card is charged on %s unless you cancel before then.', 'ai-search' ),
                    '<strong>' . esc_html( $period_human ) . '</strong>'
                );
            elseif ( $will_cancel && $period_human ) :
                printf(
                    /* translators: %s: end of billing period */
                    esc_html__( 'Cancelling - active until %s, then this site drops back to the Free plan.', 'ai-search' ),
                    '<strong>' . esc_html( $period_human ) . '</strong>'
                );
            elseif ( 'past_due' === $status_key ) :
                esc_html_e( 'Payment failed on the last charge. Update your card in the billing portal to keep the plan active.', 'ai-search' );
            elseif ( $period_human ) :
                printf(
                    /* translators: 1: 'monthly' or 'annual', 2: next renewal date */
                    esc_html__( 'Renews %1$s on %2$s.', 'ai-search' ),
                    esc_html( isset( $cycle_labels[ $cycle_key ] ) ? $cycle_labels[ $cycle_key ] : $cycle_key ),
                    '<strong>' . esc_html( $period_human ) . '</strong>'
                );
            endif; ?>
        </p>
        <p>
            <a href="https://wp-search.ai/account/?utm_source=wp-admin&amp;utm_medium=upgrade-tab&amp;utm_content=manage-subscription" target="_blank" rel="noopener" class="button button-primary"><?php esc_html_e( 'Manage subscription', 'ai-search' ); ?></a>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ai_search_release_slot' ), 'ai_search_release_slot' ) ); ?>"
               class="button button-secondary"
               onclick="return confirm('<?php echo esc_js( __( 'Move your AI Search subscription to a different site? This site drops back to the Free plan, and the activation key becomes available for another WordPress install.', 'ai-search' ) ); ?>');">
                <?php esc_html_e( 'Move to another site', 'ai-search' ); ?>
            </a>
        </p>
    <?php else : ?>
        <h2><?php esc_html_e( 'Upgrade to Standard or Pro', 'ai-search' ); ?></h2>
        <p><?php esc_html_e( 'AI Search works fully on the Free plan. Upgrade only when you outgrow the monthly quota, or when you want the larger, more precise embedding model that Standard and Pro run on.', 'ai-search' ); ?></p>
        <p class="description" style="margin-top:12px">
            <?php
            /* translators: 1: link opening, 2: link close */
            printf(
                esc_html__( '%1$sSee plans and pricing at wp-search.ai%2$s.', 'ai-search' ),
                '<a href="https://wp-search.ai/pricing/?utm_source=wp-admin&amp;utm_medium=upgrade-tab&amp;utm_content=pricing-link" target="_blank" rel="noopener">',
                '</a>'
            );
            ?>
        </p>

        <hr style="margin: 24px 0; border: none; border-top: 1px solid #ddd;">

        <h3 style="margin: 0 0 8px;"><?php esc_html_e( 'Have an activation key?', 'ai-search' ); ?></h3>
        <p><?php esc_html_e( 'The email you receive after checkout contains a 36-character activation key. Paste it here to attach your paid plan to this site.', 'ai-search' ); ?></p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
            <?php wp_nonce_field( 'ai_search_claim_subscription' ); ?>
            <input type="hidden" name="action" value="ai_search_claim_subscription" />
            <input type="text"
                   name="ai_search_claim_key"
                   placeholder="00000000-0000-0000-0000-000000000000"
                   pattern="[0-9a-fA-F-]{36}"
                   maxlength="36"
                   required
                   spellcheck="false"
                   autocomplete="off"
                   style="font-family:ui-monospace,Menlo,Consolas,monospace;width:340px;letter-spacing:0.02em" />
            <button type="submit" class="button button-primary"><?php esc_html_e( 'Activate', 'ai-search' ); ?></button>
        </form>
    <?php endif; ?>
</div>
