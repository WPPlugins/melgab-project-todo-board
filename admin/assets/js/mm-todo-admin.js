
jQuery(function ($) {
    if (
        typeof mmTodoAdmin !== 'undefined' &&
        mmTodoAdmin.currentPage === 'mm-todo-projects' &&
        $('#mm-todo-sortable-tasks').length &&
        typeof $.fn.sortable === 'function'
    ) {
        $('#mm-todo-sortable-tasks').sortable({
            items: '.mm-todo-task-row',
            handle: '.mm-todo-task-drag-handle',
            placeholder: 'mm-todo-sort-placeholder',
            axis: 'y',
            tolerance: 'pointer',
            update: function () {
                var order = [];

                $('#mm-todo-sortable-tasks .mm-todo-task-row').each(function (index) {
                    order.push({
                        id: $(this).data('task-id'),
                        sort: index
                    });
                });

                $.post(mmTodoAdmin.ajaxUrl, {
                    action: 'mm_todo_sort_tasks',
                    order: order,
                    nonce: mmTodoAdmin.sortNonce
                });
            }
        });
    }

    if (mmTodoAdmin.currentPage === 'mm-todo-task-types') {
        var hiddenInput = document.getElementById('mm-todo-task-type-icon');
        var pickerButtons = document.querySelectorAll('.mm-todo-icon-picker-button');

        if (hiddenInput && pickerButtons.length) {
            pickerButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    var icon = button.getAttribute('data-icon');
                    hiddenInput.value = icon;

                    pickerButtons.forEach(function (item) {
                        item.classList.remove('is-selected');
                    });

                    button.classList.add('is-selected');
                });
            });
        }
    }
});
