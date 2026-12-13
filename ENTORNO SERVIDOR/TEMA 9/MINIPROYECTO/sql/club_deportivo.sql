-- ============================================================================
-- Script de creación e inicialización de la base de datos: club_deportivo
-- Incluye las tablas del club: socio (con admin id=0), servicio, testimonio,
-- noticia, citas y producto.
-- Todas las contraseñas están cifradas con password_hash().
-- ============================================================================

CREATE DATABASE IF NOT EXISTS club_deportivo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE club_deportivo;

SET NAMES utf8mb4;

-- Por si se vuelve a importar a mano en phpMyAdmin, borro primero las tablas hijas
DROP TABLE IF EXISTS citas;
DROP TABLE IF EXISTS testimonio;
DROP TABLE IF EXISTS noticia;
DROP TABLE IF EXISTS producto;
DROP TABLE IF EXISTS servicio;
DROP TABLE IF EXISTS socio;
DROP TABLE IF EXISTS usuarios;

-- Tabla socio: almacena tanto al Administrador (id = 0) como a los socios/clientes (id >= 1)
CREATE TABLE socio (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dni VARCHAR(15) NOT NULL DEFAULT '',
    nombre VARCHAR(100) NOT NULL,
    edad TINYINT UNSIGNED DEFAULT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20) NOT NULL DEFAULT '',
    email VARCHAR(120) NOT NULL DEFAULT '',
    direccion VARCHAR(180) NOT NULL DEFAULT '',
    foto VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla servicio: catálogo del club (no se pueden borrar servicios desde la web)
