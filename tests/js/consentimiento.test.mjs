// Decisión de cookies de Google: «Analítica» (GA4) y, con Google Ads, «Publicidad». Ejecutar con: npm run test:js
import test from 'node:test'
import assert from 'node:assert/strict'
import {
    CLAVE, VIGENCIA_MS, aceptar, alternarConfiguracion, cerrarSinCambios, estado, guardarDecision, guardarSeleccion,
    iniciarConsentimiento, leerDecision, reabrir, rechazar,
} from '../../resources/js/lib/consentimiento.js'

const DIA = 24 * 60 * 60 * 1000
const AHORA = Date.UTC(2026, 11, 5, 10, 0, 0)
const SOLO_GA = { analytics: 'G-TEST123456', publicidad: false }
const GA_Y_ADS = { analytics: 'G-TEST123456', publicidad: true }

/** Almacén en memoria con la misma interfaz que localStorage. */
function almacen(inicial = {}) {
    const datos = { ...inicial }
    return {
        datos,
        getItem: (k) => (k in datos ? datos[k] : null),
        setItem: (k, v) => { datos[k] = String(v) },
    }
}

/** Decisión guardada en el formato actual. */
const guardada = (analitica, publicidad, fecha = AHORA, conPublicidad = true) =>
    JSON.stringify({ v: 2, analitica, publicidad, conPublicidad, fecha })

/** Arranca el consentimiento con dependencias de mentira y anota cada decisión aplicada. */
function arrancar(config, { almacen: alm = almacen(), ahora = AHORA } = {}) {
    const llamadas = []
    iniciarConsentimiento(config, { almacen: alm, ahora: () => ahora, aplicar: (d) => llamadas.push(d) })
    return { alm, llamadas }
}

test('sin ID de Google no hay banner ni se aplica nada, aunque haya una decisión guardada', () => {
    const alm = almacen({ [CLAVE]: JSON.stringify({ decision: 'aceptado', fecha: AHORA }) })
    const { llamadas } = arrancar(null, { almacen: alm })

    assert.equal(estado.disponible, false)
    assert.equal(estado.abierto, false)
    assert.deepEqual(llamadas, [])

    aceptar() // sin ID, aceptar no hace nada
    assert.deepEqual(llamadas, [])
    assert.equal(alm.datos[CLAVE], JSON.stringify({ decision: 'aceptado', fecha: AHORA }))
})

test('Publicidad sin Analytics no existe: sin ID de Analytics no hay nada', () => {
    const { llamadas } = arrancar({ analytics: null, publicidad: true })
    assert.equal(estado.disponible, false)
    assert.equal(estado.hayPublicidad, false)
    assert.deepEqual(llamadas, [])
})

test('primera visita: se pregunta y NO se aplica ningún permiso', () => {
    const { llamadas } = arrancar(SOLO_GA)

    assert.equal(estado.disponible, true)
    assert.equal(estado.hayPublicidad, false)
    assert.equal(estado.abierto, true)
    assert.equal(estado.decision, null)
    assert.deepEqual(llamadas, [], 'antes de decidir no se activa nada')
})

test('solo Analytics: «Aceptar» guarda, cierra el banner y concede la analítica (nunca la publicidad)', () => {
    const { alm, llamadas } = arrancar(SOLO_GA)
    aceptar()

    assert.equal(estado.decision, 'aceptado')
    assert.equal(estado.abierto, false)
    assert.deepEqual(llamadas, [{ analitica: true, publicidad: false }])
    assert.deepEqual(JSON.parse(alm.datos[CLAVE]), { v: 2, analitica: true, publicidad: false, conPublicidad: false, fecha: AHORA })
})

test('«Rechazar» guarda la decisión y no concede nada', () => {
    const { alm, llamadas } = arrancar(SOLO_GA)
    rechazar()

    assert.equal(estado.decision, 'rechazado')
    assert.equal(estado.abierto, false)
    assert.deepEqual(llamadas, [{ analitica: false, publicidad: false }])
    assert.equal(JSON.parse(alm.datos[CLAVE]).analitica, false)
})

