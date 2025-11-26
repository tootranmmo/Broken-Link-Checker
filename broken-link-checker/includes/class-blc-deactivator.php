<?php
/**
 * Fired during plugin deactivation
 *
 * @package BrokenLinkChecker
 */

class BLC_Deactivator {

    /**
     * Deactivate the plugin.
     *
     * Clears scheduled events.
     */
    public static function deactivate() {
        // Clear scheduled hooks
        wp_clear_scheduled_hook( 'blc_cron_check_links' );
        wp_clear_scheduled_hook( 'blc_cron_email_notifications' );
    }
}
