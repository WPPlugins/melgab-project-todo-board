<?php
/**
 * Project Melgab Project ToDo Board - Task Types Admin View
 *
 * @package melgabProjectTodoBoard
 * @version 1.0.3
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! MM_Todo_Capabilities::current_user_can_access() ) {
    wp_die( 'Access denied.' );
}

global $wpdb;

$mm_todo_table = MM_Todo_Schema::get_table( 'task_types' );

$mm_todo_message = '';
$mm_todo_error   = '';

$mm_todo_icon_options = [
    'dashicons-category'        => 'General',
    'dashicons-star-filled'     => 'Pinned / Important',
    'dashicons-update'          => 'Updates',
    'dashicons-admin-tools'     => 'Improvements / Maintenance',
    'dashicons-admin-generic'   => 'Functionality',
    'dashicons-art'             => 'Styling / Design',
    'dashicons-lightbulb'       => 'Ideas',
    'dashicons-warning'         => 'Bug / Issue',
    'dashicons-clipboard'       => 'Admin / Notes',
    'dashicons-hammer'          => 'Build / Dev',
    'dashicons-yes-alt'         => 'Complete / Approved',
    'dashicons-clock'           => 'Waiting / Time',
    'dashicons-editor-help'     => 'Help / Question',
    'dashicons-admin-site-alt3' => 'Website / Project',
    'dashicons-admin-post'      => 'Pin',
];

$mm_todo_task_type_action  = MM_Todo_Helpers::request_key( 'mm_todo_task_type_action', 'post' );
$mm_todo_edit_task_type_id = MM_Todo_Helpers::request_int( 'edit_task_type_id', 'get' );
$mm_todo_edit_task_type    = $mm_todo_edit_task_type_id > 0 ? MM_Todo_Task_Types::get( $mm_todo_edit_task_type_id ) : null;

if ( $mm_todo_task_type_action === 'add_task_type' ) {
    check_admin_referer( 'mm_todo_add_task_type', 'mm_todo_task_type_nonce' );

    $mm_todo_label       = MM_Todo_Helpers::request_text( 'label', 'post' );
    $mm_todo_icon        = MM_Todo_Helpers::request_text( 'icon', 'post', 'dashicons-category' );
    $mm_todo_icon_colour = MM_Todo_Helpers::request_hex_colour( 'icon_colour', 'post', '#6b7280' );
    $mm_todo_sort_order  = MM_Todo_Helpers::request_int( 'sort_order', 'post' );

    if ( $mm_todo_label === '' ) {
        $mm_todo_error = 'Task type label is required.';
    } else {
        $mm_todo_slug = sanitize_title( $mm_todo_label );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $mm_todo_exists = (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM %i WHERE slug = %s',
                $mm_todo_table,
                $mm_todo_slug
            )
        );

        if ( $mm_todo_exists > 0 ) {
            $mm_todo_error = 'A task type with that label already exists.';
        } else {
            $mm_todo_new_id = MM_Todo_Task_Types::create(
                [
                    'label'       => $mm_todo_label,
                    'icon'        => $mm_todo_icon,
                    'icon_colour' => $mm_todo_icon_colour ? $mm_todo_icon_colour : '#6b7280',
                    'sort_order'  => $mm_todo_sort_order,
                ]
            );

            if ( $mm_todo_new_id ) {
                wp_safe_redirect(
                    add_query_arg(
                        [
                            'page'  => 'mm-todo-task-types',
                            'added' => 1,
                        ],
                        admin_url( 'admin.php' )
                    )
                );
                exit;
            }

            $mm_todo_error = 'Task type could not be added.';
        }
    }
}

if ( $mm_todo_task_type_action === 'update_task_type' ) {
    check_admin_referer( 'mm_todo_update_task_type', 'mm_todo_task_type_nonce' );

    $mm_todo_task_type_id = MM_Todo_Helpers::request_int( 'task_type_id', 'post' );
    $mm_todo_label        = MM_Todo_Helpers::request_text( 'label', 'post' );
    $mm_todo_icon         = MM_Todo_Helpers::request_text( 'icon', 'post', 'dashicons-category' );
    $mm_todo_icon_colour  = MM_Todo_Helpers::request_hex_colour( 'icon_colour', 'post', '#6b7280' );
    $mm_todo_sort_order   = MM_Todo_Helpers::request_int( 'sort_order', 'post' );

    $mm_todo_existing = $mm_todo_task_type_id > 0 ? MM_Todo_Task_Types::get( $mm_todo_task_type_id ) : null;

    if ( ! $mm_todo_existing ) {
        $mm_todo_error = 'Invalid task type selected.';
    } elseif ( $mm_todo_label === '' ) {
        $mm_todo_error             = 'Task type label is required.';
        $mm_todo_edit_task_type_id = $mm_todo_task_type_id;
        $mm_todo_edit_task_type    = $mm_todo_existing;
    } else {
        $mm_todo_slug = sanitize_title( $mm_todo_label );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $mm_todo_exists = (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM %i WHERE slug = %s AND id != %d',
                $mm_todo_table,
                $mm_todo_slug,
                $mm_todo_task_type_id
            )
        );

        if ( $mm_todo_exists > 0 ) {
            $mm_todo_error             = 'A task type with that label already exists.';
            $mm_todo_edit_task_type_id = $mm_todo_task_type_id;
            $mm_todo_edit_task_type    = $mm_todo_existing;
        } else {
            MM_Todo_Task_Types::update(
                $mm_todo_task_type_id,
                [
                    'label'       => $mm_todo_label,
                    'icon'        => $mm_todo_icon,
                    'icon_colour' => $mm_todo_icon_colour ? $mm_todo_icon_colour : '#6b7280',
                    'sort_order'  => $mm_todo_sort_order,
                ]
            );

            wp_safe_redirect(
                add_query_arg(
                    [
                        'page'    => 'mm-todo-task-types',
                        'updated' => 1,
                    ],
                    admin_url( 'admin.php' )
                )
            );
            exit;
        }
    }
}

if ( $mm_todo_task_type_action === 'set_default_task_type' ) {
    check_admin_referer( 'mm_todo_set_default_task_type', 'mm_todo_task_type_nonce' );

    $mm_todo_task_type_id = MM_Todo_Helpers::request_int( 'task_type_id', 'post' );
    $mm_todo_existing     = $mm_todo_task_type_id > 0 ? MM_Todo_Task_Types::get( $mm_todo_task_type_id ) : null;

    if ( ! $mm_todo_existing ) {
        $mm_todo_error = 'Invalid task type selected.';
    } elseif ( (int) $mm_todo_existing->is_active !== 1 ) {
        $mm_todo_error = 'Only active task types can be set as the default.';
    } else {
        MM_Todo_Task_Types::set_default( $mm_todo_task_type_id );

        wp_safe_redirect(
            add_query_arg(
                [
                    'page'        => 'mm-todo-task-types',
                    'default_set' => 1,
                ],
                admin_url( 'admin.php' )
            )
        );
        exit;
    }
}

if ( $mm_todo_task_type_action === 'toggle_task_type_active' ) {
    check_admin_referer( 'mm_todo_toggle_task_type_active', 'mm_todo_task_type_nonce' );

    $mm_todo_task_type_id = MM_Todo_Helpers::request_int( 'task_type_id', 'post' );
    $mm_todo_existing     = $mm_todo_task_type_id > 0 ? MM_Todo_Task_Types::get( $mm_todo_task_type_id ) : null;

    if ( ! $mm_todo_existing ) {
        $mm_todo_error = 'Invalid task type selected.';
    } elseif ( (string) $mm_todo_existing->slug === 'pinned' ) {
        $mm_todo_error = 'Pinned must stay active, but you can still edit its icon and colour.';
    } else {
        $mm_todo_new_state = ( (int) $mm_todo_existing->is_active === 1 ) ? 0 : 1;
        MM_Todo_Task_Types::set_active_state( $mm_todo_task_type_id, $mm_todo_new_state );

        wp_safe_redirect(
            add_query_arg(
                [
                    'page'    => 'mm-todo-task-types',
                    'toggled' => 1,
                ],
                admin_url( 'admin.php' )
            )
        );
        exit;
    }
}

if ( MM_Todo_Helpers::request_int( 'added', 'get' ) === 1 ) {
    $mm_todo_message = 'Task type added.';
} elseif ( MM_Todo_Helpers::request_int( 'updated', 'get' ) === 1 ) {
    $mm_todo_message = 'Task type updated.';
} elseif ( MM_Todo_Helpers::request_int( 'toggled', 'get' ) === 1 ) {
    $mm_todo_message = 'Task type status updated.';
} elseif ( MM_Todo_Helpers::request_int( 'default_set', 'get' ) === 1 ) {
    $mm_todo_message = 'Default task type updated.';
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$mm_todo_task_types = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT *
         FROM %i
         ORDER BY (slug = 'pinned') DESC, sort_order ASC, label ASC",
        $mm_todo_table
    )
);

$mm_todo_current_icon        = $mm_todo_edit_task_type && ! empty( $mm_todo_edit_task_type->icon ) ? $mm_todo_edit_task_type->icon : 'dashicons-category';
$mm_todo_current_icon_colour = $mm_todo_edit_task_type && ! empty( $mm_todo_edit_task_type->icon_colour ) ? $mm_todo_edit_task_type->icon_colour : '#6b7280';
$mm_todo_current_sort_order  = $mm_todo_edit_task_type ? (int) $mm_todo_edit_task_type->sort_order : 0;
?>
<div class="wrap">
    <h1>Task Types</h1>

    <?php if ( $mm_todo_message !== '' ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $mm_todo_message ); ?></p></div>
    <?php endif; ?>

    <?php if ( $mm_todo_error !== '' ) : ?>
        <div class="notice notice-error"><p><?php echo esc_html( $mm_todo_error ); ?></p></div>
    <?php endif; ?>

    <div class="mm-todo-task-type-card">
        <h2 style="margin-top:0;"><?php echo $mm_todo_edit_task_type ? 'Edit Task Type' : 'Add Task Type'; ?></h2>

        <form method="post">
            <?php if ( $mm_todo_edit_task_type ) : ?>
                <?php wp_nonce_field( 'mm_todo_update_task_type', 'mm_todo_task_type_nonce' ); ?>
                <input type="hidden" name="mm_todo_task_type_action" value="update_task_type">
                <input type="hidden" name="task_type_id" value="<?php echo (int) $mm_todo_edit_task_type->id; ?>">
            <?php else : ?>
                <?php wp_nonce_field( 'mm_todo_add_task_type', 'mm_todo_task_type_nonce' ); ?>
                <input type="hidden" name="mm_todo_task_type_action" value="add_task_type">
            <?php endif; ?>

            <input type="hidden" name="icon" id="mm-todo-task-type-icon" value="<?php echo esc_attr( $mm_todo_current_icon ); ?>">
            <input type="hidden" name="sort_order" value="<?php echo (int) $mm_todo_current_sort_order; ?>">

            <div class="mm-todo-task-type-grid">
                <div class="mm-todo-task-type-field">
                    <label for="mm-todo-task-type-label">Label</label>
                    <input type="text" name="label" id="mm-todo-task-type-label" value="<?php echo $mm_todo_edit_task_type ? esc_attr( $mm_todo_edit_task_type->label ) : ''; ?>" required>
                </div>

                <div class="mm-todo-task-type-field">
                    <label for="mm-todo-task-type-icon-colour">Colour</label>
                    <input type="color" name="icon_colour" id="mm-todo-task-type-icon-colour" value="<?php echo esc_attr( $mm_todo_current_icon_colour ); ?>">
                </div>

                <div class="mm-todo-task-type-actions">
                    <button type="submit" class="button button-primary"><?php echo $mm_todo_edit_task_type ? 'Save Changes' : 'Add Task Type'; ?></button>
                    <?php if ( $mm_todo_edit_task_type ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( [ 'page' => 'mm-todo-task-types' ], admin_url( 'admin.php' ) ) ); ?>" class="button">Cancel</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mm-todo-task-type-field" style="margin-top:14px;">
                <label>Icon</label>

                <div class="mm-todo-icon-picker-grid" id="mm-todo-icon-picker-grid">
                    <?php foreach ( $mm_todo_icon_options as $mm_todo_icon_class => $mm_todo_icon_label ) : ?>
                        <button
                            type="button"
                            class="mm-todo-icon-picker-button<?php echo $mm_todo_current_icon === $mm_todo_icon_class ? ' is-selected' : ''; ?>"
                            data-icon="<?php echo esc_attr( $mm_todo_icon_class ); ?>"
                            title="<?php echo esc_attr( $mm_todo_icon_label ); ?>"
                            aria-label="<?php echo esc_attr( $mm_todo_icon_label ); ?>"
                        >
                            <span class="dashicons <?php echo esc_attr( $mm_todo_icon_class ); ?>"></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <p class="mm-todo-task-type-note">
                <?php if ( $mm_todo_edit_task_type && (string) $mm_todo_edit_task_type->slug === 'pinned' ) : ?>
                    Pinned must stay active, but its icon, colour and label can still be changed.
                <?php else : ?>
                    Choose the label, icon and colour used across the task views.
                <?php endif; ?>
            </p>
        </form>
    </div>

    <div class="mm-todo-task-type-card" style="max-width:1200px;">
        <h2 style="margin-top:0;">Existing Task Types</h2>

        <?php if ( empty( $mm_todo_task_types ) ) : ?>
            <p>No task types found yet.</p>
        <?php else : ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th style="width:110px;">Icon</th>
                        <th>Label</th>
                        <th style="width:320px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $mm_todo_task_types as $mm_todo_task_type ) : ?>
                        <?php
                        $mm_todo_is_pinned = ( (string) $mm_todo_task_type->slug === 'pinned' );
                        $mm_todo_is_active = ( (int) $mm_todo_task_type->is_active === 1 );
                        $mm_todo_edit_url  = add_query_arg(
                            [
                                'page'              => 'mm-todo-task-types',
                                'edit_task_type_id' => (int) $mm_todo_task_type->id,
                            ],
                            admin_url( 'admin.php' )
                        );
                        ?>
                        <tr>
                            <td>
                                <div class="mm-todo-icon-cell">
                                    <span class="mm-todo-icon-picker-preview" style="background:<?php echo esc_attr( ! empty( $mm_todo_task_type->icon_colour ) ? $mm_todo_task_type->icon_colour : '#6b7280' ); ?>;">
                                        <span class="dashicons <?php echo esc_attr( ! empty( $mm_todo_task_type->icon ) ? $mm_todo_task_type->icon : 'dashicons-category' ); ?>" style="font-size:16px;line-height:1;width:16px;height:16px;"></span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <?php echo esc_html( $mm_todo_task_type->label ); ?>
                                <?php if ( (int) $mm_todo_task_type->is_default === 1 ) : ?>
                                    <span style="display:inline-block;margin-left:8px;padding:3px 8px;border-radius:999px;background:#e7f5ea;color:#216e39;font-size:12px;font-weight:600;">Default</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="mm-todo-task-type-toggle mm-todo-task-type-actions-row">
                                    <form method="post" style="margin:0;">
                                        <?php wp_nonce_field( 'mm_todo_toggle_task_type_active', 'mm_todo_task_type_nonce' ); ?>
                                        <input type="hidden" name="mm_todo_task_type_action" value="toggle_task_type_active">
                                        <input type="hidden" name="task_type_id" value="<?php echo (int) $mm_todo_task_type->id; ?>">
                                        <?php if ( ! $mm_todo_is_pinned ) : ?>
                                            <button type="submit" class="button mm-todo-toggle-button <?php echo $mm_todo_is_active ? 'is-active' : 'is-inactive'; ?>">
                                                <?php echo $mm_todo_is_active ? 'Active' : 'Inactive'; ?>
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <?php if ( ! $mm_todo_is_pinned ) : ?>
                                        <form method="post" style="margin:0;">
                                            <?php wp_nonce_field( 'mm_todo_set_default_task_type', 'mm_todo_task_type_nonce' ); ?>
                                            <input type="hidden" name="mm_todo_task_type_action" value="set_default_task_type">
                                            <input type="hidden" name="task_type_id" value="<?php echo (int) $mm_todo_task_type->id; ?>">
                                            <button type="<?php echo ( (int) $mm_todo_task_type->is_default === 1 ) ? 'button' : 'submit'; ?>" class="button mm-todo-secondary-action<?php echo ( (int) $mm_todo_task_type->is_default === 1 ) ? ' is-default' : ''; ?>" <?php disabled( (int) $mm_todo_task_type->is_default, 1 ); ?>>Set default</button>
                                        </form>
                                    <?php endif; ?>

                                    <a href="<?php echo esc_url( $mm_todo_edit_url ); ?>" class="button button-primary mm-todo-edit-action">Edit</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
	<?php
	if (function_exists('mm_todo_render_footer')) {
    mm_todo_render_footer();
}
	
	?>
</div>