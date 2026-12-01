// Local donde el cliente quiere recoger; se recuerda entre páginas
const KEY = 'hikari_local';

export function getPreferredBranch() {
    try {
        const id = Number(localStorage.getItem(KEY));
        return Number.isInteger(id) && id > 0 ? id : null;
    } catch {
        return null;
    }
}

export function setPreferredBranch(id) {
    try {
        if (id) {
            localStorage.setItem(KEY, String(id));
        } else {
            localStorage.removeItem(KEY);
        }
    } catch {
        // Sin almacenamiento: solo no se recuerda
    }
}

// ¿Hay esa vela (aroma y color) en ese local?
export function isInStockAt(inStock, branchId, scent, option, productId = null) {
    return (inStock ?? []).some((row) =>
        (productId === null || row.product_id === productId)
        && row.branch_id === branchId && row.scent === scent && (row.option ?? '') === (option ?? '')
    );
}

export const NOT_IN_BRANCH_NOTICE =
    'Esta vela no se encuentra disponible en este local. Tardaremos 2 días en llevar este producto lo más cercano posible.';
