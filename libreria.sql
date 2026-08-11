-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3307
-- Generation Time: Dec 15, 2025 at 04:07 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `libreria`
--

-- --------------------------------------------------------

--
-- Table structure for table `carrito`
--

CREATE TABLE `carrito` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) DEFAULT 1,
  `fecha_agregado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `detalle_pedido`
--

CREATE TABLE `detalle_pedido` (
  `id` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) GENERATED ALWAYS AS (`cantidad` * `precio_unitario`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detalle_pedido`
--

INSERT INTO `detalle_pedido` (`id`, `id_pedido`, `id_producto`, `cantidad`, `precio_unitario`) VALUES
(1, 1, 1, 1, 25.00),
(2, 1, 5, 1, 19.99),
(3, 2, 3, 2, 18.50),
(4, 2, 8, 1, 21.50),
(5, 3, 14, 1, 14.99),
(6, 3, 20, 1, 15.75),
(7, 3, 39, 1, 16.50);

-- --------------------------------------------------------

--
-- Table structure for table `historial_precios`
--

CREATE TABLE `historial_precios` (
  `id` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `precio_anterior` decimal(10,2) NOT NULL,
  `precio_nuevo` decimal(10,2) NOT NULL,
  `fecha_cambio` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_usuario` int(11) DEFAULT NULL COMMENT 'Admin que hizo el cambio'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `numero_pedido` varchar(20) NOT NULL,
  `fecha_pedido` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','procesando','enviado','entregado','cancelado') DEFAULT 'pendiente',
  `total` decimal(10,2) NOT NULL,
  `direccion_envio` text NOT NULL,
  `metodo_pago` varchar(50) DEFAULT 'tarjeta',
  `notas` text DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `tracking_number` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pedidos`
--

INSERT INTO `pedidos` (`id`, `id_usuario`, `numero_pedido`, `fecha_pedido`, `estado`, `total`, `direccion_envio`, `metodo_pago`, `notas`, `fecha_entrega`, `tracking_number`) VALUES
(1, 2, 'PED-2024-001', '2025-12-15 02:40:37', 'entregado', 45.00, 'Av. Libertador 456, Buenos Aires', 'tarjeta', NULL, NULL, NULL),
(2, 3, 'PED-2024-002', '2025-12-15 02:40:37', 'procesando', 62.50, 'Calle Florida 789, CABA', 'paypal', NULL, NULL, NULL),
(3, 2, 'PED-2024-003', '2025-12-15 02:40:37', 'enviado', 38.99, 'Av. Libertador 456, Buenos Aires', 'tarjeta', NULL, NULL, NULL);

--
-- Triggers `pedidos`
--
DELIMITER $$
CREATE TRIGGER `generar_numero_pedido` BEFORE INSERT ON `pedidos` FOR EACH ROW BEGIN
    DECLARE next_num INT;
    
    IF NEW.numero_pedido IS NULL OR NEW.numero_pedido = '' THEN
        -- Obtener el siguiente número secuencial
        SELECT COALESCE(MAX(CAST(SUBSTRING(numero_pedido, 10) AS UNSIGNED)), 0) + 1 
        INTO next_num 
        FROM pedidos 
        WHERE numero_pedido LIKE 'PED-2024-%';
        
        -- Formatear: PED-YYYY-NNNN
        SET NEW.numero_pedido = CONCAT('PED-', YEAR(NOW()), '-', LPAD(next_num, 4, '0'));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `autor` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `anio_publicacion` int(11) DEFAULT NULL,
  `categoria` varchar(50) DEFAULT 'Libros',
  `precio` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `imagen_url` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `isbn` varchar(20) DEFAULT NULL,
  `editorial` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `productos`
--

INSERT INTO `productos` (`id`, `titulo`, `autor`, `descripcion`, `anio_publicacion`, `categoria`, `precio`, `stock`, `imagen_url`, `activo`, `fecha_creacion`, `isbn`, `editorial`) VALUES
(1, 'Cien años de soledad', 'Gabriel García Márquez', 'Novela del realismo mágico que narra la historia de la familia Buendía', 1967, 'Realismo mágico', 25.00, 50, NULL, 1, '2025-12-15 02:32:57', '978-0307474728', 'Sudamericana'),
(2, 'Don Quijote de la Mancha', 'Miguel de Cervantes', 'Obra cumbre de la literatura española', 1605, 'Novela clásica', 20.00, 40, NULL, 1, '2025-12-15 02:32:57', '978-8424116196', 'Francisco de Robles'),
(3, 'La casa de los espíritus', 'Isabel Allende', 'Novela familiar que abarca varias generaciones', 1982, 'Ficción', 18.50, 35, NULL, 1, '2025-12-15 02:32:57', '978-0553383805', 'Plaza & Janés'),
(4, '1984', 'George Orwell', 'Distopía sobre un estado totalitario', 1949, 'Distopía', 22.00, 45, NULL, 1, '2025-12-15 02:32:57', '978-0451524935', 'Secker & Warburg'),
(5, 'Fahrenheit 451', 'Ray Bradbury', 'Novela sobre una sociedad que quema libros', 1953, 'Ciencia ficción', 19.99, 38, NULL, 1, '2025-12-15 02:32:57', '978-1451673319', 'Ballantine Books'),
(6, 'El Principito', 'Antoine de Saint-Exupéry', 'Fábula filosófica para todas las edades', 1943, 'Fábula', 15.00, 60, NULL, 1, '2025-12-15 02:32:57', '978-0156012195', 'Reynal & Hitchcock'),
(7, 'Moby Dick', 'Herman Melville', 'Novela sobre la obsesiva persecución de una ballena', 1851, 'Aventura', 24.00, 28, NULL, 1, '2025-12-15 02:32:57', '978-1503280786', 'Harper & Brothers'),
(8, 'Orgullo y prejuicio', 'Jane Austen', 'Novela romántica sobre las relaciones sociales', 1813, 'Romance', 21.50, 42, NULL, 1, '2025-12-15 02:32:57', '978-0141439518', 'T. Egerton'),
(9, 'Crónica de una muerte anunciada', 'Gabriel García Márquez', 'Novela sobre un asesinato predestinado', 1981, 'Ficción', 17.75, 33, NULL, 1, '2025-12-15 02:32:57', '978-1400034956', 'La Oveja Negra'),
(10, 'El túnel', 'Ernesto Sabato', 'Novela psicológica sobre la soledad', 1948, 'Ficción', 16.00, 25, NULL, 1, '2025-12-15 02:32:57', '978-8432216429', 'Sur'),
(11, 'La sombra del viento', 'Carlos Ruiz Zafón', 'Misterio literario ambientado en Barcelona', 2001, 'Ficción', 23.00, 47, NULL, 1, '2025-12-15 02:32:57', '978-8408079545', 'Planeta'),
(12, 'El amor en los tiempos del cólera', 'Gabriel García Márquez', 'Historia de amor que dura toda una vida', 1985, 'Ficción', 20.50, 39, NULL, 1, '2025-12-15 02:32:57', '978-0307389732', 'Oveja Negra'),
(13, 'Los miserables', 'Victor Hugo', 'Novela histórica sobre la redención', 1862, 'Novela histórica', 25.50, 30, NULL, 1, '2025-12-15 02:32:57', '978-0451419439', 'A. Lacroix'),
(14, 'El viejo y el mar', 'Ernest Hemingway', 'Historia de un pescador y su lucha con un pez', 1952, 'Ficción', 14.99, 55, NULL, 1, '2025-12-15 02:32:57', '978-0684801223', 'Scribner'),
(15, 'La ciudad y los perros', 'Mario Vargas Llosa', 'Novela sobre cadetes en una escuela militar', 1963, 'Ficción', 18.99, 32, NULL, 1, '2025-12-15 02:32:57', '978-8420471839', 'Seix Barral'),
(16, 'Cumbres borrascosas', 'Emily Brontë', 'Novela gótica sobre pasiones destructivas', 1847, 'Ficción', 19.50, 36, NULL, 1, '2025-12-15 02:32:57', '978-0141439556', 'Thomas Cautley Newby'),
(17, 'El retrato de Dorian Gray', 'Oscar Wilde', 'Novela sobre la vanidad y la eterna juventud', 1890, 'Ficción', 22.99, 41, NULL, 1, '2025-12-15 02:32:57', '978-1503290563', 'Lippincott'),
(18, 'El guardián entre el centeno', 'J.D. Salinger', 'Novela sobre la adolescencia y la alienación', 1951, 'Ficción', 20.00, 44, NULL, 1, '2025-12-15 02:32:57', '978-0316769174', 'Little, Brown'),
(19, 'Rayuela', 'Julio Cortázar', 'Novela experimental con estructura no lineal', 1963, 'Ficción', 21.00, 27, NULL, 1, '2025-12-15 02:32:57', '978-8420422145', 'Sudamericana'),
(20, 'Pedro Páramo', 'Juan Rulfo', 'Novela fundacional del realismo mágico', 1955, 'Ficción', 15.75, 34, NULL, 1, '2025-12-15 02:32:57', '978-8420412863', 'FCE'),
(21, 'La tregua', 'Mario Benedetti', 'Novela sobre el amor en la mediana edad', 1960, 'Ficción', 19.00, 31, NULL, 1, '2025-12-15 02:32:57', '978-9507315856', 'Alfa'),
(22, 'Harry Potter y la piedra filosofal', 'J.K. Rowling', 'Primer libro de la saga del joven mago', 1997, 'Fantasía', 22.50, 65, NULL, 1, '2025-12-15 02:32:57', '978-8478884456', 'Bloomsbury'),
(23, 'El señor de los anillos', 'J.R.R. Tolkien', 'Trilogía épica de fantasía', 1954, 'Fantasía', 28.00, 52, NULL, 1, '2025-12-15 02:32:57', '978-8445071403', 'Allen & Unwin'),
(24, 'Código Da Vinci', 'Dan Brown', 'Thriller de misterio histórico', 2003, 'Suspense', 19.99, 48, NULL, 1, '2025-12-15 02:32:57', '978-0307474278', 'Doubleday'),
(25, 'Los juegos del hambre', 'Suzanne Collins', 'Primer libro de la trilogía distópica', 2008, 'Distopía', 21.00, 56, NULL, 1, '2025-12-15 02:32:57', '978-0439023481', 'Scholastic'),
(26, 'It', 'Stephen King', 'Novela de terror sobre un payaso asesino', 1986, 'Terror', 24.50, 39, NULL, 1, '2025-12-15 02:32:57', '978-0450411434', 'Viking Press'),
(27, 'Drácula', 'Bram Stoker', 'Clásico de la literatura vampírica', 1897, 'Terror', 18.75, 43, NULL, 1, '2025-12-15 02:32:57', '978-0486411095', 'Archibald Constable'),
(28, 'Anna Karenina', 'León Tolstói', 'Novela sobre el amor y la sociedad rusa', 1877, 'Romance', 20.00, 29, NULL, 1, '2025-12-15 02:32:57', '978-0143035008', 'The Russian Messenger'),
(29, 'En busca del tiempo perdido', 'Marcel Proust', 'Obra monumental en siete volúmenes', 1913, 'Ficción', 35.00, 18, NULL, 1, '2025-12-15 02:32:57', '978-2070109117', 'Grasset'),
(30, 'Ulises', 'James Joyce', 'Novela experimental del siglo XX', 1922, 'Ficción', 30.00, 22, NULL, 1, '2025-12-15 02:32:57', '978-0199535675', 'Sylvia Beach'),
(31, 'Crimen y castigo', 'Fiódor Dostoyevski', 'Novela psicológica sobre la culpa', 1866, 'Ficción', 19.50, 37, NULL, 1, '2025-12-15 02:32:57', '978-0486415871', 'The Russian Messenger'),
(32, 'Madame Bovary', 'Gustave Flaubert', 'Novela del realismo francés', 1857, 'Romance', 17.99, 40, NULL, 1, '2025-12-15 02:32:57', '978-0140449129', 'Revue de Paris'),
(33, 'El proceso', 'Franz Kafka', 'Novela existencial sobre la burocracia', 1925, 'Ficción', 16.50, 33, NULL, 1, '2025-12-15 02:32:57', '978-0805209990', 'Verlag Die Schmiede'),
(34, 'El hobbit', 'J.R.R. Tolkien', 'Precuela de El señor de los anillos', 1937, 'Fantasía', 20.00, 58, NULL, 1, '2025-12-15 02:32:57', '978-0547928227', 'Allen & Unwin'),
(35, 'Las aventuras de Sherlock Holmes', 'Arthur Conan Doyle', 'Colección de relatos policiales', 1892, 'Misterio', 18.50, 46, NULL, 1, '2025-12-15 02:32:57', '978-0553212419', 'George Newnes'),
(36, 'Frankenstein', 'Mary Shelley', 'Primera novela de ciencia ficción', 1818, 'Terror', 17.00, 41, NULL, 1, '2025-12-15 02:32:57', '978-0486282114', 'Lackington'),
(37, 'El gran Gatsby', 'F. Scott Fitzgerald', 'Novela del sueño americano', 1925, 'Ficción', 15.99, 49, NULL, 1, '2025-12-15 02:32:57', '978-0743273565', 'Scribner'),
(38, 'Matar a un ruiseñor', 'Harper Lee', 'Novela sobre racismo e inocencia', 1960, 'Ficción', 19.00, 44, NULL, 1, '2025-12-15 02:32:57', '978-0446310789', 'J.B. Lippincott'),
(39, 'El alquimista', 'Paulo Coelho', 'Novela filosófica sobre seguir los sueños', 1988, 'Ficción', 16.50, 61, NULL, 1, '2025-12-15 02:32:57', '978-0061122415', 'HarperCollins'),
(40, 'El nombre del viento', 'Patrick Rothfuss', 'Primer libro de Crónica del asesino de reyes', 2007, 'Fantasía', 23.50, 38, NULL, 1, '2025-12-15 02:32:57', '978-8499088092', 'DAW Books'),
(41, 'Juego de tronos', 'George R.R. Martin', 'Primer libro de Canción de hielo y fuego', 1996, 'Fantasía', 25.00, 47, NULL, 1, '2025-12-15 02:32:57', '978-0553103540', 'Bantam Spectra'),
(42, 'El psicoanalista', 'John Katzenbach', 'Thriller psicológico', 2002, 'Thriller', 20.50, 35, NULL, 1, '2025-12-15 02:32:57', '978-8497593885', 'Ediciones B');

-- --------------------------------------------------------

--
-- Stand-in structure for view `reporte_ventas_detallado`
-- (See below for the actual view)
--
CREATE TABLE `reporte_ventas_detallado` (
`id` int(11)
,`fecha` date
,`titulo` varchar(100)
,`autor` varchar(100)
,`cantidad` int(11)
,`precio_unitario` decimal(10,2)
,`total_venta` decimal(10,2)
,`cliente` varchar(100)
,`numero_pedido` varchar(20)
);

-- --------------------------------------------------------

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'Contraseña encriptada',
  `perfil` enum('admin','usuario') DEFAULT 'usuario',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) DEFAULT 1,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `ultimo_login` datetime DEFAULT NULL,
  `codigo_verificacion` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_token_expira` datetime DEFAULT NULL,
  `email_verificado` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password_hash`, `perfil`, `fecha_registro`, `activo`, `telefono`, `direccion`, `ultimo_login`, `codigo_verificacion`, `reset_token`, `reset_token_expira`, `email_verificado`) VALUES
