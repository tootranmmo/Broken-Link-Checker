<?php
/**
 * Links management page view
 *
 * @package BrokenLinkChecker
 */

if ( ! defined( 'WPINC' ) ) {
    die;
}
?>

<div class="wrap">
    <h1><?php esc_html_e( 'Broken Link Checker', 'broken-link-checker' ); ?></h1>

    <div class="blc-header">
        <div class="blc-stats-summary">
            <span class="blc-stat-item">
                <strong><?php echo esc_html( $counts['total'] ); ?></strong> <?php esc_html_e( 'Total Links', 'broken-link-checker' ); ?>
            </span>
            <span class="blc-stat-item blc-broken">
                <strong><?php echo esc_html( $counts['broken'] ); ?></strong> <?php esc_html_e( 'Broken', 'broken-link-checker' ); ?>
            </span>
            <span class="blc-stat-item blc-ok">
                <strong><?php echo esc_html( $counts['ok'] ); ?></strong> <?php esc_html_e( 'Working', 'broken-link-checker' ); ?>
            </span>
            <span class="blc-stat-item">
                <strong><?php echo esc_html( $counts['dismissed'] ); ?></strong> <?php esc_html_e( 'Dismissed', 'broken-link-checker' ); ?>
            </span>
        </div>
        <div class="blc-export-buttons">
            <?php $export_nonce = wp_create_nonce( 'blc_export' ); ?>
            <a href="<?php echo esc_url( add_query_arg( array( 'blc_export' => '1', 'format' => 'csv', 'filter' => $filter, 'nonce' => $export_nonce ) ) ); ?>" class="button">
                <span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export CSV', 'broken-link-checker' ); ?>
            </a>
            <a href="<?php echo esc_url( add_query_arg( array( 'blc_export' => '1', 'format' => 'excel', 'filter' => $filter, 'nonce' => $export_nonce ) ) ); ?>" class="button">
                <span class="dashicons dashicons-media-spreadsheet"></span> <?php esc_html_e( 'Export Excel', 'broken-link-checker' ); ?>
            </a>
            <a href="<?php echo esc_url( add_query_arg( array( 'blc_export' => '1', 'format' => 'pdf', 'filter' => $filter, 'nonce' => $export_nonce ) ) ); ?>" class="button">
                <span class="dashicons dashicons-pdf"></span> <?php esc_html_e( 'Generate Report', 'broken-link-checker' ); ?>
            </a>
        </div>
    </div>

    <div class="blc-filters">
        <ul class="subsubsub">
            <li>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=broken-link-checker&filter=all' ) ); ?>" <?php echo $filter === 'all' ? 'class="current"' : ''; ?>>
                    <?php esc_html_e( 'All', 'broken-link-checker' ); ?>
                    <span class="count">(<?php echo esc_html( $counts['total'] ); ?>)</span>
                </a> |
            </li>
            <li>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=broken-link-checker&filter=broken' ) ); ?>" <?php echo $filter === 'broken' ? 'class="current"' : ''; ?>>
                    <?php esc_html_e( 'Broken', 'broken-link-checker' ); ?>
                    <span class="count">(<?php echo esc_html( $counts['broken'] ); ?>)</span>
                </a> |
            </li>
            <li>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=broken-link-checker&filter=dismissed' ) ); ?>" <?php echo $filter === 'dismissed' ? 'class="current"' : ''; ?>>
                    <?php esc_html_e( 'Dismissed', 'broken-link-checker' ); ?>
                    <span class="count">(<?php echo esc_html( $counts['dismissed'] ); ?>)</span>
                </a>
            </li>
        </ul>

        <form method="get" class="blc-search-form">
            <input type="hidden" name="page" value="broken-link-checker">
            <input type="hidden" name="filter" value="<?php echo esc_attr( $filter ); ?>">
            <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search URLs...', 'broken-link-checker' ); ?>">
            <button type="submit" class="button"><?php esc_html_e( 'Search', 'broken-link-checker' ); ?></button>
        </form>
    </div>

    <?php if ( ! empty( $links ) ) : ?>
        <form method="post" id="blc-links-form">
            <div class="blc-bulk-actions">
                <select name="bulk_action" id="blc-bulk-action">
                    <option value=""><?php esc_html_e( 'Bulk Actions', 'broken-link-checker' ); ?></option>
                    <option value="recheck"><?php esc_html_e( 'Recheck', 'broken-link-checker' ); ?></option>
                    <option value="dismiss"><?php esc_html_e( 'Dismiss', 'broken-link-checker' ); ?></option>
                    <option value="delete"><?php esc_html_e( 'Delete', 'broken-link-checker' ); ?></option>
                </select>
                <button type="button" class="button" id="blc-apply-bulk"><?php esc_html_e( 'Apply', 'broken-link-checker' ); ?></button>
            </div>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <td class="manage-column column-cb check-column">
                            <input type="checkbox" id="blc-select-all">
                        </td>
                        <th><?php esc_html_e( 'URL', 'broken-link-checker' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'broken-link-checker' ); ?></th>
                        <th><?php esc_html_e( 'Type', 'broken-link-checker' ); ?></th>
                        <th><?php esc_html_e( 'Last Checked', 'broken-link-checker' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'broken-link-checker' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $links as $link ) : ?>
                        <tr data-link-id="<?php echo esc_attr( $link->link_id ); ?>">
                            <th class="check-column">
                                <input type="checkbox" class="blc-link-checkbox" value="<?php echo esc_attr( $link->link_id ); ?>">
                            </th>
                            <td class="blc-url-column">
                                <div class="blc-url-wrapper">
                                    <a href="<?php echo esc_url( $link->url ); ?>" target="_blank" rel="noopener" class="blc-url">
                                        <?php echo esc_html( $link->url ); ?>
                                    </a>
                                    <?php
                                    $instances = $this->database->get_instances( $link->link_id );
                                    if ( ! empty( $instances ) ) :
                                        ?>
                                        <div class="blc-instances">
                                            <?php esc_html_e( 'Found in:', 'broken-link-checker' ); ?>
                                            <?php foreach ( $instances as $instance ) : ?>
                                                <?php if ( $instance->container_type === 'post' ) : ?>
                                                    <a href="<?php echo esc_url( get_edit_post_link( $instance->container_id ) ); ?>">
                                                        <?php echo esc_html( get_the_title( $instance->container_id ) ); ?>
                                                    </a>
                                                <?php elseif ( $instance->container_type === 'comment' ) : ?>
                                                    <a href="<?php echo esc_url( get_edit_comment_link( $instance->container_id ) ); ?>">
                                                        <?php esc_html_e( 'Comment', 'broken-link-checker' ); ?> #<?php echo esc_html( $instance->container_id ); ?>
                                                    </a>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="blc-status-column">
                                <span class="blc-status blc-status-<?php echo esc_attr( $link->status ); ?>">
                                    <?php if ( $link->broken ) : ?>
                                        <?php esc_html_e( 'Broken', 'broken-link-checker' ); ?>
                                        (<?php echo esc_html( $link->http_code ); ?>)
                                    <?php elseif ( $link->status === 'dismissed' ) : ?>
                                        <?php esc_html_e( 'Dismissed', 'broken-link-checker' ); ?>
                                    <?php else : ?>
                                        <?php esc_html_e( 'OK', 'broken-link-checker' ); ?>
                                        (<?php echo esc_html( $link->http_code ); ?>)
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td class="blc-type-column">
                                <?php echo esc_html( ucfirst( $link->link_type ) ); ?>
                            </td>
                            <td class="blc-date-column">
                                <?php
                                if ( $link->last_check ) {
                                    echo esc_html( human_time_diff( strtotime( $link->last_check ), current_time( 'timestamp' ) ) );
                                    echo ' ' . esc_html__( 'ago', 'broken-link-checker' );
                                } else {
                                    esc_html_e( 'Never', 'broken-link-checker' );
                                }
                                ?>
                            </td>
                            <td class="blc-actions-column">
                                <button type="button" class="button button-small blc-check-link" data-link-id="<?php echo esc_attr( $link->link_id ); ?>">
                                    <?php esc_html_e( 'Recheck', 'broken-link-checker' ); ?>
                                </button>
                                <?php if ( $link->broken ) : ?>
                                    <button type="button" class="button button-small blc-edit-link" data-link-id="<?php echo esc_attr( $link->link_id ); ?>">
                                        <?php esc_html_e( 'Edit', 'broken-link-checker' ); ?>
                                    </button>
                                    <button type="button" class="button button-small blc-unlink" data-link-id="<?php echo esc_attr( $link->link_id ); ?>">
                                        <?php esc_html_e( 'Unlink', 'broken-link-checker' ); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if ( $link->status === 'dismissed' ) : ?>
                                    <button type="button" class="button button-small blc-undismiss" data-link-id="<?php echo esc_attr( $link->link_id ); ?>">
                                        <?php esc_html_e( 'Restore', 'broken-link-checker' ); ?>
                                    </button>
                                <?php else : ?>
                                    <button type="button" class="button button-small blc-dismiss" data-link-id="<?php echo esc_attr( $link->link_id ); ?>">
                                        <?php esc_html_e( 'Dismiss', 'broken-link-checker' ); ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </form>
    <?php else : ?>
        <div class="blc-no-links">
            <?php if ( $filter === 'broken' ) : ?>
                <p><?php esc_html_e( 'No broken links found. Great job!', 'broken-link-checker' ); ?></p>
            <?php else : ?>
                <p><?php esc_html_e( 'No links found.', 'broken-link-checker' ); ?></p>
                <p><?php esc_html_e( 'Links will appear here as they are scanned from your posts, pages, and comments.', 'broken-link-checker' ); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Edit Link Modal -->
<div id="blc-edit-modal" class="blc-modal" style="display: none;">
    <div class="blc-modal-content">
        <span class="blc-modal-close">&times;</span>
        <h2><?php esc_html_e( 'Edit Link', 'broken-link-checker' ); ?></h2>
        <div class="blc-modal-body">
            <label for="blc-new-url"><?php esc_html_e( 'New URL:', 'broken-link-checker' ); ?></label>
            <input type="text" id="blc-new-url" class="regular-text">
            <input type="hidden" id="blc-edit-link-id">
        </div>
        <div class="blc-modal-footer">
            <button type="button" class="button button-primary" id="blc-save-link"><?php esc_html_e( 'Save', 'broken-link-checker' ); ?></button>
            <button type="button" class="button" id="blc-cancel-edit"><?php esc_html_e( 'Cancel', 'broken-link-checker' ); ?></button>
        </div>
    </div>
</div>
