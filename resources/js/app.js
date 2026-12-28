import './bootstrap';

const menuButton = document.querySelector('.menu-toggle');
const sidebar = document.querySelector('.sidebar');

menuButton?.addEventListener('click', () => {
    const isOpen = sidebar?.classList.toggle('open') ?? false;
    menuButton.setAttribute('aria-expanded', String(isOpen));
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || !sidebar?.classList.contains('open')) {
        return;
    }

    if (!sidebar.contains(event.target) && !menuButton?.contains(event.target)) {
        sidebar.classList.remove('open');
        menuButton?.setAttribute('aria-expanded', 'false');
    }
});

const root = document.documentElement;
const themeToggle = document.querySelector('.theme-toggle');
const themeIcon = document.querySelector('.theme-icon');

function syncThemeControl() {
    const isDark = root.dataset.theme === 'dark';
    themeToggle?.setAttribute('aria-label', isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
    themeToggle?.setAttribute('aria-pressed', String(isDark));
    if (themeIcon) themeIcon.textContent = isDark ? '☀' : '☾';
}

syncThemeControl();

themeToggle?.addEventListener('click', () => {
    const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    root.dataset.theme = nextTheme;
    localStorage.setItem('takar-theme', nextTheme);
    syncThemeControl();
});
