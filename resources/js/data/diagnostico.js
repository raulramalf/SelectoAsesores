/**
 * Test de orden fiscal: preguntas, avisos y puntuación.
 *
 * Reglas (informe de auditoría del 12/11/2026, apartado «Diagnóstico gratuito»):
 *  - La primera pregunta decide la rama; las tres últimas son comunes a todas.
 *  - Cada respuesta de riesgo suma 2 (rojo) o 1 (ámbar).
 *  - Resultado: 0 a 2 prioridad baja, 3 a 5 media, 6 o más alta.
 *  - Siempre se muestran las tres acciones de mayor puntuación.
 *
 * Es automático y orientativo: no sustituye una consulta. Los datos fiscales de los avisos
 * (modelos, umbrales, Veri*Factu) llevan en el informe su fuente oficial; revísalos al
 * cambiar la normativa.
 */

export const PUNTOS = { rojo: 2, ambar: 1 }

export const RAMAS = [
    { id: 'empezar', texto: 'Voy a empezar como autónomo', motivo: 'empezar_autonomo' },
    { id: 'autonomo', texto: 'Ya soy autónomo', motivo: 'autonomos' },
    { id: 'online', texto: 'Vendo online', motivo: 'ecommerce' },
    { id: 'sociedad', texto: 'Tengo o quiero una sociedad', motivo: 'sociedades' },
]

const SI_NO = (aviso) => [{ texto: 'Sí', aviso: null }, { texto: 'No', aviso }]

/**
 * Cada pregunta: id, ramas a las que aplica ('todas' o lista) y opciones.
 * Cada opción puede llevar un aviso { nivel: 'rojo' | 'ambar', titulo, mensaje, calculadora? }.
 * Las preguntas de rama van primero; las comunes, al final.
 */
export const PREGUNTAS = [
    // ── Empezar ───────────────────────────────────────────────────────────
    {
        id: 'e1',
        ramas: ['empezar'],
        texto: '¿Tienes elegidas la actividad y el régimen de IVA?',
        opciones: [
            { texto: 'Sí', aviso: null },
            {
                texto: 'No o no sé',
                aviso: {
                    nivel: 'ambar',
                    titulo: 'Revisa tu alta censal antes de darte de alta',
                    mensaje: 'El alta censal (modelos 036 o 037) fija tu actividad y tus obligaciones. Revisarlo antes de darte de alta evita rehacerlo después.',
                },
            },
        ],
    },
    {
        id: 'e2',
        ramas: ['empezar'],
        texto: '¿Sabes cuánto pagarás de cuota a la Seguridad Social?',
        opciones: SI_NO({
            nivel: 'ambar',
            titulo: 'Calcula tu cuota de la Seguridad Social',
            mensaje: 'Tu cuota depende de tus rendimientos netos previstos. Con la tarifa plana, si cumples los requisitos, el primer año es reducida.',
            calculadora: true, // «Usa la calculadora»: solo se enlaza si la calculadora está publicada
        }),
    },

    // ── Ya soy autónomo ───────────────────────────────────────────────────
    {
        id: 'a1',
        ramas: ['autonomo'],
        texto: '¿Sabes qué modelos presentas cada trimestre?',
        opciones: SI_NO({
            nivel: 'rojo',
            titulo: 'Confirma qué modelos presentas cada trimestre',
            mensaje: 'Los autónomos en estimación directa suelen presentar IVA (303) e IRPF (130) cada trimestre. Depende de tu actividad: confirma el tuyo.',
        }),
    },
    {
        id: 'a2',
        ramas: ['autonomo'],
        texto: '¿Presentas siempre dentro de plazo?',
        opciones: [
            { texto: 'Siempre', aviso: null },
            {
                texto: 'A veces o no',
                aviso: {
                    nivel: 'rojo',
                    titulo: 'Ten un calendario con tus fechas',
                    mensaje: 'Presentar fuera de plazo puede acarrear recargos. Un calendario con fechas propias lo evita.',
                },
            },
        ],
    },
    {
        id: 'a3',
        ramas: ['autonomo'],
        texto: '¿Tu gestor te explica el resultado de cada trimestre?',
        opciones: SI_NO({
            nivel: 'ambar',
            titulo: 'Pide el desglose de cada trimestre',
            mensaje: 'Deberías entender qué pagas y por qué. Pide el desglose de IVA e IRPF de cada trimestre.',
        }),
    },

    // ── Vendo online ──────────────────────────────────────────────────────
    {
        id: 'o1',
        ramas: ['online'],
        texto: '¿Vendes a consumidores de otros países de la UE?',
        opciones: [
            { texto: 'No', aviso: null },
            { texto: 'Sí, menos de 10.000 € al año', aviso: null },
            {
                texto: 'Sí, más de 10.000 € al año',
                aviso: {
                    nivel: 'rojo',
                    titulo: 'Revisa el IVA de tus ventas en la UE',
                    mensaje: 'Por encima de ese umbral se aplica el IVA del país del cliente, normalmente por la ventanilla única (modelo 369).',
                },
            },
            {
                texto: 'Sí, pero no sé cuánto',
                aviso: {
                    nivel: 'ambar',
                    titulo: 'Suma tus ventas a la UE del año',
                    mensaje: 'Suma tus ventas a consumidores de la UE del año: el umbral es de 10.000 €.',
                },
            },
        ],
    },
    {
        id: 'o2',
        ramas: ['online'],
        texto: '¿Concilias lo que cobras de la plataforma con tus facturas?',
        opciones: SI_NO({
            nivel: 'ambar',
            titulo: 'Concilia lo cobrado con lo vendido',
            mensaje: 'Las comisiones y devoluciones hacen que lo cobrado no coincida con lo vendido. Sin conciliar, tus declaraciones parten de cifras inexactas.',
        }),
    },

    // ── Comunes a todas las ramas ─────────────────────────────────────────
    {
        id: 'c1',
        ramas: 'todas',
        texto: '¿Tienes un sistema para emitir facturas?',
        opciones: [
            { texto: 'Sí, un programa de facturación', aviso: null },
            {
                texto: 'Solo una plantilla o nada',
                aviso: {
                    nivel: 'ambar',
                    titulo: 'Revisa cómo emites tus facturas',
                    mensaje: 'Comprueba que tu programa cumple la normativa de facturación. El calendario de obligatoriedad de Veri*Factu ha cambiado varias veces: revisa la fecha vigente en la AEAT.',
                },
            },
        ],
    },
    {
        id: 'c2',
        ramas: 'todas',
        texto: '¿Guardas las facturas emitidas y recibidas en un lugar ordenado?',
        opciones: SI_NO({
            nivel: 'ambar',
            titulo: 'Ordena tus facturas',
            mensaje: 'Sin ellas no puedes justificar gastos ni preparar los trimestres.',
        }),
    },
    {
        id: 'c3',
        ramas: 'todas',
        texto: '¿Apartas parte de cada cobro para impuestos?',
        opciones: SI_NO({
            nivel: 'rojo',
            titulo: 'Aparta una reserva mensual para impuestos',
            mensaje: 'IVA, IRPF y cuota llegan en bloque. Una reserva mensual evita sustos.',
        }),
    },
]

