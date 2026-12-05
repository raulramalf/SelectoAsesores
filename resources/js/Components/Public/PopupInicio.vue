<script setup>
// Ventana emergente de la portada (sustituye a la antigua «Promopopup»).
//
// Qué cambia respecto a la anterior (auditoría 12/11/2026 y auditoría de seguridad/accesibilidad):
//  · Sin precio tachado, sin «plazas limitadas» y sin «asesor personal asignado»: nada que no se pueda cumplir.
//  · El importe sale de config/selecto.php: la tarifa especial para nuevos autónomos (200 € de pago único)
//    se anuncia mientras esté activa y no haya pasado su fecha de fin (si la tiene); si no, se muestra el
//    precio normal («desde X € al mes + IVA»).
//  · No salta nada más cargar: aparece en cuanto el visitante hace scroll (basta con bajar unos píxeles; no hay
//    temporizador), una sola vez por sesión (se da por visto al cerrarlo), y no si está escribiendo en un
//    formulario ni si es un cliente con sesión iniciada. El equipo (asesores y administradores) sí lo ve,
//    para poder revisarlo. Lo que hay que bajar se cambia en UMBRAL_PX.
//  · Para verlo enseguida, sin hacer scroll y aunque ya se haya visto en esta pestaña: añadir ?popup=1 a la
//    dirección de la portada.
//  · Diálogo accesible (directiva v-dialogo): role=dialog, aria-modal, foco dentro, Tab atrapado, Esc cierra y
//    el foco vuelve a donde estaba. Cierra con la X, con «Ahora no», con Esc o pulsando fuera.
//  · Fotografía propia de la web (no una imagen de Unsplash cargada desde fuera) y sin estilos en línea.
//  · Guarda solo «ya se mostró» en sessionStorage (se borra al cerrar la pestaña; no es una cookie).
//  · Si hay banner de cookies (Google Analytics configurado), espera a que se cierre para no superponerse.
import { Link, usePage } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { importe, modalidad, vigencia } from '@/lib/oferta.js'
import { estado as cookies } from '@/lib/consentimiento.js'
import CtaLink from './CtaLink.vue'
import Foto from './Foto.vue'

const page = usePage()
const selecto = computed(() => page.props.selecto)
const oferta = computed(() => selecto.value.oferta)
const regular = computed(() => selecto.value.precios.autonomos.desde)

const abierto = ref(false)
let espera = null
let aliviado = false
const forzado = typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('popup') === '1'

const UMBRAL_PX = 8 // píxeles que hay que bajar para que se abra (el primer scroll)
const CLAVE = 'sx_popup_visto'
const yaVisto = () => { try { return sessionStorage.getItem(CLAVE) === '1' } catch { return false } }
const marcarVisto = () => { try { sessionStorage.setItem(CLAVE, '1') } catch { /* sin almacenamiento: se mostrará una vez por carga */ } }

function escribiendo() {
    const a = document.activeElement
    return !!a && (['INPUT', 'TEXTAREA', 'SELECT'].includes(a.tagName) || a.isContentEditable)
}

function abrir() {
    if (abierto.value || (!forzado && yaVisto())) return
    // El aviso de cookies va primero: mientras esté a la vista (con Google Analytics configurado) no se superpone la ventana.
    if (cookies.abierto) { clearTimeout(espera); espera = setTimeout(abrir, 1500); return }
    // Si en ese momento está rellenando un campo, no se le interrumpe: se reintenta en unos segundos.
    if (escribiendo() || document.visibilityState !== 'visible') { espera = setTimeout(abrir, 5000); return }
    quitarAvisos()
    abierto.value = true
    document.body.style.overflow = 'hidden'
}

function cerrar() {
    abierto.value = false
    marcarVisto()
    document.body.style.overflow = ''
}

function alDesplazar() {
    if (window.scrollY > UMBRAL_PX) abrir()
}

function quitarAvisos() {
    clearTimeout(espera)
    window.removeEventListener('scroll', alDesplazar)
    aliviado = true
}

onMounted(() => {
    if (page.props.auth?.user?.role === 'cliente' || (!forzado && yaVisto())) return
    if (forzado) {
        espera = setTimeout(abrir, 300) // ?popup=1: para revisarlo sin tener que hacer scroll
        return
    }
    window.addEventListener('scroll', alDesplazar, { passive: true })
    alDesplazar() // por si el navegador ya ha restaurado una posición de scroll al recargar
})
onUnmounted(() => {
    if (!aliviado) quitarAvisos()
    if (abierto.value) document.body.style.overflow = ''
})
</script>

<template>
    <Teleport to="body">
        <Transition name="sx-popup">
            <div v-if="abierto" class="sx-popup" @click.self="cerrar">
                <div class="sx-popup__panel sx-tone-mid" v-dialogo="cerrar">
                    <button type="button" class="sx-popup__close" aria-label="Cerrar ventana" @click="cerrar">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 3l10 10M13 3L3 13" /></svg>
                    </button>

                    <div class="sx-popup__body">
                        <span class="sx-popup__kicker">{{ oferta ? 'Tarifa especial · nuevos autónomos' : 'Para autónomos' }}</span>
                        <h2 class="sx-popup__title" data-dialogo-titulo>
                            Servicio fiscal y contable <em>para autónomos</em>
                        </h2>

                        <p v-if="oferta" class="sx-popup__price">
                            <strong>{{ importe(oferta) }}</strong> + IVA, {{ modalidad(oferta) }}
                            <small>{{ vigencia(oferta) }}</small>
                        </p>
                        <p v-else class="sx-popup__price">
                            Desde <strong>{{ regular }} €</strong> al mes + IVA
                        </p>

                        <p class="sx-popup__text">
                            Cuéntanos tu situación y te decimos si podemos ayudarte y cómo. La primera consulta es gratuita y sin compromiso.
                        </p>

                        <ul class="sx-popup__list">
                            <li>Declaraciones trimestrales (IVA, IRPF)</li>
                            <li>Consultas por WhatsApp en horario de atención</li>
                            <li>Informe trimestral</li>
                        </ul>

                        <p v-if="oferta?.condiciones" class="sx-popup__note">{{ oferta.condiciones }}</p>

                        <div class="sx-popup__actions">
                            <CtaLink posicion="popup" class="sx-btn" @click="cerrar" />
                            <button type="button" class="sx-popup__later" @click="cerrar">Ahora no</button>
                        </div>
                        <p class="sx-popup__more">
                            <Link href="/servicios" @click="cerrar">Qué incluye y qué no, antes de empezar</Link>
                        </p>
                    </div>

                    <div class="sx-popup__media" aria-hidden="true">
                        <Foto nombre="asesoramiento" :anchos="[900]" sizes="(min-width: 860px) 420px, 0px" foco="55% 50%" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
