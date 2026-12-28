const EYE_OPEN_SVG = `<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
    <circle cx="12" cy="12" r="3"></circle>
</svg>`;

const EYE_SLASH_SVG = `<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
    <path d="M3 3l18 18" stroke-linecap="round"></path>
    <path d="M10.58 10.58a2 2 0 102.83 2.83" stroke-linecap="round"></path>
    <path d="M9.88 5.09A10.94 10.94 0 0112 5c6.5 0 10 7 10 7a18.5 18.5 0 01-2.16 3.19" stroke-linecap="round"></path>
    <path d="M6.61 6.61A18.5 18.5 0 002 12s3.5 7 10 7a10.94 10.94 0 005.39-1.61" stroke-linecap="round"></path>
</svg>`;

document.addEventListener('click', (event) => {
    const button = event.target.closest('.show-password');
    if (!button) return;

    const input = button.parentElement?.querySelector('input');
    if (!input) return;

    const isVisible = input.type === 'text';
    input.type = isVisible ? 'password' : 'text';
    button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
    button.innerHTML = isVisible ? EYE_OPEN_SVG : EYE_SLASH_SVG;
});
