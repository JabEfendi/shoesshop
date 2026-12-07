/**
 * resources/js/Components/Sketch/StudioScene.jsx
 * Intro scene gelap untuk /sketch/custom: dot field berparallax, reveal judul per baris, live clock, meta strip.
 */
import { useEffect, useRef, useState } from 'react';
import '../../../css/studio-scene.css';

/*
 * StudioScene — intro bergaya scene untuk /sketch/custom (pilih model).
 * Konsep pivenilya.com versi ringan: satu bidang gelap, dot field yang
 * bergerak pelan + parallax pointer, reveal judul per baris, live clock,
 * dan meta strip. Motion hanya transform/opacity dan berhenti saat
 * prefers-reduced-motion.
 *
 * Filter goo didefinisikan di sini dengan id `studio-goo`, dipakai juga oleh
 * ghost label di grid model pada halaman pemanggil.
 */

/** useClock — jam live zona Asia/Jakarta (HH:MM:SS) yang update tiap detik. */
function useClock() {
    const [time, setTime] = useState('');
    useEffect(() => {
        const tick = () => setTime(new Date().toLocaleTimeString('id-ID', {
            hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta',
        }));
        tick();
        const id = window.setInterval(tick, 1000);
        return () => window.clearInterval(id);
    }, []);
    return time;
}

/**
 * StudioScene — section intro hero. Memicu reveal saat mount, menerapkan parallax pointer pada
 * dot field (hanya pointer halus & bukan reduced-motion), dan menyediakan CTA scroll mulus ke target.
 * @param {object} props { eyebrow, titleLead, titleAccent, lead, meta, actions, targetId, scrollLabel }
 */
export default function StudioScene({
    eyebrow = 'Studio kustom · Langkah 1 dari 6',
    titleLead = 'Pilih',
    titleAccent = 'siluetmu.',
    lead,
    meta = [],
    actions,
    targetId = 'model-grid',
    scrollLabel = 'Lihat model',
}) {
    const [entered, setEntered] = useState(false);
    const dotsRef = useRef(null);
    const clock = useClock();

    useEffect(() => {
        const id = window.requestAnimationFrame(() => setEntered(true));
        return () => window.cancelAnimationFrame(id);
    }, []);

    useEffect(() => {
        const host = dotsRef.current;
        if (!host) return undefined;
        if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return undefined;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return undefined;

        let frame = 0;
        let tx = 0;
        let ty = 0;
        const apply = () => {
            frame = 0;
            host.style.transform = `translate3d(${tx.toFixed(1)}px, ${ty.toFixed(1)}px, 0)`;
        };
        const onMove = (event) => {
            tx = (0.5 - event.clientX / window.innerWidth) * 22;
            ty = (0.5 - event.clientY / window.innerHeight) * 22;
            if (!frame) frame = window.requestAnimationFrame(apply);
        };
        window.addEventListener('pointermove', onMove, { passive: true });
        return () => {
            window.removeEventListener('pointermove', onMove);
            if (frame) window.cancelAnimationFrame(frame);
            host.style.transform = '';
        };
    }, []);

    const goToTarget = (event) => {
        const target = document.getElementById(targetId);
        if (!target) return;
        event.preventDefault();
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
        window.history.replaceState(null, '', `#${targetId}`);
    };

    return (
        <section className={`studio-scene${entered ? ' is-entered' : ''}`} aria-labelledby="studio-scene-title">
            <svg className="studio-defs" aria-hidden="true" focusable="false">
                <defs>
                    <filter id="studio-goo" x="-10%" y="-10%" width="120%" height="120%">
                        <feGaussianBlur in="SourceGraphic" stdDeviation="5" result="blur" />
                        <feColorMatrix in="blur" mode="matrix" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 18 -7" />
                    </filter>
                </defs>
            </svg>

            <div className="studio-scene__dots" ref={dotsRef} aria-hidden="true">
                <div className="studio-scene__dots-field" />
            </div>
            <div className="hm-noise" aria-hidden="true" />

            <div className="studio-scene__inner">
                <div className="studio-scene__top studio-reveal" style={{ '--d': 0 }}>
                    <span className="studio-scene__badge">
                        <span className="studio-scene__badge-dot" aria-hidden="true" />
                        {eyebrow}
                    </span>
                    <span className="studio-scene__meta">
                        <span className="studio-scene__clock">
                            <i className="far fa-clock" aria-hidden="true" /> Bandung {clock || '--:--:--'} WIB
                        </span>
                    </span>
                </div>

                <h1 id="studio-scene-title" className="studio-scene__title">
                    <span className="studio-scene__line" style={{ '--d': 0 }}><span>{titleLead}</span></span>
                    <span className="studio-scene__line" style={{ '--d': 1 }}><span><em>{titleAccent}</em></span></span>
                </h1>

                {lead && (
                    <p className="studio-scene__lead studio-reveal" style={{ '--d': 2 }}>{lead}</p>
                )}

                <div className="studio-scene__actions studio-reveal" style={{ '--d': 3 }}>
                    <button type="button" className="studio-scene__cta" onClick={goToTarget}>
                        {scrollLabel} <span aria-hidden="true">&rarr;</span>
                    </button>
                    {actions}
                </div>

                {meta.length > 0 && (
                    <div className="studio-scene__strip studio-reveal" style={{ '--d': 4 }}>
                        {meta.map((item) => (
                            <div key={item.label}><span>{item.label}</span><b>{item.value}</b></div>
                        ))}
                    </div>
                )}
            </div>
        </section>
    );
}
