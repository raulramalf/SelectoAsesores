# Auditoría legal, fiscal y de buenas prácticas · Selecto Asesores

**Alcance.** Revisión del sitio web (código de la rama `claude/bold-bardeen-t0a0dc`, textos legales y flujos de datos)
frente a RGPD/LOPDGDD, LSSI-CE, normativa de consumidores, aspectos fiscales y patrones habituales de buen diseño web.
Titular: **Alejandro Ramírez Alfaro**, empresario individual (autónomo), nombre comercial Selecto Asesores.

**Cómo leer este informe.** Cada hallazgo indica su gravedad (**Alto**, **Medio**, **Bajo**), la norma, la evidencia en el
código y qué hay que hacer. «Corregido» significa que ya está resuelto en esta rama. «Decisión tuya» significa que no
puedo resolverlo sin un dato o una elección del titular.

**Límites (importante).** Es una revisión técnica contra el código, no un dictamen jurídico: antes de publicar los textos
conviene que los revise un abogado o un delegado de protección de datos. No he podido ver contratos con proveedores, la
resolución de la subvención, el documento original «Aviso legal», ni los modelos de hoja de encargo del titular. Donde una
cifra o un plazo legal no he podido contrastarlo con la fuente oficial, lo digo (**«verificar»**).

---

## 1. Resumen

| Área | Estado | Comentario |
|---|---|---|
| Identificación del titular (art. 10 LSSI-CE) | 🟠 | Falta el domicilio completo (L-01). NIF con letra de control válida. |
| Protección de datos en la web (formularios, bases, derechos) | 🟢 | Bien resuelto; registro público cerrado (L-05); mejoras de texto (L-08) y de evidencia (L-09). |
| Conservación de datos | 🟢 corregido | La política prometía borrar a los 12 meses y no había ningún proceso (L-03). |
| Cookies y almacenamiento | 🟢 | Solo cookies técnicas: no hace falta banner. Una nota menor (L-12). |
| Datos que el titular trata como profesional (clientes, nóminas) | 🟠 | Encargo de tratamiento y blanqueo de capitales (L-02, L-04): se resuelven fuera de la web. |
| Consumidores y precios | 🟠 | IVA de la oferta ya corregido; quedan «especial» sin fecha, desistimiento y hojas de reclamaciones (L-06, L-07). |
| Fiscal / facturación | 🟡 | Fecha de Verifactu y coherencia del IVA (L-11). |
| Patrones de diseño y prácticas comerciales | 🟢 | Sin patrones oscuros ni afirmaciones indemostrables. |
| Seguridad técnica | 🟢 | Ver `docs/AUDITORIA-SEGURIDAD.md`. |

Recuento: **4 altos** (1 corregido), **7 medios** (1 corregido y 1 parcialmente), **4 bajos / informativos**.

---

## 2. Hallazgos

### Altos

**L-01 · Domicilio incompleto en el Aviso legal y la Política de privacidad** · *Decisión tuya*
- **Norma:** art. 10.1.a LSSI-CE exige indicar «su domicilio o, en su defecto, la dirección de uno de sus establecimientos
  permanentes en España». El art. 13 RGPD exige la identidad y los datos de contacto del responsable.
- **Evidencia:** `config/selecto.php` → `titular.domicilio = 'Sevilla, España'`. Una ciudad no es un domicilio.
- **Qué hacer:** indica la dirección completa (calle, número, código postal, localidad, provincia). Debe ser tu domicilio
  fiscal o la dirección de tu establecimiento. Si no quieres publicar tu vivienda, la solución legítima es tener una
  dirección profesional que sea realmente tu domicilio fiscal (oficina, centro de negocios o coworking con domicilio
  fiscal) y darla de alta en Hacienda; no sirve inventar una dirección distinta de la que figura en el censo.
- **Dónde cambiarlo:** una sola línea, `config/selecto.php` → `titular.domicilio`. Sale solo en las páginas legales.

**L-02 · Posible condición de «sujeto obligado» en prevención del blanqueo de capitales** · *Decisión tuya (con tu gestor o colegio)*
- **Norma:** Ley 10/2010, art. 2.1.m: los asesores fiscales y contables externos son sujetos obligados (la lista oficial
  del SEPBLAC incluye «auditores de cuentas, contables externos o asesores fiscales»). Incluye identificar formalmente al
  cliente, análisis de riesgo, conservación de documentación y formación. **Verificar** el alcance exacto para un
  autónomo en la norma consolidada y el plazo de conservación (entiendo que es de 10 años, art. 25: no lo he podido
  contrastar aquí).
