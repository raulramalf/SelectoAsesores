<script setup>
// Perfil de quien da la cara. Solo muestra lo que está confirmado en config/selecto.php:
//  - foto propia (si no hay, iniciales; nunca fotos de banco de imágenes)
//  - icono de LinkedIn con su perfil personal, para contactar con él directamente
//  - formación SOLO si has rellenado SELECTO_FUNDADOR_FORMACION (con título acreditable)
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import IconoRed from './IconoRed.vue'

defineProps({
    // Versión corta para la home y las landings
    compacto: { type: Boolean, default: false },
    // Solo nombre, cargo y formación (si la hay): para cuando el texto ya está en la página
    minimo: { type: Boolean, default: false },
})

const fundador = computed(() => usePage().props.selecto.fundador)
const iniciales = computed(() =>
    fundador.value.nombre.split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('')
)
</script>

<template>
    <div class="sx-profile">
        <img v-if="fundador.foto" :src="fundador.foto" :alt="`Foto de ${fundador.nombre}`" class="sx-monogram" width="96" height="96" loading="lazy" decoding="async" />
        <span v-else class="sx-monogram" role="img" :aria-label="`Iniciales de ${fundador.nombre}`">{{ iniciales }}</span>

        <div>
            <div class="sx-profile__head">
                <p class="sx-profile__name">{{ fundador.nombre }}</p>
                <a v-if="fundador.linkedin" :href="fundador.linkedin" class="sx-red sx-red--sm" target="_blank" rel="noopener noreferrer"
                    :aria-label="`Contactar con ${fundador.nombre} por LinkedIn (se abre en una pestaña nueva)`"
                    title="Contactar por LinkedIn">
                    <IconoRed nombre="linkedin" />
                </a>
            </div>
            <p class="sx-profile__role">Asesor fiscal y contable · Selecto Asesores</p>
            <p v-if="!minimo">
                Trabajo yo mismo con cada cliente, desde la primera consulta hasta el cierre del trimestre.
                No pasas por un ticket ni por un departamento: hablas con la persona que lleva tu caso.
            </p>
            <p v-if="fundador.formacion">{{ fundador.formacion }}</p>
            <p v-if="!compacto && !minimo">
                Me gusta que entiendas lo que firmas: qué se presenta, por qué y cuánto cuesta. Por eso
                te explico cada trimestre con números y en un lenguaje sin tecnicismos.
            </p>
        </div>
    </div>
</template>
