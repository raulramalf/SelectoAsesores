<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import LeadForm from '@/Components/Public/LeadForm.vue'

defineProps({
    // Vienen de /reserva?motivo=…&origen=… (enlaces desde servicios y recursos)
    motivoInicial: { type: String, default: '' },
    origenInicial: { type: String, default: 'reserva' },
})

const contacto = computed(() => usePage().props.selecto.contacto)
const fundador = computed(() => usePage().props.selecto.fundador)

const infoItems = computed(() => [
    {
        titulo: 'Sin compromiso',
        desc: 'La primera consulta es gratuita y no te obliga a nada.',
    },
    {
        titulo: 'Una persona, tu caso',
        desc: `Te atiende ${fundador.value.nombre}, que lleva tu caso de principio a fin.`,
    },
    {
        titulo: 'Por videollamada o teléfono',
        desc: 'Te contactamos para acordar el día y la hora que mejor te vengan.',
    },
])
</script>

<template>
    <PublicLayout>

        <section class="appointment-hero appointment-hero--art appointment-hero--reserva">
            <div class="appointment-hero__overlay"></div>
            <div class="appointment-hero__content">
                <span class="section-tag">Primera consulta</span>
                <h1 class="appointment-hero__title">
                    Cuéntanos <em>tu caso</em>
                </h1>
                <p class="appointment-hero__desc">
                    Dinos quién eres, cómo contactarte y qué necesitas. Te escribimos para concretar
                    una primera consulta de 15 minutos, gratuita y sin compromiso.
                </p>
            </div>
        </section>

        <section class="appointment-section">
            <div class="appointment-wrapper">

                <div class="appointment-info">
                    <h2 class="appointment-info__title">¿Qué puedes esperar?</h2>

                    <div v-for="item in infoItems" :key="item.titulo" class="appointment-info__item">
                        <div class="appointment-info__icon">—</div>
                        <div>
                            <p class="appointment-info__item-title">{{ item.titulo }}</p>
                            <p class="appointment-info__item-desc">{{ item.desc }}</p>
                        </div>
                    </div>

                    <div class="appointment-info__contacto">
                        <p class="appointment-info__contacto-label">¿Prefieres llamarnos?</p>
                        <a :href="`tel:${contacto.telefono}`" class="appointment-info__contacto-tel">{{ contacto.telefono_visible }}</a>
                        <p class="appointment-info__contacto-label" style="margin-top:8px;">O escríbenos a</p>
                        <a :href="`mailto:${contacto.email}`" class="appointment-info__contacto-mail">{{ contacto.email }}</a>
                    </div>
                </div>

                <div class="appointment-form-wrapper">
                    <LeadForm
                        :origen="origenInicial"
                        formulario="reserva"
                        :motivo-inicial="motivoInicial"
                        mostrar-fecha
                        id-prefijo="reserva"
                    />
                </div>

            </div>
        </section>

    </PublicLayout>
</template>
