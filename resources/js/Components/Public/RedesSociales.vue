<script setup>
// Iconos de las redes de la empresa (LinkedIn e Instagram). Solo salen las que tienen URL en
// config/selecto.php (contacto.linkedin / contacto.instagram); sin ninguna, no se pinta nada.
// Cada icono es un enlace con nombre accesible y avisa de que se abre en una pestaña nueva.
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import IconoRed from './IconoRed.vue'

const contacto = computed(() => usePage().props.selecto.contacto)

const redes = computed(() => [
    contacto.value.linkedin && { nombre: 'linkedin', etiqueta: 'LinkedIn de Selecto Asesores', href: contacto.value.linkedin },
    contacto.value.instagram && { nombre: 'instagram', etiqueta: 'Instagram de Selecto Asesores', href: contacto.value.instagram },
].filter(Boolean))
</script>

<template>
    <ul v-if="redes.length" class="sx-redes" aria-label="Redes sociales">
        <li v-for="red in redes" :key="red.nombre">
            <a :href="red.href" class="sx-red" target="_blank" rel="noopener noreferrer"
                :aria-label="`${red.etiqueta} (se abre en una pestaña nueva)`" :title="red.etiqueta">
                <IconoRed :nombre="red.nombre" />
            </a>
        </li>
    </ul>
</template>
