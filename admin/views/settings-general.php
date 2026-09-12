<?php
/**
 * General Settings Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Get current settings
$provider = get_option( 'ai_search_provider', 'ai_service' );
$api_key = get_option( 'ai_search_api_key', '' );
$service_token = get_option( 'ai_search_service_token', '' );
$badge_public = get_option( 'ai_search_badge_public', false );
$openai_model = get_option( 'ai_search_openai_model', 'text-embedding-3-small' );

// Handle token recovery messages. Render before the validation notice so
// when both query params are present (success path triggers an automatic
// re-validation) the recovery banner sits above the live "Connection
// successful" details.
if ( isset( $_GET['token_recovery'] ) ) {
    $recovery_status = sanitize_text_field( $_GET['token_recovery'] );
    if ( $recovery_status === 'success' ) {
        echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Token recovered!', 'ai-search' ) . '</strong> ' . esc_html__( 'A fresh API token was issued for this site. Your existing usage limits and quotas were preserved.', 'ai-search' ) . '</p></div>';
    } elseif ( $recovery_status === 'failed' ) {
        echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Token recovery failed.', 'ai-search' ) . '</strong> ' . esc_html__( 'Could not issue a new token. Please try again in a few minutes or contact support.', 'ai-search' ) . '</p></div>';
    }
}

// Handle connection check messages
if ( isset( $_GET['token_validation'] ) ) {
    $validation_status = sanitize_text_field( $_GET['token_validation'] );

    if ( $validation_status === 'success' ) {
        $validation_data = get_transient( 'ai_search_validation_data' );
        if ( $validation_data ) {
            echo '<div class="notice notice-success"><p><strong>' . esc_html__( 'Connection successful!', 'ai-search' ) . '</strong> ' . esc_html__( 'AI Search Service is working correctly.', 'ai-search' ) . '</p>';
            if ( isset( $validation_data['client'] ) ) {
                $client = $validation_data['client'];
                $used_total = intval( $client['used_total'] ?? 0 );
                $total_limit = intval( $client['total_limit'] ?? 10000 );
                $remaining = $total_limit - $used_total;
                echo '<p>' . sprintf( esc_html__( 'Embeddings used: %1$s / %2$s (%3$s remaining)', 'ai-search' ), '<strong>' . esc_html( number_format( $used_total ) ) . '</strong>', esc_html( number_format( $total_limit ) ), esc_html( number_format( $remaining ) ) ) . '</p>';
            }
            echo '</div>';
            delete_transient( 'ai_search_validation_data' );
        }
    } elseif ( $validation_status === 'invalid' ) {
        $error_data = get_transient( 'ai_search_validation_error' );
        echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Connection failed!', 'ai-search' ) . '</strong></p>';
        if ( $error_data && isset( $error_data['details'] ) ) {
            echo '<p>' . esc_html( $error_data['details'] ) . '</p>';
        }

        // The service returns error: "Invalid token" specifically when the
        // token isn't found in its DB (vs. "Origin mismatch" which has its
        // own dedicated reconnect flow). Offer one-click recovery only for
        // that case so we don't show a misleading button for other errors.
        $is_invalid_token = $error_data && isset( $error_data['error'] ) && $error_data['error'] === 'Invalid token';
        if ( $is_invalid_token ) {
            $recover_url = wp_nonce_url(
                admin_url( 'admin-post.php?action=ai_search_recover_token' ),
                'ai_search_recover_token'
            );
            echo '<p>' . esc_html__( 'Your token is no longer recognized by the service. You can reconnect by issuing a fresh token — your usage limits and quotas will be preserved.', 'ai-search' ) . '</p>';
            echo '<p><a href="' . esc_url( $recover_url ) . '" class="button button-primary">' . esc_html__( 'Reconnect with new token', 'ai-search' ) . '</a></p>';
        }

        echo '</div>';
        delete_transient( 'ai_search_validation_error' );
    } elseif ( $validation_status === 'error' ) {
        echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Connection failed!', 'ai-search' ) . '</strong> ' . esc_html__( 'Unable to reach AI Search Service. Please try again later.', 'ai-search' ) . '</p></div>';
    } elseif ( $validation_status === 'no_token' ) {
        echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Not registered.', 'ai-search' ) . '</strong> ' . esc_html__( 'Please save your settings to register with the AI Search Service.', 'ai-search' ) . '</p></div>';
    }
}

// Handle form submission.
//
// Guard the save handler with a form-specific marker (ai_search_general_form).
// The setup wizard's step 2 (provider), step 4 (generate) and step 5 (final)
// forms all carry `provider` and `api_key` as hidden state pass-through, and
// their POSTs land here whenever the wizard route delegation in
// display_settings_page misfires (see class-settings-pages.php:40). Without a
// marker, WordPress would then run check_admin_referer( 'ai_search_save_settings' )
// against a wizard nonce and blow up with "The link you followed has expired."
// — exactly what a user hit on step 4 → step 5 in 1.34.3.
if ( isset( $_POST['ai_search_general_form'], $_POST['provider'], $_POST['api_key'] ) ) {
    check_admin_referer( 'ai_search_save_settings' );

    $new_provider = sanitize_text_field( $_POST['provider'] );
    $current_provider = get_option( 'ai_search_provider', '' );

    // Save the basic settings
    update_option( 'ai_search_provider', $new_provider );
    update_option( 'ai_search_api_key', sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) );

    // Save badge public visibility option
    update_option( 'ai_search_badge_public', isset( $_POST['badge_public'] ) && $_POST['badge_public'] === '1' );

    // Save OpenAI model selection
    $allowed_models = [ 'text-embedding-3-small', 'text-embedding-3-large' ];
    $selected_model = isset( $_POST['openai_model'] ) ? sanitize_text_field( $_POST['openai_model'] ) : 'text-embedding-3-small';
    if ( in_array( $selected_model, $allowed_models, true ) ) {
        update_option( 'ai_search_openai_model', $selected_model );
    }

    // Handle AI service registration
    $service_client = new AI_Search_Service();
    if ( $new_provider === 'ai_service' && empty( get_option( 'ai_search_service_token', '' ) ) ) {
        $service_token = $service_client->register_origin();
        if ( $service_token ) {
            update_option( 'ai_search_service_token', $service_token );
            echo '<div class="updated"><p>' . esc_html__( 'Settings saved successfully! AI Search Service registered.', 'ai-search' ) . '</p></div>';
        } else {
            update_option( 'ai_search_provider', $current_provider );
            echo '<div class="error"><p><strong>' . esc_html__( 'AI Search Service is temporarily unavailable.', 'ai-search' ) . '</strong> ' . esc_html__( 'Please try again later or use your own OpenAI API key instead.', 'ai-search' ) . '</p></div>';
        }
    } else {
        echo '<div class="updated"><p>' . esc_html__( 'Settings saved successfully!', 'ai-search' ) . '</p></div>';
    }

    // Reload settings to display updated values
    $provider = get_option( 'ai_search_provider', 'ai_service' );
    $api_key = get_option( 'ai_search_api_key', '' );
    $service_token = get_option( 'ai_search_service_token', '' );
    $badge_public = get_option( 'ai_search_badge_public', false );
    $openai_model = get_option( 'ai_search_openai_model', 'text-embedding-3-small' );
}
?>

<?php
// -------------------------------------------------------------------
// Subscription panel (v1.34.0)
//
// Sits at the top of the General tab because it is the one control the
// customer touches after checkout - if it is buried five sections down
// we teach every buyer to email us for help. Two states: on Free, show
// the Activation key form; on a paid plan, show current plan + Manage /
// Release actions.
// -------------------------------------------------------------------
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
                    <?php esc_html_e( 'Indexing now runs on text-embedding-3-large - twice the descriptive resolution, materially better on multilingual queries.', 'ai-search' ); ?>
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
                    <?php esc_html_e( 'Your monthly embedding cap and daily throttle both went up. See the Quota tab for the new numbers.', 'ai-search' ); ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// Resolve the current plan for this site once, up front. Everything
// below (the reindex reminder, the subscription panel, the paid/free
// state) reads from these variables. Doing it here keeps the order of
// conditionals easy to follow and avoids a "used before defined"
// PHP notice the reindex block would otherwise raise.
$sub_service = new AI_Search_Service();
$sub_quota   = $sub_service->get_quota_info();
$sub_plan    = is_array( $sub_quota ) && isset( $sub_quota['plan'] )         ? $sub_quota['plan']         : null;
$sub_sub     = is_array( $sub_quota ) && isset( $sub_quota['subscription'] ) ? $sub_quota['subscription'] : null;
$plan_key    = is_array( $sub_plan ) && isset( $sub_plan['key'] )   ? (string) $sub_plan['key']   : 'free';
$plan_label  = is_array( $sub_plan ) && isset( $sub_plan['label'] ) ? (string) $sub_plan['label'] : ucfirst( $plan_key );
$is_paid     = ( 'free' !== $plan_key ) && is_array( $sub_sub );

// -------------------------------------------------------------------
// Persistent reindex reminder. Set true by the claim handler; the
// customer sees it every time they load the General tab until they
// dismiss it (or ideally regenerate).
//
// The technical reason: 3-small (Free) and 3-large (paid) produce
// vectors with different dimensions (1536 vs 3072). We do NOT re-embed
// existing posts on upgrade - the vectors already stored are still
// compared with themselves for now, but new queries under -large will
// dominate them. Regeneration is the fix and it is worth being loud
// about, because the customer is paying for a precision they will not
// feel until they trigger it.
//
// Belt-and-braces guard on top of the flag: if the current plan is
// somehow back to Free (release-slot cleared the flag, or the flag
// lingered from a past subscription that ended), the card is no
// longer relevant - re-indexing on the small model gains nothing.
//
// v1.35.0 auto-dismiss: once every indexed post has a confirmed
// _ai_search_embedding_model = 'text-embedding-3-large' sidecar, the
// regen is done and the reminder should not linger. "Unknown" (missing
// sidecar, i.e. pre-1.35 embeddings) still counts as unfinished so
// customers who upgraded plugin and plan around the same time still
// get nudged. Cheap COUNT(*) with an indexed key, runs only when the
// flag is set and the tab is being viewed.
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
            <h3 class="ais-reindex-card__title"><?php esc_html_e( 'One last step: regenerate your embeddings', 'ai-search' ); ?></h3>
            <p>
                <?php esc_html_e( 'Content you indexed on the Free plan was fingerprinted with a smaller model. Regenerate now so every product benefits from the bigger, more precise one you just upgraded to.', 'ai-search' ); ?>
            </p>
            <p class="ais-reindex-card__meta">
                <?php esc_html_e( 'It runs in the background and does not disrupt live search. Larger catalogues can take a few minutes.', 'ai-search' ); ?>
            </p>
            <p class="ais-reindex-card__actions">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-search&tab=indexing' ) ); ?>" class="button button-primary ais-reindex-card__cta">
                    <?php esc_html_e( 'Regenerate embeddings', 'ai-search' ); ?>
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

        $status_labels = [
            'trialing' => __( 'Trial', 'ai-search' ),
            'active'   => __( 'Active', 'ai-search' ),
            'past_due' => __( 'Past due', 'ai-search' ),
        ];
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
            <a href="https://wp-search.ai/account/?utm_source=wp-admin&amp;utm_medium=general-tab&amp;utm_content=manage-subscription" target="_blank" rel="noopener" class="button button-primary"><?php esc_html_e( 'Manage subscription', 'ai-search' ); ?></a>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ai_search_release_slot' ), 'ai_search_release_slot' ) ); ?>"
               class="button button-secondary"
               onclick="return confirm('<?php echo esc_js( __( 'Move your AI Search subscription to a different site? This site drops back to the Free plan, and the activation key becomes available for another WordPress install.', 'ai-search' ) ); ?>');">
                <?php esc_html_e( 'Move to another site', 'ai-search' ); ?>
            </a>
        </p>
    <?php else : ?>
        <h2><?php esc_html_e( 'Activate a paid plan', 'ai-search' ); ?></h2>
        <p><?php esc_html_e( 'This site is on the Free plan. Paste an activation key below to upgrade to Standard or Pro - your welcome email has one.', 'ai-search' ); ?></p>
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
        <p class="description" style="margin-top:12px">
            <?php
            /* translators: 1: link opening, 2: link close */
            printf(
                esc_html__( 'Do not have one yet? %1$sSee plans and pricing at wp-search.ai%2$s.', 'ai-search' ),
                '<a href="https://wp-search.ai/pricing/?utm_source=wp-admin&amp;utm_medium=general-tab&amp;utm_content=pricing-link" target="_blank" rel="noopener">',
                '</a>'
            );
            ?>
        </p>
    <?php endif; ?>
