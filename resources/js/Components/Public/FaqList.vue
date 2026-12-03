<script setup>
// Preguntas frecuentes con <details>: accesible, sin JavaScript y legible por buscadores.
defineProps({
    items: { type: Array, required: true }, // [{ pregunta, respuesta }]
})
</script>

<template>
    <div class="sx-faq">
        <details v-for="item in items" :key="item.pregunta">
            <summary>{{ item.pregunta }}</summary>
            <p>{{ item.respuesta }}</p>
        </details>
    </div>
</template>
