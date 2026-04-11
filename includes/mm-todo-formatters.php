<?php
/**
 * Project Melgab Project ToDo Board - Formatters
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Formatters')) {

    class MM_Todo_Formatters
    {

        /**
         * Format a date for admin display.
         */
        public static function date($date)
        {
            if (!$date) {
                return '';
            }

            return date_i18n(get_option('date_format'), strtotime($date));
        }

        /**
         * Format a datetime for admin display.
         */
        public static function datetime($datetime)
        {
            if (!$datetime) {
                return '';
            }

            $format = get_option('date_format') . ' ' . get_option('time_format');

            return date_i18n($format, strtotime($datetime));
        }

        /**
         * Format task status label.
         */
        public static function status($status)
        {
            return ucwords(str_replace('_', ' ', $status));
        }

        /**
         * Format priority label.
         */
        public static function priority($priority)
        {
            return ucfirst($priority);
        }

        /**
         * Yes/No display helper.
         */
        public static function yes_no($value)
        {
            return $value ? 'Yes' : 'No';
        }
    }
}
