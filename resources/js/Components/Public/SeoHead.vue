<script setup>
// Repite en el cliente los metadatos SEO que el servidor ya pintó en app.blade.php,
// para que título, description, canonical y Open Graph cambien al navegar sin recargar.
// Los valores salen de App\Support\Seo (compartidos como props.seo).
import { Head, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const seo = computed(() => usePage().props.seo ?? {})
</script>

<template>
    <Head :title="seo.title">
        <meta v-if="seo.description" head-key="description" name="description" :content="seo.description" />
        <meta head-key="robots" name="robots" :content="seo.robots" />
        <link v-if="seo.canonical" head-key="canonical" rel="canonical" :href="seo.canonical" />
        <meta v-if="seo.canonical" head-key="og:url" property="og:url" :content="seo.canonical" />
        <meta head-key="og:type" property="og:type" :content="seo.type" />
        <meta head-key="og:site_name" property="og:site_name" content="Selecto Asesores" />
        <meta head-key="og:locale" property="og:locale" content="es_ES" />
        <meta head-key="og:title" property="og:title" :content="seo.title" />
        <meta v-if="seo.description" head-key="og:description" property="og:description" :content="seo.description" />
        <meta head-key="og:image" property="og:image" :content="seo.image" />
        <meta head-key="twitter:card" name="twitter:card" content="summary_large_image" />
    </Head>
</template>
