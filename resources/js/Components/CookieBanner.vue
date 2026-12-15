<script setup>
import { ref, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'

const visible = ref(false)

function gtag() { window.dataLayer.push(arguments) }

onMounted(() => {
    try {
        visible.value = !localStorage.getItem('cookie_consent')
    } catch (e) {
        visible.value = true
    }
})

function decide(granted) {
    const value = granted ? 'granted' : 'denied'
    window.dataLayer = window.dataLayer || []
    gtag('consent', 'update', {
        ad_storage: value,
        ad_user_data: value,
        ad_personalization: value,
        analytics_storage: value,
    })
    try { localStorage.setItem('cookie_consent', value) } catch (e) {}
    visible.value = false
}
</script>

<template>
    <div v-if="visible" class="cookie-banner" role="dialog" aria-label="Aviso de cookies">
        <p class="cookie-banner__text">
            Usamos cookies propias y de terceros (Google) para medir el uso de la web y mejorar nuestra publicidad.
            Puedes aceptarlas o rechazarlas. Más información en nuestra
            <Link :href="route('cookie.policy')">política de cookies</Link>.
        </p>
        <div class="cookie-banner__actions">
            <button type="button" class="cookie-banner__btn cookie-banner__btn--ghost" @click="decide(false)">Rechazar</button>
            <button type="button" class="cookie-banner__btn" @click="decide(true)">Aceptar</button>
        </div>
    </div>
</template>

<style scoped>
.cookie-banner {
    position: fixed;
    left: 1rem;
    right: 1rem;
    bottom: 1rem;
    z-index: 100;
    max-width: 60rem;
    margin: 0 auto;
    display: flex;
    gap: 1rem;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    padding: 1rem 1.25rem;
    background: #111;
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 0.75rem;
    font-size: 0.875rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
}
.cookie-banner__text { margin: 0; flex: 1 1 20rem; }
.cookie-banner__text a { text-decoration: underline; }
.cookie-banner__actions { display: flex; gap: 0.5rem; }
.cookie-banner__btn {
    padding: 0.5rem 1.25rem;
    border-radius: 999px;
    border: 1px solid #fff;
    background: #fff;
    color: #111;
    cursor: pointer;
    font-weight: 600;
}
.cookie-banner__btn--ghost { background: transparent; color: #fff; }
</style>
