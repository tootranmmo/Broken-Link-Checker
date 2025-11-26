<?php
/**
 * Webhook integrations class
 *
 * @package BrokenLinkChecker
 */

class BLC_Webhooks {

    /**
     * Database instance.
     *
     * @var BLC_Database
     */
    private $database;

    /**
     * Constructor.
     */
    public function __construct() {
        $this->database = new BLC_Database();
    }

    /**
     * Send notification when broken links are found.
     *
     * @param int $link_id Link ID.
     * @param array $result Check result.
     */
    public function notify_broken_link( $link_id, $result ) {
        $options = get_option( 'blc_options' );

        if ( empty( $options['webhook_enabled'] ) ) {
            return;
        }

        $link = $this->database->get_link( $link_id );
        if ( ! $link || ! $link->broken ) {
            return;
        }

        $instances = $this->database->get_instances( $link_id );
        $found_in = array();

        foreach ( $instances as $instance ) {
            if ( $instance->container_type === 'post' ) {
                $post = get_post( $instance->container_id );
                if ( $post ) {
                    $found_in[] = array(
                        'title' => $post->post_title,
                        'url' => get_permalink( $post->ID ),
                    );
                }
            }
        }

        $message_data = array(
            'site_name' => get_bloginfo( 'name' ),
            'site_url' => home_url(),
            'broken_url' => $link->url,
            'http_code' => $link->http_code,
            'status_text' => $link->status_text,
            'found_in' => $found_in,
            'admin_url' => admin_url( 'admin.php?page=broken-link-checker' ),
        );

        // Send to configured services
        if ( ! empty( $options['slack_webhook_url'] ) ) {
            $this->send_to_slack( $options['slack_webhook_url'], $message_data );
        }

        if ( ! empty( $options['discord_webhook_url'] ) ) {
            $this->send_to_discord( $options['discord_webhook_url'], $message_data );
        }

        if ( ! empty( $options['telegram_bot_token'] ) && ! empty( $options['telegram_chat_id'] ) ) {
            $this->send_to_telegram( $options['telegram_bot_token'], $options['telegram_chat_id'], $message_data );
        }

        // Custom webhook
        if ( ! empty( $options['custom_webhook_url'] ) ) {
            $this->send_to_custom_webhook( $options['custom_webhook_url'], $message_data );
        }
    }

    /**
     * Send notification to Slack.
     *
     * @param string $webhook_url Slack webhook URL.
     * @param array $data Message data.
     */
    private function send_to_slack( $webhook_url, $data ) {
        $found_in_text = '';
        if ( ! empty( $data['found_in'] ) ) {
            foreach ( $data['found_in'] as $location ) {
                $found_in_text .= "\n• <{$location['url']}|{$location['title']}>";
            }
        }

        $message = array(
            'username' => 'Broken Link Checker',
            'icon_emoji' => ':warning:',
            'attachments' => array(
                array(
                    'color' => 'danger',
                    'title' => 'Broken Link Detected',
                    'text' => "*Site:* {$data['site_name']}\n*URL:* {$data['broken_url']}\n*HTTP Code:* {$data['http_code']}\n*Status:* {$data['status_text']}",
                    'fields' => array(
                        array(
                            'title' => 'Found In',
                            'value' => $found_in_text ? $found_in_text : 'N/A',
                            'short' => false,
                        ),
                    ),
                    'actions' => array(
                        array(
                            'type' => 'button',
                            'text' => 'View Dashboard',
                            'url' => $data['admin_url'],
                        ),
                    ),
                ),
            ),
        );

        wp_remote_post( $webhook_url, array(
            'body' => json_encode( $message ),
            'headers' => array( 'Content-Type' => 'application/json' ),
            'timeout' => 15,
        ) );
    }

