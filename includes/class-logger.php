<?php
namespace Kanshi_Elementor_Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Logger {
	const OPTION = 'kanshi_elementor_forms_logs';
	public function __construct() {}
	public static function enabled() {
		return (bool) get_option( Settings::OPTION_LOGGING, false ); }
	public static function log( $event, array $context = array() ) {
		if ( ! self::enabled() ) {
			return; }
		$logs   = (array) get_option( self::OPTION, array() );
		$logs[] = array(
			'time'    => gmdate( 'c' ),
			'event'   => sanitize_key( $event ),
			'context' => array_map( 'sanitize_text_field', $context ),
		);
		update_option( self::OPTION, array_slice( $logs, -100 ), false );
	}
}
