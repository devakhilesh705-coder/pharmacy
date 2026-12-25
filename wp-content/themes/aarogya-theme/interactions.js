import {animate} from 'motion/mini';
import {hover, press} from 'motion';

const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const products = document.querySelectorAll('main .ap-stock .ap-row');
if (products.length && !reduced.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
        let index = 0;
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            const row = entry.target;
            observer.unobserve(row);
            row.style.setProperty('--ap-delay', Math.min(index++, 4) * 45 + 'ms');
            row.classList.add('ap-enter');
        }
    });
    products.forEach(row => observer.observe(row));
}
function scale(element, value) {
    if (!reduced.matches) animate(element, {transform:'scale(' + value + ')'}, {duration:0.16});
}
hover('.btn, .stamp, .card-link', element => {
    scale(element, 1.035);
    return () => scale(element, 1);
});
press('.btn, .stamp, .card-link', element => {
    scale(element, 0.97);
    return () => scale(element, 1);
});
hover('.directory article', card => {
    const icon = card.querySelector('.tile-icon');
    scale(icon, 1.14);
    return () => scale(icon, 1);
});
document.querySelector('#menu-toggle')?.addEventListener('click', () => {
    const menu = document.querySelector('#site-menu.open');
    if (menu && !reduced.matches) animate(menu, {opacity:[0.5,1], transform:['translateY(-8px)','translateY(0)']}, {duration:0.2});
});

