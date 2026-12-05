// Lectura de importes de la calculadora. Ejecutar con: npm run test:js
import test from 'node:test'
import assert from 'node:assert/strict'
import { IMPORTE_MAXIMO, formatearImporte, parseImporte, posicionCursor } from '../../resources/js/lib/importe.js'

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

test('los puntos de miles aparecen solos al escribir', () => {
    const casos = {
        '1': '1',
        '1000': '1.000',
        '10000': '10.000',
        '123456': '123.456',
        '1234567': '1.234.567',
        '1000000000': '1.000.000.000',
        '1000000000000': '1.000.000.000.000',
        '123456789012345': '123.456.789.012.345',
        // Un punto escrito a mano se descarta y se vuelve a poner donde toca.
        '1.0000': '10.000',
        '40.000': '40.000',
        // Decimales con coma, máximo dos.
        '12,5': '12,5',
        '12,567': '12,56',
        '40.000,00': '40.000,00',
        ',5': '0,5',
        '007': '7',
    }
    for (const [escrito, esperado] of Object.entries(casos)) {
        assert.deepEqual(formatearImporte(escrito), { texto: esperado, excede: false }, escrito)
    }
})

test('ignora letras y símbolos', () => {
    assert.equal(formatearImporte('abc').texto, '')
    assert.equal(formatearImporte('1a2b3€').texto, '123')
    assert.equal(formatearImporte('diez mil').texto, '')
    assert.equal(formatearImporte('').texto, '')
})

test('no deja pasar de mil billones de euros (10^15)', () => {
    assert.equal(IMPORTE_MAXIMO, 1_000_000_000_000_000)
    assert.equal(formatearImporte('1000000000000').excede, false) // 1 billón (1 «trillion» inglés)
    assert.equal(formatearImporte('999999999999999').excede, false)
    assert.equal(formatearImporte('1000000000000000').excede, false)
    assert.equal(formatearImporte('1000000000000001').excede, true)
    assert.equal(formatearImporte('99999999999999999999').excede, true)
    assert.equal(formatearImporte('1000000000000000,5').excede, true)
    // El máximo se puede cambiar (viene de config/calculadora.php).
    assert.equal(formatearImporte('2000', 1500).excede, true)
    assert.equal(formatearImporte('1500', 1500).excede, false)
})

test('lo que se muestra al escribir se lee igual que lo escrito', () => {
    for (const numero of ['1', '999', '1000', '40000', '123456', '1000000000', '1000000000000000']) {
        assert.equal(parseImporte(formatearImporte(numero).texto), Number(numero), numero)
    }
    assert.equal(parseImporte(formatearImporte('40000,5').texto), 40000.5)
})

test('el cursor se queda detrás de las mismas cifras tras reformatear', () => {
    assert.equal(posicionCursor('1.239.456', 4), 5) // detrás del 9, antes del punto
    assert.equal(posicionCursor('12.390.456', 5), 6)
    assert.equal(posicionCursor('10.000', 0), 0)
    assert.equal(posicionCursor('10.000', 9), 6)
    assert.equal(posicionCursor('0,5', 2), 2)
})
