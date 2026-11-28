<?php
namespace Kanshi_Elementor_Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Cron {
	public function __construct() {
		add_filter( 'cron_schedules', array( $this, 'schedule' ) );
		add_action( 'kanshi_elementor_forms_sync', array( $this, 'sync' ) ); }
	public function schedule( $schedules ) {
		$schedules['kanshi_elementor_forms_twice_daily'] = array(
			'interval' => 12 * HOUR_IN_SECONDS,
			'display'  => __( 'Every 12 hours (Kanshi)', 'kanshi-spam-protection-for-elementor-forms' ),
		);
		return $schedules; }
	public function sync() {
		if ( Settings::site_key() ) {
			Subscription_Manager::sync(); } }
}
