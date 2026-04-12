<?php
/**
 * Project Melgab Project ToDo Board - Tasks list View
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!MM_Todo_Capabilities::current_user_can_access()) {
    wp_die('Access denied.');
}

$mm_todo_projects = MM_Todo_Projects::get_all();

if (empty($mm_todo_projects)) {
    ?>
    <div class="wrap mm-todo-tasks-wrap">
        <div class="notice notice-warning">
            <p><strong>No projects yet.</strong></p>
            <p>You need to create a project before adding tasks.</p>
            <p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=mm-todo-dashboard')); ?>" class="button button-primary">
                    Add your first project
                </a>
            </p>
        </div>
    </div>
    <?php
    return;
}

$mm_todo_task_types          = MM_Todo_Task_Types::get_all();
$mm_todo_task_statuses       = MM_Todo_Schema::get_task_statuses();
$mm_todo_priorities          = MM_Todo_Schema::get_priorities();

$mm_todo_message             = '';
$mm_todo_error               = '';

$mm_todo_task_action         = MM_Todo_Helpers::request_key('mm_todo_task_action', 'post');
$mm_todo_selected_project_id = MM_Todo_Helpers::request_int('project_id', 'get');
$mm_todo_show_archived       = MM_Todo_Helpers::request_int('show_archived', 'get');

if ($mm_todo_task_action === 'add_task') {
    check_admin_referer('mm_todo_add_task', 'mm_todo_task_nonce');

    $mm_todo_project_id         = MM_Todo_Helpers::request_int('project_id', 'post');
    $mm_todo_title              = MM_Todo_Helpers::request_text('title', 'post');
    $mm_todo_area_code          = 'A';
    $mm_todo_task_type_id       = MM_Todo_Helpers::request_int('task_type_id', 'post');
    $mm_todo_status             = MM_Todo_Helpers::request_text('status', 'post', 'open');
    $mm_todo_priority           = MM_Todo_Helpers::request_text('priority', 'post', 'normal');
    $mm_todo_short_description  = MM_Todo_Helpers::request_textarea('short_description', 'post');
    $mm_todo_long_description   = wp_kses_post(MM_Todo_Helpers::request_text('long_description', 'post'));

    if ($mm_todo_project_id <= 0) {
        $mm_todo_error = 'Project is required.';
    } elseif ($mm_todo_title === '') {
        $mm_todo_error = 'Task title is required.';
    } elseif (!in_array($mm_todo_status, $mm_todo_task_statuses, true)) {
        $mm_todo_error = 'Invalid task status.';
    } elseif (!in_array($mm_todo_priority, $mm_todo_priorities, true)) {
        $mm_todo_error = 'Invalid priority.';
    } else {
        $mm_todo_new_id = MM_Todo_Tasks::create([
            'project_id'        => $mm_todo_project_id,
            'title'             => $mm_todo_title,
            'area_code'         => $mm_todo_area_code,
            'task_type_id'      => $mm_todo_task_type_id ?: null,
            'status'            => $mm_todo_status,
            'priority'          => $mm_todo_priority,
            'short_description' => $mm_todo_short_description,
            'long_description'  => $mm_todo_long_description,
        ]);

        if ($mm_todo_new_id) {
            $mm_todo_redirect_url = add_query_arg(
                [
                    'page'       => 'mm-todo-tasks',
                    'project_id' => $mm_todo_project_id,
                    'added'      => 1,
                ],
                admin_url('admin.php')
            );

            wp_safe_redirect($mm_todo_redirect_url);
            exit;
        } else {
            $mm_todo_error = 'Task could not be added.';
        }
    }
}

if ($mm_todo_task_action === 'quick_status') {
    check_admin_referer('mm_todo_quick_status', 'mm_todo_quick_status_nonce');

    $mm_todo_task_id    = MM_Todo_Helpers::request_int('task_id', 'post');
    $mm_todo_new_status = MM_Todo_Helpers::request_text('new_status', 'post');

    if ($mm_todo_task_id <= 0) {
        $mm_todo_error = 'Invalid task selected.';
    } elseif (!in_array($mm_todo_new_status, $mm_todo_task_statuses, true) && $mm_todo_new_status !== 'archived') {
        $mm_todo_error = 'Invalid status selected.';
    } else {
        if ($mm_todo_new_status === 'archived') {
            MM_Todo_Tasks::archive($mm_todo_task_id);
            $mm_todo_redirect_flag = 'archived';
        } else {
            MM_Todo_Tasks::update_status($mm_todo_task_id, $mm_todo_new_status);
            $mm_todo_redirect_flag = 'status_updated';
        }

        $mm_todo_redirect_args = [
            'page'           => 'mm-todo-tasks',
            'status_changed' => 1,
            $mm_todo_redirect_flag => 1,
        ];

        if ($mm_todo_selected_project_id > 0) {
            $mm_todo_redirect_args['project_id'] = $mm_todo_selected_project_id;
        }

        if ($mm_todo_show_archived === 1) {
            $mm_todo_redirect_args['show_archived'] = 1;
        }

        wp_safe_redirect(add_query_arg($mm_todo_redirect_args, admin_url('admin.php')));
        exit;
    }
}

if ($mm_todo_task_action === 'restore_task') {
    check_admin_referer('mm_todo_restore_task_list', 'mm_todo_restore_task_list_nonce');

    $mm_todo_task_id = MM_Todo_Helpers::request_int('task_id', 'post');

    if ($mm_todo_task_id <= 0) {
        $mm_todo_error = 'Invalid task selected.';
    } else {
        MM_Todo_Tasks::restore($mm_todo_task_id);

        $mm_todo_redirect_args = [
            'page'     => 'mm-todo-tasks',
            'restored' => 1,
        ];

        if ($mm_todo_selected_project_id > 0) {
            $mm_todo_redirect_args['project_id'] = $mm_todo_selected_project_id;
        }

        if ($mm_todo_show_archived === 1) {
            $mm_todo_redirect_args['show_archived'] = 1;
        }

        wp_safe_redirect(add_query_arg($mm_todo_redirect_args, admin_url('admin.php')));
        exit;
    }
}

if (MM_Todo_Helpers::request_int('added', 'get') === 1) {
    $mm_todo_message = 'Task added.';
} elseif (MM_Todo_Helpers::request_int('status_changed', 'get') === 1) {
    $mm_todo_message = 'Task status updated.';
} elseif (MM_Todo_Helpers::request_int('restored', 'get') === 1) {
    $mm_todo_message = 'Task restored.';
}

$mm_todo_selected_project_id = MM_Todo_Helpers::request_int('project_id', 'get');
$mm_todo_show_archived       = MM_Todo_Helpers::request_int('show_archived', 'get');
?>

<div class="wrap mm-todo-tasks-wrap">
  
    <?php if ($mm_todo_message !== '') : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html($mm_todo_message); ?></p></div>
    <?php endif; ?>

    <?php if ($mm_todo_error !== '') : ?>
        <div class="notice notice-error"><p><?php echo esc_html($mm_todo_error); ?></p></div>
    <?php endif; ?>

    <div class="mm-todo-task-add-card">
        <div class="mm-todo-task-add-header">
            <h2 class="mm-todo-page-subtitle">Add Task</h2>
            <p class="mm-todo-page-intro">A fuller task entry screen for when the quick add on the project board is not enough.</p>
        </div>

        <form method="post">
            <?php wp_nonce_field('mm_todo_add_task', 'mm_todo_task_nonce'); ?>
            <input type="hidden" name="mm_todo_task_action" value="add_task">

            <div class="mm-todo-task-add-grid">
                <div class="mm-todo-task-add-field">
                    <label for="mm-todo-project-id">Project</label>
                    <select name="project_id" id="mm-todo-project-id" required>
                        <option value="">Select project</option>
                        <?php foreach ($mm_todo_projects as $mm_todo_project) : ?>
                            <option value="<?php echo (int) $mm_todo_project->id; ?>" <?php selected($mm_todo_selected_project_id, (int) $mm_todo_project->id); ?>>
                                <?php echo esc_html($mm_todo_project->title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mm-todo-task-add-field">
                    <label for="mm-todo-task-type">Task Type</label>
                    <select name="task_type_id" id="mm-todo-task-type">
                        <option value="">Select type</option>
                        <?php foreach ($mm_todo_task_types as $mm_todo_type) : ?>
                            <option value="<?php echo (int) $mm_todo_type->id; ?>"><?php echo esc_html($mm_todo_type->label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mm-todo-task-add-field mm-todo-task-add-field--full">
                    <label for="mm-todo-task-title">Title</label>
                    <input type="text" name="title" id="mm-todo-task-title" required>
                </div>

                <div class="mm-todo-task-add-field">
                    <label for="mm-todo-task-status">Status</label>
                    <select name="status" id="mm-todo-task-status">
                        <?php foreach (['open', 'in_progress', 'waiting'] as $mm_todo_status_option) : ?>
                            <option value="<?php echo esc_attr($mm_todo_status_option); ?>"><?php echo esc_html(MM_Todo_Formatters::status($mm_todo_status_option)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mm-todo-task-add-field">
                    <label for="mm-todo-task-priority">Priority</label>
                    <select name="priority" id="mm-todo-task-priority">
                        <?php foreach ($mm_todo_priorities as $mm_todo_priority_option) : ?>
                            <option value="<?php echo esc_attr($mm_todo_priority_option); ?>"><?php echo esc_html(MM_Todo_Formatters::priority($mm_todo_priority_option)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mm-todo-task-add-field mm-todo-task-add-field--full">
                    <label for="mm-todo-short-description">Short Description</label>
                    <textarea name="short_description" id="mm-todo-short-description" rows="3"></textarea>
                </div>

                <div class="mm-todo-task-add-field mm-todo-task-add-field--full">
                    <label for="mm-todo-long-description">Long Description</label>
                    <textarea name="long_description" id="mm-todo-long-description" rows="6"></textarea>
                </div>
            </div>

            <p class="mm-todo-form-actions">
                <button type="submit" class="button button-primary">Add Task</button>
            </p>
        </form>
    </div>
	<?php
	if (function_exists('mm_todo_render_footer')) {
    mm_todo_render_footer();
}
	
	?>
</div>