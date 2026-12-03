<script setup>
// Aviso de contenido orientativo con la fecha de la última actualización.
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const fecha = computed(() => {
    const iso = usePage().props.selecto.contenido_actualizado
    const d = new Date(`${iso}T12:00:00`)
    return Number.isNaN(d.getTime())
        ? null
        : d.toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' })
})
</script>

<template>
    <p class="sx-note">
        <template v-if="fecha">Contenido actualizado el {{ fecha }}. </template>
        Información orientativa: no sustituye el análisis de tu caso.
    </p>
</template>
