// Directiva v-dialogo: convierte un cuadro modal en un diálogo accesible (WCAG 2.1.1, 2.4.3, 4.1.2).
//   <div class="modal" v-dialogo="cerrar"> … <h2 class="modal__title">Título</h2> … </div>
//  · role="dialog" (o "alertdialog" si lleva la clase modal--confirm) y aria-modal="true"
//  · aria-labelledby apunta al título .modal__title (o a cualquier elemento con data-dialogo-titulo)
//  · al abrirse, el foco entra en el diálogo (en el botón de cancelar si es una confirmación,
//    para que Intro no borre nada por accidente)
//  · Tab y Mayús+Tab dan la vuelta dentro del diálogo; Esc lo cierra llamando a la función
//  · al cerrarse, el foco vuelve al elemento que lo abrió
const ENFOCABLES = [
    'a[href]', 'button:not([disabled])', 'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])', 'textarea:not([disabled])', '[tabindex]:not([tabindex="-1"])',
].join(',')

let contador = 0
const visibles = (el) => [...el.querySelectorAll(ENFOCABLES)].filter((n) => n.offsetParent !== null || n === document.activeElement)

export const dialogo = {
    mounted(el, binding) {
        const previo = document.activeElement
        const confirmacion = el.classList.contains('modal--confirm')

        el.setAttribute('role', confirmacion ? 'alertdialog' : 'dialog')
        el.setAttribute('aria-modal', 'true')
        el.tabIndex = -1

        const titulo = el.querySelector('.modal__title, [data-dialogo-titulo]')
        if (titulo) {
            titulo.id = titulo.id || `dialogo-titulo-${++contador}`
            el.setAttribute('aria-labelledby', titulo.id)
        }

        const alTeclear = (e) => {
            if (e.key === 'Escape') {
                e.stopPropagation()
                if (typeof binding.value === 'function') binding.value()
                return
            }
            if (e.key !== 'Tab') return
            const lista = visibles(el)
            if (!lista.length) { e.preventDefault(); el.focus(); return }
            const primero = lista[0]
            const ultimo = lista[lista.length - 1]
            if (e.shiftKey && (document.activeElement === primero || document.activeElement === el)) { e.preventDefault(); ultimo.focus() }
            else if (!e.shiftKey && document.activeElement === ultimo) { e.preventDefault(); primero.focus() }
        }
        el.addEventListener('keydown', alTeclear)
        el.__dialogo = { previo, alTeclear }

        requestAnimationFrame(() => {
            const destino = (confirmacion && el.querySelector('.modal__btn-cancel')) || el.querySelector('[autofocus]') || visibles(el)[0] || el
            destino.focus()
        })
    },
    beforeUnmount(el) {
        const estado = el.__dialogo
        if (!estado) return
        el.removeEventListener('keydown', estado.alTeclear)
        // si el elemento que lo abrió sigue en pantalla, recupera el foco
        if (estado.previo && document.contains(estado.previo)) estado.previo.focus()
        delete el.__dialogo
    },
}
