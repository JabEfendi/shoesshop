/**
 * resources/js/Components/Sketch/ReelCarousel.jsx
 * Carousel "film strip" coverflow untuk memilih model dasar; mendukung drag, roda, panah, dan peek galeri saat hover.
 */
import { useCallback, useEffect, useRef, useState } from 'react';

/*
 * Coverflow "film strip" for the base models.
 *
 * Cards are laid out on a shallow 3D arc (translate + rotateY + depth) around
 * the active index, so the strip reads like frames on a curved reel. Drag,
 * arrows and click all change the active model; hovering a frame cycles its
 * gallery stills as a lightweight "peek" (no video assets required).
 */

const MAX_VISIBLE = 2;

/**
 * ReelCard — satu kartu model dalam reel. Posisi 3D/opacity dikendalikan via CSS var --offset.
 * Saat di-hover/fokus, siklus foto galeri sebagai "peek" (hanya di perangkat pointer halus).
 */
function ReelCard({ model, index, offset, isActive, code, onSelect }) {
    const [peek, setPeek] = useState(0);
    const timer = useRef(0);
    const gallery = Array.isArray(model.gallery) && model.gallery.length > 1 ? model.gallery : null;

    useEffect(() => () => window.clearInterval(timer.current), []);

    /** Mulai siklus foto galeri (interval) sebagai peek; diabaikan bila bukan pointer halus. */
    const startPeek = () => {
        if (!gallery) return;
        if (typeof window !== 'undefined' && window.matchMedia && !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
        window.clearInterval(timer.current);
        timer.current = window.setInterval(() => {
            setPeek((value) => (value + 1) % gallery.length);
        }, 520);
    };
    /** Hentikan peek dan kembalikan tampilan ke foto pertama. */
    const stopPeek = () => {
        window.clearInterval(timer.current);
        timer.current = 0;
        setPeek(0);
    };

    const abs = Math.abs(offset);
    const src = gallery ? gallery[peek] : model.image;

    return (
        <button
            type="button"
            className={`reel-card${isActive ? ' is-active' : ''}`}
            style={{
                '--offset': offset,
                '--abs': abs,
                zIndex: 60 - Math.round(abs * 10),
                opacity: abs > MAX_VISIBLE + 0.5 ? 0 : Math.max(0, 1 - abs * 0.26),
                visibility: abs > MAX_VISIBLE + 0.5 ? 'hidden' : 'visible',
                pointerEvents: abs > MAX_VISIBLE + 0.5 ? 'none' : 'auto',
            }}
            aria-current={isActive ? 'true' : undefined}
            aria-label={`${model.name} — ${code}`}
            onClick={() => onSelect(index)}
            onPointerEnter={startPeek}
            onPointerLeave={stopPeek}
            onFocus={startPeek}
            onBlur={stopPeek}
            tabIndex={abs > MAX_VISIBLE ? -1 : 0}
        >
            <span className="reel-card__media">
                <img src={src} alt={model.name} loading="lazy" decoding="async" draggable="false" />
            </span>
            <span className="reel-card__scan" aria-hidden="true" />
            <span className="reel-card__tag">{code}</span>
            <span className="reel-card__marks" aria-hidden="true">
                <i /><i /><i /><i />
            </span>
            <span className="reel-card__foot">
                <span className="reel-card__name">{model.name}</span>
                <span className="reel-card__type">{model.type === 'formal' ? 'Formal' : 'Casual'}</span>
            </span>
        </button>
    );
}

/**
 * ReelCarousel — komponen reel lengkap: stage berisi kartu model, penanganan drag (pointer),
 * swipe roda/trackpad (dengan throttle), navigasi keyboard, dan caption model aktif.
 * @param {object} props { models, activeIndex, onSelect, onStep, codeFor }
 */
export default function ReelCarousel({ models = [], activeIndex = 0, onSelect, onStep, codeFor }) {
    const drag = useRef({ active: false, startX: 0, dx: 0, moved: false });
    const suppress = useRef(false);
    const moveRef = useRef(null);
    const upRef = useRef(null);
    const stageRef = useRef(null);
    const wheel = useRef({ acc: 0, lockUntil: 0, reset: 0 });
    const [dragPx, setDragPx] = useState(0);
    const [dragging, setDragging] = useState(false);

    const active = models[activeIndex] || null;

    /** Lepas listener pointermove/pointerup/pointercancel global dari drag yang sedang berjalan. */
    const detach = useCallback(() => {
        if (moveRef.current) window.removeEventListener('pointermove', moveRef.current);
        if (upRef.current) {
            window.removeEventListener('pointerup', upRef.current);
            window.removeEventListener('pointercancel', upRef.current);
        }
        moveRef.current = null;
        upRef.current = null;
    }, []);

    /** Selesaikan drag: bila cukup jauh, picu langkah (onStep) ke arah yang sesuai. */
    const endDrag = useCallback(() => {
        if (!drag.current.active) return;
        const { dx, moved } = drag.current;
        drag.current.active = false;
        setDragging(false);
        setDragPx(0);
        if (moved && Math.abs(dx) > 54) {
            suppress.current = true;
            onStep?.(dx < 0 ? 1 : -1);
            window.setTimeout(() => { suppress.current = false; }, 0);
        }
    }, [onStep]);

    /** Mulai drag dari tombol kiri; pasang listener move/up global untuk melacak geseran. */
    const handlePointerDown = useCallback((event) => {
        if (event.button !== undefined && event.button !== 0) return;
        drag.current = { active: true, startX: event.clientX, dx: 0, moved: false };
        suppress.current = false;
        wheel.current.acc = 0;
        setDragging(true);

        const move = (e) => {
            if (!drag.current.active) return;
            const dx = e.clientX - drag.current.startX;
            drag.current.dx = dx;
            if (Math.abs(dx) > 8) drag.current.moved = true;
            setDragPx(dx);
        };
        const up = () => { detach(); endDrag(); };

        moveRef.current = move;
        upRef.current = up;
        window.addEventListener('pointermove', move, { passive: true });
        window.addEventListener('pointerup', up);
        window.addEventListener('pointercancel', up);
    }, [detach, endDrag]);

    useEffect(() => () => detach(), [detach]);

    // Trackpad / horizontal wheel swipe also steps the reel.
    useEffect(() => {
        const el = stageRef.current;
        if (!el) return undefined;
        const state = wheel.current;
        const onWheel = (event) => {
            if (Math.abs(event.deltaX) <= Math.abs(event.deltaY) || Math.abs(event.deltaX) < 2) return;
            event.preventDefault();
            const now = performance.now();
            if (now < state.lockUntil) return;
            state.acc += event.deltaX;
            window.clearTimeout(state.reset);
            state.reset = window.setTimeout(() => { state.acc = 0; }, 150);
            if (Math.abs(state.acc) >= 42) {
                onStep?.(state.acc > 0 ? 1 : -1);
                state.acc = 0;
                state.lockUntil = now + 420;
            }
        };
        el.addEventListener('wheel', onWheel, { passive: false });
        return () => {
            el.removeEventListener('wheel', onWheel);
            window.clearTimeout(state.reset);
        };
    }, [onStep]);

    /** Pilih kartu; diabaikan sesaat setelah drag agar tidak memicu klik tak sengaja. */
    const handleSelect = useCallback((index) => {
        if (suppress.current) return;
        onSelect?.(index);
    }, [onSelect]);

    /** Navigasi reel via tombol panah kiri/kanan. */
    const handleKeyDown = useCallback((event) => {
        if (event.key === 'ArrowRight') { event.preventDefault(); onStep?.(1); }
        if (event.key === 'ArrowLeft') { event.preventDefault(); onStep?.(-1); }
    }, [onStep]);

    return (
        <div className="reel-carousel">
            <div
                ref={stageRef}
                className={`reel-carousel__stage${dragging ? ' is-dragging' : ''}`}
                style={{ '--drag': `${dragPx}px` }}
                role="region"
                aria-roledescription="carousel"
                aria-label="Reel base model"
                tabIndex={0}
                onPointerDown={handlePointerDown}
                onKeyDown={handleKeyDown}
            >
                {models.map((model, index) => (
                    <ReelCard
                        key={model.slug}
                        model={model}
                        index={index}
                        offset={index - activeIndex}
                        isActive={index === activeIndex}
                        code={codeFor ? codeFor(model) : String(index + 1).padStart(2, '0')}
                        onSelect={handleSelect}
                    />
                ))}
            </div>

            <p className="reel-carousel__caption" aria-live="polite">
                <span className="reel-carousel__title">{active ? active.name : '—'}</span>
                <span className="reel-carousel__sub">{active ? active.desc : ''}</span>
            </p>
        </div>
    );
}
