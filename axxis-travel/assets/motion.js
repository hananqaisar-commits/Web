(() => {
    if (!window.gsap || !window.ScrollTrigger || !window.siteMotion) return;
    gsap.registerPlugin(ScrollTrigger);
    const revealed = new WeakSet();
    let heroShown = false;

    function mount() {
        const root = document.querySelector('main');
        const carousels = [...root.querySelectorAll('.carousel')];
        const disposers = carousels.map(carousel => window.mountPackages?.(carousel));
        const preferences = window.siteMotion;
        let media;
        function configureMotion() {
            media?.revert();
            if (preferences.matches) return;
            media = gsap.matchMedia();
            media.add({
                wide: '(min-width:1000px)',
                mobile: '(max-width:759px)',
                all: 'all'
            }, context => {
                const { wide, mobile } = context.conditions;
                const desktop = wide && preferences.hover;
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

                if (!heroShown && scrollY < 25) {
                    gsap.timeline().from('.hero-copy .eyebrow, .hero-copy h1 > *, .intro, .hero-actions', {
                        y:mobile ? 6 : 12, opacity:0, duration:mobile ? .32 : .48,
                        ease:'power3.out', stagger:mobile ? .04 : .065, clearProps:'transform,opacity'
                    });
                }
                heroShown = true;
                if (desktop) {
                    // Keep the skyline fixed in scale. The near arch just clears the left edge.
                    gsap.timeline({
                        defaults:{ease:'none', duration:1},
                        scrollTrigger:{trigger:'.hero', start:'top top', end:'bottom top', scrub:true}
                    }).to('.hero-sky',{y:3},0)
                      .to('.scenery picture',{y:9},0)
                      .to('.hero-arch',{x:-18},0);
                }
                for (const carousel of carousels) {
                    if (revealed.has(carousel)) continue;
                    const viewport = carousel.querySelector('.window');
                    ScrollTrigger.create({
                        trigger:viewport, start:'top 96%', once:true,
                        onEnter: () => {
                            revealed.add(carousel);
                            const windowBounds = viewport.getBoundingClientRect();
                            const cards = [...viewport.querySelectorAll('.package-tile')].filter(card => {
                                const { left, right } = card.getBoundingClientRect();
                                return right > windowBounds.left + 12 && left < windowBounds.right - 12;
                            });
                            context.add(() => gsap.from(cards,{
                                opacity:0, ease:'power3.out', y:mobile ? 8 : 20, duration:.5, stagger:.07, clearProps:'transform,opacity'
                            }));
                        }
                    });
                }
                return () => {
                    if (lenis) {
                        gsap.ticker.remove(frame);
                        lenis.off('scroll', ScrollTrigger.update);
                        lenis.destroy();
                        gsap.ticker.lagSmoothing(500,33);
                    }
                };
            }, root);
        }
        configureMotion();
        preferences.addEventListener('change', configureMotion);
        preferences.addEventListener('pointerchange', configureMotion);
        document.fonts.ready.then(() => ScrollTrigger.refresh());
        window.addEventListener('pagehide', () => {
            preferences.removeEventListener('change', configureMotion);
            preferences.removeEventListener('pointerchange', configureMotion);
            media?.revert();
            for (const dispose of disposers) dispose?.();
        },{ once:true });
    }
    mount();
    window.addEventListener('pageshow', e => { if (e.persisted) mount(); });
})();