    /**
     * Send notification to Discord.
     *
     * @param string $webhook_url Discord webhook URL.
     * @param array $data Message data.
     */
    private function send_to_discord( $webhook_url, $data ) {
        $found_in_text = '';
        if ( ! empty( $data['found_in'] ) ) {
            foreach ( $data['found_in'] as $location ) {
                $found_in_text .= "[{$location['title']}]({$location['url']})\n";
            }
        }

        $message = array(
            'username' => 'Broken Link Checker',
            'avatar_url' => 'https://cdn-icons-png.flaticon.com/512/3064/3064197.png',
            'embeds' => array(
                array(
                    'title' => '⚠️ Broken Link Detected',
                    'color' => 15158332, // Red color
                    'fields' => array(
                        array(
                            'name' => 'Site',
                            'value' => $data['site_name'],
                            'inline' => true,
                        ),
                        array(
                            'name' => 'HTTP Code',
                            'value' => $data['http_code'],
                            'inline' => true,
                        ),
                        array(
                            'name' => 'Broken URL',
                            'value' => $data['broken_url'],
                            'inline' => false,
                        ),
                        array(
                            'name' => 'Status',
                            'value' => $data['status_text'],
                            'inline' => true,
                        ),
                        array(
                            'name' => 'Found In',
                            'value' => $found_in_text ? $found_in_text : 'N/A',
                            'inline' => false,
                        ),
                    ),
                    'footer' => array(
                        'text' => 'Broken Link Checker Plugin',
                    ),
                    'timestamp' => current_time( 'c' ),
                ),
            ),
        );

        wp_remote_post( $webhook_url, array(
            'body' => json_encode( $message ),
            'headers' => array( 'Content-Type' => 'application/json' ),
            'timeout' => 15,
        ) );
    }

    /**
     * Send notification to Telegram.
     *
     * @param string $bot_token Telegram bot token.
     * @param string $chat_id Telegram chat ID.
     * @param array $data Message data.
     */
    private function send_to_telegram( $bot_token, $chat_id, $data ) {
        $found_in_text = '';
        if ( ! empty( $data['found_in'] ) ) {
            foreach ( $data['found_in'] as $location ) {
                $found_in_text .= "• {$location['title']}: {$location['url']}\n";
            }
        }

        $message = "🔴 *Broken Link Detected*\n\n"
            . "*Site:* {$data['site_name']}\n"
            . "*URL:* `{$data['broken_url']}`\n"
            . "*HTTP Code:* {$data['http_code']}\n"
            . "*Status:* {$data['status_text']}\n\n"
            . "*Found In:*\n"
            . ( $found_in_text ? $found_in_text : 'N/A' ) . "\n\n"
            . "[View Dashboard]({$data['admin_url']})";

        $api_url = "https://api.telegram.org/bot{$bot_token}/sendMessage";

        wp_remote_post( $api_url, array(
            'body' => array(
                'chat_id' => $chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'disable_web_page_preview' => true,
            ),
            'timeout' => 15,
        ) );
    }

    /**
     * Send notification to custom webhook.
     *
     * @param string $webhook_url Custom webhook URL.
     * @param array $data Message data.
     */
    private function send_to_custom_webhook( $webhook_url, $data ) {
        $payload = array(
            'event' => 'broken_link_detected',
            'timestamp' => current_time( 'c' ),
            'site' => array(
                'name' => $data['site_name'],
                'url' => $data['site_url'],
            ),
            'link' => array(
                'url' => $data['broken_url'],
                'http_code' => $data['http_code'],
                'status_text' => $data['status_text'],
            ),
            'found_in' => $data['found_in'],
            'admin_url' => $data['admin_url'],
        );

        wp_remote_post( $webhook_url, array(
            'body' => json_encode( $payload ),
            'headers' => array( 'Content-Type' => 'application/json' ),
            'timeout' => 15,
        ) );
    }

    /**
     * Send daily summary to webhooks.
     */
    public function send_daily_summary() {
        $options = get_option( 'blc_options' );

        if ( empty( $options['webhook_enabled'] ) || empty( $options['webhook_daily_summary'] ) ) {
            return;
        }

        $counts = $this->database->get_link_counts();

        if ( $counts['broken'] === 0 ) {
            return;
        }

        $message_data = array(
            'site_name' => get_bloginfo( 'name' ),
            'site_url' => home_url(),
            'total_links' => $counts['total'],
            'broken_links' => $counts['broken'],
            'ok_links' => $counts['ok'],
            'admin_url' => admin_url( 'admin.php?page=broken-link-checker' ),
        );

        // Send to configured services
        if ( ! empty( $options['slack_webhook_url'] ) ) {
            $this->send_summary_to_slack( $options['slack_webhook_url'], $message_data );
        }

        if ( ! empty( $options['discord_webhook_url'] ) ) {
            $this->send_summary_to_discord( $options['discord_webhook_url'], $message_data );
        }

        if ( ! empty( $options['telegram_bot_token'] ) && ! empty( $options['telegram_chat_id'] ) ) {
            $this->send_summary_to_telegram( $options['telegram_bot_token'], $options['telegram_chat_id'], $message_data );
        }
    }

