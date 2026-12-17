<script setup>
// Política de privacidad (RGPD y LOPDGDD). Los datos del responsable salen de config/selecto.php.
// Borrador redactado a partir de los datos del Aviso legal: conviene que la revise quien firma los textos legales.
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import LegalPage from '@/Components/Public/LegalPage.vue'
import FinanciacionLogos from '@/Components/Public/FinanciacionLogos.vue'

const selecto = computed(() => usePage().props.selecto)
const titular = computed(() => selecto.value.titular)
const contacto = computed(() => selecto.value.contacto)
const analiticaActiva = computed(() => !!selecto.value.analitica)
const googleActivo = computed(() => !!selecto.value.google_analytics)
const adsActivo = computed(() => !!selecto.value.google_ads)
const subvencion = computed(() => !!selecto.value.funciones?.subvencion)

const derechos = [
    { titulo: 'Acceso', desc: 'Saber qué datos tuyos tratamos y para qué.' },
    { titulo: 'Rectificación', desc: 'Corregir datos inexactos o incompletos.' },
    { titulo: 'Supresión', desc: 'Pedir que borremos tus datos cuando ya no sean necesarios.' },
    { titulo: 'Limitación', desc: 'Pedir que solo los conservemos, sin usarlos, en ciertos casos.' },
    { titulo: 'Portabilidad', desc: 'Recibir tus datos en un formato estructurado para llevarlos a otro proveedor.' },
    { titulo: 'Oposición', desc: 'Oponerte al tratamiento de tus datos en determinadas circunstancias.' },
]
</script>

