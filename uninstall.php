<?php
/**
 * Remove data on uninstall, only if the owner asked for it (entries are customer leads).
 *
 * @package StackMime\Forms
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$stackmime_forms_settings = get_option( 'stackmime_forms_settings', array() );
if ( ! empty( $stackmime_forms_settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}stackmime_entries" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
	delete_option( 'stackmime_forms_settings' );
	delete_option( 'stackmime_forms_db_version' );
	delete_option( 'stackmime_forms_builder' );
	delete_option( 'stackmime_forms_seeded' );
	delete_option( 'stackmime_forms_welcome' );
}
wp_clear_scheduled_hook( 'stackmime_forms_cleanup' );
