<?php
/**
 * Plugin Name:       StackMime Forms – Contact & Quote Forms
 * Plugin URI:        https://stackmime.com/plugins/stackmime-forms/
 * Description:       Lightweight contact, quote and booking forms with a simple builder. Every entry is saved in WordPress, with email alerts, a customer auto-reply, CSV export and spam protection without puzzles.
 * Version:           2.0.5
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            StackMIME
 * Author URI:        https://stackmime.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       stackmime-forms
 *
 * @package StackMime\Forms
 */

defined( 'ABSPATH' ) || exit;

define( 'STACKMIME_FORMS_VERSION', '2.0.5' );
define( 'STACKMIME_FORMS_FILE', __FILE__ );
define( 'STACKMIME_FORMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'STACKMIME_FORMS_URL', plugin_dir_url( __FILE__ ) );

require_once STACKMIME_FORMS_DIR . 'includes/settings.php';
require_once STACKMIME_FORMS_DIR . 'includes/registry.php';
require_once STACKMIME_FORMS_DIR . 'includes/builder.php';
require_once STACKMIME_FORMS_DIR . 'includes/entries.php';
require_once STACKMIME_FORMS_DIR . 'includes/notify.php';
require_once STACKMIME_FORMS_DIR . 'includes/submit.php';
require_once STACKMIME_FORMS_DIR . 'includes/frontend.php';
require_once STACKMIME_FORMS_DIR . 'includes/block.php';
if ( is_admin() ) {
	require_once STACKMIME_FORMS_DIR . 'includes/ui.php';
	require_once STACKMIME_FORMS_DIR . 'includes/builder-admin.php';
	require_once STACKMIME_FORMS_DIR . 'includes/admin.php';
	require_once STACKMIME_FORMS_DIR . 'includes/guide.php';
}

register_activation_hook( __FILE__, 'stackmime_forms_activate' );
register_deactivation_hook( __FILE__, 'stackmime_forms_deactivate' );

/**
 * Create the entries table and schedule clean-up.
 */
function stackmime_forms_activate() {
	if ( false === get_option( 'stackmime_forms_welcome' ) && false === get_option( 'stackmime_forms_db_version' ) ) {
		add_option( 'stackmime_forms_welcome', 1, '', false ); // First install only.
	}
	stackmime_forms_install_table();
	stackmime_forms_seed();
	if ( ! wp_next_scheduled( 'stackmime_forms_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'stackmime_forms_cleanup' );
	}
}

/**
 * Stop the clean-up job.
 */
function stackmime_forms_deactivate() {
	wp_clear_scheduled_hook( 'stackmime_forms_cleanup' );
}

// On init (priority 1) so the starter form's texts can be translated, and before forms are registered at priority 5.
add_action(
	'init',
	function () {
		if ( get_option( 'stackmime_forms_db_version' ) !== STACKMIME_FORMS_VERSION ) {
			stackmime_forms_install_table();
			stackmime_forms_seed();
		}
	},
	1
);

/**
 * Capability needed to see entries and settings.
 */
function stackmime_forms_cap() {
	return apply_filters( 'stackmime_forms_capability', 'manage_options' );
}

/**
 * Pro add-on name for the sidebar.
 */
function stackmime_forms_pro_title() {
	return __( 'StackMime Forms Pro', 'stackmime-forms' );
}

/**
 * What the separate Pro add-on adds. Information only; nothing in the free plugin is locked.
 */
function stackmime_forms_pro_features() {
	return array(
		__( 'Multi-step forms', 'stackmime-forms' ),
		__( 'Conditional fields', 'stackmime-forms' ),
		__( 'CRM and Google Sheets integrations', 'stackmime-forms' ),
		__( 'Scheduled exports and date ranges', 'stackmime-forms' ),
		__( 'Priority email support', 'stackmime-forms' ),
	);
}