- **Evidencia:** la Política de privacidad (apartado 3) solo menciona 4 años fiscales y 6 mercantiles, y la tabla de bases
  jurídicas no recoge esta obligación legal.
- **Qué hacer:** confirmar si aplica a tu actividad. Si aplica: manual interno de prevención y evaluación de riesgo, ficha
  de identificación de clientes, y añadir a la política la base legal (art. 6.1.c RGPD) y el plazo de conservación
  correcto. Texto propuesto en el anexo A.

**L-03 · La política prometía un plazo de conservación que nada cumplía** · **Corregido**
- **Norma:** art. 5.1.e RGPD (limitación del plazo de conservación); además, lo que la política promete debe cumplirse.
- **Evidencia:** la política dice «como máximo doce meses desde el último contacto»; `routes/console.php` no tenía ninguna
  tarea y los mensajes y reservas se quedaban para siempre.
- **Corrección:** comando `php artisan solicitudes:purgar` (por defecto solo cuenta; `--borrar` elimina), programado cada
  mes. Borra mensajes de contacto, test y calculadora, y reservas de invitados con más de 12 meses. **Nunca** toca
  cuentas, documentos ni citas de clientes. Tests en `PurgarSolicitudesTest`. Falta una cosa de tu lado: el borrado
  automático necesita la tarea programada del hosting; si no la activas, ejecútalo a mano una vez al mes (está explicado en
  `docs/DESPLIEGUE-DINAHOSTING.md`).

**L-04 · Eres «encargado del tratamiento» de los datos de tus clientes, y la web solo te presenta como responsable** · *Se resuelve fuera de la web*
- **Norma:** art. 28 RGPD. Cuando llevas nóminas, contabilidad o laboral de un cliente, tratas datos de sus empleados y
  clientes **por cuenta del cliente**: tú eres encargado y el cliente es responsable. Hace falta un contrato (o cláusulas)
  de encargo de tratamiento.
- **Evidencia:** la política describe «Contratación y prestación del servicio» con el titular como responsable. Es correcto
  para los datos del propio cliente, pero no cubre los de terceros que el cliente te entrega.
- **Qué hacer:** incluye en la hoja de encargo las cláusulas del art. 28 (objeto, duración, tipo de datos, medidas de
  seguridad, subencargados, devolución o destrucción al terminar). Comprueba también que tienes firmado el contrato de
  encargo con tus proveedores (alojamiento y correo: Dinahosting; la política afirma que existe, así que debe ser cierto).
  La AEPD ofrece modelos gratuitos en su herramienta *Facilita RGPD*.

### Medios

**L-05 · Registro público abierto, sin información de privacidad y sin verificar el correo** · **Corregido**
- **Norma:** art. 13 RGPD (información en el momento de recoger los datos) y art. 11 LOPDGDD (primera capa).
- **Evidencia (antes):** `routes/auth.php` publicaba `GET/POST /register`; la página pedía nombre, correo y contraseña sin
  ningún texto de privacidad ni verificación del correo.
- **Corrección:** el registro público **ya no existe** (`/register` da 404; se eliminaron la ruta, el controlador, la
  página y el limitador). Las cuentas de cliente solo las crea el asesor o el administrador desde el panel
  (Admin → Clientes), con la misma política de contraseña que el resto del sitio (10 caracteres, letras y números) y
  siempre con el rol de cliente. La pantalla de acceso lo explica: «¿Aún no eres cliente? Solicita una cita: tu asesor te
  dará de alta». Tests en `AltaClientesTest`.

**L-06 · La tarifa especial de 200 € no decía si llevaba IVA, y «especial» sin precio de referencia** · **IVA corregido; el resto, decisión tuya**
- **Norma:** los arts. 20 y 60 TRLGDCU exigen que el precio al consumidor sea el final, con impuestos; a un autónomo
  (profesional, no consumidor) se le puede mostrar sin IVA pero **debe decirse**. El art. 5 de la Ley 3/1991 (competencia
  desleal) sanciona las ofertas que induzcan a error.
- **Corregido:** el popup muestra ahora «**200 € + IVA, pago único**» (y, si algún día es mensual, «+ IVA, al mes»). El importe
  es siempre sin IVA; el IVA (21 %) se añade en la factura.
