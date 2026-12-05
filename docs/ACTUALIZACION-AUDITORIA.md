# Actualización según la auditoría web (12/11/2026) y el Aviso legal

Qué se ha hecho en el código, qué queda pendiente de una decisión tuya y qué conviene saber antes de publicar.
Estado: **✔ hecho** · **◐ hecho, pero necesita un dato o una decisión tuya** · **✖ no hecho**.

## 1. Críticos (P0)

| # | Hallazgo de la auditoría | Estado | Qué se ha hecho |
|---|---|---|---|
| 1 | Testimonios inventados | ✔ | Eliminados de portada y «Nosotros» (junto con el widget de Trustpilot, que además rompía la compilación). La confianza se apoya ahora en el proceso en 4 pasos y en el perfil de quien atiende. |
| 2 | Precio tachado de 300 €, ventana emergente y «plazas limitadas» | ✔ | Eliminados (componente y CSS de la ventana emergente incluidos; en diciembre se recuperó una versión corregida, ver 3 ter). En diciembre se volvió a publicar la oferta como **tarifa especial para nuevos autónomos de 200 € (pago único)**, a petición del titular, sin precio tachado ni urgencia y **sin fecha de fin** (decisión del titular; la auditoría recomendaba ponerla: basta rellenar `SELECTO_OFERTA_HASTA`). |
| 3 | Teléfono/email contradictorios y redes con enlace «#» | ✔ | Un solo teléfono (684 743 250) y un solo email (info@selectoasesores.es), definidos una vez en `config/selecto.php`. Instagram/LinkedIn no se muestran hasta que haya una URL real. |
| 4 | Aviso legal y privacidad incompletos; «cifrado de extremo a extremo» | ◐ | Aviso legal completo (12 apartados) con los datos del documento. Privacidad reescrita (responsable, finalidades y bases, plazos, destinatarios, derechos, AEPD; respuesta en **un mes**, no «48 horas»). Cookies: solo técnicas. Se han omitido las líneas «solo si aplica» (formación, colegiación, seguro). **La privacidad y las cookies son un borrador a partir de tus datos: que las revise quien firma los textos legales.** |
| 5 | Precios distintos en cada página | ◐ | Tabla única: Autónomos desde **80 €/mes + IVA** (opción recomendada por la auditoría), Empresas desde 200 €/mes + IVA, Particulares desde 30 € IVA incluido. Los de empresas y particulares son los que ya había en la web: **confírmalos**. |
| 6 | Promesas sin respaldo (asesor personal asignado, presencial, consultas ilimitadas, respuesta en 24 h) | ✔ | Eliminadas de la web pública y del área de clientes. |
| 7 | /noticias vacía e imágenes de Unsplash | ✔ | Sin enlaces a Unsplash. La sección solo aparece en el menú y el sitemap si hay noticias aprobadas; si no, la página lleva `noindex`. |
| 8 | Falta perfil de quien da la cara | ◐ | Bloque «Quién te atiende» (nombre, cargo, cómo trabaja) en portada, «Nosotros» y landings. Ya lleva la foto de Alejandro y el icono de LinkedIn con su perfil personal (`SELECTO_FUNDADOR_FOTO`, `SELECTO_FUNDADOR_LINKEDIN`). **Falta la formación**: se activa con `SELECTO_FUNDADOR_FORMACION` (solo si puedes acreditarla). Confirma que la foto es real y que Alejandro autoriza publicarla. |

## 2. Conversión y SEO (P1)

