<?php
/**
 * Admin area functionality
 *
 * @package BrokenLinkChecker
 */

class BLC_Admin {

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
     * Add menu pages.
     */
    public function add_menu_pages() {
        add_menu_page(
            __( 'Broken Link Checker', 'broken-link-checker' ),
            __( 'Link Checker', 'broken-link-checker' ),
            'edit_posts',
            'broken-link-checker',
            array( $this, 'display_links_page' ),
            'dashicons-admin-links',
            75
        );

        add_submenu_page(
            'broken-link-checker',
            __( 'Broken Links', 'broken-link-checker' ),
            __( 'Broken Links', 'broken-link-checker' ),
            'edit_posts',
            'broken-link-checker',
            array( $this, 'display_links_page' )
        );

        add_submenu_page(
            'broken-link-checker',
            __( 'Settings', 'broken-link-checker' ),
            __( 'Settings', 'broken-link-checker' ),
            'manage_options',
            'blc-settings',
            array( $this, 'display_settings_page' )
        );
    }

    /**
     * Display links page.
     */
    public function display_links_page() {
        $filter = isset( $_GET['filter'] ) ? sanitize_text_field( $_GET['filter'] ) : 'broken';
        $search = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
        $paged = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
        $per_page = 50;

        $args = array(
            'limit' => $per_page,
            'offset' => ( $paged - 1 ) * $per_page,
            'search' => $search,
        );

        if ( $filter === 'broken' ) {
            $args['broken'] = 1;
        } elseif ( $filter === 'all' ) {
            // No filter
        } elseif ( $filter === 'dismissed' ) {
            $args['status'] = 'dismissed';
        }

        $links = $this->database->get_links( $args );
        $counts = $this->database->get_link_counts();

        include BLC_PLUGIN_DIR . 'admin/views/links-page.php';
    }

