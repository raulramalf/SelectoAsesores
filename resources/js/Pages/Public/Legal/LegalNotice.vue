<script setup>
// Aviso legal: texto del documento «Aviso legal» aprobado por el titular (12 apartados).
// Los datos del titular salen de config/selecto.php (selecto.titular / selecto.contacto).
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import LegalPage from '@/Components/Public/LegalPage.vue'

const selecto = computed(() => usePage().props.selecto)
const titular = computed(() => selecto.value.titular)
const contacto = computed(() => selecto.value.contacto)
const web = computed(() => selecto.value.sitio)
const seguro = computed(() => selecto.value.seguro)
</script>

<template>
    <LegalPage etiqueta="Información legal" titulo="Aviso" destacado="legal"
        descripcion="Quién es el titular de este sitio web y bajo qué condiciones puedes usarlo">

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">01</span>Datos identificativos del titular</h2>
            <p>
                En cumplimiento del artículo 10 de la Ley 34/2002, de servicios de la sociedad de la información y de
                comercio electrónico (LSSI-CE), se informa de que el sitio web <strong>{{ web }}</strong>
                (en adelante, el «Sitio Web») es titularidad de:
            </p>
            <dl class="legal-dl">
                <dt>Titular</dt><dd>{{ titular.nombre }}, {{ titular.forma }}.</dd>
                <dt>Nombre comercial</dt><dd>{{ titular.nombre_comercial }}.</dd>
                <dt>NIF</dt><dd>{{ titular.nif }}.</dd>
                <dt>Domicilio</dt><dd>{{ titular.domicilio }}</dd>
                <dt>Correo electrónico</dt><dd><a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a></dd>
                <dt>Teléfono</dt><dd><a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a></dd>
                <dt>Actividad</dt><dd>Servicios de asesoría fiscal, contable y laboral, y gestión de trámites administrativos para autónomos, empresas y particulares.</dd>
                <template v-if="seguro">
                    <dt id="seguro">Seguro</dt><dd>Dispone de seguro de responsabilidad civil profesional<template v-if="seguro.aseguradora"> con {{ seguro.aseguradora }}</template>.<template v-if="seguro.cobertura"> Cobertura territorial: {{ seguro.cobertura }}.</template></dd>
                </template>
            </dl>
            <p>En adelante, «el Titular».</p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">02</span>Objeto y ámbito de aplicación</h2>
            <p>
                Este aviso legal regula el acceso y el uso del Sitio Web, incluidos sus contenidos, herramientas (como el test
                de orden fiscal y la calculadora de autónomo) y servicios. Acceder al Sitio Web supone aceptar este aviso legal.
                Quien no esté de acuerdo debe abstenerse de usarlo.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">03</span>Condiciones de acceso y uso</h2>
            <p>
                El acceso al Sitio Web es gratuito, salvo el coste de la conexión a internet. Los servicios profesionales
                requieren contratación previa y se rigen por la hoja de encargo o el contrato que las partes firmen.
            </p>
            <p>El usuario se compromete a usar el Sitio Web conforme a la ley, a la buena fe y a este aviso legal. En particular, se compromete a no:</p>
            <ul>
                <li>realizar actividades ilícitas o contrarias a la buena fe;</li>
                <li>introducir virus o programas que dañen o inutilicen el Sitio Web;</li>
                <li>intentar acceder a zonas restringidas o a cuentas de otros usuarios;</li>
                <li>facilitar datos falsos o suplantar a otra persona;</li>
                <li>reproducir los contenidos con fines comerciales sin autorización.</li>
            </ul>
            <p>
                Si el usuario dispone de cuenta en el área de clientes, es responsable de custodiar sus credenciales y de avisar
                al Titular si sospecha que otra persona las conoce.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">04</span>Naturaleza informativa de los contenidos</h2>
            <p>
                Los artículos, guías, test, calculadoras y demás contenidos del Sitio Web tienen carácter informativo y general.
                No constituyen asesoramiento fiscal, contable, laboral ni jurídico personalizado y no crean por sí solos una
                relación profesional. Esa relación nace cuando las partes aceptan una hoja de encargo o un contrato.
            </p>
            <p>
                La normativa y los criterios de las administraciones cambian. El Titular procura mantener los contenidos al día,
                pero no garantiza que lo estén en el momento en que el usuario los consulta.
            </p>
            <p>
                Los resultados del test y de la calculadora son estimaciones orientativas, calculadas con los datos que introduce
                el usuario y con parámetros generales. No son una liquidación tributaria ni sustituyen el estudio de un caso concreto.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">05</span>Precios</h2>
            <p>
                Los precios de los servicios figuran en el Sitio Web y en la propuesta o hoja de encargo. Los precios dirigidos a
                particulares incluyen el IVA. Los precios dirigidos a empresas y profesionales se indican sin IVA, que se añadirá al
                tipo vigente. Los precios publicados pueden cambiar. A cada encargo se le aplica el precio que conste en la hoja
                de encargo aceptada.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">06</span>Propiedad intelectual e industrial</h2>
            <p>
                Los textos, imágenes, diseños, código, estructura, logotipos y herramientas del Sitio Web son titularidad del Titular
                o se usan con licencia, y están protegidos por el Real Decreto Legislativo 1/1996, por el que se aprueba el texto
                refundido de la Ley de Propiedad Intelectual, y por la demás normativa aplicable.
            </p>
            <p>
                Queda prohibida su reproducción, distribución, comunicación pública o transformación sin autorización expresa y por
                escrito, salvo para uso personal y no comercial. Se pueden citar fragmentos breves indicando la fuente y enlazando a
                la página original.
            </p>
            <p>
                «{{ titular.nombre_comercial }}» es el nombre comercial del Titular. Las marcas y nombres de terceros que aparezcan
                en el Sitio Web pertenecen a sus respectivos titulares.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">07</span>Enlaces</h2>
            <p>
                El Sitio Web puede contener enlaces a páginas de terceros, como administraciones u organismos oficiales. El Titular no
                controla su contenido ni responde de él. Su inclusión no implica recomendación ni relación con sus titulares.
            </p>
            <p>
                Se permite enlazar a la página de inicio del Sitio Web siempre que el enlace no genere confusión sobre su origen, no
                falsee su contenido y no se acompañe de manifestaciones ilícitas, ofensivas o contrarias a la imagen del Titular.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">08</span>Responsabilidad</h2>
            <p>
                El Titular no garantiza que el Sitio Web esté disponible de forma continua ni libre de errores, y puede suspenderlo
                temporalmente por mantenimiento o mejora. No responde de los daños que se deriven de interrupciones del servicio, de
                fallos informáticos, de virus ajenos al Sitio Web, ni del uso que el usuario haga de los contenidos sin contar con
                asesoramiento profesional individualizado.
            </p>
            <p>
                Nada de lo anterior limita la responsabilidad del Titular en los casos en que la ley no permita excluirla, ni los
                derechos que la normativa reconoce a los consumidores y usuarios.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">09</span>Protección de datos y cookies</h2>
            <p>
                El tratamiento de datos personales se rige por la
                <Link :href="route('privacy.policy')">Política de Privacidad</Link>
                y el uso de cookies por la
                <Link :href="route('cookie.policy')">Política de Cookies</Link>.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">10</span>Modificaciones</h2>
            <p>
                El Titular puede modificar este aviso legal y el Sitio Web. Las modificaciones se publican en esta página con su
                fecha. Los servicios ya contratados se rigen por las condiciones vigentes cuando se aceptó el encargo.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">11</span>Consultas y reclamaciones</h2>
            <p>
                Para cualquier consulta o reclamación, el usuario puede escribir a
                <a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a> o llamar al
                <a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a>. El Titular no está adherido a ningún
                sistema de resolución alternativa de litigios en materia de consumo.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">12</span>Legislación aplicable y jurisdicción</h2>
            <p>
                Este aviso legal se rige por la legislación española. Para las controversias con usuarios que no sean consumidores,
                las partes se someten a los juzgados y tribunales de Sevilla. Si el usuario es consumidor, será competente el juzgado
                de su domicilio, de acuerdo con la normativa de consumidores y usuarios.
            </p>
        </article>

    </LegalPage>
</template>
