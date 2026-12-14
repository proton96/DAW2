# Práctica 02 · Diseño de una API REST: Biblioteca Digital

- **Asignatura:** Desarrollo Web en Entorno Servidor
- **Alumno:** Jose Carlos

---

## Idea general de la API

Esta API sirve para gestionar una biblioteca digital a través de internet. Permite consultar, añadir, modificar y borrar **autores**, **libros** y **préstamos**.

Para que todo sea claro y ordenado, seguimos unas reglas sencillas:

- Todas las direcciones empiezan por `/api` y usan nombres en plural y minúsculas: `/api/autores`, `/api/libros` y `/api/prestamos`.
- Todos los datos se envían y se reciben en formato **JSON**.
- Las fechas se escriben siempre con el formato `AAAA-MM-DD` (por ejemplo, `2026-12-14`).

---

## 1. Modelos JSON (Recursos)

En la biblioteca hay tres elementos principales que están conectados entre sí:

- Un **autor** puede escribir varios **libros**.
- Un **libro** puede prestarse muchas veces, generando distintos **préstamos**.

Para que sea más cómodo trabajar con los datos, cada recurso incluye su propio identificador (`id`), los números que lo conectan con otros recursos (`autor_id`, `libro_id`) y un pequeño resumen con el nombre o título para no tener que hacer una segunda consulta solo para saber de quién o de qué libro se trata.

### 1.1. Autor

Guarda los datos básicos de un escritor y la lista de los libros suyos que hay en la biblioteca.

```json
{
  "id": 12,
  "nombre": "Gabriel",
  "apellidos": "García Márquez",
  "nacionalidad": "Colombiana",
  "fecha_nacimiento": "1927-03-06",
  "biografia": "Escritor y periodista colombiano, ganador del Premio Nobel de Literatura en 1982.",
  "libros": [
    {
      "id": 101,
      "titulo": "Cien años de soledad",
      "anio_publicacion": 1967,
      "disponible": true
    },
    {
      "id": 108,
      "titulo": "El amor en los tiempos del cólera",
      "anio_publicacion": 1985,
      "disponible": false
    }
  ]
}
```

### 1.2. Libro

Guarda la información principal de cada libro, cuántas copias tiene la biblioteca, si está disponible para prestar y a qué autor pertenece.

```json
{
  "id": 101,
  "isbn": "978-84-376-0494-7",
  "titulo": "Cien años de soledad",
  "anio_publicacion": 1967,
  "editorial": "Cátedra",
  "genero": "Novela",
  "paginas": 496,
  "ejemplares_totales": 4,
  "ejemplares_disponibles": 2,
  "disponible": true,
  "autor_id": 12,
  "autor": {
    "id": 12,
    "nombre_completo": "Gabriel García Márquez"
  }
}
```

### 1.3. Préstamo

Registra cuándo se presta un libro, a qué persona, hasta qué fecha lo tiene y si ya lo ha devuelto. El campo `estado` puede ser `"activo"`, `"devuelto"` o `"retrasado"`. Mientras el libro no se devuelva, `fecha_devolucion_real` queda en `null`.

```json
{
  "id": 501,
  "estado": "activo",
  "fecha_prestamo": "2026-12-01",
  "fecha_devolucion_prevista": "2026-12-15",
  "fecha_devolucion_real": null,
  "notas": "Entregado en el mostrador principal.",
  "libro_id": 101,
  "libro": {
    "id": 101,
    "titulo": "Cien años de soledad",
    "isbn": "978-84-376-0494-7"
  },
  "socio": {
    "id": 45,
    "nombre": "Laura Martínez Gómez",
    "email": "laura.martinez@ejemplo.es"
  }
}
```

---

## 2. Tabla de endpoints

Aquí se recogen todas las direcciones disponibles para ver listas, consultar un elemento concreto, crear nuevos registros, modificarlos y borrarlos.

### 2.1. Autores

