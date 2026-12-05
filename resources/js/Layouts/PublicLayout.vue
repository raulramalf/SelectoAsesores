<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed, ref, onMounted, onUnmounted } from 'vue'
import SeoHead from '@/Components/Public/SeoHead.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import FinanciacionLogos from '@/Components/Public/FinanciacionLogos.vue'
import RedesSociales from '@/Components/Public/RedesSociales.vue'

const page = usePage()
const user = computed(() => page.props.auth?.user)
const selecto = computed(() => page.props.selecto)
const contacto = computed(() => selecto.value.contacto)
const funciones = computed(() => selecto.value.funciones)
const titular = computed(() => selecto.value.titular)
const pae = computed(() => selecto.value.pae)
const seguro = computed(() => selecto.value.seguro)
const anio = new Date().getFullYear()

// Mensaje ya escrito del botón flotante de WhatsApp
const whatsappUrl = computed(() =>
    `https://wa.me/${contacto.value.whatsapp}?text=` +
    encodeURIComponent('Hola, me gustaría obtener información sobre sus servicios de asesoría.')
)

// ---------- Navegación ----------
// Cuatro entradas y dos desplegables: el visitante encuentra lo que busca sin ver siete enlaces seguidos.
const servicios = [
    { href: '/autonomos', titulo: 'Asesoría para autónomos', desc: 'Alta, cuota, IVA e IRPF explicados paso a paso.' },
    { href: '/ecommerce', titulo: 'Ecommerce y marketplaces', desc: 'IVA, ventas, comisiones y devoluciones de tu tienda online.' },
    { href: '/servicios', titulo: 'Empresas y particulares', desc: 'Qué incluye cada servicio y desde qué precio.' },
]

// Solo se muestran las herramientas publicadas; con una sola, es un enlace directo.
const herramientas = computed(() => [
    funciones.value.test_fiscal && { href: '/test-orden-fiscal', titulo: 'Test de orden fiscal', corto: 'Test fiscal', desc: 'Dos minutos para saber por dónde empezar.' },
    funciones.value.calculadora && { href: '/calculadora-autonomos', titulo: 'Calculadora de autónomo', corto: 'Calculadora', desc: 'Tu cuota, el IRPF estimado y lo que te queda al mes.' },
].filter(Boolean))

const url = computed(() => page.url.split('?')[0])
const activo = (...prefijos) => prefijos.some((p) => (p === '/' ? url.value === '/' : url.value.startsWith(p)))
const actual = (...prefijos) => (activo(...prefijos) ? 'page' : undefined)

// ---------- Menú móvil ----------
// Patrón «botón que despliega»: el botón lleva aria-expanded y aria-controls, Esc cierra y devuelve
// el foco al botón, y mientras está abierto el resto de la página es inerte (no se llega con
// Tab ni con lector de pantalla a lo que queda tapado por el menú).
const menuOpen = ref(false)
const burger = ref(null)
function toggleMenu() {
    menuOpen.value = !menuOpen.value
    document.body.style.overflow = menuOpen.value ? 'hidden' : ''
}
function closeMenu(devolverFoco = false) {
    menuOpen.value = false
    document.body.style.overflow = ''
    if (devolverFoco === true) burger.value?.focus()
}
function onResize() { if (window.innerWidth > 1099) closeMenu() }

// Paneles de «Servicios»/«Herramientas»: se abren con ratón o foco; Esc los cierra
// (WCAG 1.4.13: el contenido que aparece al pasar o enfocar debe poder descartarse sin mover el puntero).
const panelesCerrados = ref(false)
function reabrirPaneles() { panelesCerrados.value = false }
function onKey(e) {
    if (e.key !== 'Escape') return
    if (menuOpen.value) closeMenu(true)
    else panelesCerrados.value = true
}
onMounted(() => {
    window.addEventListener('resize', onResize)
    window.addEventListener('keydown', onKey)
})
onUnmounted(() => {
    window.removeEventListener('resize', onResize)
    window.removeEventListener('keydown', onKey)
    document.body.style.overflow = ''
})
</script>