- **Sigue pendiente (decisión tuya):** la oferta no tiene fecha («hasta nuevo aviso»), y un precio «especial» permanente
  puede entenderse como engañoso. O le pones una fecha de fin (`SELECTO_OFERTA_HASTA`) o la llamas «precio de alta» en
  vez de «tarifa especial». «Sin permanencia» debe constar igual en la hoja de encargo.

**L-07 · Contratación con particulares (consumidores): faltan las informaciones de consumo** · *Se resuelve en hoja de encargo y web*
- **Norma:** TRLGDCU (arts. 97 y 102 y ss.): contratos a distancia con consumidores exigen informar, antes de contratar, del
  derecho de desistimiento de 14 días y de cómo ejercerlo (y, si se empieza el servicio dentro del plazo, de la solicitud
  expresa y del pago proporcional). En Andalucía, quien presta servicios a consumidores debe tener hojas de quejas y
  reclamaciones y el cartel informativo (Decreto 82/2022, que sustituye al 72/2008: **verificar** en el BOJA si te alcanza
  siendo un servicio sin local abierto al público).
- **Evidencia:** el Aviso legal (apartado 11) dice con acierto que no estás adherido a ningún sistema de resolución
  alternativa y **no incluye** el enlace a la plataforma europea ODR (correcto: el Reglamento 2024/3228 la suprimió el
  20/07/2025). Pero ni el Aviso legal ni Servicios mencionan el desistimiento. La web sí ofrece precios a particulares («desde
  30 €, IVA incluido»).
- **Qué hacer:** si vas a contratar con particulares, añade unas «Condiciones de contratación» (precio, duración, baja,
  desistimiento, reclamaciones). Si tu actividad es solo con autónomos y empresas, déjalo y retira la tarifa de particulares
  de la web para evitar que entre la normativa de consumo.

**L-08 · La Política de privacidad omite varios tratamientos reales** · *Texto propuesto en el anexo B*
- **Norma:** art. 13 RGPD (información completa).
- **Evidencia:** la política no menciona (1) las direcciones IP y datos técnicos que se guardan: la tabla `sessions` guarda
  IP y navegador de cada visita y el hosting guarda registros de acceso; (2) el canal de WhatsApp (enlace flotante a
  `wa.me`, el tratamiento pasa a Meta si el usuario lo usa); (3) los datos de la cuenta del área de clientes y el segundo
  factor; (4) el origen de los datos de terceros que te entreguen tus clientes; (5) que no tratas datos de menores ni
  hay decisiones automatizadas; (6) que no has designado delegado de protección de datos.
- **Qué hacer:** añadir esas filas/párrafos. No lo he cambiado sin tu visto bueno porque son textos legales «aprobados por
  el titular».

**L-09 · No queda constancia de qué versión del texto aceptó cada persona** · *Corrección pequeña pendiente*
- **Norma:** art. 7.1 RGPD (poder demostrar el consentimiento).
- **Evidencia:** solo se guarda `consent_at` (fecha y hora). Si cambias la política, no puedes probar cuál aceptó cada
  persona. (Ya constaba como «decisión tuya» en la auditoría de seguridad.)
- **Qué hacer:** guardar también la fecha de la versión vigente (`legal_actualizado`) junto al consentimiento. Es una columna
  más y un campo en cada formulario; puedo hacerlo cuando lo apruebes.

**L-10 · Publicidad de la subvención: comprobar el texto y los logotipos exactos** · *Decisión tuya*
- **Norma:** obligaciones de publicidad de las ayudas cofinanciadas (resolución de concesión y Reglamento (UE) 2021/1060).
- **Evidencia:** el pie de todas las páginas y el apartado 08 de la Política de privacidad muestran tres logotipos oficiales («Cofinanciado por la Unión Europea», Ministerio de
  Trabajo y Economía Social, Junta de Andalucía). Es correcto que estén y que no estén alterados.
- **Qué hacer:** comprobar en la resolución de concesión que el lema, el programa y el lugar de exhibición son los que
  exige, y guardar la resolución. No he podido ver ese documento.

**L-11 · Fiscal: facturación electrónica y coherencia del IVA** · *Informativo + decisión tuya*
- **Facturación (Verifactu):** el Real Decreto-ley 15/2025 retrasó la obligación de usar un software de facturación
  conforme (Real Decreto 1007/2023) a **1 de julio de 2027** para autónomos y a 1 de enero de 2027 para sociedades. Queda
  menos de un año: conviene elegir software ya. **Verificar** que la convalidación parlamentaria del decreto no cambió las
  fechas.
