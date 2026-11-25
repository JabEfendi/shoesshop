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
