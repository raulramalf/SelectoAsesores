<script setup>
// Calculadora orientativa: cuota de autónomo + IRPF + lo que te queda.
// El resultado se ve SIN dejar datos. Solo se publica cuando SELECTO_CALCULADORA=true
// (parámetros y su estado de verificación en config/calculadora.php).
import axios from 'axios'
import { Link } from '@inertiajs/vue3'
import { computed, nextTick, reactive, ref } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import PageHero from '@/Components/Public/PageHero.vue'
import ContenidoOrientativo from '@/Components/Public/ContenidoOrientativo.vue'
import ResourceLeadForm from '@/Components/Public/ResourceLeadForm.vue'
import { track } from '@/analytics'
import { formatearImporte, parseImporte, posicionCursor } from '@/lib/importe'

const props = defineProps({
    ejercicio: { type: Number, required: true },
    importeMaximo: { type: Number, default: 1_000_000_000_000_000 },
    desactualizada: { type: Boolean, default: false },
})

// Casos que esta calculadora NO recoge: si marcas alguno, no calculamos y te lo decimos.
const EXCLUSIONES = [
    { id: 'societario', texto: 'Soy autónomo societario o administrador de una sociedad' },
    { id: 'otros', texto: 'Tengo otros ingresos (nómina, alquileres, otras actividades)' },
    { id: 'modulos', texto: 'Tributo por módulos (estimación objetiva)' },
    { id: 'familia', texto: 'Tengo hijos o personas a mi cargo, una discapacidad reconocida o más de 65 años' },
    { id: 'residencia', texto: 'Mi residencia fiscal no está en Andalucía' },
]

const exclusiones = ref([])
const datos = reactive({ ingresos: '', gastos: '', tarifa_plana: false })
const errores = ref({})
const errorGeneral = ref('')
const calculando = ref(false)
const resultado = ref(null)
const panel = ref(null)
let empezado = false

const noEncaja = computed(() => exclusiones.value.length > 0)

// «es-ES» no agrupa los números de cuatro cifras; 'always' lo fuerza para que todo se lea igual (5.126,47 €).
const euros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', useGrouping: 'always' })
const eurosEnteros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0, useGrouping: 'always' })
const formato = (n) => euros.format(n)
const formatoEntero = (n) => eurosEnteros.format(n)

// Mientras se escribe, los puntos de miles aparecen solos (10000 → 10.000) y no se admiten letras
// ni cifras por encima del máximo. El cursor se queda donde estaba, aunque se escriba en medio.
function alEscribir(campo, evento) {
    const input = evento.target
    const anterior = datos[campo]
    const cursor = input.selectionStart ?? input.value.length
    const significativos = (input.value.slice(0, cursor).match(/[\d,]/g) ?? []).length

    let { texto, excede } = formatearImporte(input.value, props.importeMaximo)
    let antes = significativos

    if (excede) {
        // Pegar una cifra enorme la deja en el máximo; al teclear, la última tecla no cuenta.
        if (evento.inputType === 'insertFromPaste') {
            texto = formatearImporte(String(props.importeMaximo), props.importeMaximo).texto
            antes = texto.length
        } else {
            texto = anterior
            antes = Math.max(significativos - 1, 0)
        }
    }

    datos[campo] = texto
    input.value = texto
    const posicion = posicionCursor(texto, antes)
    input.setSelectionRange(posicion, posicion)
}

// Cifras de billones: se achica la letra del campo para que no se metan bajo «€ / año».
const claseLargo = (texto) => (texto.length > 17 ? 'calc-money--muy-largo' : texto.length > 13 ? 'calc-money--largo' : '')

// Lo mismo para el importe grande del resultado.
const claseGrande = computed(() => {
    const largo = resultado.value ? formatoEntero(resultado.value.te_queda_mensual).length : 0
    return largo > 15 ? 'calc-result__big--muy-largo' : largo > 10 ? 'calc-result__big--largo' : ''
})

function alEmpezar() {
    if (empezado) return
    empezado = true
    track('calc_start')
}

