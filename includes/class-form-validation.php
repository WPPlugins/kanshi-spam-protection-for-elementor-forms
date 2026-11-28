<?php
namespace Kanshi_Elementor_Forms;
use ElementorPro\Modules\Forms\Classes\Form_Record;
use ElementorPro\Modules\Forms\Classes\Ajax_Handler;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Form_Validation {
	public function __construct() { add_action( 'elementor_pro/forms/validation', [ $this, 'validate' ], 5, 2 ); }
	public function validate( Form_Record $record, Ajax_Handler $ajax_handler ) {
		$protection = $record->get_field( [ 'type' => 'kanshi_spam_protection' ] );
		if ( empty( $protection ) ) { return; }
		$field = reset( $protection ); $field_id = $field['id'];
		foreach ( $protection as $candidate ) { $record->remove_field( $candidate['id'] ); }
		if ( count( $protection ) > 1 ) { Logger::log( 'duplicate_protection_fields', [ 'form' => (string) $record->get_form_settings( 'form_name' ) ] ); }
		if ( ! Subscription_Manager::is_eligible() ) { $this->handle_failure( $field_id, $ajax_handler, 'ineligible_subscription' ); return; }
		$values = []; foreach ( $record->get( 'fields' ) as $id => $item ) { if ( 'kanshi_spam_protection' !== $item['type'] ) { $values[ $item['title'] ?: $id ] = $item['value']; } }
		$result = ( new API_Client() )->evaluate( Settings::site_key(), $values );
		if ( is_wp_error( $result ) ) { $this->handle_failure( $field_id, $ajax_handler, $result->get_error_code() ); return; }
		if ( ! empty( $result['spam'] ) ) { Logger::log( 'blocked', [ 'form' => (string) $record->get_form_settings( 'form_name' ), 'reason' => $result['reason'] ] ); $ajax_handler->add_error( $field_id, Settings::visitor_message() ); $ajax_handler->add_error_message( Settings::visitor_message() ); return; }
		Logger::log( 'allowed', [ 'form' => (string) $record->get_form_settings( 'form_name' ) ] );
	}
	private function handle_failure( $field_id, Ajax_Handler $ajax_handler, $reason ) {
		$policy = Settings::policy(); Logger::log( 'evaluation_failure', [ 'policy' => $policy, 'reason' => $reason ] );
		if ( 'closed' === $policy || 'ineligible_subscription' === $reason ) { $ajax_handler->add_error( $field_id, Settings::visitor_message() ); $ajax_handler->add_error_message( Settings::visitor_message() ); }
	}
}
