<?php
/**
 * Link object class
 *
 * @package BrokenLinkChecker
 */

class BLC_Link {

    /**
     * Link ID.
     *
     * @var int
     */
    public $link_id;

    /**
     * URL.
     *
     * @var string
     */
    public $url;

    /**
     * Final URL after redirects.
     *
     * @var string
     */
    public $final_url;

    /**
     * HTTP response code.
     *
     * @var int
     */
    public $http_code;

    /**
     * Status.
     *
     * @var string
     */
    public $status;

    /**
     * Link type.
     *
     * @var string
     */
    public $link_type;

    /**
     * Is broken.
     *
     * @var bool
     */
    public $broken;

    /**
     * Instances where this link appears.
     *
     * @var array
     */
    public $instances;

    /**
     * Constructor.
     *
     * @param object $data Link data from database.
     */
    public function __construct( $data = null ) {
        if ( $data ) {
            $this->load_from_db( $data );
        }
    }

    /**
     * Load link data from database object.
     *
     * @param object $data Database row object.
     */
    private function load_from_db( $data ) {
        $this->link_id = $data->link_id;
        $this->url = $data->url;
        $this->final_url = $data->final_url;
        $this->http_code = $data->http_code;
        $this->status = $data->status;
        $this->link_type = $data->link_type;
        $this->broken = (bool) $data->broken;
    }

    /**
     * Check if URL is valid.
     *
     * @param string $url URL to validate.
     * @return bool True if valid.
     */
    public static function is_valid_url( $url ) {
        if ( empty( $url ) ) {
            return false;
        }

        // Check if it's a valid URL
        if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            // Check if it's a relative URL
            if ( strpos( $url, '/' ) === 0 ) {
                return true;
            }
            return false;
        }

        return true;
    }

    /**
     * Get absolute URL from relative.
     *
     * @param string $url Possibly relative URL.
     * @param string $base Base URL.
     * @return string Absolute URL.
     */
    public static function get_absolute_url( $url, $base = '' ) {
        if ( empty( $base ) ) {
            $base = home_url();
        }

        // Already absolute
        if ( parse_url( $url, PHP_URL_SCHEME ) !== null ) {
            return $url;
        }

        // Protocol-relative URL
        if ( strpos( $url, '//' ) === 0 ) {
            return parse_url( $base, PHP_URL_SCHEME ) . ':' . $url;
        }

        // Query string or anchor
        if ( strpos( $url, '?' ) === 0 || strpos( $url, '#' ) === 0 ) {
            return $base . $url;
        }

        // Absolute path
        if ( strpos( $url, '/' ) === 0 ) {
            $parts = parse_url( $base );
            return $parts['scheme'] . '://' . $parts['host'] . $url;
        }

        // Relative path
        $base_parts = parse_url( $base );
        $path = isset( $base_parts['path'] ) ? $base_parts['path'] : '/';
        $path = substr( $path, 0, strrpos( $path, '/' ) + 1 );

        return $base_parts['scheme'] . '://' . $base_parts['host'] . $path . $url;
    }

    /**
     * Normalize URL.
     *
     * @param string $url URL to normalize.
     * @return string Normalized URL.
     */
    public static function normalize_url( $url ) {
        // Remove fragment
        $url = preg_replace( '/#.*$/', '', $url );

        // Remove trailing slash from non-root paths
        if ( substr( $url, -1 ) === '/' && parse_url( $url, PHP_URL_PATH ) !== '/' ) {
            $url = rtrim( $url, '/' );
        }

        return $url;
    }

    /**
     * Check if URL should be excluded.
     *
     * @param string $url URL to check.
     * @return bool True if excluded.
     */
    public static function is_excluded( $url ) {
        $options = get_option( 'blc_options' );
        $exclusion_list = ! empty( $options['exclusion_list'] ) ? $options['exclusion_list'] : array();

        foreach ( $exclusion_list as $pattern ) {
            if ( empty( $pattern ) ) {
                continue;
            }

            // Simple wildcard matching
            $pattern = str_replace( array( '*', '?' ), array( '.*', '.' ), $pattern );
            if ( preg_match( '/' . $pattern . '/i', $url ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine link type from URL.
     *
     * @param string $url URL to check.
     * @return string Link type (link, image, video, embed).
     */
    public static function get_link_type( $url ) {
        $extension = strtolower( pathinfo( parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );

        $image_extensions = array( 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp', 'ico' );
        $video_extensions = array( 'mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv' );

        if ( in_array( $extension, $image_extensions ) ) {
            return 'image';
        } elseif ( in_array( $extension, $video_extensions ) ) {
            return 'video';
        }

        return 'link';
    }
}
