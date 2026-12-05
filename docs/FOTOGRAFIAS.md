# Fotografías de la web

La web usa **diez fotografías corporativas** (despacho, asesoramiento, documentos, trabajo con portátil…). Son de banco libre, no del despacho: sirven para dar una primera impresión profesional, pero **lo ideal es sustituirlas por fotos propias** (tu espacio de trabajo, tú atendiendo, tu equipo) en cuanto las tengas. Una foto real del titular y del lugar de trabajo transmite más confianza que cualquier banco de imágenes.

## Licencia y origen

Proceden de [Unsplash](https://unsplash.com) y se publican bajo la [Licencia de Unsplash](https://unsplash.com/license): uso comercial permitido, sin obligación de atribuir ni de pedir permiso. No se muestra ningún crédito ni enlace en la web (la licencia no lo exige). Ninguna foto muestra a una persona identificable ni se presenta como cliente, equipo o instalaciones de Selecto Asesores: son imágenes **decorativas** (`alt=""`), el mensaje lo da el texto.

Las fotos están descargadas y autoalojadas en `public/images/fotos/`: la web no hace ninguna petición a Unsplash.

| Fichero (`public/images/fotos/`) | Dónde se usa | Qué muestra | Identificador de Unsplash |
|---|---|---|---|
| `asesoramiento-*.webp` | Portada, cabecera | Dos personas revisando un documento sobre la mesa | `photo-1565688534245-05d6b5be184a` |
| `despacho-*.webp` | Portada, «Quiénes somos» | Interior de oficina, pasillo con despachos | `photo-1497366216548-37526070297c` |
| `firma-*.webp` | Portada, bloque de cierre | Manos firmando documentos | `photo-1450101499163-c8848c66ca85` |
| `justicia-*.webp` | Servicios | Estatua de la balanza de la justicia (la foto de la portada de la web anterior; origen 1400 px, el tamaño de 1600 está ampliado) | `photo-1589829545856-d10d557cf95f` |
| `trabajo-*.webp` | Autónomos | Dos personas con portátiles y notas | `photo-1454165804606-c3d57bc86b40` |
| `tienda-*.webp` | Ecommerce | Panel de ventas en un portátil | `photo-1556155092-490a1ba16284` |
| `escritorio-*.webp` | Nosotros | Oficina luminosa con portátil junto a una ventana | `photo-1497215728101-856f4ea42174` |
| `mesa-*.webp` | Contacto | Escritorio con cuaderno, café y portátil | `photo-1497032628192-86f99bcd76bc` |
| `lista-*.webp` | Test de orden fiscal | Mano escribiendo una lista de tareas | `photo-1484480974693-6ca0a78fb36b` |
| `calculo-*.webp` | Calculadora | Móvil con calculadora sobre documentos | `photo-1554224155-8d04cb21cd6c` |

Para ver el original de una foto: `https://unsplash.com/photos/<identificador sin «photo-»>` o `https://images.unsplash.com/<identificador>`.

## Cómo están preparadas

* **Una misma línea fotográfica:** todas llevan la misma gradación (saturación reducida, contraste suave y un 10 % de azul marino de la marca) para que, aunque vengan de fotógrafos distintos, parezcan una sola serie y no choquen con la paleta.
* **WebP** (calidad 72) en dos tamaños, `-900` y `-1600` píxeles de ancho (la portada y `despacho` añaden `-2200`). El navegador elige el que necesita con `srcset`; la suma de todo el conjunto ronda **1 MB** y cada página carga una o dos fotos.
* Formato horizontal 3:2. Las cabeceras la recortan a pantalla completa por la derecha; el punto que debe quedar visible se ajusta con la propiedad `foco` del componente (por ejemplo `foco="38% 74%"`).

## Cómo cambiar una foto

1. Elige una foto horizontal de al menos 1600 px de ancho (mejor 2200 px).
2. Conviértela a WebP y guárdala con el mismo nombre y los mismos anchos, por ejemplo con [Squoosh](https://squoosh.app) o con ImageMagick:

   ```bash
   magick mi-foto.jpg -resize 900x   -quality 72 public/images/fotos/despacho-900.webp
   magick mi-foto.jpg -resize 1600x  -quality 72 public/images/fotos/despacho-1600.webp
   ```

3. Si quieres que case con las demás, aplícale una gradación parecida (menos saturación, algo de azul marino) o deja la foto tal cual si es una foto real del despacho.
4. Recarga con **Ctrl + F5**. No hace falta tocar código ni volver a compilar, salvo que cambies el nombre de la foto.

Para añadir una foto nueva en otra página: guarda `nombre-900.webp` y `nombre-1600.webp` y úsala con `<Foto nombre="nombre" />` (o `foto="nombre"` en `PageHero`, `LandingPage` o `CierreCta`).

## Accesibilidad

Las fotos son decorativas y llevan `alt=""`. Si pones una foto que aporte información (por ejemplo, una foto tuya con el pie «Alejandro Ramírez, asesor fiscal»), pásale la propiedad `alt` con una descripción real.
