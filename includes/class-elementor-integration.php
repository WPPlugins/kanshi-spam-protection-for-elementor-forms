<?php
namespace Kanshi_Elementor_Forms;

use Elementor\Settings;
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Elementor_Integration {
	public function __construct() {
		add_action( 'elementor/admin/after_create_settings/' . Settings::PAGE_ID, array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'editor_field_template' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'editor_preview_styles' ) );
		add_action( 'elementor_pro/forms/fields/register', array( $this, 'register_field' ) ); }
	public function register( Settings $settings ) {
		$state = Subscription_Manager::state();
		$class = empty( $state['last_success_at'] ) ? 'is-neutral' : ( Subscription_Manager::is_eligible() ? 'is-good' : 'is-bad' );
		$settings->add_section(
			Settings::TAB_INTEGRATIONS,
			'kanshi_spam_protection',
			array(
				'label'    => esc_html__( 'Kanshi', 'kanshi-spam-protection-for-elementor-forms' ),
				'callback' => function () use ( $state, $class ) {
					$this->status_panel( $state, $class ); },
				'fields'   => array(
					'pro_kanshi_spam_site_key'        => array(
						'label'        => esc_html__( 'Site Key', 'kanshi-spam-protection-for-elementor-forms' ),
						'render'       => array( $this, 'render_site_key' ),
						'field_args'   => array( 'id' => 'elementor_pro_kanshi_spam_site_key' ),
						'setting_args' => array( 'sanitize_callback' => array( \Kanshi_Elementor_Forms\Settings::class, 'sanitize_site_key' ) ),
					),
					'pro_kanshi_spam_display_message' => array(
						'label'        => esc_html__( 'Display protection message', 'kanshi-spam-protection-for-elementor-forms' ),
						'field_args'   => array(
							'type'    => 'select',
							'options' => array(
								'no'  => __( 'No', 'kanshi-spam-protection-for-elementor-forms' ),
								'yes' => __( 'Yes', 'kanshi-spam-protection-for-elementor-forms' ),
							),
							'std'     => 'no',
						),
						'setting_args' => array( 'sanitize_callback' => array( $this, 'sanitize_yes_no' ) ),
					),
					'pro_kanshi_spam_failure_policy'  => array(
						'label'      => esc_html__( 'API failure policy', 'kanshi-spam-protection-for-elementor-forms' ),
						'field_args' => array(
							'type'    => 'select',
							'options' => array(
								'open'      => __( 'Fail Open', 'kanshi-spam-protection-for-elementor-forms' ),
								'closed'    => __( 'Fail Closed', 'kanshi-spam-protection-for-elementor-forms' ),
								'log_allow' => __( 'Log and Allow', 'kanshi-spam-protection-for-elementor-forms' ),
							),
							'std'     => 'open',
						),
					),
					'pro_kanshi_spam_message'         => array(
						'label'      => esc_html__( 'Visitor error message', 'kanshi-spam-protection-for-elementor-forms' ),
						'field_args' => array(
							'type' => 'text',
							'std'  => __( 'Your submission could not be processed. Please try again later.', 'kanshi-spam-protection-for-elementor-forms' ),
						),
					),
					'pro_kanshi_spam_logging'         => array(
						'label'      => esc_html__( 'Diagnostic logging', 'kanshi-spam-protection-for-elementor-forms' ),
						'field_args' => array(
							'type'     => 'checkbox',
							'value'    => 'yes',
							'std'      => '',
							'sub_desc' => __( 'Log outcomes without form values.', 'kanshi-spam-protection-for-elementor-forms' ),
						),
					),
					'pro_kanshi_spam_save_reminder'   => array(
						'label'      => '',
						'render'     => array( $this, 'render_save_reminder' ),
						'field_args' => array(),
					),
				),
			)
		);
	}
	public function sanitize_yes_no( $value ) {
		return 'yes' === $value ? 'yes' : 'no'; }
	public function render_site_key( $field ) {
		?>
		<div class="kanshi-key-row">
			<input type="password" id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( $field['id'] ); ?>" value="<?php echo esc_attr( get_option( $field['id'], '' ) ); ?>" class="regular-text" autocomplete="new-password" />
			<button type="button" class="button button-primary" id="kanshi-validate-sync"><?php esc_html_e( 'Validate & Sync', 'kanshi-spam-protection-for-elementor-forms' ); ?></button>
			<a class="button" href="https://app.kanshi.works" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create an account', 'kanshi-spam-protection-for-elementor-forms' ); ?></a>
			<span class="kanshi-sync-message" aria-live="polite"></span>
		</div>
		<p class="description"><?php esc_html_e( 'Stored only on this server and never included in frontend pages.', 'kanshi-spam-protection-for-elementor-forms' ); ?></p>
		<?php
	}
	public function render_save_reminder() {
		echo '<p class="description kanshi-save-reminder">' . esc_html__( 'Remember to save your changes using the Save Changes button at the bottom of this page.', 'kanshi-spam-protection-for-elementor-forms' ) . '</p>'; }
	private function status_panel( array $state, $class ) {
		$plan          = $state['plan']['plan_name'] ?? __( 'Unknown', 'kanshi-spam-protection-for-elementor-forms' );
		$end           = $state['subscription']['end'] ?? '';
		$end_timestamp = $end ? strtotime( (string) $end ) : false;
		$end           = false !== $end_timestamp ? wp_date( 'F j, Y', $end_timestamp ) : ( $end ? sanitize_text_field( (string) $end ) : '-' );
		$site          = $state['site']['site_url'] ?? '';
		$status        = empty( $state['last_success_at'] ) ? __( 'Not yet verified', 'kanshi-spam-protection-for-elementor-forms' ) : ( Subscription_Manager::is_eligible() ? __( 'Verified and active', 'kanshi-spam-protection-for-elementor-forms' ) : __( 'Not eligible or verification is stale', 'kanshi-spam-protection-for-elementor-forms' ) );
		echo '<div class="kanshi-integration-box"><div class="kanshi-status ' . esc_attr( $class ) . '"><p><strong>' . esc_html__( 'Connection:', 'kanshi-spam-protection-for-elementor-forms' ) . '</strong> ' . esc_html( $status ) . '</p><p><strong>' . esc_html__( 'Plan:', 'kanshi-spam-protection-for-elementor-forms' ) . '</strong> ' . esc_html( $plan ) . '</p><p><strong>' . esc_html__( 'Website:', 'kanshi-spam-protection-for-elementor-forms' ) . '</strong> ' . esc_html( $site ?: '-' ) . '</p><p><strong>' . esc_html__( 'Expiration:', 'kanshi-spam-protection-for-elementor-forms' ) . '</strong> ' . esc_html( $end ?: '-' ) . '</p><p><strong>' . esc_html__( 'Last synchronized:', 'kanshi-spam-protection-for-elementor-forms' ) . '</strong> ' . esc_html( $state['last_success_at'] ? wp_date( 'c', $state['last_success_at'] ) : '-' ) . '</p></div></div>';
	}
	public function assets( $hook ) {
		if ( 'elementor_page_elementor' !== $hook ) {
			return; }
		wp_enqueue_style( 'kanshi-elementor-forms-admin', KANSHI_ELEMENTOR_FORMS_URL . 'admin/assets/css/admin.css', array(), KANSHI_ELEMENTOR_FORMS_VERSION );
		wp_enqueue_script( 'kanshi-elementor-forms-admin', KANSHI_ELEMENTOR_FORMS_URL . 'admin/assets/js/admin.js', array( 'jquery' ), KANSHI_ELEMENTOR_FORMS_VERSION, true );
		$config = array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'kanshi_elementor_forms_sync' ),
			'logoUrl'     => KANSHI_ELEMENTOR_FORMS_URL . 'admin/assets/images/kanshi-logo.png',
			'syncingText' => __( 'Syncing...', 'kanshi-spam-protection-for-elementor-forms' ),
			'failedText'  => __( 'Sync failed.', 'kanshi-spam-protection-for-elementor-forms' ),
		);
		wp_add_inline_script( 'kanshi-elementor-forms-admin', 'window.kanshiElementorFormsAdmin = ' . wp_json_encode( $config ) . ';', 'before' );
	}
	public function editor_field_template() {
		$config = array(
			'configured'     => '' !== \Kanshi_Elementor_Forms\Settings::site_key(),
			'settingsUrl'    => \Elementor\Settings::get_url() . '#tab-integrations',
			'enabledText'    => __( 'Spam protection enabled by Kanshi', 'kanshi-spam-protection-for-elementor-forms' ),
			'missingKeyText' => __( 'Please add your site key in the integrations section of Elementor settings', 'kanshi-spam-protection-for-elementor-forms' ),
			'linkText'       => __( 'Open Integrations settings', 'kanshi-spam-protection-for-elementor-forms' ),
		);
		wp_enqueue_style( 'kanshi-elementor-forms-editor', KANSHI_ELEMENTOR_FORMS_URL . 'admin/assets/css/admin.css', array(), KANSHI_ELEMENTOR_FORMS_VERSION );
		wp_enqueue_script( 'kanshi-elementor-forms-editor', KANSHI_ELEMENTOR_FORMS_URL . 'admin/assets/js/editor.js', array( 'jquery', 'elementor-editor' ), KANSHI_ELEMENTOR_FORMS_VERSION, true );
		wp_add_inline_script( 'kanshi-elementor-forms-editor', 'window.kanshiElementorFormsEditor = ' . wp_json_encode( $config ) . ';', 'before' );
	}
	public function editor_preview_styles() {
		wp_enqueue_style( 'kanshi-elementor-forms-editor-preview', KANSHI_ELEMENTOR_FORMS_URL . 'admin/assets/css/editor-preview.css', array(), KANSHI_ELEMENTOR_FORMS_VERSION );
	}
	public function register_field( $registrar ) {
		require_once __DIR__ . '/class-elementor-field.php';
		$registrar->register( new Elementor_Field() ); }
}