CREATE TABLE servicio (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    descripcion VARCHAR(180) NOT NULL,
    duracion SMALLINT UNSIGNED NOT NULL,
    precio DECIMAL(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla testimonio: opiniones escritas por los socios (enlazada con socio.id)
CREATE TABLE testimonio (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    autor INT UNSIGNED NOT NULL,
    contenido TEXT NOT NULL,
    fecha DATE NOT NULL,
    CONSTRAINT fk_testimonio_socio
        FOREIGN KEY (autor) REFERENCES socio(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla noticia: noticias con imagen y fecha a partir de la cual se publican en portada
CREATE TABLE noticia (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    contenido TEXT NOT NULL,
    imagen VARCHAR(255) NOT NULL DEFAULT 'imagenes/noticias/default.svg',
    fecha_publicacion DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla citas: la clave primaria (socio, fecha, hora) impide que un mismo socio tenga
-- dos citas a la vez, pero sí permite que otros socios coincidan en el mismo día y hora.
CREATE TABLE citas (
    socio INT UNSIGNED NOT NULL,
    servicio INT UNSIGNED NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    PRIMARY KEY (socio, fecha, hora),
    CONSTRAINT fk_citas_socio
        FOREIGN KEY (socio) REFERENCES socio(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_citas_servicio
        FOREIGN KEY (servicio) REFERENCES servicio(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla producto: tienda/catálogo de equipamiento deportivo del club
CREATE TABLE producto (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    precio DECIMAL(8,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    imagen VARCHAR(255) NOT NULL DEFAULT 'imagenes/productos/default.svg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATOS DE EJEMPLO PARA PROBAR TODA LA APLICACIÓN DESDE EL PRIMER ARRANQUE
-- ============================================================================

-- Activo NO_AUTO_VALUE_ON_ZERO para poder insertar exactamente el id = 0 para el Administrador
SET @old_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = CONCAT(@@SESSION.sql_mode, ',NO_AUTO_VALUE_ON_ZERO');

-- Administrador: id = 0, nombre = 'Administrador', usuario = 'admin', password = 'admin' (cifrada), resto vacío
INSERT INTO socio (id, dni, nombre, edad, usuario, password, telefono, email, direccion, foto) VALUES
(0, '', 'Administrador', NULL, 'admin', '$2y$12$RPDh9iNVgKgYXDgx9zeDjuKMKUWY16qzZkgWS3M9fCZoYH2QO.AYy', '', '', '', '');

SET SESSION sql_mode = @old_sql_mode;

-- 6 socios/clientes de prueba (la contraseña cifrada de ejemplo es "club1234")
INSERT INTO socio (id, dni, nombre, edad, usuario, password, telefono, email, direccion, foto) VALUES
(1, '28451234A', 'Laura Martínez Gómez', 28, 'laura.m', '$2y$12$AZeNKySCha7o5almIIN3X.NpwyMP1HOtHK2jGDD7YpBViCT/B6Mu2', '612345678', 'laura.martinez@correo.es', 'C/ Betis, 14 · Sevilla', 'imagenes/socios/socio1.svg'),
(2, '29562345B', 'Carlos Ruiz Navarro', 35, 'carlos.r', '$2y$12$AZeNKySCha7o5almIIN3X.NpwyMP1HOtHK2jGDD7YpBViCT/B6Mu2', '623456789', 'carlos.ruiz@correo.es', 'Avda. de la Palmera, 28 · Sevilla', 'imagenes/socios/socio2.svg'),
(3, '30673456C', 'Elena Torres Vidal', 42, 'elena.t', '$2y$12$AZeNKySCha7o5almIIN3X.NpwyMP1HOtHK2jGDD7YpBViCT/B6Mu2', '634567890', 'elena.torres@correo.es', 'C/ San Jacinto, 52 · Sevilla', 'imagenes/socios/socio3.svg'),
(4, '31784567D', 'Javier Morales Díaz', 31, 'javier.m', '$2y$12$AZeNKySCha7o5almIIN3X.NpwyMP1HOtHK2jGDD7YpBViCT/B6Mu2', '645678901', 'javier.morales@correo.es', 'Avda. Eduardo Dato, 19 · Sevilla', 'imagenes/socios/socio4.svg'),
(5, '32895678E', 'Sofía Herrera López', 24, 'sofia.h', '$2y$12$AZeNKySCha7o5almIIN3X.NpwyMP1HOtHK2jGDD7YpBViCT/B6Mu2', '656789012', 'sofia.herrera@correo.es', 'C/ Asunción, 33 · Sevilla', 'imagenes/socios/socio5.svg'),
(6, '33906789F', 'Miguel Ángel Castro', 49, 'miguel.c', '$2y$12$AZeNKySCha7o5almIIN3X.NpwyMP1HOtHK2jGDD7YpBViCT/B6Mu2', '667890123', 'miguel.castro@correo.es', 'Avda. República Argentina, 7 · Sevilla', 'imagenes/socios/socio6.svg');

-- 6 servicios iniciales del club
INSERT INTO servicio (descripcion, duracion, precio) VALUES
('Entrenamiento Personal Individual', 60, 35.00),
('Clase de Pádel en Pista Cubierta', 90, 22.50),
('Sesión de Fisioterapia Deportiva', 45, 40.00),
('Natación Libre y Técnica en Piscina Climatizada', 60, 12.00),
('Ciclo Indoor / Spinning Alta Intensidad', 50, 15.00),
('Pilates Reformer y Movilidad', 55, 25.00);

-- 5 testimonios con fechas relativas al día actual
INSERT INTO testimonio (autor, contenido, fecha) VALUES
(1, 'Las instalaciones de pádel y piscina están siempre impecables. Llevo dos años entrenando aquí y el trato del equipo técnico es cercano y muy profesional.', DATE_SUB(CURDATE(), INTERVAL 45 DAY)),
(2, 'Gracias a las sesiones de fisioterapia deportiva recuperé la rodilla en tiempo récord. Reservar cita desde el club es comodísimo.', DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
(3, 'Las clases de Pilates Reformer han mejorado muchísimo mi postura y descanso. Recomiendo el club a cualquiera que busque calidad y buen ambiente.', DATE_SUB(CURDATE(), INTERVAL 18 DAY)),
(4, 'Mi entrenador personal adaptó la rutina a mi preparación para media maratón y bajé mi marca personal en 8 minutos. ¡Gran club!', DATE_SUB(CURDATE(), INTERVAL 9 DAY)),
(5, 'El ambiente en las sesiones de Spinning por la tarde es increíble, sales con las pilas cargadas y los monitores siempre motivan al grupo.', DATE_SUB(CURDATE(), INTERVAL 3 DAY));

-- 6 noticias para probar la paginación de 4 en 4 (la última es futura para que no salga en portada)
INSERT INTO noticia (titulo, contenido, imagen, fecha_publicacion) VALUES
('Nueva pista de pádel panorámica climatizada',
 'Hemos inaugurado nuestra cuarta pista de pádel panorámica con césped de última generación e iluminación LED antideslumbrante. Todos los socios ya pueden reservar turnos de mañana y tarde a través de la sección de citas del club, con tarifa reducida durante el primer mes de apertura y préstamo gratuito de palas de prueba.',
 'imagenes/noticias/noticia1.svg', DATE_SUB(CURDATE(), INTERVAL 20 DAY)),

('Abierto el plazo para la Liga Interna de Natación',
 'Este mes arrancan las jornadas de la Liga Social de Natación en nuestra piscina semiolímpica climatizada. Habrá categorías por edades y niveles, pruebas de 50m libres, 100m estilos y relevos mixtos por equipos. Acércate a recepción o reserva tu sesión de entrenamiento técnico para preparar las marcas clasificatorias.',
 'imagenes/noticias/noticia2.svg', DATE_SUB(CURDATE(), INTERVAL 12 DAY)),

('Incorporamos servicio de Fisioterapia y Readaptación',
 'Ampliamos nuestro equipo sanitario con dos especialistas en fisioterapia deportiva y readaptación funcional. Las sesiones de 45 minutos incluyen valoración biomecánica, terapia manual y pauta de ejercicios preventivos para evitar recaídas en corredores, tenistas y jugadores de pádel.',
 'imagenes/noticias/noticia3.svg', DATE_SUB(CURDATE(), INTERVAL 7 DAY)),

('Jornada de puertas abiertas: Pilates y Movilidad',
 'El próximo sábado celebraremos una mañana especial dedicada al cuidado de la espalda y la flexibilidad. Durante toda la jornada habrá sesiones demostrativas de Pilates Reformer en grupos reducidos para que los socios conozcan los beneficios del trabajo guiado con máquinas.',
 'imagenes/noticias/noticia4.svg', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),

('Renovación completa de bicicletas en la sala de Ciclo Indoor',
 'Ya están instaladas las 24 nuevas bicicletas inteligentes con potenciómetro integrado y conectividad por Bluetooth. Los socios podrán registrar sus vatios, cadencia y zonas de frecuencia cardíaca en cada sesión dirigida.',
 'imagenes/noticias/noticia5.svg', CURDATE()),

('Campus de Verano y Tecnificación Juvenil (Próxima apertura)',
 'Adelantamos la programación especial del próximo campus multideporte para jóvenes deportistas del club. Incluirá entrenamientos combinados de pádel, natación, preparación física y talleres de nutrición deportiva. Las inscripciones se abrirán próximamente.',
 'imagenes/noticias/noticia6.svg', DATE_ADD(CURDATE(), INTERVAL 10 DAY));

-- Citas usando fechas relativas (pasadas, de hoy y futuras) para poder probar todas las reglas
INSERT INTO citas (socio, servicio, fecha, hora) VALUES
(1, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '09:30:00'),
(2, 3, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '11:00:00'),
(3, 6, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '17:30:00'),
(4, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '19:00:00'),
(1, 4, CURDATE(), '10:00:00'),
(5, 5, CURDATE(), '18:30:00'),
(2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00'),
(6, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00'),
(3, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '12:00:00'),
(1, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '18:00:00'),
(4, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '19:30:00'),
(5, 6, DATE_ADD(CURDATE(), INTERVAL 8 DAY), '16:00:00');

-- 6 productos deportivos iniciales del club
INSERT INTO producto (nombre, descripcion, categoria, precio, stock, imagen) VALUES
('Pala de Pádel Atlántida Pro Carbon',
 'Pala de carbono 3K con núcleo EVA Soft de balance medio, ideal para combinar control y potencia en pista cubierta.',
 'Pádel', 129.90, 12, 'imagenes/productos/producto1.svg'),

('Gafas de Natación Hidrodinámicas UV',
 'Lentes antivaho con protección solar UV400, puente nasal intercambiable y ajuste ergonómico de silicona.',
 'Natación', 24.50, 30, 'imagenes/productos/producto2.svg'),

('Esterilla Pilates Antideslizante 8mm',
 'Esterilla de alta densidad ecológica con correa de transporte, perfecta para sesiones de Pilates, yoga y movilidad.',
 'Fitness', 32.00, 18, 'imagenes/productos/producto3.svg'),

('Camiseta Técnica Oficial del Club',
 'Tejido microperforado ultratranspirable de secado rápido con el escudo oficial del Club Deportivo Atlántida.',
 'Textil', 28.00, 45, 'imagenes/productos/producto4.svg'),

('Mochila Deportiva Paletero 40L',
 'Compartimento térmico para pala, bolsillo ventilado independiente para calzado y múltiples organizadores.',
 'Accesorios', 54.95, 9, 'imagenes/productos/producto5.svg'),

('Rodillo Foam Roller Recuperación Muscular',
 'Rodillo de espuma de alta firmeza con superficie texturizada para liberación miofascial y prevención de lesiones.',
 'Fisioterapia', 19.90, 22, 'imagenes/productos/producto6.svg');
