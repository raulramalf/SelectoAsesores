<script setup>
// Llamada a la acción de cierre de página: mensaje cercano, un único botón y los datos de contacto reales.
// Con `foto`, la imagen queda de fondo bajo un velo marino; sin ella, fondo liso.
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import CtaLink from './CtaLink.vue'
import Foto from './Foto.vue'

defineProps({
    etiqueta: { type: String, default: 'Siguiente paso' },
    texto: { type: String, required: true },
    posicion: { type: String, required: true },
    foto: { type: String, default: '' },
    href: { type: String, default: '/reserva' },
})

const contacto = computed(() => usePage().props.selecto.contacto)
</script>

<template>
    <section class="sx-cta sx-tone-dark">
        <div v-if="foto" class="sx-cta__bg"><Foto :nombre="foto" sizes="100vw" /></div>
        <div class="sx-container sx-cta__inner">
            <div>
                <span class="sx-kicker">{{ etiqueta }}</span>
                <h2 class="sx-title"><slot name="titulo" /></h2>
                <p class="sx-lead">{{ texto }}</p>
                <div class="sx-actions"><CtaLink :href="href" :posicion="posicion" class="sx-btn" /></div>
            </div>
            <ul class="sx-cta__contact">
                <li><span>Teléfono</span><a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a></li>
                <li><span>Email</span><a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a></li>
                <li><span>Horario</span><b>{{ contacto.horario }}</b></li>
            </ul>
        </div>
    </section>
</template>
