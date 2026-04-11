<?php
/**
 * Project Melgab Project ToDo Board - Main helper file
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.1
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Helpers')) {

    class MM_Todo_Helpers
    {

        /**
         * Get current datetime in WP format.
         */
        public static function now()
        {
            return current_time('mysql');
        }

        /**
         * Sanitize text safely.
         */
        public static function clean($value)
        {
            return sanitize_text_field($value);
        }

        /**
         * Generate task reference.
         *
         * Format: {PROJECT_CODE}{AREA_CODE}-{NUMBER}
         */
        public static function generate_task_ref($project_code, $area_code, $number)
        {
            $num = str_pad((int) $number, 3, '0', STR_PAD_LEFT);
            return strtoupper($project_code . $area_code . '-' . $num);
        }

        /**
         * Basic safe array getter.
         */
        public static function array_get($array, $key, $default = null)
        {
            return isset($array[$key]) ? $array[$key] : $default;
        }

        /**
         * Get a sanitised text value from GET or POST.
         */
        public static function request_text($key, $method = 'get', $default = '')
        {
            $input_type = ($method === 'post') ? INPUT_POST : INPUT_GET;
            $value      = filter_input($input_type, $key, FILTER_UNSAFE_RAW);

            if ($value === null || $value === false) {
                return $default;
            }

            return sanitize_text_field((string) $value);
        }

        /**
         * Get a sanitised textarea value from GET or POST.
         */
        public static function request_textarea($key, $method = 'post', $default = '')
        {
            $input_type = ($method === 'post') ? INPUT_POST : INPUT_GET;
            $value      = filter_input($input_type, $key, FILTER_UNSAFE_RAW);

            if ($value === null || $value === false) {
                return $default;
            }

            return sanitize_textarea_field((string) $value);
        }

        /**
         * Get a sanitised key value from GET or POST.
         */
        public static function request_key($key, $method = 'get', $default = '')
        {
            $input_type = ($method === 'post') ? INPUT_POST : INPUT_GET;
            $value      = filter_input($input_type, $key, FILTER_UNSAFE_RAW);

            if ($value === null || $value === false) {
                return $default;
            }

            return sanitize_key((string) $value);
        }

        /**
         * Get an integer value from GET or POST.
         */
        public static function request_int($key, $method = 'get', $default = 0)
        {
            $input_type = ($method === 'post') ? INPUT_POST : INPUT_GET;
            $value      = filter_input($input_type, $key, FILTER_SANITIZE_NUMBER_INT);

            if ($value === null || $value === false || $value === '') {
                return (int) $default;
            }

            return (int) $value;
        }

        /**
         * Get a sanitised POST array of scalar values.
         */
        public static function request_post_array($key)
        {
            $value = filter_input(
                INPUT_POST,
                $key,
                FILTER_UNSAFE_RAW,
                FILTER_REQUIRE_ARRAY
            );

            if (!is_array($value)) {
                return [];
            }

            return array_map(
                static function ($item) {
                    return is_scalar($item) ? sanitize_text_field((string) $item) : '';
                },
                $value
            );
        }

        /**
         * Get a sanitised date value in YYYY-MM-DD format.
         */
        public static function request_date($key, $method = 'post', $default = '')
        {
            $value = self::request_text($key, $method, $default);

            if ($value === '') {
                return '';
            }

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
        }

        /**
         * Get a sanitised colour value.
         */
        public static function request_hex_colour($key, $method = 'post', $default = '')
        {
            $value = self::request_text($key, $method, $default);

            return sanitize_hex_color($value) ?: $default;
        }


        /**
         * Escape for output.
         */
        public static function esc($value)
        {
            return esc_html($value);
        }
    }
}
