(() => {
    const toggle = document.querySelector('#menu-toggle');
    const nav = document.querySelector('#site-menu');
    if (!toggle || !nav) return;
    document.documentElement.classList.add('enhanced');
    function setOpen(open) {
        nav.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', String(open));
    }
    toggle.addEventListener('click', () => setOpen(!nav.classList.contains('open')));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && nav.classList.contains('open')) {
            setOpen(false);
            toggle.focus();
        }
    });
    matchMedia('(min-width:1100px)').addEventListener('change', () => setOpen(false));
})();
