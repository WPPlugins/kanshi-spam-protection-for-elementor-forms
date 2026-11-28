<?php
namespace Kanshi_Elementor_Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class API_Client {
	const LICENSE_ENDPOINT    = 'https://api.kanshi.works/api/v1/license/verify';
	const VALIDATION_ENDPOINT = 'https://api.kanshi.works/api/v1/validate';
	public function verify_site_key( $site_key ) {
		if ( '' === $site_key ) {
			return new \WP_Error( 'missing_key', __( 'Enter a Kanshi Site Key first.', 'kanshi-spam-protection-for-elementor-forms' ) ); }
		return $this->request(
			self::LICENSE_ENDPOINT,
			array(
				'api_key'  => $site_key,
				'site_url' => home_url( '/' ),
			),
			array()
		);
	}
	public function evaluate( $site_key, array $fields ) {
		$lines = array();
		foreach ( $fields as $name => $value ) {
			if ( ! is_scalar( $name ) || ! $this->is_allowed_field( $name ) ) {
				continue; }
			if ( is_array( $value ) ) {
				$value = array_filter(
					array_map(
						static function ( $item ) {
							return is_scalar( $item ) ? sanitize_text_field( (string) $item ) : '';
						},
						$value
					)
				);
				$value = implode( ', ', $value );
			}
			if ( ! is_scalar( $value ) ) {
				continue; }
			$value = trim( wp_strip_all_tags( (string) $value ) );
			if ( '' !== $value ) {
				$lines[] = sanitize_text_field( (string) $name ) . ': ' . $value; }
		}
		$result = $this->request(
			self::VALIDATION_ENDPOINT,
			implode( "\n", $lines ),
			array(
				'x-api-key' => $site_key,
				'action'    => 'result',
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result; }
		if ( ! isset( $result['result'] ) || ! is_scalar( $result['result'] ) || ! in_array( strtolower( (string) $result['result'] ), array( 'legitimate', 'spam' ), true ) ) {
			return new \WP_Error( 'malformed_response', __( 'Kanshi returned an unrecognized evaluation response.', 'kanshi-spam-protection-for-elementor-forms' ) ); }
		$reason = $result['submission_reason'] ?? '';
		$score  = $result['confidence_level'] ?? null;
		return array(
			'spam'   => 'spam' === strtolower( (string) $result['result'] ),
			'reason' => is_scalar( $reason ) ? sanitize_text_field( (string) $reason ) : '',
			'score'  => is_numeric( $score ) ? (float) $score : null,
		);
	}
	private function request( $url, $body, array $headers ) {
		$response = wp_remote_post(
			$url,
			array(
				'timeout'             => 10,
				'limit_response_size' => MB_IN_BYTES,
				'sslverify'           => true,
				'headers'             => array_merge(
					array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					$headers
				),
				'body'                => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'network_error', $response->get_error_message() ); }
		$status = wp_remote_retrieve_response_code( $response );
		$json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $json ) ) {
			return new \WP_Error( 'malformed_response', __( 'Kanshi returned an invalid response.', 'kanshi-spam-protection-for-elementor-forms' ) ); }
		if ( $status < 200 || $status >= 300 ) {
			$message = $json['detail'] ?? $json['message'] ?? "HTTP $status";
			$message = is_scalar( $message ) ? sanitize_text_field( (string) $message ) : __( 'Kanshi API request failed.', 'kanshi-spam-protection-for-elementor-forms' );
			return new \WP_Error( 'api_' . $status, $message );
		}
		return $json;
	}
	public function is_allowed_field( $name, $type = '' ) {
		$name          = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $name ) );
		$type          = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $type ) );
		$blocked_types = array( 'file', 'password', 'hidden', 'creditcard', 'card', 'cardnumber', 'cvv', 'cvc', 'payment', 'signature' );
		$blocked_names = array( 'password', 'passwd', 'passcode', 'nonce', 'captcha', 'kanshispamprotection', 'creditcard', 'cardnumber', 'cardholder', 'cvv', 'cvc', 'securitycode', 'payment', 'bankaccount', 'secret', 'apikey', 'accesstoken' );
		if ( in_array( $type, $blocked_types, true ) ) {
			return false; }
		foreach ( $blocked_names as $blocked ) {
			if ( false !== strpos( $name, $blocked ) ) {
				return false; }
		}
		return true;
	}
}