- **IVA:** coherencia entre web, hoja de encargo y factura (autónomos y empresas «+ IVA», particulares «IVA incluido»; ver
  L-06). El Aviso legal (apartado 5) ya lo dice bien.
- **Retenciones:** si facturas a otros profesionales o empresas, comprueba con tu gestor si procede retención de IRPF en tus
  facturas según tu epígrafe del IAE. No es algo que se vea en la web, pero afecta a los precios que publicas.

### Bajos / informativos

**L-12 · «Almacenamiento» del popup** · *Bajo*
`sessionStorage.sx_popup_visto` recuerda solo que ya cerraste el aviso, en esa pestaña, y se borra al cerrarla. El art. 22.2
LSSI-CE cubre cualquier almacenamiento en el dispositivo, no solo las cookies; este caso es una preferencia de la propia
interfaz y el riesgo es mínimo. Para ser transparente, basta una línea en la Política de cookies.

**L-13 · Noticias con imágenes de terceros** · *Bajo (hoy no aplica)*
`Public/News.vue` pinta `noticia.image` que viene de n8n. Si la URL es de otro sitio, el navegador del visitante contacta con
ese servidor (le envía su IP) sin que la política lo diga. Hoy `/noticias` está en `noindex` y vacío. Antes de activarlo,
alojar las imágenes en el propio servidor o no mostrarlas.

**L-14 · Analítica web (apagada hasta que se configure)** · *Informativo*
No se carga ninguna analítica por defecto. Si activas Plausible o Umami, la guía de la AEPD de enero de 2024 sobre medición
de audiencia pide, para quedar exento de consentimiento: informar, contrato de encargo (art. 28 RGPD) con el proveedor y que
no reutilice los datos. Además hay que añadir el dominio a la configuración CSP (`script_extra`) y actualizar la política (el
texto condicional ya está preparado). Con Google Analytics hace falta banner de consentimiento: **ya está implementado** y se
enciende con `GOOGLE_ANALYTICS_ID` (Google solo se carga tras «Aceptar», «Rechazar» pesa lo mismo, la decisión se recuerda 12 meses,
y las políticas de cookies y de privacidad se ajustan solas). Guía: [`ANALITICA-GOOGLE.md`](ANALITICA-GOOGLE.md).

**L-15 · Accesibilidad** · *Informativo*
La Ley 11/2023 (que traspone la Directiva europea de accesibilidad, aplicable desde el 28/06/2025) afecta a servicios de
comercio electrónico. Una web informativa con formulario de contacto es previsiblemente ajena y hay una exención para
microempresas de servicios (**verificar** umbrales en el BOE). En cualquier caso la web pasa las pruebas automáticas
axe-core (WCAG 2.2 AA) en 41 vistas y las de teclado (ver `docs/QA.md`). Esas pruebas detectan solo parte de los problemas:
queda pendiente una revisión con lector de pantalla (NVDA, VoiceOver). Una «Declaración de accesibilidad» es opcional.

**L-16 · Seguro de responsabilidad civil (y, más adelante, distintivo «Red PAE»): cómo publicarlos** · *Decisión y datos tuyos*
- **Seguro:** la Ley 17/2009 (libre acceso a las actividades de servicios) trata el seguro en su art. 21 (cuándo puede
  exigirse) y, en su art. 22, exige al prestador informar de él: según el extracto consultado (letra i del apartado 1), la
  **entidad aseguradora y la cobertura geográfica** cuando el seguro o la garantía sea exigible. **Verificar** la redacción
  vigente en el BOE: no he podido abrirla. Para un asesor fiscal no colegiado no hay norma estatal que imponga el seguro
  (fuente secundaria: blog de un proveedor), así que anunciarlo es voluntario; pero si se anuncia, lo prudente es hacerlo
  **completo y comprobable**: aseguradora y cobertura territorial, sin número de póliza ni prima.
- **Cómo se publica (decisión de diseño):** como **texto** y en el sitio donde se busca: los datos del prestador (Aviso
  legal, apartado «Seguro»), una mención en «Nosotros» y una nota breve en el pie (sin enlace: ya contiene los mismos datos). Un recuadro
  o sello gráfico no informa (no dice con quién ni dónde cubre) y puede inducir a error si la póliza caduca.
- **Qué falta:** nombre de la aseguradora y cobertura territorial (`SELECTO_SEGURO_ASEGURADORA`, `SELECTO_SEGURO_COBERTURA`).
  Mientras no estén, la web solo dice que existe un seguro: asegúrate de que la póliza está **vigente** y cubre la actividad.
