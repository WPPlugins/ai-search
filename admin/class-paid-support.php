<?php
/**
 * "Paid support" page: ticket form for Standard / Pro sites.
 *
 * Shown to everyone. On Free the form renders disabled with an upgrade link;
 * on paid plans it posts to admin-post, which forwards the ticket server-side
 * to the AI Search Service (POST /support/tickets). The service re-checks the
 * plan, so enabling the form in the browser does not get a Free site through.
 *
 * @since 1.50.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AI_Search_Paid_Support {

    const SLUG   = 'ai-search-paid-support';
    const ACTION = 'ai_search_paid_support';

    public function __construct() {
        // After AI_Search_Admin_Manager (default priority) has added the parent menu.
        add_action( 'admin_menu', [ $this, 'register_menu' ], 20 );
        add_action( 'admin_post_' . self::ACTION, [ $this, 'handle_submit' ] );
    }

    public function register_menu() {
        add_submenu_page(
            'ai-search',
            __( 'Paid support', 'ai-search' ),
            __( 'Paid support', 'ai-search' ),
            'manage_options',
            self::SLUG,
            [ $this, 'render' ]
        );
    }

    private function is_paid() {
        return class_exists( 'AI_Search' ) && AI_Search::plan_meets( 'standard' );
    }

    private function categories() {
        return [
            'search'  => __( 'Search results', 'ai-search' ),
            'sync'    => __( 'Indexing / sync', 'ai-search' ),
            'billing' => __( 'Billing', 'ai-search' ),
            'other'   => __( 'Something else', 'ai-search' ),
        ];
    }

    private function error_message( $code ) {
        $messages = [
            'not_paid'     => __( 'Paid support is included in the Standard and Pro plans. Your site is on the Free plan.', 'ai-search' ),
            'invalid'      => __( 'Please check the form: a valid email, a subject, and a message of at least 10 characters.', 'ai-search' ),
            'rate_limited' => __( 'You have opened 3 tickets today. Reply to one of the ticket emails to add details.', 'ai-search' ),
            'no_token'     => __( 'This site is not connected to the AI Search Service. Open General Settings and run the connection check.', 'ai-search' ),
        ];
        return isset( $messages[ $code ] )
            ? $messages[ $code ]
            : __( 'We could not send your request. Please try again in a few minutes.', 'ai-search' );
    }

    /** Site facts that answer the usual first questions. Nothing personal. */
    private function diagnostics() {
        global $wp_version;
        $theme = wp_get_theme();
        return [
            'plugin_version'      => defined( 'AI_SEARCH_VERSION' ) ? AI_SEARCH_VERSION : '',
            'wp_version'          => (string) $wp_version,
            'php_version'         => PHP_VERSION,
            'woocommerce_version' => defined( 'WC_VERSION' ) ? WC_VERSION : 'not active',
            'theme'               => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
            'locale'              => get_locale(),
            'multisite'           => is_multisite() ? 'yes' : 'no',
            'provider'            => (string) get_option( 'ai_search_provider', 'ai_service' ),
            'setup_completed'     => get_option( 'ai_search_setup_completed', false ) ? 'yes' : 'no',
            'plan_seen_by_plugin' => class_exists( 'AI_Search' ) ? AI_Search::current_plan_key() : '',
        ];
    }

    public function handle_submit() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to do this.', 'ai-search' ), 403 );
        }
        check_admin_referer( self::ACTION );

        $back = admin_url( 'admin.php?page=' . self::SLUG );
        if ( ! $this->is_paid() ) {
            wp_safe_redirect( add_query_arg( 'error', 'not_paid', $back ) );
            exit;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
        $category = isset( $_POST['category'] ) ? sanitize_key( wp_unslash( $_POST['category'] ) ) : 'other';
        $payload  = [
            'contact_email' => isset( $_POST['contact_email'] ) ? sanitize_email( wp_unslash( $_POST['contact_email'] ) ) : '',
            'category'      => array_key_exists( $category, $this->categories() ) ? $category : 'other',
            'subject'       => isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '',
            'message'       => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
        ];
        if ( ! empty( $_POST['include_diagnostics'] ) ) {
            $payload['diagnostics'] = $this->diagnostics();
        }
        // phpcs:enable

        $service = new AI_Search_Service();
        $result  = $service->create_support_ticket( $payload );
        if ( is_wp_error( $result ) ) {
            // Keep what the admin typed so a failed send does not lose it.
            set_transient( 'ai_search_paid_support_draft_' . get_current_user_id(), $payload, 10 * MINUTE_IN_SECONDS );
            wp_safe_redirect( add_query_arg( 'error', $result->get_error_code(), $back ) );
            exit;
        }
        delete_transient( 'ai_search_paid_support_draft_' . get_current_user_id() );
        wp_safe_redirect( add_query_arg( 'sent', rawurlencode( $result['ticket_id'] ), $back ) );
        exit;
    }

    public function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $is_paid = $this->is_paid();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only flags.
        $sent  = isset( $_GET['sent'] ) ? sanitize_text_field( wp_unslash( $_GET['sent'] ) ) : '';
        $error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
        // phpcs:enable
        $draft = get_transient( 'ai_search_paid_support_draft_' . get_current_user_id() );
        $draft = is_array( $draft ) ? $draft : [];
        $email = isset( $draft['contact_email'] ) ? $draft['contact_email'] : (string) get_option( 'admin_email' );

        $upgrade_url = ( 'ai_service' === get_option( 'ai_search_provider', 'ai_service' ) )
            ? admin_url( 'admin.php?page=ai-search-upgrade' )
            : 'https://wp-search.ai/pricing/?utm_source=plugin&utm_medium=paid_support';
        ?>
        <div class="wrap ai-search-paid-support">
            <h1><?php esc_html_e( 'Paid support', 'ai-search' ); ?></h1>
            <p class="description" style="max-width:640px">
                <?php esc_html_e( 'Priority email support from the AI Search team, included in the Standard and Pro plans. We usually reply within one business day.', 'ai-search' ); ?>
            </p>

            <?php if ( $sent ) : ?>
                <div class="notice notice-success"><p>
                    <?php
                    printf(
                        /* translators: %s: ticket id, e.g. AIS-1A2B3C */
                        esc_html__( 'Request sent. Your ticket is %s - we emailed you a copy and will reply by email.', 'ai-search' ),
                        '<strong>' . esc_html( $sent ) . '</strong>'
                    );
                    ?>
                </p></div>
            <?php elseif ( $error ) : ?>
                <div class="notice notice-error"><p><?php echo esc_html( $this->error_message( $error ) ); ?></p></div>
            <?php endif; ?>

            <?php if ( ! $is_paid ) : ?>
                <div class="notice notice-info inline" style="max-width:640px">
                    <p>
                        <strong><?php esc_html_e( 'Available on Standard and Pro.', 'ai-search' ); ?></strong>
                        <?php esc_html_e( 'Upgrade to open priority tickets from here. Free sites can ask in the community forum.', 'ai-search' ); ?>
                    </p>
                    <p>
                        <a class="button button-primary" href="<?php echo esc_url( $upgrade_url ); ?>"><?php esc_html_e( 'Upgrade', 'ai-search' ); ?></a>
                        <a class="button" href="https://wordpress.org/support/plugin/ai-search/" target="_blank" rel="noopener"><?php esc_html_e( 'Community forum', 'ai-search' ); ?></a>
                    </p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:640px">
                <input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
                <?php wp_nonce_field( self::ACTION ); ?>
                <fieldset <?php disabled( ! $is_paid ); ?><?php echo $is_paid ? '' : ' aria-describedby="ai-search-paid-support-locked"'; ?>>
                    <?php if ( ! $is_paid ) : ?>
                        <p id="ai-search-paid-support-locked" class="screen-reader-text"><?php esc_html_e( 'This form is disabled on the Free plan.', 'ai-search' ); ?></p>
                    <?php endif; ?>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="ais-ps-email"><?php esc_html_e( 'Reply to', 'ai-search' ); ?></label></th>
                            <td><input type="email" id="ais-ps-email" name="contact_email" class="regular-text" required value="<?php echo esc_attr( $email ); ?>"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ais-ps-category"><?php esc_html_e( 'Topic', 'ai-search' ); ?></label></th>
                            <td>
                                <select id="ais-ps-category" name="category">
                                    <?php foreach ( $this->categories() as $key => $label ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( isset( $draft['category'] ) ? $draft['category'] : 'search', $key ); ?>><?php echo esc_html( $label ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ais-ps-subject"><?php esc_html_e( 'Subject', 'ai-search' ); ?></label></th>
                            <td><input type="text" id="ais-ps-subject" name="subject" class="regular-text" maxlength="150" required value="<?php echo esc_attr( isset( $draft['subject'] ) ? $draft['subject'] : '' ); ?>"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="ais-ps-message"><?php esc_html_e( 'What is happening?', 'ai-search' ); ?></label></th>
                            <td>
                                <textarea id="ais-ps-message" name="message" rows="8" class="large-text" minlength="10" maxlength="5000" required><?php echo esc_textarea( isset( $draft['message'] ) ? $draft['message'] : '' ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'What you expected, what happened instead, and a link to the page if you can.', 'ai-search' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Diagnostics', 'ai-search' ); ?></th>
                            <td>
                                <label><input type="checkbox" name="include_diagnostics" value="1" checked> <?php esc_html_e( 'Include site details (plugin, WordPress, PHP and WooCommerce versions, theme, locale). No content or personal data.', 'ai-search' ); ?></label>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button( __( 'Send request', 'ai-search' ) ); ?>
                </fieldset>
            </form>
        </div>
        <?php
    }
}
