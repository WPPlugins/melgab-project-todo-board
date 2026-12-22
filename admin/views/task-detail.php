<?php
/**
 * Project Melgab Project ToDo Board - Task Detail Admin View
 *
 * @package melgabProjectTodoBoard
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! MM_Todo_Capabilities::current_user_can_access() ) {
    wp_die( 'Access denied.' );
}

$mm_todo_task_id = MM_Todo_Helpers::request_int( 'task_id', 'get' );
$mm_todo_task    = $mm_todo_task_id ? MM_Todo_Tasks::get( $mm_todo_task_id ) : null;

if ( ! $mm_todo_task ) {
    echo '<div class="wrap"><h1>Task Detail</h1><div class="notice notice-error"><p>Task not found.</p></div></div>';
    return;
}

$mm_todo_message = '';
$mm_todo_error   = '';

$mm_todo_task_action        = MM_Todo_Helpers::request_key( 'mm_todo_task_action', 'post' );
$mm_todo_task_update_action = MM_Todo_Helpers::request_key( 'mm_todo_task_update_action', 'post' );
$mm_todo_dependency_action  = MM_Todo_Helpers::request_key( 'mm_todo_dependency_action', 'post' );

if ( $mm_todo_task_action === 'update_task' ) {
    check_admin_referer( 'mm_todo_update_task', 'mm_todo_task_nonce' );

    $mm_todo_title             = MM_Todo_Helpers::request_text( 'title', 'post' );
    $mm_todo_status            = MM_Todo_Helpers::request_text( 'status', 'post', 'open' );
    $mm_todo_priority          = MM_Todo_Helpers::request_text( 'priority', 'post', 'normal' );
    $mm_todo_task_type_id      = MM_Todo_Helpers::request_int( 'task_type_id', 'post' );
    $mm_todo_date_due          = MM_Todo_Helpers::request_date( 'date_due', 'post' );
    $mm_todo_short_description = MM_Todo_Helpers::request_textarea( 'short_description', 'post' );
    $mm_todo_long_description  = wp_kses_post( MM_Todo_Helpers::request_textarea( 'long_description', 'post' ) );

    if ( $mm_todo_title === '' ) {
        $mm_todo_error = 'Task title is required.';
    } elseif ( ! in_array( $mm_todo_status, MM_Todo_Schema::get_task_statuses(), true ) ) {
        $mm_todo_error = 'Invalid task status.';
    } elseif ( ! in_array( $mm_todo_priority, MM_Todo_Schema::get_priorities(), true ) ) {
        $mm_todo_error = 'Invalid priority.';
    } else {
        MM_Todo_Tasks::update(
            $mm_todo_task_id,
            [
                'title'             => $mm_todo_title,
                'short_description' => $mm_todo_short_description,
                'long_description'  => $mm_todo_long_description,
                'status'            => $mm_todo_status,
                'priority'          => $mm_todo_priority,
                'task_type_id'      => $mm_todo_task_type_id,
                'date_due'          => $mm_todo_date_due,
            ]
        );

        $mm_todo_redirect_url = add_query_arg(
            [
                'page'    => 'mm-todo-task-detail',
                'task_id' => $mm_todo_task_id,
                'updated' => 1,
            ],
            admin_url( 'admin.php' )
        );

        wp_safe_redirect( $mm_todo_redirect_url );
        exit;
    }
}

if ( $mm_todo_task_action === 'delete_task' ) {
    check_admin_referer( 'mm_todo_delete_task', 'mm_todo_task_nonce' );

    MM_Todo_Tasks::delete( $mm_todo_task_id );

    wp_safe_redirect(
        add_query_arg(
            [
                'page'         => 'mm-todo-projects',
                'project_id'   => (int) $mm_todo_task->project_id,
                'task_deleted' => 1,
            ],
            admin_url( 'admin.php' )
        )
    );
    exit;
}

if ( $mm_todo_task_update_action === 'add_update' ) {
    check_admin_referer( 'mm_todo_add_update', 'mm_todo_update_nonce' );

    $mm_todo_note_type      = MM_Todo_Helpers::request_text( 'note_type', 'post', 'note' );
    $mm_todo_update_title   = MM_Todo_Helpers::request_text( 'title', 'post' );
    $mm_todo_update_content = wp_kses_post( MM_Todo_Helpers::request_textarea( 'content', 'post' ) );

    if ( $mm_todo_update_content === '' ) {
        $mm_todo_error = 'Update content is required.';
    } elseif ( ! in_array( $mm_todo_note_type, MM_Todo_Schema::get_note_types(), true ) ) {
        $mm_todo_error = 'Invalid note type.';
    } else {
        $mm_todo_new_update_id = MM_Todo_Task_Updates::add(
            [
                'task_id'   => $mm_todo_task_id,
                'note_type' => $mm_todo_note_type,
                'title'     => $mm_todo_update_title,
                'content'   => $mm_todo_update_content,
            ]
        );

        if ( $mm_todo_new_update_id ) {
            $mm_todo_redirect_url = add_query_arg(
                [
                    'page'    => 'mm-todo-task-detail',
                    'task_id' => $mm_todo_task_id,
                    'added'   => 1,
                ],
                admin_url( 'admin.php' )
            );

            wp_safe_redirect( $mm_todo_redirect_url );
            exit;
        }

        $mm_todo_error = 'Update could not be added.';
    }
}

if ( $mm_todo_task_update_action === 'delete_update' ) {
    check_admin_referer( 'mm_todo_delete_update', 'mm_todo_update_nonce' );

    $mm_todo_update_id = MM_Todo_Helpers::request_int( 'update_id', 'post' );

    MM_Todo_Task_Updates::delete( $mm_todo_update_id );

    wp_safe_redirect(
        add_query_arg(
            [
                'page'    => 'mm-todo-task-detail',
                'task_id' => $mm_todo_task_id,
                'deleted' => 1,
            ],
            admin_url( 'admin.php' )
        )
    );
    exit;
}

if ( $mm_todo_task_update_action === 'edit_update' ) {
    check_admin_referer( 'mm_todo_edit_update', 'mm_todo_update_nonce' );

    $mm_todo_update_id      = MM_Todo_Helpers::request_int( 'update_id', 'post' );
    $mm_todo_update_content = wp_kses_post( MM_Todo_Helpers::request_textarea( 'content', 'post' ) );
    $mm_todo_update_title   = MM_Todo_Helpers::request_text( 'title', 'post' );
    $mm_todo_note_type      = MM_Todo_Helpers::request_text( 'note_type', 'post' );

    MM_Todo_Task_Updates::update(
        $mm_todo_update_id,
        $mm_todo_update_content,
        $mm_todo_update_title,
        $mm_todo_note_type
    );

    wp_safe_redirect(
        add_query_arg(
            [
                'page'    => 'mm-todo-task-detail',
                'task_id' => $mm_todo_task_id,
                'edited'  => 1,
            ],
            admin_url( 'admin.php' )
        )
    );
    exit;
}

if ( $mm_todo_dependency_action === 'add_dependency' ) {
    check_admin_referer( 'mm_todo_add_dependency', 'mm_todo_dependency_nonce' );

    $mm_todo_depends_on_task_id = MM_Todo_Helpers::request_int( 'depends_on_task_id', 'post' );

    if ( $mm_todo_depends_on_task_id <= 0 ) {
        $mm_todo_error = 'Please select a task to block this one.';
    } elseif ( $mm_todo_depends_on_task_id === $mm_todo_task_id ) {
        $mm_todo_error = 'A task cannot block itself.';
    } else {
        $mm_todo_added = MM_Todo_Dependencies::add( $mm_todo_task_id, $mm_todo_depends_on_task_id, 'blocks' );

        if ( $mm_todo_added ) {
            $mm_todo_redirect_url = add_query_arg(
                [
                    'page'      => 'mm-todo-task-detail',
                    'task_id'   => $mm_todo_task_id,
                    'dep_added' => 1,
                ],
                admin_url( 'admin.php' )
            );

            wp_safe_redirect( $mm_todo_redirect_url );
            exit;
        }

        $mm_todo_error = 'Dependency could not be added. It may already exist.';
    }
}

if ( $mm_todo_dependency_action === 'remove_dependency' ) {
    check_admin_referer( 'mm_todo_remove_dependency', 'mm_todo_remove_dependency_nonce' );

    $mm_todo_depends_on_task_id = MM_Todo_Helpers::request_int( 'depends_on_task_id', 'post' );

    if ( $mm_todo_depends_on_task_id <= 0 ) {
        $mm_todo_error = 'Invalid dependency selected.';
    } else {
        MM_Todo_Dependencies::remove( $mm_todo_task_id, $mm_todo_depends_on_task_id );

        $mm_todo_redirect_url = add_query_arg(
            [
                'page'        => 'mm-todo-task-detail',
                'task_id'     => $mm_todo_task_id,
                'dep_removed' => 1,
            ],
            admin_url( 'admin.php' )
        );

        wp_safe_redirect( $mm_todo_redirect_url );
        exit;
    }
}

if ( MM_Todo_Helpers::request_int( 'updated', 'get' ) === 1 ) {
    $mm_todo_message = 'Task updated.';
} elseif ( MM_Todo_Helpers::request_int( 'added', 'get' ) === 1 ) {
    $mm_todo_message = 'Task update added.';
} elseif ( MM_Todo_Helpers::request_int( 'edited', 'get' ) === 1 ) {
    $mm_todo_message = 'Task update edited.';
} elseif ( MM_Todo_Helpers::request_int( 'deleted', 'get' ) === 1 ) {
    $mm_todo_message = 'Task update deleted.';
} elseif ( MM_Todo_Helpers::request_int( 'dep_added', 'get' ) === 1 ) {
    $mm_todo_message = 'Dependency added.';
} elseif ( MM_Todo_Helpers::request_int( 'dep_removed', 'get' ) === 1 ) {
    $mm_todo_message = 'Dependency removed.';
}

$mm_todo_task                 = MM_Todo_Tasks::get( $mm_todo_task_id );
$mm_todo_project              = MM_Todo_Projects::get( (int) $mm_todo_task->project_id );
$mm_todo_updates              = MM_Todo_Task_Updates::get_by_task( $mm_todo_task_id );
$mm_todo_blockers             = MM_Todo_Dependencies::get_blockers( $mm_todo_task_id );
$mm_todo_all_tasks_in_project = MM_Todo_Tasks::get_all( (int) $mm_todo_task->project_id, [ 'include_archived' => true ] );
$mm_todo_note_types           = MM_Todo_Schema::get_note_types();
$mm_todo_task_statuses        = MM_Todo_Schema::get_task_statuses();
$mm_todo_priorities           = MM_Todo_Schema::get_priorities();
$mm_todo_task_types           = class_exists( 'MM_Todo_Task_Types' ) && method_exists( 'MM_Todo_Task_Types', 'get_all' )
    ? MM_Todo_Task_Types::get_all()
    : [];
$mm_todo_default_task_type    = class_exists( 'MM_Todo_Task_Types' ) && method_exists( 'MM_Todo_Task_Types', 'get_default' )
    ? MM_Todo_Task_Types::get_default()
    : null;

$mm_todo_task_lookup = [];
foreach ( $mm_todo_all_tasks_in_project as $mm_todo_project_task ) {
    $mm_todo_task_lookup[ (int) $mm_todo_project_task->id ] = $mm_todo_project_task;
}

$mm_todo_project_board_url = add_query_arg(
    [
        'page'       => 'mm-todo-projects',
        'project_id' => (int) $mm_todo_task->project_id,
    ],
    admin_url( 'admin.php' )
);

$mm_todo_status_class = 'status-' . sanitize_html_class( (string) $mm_todo_task->status );
?>
<div class="wrap mm-todo-task-detail-wrap">
    <div class="mm-todo-layout">
        <div class="mm-todo-main-column">
            <div class="mm-todo-card">
                <div class="mm-todo-header">
                    <div>
                        <div class="mm-todo-title-block">
                            <h1>Task Detail</h1>
                            <span class="mm-todo-status-pill <?php echo esc_attr( $mm_todo_status_class ); ?>">
                                <?php echo esc_html( MM_Todo_Formatters::status( $mm_todo_task->status ) ); ?>
                            </span>
                            <?php if ( ! empty( $mm_todo_task->is_pinned ) ) : ?>
                                <span class="mm-todo-status-pill mm-todo-status-pill--pinned">Pinned</span>
                            <?php endif; ?>
                            <span class="mm-todo-header-meta">
                                <span><strong>Created:</strong> <?php echo esc_html( MM_Todo_Formatters::datetime( $mm_todo_task->created_at ) ); ?></span>
                                <span class="mm-todo-header-meta-divider">•</span>
                                <span><strong>Last activity:</strong> <?php echo esc_html( MM_Todo_Formatters::datetime( $mm_todo_task->last_activity_at ) ); ?></span>
                            </span>
                        </div>
                        <p class="mm-todo-project-line"><strong>Project:</strong> <?php echo $mm_todo_project ? esc_html( $mm_todo_project->title ) : ''; ?></p>
                    </div>
                    <a href="<?php echo esc_url( $mm_todo_project_board_url ); ?>" class="button">Back to Project</a>
                </div>

                <?php if ( $mm_todo_message !== '' ) : ?>
                    <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $mm_todo_message ); ?></p></div>
                <?php endif; ?>

                <?php if ( $mm_todo_error !== '' ) : ?>
                    <div class="notice notice-error"><p><?php echo esc_html( $mm_todo_error ); ?></p></div>
                <?php endif; ?>

                <form method="post">
                    <?php wp_nonce_field( 'mm_todo_update_task', 'mm_todo_task_nonce' ); ?>
                    <input type="hidden" name="mm_todo_task_action" value="update_task">

                    <div class="mm-todo-field mm-todo-field--title">
                        <label for="mm-todo-task-title">Title</label>
                        <input type="text" name="title" id="mm-todo-task-title" value="<?php echo esc_attr( $mm_todo_task->title ); ?>" required>
                    </div>

                    <div class="mm-todo-meta-grid mm-todo-spacing-top-md">
                        <div class="mm-todo-field">
                            <label for="mm-todo-task-status">Status</label>
                            <select name="status" id="mm-todo-task-status">
                                <?php foreach ( $mm_todo_task_statuses as $mm_todo_status_option ) : ?>
                                    <option value="<?php echo esc_attr( $mm_todo_status_option ); ?>" <?php selected( $mm_todo_task->status, $mm_todo_status_option ); ?>>
                                        <?php echo esc_html( MM_Todo_Formatters::status( $mm_todo_status_option ) ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mm-todo-field">
                            <label for="mm-todo-task-priority">Priority</label>
                            <select name="priority" id="mm-todo-task-priority">
                                <?php foreach ( $mm_todo_priorities as $mm_todo_priority_option ) : ?>
                                    <option value="<?php echo esc_attr( $mm_todo_priority_option ); ?>" <?php selected( $mm_todo_task->priority, $mm_todo_priority_option ); ?>>
                                        <?php echo esc_html( MM_Todo_Formatters::priority( $mm_todo_priority_option ) ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mm-todo-field">
                            <label for="mm-todo-task-type-id">Task Type</label>
                            <select name="task_type_id" id="mm-todo-task-type-id">
                                <option value="">Select type</option>
                                <?php foreach ( $mm_todo_task_types as $mm_todo_task_type ) : ?>
                                    <option value="<?php echo (int) $mm_todo_task_type->id; ?>" <?php selected( (int) ( $mm_todo_task->task_type_id ? $mm_todo_task->task_type_id : ( $mm_todo_default_task_type ? $mm_todo_default_task_type->id : 0 ) ), (int) $mm_todo_task_type->id ); ?>>
                                        <?php echo esc_html( $mm_todo_task_type->label ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mm-todo-field">
                            <label for="mm-todo-task-date-due">Deadline</label>
                            <input type="date" name="date_due" id="mm-todo-task-date-due" value="<?php echo ! empty( $mm_todo_task->date_due ) ? esc_attr( $mm_todo_task->date_due ) : ''; ?>">
                        </div>

                        <div class="mm-todo-field mm-todo-field--wide">
                            <label for="mm-todo-short-description">Short Description</label>
                            <textarea name="short_description" id="mm-todo-short-description" rows="3"><?php echo esc_textarea( (string) $mm_todo_task->short_description ); ?></textarea>
                        </div>

                        <div class="mm-todo-field mm-todo-field--wide">
                            <label for="mm-todo-long-description">Long Description</label>
                            <textarea name="long_description" id="mm-todo-long-description" rows="8" class="mm-todo-textarea-large"><?php echo esc_textarea( (string) $mm_todo_task->long_description ); ?></textarea>
                        </div>
                    </div>

                    <div class="mm-todo-actions">
                        <button type="submit" class="button button-primary">Save Task</button>
                        <a href="<?php echo esc_url( $mm_todo_project_board_url ); ?>" class="button">Back to Project</a>
                    </div>
                </form>

                <form method="post" class="mm-todo-delete-task-form">
                    <?php wp_nonce_field( 'mm_todo_delete_task', 'mm_todo_task_nonce' ); ?>
                    <input type="hidden" name="mm_todo_task_action" value="delete_task">
                    <button type="submit" class="button-link-delete" onclick="return confirm('Delete this task and its updates? This cannot be undone.');">Delete task</button>
                </form>
            </div>
        </div>

        <div class="mm-todo-side-column">
            <div class="mm-todo-card">
                <h2 class="mm-todo-section-title">Add Update</h2>

                <form method="post">
                    <?php wp_nonce_field( 'mm_todo_add_update', 'mm_todo_update_nonce' ); ?>
                    <input type="hidden" name="mm_todo_task_update_action" value="add_update">

                    <div class="mm-todo-update-grid">
                        <div class="mm-todo-field">
                            <label for="mm-todo-note-type">Type</label>
                            <select name="note_type" id="mm-todo-note-type">
                                <?php foreach ( $mm_todo_note_types as $mm_todo_note_type_option ) : ?>
                                    <option value="<?php echo esc_attr( $mm_todo_note_type_option ); ?>"><?php echo esc_html( MM_Todo_Formatters::status( $mm_todo_note_type_option ) ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mm-todo-field">
                            <label for="mm-todo-update-title">Title</label>
                            <input type="text" name="title" id="mm-todo-update-title">
                        </div>

                        <div class="mm-todo-field mm-todo-field--wide">
                            <label for="mm-todo-update-content">Content</label>
                            <textarea name="content" id="mm-todo-update-content" rows="6" class="mm-todo-textarea-large" required></textarea>
                        </div>
                    </div>

                    <div class="mm-todo-actions">
                        <button type="submit" class="button button-primary">Add Update</button>
                    </div>
                </form>
            </div>

            <div class="mm-todo-card">
                <h2 class="mm-todo-section-title">Dependencies / Blockers</h2>
                <p>If you have tasks that rely on others being completed first, set the 'blocker' task here</p>

                <form method="post" class="mm-todo-inline-action mm-todo-spacing-bottom-md">
                    <?php wp_nonce_field( 'mm_todo_add_dependency', 'mm_todo_dependency_nonce' ); ?>
                    <input type="hidden" name="mm_todo_dependency_action" value="add_dependency">

                    <div class="mm-todo-field">
                        <label for="mm-todo-depends-on-task-id">Blocked By</label>
                        <select name="depends_on_task_id" id="mm-todo-depends-on-task-id">
                            <option value="">Select task</option>
                            <?php foreach ( $mm_todo_all_tasks_in_project as $mm_todo_project_task_option ) : ?>
                                <?php if ( (int) $mm_todo_project_task_option->id === $mm_todo_task_id ) { continue; } ?>
                                <option value="<?php echo (int) $mm_todo_project_task_option->id; ?>">
                                    <?php echo esc_html( $mm_todo_project_task_option->title ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="button button-primary">Add Blocker</button>
                    </div>
                </form>

                <?php if ( empty( $mm_todo_blockers ) ) : ?>
                    <p class="mm-todo-empty-state">No blockers linked yet.</p>
                <?php else : ?>
                    <table class="widefat striped mm-todo-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th style="width:95px;">Type</th>
                                <th style="width:120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $mm_todo_blockers as $mm_todo_blocker ) : ?>
                                <?php $mm_todo_blocked_by_task = isset( $mm_todo_task_lookup[ (int) $mm_todo_blocker->depends_on_task_id ] ) ? $mm_todo_task_lookup[ (int) $mm_todo_blocker->depends_on_task_id ] : null; ?>
                                <tr>
                                    <td><?php echo $mm_todo_blocked_by_task ? esc_html( $mm_todo_blocked_by_task->title ) : ''; ?></td>
                                    <td><?php echo esc_html( MM_Todo_Formatters::status( $mm_todo_blocker->dependency_type ) ); ?></td>
                                    <td>
                                        <form method="post" class="mm-todo-inline-form">
                                            <?php wp_nonce_field( 'mm_todo_remove_dependency', 'mm_todo_remove_dependency_nonce' ); ?>
                                            <input type="hidden" name="mm_todo_dependency_action" value="remove_dependency">
                                            <input type="hidden" name="depends_on_task_id" value="<?php echo (int) $mm_todo_blocker->depends_on_task_id; ?>">
                                            <button type="submit" class="button-link-delete" onclick="return confirm('Remove this blocker?');">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ( ! empty( $mm_todo_updates ) ) : ?>
        <div class="mm-todo-card mm-todo-card--timeline">
            <h2 class="mm-todo-section-title">Timeline</h2>
            <div class="mm-todo-timeline-list">
                <?php foreach ( $mm_todo_updates as $mm_todo_update ) : ?>
                    <div class="mm-todo-timeline-item">
                        <div class="mm-todo-timeline-top">
                            <span class="mm-todo-note-pill mm-todo-note-pill--<?php echo esc_attr( sanitize_html_class( (string) $mm_todo_update->note_type ) ); ?>">
                                <?php echo esc_html( MM_Todo_Formatters::status( $mm_todo_update->note_type ) ); ?>
                            </span>
                            <span class="mm-todo-timeline-date"><?php echo esc_html( MM_Todo_Formatters::datetime( $mm_todo_update->created_at ) ); ?></span>
                        </div>
                        <?php if ( ! empty( $mm_todo_update->title ) ) : ?>
                            <h3 class="mm-todo-timeline-title"><?php echo esc_html( $mm_todo_update->title ); ?></h3>
                        <?php endif; ?>
                        <div class="mm-todo-timeline-content"><?php echo wp_kses_post( wpautop( $mm_todo_update->content ) ); ?></div>

                        <div style="margin-top:8px;">
                            <form method="post" style="display:inline;">
                                <?php wp_nonce_field( 'mm_todo_delete_update', 'mm_todo_update_nonce' ); ?>
                                <input type="hidden" name="mm_todo_task_update_action" value="delete_update">
                                <input type="hidden" name="update_id" value="<?php echo (int) $mm_todo_update->id; ?>">
                                <button type="submit" class="button-link-delete" onclick="return confirm('Delete this update?');">Delete</button>
                            </form>

                            <details style="display:inline-block;margin-left:10px;">
                                <summary>Edit</summary>
                                <form method="post" style="margin-top:8px;">
                                    <?php wp_nonce_field( 'mm_todo_edit_update', 'mm_todo_update_nonce' ); ?>
                                    <input type="hidden" name="mm_todo_task_update_action" value="edit_update">
                                    <input type="hidden" name="update_id" value="<?php echo (int) $mm_todo_update->id; ?>">

                                    <input type="hidden" name="note_type" value="<?php echo esc_attr( $mm_todo_update->note_type ); ?>">
                                    <input type="text" name="title" value="<?php echo esc_attr( $mm_todo_update->title ); ?>" placeholder="Title" style="width:100%;margin-bottom:5px;">
                                    <textarea name="content" rows="4" style="width:100%;"><?php echo esc_textarea( $mm_todo_update->content ); ?></textarea>

                                    <button type="submit" class="button button-small button-primary" style="margin-top:5px;">Save</button>
                                </form>
                            </details>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php
    if ( function_exists( 'mm_todo_render_footer' ) ) {
        mm_todo_render_footer();
    }
    ?>
</div>
