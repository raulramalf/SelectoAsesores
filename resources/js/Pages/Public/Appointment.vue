<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from '@/Components/Public/PageHero.vue'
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

        <PageHero etiqueta="Primera consulta">
            <template #titulo>Cuéntanos <em>tu caso</em></template>
            <template #lead>
                Dinos quién eres, cómo contactarte y qué necesitas. Te escribimos para concretar
                una primera consulta de 15 minutos, gratuita y sin compromiso.
            </template>
        </PageHero>

        <section class="sx-section sx-tone-light">
            <div class="sx-container sx-formpage">

                <div class="sx-formpage__info">
                    <span class="sx-kicker">Qué puedes esperar</span>
                    <h2 class="sx-title sx-title--sm">Un primer contacto sencillo</h2>

                    <ul class="sx-expect">
                        <li v-for="item in infoItems" :key="item.titulo">
                            <b>{{ item.titulo }}</b>
                            <span>{{ item.desc }}</span>
                        </li>
                    </ul>

                    <div class="sx-contact-block">
                        <div>
                            <span>¿Prefieres llamarnos?</span>
                            <a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a>
                        </div>
                        <div>
                            <span>O escríbenos a</span>
                            <a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a>
                        </div>
                    </div>
                </div>

                <div class="sx-form-card">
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