| Método | Ruta | Qué hace | Códigos HTTP |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/autores` | Devuelve la lista de autores (se puede filtrar por nombre o nacionalidad y ver por páginas). | `200`, `400` |
| `GET` | `/api/autores/{id}` | Muestra los datos de un autor concreto y sus libros. | `200`, `404` |
| `GET` | `/api/autores/{id}/libros` | Devuelve todos los libros escritos por ese autor. | `200`, `404` |
| `POST` | `/api/autores` | Añade un autor nuevo. | `201`, `400`, `422` |
| `PUT` | `/api/autores/{id}` | Cambia todos los datos de un autor existente. | `200`, `400`, `404`, `422` |
| `PATCH` | `/api/autores/{id}` | Cambia solo algunos datos del autor (por ejemplo, su biografía). | `200`, `400`, `404`, `422` |
| `DELETE` | `/api/autores/{id}` | Borra un autor. Si todavía tiene libros en el catálogo, no deja borrarlo. | `204`, `404`, `409` |

### 2.2. Libros

| Método | Ruta | Qué hace | Códigos HTTP |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/libros` | Lista y busca libros por título, autor, disponibilidad o año, y los divide en páginas. | `200`, `400` |
| `GET` | `/api/libros/{id}` | Muestra la ficha completa de un libro concreto. | `200`, `404` |
| `GET` | `/api/libros/{id}/prestamos` | Muestra el historial de préstamos de ese libro. | `200`, `404` |
| `POST` | `/api/libros` | Añade un libro nuevo al catálogo. | `201`, `400`, `409`, `422` |
| `PUT` | `/api/libros/{id}` | Sustituye todos los datos de un libro existente. | `200`, `400`, `404`, `409`, `422` |
| `PATCH` | `/api/libros/{id}` | Modifica solo algunos campos del libro (por ejemplo, añadir más copias). | `200`, `400`, `404`, `422` |
| `DELETE` | `/api/libros/{id}` | Borra un libro del catálogo si no tiene préstamos activos en ese momento. | `204`, `404`, `409` |

### 2.3. Préstamos

