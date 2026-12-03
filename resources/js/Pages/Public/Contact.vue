<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PrivacyFirstLayer from '@/Components/Public/PrivacyFirstLayer.vue'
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
})

form.transform((datos) => ({ ...datos, ...obtenerUtm() }))

function submit() {
    form.post(route('contacto.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    })
}

// Un solo teléfono y un solo email; redes solo si hay URL real configurada.
const contactItems = computed(() => {
    const c = contacto.value
    const items = [
        { label: 'Teléfono', value: c.telefono_visible, href: `tel:${c.telefono}` },
        { label: 'Email', value: c.email, href: `mailto:${c.email}` },
    ]
    if (c.instagram) items.push({ label: 'Instagram', value: 'Instagram', href: c.instagram, externo: true })
    if (c.linkedin) items.push({ label: 'LinkedIn', value: 'LinkedIn', href: c.linkedin, externo: true })
    return items
})
</script>

<template>
    <PublicLayout>

        <section class="appointment-hero appointment-hero--art appointment-hero--contacto">
            <div class="appointment-hero__overlay"></div>
            <div class="appointment-hero__content">
                <span class="section-tag">Contacto</span>
                <h1 class="appointment-hero__title">
                    Estamos aquí<br>
                    <em>para ayudarte</em>
                </h1>
                <p class="appointment-hero__desc">
                    Escríbenos o llámanos y te respondemos lo antes posible.
                </p>
            </div>
        </section>

        <section class="contact-section">
            <div class="contact-wrapper">

                <div class="contact-info">
                    <h2 class="contact-info__title">Datos de contacto</h2>

                    <div v-for="item in contactItems" :key="item.label" class="contact-info__item">
                        <span class="contact-info__label">{{ item.label }}</span>
                        <a :href="item.href" class="contact-info__value"
                            :target="item.externo ? '_blank' : undefined"
                            :rel="item.externo ? 'noopener noreferrer' : undefined">{{ item.value }}</a>
                    </div>

                    <div style="margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border);">
                        <p class="contact-info__label" style="margin-bottom: 12px;">Horario de atención</p>
                        <p style="font-size: 13px; color: var(--text-muted); line-height: 1.8;">{{ contacto.horario }}</p>
                    </div>
                </div>

                <div class="contact-form-wrapper">

                    <div v-if="success" class="appointment-success" role="status">
                        <span class="appointment-success__icon">✓</span>
                        <div>
                            <p class="appointment-success__title">Mensaje enviado</p>
                            <p class="appointment-success__desc">{{ success }}</p>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="appointment-form" novalidate>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="contacto-name">Nombre *</label>
                                <input id="contacto-name" v-model="form.name" type="text" class="form-input"
                                    :class="{ 'form-input--error': form.errors.name }" placeholder="Tu nombre" autocomplete="name" />
                                <span v-if="form.errors.name" class="form-error">{{ form.errors.name }}</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="contacto-phone">Teléfono</label>
                                <input id="contacto-phone" v-model="form.phone" type="tel" class="form-input"
                                    placeholder="600 000 000" autocomplete="tel" />
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="contacto-email">Email *</label>
                            <input id="contacto-email" v-model="form.email" type="email" class="form-input"
                                :class="{ 'form-input--error': form.errors.email }" placeholder="tu@email.com" autocomplete="email" />
                            <span v-if="form.errors.email" class="form-error">{{ form.errors.email }}</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="contacto-subject">Asunto *</label>
                            <input id="contacto-subject" v-model="form.subject" type="text" class="form-input"
                                :class="{ 'form-input--error': form.errors.subject }" placeholder="¿En qué podemos ayudarte?" />
                            <span v-if="form.errors.subject" class="form-error">{{ form.errors.subject }}</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="contacto-message">Mensaje *</label>
                            <textarea id="contacto-message" v-model="form.message" class="form-input form-textarea"
                                :class="{ 'form-input--error': form.errors.message }"
                                placeholder="Escribe tu consulta aquí…" rows="5"></textarea>
                            <span v-if="form.errors.message" class="form-error">{{ form.errors.message }}</span>
                        </div>

                        <div class="form-group">
                            <label class="lead-form__consent">
                                <input v-model="form.consent" type="checkbox" />
                                <span>
                                    He leído la
                                    <Link :href="route('privacy.policy')">política de privacidad</Link>
                                    y acepto que se traten mis datos para responder a mi mensaje. *
                                </span>
                            </label>
                            <span v-if="form.errors.consent" class="form-error">{{ form.errors.consent }}</span>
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
