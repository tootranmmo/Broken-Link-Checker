<?php
/**
 * Dashboard widget functionality
 *
 * @package BrokenLinkChecker
 */

class BLC_Dashboard {

    /**
     * Add dashboard widget.
     */
    public function add_dashboard_widget() {
        if ( ! current_user_can( 'edit_posts' ) ) {
            return;
        }

        wp_add_dashboard_widget(
            'blc_dashboard_widget',
            __( 'Broken Link Checker', 'broken-link-checker' ),
            array( $this, 'display_dashboard_widget' )
        );
    }

    /**
     * Display dashboard widget.
     */
    public function display_dashboard_widget() {
        $database = new BLC_Database();
        $counts = $database->get_link_counts();
        $broken_links = $database->get_broken_links( array( 'limit' => 5 ) );

        ?>
        <div class="blc-dashboard-widget">
            <div class="blc-stats">
                <div class="blc-stat">
                    <span class="blc-stat-number"><?php echo esc_html( $counts['total'] ); ?></span>
                    <span class="blc-stat-label"><?php esc_html_e( 'Total Links', 'broken-link-checker' ); ?></span>
                </div>
                <div class="blc-stat blc-stat-broken">
                    <span class="blc-stat-number"><?php echo esc_html( $counts['broken'] ); ?></span>
                    <span class="blc-stat-label"><?php esc_html_e( 'Broken', 'broken-link-checker' ); ?></span>
                </div>
                <div class="blc-stat blc-stat-ok">
                    <span class="blc-stat-number"><?php echo esc_html( $counts['ok'] ); ?></span>
                    <span class="blc-stat-label"><?php esc_html_e( 'Working', 'broken-link-checker' ); ?></span>
                </div>
            </div>

            <?php if ( ! empty( $broken_links ) ) : ?>
                <div class="blc-recent-broken">
                    <h4><?php esc_html_e( 'Recent Broken Links', 'broken-link-checker' ); ?></h4>
                    <ul>
                        <?php foreach ( $broken_links as $link ) : ?>
                            <li>
                                <span class="blc-link-url" title="<?php echo esc_attr( $link->url ); ?>">
                                    <?php echo esc_html( $this->truncate_url( $link->url, 50 ) ); ?>
                                </span>
                                <span class="blc-http-code"><?php echo esc_html( $link->http_code ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="blc-view-all">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=broken-link-checker' ) ); ?>" class="button button-primary">
                            <?php esc_html_e( 'View All Broken Links', 'broken-link-checker' ); ?>
                        </a>
                    </p>
                </div>
            <?php else : ?>
                <p class="blc-no-broken">
                    <?php esc_html_e( 'No broken links found. Great job!', 'broken-link-checker' ); ?>
                </p>
            <?php endif; ?>
        </div>
        <style>
            .blc-stats {
                display: flex;
                gap: 20px;
                margin-bottom: 20px;
            }
            .blc-stat {
                flex: 1;
                text-align: center;
                padding: 15px;
                background: #f0f0f1;
                border-radius: 4px;
            }
            .blc-stat-number {
                display: block;
                font-size: 32px;
                font-weight: bold;
                line-height: 1;
                margin-bottom: 5px;
            }
            .blc-stat-label {
                display: block;
                font-size: 13px;
                color: #646970;
            }
            .blc-stat-broken .blc-stat-number {
                color: #d63638;
            }
            .blc-stat-ok .blc-stat-number {
                color: #00a32a;
            }
            .blc-recent-broken h4 {
                margin-top: 0;
            }
            .blc-recent-broken ul {
                margin: 0;
            }
            .blc-recent-broken li {
                display: flex;
                justify-content: space-between;
                padding: 8px 0;
                border-bottom: 1px solid #f0f0f1;
            }
            .blc-link-url {
                flex: 1;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .blc-http-code {
                margin-left: 10px;
                color: #d63638;
                font-weight: bold;
            }
            .blc-view-all {
                margin-top: 15px;
                text-align: center;
            }
            .blc-no-broken {
                text-align: center;
                color: #00a32a;
                font-weight: bold;
            }
        </style>
        <?php
    }

    /**
     * Truncate URL for display.
     *
     * @param string $url URL to truncate.
     * @param int $length Maximum length.
     * @return string Truncated URL.
     */
    private function truncate_url( $url, $length = 50 ) {
        if ( strlen( $url ) <= $length ) {
            return $url;
        }

        return substr( $url, 0, $length - 3 ) . '...';
    }
}
