<?php
/**
 * Export functionality class
 *
 * @package BrokenLinkChecker
 */

class BLC_Exporter {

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
     * Export links to CSV.
     *
     * @param array $args Export arguments.
     * @return string CSV content.
     */
    public function export_to_csv( $args = array() ) {
        $defaults = array(
            'status' => '',
            'broken' => '',
            'link_type' => '',
        );

        $args = wp_parse_args( $args, $defaults );

        // Get all links based on filters
        $links = $this->database->get_links( array_merge( $args, array( 'limit' => 999999 ) ) );

        // Create CSV content
        $csv = array();

        // Headers
        $csv[] = array(
            'URL',
            'Status',
            'HTTP Code',
            'Link Type',
            'Last Check',
            'Check Count',
            'Found In',
            'First Failure',
        );

        // Data rows
        foreach ( $links as $link ) {
            $instances = $this->database->get_instances( $link->link_id );
            $found_in = array();

            foreach ( $instances as $instance ) {
                if ( $instance->container_type === 'post' ) {
                    $post = get_post( $instance->container_id );
                    if ( $post ) {
                        $found_in[] = $post->post_title . ' (ID: ' . $post->ID . ')';
                    }
                } elseif ( $instance->container_type === 'comment' ) {
                    $found_in[] = 'Comment #' . $instance->container_id;
                }
            }

            $csv[] = array(
                $link->url,
                $link->status,
                $link->http_code,
                $link->link_type,
                $link->last_check ? $link->last_check : 'Never',
                $link->check_count,
                implode( '; ', $found_in ),
                $link->first_failure ? $link->first_failure : 'N/A',
            );
        }

        return $this->generate_csv( $csv );
    }

    /**
     * Generate CSV string from array.
     *
     * @param array $data CSV data.
     * @return string CSV content.
     */
    private function generate_csv( $data ) {
        $output = fopen( 'php://temp', 'r+' );

        foreach ( $data as $row ) {
            fputcsv( $output, $row );
        }

        rewind( $output );
        $csv = stream_get_contents( $output );
        fclose( $output );

        return $csv;
    }

