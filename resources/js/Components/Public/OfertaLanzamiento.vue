<script setup>
// Oferta de lanzamiento. Solo aparece si en config/selecto.php está ACTIVA, tiene FECHA DE FIN
// y esa fecha no ha pasado (App\Http\Middleware\HandleInertiaRequests::ofertaVigente).
// Sin precio tachado, sin «plazas limitadas» y sin ventana emergente.
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import CtaLink from './CtaLink.vue'

const selecto = computed(() => usePage().props.selecto)
const oferta = computed(() => selecto.value.oferta)
const regular = computed(() => selecto.value.precios.autonomos.desde)

const hasta = computed(() => {
    if (!oferta.value) return ''
    return new Date(`${oferta.value.hasta}T12:00:00`).toLocaleDateString('es-ES', {
        day: 'numeric', month: 'long', year: 'numeric',
    })
})
</script>

<template>
    <aside v-if="oferta" class="sx-offer" aria-labelledby="oferta-titulo">
        <span class="sx-kicker">Oferta de lanzamiento</span>
        <h2 id="oferta-titulo">
            {{ oferta.precio }} € por los {{ oferta.meses }} primeros meses
        </h2>
        <p>
            Para nuevas altas hasta el {{ hasta }}. Después, {{ regular }} € al mes + IVA.
        </p>
        <p v-if="oferta.condiciones" class="sx-note">{{ oferta.condiciones }}</p>
        <CtaLink posicion="oferta" class="sx-btn" />
    </aside>
</template>