| Método | Ruta | Qué hace | Códigos HTTP |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/prestamos` | Lista los préstamos. Se puede filtrar por estado, libro o socio, y dividir en páginas. | `200`, `400` |
| `GET` | `/api/prestamos/{id}` | Muestra los datos completos de un préstamo concreto. | `200`, `404` |
| `POST` | `/api/prestamos` | Crea un préstamo nuevo y resta una copia disponible del libro. | `201`, `400`, `404`, `409`, `422` |
| `PUT` | `/api/prestamos/{id}` | Sustituye todos los datos de un préstamo. | `200`, `400`, `404`, `422` |
| `PATCH` | `/api/prestamos/{id}` | Cambia solo algunos campos (muy útil para marcar que el libro ya se ha devuelto). | `200`, `400`, `404`, `409`, `422` |
| `DELETE` | `/api/prestamos/{id}` | Elimina un préstamo. Si seguía activo, vuelve a sumar esa copia como disponible. | `204`, `404`, `409` |

> **Diferencia entre `PUT` y `PATCH`:** usamos `PUT` cuando queremos enviar otra vez todos los datos del registro para sobrescribirlo entero, y `PATCH` cuando solo queremos tocar uno o dos campos concretos, como apuntar la fecha de devolución de un libro.

---

## 3. Parámetros de ruta vs. consulta, filtros y paginación

### 3.1. ¿En qué se diferencian los parámetros de ruta y los de consulta?

Cuando hacemos una petición a una dirección web, podemos pasar información de dos maneras distintas según lo que necesitemos:

| Aspecto | Parámetros de ruta | Parámetros de consulta |
| :--- | :--- | :--- |
| **Dónde van** | Dentro de la propia dirección, separados por `/`. Ejemplo: `/api/libros/101` | Al final de la dirección, después de `?`, separados por `&`. Ejemplo: `/api/libros?anio=1967&disponible=true` |
| **Para qué sirven** | Para señalar **qué elemento exacto** queremos ver, editar o borrar (o ver cosas relacionadas con él). | Para **buscar, filtrar, ordenar o paginar** dentro de una lista. |
| **¿Son obligatorios?** | **Sí.** Si los quitas, estás llamando a otra dirección distinta. | **No.** Son opcionales; si no los pones, la API devuelve la lista normal por defecto. |
| **Qué pasa si algo falla** | Si ese identificador no existe, devuelve error `404` (no encontrado). | Si escribes mal un valor (por ejemplo `anio=hola`), devuelve error `400`. Si está bien escrito pero no hay resultados, devuelve `200` con una lista vacía `[]`. |
| **Ejemplos** | `/api/autores/12`<br>`/api/autores/12/libros`<br>`/api/prestamos/501` | `/api/libros?titulo=soledad`<br>`/api/libros?autor=garcia&disponible=true`<br>`/api/libros?page=2&limit=10` |

**Resumen rápido:** si el dato sirve para señalar *a un libro o autor en concreto*, va en la **ruta** (`/api/libros/101`). Si sirve para *filtrar u ordenar una lista*, va en la **consulta** (`/api/libros?titulo=soledad&disponible=true`). También se pueden juntar los dos en la misma petición, por ejemplo: `/api/autores/12/libros?disponible=true&page=1&limit=5`.

### 3.2. Filtros de búsqueda y paginación en `/api/libros`

Los filtros se pueden usar por separado o combinar todos juntos en la misma búsqueda:

| Parámetro | Qué acepta | Cómo funciona | Ejemplo |
| :--- | :--- | :--- | :--- |
| `titulo` | Texto | Busca libros cuyo título contenga esa palabra (sin importar mayúsculas o minúsculas). | `?titulo=soledad` |
| `autor` | Texto | Busca libros por el nombre o los apellidos de su autor. | `?autor=garcia` |
| `autor_id` | Número | Filtra directamente por el `id` exacto del autor. | `?autor_id=12` |
| `disponible` | `true` o `false` | Muestra solo los libros que tienen copias libres (`true`) o los que están agotados (`false`). | `?disponible=true` |
| `anio` | Número (4 cifras) | Filtra los libros publicados en ese año exacto. También admite `anio_desde` y `anio_hasta` para buscar entre dos años. | `?anio=1967` |
| `page` | Número | Indica qué página de resultados queremos ver. Si no se pone, empieza en la página `1`. | `?page=2` |
| `limit` | Número | Indica cuántos libros salen en cada página. Por defecto son `20` (y como máximo `100`). | `?limit=10` |
| `sort` | Texto | Ordena la lista por un campo y dirección (`asc` o `desc`). | `?sort=anio_publicacion:desc` |

### 3.3. Códigos HTTP utilizados

| Código | Significado sencillo | Cuándo lo devuelve esta API |
| :--- | :--- | :--- |
| `200 OK` | Todo ha ido bien | Al consultar listas, ver un elemento o guardar una modificación. |
| `201 Created` | Creado correctamente | Al añadir un autor, libro o préstamo nuevo. Incluye la cabecera `Location` con la dirección del nuevo registro. |
| `204 No Content` | Borrado correctamente | Al eliminar un registro. No devuelve ningún contenido en el cuerpo. |
| `400 Bad Request` | Petición mal escrita | Cuando el JSON está roto o algún filtro lleva un valor sin sentido (como `anio=abc`). |
| `404 Not Found` | No existe | Cuando se pide un `id` que no está guardado en la biblioteca (por ejemplo, `/api/libros/9999`). |
| `409 Conflict` | No se puede por una regla de la biblioteca | Cuando se intenta prestar un libro sin copias libres, repetir un ISBN que ya existe o borrar un autor que aún tiene libros. |
| `422 Unprocessable Entity` | Faltan datos o no son válidos | Cuando el JSON está bien escrito pero faltan campos obligatorios o hay valores imposibles (como un año futuro). |
| `500 Internal Server Error` | Fallo del servidor | Cuando ocurre un problema interno inesperado en el servidor o la base de datos. |

---

## 4. Ejemplos de peticiones y respuestas

### 4.1. Respuestas correctas

#### Ejemplo 1 · Buscar libros filtrando por título, autor, disponibilidad, año y paginación

**Petición:**
```http
GET /api/libros?titulo=soledad&autor=garcia&disponible=true&anio=1967&page=1&limit=10 HTTP/1.1
Host: api.bibliotecadigital.es
Accept: application/json
```

**Respuesta (`200 OK`):**
```http
HTTP/1.1 200 OK
Content-Type: application/json; charset=utf-8
```
```json
{
  "resultados": [
    {
      "id": 101,
      "isbn": "978-84-376-0494-7",
      "titulo": "Cien años de soledad",
      "anio_publicacion": 1967,
      "editorial": "Cátedra",
      "ejemplares_totales": 4,
      "ejemplares_disponibles": 2,
      "disponible": true,
      "autor_id": 12,
      "autor": {
        "id": 12,
        "nombre_completo": "Gabriel García Márquez"
      }
    }
  ],
  "paginacion": {
    "pagina_actual": 1,
    "por_pagina": 10,
    "total_resultados": 1,
    "total_paginas": 1
  }
}
```

#### Ejemplo 2 · Ver los libros de un autor concreto usando un parámetro de ruta

**Petición:**
```http
GET /api/autores/12/libros?page=1&limit=20 HTTP/1.1
Host: api.bibliotecadigital.es
Accept: application/json
```

**Respuesta (`200 OK`):**
```http
HTTP/1.1 200 OK
Content-Type: application/json; charset=utf-8
```
```json
{
  "autor": {
    "id": 12,
    "nombre_completo": "Gabriel García Márquez"
  },
  "resultados": [
    {
      "id": 101,
      "titulo": "Cien años de soledad",
      "anio_publicacion": 1967,
      "disponible": true
    },
    {
      "id": 108,
      "titulo": "El amor en los tiempos del cólera",
      "anio_publicacion": 1985,
      "disponible": false
    }
  ],
  "paginacion": {
    "pagina_actual": 1,
    "por_pagina": 20,
    "total_resultados": 2,
    "total_paginas": 1
  }
}
```

#### Ejemplo 3 · Añadir un libro nuevo

**Petición:**
```http
POST /api/libros HTTP/1.1
Host: api.bibliotecadigital.es
Content-Type: application/json
Accept: application/json
```
```json
{
  "isbn": "978-84-204-1214-6",
  "titulo": "La sombra del viento",
  "anio_publicacion": 2001,
  "editorial": "Planeta",
  "genero": "Misterio",
  "paginas": 576,
  "ejemplares_totales": 3,
  "autor_id": 18
}
```

**Respuesta (`201 Created`):**
```http
HTTP/1.1 201 Created
Content-Type: application/json; charset=utf-8
Location: /api/libros/115
```
```json
{
  "id": 115,
  "isbn": "978-84-204-1214-6",
  "titulo": "La sombra del viento",
  "anio_publicacion": 2001,
  "editorial": "Planeta",
  "genero": "Misterio",
  "paginas": 576,
  "ejemplares_totales": 3,
  "ejemplares_disponibles": 3,
  "disponible": true,
  "autor_id": 18,
  "autor": {
    "id": 18,
    "nombre_completo": "Carlos Ruiz Zafón"
  }
}
```

#### Ejemplo 4 · Registrar un préstamo nuevo

**Petición:**
```http
POST /api/prestamos HTTP/1.1
Host: api.bibliotecadigital.es
Content-Type: application/json
Accept: application/json
```
```json
{
  "libro_id": 101,
  "socio_id": 45,
  "fecha_devolucion_prevista": "2026-12-28",
  "notas": "Recogido en la planta baja."
}
```

**Respuesta (`201 Created`):**
```http
HTTP/1.1 201 Created
Content-Type: application/json; charset=utf-8
Location: /api/prestamos/512
```
```json
{
  "id": 512,
  "estado": "activo",
  "fecha_prestamo": "2026-12-14",
  "fecha_devolucion_prevista": "2026-12-28",
  "fecha_devolucion_real": null,
  "notas": "Recogido en la planta baja.",
  "libro_id": 101,
  "libro": {
    "id": 101,
    "titulo": "Cien años de soledad",
    "isbn": "978-84-376-0494-7"
  },
  "socio": {
    "id": 45,
    "nombre": "Laura Martínez Gómez",
    "email": "laura.martinez@ejemplo.es"
  }
}
```

#### Ejemplo 5 · Marcar un préstamo como devuelto (`PATCH`)

**Petición:**
```http
PATCH /api/prestamos/501 HTTP/1.1
Host: api.bibliotecadigital.es
Content-Type: application/json
Accept: application/json
```
```json
{
  "estado": "devuelto",
  "fecha_devolucion_real": "2026-12-14",
  "notas": "Devuelto a tiempo y en buen estado."
}
```

**Respuesta (`200 OK`):**
```http
HTTP/1.1 200 OK
Content-Type: application/json; charset=utf-8
```
```json
{
  "id": 501,
  "estado": "devuelto",
  "fecha_prestamo": "2026-12-01",
  "fecha_devolucion_prevista": "2026-12-15",
  "fecha_devolucion_real": "2026-12-14",
  "notas": "Devuelto a tiempo y en buen estado.",
  "libro_id": 101,
  "libro": {
    "id": 101,
    "titulo": "Cien años de soledad",
    "isbn": "978-84-376-0494-7"
  },
  "socio": {
    "id": 45,
    "nombre": "Laura Martínez Gómez",
    "email": "laura.martinez@ejemplo.es"
  }
}
```

#### Ejemplo 6 · Borrar un libro (`DELETE`)

**Petición:**
```http
DELETE /api/libros/115 HTTP/1.1
Host: api.bibliotecadigital.es
Accept: application/json
```

**Respuesta (`204 No Content`):**
```http
HTTP/1.1 204 No Content
```
*(No devuelve ningún JSON porque el libro ya se ha borrado).*

---

### 4.2. Respuestas de error

Cuando algo sale mal, la API siempre responde con un JSON claro que indica el código, un mensaje explicando qué ha pasado y, si hace falta, qué campos concretos tienen el problema.

#### Ejemplo 7 · `400 Bad Request` (filtros mal escritos)

**Petición:**
```http
GET /api/libros?anio=hola&disponible=si&limit=-5 HTTP/1.1
Host: api.bibliotecadigital.es
Accept: application/json
```

**Respuesta (`400 Bad Request`):**
```http
HTTP/1.1 400 Bad Request
Content-Type: application/json; charset=utf-8
```
```json
{
  "status": 400,
  "error": "Petición incorrecta",
  "mensaje": "Hay filtros de búsqueda que no tienen un formato válido.",
  "detalles": [
    {
      "campo": "anio",
      "motivo": "Debe ser un año de 4 cifras, por ejemplo 1967."
    },
    {
      "campo": "disponible",
      "motivo": "Solo puede valer 'true' o 'false'."
    },
    {
      "campo": "limit",
      "motivo": "Debe ser un número entre 1 y 100."
    }
  ]
}
```

#### Ejemplo 8 · `404 Not Found` (el libro no existe)

**Petición:**
```http
GET /api/libros/9999 HTTP/1.1
Host: api.bibliotecadigital.es
Accept: application/json
```

**Respuesta (`404 Not Found`):**
```http
HTTP/1.1 404 Not Found
Content-Type: application/json; charset=utf-8
```
```json
{
  "status": 404,
  "error": "No encontrado",
  "mensaje": "No existe ningún libro con el id 9999."
}
```

#### Ejemplo 9 · `409 Conflict` (intentar prestar un libro sin copias disponibles)

**Petición:**
```http
POST /api/prestamos HTTP/1.1
Host: api.bibliotecadigital.es
Content-Type: application/json
```
```json
{
  "libro_id": 108,
  "socio_id": 45,
  "fecha_devolucion_prevista": "2026-12-28"
}
```

**Respuesta (`409 Conflict`):**
```http
HTTP/1.1 409 Conflict
Content-Type: application/json; charset=utf-8
```
```json
{
  "status": 409,
  "error": "Conflicto",
  "mensaje": "No se puede hacer el préstamo porque ahora mismo no quedan copias disponibles del libro 108."
}
```

#### Ejemplo 10 · `422 Unprocessable Entity` (datos incompletos o imposibles al crear un libro)

**Petición:**
```http
POST /api/libros HTTP/1.1
Host: api.bibliotecadigital.es
Content-Type: application/json
```
```json
{
  "isbn": "12345",
  "titulo": "Libro de prueba",
  "anio_publicacion": 2099,
  "ejemplares_totales": 2
}
```

**Respuesta (`422 Unprocessable Entity`):**
```http
HTTP/1.1 422 Unprocessable Entity
Content-Type: application/json; charset=utf-8
```
```json
{
  "status": 422,
  "error": "Datos no válidos",
  "mensaje": "Revisa los datos del libro porque hay errores.",
  "detalles": [
    {
      "campo": "isbn",
      "motivo": "El formato del ISBN no es válido."
    },
    {
      "campo": "anio_publicacion",
      "motivo": "El año 2099 todavía no ha llegado."
    },
    {
      "campo": "autor_id",
      "motivo": "Es obligatorio indicar el autor del libro."
    }
  ]
}
```
