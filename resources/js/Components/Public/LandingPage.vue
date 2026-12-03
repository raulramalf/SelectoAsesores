<script setup>
// Plantilla común de las landings (/autonomos y /ecommerce), según la estrategia comercial:
// portada · «si te suena» · cómo trabajamos · qué incluye y qué no · precio · quién te atiende ·
// preguntas frecuentes · cierre con formulario de cuatro campos.
// Fuera de estas páginas: porcentajes de ahorro, «miles de clientes», testimonios, logos de
// terceros, «respuesta inmediata» y cualquier cifra fiscal sin fuente y fecha.
import { Link, usePage } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from './CtaLink.vue'
import FaqList from './FaqList.vue'
import FounderProfile from './FounderProfile.vue'
import ProcessSteps from './ProcessSteps.vue'
import LeadForm from './LeadForm.vue'
import ContenidoOrientativo from './ContenidoOrientativo.vue'
import { computed } from 'vue'

const props = defineProps({
    contenido: { type: Object, required: true },
})

const selecto = computed(() => usePage().props.selecto)
const contacto = computed(() => selecto.value.contacto)

// Solo enlazamos recursos que están publicados.
const secundario = computed(() => {
    const s = props.contenido.secundario
    if (!s) return null
    if (s.funcion && !selecto.value.funciones[s.funcion]) return null
    return s
})
</script>

<template>
    <PublicLayout>

        <!-- 1. Portada -->
        <section class="lp-hero lp-hero--art" :class="`lp-hero--${contenido.cierre.origen}`">
            <div class="lp-hero__content">
                <span class="lp-kicker">{{ contenido.etiqueta }}</span>
                <h1 class="lp-hero__title">{{ contenido.h1 }}</h1>
                <p class="lp-hero__lead">{{ contenido.subtitulo }}</p>
                <div class="lp-hero__actions">
                    <CtaLink :href="`/reserva?motivo=${contenido.cierre.motivo}&origen=${contenido.cierre.origen}`" :posicion="`${contenido.cierre.origen}-portada`" class="lp-btn" />
                    <Link v-if="secundario" :href="secundario.href" class="lp-link">{{ secundario.texto }}</Link>
                </div>
            </div>
        </section>

        <!-- 2. Si te suena algo de esto -->
        <section class="lp-section lp-section--alt">
            <div class="lp-container lp-container--narrow">
                <h2 class="lp-title lp-center">Si te suena algo de esto</h2>
                <ul class="lp-list lp-list--check">
                    <li v-for="item in contenido.problemas" :key="item">{{ item }}</li>
                </ul>
            </div>
        </section>

        <!-- 3. Cómo trabajamos -->
        <section class="lp-section">
            <div class="lp-container lp-container--narrow">
                <h2 class="lp-title lp-center">Cómo trabajamos</h2>
                <ProcessSteps :pasos="contenido.pasos" />
            </div>
        </section>

        <!-- Bloque extra opcional (p. ej. el umbral de IVA en ecommerce) -->
        <section v-if="contenido.umbral" class="lp-section lp-section--alt">
            <div class="lp-container lp-container--narrow">
                <h2 class="lp-title lp-center">{{ contenido.umbral.titulo }}</h2>
                <p v-for="parrafo in contenido.umbral.parrafos" :key="parrafo" class="lp-lead">{{ parrafo }}</p>
            </div>
        </section>

        <!-- 4. Qué incluye y qué no -->
        <section class="lp-section" :class="{ 'lp-section--alt': !contenido.umbral }">
            <div class="lp-container">
                <h2 class="lp-title lp-center">Qué incluye y qué no</h2>
                <div class="lp-grid lp-grid--2">
                    <article class="lp-card">
                        <h3 class="lp-card__title">Incluye</h3>
                        <ul class="lp-list lp-list--check">
                            <li v-for="item in contenido.incluye" :key="item">{{ item }}</li>
                        </ul>
                    </article>
                    <article class="lp-card">
                        <h3 class="lp-card__title">No incluye</h3>
                        <ul class="lp-list">
                            <li v-for="item in contenido.noIncluye" :key="item">{{ item }}</li>
                        </ul>
                        <p v-if="contenido.noIncluyeNota" class="lp-card__text">{{ contenido.noIncluyeNota }}</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- 5. Precio -->
        <section class="lp-section" :class="{ 'lp-section--alt': contenido.umbral }">
            <div class="lp-container lp-container--narrow lp-center">
                <h2 class="lp-title">Precio</h2>
                <slot name="precio" />
            </div>
        </section>

        <!-- 6. Quién te atiende -->
        <section class="lp-section lp-section--alt">
            <div class="lp-container lp-container--narrow">
                <h2 class="lp-title lp-center">Quién te atiende</h2>
                <FounderProfile compacto />
            </div>
        </section>

        <!-- 7. Preguntas frecuentes -->
        <section class="lp-section">
            <div class="lp-container lp-container--narrow">
                <h2 class="lp-title lp-center">Preguntas frecuentes</h2>
                <FaqList :items="contenido.faq" />
            </div>
        </section>

        <!-- 8. Cierre: formulario de cuatro campos, datos reales y primera capa de privacidad -->
        <section class="lp-section lp-section--alt" id="cuentanos-tu-caso">
            <div class="lp-container lp-container--form">
                <h2 class="lp-title lp-center">Cuéntanos tu caso</h2>
                <p class="lp-lead lp-center">{{ contenido.cierre.texto }}</p>

                <div class="appointment-form-wrapper">
                    <LeadForm
                        :origen="contenido.cierre.origen"
                        :formulario="contenido.cierre.origen"
                        :segmento="contenido.cierre.segmento"
                        :motivo-inicial="contenido.cierre.motivo"
                        :actividad-inicial="contenido.cierre.actividad"
                        :id-prefijo="contenido.cierre.origen"
                    />
                </div>

                <p class="lp-center lp-mt">
                    También puedes llamar al <a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a>
                    o escribir a <a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a>.
                </p>
                <ContenidoOrientativo />
            </div>
        </section>

    </PublicLayout>
</template>
