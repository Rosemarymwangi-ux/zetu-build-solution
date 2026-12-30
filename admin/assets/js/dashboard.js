// Zetu Build Solutions dashboard scripts
document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('.admin-menu-toggle');
    var sidebar = document.getElementById('admin-sidebar');
    if (!toggle || !sidebar) {
        return;
    }

    toggle.addEventListener('click', function () {
        var isOpen = sidebar.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            sidebar.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open navigation');
            toggle.focus();
        }
    });

    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Continue with this action?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});
