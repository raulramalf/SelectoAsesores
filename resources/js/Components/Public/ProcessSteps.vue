<script setup>
// Proceso en pasos numerados (prueba de confianza sustitutiva de los testimonios).
defineProps({
    pasos: { type: Array, required: true }, // [{ titulo, desc }]
})
</script>

<template>
    <ol class="steps">
        <li v-for="(paso, i) in pasos" :key="paso.titulo" class="steps__item">
            <span class="steps__num">{{ String(i + 1).padStart(2, '0') }}</span>
            <div>
                <h3 class="steps__title">{{ paso.titulo }}</h3>
                <p class="steps__desc">{{ paso.desc }}</p>
            </div>
        </li>
    </ol>
</template>
