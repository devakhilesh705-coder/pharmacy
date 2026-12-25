import {gsap} from 'gsap';
import {ScrollTrigger} from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import {animate} from 'animejs';

gsap.registerPlugin(ScrollTrigger);
const media = gsap.matchMedia();
media.add('(prefers-reduced-motion: no-preference)', () => {
    gsap.from('.intro > *', {opacity:0, y:16, stagger:0.075, duration:0.5, ease:'power2.out'});
    gsap.from('.frame', {clipPath:'inset(0 0 18% 0)', duration:0.85, ease:'power2.out'});
    gsap.fromTo('.frame img', {yPercent:-3}, {yPercent:3, ease:'none',
        scrollTrigger:{trigger:'.hero', start:'top top', end:'bottom top', scrub:true}});
    gsap.to('.progress', {scaleX:1, ease:'none', scrollTrigger:{start:0,end:'max',scrub:true}});
    document.querySelectorAll('.section').forEach(section => {
        gsap.from(section.querySelectorAll('.section-head, .card'), {
            scrollTrigger:{trigger:section,start:'top 92%',once:true},
            opacity:0, y:18, stagger:0.075, duration:0.45
        });
    });
    const mark = animate('.nav .logo', {rotate:[-9,0], duration:600});
    const leaf = animate('.sprig path', {strokeDasharray:['0 1','1 1'], duration:1200});
    return () => {mark.revert(); leaf.revert();};
});
media.add('(prefers-reduced-motion: no-preference) and (pointer: fine)', () => {
    const lenis = new Lenis({syncTouch:false, lerp:0.15,
        prevent:node => node.matches('input, textarea, select, [data-lenis-prevent], dialog')});
    const tick = time => lenis.raf(time * 1000);
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(tick);
    return () => {gsap.ticker.remove(tick); lenis.destroy();};
});
