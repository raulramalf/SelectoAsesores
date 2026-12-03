<script setup>
import LandingPage from '@/Components/Public/LandingPage.vue'

// Copy de la landing de ecommerce y marketplaces (informe de auditoría del 12/11/2026).
// Esta página promete un PROCESO, no un historial: no se afirma experiencia con vendedores
// de ninguna plataforma ni certificaciones, y no se citan plataformas.
const contenido = {
    etiqueta: 'Asesoría para ecommerce y marketplaces',
    h1: 'Ordena el IVA y la contabilidad de tu tienda online',
    subtitulo: 'Para autónomos que venden con tienda propia o en marketplaces. Cuadramos ventas, comisiones y devoluciones con tus declaraciones.',
    secundario: { href: '/test-orden-fiscal', texto: 'Haz el test de orden fiscal', funcion: 'test_fiscal' },
    problemas: [
        'La plataforma te ingresa menos de lo que vendes y no sabes cuadrarlo.',
        'Vendes a otros países de la UE y no tienes claro qué IVA aplicar.',
        'Acumulas informes de ventas que nadie convierte en contabilidad.',
    ],
    pasos: [
        { titulo: 'Mapa de tus ventas', desc: 'Dónde vendes, a quién (particulares o empresas) y desde qué países.' },
        { titulo: 'Lista de documentos', desc: 'Informes de ventas, liquidaciones, devoluciones y facturas de comisiones.' },
        { titulo: 'Conciliación', desc: 'Cruzamos lo vendido con lo cobrado y lo facturado.' },
        { titulo: 'Declaraciones', desc: 'IVA y, si procede, la ventanilla única, con revisión antes de presentar.' },
    ],
    umbral: {
        titulo: 'El umbral que conviene vigilar',
        parrafos: [
            'Si vendes bienes o servicios electrónicos a consumidores de otros países de la UE y superas 10.000 € al año, pasas a aplicar el IVA del país del cliente y a declararlo, normalmente, por la ventanilla única (modelo 369, cada trimestre). Por debajo de esa cifra puedes aplicar el IVA español. Las ventas a empresas con NIF-IVA siguen otras reglas.',
        ],
    },
    incluye: [
        'Conciliación periódica.',
        'Contabilidad.',
        'Declaraciones de IVA.',
        'Revisión del tratamiento por país.',
    ],
    noIncluye: [
        'Gestión de campañas.',
        'Logística.',
        'Devoluciones a clientes.',
        'Cuentas de plataformas.',
    ],
    noIncluyeNota: '',
    faq: [
        {
            pregunta: '¿Cuándo aplico el IVA de otro país?',
            respuesta: 'Cuando tus ventas a consumidores de la UE superan 10.000 € al año. Lo revisamos con tus informes.',
        },
        {
            pregunta: '¿Qué documentos necesito?',
            respuesta: 'Informes de ventas, liquidaciones y devoluciones de cada plataforma, y las facturas de comisiones y gastos.',
        },
        {
            pregunta: '¿Trabajáis con mi plataforma?',
            respuesta: 'Cuéntanos cuál usas y lo comprobamos antes de empezar.',
        },
    ],
    cierre: {
        origen: 'ecommerce',
        segmento: 'ecommerce',
        motivo: 'ecommerce',
        actividad: 'tienda_propia',
        texto: 'Cinco preguntas cortas y te respondemos. Dinos si vendes con tienda propia o en marketplaces.',
    },
}
</script>

<template>
    <LandingPage :contenido="contenido" foto="tienda">
        <template #precio>
            <p class="sx-lead">
                Cada tienda es distinta: el precio depende del volumen mensual de pedidos o facturas.
                Cuéntanos tu caso y te enviamos una propuesta por escrito antes de empezar.
            </p>
        </template>
    </LandingPage>
</template>
