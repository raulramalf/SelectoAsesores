<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed, ref, onMounted, onUnmounted } from 'vue'
import SeoHead from '@/Components/Public/SeoHead.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'

const page = usePage()
const user = computed(() => page.props.auth?.user)
const selecto = computed(() => page.props.selecto)
const contacto = computed(() => selecto.value.contacto)
const funciones = computed(() => selecto.value.funciones)
const anio = new Date().getFullYear()

// Mensaje ya escrito del botón flotante de WhatsApp
const whatsappUrl = computed(() =>
    `https://wa.me/${contacto.value.whatsapp}?text=` +
    encodeURIComponent('Hola, me gustaría obtener información sobre sus servicios de asesoría.')
)

const menuOpen = ref(false)
function toggleMenu() {
    menuOpen.value = !menuOpen.value
    document.body.style.overflow = menuOpen.value ? 'hidden' : ''
}
function closeMenu() {
    menuOpen.value = false
    document.body.style.overflow = ''
}
function onResize() { if (window.innerWidth > 768) closeMenu() }
onMounted(() => window.addEventListener('resize', onResize))
onUnmounted(() => { window.removeEventListener('resize', onResize); document.body.style.overflow = '' })
</script>

<template>
    <SeoHead />

    <div>
        <nav class="nav">
            <Link :href="route('home')" class="flex items-center">
                <img src="/images/logo.png" alt="Selecto Asesores" width="56" height="80" class="h-20 w-auto" />
            </Link>
            <ul class="nav__links">
                <li><Link href="/">Inicio</Link></li>
                <li><Link href="/servicios">Servicios</Link></li>
                <li><Link href="/autonomos">Autónomos</Link></li>
                <li><Link href="/ecommerce">Ecommerce</Link></li>
                <li v-if="funciones.calculadora"><Link href="/calculadora-autonomos">Calculadora</Link></li>
                <li><Link href="/nosotros">Nosotros</Link></li>
                <li v-if="funciones.noticias"><Link href="/noticias">Noticias</Link></li>
                <li><Link href="/contacto">Contacto</Link></li>
            </ul>
            <div class="nav__right">
                <template v-if="user">
                    <Link :href="user.role === 'cliente' ? '/dashboard' : '/admin'" class="nav__user">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                        </svg>
                        Mi panel
                    </Link>
                </template>
                <template v-else>
                    <Link href="/login" class="nav__login">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                        </svg>
                        Acceder
                    </Link>
                </template>
                <CtaLink posicion="cabecera" class="nav__cta" />
            </div>

            <button
                class="nav__hamburger"
                :class="{ 'nav__hamburger--open': menuOpen }"
                @click="toggleMenu"
                aria-label="Menú"
            >
                <span></span><span></span><span></span>
            </button>
        </nav>

        <div class="nav__mobile-menu" :class="{ 'nav__mobile-menu--open': menuOpen }">
            <Link href="/" class="nav__mobile-link" @click="closeMenu">Inicio</Link>
            <Link href="/servicios" class="nav__mobile-link" @click="closeMenu">Servicios</Link>
            <Link href="/autonomos" class="nav__mobile-link" @click="closeMenu">Autónomos</Link>
            <Link href="/ecommerce" class="nav__mobile-link" @click="closeMenu">Ecommerce</Link>
            <Link v-if="funciones.calculadora" href="/calculadora-autonomos" class="nav__mobile-link" @click="closeMenu">Calculadora</Link>
            <Link href="/nosotros" class="nav__mobile-link" @click="closeMenu">Nosotros</Link>
            <Link v-if="funciones.noticias" href="/noticias" class="nav__mobile-link" @click="closeMenu">Noticias</Link>
            <Link href="/contacto" class="nav__mobile-link" @click="closeMenu">Contacto</Link>
            <div class="nav__mobile-divider"></div>
            <!-- «Acceder» va dentro del menú (y en el pie), no junto al botón principal -->
            <Link v-if="user" :href="user.role === 'cliente' ? '/dashboard' : '/admin'" class="nav__mobile-link" @click="closeMenu" style="font-size:18px;">Mi panel</Link>
            <Link v-else href="/login" class="nav__mobile-link" @click="closeMenu" style="font-size:18px;">Acceder (área de clientes)</Link>
            <CtaLink posicion="menu-movil" class="nav__mobile-cta" @click="closeMenu" />
        </div>

        <main>
            <slot />
        </main>

        <footer class="footer">
            <div class="footer__grid">
                <div>
                    <Link :href="route('home')" class="inline-block w-fit mb-4">
                        <img src="/images/logo.png" alt="Selecto Asesores" width="56" height="80" class="h-20 w-auto" />
                    </Link>
                </div>
                <div>
                    <p class="footer__heading">Servicios</p>
                    <ul class="footer__list">
                        <li><Link href="/autonomos">Asesoría para autónomos</Link></li>
                        <li><Link href="/ecommerce">Ecommerce y marketplaces</Link></li>
                        <li v-if="funciones.test_fiscal"><Link href="/test-orden-fiscal">Test de orden fiscal</Link></li>
                        <li v-if="funciones.calculadora"><Link href="/calculadora-autonomos">Calculadora de autónomo</Link></li>
                        <li><Link href="/servicios">Todos los servicios y precios</Link></li>
                    </ul>
                </div>
                <div>
                    <p class="footer__heading">Empresa</p>
                    <ul class="footer__list">
                        <li><Link href="/nosotros">Nosotros</Link></li>
                        <li v-if="funciones.noticias"><Link href="/noticias">Noticias</Link></li>
                        <li><CtaLink posicion="pie" /></li>
                        <li><Link href="/contacto">Contacto</Link></li>
                        <li>
                            <Link v-if="user" :href="user.role === 'cliente' ? '/dashboard' : '/admin'">Mi panel</Link>
                            <Link v-else href="/login">Acceso clientes</Link>
                        </li>
                    </ul>
                </div>
                <div>
                    <p class="footer__heading">Contacto</p>
                    <ul class="footer__list">
                        <li><a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a></li>
                        <li><a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a></li>
                        <li v-if="contacto.instagram"><a :href="contacto.instagram" target="_blank" rel="noopener noreferrer">Instagram</a></li>
                        <li v-if="contacto.linkedin"><a :href="contacto.linkedin" target="_blank" rel="noopener noreferrer">LinkedIn</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer__bottom">
                <span class="footer__copy">© {{ anio }} {{ selecto.titular.nombre_comercial }}. Todos los derechos reservados.</span>
                <div class="footer__legal">
                    <Link :href="route('legal.notice')">Aviso Legal</Link>
                    <Link :href="route('privacy.policy')">Privacidad</Link>
                    <Link :href="route('cookie.policy')">Cookies</Link>
                </div>
            </div>
        </footer>

        <a
            :href="whatsappUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="whatsapp-btn"
            aria-label="Contactar por WhatsApp"
        >
            <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span class="whatsapp-btn__text">¿Hablamos?</span>
        </a>
    </div>
</template>