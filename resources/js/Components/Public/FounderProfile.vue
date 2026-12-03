<script setup>
// Perfil de quien da la cara. Solo muestra lo que está confirmado en config/selecto.php:
//  - foto propia (si no hay, iniciales; nunca fotos de banco de imágenes)
//  - formación SOLO si has rellenado SELECTO_FUNDADOR_FORMACION (con título acreditable)
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

defineProps({
    // Versión corta para la home y las landings
    compacto: { type: Boolean, default: false },
})

const fundador = computed(() => usePage().props.selecto.fundador)
const iniciales = computed(() =>
    fundador.value.nombre.split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('')
)
</script>

<template>
    <div class="founder" :class="{ 'founder--compacto': compacto }">
        <img v-if="fundador.foto" :src="fundador.foto" :alt="`Foto de ${fundador.nombre}`" class="founder__foto" width="160" height="160" loading="lazy" />
        <div v-else class="founder__foto founder__foto--iniciales" role="img" :aria-label="`Iniciales de ${fundador.nombre}`">{{ iniciales }}</div>

        <div class="founder__texto">
            <p class="founder__nombre">{{ fundador.nombre }}</p>
            <p class="founder__cargo">Asesor fiscal y contable · Selecto Asesores</p>
            <p>
                Trabajo yo mismo con cada cliente, desde la primera consulta hasta el cierre del trimestre.
                No pasas por un ticket ni por un departamento: hablas con la persona que lleva tu caso.
            </p>
            <p v-if="fundador.formacion" class="founder__formacion">{{ fundador.formacion }}</p>
            <p v-if="!compacto">
                Me gusta que entiendas lo que firmas: qué se presenta, por qué y cuánto cuesta. Por eso
                te explico cada trimestre con números y en un lenguaje sin tecnicismos.
            </p>
        </div>
    </div>
</template>
