# Publicar noticias desde n8n

n8n envía cada noticia a la web con una petición **POST**. La noticia entra como **pendiente** y solo
se publica cuando un asesor la aprueba en *Panel → Noticias*.

## 1. Clave secreta (obligatoria)

Sin clave, el webhook responde `401` y no guarda nada. Tampoco funciona si el servidor no tiene la
clave configurada (así no queda abierto por olvido).

1. Genera una clave: `php -r "echo bin2hex(random_bytes(32));"`
2. Ponla en el `.env` **del servidor**: `N8N_WEBHOOK_TOKEN=la_clave_generada`
   (si usas `php artisan config:cache`, vuelve a ejecutarlo).
3. En el nodo *HTTP Request* de n8n añade la cabecera:
   `Authorization: Bearer la_clave_generada`  (o bien `X-Webhook-Token: la_clave_generada`)

> **Migración.** Hasta ahora el endpoint no pedía ninguna clave. Al desplegar este cambio, el flujo
> actual de n8n dejará de publicar hasta que se complete el paso 3: hazlo antes de subir la web.
> Para rotar la clave: cambia el `.env` y la cabecera de n8n a la vez.

## 2. Dirección

- Recomendada: `POST https://selectoasesores.es/api/webhooks/n8n/noticias`
- También funciona (la de siempre): `POST https://selectoasesores.es/noticias/n8n`

Límite: 60 peticiones por minuto y por IP (`429` si se supera).

## 3. Cuerpo (JSON)

```json
{
  "titulo": "Nueva ayuda para autónomos",
  "resumen": "Resumen breve para la tarjeta.",
  "fuente": "BOE",
  "url": "https://www.boe.es/...",
  "categoria": "FISCAL",
  "imagen": "https://..."
}
```

| Campo | Obligatorio | Notas |
|---|---|---|
| `titulo` | Sí | Máx. 255 caracteres. Genera la dirección interna de la noticia. |
| `resumen` | No | Máx. 3000 caracteres. Texto de la tarjeta. |
| `fuente` | No | Nombre de la fuente (máx. 255). |
| `url` | No | **Solo `http` o `https`.** Enlace «Leer original». |
| `categoria` | No | Máx. 100 caracteres. Por defecto `FISCAL`. |
| `imagen` | No | **Solo `http` o `https`.** Si falta, se usa la imagen por defecto de la web. |

Los campos que no están en la tabla se ignoran.

## 4. Respuestas

| Código | Significado |
|---|---|
| `201` | Noticia creada como pendiente. |
| `200` `duplicate` | Ya existía una noticia con ese título. **No se modifica ni se despublica.** |
| `401` | Falta la clave o es incorrecta. |
| `422` | Datos inválidos; `errors` indica qué campo falla (por ejemplo, una `url` que no es http/https). |
| `429` | Demasiadas peticiones. |
