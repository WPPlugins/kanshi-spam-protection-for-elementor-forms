<?php
namespace Kanshi_Elementor_Forms;

use Elementor\Widget_Base;
use ElementorPro\Modules\Forms\Fields\Field_Base;
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Elementor_Field extends Field_Base {
	public function get_type() {
		return 'kanshi_spam_protection'; }
	public function get_name() {
		return esc_html__( 'Kanshi Spam Protection', 'kanshi-spam-protection-for-elementor-forms' ); }
	public function render( $item, $item_index, $form ) {
		if ( ! $this->is_editor_canvas() ) {
			if ( 'yes' === get_option( 'elementor_pro_kanshi_spam_display_message', 'no' ) ) {
				echo '<small class="kanshi-protection-attribution">' . esc_html__( 'Form spam protection by', 'kanshi-spam-protection-for-elementor-forms' ) . ' <a href="https://kanshi.works" target="_blank" rel="noopener noreferrer">Kanshi</a></small>';
			}
			return;
		}
		if ( '' !== Settings::site_key() ) {
			echo '<div class="kanshi-editor-field-notice">' . esc_html__( 'Spam protection enabled by Kanshi', 'kanshi-spam-protection-for-elementor-forms' ) . '</div>';
			return;
		}
		$settings_url = \Elementor\Settings::get_url() . '#tab-integrations';
		echo '<div class="kanshi-editor-field-notice is-warning">' . esc_html__( 'Please add your site key in the integrations section of Elementor settings', 'kanshi-spam-protection-for-elementor-forms' ) . ' <a href="' . esc_url( $settings_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open Integrations settings', 'kanshi-spam-protection-for-elementor-forms' ) . '</a></div>';
	}
	public function update_controls( Widget_Base $widget ) {
		$control = \ElementorPro\Plugin::elementor()->controls_manager->get_control_from_stack( $widget->get_unique_name(), 'form_fields' );
		if ( is_wp_error( $control ) ) {
			return; }
		foreach ( $control['fields'] as $index => $field ) {
			if ( in_array( $field['name'], array( 'required', 'width', 'field_label', 'placeholder', 'field_value' ), true ) ) {
				$control['fields'][ $index ]['conditions']['terms'][] = array(
					'name'     => 'field_type',
					'operator' => '!in',
					'value'    => array( $this->get_type() ),
				);
			}
		}
		$widget->update_control( 'form_fields', $control );
		$widget->add_control(
			'kanshi_spam_protection_notice',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Kanshi Spam Protection is invisible on the frontend. Add it once per form; additional Kanshi fields are ignored.', 'kanshi-spam-protection-for-elementor-forms' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
	}
	public function hide_group( $item, $item_index, $widget ) {
		if ( $this->get_type() === ( $item['field_type'] ?? '' ) ) {
			$item['field_label'] = false;
			if ( ! $this->is_editor_canvas() && 'yes' !== get_option( 'elementor_pro_kanshi_spam_display_message', 'no' ) ) {
				$widget->add_render_attribute( 'field-group' . $item_index, 'style', 'display:none!important' ); }
		}
		return $item;
	}
	private function is_editor_canvas() {
		$elementor = \Elementor\Plugin::$instance;
		return ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() ) || ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() );
	}
	public function __construct() {
		parent::__construct();
		add_filter( 'elementor_pro/forms/render/item/' . $this->get_type(), array( $this, 'hide_group' ), 10, 3 ); }
}
