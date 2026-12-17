# Google Analytics 4 (con banner de cookies)

La web puede medir visitas con **Google Analytics 4**. Está apagado por defecto: sin ID no se carga nada de Google, no hay
banner y la política de cookies sigue diciendo «solo técnicas». Para encenderlo basta con **una línea del `.env`**:

```
GOOGLE_ANALYTICS_ID=G-XXXXXXXXXX
```

El ID de medición **no es un secreto** (cualquiera lo ve en el código de la página). Si lo dejas vacío o con un formato
inválido, la web se comporta como si Google Analytics no existiera.

> ¿Prefieres no tener banner? La alternativa es una analítica sin cookies (Plausible o Umami): ver `ANALITICA_*` en el README.
> Ambas se pueden tener a la vez; el banner solo afecta a Google.

## Qué hace la web cuando hay ID

| Momento | Qué pasa |
|---|---|
| Primera visita | Aparece el banner (abajo, no tapa la página). **No se descarga ni un byte de Google.** |
| «Rechazar» | Se recuerda 12 meses. No se carga Google. Equivale a no tenerlo. |
| «Aceptar» | Se recuerda 12 meses, se descarga `gtag.js` y se empieza a medir. |
| Pie de página → «Configurar cookies» | Reabre el banner. Cambiar a «Rechazar» **detiene la medición y borra las cookies `_ga…`**. |
| Pasados 12 meses | Se vuelve a preguntar. |

Más detalles de comportamiento:

- «Aceptar» y «Rechazar» son **idénticos** (tamaño, color, nivel): la guía de cookies de la AEPD exige que rechazar sea tan fácil como aceptar.
- Solo se miden las **páginas públicas**. El panel de administración, el área de clientes y el login nunca envían nada a Google.
- Sin publicidad: están denegados `ad_storage`, `ad_user_data` y `ad_personalization`, y apagadas las señales de Google y la personalización de anuncios.
- Las visitas se envían una a una (la web navega sin recargar), solo con la ruta, las UTM de campaña y, si llegas desde un anuncio de Google, el identificador del clic (`gclid`, `gbraid` o `wbraid`): ningún otro parámetro de la dirección. Para anunciarse en Google, ver [`GOOGLE-ADS.md`](GOOGLE-ADS.md).
- Se envían los mismos eventos que ya existían (`cta_click`, `phone_click`, `email_click`, `whatsapp_click`, `form_start`, `form_submit`,
  `diag_start`, `diag_complete`, `calc_start`, `calc_result`, `lead_submit_resource`) con una lista blanca de propiedades
  (`resources/js/analytics.js`). **Nunca** nombre, email, teléfono ni importes.
- La CSP (cabeceras de seguridad) se amplía sola con los orígenes de Google **solo si hay ID**: `*.googletagmanager.com` en `script-src` y
  `*.google-analytics.com`, `*.analytics.google.com`, `*.googletagmanager.com` en `connect-src`.
- La **política de cookies** y la de **privacidad** añaden solas la parte de Google (cookies `_ga` y `_ga_<ID>`, base legal = consentimiento,
  transferencia a Estados Unidos). Revisa esos textos con quien firma los textos legales.

## 1. Crear la propiedad en Google

1. Entra en <https://analytics.google.com> con la cuenta de Google del negocio.
2. **Administrar** → **Crear** → **Cuenta** y después **Propiedad**. País: España. Zona horaria: Madrid. Moneda: euro.
3. **Flujos de datos** → **Web** → URL `https://www.selectoasesores.es` y nombre «Web».
4. Copia el **ID de medición** (empieza por `G-`).
5. Al crear la cuenta acepta los **términos de tratamiento de datos** (son el contrato de encargado del tratamiento con Google).

## 2. Ajustes recomendados en el panel de Google

Los nombres exactos pueden cambiar; búscalos en **Administrar**.

- **Medición mejorada** (en el flujo de datos, rueda de ajustes):
  - **Desactiva «Cambios de página basados en eventos del historial del navegador»**: la web ya envía cada visita a mano y, con esta opción,
    verías las visitas duplicadas.
  - Desactiva también «Interacciones de formulario»: ya enviamos `form_start` y `form_submit` propios.
- **Recogida de datos**: deja desactivados «Señales de Google» y la personalización de anuncios.
- **Retención de datos**: en «Retención de datos de eventos» elige **14 meses** (por defecto son 2).
- **Uso compartido de datos**: desactiva lo que no necesites (productos de Google, asistencia técnica, especialistas de cuenta).
- **Eventos clave**: marca como evento clave los que sean conversiones (por ejemplo `form_submit`, `lead_submit_resource`, `calc_result`,
  `diag_complete`, `whatsapp_click`, `phone_click`, `email_click`).
