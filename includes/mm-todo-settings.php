<?php
/**
 * Melgab Project ToDo Board - Settings
 *
 * @package melgabProjectTodoBoard
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Settings')) {

    class MM_Todo_Settings
    {
        const GROUP = 'mm_todo_settings';

        public static function init()
        {
            add_action('admin_init', [__CLASS__, 'register']);
        }

        public static function register()
        {
            register_setting(
                self::GROUP,
                MM_Todo_Capabilities::EDITOR_OPTION,
                [
                    'type'              => 'integer',
                    'default'           => 0,
                    'sanitize_callback' => [__CLASS__, 'sanitize_checkbox'],
                ]
            );
        }

        public static function sanitize_checkbox($value)
        {
            return empty($value) ? 0 : 1;
        }

        public static function render()
        {
            if (!MM_Todo_Capabilities::current_user_can_manage()) {
                wp_die(esc_html__('You do not have permission to access this page.', 'melgab-project-todo-board'));
            }
            ?>
            <div class="wrap mm-todo-settings-wrap">
                <h1><?php esc_html_e('ToDo Board Settings', 'melgab-project-todo-board'); ?></h1>

                <?php settings_errors(); ?>

                <form method="post" action="options.php">
                    <?php settings_fields(self::GROUP); ?>

                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><?php esc_html_e('Editor access', 'melgab-project-todo-board'); ?></th>
                            <td>
                                <label for="mm-todo-allow-editors">
                                    <input type="checkbox" id="mm-todo-allow-editors" name="<?php echo esc_attr(MM_Todo_Capabilities::EDITOR_OPTION); ?>" value="1" <?php checked(MM_Todo_Capabilities::editors_allowed()); ?>>
                                    <?php esc_html_e('Allow editors to use the ToDo board', 'melgab-project-todo-board'); ?>
                                </label>
                                <p class="description"><?php esc_html_e('Editors can add and manage projects and tasks. Only administrators can delete a project or change this setting.', 'melgab-project-todo-board'); ?></p>
                            </td>
                        </tr>
                    </table>

                    <?php submit_button(); ?>
                </form>

                <?php mm_todo_render_footer(); ?>
            </div>
            <?php
        }
    }
}
