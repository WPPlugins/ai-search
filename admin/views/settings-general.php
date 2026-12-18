<?php
/**
 * General Settings Tab View
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Provider/api_key/model live on the Advanced tab since 1.36.0. General
// only reads the fields it actually renders: the current provider (to know
// whether to show the Service Status card), the service token (to know if
// registration succeeded) and the badge visibility checkbox.
$provider      = get_option( 'ai_search_provider', 'ai_service' );
$service_token = get_option( 'ai_search_service_token', '' );
$badge_public  = get_option( 'ai_search_badge_public', true );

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
        $transport_err = get_transient( 'ai_search_validation_transport_error' );
        echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Connection failed!', 'ai-search' ) . '</strong> ' . esc_html__( 'Unable to reach AI Search Service.', 'ai-search' ) . '</p>';
        if ( $transport_err ) {
            echo '<p><strong>' . esc_html__( 'Transport error:', 'ai-search' ) . '</strong> <code>' . esc_html( $transport_err ) . '</code></p>';
            delete_transient( 'ai_search_validation_transport_error' );
        }
        echo '<p>' . esc_html__( 'Common causes: an outbound firewall on your WordPress host blocking the AI Search Service, a server SSL / CA-bundle issue, slow DNS, or a strict request filter. If this keeps happening, contact your host and ask them to allow outbound HTTPS requests from your site.', 'ai-search' ) . '</p>';
        echo '</div>';
    } elseif ( $validation_status === 'no_token' ) {
        echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Not registered.', 'ai-search' ) . '</strong> ' . esc_html__( 'Please save your settings to register with the AI Search Service.', 'ai-search' ) . '</p></div>';
    }
}

// Subscription panel + activation form moved to a dedicated Upgrade /
// Subscription tab in v1.37.0. Badge visibility + tooltip customisation
// moved to a dedicated Appearance tab in v1.37.0.
// General now hosts only the notices + service status.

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

// v1.45.0: Vector format migration card. Only renders when the install is
// on the legacy v1 (JSON postmeta) format AND has at least one post with a
// v1 embedding — i.e. a store that would actually benefit from migrating.
// Hidden after dismiss (30 days) and gone forever once finalize runs.
if ( class_exists( 'AI_Search_Vector_Migration' )
    && AI_Search_Vector_Migration::needs_migration()
    && ! AI_Search_Vector_Migration::is_dismissed() ) :
    $vm_progress = AI_Search_Vector_Migration::progress();
    $vm_nonce    = wp_create_nonce( 'ai_search_vector_migration' );
?>
<div class="ai-search-panel ai-search-panel--spotlight" id="ai-search-vector-migration-card">
    <h2 style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
        <?php esc_html_e( 'Make search faster — new index format available', 'ai-search' ); ?>
    </h2>
    <p class="description" style="margin-bottom:.9rem;">
        <?php esc_html_e( 'AI Search 1.45 stores search vectors in a more efficient packed-binary format that is roughly 5× smaller on disk and 3× faster to compare. Your current index was built with the older JSON format — running the migration converts it in place.', 'ai-search' ); ?>
    </p>

    <div style="background:#f0f7ff;border-left:3px solid #2563eb;padding:.75rem 1rem;border-radius:0 6px 6px 0;margin:0 0 1rem;">
        <p style="margin:0;font-size:.9rem;line-height:1.55;color:#1e3a8a;">
            <strong><?php esc_html_e( 'No risk of data loss.', 'ai-search' ); ?></strong>
            <?php esc_html_e( 'The migration writes the new format to a separate database field. Your original index is kept intact until you confirm the new one works, and you can roll back with one click at any time.', 'ai-search' ); ?>
        </p>
    </div>

    <p style="margin:0 0 1rem;color:#4b5563;font-size:.9rem;">
        <?php
        printf(
            /* translators: %s: number of posts to migrate */
            esc_html__( '%s posts in your catalog have search vectors to convert. The job runs in the background and keeps your site working the whole time — searches stay on the old format until the migration finalises.', 'ai-search' ),
            '<strong>' . esc_html( number_format_i18n( $vm_progress['total'] ) ) . '</strong>'
        );
        ?>
    </p>

    <div id="ais-vm-progress-wrap" style="display:none;margin:1rem 0 1rem;">
        <div style="height:10px;background:#e5e7eb;border-radius:999px;overflow:hidden;">
            <div id="ais-vm-progress-bar" style="height:100%;width:0%;background:linear-gradient(90deg,#2563eb,#7c3aed);transition:width .3s;"></div>
        </div>
        <p id="ais-vm-progress-text" style="margin:.4rem 0 0;font-size:.85rem;color:#4b5563;"></p>
    </div>

    <p id="ais-vm-result" style="display:none;margin:.5rem 0 1rem;"></p>

    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
        <button type="button" class="button button-primary" id="ais-vm-start-btn" data-nonce="<?php echo esc_attr( $vm_nonce ); ?>">
            <?php esc_html_e( 'Start migration', 'ai-search' ); ?>
        </button>
        <button type="button" class="button button-link" id="ais-vm-dismiss-btn" data-nonce="<?php echo esc_attr( $vm_nonce ); ?>" style="color:#6b7280;">
            <?php esc_html_e( 'Not now', 'ai-search' ); ?>
        </button>
    </div>
