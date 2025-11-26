<?php
/**
 * Settings page view
 *
 * @package BrokenLinkChecker
 */

if ( ! defined( 'WPINC' ) ) {
    die;
}
?>

<div class="wrap">
    <h1><?php esc_html_e( 'Broken Link Checker Settings', 'broken-link-checker' ); ?></h1>

    <form method="post" action="options.php">
        <?php
        settings_fields( 'blc_options_group' );
        do_settings_sections( 'blc-settings' );
        submit_button();
        ?>
    </form>

    <hr>

    <div class="blc-tools">
        <h2><?php esc_html_e( 'Tools', 'broken-link-checker' ); ?></h2>

        <div class="blc-tool-section">
            <h3><?php esc_html_e( 'Manual Scan', 'broken-link-checker' ); ?></h3>
            <p><?php esc_html_e( 'Manually trigger a scan of your content for links.', 'broken-link-checker' ); ?></p>
            <button type="button" class="button" id="blc-start-scan">
                <?php esc_html_e( 'Start Scan', 'broken-link-checker' ); ?>
            </button>
            <span class="spinner" id="blc-scan-spinner"></span>
            <div id="blc-scan-result"></div>
        </div>

        <div class="blc-tool-section">
            <h3><?php esc_html_e( 'Plugin Information', 'broken-link-checker' ); ?></h3>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Version:', 'broken-link-checker' ); ?></th>
                    <td><?php echo esc_html( BLC_VERSION ); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Database Version:', 'broken-link-checker' ); ?></th>
                    <td><?php echo esc_html( get_option( 'blc_db_version', 'N/A' ) ); ?></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Total Links Tracked:', 'broken-link-checker' ); ?></th>
                    <td>
                        <?php
                        $database = new BLC_Database();
                        $counts = $database->get_link_counts();
                        echo esc_html( $counts['total'] );
                        ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('#blc-start-scan').on('click', function() {
        var button = $(this);
        var spinner = $('#blc-scan-spinner');
        var result = $('#blc-scan-result');

        button.prop('disabled', true);
        spinner.addClass('is-active');
        result.html('');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'blc_start_scan',
                nonce: '<?php echo esc_js( wp_create_nonce( 'blc_ajax' ) ); ?>'
            },
            success: function(response) {
                if (response.success) {
                    result.html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
                } else {
                    result.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
                }
            },
            error: function() {
                result.html('<div class="notice notice-error"><p>An error occurred.</p></div>');
            },
            complete: function() {
                button.prop('disabled', false);
                spinner.removeClass('is-active');
            }
        });
    });
});
</script>
