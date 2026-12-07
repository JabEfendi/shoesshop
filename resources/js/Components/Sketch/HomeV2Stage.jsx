/**
 * resources/js/Components/Sketch/HomeV2Stage.jsx
 * Stage R3F homepage v2: barisan model sepatu 3D di lantai reflektif, dipilih lewat scroll/klik, dengan halo & pointer parallax.
 */
import { Component, Suspense, useEffect, useMemo, useRef, useState } from 'react';
import { Canvas, useFrame, useThree } from '@react-three/fiber';
import { Environment, Lightformer, MeshReflectorMaterial, useGLTF } from '@react-three/drei';
import * as THREE from 'three';

const SPACING = 1.5;
const TARGET_SIZE = 1.35;
const FLOOR_Y = -0.5;
const BASE_ROTATION = -0.62;
const ACTIVE_OFFSET = 0;

/** Override path GLB per slug model (mis. model katalog diganti file yang dioptimalkan). */
const GLB_OVERRIDE = {
    boots: '/3d-assets/leather-boot-home.glb',
    chelsea: '/3d-assets/chelsea-boot-home.glb',
    pantofel: '/assets/images/products/loafers/loafer.glb',
};

/** Tentukan path GLB final untuk sebuah model: override → field glb → fallback boot. */
const glbFor = (model) => GLB_OVERRIDE[model.slug] || model.glb || '/3d-assets/leather-boot-home.glb';

/** ModelBoundary — error boundary; bila GLB gagal dimuat, model itu dilewati (render null) tanpa menjatuhkan stage. */
class ModelBoundary extends Component {
    constructor(props) {
        super(props);
        this.state = { failed: false };
    }

    static getDerivedStateFromError() {
        return { failed: true };
    }

    render() {
        return this.state.failed ? null : this.props.children;
    }
}

/**
 * usePreparedModel — memuat GLB, clone scene, beri satu material seragam berwarna model,
 * lalu pusatkan dan skalakan ke ukuran target serta tempatkan di atas lantai.
 * @returns {{ prepared: THREE.Group, material: THREE.MeshStandardMaterial, base: THREE.Color }}
 */
function usePreparedModel(model) {
    const { scene } = useGLTF(glbFor(model));

    const base = useMemo(() => new THREE.Color(model.color || '#3b2a1c'), [model.color]);

    const material = useMemo(() => new THREE.MeshStandardMaterial({
        color: base.clone(),
        emissive: new THREE.Color('#000000'),
        roughness: 0.5,
        metalness: 0.12,
        envMapIntensity: 1.2,
    }), [base]);

    const prepared = useMemo(() => {
        const clone = scene.clone(true);
        clone.traverse((object) => {
            if (!object.isMesh) return;
            object.frustumCulled = false;
            object.castShadow = false;
            object.receiveShadow = false;
            object.material = material;
        });

        const box = new THREE.Box3().setFromObject(clone);
        const size = box.getSize(new THREE.Vector3());
        const center = box.getCenter(new THREE.Vector3());
        const max = Math.max(size.x, size.y, size.z) || 1;

        const scale = TARGET_SIZE / max;
        const holder = new THREE.Group();
        clone.position.set(-center.x, -center.y, -center.z);
        holder.add(clone);
        holder.scale.setScalar(scale);
        holder.position.y = FLOOR_Y + (size.y * scale) / 2;

        return holder;
    }, [scene, material]);

    return { prepared, material, base };
}

/**
 * Shoe — satu model dalam barisan. Posisi/rotasi/skala/terang dianimasikan per frame
 * berdasarkan jarak ke index aktif dan pointer; mendukung hover glow, klik-pilih, dan onReady.
 */
