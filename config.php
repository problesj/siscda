<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'cda_base');
define('DB_USER', 'admincda');
define('DB_PASS', 'cda2025$');

// Configuración de la aplicación
define('APP_NAME', 'Sistema de Control de Asistencias');
define('APP_VERSION', '1.0.0');

// Configuración de correo electrónico (Gmail SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'problesj@gmail.com');
define('SMTP_PASS', 'dtbtmhtmstduiicy'); // Se debe configurar con la contraseña de aplicación de Gmail
define('SMTP_FROM_EMAIL', 'problesj@gmail.com');
define('SMTP_FROM_NAME', 'SISCDA - Sistema de Control de Asistencias');

// Configuración de sesión se maneja en session_config.php
// Las funciones se manejan en includes/auth_functions.php
?>
