<?php
namespace Kanshi_Elementor_Forms;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class API_Client {
	const LICENSE_ENDPOINT = 'https://api.kanshi.works/api/v1/license/verify';
	const VALIDATION_ENDPOINT = 'https://api.kanshi.works/api/v1/validate';
	public function verify_site_key( $site_key ) {
		if ( '' === $site_key ) { return new \WP_Error( 'missing_key', __( 'Enter a Kanshi Site Key first.', 'kanshi-spam-protection-for-elementor-forms' ) ); }
		return $this->request( self::LICENSE_ENDPOINT, [ 'api_key' => $site_key, 'site_url' => home_url( '/' ) ], [] );
	}
	public function evaluate( $site_key, array $fields ) {
		$lines = [];
		foreach ( $fields as $name => $value ) { if ( $this->allowed_field( $name ) && '' !== trim( (string) $value ) ) { $lines[] = sanitize_text_field( $name ) . ': ' . trim( wp_strip_all_tags( is_array( $value ) ? implode( ', ', array_map( 'sanitize_text_field', $value ) ) : (string) $value ) ); } }
		$result = $this->request( self::VALIDATION_ENDPOINT, implode( "\n", $lines ), [ 'x-api-key' => $site_key, 'action' => 'result' ] );
		if ( is_wp_error( $result ) ) { return $result; }
		if ( ! isset( $result['result'] ) || ! in_array( strtolower( (string) $result['result'] ), [ 'legitimate', 'spam' ], true ) ) { return new \WP_Error( 'malformed_response', __( 'Kanshi returned an unrecognized evaluation response.', 'kanshi-spam-protection-for-elementor-forms' ) ); }
		return [ 'spam' => 'spam' === strtolower( $result['result'] ), 'reason' => sanitize_text_field( (string) ( $result['submission_reason'] ?? '' ) ), 'score' => isset( $result['confidence_level'] ) ? (float) $result['confidence_level'] : null ];
	}
	private function request( $url, $body, array $headers ) {
		$response = wp_remote_post( $url, [ 'timeout' => 25, 'sslverify' => true, 'headers' => array_merge( [ 'Content-Type' => 'application/json', 'Accept' => 'application/json' ], $headers ), 'body' => wp_json_encode( $body ) ] );
		if ( is_wp_error( $response ) ) { return new \WP_Error( 'network_error', $response->get_error_message() ); }
		$status = wp_remote_retrieve_response_code( $response ); $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $json ) ) { return new \WP_Error( 'malformed_response', __( 'Kanshi returned an invalid response.', 'kanshi-spam-protection-for-elementor-forms' ) ); }
		if ( $status < 200 || $status >= 300 ) { return new \WP_Error( 'api_' . $status, sanitize_text_field( (string) ( $json['detail'] ?? $json['message'] ?? "HTTP $status" ) ) ); }
		return $json;
	}
	private function allowed_field( $name ) { $name = strtolower( (string) $name ); foreach ( [ 'password', 'pass', 'nonce', 'captcha', 'kanshi_spam_protection' ] as $blocked ) { if ( false !== strpos( $name, $blocked ) ) { return false; } } return true; }
}
