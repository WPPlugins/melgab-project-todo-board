<?php
/**
 * Melgab Project ToDo Board - Uninstall
 *
 * @package melgabProjectTodoBoard
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$mm_todo_tables = [
	$wpdb->prefix . 'mm_todo_task_types',
	$wpdb->prefix . 'mm_todo_projects',
	$wpdb->prefix . 'mm_todo_tasks',
	$wpdb->prefix . 'mm_todo_task_updates',
	$wpdb->prefix . 'mm_todo_task_dependencies',
];

foreach ( $mm_todo_tables as $mm_todo_table ) {
	$mm_todo_table = esc_sql( $mm_todo_table );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$mm_todo_table}`" );
}

delete_option( 'mm_todo_board_version' );
delete_option( 'project_todo_version' );
delete_option( 'mm_todo_allow_editors' );
