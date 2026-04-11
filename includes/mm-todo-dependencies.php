<?php
/**
 * Project Melgab Project ToDo Board - Task Dependencies
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.3
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Dependencies')) {

    class MM_Todo_Dependencies
    {

        /**
         * Build cache key.
         */
        private static function cache_key($prefix, $task_id)
        {
            return 'mm_todo_dependencies_' . $prefix . '_' . absint($task_id);
        }

        /**
         * Clear relevant caches for a task.
         */
        private static function clear_task_cache($task_id)
        {
            $task_id = absint($task_id);

            wp_cache_delete(self::cache_key('for_task', $task_id));
            wp_cache_delete(self::cache_key('blockers', $task_id));
        }

        /**
         * Get dependencies for a task.
         */
        public static function get_for_task($task_id)
        {
            global $wpdb;

            $task_id   = absint($task_id);
            $cache_key = self::cache_key('for_task', $task_id);
            $cached    = wp_cache_get($cache_key);

            if (false !== $cached) {
                return $cached;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT * FROM %i WHERE task_id = %d',
                    MM_Todo_Schema::get_table('dependencies'),
                    $task_id
                )
            );

            wp_cache_set($cache_key, $results);

            return $results;
        }

        /**
         * Get tasks that block this task.
         */
        public static function get_blockers($task_id)
        {
            global $wpdb;

            $task_id   = absint($task_id);
            $cache_key = self::cache_key('blockers', $task_id);
            $cached    = wp_cache_get($cache_key);

            if (false !== $cached) {
                return $cached;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $results = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT * FROM %i WHERE task_id = %d AND dependency_type = %s',
                    MM_Todo_Schema::get_table('dependencies'),
                    $task_id,
                    'blocks'
                )
            );

            wp_cache_set($cache_key, $results);

            return $results;
        }

        /**
         * Add dependency.
         */
        public static function add($task_id, $depends_on_task_id, $type = 'blocks')
        {
            global $wpdb;

            $task_id            = absint($task_id);
            $depends_on_task_id = absint($depends_on_task_id);
            $type               = sanitize_key($type);

            if ($task_id === $depends_on_task_id) {
                return false;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $result = $wpdb->insert(
                MM_Todo_Schema::get_table('dependencies'),
                [
                    'task_id'               => $task_id,
                    'depends_on_task_id'    => $depends_on_task_id,
                    'dependency_type'       => $type,
                    'created_by_wp_user_id' => get_current_user_id(),
                    'created_at'            => current_time('mysql'),
                ],
                [
                    '%d',
                    '%d',
                    '%s',
                    '%d',
                    '%s',
                ]
            );

            if (false !== $result) {
                self::clear_task_cache($task_id);
                self::clear_task_cache($depends_on_task_id);
            }

            return $result;
        }

        /**
         * Remove dependency.
         */
        public static function remove($task_id, $depends_on_task_id)
        {
            global $wpdb;

            $task_id            = absint($task_id);
            $depends_on_task_id = absint($depends_on_task_id);

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $result = $wpdb->delete(
                MM_Todo_Schema::get_table('dependencies'),
                [
                    'task_id'            => $task_id,
                    'depends_on_task_id' => $depends_on_task_id,
                ],
                [
                    '%d',
                    '%d',
                ]
            );

            if (false !== $result) {
                self::clear_task_cache($task_id);
                self::clear_task_cache($depends_on_task_id);
            }

            return $result;
        }
    }
}