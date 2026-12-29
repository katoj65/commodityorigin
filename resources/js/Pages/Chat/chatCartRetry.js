export function chatCartRetryStorageKey(userId, snapshot, listingId) {
    const scope = JSON.stringify([
        snapshot?.captured_at ?? null,
        snapshot?.criteria ?? {},
        (snapshot?.results ?? []).map((listing) => listing?.listing_reference ?? listing?.listing_id ?? null),
    ]);

    return `bean-origin:chat-cart-add:v1:${String(userId)}:${encodeURIComponent(scope)}:${String(listingId)}`;
}

export function loadPendingCartPayload(storage, key, listingId) {
    try {
        const saved = storage.getItem(key);
        if (!saved) return null;
        const payload = JSON.parse(saved);
        if (payload?.cartable_type !== 'market'
            || Number(payload.cartable_id) !== Number(listingId)
            || typeof payload.submission_token !== 'string'
            || !Number.isFinite(Number(payload.quantity))
            || Number(payload.quantity) <= 0) return null;

        return Object.freeze({
            cartable_type: 'market',
            cartable_id: Number(payload.cartable_id),
            quantity: Number(payload.quantity),
            submission_token: payload.submission_token,
        });
    } catch {
        return null;
    }
}

export function persistPendingCartPayload(storage, key, payload) {
    try {
        storage.setItem(key, JSON.stringify(payload));
        return true;
    } catch {
        return false;
    }
}

export function clearPendingCartPayload(storage, key) {
    try {
        storage.removeItem(key);
        return true;
    } catch {
        return false;
    }
}