| Hallazgo | Estado | Detalle |
|---|---|---|
| Nuevo H1 y subtítulo | ✔ | «Entiende tus impuestos y ten tu negocio en orden» + subtítulo de la auditoría. |
| Un único CTA | ✔ | «Cuéntanos tu caso» en cabecera, portada, landings, pie y menú móvil. «Acceder» pasa al menú y al pie. |
| «Cuéntanos tu caso» (asistente de cinco preguntas) | ✔ | Misma validación que el formulario corto: 4 datos obligatorios (nombre, teléfono o email, motivo, consentimiento); tipo de actividad, fecha y mensaje opcionales. Guarda origen y UTM. Primera capa de privacidad visible. Aviso por email de cada solicitud. |
| Title/description únicos, canonical, Open Graph | ✔ | `app/Support/Seo.php`; verificado en tests (≤60 / ≤155 caracteres y sin repetidos). Pintado en el servidor y repetido en el cliente. |
| sitemap.xml y robots.txt | ✔ | Dinámicos (`SeoController`); el sitemap solo lista páginas indexables. El antiguo `public/robots.txt` estático se ha retirado. |
| Analítica sin cookies y eventos | ◐ | Código listo (`resources/js/analytics.js`): `cta_click`, `phone_click`, `email_click`, `whatsapp_click`, `form_start`, `form_submit`, `diag_*`, `calc_*`… sin datos personales, UTM solo en memoria. **No envía nada hasta que configures `ANALITICA_*`** (Plausible o Umami). Opcional y aparte: Google Analytics 4 con banner de cookies (`GOOGLE_ANALYTICS_ID`, `docs/ANALITICA-GOOGLE.md`). |
| Landings /autonomos y /ecommerce | ◐ | Con el texto de la auditoría. Los apartados «qué incluye / no incluye» de ecommerce y el texto del umbral de IVA europeo (10.000 €) están marcados en la auditoría como pendientes de tu confirmación: **revísalos**. No se publica precio en ecommerce. |

## 3. Recursos (P2)

| Recurso | Estado | Detalle |
|---|---|---|
| Test de orden fiscal | ✔ | `/test-orden-fiscal`. Semáforo (rojo 2 / ámbar 1 puntos; 0–2 baja, 3–5 media, ≥6 alta), tres acciones prioritarias, resultado **sin dejar datos** y formulario opcional con casilla de consentimiento propia. Lógica probada con `npm run test:js`. |
| Calculadora de autónomo | ◐ | Hecha y probada. Revisada el 05/12/2026: se corrigió la escala de Andalucía y se aplica la deducción del 7 % al elegir el tramo (caso de referencia de 40.000 € de ingresos y 10.000 € de gastos → tramo General 6, cuota 401,47 €/mes, IRPF 4.602,16 €, te quedan 1.715,02 €/mes; el cálculo antiguo daba 427,21 € de cuota porque no aplicaba esa deducción). **Publicada en el paquete de Dinahosting** (`SELECTO_CALCULADORA=true`, decisión del titular el 05/12/2026); queda recomendado confirmar en el BOE los puntos marcados en la tabla de abajo. Con `false` se retira. Antes de calcular pregunta si el caso encaja (societario, otros ingresos, módulos, familia a cargo o más de 65 años, residencia fuera de Andalucía) y avisa de qué no incluye. Rediseñada y con **apartado propio** (ver sección 3 bis). |
| Imágenes ligeras y autoalojadas | ✔ | Diez fotografías corporativas en WebP (≈ 1 MB en total, 1–2 por página) con una misma gradación, logo reducido de 1,4 MB a 12 KB, favicon, icono y miniatura para redes propios. **Son fotos de banco libre (Unsplash); conviene cambiarlas por fotos propias** (ver `docs/FOTOGRAFIAS.md`). |
| Fuentes sin Google Fonts | ✔ | Inter e Instrument Serif autoalojadas (`@fontsource`), sin peticiones a terceros. |

## 3 bis. Rediseño visual y estructural (diciembre 2026)

Se ha rehecho la presentación de toda la web pública manteniendo **la identidad: colores (azul marino `#151F2B` y dorado `#e2cbae`), tipografías (Instrument Serif para títulos e Inter para el texto) y logotipo**. No se ha inventado ningún contenido: ni testimonios, ni cifras, ni clientes, ni certificaciones, ni años de experiencia.

**Qué se ha cambiado y por qué**

