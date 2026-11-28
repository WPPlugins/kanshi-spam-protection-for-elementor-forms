<?php
namespace Kanshi_Elementor_Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Settings {
	const OPTION_KEY     = 'elementor_pro_kanshi_spam_site_key';
	const OPTION_POLICY  = 'elementor_pro_kanshi_spam_failure_policy';
	const OPTION_LOGGING = 'elementor_pro_kanshi_spam_logging';
	const OPTION_MESSAGE = 'elementor_pro_kanshi_spam_message';
	private $syncing_key = false;
	public function __construct() {
		add_action( 'wp_ajax_kanshi_elementor_forms_sync', array( $this, 'sync_ajax' ) );
		add_action( 'updated_option', array( $this, 'site_key_changed' ), 10, 3 ); }
	public static function site_key() {
		return trim( (string) get_option( self::OPTION_KEY, '' ) ); }
	public static function sanitize_site_key( $value ) {
		return sanitize_text_field( (string) $value ); }
	public static function policy() {
		$policy = get_option( self::OPTION_POLICY, 'open' );
		return in_array( $policy, array( 'open', 'closed', 'log_allow' ), true ) ? $policy : 'open'; }
	public static function visitor_message() {
		return sanitize_text_field( (string) get_option( self::OPTION_MESSAGE, __( 'Your submission could not be processed. Please try again later.', 'kanshi-spam-protection-for-elementor-forms' ) ) ); }
	public function site_key_changed( $old, $new, $option ) {
		if ( self::OPTION_KEY === $option && $old !== $new ) {
			Subscription_Manager::clear();
			if ( ! $this->syncing_key && '' !== trim( (string) $new ) ) {
				Subscription_Manager::sync( $new ); }
		} }
	public function sync_ajax() {
		check_ajax_referer( 'kanshi_elementor_forms_sync', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'kanshi-spam-protection-for-elementor-forms' ) ), 403 ); }
		if ( isset( $_POST['site_key'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Unslash here, then sanitize immediately below.
			$raw_site_key = wp_unslash( $_POST['site_key'] );
			$site_key     = self::sanitize_site_key( is_string( $raw_site_key ) ? $raw_site_key : '' );
		} else {
			$site_key = self::site_key();
		}
		if ( '' === $site_key ) {
			wp_send_json_error( array( 'message' => __( 'Enter a Kanshi Site Key first.', 'kanshi-spam-protection-for-elementor-forms' ) ), 400 ); }
		$result = Subscription_Manager::sync( $site_key, false );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 502 ); }
		if ( empty( $result['key_valid'] ) ) {
			wp_send_json_error(
				array(
					'message' => $result['message'] ?: __( 'The Site Key is invalid.', 'kanshi-spam-protection-for-elementor-forms' ),
					'state'   => $result,
				),
				400
			); }
		if ( empty( $result['site_authorized'] ) ) {
			wp_send_json_error(
				array(
					'message' => $result['message'] ?: __( 'The Site Key is not authorized for this website.', 'kanshi-spam-protection-for-elementor-forms' ),
					'state'   => $result,
				),
				400
			); }
		$this->syncing_key = true;
		update_option( self::OPTION_KEY, $site_key );
		$this->syncing_key = false;
		Subscription_Manager::save( $result );
		if ( empty( $result['eligible'] ) ) {
			wp_send_json_error(
				array(
					'message' => $result['message'] ?: __( 'The Kanshi subscription is not active.', 'kanshi-spam-protection-for-elementor-forms' ),
					'state'   => $result,
				),
				400
			); }
		wp_send_json_success(
			array(
				'message' => __( 'Kanshi subscription information synchronized.', 'kanshi-spam-protection-for-elementor-forms' ),
				'state'   => $result,
			)
		); }
}
