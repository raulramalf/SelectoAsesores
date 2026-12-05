// Textos de la oferta a partir de lo que comparte el servidor (HandleInertiaRequests::ofertaVigente).
// Un solo sitio para que todo lo que muestre la oferta diga lo mismo.
// El importe es SIEMPRE sin IVA (es una tarifa para autónomos, que son profesionales): quien lo muestre debe
// añadir «+ IVA» junto al importe, como hace la ventana emergente.

export function importe(oferta) {
    return `${oferta.precio} €`
}

/** Cómo se paga: «pago único» (por defecto) o «al mes» (opcionalmente durante unos meses). */
export function modalidad(oferta) {
    if (oferta.pago !== 'mes') return 'pago único'
    return oferta.meses ? `al mes durante los ${oferta.meses} primeros meses` : 'al mes'
}

/** Hasta cuándo vale: la fecha de fin si la hay; si no, «hasta nuevo aviso». */
export function vigencia(oferta) {
    if (!oferta.hasta) return 'Vigente hasta nuevo aviso.'
    const fecha = new Date(`${oferta.hasta}T12:00:00`).toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' })
    return `Vigente hasta el ${fecha}.`
}
