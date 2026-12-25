(() => {
    if (!window.gsap || !window.ScrollTrigger) return;
    gsap.registerPlugin(ScrollTrigger);
    let featuredCardsRevealed = false, heroShown = false;

    function mount() {
        const root = document.querySelector('main');
        const disposeCarousel = window.mountPackages?.(root.querySelector('.carousel'));
        const media = gsap.matchMedia();
        media.add({
            desktop: '(min-width:1000px) and (hover:hover) and (pointer:fine)',
            mobile: '(max-width:759px)',
            reduced: '(prefers-reduced-motion:reduce)',
            all: 'all'
        }, context => {
            const { reduced, desktop, mobile } = context.conditions;
            if (reduced) {
                heroShown = true;
                featuredCardsRevealed = true;
                return;
            }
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
            if (!featuredCardsRevealed) {
                const viewport = root.querySelector('.carousel .window');
                ScrollTrigger.create({
                    trigger:viewport, start:'top 96%', once:true,
                    onEnter: () => {
                        featuredCardsRevealed = true;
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
        document.fonts.ready.then(() => ScrollTrigger.refresh());
        window.addEventListener('pagehide', () => {
            media.revert();
            disposeCarousel?.();
        },{ once:true });
    }
    mount();
    window.addEventListener('pageshow', e => { if (e.persisted) mount(); });
})();
