<?php
/**
 * Melgab Project ToDo Board - Capabilities
 *
 * @package melgabProjectTodoBoard
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Capabilities')) {

    class MM_Todo_Capabilities
    {
        const ACCESS        = 'mm_todo_access';
        const EDITOR_OPTION = 'mm_todo_allow_editors';

        public static function init()
        {
            add_filter('user_has_cap', [__CLASS__, 'grant_access'], 10, 4);
        }

        /**
         * Capability needed to use the board.
         *
         * @return string
         */
        public static function capability()
        {
            return self::ACCESS;
        }

        /**
         * Work out board access from the user's role each time it is checked.
         *
         * Nothing is written to the roles themselves, so switching the setting off
         * or removing the plugin takes effect straight away.
         *
         * @param bool[]   $allcaps Capabilities the user has.
         * @param string[] $caps    Capabilities being checked.
         * @param array    $args    Arguments for the check.
         * @param WP_User  $user    User being checked.
         * @return bool[]
         */
        public static function grant_access($allcaps, $caps, $args, $user)
        {
            if (!in_array(self::ACCESS, $caps, true)) {
                return $allcaps;
            }

            $is_admin  = !empty($allcaps['manage_options']);
            $is_editor = self::editors_allowed() && in_array('editor', (array) $user->roles, true);

            $allcaps[self::ACCESS] = $is_admin || $is_editor;

            return $allcaps;
        }

        /**
         * Whether an admin has opened the board to editors.
         *
         * @return bool
         */
        public static function editors_allowed()
        {
            return (int) get_option(self::EDITOR_OPTION, 0) === 1;
        }

        /**
         * Check if current user can use the board.
         *
         * @return bool
         */
        public static function current_user_can_access()
        {
            return current_user_can(self::ACCESS);
        }

        /**
         * Check if current user can change settings and delete whole projects.
         *
         * @return bool
         */
        public static function current_user_can_manage()
        {
            return current_user_can('manage_options');
        }
    }
}
