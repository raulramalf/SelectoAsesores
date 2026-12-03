<script setup>
// Calculadora orientativa: cuota de autónomo + IRPF + lo que te queda.
// El resultado se ve SIN dejar datos. Solo se publica cuando SELECTO_CALCULADORA=true
// (hasta verificar los parámetros con el BOE y la AEAT; ver config/calculadora.php).
import axios from 'axios'
import { Link } from '@inertiajs/vue3'
import { computed, reactive, ref } from 'vue'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import CtaLink from '@/Components/Public/CtaLink.vue'
import ContenidoOrientativo from '@/Components/Public/ContenidoOrientativo.vue'
import ResourceLeadForm from '@/Components/Public/ResourceLeadForm.vue'
import { track } from '@/analytics'

const props = defineProps({
    ejercicio: { type: Number, required: true },
})

// Casos que esta calculadora NO recoge: si marcas alguno, no calculamos y te lo decimos.
const EXCLUSIONES = [
    { id: 'societario', texto: 'Soy autónomo societario o administrador de una sociedad' },
    { id: 'otros', texto: 'Tengo otros ingresos (nómina, alquileres, otras actividades)' },
    { id: 'modulos', texto: 'Tributo por módulos (estimación objetiva)' },
    { id: 'familia', texto: 'Tengo hijos u otras personas a mi cargo, o una discapacidad reconocida' },
]

const exclusiones = ref([])
const datos = reactive({ ingresos: '', gastos: '', tarifa_plana: false })
const errores = ref({})
const errorGeneral = ref('')
const calculando = ref(false)
const resultado = ref(null)
let empezado = false

const noEncaja = computed(() => exclusiones.value.length > 0)

