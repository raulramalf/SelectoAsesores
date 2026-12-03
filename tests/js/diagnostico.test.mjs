// Reglas del test de orden fiscal. Ejecutar con: npm run test:js
import test from 'node:test'
import assert from 'node:assert/strict'
import { RAMAS, PREGUNTAS, calcular, preguntasDeRama, prioridadPorPuntos } from '../../resources/js/data/diagnostico.js'

const indiceDe = (idPregunta, textoOpcion) =>
    PREGUNTAS.find((p) => p.id === idPregunta).opciones.findIndex((o) => o.texto === textoOpcion)

test('umbrales de prioridad: 0-2 baja, 3-5 media, 6 o más alta', () => {
    assert.equal(prioridadPorPuntos(0).prioridad, 'baja')
    assert.equal(prioridadPorPuntos(2).prioridad, 'baja')
    assert.equal(prioridadPorPuntos(3).prioridad, 'media')
    assert.equal(prioridadPorPuntos(5).prioridad, 'media')
    assert.equal(prioridadPorPuntos(6).prioridad, 'alta')
    assert.equal(prioridadPorPuntos(20).prioridad, 'alta')
    assert.deepEqual(
        [prioridadPorPuntos(1).semaforo, prioridadPorPuntos(4).semaforo, prioridadPorPuntos(7).semaforo],
        ['verde', 'ambar', 'rojo'],
    )
})

test('las tres últimas preguntas son comunes a todas las ramas', () => {
    for (const rama of RAMAS) {
        const ids = preguntasDeRama(rama.id).map((p) => p.id)
        assert.deepEqual(ids.slice(-3), ['c1', 'c2', 'c3'], rama.id)
    }
})

test('número de preguntas por rama', () => {
    assert.equal(preguntasDeRama('empezar').length, 5)
    assert.equal(preguntasDeRama('autonomo').length, 6)
    assert.equal(preguntasDeRama('online').length, 5)
    assert.equal(preguntasDeRama('sociedad').length, 3)
})

test('sin respuestas de riesgo: 0 puntos, prioridad baja y ninguna acción', () => {
    const r = calcular('autonomo', {
        a1: 0, a2: 0, a3: 0, c1: 0, c2: 0, c3: 0,
    })
    assert.equal(r.puntos, 0)
    assert.equal(r.prioridad, 'baja')
    assert.equal(r.acciones.length, 0)
})

test('rojo suma 2 y ámbar suma 1', () => {
    // a1 "No" = rojo (2); a3 "No" = ámbar (1)
    const r = calcular('autonomo', {
        a1: indiceDe('a1', 'No'), a2: 0, a3: indiceDe('a3', 'No'), c1: 0, c2: 0, c3: 0,
    })
    assert.equal(r.puntos, 3)
    assert.equal(r.prioridad, 'media')
})

test('todo mal en la rama autónomo: puntuación máxima y prioridad alta', () => {
    const r = calcular('autonomo', {
        a1: indiceDe('a1', 'No'),                 // rojo 2
        a2: indiceDe('a2', 'A veces o no'),       // rojo 2
        a3: indiceDe('a3', 'No'),                 // ámbar 1
        c1: indiceDe('c1', 'Solo una plantilla o nada'), // ámbar 1
        c2: indiceDe('c2', 'No'),                 // ámbar 1
        c3: indiceDe('c3', 'No'),                 // rojo 2
    })
    assert.equal(r.puntos, 9)
    assert.equal(r.prioridad, 'alta')
    assert.equal(r.semaforo, 'rojo')
    assert.equal(r.avisos, 6)
})

test('siempre se muestran las tres acciones de mayor puntuación (a igualdad, orden del cuestionario)', () => {
    const r = calcular('autonomo', {
        a1: indiceDe('a1', 'No'),
        a2: indiceDe('a2', 'A veces o no'),
        a3: indiceDe('a3', 'No'),
        c1: indiceDe('c1', 'Solo una plantilla o nada'),
        c2: indiceDe('c2', 'No'),
        c3: indiceDe('c3', 'No'),
    })
    assert.equal(r.acciones.length, 3)
    assert.deepEqual(r.acciones.map((a) => a.pregunta), ['a1', 'a2', 'c3']) // los tres rojos
    assert.ok(r.acciones.every((a) => a.puntos === 2))
})

test('menos de tres avisos: se muestran solo los que hay', () => {
    const r = calcular('sociedad', { c1: 0, c2: indiceDe('c2', 'No'), c3: 0 })
    assert.equal(r.acciones.length, 1)
    assert.equal(r.puntos, 1)
})

test('ventas online a la UE: más de 10.000 € es rojo; "no sé cuánto" es ámbar', () => {
    const base = { o2: 0, c1: 0, c2: 0, c3: 0 }
    const rojo = calcular('online', { ...base, o1: indiceDe('o1', 'Sí, más de 10.000 € al año') })
    const ambar = calcular('online', { ...base, o1: indiceDe('o1', 'Sí, pero no sé cuánto') })
    const bien = calcular('online', { ...base, o1: indiceDe('o1', 'Sí, menos de 10.000 € al año') })
    assert.equal(rojo.puntos, 2)
    assert.equal(ambar.puntos, 1)
    assert.equal(bien.puntos, 0)
})

test('ignora respuestas de preguntas que no son de la rama elegida', () => {
    const r = calcular('empezar', { a1: indiceDe('a1', 'No'), e1: 0, e2: 0, c1: 0, c2: 0, c3: 0 })
    assert.equal(r.puntos, 0)
})