test('con Ads: primera visita pregunta, nada concedido y el panel de categorías empieza recogido', () => {
    const { llamadas } = arrancar(GA_Y_ADS)

    assert.equal(estado.hayPublicidad, true)
    assert.equal(estado.abierto, true)
    assert.equal(estado.configurando, false)
    assert.equal(estado.analitica, false)
    assert.equal(estado.publicidad, false)
    assert.deepEqual(llamadas, [])
})

test('con Ads: «Aceptar todas» concede las dos categorías; «Rechazar todas» ninguna', () => {
    let r = arrancar(GA_Y_ADS)
    aceptar()
    assert.deepEqual(r.llamadas, [{ analitica: true, publicidad: true }])
    assert.equal(estado.publicidad, true)
    assert.deepEqual(JSON.parse(r.alm.datos[CLAVE]), { v: 2, analitica: true, publicidad: true, conPublicidad: true, fecha: AHORA })

    r = arrancar(GA_Y_ADS)
    rechazar()
    assert.deepEqual(r.llamadas, [{ analitica: false, publicidad: false }])
    assert.equal(estado.decision, 'rechazado')
})

test('con Ads: «Guardar selección» permite elegir cada categoría por separado', () => {
    let r = arrancar(GA_Y_ADS)
    alternarConfiguracion()
    assert.equal(estado.configurando, true)
    guardarSeleccion(true, false)
    assert.deepEqual(r.llamadas, [{ analitica: true, publicidad: false }])
    assert.equal(estado.configurando, false)
    assert.equal(estado.decision, 'aceptado')

    r = arrancar(GA_Y_ADS)
    guardarSeleccion(false, true)
    assert.deepEqual(r.llamadas, [{ analitica: false, publicidad: true }])
    assert.equal(estado.analitica, false)
    assert.equal(estado.publicidad, true)

    r = arrancar(GA_Y_ADS)
    guardarSeleccion(false, false)
    assert.equal(estado.decision, 'rechazado')
})

test('sin Ads el panel de categorías no existe y la publicidad nunca se concede, aunque se pida', () => {
    const { llamadas } = arrancar(SOLO_GA)
    alternarConfiguracion()
    assert.equal(estado.configurando, false)
    guardarSeleccion(true, true)
    assert.deepEqual(llamadas, [{ analitica: true, publicidad: false }])
})

test('al volver con la decisión guardada no se pregunta y se aplica lo que eligió (también al rechazar)', () => {
    let r = arrancar(GA_Y_ADS, { almacen: almacen({ [CLAVE]: guardada(true, false, AHORA - 30 * DIA) }) })
    assert.equal(estado.abierto, false)
    assert.deepEqual(r.llamadas, [{ analitica: true, publicidad: false }])

    r = arrancar(GA_Y_ADS, { almacen: almacen({ [CLAVE]: guardada(false, false, AHORA - 30 * DIA) }) })
    assert.equal(estado.abierto, false)
    assert.equal(estado.decision, 'rechazado')
    assert.deepEqual(r.llamadas, [{ analitica: false, publicidad: false }])
})

test('una decisión antigua (solo analítica) sigue valiendo sin Ads, pero con Ads se vuelve a preguntar', () => {
    const antigua = JSON.stringify({ decision: 'aceptado', fecha: AHORA - 10 * DIA })

    let r = arrancar(SOLO_GA, { almacen: almacen({ [CLAVE]: antigua }) })
    assert.equal(estado.abierto, false)
    assert.deepEqual(r.llamadas, [{ analitica: true, publicidad: false }])

    r = arrancar(GA_Y_ADS, { almacen: almacen({ [CLAVE]: antigua }) })
    assert.equal(estado.abierto, true, 'la decisión antigua no cubría la publicidad')
    assert.deepEqual(r.llamadas, [], 'y mientras tanto no se concede nada')

    // Lo mismo con el formato nuevo guardado cuando todavía no había Ads
    r = arrancar(GA_Y_ADS, { almacen: almacen({ [CLAVE]: guardada(true, false, AHORA, false) }) })
    assert.equal(estado.abierto, true)
    assert.deepEqual(r.llamadas, [])
})

