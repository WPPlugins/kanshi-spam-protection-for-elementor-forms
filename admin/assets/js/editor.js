( function ( $ ) {
	'use strict';
	$( function () {
		if ( ! window.elementor || ! elementor.hooks ) { return; }
		elementor.hooks.addFilter( 'elementor_pro/forms/content_template/field/kanshi_spam_protection', function () {
			var config = window.kanshiElementorFormsEditor || {};
			var text = config.configured ? config.enabledText : config.missingKeyText;
			var content = '<div class="kanshi-editor-field-notice">' + _.escape( text || '' );
			if ( ! config.configured ) { content += ' <a href="' + _.escape( config.settingsUrl || '#' ) + '" target="_blank" rel="noopener noreferrer">' + _.escape( config.linkText || '' ) + '</a>'; }
			return content + '</div>';
		} );
	} );
}( jQuery ) );
