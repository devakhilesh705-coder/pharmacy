document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('#menu-toggle');
    const nav = document.querySelector('#site-menu');
    if (!toggle || !nav) return;
    toggle.addEventListener('click', () => {
        const visible = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(visible));
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && nav.classList.contains('open')) {
            nav.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); toggle.focus();
        }
    });
});
