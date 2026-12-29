/**
 * Which branch a stock adjustment changes. The server refuses a branch the user may not access;
 * the screen offers only their own, and never falls back to some other branch.
 */

/** The user's branches; the open one may be missing from the list (a default branch that is not assigned). */
export function adjustableStores(stores, currentStore) {
    const list = Array.isArray(stores) ? stores : [];
    const known = currentStore?.id && !list.some((store) => String(store.id) === String(currentStore.id));
    return known ? [currentStore, ...list] : list;
}

/** The open branch, or the only one. Null = the user has to choose. */
export function defaultAdjustStore(stores, currentStore) {
    if (currentStore?.id) return currentStore.id;
    return stores.length === 1 ? stores[0].id : null;
}

export function stockInStore(item, storeId) {
    const row = item?.store_stocks?.find((stock) => String(stock.store_id) === String(storeId));
    return row?.quantity ?? 0;
}
