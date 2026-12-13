# Club Deportivo Atlántida (Proyecto DWES - Sesiones, Autenticación, Autorización y Despliegue)

Aplicación web para la gestión integral de un club deportivo construida con **PHP 8.2**, **MariaDB 11**, **PDO**, **JavaScript (Fetch API)** y **Docker**. Adapta dinámicamente el menú, las vistas y los permisos según el tipo de usuario conectado (**Anónimo**, **Administrador** o **Socio/Cliente**).

## Cómo arrancarlo con Docker / Podman

```bash
docker compose down -v
docker compose up -d --build
```

*(En Fedora con Podman: `podman compose down -v && podman compose up -d --build`.)*

Accesos una vez levantado:
- **Web del club:** http://localhost:8080
- **phpMyAdmin:** http://localhost:8081

> **Credenciales de la BD:** Base de datos `club_deportivo` · Usuario `club_user` · Contraseña `club_pass`

## Credenciales de acceso a la aplicación

Todas las contraseñas están cifradas con `password_hash()` y validadas con `password_verify()`:

| Rol | Usuario | Contraseña | ID en BD (`socio`) |
| :--- | :--- | :--- | :--- |
| **Administrador** | `admin` | `admin` | `0` |
| **Socio / Cliente** | `laura.m` | `club1234` | `1` |
| **Otros socios** | `carlos.r`, `elena.t`, `javier.m`, `sofia.h`, `miguel.c` | `club1234` | `2` – `6` |

## Permisos y secciones por tipo de usuario

- **Usuario anónimo (no autenticado):**
  - Acceso a **Inicio** (3 últimas noticias publicadas, 1 testimonio aleatorio y zona de contacto), **Servicios** (solo listado), **Testimonios** (solo lectura) y **Acceder**.
  - Cualquier intento de acceder por URL a secciones privadas redirige a `php/acceder.php`.
- **Administrador (`id = 0`):**
  - Gestión completa de **Socios** (incluye DNI, email y dirección; nunca puede ver ni modificar su propia cuenta `id = 0`), **Servicios**, **Noticias** (paginado 4 en 4 + alta), **Citas** (calendario completo, búsqueda, alta y cancelación de citas futuras) y **Productos** (CRUD completo vía API REST `php/api_productos.php`).
  - Lectura completa de **Testimonios**.
  - Botón **«Cerrar sesión de Administrador»** en el menú.
- **Socio / Cliente (`id > 0`):**
  - **Inicio**, **Servicios** (solo listado), **Noticias** (paginado 4 en 4, sin alta).
  - **Testimonios**: lectura y publicación de nuevos testimonios asociados automáticamente a su usuario.
  - **Mis citas**: calendario mensual interactivo filtrado exclusivamente a sus propias citas (servicio, fecha y hora), en modo solo lectura.
  - **Mis datos personales**: consulta de su ficha completa y modificación exclusiva de **teléfono**, **foto** y **contraseña** (nunca DNI, nombre ni usuario).
  - **Productos**: catálogo interactivo de solo consulta con búsqueda instantánea, filtro por categoría, ordenación y modal de detalle vía `fetch()`.
  - Botón **«Cerrar sesión de [Nombre]»** en el menú.

## Organización del proyecto

- **`index.php`**: portada principal adaptada al rol.
- **`php/`**:
  - `conexion.php`: conexión singleton PDO.
  - `funciones.php`: sesiones, autorización (`requerirAutenticacion`, `requerirAdmin`, `requerirSocio`), cabecera/pie dinámicos, subida de imágenes y consultas preparadas.
  - `acceder.php` y `logout.php`: inicio y cierre de sesión.
  - `socios.php`: gestión de clientes (solo Admin, excluyendo `id = 0`).
  - `servicios.php`: catálogo de servicios (CRUD Admin / solo lectura anónimo y Socio).
  - `testimonios.php`: testimonios (publicación exclusiva de Socio / lectura para todos).
  - `noticias.php` y `noticia.php`: archivo paginado de 4 en 4 y detalle de noticia.
  - `citas.php`: agenda completa para Admin y *Mis citas* (solo lectura) para Socio.
  - `mis_datos.php`: ficha y edición restringida para Socio (bloqueada a Admin y anónimos).
  - `productos.php` y `api_productos.php`: API REST JSON y vistas diferenciadas de Productos.
- **`estilos/estilos.css`**: hoja de estilos responsive.
- **`javascript/app.js`**: previsualización de fotos, confirmaciones y cliente Fetch para Productos.
- **`imagenes/`**: logo y recursos SVG en `socios/`, `noticias/` y `productos/`.
- **`sql/club_deportivo.sql`**: creación de tablas (`socio`, `servicio`, `testimonio`, `noticia`, `citas`, `producto`) y datos iniciales.