(1, 'Administrador', 'admin@libreria.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2025-12-15 02:40:37', 1, '+1234567890', 'Calle Principal 123, Ciudad', NULL, NULL, NULL, NULL, 0),
(2, 'Juan Pérez', 'juan.perez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', '2025-12-15 02:40:37', 1, '+541134567890', 'Av. Libertador 456, Buenos Aires', NULL, NULL, NULL, NULL, 0),
(3, 'María García', 'maria.garcia@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', '2025-12-15 02:40:37', 1, '+541145678901', 'Calle Florida 789, CABA', NULL, NULL, NULL, NULL, 0),
(4, 'Carlos López', 'carlos.lopez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', '2025-12-15 02:40:37', 1, '+541156789012', 'Paseo Colón 321, CABA', NULL, NULL, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `valoraciones`
--

CREATE TABLE `valoraciones` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `valoracion` int(11) DEFAULT NULL CHECK (`valoracion` >= 1 and `valoracion` <= 5),
  `comentario` text DEFAULT NULL,
  `fecha_valoracion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `valoraciones`
--

INSERT INTO `valoraciones` (`id`, `id_usuario`, `id_producto`, `valoracion`, `comentario`, `fecha_valoracion`) VALUES
(1, 2, 1, 5, 'Excelente libro, una obra maestra de la literatura latinoamericana', '2025-12-15 02:40:37'),
(2, 2, 5, 4, 'Muy buena distopía, aunque un poco corto', '2025-12-15 02:40:37'),
(3, 3, 3, 5, 'Me encantó la historia familiar y la magia', '2025-12-15 02:40:37'),
(4, 3, 8, 4, 'Clásico romántico muy bien escrito', '2025-12-15 02:40:37');

-- --------------------------------------------------------

--
-- Table structure for table `ventas`
--

CREATE TABLE `ventas` (
  `id` int(11) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `id_pedido` int(11) DEFAULT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `fecha` date DEFAULT NULL,
  `total_venta` decimal(10,2) GENERATED ALWAYS AS (`cantidad` * `precio_unitario`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ventas`
--

INSERT INTO `ventas` (`id`, `id_usuario`, `id_pedido`, `id_producto`, `cantidad`, `precio_unitario`, `fecha`) VALUES
(1, NULL, NULL, 1, 10, 25.00, '2024-01-10'),
(2, NULL, NULL, 2, 5, 20.00, '2024-01-12'),
(3, NULL, NULL, 3, 8, 18.50, '2024-01-15'),
(4, NULL, NULL, 1, 7, 25.00, '2024-01-20'),
(5, NULL, NULL, 2, 12, 20.00, '2024-01-21');

-- --------------------------------------------------------

--
-- Structure for view `reporte_ventas_detallado`
--
DROP TABLE IF EXISTS `reporte_ventas_detallado`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `reporte_ventas_detallado`  AS SELECT `v`.`id` AS `id`, `v`.`fecha` AS `fecha`, `p`.`titulo` AS `titulo`, `p`.`autor` AS `autor`, `v`.`cantidad` AS `cantidad`, `v`.`precio_unitario` AS `precio_unitario`, `v`.`total_venta` AS `total_venta`, `u`.`nombre` AS `cliente`, `ped`.`numero_pedido` AS `numero_pedido` FROM (((`ventas` `v` left join `productos` `p` on(`v`.`id_producto` = `p`.`id`)) left join `usuarios` `u` on(`v`.`id_usuario` = `u`.`id`)) left join `pedidos` `ped` on(`v`.`id_pedido` = `ped`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `carrito`
--
ALTER TABLE `carrito`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_usuario_producto` (`id_usuario`,`id_producto`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indexes for table `detalle_pedido`
--
ALTER TABLE `detalle_pedido`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_pedido` (`id_pedido`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indexes for table `historial_precios`
--
ALTER TABLE `historial_precios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_producto` (`id_producto`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indexes for table `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_pedido` (`numero_pedido`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `idx_pedidos_fecha` (`fecha_pedido`),
  ADD KEY `idx_pedidos_estado` (`estado`);

--
-- Indexes for table `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_productos_titulo` (`titulo`),
  ADD KEY `idx_productos_autor` (`autor`),
  ADD KEY `idx_productos_categoria` (`categoria`);
ALTER TABLE `productos` ADD FULLTEXT KEY `idx_productos_busqueda` (`titulo`,`autor`,`descripcion`);

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_usuarios_email` (`email`);

--
-- Indexes for table `valoraciones`
--
ALTER TABLE `valoraciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_usuario_producto` (`id_usuario`,`id_producto`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indexes for table `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_producto` (`id_producto`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_pedido` (`id_pedido`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `carrito`
--
ALTER TABLE `carrito`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detalle_pedido`
--
ALTER TABLE `detalle_pedido`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `historial_precios`
--
ALTER TABLE `historial_precios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `valoraciones`
--
ALTER TABLE `valoraciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `carrito`
--
ALTER TABLE `carrito`
  ADD CONSTRAINT `carrito_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `carrito_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `detalle_pedido`
--
ALTER TABLE `detalle_pedido`
  ADD CONSTRAINT `detalle_pedido_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_pedido_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `historial_precios`
--
ALTER TABLE `historial_precios`
  ADD CONSTRAINT `historial_precios_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `historial_precios_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `valoraciones`
--
ALTER TABLE `valoraciones`
  ADD CONSTRAINT `valoraciones_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `valoraciones_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ventas_ibfk_3` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