</div>

<?php
// Blocks shipped in 1.33.0 and are entirely opt-in, which means a store
// can update and never discover the headline feature. Announce it once,
// dismissible, and only while it has not been dismissed.
//
// v1.35.0 auto-dismiss: if the site already has an AI Search block
// somewhere (post, page, template, pattern - any post_type with the
// block marker in post_content), the user found the feature on their
// own and the promo card is just noise. Mark it dismissed and never
// render it again. Cheap LIKE query with LIMIT 1, runs once per view.
if ( ! get_option( 'ai_search_blocks_notice_dismissed', false ) ) {
    global $wpdb;
    $ais_block_used = $wpdb->get_var(
        "SELECT 1 FROM {$wpdb->posts}
         WHERE post_status IN ( 'publish', 'draft', 'inherit' )
           AND ( post_content LIKE '%wp:ai-search/search-box%'
              OR post_content LIKE '%wp:ai-search/search-button%' )
         LIMIT 1"
    );
    if ( $ais_block_used ) {
        update_option( 'ai_search_blocks_notice_dismissed', true );
    }
}

if ( ! get_option( 'ai_search_blocks_notice_dismissed', false ) ) :
?>
<div class="ai-search-panel ai-search-panel--highlight">
    <h2><?php esc_html_e( 'New: search as you type', 'ai-search' ); ?></h2>
    <p>
        <?php esc_html_e( 'AI Search now includes two optional blocks that show results while your visitors type, without sending them to a results page first:', 'ai-search' ); ?>
    </p>
    <ul class="ai-search-list">
        <li><strong><?php esc_html_e( 'AI Search Box', 'ai-search' ); ?></strong> &mdash; <?php esc_html_e( 'a search field with a live dropdown showing thumbnail, title and price.', 'ai-search' ); ?></li>
        <li><strong><?php esc_html_e( 'AI Search Button', 'ai-search' ); ?></strong> &mdash; <?php esc_html_e( 'a search icon for your header that opens a full-screen search overlay.', 'ai-search' ); ?></li>
    </ul>
    <p class="description">
        <?php esc_html_e( 'Add one from the block editor: click the + button and search for "AI Search". Typing costs no embeddings - only a pause in typing triggers a single AI request.', 'ai-search' ); ?>
    </p>
    <p>
        <a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Open the editor', 'ai-search' ); ?></a>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ai_search_dismiss_blocks_notice' ), 'ai_search_dismiss_blocks_notice' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Dismiss', 'ai-search' ); ?></a>
    </p>
