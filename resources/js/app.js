import '@fontsource-variable/inter';
import '@fontsource/plus-jakarta-sans/600.css';
import '@fontsource/plus-jakarta-sans/700.css';
import '@fortawesome/fontawesome-free/css/all.min.css';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;
window.Chart = Chart;

/* ---------------- Theme ---------------- */
const THEME_KEY = 'atlas-theme';

function applyTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem(THEME_KEY, theme);
    document.querySelectorAll('[data-theme-icon]').forEach((el) => {
        el.className = theme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
    });
    if (window.Chart) {
        Chart.defaults.color = theme === 'dark' ? '#93a1b8' : '#64748b';
        Chart.defaults.borderColor = theme === 'dark' ? 'rgba(148,163,184,.14)' : 'rgba(100,116,139,.12)';
    }
    rebuildCharts();
}

const storedTheme = localStorage.getItem(THEME_KEY);
applyTheme(storedTheme || 'light');

document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-bs-theme');
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });
});

/* ---------------- Sidebar ---------------- */
document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) =>
    btn.addEventListener('click', () => {
        if (window.innerWidth < 992) {
            document.body.classList.toggle('sidebar-open');
        } else {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('atlas-sidebar', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
        }
    })
);

if (window.innerWidth >= 992 && localStorage.getItem('atlas-sidebar') === '1') {
    document.body.classList.add('sidebar-collapsed');
}

const backdrop = document.querySelector('.sidebar-backdrop');
backdrop?.addEventListener('click', () => document.body.classList.remove('sidebar-open'));

/* ---------------- Charts ---------------- */
const chartInstances = [];

function initCharts() {
    if (!window.Chart) return;
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        if (canvas.dataset.initialized === '1') return;
        let config;
        try {
            config = JSON.parse(canvas.dataset.chart);
        } catch (e) {
            console.warn('Invalid chart config', e);
            return;
        }
        if (!config.options) config.options = {};
        config.options.responsive = true;
        config.options.maintainAspectRatio = false;
        config.options.plugins = config.options.plugins || {};
        config.options.plugins.legend = config.options.plugins.legend || { display: false };
        if (config.type === 'line' || config.type === 'bar') {
            config.options.scales = config.options.scales || {};
            config.options.scales.y = Object.assign(
                {
                    beginAtZero: true,
                    grid: { drawBorder: false, color: 'rgba(100,116,139,.12)' },
                    ticks: { font: { size: 11 } },
                },
                config.options.scales.y || {}
            );
            config.options.scales.x = Object.assign(
                {
                    grid: { display: false },
                    ticks: { font: { size: 11 } },
                },
                config.options.scales.x || {}
            );
        }
        if (config.type === 'doughnut') {
            config.options.cutout = '68%';
            config.options.plugins.legend = { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, font: { size: 11 } } };
        }
        const instance = new Chart(canvas, config);
        canvas.dataset.initialized = '1';
        chartInstances.push({ canvas, config, instance });
    });
}

function rebuildCharts() {
    chartInstances.forEach(({ canvas, instance }) => {
        if (instance) instance.destroy();
        canvas.dataset.initialized = '0';
    });
    chartInstances.length = 0;
    initCharts();
}

initCharts();

/* ---------------- UI niceties ---------------- */
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (!window.confirm(form.dataset.confirm)) {
            e.preventDefault();
        }
    });
});

document.querySelectorAll('.alert[data-autodismiss]').forEach((el) => {
    setTimeout(() => {
        const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
        bsAlert.close();
    }, 6000);
});

document.querySelectorAll('[data-table-search]').forEach((input) => {
    const table = document.querySelector(input.dataset.tableSearch);
    if (!table) return;
    input.addEventListener('input', () => {
        const term = input.value.toLowerCase().trim();
        table.querySelectorAll('tbody tr').forEach((row) => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = document.querySelector(btn.dataset.passwordToggle);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        btn.innerHTML = isPassword ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    });
});

document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = document.querySelector(input.dataset.preview);
        if (preview && input.files && input.files[0]) {
            preview.src = URL.createObjectURL(input.files[0]);
            preview.classList.remove('d-none');
        }
    });
});

// Keep bootstrap dropdowns from closing when clicking inside custom menus
document.querySelectorAll('.dropdown-menu').forEach((menu) => {
    menu.addEventListener('click', (e) => e.stopPropagation());
});

// Sidebar auto-open on mobile when nav link is clicked? close instead
window.addEventListener('resize', () => {
    if (window.innerWidth >= 992) document.body.classList.remove('sidebar-open');
});