const euros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' })
const eurosEnteros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 })
const formato = (n) => euros.format(n)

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

    calculando.value = true
    try {
        const { data } = await axios.post('/calculadora-autonomos/calcular', {
            ingresos: datos.ingresos === '' ? null : datos.ingresos,
            gastos: datos.gastos === '' ? null : datos.gastos,
            tarifa_plana: datos.tarifa_plana,
        })
        resultado.value = data
        // Solo el tramo: nunca los importes que ha escrito la persona.
        track('calc_result', { tramo: data.tramo.nombre })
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

        <section class="lp-hero lp-hero--compact">
            <div class="lp-hero__content">
                <span class="lp-kicker">Recurso gratuito · ejercicio {{ ejercicio }}</span>
                <h1 class="lp-hero__title">Calcula tu cuota de autónomo y <em>cuánto te queda</em></h1>
                <p class="lp-hero__lead">
                    Una estimación orientativa de tu cuota, tu IRPF y lo que te queda al mes. Sin dejar datos para ver el resultado.
                </p>
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-container lp-container--narrow">

                <form class="calc" novalidate @submit.prevent="calcular" @focusin="alEmpezar">

                    <fieldset class="calc__gate">
                        <legend class="calc__gate-title">¿Encaja esta calculadora en tu caso?</legend>
                        <p class="calc__hint">Marca lo que te aplique. Si es tu caso, es mejor que lo miremos contigo.</p>
                        <div class="calc">
                            <label v-for="exclusion in EXCLUSIONES" :key="exclusion.id" class="calc__check">
                                <input v-model="exclusiones" type="checkbox" :value="exclusion.id" />
                                <span>{{ exclusion.texto }}</span>
                            </label>
                        </div>
                    </fieldset>

                    <div v-if="noEncaja" class="calc__disclaimer" role="status">
                        <p>
                            Esta calculadora no recoge tu situación, y un número que no la tenga en cuenta podría confundirte.
                            Cuéntanos tu caso y te hacemos el cálculo a medida.
                        </p>
                        <p class="lp-mt"><CtaLink href="/reserva?motivo=autonomos&origen=calculadora" posicion="calculadora-no-encaja" class="lp-btn" /></p>
                    </div>

                    <template v-else>
                        <div class="calc__grid">
                            <div class="form-group">
                                <label class="form-label" for="calc-ingresos">Ingresos anuales previstos (€) *</label>
                                <input id="calc-ingresos" v-model="datos.ingresos" type="number" inputmode="decimal" min="0" step="any"
                                    class="form-input" :class="{ 'form-input--error': errores.ingresos }" placeholder="40000" />
                                <span v-if="errores.ingresos" class="form-error">{{ errores.ingresos }}</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="calc-gastos">Gastos deducibles anuales (€) *</label>
                                <input id="calc-gastos" v-model="datos.gastos" type="number" inputmode="decimal" min="0" step="any"
                                    class="form-input" :class="{ 'form-input--error': errores.gastos }" placeholder="10000" />
                                <span v-if="errores.gastos" class="form-error">{{ errores.gastos }}</span>
                            </div>
                        </div>

                        <label class="calc__check">
                            <input v-model="datos.tarifa_plana" type="checkbox" />
                            <span>Estoy en la tarifa plana (primeros 12 meses de actividad)</span>
                        </label>

                        <p v-if="errorGeneral" class="form-error" role="alert">{{ errorGeneral }}</p>

                        <button type="submit" class="form-submit" :disabled="calculando">
                            {{ calculando ? 'Calculando…' : 'Calcular' }}
                        </button>
                    </template>
                </form>

                <!-- Resultado -->
                <div v-if="resultado" class="calc__result lp-mt" aria-live="polite">
                    <p class="calc__big">{{ eurosEnteros.format(resultado.te_queda_mensual) }} al mes</p>
                    <p class="calc__big-label">Lo que te quedaría al mes después de cuota e IRPF (estimación)</p>

                    <div class="calc__rows">
                        <div class="calc__row"><span>Rendimiento neto anual</span><strong>{{ formato(resultado.rendimiento_neto_anual) }}</strong></div>
                        <div class="calc__row"><span>Tramo de cotización</span><strong>{{ resultado.tramo.nombre }}</strong></div>
                        <div class="calc__row">
                            <span>Cuota de autónomo al mes{{ resultado.tarifa_plana ? ' (tarifa plana)' : '' }}</span>
                            <strong>{{ formato(resultado.cuota_mensual) }}</strong>
                        </div>
                        <div class="calc__row"><span>Cuotas de autónomo al año</span><strong>{{ formato(resultado.cuota_anual) }}</strong></div>
                        <div class="calc__row"><span>IRPF estimado al año (estatal + Andalucía)</span><strong>{{ formato(resultado.irpf_total) }}</strong></div>
                        <div class="calc__row"><span>Te quedan al año</span><strong>{{ formato(resultado.te_queda_anual) }}</strong></div>
                        <div v-if="resultado.presion_porcentaje !== null" class="calc__row">
                            <span>Parte de tu rendimiento que se va en cuota e IRPF</span>
                            <strong>{{ resultado.presion_porcentaje.toLocaleString('es-ES') }} %</strong>
                        </div>
                    </div>

                    <div class="calc__disclaimer lp-mt">
                        <p><strong>Es una estimación orientativa.</strong> No incluye:</p>
                        <ul>
                            <li>Otros ingresos que tengas, ni tu situación personal o familiar.</li>
                            <li>Deducciones ni reducciones a las que puedas tener derecho.</li>
                            <li>La regularización anual de la cuota de autónomo según tus rendimientos reales.</li>
                            <li>El IVA, que no afecta a lo que te queda pero sí a lo que presentas cada trimestre.</li>
                        </ul>
                        <p>Los importes parten de la normativa vigente en {{ ejercicio }} y pueden cambiar. No sustituye el asesoramiento de un profesional.</p>
                    </div>

                    <p class="lp-center lp-mt">
                        <CtaLink href="/reserva?motivo=autonomos&origen=calculadora" posicion="calculadora-resultado" class="lp-btn" />
                    </p>

                    <ResourceLeadForm recurso="calculadora" :resumen="resumen" titulo="Recibe este cálculo y revisamos tu caso" />
                </div>

                <p class="lp-center lp-mt">
                    <Link href="/test-orden-fiscal" class="lp-link">¿Tu papeleo está en orden? Haz el test de orden fiscal</Link>
                </p>

                <ContenidoOrientativo />
            </div>
        </section>

    </PublicLayout>
</template>
