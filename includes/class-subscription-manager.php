<?php
namespace Kanshi_Elementor_Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Subscription_Manager {
	const OPTION  = 'kanshi_elementor_forms_subscription';
	const MAX_AGE = DAY_IN_SECONDS;
	public static function sync( $site_key = null, $persist = true ) {
		$key    = null === $site_key ? Settings::site_key() : Settings::sanitize_site_key( $site_key );
		$api    = new API_Client();
		$result = $api->verify_site_key( $key );
		if ( is_wp_error( $result ) ) {
			if ( $persist ) {
				self::store_failure( $result->get_error_message() );
			} return $result; }
		$message = $result['message'] ?? '';
		$state   = array(
			'checked_at'      => time(),
			'last_success_at' => time(),
			'key_valid'       => ! empty( $result['key_valid'] ),
			'site_authorized' => ! empty( $result['site_authorized'] ),
			'eligible'        => ! empty( $result['key_valid'] ) && ! empty( $result['site_authorized'] ) && ! empty( $result['subscription_active'] ),
			'message'         => is_scalar( $message ) ? sanitize_text_field( (string) $message ) : '',
			'site'            => self::clean_array( $result['site'] ?? array() ),
			'plan'            => self::clean_array( $result['plan'] ?? array() ),
			'subscription'    => self::clean_array( $result['subscription'] ?? array() ),
			'api_error'       => '',
		);
		if ( $persist ) {
			self::save( $state ); }
		return $state;
	}
	public static function save( array $state ) {
		update_option( self::OPTION, $state, false );
		Logger::log( 'subscription_sync', array( 'eligible' => ! empty( $state['eligible'] ) ? 'yes' : 'no' ) ); }
	public static function state() {
		return wp_parse_args(
			(array) get_option( self::OPTION, array() ),
			array(
				'checked_at'      => 0,
				'last_success_at' => 0,
				'key_valid'       => false,
				'site_authorized' => false,
				'eligible'        => false,
				'message'         => '',
				'site'            => array(),
				'plan'            => array(),
				'subscription'    => array(),
				'api_error'       => '',
			)
		); }
	public static function is_eligible() {
		$state = self::state();
		return ! empty( $state['eligible'] ) && ( time() - (int) $state['last_success_at'] ) <= self::MAX_AGE; }
	public static function clear() {
		delete_option( self::OPTION ); }
	private static function store_failure( $message ) {
		$state               = self::state();
		$state['checked_at'] = time();
		$state['api_error']  = sanitize_text_field( $message );
		update_option( self::OPTION, $state, false );
		Logger::log( 'subscription_sync_failed', array( 'reason' => $state['api_error'] ) ); }
	private static function clean_array( $value ) {
		if ( ! is_array( $value ) ) {
			return array(); }
		$clean = array();
		foreach ( $value as $key => $item ) {
			if ( ! is_scalar( $item ) ) {
				continue; }
			$clean[ sanitize_key( (string) $key ) ] = sanitize_text_field( (string) $item );
		}
		return $clean;
	}
}