* **Cabecera sencilla:** logotipo a la izquierda y menú corto (Servicios · Herramientas · Nosotros · Contacto) con dos desplegables (servicios y herramientas), acceso de clientes discreto y un botón **«Cuéntanos tu caso»** siempre visible. Antes había siete enlaces que se amontonaban. Se queda fija al desplazarse y por debajo de 1100 px pasa a un menú móvil a pantalla completa (se cierra con Escape y al navegar).
* **Portada con 8 bloques, cada uno con un propósito:** primera impresión (mensaje, subtítulo con el valor, CTA y tres datos reales: primera consulta gratuita, zona y precio desde) → presentación de la asesoría → servicios con su precio (tomados de `config/selecto.php`) → por qué elegirnos (seis puntos concretos, sin frases vacías) → cómo trabajamos y herramientas gratuitas → confianza (zona, contacto y horario reales; el titular y el NIF solo aparecen en el aviso legal y la política de privacidad) → preguntas frecuentes → cierre con contacto directo. **No hay bloque de testimonios porque no existen.**
* **Una sola pieza visual por página** (`PageHero`): cabecera oscura con fotografía a sangre a la derecha en escritorio y debajo del texto en móvil. Cada página tiene su propia foto (ver `docs/FOTOGRAFIAS.md`); antes eran ilustraciones esquemáticas.
* **Sistema de diseño único** en `resources/css/site.css` (prefijo `sx-`): secciones con ritmo alterno entre **tres tonos de azul marino de la marca** (`#151F2B`, `#1c2d3f` y `#243345`) con el dorado `#e2cbae` como único beige y acento (**no hay fondos claros ni blanco puro**), espaciado generoso, jerarquía tipográfica clara, botones y enlaces coherentes, campos de formulario sobre azul profundo y esquinas casi rectas en lugar de tarjetas redondeadas con degradados. Se ha retirado la animación decorativa.
* **Aplicado a todas las páginas:** servicios, nosotros, autónomos, ecommerce, contacto, reserva, test de orden fiscal, calculadora, noticias y los tres textos legales.
* **Paleta azul y beige original:** se han retirado los tonos marfil y arena de una versión intermedia. Los fondos son los azules de la marca (marino, tarjeta y elevado) y el beige es siempre el dorado original `#e2cbae`. Todos los textos cumplen contraste ≥ 4,5:1. Los tonos están en las variables del principio de `resources/css/site.css` (`--sx-navy`, `--sx-card`, `--sx-mid`, `--sx-gold`).
* **«Cuéntanos tu caso» es un asistente de cinco preguntas, no un formulario de contacto** (`Components/Public/CasoGuiado.vue`): motivo → situación → qué quieres resolver (varias opciones) → canal y franja de contacto → nombre, teléfono o email y consentimiento, con un resumen editable. Casi todo se responde con un clic y los pasos 2 a 4 se pueden saltar. Envía a la misma ruta y con los mismos campos que antes (las respuestas libres viajan resumidas en el mensaje), por lo que el backend no cambia. Se usa en `/reserva` y al final de `/autonomos` y `/ecommerce`. **El contacto directo (teléfono, email, formulario de consulta) vive en su propia página, `/contacto`.**
* **Desplegables propios** (`Components/Desplegable.vue`) en lugar del `<select>` nativo, cuyo menú no se puede estilizar: accesibles con teclado (flechas, Inicio/Fin, Intro, Escape, escribir la primera letra), se pintan sobre el resto de la página sin que los recorten modales ni tablas, y se abren hacia arriba si abajo no caben. Aplicados en la reserva de clientes y en los paneles del asesor (citas y documentos).
* **Calendario propio** (`Components/Calendario.vue`) en lugar del calendario nativo del navegador: semana de lunes a domingo, meses en español, días no disponibles tachados (fechas pasadas y fines de semana, porque la asesoría atiende de lunes a viernes) y manejo completo con teclado. Se usa en el asistente «Cuéntanos tu caso», en la reserva de clientes y en las citas del asesor. El valor sigue siendo AAAA-MM-DD, así que el backend no cambia.
* **Financiación pública (subvención):** el pie de todas las páginas muestra los tres logotipos oficiales del cartel de la ayuda (Cofinanciado por la Unión Europea; Ministerio de Trabajo y Economía Social · Fondos Europeos; Junta de Andalucía, Consejería de Empleo, Empresa y Trabajo Autónomo) y el texto literal del cartel: «Subvención para el fomento del trabajo autónomo en Andalucía. Línea 2: Inicio de actividad económica o profesional. Medida B): Dirigida a hombres trabajadores autónomos menores de 30 años.». El enlace «Más información» lleva al apartado **08 · Financiación pública** de la Política de privacidad (`/politica-de-privacidad#subvencion`), que explica de dónde viene la ayuda (se movió desde «Nosotros» a petición del titular; el pie sigue mostrándola en todas las páginas). Los logotipos están en `public/images/financiacion/` (sin modificar, sobre fondo blanco) y la publicidad se apaga con `SELECTO_SUBVENCION=false`. **No se ha añadido ningún dato que no esté en el cartel** (importe, número de expediente, convocatoria o fechas): si las bases de la ayuda piden mostrarlos, hay que añadirlos.
* **Ficha de datos** (zona, teléfono, email y horario) rediseñada: etiqueta encima del valor, en dos columnas en escritorio y una en móvil.
* **Menú «Servicios» corregido:** una regla global de ancho máximo estrechaba el panel del desplegable; ahora tiene su ancho propio.
* **Calculadora** con apartado propio (menú «Herramientas» y portada) y diseño de dos paneles; solo aparece si `SELECTO_CALCULADORA=true`.
* **Pie completo:** marca, servicios, empresa, contacto, horario, aviso legal, privacidad y cookies. Los datos del titular (nombre, NIF y domicilio) solo figuran en el aviso legal y en la política de privacidad, donde la ley los exige.
* **Código limpio:** se eliminó el CSS antiguo de la parte pública (`landing.css`, `home.css`, `about.css`, `public-news.css` y las ilustraciones `hero-*.svg`) y se depuraron `layout.css`, `pages.css` y `dashboard.css` (los paneles de clientes y asesor no cambian).