function Shoe({ model, index, activeFloat, pointer, onReady, onPick, onHover }) {
    const { prepared, material, base } = usePreparedModel(model);
    const group = useRef(null);
    const announced = useRef(false);
    const hover = useRef(false);

    useEffect(() => {
        if (announced.current) return;
        announced.current = true;
        onReady?.();
    }, [onReady]);

    useFrame((state, delta) => {
        const node = group.current;
        if (!node) return;

        const active = activeFloat.current;
        const distance = index - active;
        const spread = Math.abs(distance);
        const damping = 1 - Math.pow(0.0025, Math.min(delta, 0.05));
        const pointerX = pointer.current?.x || 0;
        const pointerY = pointer.current?.y || 0;
        const influence = Math.max(0, 1 - spread / 1.6);
        const elapsed = state.clock.elapsedTime;

        const targetY = -0.02 + Math.sin(elapsed * 0.55 + index * 0.8) * 0.022;
        const targetScale = 1 - Math.min(spread, 2) * 0.05;

        node.position.y += (targetY - node.position.y) * damping;
        node.scale.setScalar(node.scale.x + (targetScale - node.scale.x) * damping);

        const targetRotY = BASE_ROTATION
            + Math.max(-1.5, Math.min(1.5, distance)) * 0.05
            + pointerX * 0.14 * influence;
        const targetRotX = 0.04 + pointerY * 0.05 * influence;
        node.rotation.y += (targetRotY - node.rotation.y) * damping;
        node.rotation.x += (targetRotX - node.rotation.x) * damping;

        const dim = 0.3 + influence * 0.7;
        material.color.copy(base).multiplyScalar(dim);
        material.emissive.copy(base).multiplyScalar(hover.current ? 0.16 : 0);
    });

    const handleOver = (event) => {
        event.stopPropagation();
        hover.current = true;
        onHover?.(true);
    };
    const handleOut = () => {
        hover.current = false;
        onHover?.(false);
    };

    return <group
        ref={group}
        position={[index * SPACING, 0, 0]}
        rotation={[0.04, BASE_ROTATION, 0]}
        onClick={(event) => { event.stopPropagation(); onPick?.(index); }}
        onPointerOver={handleOver}
        onPointerOut={handleOut}
    >
        <primitive object={prepared} />
    </group>;
}

/** Halo — cincin dekoratif berputar/pudar di belakang model aktif plus ring tipis di lantai. */
function Halo({ accent }) {
    const ring = useRef(null);

    useFrame((state) => {
        const node = ring.current;
        if (!node) return;
        const elapsed = state.clock.elapsedTime;
        node.rotation.z = elapsed * 0.18;
        node.position.y = 0.42 + Math.sin(elapsed * 0.5) * 0.03;
    });

    return <>
        <group ref={ring} position={[ACTIVE_OFFSET, 0.42, -0.9]} rotation={[Math.PI / 2 - 0.12, 0, 0]}>
            <mesh>
                <torusGeometry args={[0.92, 0.02, 16, 128]} />
                <meshStandardMaterial color="#8a6a48" metalness={0.55} roughness={0.22} envMapIntensity={1.5} />
            </mesh>
            <mesh>
                <torusGeometry args={[0.78, 0.007, 12, 128]} />
                <meshBasicMaterial color={accent} transparent opacity={0.7} />
            </mesh>
        </group>
        <mesh position={[ACTIVE_OFFSET, FLOOR_Y + 0.01, 0]} rotation={[-Math.PI / 2, 0, 0]}>
            <ringGeometry args={[0.9, 1.08, 96]} />
            <meshBasicMaterial color={accent} transparent opacity={0.32} side={THREE.DoubleSide} />
        </mesh>
    </>;
}

/** Floor — lantai reflektif (MeshReflectorMaterial) tempat model dipajang. */
function Floor() {
    return <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, FLOOR_Y, 0]}>
        <planeGeometry args={[60, 60]} />
        <MeshReflectorMaterial
            blur={[300, 90]}
            resolution={512}
            mixBlur={0.85}
            mixStrength={1.6}
            roughness={0.6}
            depthScale={0.55}
            minDepthThreshold={0.4}
            maxDepthThreshold={1.3}
            color="#e6ddcb"
            metalness={0.6}
            mirror={0.55}
        />
    </mesh>;
}

/** CameraRig — geser kamera halus mengikuti posisi pointer untuk efek parallax ringan. */
function CameraRig({ pointer }) {
    const { camera } = useThree();

    useFrame((state, delta) => {
        const damping = 1 - Math.pow(0.002, Math.min(delta, 0.05));
        const point = pointer.current || { x: 0, y: 0 };
        camera.position.x += (point.x * 0.22 - camera.position.x) * damping;
        camera.position.y += ((0.5 - point.y * 0.12) - camera.position.y) * damping;
        camera.lookAt(0, 0.05, 0);
    });

    return null;
}

/**
 * Scene — barisan model yang digeser horizontal mengikuti progress scroll (nilai kontinu
 * activeFloat) dengan damping; memetakan tiap model ke <Shoe> di dalam boundary/suspense.
 */
