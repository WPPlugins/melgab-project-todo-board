<?php
/**
 * Project Melgab Project ToDo Board - Schema File
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Schema')) {
    class MM_Todo_Schema
    {
        /**
         * Get all plugin table names.
         *
         * @return array<string,string>
         */
        public static function get_table_names()
        {
            global $wpdb;

            return [
                'task_types'   => $wpdb->prefix . 'mm_todo_task_types',
                'projects'     => $wpdb->prefix . 'mm_todo_projects',
                'tasks'        => $wpdb->prefix . 'mm_todo_tasks',
                'task_updates' => $wpdb->prefix . 'mm_todo_task_updates',
                'dependencies' => $wpdb->prefix . 'mm_todo_task_dependencies',
            ];
        }

        /**
         * Get a single table name by key.
         *
         * @param string $key
         * @return string
         */
        public static function get_table($key)
        {
            $tables = self::get_table_names();

            return isset($tables[$key]) ? $tables[$key] : '';
        }

        /**
         * Get DBDelta-ready CREATE TABLE statements.
         *
         * @return array<int,string>
         */
        public static function get_schema_sql()
        {
            global $wpdb;

            $charset_collate = $wpdb->get_charset_collate();
            $tables = self::get_table_names();

            $sql = [];

            $sql[] = "CREATE TABLE {$tables['task_types']} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                label varchar(100) NOT NULL,
                slug varchar(100) NOT NULL,
                icon varchar(100) NULL,
                icon_colour varchar(20) NULL,
                sort_order int(10) unsigned NOT NULL DEFAULT 0,
                is_active tinyint(1) NOT NULL DEFAULT 1,
				is_default tinyint(1) NOT NULL DEFAULT 0,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY uniq_slug (slug),
                KEY idx_is_active (is_active),
                KEY idx_sort_order (sort_order)
            ) {$charset_collate};";

            $sql[] = "CREATE TABLE {$tables['projects']} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                title varchar(200) NOT NULL,
                slug varchar(200) NOT NULL,
                description longtext NULL,
                project_code varchar(20) NOT NULL,
                default_customer_code varchar(20) NOT NULL DEFAULT 'C',
                default_admin_code varchar(20) NOT NULL DEFAULT 'A',
                status varchar(20) NOT NULL DEFAULT 'active',
                date_started date NULL,
                date_deadline date NULL,
                date_closed date NULL,
                project_color varchar(20) NULL,
                owner_wp_user_id bigint(20) unsigned NULL,
                created_by_wp_user_id bigint(20) unsigned NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                sort_order int(10) unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY  (id),
                UNIQUE KEY uniq_slug (slug),
                UNIQUE KEY uniq_project_code (project_code),
                KEY idx_status (status),
                KEY idx_owner_wp_user_id (owner_wp_user_id),
                KEY idx_sort_order (sort_order),
                KEY idx_date_deadline (date_deadline)
            ) {$charset_collate};";

            $sql[] = "CREATE TABLE {$tables['tasks']} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                project_id bigint(20) unsigned NOT NULL,
                task_number int(10) unsigned NOT NULL DEFAULT 0,
                task_ref varchar(50) NOT NULL,
                title varchar(255) NOT NULL,
                short_description text NULL,
                long_description longtext NULL,
                task_type_id bigint(20) unsigned NULL,
                status varchar(20) NOT NULL DEFAULT 'open',
                priority varchar(20) NOT NULL DEFAULT 'normal',
                area_code varchar(20) NOT NULL DEFAULT 'A',
                is_pinned tinyint(1) NOT NULL DEFAULT 0,
                is_core_context tinyint(1) NOT NULL DEFAULT 0,
                date_started date NULL,
                date_due date NULL,
                date_closed date NULL,
                assigned_to_wp_user_id bigint(20) unsigned NULL,
                owner_wp_user_id bigint(20) unsigned NULL,
                created_by_wp_user_id bigint(20) unsigned NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                last_activity_at datetime NULL,
                sort_order int(10) unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY  (id),
                UNIQUE KEY uniq_task_ref (task_ref),
                KEY idx_project_id (project_id),
                KEY idx_task_type_id (task_type_id),
                KEY idx_status (status),
                KEY idx_priority (priority),
                KEY idx_area_code (area_code),
                KEY idx_assigned_to (assigned_to_wp_user_id),
                KEY idx_owner (owner_wp_user_id),
                KEY idx_is_pinned (is_pinned),
                KEY idx_is_core_context (is_core_context),
                KEY idx_last_activity (last_activity_at),
                KEY idx_date_due (date_due),
                KEY idx_project_task_number (project_id, task_number),
                KEY idx_project_status (project_id, status),
                KEY idx_project_pinned_sort (project_id, is_pinned, sort_order)
            ) {$charset_collate};";

            $sql[] = "CREATE TABLE {$tables['task_updates']} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                task_id bigint(20) unsigned NOT NULL,
                note_type varchar(30) NOT NULL DEFAULT 'note',
                title varchar(200) NULL,
                content longtext NOT NULL,
                created_by_wp_user_id bigint(20) unsigned NULL,
                created_at datetime NOT NULL,
                updated_at datetime NULL,
                PRIMARY KEY  (id),
                KEY idx_task_id (task_id),
                KEY idx_note_type (note_type),
                KEY idx_created_by (created_by_wp_user_id),
                KEY idx_created_at (created_at)
            ) {$charset_collate};";

            $sql[] = "CREATE TABLE {$tables['dependencies']} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                task_id bigint(20) unsigned NOT NULL,
                depends_on_task_id bigint(20) unsigned NOT NULL,
                dependency_type varchar(20) NOT NULL DEFAULT 'blocks',
                created_by_wp_user_id bigint(20) unsigned NULL,
                created_at datetime NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY uniq_task_dependency (task_id, depends_on_task_id, dependency_type),
                KEY idx_task_id (task_id),
                KEY idx_depends_on_task_id (depends_on_task_id),
                KEY idx_dependency_type (dependency_type)
            ) {$charset_collate};";

            return $sql;
        }

        public static function get_default_task_types()
        {
            return [
                ['label' => 'Updates', 'slug' => 'updates', 'sort_order' => 10, 'is_active' => 1],
                ['label' => 'Improvements', 'slug' => 'improvements', 'sort_order' => 20, 'is_active' => 1],
                ['label' => 'Functionality', 'slug' => 'functionality', 'sort_order' => 30, 'is_active' => 1],
                ['label' => 'Styling', 'slug' => 'styling', 'sort_order' => 40, 'is_active' => 1],
                ['label' => 'Ideas', 'slug' => 'ideas', 'sort_order' => 50, 'is_active' => 1],
            ];
        }

        public static function get_task_statuses()
        {
            return [
                'open',
                'in_progress',
                'waiting',
                'blocked',
                'done',
                'closed',
                'cancelled',
            ];
        }

        public static function get_project_statuses()
        {
            return [
                'active',
                'on_hold',
                'closed',
                'archived',
            ];
        }

        public static function get_priorities()
        {
            return [
                'low',
                'normal',
                'high',
                'urgent',
            ];
        }

        public static function get_note_types()
        {
            return [
                'note',
                'progress',
                'error',
                'blocker',
                'link',
                'test_result',
                'idea',
            ];
        }

        public static function get_dependency_types()
        {
            return [
                'blocks',
            ];
        }
    }
}
