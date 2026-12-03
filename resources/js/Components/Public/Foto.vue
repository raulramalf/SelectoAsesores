<script setup>
// Fotografía corporativa autoalojada: WebP en varios tamaños (public/images/fotos/<nombre>-<ancho>.webp).
// Por defecto es decorativa (alt vacío): el mensaje lo da el texto, no la imagen.
// Para cambiar una foto basta con sustituir esos ficheros por otros con el mismo nombre
// (mismo formato horizontal 3:2; ver docs/FOTOGRAFIAS.md).
import { computed } from 'vue'

const props = defineProps({
    nombre: { type: String, required: true },
    anchos: { type: Array, default: () => [900, 1600] },
    sizes: { type: String, default: '100vw' },
    alt: { type: String, default: '' },
    // Punto de la foto que debe quedar visible al recortar (object-position), p. ej. '40% 70%'
    foco: { type: String, default: '' },
    // Solo para la imagen principal de la página (carga inmediata)
    prioridad: { type: Boolean, default: false },
})

const ruta = (w) => `/images/fotos/${props.nombre}-${w}.webp`
const srcset = computed(() => props.anchos.map((w) => `${ruta(w)} ${w}w`).join(', '))
const src = computed(() => ruta(props.anchos[Math.min(1, props.anchos.length - 1)]))
</script>

<template>
    <img
        :src="src"
        :srcset="srcset"
        :sizes="sizes"
        :alt="alt"
        :style="foco ? { objectPosition: foco } : undefined"
        width="1600"
        height="1067"
        :loading="prioridad ? 'eager' : 'lazy'"
        :fetchpriority="prioridad ? 'high' : 'auto'"
        decoding="async"
    />
</template>
