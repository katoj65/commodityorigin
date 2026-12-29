import test from 'node:test';
import assert from 'node:assert/strict';
import { discoveryActionTargets } from '../../resources/js/Pages/Chat/chatDiscoveryRoutes.js';
import {
  chatCartRetryStorageKey,
  clearPendingCartPayload,
  loadPendingCartPayload,
  persistPendingCartPayload,
} from '../../resources/js/Pages/Chat/chatCartRetry.js';

test('discovery actions use the existing listing, sample, purchase and interest routes', () => {
    const listing = { listing_id: 42, can_request_sample: true, can_buy: true };
    const offer = { id: 91, can_express_interest: true };

    assert.deepEqual(discoveryActionTargets(listing, offer), {
        view: ['market.show', 42],
        sample: ['inspection.listing', 42],
        buy: ['buy.listing', 42],
        interest: ['offers.express-interest', 91],
    });
});

test('unsupported sample, purchase and interest actions are omitted', () => {
    assert.deepEqual(discoveryActionTargets({ listing_id: 42, can_request_sample: false, can_buy: false }, { id: 91, can_express_interest: false }), {
        view: ['market.show', 42],
    });
});

test('cart retry storage is isolated by user, discovery snapshot and listing', () => {
  const snapshot = { captured_at: '2026-12-29T10:00:00Z', criteria: { coffee_type: 'Robusta' }, results: [{ listing_id: 7 }] };
  const ownKey = chatCartRetryStorageKey(12, snapshot, 7);

  assert.notEqual(ownKey, chatCartRetryStorageKey(13, snapshot, 7));
  assert.notEqual(ownKey, chatCartRetryStorageKey(12, { ...snapshot, captured_at: '2026-12-29T10:01:00Z' }, 7));
  assert.notEqual(ownKey, chatCartRetryStorageKey(12, snapshot, 8));
});

test('cart retry keeps the original token and quantity across a storage reload', () => {
  const values = new Map();
  const storage = {
    getItem: (key) => values.get(key) ?? null,
    setItem: (key, value) => values.set(key, value),
    removeItem: (key) => values.delete(key),
  };
  const key = chatCartRetryStorageKey(12, { captured_at: 'snapshot-1', criteria: {}, results: [] }, 7);
  const payload = Object.freeze({ cartable_type: 'market', cartable_id: 7, quantity: 12.5, submission_token: 'retry-token-1' });

  assert.equal(persistPendingCartPayload(storage, key, payload), true);
  const afterRefresh = loadPendingCartPayload(storage, key, 7);
  assert.deepEqual({ ...afterRefresh }, payload);
  assert.equal(Object.isFrozen(afterRefresh), true);
  assert.equal(loadPendingCartPayload(storage, key, 8), null);
  assert.equal(clearPendingCartPayload(storage, key), true);
  assert.equal(loadPendingCartPayload(storage, key, 7), null);
});
