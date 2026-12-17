<script setup>
// Banner de cookies (solo existe si hay GOOGLE_ANALYTICS_ID). Con GOOGLE_ADS_ID tiene dos categorías,
// «Analítica» y «Publicidad», que se eligen por separado en «Configurar» (casillas sin marcar de inicio).
//
//  · «Rechazar» y «Aceptar» son idénticos (mismo tamaño, color y nivel) y están en la primera capa;
//    con dos categorías, «Configurar» es un tercer botón igual a ellos.
//  · Hasta que se elige, Google no se descarga. Rechazar equivale a no haber puesto nada.
//  · No tapa la página como un modal: es un aviso fijo abajo, el primero que alcanza el teclado
//    después del enlace «Saltar al contenido». Al reabrirlo desde «Configurar cookies» el foco entra
//    en él, Esc lo cierra sin cambiar nada y el foco vuelve al enlace desde el que se abrió.
import { Link } from '@inertiajs/vue3'
import { nextTick, ref, watch } from 'vue'
import { aceptar, alternarConfiguracion, cerrarSinCambios, estado, guardarSeleccion, rechazar } from '@/lib/consentimiento.js'

const panel = ref(null)
const selAnalitica = ref(false)
const selPublicidad = ref(false)
let origen = null

// Las casillas parten de la decisión vigente (sin marcar si aún no ha decidido).
watch(() => [estado.abierto, estado.configurando], () => {
    if (estado.abierto) {
        selAnalitica.value = estado.analitica
        selPublicidad.value = estado.publicidad
    }
}, { immediate: true })

const guardar = () => guardarSeleccion(selAnalitica.value, selPublicidad.value)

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
            <p v-if="!estado.hayPublicidad" id="sx-cookies-texto">
                Usamos las cookies técnicas imprescindibles para que la web funcione. Con tu permiso, también
                cookies de <strong>Google Analytics</strong> para saber qué páginas se visitan y mejorar la web.
                No las usamos para publicidad. Puedes cambiar tu decisión cuando quieras desde «Configurar cookies»,
                en el pie de página. Más información en la
                <Link :href="route('cookie.policy')">Política de cookies</Link>.
            </p>
            <p v-else id="sx-cookies-texto">
                Usamos las cookies técnicas imprescindibles para que la web funcione. Con tu permiso, también cookies de
                <strong>analítica</strong> (Google Analytics: qué páginas se visitan) y de <strong>publicidad</strong>
                (Google Ads: medir qué anuncios nos traen una consulta). No las usamos para mostrarte anuncios
                personalizados. Puedes elegir cada categoría en «Configurar» y cambiar tu decisión cuando quieras desde
                «Configurar cookies», en el pie de página. Más información en la
                <Link :href="route('cookie.policy')">Política de cookies</Link>.
            </p>
            <fieldset v-if="estado.hayPublicidad && estado.configurando" class="sx-cookies__categorias" data-cookies="categorias">
                <legend class="sx-cookies__legend">Categorías de cookies (opcionales)</legend>
                <label class="sx-cookies__categoria">
                    <input v-model="selAnalitica" type="checkbox" data-cookies="check-analitica" />
                    <span><strong>Analítica.</strong> Google Analytics: páginas visitadas y uso de botones y formularios, de forma agregada.</span>
                </label>
                <label class="sx-cookies__categoria">
                    <input v-model="selPublicidad" type="checkbox" data-cookies="check-publicidad" />
                    <span><strong>Publicidad.</strong> Google Ads: saber qué anuncios acaban en una consulta. Sin anuncios personalizados.</span>
                </label>
                <button type="button" class="sx-btn sx-btn--small" data-cookies="guardar" @click="guardar">Guardar selección</button>
            </fieldset>
        </div>
        <div class="sx-cookies__acciones">
            <button type="button" class="sx-btn sx-btn--small" data-cookies="rechazar" @click="rechazar">{{ estado.hayPublicidad ? 'Rechazar todas' : 'Rechazar' }}</button>
            <button type="button" class="sx-btn sx-btn--small" data-cookies="aceptar" @click="aceptar">{{ estado.hayPublicidad ? 'Aceptar todas' : 'Aceptar' }}</button>
            <button
                v-if="estado.hayPublicidad"
                type="button"
                class="sx-btn sx-btn--small"
                data-cookies="configurar-banner"
                :aria-expanded="estado.configurando ? 'true' : 'false'"
                @click="alternarConfiguracion"
            >Configurar</button>
        </div>
        <button v-if="estado.decision !== null" type="button" class="sx-cookies__cerrar" data-cookies="cerrar" @click="cerrarSinCambios">
            Cerrar sin cambiar
        </button>
    </section>
</template>
