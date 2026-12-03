<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import FounderProfile from '@/Components/Public/FounderProfile.vue'
import ProcessSteps from '@/Components/Public/ProcessSteps.vue'

const proceso = [
    { titulo: 'Primera consulta', desc: '15 minutos, gratuita y sin compromiso, para entender tu actividad.' },
    { titulo: 'Plan de obligaciones', desc: 'Qué presentas, cuándo y qué documentos preparar.' },
    { titulo: 'Gestión trimestral', desc: 'Presentamos tus impuestos y te contamos qué sale y por qué.' },
    { titulo: 'Seguimiento', desc: 'Resolvemos tus dudas dentro del alcance de tu plan.' },
]
</script>

<template>
    <PublicLayout>

        <section class="lp-hero lp-hero--compact lp-hero--art lp-hero--nosotros">
            <div class="lp-hero__content">
                <span class="lp-kicker">Nosotros</span>
                <h1 class="lp-hero__title">Una persona que conoce <em>tu caso</em></h1>
                <p class="lp-hero__lead">
                    Selecto Asesores nace para que los autónomos y pequeños negocios entiendan sus impuestos
                    y tengan sus cuentas en orden, con alguien cercano que se lo explique.
                </p>
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container lp-container--narrow">
                <p class="lp-kicker lp-center">Quién te atiende</p>
                <FounderProfile />
            </div>
        </section>

        <section class="lp-section lp-section--alt">
            <div class="lp-container lp-container--narrow">
                <p class="lp-kicker lp-center">Cómo trabajamos</p>
                <h2 class="lp-title lp-center">Un proceso en cuatro pasos</h2>
                <ProcessSteps :pasos="proceso" />
            </div>
        </section>

        <section class="home-cta">
            <h2 class="lp-title">¿Hablamos de tu caso?</h2>
            <p class="lp-lead">Primera consulta de 15 minutos, gratuita y sin compromiso.</p>
            <CtaLink posicion="nosotros-final" class="home-cta__btn" />
        </section>

    </PublicLayout>
</template>
