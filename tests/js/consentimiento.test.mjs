// Decisión de cookies de análisis (Google Analytics 4). Ejecutar con: npm run test:js
import test from 'node:test'
import assert from 'node:assert/strict'
import {
    CLAVE, VIGENCIA_MS, aceptar, cerrarSinCambios, estado, guardarDecision, iniciarConsentimiento, leerDecision, reabrir, rechazar,
} from '../../resources/js/lib/consentimiento.js'

const DIA = 24 * 60 * 60 * 1000
const AHORA = Date.UTC(2026, 11, 5, 10, 0, 0)

/** Almacén en memoria con la misma interfaz que localStorage. */
function almacen(inicial = {}) {
    const datos = { ...inicial }
    return {
        datos,
        getItem: (k) => (k in datos ? datos[k] : null),
        setItem: (k, v) => { datos[k] = String(v) },
    }
}

/** Arranca el consentimiento con dependencias de mentira y anota qué se ha activado o desactivado. */
function arrancar(id, { almacen: alm = almacen(), ahora = AHORA } = {}) {
    const llamadas = []
    iniciarConsentimiento(id, {
        almacen: alm,
        ahora: () => ahora,
        activar: (x) => llamadas.push(['activar', x]),
        desactivar: (x) => llamadas.push(['desactivar', x]),
    })
    return { alm, llamadas }
}

test('sin ID de Google no hay banner ni se activa nada, aunque haya una decisión guardada', () => {
    const alm = almacen({ [CLAVE]: JSON.stringify({ decision: 'aceptado', fecha: AHORA }) })
    const { llamadas } = arrancar(null, { almacen: alm })

    assert.equal(estado.disponible, false)
    assert.equal(estado.abierto, false)
    assert.deepEqual(llamadas, [])

    aceptar() // sin ID, aceptar no hace nada
    assert.deepEqual(llamadas, [])
    assert.equal(alm.datos[CLAVE], JSON.stringify({ decision: 'aceptado', fecha: AHORA }))
})

test('primera visita: se pregunta y NO se activa Google', () => {
    const { llamadas } = arrancar('G-TEST123456')

    assert.equal(estado.disponible, true)
    assert.equal(estado.abierto, true)
    assert.equal(estado.decision, null)
    assert.deepEqual(llamadas, [], 'antes de decidir no se activa nada')
})

test('«Aceptar» guarda la decisión, cierra el banner y activa Google una sola vez', () => {
    const { alm, llamadas } = arrancar('G-TEST123456')
    aceptar()

    assert.equal(estado.decision, 'aceptado')
    assert.equal(estado.abierto, false)
    assert.deepEqual(llamadas, [['activar', 'G-TEST123456']])
    assert.deepEqual(JSON.parse(alm.datos[CLAVE]), { decision: 'aceptado', fecha: AHORA })
})

test('«Rechazar» guarda la decisión, cierra el banner y no activa Google', () => {
    const { alm, llamadas } = arrancar('G-TEST123456')
    rechazar()

    assert.equal(estado.decision, 'rechazado')
    assert.equal(estado.abierto, false)
    assert.equal(llamadas.some(([accion]) => accion === 'activar'), false)
    assert.deepEqual(JSON.parse(alm.datos[CLAVE]), { decision: 'rechazado', fecha: AHORA })
})

test('al volver con la decisión guardada no se pregunta: si aceptó, se activa; si rechazó, no', () => {
    const aceptada = almacen({ [CLAVE]: JSON.stringify({ decision: 'aceptado', fecha: AHORA - 30 * DIA }) })
    let r = arrancar('G-TEST123456', { almacen: aceptada })
    assert.equal(estado.abierto, false)
    assert.deepEqual(r.llamadas, [['activar', 'G-TEST123456']])

    const rechazada = almacen({ [CLAVE]: JSON.stringify({ decision: 'rechazado', fecha: AHORA - 30 * DIA }) })
    r = arrancar('G-TEST123456', { almacen: rechazada })
    assert.equal(estado.abierto, false)
    assert.equal(estado.decision, 'rechazado')
    assert.deepEqual(r.llamadas, [])
})

