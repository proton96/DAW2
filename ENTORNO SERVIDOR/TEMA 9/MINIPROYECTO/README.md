# Club Deportivo Atlántida (Proyecto DWES - PHP y MySQL)

Esta es la aplicación web que he montado para gestionar un club deportivo usando **PHP**, **MySQL/MariaDB** y **Docker**. La idea es que desde una misma web sencilla se pueda llevar el control diario del club: los socios, los servicios que se ofrecen, las citas del calendario, los testimonios y las noticias.

## Cómo arrancarlo con Docker

Para no complicarse instalando Apache y MySQL en el equipo, he dejado todo preparado con Docker Compose. Solo hay que abrir una terminal en la carpeta del proyecto y lanzar:

```bash
docker compose up -d --build
```

*(Si estás en Fedora o usas Podman como en mi equipo, funciona igual con `podman compose up -d --build`.)*

Cuando termine de levantar los contenedores, puedes entrar desde el navegador:

- **Web del club:** http://localhost:8080
- **phpMyAdmin (para ver las tablas):** http://localhost:8081

La primera vez que arranca, MariaDB ejecuta automáticamente el script `sql/club_deportivo.sql`, así que la base de datos `club_deportivo` ya se crea con sus 5 tablas y con datos de prueba listos para trastear.

Si quieres pararlo:

```bash
docker compose down
```

Y si en algún momento quieres borrar la base de datos y volver a empezar de cero con los datos iniciales:

```bash
docker compose down -v
docker compose up -d --build
```

> **Credenciales de la BD (por si entras en phpMyAdmin o pruebas en local):**
> Base de datos: `club_deportivo` · Usuario: `club_user` · Contraseña: `club_pass`

## Cómo está organizado el proyecto

He intentado mantener las carpetas bien separadas y usando siempre rutas relativas, tal como pide el enunciado:

- **`index.php`** (en la raíz, fuera de las carpetas): Es la página principal. Saca el menú, las 3 últimas noticias ya publicadas, un testimonio aleatorio que cambia cada vez que recargas y una zona de contacto informativa.
- **`php/`**:
  - `conexion.php`: La conexión con PDO a MariaDB/MySQL (coge las variables de Docker si están definidas, o usa los valores por defecto en local).
  - `funciones.php`: Aquí tengo las funciones comunes para no repetir código: la cabecera con el menú, el pie de página, la subida de imágenes y todas las consultas preparadas a la base de datos.
  - `socios.php`: Listado de socios con su foto en miniatura y todos sus datos, alta de nuevos socios, edición y buscador por nombre o teléfono.
  - `servicios.php`: Listado ordenado alfabéticamente, alta, modificación y búsqueda solo por nombre (no deja borrar servicios).
  - `testimonios.php`: Listado ordenado del más reciente al más antiguo y formulario para añadir nuevos (sin búsqueda, edición ni borrado).
  - `noticias.php` y `noticia.php`: Formulario para subir noticias eligiendo fecha de publicación, listado paginado de 4 en 4 y vista para leer la noticia entera (tampoco se pueden buscar, editar ni borrar).
  - `citas.php`: Calendario mensual (empieza en el mes actual y permite moverse por meses), detalle de las citas de cada día, buscador por socio/servicio/fecha, alta controlando que no sea fecha pasada ni se repita socio a la misma hora, y cancelación solo para citas futuras (de mañana en adelante).
- **`estilos/`**: El archivo `estilos.css` con todo el diseño responsive.
- **`javascript/`**: El archivo `app.js` con detalles rápidos en cliente (vista previa al elegir una foto o confirmación antes de borrar una cita).
- **`imagenes/`**: Logo del club, imágenes de ejemplo en SVG y las subcarpetas `socios/` y `noticias/` donde se guardan las fotos que se suben desde los formularios.
- **`sql/`**: El script `club_deportivo.sql` con la creación de la base de datos, las relaciones y los datos iniciales de prueba.
