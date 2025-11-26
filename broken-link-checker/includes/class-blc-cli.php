<?php
/**
 * WP-CLI commands for Broken Link Checker
 *
 * @package BrokenLinkChecker
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * Manage Broken Link Checker from command line.
 */
class BLC_CLI {

    /**
     * Scan all content for links.
     *
     * ## OPTIONS
     *
     * [--limit=<number>]
     * : Number of items to scan. Default: 100
     *
     * [--type=<type>]
     * : Content type to scan (post, page, comment). Default: all
     *
     * ## EXAMPLES
     *
     *     wp blc scan
     *     wp blc scan --limit=50
     *     wp blc scan --type=post
     *
     * @param array $args Positional arguments.
     * @param array $assoc_args Associative arguments.
     */
    public function scan( $args, $assoc_args ) {
        $limit = isset( $assoc_args['limit'] ) ? (int) $assoc_args['limit'] : 100;
        $type = isset( $assoc_args['type'] ) ? $assoc_args['type'] : 'all';

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-scanner.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-database.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-link.php';

        $scanner = new BLC_Scanner();

        WP_CLI::line( 'Starting scan...' );

        $count = 0;
        if ( in_array( $type, array( 'all', 'post', 'page' ) ) ) {
            $database = new BLC_Database();
            $containers = $database->get_unsynched_containers( 'post', $limit );

            foreach ( $containers as $post_id ) {
                $scanner->scan_post( $post_id );
                $count++;
                WP_CLI::line( "Scanned post ID: {$post_id}" );
            }
        }

        if ( in_array( $type, array( 'all', 'comment' ) ) ) {
            $database = new BLC_Database();
            $containers = $database->get_unsynched_containers( 'comment', $limit );

            foreach ( $containers as $comment_id ) {
                $scanner->scan_comment( $comment_id );
                $count++;
                WP_CLI::line( "Scanned comment ID: {$comment_id}" );
            }
        }

        WP_CLI::success( "Scanned {$count} items." );
    }

    /**
     * Check links for broken status.
     *
     * ## OPTIONS
     *
     * [--limit=<number>]
     * : Number of links to check. Default: 100
     *
     * [--recheck-broken]
     * : Only recheck broken links
     *
     * ## EXAMPLES
     *
     *     wp blc check
     *     wp blc check --limit=50
     *     wp blc check --recheck-broken
     *
     * @param array $args Positional arguments.
     * @param array $assoc_args Associative arguments.
     */
    public function check( $args, $assoc_args ) {
        $limit = isset( $assoc_args['limit'] ) ? (int) $assoc_args['limit'] : 100;
        $recheck_broken = isset( $assoc_args['recheck-broken'] );

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-checker.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-database.php';
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-link.php';

        $checker = new BLC_Checker();
        $database = new BLC_Database();

        WP_CLI::line( 'Checking links...' );

        if ( $recheck_broken ) {
            $links = $database->get_broken_links( array( 'limit' => $limit ) );
        } else {
            $links = $database->get_links_to_check( $limit );
        }

        $progress = \WP_CLI\Utils\make_progress_bar( 'Checking links', count( $links ) );

        $broken_count = 0;
        foreach ( $links as $link ) {
            $result = $checker->check_link( $link->link_id );

            if ( $result['http_code'] >= 400 || $result['timeout'] ) {
                $broken_count++;
            }

            $progress->tick();
        }

        $progress->finish();

        WP_CLI::success( sprintf( 'Checked %d links. Found %d broken links.', count( $links ), $broken_count ) );
    }

    /**
     * Generate a report of broken links.
     *
     * ## OPTIONS
     *
     * [--format=<format>]
     * : Output format (table, csv, json). Default: table
     *
     * [--fields=<fields>]
     * : Comma-separated list of fields to display
     *
     * [--output=<file>]
     * : Save output to file
     *
     * ## EXAMPLES
     *
     *     wp blc report
     *     wp blc report --format=csv
     *     wp blc report --format=csv --output=broken-links.csv
     *
     * @param array $args Positional arguments.
     * @param array $assoc_args Associative arguments.
     */
    public function report( $args, $assoc_args ) {
        $format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
        $output_file = isset( $assoc_args['output'] ) ? $assoc_args['output'] : null;

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-database.php';

        $database = new BLC_Database();
        $links = $database->get_broken_links( array( 'limit' => 999999 ) );

        $data = array();
        foreach ( $links as $link ) {
            $instances = $database->get_instances( $link->link_id );
            $found_in = array();

            foreach ( $instances as $instance ) {
                if ( $instance->container_type === 'post' ) {
                    $post = get_post( $instance->container_id );
                    if ( $post ) {
                        $found_in[] = $post->post_title;
                    }
                }
            }

            $data[] = array(
                'url' => $link->url,
                'status' => $link->status,
                'http_code' => $link->http_code,
                'type' => $link->link_type,
                'last_check' => $link->last_check,
                'found_in' => implode( ', ', $found_in ),
            );
        }

        if ( $output_file ) {
            if ( $format === 'csv' ) {
                $fp = fopen( $output_file, 'w' );
                if ( ! empty( $data ) ) {
                    fputcsv( $fp, array_keys( $data[0] ) );
                    foreach ( $data as $row ) {
                        fputcsv( $fp, $row );
                    }
                }
                fclose( $fp );
                WP_CLI::success( "Report saved to {$output_file}" );
            } elseif ( $format === 'json' ) {
                file_put_contents( $output_file, json_encode( $data, JSON_PRETTY_PRINT ) );
                WP_CLI::success( "Report saved to {$output_file}" );
            }
        } else {
            if ( empty( $data ) ) {
                WP_CLI::success( 'No broken links found!' );
                return;
            }

            $fields = isset( $assoc_args['fields'] ) ? explode( ',', $assoc_args['fields'] ) : array_keys( $data[0] );
            \WP_CLI\Utils\format_items( $format, $data, $fields );
        }
    }

