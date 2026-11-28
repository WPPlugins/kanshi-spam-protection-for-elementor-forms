<?php
namespace Kanshi_Elementor_Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Compatibility {
	const MIN_ELEMENTOR = '3.19.0';
	const MIN_PRO       = '3.19.0';
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'notice' ) ); }
	public static function is_supported() {
		return did_action( 'elementor/loaded' ) && defined( 'ELEMENTOR_PRO_VERSION' ) && class_exists( '\\ElementorPro\\Modules\\Forms\\Fields\\Field_Base' ) && version_compare( ELEMENTOR_VERSION, self::MIN_ELEMENTOR, '>=' ) && version_compare( ELEMENTOR_PRO_VERSION, self::MIN_PRO, '>=' ); }
	public function notice() {
		if ( ! current_user_can( 'activate_plugins' ) || self::is_supported() ) {
			return;
		} echo '<div class="notice notice-warning"><p>' . esc_html__( 'Kanshi Spam Protection for Elementor Forms requires Elementor and Elementor Pro 3.19 or later. It is currently inactive.', 'kanshi-spam-protection-for-elementor-forms' ) . '</p></div>'; }
}
