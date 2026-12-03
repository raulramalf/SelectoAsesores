<script setup>
import SeoHead from '@/Components/Public/SeoHead.vue'
import { Link } from '@inertiajs/vue3';

// «titulo» pinta el <h1> de la página (cada pantalla de acceso debe tener uno) y «subtitulo»
// el párrafo de apoyo. Todo el contenido va dentro de <main> (landmark principal).
defineProps({
    titulo: { type: String, default: '' },
    subtitulo: { type: String, default: '' },
})
</script>

<template>
    <div class="min-h-screen flex flex-col sm:justify-center items-center py-8 bg-[#151F2B]">
        <SeoHead />
        <header>
            <Link href="/">
                <img src="/images/logo.png" alt="Selecto Asesores, ir al inicio" width="420" height="441" class="h-24 w-auto" />
            </Link>
        </header>

        <main class="w-full sm:max-w-md mt-6 px-6 py-8 bg-[#1c2d3f] shadow-xl overflow-hidden sm:rounded-lg border border-white/5">
            <h1 v-if="titulo" class="font-serif text-3xl leading-tight text-white" :class="subtitulo ? 'mb-2' : 'mb-6'">{{ titulo }}</h1>
            <p v-if="subtitulo" class="mb-6 text-sm leading-relaxed text-[#c8d0dc]">{{ subtitulo }}</p>
            <slot />
        </main>
    </div>
</template>