    /**
     * Get statistics about links.
     *
     * ## EXAMPLES
     *
     *     wp blc stats
     *
     * @param array $args Positional arguments.
     * @param array $assoc_args Associative arguments.
     */
    public function stats( $args, $assoc_args ) {
        require_once BLC_PLUGIN_DIR . 'includes/class-blc-database.php';

        $database = new BLC_Database();
        $counts = $database->get_link_counts();

        WP_CLI::line( '' );
        WP_CLI::line( '=== Broken Link Checker Statistics ===' );
        WP_CLI::line( '' );
        WP_CLI::line( sprintf( 'Total Links:      %d', $counts['total'] ) );
        WP_CLI::line( sprintf( 'Broken Links:     %s', WP_CLI::colorize( "%R{$counts['broken']}%n" ) ) );
        WP_CLI::line( sprintf( 'Working Links:    %s', WP_CLI::colorize( "%G{$counts['ok']}%n" ) ) );
        WP_CLI::line( sprintf( 'Warning Links:    %d', $counts['warning'] ) );
        WP_CLI::line( sprintf( 'Dismissed Links:  %d', $counts['dismissed'] ) );
        WP_CLI::line( '' );

        if ( $counts['broken'] > 0 ) {
            $percentage = round( ( $counts['broken'] / $counts['total'] ) * 100, 2 );
            WP_CLI::warning( "You have {$percentage}% broken links!" );
        } else {
            WP_CLI::success( 'No broken links found!' );
        }
    }

    /**
     * Fix broken links.
     *
     * ## OPTIONS
     *
     * <link-id>
     * : The ID of the link to fix
     *
     * <new-url>
     * : The new URL to replace the broken link
     *
     * ## EXAMPLES
     *
     *     wp blc fix 123 https://example.com/new-page
     *
     * @param array $args Positional arguments.
     * @param array $assoc_args Associative arguments.
     */
    public function fix( $args, $assoc_args ) {
        if ( count( $args ) < 2 ) {
            WP_CLI::error( 'Please provide link ID and new URL.' );
        }

        $link_id = (int) $args[0];
        $new_url = $args[1];

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-database.php';

        $database = new BLC_Database();
        $link = $database->get_link( $link_id );

        if ( ! $link ) {
            WP_CLI::error( 'Link not found.' );
        }

        WP_CLI::line( "Old URL: {$link->url}" );
        WP_CLI::line( "New URL: {$new_url}" );

        $instances = $database->get_instances( $link_id );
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

        $database->update_link( $link_id, array(
            'url' => $new_url,
            'broken' => 0,
            'status' => 'ok',
        ) );

        WP_CLI::success( "Updated {$updated_count} instances." );
    }

    /**
     * Unlink broken links.
     *
     * ## OPTIONS
     *
     * <link-id>
     * : The ID of the link to unlink
     *
     * ## EXAMPLES
     *
     *     wp blc unlink 123
     *
     * @param array $args Positional arguments.
     * @param array $assoc_args Associative arguments.
     */
    public function unlink( $args, $assoc_args ) {
        if ( count( $args ) < 1 ) {
            WP_CLI::error( 'Please provide link ID.' );
        }

        $link_id = (int) $args[0];

        require_once BLC_PLUGIN_DIR . 'includes/class-blc-database.php';

        $database = new BLC_Database();
        $link = $database->get_link( $link_id );

        if ( ! $link ) {
            WP_CLI::error( 'Link not found.' );
        }

        $instances = $database->get_instances( $link_id );
        $updated_count = 0;

        foreach ( $instances as $instance ) {
            if ( $instance->container_type === 'post' ) {
                $post = get_post( $instance->container_id );
                if ( $post ) {
                    $field = $instance->container_field;
                    $content = $post->$field;

                    $pattern = '/<a\s+[^>]*href=["\']' . preg_quote( $link->url, '/' ) . '["\'][^>]*>(.*?)<\/a>/is';
                    $new_content = preg_replace( $pattern, '$1', $content );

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

        WP_CLI::success( "Unlinked {$updated_count} instances." );
    }

    /**
     * Clear all plugin data.
     *
     * ## OPTIONS
     *
     * [--yes]
     * : Skip confirmation
     *
     * ## EXAMPLES
     *
     *     wp blc clear --yes
     *
     * @param array $args Positional arguments.
     * @param array $assoc_args Associative arguments.
     */
    public function clear( $args, $assoc_args ) {
        WP_CLI::confirm( 'Are you sure you want to delete all link data?', $assoc_args );

        global $wpdb;

        $tables = array(
            $wpdb->prefix . 'blc_links',
            $wpdb->prefix . 'blc_instances',
            $wpdb->prefix . 'blc_synch',
        );

        foreach ( $tables as $table ) {
            $wpdb->query( "TRUNCATE TABLE {$table}" );
        }

        WP_CLI::success( 'All link data has been cleared.' );
    }
}

// Register the command
WP_CLI::add_command( 'blc', 'BLC_CLI' );