<template>
    <LegalPage etiqueta="Protección de datos" titulo="Política de" destacado="privacidad"
        descripcion="Qué datos tratamos, para qué, durante cuánto tiempo y cómo ejercer tus derechos (RGPD y LOPDGDD)">

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">01</span>Responsable del tratamiento</h2>
            <dl class="legal-dl">
                <dt>Responsable</dt><dd>{{ titular.nombre }}, {{ titular.forma }} (nombre comercial {{ titular.nombre_comercial }}).</dd>
                <dt>NIF</dt><dd>{{ titular.nif }}.</dd>
                <dt>Domicilio</dt><dd>{{ titular.domicilio }}</dd>
                <dt>Contacto</dt>
                <dd>
                    <a :href="`mailto:${contacto.email}`">{{ contacto.email }}</a> ·
                    <a :href="`tel:${contacto.telefono}`">{{ contacto.telefono_visible }}</a>
                </dd>
            </dl>
            <p>
                Tratamos tus datos conforme al Reglamento (UE) 2016/679 (RGPD) y a la Ley Orgánica 3/2018 (LOPDGDD).
                Esta política complementa el <Link :href="route('legal.notice')">Aviso legal</Link>.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">02</span>Qué datos tratamos, para qué y con qué base jurídica</h2>
            <div class="legal-table-wrap" tabindex="0" role="region" aria-label="Tabla de tratamientos de datos (se desplaza en horizontal)">
                <table class="legal-table">
                    <thead>
                        <tr><th>Cuándo</th><th>Datos</th><th>Finalidad</th><th>Base jurídica</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Formulario «Cuéntanos tu caso» (reserva) y formulario de contacto</td>
                            <td>Nombre, teléfono o email, motivo de la consulta, tipo de actividad, fecha preferida y mensaje (los dos últimos, si los indicas), y la página desde la que escribes.</td>
                            <td>Responder a tu solicitud y, si lo pides, preparar una primera consulta.</td>
                            <td>Tu consentimiento (art. 6.1.a RGPD) y la aplicación de medidas precontractuales a petición tuya (art. 6.1.b).</td>
                        </tr>
                        <tr>
                            <td>Test de orden fiscal y calculadora, <strong>solo si decides dejarnos tus datos</strong></td>
                            <td>Nombre, teléfono o email y un resumen del resultado que acabas de ver.</td>
                            <td>Contactarte para comentar tu resultado.</td>
                            <td>Tu consentimiento (art. 6.1.a RGPD), que das con una casilla propia.</td>
                        </tr>
                        <tr>
                            <td>Contratación y prestación del servicio</td>
                            <td>Datos de identificación, de contacto, fiscales, contables y la documentación que nos entregas para el encargo.</td>
                            <td>Prestar el servicio de asesoría que contratas y gestionar la relación con el cliente.</td>
                            <td>Ejecución del contrato (art. 6.1.b RGPD).</td>
                        </tr>
                        <tr>
                            <td>Obligaciones legales</td>
                            <td>Datos fiscales, contables y de facturación.</td>
                            <td>Cumplir las obligaciones fiscales, contables y mercantiles del Titular.</td>
                            <td>Obligación legal (art. 6.1.c RGPD).</td>
                        </tr>
                        <tr v-if="analiticaActiva">
                            <td>Navegación por esta web</td>
                            <td>Estadísticas agregadas de visitas y de uso de los botones y formularios, sin cookies y sin datos que te identifiquen.</td>
                            <td>Saber qué páginas funcionan y mejorar la web.</td>
                            <td>Interés legítimo (art. 6.1.f RGPD).</td>
                        </tr>
                        <tr v-if="googleActivo">
                            <td>Navegación por esta web, <strong>solo si aceptas las cookies de análisis</strong></td>
                            <td>Un identificador aleatorio de tu navegador (cookie), las páginas que ves, el tipo de dispositivo y de navegador, tu ubicación aproximada y el uso de los botones y formularios y, si llegas desde un anuncio de Google, el identificador del clic de ese anuncio. Nunca tu nombre, email, teléfono ni importes.</td>
                            <td>Estadísticas agregadas para saber qué páginas funcionan y mejorar la web, mediante Google Analytics, y saber qué campañas de anuncios traen consultas. Sin personalización de anuncios.</td>
                            <td>Tu consentimiento (art. 6.1.a RGPD y art. 22.2 LSSI-CE), que das en el aviso de cookies y puedes retirar cuando quieras.</td>
                        </tr>
                        <tr v-if="adsActivo">
                            <td>Clics en nuestros anuncios de Google y consultas posteriores, <strong>solo si aceptas las cookies de publicidad</strong></td>
                            <td>El identificador del clic del anuncio, la página visitada, datos técnicos del navegador (como la dirección IP) y qué tipo de consulta se ha hecho (formulario, llamada, WhatsApp, correo o test fiscal). Nunca tu nombre, email, teléfono ni importes.</td>
                            <td>Medir qué anuncios de Google Ads acaban en una consulta y decidir dónde invertir. Sin anuncios personalizados ni remarketing.</td>
                            <td>Tu consentimiento (art. 6.1.a RGPD y art. 22.2 LSSI-CE), que das en la categoría «Publicidad» del aviso de cookies y puedes retirar cuando quieras.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p>
                Los campos marcados con asterisco (*) son necesarios para poder atender tu solicitud. Si no los facilitas, no podremos hacerlo.
                No pedimos datos que no necesitemos para responderte.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">03</span>Durante cuánto tiempo conservamos tus datos</h2>
            <ul>
                <li><strong>Solicitudes que no llegan a contratación:</strong> el tiempo necesario para atenderlas y, como máximo, doce meses desde el último contacto, salvo que nos pidas que los borremos antes.</li>
                <li><strong>Clientes:</strong> mientras dure la relación profesional y, después, durante los plazos legales aplicables (con carácter general, cuatro años en materia tributaria y seis en materia mercantil), bloqueados y solo para atender posibles responsabilidades.</li>
                <li><strong>Consentimiento:</strong> puedes retirarlo cuando quieras; no afecta a lo ya tratado antes de retirarlo.</li>
            </ul>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">04</span>A quién comunicamos tus datos</h2>
            <p>
                No cedemos tus datos a terceros para que te envíen publicidad ni los vendemos. Solo los comunicamos cuando hay una obligación
                legal o cuando es necesario para el encargo que nos haces (por ejemplo, para presentar un impuesto ante la Agencia Tributaria
                o la Seguridad Social en tu nombre).
            </p>
            <p>
                Para prestar el servicio utilizamos proveedores tecnológicos (alojamiento web y correo electrónico) que acceden a los datos
                solo por cuenta del Titular y bajo contrato de encargado del tratamiento. Si algún proveedor implicara una transferencia
                fuera del Espacio Económico Europeo, se haría con las garantías que exige el RGPD.
            </p>
            <p v-if="googleActivo">
                Si aceptas las cookies de análisis, Google Ireland Limited (Google Analytics) trata los datos de navegación descritos arriba por
                cuenta del Titular y, para prestar el servicio, puede transferirlos a Google LLC en Estados Unidos, entidad adherida al Marco de
                Privacidad de Datos UE-EE. UU. Si no aceptas, no se carga ningún servicio de Google ni se le envía ningún dato.
            </p>
            <p v-if="adsActivo">
                Si aceptas las cookies de publicidad, Google Ireland Limited (Google Ads) recibe el identificador del clic de nuestro anuncio y el
                tipo de consulta realizada, para decirnos qué anuncios funcionan. Puede transferirlos a Google LLC en Estados Unidos, entidad adherida
                al Marco de Privacidad de Datos UE-EE. UU. No le enviamos listas de clientes ni usamos los datos para mostrarte anuncios personalizados.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">05</span>Tus derechos</h2>
            <p>Puedes ejercer en cualquier momento los siguientes derechos, así como retirar el consentimiento que nos hayas dado:</p>
            <div class="privacy-rights-grid">
                <div v-for="d in derechos" :key="d.titulo" class="privacy-right-card">
                    <h3>{{ d.titulo }}</h3>
                    <p>{{ d.desc }}</p>
                </div>
            </div>
            <div class="legal-highlight">
                <span class="legal-highlight__icon">✉</span>
                <p>
                    Escribe a <a :href="`mailto:${contacto.email}`"><strong>{{ contacto.email }}</strong></a> indicando el derecho que quieres
                    ejercer y acreditando tu identidad. Te responderemos en el plazo máximo de <strong>un mes</strong> desde que recibamos
                    tu solicitud (art. 12 RGPD).
                </p>
            </div>
            <p>
                Si consideras que no hemos tratado tus datos correctamente, puedes presentar una reclamación ante la Agencia Española de
                Protección de Datos (<a href="https://www.aepd.es" target="_blank" rel="noopener noreferrer">www.aepd.es</a>).
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">06</span>Seguridad</h2>
            <p>
                Aplicamos medidas técnicas y organizativas razonables para proteger tus datos frente a accesos no autorizados, pérdida o
                alteración, como el acceso restringido por usuario y contraseña al área de clientes y la conexión segura (HTTPS).
                Ningún sistema es infalible; si se produjera una brecha que afectara a tus derechos, te lo comunicaríamos como exige la ley.
            </p>
        </article>

        <article class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">07</span>Cookies</h2>
            <p>
                Información sobre las cookies de este sitio en la <Link :href="route('cookie.policy')">Política de Cookies</Link>.
                <template v-if="googleActivo">Las cookies de análisis{{ adsActivo ? ' y de publicidad' : '' }} solo se instalan si las aceptas, y puedes cambiar tu decisión cuando quieras desde «Configurar cookies», en el pie de página.</template>
            </p>
        </article>

        <!-- Publicidad de la subvención recibida (el pie de todas las páginas enlaza aquí) -->
        <article v-if="subvencion" id="subvencion" class="legal-article">
            <h2 class="legal-article-title"><span class="legal-article-num">08</span>Financiación pública</h2>
            <p>
                Selecto Asesores cuenta con la «Subvención para el fomento del trabajo autónomo en Andalucía». Lo indicamos aquí y
                en el pie de todas las páginas para dar publicidad a esta financiación, como corresponde a quien recibe una ayuda pública.
            </p>
            <dl class="legal-dl">
                <dt>Subvención</dt><dd>Fomento del trabajo autónomo en Andalucía.</dd>
                <dt>Línea</dt><dd>2 · Inicio de actividad económica o profesional.</dd>
                <dt>Medida</dt><dd>B) Dirigida a hombres trabajadores autónomos menores de 30 años.</dd>
                <dt>Cofinanciación</dt><dd>Unión Europea · Fondos Europeos.</dd>
            </dl>
            <p>
                Los logotipos son los que figuran en el cartel informativo de la ayuda: la Unión Europea (cofinanciación), el Ministerio
                de Trabajo y Economía Social (Fondos Europeos) y la Consejería de Empleo, Empresa y Trabajo Autónomo de la Junta de Andalucía.
            </p>
            <FinanciacionLogos />
        </article>

    </LegalPage>
</template>