- **Red PAE (retirado hasta estar acreditado):** las asesorías acreditadas (p. ej. Legálitas, Declarando) lo anuncian con
  una **frase** («Somos Punto de Atención al Emprendimiento (PAE)», «acreditado por el Ministerio de Industria y Turismo»)
  y/o el distintivo «Red PAE» junto al contenido de alta de autónomos; no he encontrado una norma pública con reglas de uso
  del logotipo. Cuando estés acreditado (paeelectronico.es), pregunta a la Red PAE si el uso del logotipo tiene
  condiciones y retíralo si pierdes la condición.

---

## 3. Conformidades verificadas

- **Titular (art. 10 LSSI-CE):** nombre, forma jurídica, nombre comercial, NIF, correo, teléfono y actividad. La letra de
  control del NIF (47265771**N**) es **correcta** según el algoritmo oficial (solo comprueba el formato, no que esté dado
  de alta). Falta solo el domicilio completo (L-01).
- **Aviso legal:** 12 apartados (condiciones, naturaleza informativa, precios, propiedad intelectual, enlaces,
  responsabilidad, modificaciones, reclamaciones, ley y jurisdicción con la salvedad del consumidor). Sin enlace ODR, que es
  lo correcto desde julio de 2025. Ya **no muestra `localhost`**: el dominio sale de `config/selecto.php`.
- **Política de privacidad:** bases jurídicas por tratamiento (arts. 6.1.a, b y c), plazos, derechos, plazo de un mes,
  reclamación ante la AEPD, medidas de seguridad, aviso de brechas.
- **Formularios (contacto, reserva, test, calculadora):** casilla de aceptación **no premarcada**, enlace a la política,
  **primera capa** de información (art. 11 LOPDGDD), campos mínimos con asterisco, consentimiento separado para el test y la
  calculadora, fecha del consentimiento guardada, filtro antispam sin captcha de terceros, límite por IP.
- **Cookies:** solo `XSRF-TOKEN` y la de sesión, técnicas y exentas (art. 22.2 LSSI-CE); la política las describe con su
  duración real; sin banner (correcto); fuentes, imágenes y scripts autoalojados y CSP que bloquea terceros.
- **Seguridad:** HTTPS y HSTS, CSP, cabeceras, documentos de clientes en disco privado con descarga autorizada, 2FA,
  límites de intentos, webhook de n8n protegido.
- **Patrones de diseño y prácticas comerciales:** el popup se cierra con una «X», con «Ahora no», con Esc o pulsando fuera,
  no salta mientras escribes, sale una vez por sesión y no tiene cuenta atrás, ni escasez falsa, ni precio tachado. No hay
  testimonios, reseñas, cifras de ahorro, «garantizado», «100 %» ni «líder»: lo comprobé buscando esos términos en todas las
  páginas. Los resultados del test y de la calculadora llevan su aviso de que son orientativos.

---

## 4. Documentos y gestiones fuera de la web

Lo que un auditor te pediría ver en una inspección y que la web no puede darte:

1. **Registro de actividades de tratamiento** (art. 30 RGPD): una tabla con cada tratamiento, finalidad, plazo y medidas. La
   AEPD tiene una plantilla.
2. **Contratos de encargo del tratamiento**: con tus proveedores (alojamiento, correo) y con tus clientes (L-04).
3. **Hoja de encargo profesional** y condiciones generales, con precio, IVA, duración, baja y desistimiento (L-06, L-07).
4. **Protocolo de brechas de seguridad**: notificar a la AEPD en 72 horas (art. 33 RGPD). Una página con pasos y contactos.
5. **Procedimiento de derechos** (acceso, supresión…): quién responde, en un mes (art. 12 RGPD).
6. **Prevención del blanqueo**, si aplica (L-02): manual, análisis de riesgo, formación y archivo.
7. **Copias de seguridad cifradas** de la base de datos y de `storage/app/private` (documentos de clientes) y pruebas de
   restauración.
8. **Software de facturación** conforme y alta del epígrafe correcto del IAE (L-11).
9. **Copia de la resolución de la subvención** y comprobación de la publicidad (L-10).

---

## 5. Orden recomendado

