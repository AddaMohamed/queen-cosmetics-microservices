import assert from 'node:assert/strict';
import { test } from 'node:test';
import { orderKey } from '../src/lib/orderKey.js';

const items = [{ id: 1, variant_id: null, quantity: 2 }];
let n = 0;
const next = () => `cle-${++n}`;

test('same client and same cart keep the same key (double click, lost answer)', () => {
  const first = orderKey(null, 7, items, next);
  assert.equal(orderKey(first, 7, [...items], next).key, first.key);
});

test('a changed cart or another client gets a new key', () => {
  const first = orderKey(null, 7, items, next);
  assert.notEqual(orderKey(first, 7, [{ ...items[0], quantity: 3 }], next).key, first.key);
  assert.notEqual(orderKey(first, 8, items, next).key, first.key);
});

test('the default key is a uuid, as the API requires', () => {
  assert.match(orderKey(null, 7, items).key, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
});

test('works without crypto.randomUUID (site opened over http on a network address)', (t) => {
  t.mock.method(crypto, 'randomUUID', undefined);
  assert.match(orderKey(null, 7, items).key, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
});
