<?php
/**
 * "Before you leave" deactivation feedback survey.
 *
 * When an admin clicks "Deactivate" on the AI Search row of the Plugins
 * screen, we intercept the click, show a small modal with a handful of
 * reason radios + optional comment, fire the choice at the AI Search
 * Service, and only THEN follow the deactivation URL. Skip and close
 * still deactivate — this must never block the action, per wp.org
 * guidelines about deactivation UX.
 *
 * Data lands in the `client_deactivations` table on the service side;
 * cross-reference with `clients.origin` to see the full site history.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AI_Search_Deactivation_Feedback {

	const AJAX_ACTION = 'ai_search_log_deactivation';
	const NONCE_KEY   = 'ai_search_deactivation_feedback';

	public function __construct() {
		add_action( 'admin_enqueue_scripts',       [ $this, 'enqueue_assets' ] );
		add_action( 'admin_footer-plugins.php',    [ $this, 'render_modal' ] );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, [ $this, 'handle_ajax' ] );
	}

	/**
	 * Load JS + inline styles only on the Plugins list screen.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'plugins.php' !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'ai-search-deactivation-feedback',
			plugins_url( 'js/deactivation-feedback.js', __FILE__ ),
			[ 'jquery' ],
			AI_SEARCH_VERSION,
			true
		);

		wp_localize_script(
			'ai-search-deactivation-feedback',
			'aiSearchDeactivation',
			[
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( self::NONCE_KEY ),
				'action'     => self::AJAX_ACTION,
				'pluginBase' => plugin_basename( AI_SEARCH_PATH . 'ai-search.php' ),
				'i18n'       => [
					'title'          => __( 'Before you leave &mdash; help us improve AI Search', 'ai-search' ),
					'intro'          => __( 'What was the main reason for deactivating? This takes 5 seconds and shapes the next release.', 'ai-search' ),
					'reasons'        => [
						'too_complicated' => __( 'Too complicated to set up or use', 'ai-search' ),
						'poor_results'    => __( 'Search results were poor', 'ai-search' ),
						'broke'           => __( 'Something broke or errored on my site', 'ai-search' ),
						'switched'        => __( 'Switched to another plugin', 'ai-search' ),
						'testing'         => __( 'Just testing / temporary site', 'ai-search' ),
						'other'           => __( 'Other', 'ai-search' ),
					],
					'competitorLabel' => __( 'Which plugin? (optional)', 'ai-search' ),
					'commentLabel'    => __( 'Anything else you want to share? (optional)', 'ai-search' ),
					'submit'          => __( 'Send and deactivate', 'ai-search' ),
					'skip'            => __( 'Skip and deactivate', 'ai-search' ),
					'cancel'          => __( 'Cancel', 'ai-search' ),
					'thanks'          => __( 'Thanks &mdash; deactivating&hellip;', 'ai-search' ),
				],
			]
		);
	}

	/**
	 * Modal markup, hidden by default. Rendered once in the plugins.php
	 * footer so the JS can toggle its visibility without extra requests.
	 * All copy is injected via JS (from wp_localize_script) so the modal
	 * remains fully translatable.
	 */
	public function render_modal() {
		?>
		<style id="ai-search-deactivation-feedback-css">
			.ai-search-df-backdrop {
				position: fixed; inset: 0;
				background: rgba(30, 30, 30, 0.55);
				z-index: 100000;
				display: none;
				align-items: center; justify-content: center;
			}
			.ai-search-df-backdrop.is-open { display: flex; }
			.ai-search-df-modal {
				background: #fff;
				max-width: 480px; width: calc(100% - 32px);
				border-radius: 10px;
				box-shadow: 0 8px 40px rgba(30, 30, 30, 0.25);
				padding: 28px 28px 22px;
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
				color: #1e1e1e;
			}
			.ai-search-df-modal h2 {
				margin: 0 0 8px; font-size: 18px; line-height: 1.35; font-weight: 600;
			}
			.ai-search-df-modal p.ai-search-df-intro {
				margin: 0 0 18px; font-size: 13px; color: #4a4a4a; line-height: 1.5;
			}
			.ai-search-df-reasons { margin: 0 0 14px; }
			.ai-search-df-reasons label {
				display: flex; align-items: flex-start; gap: 8px;
				padding: 8px 10px; border-radius: 6px; cursor: pointer;
				font-size: 13.5px; line-height: 1.4;
			}
			.ai-search-df-reasons label:hover { background: #f6f6fa; }
			.ai-search-df-reasons input[type="radio"] { margin-top: 3px; }
			.ai-search-df-extra {
				margin: 0 0 8px; display: none;
			}
			.ai-search-df-extra.is-visible { display: block; }
			.ai-search-df-extra label {
				display: block; font-size: 12px; color: #4a4a4a; margin-bottom: 4px;
			}
			.ai-search-df-extra input[type="text"],
			.ai-search-df-extra textarea {
				width: 100%; box-sizing: border-box; padding: 7px 9px;
				border: 1px solid #dcdcdc; border-radius: 5px; font-size: 13px;
			}
			.ai-search-df-extra textarea { resize: vertical; min-height: 60px; }
			.ai-search-df-actions {
				display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;
			}
			.ai-search-df-actions .button-link {
				color: #6a6a6a; text-decoration: none; padding: 6px 10px;
			}
			.ai-search-df-actions .button-link:hover { color: #1e1e1e; }
			.ai-search-df-modal.is-busy { opacity: 0.6; pointer-events: none; }
		</style>
		<div class="ai-search-df-backdrop" id="ai-search-df-backdrop" aria-hidden="true">
			<div class="ai-search-df-modal" role="dialog" aria-modal="true" aria-labelledby="ai-search-df-title">
				<h2 id="ai-search-df-title"></h2>
				<p class="ai-search-df-intro"></p>
				<div class="ai-search-df-reasons"></div>
				<div class="ai-search-df-extra" id="ai-search-df-competitor">
					<label></label>
					<input type="text" maxlength="128" />
				</div>
				<div class="ai-search-df-extra" id="ai-search-df-comment">
					<label></label>
					<textarea maxlength="2000" rows="3"></textarea>
				</div>
				<div class="ai-search-df-actions">
					<a href="#" class="button-link" data-df-action="cancel"></a>
					<a href="#" class="button-link" data-df-action="skip"></a>
					<button type="button" class="button button-primary" data-df-action="submit"></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Receive the modal submission from the plugin JS, forward it to the
	 * AI Search Service. Fire-and-forget style: the response back to JS
	 * is always success so the UI never stalls on a slow service round
	 * trip. We still log server-side if the forward fails.
	 */
	public function handle_ajax() {
		check_ajax_referer( self::NONCE_KEY, 'nonce' );

		if ( ! current_user_can( 'deactivate_plugins' ) ) {
			wp_send_json_error( 'Unauthorized' );
		}

		$reason     = isset( $_POST['reason'] )     ? sanitize_key( wp_unslash( $_POST['reason'] ) )        : 'skipped';
		$competitor = isset( $_POST['competitor'] ) ? sanitize_text_field( wp_unslash( $_POST['competitor'] ) ) : '';
		$comment    = isset( $_POST['comment'] )    ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) )    : '';

		$allowed = [ 'too_complicated', 'poor_results', 'broke', 'switched', 'testing', 'other', 'skipped' ];
		if ( ! in_array( $reason, $allowed, true ) ) {
			$reason = 'skipped';
		}

		$token = (string) get_option( 'ai_search_service_token', '' );

		// 10s is generous but survives cold DNS resolution on Local /
		// Docker networks where the first resolve can take 4-6s. The
		// browser has its own 3s safety-net and navigates regardless;
		// PHP keeps running server-side to finish this call.
		$response = wp_remote_post(
			'https://service.wp-search.ai/clients/deactivation',
			[
				'timeout'  => 10,
				'blocking' => true,
				'headers'  => [ 'Content-Type' => 'application/json' ],
				'body'     => wp_json_encode( [
					'origin'     => home_url(),
					'token'      => $token,
					'reason'     => $reason,
					'competitor' => $competitor,
					'comment'    => $comment,
				] ),
			]
		);

		if ( is_wp_error( $response ) ) {
			error_log( '[ai-search] deactivation feedback forward failed: ' . $response->get_error_message() );
		}

		wp_send_json_success();
	}
}
