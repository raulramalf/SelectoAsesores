// Lectura de importes de la calculadora. Ejecutar con: npm run test:js
import test from 'node:test'
import assert from 'node:assert/strict'
import { parseImporte } from '../../resources/js/lib/importe.js'

test('entiende los importes escritos a la española', () => {
    const casos = {
        '40000': 40000,
        '40.000': 40000,
        '40 000': 40000,
        '1.000.000': 1000000,
        '40.000,50': 40000.5,
        '40000,5': 40000.5,
        '10,50': 10.5,
        '10.5': 10.5,
        '0,99': 0.99,
        '12000 €': 12000,
        '12.000€': 12000,
        '0': 0,
    }
    for (const [escrito, esperado] of Object.entries(casos)) {
        assert.equal(parseImporte(escrito), esperado, escrito)
    }
})

test('«10.000» ya no se lee como 10 euros', () => {
    assert.equal(parseImporte('10.000'), 10000)
    assert.equal(parseImporte('10.000,00'), 10000)
})

test('un campo vacío es null y lo que no es un número es NaN', () => {
    assert.equal(parseImporte(''), null)
    assert.equal(parseImporte('   '), null)
    assert.equal(parseImporte(null), null)
    for (const raro of ['abc', '12a', '1,2,3', '1.2.3', '10..000', '1.00.000,5', '--5', '1e4']) {
        assert.ok(Number.isNaN(parseImporte(raro)), raro)
    }
})

test('deja pasar un número que ya lo es', () => {
    assert.equal(parseImporte(5000), 5000)
    assert.ok(Number.isNaN(parseImporte(Number.POSITIVE_INFINITY)))
})