test('la decisión caduca a los 12 meses y se vuelve a preguntar sin activar nada', () => {
    const justo = almacen({ [CLAVE]: JSON.stringify({ decision: 'aceptado', fecha: AHORA - VIGENCIA_MS }) })
    let r = arrancar('G-TEST123456', { almacen: justo })
    assert.equal(estado.abierto, false, 'con exactamente 12 meses sigue vigente')
    assert.equal(r.llamadas.length, 1)

    const caducada = almacen({ [CLAVE]: JSON.stringify({ decision: 'aceptado', fecha: AHORA - VIGENCIA_MS - DIA }) })
    r = arrancar('G-TEST123456', { almacen: caducada })
    assert.equal(estado.abierto, true)
    assert.equal(estado.decision, null)
    assert.deepEqual(r.llamadas, [], 'una aceptación caducada no activa Google')
})

test('un valor corrupto, desconocido o con fecha del futuro cuenta como «sin decidir»', () => {
    const malos = [
        'esto no es json',
        '{}',
        'null',
        JSON.stringify({ decision: 'quizas', fecha: AHORA }),
        JSON.stringify({ decision: 'aceptado' }),
        JSON.stringify({ decision: 'aceptado', fecha: 'ayer' }),
        JSON.stringify({ decision: 'aceptado', fecha: AHORA + 400 * DIA }),
    ]
    for (const valor of malos) {
        assert.equal(leerDecision(almacen({ [CLAVE]: valor }), AHORA), null, valor)
        const { llamadas } = arrancar('G-TEST123456', { almacen: almacen({ [CLAVE]: valor }) })
        assert.equal(estado.abierto, true, valor)
        assert.deepEqual(llamadas, [], valor)
    }
})

test('retirar el consentimiento («Configurar cookies» → Rechazar) desactiva Google', () => {
    const { alm, llamadas } = arrancar('G-TEST123456')
    aceptar()
    reabrir()
    assert.equal(estado.abierto, true)
    rechazar()

    assert.equal(estado.decision, 'rechazado')
    assert.equal(estado.abierto, false)
    assert.deepEqual(llamadas, [['activar', 'G-TEST123456'], ['desactivar', 'G-TEST123456']])
    assert.equal(JSON.parse(alm.datos[CLAVE]).decision, 'rechazado')
})

test('«Configurar cookies» reabre el banner y se puede cerrar sin cambiar nada solo si ya había decisión', () => {
    arrancar('G-TEST123456')
    cerrarSinCambios()
    assert.equal(estado.abierto, true, 'sin decisión previa no se puede ignorar el banner')

    aceptar()
    reabrir()
    assert.equal(estado.abierto, true)
    cerrarSinCambios()
    assert.equal(estado.abierto, false)
    assert.equal(estado.decision, 'aceptado', 'cerrar sin cambios no toca la decisión')
})

test('sin almacenamiento (modo privado) funciona en memoria y vuelve a preguntar en la siguiente visita', () => {
    const { llamadas } = arrancar('G-TEST123456', { almacen: null })
    assert.equal(estado.abierto, true)
    aceptar()
    assert.equal(estado.decision, 'aceptado')
    assert.deepEqual(llamadas, [['activar', 'G-TEST123456']])

    // «localStorage» que lanza errores (bloqueado por el navegador)
    const roto = { getItem() { throw new Error('bloqueado') }, setItem() { throw new Error('bloqueado') } }
    arrancar('G-TEST123456', { almacen: roto })
    assert.equal(estado.abierto, true)
    assert.doesNotThrow(() => rechazar())
    assert.equal(estado.decision, 'rechazado')
})

test('guardarDecision no lanza aunque el almacén falle', () => {
    assert.doesNotThrow(() => guardarDecision({ setItem() { throw new Error('lleno') } }, 'aceptado', AHORA))
    assert.doesNotThrow(() => guardarDecision(undefined, 'aceptado', AHORA))
})
