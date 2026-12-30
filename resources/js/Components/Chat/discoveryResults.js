export const CHAT_DISCOVERY_CARD_LIMIT = 5;

export function splitDiscoveryResults(results, limit = CHAT_DISCOVERY_CARD_LIMIT) {
    const safeResults = Array.isArray(results) ? results : [];
    const safeLimit = Math.max(0, Number.isFinite(Number(limit)) ? Math.floor(Number(limit)) : CHAT_DISCOVERY_CARD_LIMIT);

    return {
        visible: safeResults.slice(0, safeLimit),
        remainingCount: Math.max(0, safeResults.length - safeLimit),
    };
}

function notSpecified(value) {
    return value === null || value === undefined || String(value).trim() === '' ? 'Not specified' : String(value);
}

function joinRecorded(values, separator = ' · ') {
    const present = values.filter((value) => value !== null && value !== undefined && String(value).trim() !== '');
    return present.length ? present.join(separator) : 'Not specified';
}

export function buildListingComparisonRows(listings) {
    const safeListings = Array.isArray(listings) ? listings : [];
    const quantity = (amount, unit) => amount === null || amount === undefined || String(amount).trim() === ''
        ? 'Not specified'
        : unit === null || unit === undefined || String(unit).trim() === ''
            ? `${amount} (unit Not specified)`
            : `${amount} ${unit}`;
    const fields = [
        { label: 'Coffee type', get: (listing) => joinRecorded([listing.coffee_type, listing.variety]) },
        { label: 'Origin', get: (listing) => joinRecorded([listing.origin_country, listing.region, listing.farm]) },
        { label: 'Grade and screen', get: (listing) => `Grade: ${notSpecified(listing.grade)} · Screen: ${notSpecified(listing.screen_size)}` },
        { label: 'Processing', get: (listing) => notSpecified(listing.processing_method) },
        { label: 'Available quantity', get: (listing) => quantity(listing.available_quantity, listing.unit) },
        { label: 'Minimum order', get: (listing) => quantity(listing.minimum_order_quantity, listing.unit) },
        {
            label: 'Price and currency',
            get: (listing) => listing.listing_price === null || listing.listing_price === undefined || listing.listing_price === ''
                ? 'Not specified'
                : `${listing.listing_currency ? `${listing.listing_currency} ${listing.listing_price}` : `${listing.listing_price} · currency Not specified`} / ${notSpecified(listing.unit)}`,
        },
        { label: 'Price basis and Incoterm', get: (listing) => `Basis: ${notSpecified(listing.pricing_basis)} · Incoterm: ${notSpecified(listing.incoterm)}` },
        { label: 'Delivery terms', get: (listing) => `Terms: ${notSpecified(listing.delivery_terms)} · Destination: ${notSpecified(listing.delivery_destination)}` },
        { label: 'Seller and lot', get: (listing) => `Seller: ${notSpecified(listing.seller)} · Lot: ${notSpecified(listing.listing_reference)}` },
    ];

    return fields.map(({ label, get }) => {
        const values = safeListings.map((listing) => get(listing || {}));
        const normalized = values.map((value) => value.trim().toLocaleLowerCase());

        return { label, values, differs: new Set(normalized).size > 1 };
    });
}

function contextKey(userId) {
    return userId === null || userId === undefined || String(userId).trim() === ''
        ? null
        : `bean-origin:market-discovery:${String(userId)}`;
}

export function saveMarketplaceDiscoveryContext(storage, userId, snapshot) {
    const key = contextKey(userId);
    if (!storage || !key || !snapshot || typeof snapshot !== 'object') return false;

    const listingIds = [...new Set((Array.isArray(snapshot.results) ? snapshot.results : [])
        .map((listing) => Number(listing?.listing_id))
        .filter((id) => Number.isSafeInteger(id) && id > 0))];

    if (!listingIds.length) return false;

    try {
        storage.setItem(key, JSON.stringify({
            criteria: snapshot.criteria && typeof snapshot.criteria === 'object' && !Array.isArray(snapshot.criteria)
                ? snapshot.criteria
                : {},
            listingIds,
        }));
        return true;
    } catch {
        return false;
    }
}

export function loadMarketplaceDiscoveryContext(storage, userId) {
    const key = contextKey(userId);
    if (!storage || !key) return null;

    try {
        const saved = storage.getItem(key);
        if (!saved) return null;
        const context = JSON.parse(saved);
        if (!context || !Array.isArray(context.listingIds)) return null;

        return {
            criteria: context.criteria && typeof context.criteria === 'object' && !Array.isArray(context.criteria)
                ? context.criteria
                : {},
            listingIds: context.listingIds
                .map(Number)
                .filter((id) => Number.isSafeInteger(id) && id > 0),
        };
    } catch {
        return null;
    }
}

export function clearMarketplaceDiscoveryContext(storage, userId) {
    const key = contextKey(userId);
    if (!storage || !key) return;

    try {
        storage.removeItem(key);
    } catch {
        // Storage may be unavailable in privacy-restricted browser sessions.
    }
}
