/**
 * Shared client-side decimal normalization and manifest weight sync helpers
 * used across both shipment create and edit forms.
 */
export function normalizeDecimalInput(value) {
    if (value === null || value === undefined) return '';
    let clean = String(value).replace(/\s+/g, '');
    if (clean === '') return '';

    const dotCount = (clean.match(/\./g) || []).length;
    const commaCount = (clean.match(/,/g) || []).length;

    if (dotCount > 0 && commaCount > 0) {
        const lastDot = clean.lastIndexOf('.');
        const lastComma = clean.lastIndexOf(',');
        if (lastComma > lastDot) {
            clean = clean.replace(/\./g, '').replace(',', '.');
        } else {
            clean = clean.replace(/,/g, '');
        }
    } else if (commaCount === 1) {
        clean = clean.replace(',', '.');
    } else if (commaCount > 1) {
        clean = clean.replace(/,/g, '');
    } else if (dotCount > 1) {
        clean = clean.replace(/\./g, '');
    }

    return clean;
}

export function parseNormalizedNumber(value) {
    const normalized = normalizeDecimalInput(value);
    if (!normalized) return 0;
    const num = Number(normalized);
    return Number.isFinite(num) && num > 0 ? num : 0;
}

export function formatKgValue(num) {
    if (!Number.isFinite(num) || num <= 0) return '';
    const rounded = Math.round(num * 100) / 100;
    return String(rounded);
}

export function createManifestStateMixin(initialItems = [], initialWeightKg = '') {
    const normalizedInitialItems = Array.isArray(initialItems) && initialItems.length > 0
        ? initialItems.map((row) => ({
            description: String(row.item_description ?? row.description ?? ''),
            qty: row.quantity ?? row.qty ?? 1,
            weight: row.weight_kg !== undefined && row.weight_kg !== null && row.weight_kg !== ''
                ? formatKgValue(Number(normalizeDecimalInput(row.weight_kg))) || String(row.weight_kg)
                : String(row.weight ?? ''),
            hs: String(row.hs_code ?? row.hs ?? ''),
        }))
        : [{ description: '', qty: 1, weight: '', hs: '' }];

    const initialMainKg = parseNormalizedNumber(initialWeightKg);
    const initialItemsTotalKg = normalizedInitialItems.reduce((sum, item) => sum + parseNormalizedNumber(item.weight), 0);
    const startsDivergent = initialMainKg > 0 && initialItemsTotalKg > 0 && Math.abs(initialMainKg - initialItemsTotalKg) > 0.05;

    return {
        weightKg: initialWeightKg !== null && initialWeightKg !== undefined ? String(initialWeightKg) : '',
        manifestItems: normalizedInitialItems,
        manualWeightOverride: startsDivergent,
        wasAutoSynced: false,

        normalizeDecimalInput,

        get parsedWeightKg() {
            return parseNormalizedNumber(this.weightKg);
        },

        get manifestTotalQty() {
            return this.manifestItems.reduce((sum, item) => {
                const hasContent = String(item.description || '').trim() !== '' || parseNormalizedNumber(item.weight) > 0;
                if (!hasContent) return sum;
                const q = parseInt(item.qty, 10);
                return sum + (Number.isFinite(q) && q > 0 ? q : 1);
            }, 0);
        },

        get manifestTotalWeightKg() {
            const total = this.manifestItems.reduce((sum, item) => sum + parseNormalizedNumber(item.weight), 0);
            return Math.round(total * 100) / 100;
        },

        get formattedManifestTotalKg() {
            return this.manifestTotalWeightKg.toLocaleString(undefined, {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2,
            });
        },

        get isWeightDivergent() {
            if (this.manifestTotalWeightKg <= 0) return false;
            return Math.abs(this.parsedWeightKg - this.manifestTotalWeightKg) > 0.05;
        },

        onMainWeightInput() {
            const current = this.parsedWeightKg;
            if (this.manifestTotalWeightKg > 0 && Math.abs(current - this.manifestTotalWeightKg) > 0.05) {
                this.manualWeightOverride = true;
            } else {
                this.manualWeightOverride = false;
            }
            this.wasAutoSynced = false;
        },

        onManifestWeightChange() {
            const total = this.manifestTotalWeightKg;
            if (!this.manualWeightOverride && total > 0) {
                this.weightKg = formatKgValue(total);
                this.wasAutoSynced = true;
            } else if (!this.manualWeightOverride && total === 0 && this.wasAutoSynced) {
                this.weightKg = '';
                this.wasAutoSynced = false;
            }
        },

        syncMainWeightFromManifest() {
            if (this.manifestTotalWeightKg > 0) {
                this.weightKg = formatKgValue(this.manifestTotalWeightKg);
                this.manualWeightOverride = false;
                this.wasAutoSynced = true;
            }
        },

        addManifestItem() {
            this.manifestItems.push({ description: '', qty: 1, weight: '', hs: '' });
        },

        removeManifestItem(idx) {
            if (this.manifestItems.length <= 1) return;
            this.manifestItems.splice(idx, 1);
            this.onManifestWeightChange();
        },

        normalizeBeforeSubmit() {
            this.weightKg = normalizeDecimalInput(this.weightKg);
            this.manifestItems.forEach((item) => {
                item.weight = normalizeDecimalInput(item.weight);
                item.hs = (item.hs || '').replace(/\s+/g, '').toUpperCase();
            });
        },
    };
}

/**
 * Attach mixin preserving property getters/setters onto an Alpine component object.
 */
export function attachManifestState(target, initialItems = [], initialWeightKg = '') {
    const mixin = createManifestStateMixin(initialItems, initialWeightKg);
    return Object.defineProperties(target, Object.getOwnPropertyDescriptors(mixin));
}
