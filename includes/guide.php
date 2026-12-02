<?php
/**
 * Getting started guide.
 *
 * @package StackMime\Forms
 */

defined( 'ABSPATH' ) || exit;

stackmime_forms_ui_welcome( admin_url( 'admin.php?page=stackmime-forms-guide' ) );

/**
 * Getting started screen.
 */
function stackmime_forms_render_guide() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$first = array_key_first( stackmime_forms_builder_all() );
	echo '<div class="wrap smui">';
	stackmime_forms_admin_header( 'guide' );
	stackmime_forms_ui_open( true );
	stackmime_forms_ui_guide(
		array(
			'title'   => __( 'Welcome to StackMime Forms', 'stackmime-forms' ),
			'intro'   => __( 'A ready Contact form is already waiting for you. Every entry is saved here first, then emailed, so you never lose a lead.', 'stackmime-forms' ),
			'hero'    => array( __( 'Open your forms', 'stackmime-forms' ), admin_url( 'admin.php?page=stackmime-forms-builder' ) ),
			'steps'   => array(
				array( __( 'Edit the Contact form or start from a template', 'stackmime-forms' ), __( 'Add, reorder and edit fields with a live preview. Templates include quote request, call-back, booking and feedback forms.', 'stackmime-forms' ), $first ? admin_url( 'admin.php?page=stackmime-forms-builder&form=' . $first ) : admin_url( 'admin.php?page=stackmime-forms-builder' ), __( 'Open the builder', 'stackmime-forms' ) ),
				array( __( 'Add it to a page', 'stackmime-forms' ), __( 'Edit any page, add the <strong>StackMime Form</strong> block and choose your form. Or paste its shortcode, for example <code>[stackmime_form id="contact"]</code>.', 'stackmime-forms' ), admin_url( 'post-new.php?post_type=page' ), __( 'New page', 'stackmime-forms' ) ),
				array( __( 'Check where alerts go', 'stackmime-forms' ), __( 'Set the email address that receives new entries, and the confirmation sent to the person who filled in the form.', 'stackmime-forms' ), admin_url( 'admin.php?page=stackmime-forms-settings' ), __( 'Open settings', 'stackmime-forms' ) ),
				array( __( 'Send a test entry', 'stackmime-forms' ), __( 'Fill in the form on your site once. The entry appears under Entries with the status of its email alert.', 'stackmime-forms' ), admin_url( 'admin.php?page=stackmime-forms' ), __( 'View entries', 'stackmime-forms' ) ),
			),
			'tips'    => array(
				array( __( 'Email alerts in spam?', 'stackmime-forms' ), __( 'Your server\'s default mail is often filtered. An SMTP plugin such as StackMime Mail fixes that.', 'stackmime-forms' ) ),
				array( __( 'Matches your theme', 'stackmime-forms' ), __( 'Forms use your theme\'s fonts. Set an accent colour under Settings, or switch the styles off.', 'stackmime-forms' ) ),
				array( __( 'Spam stopped quietly', 'stackmime-forms' ), __( 'No puzzles for visitors. Suspected spam is kept in the Spam view for 30 days.', 'stackmime-forms' ) ),
				array( __( 'Export any time', 'stackmime-forms' ), __( 'Download entries as a CSV that opens cleanly in Excel or Google Sheets.', 'stackmime-forms' ) ),
			),
			'service' => array(
				__( 'Want more enquiries from your website?', 'stackmime-forms' ),
				__( 'A form helps, but the page around it decides whether people fill it in. StackMIME builds websites around getting enquiries. Ask for a free check of your website.', 'stackmime-forms' ),
				__( 'Get a free website check', 'stackmime-forms' ),
				'/#check',
			),
			'faq'     => array(
				array( __( 'Can I put two fields side by side?', 'stackmime-forms' ), __( 'Yes. Set both to Half width in the builder. On phones they stack.', 'stackmime-forms' ) ),
				array( __( 'What do {name} and {entry} mean?', 'stackmime-forms' ), __( 'They are placeholders in email subjects and the auto-reply. Use any field key, such as {company}, plus {site} and {entry}.', 'stackmime-forms' ) ),
				array( __( 'Does it work with page caching?', 'stackmime-forms' ), __( 'Yes. Forms are sent through the REST API and are never cached.', 'stackmime-forms' ) ),
			),
		)
	);
	stackmime_forms_ui_close( true );
	echo '</div>';
}
