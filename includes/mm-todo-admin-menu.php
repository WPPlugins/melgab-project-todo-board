<?php
/**
 * Project Melgab Project ToDo Board - Menu
 *
 * @package melgabProjectTodoBoard
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('MM_Todo_Admin_Menu')) {

    class MM_Todo_Admin_Menu
    {
        /**
         * Page content prepared before WordPress starts sending the admin page.
         *
         * @var string|null
         */
        protected static $prepared_view = null;

        public static function init()
        {
            add_action('admin_menu', [__CLASS__, 'register_menu']);
            add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
            add_action('admin_init', [__CLASS__, 'handle_export_request']);
            add_action('wp_ajax_mm_todo_sort_projects', [__CLASS__, 'handle_sort_projects']);
            add_filter('parent_file', [__CLASS__, 'highlight_menu_parent']);
            add_filter('submenu_file', [__CLASS__, 'highlight_submenu']);
        }

        public static function register_menu()
        {
            if (!MM_Todo_Capabilities::current_user_can_access()) {
                return;
            }

            $dashboard_hook = add_menu_page(
                'My ToDo List',
                'My ToDo List',
                MM_Todo_Capabilities::capability(),
                'mm-todo-dashboard',
                [__CLASS__, 'render_dashboard'],
                'dashicons-clipboard',
                33
            );

            $add_project_hook = add_submenu_page(
                'mm-todo-dashboard',
                'Add Project',
                'Add Project',
                MM_Todo_Capabilities::capability(),
                'mm-todo-add-project',
                [__CLASS__, 'render_dashboard']
            );

            $projects_hook = add_submenu_page(
                'mm-todo-dashboard',
                'Projects',
                'Projects',
                MM_Todo_Capabilities::capability(),
                'mm-todo-projects',
                [__CLASS__, 'render_view']
            );

            $tasks_hook = add_submenu_page(
                'mm-todo-dashboard',
                'Tasks',
                'Tasks',
                MM_Todo_Capabilities::capability(),
                'mm-todo-tasks',
                [__CLASS__, 'render_view']
            );

            $task_types_hook = add_submenu_page(
                'mm-todo-dashboard',
                'Task Types',
                'Task Types',
                MM_Todo_Capabilities::capability(),
                'mm-todo-task-types',
                [__CLASS__, 'render_view']
            );

            $task_detail_hook = add_submenu_page(
                '',
                'Task Detail',
                'Task Detail',
                MM_Todo_Capabilities::capability(),
                'mm-todo-task-detail',
                [__CLASS__, 'render_view']
            );

            add_submenu_page(
                'mm-todo-dashboard',
                'Settings',
                'Settings',
                'manage_options',
                'mm-todo-settings',
                ['MM_Todo_Settings', 'render']
            );

            // Forms redirect or answer with JSON, so they have to run before any page output.
            add_action('load-' . $dashboard_hook, [__CLASS__, 'handle_dashboard_actions']);
            add_action('load-' . $add_project_hook, [__CLASS__, 'handle_dashboard_actions']);

            $views = [
                $projects_hook    => 'projects-list.php',
                $tasks_hook       => 'tasks-list.php',
                $task_types_hook  => 'task-types-list.php',
                $task_detail_hook => 'task-detail.php',
            ];

            foreach ($views as $hook => $view) {
                add_action(
                    'load-' . $hook,
                    static function () use ($view) {
                        global $title;

                        // WordPress has no title for a page that is not in the menu.
                        if ($title === null) {
                            // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
                            $title = 'Task Detail';
                        }

                        self::prepare_view($view);
                    }
                );
            }
        }

        /**
         * Run a view early and keep its HTML until WordPress is ready to print it.
         *
         * @param string $view View file name.
         * @return void
         */
        protected static function prepare_view($view)
        {
            ob_start();
            include MM_TODO_CORE_DIR . 'admin/views/' . $view;
            self::$prepared_view = ob_get_clean();
        }

        /**
         * Print the prepared page.
         *
         * @return void
         */
        public static function render_view()
        {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each view escapes its own output.
            echo (string) self::$prepared_view;
        }

        public static function highlight_menu_parent($parent_file)
        {
            $page = MM_Todo_Helpers::request_key('page', 'get');

            if ($page === 'mm-todo-task-detail') {
                return 'mm-todo-dashboard';
            }

            return $parent_file;
        }

        public static function highlight_submenu($submenu_file)
        {
            $page = MM_Todo_Helpers::request_key('page', 'get');

            if ($page === 'mm-todo-task-detail') {
                return 'mm-todo-tasks';
            }

            return $submenu_file;
        }

        public static function render_dashboard()
        {
            if (!current_user_can(MM_Todo_Capabilities::capability())) {
                wp_die(esc_html__('You do not have permission to access this page.', 'melgab-project-todo-board'));
            }

            global $wpdb;

            $projects_table = $wpdb->prefix . 'mm_todo_projects';
            $tasks_table    = $wpdb->prefix . 'mm_todo_tasks';

            $project_counts = [
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                'active'   => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE status = %s', $projects_table, 'active')),
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                'on_hold'  => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE status = %s', $projects_table, 'on_hold')),
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                'closed'   => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE status = %s', $projects_table, 'closed')),
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                'archived' => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE status = %s', $projects_table, 'archived')),
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                'total'    => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', $projects_table)),
            ];

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $projects = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        p.id,
                        p.title,
                        p.project_code,
                        p.description,
                        p.status,
                        p.date_started,
                        p.date_closed,
                        p.sort_order,
                        COUNT(t.id) AS total_tasks,
                        SUM(CASE WHEN t.status NOT IN ('done', 'closed', 'cancelled', 'archived') THEN 1 ELSE 0 END) AS open_tasks
                    FROM %i p
                    LEFT JOIN %i t
                        ON t.project_id = p.id
                    GROUP BY p.id
                    ORDER BY
                        p.sort_order ASC,
                        p.title ASC",
                    $projects_table,
                    $tasks_table
                )
            );

            $dashboard_url = admin_url('admin.php?page=mm-todo-dashboard');
            $projects_url  = admin_url('admin.php?page=mm-todo-projects');

            $mm_todo_active_projects   = [];
            $mm_todo_archived_projects = [];

            foreach ($projects as $project) {
                if (isset($project->status) && $project->status === 'archived') {
                    $mm_todo_archived_projects[] = $project;
                } else {
                    $mm_todo_active_projects[] = $project;
                }
            }

            ?>
            <div class="wrap mm-todo-dashboard-wrap">
                <h1>Melgab Project ToDo Board</h1>
                <p class="mm-todo-intro">A cleaner home for projects, progress and quick capture.</p>

                <?php
                $mm_todo_msg = MM_Todo_Helpers::request_key('mm_todo_msg', 'get');
                if ($mm_todo_msg === 'project_added') :
                    ?>
                    <div class="notice notice-success is-dismissible">
                        <p>Project added.</p>
                    </div>
                <?php elseif ($mm_todo_msg === 'project_restored') : ?>
                    <div class="notice notice-success is-dismissible">
                        <p>Project restored.</p>
                    </div>
                <?php endif; ?>

                <div class="mm-todo-stats">
                    <div class="mm-todo-stat mm-todo-stat--active">
                        <span class="mm-todo-stat-number"><?php echo esc_html($project_counts['active']); ?></span>
                        <span class="mm-todo-stat-label">Active</span>
                    </div>
                    <div class="mm-todo-stat mm-todo-stat--hold">
                        <span class="mm-todo-stat-number"><?php echo esc_html($project_counts['on_hold']); ?></span>
                        <span class="mm-todo-stat-label">On hold</span>
                    </div>
                    <div class="mm-todo-stat mm-todo-stat--closed">
                        <span class="mm-todo-stat-number"><?php echo esc_html($project_counts['closed']); ?></span>
                        <span class="mm-todo-stat-label">Closed</span>
                    </div>
                    <div class="mm-todo-stat mm-todo-stat--archived">
                        <span class="mm-todo-stat-number"><?php echo esc_html($project_counts['archived']); ?></span>
                        <span class="mm-todo-stat-label">Archived</span>
                    </div>
                    <div class="mm-todo-stat mm-todo-stat--total">
                        <span class="mm-todo-stat-number"><?php echo esc_html($project_counts['total']); ?></span>
                        <span class="mm-todo-stat-label">Total</span>
                    </div>
                </div>

                <div class="mm-todo-dashboard-grid">
                    <div class="mm-todo-dashboard-column">
                        <div class="mm-todo-card mm-todo-card--accent">
                            <div class="mm-todo-card-head">
                                <h2>Add Project</h2>
                                <span class="mm-todo-kicker">Quick start</span>
                            </div>

                            <form method="post" action="<?php echo esc_url($dashboard_url); ?>">
                                <?php wp_nonce_field('mm_todo_add_project_action', 'mm_todo_add_project_nonce'); ?>
                                <input type="hidden" name="mm_todo_action" value="add_project">

                                <div class="mm-todo-field">
                                    <label for="mm_todo_project_title">Project title</label>
                                    <input type="text" id="mm_todo_project_title" name="project_title" class="regular-text" required>
                                </div>
                                <div class="mm-todo-field">
                                    <label for="mm_todo_project_status">Status</label>
                                    <select id="mm_todo_project_status" name="project_status">
                                        <option value="active" selected>Active</option>
                                        <option value="on_hold">On hold</option>
                                        <option value="closed">Closed</option>
                                        <option value="archived">Archived</option>
                                    </select>
                                </div>

                                <div class="mm-todo-field">
                                    <label for="mm_todo_project_description">Description</label>
                                    <textarea id="mm_todo_project_description" name="project_description"></textarea>
                                </div>

                                <p class="mm-todo-form-actions">
                                    <button type="submit" class="button button-primary">Add Project</button>
                                </p>
                            </form>
                        </div>

                        <?php if (!empty($mm_todo_archived_projects)) : ?>
                            <div class="mm-todo-card">
                                <div class="mm-todo-card-head">
                                    <h2>Archived Projects</h2>
                                    <span class="mm-todo-kicker">Hidden from board</span>
                                </div>

                                <div class="mm-todo-export-list">
                                    <?php foreach ($mm_todo_archived_projects as $project) : ?>
                                        <div style="padding:12px 0;border-top:1px solid #eef2f7;">
                                            <div class="mm-todo-project-title"><?php echo esc_html(!empty($project->title) ? $project->title : 'Untitled project'); ?></div>
                                            <?php if (!empty($project->description)) : ?>
                                                <div class="mm-todo-project-desc" style="margin:4px 0 10px;"><?php echo esc_html(wp_trim_words($project->description, 20, '…')); ?></div>
                                            <?php endif; ?>

                                            <form method="post" action="<?php echo esc_url($dashboard_url); ?>">
                                                <?php wp_nonce_field('mm_todo_restore_project_action', 'mm_todo_restore_project_nonce'); ?>
                                                <input type="hidden" name="mm_todo_action" value="restore_project">
                                                <input type="hidden" name="project_id" value="<?php echo (int) $project->id; ?>">
                                                <button type="submit" class="button">Restore</button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mm-todo-card">
                        <div class="mm-todo-card-head">
                            <div>
                                <h2>Project overview</h2>
                                <p style="margin:6px 0 0;color:#6b7280;">Drag rows to reorder how projects appear across the plugin.</p>
                            </div>
                            <a class="button" href="<?php echo esc_url($projects_url); ?>">Go to Projects Board</a>
                        </div>

                        <?php if (empty($mm_todo_active_projects)) : ?>
                            <p>No active or on-hold projects found yet.</p>
                        <?php else : ?>
                            <div class="mm-todo-table-wrap">
                                <table class="widefat striped mm-todo-project-table">
                                    <thead>
                                        <tr>
                                            <th style="width:42px;"></th>
                                            <th>Project</th>
                                            <th>Status</th>
                                            <th>Total tasks</th>
                                            <th>Open tasks</th>
                                            <th>Board</th>
                                        </tr>
                                    </thead>
                                    <tbody id="mm-todo-sortable-projects">
                                        <?php foreach ($mm_todo_active_projects as $project) : ?>
                                            <?php
                                            $board_link = add_query_arg(
                                                [
                                                    'page'       => 'mm-todo-projects',
                                                    'project_id' => (int) $project->id,
                                                ],
                                                admin_url('admin.php')
                                            );
                                            ?>
                                            <tr data-project-id="<?php echo (int) $project->id; ?>">
                                                <td class="mm-todo-project-drag-handle" title="Drag to reorder" aria-label="Drag to reorder" style="cursor:move;text-align:center;color:#9ca3af;font-size:18px;">⋮⋮</td>
                                                <td>
                                                    <div class="mm-todo-project-title"><?php echo esc_html(!empty($project->title) ? $project->title : 'Untitled project'); ?></div>
                                                    <?php if (!empty($project->description)) : ?>
                                                        <div class="mm-todo-project-desc"><?php echo esc_html(wp_trim_words($project->description, 18, '…')); ?></div>
                                                    <?php endif; ?>
                                                </td>

                                                <td>
                                                    <span class="mm-todo-pill status-<?php echo esc_attr($project->status); ?>">
                                                        <?php echo esc_html(ucwords(str_replace('_', ' ', $project->status))); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo esc_html((int) $project->total_tasks); ?></td>
                                                <td><?php echo esc_html((int) $project->open_tasks); ?></td>
                                                <td><a class="button button-secondary" href="<?php echo esc_url($board_link); ?>">Open Board</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <script>
                            jQuery(function($) {
                                var $tbody = $('#mm-todo-sortable-projects');

                                if (!$tbody.length || typeof $tbody.sortable !== 'function') {
                                    return;
                                }

                                $tbody.sortable({
                                    items: '> tr',
                                    axis: 'y',
                                    handle: '.mm-todo-project-drag-handle',
                                    helper: function(event, ui) {
                                        ui.children().each(function() {
                                            $(this).width($(this).width());
                                        });
                                        return ui;
                                    },
                                    update: function() {
                                        var order = [];

                                        $tbody.find('tr').each(function(index) {
                                            order.push({
                                                id: parseInt($(this).data('project-id'), 10) || 0,
                                                sort: index + 1
                                            });
                                        });

                                        $.post(ajaxurl, {
                                            action: 'mm_todo_sort_projects',
                                            nonce: '<?php echo esc_js(wp_create_nonce('mm_todo_sort_projects')); ?>',
                                            order: order
                                        });
                                    }
                                });
                            });
                            </script>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
        }

        public static function handle_dashboard_actions()
        {
            $request_method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';

            if ($request_method !== 'POST') {
                return;
            }

            $todo_action = MM_Todo_Helpers::request_key('mm_todo_action', 'post');

            if ($todo_action === 'add_project') {
                if (!isset($_POST['mm_todo_add_project_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mm_todo_add_project_nonce'])), 'mm_todo_add_project_action')) {
                    wp_die(esc_html__('Security check failed.', 'melgab-project-todo-board'));
                }

                if (!current_user_can(MM_Todo_Capabilities::capability())) {
                    wp_die(esc_html__('You do not have permission to perform this action.', 'melgab-project-todo-board'));
                }

                global $wpdb;

                $projects_table = $wpdb->prefix . 'mm_todo_projects';
                $now            = current_time('mysql');
                $current_user   = get_current_user_id();

                $title       = MM_Todo_Helpers::request_text('project_title', 'post');
                $code        = strtoupper(wp_generate_password(6, false, false));
                $base_code   = preg_replace('/[^A-Z0-9]/', '', $code);
                $suffix_code = 2;

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                while ((int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE project_code = %s', $projects_table, $code)) > 0) {
                    $code = substr($base_code, 0, 4) . $suffix_code;
                    $suffix_code++;
                }

                $status      = MM_Todo_Helpers::request_key('project_status', 'post', 'active');
                $description = MM_Todo_Helpers::request_textarea('project_description', 'post');

                $allowed_statuses = ['active', 'on_hold', 'closed', 'archived'];

                if ($title === '') {
                    wp_die(esc_html__('Project title is required.', 'melgab-project-todo-board'));
                }

                if (!in_array($status, $allowed_statuses, true)) {
                    $status = 'active';
                }

                $slug      = sanitize_title($title);
                $base_slug = $slug;
                $suffix    = 2;

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                while ((int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE slug = %s', $projects_table, $slug)) > 0) {
                    $slug = $base_slug . '-' . $suffix;
                    $suffix++;
                }

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
                $wpdb->insert(
                    $projects_table,
                    [
                        'title'                 => $title,
                        'slug'                  => $slug,
                        'description'           => $description,
                        'project_code'          => $code,
                        'status'                => $status,
                        'date_started'          => ($status === 'active') ? current_time('Y-m-d') : null,
                        'date_closed'           => in_array($status, ['closed', 'archived'], true) ? current_time('Y-m-d') : null,
                        'owner_wp_user_id'      => $current_user,
                        'created_by_wp_user_id' => $current_user,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                        'sort_order'            => 0,
                    ],
                    [
                        '%s',
                        '%s',
                        '%s',
                        '%s',
                        '%s',
                        '%s',
                        '%s',
                        '%d',
                        '%d',
                        '%s',
                        '%s',
                        '%d',
                    ]
                );

                wp_safe_redirect(
                    add_query_arg(
                        [
                            'page'        => 'mm-todo-dashboard',
                            'mm_todo_msg' => 'project_added',
                        ],
                        admin_url('admin.php')
                    )
                );
                exit;
            }

            if ($todo_action === 'restore_project') {
                if (!isset($_POST['mm_todo_restore_project_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mm_todo_restore_project_nonce'])), 'mm_todo_restore_project_action')) {
                    wp_die(esc_html__('Security check failed.', 'melgab-project-todo-board'));
                }

                if (!current_user_can(MM_Todo_Capabilities::capability())) {
                    wp_die(esc_html__('You do not have permission to perform this action.', 'melgab-project-todo-board'));
                }

                $project_id = MM_Todo_Helpers::request_int('project_id', 'post');

                if ($project_id <= 0) {
                    wp_die(esc_html__('Invalid project selected.', 'melgab-project-todo-board'));
                }

                MM_Todo_Projects::update(
                    $project_id,
                    [
                        'status' => 'active',
                    ]
                );

                wp_safe_redirect(
                    add_query_arg(
                        [
                            'page'        => 'mm-todo-dashboard',
                            'mm_todo_msg' => 'project_restored',
                        ],
                        admin_url('admin.php')
                    )
                );
                exit;
            }
        }

        public static function handle_export_request()
        {
            if (!is_admin()) {
                return;
            }

            if (MM_Todo_Helpers::request_key('page', 'get') !== 'mm-todo-dashboard') {
                return;
            }

            if (MM_Todo_Helpers::request_key('mm_todo_export', 'get') === '') {
                return;
            }

            if (!current_user_can(MM_Todo_Capabilities::capability())) {
                wp_die(esc_html__('You do not have permission to export this data.', 'melgab-project-todo-board'));
            }

            $export_type = MM_Todo_Helpers::request_key('mm_todo_export', 'get');
            $allowed     = ['projects', 'tasks', 'task_updates'];

            if (!in_array($export_type, $allowed, true)) {
                wp_die(esc_html__('Invalid export type.', 'melgab-project-todo-board'));
            }

            check_admin_referer('mm_todo_export_' . $export_type);

            switch ($export_type) {
                case 'projects':
                    self::export_projects_csv();
                    break;

                case 'tasks':
                    self::export_tasks_csv();
                    break;

                case 'task_updates':
                    self::export_task_updates_csv();
                    break;
            }

            exit;
        }

        protected static function export_projects_csv()
        {
            global $wpdb;

            $projects_table = $wpdb->prefix . 'mm_todo_projects';

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        id,
                        title,
                        project_code,
                        status,
                        description,
                        date_started,
                        date_deadline,
                        date_closed,
                        project_color,
                        sort_order,
                        owner_wp_user_id,
                        created_by_wp_user_id,
                        created_at,
                        updated_at
                     FROM %i
                     ORDER BY sort_order ASC, title ASC",
                    $projects_table
                ),
                ARRAY_A
            );

            self::send_csv_download(
                'projects',
                [
                    'id',
                    'title',
                    'project_code',
                    'status',
                    'description',
                    'date_started',
                    'date_deadline',
                    'date_closed',
                    'project_color',
                    'sort_order',
                    'owner_wp_user_id',
                    'created_by_wp_user_id',
                    'created_at',
                    'updated_at',
                ],
                $rows
            );
        }

        protected static function export_tasks_csv()
        {
            global $wpdb;

            $tasks_table      = $wpdb->prefix . 'mm_todo_tasks';
            $projects_table   = $wpdb->prefix . 'mm_todo_projects';
            $task_types_table = $wpdb->prefix . 'mm_todo_task_types';

            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        t.id,
                        t.project_id,
                        p.title AS project_title,
                        p.project_code,
                        t.task_number,
                        t.task_ref,
                        t.title,
                        t.short_description,
                        t.long_description,
                        t.status,
                        t.priority,
                        t.area_code,
                        t.is_pinned,
                        t.is_core_context,
                        tt.label AS task_type,
                        t.date_started,
                        t.date_due,
                        t.date_closed,
                        t.assigned_to_wp_user_id,
                        t.owner_wp_user_id,
                        t.created_by_wp_user_id,
                        t.created_at,
                        t.updated_at,
                        t.last_activity_at,
                        t.sort_order
                     FROM %i t
                     LEFT JOIN %i p ON p.id = t.project_id
                     LEFT JOIN %i tt ON tt.id = t.task_type_id
                     ORDER BY p.title ASC, t.is_pinned DESC, t.sort_order ASC, t.id ASC",
                    $tasks_table,
                    $projects_table,
                    $task_types_table
                ),
                ARRAY_A
            );

            self::send_csv_download(
                'tasks',
                [
                    'id',
                    'project_id',
                    'project_title',
                    'project_code',
                    'task_number',
                    'task_ref',
                    'title',
                    'short_description',
                    'long_description',
                    'status',
                    'priority',
                    'area_code',
                    'is_pinned',
                    'is_core_context',
                    'task_type',
                    'date_started',
                    'date_due',
                    'date_closed',
                    'assigned_to_wp_user_id',
                    'owner_wp_user_id',
                    'created_by_wp_user_id',
                    'created_at',
                    'updated_at',
                    'last_activity_at',
                    'sort_order',
                ],
                $rows
            );
        }

        protected static function export_task_updates_csv()
        {
            global $wpdb;

            $task_updates_table = $wpdb->prefix . 'mm_todo_task_updates';
            $tasks_table        = $wpdb->prefix . 'mm_todo_tasks';
            $projects_table     = $wpdb->prefix . 'mm_todo_projects';

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        u.id,
                        u.task_id,
                        t.task_ref,
                        t.title AS task_title,
                        p.title AS project_title,
                        u.note_type,
                        u.title AS update_title,
                        u.content,
                        u.created_by_wp_user_id,
                        u.created_at,
                        u.updated_at
                     FROM %i u
                     LEFT JOIN %i t ON t.id = u.task_id
                     LEFT JOIN %i p ON p.id = t.project_id
                     ORDER BY u.created_at DESC, u.id DESC",
                    $task_updates_table,
                    $tasks_table,
                    $projects_table
                ),
                ARRAY_A
            );

            self::send_csv_download(
                'task-updates',
                [
                    'id',
                    'task_id',
                    'task_ref',
                    'task_title',
                    'project_title',
                    'note_type',
                    'update_title',
                    'content',
                    'created_by_wp_user_id',
                    'created_at',
                    'updated_at',
                ],
                $rows
            );
        }

        protected static function send_csv_download($slug, $headers, $rows)
        {
            if (ob_get_length()) {
                ob_end_clean();
            }

            nocache_headers();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . self::get_export_filename($slug) . '"');

            $output = fopen('php://output', 'w');

            if ($output === false) {
                wp_die(esc_html__('Could not generate export file.', 'melgab-project-todo-board'));
            }

            fputcsv($output, $headers);

            foreach ($rows as $row) {
                $line = [];

                foreach ($headers as $header_key) {
                    $line[] = isset($row[$header_key]) ? $row[$header_key] : '';
                }

                fputcsv($output, $line);
            }

            exit;
        }

        protected static function get_export_filename($slug)
        {
            return 'melgab-project-todo-board-' . $slug . '-' . gmdate('Y-m-d-His') . '.csv';
        }

        public static function enqueue_assets($hook)
        {
            if (strpos($hook, 'mm-todo-') === false) {
                return;
            }

            wp_enqueue_style(
                'mm-todo-admin',
                MM_TODO_CORE_URL . 'admin/assets/css/mm-todo-admin.css',
                [],
                file_exists(MM_TODO_CORE_DIR . 'admin/assets/css/mm-todo-admin.css') ? (string) filemtime(MM_TODO_CORE_DIR . 'admin/assets/css/mm-todo-admin.css') : MM_TODO_CORE_VERSION
            );

            wp_register_script(
                'mm-todo-admin',
                MM_TODO_CORE_URL . 'admin/assets/js/mm-todo-admin.js',
                ['jquery'],
                file_exists(MM_TODO_CORE_DIR . 'admin/assets/js/mm-todo-admin.js') ? (string) filemtime(MM_TODO_CORE_DIR . 'admin/assets/js/mm-todo-admin.js') : MM_TODO_CORE_VERSION,
                true
            );

            wp_localize_script(
                'mm-todo-admin',
                'mmTodoAdmin',
                [
                    'ajaxUrl'     => admin_url('admin-ajax.php'),
                    'currentPage' => MM_Todo_Helpers::request_key('page', 'get'),
                ]
            );

            if (strpos($hook, 'mm-todo-projects') !== false || strpos($hook, 'mm-todo-dashboard') !== false) {
                wp_enqueue_script('jquery-ui-sortable');
                wp_enqueue_script('mm-todo-admin');
            }

            if (strpos($hook, 'mm-todo-task-types') !== false) {
                wp_enqueue_script('mm-todo-admin');
            }
        }

        public static function handle_sort_projects()
        {
            global $wpdb;

            if (!current_user_can(MM_Todo_Capabilities::capability())) {
                wp_send_json_error(['message' => 'Permission denied.'], 403);
            }

            check_ajax_referer('mm_todo_sort_projects', 'nonce');

            $table = MM_Todo_Schema::get_table('projects');
            $order = filter_input(INPUT_POST, 'order', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY);

            if (!is_array($order) || empty($order)) {
                wp_send_json_error(['message' => 'No project order received.'], 400);
            }

            foreach ($order as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $project_id = isset($row['id']) ? absint($row['id']) : 0;
                $sort       = isset($row['sort']) ? absint($row['sort']) : 0;

                if ($project_id <= 0) {
                    continue;
                }

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->update(
                    $table,
                    [
                        'sort_order' => $sort,
                        'updated_at' => MM_Todo_Helpers::now(),
                    ],
                    ['id' => $project_id],
                    ['%d', '%s'],
                    ['%d']
                );
            }

            wp_send_json_success(['message' => 'Project order saved.']);
        }
    }
}
