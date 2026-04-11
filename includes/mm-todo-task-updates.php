<?php
/**
 * Task Updates DB functions
 *
 * File: mm-todo-task-updates.php
 * Version: 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class MM_Todo_Task_Updates {

    private static function table() {
        global $wpdb;
        return $wpdb->prefix . 'mm_todo_task_updates';
    }

    private static function cache_key($task_id) {
        return 'mm_todo_updates_task_' . absint($task_id);
    }

    public static function get_by_task($task_id) {
        global $wpdb;

        $task_id   = absint($task_id);
        $cache_key = self::cache_key($task_id);
        $cached    = wp_cache_get($cache_key);

        if (false !== $cached) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $results = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE task_id = %d ORDER BY created_at DESC',
                self::table(),
                $task_id
            )
        );

        wp_cache_set($cache_key, $results);

        return $results;
    }

    public static function add($task_id, $content) {
        global $wpdb;

        $task_id = absint($task_id);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->insert(
            self::table(),
            [
                'task_id'    => $task_id,
                'content'    => wp_kses_post($content),
                'created_at' => current_time('mysql'),
            ],
            ['%d', '%s', '%s']
        );

        wp_cache_delete(self::cache_key($task_id));
    }

    public static function delete($update_id) {
        global $wpdb;

        $update_id = absint($update_id);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $task_id = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT task_id FROM %i WHERE id = %d',
                self::table(),
                $update_id
            )
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->delete(
            self::table(),
            ['id' => $update_id],
            ['%d']
        );

        if ($task_id) {
            wp_cache_delete(self::cache_key($task_id));
        }
    }
}