</div>
<?php endif; ?>

<form method="post" action="">
    <?php wp_nonce_field( 'ai_search_save_settings' ); ?>
    <input type="hidden" name="ai_search_general_form" value="1">

    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="provider"><?php esc_html_e( 'AI Provider', 'ai-search' ); ?></label>
            </th>
            <td>
                <select id="provider" name="provider" onchange="aiSearchToggleApiKey()">
                    <option value="ai_service"<?php selected( $provider, 'ai_service' ); ?>><?php esc_html_e( 'AI Search Service (Free)', 'ai-search' ); ?></option>
                    <option value="openai"<?php selected( $provider, 'openai' ); ?>><?php esc_html_e( 'Your own OpenAI API Key', 'ai-search' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'Choose between using our free service (no API key needed) or your own OpenAI key.', 'ai-search' ); ?></p>
            </td>
        </tr>

        <tr id="openai-key-row" style="display: <?php echo ( $provider === 'openai' ? 'table-row' : 'none' ); ?>;">
            <th scope="row">
                <label for="api_key"><?php esc_html_e( 'OpenAI API Key', 'ai-search' ); ?></label>
            </th>
            <td>
                <input type="text" id="api_key" name="api_key" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text" />
                <p class="description"><?php esc_html_e( 'Enter your OpenAI API key to use your own account for embeddings.', 'ai-search' ); ?></p>
            </td>
        </tr>

        <tr id="openai-model-row" style="display: <?php echo ( $provider === 'openai' ? 'table-row' : 'none' ); ?>;">
            <th scope="row">
                <label for="openai_model"><?php esc_html_e( 'Embedding Model', 'ai-search' ); ?></label>
            </th>
            <td>
                <select id="openai_model" name="openai_model">
                    <option value="text-embedding-3-small" <?php selected( $openai_model, 'text-embedding-3-small' ); ?>><?php esc_html_e( 'text-embedding-3-small (Recommended)', 'ai-search' ); ?></option>
                    <option value="text-embedding-3-large" <?php selected( $openai_model, 'text-embedding-3-large' ); ?>><?php esc_html_e( 'text-embedding-3-large (Higher quality)', 'ai-search' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'The small model offers great performance at lower cost. The large model provides higher accuracy but costs more. Changing model requires regenerating all embeddings.', 'ai-search' ); ?></p>
            </td>
        </tr>

        <tr id="service-status-row" style="display: <?php echo ( $provider === 'ai_service' ? 'table-row' : 'none' ); ?>;">
            <th scope="row"><?php esc_html_e( 'Service Status', 'ai-search' ); ?></th>
            <td>
                <?php if ( ! empty( $service_token ) ) : ?>
                <div class="ai-search-note">
                    <p><strong><?php esc_html_e( 'Status:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Registered with AI Search Service', 'ai-search' ); ?></p>
                    <button type="button" id="check-connection-btn" class="button button-secondary"><?php esc_html_e( 'Check Connection', 'ai-search' ); ?></button>
                    <span id="connection-spinner" style="display: none; margin-left: 10px;"><?php esc_html_e( 'Checking...', 'ai-search' ); ?></span>
                </div>
                <?php else : ?>
                <div class="ai-search-note ai-search-note--warning">
                    <p><strong><?php esc_html_e( 'Status:', 'ai-search' ); ?></strong> <?php esc_html_e( 'Not registered. Save settings to register automatically.', 'ai-search' ); ?></p>
                </div>
                <?php endif; ?>
            </td>
        </tr>

        <tr>
            <th scope="row"><?php esc_html_e( 'Display Options', 'ai-search' ); ?></th>
            <td>
                <label for="badge_public">
                    <input type="checkbox" id="badge_public" name="badge_public" value="1" <?php checked( $badge_public, true ); ?> />
                    <?php esc_html_e( 'Show AI Search badge to all visitors', 'ai-search' ); ?>
                </label>
                <p class="description"><?php esc_html_e( 'When disabled, only editors and administrators see the badge on search results.', 'ai-search' ); ?></p>
            </td>
        </tr>
    </table>

    <p class="submit">
        <input type="submit" class="button-primary" value="<?php esc_attr_e( 'Save Settings', 'ai-search' ); ?>" />
    </p>
