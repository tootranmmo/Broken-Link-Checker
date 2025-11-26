<?php
/**
 * REST API endpoints
 *
 * @package BrokenLinkChecker
 */

class BLC_REST_API {

    /**
     * Namespace for REST API.
     */
    const NAMESPACE = 'blc/v1';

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
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Register REST API routes.
     */
    public function register_routes() {
        // Get all links
        register_rest_route( self::NAMESPACE, '/links', array(
            'methods' => 'GET',
            'callback' => array( $this, 'get_links' ),
            'permission_callback' => array( $this, 'check_permission' ),
            'args' => array(
                'status' => array(
                    'default' => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'broken' => array(
                    'default' => '',
                    'sanitize_callback' => 'absint',
                ),
                'limit' => array(
                    'default' => 50,
                    'sanitize_callback' => 'absint',
                ),
                'offset' => array(
                    'default' => 0,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ) );

        // Get single link
        register_rest_route( self::NAMESPACE, '/links/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array( $this, 'get_link' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );

        // Check a link
        register_rest_route( self::NAMESPACE, '/links/(?P<id>\d+)/check', array(
            'methods' => 'POST',
            'callback' => array( $this, 'check_link' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );

        // Update a link
        register_rest_route( self::NAMESPACE, '/links/(?P<id>\d+)', array(
            'methods' => 'PUT',
            'callback' => array( $this, 'update_link' ),
            'permission_callback' => array( $this, 'check_permission' ),
            'args' => array(
                'url' => array(
                    'required' => true,
                    'sanitize_callback' => 'esc_url_raw',
                ),
            ),
        ) );

        // Delete a link
        register_rest_route( self::NAMESPACE, '/links/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array( $this, 'delete_link' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );

        // Get statistics
        register_rest_route( self::NAMESPACE, '/stats', array(
            'methods' => 'GET',
            'callback' => array( $this, 'get_stats' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );

        // Start scan
        register_rest_route( self::NAMESPACE, '/scan', array(
            'methods' => 'POST',
            'callback' => array( $this, 'start_scan' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
            'args' => array(
                'limit' => array(
                    'default' => 10,
                    'sanitize_callback' => 'absint',
                ),
            ),
        ) );
    }

    /**
     * Check permission.
     *
     * @return bool
     */
    public function check_permission() {
        return current_user_can( 'edit_posts' );
    }

    /**
     * Check admin permission.
     *
     * @return bool
     */
    public function check_admin_permission() {
        return current_user_can( 'manage_options' );
    }

    /**
     * Get links.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_links( $request ) {
        $args = array(
            'status' => $request->get_param( 'status' ),
            'broken' => $request->get_param( 'broken' ),
            'limit' => $request->get_param( 'limit' ),
            'offset' => $request->get_param( 'offset' ),
        );

        $links = $this->database->get_links( $args );
        $counts = $this->database->get_link_counts();

        return new WP_REST_Response( array(
            'success' => true,
            'data' => $links,
            'counts' => $counts,
            'pagination' => array(
                'limit' => $args['limit'],
                'offset' => $args['offset'],
            ),
        ), 200 );
    }

    /**
     * Get single link.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_link( $request ) {
        $link_id = $request->get_param( 'id' );
        $link = $this->database->get_link( $link_id );

        if ( ! $link ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => 'Link not found',
            ), 404 );
        }

        $instances = $this->database->get_instances( $link_id );

        return new WP_REST_Response( array(
            'success' => true,
            'data' => $link,
            'instances' => $instances,
        ), 200 );
    }

    /**
     * Check a link.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function check_link( $request ) {
        $link_id = $request->get_param( 'id' );

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-checker.php';
        $checker = new BLC_Checker();
        $result = $checker->check_link( $link_id );

        $link = $this->database->get_link( $link_id );

        return new WP_REST_Response( array(
            'success' => true,
            'data' => $link,
            'check_result' => $result,
        ), 200 );
    }

    /**
     * Update a link.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function update_link( $request ) {
        $link_id = $request->get_param( 'id' );
        $new_url = $request->get_param( 'url' );

        $link = $this->database->get_link( $link_id );
        if ( ! $link ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => 'Link not found',
            ), 404 );
        }

        $instances = $this->database->get_instances( $link_id );
        $updated_count = 0;

        foreach ( $instances as $instance ) {
            if ( $instance->container_type === 'post' ) {
                $post = get_post( $instance->container_id );
                if ( $post ) {
                    $field = $instance->container_field;
                    $content = $post->$field;
                    $new_content = str_replace( $link->url, $new_url, $content );

                    if ( $new_content !== $content ) {
                        wp_update_post( array(
                            'ID' => $instance->container_id,
                            $field => $new_content,
                        ) );
                        $updated_count++;
                    }
                }
            }
        }

        $this->database->update_link( $link_id, array(
            'url' => $new_url,
            'broken' => 0,
            'status' => 'ok',
        ) );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => "Updated {$updated_count} instances",
            'updated_count' => $updated_count,
        ), 200 );
    }

    /**
     * Delete a link.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function delete_link( $request ) {
        $link_id = $request->get_param( 'id' );

        $link = $this->database->get_link( $link_id );
        if ( ! $link ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => 'Link not found',
            ), 404 );
        }

        $this->database->delete_link( $link_id );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => 'Link deleted',
        ), 200 );
    }

    /**
     * Get statistics.
     *
     * @return WP_REST_Response
     */
    public function get_stats() {
        $counts = $this->database->get_link_counts();

        return new WP_REST_Response( array(
            'success' => true,
            'data' => $counts,
        ), 200 );
    }

    /**
     * Start scan.
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function start_scan( $request ) {
        $limit = $request->get_param( 'limit' );

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-scanner.php';
        $scanner = new BLC_Scanner();
        $scanner->scan_batch( $limit );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => 'Scan started',
        ), 200 );
    }
}

// Initialize REST API
new BLC_REST_API();
