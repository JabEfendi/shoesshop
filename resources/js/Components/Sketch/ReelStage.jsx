/**
 * resources/js/Components/Sketch/ReelStage.jsx
 * Stage WebGL sinematik untuk /sketch/custom: shader fullscreen yang memberi efek parallax, grade film, dan transisi dissolve antar model.
 */
import { useEffect, useRef } from 'react';
import { Canvas, useFrame, useThree } from '@react-three/fiber';
import * as THREE from 'three';

/*
 * Cinematic WebGL stage for /sketch/custom.
 *
 * A single full-screen quad samples the active model photo and fakes a depth
 * pass from luminance + a radial mask, so the still drifts in parallax under
 * the pointer and scroll. Chromatic aberration, warm grade, scanlines, film
 * grain and a vignette sell the "projected film still" look. When the active
 * model changes the two textures dissolve through a blocky noise wipe.
 *
 * Rendered in its own lazy chunk; pointer/scroll work is skipped for reduced
 * motion and the parent pauses the frameloop when the stage scrolls away.
 */

const VERT = /* glsl */ `
varying vec2 vUv;
void main() {
    vUv = uv;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
}
`;

const FRAG = /* glsl */ `
varying vec2 vUv;
uniform sampler2D uTexA;
uniform sampler2D uTexB;
uniform float uMix;
uniform float uTime;
uniform float uScroll;
uniform float uPointerX;
uniform float uPointerY;
uniform vec2 uRes;
uniform float uAspectA;
uniform float uAspectB;
uniform float uMotion;

float hash(vec2 p) {
    return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453123);
}

vec2 coverUv(vec2 uv, float imgAspect) {
    float screenAspect = uRes.x / max(uRes.y, 1.0);
    float a = max(imgAspect, 0.0001);
    vec2 ratio = vec2(
        min(screenAspect / a, 1.0),
        min(a / max(screenAspect, 0.0001), 1.0)
    );
    return (uv - 0.5) * ratio + 0.5;
}

float luma(vec3 c) {
    return dot(c, vec3(0.299, 0.587, 0.114));
}

void main() {
    vec2 uv = vUv;

    vec3 baseA = texture2D(uTexA, coverUv(uv, uAspectA)).rgb;
    float depth = smoothstep(0.12, 0.92, luma(baseA)) * 0.68
                + 0.32 * (1.0 - length(uv - 0.5));

    vec2 par = vec2(uPointerX, uPointerY) * 0.05 * (depth - 0.4);
    par.y += uScroll * 0.07;
    par *= uMotion;

    float ca = (0.0012 + 0.0038 * length(uv - 0.5) + 0.002 * depth) * uMotion;

    vec2 uvA = coverUv(uv + par, uAspectA);
    vec3 col;
    col.r = texture2D(uTexA, uvA + vec2(ca, 0.0)).r;
    col.g = texture2D(uTexA, uvA).g;
    col.b = texture2D(uTexA, uvA - vec2(ca, 0.0)).b;

    vec2 uvB = coverUv(uv + par, uAspectB);
    vec3 colB;
    colB.r = texture2D(uTexB, uvB + vec2(ca, 0.0)).r;
    colB.g = texture2D(uTexB, uvB).g;
    colB.b = texture2D(uTexB, uvB - vec2(ca, 0.0)).b;
    float noise = hash(floor(uv * uRes * 0.35));
    float m = smoothstep(0.0, 1.0, clamp(uMix * 1.2 - noise * 0.25, 0.0, 1.0)) * step(0.001, uMix);
    col = mix(col, colB, m);

    col = pow(max(col, vec3(0.0)), vec3(0.92));
    col *= vec3(1.05, 1.0, 0.92);
    col = mix(vec3(luma(col)), col, 1.08);
    col *= 0.72;

    float vig = 1.0 - smoothstep(0.28, 0.95, length((uv - 0.5) * vec2(1.0, 1.12)));
    col *= 0.5 + 0.62 * vig;

    col *= 0.965 + 0.035 * sin(uv.y * uRes.y * 1.4 + uTime * 1.5);
    float g = hash(uv * uRes * 0.7 + uTime * 60.0) - 0.5;
    col += g * 0.06 * uMotion;
    col *= 0.985 + 0.015 * sin(uTime * 7.0) * uMotion;

    gl_FragColor = vec4(clamp(col, 0.0, 1.0), 1.0);
}
`;

/**
 * StagePlane — quad fullscreen dengan shader: memparallaxkan foto aktif dari luminance+mask,
 * menerapkan chromatic aberration, grade hangat, scanline, grain, vignette, dan transisi
 * dissolve berbasis noise saat ganti model. Memuat dua tekstur (uTexA/uTexB) untuk crossfade.
 */
