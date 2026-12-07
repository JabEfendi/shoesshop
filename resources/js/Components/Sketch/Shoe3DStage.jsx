/**
 * resources/js/Components/Sketch/Shoe3DStage.jsx
 * Stage preview produk: tampilkan model 3D interaktif bila GLB ada, jika tidak fallback ke photo-recolor; plus badge & toggle mode.
 */
import { Suspense, useEffect, useMemo, useRef, useState } from 'react';
import { ShoeConfiguratorCanvas } from '../ShoeConfigurator/ShoeModel';
import { useShoeStore } from '../ShoeConfigurator/useShoeStore';
import PhotorealRecoloringPreview from '../ShoeConfigurator/PhotorealRecoloringPreview';
import { resolveHeadRequestViteDevUrl } from '../ShoeConfigurator/resolveAssetUrl';
import { useLanguage } from '../../lib/i18n';
export { useSyncShoeStore } from './useSyncShoeStore';

/* Peta elemen kustomisasi Sketch → kategori mesh 3D / photo-recolor. */

/** Loading — overlay spinner dengan label untuk status memuat preview. */
function Loading({ label = 'Menyiapkan preview...' }) {
    return (
        <div className="position-absolute inset-0 d-flex align-items-center justify-content-center" style={{ zIndex: 30 }}>
            <div className="text-center">
                <div className="spinner-border mb-3" role="status" style={{ width: 38, height: 38, color: 'var(--hm-brass)', borderWidth: 3 }} />
                <div className="hm-mono" style={{ fontSize: 11, letterSpacing: '.18em', textTransform: 'uppercase', color: 'rgba(255,255,255,.6)' }}>
                    {label}
                </div>
            </div>
        </div>
    );
}

/**
 * Sinkronkan pilihan elemen Sketch (selectedMap: slug → index) ke store 3D.
 */
/**
 * Shoe3DStage — menampilkan model 3D interaktif (R3F) bila GLB tersedia,
 * atau preview photo-recolor sebagai fallback. Latar studio gelap Hybrid Mood.
 */
export default function Shoe3DStage({
    glb,
    slug,
    model = 'leather-boot',
    height = 560,
    badge = '3D Interaktif · 360°',
    showControls = true,
    onMeshReport,
}) {
    const { t } = useLanguage();
    const wrapRef = useRef(null);
    const [checking, setChecking] = useState(true);
    const [glbOk, setGlbOk] = useState(false);
    const [meshes, setMeshes] = useState([]);
    const [fullModel, setFullModel] = useState(true);

    useEffect(() => {
        let cancelled = false;
        setChecking(true);
        if (!glb) { setGlbOk(false); setChecking(false); return; }
        (async () => {
            try {
                const r = await fetch(resolveHeadRequestViteDevUrl(glb), { method: 'HEAD' });
                if (!cancelled) setGlbOk(r.ok);
            } catch {
                if (!cancelled) setGlbOk(false);
            } finally {
                if (!cancelled) setChecking(false);
            }
        })();
        return () => { cancelled = true; };
    }, [glb]);

    const report = (names) => {
        setMeshes(names);
        if (typeof onMeshReport === 'function') onMeshReport(names);
    };

    return (
        <div ref={wrapRef} className="hm-3d-stage" style={{ minHeight: height, height }}>
            <span className="hm-3d-badge" style={{ top: 14, left: 14 }}>
                <i className={`fas ${glbOk ? 'fa-cube' : 'fa-wand-magic-sparkles'}`} />
                {glbOk ? badge : t.custom.photoPreview || 'Preview Foto · Realtime Warna'}
            </span>

            {showControls && glbOk && (
                <span className="hm-3d-badge" style={{ top: 14, right: 14 }}>
                    <i className="fas fa-hand-pointer" /> Drag · <i className="fas fa-magnifying-glass-plus" /> Zoom
                </span>
            )}

            {glbOk && (
                <button
                    type="button"
                    className="hm-3d-badge"
                    aria-pressed={fullModel}
                    onClick={() => setFullModel(value => !value)}
                    style={{ bottom: 14, right: 14, zIndex: 40, cursor: 'pointer' }}
                >
                    <i className={`fas ${fullModel ? 'fa-palette' : 'fa-cube'}`} />
                    {fullModel ? 'Tampilkan warna' : 'Model utuh'}
                </button>
            )}


            {checking ? (
                <Loading label="Memeriksa model 3D..." />
            ) : glbOk && glb ? (
                <Suspense fallback={<Loading label="Memuat model 3D..." />}>
                    <div className="hm-3d-fill">
                        <ShoeConfiguratorCanvas
                            glbPath={glb}
                            scale={1.0}
                            containerRef={wrapRef}
                            onMeshReport={report}
                            model={model}
                            showFull={fullModel}
                        />
                    </div>
                </Suspense>
            ) : (
                <>
                    <PhotorealRecoloringPreview productSlug={slug} />
                    {meshes.length === 0 && (
                            <span className="hm-3d-badge" style={{ bottom: 14, left: 14 }}>
                            <i className="fas fa-circle-info" /> {t.custom.missing3d}
                        </span>
                    )}
                </>
            )}
        </div>
    );
}