test('si se quita Ads de la configuración, una decisión con publicidad se aplica sin ella', () => {
    const r = arrancar(SOLO_GA, { almacen: almacen({ [CLAVE]: guardada(true, true) }) })
    assert.deepEqual(r.llamadas, [{ analitica: true, publicidad: false }])
})

test('la decisión caduca a los 12 meses y se vuelve a preguntar sin conceder nada', () => {
    let r = arrancar(SOLO_GA, { almacen: almacen({ [CLAVE]: guardada(true, false, AHORA - VIGENCIA_MS, false) }) })
    assert.equal(estado.abierto, false, 'con exactamente 12 meses sigue vigente')
    assert.equal(r.llamadas.length, 1)

    r = arrancar(SOLO_GA, { almacen: almacen({ [CLAVE]: guardada(true, false, AHORA - VIGENCIA_MS - DIA, false) }) })
    assert.equal(estado.abierto, true)
    assert.equal(estado.decision, null)
    assert.deepEqual(r.llamadas, [], 'una aceptación caducada no concede nada')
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
        JSON.stringify({ v: 2, analitica: 'si', publicidad: false, conPublicidad: true, fecha: AHORA }),
        JSON.stringify({ v: 2, analitica: true, conPublicidad: true, fecha: AHORA }),
    ]
    for (const valor of malos) {
        assert.equal(leerDecision(almacen({ [CLAVE]: valor }), AHORA), null, valor)
        const { llamadas } = arrancar(SOLO_GA, { almacen: almacen({ [CLAVE]: valor }) })
        assert.equal(estado.abierto, true, valor)
        assert.deepEqual(llamadas, [], valor)
    }
})

test('retirar el consentimiento («Configurar cookies» → Rechazar) aplica «nada concedido»', () => {
    const { alm, llamadas } = arrancar(GA_Y_ADS)
    aceptar()
    reabrir()
    assert.equal(estado.abierto, true)
    assert.equal(estado.configurando, true, 'con decisión previa y dos categorías se abre ya el panel')
    rechazar()

    assert.equal(estado.decision, 'rechazado')
    assert.equal(estado.abierto, false)
    assert.deepEqual(llamadas, [{ analitica: true, publicidad: true }, { analitica: false, publicidad: false }])
    assert.equal(JSON.parse(alm.datos[CLAVE]).publicidad, false)
})

test('«Configurar cookies» reabre el banner y solo se puede cerrar sin cambiar si ya había decisión', () => {
    arrancar(SOLO_GA)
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
    const { llamadas } = arrancar(SOLO_GA, { almacen: null })
    assert.equal(estado.abierto, true)
    aceptar()
    assert.equal(estado.decision, 'aceptado')
    assert.deepEqual(llamadas, [{ analitica: true, publicidad: false }])

    // «localStorage» que lanza errores (bloqueado por el navegador)
    const roto = { getItem() { throw new Error('bloqueado') }, setItem() { throw new Error('bloqueado') } }
    arrancar(SOLO_GA, { almacen: roto })
    assert.equal(estado.abierto, true)
    assert.doesNotThrow(() => rechazar())
    assert.equal(estado.decision, 'rechazado')
})

test('guardarDecision no lanza aunque el almacén falle', () => {
    assert.doesNotThrow(() => guardarDecision({ setItem() { throw new Error('lleno') } }, { analitica: true, publicidad: false }, AHORA))
    assert.doesNotThrow(() => guardarDecision(undefined, { analitica: true, publicidad: false }, AHORA))
})
