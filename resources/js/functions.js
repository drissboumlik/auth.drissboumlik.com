function setCookie(name, value) {
    const expires = new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toUTCString();
    document.cookie = `${name}=${value}; expires=${expires}; path=/; SameSite=Lax`;
}

function getCookie(name) {
    const parts = `; ${document.cookie}`.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
}

function toggleDarkMode(element, classes, cookieData) {
    if (element.classList.contains(classes.lightmode)) {
        element.classList.add(...classes.darkmode.split(' '));
        element.classList.remove(...classes.lightmode.split(' '));
        setCookie(cookieData.name, cookieData.darkmodeValue);
    } else {
        element.classList.remove(...classes.darkmode.split(' '));
        element.classList.add(...classes.lightmode.split(' '));
        setCookie(cookieData.name, cookieData.lightmodeValue);
    }
}

function getAppName() {
    return import.meta.env.VITE_APP_NAME || 'auth';
}

function onThemeChange(button, isDarkMode) {
    const label = isDarkMode ? 'Switch to light mode' : 'Switch to dark mode';

    button.setAttribute('aria-label', label);
    button.setAttribute('title', label);
    button.setAttribute('aria-pressed', String(isDarkMode));

    document.dispatchEvent(
        new CustomEvent('theme:change', {
            detail: {
                mode: isDarkMode ? 'dark' : 'light',
                isDarkMode,
            },
        })
    );
}

export function initDarkMode() {
    const appName = getAppName();
    const cookieName = 'mode_' + appName;
    const savedMode = getCookie(cookieName);
    const button = document.querySelector('.toggle-dark-mode');

    if (savedMode === 'light') {
        document.body.classList.remove('dark-mode');
        document.body.classList.add('light-mode');
    } else if (savedMode === 'dark') {
        document.body.classList.remove('light-mode');
        document.body.classList.add('dark-mode');
    }

    if (!button) return;

    onThemeChange(button, document.body.classList.contains('dark-mode'));

    button.addEventListener('click', () => {
        button.classList.add('pushed');
        setTimeout(() => button.classList.remove('pushed'), 300);

        toggleDarkMode(
            document.body,
            { darkmode: 'dark-mode', lightmode: 'light-mode' },
            {
                name: cookieName,
                darkmodeValue: 'dark',
                lightmodeValue: 'light',
            }
        );

        onThemeChange(button, document.body.classList.contains('dark-mode'));
    });
}
