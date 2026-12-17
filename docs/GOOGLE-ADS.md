# Anuncios en Google (Google Ads)

Cómo está preparada la web para anunciarse en Google y cómo montar la primera campaña. **Nada de esto garantiza resultados**: los
anuncios cuestan dinero por cada clic y los números salen de probar con un presupuesto pequeño durante unas semanas.

## Decisión de partida: medir con Analytics, sin cookies de publicidad

- La pantalla de Google Ads «Instala una etiqueta de Google» ofrece un ID que empieza por **`AW-`**. **No se instala en la web**: ni se pega
  el script ni se pone en el `.env` (`GOOGLE_ANALYTICS_ID` solo admite `G-…`, y la política de cookies solo cubre análisis).
- Las conversiones se miden con **Google Analytics 4 vinculado a Google Ads** (sin tocar la web). Las visitas se miden solo si la persona
  pulsa «Aceptar» en el banner de cookies.
- **Qué hace la web:** si alguien llega desde un anuncio, la dirección lleva el identificador del clic (`gclid`, `gbraid` o `wbraid`).
  Tras aceptar las cookies de análisis, la web lo envía a Analytics junto con la ruta y las UTM (`resources/js/analytics.js`, función
  `paginaVista`), y así Analytics sabe qué campaña trajo la visita. Nunca viaja ningún otro parámetro (emails, nombres, importes). Los
  textos de cookies y privacidad lo explican.
- **No hay** remarketing, ni segmentos de audiencia, ni cookies de publicidad, ni personalización de anuncios (`ad_storage`,
  `ad_user_data` y `ad_personalization` siguen denegados).

### Limitación que conviene conocer

Con `ad_user_data` denegado, Google limita el envío a Ads de conversiones asociadas al clic, y con ello la **puja automática basada en
conversiones de Analytics** (documentación de Google sobre el modo de consentimiento). Con un presupuesto pequeño esa puja automática
tampoco tendría datos suficientes, así que se empieza con puja manual o «Maximizar clics» con un CPC máximo, y las conversiones sirven
para **ver qué anuncios y palabras traen consultas**. Si más adelante las campañas funcionan y se quiere optimizar por conversiones o hacer
remarketing, hay que añadir al banner una segunda categoría («Publicidad») con su propio consentimiento y actualizar las políticas.
Es un cambio de código y legal aparte: no activarlo sin hacerlo.

## Montaje paso a paso (en Google Ads)

1. **Cuenta en modo experto.** Al crearla, Google empuja a «campañas inteligentes»: busca el enlace pequeño «Cambiar al modo experto» o
   «Crear una cuenta sin una campaña». Datos de la empresa y de pago reales (Google puede pedir verificar la identidad del anunciante).
2. **Etiquetado automático activado** (Administrar → Configuración de la cuenta → Etiquetado automático). Es lo que añade el `gclid`.
3. **Vincular Analytics:** Herramientas → Conexiones de datos → **Google Analytics (GA4)** → vincular la propiedad de la web.
4. **Eventos clave en Analytics** (Administrar → Eventos → marcar como evento clave; cada evento aparece en la lista cuando ya ha
   ocurrido al menos una vez, así que hay que dispararlo uno mismo aceptando las cookies): `form_submit` (formulario enviado),
   `whatsapp_click`, `phone_click`, `email_click` y `diag_complete` (test de orden fiscal terminado).
5. **Importar conversiones:** en Ads, Objetivos → Conversiones → Nueva acción de conversión → Importar → **Propiedades de Google
   Analytics 4** → elegir esos eventos clave. Marcar como «principal» solo los que son una consulta real (formulario, teléfono, WhatsApp).
6. **Primera campaña de Búsqueda** (no Performance Max, no Display):
   - Objetivo: *Clientes potenciales*. Tipo: **Búsqueda**. Quitar «Red de Display» y, para empezar, «Socios de búsqueda».
   - Ubicación: Sevilla y Aljarafe, con la opción **«Presencia: personas en tus ubicaciones»** (no «presencia o interés»). Idioma: español.
   - Presupuesto: una cantidad que puedas permitirte perder durante 3 o 4 semanas. Puja: «Maximizar clics» con CPC máximo (o manual).
   - Palabras clave en concordancia **de frase o exacta** (ejemplos a validar con el Planificador de palabras clave): «asesoría fiscal
     autónomos Sevilla», «gestoría autónomos Sevilla», «alta autónomo Sevilla», «asesoría ecommerce», «declaración de la renta Sevilla».
   - **Palabras clave negativas** desde el primer día: gratis, modelo, plantilla, pdf, curso, oposiciones, empleo, trabajo, sueldo.
   - Anuncio de búsqueda adaptable con 8–15 titulares y 3–4 descripciones propios, sin promesas ni superlativos («el mejor»,
     «garantizado», «sin riesgo»). Precios solo los que figuran en la web.
   - Páginas de destino: `/autonomos`, `/ecommerce`, `/servicios`, `/calculadora-autonomos`, `/test-orden-fiscal` o `/reserva`, según el anuncio.
   - Extensiones: enlaces a otras páginas, llamada y texto destacado. **Sin extensión de ubicación**: la web no publica domicilio.
7. **Comprobar:** abrir el anuncio con el clic de prueba desde Google (o añadir `?gclid=prueba` a una dirección de la web, aceptar las
   cookies y mirar en Analytics → Informes → Tiempo real); tras un día, la fuente debería salir como *google / cpc*.

## Políticas de Google a tener en cuenta

- **Servicios financieros:** Google exige verificación a anunciantes de ciertos servicios (banca, crédito, inversión, deuda…) en España.
  En lo consultado no aparece la asesoría fiscal ni contable, pero **no está confirmado**: si Google lo pide al crear la campaña, se sigue su
  proceso de verificación (a través de su socio G2RS). Política y lista de reguladores: ver las páginas de Google Ads Policy sobre «Financial
  products and services».
- **No subir listas de clientes** (Customer Match) ni datos de clientes a Google: no hay base legal ni información previa en la política
  de privacidad.
- Si algún día se activa el remarketing o la optimización por conversiones: banner con categoría «Publicidad» y políticas nuevas antes de
  publicar ningún anuncio con esas funciones.

## Qué mirar y cuándo

- Primeras 2 semanas: no tocar casi nada (Google necesita datos). Revisar a diario el informe de **términos de búsqueda** y añadir negativas.
- Tras 3–4 semanas: coste por consulta (formulario + llamada + WhatsApp), qué anuncios y palabras las traen y qué páginas de destino
  convierten mejor. Solo con esos datos decidir si subir el presupuesto.
