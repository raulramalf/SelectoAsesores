# Actualización según la auditoría web (12/11/2026) y el Aviso legal

Qué se ha hecho en el código, qué queda pendiente de una decisión tuya y qué conviene saber antes de publicar.
Estado: **✔ hecho** · **◐ hecho, pero necesita un dato o una decisión tuya** · **✖ no hecho**.

## 1. Críticos (P0)

| # | Hallazgo de la auditoría | Estado | Qué se ha hecho |
|---|---|---|---|
| 1 | Testimonios inventados | ✔ | Eliminados de portada y «Nosotros» (junto con el widget de Trustpilot, que además rompía la compilación). La confianza se apoya ahora en el proceso en 4 pasos y en el perfil de quien atiende. |
| 2 | Precio tachado de 300 €, ventana emergente y «plazas limitadas» | ✔ | Eliminados (componente y CSS de la ventana emergente incluidos). Existe una **oferta de lanzamiento opcional** apagada por defecto: solo se publica con `SELECTO_OFERTA_ACTIVA=true`, condiciones y fecha de fin vigente, y sin precio tachado ni urgencia. |
| 3 | Teléfono/email contradictorios y redes con enlace «#» | ✔ | Un solo teléfono (684 743 250) y un solo email (info@selectoasesores.es), definidos una vez en `config/selecto.php`. Instagram/LinkedIn no se muestran hasta que haya una URL real. |
| 4 | Aviso legal y privacidad incompletos; «cifrado de extremo a extremo» | ◐ | Aviso legal completo (12 apartados) con los datos del documento. Privacidad reescrita (responsable, finalidades y bases, plazos, destinatarios, derechos, AEPD; respuesta en **un mes**, no «48 horas»). Cookies: solo técnicas. Se han omitido las líneas «solo si aplica» (formación, colegiación, seguro). **La privacidad y las cookies son un borrador a partir de tus datos: que las revise quien firma los textos legales.** |
| 5 | Precios distintos en cada página | ◐ | Tabla única: Autónomos desde **80 €/mes + IVA** (opción recomendada por la auditoría), Empresas desde 200 €/mes + IVA, Particulares desde 30 € IVA incluido. Los de empresas y particulares son los que ya había en la web: **confírmalos**. |
| 6 | Promesas sin respaldo (asesor personal asignado, presencial, consultas ilimitadas, respuesta en 24 h) | ✔ | Eliminadas de la web pública y del área de clientes. |
| 7 | /noticias vacía e imágenes de Unsplash | ✔ | Sin enlaces a Unsplash. La sección solo aparece en el menú y el sitemap si hay noticias aprobadas; si no, la página lleva `noindex`. |
| 8 | Falta perfil de quien da la cara | ◐ | Bloque «Quién te atiende» (nombre, cargo, cómo trabaja) en portada, «Nosotros» y landings. **Falta la foto y la formación**: se activan con `SELECTO_FUNDADOR_FOTO` y `SELECTO_FUNDADOR_FORMACION` (solo si puedes acreditarlas). Mientras tanto se muestran las iniciales. |

## 2. Conversión y SEO (P1)

| Hallazgo | Estado | Detalle |
|---|---|---|
| Nuevo H1 y subtítulo | ✔ | «Entiende tus impuestos y ten tu negocio en orden» + subtítulo de la auditoría. |
| Un único CTA | ✔ | «Cuéntanos tu caso» en cabecera, portada, landings, pie y menú móvil. «Acceder» pasa al menú y al pie. |
| Formulario de reserva corto | ✔ | 4 campos obligatorios (nombre, teléfono o email, motivo, consentimiento); tipo de actividad, fecha y mensaje opcionales. Guarda origen y UTM. Primera capa de privacidad visible. Aviso por email de cada solicitud. |
| Title/description únicos, canonical, Open Graph | ✔ | `app/Support/Seo.php`; verificado en tests (≤60 / ≤155 caracteres y sin repetidos). Pintado en el servidor y repetido en el cliente. |
| sitemap.xml y robots.txt | ✔ | Dinámicos (`SeoController`); el sitemap solo lista páginas indexables. El antiguo `public/robots.txt` estático se ha retirado. |
| Analítica sin cookies y eventos | ◐ | Código listo (`resources/js/analytics.js`): `cta_click`, `phone_click`, `email_click`, `whatsapp_click`, `form_start`, `form_submit`, `diag_*`, `calc_*`… sin datos personales, UTM solo en memoria. **No envía nada hasta que configures `ANALITICA_*`** (Plausible o Umami). |
| Landings /autonomos y /ecommerce | ◐ | Con el texto de la auditoría. Los apartados «qué incluye / no incluye» de ecommerce y el texto del umbral de IVA europeo (10.000 €) están marcados en la auditoría como pendientes de tu confirmación: **revísalos**. No se publica precio en ecommerce. |

