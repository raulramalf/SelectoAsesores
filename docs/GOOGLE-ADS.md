# Google Ads

La web mide las conversiones de los anuncios **solo con el permiso del visitante**. El banner de cookies tiene dos
categorías, desmarcadas por defecto, con «Aceptar todas», «Rechazar todas» y «Configurar» del mismo peso:

| Categoría | Qué activa | Cookies |
|---|---|---|
| **Analítica** | Google Analytics 4 (visitas, eventos) | `_ga`, `_ga_XXXX` (1 año) |
| **Publicidad** | Medir conversiones de Google Ads | `_gcl_aw`, `_gcl_au` (90 días) |

Antes de decidir **no se carga nada de Google**. No hay remarketing ni anuncios personalizados: `ad_personalization`
va siempre denegado. Quitar una categoría borra sus cookies y detiene su medición. Una decisión antigua que no
cubría la publicidad vuelve a preguntar.

## Activarlo en el servidor

1. En Google Ads → Objetivos → Conversiones → **Nueva acción de conversión → Sitio web** (importe «no usar» y recuento «uno»),
   una por cada hecho que quieras medir. Al terminar, «Ver la etiqueta de Google» muestra algo como
   `send_to: 'AW-16506231975/AbC123xyz-1'`. Anota el ID (`AW-…`) y la etiqueta (lo que va tras la barra).
   **No pegues el script que te da Google**: la web ya lo carga ella sola y solo con permiso.
2. Añade al final de `/selectoasesores/laravel/.env`:
   ```
   GOOGLE_ADS_ID=AW-16506231975
   GOOGLE_ADS_CONVERSIONES=form_submit=AbC123xyz-1,phone_click=Ph0ne-Label2,whatsapp_click=...,email_click=...,diag_complete=...
   ```
   Eventos disponibles: `form_submit` (formulario), `phone_click`, `whatsapp_click`, `email_click`, `diag_complete`
   (test fiscal). Los que no tengan etiqueta se miden en Analytics pero no cuentan como conversión de Ads.
3. Sube `www/build` (borrando el anterior) y `laravel/config/selecto.php`, `laravel/app/Support/GoogleAds.php`,
   `laravel/app/Http/Middleware/HandleInertiaRequests.php` y `laravel/app/Http/Middleware/SecurityHeaders.php`.
4. Sin `GOOGLE_ADS_ID` (o sin `GOOGLE_ANALYTICS_ID`) la categoría «Publicidad» no existe.

## Comprobarlo

1. Ventana de incógnito, `https://www.selectoasesores.es/?gclid=prueba`: sale el banner con tres botones y, en
   F12 → Red, **ninguna** petición a `google`, `googletagmanager` o `doubleclick`.
2. «Aceptar todas»: aparecen peticiones a `googletagmanager.com` y, al pulsar un teléfono o enviar el formulario,
   a `googleadservices.com`/`google.com/pagead`.
3. En Google Ads, Objetivos → Conversiones: el estado de cada conversión pasa a «Registrando conversiones» en
   unas horas. **El aviso «Falta una etiqueta de Google» puede tardar o seguir mientras ningún visitante real
   haya aceptado «Publicidad»**: el probador de Google no acepta cookies y verá una web sin etiqueta. Es lo que
   exige la normativa.

## Campaña

- Puja inicial: **Maximizar clics** con CPC máximo. Pasa a «Maximizar conversiones» cuando haya decenas de
  conversiones registradas (las de quienes rechazan las cookies no se ven).
- Ubicación: Sevilla y Aljarafe, «Presencia: personas en tus ubicaciones».
- Palabras clave en concordancia de frase o exacta, con negativas desde el primer día.
- Vincula Analytics en Herramientas → Conexiones de datos para ver google / cpc en los informes (el `gclid` viaja a
  Analytics solo si se aceptó «Analítica»).
- Sin promesas («el mejor», «garantizado»); precios solo los de la web.

## Límites y avisos

- Parte del tráfico rechazará las cookies: las conversiones medidas serán menos que las reales.
- Remarketing, listas de clientes y personalización de anuncios **no están activados**; activarlos exigiría un
  consentimiento propio, cambiar el banner y reescribir las políticas.
- Los textos de cookies y privacidad los redacta la web a partir de la configuración; conviene que los revise
  quien firma el Aviso legal antes de gastar presupuesto.
- Pruebas: `tests/e2e/ads.spec.js` (necesita `E2E_BASE_URL_ADS`, ver `docs/QA.md`).
