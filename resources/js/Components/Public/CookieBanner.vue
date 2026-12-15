<script setup>
// Banner de cookies de análisis (solo existe si hay GOOGLE_ANALYTICS_ID).
//
//  · «Rechazar» y «Aceptar» son idénticos (mismo tamaño, color y nivel) y están en la primera capa.
//  · Hasta que se elige, Google no se descarga. Rechazar equivale a no haber puesto nada.
//  · No tapa la página como un modal: es un aviso fijo abajo, el primero que alcanza el teclado
//    después del enlace «Saltar al contenido». Al reabrirlo desde «Configurar cookies» el foco entra
//    en él, Esc lo cierra sin cambiar nada y el foco vuelve al enlace desde el que se abrió.
import { Link, usePage } from '@inertiajs/vue3'
import { computed, nextTick, ref, watch } from 'vue'
import { aceptar, cerrarSinCambios, estado, rechazar } from '@/lib/consentimiento.js'

const panel = ref(null)
// Con Google Tag Manager (GTM-…) las cookies incluyen publicidad y medición de conversiones de Google Ads.
const publicidad = computed(() => !!usePage().props.selecto?.google_publicidad)
let origen = null

watch(() => estado.abierto, async (abierto) => {
    if (abierto) {
        // Solo se roba el foco si lo ha pedido el visitante (ya había decidido antes y lo reabre).
        if (estado.decision !== null) {
            origen = document.activeElement
            await nextTick()
            panel.value?.focus()
        }
    } else if (origen) {
        const destino = origen
        origen = null
        await nextTick()
        if (document.contains(destino)) destino.focus()
    }
})
</script>

<template>
    <section
        v-if="estado.disponible && estado.abierto"
        ref="panel"
        class="sx-cookies sx-tone-mid"
        role="region"
        aria-labelledby="sx-cookies-titulo"
        aria-describedby="sx-cookies-texto"
        tabindex="-1"
        data-cookies="banner"
        @keydown.esc="cerrarSinCambios"
    >
        <div class="sx-cookies__texto">
            <h2 id="sx-cookies-titulo" class="sx-cookies__titulo">Cookies y privacidad</h2>
            <p id="sx-cookies-texto">
                Usamos las cookies técnicas imprescindibles para que la web funcione. Con tu permiso, también
                <template v-if="publicidad">
                    cookies de <strong>Google</strong> para medir las visitas y para saber si nuestros anuncios en Google
                    han servido (medición de conversiones de <strong>Google Ads</strong>).
                </template>
                <template v-else>
                    cookies de <strong>Google Analytics</strong> para saber qué páginas se visitan y mejorar la web.
                    No las usamos para publicidad.
                </template>
                Puedes cambiar tu decisión cuando quieras desde «Configurar cookies»,
                en el pie de página. Más información en la
                <Link :href="route('cookie.policy')">Política de cookies</Link>.
            </p>
        </div>
        <div class="sx-cookies__acciones">
            <button type="button" class="sx-btn sx-btn--small" data-cookies="rechazar" @click="rechazar">Rechazar</button>
            <button type="button" class="sx-btn sx-btn--small" data-cookies="aceptar" @click="aceptar">Aceptar</button>
        </div>
        <button v-if="estado.decision !== null" type="button" class="sx-cookies__cerrar" data-cookies="cerrar" @click="cerrarSinCambios">
            Cerrar sin cambiar
        </button>
    </section>
</template>