</div>

<script>
(function () {
    'use strict';
    var card = document.getElementById('ai-search-vector-migration-card');
    if (!card) { return; }
    var startBtn   = card.querySelector('#ais-vm-start-btn');
    var dismissBtn = card.querySelector('#ais-vm-dismiss-btn');
    var progWrap   = card.querySelector('#ais-vm-progress-wrap');
    var progBar    = card.querySelector('#ais-vm-progress-bar');
    var progText   = card.querySelector('#ais-vm-progress-text');
    var resultEl   = card.querySelector('#ais-vm-result');
    var nonce      = startBtn.dataset.nonce;
    var ajaxUrl    = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
    var i18n = {
        starting:  <?php echo wp_json_encode( __( 'Preparing…', 'ai-search' ) ); ?>,
        running:   <?php echo wp_json_encode( __( 'Migrating %1$s of %2$s posts…', 'ai-search' ) ); ?>,
        finishing: <?php echo wp_json_encode( __( 'Finalising…', 'ai-search' ) ); ?>,
        done:      <?php echo wp_json_encode( __( 'Migration complete. Searches are now running on the new, faster index.', 'ai-search' ) ); ?>,
        failed:    <?php echo wp_json_encode( __( 'Migration failed. The old index is still active and your searches keep working. Error:', 'ai-search' ) ); ?>,
        confirmDismiss: <?php echo wp_json_encode( __( "You can run this again any time from Tools. Hide this card for 30 days?", 'ai-search' ) ); ?>
    };

    function post(action, body) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('_ajax_nonce', nonce);
        if (body) { Object.keys(body).forEach(function (k) { fd.append(k, body[k]); }); }
        return fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); });
    }

    function render(progress) {
        var pct = progress.pct || 0;
        progBar.style.width = pct + '%';
        progText.textContent = i18n.running
            .replace('%1$s', (progress.done || 0).toLocaleString())
            .replace('%2$s', (progress.total || 0).toLocaleString());
    }

    function fail(message) {
        // textContent (not innerHTML) so an AJAX response that somehow
        // carries HTML in a message field can never render as markup.
        resultEl.textContent = '';
        var span = document.createElement('span');
        span.style.color = '#b91c1c';
        span.textContent = i18n.failed + ' ' + (message || '');
        resultEl.appendChild(span);
        resultEl.style.display = '';
        startBtn.disabled = false;
        startBtn.textContent = <?php echo wp_json_encode( __( 'Retry', 'ai-search' ) ); ?>;
    }

    function loop() {
        post('ai_search_vector_migration_batch').then(function (res) {
            if (!res || !res.success) {
                fail(res && res.data && res.data.message ? res.data.message : 'unknown');
                return;
            }
            render(res.data.progress);
            if (res.data.progress.pending > 0) {
                setTimeout(loop, 50);
            } else {
                progText.textContent = i18n.finishing;
                post('ai_search_vector_migration_finalize').then(function (fin) {
                    if (!fin || !fin.success) {
                        fail(fin && fin.data && fin.data.message ? fin.data.message : 'finalize failed');
                        return;
                    }
                    progBar.style.width = '100%';
                    resultEl.textContent = '';
                    var ok = document.createElement('span');
                    ok.style.color = '#065f46';
                    ok.style.fontWeight = '600';
                    ok.textContent = '✓ ' + i18n.done;
                    resultEl.appendChild(ok);
                    resultEl.style.display = '';
                    startBtn.style.display = 'none';
                    dismissBtn.textContent = <?php echo wp_json_encode( __( 'Close', 'ai-search' ) ); ?>;
                });
            }
        }).catch(function (e) { fail(e && e.message); });
    }

    startBtn.addEventListener('click', function () {
        startBtn.disabled = true;
        startBtn.textContent = i18n.starting;
        resultEl.style.display = 'none';
        progWrap.style.display = '';
        post('ai_search_vector_migration_start').then(function (res) {
            if (!res || !res.success) {
                fail(res && res.data && res.data.message ? res.data.message : 'start failed');
                return;
            }
            render(res.data);
            loop();
        }).catch(function (e) { fail(e && e.message); });
    });

    dismissBtn.addEventListener('click', function () {
        if (dismissBtn.textContent === <?php echo wp_json_encode( __( 'Close', 'ai-search' ) ); ?>) {
            card.style.display = 'none';
            return;
        }
        if (!confirm(i18n.confirmDismiss)) { return; }
        post('ai_search_vector_migration_dismiss').then(function () {
            card.style.display = 'none';
        });
    });
})();
</script>
<?php endif; ?>

