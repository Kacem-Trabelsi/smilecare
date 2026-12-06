(function () {
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem('smilecare-theme', theme);
        document.querySelectorAll('.theme-toggle-icon').forEach(function (icon) {
            icon.className = 'bi ' + (theme === 'dark' ? 'bi-sun-fill text-warning' : 'bi-moon-stars') + ' theme-toggle-icon';
        });
        document.querySelectorAll('.theme-toggle-label').forEach(function (label) {
            label.textContent = theme === 'dark' ? 'Mode clair' : 'Mode sombre';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var current = localStorage.getItem('smilecare-theme') || 'light';
        applyTheme(current);

        document.querySelectorAll('.theme-toggle-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                applyTheme(next);
            });
        });
    });
})();
