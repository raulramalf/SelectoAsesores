<script setup>
// Marco común de las páginas legales (aviso legal, privacidad y cookies).
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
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
        <div class="legal-page">

            <header class="legal-hero">
                <div class="legal-hero__bg"></div>
                <div class="legal-hero__content">
                    <span class="legal-tag">{{ etiqueta }}</span>
                    <h1 class="legal-title">{{ titulo }} <em>{{ destacado }}</em></h1>
                    <p v-if="descripcion" class="legal-hero__desc">{{ descripcion }}</p>
                </div>
            </header>

            <div class="legal-wrapper">
                <div class="legal-card">
                    <slot />
                    <p class="legal-updated">Última actualización: {{ fecha }}.</p>
                </div>

                <div class="legal-cta">
                    <p class="legal-cta__text">¿Tienes dudas? Escríbenos o cuéntanos tu caso.</p>
                    <Link :href="route('reserva')" class="legal-cta__btn" data-cta="legal">Cuéntanos tu caso</Link>
                </div>
            </div>

        </div>
    </PublicLayout>
</template>
