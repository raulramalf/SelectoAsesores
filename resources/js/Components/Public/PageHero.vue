<script setup>
// Cabecera de las páginas interiores: etiqueta, título (con <em> para el matiz en cursiva),
// entradilla y, si se indica, una fotografía a sangre a la derecha (en móvil, debajo del texto).
import Foto from './Foto.vue'

defineProps({
    etiqueta: { type: String, default: '' },
    foto: { type: String, default: '' },
    foco: { type: String, default: '' },
})
</script>

<template>
    <section class="sx-hero sx-tone-dark" :class="foto ? 'sx-hero--page' : 'sx-hero--text'">
        <div class="sx-hero__inner">
            <div class="sx-hero__text">
                <span v-if="etiqueta" class="sx-kicker">{{ etiqueta }}</span>
                <h1 class="sx-hero__title"><slot name="titulo" /></h1>
                <p v-if="$slots.lead" class="sx-hero__lead"><slot name="lead" /></p>
                <div v-if="$slots.actions" class="sx-actions"><slot name="actions" /></div>
            </div>
        </div>
        <div v-if="foto" class="sx-hero__media">
            <Foto :nombre="foto" :foco="foco" sizes="(max-width: 900px) 100vw, 50vw" prioridad />
        </div>
    </section>
</template>
