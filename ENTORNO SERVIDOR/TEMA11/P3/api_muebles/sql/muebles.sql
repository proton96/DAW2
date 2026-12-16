-- Base de datos y tabla de productos para la Práctica 03 (API de muebles)
CREATE DATABASE IF NOT EXISTS tienda_muebles
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tienda_muebles;

DROP TABLE IF EXISTS muebles;

CREATE TABLE muebles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  company VARCHAR(60) NOT NULL,
  image VARCHAR(255) NOT NULL,
  price DECIMAL(10, 2) NOT NULL,
  INDEX idx_muebles_company (company),
  INDEX idx_muebles_price (price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO muebles (title, company, image, price) VALUES
  ('Sofá nórdico de tres plazas', 'Ikea', 'img/sofa-nordico.svg', 249.99),
  ('Mesa de comedor de roble', 'Marcos', 'img/mesa-roble.svg', 189.50),
  ('Silla tapizada en terciopelo', 'Caressa', 'img/silla-terciopelo.svg', 54.90),
  ('Estantería modular abierta', 'Ikea', 'img/estanteria-modular.svg', 79.99),
  ('Cama matrimonio con cabecero', 'Liddy', 'img/cama-matrimonio.svg', 229.00),
  ('Escritorio minimalista blanco', 'Ikea', 'img/escritorio-blanco.svg', 95.00),
  ('Sillón orejero clásico', 'Caressa', 'img/sillon-orejero.svg', 159.95),
  ('Mesa auxiliar redonda', 'Marcos', 'img/mesa-auxiliar.svg', 39.99),
  ('Cómoda de cuatro cajones', 'Liddy', 'img/comoda-cajones.svg', 134.50),
  ('Lámpara de pie metálica', 'Ikea', 'img/lampara-pie.svg', 29.99),
  ('Taburete alto de madera', 'Marcos', 'img/taburete-madera.svg', 34.50),
  ('Aparador de salón nogal', 'Caressa', 'img/aparador-nogal.svg', 215.00),
  ('Mesita de noche nórdica', 'Liddy', 'img/mesita-noche.svg', 49.95),
  ('Banco recibidor con zapatero', 'Marcos', 'img/banco-recibidor.svg', 68.00),
  ('Silla de oficina ergonómica', 'Ikea', 'img/silla-oficina.svg', 119.00),
  ('Vitrina de cristal estrecha', 'Caressa', 'img/vitrina-cristal.svg', 174.99);
