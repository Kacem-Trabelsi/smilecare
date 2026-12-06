(function () {
    var SCALES = [100, 115, 130, 145];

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

    function applyFontScale(scale) {
        var numeric = parseInt(scale, 10);
        if (SCALES.indexOf(numeric) === -1) {
            numeric = 100;
        }
        document.documentElement.setAttribute('data-font-scale', String(numeric));
        document.documentElement.style.fontSize = numeric + '%';
        localStorage.setItem('smilecare-font-scale', String(numeric));

        document.querySelectorAll('.font-scale-badge').forEach(function (el) {
            el.textContent = numeric + '%';
        });
        document.querySelectorAll('.font-decrease-btn').forEach(function (btn) {
            btn.disabled = numeric <= SCALES[0];
        });
        document.querySelectorAll('.font-increase-btn').forEach(function (btn) {
            btn.disabled = numeric >= SCALES[SCALES.length - 1];
        });
        document.querySelectorAll('.font-reset-btn').forEach(function (btn) {
            btn.setAttribute('aria-pressed', numeric === 100 ? 'true' : 'false');
        });
    }

    function applyHighContrast(enabled) {
        var active = enabled === true || enabled === 'true';
        document.documentElement.setAttribute('data-high-contrast', active ? 'true' : 'false');
        localStorage.setItem('smilecare-high-contrast', active ? 'true' : 'false');
        document.querySelectorAll('.contrast-toggle-btn').forEach(function (btn) {
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('btn-warning', active);
            btn.classList.toggle('text-dark', active);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        applyTheme(localStorage.getItem('smilecare-theme') || 'light');
        applyFontScale(localStorage.getItem('smilecare-font-scale') || '100');
        applyHighContrast(localStorage.getItem('smilecare-high-contrast') === 'true');

        document.querySelectorAll('.theme-toggle-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                applyTheme(next);
            });
        });

        document.querySelectorAll('.font-increase-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var current = parseInt(localStorage.getItem('smilecare-font-scale') || '100', 10);
                var idx = SCALES.indexOf(current);
                if (idx < SCALES.length - 1) {
                    applyFontScale(SCALES[idx + 1]);
                }
            });
        });

        document.querySelectorAll('.font-decrease-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var current = parseInt(localStorage.getItem('smilecare-font-scale') || '100', 10);
                var idx = SCALES.indexOf(current);
                if (idx > 0) {
                    applyFontScale(SCALES[idx - 1]);
                }
            });
        });

        document.querySelectorAll('.font-reset-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyFontScale(100);
            });
        });

        document.querySelectorAll('.contrast-toggle-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var active = document.documentElement.getAttribute('data-high-contrast') === 'true';
                applyHighContrast(!active);
            });
        });
    });
})();
