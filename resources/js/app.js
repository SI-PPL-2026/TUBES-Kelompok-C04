import './bootstrap';

const menuButton = document.querySelector('.menu-toggle');
const sidebar = document.querySelector('.sidebar');
const sidebarBackdrop = document.getElementById('sidebar-backdrop');
const sidebarCloseButton = document.querySelector('.sidebar-close');

function setDrawerOpen(isOpen, returnFocus = false) {
    if (!sidebar) return;
    sidebar.classList.toggle('open', isOpen);
    sidebarBackdrop?.classList.toggle('is-visible', isOpen);
    document.body.classList.toggle('drawer-open', isOpen);
    menuButton?.setAttribute('aria-expanded', String(isOpen));
    if (isOpen) {
        sidebarCloseButton?.focus();
    } else if (returnFocus) {
        menuButton?.focus();
    }
}

menuButton?.addEventListener('click', () => {
    const isOpen = !sidebar?.classList.contains('open');
    setDrawerOpen(isOpen);
});

sidebarBackdrop?.addEventListener('click', () => setDrawerOpen(false, true));
sidebarCloseButton?.addEventListener('click', () => setDrawerOpen(false, true));

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || !sidebar?.classList.contains('open')) {
        return;
    }

    if (!sidebar.contains(event.target) && !menuButton?.contains(event.target)) {
        setDrawerOpen(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar?.classList.contains('open')) {
        setDrawerOpen(false);
        menuButton?.focus();
    }
});

window.addEventListener('resize', () => {
    if (window.innerWidth > 760 && sidebar?.classList.contains('open')) {
        setDrawerOpen(false);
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
