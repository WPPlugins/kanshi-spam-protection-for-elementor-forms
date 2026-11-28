<?php
/**
 * Plugin Name: Kanshi Spam Protection for Elementor Forms
 * Description: Requires Elementor and Elementor Pro. Protect Elementor Pro Forms from spam submissions using intelligent Kanshi spam detection without CAPTCHA challenges.
 * Version: 1.0.0
 * Author: Kanshi
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kanshi-spam-protection-for-elementor-forms
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'KANSHI_ELEMENTOR_FORMS_VERSION', '1.0.0' );
define( 'KANSHI_ELEMENTOR_FORMS_FILE', __FILE__ );
define( 'KANSHI_ELEMENTOR_FORMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KANSHI_ELEMENTOR_FORMS_URL', plugin_dir_url( __FILE__ ) );

require_once KANSHI_ELEMENTOR_FORMS_DIR . 'includes/class-plugin.php';
register_activation_hook( __FILE__, [ 'Kanshi_Elementor_Forms\\Plugin', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'Kanshi_Elementor_Forms\\Plugin', 'deactivate' ] );
add_action( 'plugins_loaded', [ 'Kanshi_Elementor_Forms\\Plugin', 'instance' ], 20 );
