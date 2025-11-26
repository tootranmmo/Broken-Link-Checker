<?php
/**
 * Database operations class
 *
 * @package BrokenLinkChecker
 */

class BLC_Database {

    /**
     * Get table names.
     */
    private function get_table_names() {
        global $wpdb;
        return array(
            'links' => $wpdb->prefix . 'blc_links',
            'instances' => $wpdb->prefix . 'blc_instances',
            'synch' => $wpdb->prefix . 'blc_synch',
        );
    }

    /**
     * Insert or update a link.
     *
     * @param string $url The URL to insert/update.
     * @param array $data Link data.
     * @return int|false Link ID on success, false on failure.
     */
    public function insert_link( $url, $data = array() ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $existing = $this->get_link_by_url( $url );

        $defaults = array(
            'url' => $url,
            'status' => 'ok',
            'link_type' => 'link',
            'last_check' => current_time( 'mysql' ),
            'check_count' => 0,
            'broken' => 0,
            'may_recheck' => 1,
        );

        $data = wp_parse_args( $data, $defaults );

        if ( $existing ) {
            $wpdb->update(
                $tables['links'],
                $data,
                array( 'link_id' => $existing->link_id ),
                array( '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%s' ),
                array( '%d' )
            );
            return $existing->link_id;
        } else {
            $wpdb->insert(
                $tables['links'],
                $data,
                array( '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%s' )
            );
            return $wpdb->insert_id;
        }
    }

    /**
     * Insert a link instance.
     *
     * @param int $link_id Link ID.
     * @param array $data Instance data.
     * @return int|false Instance ID on success, false on failure.
     */
    public function insert_instance( $link_id, $data ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $defaults = array(
            'link_id' => $link_id,
            'container_type' => 'post',
            'parser_type' => 'html',
            'container_field' => 'post_content',
        );

        $data = wp_parse_args( $data, $defaults );

        $wpdb->insert(
            $tables['instances'],
            $data,
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
        );

        return $wpdb->insert_id;
    }