## 3. Recursos (P2)

| Recurso | Estado | Detalle |
|---|---|---|
| Test de orden fiscal | ✔ | `/test-orden-fiscal`. Semáforo (rojo 2 / ámbar 1 puntos; 0–2 baja, 3–5 media, ≥6 alta), tres acciones prioritarias, resultado **sin dejar datos** y formulario opcional con casilla de consentimiento propia. Lógica probada con `npm run test:js`. |
| Calculadora de autónomo | ◐ | Hecha y probada con el caso de aceptación de la auditoría (40.000 € de ingresos y 10.000 € de gastos → cuota 427,21 €/mes, IRPF 4.509,51 €, te quedan 1.697 €/mes). **Apagada por defecto en producción** (`SELECTO_CALCULADORA=false`), como pide la auditoría, hasta verificar los parámetros (tabla de abajo). Antes de calcular pregunta si el caso encaja (societario, otros ingresos, módulos, familia a cargo) y avisa de qué no incluye. Rediseñada y con **apartado propio** (ver sección 3 bis). |
| Imágenes propias y ligeras | ✔ | Ilustración propia en SVG, **una distinta en la cabecera de cada página** (ver sección 3 bis), logo reducido de 1,4 MB a 12 KB, favicon, icono y miniatura para redes propios. |
| Fuentes sin Google Fonts | ✔ | Inter e Instrument Serif autoalojadas (`@fontsource`), sin peticiones a terceros. |

## 3 bis. Diseño: una imagen por página y calculadora en su propio apartado

* **Cada página tiene su ilustración**, en lugar de repetir la misma en todas. Están en `public/images/hero-*.svg` (2–5 KB cada una, transparentes, sin fotos de terceros): `hero-autonomos` (los cuatro trimestres), `hero-ecommerce` (bolsa con IVA, comisiones y devoluciones), `hero-servicios` (tres planes), `hero-nosotros` (persona y conversación), `hero-contacto` (sobre, chat y ubicación), `hero-reserva` (calendario y reloj), `hero-test` (semáforo y lista), `hero-calculadora` (calculadora y monedas) y `hero-noticias`. La portada conserva `hero.svg`. Cada página la elige con una clase (`lp-hero--autonomos`, `appointment-hero--contacto`…) definida en `resources/css/landing.css`; para cambiar una ilustración basta con sustituir su SVG por otro con el mismo nombre.
* **Calculadora rediseñada** (`resources/js/Pages/Public/Recursos/Calculadora.vue`): en pantalla ancha, formulario a la izquierda y resultado a la derecha; en el móvil, uno debajo del otro y la pantalla baja sola al resultado. El resultado muestra lo que te queda al mes, un gráfico de reparto (te queda · IRPF · cuota de autónomo), las cifras clave y el tramo de cotización. Los cálculos y los avisos no han cambiado.
* **Apartado propio:** hay un enlace **«Calculadora»** en el menú principal (escritorio y móvil) y una sección **«Herramientas gratuitas»** en la portada con las herramientas activas (el test y la calculadora). La calculadora solo aparece (menú, portada, sitemap) si `SELECTO_CALCULADORA=true`; si está apagada, que es lo habitual en producción, la portada muestra solo el test y no se ve rastro de ella.
* **Cabecera:** con siete enlaces el menú se compacta en portátiles (1220–1599 px) y, por debajo de 1220 px, pasa al menú desplegable para que nada se solape. A partir de 1220 px el menú queda centrado en la página.

