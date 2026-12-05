<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, nextTick } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from '@/Components/Public/PageHero.vue'
import PrivacyFirstLayer from '@/Components/Public/PrivacyFirstLayer.vue'
import RedesSociales from '@/Components/Public/RedesSociales.vue'
import { obtenerUtm } from '@/analytics'

const page = usePage()
const success = computed(() => page.props.flash?.success)
const contacto = computed(() => page.props.selecto.contacto)

const form = useForm({
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: '',
    consent: false,
    website: '', // campo trampa del filtro antispam: las personas no lo ven y siempre queda vacío
})

// website (campo trampa, siempre vacío) y _ts (cuándo se abrió el formulario): filtro antispam del servidor
const abiertoEn = Date.now()
form.transform((datos) => ({ ...datos, _ts: abiertoEn, ...obtenerUtm() }))

function submit() {
    form.post(route('contacto.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        // Con errores, el foco va al primer campo con fallo (WCAG 3.3.1)
        onError: () => nextTick(() => document.querySelector('.sx-form [aria-invalid="true"]')?.focus()),
    })
}

// Un solo teléfono y un solo email; las redes salen aparte, como iconos, solo si hay URL real configurada.
const contactItems = computed(() => {
    const c = contacto.value
    const items = [
        { label: 'Teléfono', value: c.telefono_visible, href: `tel:${c.telefono}` },
        { label: 'Email', value: c.email, href: `mailto:${c.email}` },
    ]
    return items
})
</script>

<template>
    <PublicLayout>

        <PageHero etiqueta="Contacto" foto="mesa">
            <template #titulo>Estamos aquí <em>para ayudarte</em></template>
            <template #lead>Escríbenos o llámanos y te respondemos lo antes posible.</template>
        </PageHero>

        <section class="sx-section sx-tone-mid">
            <div class="sx-container sx-formpage">

                <div class="sx-formpage__info">
                    <span class="sx-kicker">Datos de contacto</span>
                    <h2 class="sx-title sx-title--sm">Hablemos de tu caso</h2>

                    <div class="sx-contact-block">
                        <div v-for="item in contactItems" :key="item.label">
                            <span>{{ item.label }}</span>
                            <a :href="item.href"
                                :target="item.externo ? '_blank' : undefined"
                                :rel="item.externo ? 'noopener noreferrer' : undefined">{{ item.value }}</a>
                        </div>
                        <div v-if="contacto.linkedin || contacto.instagram">
                            <span>Redes</span>
                            <RedesSociales />
                        </div>
                        <div>
                            <span>Horario de atención</span>
                            <small>{{ contacto.horario }}</small>
                        </div>
                    </div>
                </div>

                <div class="sx-form-card">
                    <div v-if="success" class="sx-success" role="status">
                        <div>
                            <b>Mensaje enviado</b>
                            <span>{{ success }}</span>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="sx-form" novalidate>
                        <!-- Campo trampa antispam: fuera de pantalla y oculto a lectores de pantalla y teclado -->
                        <input v-model="form.website" type="text" name="website" class="sr-only" tabindex="-1" autocomplete="off" aria-hidden="true" />

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="contacto-name">Nombre *</label>
                                <input id="contacto-name" v-model="form.name" aria-required="true" :aria-invalid="form.errors.name ? 'true' : undefined" :aria-describedby="form.errors.name ? 'contacto-name-error' : undefined" type="text" class="form-input"
                                    :class="{ 'form-input--error': form.errors.name }" placeholder="Tu nombre" autocomplete="name" />
                                <span v-if="form.errors.name" id="contacto-name-error" class="form-error" role="alert">{{ form.errors.name }}</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="contacto-phone">Teléfono</label>
                                <input id="contacto-phone" v-model="form.phone" type="tel" class="form-input"
                                    placeholder="600 000 000" autocomplete="tel" />
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="contacto-email">Email *</label>
                            <input id="contacto-email" v-model="form.email" aria-required="true" :aria-invalid="form.errors.email ? 'true' : undefined" :aria-describedby="form.errors.email ? 'contacto-email-error' : undefined" type="email" class="form-input"
                                :class="{ 'form-input--error': form.errors.email }" placeholder="tu@email.com" autocomplete="email" />
                            <span v-if="form.errors.email" id="contacto-email-error" class="form-error" role="alert">{{ form.errors.email }}</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="contacto-subject">Asunto *</label>
                            <input id="contacto-subject" v-model="form.subject" aria-required="true" :aria-invalid="form.errors.subject ? 'true' : undefined" :aria-describedby="form.errors.subject ? 'contacto-subject-error' : undefined" type="text" class="form-input"
                                :class="{ 'form-input--error': form.errors.subject }" placeholder="¿En qué podemos ayudarte?" />
                            <span v-if="form.errors.subject" id="contacto-subject-error" class="form-error" role="alert">{{ form.errors.subject }}</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="contacto-message">Mensaje *</label>
                            <textarea id="contacto-message" v-model="form.message" aria-required="true" :aria-invalid="form.errors.message ? 'true' : undefined" :aria-describedby="form.errors.message ? 'contacto-message-error' : undefined" class="form-input form-textarea"
                                :class="{ 'form-input--error': form.errors.message }"
                                placeholder="Escribe tu consulta aquí…" rows="5"></textarea>
                            <span v-if="form.errors.message" id="contacto-message-error" class="form-error" role="alert">{{ form.errors.message }}</span>
                        </div>

                        <div class="form-group">
                            <label class="lead-form__consent">
                                <input v-model="form.consent" type="checkbox" aria-required="true" :aria-invalid="form.errors.consent ? 'true' : undefined" :aria-describedby="form.errors.consent ? 'contacto-consent-error' : undefined" />
                                <span>
                                    He leído la
                                    <Link :href="route('privacy.policy')">política de privacidad</Link>
                                    y acepto que se traten mis datos para responder a mi mensaje. *
                                </span>
                            </label>
                            <span v-if="form.errors.consent" id="contacto-consent-error" class="form-error" role="alert">{{ form.errors.consent }}</span>
                        </div>

                        <button type="submit" class="form-submit" :disabled="form.processing">
                            {{ form.processing ? 'Enviando…' : 'Enviar mensaje' }}
                        </button>

                        <PrivacyFirstLayer finalidad="Atender tu mensaje y responderte." />
                    </form>
                </div>

            </div>
        </section>

    </PublicLayout>
</template>
