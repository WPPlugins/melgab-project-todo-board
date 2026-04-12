<?php
/**
 * Melgab ToDo footer helper
 *
 * @package MelgabToDo
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('mm_todo_render_footer')) {
    /**
     * Render the shared admin footer.
     *
     * @return void
     */
    function mm_todo_render_footer()
    {
        $footer_url  = 'https://www.melgabmedia.com';
        $footer_text = 'Powered by Melgab Media';

        echo '<div class="mm-todo-powered-by" style="margin-top:24px;padding-top:12px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.4;color:#64748b;text-align:right;">';
        echo '<a href="' . esc_url($footer_url) . '" target="_blank" rel="noopener noreferrer" style="color:#64748b;text-decoration:none;">' . esc_html($footer_text) . '</a>';
        echo '</div>';
    }
}
