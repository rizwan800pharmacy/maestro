import { readFile } from 'node:fs/promises';
import assert from 'node:assert/strict';
import ts from 'typescript';
const source = await readFile(new URL('../packages/contracts/src/catalog.ts', import.meta.url), 'utf8');
const compiled = ts.transpileModule(source, { compilerOptions: { module: ts.ModuleKind.ESNext } }).outputText;
const { warehouses } = await import(`data:text/javascript;base64,${Buffer.from(compiled).toString('base64')}`);
assert.equal(new Set(warehouses.map(w => w.id)).size, warehouses.length, 'Warehouse references must be unique');
for (const w of warehouses) {
  assert.ok(w.available >= 0 && w.available <= w.total, `${w.id}: capacity must not exceed total`);
  assert.ok(w.rate === null || w.rate > 0, `${w.id}: unknown rates must be null, never an ambiguous zero`);
  await readFile(new URL(`../apps/web/public/assets/${w.image}`, import.meta.url));
}
const published = warehouses.filter(w => w.status === 'Published');
assert.equal(published.length, 4, 'Published dashboard count must reconcile');
assert.equal(published.reduce((sum,w) => sum + w.available, 0), 9250, 'Dashboard capacity must reconcile');
assert.equal(warehouses.filter(w => w.status === 'Under review').length, 1, 'Approval backlog must reconcile');
console.log('Fixture integrity checks passed: capacities, price nulls, unique IDs, assets and dashboard reconciliation.');
