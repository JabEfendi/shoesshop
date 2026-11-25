import { useState } from 'react';

const DEFAULT_VARIANTS = [
    { name: 'Brown', hex: '#5F4A42' },
    { name: 'Black', hex: '#1A1A1A' },
    { name: 'Cognac', hex: '#A17A5A' },
];

export function resolveVariants(product) {
    const list = product?.color_variants || product?.variants || DEFAULT_VARIANTS;
    return list.filter((v) => v && v.hex);
}

export default function ColorSwatches({
    product,
    variants: variantsProp,
    value,
    onChange,
    large = false,
    showLabel = false,
}) {
    const variants = variantsProp?.length ? variantsProp : resolveVariants(product);
    const [internal, setInternal] = useState(0);
    const active = value ?? internal;
    const current = variants[active] || variants[0];

    if (!variants.length) return null;

    const select = (index) => {
        setInternal(index);
        onChange?.(index);
    };

    return (
        <div className="hm-swatches-wrap">
            <div className={`hm-swatches${large ? ' hm-swatches--lg' : ''}`} role="radiogroup" aria-label="Pilih warna">
                {variants.map((v, i) => (
                    <button
                        key={`${v.name}-${v.hex}`}
                        type="button"
                        role="radio"
                        aria-checked={i === active}
                        aria-label={v.name}
                        title={v.name}
                        className={`hm-swatch${i === active ? ' is-active' : ''}`}
                        style={{ background: v.hex }}
                        onClick={() => select(i)}
                    />
                ))}
            </div>
            {showLabel && current && <span className="hm-swatches-label">{current.name}</span>}
        </div>
    );
}
