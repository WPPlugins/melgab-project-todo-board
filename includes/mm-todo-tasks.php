<?php
/**
 * Project Melgab Project ToDo Board - Tasks
 *
 * @package melgabProjectTodoBoard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MM_Todo_Tasks' ) ) {

	class MM_Todo_Tasks {

		public static function get_all( $project_id = null, $args = [] ) {
			global $wpdb;

			$mm_todo_table = MM_Todo_Schema::get_table( 'tasks' );

			$mm_todo_defaults = [
				'include_archived' => false,
				'only_archived'    => false,
			];

			$args = wp_parse_args( $args, $mm_todo_defaults );

			if ( $project_id ) {
				if ( ! empty( $args['only_archived'] ) ) {
					$mm_todo_sql = $wpdb->prepare(
						"SELECT *
						FROM %i
						WHERE project_id = %d
						  AND status = %s
						ORDER BY is_core_context DESC,
								 is_pinned DESC,
								 CASE priority
									 WHEN 'urgent' THEN 1
									 WHEN 'high' THEN 2
									 WHEN 'normal' THEN 3
									 WHEN 'low' THEN 4
									 ELSE 5
								 END ASC,
								 sort_order ASC,
								 last_activity_at DESC",
						$mm_todo_table,
						(int) $project_id,
						'archived'
					);

					// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
					return $wpdb->get_results( $mm_todo_sql );
				}

				if ( empty( $args['include_archived'] ) ) {
					$mm_todo_sql = $wpdb->prepare(
						"SELECT *
						FROM %i
						WHERE project_id = %d
						  AND status != %s
						ORDER BY is_core_context DESC,
								 is_pinned DESC,
								 CASE priority
									 WHEN 'urgent' THEN 1
									 WHEN 'high' THEN 2
									 WHEN 'normal' THEN 3
									 WHEN 'low' THEN 4
									 ELSE 5
								 END ASC,
								 sort_order ASC,
								 last_activity_at DESC",
						$mm_todo_table,
						(int) $project_id,
						'archived'
					);

					// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
					return $wpdb->get_results( $mm_todo_sql );
				}

				$mm_todo_sql = $wpdb->prepare(
					"SELECT *
					FROM %i
					WHERE project_id = %d
					ORDER BY is_core_context DESC,
							 is_pinned DESC,
							 CASE priority
								 WHEN 'urgent' THEN 1
								 WHEN 'high' THEN 2
								 WHEN 'normal' THEN 3
								 WHEN 'low' THEN 4
								 ELSE 5
							 END ASC,
							 sort_order ASC,
							 last_activity_at DESC",
					$mm_todo_table,
					(int) $project_id
				);

				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				return $wpdb->get_results( $mm_todo_sql );
			}

			if ( ! empty( $args['only_archived'] ) ) {
				$mm_todo_sql = $wpdb->prepare(
					"SELECT *
					FROM %i
					WHERE status = %s
					ORDER BY is_core_context DESC,
							 is_pinned DESC,
							 CASE priority
								 WHEN 'urgent' THEN 1
								 WHEN 'high' THEN 2
								 WHEN 'normal' THEN 3
								 WHEN 'low' THEN 4
								 ELSE 5
							 END ASC,
							 sort_order ASC,
							 last_activity_at DESC",
					$mm_todo_table,
					'archived'
				);

				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				return $wpdb->get_results( $mm_todo_sql );
			}

			if ( empty( $args['include_archived'] ) ) {
				$mm_todo_sql = $wpdb->prepare(
					"SELECT *
					FROM %i
					WHERE status != %s
					ORDER BY is_core_context DESC,
							 is_pinned DESC,
							 CASE priority
								 WHEN 'urgent' THEN 1
								 WHEN 'high' THEN 2
								 WHEN 'normal' THEN 3
								 WHEN 'low' THEN 4
								 ELSE 5
							 END ASC,
							 sort_order ASC,
							 last_activity_at DESC",
					$mm_todo_table,
					'archived'
				);

				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				return $wpdb->get_results( $mm_todo_sql );
			}

			$mm_todo_sql = $wpdb->prepare(
				"SELECT *
				FROM %i
				ORDER BY is_core_context DESC,
						 is_pinned DESC,
						 CASE priority
							 WHEN 'urgent' THEN 1
							 WHEN 'high' THEN 2
							 WHEN 'normal' THEN 3
							 WHEN 'low' THEN 4
							 ELSE 5
						 END ASC,
						 sort_order ASC,
						 last_activity_at DESC",
				$mm_todo_table
			);

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_results( $mm_todo_sql );
		}

		public static function get( $task_id ) {
			global $wpdb;

			$mm_todo_table = MM_Todo_Schema::get_table( 'tasks' );

			$mm_todo_sql = $wpdb->prepare(
				'SELECT * FROM %i WHERE id = %d',
				$mm_todo_table,
				(int) $task_id
			);

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_row( $mm_todo_sql );
		}

		public static function get_next_task_number( $project_id ) {
			global $wpdb;

			$mm_todo_table = MM_Todo_Schema::get_table( 'tasks' );

			$mm_todo_sql = $wpdb->prepare(
				"SELECT MAX(task_number)
				FROM %i
				WHERE project_id = %d",
				$mm_todo_table,
				(int) $project_id
			);

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$mm_todo_max = $wpdb->get_var( $mm_todo_sql );

			return ( (int) $mm_todo_max ) + 1;
		}

		protected static function get_pinned_flag( $task_type_id, $existing_task = null ) {
			$task_type_id = (int) $task_type_id;

			if ( $task_type_id > 0 && class_exists( 'MM_Todo_Task_Types' ) && method_exists( 'MM_Todo_Task_Types', 'is_pinned_type' ) ) {
				if ( MM_Todo_Task_Types::is_pinned_type( $task_type_id ) ) {
					return 1;
				}
			}

			if ( $existing_task && ! empty( $existing_task->is_pinned ) ) {
				return 1;
			}

			return 0;
		}

		public static function create( $data ) {
			global $wpdb;

			$mm_todo_table = MM_Todo_Schema::get_table( 'tasks' );

			$mm_todo_project_id = isset( $data['project_id'] ) ? (int) $data['project_id'] : 0;
			$mm_todo_project    = MM_Todo_Projects::get( $mm_todo_project_id );

			if ( ! $mm_todo_project ) {
				return false;
			}

			$mm_todo_number = self::get_next_task_number( $mm_todo_project_id );

			$mm_todo_task_ref = MM_Todo_Helpers::generate_task_ref(
				$mm_todo_project->project_code,
				MM_Todo_Helpers::array_get( $data, 'area_code', 'A' ),
				$mm_todo_number
			);

			$mm_todo_now          = MM_Todo_Helpers::now();
			$mm_todo_task_type_id = MM_Todo_Helpers::array_get( $data, 'task_type_id' );
			$mm_todo_is_pinned    = self::get_pinned_flag( $mm_todo_task_type_id );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$mm_todo_table,
				[
					'project_id'             => $mm_todo_project_id,
					'task_number'            => $mm_todo_number,
					'task_ref'               => $mm_todo_task_ref,
					'title'                  => MM_Todo_Helpers::array_get( $data, 'title' ),
					'short_description'      => MM_Todo_Helpers::array_get( $data, 'short_description' ),
					'long_description'       => MM_Todo_Helpers::array_get( $data, 'long_description' ),
					'task_type_id'           => $mm_todo_task_type_id ? (int) $mm_todo_task_type_id : null,
					'status'                 => MM_Todo_Helpers::array_get( $data, 'status', 'open' ),
					'priority'               => MM_Todo_Helpers::array_get( $data, 'priority', 'normal' ),
					'area_code'              => MM_Todo_Helpers::array_get( $data, 'area_code', 'A' ),
					'date_due'               => MM_Todo_Helpers::array_get( $data, 'date_due' ) ?: null,
					'is_pinned'              => $mm_todo_is_pinned,
					'assigned_to_wp_user_id' => MM_Todo_Helpers::array_get( $data, 'assigned_to' ),
					'owner_wp_user_id'       => get_current_user_id(),
					'created_by_wp_user_id'  => get_current_user_id(),
					'created_at'             => $mm_todo_now,
					'updated_at'             => $mm_todo_now,
					'last_activity_at'       => $mm_todo_now,
				]
			);

			return $wpdb->insert_id;
		}

		public static function update( $task_id, $data ) {
			global $wpdb;

			$mm_todo_table         = MM_Todo_Schema::get_table( 'tasks' );
			$mm_todo_existing_task = self::get( $task_id );

			if ( ! $mm_todo_existing_task ) {
				return false;
			}

			$mm_todo_task_type_id = MM_Todo_Helpers::array_get( $data, 'task_type_id', $mm_todo_existing_task->task_type_id );
			$mm_todo_is_pinned    = self::get_pinned_flag( $mm_todo_task_type_id, $mm_todo_existing_task );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->update(
				$mm_todo_table,
				[
					'title'             => MM_Todo_Helpers::array_get( $data, 'title', $mm_todo_existing_task->title ),
					'short_description' => MM_Todo_Helpers::array_get( $data, 'short_description', $mm_todo_existing_task->short_description ),
					'long_description'  => MM_Todo_Helpers::array_get( $data, 'long_description', $mm_todo_existing_task->long_description ),
					'task_type_id'      => $mm_todo_task_type_id ? (int) $mm_todo_task_type_id : null,
					'status'            => MM_Todo_Helpers::array_get( $data, 'status', $mm_todo_existing_task->status ),
					'priority'          => MM_Todo_Helpers::array_get( $data, 'priority', $mm_todo_existing_task->priority ),
					'area_code'         => MM_Todo_Helpers::array_get( $data, 'area_code', $mm_todo_existing_task->area_code ),
					'date_due'          => MM_Todo_Helpers::array_get( $data, 'date_due', $mm_todo_existing_task->date_due ) ?: null,
					'is_pinned'         => $mm_todo_is_pinned,
					'updated_at'        => MM_Todo_Helpers::now(),
					'last_activity_at'  => MM_Todo_Helpers::now(),
				],
				[ 'id' => (int) $task_id ]
			);
		}

		public static function update_status( $task_id, $status ) {
			global $wpdb;

			$mm_todo_table = MM_Todo_Schema::get_table( 'tasks' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->update(
				$mm_todo_table,
				[
					'status'           => $status,
					'updated_at'       => MM_Todo_Helpers::now(),
					'last_activity_at' => MM_Todo_Helpers::now(),
				],
				[ 'id' => (int) $task_id ]
			);
		}

		public static function archive( $task_id ) {
			return self::update_status( $task_id, 'archived' );
		}

		public static function restore( $task_id ) {
			return self::update_status( $task_id, 'open' );
		}

		/**
		 * Permanently delete a task with its updates and any blocker links to or from it.
		 *
		 * @param int $task_id Task ID.
		 * @return bool
		 */
		public static function delete( $task_id ) {
			global $wpdb;

			$task_id = absint( $task_id );

			if ( $task_id <= 0 ) {
				return false;
			}

			$mm_todo_dependencies_table = MM_Todo_Schema::get_table( 'dependencies' );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->delete( MM_Todo_Schema::get_table( 'task_updates' ), [ 'task_id' => $task_id ], [ '%d' ] );
			$wpdb->delete( $mm_todo_dependencies_table, [ 'task_id' => $task_id ], [ '%d' ] );
			$wpdb->delete( $mm_todo_dependencies_table, [ 'depends_on_task_id' => $task_id ], [ '%d' ] );
			$mm_todo_deleted = $wpdb->delete( MM_Todo_Schema::get_table( 'tasks' ), [ 'id' => $task_id ], [ '%d' ] );
			// phpcs:enable

			return (bool) $mm_todo_deleted;
		}
	}
}
