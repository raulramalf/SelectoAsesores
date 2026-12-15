# Google Ads con Google Tag Manager

La web puede cargar **Google Tag Manager (GTM)** para medir las conversiones de Google Ads. Está apagado por defecto:
sin ID no hay banner ni se carga nada de Google. Con ID, funciona igual que Google Analytics (ver
[`ANALITICA-GOOGLE.md`](ANALITICA-GOOGLE.md)): aparece el banner de cookies y **el contenedor solo se descarga después de «Aceptar»**.

## 1. Activarlo en el servidor

En `laravel/.env` del servidor (el mismo fichero donde está `GOOGLE_ANALYTICS_ID`), añade:

```
GOOGLE_TAG_MANAGER_ID=GTM-M5SXRZKL
```

- Tiene **prioridad** sobre `GOOGLE_ANALYTICS_ID`. Si usas GTM, deja el de GA4 vacío y añade GA4 desde el contenedor.
- Un ID mal escrito se ignora: la web se comporta como si no hubiera Google.
- Con GTM, la CSP (cabeceras de seguridad) se amplía sola con los orígenes de Google Ads (`googleadservices.com`, `doubleclick.net`,
  `google.com`/`google.es`) y los marcos `td.doubleclick.net` y `googletagmanager.com`. Solo con GTM; con GA4 solo no se abren.
- Las políticas de **cookies** y **privacidad** y el **banner** pasan solos a mencionar Google Ads y las cookies `_gcl_*` e `IDE`.

## 2. Qué manda la web al contenedor (capa de datos)

Solo después de aceptar y solo desde las páginas públicas. Son los mismos eventos de siempre, como objetos de `dataLayer`
(`{ event: 'nombre', ... }`), con las propiedades permitidas (`pagina`, `formulario`, `posicion`…). **Nunca** nombre, email, teléfono ni importes.

| Evento (`event`) | Cuándo ocurre |
|---|---|
| `page_view` | Cada página pública que se ve (la web navega sin recargar, por eso se envía a mano) |
| `reserva_enviada` | Se guarda correctamente una reserva (`/reserva` y las páginas de autónomos y ecommerce). La propiedad `formulario` dice cuál. **Es la que se usa para la conversión.** Se llama así y no `form_submit` a propósito: la medición mejorada de Google Analytics también lanza un `form_submit` por su cuenta y duplicaría la conversión |
| `whatsapp_click` | Clic en un enlace de WhatsApp |
| `phone_click` | Clic en un teléfono (`tel:`) |
| `email_click` | Clic en un correo (`mailto:`) |
| `cta_click` | Clic en un botón de llamada a la acción |
| `lead_submit_resource`, `calc_result`, `diag_complete`… | Descargas y herramientas |

El consentimiento al aceptar se concede completo (`analytics_storage`, `ad_storage`, `ad_user_data`, `ad_personalization`);
al rechazar o retirar, no se carga nada (o se deniega todo y se borran las cookies `_ga*` y `_gcl_*`).

## 3. Configurar el contenedor en tagmanager.google.com

Contenedor **Selectoasesores** (`GTM-M5SXRZKL`).

**Una vez, para todo:**
1. **Etiquetas → Nueva → «Vinculador de conversiones»** → activador **Initialization - All Pages**.

**Una etiqueta por cada conversión** (por ejemplo, formulario de contacto):
1. En Google Ads: **Objetivos → Conversiones → Resumen → + Nueva acción de conversión → Sitio web → Añadir manualmente**.
   Al crearla, Google muestra el **ID de conversión** (`AW-XXXXXXXXXX`) y la **etiqueta de conversión**. Cópialos.
2. En GTM: **Etiquetas → Nueva → «Seguimiento de conversiones de Google Ads»**. Pega el ID y la etiqueta de conversión.
3. **Activador → Nuevo → «Evento personalizado»**, con el nombre exacto del evento de la tabla de arriba (por ejemplo `reserva_enviada`), en «Todos los eventos personalizados» y sin condiciones.
   Si solo quieres un formulario concreto, añade la condición «Variable de capa de datos `formulario` es igual a …».
4. Repite para `whatsapp_click` y `phone_click`.

**Opcional, GA4:** etiqueta «Configuración de Google Analytics 4» con **«Enviar un evento de visita a la página al cargar» desactivado**
(la web ya manda `page_view` a mano; si no, la primera página contaría doble). Activador: **Initialization - All Pages**.

**Publicar:** **Enviar → Publicar**. Hasta entonces el contenedor está vacío.

## 4. Comprobarlo

1. En GTM, **Vista previa** (Tag Assistant), con la URL de la web. Acepta las cookies y comprueba que se disparan las etiquetas al hacer el
   evento (envía el formulario, pulsa WhatsApp).
2. Abre las herramientas del navegador (F12 → Consola). No debe haber errores `Refused to load … Content Security Policy`. Si salen y quieres
   afinar la política antes de forzarla, pon `SECURITY_CSP_REPORT_ONLY=true` temporalmente (la CSP avisa pero no bloquea).
3. En Google Ads, la conversión pasa a **«Registrando conversiones»** (puede tardar hasta 24 h).
4. Rechaza las cookies en una ventana privada: no debe salir ninguna petición a `googletagmanager.com`.

## 5. Qué subir por FTP

Tras `git pull` en tu PC y `npm run empaquetar:dinahosting` (hay que recompilar, cambia JavaScript):

| En el paquete (`dinahosting-paquete/…`) | En el servidor |
|---|---|
| `www/build/` completa (borra la antigua y sube la nueva) | `/selectoasesores/www/build/` |
| `laravel/app/Support/GoogleAnalytics.php` | `/selectoasesores/laravel/app/Support/GoogleAnalytics.php` |
| `laravel/app/Http/Middleware/SecurityHeaders.php` | `/selectoasesores/laravel/app/Http/Middleware/SecurityHeaders.php` |
| `laravel/app/Http/Middleware/HandleInertiaRequests.php` | `/selectoasesores/laravel/app/Http/Middleware/HandleInertiaRequests.php` |
| `laravel/config/selecto.php` | `/selectoasesores/laravel/config/selecto.php` |
| `laravel/resources/views/app.blade.php` solo si lo pide el cambio | — |

Y **edita** (no sobrescribas) `/selectoasesores/laravel/.env`: añade `GOOGLE_TAG_MANAGER_ID=GTM-M5SXRZKL`.
Nunca subas el `.env` del paquete encima del real.

## Si algo falla

| Síntoma | Causa probable |
|---|---|
| No sale el banner | El `.env` del servidor no tiene `GOOGLE_TAG_MANAGER_ID` (o está mal escrito), o no se subió `HandleInertiaRequests.php` |
| Banner sí, pero no llegan conversiones | Falta publicar el contenedor, o la CSP no está actualizada en el servidor (subir `SecurityHeaders.php` y `GoogleAnalytics.php`) |
| Dos páginas vistas por visita | La etiqueta GA4 del contenedor envía su propio `page_view`: desactívalo |
| Google Ads: «Etiqueta sin verificar» | Tarda hasta 24 h; hay que haber aceptado cookies al probar |