    /**
     * Send summary to Slack.
     *
     * @param string $webhook_url Slack webhook URL.
     * @param array $data Message data.
     */
    private function send_summary_to_slack( $webhook_url, $data ) {
        $message = array(
            'username' => 'Broken Link Checker',
            'icon_emoji' => ':chart_with_upwards_trend:',
            'attachments' => array(
                array(
                    'color' => $data['broken_links'] > 0 ? 'warning' : 'good',
                    'title' => 'Daily Link Status Summary',
                    'text' => "*Site:* {$data['site_name']}",
                    'fields' => array(
                        array(
                            'title' => 'Total Links',
                            'value' => $data['total_links'],
                            'short' => true,
                        ),
                        array(
                            'title' => 'Broken Links',
                            'value' => $data['broken_links'],
                            'short' => true,
                        ),
                        array(
                            'title' => 'Working Links',
                            'value' => $data['ok_links'],
                            'short' => true,
                        ),
                    ),
                    'actions' => array(
                        array(
                            'type' => 'button',
                            'text' => 'View Dashboard',
                            'url' => $data['admin_url'],
                        ),
                    ),
                ),
            ),
        );

        wp_remote_post( $webhook_url, array(
            'body' => json_encode( $message ),
            'headers' => array( 'Content-Type' => 'application/json' ),
            'timeout' => 15,
        ) );
    }

    /**
     * Send summary to Discord.
     *
     * @param string $webhook_url Discord webhook URL.
     * @param array $data Message data.
     */
    private function send_summary_to_discord( $webhook_url, $data ) {
        $color = $data['broken_links'] > 0 ? 16744192 : 5025616; // Orange or green

        $message = array(
            'username' => 'Broken Link Checker',
            'embeds' => array(
                array(
                    'title' => '📊 Daily Link Status Summary',
                    'color' => $color,
                    'fields' => array(
                        array(
                            'name' => 'Site',
                            'value' => $data['site_name'],
                            'inline' => false,
                        ),
                        array(
                            'name' => 'Total Links',
                            'value' => (string) $data['total_links'],
                            'inline' => true,
                        ),
                        array(
                            'name' => 'Broken Links',
                            'value' => (string) $data['broken_links'],
                            'inline' => true,
                        ),
                        array(
                            'name' => 'Working Links',
                            'value' => (string) $data['ok_links'],
                            'inline' => true,
                        ),
                    ),
                    'timestamp' => current_time( 'c' ),
                ),
            ),
        );

        wp_remote_post( $webhook_url, array(
            'body' => json_encode( $message ),
            'headers' => array( 'Content-Type' => 'application/json' ),
            'timeout' => 15,
        ) );
    }

    /**
     * Send summary to Telegram.
     *
     * @param string $bot_token Telegram bot token.
     * @param string $chat_id Telegram chat ID.
     * @param array $data Message data.
     */
    private function send_summary_to_telegram( $bot_token, $chat_id, $data ) {
        $emoji = $data['broken_links'] > 0 ? '⚠️' : '✅';

        $message = "{$emoji} *Daily Link Status Summary*\n\n"
            . "*Site:* {$data['site_name']}\n"
            . "*Total Links:* {$data['total_links']}\n"
            . "*Broken Links:* {$data['broken_links']}\n"
            . "*Working Links:* {$data['ok_links']}\n\n"
            . "[View Dashboard]({$data['admin_url']})";

        $api_url = "https://api.telegram.org/bot{$bot_token}/sendMessage";

        wp_remote_post( $api_url, array(
            'body' => array(
                'chat_id' => $chat_id,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'disable_web_page_preview' => true,
            ),
            'timeout' => 15,
        ) );
    }
}