async function calcular() {
    errores.value = {}
    errorGeneral.value = ''
    resultado.value = null

    if (noEncaja.value) return

    // Los importes se escriben «a la española» (40.000, 40.000,50…): los leemos aquí y enviamos números.
    const ingresos = parseImporte(datos.ingresos)
    const gastos = parseImporte(datos.gastos)
    const ayuda = 'Escribe solo números, por ejemplo 40000 o 40.000,50.'
    if (Number.isNaN(ingresos)) errores.value.ingresos = ayuda
    if (Number.isNaN(gastos)) errores.value.gastos = ayuda
    if (Object.keys(errores.value).length) return

    calculando.value = true
    try {
        const { data } = await axios.post('/calculadora-autonomos/calcular', {
            ingresos,
            gastos,
            tarifa_plana: datos.tarifa_plana,
        })
        resultado.value = data
        // Solo el tramo: nunca los importes que ha escrito la persona.
        track('calc_result', { tramo: data.tramo.nombre })

        // En móvil el resultado queda debajo del formulario: lo traemos a la vista.
        await nextTick()
        if (window.matchMedia('(max-width: 959px)').matches) {
            panel.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
        }
    } catch (error) {
        const respuesta = error.response
        if (respuesta?.status === 422) {
            errores.value = Object.fromEntries(
                Object.entries(respuesta.data.errors ?? {}).map(([campo, mensajes]) => [campo, mensajes[0]])
            )
        } else {
            errorGeneral.value = 'No hemos podido calcularlo ahora mismo. Inténtalo de nuevo en unos minutos.'
        }
    } finally {
        calculando.value = false
    }
}

// ---- Reparto del rendimiento neto (gráfico de anillo) ----
const R = 54
const C = 2 * Math.PI * R

const reparto = computed(() => {
    const r = resultado.value
    if (!r || r.rendimiento_neto_anual <= 0 || r.te_queda_anual < 0) return null

    const base = r.rendimiento_neto_anual
    const partes = [
        { id: 'queda', etiqueta: 'Te queda', importe: r.te_queda_anual, color: '#E2CBAE' },
        { id: 'irpf', etiqueta: 'IRPF', importe: r.irpf_total, color: '#7f9ac0' },
        { id: 'cuota', etiqueta: 'Cuotas de autónomo', importe: r.cuota_anual, color: '#4b607d' },
    ]

    let acumulado = 0
    return partes.map((p) => {
        const fraccion = p.importe / base
        const segmento = { ...p, porcentaje: Math.round(fraccion * 100), len: fraccion * C, offset: acumulado * C }
        acumulado += fraccion
        return segmento
    })
})

const pctQueda = computed(() => reparto.value?.[0].porcentaje ?? null)

const resumen = computed(() => {
    if (!resultado.value) return ''
    const r = resultado.value
    return `Calculadora de autónomo ${props.ejercicio}. Rendimiento neto anual ${formato(r.rendimiento_neto_anual)}; `
        + `${r.tramo.nombre}; cuota ${formato(r.cuota_mensual)}/mes; IRPF estimado ${formato(r.irpf_total)}; `
        + `te quedan ${formato(r.te_queda_mensual)}/mes (aprox.).`
})
</script>

