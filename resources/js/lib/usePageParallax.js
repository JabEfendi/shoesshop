import { useEffect } from 'react';

/*
 * Scroll choreography for the storefront.
 * GSAP + ScrollTrigger is loaded lazily so the first paint stays light.
 * Everything here is transform-only, desktop-first, and fully reverted on
 * unmount. Mobile and reduced-motion users keep the static layout.
 */

async function loadGsap() {
    const [{ gsap }, { ScrollTrigger }] = await Promise.all([
        import('gsap'),
        import('gsap/ScrollTrigger'),
    ]);
    gsap.registerPlugin(ScrollTrigger);
    return { gsap, ScrollTrigger };
}

export function usePageParallax(rootRef) {
    useEffect(() => {
        const root = rootRef.current;
        if (!root) return undefined;

        let disposed = false;
        let media;
        let observer;

        (async () => {
            if (!window.matchMedia('(min-width: 1024px) and (prefers-reduced-motion: no-preference)').matches) return;
            const { gsap, ScrollTrigger } = await loadGsap();
            if (disposed) return;

            media = gsap.matchMedia();
            media.add('(min-width: 1024px) and (prefers-reduced-motion: no-preference)', () => {
                root.querySelectorAll('[data-drift]').forEach((el) => {
                    const distance = parseFloat(el.dataset.drift || '48');
                    const axis = el.dataset.driftAxis === 'x' ? 'x' : 'y';
                    const scope = el.closest('[data-drift-scope]') || el;
                    gsap.fromTo(
                        el,
                        { [axis]: -distance },
                        {
                            [axis]: distance,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: scope,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub: true,
                                invalidateOnRefresh: true,
                            },
                        }
                    );
                });

                root.querySelectorAll('[data-gal-row]').forEach((row) => {
                    const direction = Number(row.dataset.galRow) || 1;
                    gsap.fromTo(
                        row,
                        { xPercent: direction > 0 ? 1 : -9 },
                        {
                            xPercent: direction > 0 ? -9 : 1,
                            ease: 'none',
                            scrollTrigger: {
                                trigger: row.closest('.shoe-gallery') || row,
                                start: 'top bottom',
                                end: 'bottom top',
                                scrub: 0.6,
                                invalidateOnRefresh: true,
                            },
                        }
                    );
                });

                const headerStart = () => {
                    const raw = getComputedStyle(document.documentElement).getPropertyValue('--header-h').trim();
                    return `top ${raw || '104px'}`;
                };

                root.querySelectorAll('[data-pin]').forEach((section) => {
                    const reveals = section.querySelectorAll('[data-pin-reveal]');
                    const range = () => `+=${Math.round(window.innerHeight)}`;

                    ScrollTrigger.create({
                        trigger: section,
                        start: headerStart,
                        end: range,
                        pin: true,
                        pinSpacing: true,
                        anticipatePin: 1,
                        invalidateOnRefresh: true,
                    });

                    if (reveals.length) {
                        gsap.fromTo(
                            reveals,
                            { yPercent: 18, opacity: 0 },
                            {
                                yPercent: 0,
                                opacity: 1,
                                stagger: 0.14,
                                ease: 'none',
                                scrollTrigger: {
                                    trigger: section,
                                    start: headerStart,
                                    end: range,
                                    scrub: 0.6,
                                    invalidateOnRefresh: true,
                                },
                            }
                        );
                    }
                });

                return () => {};
            });

            if (typeof ResizeObserver !== 'undefined') {
                observer = new ResizeObserver(() => ScrollTrigger.refresh());
                observer.observe(root);
            }
            window.setTimeout(() => ScrollTrigger.refresh(), 500);
            if (document.fonts?.ready) document.fonts.ready.then(() => ScrollTrigger.refresh());
        })();

        return () => {
            disposed = true;
            observer?.disconnect();
            media?.revert();
        };
    }, [rootRef]);
}

export function useHorizontalRail(sectionRef, trackRef, viewportRef) {
    useEffect(() => {
        const section = sectionRef.current;
        const track = trackRef.current;
        const viewport = viewportRef.current;
        if (!section || !track || !viewport) return undefined;

        let disposed = false;
        let media;
        let observer;

        (async () => {
            if (!window.matchMedia('(min-width: 1024px) and (prefers-reduced-motion: no-preference)').matches) return;
            const { gsap, ScrollTrigger } = await loadGsap();
            if (disposed) return;

            media = gsap.matchMedia();
            media.add('(min-width: 1024px) and (prefers-reduced-motion: no-preference)', () => {
                const distance = () => Math.max(0, track.scrollWidth - viewport.clientWidth);

                gsap.to(track, {
                    x: () => -distance(),
                    ease: 'none',
                    scrollTrigger: {
                        trigger: section,
                        start: 'top top',
                        end: 'bottom bottom',
                        scrub: 0.5,
                        invalidateOnRefresh: true,
                    },
                });

                return () => {};
            });

            if (typeof ResizeObserver !== 'undefined') {
                observer = new ResizeObserver(() => ScrollTrigger.refresh());
                observer.observe(track);
            }
            window.setTimeout(() => ScrollTrigger.refresh(), 500);
        })();

        return () => {
            disposed = true;
            observer?.disconnect();
            media?.revert();
        };
    }, [sectionRef, trackRef, viewportRef]);
}
