// Lectura de importes escritos «a la española» en un campo de texto.
//
// Un <input type="number"> trata el punto como decimal: «10.000» se leía como 10 € sin avisar.
// Aquí se aceptan las formas habituales y se devuelve siempre un número:
//   40000 · 40.000 · 40 000 · 40.000,50 · 40000,5 · 10.5 · 1.000.000 · 12000 €
//
// Devuelve: null si el campo está vacío, NaN si no se entiende, o el número.

const SOLO_PUNTOS_DE_MILES = /^\d{1,3}(\.\d{3})+$/

export function parseImporte(texto) {
    if (texto === null || texto === undefined) return null
    if (typeof texto === 'number') return Number.isFinite(texto) ? texto : Number.NaN

    // Quita espacios (también el no separable y el fino) y el símbolo del euro.
    const limpio = String(texto).replace(/[\s  ]/g, '').replace(/€|eur(os)?$/i, '')
    if (limpio === '') return null

    // Solo cifras, puntos y una coma.
    if (!/^[\d.,]+$/.test(limpio)) return Number.NaN

    let normal
    if (limpio.includes(',')) {
        // Con coma: la coma es el decimal y los puntos son miles.
        if ((limpio.match(/,/g) ?? []).length > 1) return Number.NaN
        const [entera, decimal] = limpio.split(',')
        if (entera.includes('.') && !SOLO_PUNTOS_DE_MILES.test(entera)) return Number.NaN
        normal = `${entera.replace(/\./g, '')}.${decimal}`
    } else if (SOLO_PUNTOS_DE_MILES.test(limpio)) {
        // «10.000», «1.250.000»: puntos de miles.
        normal = limpio.replace(/\./g, '')
    } else if ((limpio.match(/\./g) ?? []).length > 1) {
        return Number.NaN
    } else {
        // Un solo punto con otra forma («10.5»): decimal.
        normal = limpio
    }

    const numero = Number(normal)
    return Number.isFinite(numero) ? numero : Number.NaN
}

// ---------------------------------------------------------------------------------------------
// Formateo mientras se escribe: los puntos de miles aparecen solos (10000 → 10.000).
// ---------------------------------------------------------------------------------------------

/** Importe máximo que admite el campo (se pasa desde config/calculadora.php). */
export const IMPORTE_MAXIMO = 1_000_000_000_000_000

/**
 * Deja el texto como lo escribiría una persona en España: solo cifras, puntos de miles puestos
 * por nosotros y, si quiere, una coma con un máximo de dos decimales. Las letras y los símbolos
 * se ignoran, y un punto escrito a mano se descarta porque los volvemos a poner.
 *
 * @returns {{ texto: string, excede: boolean }} `excede` es true si supera el máximo.
 */
export function formatearImporte(escrito, maximo = IMPORTE_MAXIMO) {
    const crudo = String(escrito ?? '').replace(/[^\d,]/g, '')
    const coma = crudo.indexOf(',')
    const tieneComa = coma !== -1

    const enteros = (tieneComa ? crudo.slice(0, coma) : crudo).replace(/^0+(?=\d)/, '')
    const decimales = tieneComa ? crudo.slice(coma + 1).replace(/,/g, '').slice(0, 2) : ''

    const valor = Number(enteros || '0')
    // En el máximo exacto ya no caben decimales.
    const excede = valor > maximo || (valor === maximo && tieneComa)
    if (excede) return { texto: '', excede: true }

    const miles = (enteros || (tieneComa ? '0' : '')).replace(/\B(?=(\d{3})+(?!\d))/g, '.')
    return { texto: tieneComa ? `${miles},${decimales}` : miles, excede: false }
}

/**
 * Posición del cursor tras reformatear: justo detrás del mismo número de cifras (y coma)
 * que había delante del cursor antes de reformatear.
 */
export function posicionCursor(formateado, significativosAntes) {
    if (significativosAntes <= 0) return 0

    let cuenta = 0
    for (let i = 0; i < formateado.length; i++) {
        if (/[\d,]/.test(formateado[i])) cuenta++
        if (cuenta === significativosAntes) return i + 1
    }
    return formateado.length
}

