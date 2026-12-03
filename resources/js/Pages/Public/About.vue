<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from '@/Components/Public/PageHero.vue'
import CierreCta from '@/Components/Public/CierreCta.vue'
import FinanciacionLogos from '@/Components/Public/FinanciacionLogos.vue'
import FounderProfile from '@/Components/Public/FounderProfile.vue'
import ProcessSteps from '@/Components/Public/ProcessSteps.vue'

const selecto = computed(() => usePage().props.selecto)
const contacto = computed(() => selecto.value.contacto)
const funciones = computed(() => selecto.value.funciones)

const proceso = [
    { titulo: 'Primera consulta', desc: '15 minutos, gratuita y sin compromiso, para entender tu actividad.' },
    { titulo: 'Plan de obligaciones', desc: 'Qué presentas, cuándo y qué documentos preparar.' },
    { titulo: 'Gestión trimestral', desc: 'Presentamos tus impuestos y te contamos qué sale y por qué.' },
    { titulo: 'Seguimiento', desc: 'Resolvemos tus dudas dentro del alcance de tu plan.' },
]
</script>

<template>
    <PublicLayout>

        <PageHero etiqueta="Nosotros" foto="escritorio">
            <template #titulo>Una persona que conoce <em>tu caso</em></template>
            <template #lead>
                Selecto Asesores nace para que los autónomos y pequeños negocios entiendan sus impuestos
                y tengan sus cuentas en orden, con alguien cercano que se lo explique.
            </template>
        </PageHero>

        <section class="sx-section sx-tone-mid">
            <div class="sx-container sx-trust">
                <div>
                    <span class="sx-kicker">Quién te atiende</span>
                    <h2 class="sx-title">Hablas siempre con <em>la misma persona</em></h2>
                    <FounderProfile />
                </div>
                <div>
                    <dl class="sx-facts-list">
                        <div><dt>Zona</dt><dd>Sevilla, el Aljarafe y online en toda España</dd></div>
                        <div><dt>Teléfono</dt><dd><a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a></dd></div>
                        <div><dt>Email</dt><dd><a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a></dd></div>
                        <div><dt>Horario</dt><dd>{{ contacto.horario }}</dd></div>
                    </dl>
                    <p class="sx-aside-note">
                        Los datos completos del titular y las condiciones de uso están en el
                        <Link href="/aviso-legal">aviso legal</Link>; cómo tratamos tus datos, en la
                        <Link href="/politica-de-privacidad">política de privacidad</Link>.
                    </p>
                </div>
            </div>
        </section>

        <section class="sx-section sx-tone-lift">
            <div class="sx-container">
                <div class="sx-head">
                    <div>
                        <span class="sx-kicker">Cómo trabajamos</span>
                        <h2 class="sx-title">Un proceso en cuatro pasos</h2>
                    </div>
                </div>
                <ProcessSteps :pasos="proceso" />
            </div>
        </section>

        <!-- Publicidad de la subvención recibida (el pie la enlaza aquí) -->
        <section v-if="funciones.subvencion" id="subvencion" class="sx-section sx-tone-mid">
            <div class="sx-container sx-trust">
                <div>
                    <span class="sx-kicker">Financiación pública</span>
                    <h2 class="sx-title">Una actividad con el apoyo de una <em>subvención pública</em></h2>
                    <p class="sx-lead">
                        Selecto Asesores cuenta con la «Subvención para el fomento del trabajo autónomo
                        en Andalucía». Lo indicamos aquí y en el pie de todas las páginas para dar
                        publicidad a esta financiación, como corresponde a quien recibe una ayuda pública.
                    </p>
                    <p class="sx-aside-note">
                        Los logotipos son los que figuran en el cartel informativo de la ayuda: la Unión
                        Europea (cofinanciación), el Ministerio de Trabajo y Economía Social (Fondos
                        Europeos) y la Consejería de Empleo, Empresa y Trabajo Autónomo de la Junta de Andalucía.
                    </p>
                </div>
                <div>
                    <dl class="sx-facts-list">
                        <div><dt>Subvención</dt><dd>Fomento del trabajo autónomo en Andalucía</dd></div>
                        <div><dt>Línea</dt><dd>2 · Inicio de actividad económica o profesional</dd></div>
                        <div><dt>Medida</dt><dd>B) Dirigida a hombres trabajadores autónomos menores de 30 años</dd></div>
                        <div><dt>Cofinanciación</dt><dd>Unión Europea · Fondos Europeos</dd></div>
                    </dl>
                </div>
            </div>
            <div class="sx-container">
                <FinanciacionLogos class="sx-mt" />
            </div>
        </section>

        <CierreCta texto="Primera consulta de 15 minutos, gratuita y sin compromiso." posicion="nosotros-final">
            <template #titulo>¿Hablamos de <em>tu caso</em>?</template>
        </CierreCta>

    </PublicLayout>
</template>