### Parámetros de la calculadora pendientes de verificar

Están en `config/calculadora.php`; cada uno lleva su estado.

| Parámetro | Valor usado | Estado |
|---|---|---|
| Tipo de cotización RETA 2026 | 31,5 % | Coincide en dos fuentes. Confirmar en el BOE. |
| Tabla de 15 tramos | ver fichero | Coinciden dos fuentes. Confirmar en el BOE. |
| Tarifa plana | 88,64 €/mes | **Pendiente** (Seguridad Social). |
| Escala estatal del IRPF | ver fichero | Contrastada con un ejemplo resuelto. Confirmar en la AEAT. |
| Escala del IRPF de Andalucía | ver fichero | **Pendiente** (Ley 5/2021). |
| Mínimos personales | 5.550 € / 5.790 € | **Pendiente**. |

## 4. Verificación realizada y sus límites

Hecho en esta actualización:

* Sintaxis de todos los ficheros PHP (`php -l`).
* Cálculo de la calculadora ejecutado fuera del framework, con el caso de aceptación y casos límite.
* `npm run test:js` (10 pruebas) y `vite build` sin errores.
* Todas las páginas públicas renderizadas en un navegador (móvil 375 px y escritorio 1280 px) contra un servidor de pruebas que simula las respuestas de Inertia: sin errores en consola, sin desbordamiento horizontal, flujos del test, la calculadora y la reserva (con errores de validación y éxito), navegación sin recarga con cambio de título y canonical, y contraste de texto (≥ 4,5:1).

**No se ha podido hacer:** ejecutar Laravel y los tests Pest (`php artisan test`). El entorno donde se hizo el trabajo tenía PHP 8.3 y bloqueaba la descarga de paquetes de GitHub, así que no se pudo instalar `vendor/`. Los tests Pest están escritos (`tests/Unit`, `tests/Feature`) pero **no se han ejecutado**: lanza `php artisan test` en tu equipo en cuanto instales, y avísame de cualquier fallo. Tampoco se han ejecutado los scripts `.bat` en un Windows real.

## 5. Cambios técnicos que conviene conocer

* **PHP 8.4 obligatorio.** El `composer.lock` ya exigía paquetes de PHP 8.4; ahora `composer.json` lo declara también.
* `@vitejs/plugin-vue` subido a la v6 (la anterior no es compatible con Vite 7 y `npm install` fallaba).
* Nueva migración `2026_12_03_090000_add_lead_tracking_fields`: fecha de reserva opcional, origen, tipo de actividad, UTM y fecha de consentimiento; `contact_messages.email` pasa a ser opcional. Ejecuta `php artisan migrate`.
* La consulta de analíticas del panel de asesor ya no depende de PostgreSQL (agrupa por mes en PHP).
* Idioma de la aplicación en español (`APP_LOCALE=es`) con mensajes de validación en `lang/es`.
* Las horas de los avisos por email se muestran en hora de Madrid.

## 6. Pendiente o fuera de alcance

* Sin lista de comprobación descargable para ecommerce (la auditoría la menciona; no hay contenido aprobado).
* Sin renderizado en servidor (SSR): el contenido llega por JavaScript, aunque `title`, `description`, `canonical` y Open Graph sí salen en el HTML del servidor.
* No hay pantalla en el panel de asesor para los mensajes del test y de la calculadora (se guardan en `contact_messages` y llegan por email).
* Existían antes de esta actualización y **no se han tocado**: la ruta `/noticias/{slug}` apunta a un método `NewsController::show` que no existe; el endpoint `POST /noticias/n8n` no tiene autenticación; el `docker-compose.yml` lleva credenciales de base de datos fijas.
