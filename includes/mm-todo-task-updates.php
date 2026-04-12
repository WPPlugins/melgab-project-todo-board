<?php
/**
 * Task Updates DB functions
 *
 * File: mm-todo-task-updates.php
 * Version: 1.0.6
 */

if (!defined('ABSPATH')) {
    exit;
}

class MM_Todo_Task_Updates {

    /**
     * Get task updates table name.
     *
     * @return string
     */
    private static function table() {
        global $wpdb;

        return $wpdb->prefix . 'mm_todo_task_updates';
    }

    /**
     * Get cache key for a task's updates.
     *
     * @param int $task_id Task ID.
     * @return string
     */
    private static function cache_key($task_id) {
        return 'mm_todo_updates_task_' . absint($task_id);
    }

    /**
     * Get cache key for available columns.
     *
     * @return string
     */
    private static function columns_cache_key() {
        return 'mm_todo_task_updates_columns';
    }

    /**
     * Get cache key for update-to-task mapping.
     *
     * @param int $update_id Update ID.
     * @return string
     */
    private static function update_task_cache_key($update_id) {
        return 'mm_todo_update_task_' . absint($update_id);
    }

    /**
     * Get available columns for the task updates table.
     *
     * Uses INFORMATION_SCHEMA so Plugin Check does not flag direct table-name
     * interpolation such as DESC/SHOW COLUMNS against a dynamic table name.
     *
     * @return array
     */
    private static function get_columns() {
        global $wpdb;

        $cache_key = self::columns_cache_key();
        $columns   = wp_cache_get($cache_key);

        if (false !== $columns) {
            return is_array($columns) ? $columns : [];
        }

        $table_name = self::table();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $columns = $wpdb->get_col(
            $wpdb->prepare(
                'SELECT COLUMN_NAME
                 FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                 AND TABLE_NAME = %s',
                $table_name
            )
        );

        $columns = is_array($columns) ? $columns : [];

        wp_cache_set($cache_key, $columns);

        return $columns;
    }

    /**
     * Get the task ID for a specific update.
     *
     * @param int $update_id Update ID.
     * @return int
     */
    private static function get_task_id_by_update($update_id) {
        global $wpdb;

        $update_id = absint($update_id);
        $cache_key = self::update_task_cache_key($update_id);
        $cached    = wp_cache_get($cache_key);

        if (false !== $cached) {
            return (int) $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $task_id = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT task_id FROM %i WHERE id = %d',
                self::table(),
                $update_id
            )
        );

        $task_id = absint($task_id);

        wp_cache_set($cache_key, $task_id);

        return $task_id;
    }

    /**
     * Get updates by task.
     *
     * @param int $task_id Task ID.
     * @return array
     */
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

    /**
     * Add a task update.
     *
     * @param int|array $task_id Task ID or data array.
     * @param string    $content Update content.
     * @return int
     */
    public static function add($task_id, $content = '') {
        global $wpdb;

        $task_id_value   = 0;
        $content_value   = '';
        $note_type_value = '';
        $title_value     = '';

        if (is_array($task_id)) {
            $task_id_value   = isset($task_id['task_id']) ? absint($task_id['task_id']) : 0;
            $content_value   = isset($task_id['content']) ? wp_kses_post($task_id['content']) : '';
            $note_type_value = isset($task_id['note_type']) ? sanitize_text_field($task_id['note_type']) : '';
            $title_value     = isset($task_id['title']) ? sanitize_text_field($task_id['title']) : '';
        } else {
            $task_id_value = absint($task_id);
            $content_value = wp_kses_post($content);
        }

        if ($task_id_value <= 0 || '' === $content_value) {
            return 0;
        }

        $data = [
            'task_id'    => $task_id_value,
            'content'    => $content_value,
            'created_at' => current_time('mysql'),
        ];

        $format  = ['%d', '%s', '%s'];
        $columns = self::get_columns();

        if (in_array('note_type', $columns, true)) {
            $data['note_type'] = $note_type_value;
            $format[]          = '%s';
        }

        if (in_array('title', $columns, true)) {
            $data['title'] = $title_value;
            $format[]      = '%s';
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->insert(
            self::table(),
            $data,
            $format
        );

        wp_cache_delete(self::cache_key($task_id_value));
        wp_cache_delete(self::update_task_cache_key((int) $wpdb->insert_id));

        return (int) $wpdb->insert_id;
    }

    /**
     * Update a task update.
     *
     * @param int    $update_id Update ID.
     * @param string $content   Update content.
     * @param string $title     Update title.
     * @param string $note_type Update note type.
     * @return void
     */
    public static function update($update_id, $content, $title = '', $note_type = '') {
        global $wpdb;

        $update_id = absint($update_id);
        $task_id   = self::get_task_id_by_update($update_id);

        $data = [
            'content' => wp_kses_post($content),
        ];

        $format  = ['%s'];
        $columns = self::get_columns();

        if (in_array('title', $columns, true)) {
            $data['title'] = sanitize_text_field($title);
            $format[]      = '%s';
        }

        if (in_array('note_type', $columns, true)) {
            $data['note_type'] = sanitize_text_field($note_type);
            $format[]          = '%s';
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->update(
            self::table(),
            $data,
            ['id' => $update_id],
            $format,
            ['%d']
        );

        if ($task_id) {
            wp_cache_delete(self::cache_key($task_id));
        }

        wp_cache_set(self::update_task_cache_key($update_id), $task_id);
    }

    /**
     * Delete a task update.
     *
     * @param int $update_id Update ID.
     * @return void
     */
    public static function delete($update_id) {
        global $wpdb;

        $update_id = absint($update_id);
        $task_id   = self::get_task_id_by_update($update_id);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->delete(
            self::table(),
            ['id' => $update_id],
            ['%d']
        );

        if ($task_id) {
            wp_cache_delete(self::cache_key($task_id));
        }

        wp_cache_delete(self::update_task_cache_key($update_id));
    }
}
