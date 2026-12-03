<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from '@/Components/Public/PageHero.vue'
import CasoGuiado from '@/Components/Public/CasoGuiado.vue'

defineProps({
    // Vienen de /reserva?motivo=…&origen=… (enlaces desde servicios y recursos)
    motivoInicial: { type: String, default: '' },
    origenInicial: { type: String, default: 'reserva' },
})

const fundador = computed(() => usePage().props.selecto.fundador)

const infoItems = computed(() => [
    {
        titulo: 'Casi todo con un clic',
        desc: 'Cinco pasos cortos; puedes saltarte los que no te encajen. Solo el primero y tus datos son obligatorios.',
    },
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
        desc: 'Te contactamos por el canal que elijas para acordar el día y la hora que mejor te vengan.',
    },
])
</script>

<template>
    <PublicLayout>

        <PageHero etiqueta="Primera consulta">
            <template #titulo>Cuéntanos <em>tu caso</em></template>
            <template #lead>
                Respóndenos a unas preguntas rápidas para que, cuando te llamemos, ya sepamos qué
                necesitas. Primera consulta de 15 minutos, gratuita y sin compromiso.
            </template>
        </PageHero>

        <section class="sx-section sx-tone-mid">
            <div class="sx-container sx-formpage">

                <div class="sx-formpage__info">
                    <span class="sx-kicker">Qué puedes esperar</span>
                    <h2 class="sx-title sx-title--sm">Cinco preguntas, sin papeleo</h2>

                    <ul class="sx-expect">
                        <li v-for="item in infoItems" :key="item.titulo">
                            <b>{{ item.titulo }}</b>
                            <span>{{ item.desc }}</span>
                        </li>
                    </ul>

                    <p class="sx-note sx-mt">
                        ¿Solo tienes una duda o prefieres llamar o escribir?
                        <Link href="/contacto">Ve a la página de contacto</Link>.
                    </p>
                </div>

                <div class="sx-form-card">
                    <CasoGuiado
                        :origen="origenInicial"
                        formulario="reserva"
                        :motivo-inicial="motivoInicial"
                        id-prefijo="reserva"
                    />
                </div>

            </div>
        </section>

    </PublicLayout>
</template>