<template>
    <PublicLayout>

        <PageHero :etiqueta="`Calculadora · ejercicio ${ejercicio}`" foto="calculo" foco="50% 55%">
            <template #titulo>Calcula tu cuota de autónomo y <em>cuánto te queda</em></template>
            <template #lead>
                Una estimación orientativa de tu cuota, tu IRPF y lo que te queda al mes. Ves el resultado sin dejar ningún dato.
            </template>
        </PageHero>

        <section class="sx-section sx-tone-dark">
            <div class="sx-container">
                <div class="calc-layout">

                    <!-- ===== 1. Tus datos ===== -->
                    <form class="calc-card" novalidate @submit.prevent="calcular" @focusin="alEmpezar">
                        <h2 class="calc-card__title"><span class="calc-card__num">1</span> Tus datos</h2>

                        <div class="calc-field">
                            <label class="calc-field__label" for="calc-ingresos">Ingresos anuales previstos *</label>
                            <div class="calc-money">
                                <input id="calc-ingresos" :value="datos.ingresos" type="text" inputmode="decimal" autocomplete="off"
                                    placeholder="40.000" @input="alEscribir('ingresos', $event)" :class="[{ 'calc-money--error': errores.ingresos }, claseLargo(datos.ingresos)]" :disabled="noEncaja" />
                                <span class="calc-money__suffix">€ / año</span>
                            </div>
                            <p class="calc-field__hint">Lo que facturas en el año, sin IVA.</p>
                            <p v-if="errores.ingresos" class="form-error">{{ errores.ingresos }}</p>
                        </div>

                        <div class="calc-field">
                            <label class="calc-field__label" for="calc-gastos">Gastos deducibles anuales *</label>
                            <div class="calc-money">
                                <input id="calc-gastos" :value="datos.gastos" type="text" inputmode="decimal" autocomplete="off"
                                    placeholder="10.000" @input="alEscribir('gastos', $event)" :class="[{ 'calc-money--error': errores.gastos }, claseLargo(datos.gastos)]" :disabled="noEncaja" />
                                <span class="calc-money__suffix">€ / año</span>
                            </div>
                            <p class="calc-field__hint">Gastos de tu actividad que puedas justificar, sin contar tu cuota de autónomo. Pon 0 si no tienes.</p>
                            <p v-if="errores.gastos" class="form-error">{{ errores.gastos }}</p>
                        </div>

                        <label class="calc-switch">
                            <input v-model="datos.tarifa_plana" type="checkbox" role="switch" :disabled="noEncaja" />
                            <span class="calc-switch__track" aria-hidden="true"></span>
                            <span class="calc-switch__text">
                                Estoy en tarifa plana
                                <small>Primeros 12 meses de actividad, si cumples los requisitos.</small>
                            </span>
                        </label>

                        <fieldset class="calc-gate">
                            <legend class="calc-gate__title">¿Encaja esta calculadora en tu caso?</legend>
                            <p class="calc-field__hint">Marca lo que te aplique. Si es tu caso, es mejor que lo miremos contigo.</p>
                            <label v-for="exclusion in EXCLUSIONES" :key="exclusion.id" class="calc-chip">
                                <input v-model="exclusiones" type="checkbox" :value="exclusion.id" />
                                <span>{{ exclusion.texto }}</span>
                            </label>
                        </fieldset>

                        <div v-if="noEncaja" class="calc-alert" role="status">
                            <p>
                                Esta calculadora no recoge tu situación, y un número que no la tenga en cuenta podría confundirte.
                                Cuéntanos tu caso y te hacemos el cálculo a medida.
                            </p>
                            <CtaLink href="/reserva?motivo=autonomos&origen=calculadora" posicion="calculadora-no-encaja" class="sx-btn" />
                        </div>

                        <template v-else>
                            <p v-if="errorGeneral" class="form-error" role="alert">{{ errorGeneral }}</p>
                            <button type="submit" class="calc-submit" :disabled="calculando">
                                {{ calculando ? 'Calculando…' : 'Calcular' }}
                            </button>
                        </template>

                        <details class="calc-how">
                            <summary>¿Cómo lo calculamos?</summary>
                            <ol>
                                <li>Rendimiento neto = ingresos − gastos. Para fijar tu tramo de cotización se le descuenta el 7 % de gastos genéricos y se divide entre 12.</li>
                                <li>Cuota mensual = base mínima del tramo × tipo de cotización (o la tarifa plana). Puedes cotizar por una base mayor.</li>
                                <li>IRPF = escala estatal + escala de Andalucía sobre tu rendimiento neto menos las cuotas, descontando el mínimo personal.</li>
                                <li>Te queda = rendimiento neto − cuotas − IRPF.</li>
                            </ol>
                        </details>
                    </form>

                    <!-- ===== 2. Tu resultado ===== -->
                    <div ref="panel" class="calc-panel" aria-live="polite">
                        <h2 class="calc-card__title"><span class="calc-card__num">2</span> Tu resultado</h2>

                        <!-- Sin calcular todavía -->
                        <div v-if="!resultado" class="calc-empty">
                            <div class="calc-empty__ring" aria-hidden="true"></div>
                            <p class="calc-empty__title">Aquí verás tu resultado</p>
                            <p class="calc-empty__text">Escribe tus ingresos y tus gastos y pulsa «Calcular». Te mostraremos:</p>
                            <ul class="calc-empty__list">
                                <li>Cuánto pagarías de cuota de autónomo al mes</li>
                                <li>Una estimación de tu IRPF anual</li>
                                <li>Cuánto te quedaría al mes después de todo</li>
                            </ul>
                        </div>

                        <!-- Resultado -->
                        <div v-else class="calc-result">
                            <p class="calc-result__label">Te quedarían al mes (estimación)</p>
                            <p class="calc-result__big" :class="claseGrande">{{ formatoEntero(resultado.te_queda_mensual) }}</p>
                            <p class="calc-result__year">≈ {{ formatoEntero(resultado.te_queda_anual) }} al año</p>

                            <div v-if="reparto" class="calc-chart">
                                <svg class="calc-donut" viewBox="0 0 140 140" role="img"
                                    :aria-label="`De tu rendimiento neto, te queda un ${pctQueda} %`">
                                    <circle class="calc-donut__bg" cx="70" cy="70" :r="R" />
                                    <circle v-for="seg in reparto" :key="seg.id" class="calc-donut__seg" cx="70" cy="70" :r="R"
                                        :stroke="seg.color" :stroke-dasharray="`${Math.max(seg.len - 1.5, 0)} ${C}`"
                                        :stroke-dashoffset="-seg.offset" transform="rotate(-90 70 70)" />
                                    <text x="70" y="68" text-anchor="middle" class="calc-donut__pct">{{ pctQueda }} %</text>
                                    <text x="70" y="86" text-anchor="middle" class="calc-donut__sub">te queda</text>
                                </svg>
                                <ul class="calc-legend">
                                    <li v-for="seg in reparto" :key="seg.id">
                                        <span class="calc-legend__dot" :style="{ background: seg.color }"></span>
                                        <span class="calc-legend__name">{{ seg.etiqueta }}</span>
                                        <span class="calc-legend__val">{{ formato(seg.importe) }}<small>{{ seg.porcentaje }} %</small></span>
                                    </li>
                                </ul>
                            </div>
                            <p v-else class="calc-alert calc-alert--soft">
                                Con estos números tus cuotas e impuestos igualan o superan tu rendimiento. Suele indicar que
                                faltan datos o que conviene revisar el caso: cuéntanoslo y lo vemos.
                            </p>

                            <dl class="calc-stats">
                                <div>
                                    <dt>Cuota de autónomo</dt>
                                    <dd>{{ formato(resultado.cuota_mensual) }}<small> / mes</small></dd>
                                    <span v-if="resultado.tarifa_plana" class="calc-badge">Tarifa plana</span>
                                </div>
                                <div>
                                    <dt>IRPF estimado</dt>
                                    <dd>{{ formato(resultado.irpf_total) }}<small> / año</small></dd>
                                </div>
                                <div>
                                    <dt>Rendimiento neto</dt>
                                    <dd>{{ formato(resultado.rendimiento_neto_anual) }}<small> / año</small></dd>
                                </div>
                                <div>
                                    <dt>Tramo de cotización</dt>
                                    <dd>{{ resultado.tramo.nombre }}</dd>
                                    <span class="calc-stats__note">Base mínima {{ formato(resultado.tramo.base_min) }}</span>
                                </div>
                            </dl>

                            <div class="calc-disclaimer">
                                <p><strong>Es una estimación orientativa.</strong> No incluye:</p>
                                <ul>
                                    <li>Otros ingresos que tengas, ni tu situación personal o familiar.</li>
                                    <li>Deducciones ni reducciones del IRPF a las que puedas tener derecho (por ejemplo, la de inicio de actividad o los gastos de difícil justificación). Por eso el IRPF real puede salir menor.</li>
                                    <li>La regularización anual de la cuota de autónomo según tus rendimientos reales.</li>
                                    <li>El IVA, que no afecta a lo que te queda pero sí a lo que presentas cada trimestre.</li>
                                </ul>
                                <p v-if="desactualizada" class="calc-disclaimer__aviso">
                                    <strong>Importes de {{ ejercicio }}.</strong> Todavía no hemos actualizado los de este año, así que la cuota y el IRPF pueden variar. Escríbenos y lo calculamos con los importes vigentes.
                                </p>
                                <p>Los importes parten de la normativa vigente en {{ ejercicio }} y pueden cambiar. No sustituye el asesoramiento de un profesional.</p>
                            </div>

                            <p class="sx-center">
                                <CtaLink href="/reserva?motivo=autonomos&origen=calculadora" posicion="calculadora-resultado" class="sx-btn" />
                            </p>

                            <ResourceLeadForm recurso="calculadora" :resumen="resumen" titulo="Recibe este cálculo y revisamos tu caso" />
                        </div>
                    </div>
                </div>

                <p class="sx-mt">
                    <Link href="/test-orden-fiscal" class="sx-link">¿Tu papeleo está en orden? Haz el test de orden fiscal</Link>
                </p>

                <ContenidoOrientativo />
            </div>
        </section>

    </PublicLayout>
</template>
