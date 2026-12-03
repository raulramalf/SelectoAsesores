<script setup>
// Plantilla común de las landings (/autonomos y /ecommerce), según la estrategia comercial:
// portada · «si te suena» · cómo trabajamos · qué incluye y qué no · precio · quién te atiende ·
// preguntas frecuentes · cierre con formulario de cuatro campos.
// Fuera de estas páginas: porcentajes de ahorro, «miles de clientes», testimonios, logos de
// terceros, «respuesta inmediata» y cualquier cifra fiscal sin fuente y fecha.
import { Link, usePage } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from './PageHero.vue'
import CtaLink from './CtaLink.vue'
import FaqList from './FaqList.vue'
import FounderProfile from './FounderProfile.vue'
import ProcessSteps from './ProcessSteps.vue'
import LeadForm from './LeadForm.vue'
import ContenidoOrientativo from './ContenidoOrientativo.vue'
import { computed } from 'vue'

const props = defineProps({
    contenido: { type: Object, required: true },
    // Fotografía de la cabecera (nombre en public/images/fotos)
    foto: { type: String, default: '' },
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
        <PageHero :etiqueta="contenido.etiqueta" :foto="foto">
            <template #titulo>{{ contenido.h1 }}</template>
            <template #lead>{{ contenido.subtitulo }}</template>
            <template #actions>
                <CtaLink :href="`/reserva?motivo=${contenido.cierre.motivo}&origen=${contenido.cierre.origen}`" :posicion="`${contenido.cierre.origen}-portada`" class="sx-btn" />
                <Link v-if="secundario" :href="secundario.href" class="sx-link">{{ secundario.texto }}</Link>
            </template>
        </PageHero>

        <!-- 2. Si te suena algo de esto -->
        <section class="sx-section sx-tone-light">
            <div class="sx-container sx-faq-layout">
                <div>
                    <span class="sx-kicker">Quizá te suene</span>
                    <h2 class="sx-title">Si te suena <em>algo de esto</em></h2>
                </div>
                <ul class="sx-problems">
                    <li v-for="item in contenido.problemas" :key="item">{{ item }}</li>
                </ul>
            </div>
        </section>

        <!-- 3. Cómo trabajamos -->
        <section class="sx-section sx-tone-arena sx-tone-light">
            <div class="sx-container">
                <div class="sx-head">
                    <div>
                        <span class="sx-kicker">Proceso</span>
                        <h2 class="sx-title">Cómo trabajamos</h2>
                    </div>
                </div>
                <ProcessSteps :pasos="contenido.pasos" />
            </div>
        </section>

        <!-- Bloque extra opcional (p. ej. el umbral de IVA en ecommerce) -->
        <section v-if="contenido.umbral" class="sx-section sx-tone-light">
            <div class="sx-container sx-who">
                <div>
                    <span class="sx-kicker">Importante</span>
                    <h2 class="sx-title sx-title--sm">{{ contenido.umbral.titulo }}</h2>
                </div>
                <div class="sx-prose">
                    <p v-for="parrafo in contenido.umbral.parrafos" :key="parrafo">{{ parrafo }}</p>
                </div>
            </div>
        </section>

        <!-- 4. Qué incluye y qué no -->
        <section class="sx-section sx-tone-light" :class="{ 'sx-tone-arena': contenido.umbral }">
            <div class="sx-container">
                <div class="sx-head">
                    <div>
                        <span class="sx-kicker">Alcance</span>
                        <h2 class="sx-title">Qué incluye y qué no</h2>
                    </div>
                </div>
                <div class="sx-two">
                    <div>
                        <h3>Incluye</h3>
                        <ul class="sx-checks">
                            <li v-for="item in contenido.incluye" :key="item">{{ item }}</li>
                        </ul>
                    </div>
                    <div>
                        <h3>No incluye</h3>
                        <ul class="sx-plain">
                            <li v-for="item in contenido.noIncluye" :key="item">{{ item }}</li>
                        </ul>
                        <p v-if="contenido.noIncluyeNota" class="sx-note sx-mt">{{ contenido.noIncluyeNota }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. Precio -->
        <section class="sx-section sx-tone-dark">
            <div class="sx-container sx-container--narrow sx-center">
                <span class="sx-kicker sx-kicker--center">Precio</span>
                <h2 class="sx-title">Sin letra pequeña</h2>
                <div class="sx-mt">
                    <slot name="precio" />
                </div>
            </div>
        </section>

        <!-- 6. Quién te atiende -->
        <section class="sx-section sx-tone-light">
            <div class="sx-container sx-who">
                <div>
                    <span class="sx-kicker">Quién te atiende</span>
                    <h2 class="sx-title">Una sola persona, <em>tu caso</em></h2>
                </div>
                <FounderProfile compacto />
            </div>
        </section>

        <!-- 7. Preguntas frecuentes -->
        <section class="sx-section sx-tone-paper2 sx-tone-light">
            <div class="sx-container sx-faq-layout">
                <div>
                    <span class="sx-kicker">Preguntas frecuentes</span>
                    <h2 class="sx-title">Lo que más nos preguntan</h2>
                </div>
                <FaqList :items="contenido.faq" />
            </div>
        </section>

        <!-- 8. Cierre: formulario de cuatro campos, datos reales y primera capa de privacidad -->
        <section class="sx-section sx-tone-light" id="cuentanos-tu-caso">
            <div class="sx-container sx-formpage">
                <div class="sx-formpage__info">
                    <span class="sx-kicker">Cuéntanos tu caso</span>
                    <h2 class="sx-title">Cuatro datos y <em>empezamos</em></h2>
                    <p class="sx-lead">{{ contenido.cierre.texto }}</p>
                    <div class="sx-contact-block">
                        <div><span>Teléfono</span><a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a></div>
                        <div><span>Email</span><a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a></div>
                    </div>
                    <ContenidoOrientativo />
                </div>
                <div class="sx-form-card">
                    <LeadForm
                        :origen="contenido.cierre.origen"
                        :formulario="contenido.cierre.origen"
                        :segmento="contenido.cierre.segmento"
                        :motivo-inicial="contenido.cierre.motivo"
                        :actividad-inicial="contenido.cierre.actividad"
                        :id-prefijo="contenido.cierre.origen"
                    />
                </div>
            </div>
        </section>

    </PublicLayout>
</template>
