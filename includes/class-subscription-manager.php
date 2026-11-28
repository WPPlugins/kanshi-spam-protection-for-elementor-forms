<?php
namespace Kanshi_Elementor_Forms;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Subscription_Manager {
	const OPTION = 'kanshi_elementor_forms_subscription'; const MAX_AGE = DAY_IN_SECONDS;
	public static function sync( $site_key = null ) {
		$key = null === $site_key ? Settings::site_key() : Settings::sanitize_site_key( $site_key ); $api = new API_Client(); $result = $api->verify_site_key( $key );
		if ( is_wp_error( $result ) ) { self::store_failure( $result->get_error_message() ); return $result; }
		$state = [ 'checked_at' => time(), 'last_success_at' => time(), 'key_valid' => ! empty( $result['key_valid'] ), 'site_authorized' => ! empty( $result['site_authorized'] ), 'eligible' => ! empty( $result['key_valid'] ) && ! empty( $result['site_authorized'] ) && ! empty( $result['subscription_active'] ), 'message' => sanitize_text_field( (string) ( $result['message'] ?? '' ) ), 'site' => self::clean_array( $result['site'] ?? [] ), 'plan' => self::clean_array( $result['plan'] ?? [] ), 'subscription' => self::clean_array( $result['subscription'] ?? [] ), 'api_error' => '' ];
		update_option( self::OPTION, $state, false ); Logger::log( 'subscription_sync', [ 'eligible' => $state['eligible'] ? 'yes' : 'no' ] ); return $state;
	}
	public static function state() { return wp_parse_args( (array) get_option( self::OPTION, [] ), [ 'checked_at' => 0, 'last_success_at' => 0, 'key_valid' => false, 'site_authorized' => false, 'eligible' => false, 'message' => '', 'site' => [], 'plan' => [], 'subscription' => [], 'api_error' => '' ] ); }
	public static function is_eligible() { $state = self::state(); return ! empty( $state['eligible'] ) && ( time() - (int) $state['last_success_at'] ) <= self::MAX_AGE; }
	public static function clear() { delete_option( self::OPTION ); }
	private static function store_failure( $message ) { $state = self::state(); $state['checked_at'] = time(); $state['api_error'] = sanitize_text_field( $message ); update_option( self::OPTION, $state, false ); Logger::log( 'subscription_sync_failed', [ 'reason' => $state['api_error'] ] ); }
	private static function clean_array( $value ) { return is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : []; }
}
