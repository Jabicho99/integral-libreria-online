# Integral — Librería Online

API REST en PHP (con autenticación JWT) y frontend en HTML/CSS/JS para una librería online: catálogo de productos, carrito, pedidos, valoraciones de usuarios y panel de administración.

## Funcionalidades

A partir de las rutas de la API (`backend/index.php`) y los controladores/modelos:

- **Autenticación** (`AuthController`): registro, login, verificación de token, perfil autenticado (`/me`), recuperación de contraseña (forgot/reset) y logout, todo vía JWT.
- **Productos** (`ProductoController`): listado, búsqueda, ofertas, detalle, alta/edición/baja, categorías y estadísticas.
- **Valoraciones** (`ValoracionController`): reseñas de productos por usuario (crear, listar por producto, eliminar).
- **Carrito** (`CarritoController`): obtener, agregar, actualizar cantidad, eliminar ítem, vaciar y sincronizar carrito.
- **Pedidos** (`PedidoController`): crear, listar, obtener detalle, actualizar, cancelar y ver estadísticas de pedidos.
- **Usuarios** (`UsuarioController`): administración de usuarios (listar/crear/editar/eliminar, solo admin) y gestión del propio perfil (ver/editar perfil, cambiar contraseña).
- **Email** (`EmailService`, `config/email.php`): envío de correos de verificación, recuperación de contraseña y confirmación/envío/entrega de pedidos (vía PHPMailer, configurable también para Mailgun/SendGrid/SES).
- **Frontend**: vistas HTML/CSS/JS para login/registro, catálogo y detalle de producto, carrito y checkout, perfil, y paneles de administración de productos/pedidos/usuarios (`frontend/views`).

## Stack técnico

- PHP >= 7.4 (API REST con enrutamiento propio, sin framework)
- MySQL/MariaDB (PDO)
- JWT para autenticación (`firebase/php-jwt`) — implementación propia en `backend/utils/JWT.php`, con firma HMAC vía `JWT_SECRET`
- PHPMailer para envío de correos
- Composer para dependencias
- Frontend: HTML, CSS y JavaScript vanilla (sin framework/bundler)
- Apache + `.htaccess` (pensado para XAMPP)

## Cómo correrlo localmente

1. Requiere XAMPP (o Apache + PHP + MySQL/MariaDB) y Composer.
2. Crear la base de datos importando `libreria.sql` (incluye datos de ejemplo/demo, no reales).
3. Desde `backend/`, instalar dependencias:
   ```
   composer install
   ```
4. Copiar `backend/.env.example` a `backend/.env` y ajustar los valores (credenciales de BD, `JWT_SECRET`, URLs). `JWT_SECRET` no debe dejarse con el valor de ejemplo en un entorno real.
5. Servir el proyecto desde `htdocs` (XAMPP) de forma que quede accesible en `http://localhost/Integral/` (backend en `/Integral/backend`, frontend en `/Integral/frontend`), o ajustar `APP_URL`/`FRONTEND_URL` y las rutas de `.htaccess` según tu entorno.

## Autor

Fabricio Aguilar Capa — [GitHub](https://github.com/Jabicho99) · [LinkedIn](https://www.linkedin.com/in/fabricio-aguilar-9a0ba919a)
