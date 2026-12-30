import assert from 'node:assert/strict';
import test from 'node:test';
import {
    buildListingComparisonRows,
    clearMarketplaceDiscoveryContext,
    loadMarketplaceDiscoveryContext,
    saveMarketplaceDiscoveryContext,
    splitDiscoveryResults,
} from '../../resources/js/Components/Chat/discoveryResults.js';

function results(count) {
    return Array.from({ length: count }, (_, index) => ({ listing_id: index + 1 }));
}

test('shows all five results when there are five matches', () => {
    const page = splitDiscoveryResults(results(5));
    assert.equal(page.visible.length, 5);
    assert.equal(page.remainingCount, 0);
});

test('shows five and counts one additional result when there are six matches', () => {
    const page = splitDiscoveryResults(results(6));
    assert.deepEqual(page.visible.map((listing) => listing.listing_id), [1, 2, 3, 4, 5]);
    assert.equal(page.remainingCount, 1);
});

test('shows the top five in existing order and counts ten additional results out of fifteen', () => {
    const page = splitDiscoveryResults(results(15));
    assert.deepEqual(page.visible.map((listing) => listing.listing_id), [1, 2, 3, 4, 5]);
    assert.equal(page.remainingCount, 10);
});

test('preserves criteria and the full eligible result set for the same user only', () => {
    const values = new Map();
    const storage = {
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, value),
        removeItem: (key) => values.delete(key),
    };
    const snapshot = {
        criteria: { coffee_type: 'Robusta', grade: 'AA', origin_country: 'Uganda' },
        results: results(15),
    };

    assert.equal(saveMarketplaceDiscoveryContext(storage, 7, snapshot), true);
    assert.deepEqual(loadMarketplaceDiscoveryContext(storage, 7), {
        criteria: snapshot.criteria,
        listingIds: results(15).map((listing) => listing.listing_id),
    });
    assert.equal(loadMarketplaceDiscoveryContext(storage, 8), null);

    clearMarketplaceDiscoveryContext(storage, 7);
    assert.equal(loadMarketplaceDiscoveryContext(storage, 7), null);
});

test('compares two listings and marks differing grades and prices without changing recorded values', () => {
    const rows = buildListingComparisonRows([
        { coffee_type: 'Robusta', origin_country: 'Uganda', grade: 'AA', screen_size: '18', listing_price: '7.50', listing_currency: 'USD', unit: 'kg' },
        { coffee_type: 'Robusta', origin_country: 'Uganda', grade: 'AB', screen_size: '15', listing_price: '8.25', listing_currency: 'USD', unit: 'kg' },
    ]);

    assert.equal(rows.find((row) => row.label === 'Coffee type').differs, false);
    assert.equal(rows.find((row) => row.label === 'Origin').differs, false);
    assert.equal(rows.find((row) => row.label === 'Grade and screen').differs, true);
    assert.equal(rows.find((row) => row.label === 'Grade and screen').values[0], 'Grade: AA · Screen: 18');
    assert.equal(rows.find((row) => row.label === 'Price and currency').differs, true);
    assert.equal(rows.find((row) => row.label === 'Price and currency').values[1], 'USD 8.25 / kg');
});

test('compares three listings and labels missing specifications without inventing terms', () => {
    const rows = buildListingComparisonRows([
        { coffee_type: 'Arabica', origin_country: 'Uganda', grade: 'AA', listing_price: 9.1, listing_currency: 'USD', unit: 'kg' },
        { coffee_type: 'Arabica', origin_country: 'Uganda', grade: 'AA', listing_price: 9.1, listing_currency: 'USD', unit: 'kg' },
        { coffee_type: 'Arabica', origin_country: 'Ethiopia', grade: 'A+', listing_price: 10, listing_currency: 'USD', unit: 'kg', incoterm: 'FOB' },
    ]);

    assert.equal(rows.find((row) => row.label === 'Origin').differs, true);
    assert.equal(rows.find((row) => row.label === 'Grade and screen').differs, true);
    assert.equal(rows.find((row) => row.label === 'Price and currency').differs, true);
    assert.deepEqual(rows.find((row) => row.label === 'Processing').values, [
        'Not specified', 'Not specified', 'Not specified',
    ]);
    assert.deepEqual(rows.find((row) => row.label === 'Price basis and Incoterm').values, [
        'Basis: Not specified · Incoterm: Not specified',
        'Basis: Not specified · Incoterm: Not specified',
        'Basis: Not specified · Incoterm: FOB',
    ]);
    assert.equal(rows.find((row) => row.label === 'Available quantity').values[0], 'Not specified');
});
