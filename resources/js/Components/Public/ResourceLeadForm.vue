<script setup>
// Formulario OPCIONAL que aparece tras ver el resultado del test o de la calculadora.
// El resultado ya se ha visto sin dejar datos. Aquí solo: nombre, teléfono o email y una
// casilla de contacto SIN marcar. No se pide nada más.
import axios from 'axios'
import { reactive, ref } from 'vue'
import PrivacyFirstLayer from './PrivacyFirstLayer.vue'
import { obtenerUtm, track } from '@/analytics'

const props = defineProps({
    recurso: { type: String, required: true }, // diagnostico | calculadora
    resumen: { type: String, default: '' },    // texto del resultado que se envía a Selecto Asesores
    titulo: { type: String, default: 'Recibe este resultado y revisamos tu caso' },
})

const datos = reactive({ name: '', contact: '', consent: false })
const errores = ref({})
const errorGeneral = ref('')
const enviando = ref(false)
const enviado = ref(false)

async function enviar() {
    enviando.value = true
    errores.value = {}
    errorGeneral.value = ''

    try {
        await axios.post('/recursos/lead', {
            recurso: props.recurso,
            name: datos.name,
            contact: datos.contact,
            consent: datos.consent,
            resumen: props.resumen,
            ...obtenerUtm(),
        })
        enviado.value = true
        // Sin nombre, email, teléfono ni importes: solo el recurso.
        track('lead_submit_resource', { recurso: props.recurso })
    } catch (error) {
        const respuesta = error.response
        if (respuesta?.status === 422) {
            errores.value = Object.fromEntries(
                Object.entries(respuesta.data.errors ?? {}).map(([campo, mensajes]) => [campo, mensajes[0]])
            )
        } else if (respuesta?.status === 429) {
            errorGeneral.value = 'Demasiados intentos seguidos. Espera un minuto y vuelve a probar.'
        } else {
            errorGeneral.value = 'No hemos podido enviar tus datos. Inténtalo de nuevo o escríbenos por email.'
        }
    } finally {
        enviando.value = false
    }
}
</script>

<template>
    <div class="resource-lead">
        <div v-if="enviado" class="appointment-success" role="status">
            <span class="appointment-success__icon">✓</span>
            <div>
                <p class="appointment-success__title">Recibido</p>
                <p class="appointment-success__desc">Revisaremos tu resultado y te contactaremos.</p>
            </div>
        </div>

        <form v-else class="appointment-form" novalidate @submit.prevent="enviar">
            <h3 class="resource-lead__title">{{ titulo }}</h3>
            <p class="resource-lead__hint">Es opcional: tu resultado ya lo tienes arriba.</p>

            <div class="form-group">
                <label class="form-label" :for="`${recurso}-name`">Nombre *</label>
                <input :id="`${recurso}-name`" v-model="datos.name" type="text" class="form-input"
                    :class="{ 'form-input--error': errores.name }" autocomplete="name" />
                <span v-if="errores.name" class="form-error">{{ errores.name }}</span>
            </div>

            <div class="form-group">
                <label class="form-label" :for="`${recurso}-contact`">Teléfono o email *</label>
                <input :id="`${recurso}-contact`" v-model="datos.contact" type="text" class="form-input"
                    :class="{ 'form-input--error': errores.contact }" autocomplete="email" />
                <span v-if="errores.contact" class="form-error">{{ errores.contact }}</span>
            </div>

            <div class="form-group">
                <label class="lead-form__consent">
                    <input v-model="datos.consent" type="checkbox" />
                    <span>Quiero que me contactéis para comentar mi resultado. He leído la
                        <a :href="route('privacy.policy')" target="_blank" rel="noopener">política de privacidad</a>. *</span>
                </label>
                <span v-if="errores.consent" class="form-error">{{ errores.consent }}</span>
            </div>

            <p v-if="errorGeneral" class="form-error" role="alert">{{ errorGeneral }}</p>

            <button type="submit" class="form-submit" :disabled="enviando">
                {{ enviando ? 'Enviando…' : 'Recibe este resultado y revisamos tu caso' }}
            </button>

            <PrivacyFirstLayer finalidad="Contactar contigo para comentar el resultado que acabas de ver." />
        </form>
    </div>
</template>