- **Search Console**: en **Vinculaciones de productos** puedes vincular tu propiedad de Search Console.

## 3. Activarlo en el servidor (Dinahosting)

1. Genera y sube la web nueva como siempre (`npm run empaquetar:dinahosting:postgres`, o la variante que uses). Esta función cambia el
   código compilado (`www/build`) y varios ficheros de `laravel/`: sigue la sección «Actualizar la web más adelante» de la guía.
2. En FileZilla abre `/selectoasesores/laravel/.env` (clic derecho → **Ver/Editar**) y añade o rellena:
   ```
   GOOGLE_ANALYTICS_ID=G-XXXXXXXXXX
   ```
3. Guarda. No hace falta tocar nada más (no hay que borrar cachés: la web no usa `config:cache`).

## 4. Comprobar que funciona

1. Abre la web en una ventana de incógnito. Debe salir el banner, y en el panel de red del navegador (F12 → Red) **no debe haber
   ninguna petición a `googletagmanager.com`** hasta que pulses «Aceptar».
2. Pulsa **Aceptar**. Ahora sí aparecen peticiones a `googletagmanager.com` y `google-analytics.com`, y en Aplicación → Cookies
   se crean `_ga` y `_ga_<ID>`.
3. En Google Analytics → **Informes** → **Tiempo real**: debe aparecer tu visita en menos de un minuto.
4. Pulsa «Configurar cookies» (pie de página) → **Rechazar**: las cookies `_ga…` desaparecen.
5. Prueba en el móvil: el banner no debe tapar los botones de la página ni el aviso de la portada.

## Si algo no sale

| Síntoma | Causa y solución |
|---|---|
| No aparece el banner | `GOOGLE_ANALYTICS_ID` vacío, mal escrito (debe ser `G-` + letras/números) o no has subido el `www/build` nuevo. Si no lo ves claro, usa el diagnóstico de la sección siguiente. |
| Banner sí, pero Google no recibe visitas tras aceptar | Consola del navegador: si dice `Refused to load the script … Content Security Policy`, falta subir `app/Http/Middleware/SecurityHeaders.php` y `app/Support/GoogleAnalytics.php`. |
| Visitas duplicadas en Google | Desactiva «Cambios de página basados en eventos del historial» (apartado 2). |
| El banner reaparece en cada visita | Navegación privada o almacenamiento bloqueado: es lo esperado, no se puede recordar la elección. |
| Quiero quitar Google Analytics | Vacía `GOOGLE_ANALYTICS_ID` en el `.env`. Desaparecen banner, carga de Google y los textos de Google en las políticas. |

## Si el banner no sale: diagnóstico en el servidor

Cuando el `.env` «parece bien» y aun así la web no enseña el banner (en el código fuente de la página aparece
`"google_analytics":null`), el fichero `scripts/dinahosting/diagnostico-analitica.php` cuenta qué lee el servidor de verdad:

1. Súbelo por FTP a `/selectoasesores/www/` (la carpeta donde está `index.php`).
2. Ábrelo en el navegador: `https://www.selectoasesores.es/diagnostico-analitica.php`.
3. Copia el texto completo que sale (no contiene secretos: el ID va recortado) y envíalo a quien te ayude.
4. Se **borra solo** al terminar (también si la aplicación se para al arrancar). Si al final dice que no ha podido, bórralo desde FileZilla.

Informa de: si el propio servidor define `GOOGLE_ANALYTICS_ID` (tapa al `.env`), cada línea de esa variable en el `.env` (comentada,
vacía, repetida, con formato incorrecto como `UA-…`, `GTM-…`, comillas o espacios, o con el script entero pegado), si los cuatro ficheros
PHP de esta versión están en su sitio, si existe `bootstrap/cache/config.php` (que ignoraría el `.env`), el estado de OPcache (que vacía en
el momento) y el valor que ve Laravel al arrancar. Si la línea no aparece, enseña cuándo se guardó el `.env` por última vez, los
*nombres* (nunca los valores) de sus últimas variables, si hay una línea parecida (nombre mal escrito o pegada detrás de otra sin salto de
línea) y si otro fichero `.env*` cercano contiene la variable (señal de que se editó el equivocado).
Finalmente mira la carpeta `build` que hay junto al script (la parte visual): si trae el código y los estilos del banner, el nombre del
fichero principal (`app-XXXX.js`, que debe coincidir con el del código fuente de la página) y si está completa o mezcla versiones. Acaba con una **conclusión** de una frase. No escribe nada en la web ni en la base de datos.
