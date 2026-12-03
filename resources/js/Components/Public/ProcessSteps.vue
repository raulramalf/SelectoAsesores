<script setup>
// Proceso en pasos numerados (prueba de confianza sustitutiva de los testimonios).
defineProps({
    pasos: { type: Array, required: true }, // [{ titulo, desc }]
})
</script>

<template>
    <ol class="sx-steps" :style="{ '--cols': pasos.length }">
        <li v-for="(paso, i) in pasos" :key="paso.titulo">
            <span class="sx-steps__num">{{ String(i + 1).padStart(2, '0') }}</span>
            <h3>{{ paso.titulo }}</h3>
            <p>{{ paso.desc }}</p>
        </li>
    </ol>
</template>
