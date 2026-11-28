<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit; }
delete_option( 'elementor_pro_kanshi_spam_site_key' );
delete_option( 'elementor_pro_kanshi_spam_display_message' );
delete_option( 'elementor_pro_kanshi_spam_failure_policy' );
delete_option( 'elementor_pro_kanshi_spam_logging' );
delete_option( 'elementor_pro_kanshi_spam_message' );
delete_option( 'kanshi_elementor_forms_subscription' );
delete_option( 'kanshi_elementor_forms_logs' );
wp_clear_scheduled_hook( 'kanshi_elementor_forms_sync' );
