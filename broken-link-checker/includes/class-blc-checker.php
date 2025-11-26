<?php
/**
 * Link checker class
 *
 * @package BrokenLinkChecker
 */

class BLC_Checker {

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
     * Check links.
     *
     * @param int $limit Number of links to check.
     */
    public function check_links( $limit = 10 ) {
        $options = get_option( 'blc_options' );

        if ( empty( $options['enabled'] ) ) {
            return;
        }

        $links = $this->database->get_links_to_check( $limit );

        foreach ( $links as $link ) {
            $this->check_link( $link->link_id );

            // Respect server load
            usleep( 100000 ); // 0.1 second delay between checks
        }
    }

    /**
     * Check a single link.
     *
     * @param int $link_id Link ID.
     * @return array Result data.
     */
    public function check_link( $link_id ) {
        $link = $this->database->get_link( $link_id );

        if ( ! $link ) {
            return array( 'error' => 'Link not found' );
        }

        // Mark as being checked
        $this->database->update_link( $link_id, array(
            'being_checked' => 1,
            'last_check_attempt' => current_time( 'mysql' ),
        ) );

        $result = $this->check_url( $link->url );

        // Update link with check results
        $update_data = array(
            'being_checked' => 0,
            'last_check' => current_time( 'mysql' ),
            'check_count' => $link->check_count + 1,
            'http_code' => $result['http_code'],
            'status_text' => $result['status_text'],
            'final_url' => $result['final_url'],
            'redirect_count' => $result['redirect_count'],
            'timeout' => $result['timeout'] ? 1 : 0,
            'log' => maybe_serialize( $result['log'] ),
        );

        // Determine if link is broken
        $is_broken = $this->is_broken_response( $result );

        if ( $is_broken ) {
            $update_data['broken'] = 1;
            $update_data['status'] = 'broken';

            if ( empty( $link->first_failure ) ) {
                $update_data['first_failure'] = current_time( 'mysql' );
            }
        } else {
            $update_data['broken'] = 0;
            $update_data['status'] = 'ok';
            $update_data['first_failure'] = null;

            // Check for warnings (redirects, etc.)
            if ( $result['redirect_count'] > 0 ) {
                $update_data['status'] = 'warning';
            }
        }

        $this->database->update_link( $link_id, $update_data );

        return $result;
    }

    /**
     * Check a URL.
     *
     * @param string $url URL to check.
     * @return array Result data.
     */
    private function check_url( $url ) {
        $options = get_option( 'blc_options' );
        $timeout = ! empty( $options['timeout'] ) ? $options['timeout'] : 30;

        $result = array(
            'url' => $url,
            'final_url' => $url,
            'http_code' => 0,
            'status_text' => '',
            'redirect_count' => 0,
            'timeout' => false,
            'log' => array(),
        );

        // Parse URL
        $parsed_url = parse_url( $url );

        // Skip certain protocols
        if ( isset( $parsed_url['scheme'] ) && ! in_array( $parsed_url['scheme'], array( 'http', 'https' ) ) ) {
            $result['http_code'] = 0;
            $result['status_text'] = 'Unsupported protocol';
            return $result;
        }

        // Use WordPress HTTP API
        $args = array(
            'timeout' => $timeout,
            'redirection' => 10,
            'httpversion' => '1.1',
            'user-agent' => 'Broken Link Checker/' . BLC_VERSION . ' (WordPress)',
            'sslverify' => false,
        );

        $response = wp_remote_head( $url, $args );

        if ( is_wp_error( $response ) ) {
            $result['status_text'] = $response->get_error_message();
            $result['log'][] = 'Error: ' . $response->get_error_message();

            // Check if it's a timeout
            if ( strpos( $response->get_error_message(), 'timeout' ) !== false ) {
                $result['timeout'] = true;
            }

            return $result;
        }

        $http_code = wp_remote_retrieve_response_code( $response );
        $result['http_code'] = $http_code;
        $result['status_text'] = wp_remote_retrieve_response_message( $response );

        // Count redirects
        if ( isset( $response['http_response'] ) ) {
            $http_response = $response['http_response'];
            if ( method_exists( $http_response, 'get_response_object' ) ) {
                $response_obj = $http_response->get_response_object();
                if ( isset( $response_obj->redirects ) ) {
                    $result['redirect_count'] = count( $response_obj->redirects );
                }
            }
        }

        // Get final URL after redirects
        $final_url = wp_remote_retrieve_header( $response, 'location' );
        if ( ! empty( $final_url ) ) {
            $result['final_url'] = $final_url;
        }

        // For images, try to get the content to verify it's actually an image
        if ( $http_code === 200 ) {
            $link_type = BLC_Link::get_link_type( $url );
            if ( $link_type === 'image' ) {
                $content_type = wp_remote_retrieve_header( $response, 'content-type' );
                if ( ! empty( $content_type ) && strpos( $content_type, 'image/' ) === false ) {
                    $result['status_text'] = 'Not an image';
                    $result['http_code'] = 0;
                }
            }
        }

        $result['log'][] = sprintf( 'HTTP %d: %s', $http_code, $result['status_text'] );

        return $result;
    }

    /**
     * Determine if a response indicates a broken link.
     *
     * @param array $result Result data.
     * @return bool True if broken.
     */
    private function is_broken_response( $result ) {
        $http_code = $result['http_code'];

        // No response or timeout
        if ( $http_code === 0 || $result['timeout'] ) {
            return true;
        }

        // Client errors (400-499)
        if ( $http_code >= 400 && $http_code < 500 ) {
            return true;
        }

        // Server errors (500-599)
        if ( $http_code >= 500 && $http_code < 600 ) {
            return true;
        }

        return false;
    }

    /**
     * Re-check all broken links.
     *
     * @return int Number of links checked.
     */
    public function recheck_broken_links() {
        $broken_links = $this->database->get_broken_links( array( 'limit' => 100 ) );

        $count = 0;
        foreach ( $broken_links as $link ) {
            $this->check_link( $link->link_id );
            $count++;

            usleep( 100000 );
        }

        return $count;
    }
}
