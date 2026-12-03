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
    <aside v-if="oferta" class="oferta" aria-labelledby="oferta-titulo">
        <p class="lp-kicker">Oferta de lanzamiento</p>
        <h2 id="oferta-titulo" class="oferta__titulo">
            {{ oferta.precio }} € por los {{ oferta.meses }} primeros meses
        </h2>
        <p class="oferta__texto">
            Para nuevas altas hasta el {{ hasta }}. Después, {{ regular }} € al mes + IVA.
        </p>
        <p v-if="oferta.condiciones" class="oferta__condiciones">{{ oferta.condiciones }}</p>
        <CtaLink posicion="oferta" class="lp-btn" />
    </aside>
</template>