**Rendimiento y accesibilidad:** fotos WebP con `srcset` y carga diferida (solo la imagen principal es prioritaria), fuentes autoalojadas, sin librerías de animación; enlaces con foco visible, `aria-current` en el menú, etiquetas en todos los campos, textos de enlace descriptivos y `prefers-reduced-motion` respetado.

### Parámetros de la calculadora: revisión del 05/12/2026

Están en `config/calculadora.php`; cada uno lleva su estado y su fuente. Desde el entorno de desarrollo no se pudo abrir el BOE ni la sede de la AEAT, así que las cifras se contrastaron con varias fuentes públicas y con las páginas de la AEAT que aparecen en búsqueda. **Confirmar en el BOE** significa que falta ver la cifra en el texto oficial.

| Parámetro | Valor usado | Estado |
|---|---|---|
| Tipo de cotización RETA 2026 | 31,5 % (28,30 + 1,30 + 0,90 + 0,10 + 0,90 de MEI) | Verificado en varias fuentes. Confirmar en el BOE (Orden PJC/297/2026, de 31/03/2026). |
| Tabla de 15 tramos y bases | ver fichero | Verificado: la orden mantiene las bases de 2025 y solo sube a 5.101,20 € la base máxima de los dos últimos tramos. Confirmar en el BOE. |
| Deducción del 7 % para elegir el tramo | 7 % (autónomo persona física) | **Corregido**: antes no se aplicaba. Art. 308 LGSS. Confirmar en el BOE. |
| Tarifa plana | 88,64 €/mes (80 € + MEI) | Verificado en varias fuentes. Falta verla en la sede de la Seguridad Social. |
| Escala estatal del IRPF | 12.450 / 20.200 / 35.200 / 60.000 / 300.000 € | Verificada. |
| Escala del IRPF de Andalucía | 13.000 / 21.100 / 35.200 / 60.000 € | **Corregido**: el 18,5 % llega hasta 60.000 € (antes 50.000 €). |
| Mínimos personales | 5.550 € / 5.790 € | Verificado en la AEAT. |

