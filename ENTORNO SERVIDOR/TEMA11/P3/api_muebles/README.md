# Práctica 03 · API de muebles (PHP, MySQL y JavaScript)

- **Asignatura:** Desarrollo Web en Entorno Servidor (2.º DAW)
- **Alumno:** Jose Carlos

## Estructura del proyecto

- `muebles_api.php`: endpoint `GET` que devuelve los productos en JSON (`data` y `pagination`), aplica filtros opcionales (`title`, `company`, `price`) y paginación (`page`, `limit`) con sentencias preparadas PDO y control de errores en JSON.
- `conexion.php`: conexión PDO a MySQL configurable mediante variables de entorno (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) o valores locales por defecto (`127.0.0.1`, `3306`, `tienda_muebles`, `root`, contraseña vacía).
- `sql/muebles.sql`: script para crear la base de datos `tienda_muebles`, la tabla `muebles` y cargar 16 muebles de ejemplo.
- `index.html`, `css/estilos.css`, `js/app.js` e `img/*.svg`: catálogo web en JavaScript que consume la API.

## Puesta en marcha

1. Importar el script SQL en MySQL/MariaDB:
   ```bash
   mysql -u root < sql/muebles.sql
   ```
2. Si tu MySQL usa otro usuario o contraseña, ajústalo en `conexion.php` o mediante variables de entorno (`DB_USER`, `DB_PASS`, `DB_HOST`, `DB_NAME`).
3. Arrancar el servidor PHP dentro de la carpeta del proyecto (o copiar la carpeta a Apache/XAMPP):
   ```bash
   php -S localhost:8000
   ```
4. Abrir `http://localhost:8000` en el navegador.

## Ejemplos de peticiones a la API

- Listado paginado por defecto: `GET /muebles_api.php`
- Filtros combinados y paginación: `GET /muebles_api.php?title=mesa&company=Marcos&price=200&page=1&limit=4`
- Error de validación (`400`): `GET /muebles_api.php?price=abc&limit=999`
- Método no permitido (`405`): `POST /muebles_api.php`
