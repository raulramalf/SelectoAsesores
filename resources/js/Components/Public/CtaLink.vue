<script setup>
// UN solo botón principal en toda la web: «Cuéntanos tu caso» → /reserva.
// Todos los CTA comparten verbo y destino (auditoría, apartado CTAs).
// El atributo data-cta lo recoge el listener de analytics.js (evento cta_click).
import { Link } from '@inertiajs/vue3'

defineProps({
    // Destino: por defecto el formulario. Las landings añaden ?motivo=… y ?origen=…
    href: { type: String, default: '/reserva' },
    // Dónde está el botón: cabecera, hero, final, servicios…
    posicion: { type: String, required: true },
})
</script>

<template>
    <Link :href="href" :data-cta="posicion"><slot>Cuéntanos tu caso</slot></Link>
</template>
