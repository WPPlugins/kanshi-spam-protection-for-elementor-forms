<?php
/**
 * Plugin Name: Kanshi Spam Protection for Elementor Forms
 * Description: Protect your Elementor Forms from spam with Kanshi's intelligent AI-powered detection. No CAPTCHA challenges, and no changes to your form's design.
 * Version: 1.1.6
 * Author: Kanshi
 * Author URI: https://kanshi.works/?utm_source=wp-plugins&utm_campaign=author-uri&utm_medium=wp-dash
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kanshi-spam-protection-for-elementor-forms
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

define( 'KANSHI_ELEMENTOR_FORMS_VERSION', '1.1.6' );
define( 'KANSHI_ELEMENTOR_FORMS_FILE', __FILE__ );
define( 'KANSHI_ELEMENTOR_FORMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KANSHI_ELEMENTOR_FORMS_URL', plugin_dir_url( __FILE__ ) );

require_once KANSHI_ELEMENTOR_FORMS_DIR . 'includes/class-plugin.php';
register_activation_hook( __FILE__, array( 'Kanshi_Elementor_Forms\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Kanshi_Elementor_Forms\\Plugin', 'deactivate' ) );
add_action( 'plugins_loaded', array( 'Kanshi_Elementor_Forms\\Plugin', 'instance' ), 20 );
