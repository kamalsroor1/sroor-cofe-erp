import test from 'node:test';
import assert from 'node:assert/strict';
import { adjustableStores, defaultAdjustStore, stockInStore } from '../../resources/js/helpers/stockAdjust.js';

const main = { id: 1, name: 'Main' };
const branch = { id: 2, name: 'Branch' };
const item = {
    store_stocks: [
        { store_id: 1, quantity: '5.000' },
        { store_id: 2, quantity: '0.000' },
    ],
};

test('the open branch is adjusted, not the first one that has a stock row', () => {
    assert.equal(defaultAdjustStore(adjustableStores([main, branch], branch), branch), 2);
    assert.equal(stockInStore(item, 2), '0.000');
    assert.equal(stockInStore(item, '1'), '5.000');
});

test('the open branch is offered even when it is only the default one', () => {
    assert.deepEqual(adjustableStores([main], branch), [branch, main]);
    assert.deepEqual(adjustableStores([main, branch], branch), [main, branch]);
});

test('without an open branch the user chooses; no branch is guessed', () => {
    assert.equal(defaultAdjustStore(adjustableStores([main, branch], null), null), null);
    assert.equal(defaultAdjustStore(adjustableStores([main], null), null), 1);
    assert.equal(defaultAdjustStore(adjustableStores([], null), null), null);
});
