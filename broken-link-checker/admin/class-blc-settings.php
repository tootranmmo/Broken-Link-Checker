<?php
/**
 * Settings page functionality
 *
 * @package BrokenLinkChecker
 */

class BLC_Settings {

    /**
     * Register settings.
     */
    public function register_settings() {
        register_setting(
            'blc_options_group',
            'blc_options',
            array( $this, 'sanitize_options' )
        );

        // General section
        add_settings_section(
            'blc_general_section',
            __( 'General Settings', 'broken-link-checker' ),
            array( $this, 'general_section_callback' ),
            'blc-settings'
        );

        add_settings_field(
            'enabled',
            __( 'Enable Link Checking', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_general_section',
            array( 'option_name' => 'enabled', 'label' => __( 'Monitor links and check for broken ones', 'broken-link-checker' ) )
        );

        add_settings_field(
            'check_threshold',
            __( 'Check Interval', 'broken-link-checker' ),
            array( $this, 'number_field_callback' ),
            'blc-settings',
            'blc_general_section',
            array(
                'option_name' => 'check_threshold',
                'label' => __( 'hours between checks', 'broken-link-checker' ),
                'default' => 72,
            )
        );

        // Content types section
        add_settings_section(
            'blc_content_section',
            __( 'Content Types to Check', 'broken-link-checker' ),
            array( $this, 'content_section_callback' ),
            'blc-settings'
        );

        add_settings_field(
            'check_posts',
            __( 'Check Posts', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_content_section',
            array( 'option_name' => 'check_posts', 'label' => __( 'Scan posts for broken links', 'broken-link-checker' ) )
        );

        add_settings_field(
            'check_pages',
            __( 'Check Pages', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_content_section',
            array( 'option_name' => 'check_pages', 'label' => __( 'Scan pages for broken links', 'broken-link-checker' ) )
        );

        add_settings_field(
            'check_comments',
            __( 'Check Comments', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_content_section',
            array( 'option_name' => 'check_comments', 'label' => __( 'Scan comments for broken links', 'broken-link-checker' ) )
        );

        add_settings_field(
            'check_images',
            __( 'Check Images', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_content_section',
            array( 'option_name' => 'check_images', 'label' => __( 'Check image sources', 'broken-link-checker' ) )
        );

        // Display section
        add_settings_section(
            'blc_display_section',
            __( 'Display & SEO', 'broken-link-checker' ),
            array( $this, 'display_section_callback' ),
            'blc-settings'
        );

        add_settings_field(
            'mark_broken_links',
            __( 'Mark Broken Links', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_display_section',
            array( 'option_name' => 'mark_broken_links', 'label' => __( 'Highlight broken links with custom CSS (visible to logged-in editors)', 'broken-link-checker' ) )
        );

        add_settings_field(
            'broken_link_css',
            __( 'Broken Link CSS', 'broken-link-checker' ),
            array( $this, 'text_field_callback' ),
            'blc-settings',
            'blc_display_section',
            array(
                'option_name' => 'broken_link_css',
                'default' => 'background-color: #ffcccc; border-bottom: 1px solid #ff0000;',
                'size' => 'large',
            )
        );

        add_settings_field(
            'nofollow_broken_links',
            __( 'Nofollow Broken Links', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_display_section',
            array( 'option_name' => 'nofollow_broken_links', 'label' => __( 'Add rel="nofollow" to broken links', 'broken-link-checker' ) )
        );

        // Notifications section
        add_settings_section(
            'blc_notifications_section',
            __( 'Email Notifications', 'broken-link-checker' ),
            array( $this, 'notifications_section_callback' ),
            'blc-settings'
        );

        add_settings_field(
            'send_email_notifications',
            __( 'Enable Notifications', 'broken-link-checker' ),
            array( $this, 'checkbox_field_callback' ),
            'blc-settings',
            'blc_notifications_section',
            array( 'option_name' => 'send_email_notifications', 'label' => __( 'Send email notifications when broken links are found', 'broken-link-checker' ) )
        );

        add_settings_field(
            'notification_email',
            __( 'Email Address', 'broken-link-checker' ),
            array( $this, 'text_field_callback' ),
            'blc-settings',
            'blc_notifications_section',
            array(
                'option_name' => 'notification_email',
                'default' => get_option( 'admin_email' ),
                'placeholder' => get_option( 'admin_email' ),
            )
        );

        add_settings_field(
            'notification_schedule',
            __( 'Notification Frequency', 'broken-link-checker' ),
            array( $this, 'select_field_callback' ),
            'blc-settings',
            'blc_notifications_section',
            array(
                'option_name' => 'notification_schedule',
                'options' => array(
                    'daily' => __( 'Daily', 'broken-link-checker' ),
                    'weekly' => __( 'Weekly', 'broken-link-checker' ),
                ),
            )
        );

        // Advanced section
        add_settings_section(
            'blc_advanced_section',
            __( 'Advanced Settings', 'broken-link-checker' ),
            array( $this, 'advanced_section_callback' ),
            'blc-settings'
        );

        add_settings_field(
            'timeout',
            __( 'Connection Timeout', 'broken-link-checker' ),
            array( $this, 'number_field_callback' ),
            'blc-settings',
            'blc_advanced_section',
            array(
                'option_name' => 'timeout',
                'label' => __( 'seconds', 'broken-link-checker' ),
                'default' => 30,
            )
        );

        add_settings_field(
            'exclusion_list',
            __( 'Exclusion List', 'broken-link-checker' ),
            array( $this, 'textarea_field_callback' ),
            'blc-settings',
            'blc_advanced_section',
            array(
                'option_name' => 'exclusion_list',
                'description' => __( 'Enter URLs or patterns to exclude from checking (one per line). You can use wildcards (*).', 'broken-link-checker' ),
            )
        );
    }

    /**
     * Sanitize options.
     *
     * @param array $input Input values.
     * @return array Sanitized values.
     */
    public function sanitize_options( $input ) {
        $sanitized = array();

        $sanitized['enabled'] = ! empty( $input['enabled'] );
        $sanitized['check_posts'] = ! empty( $input['check_posts'] );
        $sanitized['check_pages'] = ! empty( $input['check_pages'] );
        $sanitized['check_comments'] = ! empty( $input['check_comments'] );
        $sanitized['check_images'] = ! empty( $input['check_images'] );
        $sanitized['mark_broken_links'] = ! empty( $input['mark_broken_links'] );
        $sanitized['nofollow_broken_links'] = ! empty( $input['nofollow_broken_links'] );
        $sanitized['send_email_notifications'] = ! empty( $input['send_email_notifications'] );

        $sanitized['check_threshold'] = absint( $input['check_threshold'] );
        $sanitized['timeout'] = absint( $input['timeout'] );

        $sanitized['broken_link_css'] = sanitize_text_field( $input['broken_link_css'] );
        $sanitized['removed_link_css'] = sanitize_text_field( $input['removed_link_css'] );
        $sanitized['notification_email'] = sanitize_email( $input['notification_email'] );
        $sanitized['notification_schedule'] = sanitize_text_field( $input['notification_schedule'] );

        if ( ! empty( $input['exclusion_list'] ) ) {
            $exclusion_array = explode( "\n", $input['exclusion_list'] );
            $sanitized['exclusion_list'] = array_map( 'trim', $exclusion_array );
        } else {
            $sanitized['exclusion_list'] = array();
        }

        return $sanitized;
    }

    /**
     * Section callbacks.
     */
    public function general_section_callback() {
        echo '<p>' . esc_html__( 'Configure basic link checking settings.', 'broken-link-checker' ) . '</p>';
    }

    public function content_section_callback() {
        echo '<p>' . esc_html__( 'Select which content types to monitor for broken links.', 'broken-link-checker' ) . '</p>';
    }

    public function display_section_callback() {
        echo '<p>' . esc_html__( 'Customize how broken links are displayed and handled.', 'broken-link-checker' ) . '</p>';
    }

    public function notifications_section_callback() {
        echo '<p>' . esc_html__( 'Get notified when broken links are detected.', 'broken-link-checker' ) . '</p>';
    }

    public function advanced_section_callback() {
        echo '<p>' . esc_html__( 'Advanced configuration options for power users.', 'broken-link-checker' ) . '</p>';
    }

    /**
     * Field callbacks.
     */
    public function checkbox_field_callback( $args ) {
        $options = get_option( 'blc_options' );
        $value = isset( $options[ $args['option_name'] ] ) ? $options[ $args['option_name'] ] : false;
        ?>
        <label>
            <input type="checkbox" name="blc_options[<?php echo esc_attr( $args['option_name'] ); ?>]" value="1" <?php checked( $value, true ); ?>>
            <?php echo esc_html( $args['label'] ); ?>
        </label>
        <?php
    }

    public function text_field_callback( $args ) {
        $options = get_option( 'blc_options' );
        $value = isset( $options[ $args['option_name'] ] ) ? $options[ $args['option_name'] ] : ( isset( $args['default'] ) ? $args['default'] : '' );
        $size = isset( $args['size'] ) ? $args['size'] : 'regular';
        $placeholder = isset( $args['placeholder'] ) ? $args['placeholder'] : '';
        ?>
        <input type="text" name="blc_options[<?php echo esc_attr( $args['option_name'] ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="<?php echo esc_attr( $size ); ?>-text" placeholder="<?php echo esc_attr( $placeholder ); ?>">
        <?php
        if ( isset( $args['description'] ) ) {
            echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
        }
    }

    public function number_field_callback( $args ) {
        $options = get_option( 'blc_options' );
        $value = isset( $options[ $args['option_name'] ] ) ? $options[ $args['option_name'] ] : ( isset( $args['default'] ) ? $args['default'] : 0 );
        ?>
        <input type="number" name="blc_options[<?php echo esc_attr( $args['option_name'] ); ?>]" value="<?php echo esc_attr( $value ); ?>" min="0" step="1">
        <?php
        if ( isset( $args['label'] ) ) {
            echo ' ' . esc_html( $args['label'] );
        }
    }

    public function textarea_field_callback( $args ) {
        $options = get_option( 'blc_options' );
        $value = isset( $options[ $args['option_name'] ] ) ? $options[ $args['option_name'] ] : array();
        if ( is_array( $value ) ) {
            $value = implode( "\n", $value );
        }
        ?>
        <textarea name="blc_options[<?php echo esc_attr( $args['option_name'] ); ?>]" rows="5" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
        <?php
        if ( isset( $args['description'] ) ) {
            echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
        }
    }

    public function select_field_callback( $args ) {
        $options = get_option( 'blc_options' );
        $value = isset( $options[ $args['option_name'] ] ) ? $options[ $args['option_name'] ] : '';
        ?>
        <select name="blc_options[<?php echo esc_attr( $args['option_name'] ); ?>]">
            <?php foreach ( $args['options'] as $key => $label ) : ?>
                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $label ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }
}
