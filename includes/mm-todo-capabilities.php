<?php
/**
 * Project Melgab Project ToDo Board - Capabilities
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Capabilities')) {

    class MM_Todo_Capabilities
    {

        /**
         * Initialise capability checks if needed later.
         */
        public static function init()
        {
            // Placeholder for future hooks if required
        }

        /**
         * Capability used across the plugin.
         *
         * @return string
         */
        public static function capability()
        {
            return 'manage_options';
        }

        /**
         * Check if current user can access Todo system.
         *
         * @return bool
         */
        public static function current_user_can_access()
        {
            return current_user_can(self::capability());
        }
    }
}
