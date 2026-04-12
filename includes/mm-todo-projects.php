<?php
/**
 * Project Melgab Project ToDo Board - Projects control
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Projects')) {

    class MM_Todo_Projects
    {
        /**
         * Get all projects.
         */
        public static function get_all()
        {
            global $wpdb;

            $table = MM_Todo_Schema::get_table('projects');

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                    FROM %i
                    ORDER BY sort_order ASC, title ASC",
                    $table
                )
            );
        }

        /**
         * Get a single project.
         */
        public static function get($project_id)
        {
            global $wpdb;

            $table = MM_Todo_Schema::get_table('projects');

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
            return $wpdb->get_row(
                $wpdb->prepare(
                    'SELECT * FROM %i WHERE id = %d',
                    $table,
                    (int) $project_id
                )
            );
        }

        /**
         * Create project.
         */
        public static function create($data)
        {
            global $wpdb;

            $table = MM_Todo_Schema::get_table('projects');
            $now   = MM_Todo_Helpers::now();

            $title         = isset($data['title']) ? sanitize_text_field($data['title']) : '';
            $project_code  = isset($data['project_code']) ? strtoupper(sanitize_text_field($data['project_code'])) : '';
            $description   = MM_Todo_Helpers::array_get($data, 'description');
            $status        = MM_Todo_Helpers::array_get($data, 'status', 'active');
            $date_deadline = MM_Todo_Helpers::array_get($data, 'date_deadline');
            $sort_order    = (int) MM_Todo_Helpers::array_get($data, 'sort_order', 0);
            $project_color = MM_Todo_Helpers::array_get($data, 'project_color');

            if ($date_deadline === '') {
                $date_deadline = null;
            }

            if ($project_color === '') {
                $project_color = null;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->insert(
                $table,
                [
                    'title'                 => $title,
                    'slug'                  => sanitize_title($title),
                    'description'           => $description,
                    'project_code'          => $project_code,
                    'status'                => $status,
                    'date_deadline'         => $date_deadline,
                    'project_color'         => $project_color,
                    'sort_order'            => $sort_order,
                    'created_by_wp_user_id' => get_current_user_id(),
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ],
                [
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                    '%s',
                    '%d',
                    '%d',
                    '%s',
                    '%s',
                ]
            );

            return $wpdb->insert_id;
        }

        /**
         * Update project.
         */
        public static function update($project_id, $data)
        {
            global $wpdb;

            $project_id = (int) $project_id;
            $table      = MM_Todo_Schema::get_table('projects');
            $existing   = self::get($project_id);

            if (!$existing) {
                return false;
            }

            $update_data = [
                'updated_at' => MM_Todo_Helpers::now(),
            ];
            $format      = ['%s'];

            if (array_key_exists('title', $data)) {
                $title                = sanitize_text_field((string) $data['title']);
                $update_data['title'] = $title;
                $update_data['slug']  = sanitize_title($title);
                $format[]             = '%s';
                $format[]             = '%s';
            }

            if (array_key_exists('description', $data)) {
                $update_data['description'] = MM_Todo_Helpers::array_get($data, 'description');
                $format[]                   = '%s';
            }

            if (array_key_exists('project_code', $data)) {
                $update_data['project_code'] = strtoupper(sanitize_text_field((string) $data['project_code']));
                $format[]                    = '%s';
            }

            if (array_key_exists('status', $data)) {
                $update_data['status'] = sanitize_text_field((string) MM_Todo_Helpers::array_get($data, 'status', 'active'));
                $format[]              = '%s';
            }

            if (array_key_exists('date_deadline', $data)) {
                $date_deadline = MM_Todo_Helpers::array_get($data, 'date_deadline');

                if ($date_deadline === '') {
                    $date_deadline = null;
                }

                $update_data['date_deadline'] = $date_deadline;
                $format[]                     = '%s';
            }

            if (array_key_exists('project_color', $data)) {
                $project_color = MM_Todo_Helpers::array_get($data, 'project_color');

                if ($project_color === '') {
                    $project_color = null;
                }

                $update_data['project_color'] = $project_color;
                $format[]                     = '%s';
            }

            if (array_key_exists('sort_order', $data)) {
                $update_data['sort_order'] = (int) MM_Todo_Helpers::array_get($data, 'sort_order', 0);
                $format[]                  = '%d';
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            return $wpdb->update(
                $table,
                $update_data,
                ['id' => $project_id],
                $format,
                ['%d']
            );
        }

        /**
         * Delete project.
         */
        public static function delete($project_id)
        {
            global $wpdb;

            $table = MM_Todo_Schema::get_table('projects');

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            return $wpdb->delete(
                $table,
                ['id' => (int) $project_id],
                ['%d']
            );
        }
    }
}