<?php
// v1.44.0: Smart Matching spotlight on the General tab. Uses the same
// --highlight panel style as the blocks announcement next to it so the
// two sit as peers in the admin's own visual language — no gradient
// shell, no shouting. Hidden once Smart Matching is already active.
$sm_already_on = AI_Search::is_smart_embeddings_enabled();
$sm_locked     = ! AI_Search::plan_meets( 'standard' );
if ( ! $sm_already_on ) :
    $sm_cta_url = $sm_locked
        ? 'https://wp-search.ai/pricing/?utm_source=plugin&utm_medium=spotlight&utm_campaign=smart_matching'
        : admin_url( 'admin.php?page=ai-search&tab=embeddings#ai_search_smart_embeddings' );
    $sm_cta_label = $sm_locked
        ? __( 'See plans', 'ai-search' )
        : __( 'Enable Smart Matching', 'ai-search' );
?>
<div class="ai-search-panel ai-search-panel--spotlight">
    <h2 style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
        <?php esc_html_e( 'Smart Matching — up to 60% better semantic results', 'ai-search' ); ?>
        <?php if ( $sm_locked ) AI_Search::feature_lock_badge( 'standard' ); ?>
    </h2>
    <p>
        <?php esc_html_e( 'Our LLM enriches each product with 3-5 alternative phrasings before indexing — so queries like "cheap sofa" start matching products titled "affordable couch". Runs once per item at publish or sync time, then cached. Zero latency added to your visitor\'s search.', 'ai-search' ); ?>
    </p>
    <p>
        <a href="<?php echo esc_url( $sm_cta_url ); ?>" class="button button-primary"<?php echo $sm_locked ? ' target="_blank" rel="noopener"' : ''; ?>>
            <?php echo esc_html( $sm_cta_label ); ?>
        </a>
    </p>
</div>
<?php endif; ?>

<?php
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

<?php if ( $provider === 'ai_service' ) : ?>
<div class="ai-search-panel">
    <h2><?php esc_html_e( 'Service Status', 'ai-search' ); ?></h2>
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
</div>
<?php endif; ?>


<script>
document.addEventListener("DOMContentLoaded", function() {
    var checkConnectionBtn = document.getElementById("check-connection-btn");
    if (checkConnectionBtn) {
        checkConnectionBtn.addEventListener("click", function() {
            var spinner = document.getElementById("connection-spinner");
            checkConnectionBtn.disabled = true;
            spinner.style.display = "inline";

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