function StagePlane({ src, reduced }) {
    const { size, viewport } = useThree();
    const uniforms = useRef({
        uTexA: { value: null },
        uTexB: { value: null },
        uMix: { value: 0 },
        uTime: { value: 0 },
        uScroll: { value: 0 },
        uPointerX: { value: 0 },
        uPointerY: { value: 0 },
        uRes: { value: new THREE.Vector2(1, 1) },
        uAspectA: { value: 1.6 },
        uAspectB: { value: 1.6 },
        uMotion: { value: reduced ? 0 : 1 },
    }).current;

    const mixing = useRef(false);
    const pointer = useRef({ x: 0, y: 0 });

    useEffect(() => {
        if (reduced) return undefined;
        const onMove = (event) => {
            pointer.current.x = Math.max(-1, Math.min(1, (event.clientX / window.innerWidth) * 2 - 1));
            pointer.current.y = Math.max(-1, Math.min(1, (event.clientY / window.innerHeight) * 2 - 1));
        };
        const onLeave = () => { pointer.current.x = 0; pointer.current.y = 0; };
        window.addEventListener('pointermove', onMove, { passive: true });
        window.addEventListener('blur', onLeave);
        return () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('blur', onLeave);
        };
    }, [reduced]);

    useEffect(() => {
        if (!src) return undefined;
        let cancelled = false;
        const loader = new THREE.TextureLoader();
        loader.load(src, (tex) => {
            if (cancelled) { tex.dispose(); return; }
            tex.wrapS = THREE.ClampToEdgeWrapping;
            tex.wrapT = THREE.ClampToEdgeWrapping;
            tex.minFilter = THREE.LinearFilter;
            tex.magFilter = THREE.LinearFilter;
            tex.generateMipmaps = false;
            const aspect = (tex.image?.width || 1.6) / (tex.image?.height || 1);

            if (!uniforms.uTexA.value) {
                uniforms.uTexA.value = tex;
                uniforms.uAspectA.value = aspect;
                return;
            }
            uniforms.uTexB.value?.dispose();
            uniforms.uTexB.value = tex;
            uniforms.uAspectB.value = aspect;
            uniforms.uMix.value = 0;
            mixing.current = true;
        });
        return () => { cancelled = true; };
    }, [src, uniforms]);

    useEffect(() => () => {
        uniforms.uTexA.value?.dispose();
        uniforms.uTexB.value?.dispose();
    }, [uniforms]);

    useFrame((state, delta) => {
        const step = Math.min(delta, 0.05);
        const u = uniforms;
        if (!reduced) u.uTime.value = state.clock.elapsedTime;
        const ease = Math.min(1, step * 6);
        u.uPointerX.value += (pointer.current.x - u.uPointerX.value) * ease;
        u.uPointerY.value += (pointer.current.y - u.uPointerY.value) * ease;
        u.uScroll.value = reduced ? 0 : Math.min(1.2, (window.scrollY || 0) / Math.max(window.innerHeight, 1));
        u.uRes.value.set(state.size.width, state.size.height);

        if (mixing.current) {
            const next = u.uMix.value + step * 1.7;
            if (next >= 1) {
                u.uTexA.value?.dispose();
                u.uTexA.value = u.uTexB.value;
                u.uAspectA.value = u.uAspectB.value;
                u.uTexB.value = null;
                u.uMix.value = 0;
                mixing.current = false;
            } else {
                u.uMix.value = next;
            }
        }
    });

    return (
        <mesh scale={[viewport.width, viewport.height, 1]} frustumCulled={false}>
            <planeGeometry args={[1, 1]} />
            <shaderMaterial
                uniforms={uniforms}
                vertexShader={VERT}
                fragmentShader={FRAG}
                depthTest={false}
                depthWrite={false}
                toneMapped={false}
            />
        </mesh>
    );
}

/**
 * ReelStage — Canvas ortografis fullscreen yang merender StagePlane. Frameloop hanya jalan
 * bila `active`; efek pointer/matikan gerak mengikuti prefers-reduced-motion.
 * @param {object} props { src, active }
 */
export default function ReelStage({ src, active = true }) {
    const reduced = useRef(
        typeof window !== 'undefined' &&
        window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ).current;

    return (
        <div className="reel-stage-canvas" aria-hidden="true">
            <Canvas
                frameloop={active ? 'always' : 'never'}
                dpr={[1, 1.6]}
                orthographic
                camera={{ position: [0, 0, 1], zoom: 1, near: 0.1, far: 10 }}
                gl={{ antialias: false, alpha: false, powerPreference: 'high-performance' }}
            >
                <StagePlane src={src} reduced={reduced} />
            </Canvas>
        </div>
    );
}