**Pendiente de seguir:**

* **Rebaja del IRPF de Andalucía:** la Junta tiene en trámite (presupuestos de 2027, con efectos desde el 1/1/2026) bajar 0,25 puntos los cuatro primeros tipos (9,25 / 11,75 / 14,75 / 18,25 %). No consta aprobada; cuando se publique en el BOJA hay que cambiar los tipos del fichero.
* **Reducciones del IRPF para autónomos:** el Real Decreto-ley 43/2026 (BOE del 25/11/2026) toca los gastos de difícil justificación y está pendiente de convalidación. La calculadora no aplica estas reducciones ni la de inicio de actividad, por lo que tiende a **sobrestimar** el IRPF; así lo dice la propia página.
* **Cada enero:** se publica una nueva orden de cotización y cambian los parámetros. La calculadora muestra el ejercicio en su cabecera: revisa el fichero entero antes de que acabe diciembre.

## 3 ter. Ventana emergente de la portada (diciembre 2026)

Se ha recuperado la ventana emergente de la portada (`resources/js/Components/Public/PopupInicio.vue`) **corrigiendo** lo que la auditoría de noviembre señalaba:

| Antes | Ahora |
|---|---|
| Precio tachado de 300 € y «200 € único» | Sin precio tachado. Anuncia la **tarifa especial para nuevos autónomos: 200 € + IVA · pago único**, vigente hasta nuevo aviso (o hasta la fecha que pongas) y «Para nuevas altas, sin permanencia» (sale de `config/selecto.php`). Si apagas la oferta, muestra «Desde 80 € al mes + IVA». |
| «Plazas limitadas» | Quitado: no hay urgencia inventada. |
| «Asesor personal asignado» | Quitado (promesa sin respaldo). Solo lista lo que ya publica la página de Servicios para autónomos. |
| Saltaba a los 0,8 s y siempre (borraba el aviso de «ya visto» en cada carga) | **En cuanto el visitante hace scroll** (basta con bajar unos píxeles; no hay temporizador), **una vez por sesión** (se da por vista al cerrarla, no al abrirla, así que si se recarga sin cerrarla vuelve a salir); no salta si el visitante está escribiendo en un formulario ni a los clientes con sesión iniciada. El equipo (admin/asesor) sí la ve, para poder revisarla. |
| Sin accesibilidad (sin rol, sin foco, sin Esc) | `role="dialog"` + `aria-modal`, foco dentro, Tab atrapado, Esc, X y «Ahora no» cierran, el foco vuelve a donde estaba; botones de 44 px; sin animación con «reducir movimiento». |
| Imagen de Unsplash cargada desde fuera, estilos en línea | Fotografía propia de la web y CSS en `site.css` (compatible con la CSP). |
| Botón «Reclamar mi plaza» | «Cuéntanos tu caso», el CTA único de toda la web (se mide como `cta_click` con posición `popup`). |

Guarda en `sessionStorage` solo la marca «ya se vio» (se borra al cerrar la pestaña; no es una cookie y no se envía a ningún sitio). Para revisarla sin hacer scroll ni borrar nada, abre **`/?popup=1`**: sale a los 0,3 s aunque ya se hubiera visto. Lo que hay que bajar se cambia en `UMBRAL_PX`. Pruebas: `tests/e2e/teclado.spec.js` y `accesibilidad.spec.js`.

## 3 quater. Redes, foto de Alejandro y seguro de responsabilidad civil (diciembre 2026)