    /**
     * Get a link by URL.
     *
     * @param string $url The URL to search for.
     * @return object|null Link object or null.
     */
    public function get_link_by_url( $url ) {
        global $wpdb;
        $tables = $this->get_table_names();

        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$tables['links']} WHERE url = %s",
            $url
        ) );
    }

    /**
     * Get a link by ID.
     *
     * @param int $link_id Link ID.
     * @return object|null Link object or null.
     */
    public function get_link( $link_id ) {
        global $wpdb;
        $tables = $this->get_table_names();

        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$tables['links']} WHERE link_id = %d",
            $link_id
        ) );
    }

    /**
     * Get all links with optional filters.
     *
     * @param array $args Query arguments.
     * @return array Array of link objects.
     */
    public function get_links( $args = array() ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $defaults = array(
            'status' => '',
            'broken' => '',
            'link_type' => '',
            'orderby' => 'last_check',
            'order' => 'DESC',
            'limit' => 50,
            'offset' => 0,
            'search' => '',
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $where_values = array();

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $where_values[] = $args['status'];
        }

        if ( $args['broken'] !== '' ) {
            $where[] = 'broken = %d';
            $where_values[] = (int) $args['broken'];
        }

        if ( ! empty( $args['link_type'] ) ) {
            $where[] = 'link_type = %s';
            $where_values[] = $args['link_type'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[] = 'url LIKE %s';
            $where_values[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
        }

        $where_clause = implode( ' AND ', $where );

        $query = "SELECT * FROM {$tables['links']} WHERE {$where_clause} ORDER BY {$args['orderby']} {$args['order']} LIMIT %d OFFSET %d";
        $where_values[] = $args['limit'];
        $where_values[] = $args['offset'];

        if ( ! empty( $where_values ) ) {
            $query = $wpdb->prepare( $query, $where_values );
        }

        return $wpdb->get_results( $query );
    }

    /**
     * Get broken links.
     *
     * @param array $args Query arguments.
     * @return array Array of broken link objects.
     */
    public function get_broken_links( $args = array() ) {
        $args['broken'] = 1;
        return $this->get_links( $args );
    }

    /**
     * Get broken links for a specific post.
     *
     * @param int $post_id Post ID.
     * @return array Array of broken link objects.
     */
    public function get_broken_links_for_post( $post_id ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $query = "SELECT l.* FROM {$tables['links']} l
                  INNER JOIN {$tables['instances']} i ON l.link_id = i.link_id
                  WHERE i.container_id = %d AND i.container_type = 'post' AND l.broken = 1";

        return $wpdb->get_results( $wpdb->prepare( $query, $post_id ) );
    }

    /**
     * Get link instances.
     *
     * @param int $link_id Link ID.
     * @return array Array of instance objects.
     */
    public function get_instances( $link_id ) {
        global $wpdb;
        $tables = $this->get_table_names();

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$tables['instances']} WHERE link_id = %d",
            $link_id
        ) );
    }

    /**
     * Update link status.
     *
     * @param int $link_id Link ID.
     * @param array $data Data to update.
     * @return bool True on success, false on failure.
     */
    public function update_link( $link_id, $data ) {
        global $wpdb;
        $tables = $this->get_table_names();

        return $wpdb->update(
            $tables['links'],
            $data,
            array( 'link_id' => $link_id )
        );
    }

    /**
     * Delete a link and its instances.
     *
     * @param int $link_id Link ID.
     * @return bool True on success, false on failure.
     */
    public function delete_link( $link_id ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $wpdb->delete( $tables['instances'], array( 'link_id' => $link_id ) );
        return $wpdb->delete( $tables['links'], array( 'link_id' => $link_id ) );
    }

    /**
     * Delete instances for a container.
     *
     * @param int $container_id Container ID.
     * @param string $container_type Container type.
     * @return bool True on success.
     */
    public function delete_instances_for_container( $container_id, $container_type = 'post' ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $wpdb->delete(
            $tables['instances'],
            array(
                'container_id' => $container_id,
                'container_type' => $container_type,
            )
        );

        return true;
    }

    /**
     * Mark container as synched.
     *
     * @param int $container_id Container ID.
     * @param string $container_type Container type.
     */
    public function mark_as_synched( $container_id, $container_type = 'post' ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $wpdb->replace(
            $tables['synch'],
            array(
                'container_id' => $container_id,
                'container_type' => $container_type,
                'synched' => 1,
                'last_synch' => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%d', '%s' )
        );
    }

    /**
     * Get unsynched containers.
     *
     * @param string $container_type Container type.
     * @param int $limit Limit.
     * @return array Array of container IDs.
     */
    public function get_unsynched_containers( $container_type = 'post', $limit = 10 ) {
        global $wpdb;
        $tables = $this->get_table_names();

        if ( $container_type === 'post' ) {
            $query = "SELECT ID FROM {$wpdb->posts} p
                      LEFT JOIN {$tables['synch']} s ON p.ID = s.container_id AND s.container_type = 'post'
                      WHERE p.post_status = 'publish'
                      AND p.post_type IN ('post', 'page')
                      AND (s.synched IS NULL OR s.synched = 0)
                      LIMIT %d";
        } elseif ( $container_type === 'comment' ) {
            $query = "SELECT comment_ID FROM {$wpdb->comments} c
                      LEFT JOIN {$tables['synch']} s ON c.comment_ID = s.container_id AND s.container_type = 'comment'
                      WHERE c.comment_approved = '1'
                      AND (s.synched IS NULL OR s.synched = 0)
                      LIMIT %d";
        } else {
            return array();
        }

        return $wpdb->get_col( $wpdb->prepare( $query, $limit ) );
    }

    /**
     * Get link count by status.
     *
     * @return array Associative array of status counts.
     */
    public function get_link_counts() {
        global $wpdb;
        $tables = $this->get_table_names();

        $counts = array(
            'total' => 0,
            'broken' => 0,
            'ok' => 0,
            'warning' => 0,
            'dismissed' => 0,
        );

        $results = $wpdb->get_results(
            "SELECT status, COUNT(*) as count FROM {$tables['links']} GROUP BY status"
        );

        foreach ( $results as $row ) {
            $counts[ $row->status ] = (int) $row->count;
            $counts['total'] += (int) $row->count;
        }

        return $counts;
    }

    /**
     * Get links that need checking.
     *
     * @param int $limit Limit.
     * @return array Array of link objects.
     */
    public function get_links_to_check( $limit = 10 ) {
        global $wpdb;
        $tables = $this->get_table_names();

        $options = get_option( 'blc_options' );
        $check_threshold = ! empty( $options['check_threshold'] ) ? $options['check_threshold'] : 72;
        $check_time = date( 'Y-m-d H:i:s', strtotime( "-{$check_threshold} hours" ) );

        $query = "SELECT * FROM {$tables['links']}
                  WHERE may_recheck = 1
                  AND being_checked = 0
                  AND (last_check IS NULL OR last_check < %s)
                  ORDER BY last_check ASC, check_count ASC
                  LIMIT %d";

        return $wpdb->get_results( $wpdb->prepare( $query, $check_time, $limit ) );
    }
}
