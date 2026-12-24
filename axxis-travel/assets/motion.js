(() => {
    if (!window.gsap || !window.ScrollTrigger) return;
    gsap.registerPlugin(ScrollTrigger);

    function mount() {
        const root = document.querySelector('main');
        const disposeCarousel = window.mountPackages(root.querySelector('.carousel'));
        const media = gsap.matchMedia();
        media.add({
            desktop: '(min-width:1000px) and (hover:hover) and (pointer:fine)',
            mobile: '(max-width:759px)',
            reduced: '(prefers-reduced-motion:reduce)',
            all: 'all'
        }, context => {
            const { reduced, desktop, mobile } = context.conditions;
            if (reduced) return;
            let lenis, frame;
            if (desktop && window.Lenis) {
                lenis = new Lenis({
                    autoRaf:false, lerp:.16, syncTouch:false,
                    anchors:true,
                    prevent: el => el.matches('select,textarea,input,dialog')
                });
                frame = time => lenis.raf(time * 1000);
                lenis.on('scroll',ScrollTrigger.update);
                gsap.ticker.add(frame);
                gsap.ticker.lagSmoothing(0);
            }

            const rise = { y:mobile ? 6 : 14, opacity:0, duration:mobile ? .36 : .66, ease:'power3.out' };
            const reveal = trigger => gsap.timeline({
                scrollTrigger:{ trigger, start:'top 92%', once:true }
            });
            if (scrollY < 25) {
                gsap.timeline().from('.hero-copy .eyebrow, .hero-copy h1 > *, .intro, .hero-actions',
                    { ...rise, stagger:mobile ? .045 : .075, clearProps:'transform,opacity' });
            }
            reveal('.booking-space').from('.booking form', { ...rise, clearProps:'transform,opacity' });
            reveal('.trust').from('.trust > div', { ...rise, stagger:.055, clearProps:'transform,opacity' });
            if (desktop) {
                gsap.timeline({
                    scrollTrigger:{ trigger:'.hero', start:'top top', end:'bottom top', scrub:true }
                }).to('.scenery img', { yPercent:2.5, ease:'none' },0)
                  .to('.hero-copy', { y:-12,opacity:.55,ease:'none' },.1);
            }
            const packages = reveal('.featured');
            packages.from('.featured .section-copy',rise)
                .from('.package-tile:nth-child(-n+4) .card-copy',{...rise,stagger:.065,clearProps:'transform,opacity'},.07);
            if (!mobile) packages.from('.package-tile:nth-child(-n+4) .card-photo',{
                clipPath:'inset(0 0 45% 0)',duration:.65,stagger:.065,ease:'power2.out',clearProps:'clipPath'
            },.04);
            const cities = reveal('.destination');
            cities.from('.city img',mobile ? { ...rise } : {
                x:-14,clipPath:'inset(0 12% 0 0)',duration:.85,ease:'power3.out',clearProps:'transform,clipPath'
            }).from('.destination .section-copy',{ ...rise, x:mobile?0:15, y:mobile?6:0, clearProps:'transform,opacity' },.08);
            return () => {
                if (lenis) {
                    gsap.ticker.remove(frame);
                    lenis.off('scroll', ScrollTrigger.update);
                    lenis.destroy();
                    gsap.ticker.lagSmoothing(500,33);
                }
            };
        }, root);
        document.fonts.ready.then(() => ScrollTrigger.refresh());
        window.addEventListener('pagehide', () => {
            media.revert();
            disposeCarousel();
        },{ once:true });
    }
    mount();
    window.addEventListener('pageshow', e => { if (e.persisted) mount(); });
})();