| Qué | Cómo queda |
|---|---|
| **Redes** | Los enlaces de texto «LinkedIn» / «Instagram» se han sustituido por **iconos** (círculo de 40 px, nombre accesible «LinkedIn de Selecto Asesores (se abre en una pestaña nueva)») en el pie y en Contacto. LinkedIn → página de empresa; Instagram → `https://www.instagram.com/selectoasesores/` (se ha quitado el parámetro `lqvp=…` de seguimiento). `SELECTO_LINKEDIN` / `SELECTO_INSTAGRAM` (`off` oculta, una URL cambia). |
| **Alejandro** | Donde aparece (el bloque «Quiénes somos» de la portada y el perfil «Quién te atiende» de portada, Nosotros y landings) lleva su **foto** (WebP de 288 px y 8 KB, `public/images/alejandro-ramirez-288.webp`, recorte centrado en la cara) y, **junto a su nombre**, un **icono de LinkedIn** que abre su perfil personal para contactar. En los datos estructurados (JSON-LD) figura como fundador con su foto y su `sameAs`. **Confirma que la foto es real y que Alejandro autoriza publicarla (derecho a la propia imagen / RGPD).** |
| **PAE** | **Retirado hasta estar acreditado.** El pie llegó a mostrar los logotipos de la Red PAE y del Ministerio de Industria, pero no se pueden usar sin estar dado de alta como Punto de Atención al Emprendedor (sería publicidad engañosa). Se han eliminado el código, el fichero del logotipo y la variable `SELECTO_PAE`. Cuando te den de alta, se vuelve a poner en minutos: el logotipo que facilitaste sigue en el historial de git (`git show dd045797:public/images/financiacion/pae.png`) y basta con volver a pedirlo. |
| **Financiación pública** | El bloque (texto literal del cartel + logotipos) vive ahora en la **Política de privacidad, apartado 08**, y se ha quitado de «Nosotros». El pie de todas las páginas conserva los logotipos y su enlace «Más información» a ese apartado. |
| **Seguro de RC** | Nota de **texto** bajo el aviso de la subvención, con el mismo estilo (frase en negrita y detalle), **sin enlace** porque no hay nada más que contar: «**Seguro de responsabilidad civil profesional.** Aseguradora: … Cobertura territorial: …». Primero fue un recuadro con escudo y no convencía: parecía un botón y no informaba. El escudo es ahora un detalle pequeño junto al texto. Además, el Aviso legal («Dispone de seguro de responsabilidad civil profesional…») y «Nosotros». **Falta la aseguradora y la cobertura territorial**, que la normativa de servicios pide indicar (ver L-16 de `AUDITORIA-LEGAL.md`): se añaden solas al rellenar `SELECTO_SEGURO_ASEGURADORA` y `SELECTO_SEGURO_COBERTURA`, sin inventarlas. Nunca el número de póliza ni la prima. `SELECTO_SEGURO=false` lo oculta. |

**Cabecera de Servicios:** la foto de la tableta con gráficos se ha sustituido por la **balanza de la justicia** de la web anterior (recuperada del historial de git, `public/images/inicio/hero.webp`, y preparada con la misma gradación que el resto: `justicia-900.webp` y `justicia-1600.webp`).

## 4. Verificación realizada y sus límites

Hecho en esta actualización:

* Sintaxis de todos los ficheros PHP (`php -l`).
* Cálculo de la calculadora ejecutado fuera del framework, con el caso de aceptación y casos límite.
* `npm run test:js` (10 pruebas) y `vite build` sin errores.
* Todas las páginas públicas renderizadas en un navegador (móvil 375–390 px, tableta 768 y 1024 px y escritorio 1280–1440 px) contra un servidor de pruebas que simula las respuestas de Inertia: sin errores en consola, sin desbordamiento horizontal, flujos del test, la calculadora y la reserva (con errores de validación y éxito), navegación sin recarga con cambio de título y canonical, y contraste de texto (≥ 4,5:1), y el comportamiento del menú (desplegables con ratón y teclado, menú móvil, Escape, `aria-current`). Revisión visual página por página en móvil, tableta y escritorio.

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