    /**
     * Display settings page.
     */
    public function display_settings_page() {
        include BLC_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    /**
     * Enqueue admin styles.
     */
    public function enqueue_styles() {
        $screen = get_current_screen();

        if ( strpos( $screen->id, 'broken-link-checker' ) !== false || strpos( $screen->id, 'blc-settings' ) !== false ) {
            wp_enqueue_style( 'blc-admin', BLC_PLUGIN_URL . 'admin/css/admin.css', array(), BLC_VERSION );
        }
    }

    /**
     * Enqueue admin scripts.
     */
    public function enqueue_scripts() {
        $screen = get_current_screen();

        if ( strpos( $screen->id, 'broken-link-checker' ) !== false ) {
            wp_enqueue_script( 'blc-admin', BLC_PLUGIN_URL . 'admin/js/admin.js', array( 'jquery' ), BLC_VERSION, true );

            wp_localize_script( 'blc-admin', 'blcAdmin', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'blc_ajax' ),
                'strings' => array(
                    'checking' => __( 'Checking...', 'broken-link-checker' ),
                    'check_now' => __( 'Check Now', 'broken-link-checker' ),
                    'confirm_delete' => __( 'Are you sure you want to delete this link?', 'broken-link-checker' ),
                    'confirm_unlink' => __( 'Are you sure you want to remove this link?', 'broken-link-checker' ),
                ),
            ) );
        }
    }

    /**
     * AJAX: Check a link.
     */
    public function ajax_check_link() {
        check_ajax_referer( 'blc_ajax', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
        }

        $link_id = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0;

        if ( ! $link_id ) {
            wp_send_json_error( array( 'message' => 'Invalid link ID' ) );
        }

        $checker = new BLC_Checker();
        $result = $checker->check_link( $link_id );

        $link = $this->database->get_link( $link_id );

        wp_send_json_success( array(
            'link' => $link,
            'result' => $result,
        ) );
    }

    /**
     * AJAX: Edit a link.
     */
    public function ajax_edit_link() {
        check_ajax_referer( 'blc_ajax', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
        }

        $link_id = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0;
        $new_url = isset( $_POST['new_url'] ) ? esc_url_raw( $_POST['new_url'] ) : '';

        if ( ! $link_id || ! $new_url ) {
            wp_send_json_error( array( 'message' => 'Invalid parameters' ) );
        }

        $link = $this->database->get_link( $link_id );
        if ( ! $link ) {
            wp_send_json_error( array( 'message' => 'Link not found' ) );
        }

        $instances = $this->database->get_instances( $link_id );

        $updated_count = 0;
        foreach ( $instances as $instance ) {
            if ( $instance->container_type === 'post' ) {
                $updated = $this->replace_link_in_post( $instance, $link->url, $new_url );
                if ( $updated ) {
                    $updated_count++;
                }
            } elseif ( $instance->container_type === 'comment' ) {
                $updated = $this->replace_link_in_comment( $instance, $link->url, $new_url );
                if ( $updated ) {
                    $updated_count++;
                }
            }
        }

        // Update the link URL in database
        $this->database->update_link( $link_id, array(
            'url' => $new_url,
            'broken' => 0,
            'status' => 'ok',
            'may_recheck' => 1,
        ) );

        wp_send_json_success( array(
            'message' => sprintf( __( 'Updated %d instances', 'broken-link-checker' ), $updated_count ),
            'updated_count' => $updated_count,
        ) );
    }

    /**
     * Replace link in post.
     *
     * @param object $instance Instance data.
     * @param string $old_url Old URL.
     * @param string $new_url New URL.
     * @return bool Success.
     */
    private function replace_link_in_post( $instance, $old_url, $new_url ) {
        $post = get_post( $instance->container_id );
        if ( ! $post ) {
            return false;
        }

        $field = $instance->container_field;
        $content = $post->$field;

        // Replace the URL
        $new_content = str_replace( $old_url, $new_url, $content );

        if ( $new_content !== $content ) {
            wp_update_post( array(
                'ID' => $instance->container_id,
                $field => $new_content,
            ) );

            return true;
        }

        return false;
    }

    /**
     * Replace link in comment.
     *
     * @param object $instance Instance data.
     * @param string $old_url Old URL.
     * @param string $new_url New URL.
     * @return bool Success.
     */
    private function replace_link_in_comment( $instance, $old_url, $new_url ) {
        $comment = get_comment( $instance->container_id );
        if ( ! $comment ) {
            return false;
        }

        $field = $instance->container_field;

        if ( $field === 'comment_content' ) {
            $content = $comment->comment_content;
            $new_content = str_replace( $old_url, $new_url, $content );

            if ( $new_content !== $content ) {
                wp_update_comment( array(
                    'comment_ID' => $instance->container_id,
                    'comment_content' => $new_content,
                ) );
                return true;
            }
        } elseif ( $field === 'comment_author_url' ) {
            wp_update_comment( array(
                'comment_ID' => $instance->container_id,
                'comment_author_url' => $new_url,
            ) );
            return true;
        }

        return false;
    }

    /**
     * AJAX: Unlink.
     */
    public function ajax_unlink() {
        check_ajax_referer( 'blc_ajax', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
        }

        $link_id = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0;

        if ( ! $link_id ) {
            wp_send_json_error( array( 'message' => 'Invalid link ID' ) );
        }

        $link = $this->database->get_link( $link_id );
        if ( ! $link ) {
            wp_send_json_error( array( 'message' => 'Link not found' ) );
        }

        $instances = $this->database->get_instances( $link_id );

        $updated_count = 0;
        foreach ( $instances as $instance ) {
            if ( $instance->container_type === 'post' ) {
                $updated = $this->unlink_in_post( $instance, $link->url );
                if ( $updated ) {
                    $updated_count++;
                }
            }
        }

        wp_send_json_success( array(
            'message' => sprintf( __( 'Unlinked %d instances', 'broken-link-checker' ), $updated_count ),
            'updated_count' => $updated_count,
        ) );
    }

    /**
     * Unlink in post.
     *
     * @param object $instance Instance data.
     * @param string $url URL to unlink.
     * @return bool Success.
     */
    private function unlink_in_post( $instance, $url ) {
        $post = get_post( $instance->container_id );
        if ( ! $post ) {
            return false;
        }

        $field = $instance->container_field;
        $content = $post->$field;

        // Replace anchor tags with just the text
        $pattern = '/<a\s+[^>]*href=["\']' . preg_quote( $url, '/' ) . '["\'][^>]*>(.*?)<\/a>/is';
        $new_content = preg_replace( $pattern, '$1', $content );

        if ( $new_content !== $content ) {
            wp_update_post( array(
                'ID' => $instance->container_id,
                $field => $new_content,
            ) );

            return true;
        }

        return false;
    }

    /**
     * AJAX: Dismiss link.
     */
    public function ajax_dismiss_link() {
        check_ajax_referer( 'blc_ajax', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
        }

        $link_id = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0;

        if ( ! $link_id ) {
            wp_send_json_error( array( 'message' => 'Invalid link ID' ) );
        }

        $this->database->update_link( $link_id, array(
            'status' => 'dismissed',
        ) );

        wp_send_json_success( array( 'message' => __( 'Link dismissed', 'broken-link-checker' ) ) );
    }

    /**
     * AJAX: Undismiss link.
     */
    public function ajax_undismiss_link() {
        check_ajax_referer( 'blc_ajax', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
        }

        $link_id = isset( $_POST['link_id'] ) ? absint( $_POST['link_id'] ) : 0;

        if ( ! $link_id ) {
            wp_send_json_error( array( 'message' => 'Invalid link ID' ) );
        }

        $link = $this->database->get_link( $link_id );
        $status = $link->broken ? 'broken' : 'ok';

        $this->database->update_link( $link_id, array(
            'status' => $status,
        ) );

        wp_send_json_success( array( 'message' => __( 'Link restored', 'broken-link-checker' ) ) );
    }

    /**
     * AJAX: Bulk action.
     */
    public function ajax_bulk_action() {
        check_ajax_referer( 'blc_ajax', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
        }

        $action = isset( $_POST['bulk_action'] ) ? sanitize_text_field( $_POST['bulk_action'] ) : '';
        $link_ids = isset( $_POST['link_ids'] ) ? array_map( 'absint', $_POST['link_ids'] ) : array();

        if ( empty( $action ) || empty( $link_ids ) ) {
            wp_send_json_error( array( 'message' => 'Invalid parameters' ) );
        }

        $count = 0;
        foreach ( $link_ids as $link_id ) {
            if ( $action === 'recheck' ) {
                $checker = new BLC_Checker();
                $checker->check_link( $link_id );
                $count++;
            } elseif ( $action === 'dismiss' ) {
                $this->database->update_link( $link_id, array( 'status' => 'dismissed' ) );
                $count++;
            } elseif ( $action === 'delete' ) {
                $this->database->delete_link( $link_id );
                $count++;
            }
        }

        wp_send_json_success( array(
            'message' => sprintf( __( 'Processed %d links', 'broken-link-checker' ), $count ),
            'count' => $count,
        ) );
    }

    /**
     * AJAX: Start scan.
     */
    public function ajax_start_scan() {
        check_ajax_referer( 'blc_ajax', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Insufficient permissions' ) );
        }

        $scanner = new BLC_Scanner();
        $scanner->scan_batch( 10 );

        wp_send_json_success( array( 'message' => __( 'Scan started', 'broken-link-checker' ) ) );
    }

    /**
     * Mark post for rescan when saved.
     *
     * @param int $post_id Post ID.
     * @param WP_Post $post Post object.
     */
    public function mark_post_for_rescan( $post_id, $post ) {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'blc_synch';

        $wpdb->update(
            $table,
            array( 'synched' => 0 ),
            array( 'container_id' => $post_id, 'container_type' => 'post' ),
            array( '%d' ),
            array( '%d', '%s' )
        );
    }

    /**
     * Mark comment for rescan.
     *
     * @param int $comment_id Comment ID.
     */
    public function mark_comment_for_rescan( $comment_id ) {
        global $wpdb;
        $table = $wpdb->prefix . 'blc_synch';

        $wpdb->update(
            $table,
            array( 'synched' => 0 ),
            array( 'container_id' => $comment_id, 'container_type' => 'comment' ),
            array( '%d' ),
            array( '%d', '%s' )
        );
    }

    /**
     * Handle export download.
     */
    public function handle_export() {
        if ( ! isset( $_GET['blc_export'] ) || ! isset( $_GET['nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( $_GET['nonce'], 'blc_export' ) ) {
            wp_die( 'Invalid nonce' );
        }

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_die( 'Insufficient permissions' );
        }

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-exporter.php';
        $exporter = new BLC_Exporter();

        $format = isset( $_GET['format'] ) ? sanitize_text_field( $_GET['format'] ) : 'csv';
        $filter = isset( $_GET['filter'] ) ? sanitize_text_field( $_GET['filter'] ) : '';

        $args = array();
        if ( $filter === 'broken' ) {
            $args['broken'] = 1;
        } elseif ( $filter === 'dismissed' ) {
            $args['status'] = 'dismissed';
        }

        $site_name = sanitize_file_name( get_bloginfo( 'name' ) );
        $date = date( 'Y-m-d' );

        if ( $format === 'csv' ) {
            $content = $exporter->export_to_csv( $args );
            $filename = "broken-links-{$site_name}-{$date}.csv";
            $exporter->send_csv_download( $filename, $content );
        } elseif ( $format === 'excel' ) {
            $content = $exporter->export_to_excel( $args );
            $filename = "broken-links-{$site_name}-{$date}.xls";
            $exporter->send_excel_download( $filename, $content );
        } elseif ( $format === 'pdf' ) {
            $content = $exporter->generate_pdf_report( $args );
            $filename = "broken-links-report-{$site_name}-{$date}.html";
            $exporter->send_pdf_download( $filename, $content );
        }
    }
}
