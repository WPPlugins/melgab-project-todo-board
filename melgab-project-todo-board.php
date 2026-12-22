<?php
/**
 * Plugin Name: Melgab Project ToDo Board
 * Description: A simple to use projects and tasks board to help keep your projects and their individual tasks organised and clearly tracked in one place.
 * Version: 1.0.4
 * Author: Melgab Media
 * Author URI: https://melgabmedia.com
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL2+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: melgab-project-todo-board
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MM_TODO_CORE_VERSION', '1.0.4');
define('MM_TODO_CORE_FILE', __FILE__);
define('MM_TODO_CORE_DIR', plugin_dir_path(__FILE__));
define('MM_TODO_CORE_URL', plugin_dir_url(__FILE__));

require_once MM_TODO_CORE_DIR . 'includes/mm-todo-schema.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-install.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-capabilities.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-helpers.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-formatters.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-settings.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-admin-menu.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-projects.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-tasks.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-task-types.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-task-updates.php';
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-dependencies.php';

/**
 * Shared footer helper
 */
require_once MM_TODO_CORE_DIR . 'includes/mm-todo-footer.php';

/**
 * Activation hook.
 */
register_activation_hook(MM_TODO_CORE_FILE, ['MM_Todo_Install', 'activate']);

/**
 * Bootstrap plugin.
 */
add_action('plugins_loaded', function () {
    MM_Todo_Capabilities::init();
    MM_Todo_Install::init();
    MM_Todo_Settings::init();
    MM_Todo_Admin_Menu::init();
});
