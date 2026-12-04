<?php
/**
 * Configuración del módulo Radio (servidor de streaming SonicPanel / AutoDJ)
 *
 * INSTRUCCIONES:
 * 1. Copia este archivo como 'config_radio.php' en la misma carpeta.
 * 2. Escribe la contraseña FTP en RADIO_FTP_PASS.
 * 3. config_radio.php está en .gitignore: NUNCA lo subas a GitHub.
 */

// Conexión FTP al servidor SonicPanel (no soporta FTPS)
define('RADIO_FTP_HOST', 'sonicpanel.chileservidores.cl');
define('RADIO_FTP_PORT', 21);
define('RADIO_FTP_USER', 'zoepr');
define('RADIO_FTP_PASS', '');          // <- escribir aquí la contraseña
// Modo de transferencia: 'auto' (prueba pasivo, activo y pasivo con IP del host), 'pasivo', 'activo' o 'pasivo_host'
define('RADIO_FTP_MODO', 'auto');
define('RADIO_FTP_TIMEOUT', 20);        // segundos
define('RADIO_FTP_RAIZ', '/');          // carpeta raíz: cada subcarpeta es una lista del AutoDJ

// Espacio en disco del plan (Uso Total de Disco/HDD en el panel)
define('RADIO_CUOTA_MB', 4096);
// Margen que se deja libre: no se permite subir si el uso quedaría por sobre (cuota - reserva)
define('RADIO_RESERVA_MB', 50);
// Avisos de uso (%)
define('RADIO_AVISO_PCT', 80);
define('RADIO_CRITICO_PCT', 95);

// Archivos
define('RADIO_MAX_ARCHIVO_MB', 30);
define('RADIO_EXTENSIONES', 'mp3,aac,m4a,ogg');

// Bloques (~1 hora): meta y tolerancia en minutos
define('RADIO_BLOQUE_META_MIN', 60);
define('RADIO_BLOQUE_TOLERANCIA_MIN', 5);

// Carpeta local temporal para subir / indexar (vacío = carpeta temporal del sistema)
define('RADIO_TMP_DIR', '');
