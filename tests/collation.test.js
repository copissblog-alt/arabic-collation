import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { sort, sortBy, letter, group } from '../js/index.js';

const names = JSON.parse(readFileSync(new URL('./names.json', import.meta.url)));
const expected = JSON.parse(readFileSync(new URL('./expected.json', import.meta.url)));

test('same order as PHP Collator (tests/expected.json)', () => {
  assert.deepEqual(sort(names), expected);
  assert.deepEqual(sortBy(names.map(name => ({ name })), 'name').map(r => r.name), expected);
});

test('plain sort() splits the alef group', () => {
  const naive = [...names].sort();
  assert.ok(naive.indexOf('احمد') > naive.indexOf('إياد'));
});

test('letters and groups', () => {
  assert.equal(letter('إياد'), 'ا');
  assert.equal(letter('عُلا'), 'ع');
  assert.equal(letter('zaid'), 'Z');
  assert.equal(letter('2024'), '#');
  const g = group(names);
  assert.equal(g.get('ا').length, 8);
  assert.deepEqual([...g.keys()].at(0), '#');
});