    /**
     * Export links to Excel (HTML table that Excel can open).
     *
     * @param array $args Export arguments.
     * @return string HTML content.
     */
    public function export_to_excel( $args = array() ) {
        $defaults = array(
            'status' => '',
            'broken' => '',
            'link_type' => '',
        );

        $args = wp_parse_args( $args, $defaults );

        // Get all links based on filters
        $links = $this->database->get_links( array_merge( $args, array( 'limit' => 999999 ) ) );

        // Create HTML table
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #4CAF50; color: white; font-weight: bold; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .broken { background-color: #ffcccc; }
        .ok { background-color: #ccffcc; }
    </style>
</head>
<body>
    <h1>Broken Link Checker Report</h1>
    <p>Generated: ' . current_time( 'mysql' ) . '</p>
    <p>Total Links: ' . count( $links ) . '</p>
    <table>
        <thead>
            <tr>
                <th>URL</th>
                <th>Status</th>
                <th>HTTP Code</th>
                <th>Link Type</th>
                <th>Last Check</th>
                <th>Check Count</th>
                <th>Found In</th>
                <th>First Failure</th>
            </tr>
        </thead>
        <tbody>';

        foreach ( $links as $link ) {
            $instances = $this->database->get_instances( $link->link_id );
            $found_in = array();

            foreach ( $instances as $instance ) {
                if ( $instance->container_type === 'post' ) {
                    $post = get_post( $instance->container_id );
                    if ( $post ) {
                        $found_in[] = $post->post_title . ' (ID: ' . $post->ID . ')';
                    }
                } elseif ( $instance->container_type === 'comment' ) {
                    $found_in[] = 'Comment #' . $instance->container_id;
                }
            }

            $row_class = $link->broken ? 'broken' : 'ok';

            $html .= '<tr class="' . $row_class . '">
                <td>' . esc_html( $link->url ) . '</td>
                <td>' . esc_html( $link->status ) . '</td>
                <td>' . esc_html( $link->http_code ) . '</td>
                <td>' . esc_html( $link->link_type ) . '</td>
                <td>' . esc_html( $link->last_check ? $link->last_check : 'Never' ) . '</td>
                <td>' . esc_html( $link->check_count ) . '</td>
                <td>' . esc_html( implode( '; ', $found_in ) ) . '</td>
                <td>' . esc_html( $link->first_failure ? $link->first_failure : 'N/A' ) . '</td>
            </tr>';
        }

        $html .= '</tbody>
    </table>
</body>
</html>';

        return $html;
    }

    /**
     * Generate PDF report.
     *
     * @param array $args Report arguments.
     * @return string HTML content for PDF.
     */
    public function generate_pdf_report( $args = array() ) {
        $defaults = array(
            'status' => '',
            'broken' => '',
            'link_type' => '',
        );

        $args = wp_parse_args( $args, $defaults );

        $links = $this->database->get_links( array_merge( $args, array( 'limit' => 999999 ) ) );
        $counts = $this->database->get_link_counts();

        // Generate HTML for PDF
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        h1 { color: #333; border-bottom: 3px solid #4CAF50; padding-bottom: 10px; }
        .summary { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 5px; }
        .summary-item { display: inline-block; margin-right: 30px; }
        .summary-number { font-size: 32px; font-weight: bold; color: #4CAF50; }
        .broken-number { color: #d63638; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 12px; }
        th { background-color: #4CAF50; color: white; font-weight: bold; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .status-broken { color: #d63638; font-weight: bold; }
        .status-ok { color: #00a32a; font-weight: bold; }
        .footer { margin-top: 40px; text-align: center; color: #666; font-size: 11px; }
    </style>
</head>
<body>
    <h1>Broken Link Checker Report</h1>
    <p><strong>Site:</strong> ' . get_bloginfo( 'name' ) . '</p>
    <p><strong>URL:</strong> ' . home_url() . '</p>
    <p><strong>Generated:</strong> ' . current_time( 'F j, Y g:i A' ) . '</p>

    <div class="summary">
        <h2>Summary</h2>
        <div class="summary-item">
            <div class="summary-number">' . $counts['total'] . '</div>
            <div>Total Links</div>
        </div>
        <div class="summary-item">
            <div class="summary-number broken-number">' . $counts['broken'] . '</div>
            <div>Broken Links</div>
        </div>
        <div class="summary-item">
            <div class="summary-number">' . $counts['ok'] . '</div>
            <div>Working Links</div>
        </div>
        <div class="summary-item">
            <div class="summary-number">' . $counts['dismissed'] . '</div>
            <div>Dismissed</div>
        </div>
    </div>';

        if ( ! empty( $links ) ) {
            $html .= '<h2>Link Details</h2>
            <table>
                <thead>
                    <tr>
                        <th style="width: 30%;">URL</th>
                        <th>Status</th>
                        <th>HTTP</th>
                        <th>Type</th>
                        <th>Last Check</th>
                        <th style="width: 25%;">Found In</th>
                    </tr>
                </thead>
                <tbody>';

            foreach ( $links as $link ) {
                $instances = $this->database->get_instances( $link->link_id );
                $found_in = array();

                foreach ( $instances as $instance ) {
                    if ( $instance->container_type === 'post' ) {
                        $post = get_post( $instance->container_id );
                        if ( $post ) {
                            $found_in[] = $post->post_title;
                        }
                    }
                }

                $status_class = $link->broken ? 'status-broken' : 'status-ok';

                $html .= '<tr>
                    <td style="word-break: break-all;">' . esc_html( $link->url ) . '</td>
                    <td class="' . $status_class . '">' . esc_html( strtoupper( $link->status ) ) . '</td>
                    <td>' . esc_html( $link->http_code ) . '</td>
                    <td>' . esc_html( ucfirst( $link->link_type ) ) . '</td>
                    <td>' . esc_html( $link->last_check ? date( 'M j, Y', strtotime( $link->last_check ) ) : 'Never' ) . '</td>
                    <td>' . esc_html( implode( ', ', array_slice( $found_in, 0, 3 ) ) ) . ( count( $found_in ) > 3 ? '...' : '' ) . '</td>
                </tr>';
            }

            $html .= '</tbody>
            </table>';
        }

        $html .= '<div class="footer">
        <p>Generated by Broken Link Checker Plugin for WordPress</p>
        <p>This report contains ' . count( $links ) . ' links</p>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Send CSV download headers.
     *
     * @param string $filename Filename.
     * @param string $content CSV content.
     */
    public function send_csv_download( $filename, $content ) {
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        echo $content;
        exit;
    }

    /**
     * Send Excel download headers.
     *
     * @param string $filename Filename.
     * @param string $content HTML content.
     */
    public function send_excel_download( $filename, $content ) {
        header( 'Content-Type: application/vnd.ms-excel; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        echo $content;
        exit;
    }

    /**
     * Send PDF download headers.
     *
     * @param string $filename Filename.
     * @param string $content HTML content.
     */
    public function send_pdf_download( $filename, $content ) {
        // Note: This requires a PDF library like TCPDF or Dompdf
        // For now, we'll send as HTML that can be saved as PDF
        header( 'Content-Type: text/html; charset=utf-8' );
        header( 'Content-Disposition: inline; filename="' . $filename . '"' );

        echo $content;
        exit;
    }
}
