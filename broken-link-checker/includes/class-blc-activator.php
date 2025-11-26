<?php
/**
 * Fired during plugin activation
 *
 * @package BrokenLinkChecker
 */

class BLC_Activator {

    /**
     * Activate the plugin.
     *
     * Creates database tables and sets default options.
     */
    public static function activate( $network_wide = false ) {
        if ( is_multisite() && $network_wide ) {
            // Get all blogs in the network
            $blog_ids = get_sites( array( 'fields' => 'ids' ) );

            foreach ( $blog_ids as $blog_id ) {
                switch_to_blog( $blog_id );
                self::activate_single_site();
                restore_current_blog();
            }
        } else {
            self::activate_single_site();
        }
    }

    /**
     * Activate on a single site.
     */
    private static function activate_single_site() {
        self::create_tables();
        self::set_default_options();
        self::schedule_scan();
    }

    /**
     * Create plugin database tables.
     */
    private static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Table for storing links
        $links_table = $wpdb->prefix . 'blc_links';
        $sql_links = "CREATE TABLE IF NOT EXISTS $links_table (
            link_id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            url varchar(2083) NOT NULL,
            final_url varchar(2083) DEFAULT NULL,
            redirect_count int(11) DEFAULT 0,
            http_code int(11) DEFAULT 0,
            status_text varchar(255) DEFAULT NULL,
            status enum('ok','broken','warning','dismissed') DEFAULT 'ok',
            link_type enum('link','image','video','embed') DEFAULT 'link',
            first_failure datetime DEFAULT NULL,
            last_check datetime DEFAULT NULL,
            last_check_attempt datetime DEFAULT NULL,
            check_count int(11) DEFAULT 0,
            broken boolean DEFAULT 0,
            false_positive boolean DEFAULT 0,
            may_recheck boolean DEFAULT 1,
            being_checked boolean DEFAULT 0,
            timeout boolean DEFAULT 0,
            log text,
            PRIMARY KEY  (link_id),
            KEY url (url(191)),
            KEY status (status),
            KEY broken (broken),
            KEY last_check (last_check)
        ) $charset_collate;";

        // Table for storing link instances (where links appear)
        $instances_table = $wpdb->prefix . 'blc_instances';
        $sql_instances = "CREATE TABLE IF NOT EXISTS $instances_table (
            instance_id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            link_id bigint(20) UNSIGNED NOT NULL,
            container_id bigint(20) UNSIGNED NOT NULL,
            container_type varchar(40) NOT NULL DEFAULT 'post',
            link_text text,
            parser_type varchar(40) NOT NULL DEFAULT 'html',
            container_field varchar(250) NOT NULL DEFAULT '',
            link_context text,
            raw_url varchar(2083) NOT NULL,
            PRIMARY KEY  (instance_id),
            KEY link_id (link_id),
            KEY container_type (container_type),
            KEY container_id (container_id),
            KEY parser_type (parser_type)
        ) $charset_collate;";

        // Table for sync records
        $synch_table = $wpdb->prefix . 'blc_synch';
        $sql_synch = "CREATE TABLE IF NOT EXISTS $synch_table (
            container_id bigint(20) UNSIGNED NOT NULL,
            container_type varchar(40) NOT NULL,
            synched boolean NOT NULL DEFAULT 0,
            last_synch datetime DEFAULT NULL,
            PRIMARY KEY  (container_type, container_id),
            KEY synched (synched)
        ) $charset_collate;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql_links );
        dbDelta( $sql_instances );
        dbDelta( $sql_synch );

        // Store the database version
        update_option( 'blc_db_version', BLC_VERSION );
    }

    /**
     * Set default plugin options.
     */
    private static function set_default_options() {
        $default_options = array(
            'enabled' => true,
            'check_posts' => true,
            'check_pages' => true,
            'check_comments' => true,
            'check_images' => true,
            'check_threshold' => 72, // Hours between checks
            'timeout' => 30,
            'max_execution_time' => 300,
            'server_load_limit' => 4,
            'recheck_count' => 3,
            'recheck_threshold' => 30, // Days
            'mark_broken_links' => true,
            'broken_link_css' => 'background-color: #ffcccc; border-bottom: 1px solid #ff0000;',
            'removed_link_css' => 'text-decoration: line-through;',
            'nofollow_broken_links' => true,
            'exclusion_list' => array(),
            'send_email_notifications' => false,
            'notification_email' => get_option('admin_email'),
            'notification_schedule' => 'daily',
            'custom_fields' => array(),
            'scan_interval' => 'hourly',
        );

        if ( ! get_option( 'blc_options' ) ) {
            add_option( 'blc_options', $default_options );
        }
    }

    /**
     * Schedule the automated scan.
     */
    private static function schedule_scan() {
        if ( ! wp_next_scheduled( 'blc_cron_check_links' ) ) {
            wp_schedule_event( time(), 'hourly', 'blc_cron_check_links' );
        }

        if ( ! wp_next_scheduled( 'blc_cron_email_notifications' ) ) {
            wp_schedule_event( time(), 'daily', 'blc_cron_email_notifications' );
        }
    }
}
