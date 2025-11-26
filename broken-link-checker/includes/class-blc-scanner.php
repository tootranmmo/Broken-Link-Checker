<?php
/**
 * Link scanner class
 *
 * @package BrokenLinkChecker
 */

class BLC_Scanner {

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
     * Maybe scan for links if conditions are met.
     */
    public function maybe_scan() {
        $options = get_option( 'blc_options' );

        if ( empty( $options['enabled'] ) ) {
            return;
        }

        // Don't scan during AJAX requests or REST API calls
        if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
            return;
        }

        // Scan a few containers on each page load
        $this->scan_batch();
    }

    /**
     * Scan a batch of containers.
     *
     * @param int $limit Number of containers to scan.
     */
    public function scan_batch( $limit = 3 ) {
        $options = get_option( 'blc_options' );

        // Scan posts
        if ( ! empty( $options['check_posts'] ) || ! empty( $options['check_pages'] ) ) {
            $containers = $this->database->get_unsynched_containers( 'post', $limit );
            foreach ( $containers as $post_id ) {
                $this->scan_post( $post_id );
            }
        }

        // Scan comments
        if ( ! empty( $options['check_comments'] ) ) {
            $containers = $this->database->get_unsynched_containers( 'comment', $limit );
            foreach ( $containers as $comment_id ) {
                $this->scan_comment( $comment_id );
            }
        }
    }

    /**
     * Scan a post for links.
     *
     * @param int $post_id Post ID.
     * @return array Array of found links.
     */
    public function scan_post( $post_id ) {
        $post = get_post( $post_id );

        if ( ! $post || $post->post_status !== 'publish' ) {
            return array();
        }

        $options = get_option( 'blc_options' );

        // Check if this post type should be scanned
        if ( $post->post_type === 'page' && empty( $options['check_pages'] ) ) {
            return array();
        }
        if ( $post->post_type === 'post' && empty( $options['check_posts'] ) ) {
            return array();
        }

        // Delete old instances
        $this->database->delete_instances_for_container( $post_id, 'post' );

        $found_links = array();

        // Scan post content
        $content_links = $this->extract_links( $post->post_content );
        foreach ( $content_links as $link_data ) {
            $link_id = $this->save_link( $link_data['url'], $link_data['type'] );
            if ( $link_id ) {
                $this->database->insert_instance( $link_id, array(
                    'container_id' => $post_id,
                    'container_type' => 'post',
                    'container_field' => 'post_content',
                    'link_text' => $link_data['text'],
                    'raw_url' => $link_data['raw_url'],
                    'link_context' => $link_data['context'],
                ) );
                $found_links[] = $link_data['url'];
            }
        }

        // Scan post excerpt
        if ( ! empty( $post->post_excerpt ) ) {
            $excerpt_links = $this->extract_links( $post->post_excerpt );
            foreach ( $excerpt_links as $link_data ) {
                $link_id = $this->save_link( $link_data['url'], $link_data['type'] );
                if ( $link_id ) {
                    $this->database->insert_instance( $link_id, array(
                        'container_id' => $post_id,
                        'container_type' => 'post',
                        'container_field' => 'post_excerpt',
                        'link_text' => $link_data['text'],
                        'raw_url' => $link_data['raw_url'],
                        'link_context' => $link_data['context'],
                    ) );
                    $found_links[] = $link_data['url'];
                }
            }
        }

        // Scan custom fields if configured
        $custom_fields = ! empty( $options['custom_fields'] ) ? $options['custom_fields'] : array();
        foreach ( $custom_fields as $field_name ) {
            $field_value = get_post_meta( $post_id, $field_name, true );
            if ( ! empty( $field_value ) && is_string( $field_value ) ) {
                $field_links = $this->extract_links( $field_value );
                foreach ( $field_links as $link_data ) {
                    $link_id = $this->save_link( $link_data['url'], $link_data['type'] );
                    if ( $link_id ) {
                        $this->database->insert_instance( $link_id, array(
                            'container_id' => $post_id,
                            'container_type' => 'post',
                            'container_field' => $field_name,
                            'link_text' => $link_data['text'],
                            'raw_url' => $link_data['raw_url'],
                            'link_context' => $link_data['context'],
                        ) );
                        $found_links[] = $link_data['url'];
                    }
                }
            }
        }

        // Mark as synched
        $this->database->mark_as_synched( $post_id, 'post' );

        return $found_links;
    }

    /**
     * Scan a comment for links.
     *
     * @param int $comment_id Comment ID.
     * @return array Array of found links.
     */
    public function scan_comment( $comment_id ) {
        $comment = get_comment( $comment_id );

        if ( ! $comment || $comment->comment_approved !== '1' ) {
            return array();
        }

        // Delete old instances
        $this->database->delete_instances_for_container( $comment_id, 'comment' );

        $found_links = array();

        // Scan comment content
        $links = $this->extract_links( $comment->comment_content );
        foreach ( $links as $link_data ) {
            $link_id = $this->save_link( $link_data['url'], $link_data['type'] );
            if ( $link_id ) {
                $this->database->insert_instance( $link_id, array(
                    'container_id' => $comment_id,
                    'container_type' => 'comment',
                    'container_field' => 'comment_content',
                    'link_text' => $link_data['text'],
                    'raw_url' => $link_data['raw_url'],
                    'link_context' => $link_data['context'],
                ) );
                $found_links[] = $link_data['url'];
            }
        }

        // Scan comment author URL
        if ( ! empty( $comment->comment_author_url ) ) {
            $url = BLC_Link::get_absolute_url( $comment->comment_author_url );
            $url = BLC_Link::normalize_url( $url );

            if ( BLC_Link::is_valid_url( $url ) && ! BLC_Link::is_excluded( $url ) ) {
                $link_id = $this->save_link( $url, 'link' );
                if ( $link_id ) {
                    $this->database->insert_instance( $link_id, array(
                        'container_id' => $comment_id,
                        'container_type' => 'comment',
                        'container_field' => 'comment_author_url',
                        'link_text' => $comment->comment_author,
                        'raw_url' => $comment->comment_author_url,
                    ) );
                    $found_links[] = $url;
                }
            }
        }

        // Mark as synched
        $this->database->mark_as_synched( $comment_id, 'comment' );

        return $found_links;
    }

    /**
     * Extract links from HTML content.
     *
     * @param string $content HTML content.
     * @return array Array of link data.
     */
    private function extract_links( $content ) {
        $links = array();

        if ( empty( $content ) ) {
            return $links;
        }

        $options = get_option( 'blc_options' );

        // Extract anchor links
        preg_match_all( '/<a\s+[^>]*href=["\'](.*?)["\'][^>]*>(.*?)<\/a>/is', $content, $matches, PREG_SET_ORDER );
        foreach ( $matches as $match ) {
            $raw_url = $match[1];
            $link_text = strip_tags( $match[2] );
            $context = substr( $match[0], 0, 200 );

            $url = BLC_Link::get_absolute_url( $raw_url );
            $url = BLC_Link::normalize_url( $url );

            if ( BLC_Link::is_valid_url( $url ) && ! BLC_Link::is_excluded( $url ) ) {
                $links[] = array(
                    'url' => $url,
                    'raw_url' => $raw_url,
                    'text' => $link_text,
                    'type' => BLC_Link::get_link_type( $url ),
                    'context' => $context,
                );
            }
        }

        // Extract images if enabled
        if ( ! empty( $options['check_images'] ) ) {
            preg_match_all( '/<img\s+[^>]*src=["\'](.*?)["\'][^>]*>/is', $content, $matches, PREG_SET_ORDER );
            foreach ( $matches as $match ) {
                $raw_url = $match[1];
                $context = substr( $match[0], 0, 200 );

                $url = BLC_Link::get_absolute_url( $raw_url );
                $url = BLC_Link::normalize_url( $url );

                if ( BLC_Link::is_valid_url( $url ) && ! BLC_Link::is_excluded( $url ) ) {
                    $links[] = array(
                        'url' => $url,
                        'raw_url' => $raw_url,
                        'text' => '',
                        'type' => 'image',
                        'context' => $context,
                    );
                }
            }
        }

        // Extract video sources
        preg_match_all( '/<(?:video|source)\s+[^>]*src=["\'](.*?)["\'][^>]*>/is', $content, $matches, PREG_SET_ORDER );
        foreach ( $matches as $match ) {
            $raw_url = $match[1];
            $context = substr( $match[0], 0, 200 );

            $url = BLC_Link::get_absolute_url( $raw_url );
            $url = BLC_Link::normalize_url( $url );

            if ( BLC_Link::is_valid_url( $url ) && ! BLC_Link::is_excluded( $url ) ) {
                $links[] = array(
                    'url' => $url,
                    'raw_url' => $raw_url,
                    'text' => '',
                    'type' => 'video',
                    'context' => $context,
                );
            }
        }

        return $links;
    }

    /**
     * Save a link to the database.
     *
     * @param string $url URL.
     * @param string $link_type Link type.
     * @return int|false Link ID or false.
     */
    private function save_link( $url, $link_type = 'link' ) {
        $existing = $this->database->get_link_by_url( $url );

        if ( $existing ) {
            return $existing->link_id;
        }

        return $this->database->insert_link( $url, array(
            'link_type' => $link_type,
            'status' => 'ok',
            'broken' => 0,
            'may_recheck' => 1,
        ) );
    }
}
