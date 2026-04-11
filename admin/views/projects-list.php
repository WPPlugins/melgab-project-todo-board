<?php
/**
 * Project Melgab Project ToDo Board - Project list view
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.3
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!MM_Todo_Capabilities::current_user_can_access()) {
    wp_die('Access denied.');
}

global $wpdb;

$mm_todo_project_statuses  = MM_Todo_Schema::get_project_statuses();
$mm_todo_task_statuses     = MM_Todo_Schema::get_task_statuses();
$mm_todo_task_types        = MM_Todo_Task_Types::get_all();
$mm_todo_default_task_type = (class_exists('MM_Todo_Task_Types') && method_exists('MM_Todo_Task_Types', 'get_default')) ? MM_Todo_Task_Types::get_default() : null;
$mm_todo_tasks_table       = MM_Todo_Schema::get_table('tasks');

$mm_todo_task_type_lookup = [];
if (!empty($mm_todo_task_types)) {
    foreach ($mm_todo_task_types as $mm_todo_task_type_item) {
        $mm_todo_task_type_lookup[(int) $mm_todo_task_type_item->id] = $mm_todo_task_type_item;
    }
}

$mm_todo_message = '';
$error           = '';

$mm_todo_edit_project_id = MM_Todo_Helpers::request_int('edit_project_id', 'get');
$mm_todo_edit_project    = $mm_todo_edit_project_id ? MM_Todo_Projects::get($mm_todo_edit_project_id) : null;

$mm_todo_quick_add_open   = MM_Todo_Helpers::request_int('quick_add', 'get');
$mm_todo_quick_add_values = [
    'title'             => '',
    'short_description' => '',
    'status'            => 'waiting',
    'priority'          => 'normal',
    'date_due'          => '',
    'task_type_id'      => ($mm_todo_default_task_type && !empty($mm_todo_default_task_type->id)) ? (int) $mm_todo_default_task_type->id : '',
];

$mm_todo_project_action = MM_Todo_Helpers::request_key('mm_todo_project_action', 'post');

if (
    $mm_todo_project_action === 'toggle_task_complete'
) {
    check_admin_referer('mm_todo_toggle_task_complete', 'mm_todo_project_nonce');

    $mm_todo_task_id             = MM_Todo_Helpers::request_int('task_id', 'post');
    $mm_todo_selected_project_id = MM_Todo_Helpers::request_int('selected_project_id', 'post');
    $mm_todo_current_status      = MM_Todo_Helpers::request_text('current_status', 'post');

    if ($mm_todo_task_id <= 0) {
        $error = 'Invalid task selected.';
    } else {
        $mm_todo_new_status = in_array($mm_todo_current_status, ['done', 'closed'], true) ? 'open' : 'done';
        $mm_todo_now        = MM_Todo_Helpers::now();

        $mm_todo_update_data = [
            'status'           => $mm_todo_new_status,
            'updated_at'       => $mm_todo_now,
            'last_activity_at' => $mm_todo_now,
        ];

        if ($mm_todo_new_status === 'done') {
            $mm_todo_update_data['date_closed'] = current_time('mysql');
        } else {
            $mm_todo_update_data['date_closed'] = null;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $mm_todo_updated = $wpdb->update(
            $mm_todo_tasks_table,
            $mm_todo_update_data,
            ['id' => $mm_todo_task_id],
            ['%s', '%s', '%s', '%s'],
            ['%d']
        );

        if ($mm_todo_updated === false) {
            $error = 'Task status could not be updated.';
        } else {
            $mm_todo_redirect_url = add_query_arg(
                [
                    'page'         => 'mm-todo-projects',
                    'project_id'   => $mm_todo_selected_project_id,
                    'task_toggled' => 1,
                ],
                admin_url('admin.php')
            );

            wp_safe_redirect($mm_todo_redirect_url);
            exit;
        }
    }
}

if (
    $mm_todo_project_action === 'quick_add_task'
) {
    check_admin_referer('mm_todo_quick_add_task', 'mm_todo_project_nonce');

    $mm_todo_project_id        = MM_Todo_Helpers::request_int('project_id', 'post');
    $title                     = MM_Todo_Helpers::request_text('title', 'post');
    $mm_todo_short_description = MM_Todo_Helpers::request_text('short_description', 'post');
    $status                    = MM_Todo_Helpers::request_text('status', 'post', 'waiting');
    $mm_todo_priority          = MM_Todo_Helpers::request_text('priority', 'post', 'normal');
    $mm_todo_date_due          = MM_Todo_Helpers::request_date('date_due', 'post');
    $mm_todo_task_type_id      = MM_Todo_Helpers::request_int('task_type_id', 'post');

    $mm_todo_quick_add_values = [
        'title'             => $title,
        'short_description' => $mm_todo_short_description,
        'status'            => $status,
        'priority'          => $mm_todo_priority,
        'date_due'          => $mm_todo_date_due,
        'task_type_id'      => $mm_todo_task_type_id,
    ];

    if ($mm_todo_project_id <= 0) {
        $error                  = 'Invalid project selected.';
        $mm_todo_quick_add_open = 1;
    } elseif ($title === '') {
        $error                  = 'Task title is required.';
        $mm_todo_quick_add_open = 1;
    } elseif (!in_array($status, $mm_todo_task_statuses, true)) {
        $error                  = 'Invalid task status.';
        $mm_todo_quick_add_open = 1;
    } elseif (!in_array($mm_todo_priority, ['low', 'normal', 'high', 'urgent'], true)) {
        $error                  = 'Invalid task priority.';
        $mm_todo_quick_add_open = 1;
    } elseif (!class_exists('MM_Todo_Tasks') || !method_exists('MM_Todo_Tasks', 'create')) {
        $error                  = 'Quick add is not available because the task create handler could not be found.';
        $mm_todo_quick_add_open = 1;
    } else {
        $mm_todo_new_task_id = MM_Todo_Tasks::create([
            'project_id'        => $mm_todo_project_id,
            'title'             => $title,
            'short_description' => $mm_todo_short_description,
            'status'            => $status,
            'priority'          => $mm_todo_priority,
            'date_due'          => $mm_todo_date_due,
            'task_type_id'      => $mm_todo_task_type_id,
        ]);

        if ($mm_todo_new_task_id) {
            $mm_todo_redirect_url = add_query_arg(
                [
                    'page'       => 'mm-todo-projects',
                    'project_id' => $mm_todo_project_id,
                    'task_added' => 1,
                ],
                admin_url('admin.php')
            );

            wp_safe_redirect($mm_todo_redirect_url);
            exit;
        } else {
            $error                  = 'Task could not be added.';
            $mm_todo_quick_add_open = 1;
        }
    }
}

if (
    $mm_todo_project_action === 'add_project'
) {
    check_admin_referer('mm_todo_add_project', 'mm_todo_project_nonce');

    $title                 = MM_Todo_Helpers::request_text('title', 'post');
    $mm_todo_project_code  = strtoupper(MM_Todo_Helpers::request_text('project_code', 'post'));
    $mm_todo_description   = wp_kses_post(MM_Todo_Helpers::request_text('description', 'post'));
    $status                = MM_Todo_Helpers::request_text('status', 'post', 'active');
    $mm_todo_date_deadline = MM_Todo_Helpers::request_date('date_deadline', 'post');
    $mm_todo_sort_order    = MM_Todo_Helpers::request_int('sort_order', 'post');
    $mm_todo_project_color = MM_Todo_Helpers::request_hex_colour('project_color', 'post', '');

    if ($title === '') {
        $error = 'Project title is required.';
    } elseif ($mm_todo_project_code === '') {
        $error = 'Project code is required.';
    } elseif (!in_array($status, $mm_todo_project_statuses, true)) {
        $error = 'Invalid project status.';
    } else {
        $mm_todo_new_id = MM_Todo_Projects::create([
            'title'         => $title,
            'project_code'  => $mm_todo_project_code,
            'description'   => $mm_todo_description,
            'status'        => $status,
            'date_deadline' => $mm_todo_date_deadline,
            'sort_order'    => $mm_todo_sort_order,
            'project_color' => $mm_todo_project_color,
        ]);

        if ($mm_todo_new_id) {
            $mm_todo_redirect_url = add_query_arg(
                [
                    'page'       => 'mm-todo-projects',
                    'project_id' => $mm_todo_new_id,
                    'added'      => 1,
                ],
                admin_url('admin.php')
            );

            wp_safe_redirect($mm_todo_redirect_url);
            exit;
        } else {
            $error = 'Project could not be added.';
        }
    }
}

if (
    $mm_todo_project_action === 'update_project'
) {
    check_admin_referer('mm_todo_update_project', 'mm_todo_project_nonce');

    $mm_todo_project_id    = MM_Todo_Helpers::request_int('project_id', 'post');
    $title                 = MM_Todo_Helpers::request_text('title', 'post');
    $mm_todo_project_code  = strtoupper(MM_Todo_Helpers::request_text('project_code', 'post'));
    $mm_todo_description   = wp_kses_post(MM_Todo_Helpers::request_text('description', 'post'));
    $status                = MM_Todo_Helpers::request_text('status', 'post', 'active');
    $mm_todo_date_deadline = MM_Todo_Helpers::request_date('date_deadline', 'post');
    $mm_todo_sort_order    = MM_Todo_Helpers::request_int('sort_order', 'post');
    $mm_todo_project_color = MM_Todo_Helpers::request_hex_colour('project_color', 'post', '');

    if ($mm_todo_project_id <= 0) {
        $error = 'Invalid project selected.';
    } elseif ($title === '') {
        $error = 'Project title is required.';
    } elseif ($mm_todo_project_code === '') {
        $error = 'Project code is required.';
    } elseif (!in_array($status, $mm_todo_project_statuses, true)) {
        $error = 'Invalid project status.';
    } else {
        MM_Todo_Projects::update($mm_todo_project_id, [
            'title'         => $title,
            'project_code'  => $mm_todo_project_code,
            'description'   => $mm_todo_description,
            'status'        => $status,
            'date_deadline' => $mm_todo_date_deadline,
            'sort_order'    => $mm_todo_sort_order,
            'project_color' => $mm_todo_project_color,
        ]);

        $mm_todo_redirect_url = add_query_arg(
            [
                'page'            => 'mm-todo-projects',
                'project_id'      => $mm_todo_project_id,
                'edit_project_id' => $mm_todo_project_id,
                'updated'         => 1,
            ],
            admin_url('admin.php')
        ) . '#mm-todo-project-settings';

        wp_safe_redirect($mm_todo_redirect_url);
        exit;
    }
}

if (MM_Todo_Helpers::request_int('added', 'get') === 1) {
    $mm_todo_message = 'Project added.';
} elseif (MM_Todo_Helpers::request_int('updated', 'get') === 1) {
    $mm_todo_message = 'Project updated.';
} elseif (MM_Todo_Helpers::request_int('task_toggled', 'get') === 1) {
    $mm_todo_message = 'Task updated.';
} elseif (MM_Todo_Helpers::request_int('task_added', 'get') === 1) {
    $mm_todo_message = 'Task added.';
}

$mm_todo_projects = MM_Todo_Projects::get_all();

$mm_todo_task_counts   = [];
$mm_todo_open_counts   = [];
$mm_todo_urgent_counts = [];
$mm_todo_done_statuses = ['done', 'closed', 'cancelled', 'archived'];

if (!empty($mm_todo_projects)) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $mm_todo_counts = $wpdb->get_results(
        "SELECT project_id, status, COUNT(*) AS total_count
         FROM {$wpdb->prefix}mm_todo_tasks
         GROUP BY project_id, status"
    );

    foreach ($mm_todo_counts as $mm_todo_row) {
        $mm_todo_project_id = (int) $mm_todo_row->project_id;
        $status             = (string) $mm_todo_row->status;
        $mm_todo_count      = (int) $mm_todo_row->total_count;

        if (!isset($mm_todo_task_counts[$mm_todo_project_id])) {
            $mm_todo_task_counts[$mm_todo_project_id] = 0;
        }
        if (!isset($mm_todo_open_counts[$mm_todo_project_id])) {
            $mm_todo_open_counts[$mm_todo_project_id] = 0;
        }
        if (!isset($mm_todo_urgent_counts[$mm_todo_project_id])) {
            $mm_todo_urgent_counts[$mm_todo_project_id] = 0;
        }

        $mm_todo_task_counts[$mm_todo_project_id] += $mm_todo_count;

        if (!in_array($status, $mm_todo_done_statuses, true)) {
            $mm_todo_open_counts[$mm_todo_project_id] += $mm_todo_count;
        }
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $mm_todo_urgent_rows = $wpdb->get_results(
        "SELECT project_id, COUNT(*) AS urgent_count
         FROM {$wpdb->prefix}mm_todo_tasks
         WHERE priority = 'urgent'
           AND status NOT IN ('done', 'closed', 'cancelled', 'archived')
         GROUP BY project_id"
    );

    foreach ($mm_todo_urgent_rows as $mm_todo_row) {
        $mm_todo_urgent_counts[(int) $mm_todo_row->project_id] = (int) $mm_todo_row->urgent_count;
    }
}

$mm_todo_selected_project_id = MM_Todo_Helpers::request_int('project_id', 'get');
if ($mm_todo_selected_project_id <= 0 && !empty($mm_todo_projects)) {
    $mm_todo_selected_project_id = (int) $mm_todo_projects[0]->id;
}

$mm_todo_selected_project = $mm_todo_selected_project_id ? MM_Todo_Projects::get($mm_todo_selected_project_id) : null;

$mm_todo_selected_tasks  = [];
$mm_todo_open_tasks      = [];
$mm_todo_completed_tasks = [];

if ($mm_todo_selected_project_id > 0) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
    $mm_todo_selected_tasks = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT *
             FROM {$wpdb->prefix}mm_todo_tasks
             WHERE project_id = %d
             ORDER BY
                CASE WHEN is_pinned = 1 THEN 0 ELSE 1 END,
                sort_order ASC,
                COALESCE(last_activity_at, updated_at, created_at) DESC,
                id DESC",
            $mm_todo_selected_project_id
        )
    );

    foreach ($mm_todo_selected_tasks as $mm_todo_task) {
        if (in_array($mm_todo_task->status, $mm_todo_done_statuses, true)) {
            $mm_todo_completed_tasks[] = $mm_todo_task;
        } else {
            $mm_todo_open_tasks[] = $mm_todo_task;
        }
    }
}
?>
<div class="wrap mm-todo-project-board-wrap">
    <?php if ($mm_todo_message !== '') : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html($mm_todo_message); ?></p></div>
    <?php endif; ?>

    <?php if ($error !== '') : ?>
        <div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div>
    <?php endif; ?>

    <?php if (!empty($mm_todo_projects)) : ?>
        <div class="mm-todo-project-tabs">
            <?php foreach ($mm_todo_projects as $mm_todo_project) : ?>
                <?php
                $mm_todo_tab_url = add_query_arg(
                    [
                        'page'       => 'mm-todo-projects',
                        'project_id' => (int) $mm_todo_project->id,
                    ],
                    admin_url('admin.php')
                );

                $mm_todo_is_active            = ((int) $mm_todo_project->id === (int) $mm_todo_selected_project_id);
                $mm_todo_project_open_count   = isset($mm_todo_open_counts[(int) $mm_todo_project->id]) ? (int) $mm_todo_open_counts[(int) $mm_todo_project->id] : 0;
                $mm_todo_project_urgent_count = isset($mm_todo_urgent_counts[(int) $mm_todo_project->id]) ? (int) $mm_todo_urgent_counts[(int) $mm_todo_project->id] : 0;
                $mm_todo_project_tab_count    = $mm_todo_project_urgent_count > 0 ? $mm_todo_project_open_count . ':' . $mm_todo_project_urgent_count : (string) $mm_todo_project_open_count;
                $mm_todo_project_colour       = !empty($mm_todo_project->project_color) ? sanitize_hex_color($mm_todo_project->project_color) : '';
                ?>
                <a href="<?php echo esc_url($mm_todo_tab_url); ?>" class="mm-todo-project-tab<?php echo $mm_todo_is_active ? ' is-active' : ''; ?>">
                    <?php if ($mm_todo_project_colour) : ?>
                        <span class="mm-todo-project-colour-dot" style="background:<?php echo esc_attr($mm_todo_project_colour); ?>;"></span>
                    <?php endif; ?>
                    <span><?php echo esc_html($mm_todo_project->title); ?></span>
                    <span class="mm-todo-project-tab-count"><?php echo esc_html($mm_todo_project_tab_count); ?></span>
                </a>
            <?php endforeach; ?>
            <?php
            $mm_todo_add_project_url = add_query_arg(
                [
                    'page' => 'mm-todo-dashboard',
                ],
                admin_url('admin.php')
            );
            ?>
            <a href="<?php echo esc_url($mm_todo_add_project_url); ?>" class="mm-todo-project-tab mm-todo-project-tab--add" title="Add project" aria-label="Add project">+</a>
        </div>
    <?php endif; ?>

    <div class="mm-todo-project-board">
        <?php if (!$mm_todo_selected_project) : ?>
            <div class="mm-todo-empty-state">No project selected yet.</div>
        <?php else : ?>
            <?php
            $mm_todo_tasks_url = add_query_arg(
                [
                    'page'       => 'mm-todo-tasks',
                    'project_id' => (int) $mm_todo_selected_project->id,
                ],
                admin_url('admin.php')
            );

            $mm_todo_edit_url = add_query_arg(
                [
                    'page'            => 'mm-todo-projects',
                    'project_id'      => (int) $mm_todo_selected_project->id,
                    'edit_project_id' => (int) $mm_todo_selected_project->id,
                ],
                admin_url('admin.php')
            ) . '#mm-todo-project-settings';

            $mm_todo_selected_project_colour = !empty($mm_todo_selected_project->project_color) ? sanitize_hex_color($mm_todo_selected_project->project_color) : '';
            ?>
            <div class="mm-todo-project-board-header">
                <div>
                    <div class="mm-todo-project-board-title-row">
                        <h2 class="mm-todo-project-board-title">
                            <?php if ($mm_todo_selected_project_colour) : ?>
                                <span class="mm-todo-project-colour-dot" style="background:<?php echo esc_attr($mm_todo_selected_project_colour); ?>;"></span>
                            <?php endif; ?>
                            <span><?php echo esc_html($mm_todo_selected_project->title); ?></span>
                        </h2>

                        <?php if (!empty($mm_todo_selected_project->date_deadline)) : ?>
                            <span class="mm-todo-chip mm-todo-chip--deadline">
                                Deadline: <?php echo esc_html(date_i18n('j M Y', strtotime($mm_todo_selected_project->date_deadline))); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($mm_todo_selected_project->description)) : ?>
                        <p style="margin:8px 0 0;color:#50575e;max-width:900px;"><?php echo esc_html($mm_todo_selected_project->description); ?></p>
                    <?php endif; ?>
                </div>

                <div class="mm-todo-project-board-actions">
                    <a href="<?php echo esc_url($mm_todo_tasks_url); ?>" class="button button-primary">Manage Tasks</a>
                    <a href="<?php echo esc_url($mm_todo_edit_url); ?>" class="button button-primary">Project Settings</a>
                </div>
            </div>

            <div class="mm-todo-project-quick-add">
                <details<?php echo $mm_todo_quick_add_open ? ' open' : ''; ?>>
                    <summary>Add task</summary>

                    <form method="post" class="mm-todo-quick-add-form">
                        <?php wp_nonce_field('mm_todo_quick_add_task', 'mm_todo_project_nonce'); ?>
                        <input type="hidden" name="mm_todo_project_action" value="quick_add_task">
                        <input type="hidden" name="project_id" value="<?php echo (int) $mm_todo_selected_project->id; ?>">

                        <div class="mm-todo-quick-add-grid">
                            <div class="mm-todo-quick-add-field">
                                <label for="mm-todo-quick-title">Title</label>
                                <input type="text" name="title" id="mm-todo-quick-title" class="regular-text" value="<?php echo esc_attr($mm_todo_quick_add_values['title']); ?>" required>
                            </div>

                            <div class="mm-todo-quick-add-field">
                                <label for="mm-todo-quick-short-description">Short description</label>
                                <input type="text" name="short_description" id="mm-todo-quick-short-description" class="regular-text" value="<?php echo esc_attr($mm_todo_quick_add_values['short_description']); ?>">
                            </div>

                            <div class="mm-todo-quick-add-field">
                                <label for="mm-todo-quick-status">Status</label>
                                <select name="status" id="mm-todo-quick-status">
                                    <?php foreach ($mm_todo_task_statuses as $status) : ?>
                                        <option value="<?php echo esc_attr($status); ?>" <?php selected($mm_todo_quick_add_values['status'], $status); ?>>
                                            <?php echo esc_html(MM_Todo_Formatters::status($status)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mm-todo-quick-add-field">
                                <label for="mm-todo-quick-task-type">Task Type</label>
                                <select name="task_type_id" id="mm-todo-quick-task-type">
                                    <option value="">None</option>
                                    <?php if (!empty($mm_todo_task_types)) : ?>
                                        <?php foreach ($mm_todo_task_types as $type) : ?>
                                            <option value="<?php echo (int) $type->id; ?>" <?php selected($mm_todo_quick_add_values['task_type_id'], (int) $type->id); ?>>
                                                <?php echo esc_html($type->label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="mm-todo-quick-add-field">
                                <label for="mm-todo-quick-priority">Priority</label>
                                <select name="priority" id="mm-todo-quick-priority">
                                    <?php foreach (['low', 'normal', 'high', 'urgent'] as $mm_todo_priority_option) : ?>
                                        <option value="<?php echo esc_attr($mm_todo_priority_option); ?>" <?php selected($mm_todo_quick_add_values['priority'], $mm_todo_priority_option); ?>>
                                            <?php echo esc_html(ucfirst($mm_todo_priority_option)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mm-todo-quick-add-field">
                                <label for="mm-todo-quick-date-due">Deadline</label>
                                <input type="date" name="date_due" id="mm-todo-quick-date-due" value="<?php echo esc_attr($mm_todo_quick_add_values['date_due']); ?>">
                            </div>

                            <div class="mm-todo-quick-add-actions">
                                <button type="submit" class="button button-primary">Add</button>
                            </div>
                        </div>
                    </form>
                </details>
            </div>

            <div class="mm-todo-task-list" id="mm-todo-sortable-tasks">
                <?php if (empty($mm_todo_open_tasks)) : ?>
                    <div class="mm-todo-empty-state">No open tasks in this project.</div>
                <?php else : ?>
                    <?php foreach ($mm_todo_open_tasks as $mm_todo_task) : ?>
                        <?php
                        $mm_todo_task_detail_url = add_query_arg(
                            [
                                'page'    => 'mm-todo-task-detail',
                                'task_id' => (int) $mm_todo_task->id,
                            ],
                            admin_url('admin.php')
                        );

                        $mm_todo_summary_text = '';
                        if (!empty($mm_todo_task->short_description)) {
                            $mm_todo_summary_text = $mm_todo_task->short_description;
                        } elseif (!empty($mm_todo_task->long_description)) {
                            $mm_todo_summary_text = wp_trim_words(wp_strip_all_tags((string) $mm_todo_task->long_description), 22, '…');
                        }
                        ?>
                        <div class="mm-todo-task-row" data-task-id="<?php echo (int) $mm_todo_task->id; ?>">
                            <div class="mm-todo-task-main">
                                <div class="mm-todo-task-drag-handle" title="Drag to reorder" aria-hidden="true">⋮⋮</div>
                                <div>
                                    <form method="post" class="mm-todo-task-toggle-form">
                                        <?php wp_nonce_field('mm_todo_toggle_task_complete', 'mm_todo_project_nonce'); ?>
                                        <input type="hidden" name="mm_todo_project_action" value="toggle_task_complete">
                                        <input type="hidden" name="task_id" value="<?php echo (int) $mm_todo_task->id; ?>">
                                        <input type="hidden" name="selected_project_id" value="<?php echo (int) $mm_todo_selected_project_id; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo esc_attr($mm_todo_task->status); ?>">
                                        <button type="submit" class="mm-todo-task-toggle" aria-label="Mark task complete"></button>
                                    </form>
                                </div>

                                <div>
                                    <div class="mm-todo-task-title-line">
                                        <p class="mm-todo-task-title">
                                            <a href="<?php echo esc_url($mm_todo_task_detail_url); ?>">
                                                <?php echo esc_html($mm_todo_task->title); ?>
                                            </a>
                                        </p>
                                        <?php if (!empty($mm_todo_task->is_pinned)) : ?>
                                            <span class="mm-todo-chip">Pinned</span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($mm_todo_summary_text !== '') : ?>
                                        <p class="mm-todo-task-summary"><?php echo esc_html($mm_todo_summary_text); ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="mm-todo-task-tags">
                                    <?php if (empty($mm_todo_task->is_pinned)) : ?>
                                        <span class="mm-todo-chip mm-todo-chip--status-<?php echo esc_attr($mm_todo_task->status); ?>"><?php echo esc_html(MM_Todo_Formatters::status($mm_todo_task->status)); ?></span>
                                        <span class="mm-todo-chip mm-todo-chip--priority-<?php echo esc_attr($mm_todo_task->priority); ?>"><?php echo esc_html(ucfirst((string) $mm_todo_task->priority)); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($mm_todo_task->task_type_id) && isset($mm_todo_task_type_lookup[(int) $mm_todo_task->task_type_id])) : ?>
                                        <?php
                                        $mm_todo_task_type        = $mm_todo_task_type_lookup[(int) $mm_todo_task->task_type_id];
                                        $mm_todo_task_type_icon   = !empty($mm_todo_task_type->icon) ? $mm_todo_task_type->icon : 'dashicons-category';
                                        $mm_todo_task_type_colour = !empty($mm_todo_task_type->icon_colour) ? $mm_todo_task_type->icon_colour : '#6b7280';
                                        $mm_todo_task_type_label  = !empty($mm_todo_task_type->label) ? $mm_todo_task_type->label : 'Task type';
                                        ?>
                                        <span class="mm-todo-chip" title="<?php echo esc_attr($mm_todo_task_type_label); ?>" aria-label="<?php echo esc_attr($mm_todo_task_type_label); ?>">
                                            <span class="dashicons <?php echo esc_attr($mm_todo_task_type_icon); ?>" style="color:<?php echo esc_attr($mm_todo_task_type_colour); ?>;font-size:14px;width:14px;height:14px;"></span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($mm_todo_task->long_description)) : ?>
                                <div class="mm-todo-task-extra">
                                    <details>
                                        <summary>View details</summary>
                                        <div class="mm-todo-task-extra-content">
                                            <?php echo wp_kses_post(wpautop($mm_todo_task->long_description)); ?>
                                        </div>
                                    </details>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="mm-todo-panel mm-todo-panel--subtle mm-todo-collapsible-panel">
                <details>
                    <summary class="mm-todo-collapsible-summary">
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                        <span class="mm-todo-collapsible-summary-text">Completed / hidden tasks (<?php echo (int) count($mm_todo_completed_tasks); ?>)</span>
                    </summary>

                    <?php if (empty($mm_todo_completed_tasks)) : ?>
                        <p style="margin:14px 0 0;">No completed tasks in this project.</p>
                    <?php else : ?>
                        <div class="mm-todo-task-list mm-todo-completed-tasks">
                            <?php foreach ($mm_todo_completed_tasks as $mm_todo_task) : ?>
                                <?php
                                $mm_todo_task_detail_url = add_query_arg(
                                    [
                                        'page'    => 'mm-todo-task-detail',
                                        'task_id' => (int) $mm_todo_task->id,
                                    ],
                                    admin_url('admin.php')
                                );

                                $mm_todo_summary_text = '';
                                if (!empty($mm_todo_task->short_description)) {
                                    $mm_todo_summary_text = $mm_todo_task->short_description;
                                } elseif (!empty($mm_todo_task->long_description)) {
                                    $mm_todo_summary_text = wp_trim_words(wp_strip_all_tags((string) $mm_todo_task->long_description), 22, '…');
                                }
                                ?>
                                <div class="mm-todo-task-row is-complete">
                                    <div class="mm-todo-task-main">
                                        <div>
                                            <form method="post" class="mm-todo-task-toggle-form">
                                                <?php wp_nonce_field('mm_todo_toggle_task_complete', 'mm_todo_project_nonce'); ?>
                                                <input type="hidden" name="mm_todo_project_action" value="toggle_task_complete">
                                                <input type="hidden" name="task_id" value="<?php echo (int) $mm_todo_task->id; ?>">
                                                <input type="hidden" name="selected_project_id" value="<?php echo (int) $mm_todo_selected_project_id; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo esc_attr($mm_todo_task->status); ?>">
                                                <button type="submit" class="mm-todo-task-toggle is-complete" aria-label="Re-open task">✓</button>
                                            </form>
                                        </div>

                                        <div>
                                            <div class="mm-todo-task-title-line">
                                                <p class="mm-todo-task-title">
                                                    <a href="<?php echo esc_url($mm_todo_task_detail_url); ?>">
                                                        <?php echo esc_html($mm_todo_task->title); ?>
                                                    </a>
                                                </p>
                                            </div>

                                            <?php if ($mm_todo_summary_text !== '') : ?>
                                                <p class="mm-todo-task-summary"><?php echo esc_html($mm_todo_summary_text); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($mm_todo_task->long_description)) : ?>
                                        <div class="mm-todo-task-extra">
                                            <details>
                                                <summary>View details</summary>
                                                <div class="mm-todo-task-extra-content">
                                                    <?php echo wp_kses_post(wpautop($mm_todo_task->long_description)); ?>
                                                </div>
                                            </details>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </details>
            </div>

            <div class="mm-todo-project-settings" id="mm-todo-project-settings"><br>
                <details<?php echo ($mm_todo_edit_project && (int) $mm_todo_edit_project->id === (int) $mm_todo_selected_project->id) ? ' open' : ''; ?>>
                    <summary class="mm-todo-collapsible-summary">
                        <span class="dashicons dashicons-arrow-right-alt2" style="margin-left:12px;" aria-hidden="true"></span>
                        <span class="mm-todo-collapsible-summary-text" style="margin-left:2px;">Project settings</span>
                    </summary>

                    <div class="mm-todo-project-settings-layout">
                        <div class="mm-todo-project-settings-meta">
                            <p><strong>Created:</strong> <?php echo !empty($mm_todo_selected_project->created_at) ? esc_html(date_i18n('j M Y, H:i', strtotime($mm_todo_selected_project->created_at))) : '—'; ?></p>
                            <p><strong>Last updated:</strong> <?php echo !empty($mm_todo_selected_project->updated_at) ? esc_html(date_i18n('j M Y, H:i', strtotime($mm_todo_selected_project->updated_at))) : '—'; ?></p>
                            <p><strong>Deadline:</strong> <?php echo !empty($mm_todo_selected_project->date_deadline) ? esc_html(date_i18n('j M Y', strtotime($mm_todo_selected_project->date_deadline))) : 'None set'; ?></p>
                            <p><strong>Sort order:</strong> <?php echo isset($mm_todo_selected_project->sort_order) ? (int) $mm_todo_selected_project->sort_order : 0; ?></p>
                            <p><strong>Code:</strong> <?php echo !empty($mm_todo_selected_project->project_code) ? esc_html($mm_todo_selected_project->project_code) : '—'; ?></p>
                        </div>

                        <div class="mm-todo-project-settings-main">
                            <form method="post" class="mm-todo-project-settings-form">
                                <?php wp_nonce_field('mm_todo_update_project', 'mm_todo_project_nonce'); ?>
                                <input type="hidden" name="mm_todo_project_action" value="update_project">
                                <input type="hidden" name="project_id" value="<?php echo (int) $mm_todo_selected_project->id; ?>">

                                <div class="mm-todo-project-settings-grid">
                                    <div class="mm-todo-project-settings-field">
                                        <label for="mm-todo-project-title">Project title</label>
                                        <input type="text" id="mm-todo-project-title" name="title" value="<?php echo esc_attr($mm_todo_selected_project->title); ?>" required>
                                        <input type="hidden" id="mm-todo-project-code" name="project_code" value="<?php echo esc_attr($mm_todo_selected_project->project_code); ?>">
                                    </div>

                                    <div class="mm-todo-project-settings-field">
                                        <label for="mm-todo-project-status">Status</label>
                                        <select id="mm-todo-project-status" name="status">
                                            <?php foreach ($mm_todo_project_statuses as $mm_todo_status_option) : ?>
                                                <option value="<?php echo esc_attr($mm_todo_status_option); ?>" <?php selected($mm_todo_selected_project->status, $mm_todo_status_option); ?>>
                                                    <?php echo esc_html(MM_Todo_Formatters::status($mm_todo_status_option)); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mm-todo-project-settings-field">
                                        <label for="mm-todo-project-deadline">Deadline</label>
                                        <input type="date" id="mm-todo-project-deadline" name="date_deadline" value="<?php echo !empty($mm_todo_selected_project->date_deadline) ? esc_attr($mm_todo_selected_project->date_deadline) : ''; ?>">
                                    </div>

                                    <div class="mm-todo-project-settings-field">
                                        <label for="mm-todo-project-sort-order">Sort order</label>
                                        <input type="number" id="mm-todo-project-sort-order" name="sort_order" value="<?php echo isset($mm_todo_selected_project->sort_order) ? (int) $mm_todo_selected_project->sort_order : 0; ?>" step="1">
                                    </div>

                                    <div class="mm-todo-project-settings-field">
                                        <label for="mm-todo-project-colour">Colour</label>
                                        <input type="color" id="mm-todo-project-colour" name="project_color" value="<?php echo $mm_todo_selected_project_colour ? esc_attr($mm_todo_selected_project_colour) : '#8fb8ff'; ?>">
                                    </div>
                                </div>

                                <div class="mm-todo-project-settings-field" style="margin-top:12px;">
                                    <label for="mm-todo-project-description">Description</label>
                                    <textarea id="mm-todo-project-description" name="description"><?php echo esc_textarea($mm_todo_selected_project->description); ?></textarea>
                                </div>

                                <div class="mm-todo-project-settings-actions">
                                    <button type="submit" class="button button-primary">Save Project Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </details>
            </div>
        <?php endif; ?>
</div>
</div>