</form>

<script>
function aiSearchToggleApiKey() {
    var provider = document.getElementById("provider").value;
    var isOpenAI = provider === "openai";
    document.getElementById("openai-key-row").style.display = isOpenAI ? "table-row" : "none";
    document.getElementById("openai-model-row").style.display = isOpenAI ? "table-row" : "none";
    document.getElementById("service-status-row").style.display = (provider === "ai_service") ? "table-row" : "none";
}

document.addEventListener("DOMContentLoaded", function() {
    var checkConnectionBtn = document.getElementById("check-connection-btn");
    if (checkConnectionBtn) {
        checkConnectionBtn.addEventListener("click", function() {
            var spinner = document.getElementById("connection-spinner");
            checkConnectionBtn.disabled = true;
            spinner.style.display = "inline";

            // Create a form and submit it
            var form = document.createElement("form");
            form.method = "POST";
            form.action = "<?php echo esc_url( admin_url( 'admin-post.php?action=ai_search_validate_token' ) ); ?>";

            var nonceField = document.createElement("input");
            nonceField.type = "hidden";
            nonceField.name = "_wpnonce";
            nonceField.value = "<?php echo wp_create_nonce( 'ai_search_validate_token' ); ?>";

            form.appendChild(nonceField);
            document.body.appendChild(form);
            form.submit();
        });
    }
});
</script>
