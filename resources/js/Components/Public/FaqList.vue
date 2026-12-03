<script setup>
// Preguntas frecuentes con <details>: accesible, sin JavaScript y legible por buscadores.
defineProps({
    items: { type: Array, required: true }, // [{ pregunta, respuesta }]
})
</script>

<template>
    <div class="faq">
        <details v-for="item in items" :key="item.pregunta" class="faq__item">
            <summary class="faq__q">{{ item.pregunta }}</summary>
            <p class="faq__a">{{ item.respuesta }}</p>
        </details>
    </div>
</template>
