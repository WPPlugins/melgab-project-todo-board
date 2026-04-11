<?php
/**
 * Project Melgab Project ToDo Board - task types
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MM_Todo_Task_Types' ) ) {

	class MM_Todo_Task_Types {

		protected static function get_cache_group() {
			return 'mm_todo_task_types';
		}

		protected static function get_cache_key( $suffix ) {
			return 'mm_todo_task_types_' . $suffix;
		}

		protected static function clear_cache() {
			wp_cache_delete( self::get_cache_key( 'all_active' ), self::get_cache_group() );
			wp_cache_delete( self::get_cache_key( 'all_with_inactive' ), self::get_cache_group() );
			wp_cache_delete( self::get_cache_key( 'default' ), self::get_cache_group() );
		}

		/**
		 * Get all active task types.
		 */
		public static function get_all() {
			global $wpdb;

			$cache_key = self::get_cache_key( 'all_active' );
			$cached    = wp_cache_get( $cache_key, self::get_cache_group() );

			if ( false !== $cached ) {
				return $cached;
			}

			$table = esc_sql( MM_Todo_Schema::get_table( 'task_types' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$results = $wpdb->get_results( "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY sort_order ASC, label ASC" );

			wp_cache_set( $cache_key, $results, self::get_cache_group() );

			return $results;
		}

		/**
		 * Get all task types including inactive.
		 */
		public static function get_all_with_inactive() {
			global $wpdb;

			$cache_key = self::get_cache_key( 'all_with_inactive' );
			$cached    = wp_cache_get( $cache_key, self::get_cache_group() );

			if ( false !== $cached ) {
				return $cached;
			}

			$table = esc_sql( MM_Todo_Schema::get_table( 'task_types' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$results = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order ASC, label ASC" );

			wp_cache_set( $cache_key, $results, self::get_cache_group() );

			return $results;
		}

		/**
		 * Get single task type.
		 */
		public static function get( $id ) {
			global $wpdb;

			$id        = (int) $id;
			$cache_key = self::get_cache_key( 'single_' . $id );
			$cached    = wp_cache_get( $cache_key, self::get_cache_group() );

			if ( false !== $cached ) {
				return $cached;
			}

			$table = esc_sql( MM_Todo_Schema::get_table( 'task_types' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$result = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );

			wp_cache_set( $cache_key, $result, self::get_cache_group() );

			return $result;
		}

		/**
		 * Get default task type.
		 */
		public static function get_default() {
			global $wpdb;

			$cache_key = self::get_cache_key( 'default' );
			$cached    = wp_cache_get( $cache_key, self::get_cache_group() );

			if ( false !== $cached ) {
				return $cached;
			}

			$table = esc_sql( MM_Todo_Schema::get_table( 'task_types' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$result = $wpdb->get_row( "SELECT * FROM {$table} WHERE is_active = 1 AND is_default = 1 ORDER BY id ASC LIMIT 1" );

			wp_cache_set( $cache_key, $result, self::get_cache_group() );

			return $result;
		}

		/**
		 * Set default task type.
		 */
		public static function set_default( $id ) {
			global $wpdb;

			$table = esc_sql( MM_Todo_Schema::get_table( 'task_types' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "UPDATE {$table} SET is_default = 0" );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$result = $wpdb->update(
				$table,
				[
					'is_default' => 1,
					'updated_at' => current_time( 'mysql' ),
				],
				[ 'id' => (int) $id ],
				[ '%d', '%s' ],
				[ '%d' ]
			);

			self::clear_cache();
			wp_cache_delete( self::get_cache_key( 'single_' . (int) $id ), self::get_cache_group() );

			return $result;
		}

		/**
		 * Create task type.
		 */
		public static function create( $data ) {
			global $wpdb;

			$table = MM_Todo_Schema::get_table( 'task_types' );
			$now   = current_time( 'mysql' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$table,
				[
					'label'       => sanitize_text_field( $data['label'] ),
					'slug'        => sanitize_title( $data['label'] ),
					'icon'        => isset( $data['icon'] ) ? sanitize_text_field( $data['icon'] ) : 'dashicons-category',
					'icon_colour' => isset( $data['icon_colour'] ) ? sanitize_hex_color( $data['icon_colour'] ) : '#6b7280',
					'sort_order'  => isset( $data['sort_order'] ) ? (int) $data['sort_order'] : 0,
					'is_active'   => 1,
					'is_default'  => isset( $data['is_default'] ) ? (int) $data['is_default'] : 0,
					'created_at'  => $now,
					'updated_at'  => $now,
				],
				[
					'%s',
					'%s',
					'%s',
					'%s',
					'%d',
					'%d',
					'%d',
					'%s',
					'%s',
				]
			);

			self::clear_cache();

			return $wpdb->insert_id;
		}

		/**
		 * Update task type.
		 */
		public static function update( $id, $data ) {
			global $wpdb;

			$id    = (int) $id;
			$table = MM_Todo_Schema::get_table( 'task_types' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$result = $wpdb->update(
				$table,
				[
					'label'       => sanitize_text_field( $data['label'] ),
					'slug'        => sanitize_title( $data['label'] ),
					'icon'        => isset( $data['icon'] ) ? sanitize_text_field( $data['icon'] ) : 'dashicons-category',
					'icon_colour' => isset( $data['icon_colour'] ) ? sanitize_hex_color( $data['icon_colour'] ) : '#6b7280',
					'sort_order'  => isset( $data['sort_order'] ) ? (int) $data['sort_order'] : 0,
					'updated_at'  => current_time( 'mysql' ),
				],
				[ 'id' => $id ],
				[ '%s', '%s', '%s', '%s', '%d', '%s' ],
				[ '%d' ]
			);

			self::clear_cache();
			wp_cache_delete( self::get_cache_key( 'single_' . $id ), self::get_cache_group() );

			return $result;
		}

		/**
		 * Set active/inactive state.
		 */
		public static function set_active_state( $id, $is_active ) {
			global $wpdb;

			$id    = (int) $id;
			$table = MM_Todo_Schema::get_table( 'task_types' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$result = $wpdb->update(
				$table,
				[
					'is_active'  => (int) $is_active,
					'updated_at' => current_time( 'mysql' ),
				],
				[ 'id' => $id ],
				[ '%d', '%s' ],
				[ '%d' ]
			);

			self::clear_cache();
			wp_cache_delete( self::get_cache_key( 'single_' . $id ), self::get_cache_group() );

			return $result;
		}

		/**
		 * Disable task type (soft delete).
		 */
		public static function deactivate( $id ) {
			return self::set_active_state( $id, 0 );
		}
	}
}