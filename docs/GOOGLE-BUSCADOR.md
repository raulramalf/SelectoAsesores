# Aparecer bien en Google (icono, nombre y enlaces adicionales)

Qué hace la web por su parte y qué decide Google. Para analítica (visitas) ver [`ANALITICA-GOOGLE.md`](ANALITICA-GOOGLE.md).

## Ya hecho en la web

- **Sitemap y robots**: `https://www.selectoasesores.es/sitemap.xml` (9 páginas públicas) y `/robots.txt` (bloquea `/admin`, `/dashboard`,
  `/profile` y declara el sitemap). Se envió el sitemap en Search Console (propiedad de dominio, verificada por DNS TXT).
- **Título y descripción únicos** por página (`App\Support\Seo`), `canonical` y `noindex` en login, paneles y páginas legales.
- **Nombre del sitio y logo** (JSON-LD de la portada): un `WebSite` («Selecto Asesores», alternativa `selectoasesores.es`) y el
  `ProfessionalService` con `logo` = `/favicon.png`.
- **Icono (favicon)**: monograma «SA» beige sobre azul marino, ocupando el 82 % del cuadrado para que se lea a 16 px y dentro del círculo
  con que Google recorta los iconos. Ficheros en `public/`: `favicon.ico` (16/32/48/64), `favicon.png` (192 × 192, múltiplo de 48 como pide
  Google) y `apple-touch-icon.png` (180 × 180). Pesan 11–18 KB (el icono de la web antigua pesaba 1,4 MB). Un test (`SeoTest`) vigila medidas y
  etiquetas.

## Lo que decide Google (no se puede forzar)

- **El icono en los resultados** se actualiza cuando Google vuelve a leer la portada y el icono: de unos días a **varias semanas**. Si ves un
  círculo vacío o el icono viejo, es la copia antigua. Comprobación: abre `https://www.selectoasesores.es/favicon.ico` y
  `https://www.selectoasesores.es/favicon.png`; deben verse el monograma sobre azul marino y cargar al instante.
- **Enlaces adicionales bajo el resultado (sitelinks)**: los genera Google solo, por búsquedas de la marca («selecto asesores»), y no hay ajuste ni
  etiqueta para pedirlos o elegirlos (Search Console ya no ofrece ninguna herramienta para pedirlos ni para descartarlos). Lo que ayuda:
  - páginas distintas con título y descripción propios (ya está);
  - menú y pie con enlaces normales y de texto claro («Autónomos», «Servicios», «Contacto»…) (ya está);
  - que el sitemap esté enviado y Google haya indexado todas las páginas (Search Console → Indexación);
  - tiempo y visitas: suelen salir cuando el sitio lleva semanas o meses indexado y se busca por su nombre.
- La copia que Google enseña hoy (descripción y enlaces «Protección de Datos» y «Aviso Legal») es de la web antigua; se renueva sola.

## Para acelerar

1. Search Console → «Inspeccionar cualquier URL» → `https://www.selectoasesores.es/` → **Solicitar indexación** (una vez tras subir cambios
   importantes; no hace falta repetirlo cada día).
2. Search Console → Indexación → Páginas: confirmar que las 9 páginas pasan a «Indexada».
3. Comprobar los datos estructurados con la «Prueba de resultados enriquecidos» de Google pegando la dirección de la portada.
