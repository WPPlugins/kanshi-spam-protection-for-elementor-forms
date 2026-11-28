<?php
namespace Kanshi_Elementor_Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Plugin {
	private static $instance;
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self(); }
		return self::$instance;
	}
	public static function activate() {
		if ( ! wp_next_scheduled( 'kanshi_elementor_forms_sync' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'kanshi_elementor_forms_sync' ); }
	}
	public static function deactivate() {
		wp_clear_scheduled_hook( 'kanshi_elementor_forms_sync' ); }
	private function __construct() {
		foreach ( array( 'class-api-client.php', 'class-subscription-manager.php', 'class-logger.php', 'class-settings.php', 'class-elementor-compatibility.php', 'class-elementor-integration.php', 'class-cron.php' ) as $file ) {
			require_once __DIR__ . '/' . $file; }
		new Logger();
		new Settings();
		new Compatibility();
		new Cron();
		if ( Compatibility::is_supported() ) {
			require_once __DIR__ . '/class-form-validation.php';
			require_once __DIR__ . '/class-atomic-forms-integration.php';
			new Elementor_Integration();
			new Form_Validation();
			new Atomic_Forms_Integration();
		}
	}
}
