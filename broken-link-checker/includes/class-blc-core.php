<?php
/**
 * The core plugin class
 *
 * @package BrokenLinkChecker
 */

class BLC_Core {

    /**
     * The loader that's responsible for maintaining and registering all hooks.
     *
     * @var BLC_Loader
     */
    protected $loader;

    /**
     * Define the core functionality of the plugin.
     */
    public function __construct() {
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_cron_hooks();
        $this->define_public_hooks();
        $this->define_multisite_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     */
    private function load_dependencies() {
        // Core classes
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-loader.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-database.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-link.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-scanner.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-checker.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-webhooks.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-rest-api.php';

        // Admin classes
        if ( is_admin() ) {
            require_once BLC_PLUGIN_DIR . 'admin/class-blc-admin.php';
            require_once BLC_PLUGIN_DIR . 'admin/class-blc-settings.php';
            require_once BLC_PLUGIN_DIR . 'admin/class-blc-dashboard.php';
        }

        $this->loader = new BLC_Loader();
    }

    /**
     * Register all hooks related to the admin area functionality.
     */
    private function define_admin_hooks() {
        if ( ! is_admin() ) {
            return;
        }

        $admin = new BLC_Admin();
        $settings = new BLC_Settings();
        $dashboard = new BLC_Dashboard();

        // Admin menu and pages
        $this->loader->add_action( 'admin_menu', $admin, 'add_menu_pages' );
        $this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_scripts' );

        // Settings
        $this->loader->add_action( 'admin_init', $settings, 'register_settings' );

        // Dashboard widget
        $this->loader->add_action( 'wp_dashboard_setup', $dashboard, 'add_dashboard_widget' );

        // AJAX handlers
        $this->loader->add_action( 'wp_ajax_blc_check_link', $admin, 'ajax_check_link' );
        $this->loader->add_action( 'wp_ajax_blc_edit_link', $admin, 'ajax_edit_link' );
        $this->loader->add_action( 'wp_ajax_blc_unlink', $admin, 'ajax_unlink' );
        $this->loader->add_action( 'wp_ajax_blc_dismiss', $admin, 'ajax_dismiss_link' );
        $this->loader->add_action( 'wp_ajax_blc_undismiss', $admin, 'ajax_undismiss_link' );
        $this->loader->add_action( 'wp_ajax_blc_bulk_action', $admin, 'ajax_bulk_action' );
        $this->loader->add_action( 'wp_ajax_blc_start_scan', $admin, 'ajax_start_scan' );

        // Post save hooks
        $this->loader->add_action( 'save_post', $admin, 'mark_post_for_rescan', 10, 2 );
        $this->loader->add_action( 'comment_post', $admin, 'mark_comment_for_rescan' );

        // Export handler
        $this->loader->add_action( 'admin_init', $admin, 'handle_export' );
    }

    /**
     * Register all hooks related to cron functionality.
     */
    private function define_cron_hooks() {
        $scanner = new BLC_Scanner();
        $checker = new BLC_Checker();

        // Cron jobs
        $this->loader->add_action( 'blc_cron_check_links', $checker, 'check_links' );
        $this->loader->add_action( 'blc_cron_email_notifications', $this, 'send_notifications' );

        // Background scanning
        $this->loader->add_action( 'init', $scanner, 'maybe_scan' );
    }

    /**
     * Register all hooks related to public-facing functionality.
     */
    private function define_public_hooks() {
        // Add custom styling to broken links on the front-end
        $this->loader->add_action( 'wp_head', $this, 'add_broken_link_css' );
        $this->loader->add_filter( 'the_content', $this, 'highlight_broken_links' );
    }

    /**
     * Register all hooks related to multisite functionality.
     */
    private function define_multisite_hooks() {
        if ( ! is_multisite() ) {
            return;
        }

        // Activate plugin on new blog creation
        $this->loader->add_action( 'wpmu_new_blog', $this, 'activate_new_blog', 10, 6 );
    }

    /**
     * Run the loader to execute all of the hooks.
     */
    public function run() {
        $this->loader->run();
    }

    /**
     * Activate plugin on new blog in multisite.
     *
     * @param int $blog_id Blog ID.
     */
    public function activate_new_blog( $blog_id ) {
        if ( is_plugin_active_for_network( BLC_PLUGIN_BASENAME ) ) {
            switch_to_blog( $blog_id );
            require_once BLC_PLUGIN_DIR . 'includes/class-blc-activator.php';
            BLC_Activator::activate_single_site();
            restore_current_blog();
        }
    }

    /**
     * Add custom CSS for broken links.
     */
    public function add_broken_link_css() {
        $options = get_option( 'blc_options' );
        if ( ! empty( $options['mark_broken_links'] ) && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
            echo '<style type="text/css">';
            echo '.broken-link { ' . esc_html( $options['broken_link_css'] ) . ' }';
            echo '.removed-link { ' . esc_html( $options['removed_link_css'] ) . ' }';
            echo '</style>';
        }
    }

    /**
     * Highlight broken links in content.
     */
    public function highlight_broken_links( $content ) {
        if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
            return $content;
        }

        $options = get_option( 'blc_options' );
        if ( empty( $options['mark_broken_links'] ) ) {
            return $content;
        }

        global $post;
        if ( ! $post ) {
            return $content;
        }

        $database = new BLC_Database();
        $broken_links = $database->get_broken_links_for_post( $post->ID );

        if ( empty( $broken_links ) ) {
            return $content;
        }

        foreach ( $broken_links as $link ) {
            $url = esc_url( $link->url );
            $pattern = '/<a([^>]*?)href=["\']' . preg_quote( $url, '/' ) . '["\']([^>]*?)>/i';
            $replacement = '<a$1href="' . $url . '"$2 class="broken-link">';
            $content = preg_replace( $pattern, $replacement, $content );
        }

        return $content;
    }

    /**
     * Send email notifications about broken links.
     */
    public function send_notifications() {
        $options = get_option( 'blc_options' );

        if ( empty( $options['send_email_notifications'] ) ) {
            return;
        }

        $database = new BLC_Database();
        $broken_links = $database->get_broken_links( array( 'limit' => 100 ) );

        if ( empty( $broken_links ) ) {
            return;
        }

        $email = ! empty( $options['notification_email'] ) ? $options['notification_email'] : get_option( 'admin_email' );
        $subject = sprintf( __( '[%s] Broken Link Report', 'broken-link-checker' ), get_bloginfo( 'name' ) );

        $message = sprintf(
            __( "Hello,\n\nThe Broken Link Checker plugin has detected %d broken links on your site:\n\n", 'broken-link-checker' ),
            count( $broken_links )
        );

        foreach ( $broken_links as $link ) {
            $message .= sprintf(
                "- %s (HTTP %d)\n  Found in: %s\n\n",
                $link->url,
                $link->http_code,
                admin_url( 'admin.php?page=broken-link-checker&filter=broken' )
            );
        }

        $message .= sprintf(
            __( "\nYou can view and fix these links here:\n%s\n\n", 'broken-link-checker' ),
            admin_url( 'admin.php?page=broken-link-checker' )
        );

        wp_mail( $email, $subject, $message );
    }
}