function Scene({ models, progressRef, pointer, onReady, onPick, onHover }) {
    const last = Math.max(1, models.length - 1);
    const startFloat = useRef(Math.round((progressRef?.current ?? 0) * last));
    const activeFloat = useRef(startFloat.current);
    const row = useRef(null);
    const inited = useRef(false);

    useFrame((state, delta) => {
        const target = Math.round((progressRef?.current ?? 0) * last);
        const damping = 1 - Math.pow(0.001, Math.min(delta, 0.05));

        if (row.current && !inited.current) {
            row.current.position.x = ACTIVE_OFFSET - activeFloat.current * SPACING;
            inited.current = true;
        }

        activeFloat.current += (target - activeFloat.current) * damping;

        if (row.current) {
            const targetX = ACTIVE_OFFSET - activeFloat.current * SPACING;
            row.current.position.x += (targetX - row.current.position.x) * damping;
        }
    });

    return <group ref={row}>
        {models.map((model, index) => (
            <ModelBoundary key={model.slug}>
                <Suspense fallback={null}>
                    <Shoe
                        model={model}
                        index={index}
                        activeFloat={activeFloat}
                        pointer={pointer}
                        onReady={index === 0 ? onReady : undefined}
                        onPick={onPick}
                        onHover={onHover}
                    />
                </Suspense>
            </ModelBoundary>
        ))}
    </group>;
}

/**
 * HomeV2Stage — Canvas utama homepage v2. Melacak pointer (kecuali reduced-motion), menjeda
 * frameloop saat di luar viewport, lalu merender scene (model, halo, lantai, camera rig) + environment.
 * @param {object} props { models, progressRef, accent, onReady, onPick }
 */
export default function HomeV2Stage({ models = [], progressRef, accent = '#c98f5a', onReady, onPick }) {
    const host = useRef(null);
    const pointer = useRef({ x: 0, y: 0 });
    const [visible, setVisible] = useState(true);
    const [hovered, setHovered] = useState(false);

    useEffect(() => {
        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)');
        const onPointer = (event) => {
            pointer.current.x = Math.max(-1, Math.min(1, (event.clientX / window.innerWidth) * 2 - 1));
            pointer.current.y = Math.max(-1, Math.min(1, (event.clientY / window.innerHeight) * 2 - 1));
        };
        if (!reduced?.matches) window.addEventListener('pointermove', onPointer, { passive: true });

        const observer = typeof IntersectionObserver !== 'undefined' && host.current
            ? new IntersectionObserver(([entry]) => setVisible(entry.isIntersecting), { rootMargin: '160px' })
            : null;
        if (observer) observer.observe(host.current);

        return () => {
            window.removeEventListener('pointermove', onPointer);
            observer?.disconnect();
        };
    }, []);

    return <div ref={host} className={`hv2-canvas${hovered ? ' is-hovering' : ''}`} aria-hidden="true">
        <Canvas
            dpr={[1, 1.5]}
            frameloop={visible ? 'always' : 'never'}
            camera={{ position: [0, 0.5, 5.6], fov: 30, near: 0.01, far: 60 }}
            gl={{
                alpha: true,
                antialias: true,
                powerPreference: 'high-performance',
                toneMapping: THREE.ACESFilmicToneMapping,
                toneMappingExposure: 1.05,
                outputColorSpace: THREE.SRGBColorSpace,
            }}
        >
            <fog attach="fog" args={['#f0e9db', 5.5, 12]} />

            <ambientLight intensity={0.32} />
            <hemisphereLight args={['#eef1ff', '#efe7d9', 0.5]} />
            <directionalLight position={[4.5, 6, 4]} intensity={2.4} color="#fff4e4" />
            <directionalLight position={[-4, 2.5, -2.5]} intensity={1.3} color={accent} />
            <spotLight position={[0, 7, 2]} angle={0.6} penumbra={1} intensity={2.2} color="#ffffff" distance={22} />

            <Environment resolution={64}>
                <Lightformer intensity={2.2} position={[0, 4, 3]} scale={[8, 3, 1]} color="#fff6ea" />
                <Lightformer intensity={1.1} position={[-4, 1, -2]} scale={[4, 4, 1]} color={accent} />
                <Lightformer intensity={0.8} position={[4, 2, -3]} scale={[3, 3, 1]} color="#8ea1ff" />
            </Environment>

            <Scene models={models} progressRef={progressRef} pointer={pointer} onReady={onReady} onPick={onPick} onHover={setHovered} />
            <Halo accent={accent} />
            <Floor />
            <CameraRig pointer={pointer} />
        </Canvas>
    </div>;
}
