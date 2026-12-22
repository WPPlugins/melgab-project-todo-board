<?php
/**
 * project_todo - Install / Upgrade
 *
 * @package melgabProjectTodoBoard
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Install')) {

    class MM_Todo_Install
    {

        public static function init()
        {
            add_action('admin_init', [__CLASS__, 'maybe_upgrade']);
        }

        /**
         * Bring the tables up to date after a plugin update.
         *
         * Updating a plugin does not run its activation hook, so this compares versions instead.
         */
        public static function maybe_upgrade()
        {
            if (get_option('mm_todo_board_version') === MM_TODO_CORE_VERSION) {
                return;
            }

            self::create_tables();
            self::set_version();
        }

        public static function activate()
        {
            self::create_tables();
            self::seed_task_types();
            self::seed_example_project();
            self::set_version();
        }

        public static function create_tables()
        {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';

            $sql_statements = MM_Todo_Schema::get_schema_sql();

            foreach ($sql_statements as $sql) {
                dbDelta($sql);
            }
        }

        public static function seed_task_types()
        {
            global $wpdb;

            $table = MM_Todo_Schema::get_table('task_types');

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
            $count = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT COUNT(*) FROM %i',
                    $table
                )
            );

            if ($count > 0) {
                return;
            }

            $now = current_time('mysql');

            $types = [
                ['label' => 'Pinned',        'slug' => 'pinned',        'icon' => 'dashicons-admin-post',   'icon_colour' => '#6c7781', 'sort_order' => 5,  'is_active' => 1],
                ['label' => 'Updates',       'slug' => 'updates',       'icon' => 'dashicons-update',      'icon_colour' => '#0073aa', 'sort_order' => 10, 'is_active' => 1],
                ['label' => 'Improvements',  'slug' => 'improvements',  'icon' => 'dashicons-chart-line',  'icon_colour' => '#46b450', 'sort_order' => 20, 'is_active' => 1],
                ['label' => 'Functionality', 'slug' => 'functionality', 'icon' => 'dashicons-admin-tools', 'icon_colour' => '#826eb4', 'sort_order' => 30, 'is_active' => 1],
                ['label' => 'Styling',       'slug' => 'styling',       'icon' => 'dashicons-art',         'icon_colour' => '#dba617', 'sort_order' => 40, 'is_active' => 1],
                ['label' => 'Ideas',         'slug' => 'ideas',         'icon' => 'dashicons-lightbulb',   'icon_colour' => '#f56e28', 'sort_order' => 50, 'is_active' => 1],
            ];

            foreach ($types as $type) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                $wpdb->insert(
                    $table,
                    [
                        'label'       => $type['label'],
                        'slug'        => $type['slug'],
                        'icon'        => $type['icon'],
                        'icon_colour' => $type['icon_colour'],
                        'sort_order'  => $type['sort_order'],
                        'is_active'   => $type['is_active'],
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ],
                    ['%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s']
                );
            }
        }

        public static function seed_example_project()
        {
            global $wpdb;

            $projects_table = MM_Todo_Schema::get_table('projects');
            $tasks_table    = MM_Todo_Schema::get_table('tasks');
            $types_table    = MM_Todo_Schema::get_table('task_types');

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
            $count = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT COUNT(*) FROM %i',
                    $projects_table
                )
            );

            if ($count > 0) {
                return;
            }

            $now  = current_time('mysql');
            $user = get_current_user_id();

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->insert(
                $projects_table,
                [
                    'title'                 => 'Example Project',
                    'slug'                  => 'example-project',
                    'description'           => 'Welcome to Melgab Project ToDo Board. This example project shows how tasks work.',
                    'project_code'          => 'EX',
                    'status'                => 'active',
                    'date_started'          => current_time('Y-m-d'),
                    'owner_wp_user_id'      => $user,
                    'created_by_wp_user_id' => $user,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                    'sort_order'            => 0,
                ],
                ['%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%d']
            );

            $project_id = (int) $wpdb->insert_id;

            if (!$project_id) {
                return;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
            $functionality_id = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT id FROM %i WHERE slug = %s LIMIT 1',
                    $types_table,
                    'functionality'
                )
            );

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
            $ideas_id = (int) $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT id FROM %i WHERE slug = %s LIMIT 1',
                    $types_table,
                    'ideas'
                )
            );

            $tasks = [
                [
                    'title'             => 'Explore the project board',
                    'short_description' => 'Click a task to open, edit, add more detail, change priority etc ',
                    'task_number'       => 1,
                    'task_ref'          => 'EX-1',
                    'task_type_id'      => $ideas_id,
                ],
                [
                    'title'             => 'Add your first task',
                    'short_description' => 'Use the quick add form to create your first real task.',
                    'task_number'       => 2,
                    'task_ref'          => 'EX-2',
                    'task_type_id'      => $functionality_id,
                ],
            ];

            foreach ($tasks as $task) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                $wpdb->insert(
                    $tasks_table,
                    [
                        'project_id'            => $project_id,
                        'task_number'           => $task['task_number'],
                        'task_ref'              => $task['task_ref'],
                        'title'                 => $task['title'],
                        'short_description'     => $task['short_description'],
                        'task_type_id'          => $task['task_type_id'],
                        'status'                => 'open',
                        'priority'              => 'normal',
                        'area_code'             => 'A',
                        'created_by_wp_user_id' => $user,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                        'sort_order'            => $task['task_number'],
                    ],
                    ['%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%d']
                );
            }
        }

        public static function set_version()
        {
            update_option('mm_todo_board_version', MM_TODO_CORE_VERSION);
            delete_option('project_todo_version');
        }
    }
}