<template>
    <SeoHead />

    <div>
        <a href="#contenido" class="sx-skip">Saltar al contenido</a>

        <header class="sx-header" :data-cabecera="selecto.cabecera">
            <div class="sx-header__bar">
                <Link :href="route('home')" class="sx-header__logo" aria-label="Selecto Asesores, inicio" @click="closeMenu">
                    <img src="/images/logo.png" alt="Selecto Asesores" width="420" height="441" />
                </Link>

                <nav class="sx-nav" :class="{ 'sx-nav--cerrado': panelesCerrados }" aria-label="Principal" @mousemove="reabrirPaneles" @focusin="reabrirPaneles">
                    <ul class="sx-nav__list">
                        <li class="sx-nav__item">
                            <Link href="/servicios" class="sx-nav__link" :aria-current="actual('/servicios', '/autonomos', '/ecommerce')">
                                Servicios
                                <svg class="sx-nav__chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 4.5l4 4 4-4" /></svg>
                            </Link>
                            <div class="sx-nav__panel">
                                <Link v-for="s in servicios" :key="s.href" :href="s.href" class="sx-nav__sub">
                                    <strong>{{ s.titulo }}</strong>
                                    <span>{{ s.desc }}</span>
                                </Link>
                            </div>
                        </li>

                        <li v-if="herramientas.length === 1" class="sx-nav__item">
                            <Link :href="herramientas[0].href" class="sx-nav__link" :aria-current="actual(herramientas[0].href)">{{ herramientas[0].corto }}</Link>
                        </li>
                        <li v-else-if="herramientas.length > 1" class="sx-nav__item">
                            <span class="sx-nav__link" tabindex="0" role="button" aria-haspopup="true" :aria-current="actual('/test-orden-fiscal', '/calculadora-autonomos')" style="cursor:default">
                                Herramientas
                                <svg class="sx-nav__chev" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 4.5l4 4 4-4" /></svg>
                            </span>
                            <div class="sx-nav__panel">
                                <Link v-for="h in herramientas" :key="h.href" :href="h.href" class="sx-nav__sub">
                                    <strong>{{ h.titulo }}</strong>
                                    <span>{{ h.desc }}</span>
                                </Link>
                            </div>
                        </li>

                        <li class="sx-nav__item"><Link href="/nosotros" class="sx-nav__link" :aria-current="actual('/nosotros')">Nosotros</Link></li>
                        <li v-if="funciones.noticias" class="sx-nav__item"><Link href="/noticias" class="sx-nav__link" :aria-current="actual('/noticias')">Noticias</Link></li>
                        <li class="sx-nav__item"><Link href="/contacto" class="sx-nav__link" :aria-current="actual('/contacto')">Contacto</Link></li>
                    </ul>
                </nav>

                <div class="sx-header__right">
                    <Link v-if="user" :href="user.role === 'cliente' ? '/dashboard' : '/admin'" class="sx-header__login">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                        Mi panel
                    </Link>
                    <Link v-else href="/login" class="sx-header__login">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                        Acceder
                    </Link>
                    <CtaLink posicion="cabecera" class="sx-btn" />
                    <button ref="burger" class="sx-burger" type="button" :aria-expanded="menuOpen" aria-controls="menu-movil" :aria-label="menuOpen ? 'Cerrar menú' : 'Abrir menú'" @click="toggleMenu">
                        <span></span><span></span><span></span>
                    </button>
                </div>
            </div>
        </header>

        <nav id="menu-movil" class="sx-mobile" :class="{ 'sx-mobile--open': menuOpen }" aria-label="Menú móvil">
            <div class="sx-mobile__group">
                <Link href="/servicios" class="sx-mobile__top" @click="closeMenu">Servicios</Link>
                <Link v-for="s in servicios" :key="s.href" :href="s.href" class="sx-mobile__sub" @click="closeMenu">{{ s.titulo }}</Link>
            </div>
            <div v-if="herramientas.length" class="sx-mobile__group">
                <p class="sx-mobile__top">Herramientas</p>
                <Link v-for="h in herramientas" :key="h.href" :href="h.href" class="sx-mobile__sub" @click="closeMenu">{{ h.titulo }}</Link>
            </div>
            <div class="sx-mobile__group"><Link href="/nosotros" class="sx-mobile__top" @click="closeMenu">Nosotros</Link></div>
            <div v-if="funciones.noticias" class="sx-mobile__group"><Link href="/noticias" class="sx-mobile__top" @click="closeMenu">Noticias</Link></div>
            <div class="sx-mobile__group"><Link href="/contacto" class="sx-mobile__top" @click="closeMenu">Contacto</Link></div>

            <div class="sx-mobile__foot">
                <CtaLink posicion="menu-movil" class="sx-btn sx-btn--block" @click="closeMenu" />
                <!-- «Acceder» va dentro del menú (y en el pie), no junto al botón principal -->
                <Link v-if="user" :href="user.role === 'cliente' ? '/dashboard' : '/admin'" class="sx-mobile__login" @click="closeMenu">Mi panel</Link>
                <Link v-else href="/login" class="sx-mobile__login" @click="closeMenu">Acceder (área de clientes)</Link>
                <p class="sx-mobile__contact">
                    <a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a><br />
                    <a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a>
                </p>
            </div>
        </nav>

        <main id="contenido" tabindex="-1" :inert="menuOpen || undefined">
            <slot />
        </main>

        <footer class="sx-footer" :inert="menuOpen || undefined">
            <div class="sx-container">
                <div class="sx-footer__grid">
                    <div class="sx-footer__brand">
                        <Link :href="route('home')" aria-label="Selecto Asesores, inicio">
                            <img src="/images/logo.png" alt="Selecto Asesores" width="420" height="441" loading="lazy" />
                        </Link>
                        <p>Asesoría fiscal y contable para autónomos y pequeños negocios.</p>
                    </div>

                    <div>
                        <h2>Servicios</h2>
                        <ul>
                            <li><Link href="/autonomos">Asesoría para autónomos</Link></li>
                            <li><Link href="/ecommerce">Ecommerce y marketplaces</Link></li>
                            <li><Link href="/servicios">Empresas y particulares</Link></li>
                            <li v-if="funciones.test_fiscal"><Link href="/test-orden-fiscal">Test de orden fiscal</Link></li>
                            <li v-if="funciones.calculadora"><Link href="/calculadora-autonomos">Calculadora de autónomo</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h2>Empresa</h2>
                        <ul>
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
                        <h2>Contacto</h2>
                        <ul>
                            <li><a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a></li>
                            <li><a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a></li>
                            <li class="sx-footer__text">{{ contacto.horario }}</li>
                            <li v-if="contacto.linkedin || contacto.instagram"><RedesSociales /></li>
                        </ul>
                    </div>
                </div>

                <div v-if="funciones.subvencion || pae || seguro" class="sx-footer__fondos">
                    <div v-if="funciones.subvencion || pae?.logo" class="sx-sellos">
                        <FinanciacionLogos v-if="funciones.subvencion" />
                        <div v-if="pae?.logo" class="sx-fondos sx-fondos--pae">
                            <img :src="pae.logo.src" :width="pae.logo.width ?? undefined" :height="pae.logo.height ?? undefined" loading="lazy"
                                alt="Red PAE, Puntos de Atención al Emprendimiento. Gobierno de España, Ministerio de Industria y Turismo, Secretaría de Estado de Industria" />
                        </div>
                    </div>
                    <p v-if="funciones.subvencion">
                        <b>Subvención para el fomento del trabajo autónomo en Andalucía.</b>
                        Línea 2: Inicio de actividad económica o profesional.
                        Medida B): Dirigida a hombres trabajadores autónomos menores de 30 años.
                        <Link href="/politica-de-privacidad#subvencion">Más información</Link>
                    </p>
                    <!-- Sellos de texto: PAE (hasta que se añada el logotipo oficial) y seguro de responsabilidad civil -->
                    <ul v-if="(pae && !pae.logo) || seguro" class="sx-garantias" aria-label="Acreditaciones y garantías">
                        <li v-if="pae && !pae.logo" class="sx-garantia">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M8.5 12.5l2.5 2.5 4.5-5" /></svg>
                            <span>Punto de Atención al Emprendedor <b>(PAE)</b></span>
                        </li>
                        <li v-if="seguro" class="sx-garantia">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5.2c0 4.4-2.9 8-7 9.8-4.1-1.8-7-5.4-7-9.8V6l7-3z" /><path d="M9 12l2.2 2.2L15.5 10" /></svg>
                            <span>Seguro de responsabilidad civil profesional<template v-if="seguro.aseguradora"> · <b>{{ seguro.aseguradora }}</b></template></span>
                        </li>
                    </ul>
                </div>

                <div class="sx-footer__bottom">
                    <span>© {{ anio }} {{ titular.nombre_comercial }}</span>
                    <div class="sx-footer__legal">
                        <Link :href="route('legal.notice')">Aviso legal</Link>
                        <Link :href="route('privacy.policy')">Privacidad</Link>
                        <Link :href="route('cookie.policy')">Cookies</Link>
                    </div>
                </div>
            </div>
        </footer>

        <aside aria-label="Contacto rápido">
        <a :href="whatsappUrl" target="_blank" rel="noopener noreferrer" class="sx-whatsapp" aria-label="Escribirnos por WhatsApp (se abre en una pestaña nueva)">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
            </svg>
        </a>
        </aside>
    </div>
</template>
