<script setup>
// Tarifa especial para nuevos autónomos. Solo aparece si en config/selecto.php está ACTIVA y, si tiene
// fecha de fin, esa fecha no ha pasado (App\Http\Middleware\HandleInertiaRequests::ofertaVigente).
// Sin precio tachado y sin «plazas limitadas».
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { importe, modalidad, vigencia } from '@/lib/oferta.js'
import CtaLink from './CtaLink.vue'

const oferta = computed(() => usePage().props.selecto.oferta)
</script>

<template>
    <aside v-if="oferta" class="sx-offer" aria-labelledby="oferta-titulo">
        <span class="sx-kicker">Tarifa especial · nuevos autónomos</span>
        <h2 id="oferta-titulo">
            {{ importe(oferta) }} · {{ modalidad(oferta) }}
        </h2>
        <p>{{ vigencia(oferta) }}</p>
        <p v-if="oferta.condiciones" class="sx-note">{{ oferta.condiciones }}</p>
        <CtaLink posicion="oferta" class="sx-btn" />
    </aside>
</template>
