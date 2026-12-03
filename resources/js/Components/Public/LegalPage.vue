<script setup>
// Marco común de las páginas legales (aviso legal, privacidad y cookies).
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from './PageHero.vue'
import CierreCta from './CierreCta.vue'
import '@/../../resources/css/legal.css'

defineProps({
    etiqueta: { type: String, required: true },
    titulo: { type: String, required: true },
    destacado: { type: String, required: true },
    descripcion: { type: String, default: '' },
})

const fecha = computed(() => {
    const iso = usePage().props.selecto.legal_actualizado
    const d = new Date(`${iso}T12:00:00`)
    return Number.isNaN(d.getTime())
        ? iso
        : d.toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' })
})
</script>

<template>
    <PublicLayout>
        <PageHero :etiqueta="etiqueta">
            <template #titulo>{{ titulo }} <em>{{ destacado }}</em></template>
            <template v-if="descripcion" #lead>{{ descripcion }}</template>
        </PageHero>

        <section class="sx-section sx-tone-light sx-legal">
            <div class="legal-wrapper">
                <div class="legal-card">
                    <slot />
                    <p class="legal-updated">Última actualización: {{ fecha }}.</p>
                </div>
            </div>
        </section>

        <CierreCta etiqueta="¿Dudas?" texto="Escríbenos o cuéntanos tu caso y te respondemos lo antes posible." posicion="legal">
            <template #titulo>Si algo no te queda claro, <em>pregúntanos</em></template>
        </CierreCta>
    </PublicLayout>
</template>
