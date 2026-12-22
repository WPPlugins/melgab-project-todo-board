
jQuery(function ($) {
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
