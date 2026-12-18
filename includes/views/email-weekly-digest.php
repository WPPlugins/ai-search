<?php
/**
 * Weekly Insights email - HTML template (v1.49.0).
 *
 * @var array $data Payload from AI_Search_Insights_Mailer::build_payload().
 *   Keys: window_days, summary, top_searches, top_missing, plan_key,
 *   is_free, site_url, site_name, insights_url, upgrade_url, unsub_url,
 *   is_test.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$summary = $data['summary'];
?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( $data['site_name'] ); ?> &middot; <?php esc_html_e( 'AI Search weekly summary', 'ai-search' ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f4f2fa;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Oxygen,Ubuntu,sans-serif;color:#231a4f;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f2fa;padding:32px 16px;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border:1px solid #e6e2f5;border-radius:14px;overflow:hidden;">
            <tr>
                <td style="padding:28px 32px 20px;">
                    <p style="margin:0 0 6px;color:#372696;font-size:0.78rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;"><?php esc_html_e( 'AI Search &middot; last 7 days', 'ai-search' ); ?></p>
                    <h1 style="margin:0;color:#231a4f;font-size:1.5rem;line-height:1.3;font-weight:700;">
                        <?php
                        /* translators: %s: site name */
                        printf( esc_html__( "Here's what %s searched for this week", 'ai-search' ), '<span style="color:#372696;">' . esc_html( $data['site_name'] ) . '</span>' );
                        ?>
                    </h1>
                </td>
            </tr>

            <tr>
                <td style="padding:0 32px 24px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="33%" valign="top" style="padding:16px 8px;background:linear-gradient(135deg,rgba(55,38,150,0.05),rgba(248,119,229,0.05));border-radius:10px;text-align:center;">
                                <div style="font-size:1.85rem;font-weight:700;color:#231a4f;line-height:1;"><?php echo esc_html( number_format_i18n( $summary['total'] ) ); ?></div>
                                <div style="font-size:0.78rem;color:#6b7280;margin-top:6px;letter-spacing:0.04em;text-transform:uppercase;font-weight:600;"><?php esc_html_e( 'searches', 'ai-search' ); ?></div>
                            </td>
                            <td width="2%">&nbsp;</td>
                            <td width="33%" valign="top" style="padding:16px 8px;background:linear-gradient(135deg,rgba(55,38,150,0.05),rgba(248,119,229,0.05));border-radius:10px;text-align:center;">
                                <div style="font-size:1.85rem;font-weight:700;color:#372696;line-height:1;"><?php echo esc_html( number_format_i18n( $summary['rescued'] ) ); ?></div>
                                <div style="font-size:0.78rem;color:#6b7280;margin-top:6px;letter-spacing:0.04em;text-transform:uppercase;font-weight:600;"><?php esc_html_e( 'rescued by AI', 'ai-search' ); ?></div>
                            </td>
                            <td width="2%">&nbsp;</td>
                            <td width="30%" valign="top" style="padding:16px 8px;background:linear-gradient(135deg,rgba(55,38,150,0.05),rgba(248,119,229,0.05));border-radius:10px;text-align:center;">
                                <div style="font-size:1.85rem;font-weight:700;color:#f877e5;line-height:1;"><?php echo esc_html( number_format_i18n( $summary['no_results'] ) ); ?></div>
                                <div style="font-size:0.78rem;color:#6b7280;margin-top:6px;letter-spacing:0.04em;text-transform:uppercase;font-weight:600;"><?php esc_html_e( 'zero results', 'ai-search' ); ?></div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            <?php if ( ! empty( $data['top_searches'] ) ) : ?>
            <tr>
                <td style="padding:0 32px 8px;">
                    <h2 style="margin:0 0 10px;font-size:1rem;color:#231a4f;font-weight:700;"><?php esc_html_e( 'Top searches', 'ai-search' ); ?></h2>
                </td>
            </tr>
            <tr>
                <td style="padding:0 32px 20px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                        <?php foreach ( $data['top_searches'] as $row ) : ?>
                        <tr>
                            <td style="padding:8px 0;border-top:1px solid #f0edf8;font-size:0.95rem;color:#231a4f;font-weight:600;"><?php echo esc_html( $row->query ); ?></td>
                            <td style="padding:8px 0;border-top:1px solid #f0edf8;font-size:0.85rem;color:#8a83a1;text-align:right;">
                                <?php
                                /* translators: %s: times a search was performed */
                                printf( esc_html__( '%s times', 'ai-search' ), esc_html( number_format_i18n( (int) $row->hits ) ) );
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </td>
            </tr>
            <?php endif; ?>

            <?php if ( ! empty( $data['top_missing'] ) ) : ?>
            <tr>
                <td style="padding:0 32px 8px;">
                    <h2 style="margin:0 0 6px;font-size:1rem;color:#231a4f;font-weight:700;"><?php esc_html_e( 'Shoppers searched for these and found nothing', 'ai-search' ); ?></h2>
                    <p style="margin:0 0 10px;font-size:0.85rem;color:#6b7280;line-height:1.5;"><?php esc_html_e( 'Clearest signal of what your catalogue is missing.', 'ai-search' ); ?></p>
                </td>
            </tr>
            <tr>
                <td style="padding:0 32px 20px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                        <?php foreach ( $data['top_missing'] as $row ) : ?>
                        <tr>
                            <td style="padding:8px 0;border-top:1px solid #f0edf8;font-size:0.95rem;color:#231a4f;font-weight:600;"><?php echo esc_html( $row->query ); ?></td>
                            <td style="padding:8px 0;border-top:1px solid #f0edf8;font-size:0.85rem;color:#8a83a1;text-align:right;">
                                <?php
                                /* translators: %s: times a search was performed */
                                printf( esc_html__( '%s times', 'ai-search' ), esc_html( number_format_i18n( (int) $row->hits ) ) );
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </td>
            </tr>
            <?php endif; ?>

            <tr>
                <td style="padding:8px 32px 24px;text-align:center;">
                    <a href="<?php echo esc_url( $data['insights_url'] ); ?>" style="display:inline-block;padding:10px 20px;border:1px solid #372696;color:#372696;border-radius:999px;text-decoration:none;font-size:0.9rem;font-weight:600;"><?php esc_html_e( 'See full Insights &rarr;', 'ai-search' ); ?></a>
                </td>
            </tr>

            <?php if ( ! empty( $data['is_free'] ) ) : ?>
            <tr>
                <td style="padding:24px 32px 28px;background:linear-gradient(180deg,#f9f9f9 0%,#fbeef9 50%,#f1eefc 100%);border-top:1px solid #e6e2f5;">
                    <h2 style="margin:0 0 8px;color:#231a4f;font-size:1.1rem;font-weight:700;line-height:1.3;"><?php esc_html_e( 'Want even better results?', 'ai-search' ); ?></h2>
                    <p style="margin:0 0 16px;color:#6b7280;font-size:0.95rem;line-height:1.55;"><?php esc_html_e( 'Standard adds Fast Search (cloud-hosted ranking), 10x the embedding quota, the larger embedding model and priority email support. Try it free for 14 days - cancel any time from the billing portal.', 'ai-search' ); ?></p>
                    <a href="<?php echo esc_url( $data['upgrade_url'] ); ?>" style="display:inline-block;padding:12px 24px;background:linear-gradient(135deg,#372696 0%,#f877e5 100%);color:#fff;border-radius:999px;text-decoration:none;font-size:0.95rem;font-weight:700;box-shadow:0 6px 22px rgba(55,38,150,0.2);"><?php esc_html_e( 'Start 14-day free trial &rarr;', 'ai-search' ); ?></a>
                </td>
            </tr>
            <?php endif; ?>

            <tr>
                <td style="padding:18px 32px;background:#faf9fc;border-top:1px solid #f0edf8;color:#8a83a1;font-size:0.78rem;line-height:1.5;text-align:center;">
                    <?php
                    /* translators: %s: site URL */
                    printf( esc_html__( "You're receiving this because you're the admin of %s.", 'ai-search' ), '<a href="' . esc_url( $data['site_url'] ) . '" style="color:#372696;text-decoration:underline;">' . esc_html( $data['site_url'] ) . '</a>' );
                    ?>
                    <br>
                    <a href="<?php echo esc_url( $data['unsub_url'] ); ?>" style="color:#372696;text-decoration:underline;"><?php esc_html_e( 'Unsubscribe from weekly summary', 'ai-search' ); ?></a>
                </td>
            </tr>
        </table>
    </td></tr>
</table>
</body></html>
