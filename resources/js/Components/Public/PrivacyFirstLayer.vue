<script setup>
// Primera capa de información sobre privacidad (art. 11 LOPDGDD): quién trata los datos,
// para qué, con qué base y cómo ejercer derechos, con enlace a la política completa.
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

defineProps({
    // Finalidad concreta del formulario en el que se muestra.
    finalidad: { type: String, default: 'Atender tu solicitud y contactar contigo para responderla.' },
})

const selecto = computed(() => usePage().props.selecto)
</script>

<template>
    <div class="privacy-layer">
        <p class="privacy-layer__title">Información básica sobre protección de datos</p>
        <dl class="privacy-layer__list">
            <div>
                <dt>Responsable</dt>
                <dd>{{ selecto.titular.nombre }} ({{ selecto.titular.nombre_comercial }}).</dd>
            </div>
            <div>
                <dt>Finalidad</dt>
                <dd>{{ finalidad }}</dd>
            </div>
            <div>
                <dt>Base jurídica</dt>
                <dd>Tu consentimiento, que das al enviar el formulario.</dd>
            </div>
            <div>
                <dt>Destinatarios</dt>
                <dd>No cedemos tus datos a terceros, salvo obligación legal.</dd>
            </div>
            <div>
                <dt>Derechos</dt>
                <dd>
                    Acceso, rectificación, supresión, oposición, limitación y portabilidad, escribiendo a
                    <a :href="`mailto:${selecto.contacto.email}`">{{ selecto.contacto.email }}</a>.
                </dd>
            </div>
        </dl>
        <p class="privacy-layer__more">
            Más información en la
            <Link :href="route('privacy.policy')">política de privacidad</Link>.
        </p>
    </div>
</template>