/** Preguntas que ve quien eligió una rama (la de rama primero, luego las comunes). */
export function preguntasDeRama(rama) {
    return PREGUNTAS.filter((p) => p.ramas === 'todas' || p.ramas.includes(rama))
}

export function prioridadPorPuntos(puntos) {
    if (puntos >= 6) return { prioridad: 'alta', semaforo: 'rojo' }
    if (puntos >= 3) return { prioridad: 'media', semaforo: 'ambar' }
    return { prioridad: 'baja', semaforo: 'verde' }
}

/**
 * @param {string} rama  id de rama (empezar, autonomo, online, sociedad)
 * @param {Object<string, number>} respuestas  idPregunta → índice de la opción elegida
 * @returns {{ puntos: number, prioridad: string, semaforo: string, acciones: Array, avisos: number }}
 */
export function calcular(rama, respuestas) {
    const hallazgos = []

    for (const pregunta of preguntasDeRama(rama)) {
        const indice = respuestas[pregunta.id]
        const aviso = indice === undefined ? null : pregunta.opciones[indice]?.aviso ?? null
        if (aviso) {
            hallazgos.push({ ...aviso, pregunta: pregunta.id, puntos: PUNTOS[aviso.nivel] })
        }
    }

    const puntos = hallazgos.reduce((suma, h) => suma + h.puntos, 0)

    // Las tres acciones de mayor puntuación (a igualdad, el orden del cuestionario).
    const acciones = hallazgos
        .map((h, orden) => ({ ...h, orden }))
        .sort((a, b) => b.puntos - a.puntos || a.orden - b.orden)
        .slice(0, 3)
        .map(({ orden, ...h }) => h)

    return { puntos, ...prioridadPorPuntos(puntos), acciones, avisos: hallazgos.length }
}
