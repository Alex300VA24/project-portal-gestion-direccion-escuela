import test from 'node:test';
import assert from 'node:assert/strict';
import { SeleccionMultiple } from '../../../../resources/js/gestion-horarios/seleccion-multiple.mjs';

test('el arrastre marca una sola vez cada elemento y conserva el sentido inicial', () => {
    const selection = new SeleccionMultiple();
    assert.equal(selection.start('a', false), true);
    assert.equal(selection.visit('b'), true);
    assert.equal(selection.visit('b'), null);
    assert.equal(selection.visit('a'), null);
    assert.equal(selection.visit('c'), true);
    assert.equal(selection.start('c', true), false);
    assert.equal(selection.visit('b'), false);
    assert.equal(selection.visit('c'), null);
});

test('Shift selecciona rangos en ambas direcciones', () => {
    const selection = new SeleccionMultiple();
    selection.anchor = 'b';
    assert.deepEqual(selection.range(['a', 'b', 'c', 'd'], 'd'), ['b', 'c', 'd']);
    assert.deepEqual(selection.range(['a', 'b', 'c', 'd'], 'a'), ['a', 'b']);
    assert.deepEqual(selection.range(['c', 'd'], 'd'), ['d']);
});
