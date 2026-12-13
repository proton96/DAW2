-- ============================================================================
-- Script de creación e inicialización de la base de datos: club_deportivo
-- Incluye las tablas del club (socio, servicio, testimonio, noticia, citas)
-- y la tabla usuarios para la gestión de sesiones y control de acceso.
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
DROP TABLE IF EXISTS servicio;
DROP TABLE IF EXISTS socio;
DROP TABLE IF EXISTS usuarios;

-- Tabla usuarios: credenciales de acceso a la aplicación (admin, socio o normal)
CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    nombre_completo VARCHAR(120) NOT NULL,
    password VARCHAR(255) NOT NULL,
    tipo ENUM('admin', 'socio', 'normal') NOT NULL DEFAULT 'normal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla socio: datos personales, credenciales, teléfono y ruta relativa de la foto
CREATE TABLE socio (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    edad TINYINT UNSIGNED NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    foto VARCHAR(255) NOT NULL DEFAULT 'imagenes/socios/default.svg'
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

-- ============================================================================
-- DATOS DE EJEMPLO PARA PROBAR TODA LA APLICACIÓN DESDE EL PRIMER ARRANQUE
-- ============================================================================

-- Usuarios de acceso con contraseñas cifradas mediante password_hash():
-- - Único usuario admin (creado manualmente en BD/phpMyAdmin): login "admin" / clave "admin"
-- - Usuario socio de prueba: login "socio1" / clave "1234"
-- - Usuario normal de prueba: login "normal1" / clave "1234"
INSERT INTO usuarios (login, nombre_completo, password, tipo) VALUES
('admin', 'Administrador del Club', '$2y$12$IAEFGbktbzDTKxPrgw77D.xGNEdcUDlN.mYBz8mE1ANqZCHMH.KnC', 'admin'),
('socio1', 'Laura Martínez Gómez', '$2y$12$YWGI.OqnK0UuIziNe7GfmOtkQz.7OGtp7hX2IUqT80vqN2Pi6Cbrq', 'socio'),
('normal1', 'Pedro Sánchez Romero', '$2y$12$YWGI.OqnK0UuIziNe7GfmOtkQz.7OGtp7hX2IUqT80vqN2Pi6Cbrq', 'normal');

-- 6 socios de prueba (la contraseña cifrada de ejemplo es "club1234")
INSERT INTO socio (nombre, edad, usuario, password, telefono, foto) VALUES
('Laura Martínez Gómez', 28, 'laura.m', '$2y$12$Itu8F0QWgnE22fUFDA3x6ORiQqqO0/zBNYyGk7iILK8KI52R1mAYC', '612345678', 'imagenes/socios/socio1.svg'),
('Carlos Ruiz Navarro', 35, 'carlos.r', '$2y$12$Itu8F0QWgnE22fUFDA3x6ORiQqqO0/zBNYyGk7iILK8KI52R1mAYC', '623456789', 'imagenes/socios/socio2.svg'),
('Elena Torres Vidal', 42, 'elena.t', '$2y$12$Itu8F0QWgnE22fUFDA3x6ORiQqqO0/zBNYyGk7iILK8KI52R1mAYC', '634567890', 'imagenes/socios/socio3.svg'),
('Javier Morales Díaz', 31, 'javier.m', '$2y$12$Itu8F0QWgnE22fUFDA3x6ORiQqqO0/zBNYyGk7iILK8KI52R1mAYC', '645678901', 'imagenes/socios/socio4.svg'),
('Sofía Herrera López', 24, 'sofia.h', '$2y$12$Itu8F0QWgnE22fUFDA3x6ORiQqqO0/zBNYyGk7iILK8KI52R1mAYC', '656789012', 'imagenes/socios/socio5.svg'),
('Miguel Ángel Castro', 49, 'miguel.c', '$2y$12$Itu8F0QWgnE22fUFDA3x6ORiQqqO0/zBNYyGk7iILK8KI52R1mAYC', '667890123', 'imagenes/socios/socio6.svg');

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
-- Además, los socios 2 y 6 coinciden mañana a las 10:00 para demostrar que distintos socios sí pueden coincidir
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
(4, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '19:30:00'),
(5, 6, DATE_ADD(CURDATE(), INTERVAL 8 DAY), '16:00:00');
