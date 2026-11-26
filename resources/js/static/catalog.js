import catalog from '../../data/catalog.json';

export const MODELS = catalog.models;
export const ELEMENTS = catalog.elements;
export const MODEL_ELEMENTS = catalog.model_elements;
export const SIZE_CHART = catalog.size_chart;

export const findModel = (slug) => MODELS.find((model) => model.slug === slug || model.previewSlug === slug) || null;

export const getModel = (slug) => findModel(slug) || MODELS[0];

export const getProduct = (slug) => {
    const model = findModel(slug);

    if (!model) return null;

    return {
        ...model,
        highlights: catalog.highlights,
        sizes: catalog.sizes,
        lead_time: catalog.lead_time,
    };
};

export const PRESETS = MODELS.map((model) => ({
    ...model,
    preset_variants: [
        { n: `Classic ${model.name}`, p: model.price },
        { n: 'Heritage Edition', p: model.price + 180000 },
        { n: 'Daily Pack + Care Kit', p: model.price + 250000 },
    ],
}));

/* Elemen katalog (Sketch) -> kategori mesh 3D yang dipakai configurator DB. */
const ELEMENT_TO_CATEGORY = {
    kulit: 'material_upper',
    'benang-kulit': 'stitching',
    'benang-outsole': 'stitching',
    eyelet: 'hardware',
    'panel-chelsea': 'material_upper',
    tali: 'laces',
    'storm-welt': 'sole',
    outsole: 'sole',
};

const ELEMENT_TO_MESH = {
    kulit: 'mesh_upper',
    'benang-kulit': 'mesh_stitching',
    'benang-outsole': 'mesh_stitching',
    eyelet: 'mesh_hardware',
    'panel-chelsea': 'mesh_upper',
    tali: 'mesh_laces',
    'storm-welt': 'mesh_sole',
    outsole: 'mesh_sole',
};

export const CATEGORY_LABELS = {
    material_upper: 'Kulit Upper',
    sole: 'Sol Luar',
    insole: 'Sol Dalam',
    laces: 'Tali Sepatu',
    hardware: 'Aksesoris Logam',
    stitching: 'Warna Jahitan',
};

/**
 * Props untuk halaman Product/Show (configurator 3D) dari katalog JSON.
 * Dipakai SPA statis / fallback katalog karena tidak ada baris DB.
 */
export const getConfiguratorData = (slug) => {
    const model = findModel(slug);

    if (!model) return null;

    const elementSlugs = MODEL_ELEMENTS[model.slug] || [];
    const options = {};

    elementSlugs.forEach((elementSlug) => {
        const category = ELEMENT_TO_CATEGORY[elementSlug];
        const element = ELEMENTS.find((item) => item.slug === elementSlug);

        if (!category || !element) return;

        options[category] = options[category] || [];

        (element.defaults || []).forEach((choice, index) => {
            options[category].push({
                id: `${elementSlug}-${index}`,
                name: `${elementSlug}-${index}`,
                display_name: choice.n,
                mesh_target: ELEMENT_TO_MESH[elementSlug] || `mesh_${category}`,
                price_addition: Number(choice.p) || 0,
                hex_color: choice.c || null,
                roughness: null,
                metalness: null,
                texture_path: null,
                sort_order: index,
                is_default: options[category].length === 1,
            });
        });
    });

    return {
        product: {
            id: model.slug,
            // Layer config & mask foto disimpan per folder previewSlug
            // (mis. "leather-boot"), bukan slug katalog ("boots").
            slug: model.previewSlug || model.slug,
            name: model.name,
            description: model.desc,
            base_price: model.price,
            thumbnail: model.image,
            glb_model_path: model.glb,
        },
        category_labels: CATEGORY_LABELS,
        customization_options: options,
    };
};
