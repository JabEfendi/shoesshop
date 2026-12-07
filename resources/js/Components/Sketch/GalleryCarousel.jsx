/**
 * resources/js/Components/Sketch/GalleryCarousel.jsx
 * Carousel foto horizontal (scroll-snap) dengan tombol prev/next, dots, dan badge overlay untuk kartu produk.
 */
import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * GalleryCarousel — galeri horizontal yang bisa di-swipe (scroll-snap),
 * dengan tombol prev/next dan indikator posisi. Dipakai di kartu katalog.
 */
export default function GalleryCarousel({ images = [], alt = '', height = 260, badge, badgeDark = true, overlay = 'linear-gradient(180deg, rgba(46,47,36,.08), rgba(46,47,36,.5))' }) {
    const trackRef = useRef(null);
    const [index, setIndex] = useState(0);
    const imageKey = images.join('|');

    useEffect(() => { setIndex(0); }, [imageKey]);

    /** Scroll track ke slide ke-i (di-clamp ke rentang valid) dengan animasi halus. */
    const scrollToIndex = useCallback((i) => {
        const track = trackRef.current;
        if (!track) return;
        const clamped = Math.max(0, Math.min(i, images.length - 1));
        track.scrollTo({ left: clamped * track.clientWidth, behavior: 'smooth' });
    }, [images.length]);

    /** Sinkronkan index aktif dengan posisi scroll track (dipanggil saat user swipe/scroll). */
    const handleScroll = useCallback(() => {
        const track = trackRef.current;
        if (!track || track.clientWidth === 0) return;
        const i = Math.round(track.scrollLeft / track.clientWidth);
        if (i !== index) setIndex(i);
    }, [index]);

    if (!images.length) return null;

    return (
        <div className="atelier-carousel position-relative" style={{ height }}>
            <div className="atelier-carousel-track" ref={trackRef} onScroll={handleScroll}>
                {images.map((src, i) => (
                    <div className="atelier-carousel-slide" key={`${src}-${i}`} style={{ background: '#e9e7e3' }}>
                        <img src={src} alt={`${alt} — foto ${i + 1}`} loading={i === 0 ? 'eager' : 'lazy'} draggable="false" />
                    </div>
                ))}
            </div>

            <div className="atelier-carousel-overlay" style={{ background: overlay }} />

            {badge && (
                <span className={`hm-tag position-absolute ${badgeDark ? 'hm-tag-dark' : ''}`} style={{ top: 12, left: 12, zIndex: 6 }}>
                    {badge}
                </span>
            )}

            {images.length > 1 && (
                <>
                    <button type="button" className="atelier-carousel-nav atelier-carousel-nav--prev" aria-label="Foto sebelumnya"
                        onClick={(e) => { e.preventDefault(); e.stopPropagation(); scrollToIndex(index - 1); }}
                        disabled={index === 0}>
                        <i className="fas fa-chevron-left" />
                    </button>
                    <button type="button" className="atelier-carousel-nav atelier-carousel-nav--next" aria-label="Foto berikutnya"
                        onClick={(e) => { e.preventDefault(); e.stopPropagation(); scrollToIndex(index + 1); }}
                        disabled={index === images.length - 1}>
                        <i className="fas fa-chevron-right" />
                    </button>
                    <div className="atelier-carousel-dots">
                        {images.map((_, i) => (
                            <button type="button" key={i} aria-label={`Foto ${i + 1}`} className={i === index ? 'is-active' : ''}
                                onClick={(e) => { e.preventDefault(); e.stopPropagation(); scrollToIndex(i); }} />
                        ))}
                    </div>
                </>
            )}
        </div>
    );
}
