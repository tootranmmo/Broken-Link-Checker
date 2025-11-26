<?php
/**
 * Plugin Name: Broken Link Checker
 * Plugin URI: https://github.com/tootranmmo/Broken-Link-Checker
 * Description: Automatically monitor your WordPress site for broken links and missing images, so you can fix them proactively and protect your SEO.
 * Version: 1.0.0
 * Author: TooTranMMO
 * Author URI: https://github.com/tootranmmo
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: broken-link-checker
 * Domain Path: /languages
 *
 * @package BrokenLinkChecker
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Current plugin version.
 */
define( 'BLC_VERSION', '1.0.0' );
define( 'BLC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BLC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BLC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function activate_broken_link_checker() {
    require_once BLC_PLUGIN_DIR . 'includes/class-blc-activator.php';
    BLC_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function deactivate_broken_link_checker() {
    require_once BLC_PLUGIN_DIR . 'includes/class-blc-deactivator.php';
    BLC_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_broken_link_checker' );
register_deactivation_hook( __FILE__, 'deactivate_broken_link_checker' );

/**
 * The core plugin class.
 */
require_once BLC_PLUGIN_DIR . 'includes/class-blc-core.php';

/**
 * Begins execution of the plugin.
 */
function run_broken_link_checker() {
    $plugin = new BLC_Core();
    $plugin->run();
}

run_broken_link_checker();

/**
 * Load WP-CLI commands if WP-CLI is available.
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
    require_once BLC_PLUGIN_DIR . 'includes/class-blc-cli.php';
}
