<script setup>
// Formulario «Cuéntanos tu caso». Se usa en /reserva y al final de cada landing.
// Obligatorios (4): nombre, teléfono o email, motivo y consentimiento informado.
// Opcionales: tipo de actividad, fecha preferida y texto libre.
import { useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PrivacyFirstLayer from './PrivacyFirstLayer.vue'
import { obtenerUtm, track } from '@/analytics'

const props = defineProps({
    // Página o recurso de origen: reserva, autonomos, ecommerce… (se guarda con la solicitud)
    origen: { type: String, default: 'reserva' },
    // Dónde se muestra, para el evento de medición (form_start / form_submit)
    formulario: { type: String, default: 'reserva' },
    // Segmento para medir: autonomo, ecommerce…
    segmento: { type: String, default: '' },
    motivoInicial: { type: String, default: '' },
    actividadInicial: { type: String, default: '' },
    // Muestra la fecha preferida (opcional). En las landings se omite para acortar.
    mostrarFecha: { type: Boolean, default: false },
    idPrefijo: { type: String, default: 'lead' },
})

const page = usePage()
const exito = computed(() => page.props.flash?.success)
const motivos = computed(() => page.props.selecto.formulario.motivos)
const actividades = computed(() => page.props.selecto.formulario.actividades)

const form = useForm({
    name: '',
    contact: '',
    reason: props.motivoInicial,
    activity_type: props.actividadInicial,
    date: '',
    description: '',
    consent: false,
    origin: props.origen,
})

// Las UTM de la primera visita viajan con la solicitud (llegan a tu hoja LEADS).
form.transform((datos) => ({ ...datos, ...obtenerUtm() }))

let empezado = false
function alEmpezar() {
    if (empezado) return
    empezado = true
    track('form_start', { formulario: props.formulario, segmento: props.segmento })
}

function enviar() {
    form.post(route('reserva.store'), {
        preserveScroll: true,
        onSuccess: () => {
            // Conversión principal. No se envía ningún dato personal a la analítica.
            track('form_submit', {
                formulario: props.formulario,
                segmento: props.segmento || form.reason,
                origen: props.origen,
                ...obtenerUtm(),
            })
            form.reset('name', 'contact', 'description', 'date', 'consent')
            empezado = false
        },
    })
}
</script>

<template>
    <div class="lead-form">
        <div v-if="exito" class="appointment-success" role="status">
            <span class="appointment-success__icon">✓</span>
            <div>
                <p class="appointment-success__title">Solicitud recibida</p>
                <p class="appointment-success__desc">{{ exito }}</p>
            </div>
        </div>

        <form class="appointment-form" novalidate @submit.prevent="enviar" @focusin="alEmpezar">
            <div class="form-group">
                <label class="form-label" :for="`${idPrefijo}-name`">Nombre *</label>
                <input :id="`${idPrefijo}-name`" v-model="form.name" type="text" class="form-input"
                    :class="{ 'form-input--error': form.errors.name }" placeholder="Tu nombre" autocomplete="name" />
                <span v-if="form.errors.name" class="form-error">{{ form.errors.name }}</span>
            </div>

            <div class="form-group">
                <label class="form-label" :for="`${idPrefijo}-contact`">Teléfono o email *</label>
                <input :id="`${idPrefijo}-contact`" v-model="form.contact" type="text" class="form-input"
                    :class="{ 'form-input--error': form.errors.contact }" placeholder="600 000 000 o tu@email.com"
                    autocomplete="email" />
                <span v-if="form.errors.contact" class="form-error">{{ form.errors.contact }}</span>
            </div>

            <div class="form-group">
                <label class="form-label" :for="`${idPrefijo}-reason`">Motivo de la consulta *</label>
                <select :id="`${idPrefijo}-reason`" v-model="form.reason" class="form-input"
                    :class="{ 'form-input--error': form.errors.reason }">
                    <option value="" disabled>Elige una opción</option>
                    <option v-for="(etiqueta, valor) in motivos" :key="valor" :value="valor">{{ etiqueta }}</option>
                </select>
                <span v-if="form.errors.reason" class="form-error">{{ form.errors.reason }}</span>
            </div>

            <div class="form-group">
                <label class="form-label" :for="`${idPrefijo}-activity`">Tipo de actividad <span class="lead-form__opt">(opcional)</span></label>
                <select :id="`${idPrefijo}-activity`" v-model="form.activity_type" class="form-input">
                    <option value="">Sin indicar</option>
                    <option v-for="(etiqueta, valor) in actividades" :key="valor" :value="valor">{{ etiqueta }}</option>
                </select>
            </div>

            <div v-if="mostrarFecha" class="form-group">
                <label class="form-label" :for="`${idPrefijo}-date`">Fecha preferida <span class="lead-form__opt">(opcional)</span></label>
                <input :id="`${idPrefijo}-date`" v-model="form.date" type="date" class="form-input"
                    :class="{ 'form-input--error': form.errors.date }" />
                <span class="lead-form__hint">La fecha definitiva la acordamos contigo al responderte.</span>
                <span v-if="form.errors.date" class="form-error">{{ form.errors.date }}</span>
            </div>

            <div class="form-group">
                <label class="form-label" :for="`${idPrefijo}-description`">Cuéntanos algo más <span class="lead-form__opt">(opcional)</span></label>
                <textarea :id="`${idPrefijo}-description`" v-model="form.description" class="form-input form-textarea"
                    rows="3" placeholder="Describe brevemente tu situación o tus dudas…"></textarea>
                <span v-if="form.errors.description" class="form-error">{{ form.errors.description }}</span>
            </div>

            <div class="form-group">
                <label class="lead-form__consent">
                    <input v-model="form.consent" type="checkbox" />
                    <span>
                        He leído la
                        <a :href="route('privacy.policy')" target="_blank" rel="noopener">política de privacidad</a>
                        y acepto que se traten mis datos para responder a mi solicitud. *
                    </span>
                </label>
                <span v-if="form.errors.consent" class="form-error">{{ form.errors.consent }}</span>
            </div>

            <button type="submit" class="form-submit" :disabled="form.processing">
                {{ form.processing ? 'Enviando…' : 'Cuéntanos tu caso' }}
            </button>

            <PrivacyFirstLayer />
        </form>
    </div>
</template>
