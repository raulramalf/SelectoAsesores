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