| # | Qué | Quién | Esfuerzo |
|---|---|---|---|
| 1 | Domicilio completo (L-01) | Tú: dato → yo: una línea | 5 min |
| 2 | ~~«+ IVA» en la oferta~~ (hecho) · fecha de fin o «precio de alta» (L-06) | Tú: decisión → yo | 5 min |
| 3 | ~~Cerrar el registro público (L-05)~~ | hecho | — |
| 4 | Ampliar la política de privacidad (L-08, anexo B) | Yo, con tu visto bueno | 30 min |
| 5 | Confirmar blanqueo de capitales y encargo del tratamiento (L-02, L-04) | Tú, con gestor/colegio | variable |
| 6 | Versión del texto en el consentimiento (L-09) | Yo | 30 min |
| 7 | Tarea programada en el hosting para el borrado (L-03) | Tú (panel de Dinahosting) | 10 min |

---

## Anexo A · Texto propuesto si eres sujeto obligado (L-02)

> **Obligaciones legales** · Datos de identificación del cliente y documentación de la relación profesional · Cumplir la
> normativa de prevención del blanqueo de capitales y de la financiación del terrorismo (Ley 10/2010) · Obligación legal
> (art. 6.1.c RGPD). Esta documentación se conserva durante el plazo que fija esa ley (**verificar**: 10 años).

## Anexo B · Texto propuesto para completar la Política de privacidad (L-08)

> **Datos técnicos.** Al visitar la web, nuestro servidor y el del proveedor de alojamiento registran tu dirección IP, el tipo
> de navegador y la fecha y hora de la visita, para que la web funcione y para proteger su seguridad. Base: interés
> legítimo (art. 6.1.f RGPD). Se conservan solo el tiempo que dura la sesión o el registro de seguridad.
>
> **WhatsApp.** Si nos escribes por WhatsApp, el servicio lo presta WhatsApp Ireland / Meta con su propia política de
> privacidad. Solo usamos el contenido de la conversación para atender tu consulta. Si prefieres no usarlo, escríbenos por
> correo o llámanos.
>
> **Área de clientes.** Si tienes cuenta, tratamos tu nombre, correo, contraseña (cifrada), la verificación en dos pasos y los
> documentos que subes, para prestarte el servicio (art. 6.1.b RGPD).
>
> **Datos de terceros.** Si nos entregas datos de otras personas (por ejemplo, empleados), nos comprometes a que puedes
> hacerlo; los trataremos por tu cuenta, conforme al contrato de encargo de tratamiento.
>
> **Menores y decisiones automatizadas.** No dirigimos nuestros servicios a menores de 14 años. No tomamos decisiones
> automatizadas con efectos jurídicos sobre ti; los resultados del test y de la calculadora son orientativos.
>
> **Delegado de protección de datos.** No hemos designado un delegado porque no estamos obligados a ello; puedes dirigirte al
> responsable en `info@selectoasesores.es`.

---

## Fuentes consultadas

- Reglamento (UE) 2024/3228, que deroga la plataforma europea de resolución de litigios en línea con efecto desde el
  20/07/2025: <https://eur-lex.europa.eu/eli/reg/2024/3228> y nota del Ministerio de Consumo
  (<https://portal-cec.consumo.gob.es/es/comunicacion/noticias/2025/la-plataforma-europea-para-la-resolucion-de-litigios-en-linea-dejara-de>).
- AEPD, *Guía sobre el uso de cookies para herramientas de medición de audiencia* (enero 2024):
  <https://www.aepd.es/guias/orientaciones-analitica-web-aapp.pdf>.
- SEPBLAC, listado de sujetos obligados de la Ley 10/2010:
  <https://www.sepblac.es/wp-content/uploads/2024/10/sujetos_obligados_ley_10_2010.pdf> y texto consolidado en el BOE
  (BOE-A-2010-6737).
- Junta de Andalucía, hojas de quejas y reclamaciones (Decreto 82/2022, que sustituye al Decreto 72/2008).
- Ley 17/2009, de 23 de noviembre, sobre el libre acceso a las actividades de servicios y su ejercicio (BOE-A-2009-18731),
  arts. 21 y 22: extracto consultado a través de un buscador (no he podido abrir el BOE; **verificar el texto consolidado**).
- Declarando, Legálitas e Infoautónomos (webs de asesorías acreditadas como PAE): solo extractos del buscador; no se han
  podido abrir las páginas desde el entorno de desarrollo.
- Ley 11/2023, de 8 de mayo, de accesibilidad de productos y servicios (BOE-A-2023-11022).
- Real Decreto-ley 15/2025: aplazamiento de Verifactu (noticias jurídicas del 4/12/2025).
