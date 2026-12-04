<?php
/**
 * Funciones del módulo Radio: conexión FTP con SonicPanel (AutoDJ),
 * catálogo de archivos en MySQL, control de espacio, duplicados y duración de bloques.
 *
 * En SonicPanel cada carpeta de la raíz FTP se puede usar como lista de reproducción
 * del AutoDJ; en este módulo cada carpeta es un "bloque" (meta ~1 hora).
 */

$radioConfig = dirname(__DIR__) . '/config_radio.php';
if (file_exists($radioConfig)) {
    require_once $radioConfig;
}

/** Valores por defecto si config_radio.php no define alguno */
function radioCfg($nombre, $defecto = null) {
    return defined($nombre) ? constant($nombre) : $defecto;
}

function radioConfigurado() {
    return radioCfg('RADIO_FTP_HOST', '') !== '' && radioCfg('RADIO_FTP_USER', '') !== '' && radioCfg('RADIO_FTP_PASS', '') !== '';
}

function radioExtensionesPermitidas() {
    return array_filter(array_map('trim', explode(',', strtolower(radioCfg('RADIO_EXTENSIONES', 'mp3,aac,m4a,ogg')))));
}

function radioTmpDir() {
    $dir = radioCfg('RADIO_TMP_DIR', '');
    return $dir !== '' ? $dir : sys_get_temp_dir();
}

/* =====================================================================
 * Base de datos
 * ===================================================================== */

function radioAsegurarTablas(PDO $pdo) {
    static $hecho = false;
    if ($hecho) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS radio_archivos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ruta VARCHAR(500) NOT NULL,
        carpeta VARCHAR(255) NOT NULL DEFAULT '',
        nombre VARCHAR(255) NOT NULL,
        tamano_bytes BIGINT NOT NULL DEFAULT 0,
        fecha_remota DATETIME NULL,
        duracion_seg DECIMAL(9,2) NULL,
        sha1 CHAR(40) NULL,
        fecha_indexado DATETIME NULL,
        subido_por INT NULL,
        fecha_subida DATETIME NULL,
        UNIQUE KEY uk_radio_ruta (ruta(255)),
        KEY idx_radio_sha1 (sha1),
        KEY idx_radio_carpeta (carpeta)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS radio_auditoria (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NULL,
        usuario VARCHAR(100) NULL,
        accion VARCHAR(50) NOT NULL,
        detalle TEXT NULL,
        fecha DATETIME NOT NULL,
        KEY idx_radio_aud_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS radio_estado (clave VARCHAR(50) PRIMARY KEY, valor TEXT NULL, fecha DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $hecho = true;
}

function radioAuditar(PDO $pdo, $accion, $detalle) {
    $stmt = $pdo->prepare("INSERT INTO radio_auditoria (usuario_id, usuario, accion, detalle, fecha) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([
        $_SESSION['usuario_id'] ?? null,
        $_SESSION['username'] ?? null,
        $accion,
        $detalle
    ]);
}

/* =====================================================================
 * Nombres y rutas
 * ===================================================================== */

/** Limpia un nombre de archivo o carpeta: sin separadores, sin "..", sin caracteres de control. */
function radioLimpiarNombre($nombre) {
    $nombre = trim((string)$nombre);
    $nombre = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '', $nombre);
    $nombre = preg_replace('/\s+/u', ' ', $nombre);
    $nombre = trim($nombre, " .");
    if ($nombre === '' || $nombre === '.' || $nombre === '..') {
        return '';
    }
    if (mb_strlen($nombre) > 200) {
        $nombre = mb_substr($nombre, 0, 200);
    }
    return $nombre;
}

/** Une raíz + carpeta + archivo en una ruta FTP absoluta. */
function radioRuta($carpeta, $archivo = '') {
    $raiz = rtrim(radioCfg('RADIO_FTP_RAIZ', '/'), '/');
    $partes = [$raiz];
    if ($carpeta !== '') $partes[] = $carpeta;
    if ($archivo !== '') $partes[] = $archivo;
    $ruta = implode('/', $partes);
    return $ruta === '' ? '/' : (substr($ruta, 0, 1) === '/' ? $ruta : '/' . $ruta);
}

/** Valida que una carpeta exista en el catálogo de carpetas del FTP (evita rutas inventadas). */
function radioValidarCarpeta($carpeta) {
    $carpeta = (string)$carpeta;
    if ($carpeta === '') return '';
    $limpia = radioLimpiarNombre($carpeta);
    if ($limpia !== $carpeta) {
        throw new Exception('Nombre de carpeta no válido');
    }
    return $limpia;
}

function radioFormatoBytes($bytes) {
    $bytes = (float)$bytes;
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 0, ',', '.') . ' KB';
    return (int)$bytes . ' B';
}

/* =====================================================================
 * Cliente FTP
 * ===================================================================== */

class RadioFTP {
    private $con = null;
    private $modo = null;          // 'pasivo' | 'pasivo_host' | 'activo'
    private $modoConfirmado = false;
    public $latenciaMs = null;

    const MODOS = ['pasivo', 'activo', 'pasivo_host'];

    /** Modo configurado: 'auto' (prueba pasivo, activo y pasivo con la IP del host) o uno fijo. */
    private static function modoConfigurado() {
        $m = strtolower((string)radioCfg('RADIO_FTP_MODO', 'auto'));
        if (!in_array($m, array_merge(['auto'], self::MODOS), true)) $m = 'auto';
        // compatibilidad: RADIO_FTP_PASIVO = false fuerza modo activo
        if ($m === 'auto' && defined('RADIO_FTP_PASIVO') && RADIO_FTP_PASIVO === false) $m = 'activo';
        return $m;
    }

    private static function archivoModo() {
        return rtrim(radioTmpDir(), '/\\') . '/siscda_radio_ftp_modo_' . md5(radioCfg('RADIO_FTP_HOST', '') . radioCfg('RADIO_FTP_USER', '')) . '.txt';
    }

    /** Último modo que funcionó (se recuerda para no volver a probar en cada petición). */
    private static function modoRecordado() {
        $f = self::archivoModo();
        if (is_readable($f)) {
            $m = trim((string)@file_get_contents($f));
            if (in_array($m, self::MODOS, true)) return $m;
        }
        return null;
    }

    private function recordarModo() {
        if (!$this->modoConfirmado) {
            $this->modoConfirmado = true;
            if (self::modoConfigurado() === 'auto') {
                @file_put_contents(self::archivoModo(), $this->modo);
            }
        }
    }

    public function conectar($modo = null) {
        if (!function_exists('ftp_connect')) {
            throw new Exception('La extensión FTP de PHP no está instalada en el servidor');
        }
        if (!radioConfigurado()) {
            throw new Exception('Falta configurar el FTP de la radio (config_radio.php)');
        }
        if ($modo === null) {
            $cfg = self::modoConfigurado();
            $modo = $cfg !== 'auto' ? $cfg : (self::modoRecordado() ?: self::MODOS[0]);
        }
        $this->cerrar();
        $t0 = microtime(true);
        $con = @ftp_connect(RADIO_FTP_HOST, (int)radioCfg('RADIO_FTP_PORT', 21), (int)radioCfg('RADIO_FTP_TIMEOUT', 20));
        if (!$con) {
            throw new Exception('No se pudo conectar con ' . RADIO_FTP_HOST);
        }
        error_clear_last();
        if (!@ftp_login($con, RADIO_FTP_USER, RADIO_FTP_PASS)) {
            $err = error_get_last();
            $resp = $err ? preg_replace('/^ftp_login\(\):\s*/', '', $err['message']) : '';
            @ftp_close($con);
            if (preg_match('/^(421|530 .*(too many|max|limit))/i', $resp) || stripos($resp, 'too many') !== false) {
                throw new Exception('El servidor FTP rechazó la conexión por exceso de conexiones o bloqueo temporal: ' . $resp);
            }
            throw new Exception('El servidor FTP rechazó el inicio de sesión' . ($resp !== '' ? ': ' . $resp : ' (usuario o contraseña incorrectos)'));
        }
        if ($modo === 'activo') {
            ftp_pasv($con, false);
        } else {
            // 'pasivo' usa la IP que entrega el servidor; 'pasivo_host' usa la IP del host (servidores detrás de NAT)
            ftp_set_option($con, FTP_USEPASVADDRESS, $modo === 'pasivo');
            ftp_pasv($con, true);
        }
        $this->modo = $modo;
        $this->latenciaMs = (int)round((microtime(true) - $t0) * 1000);
        $this->con = $con;
        return $this;
    }

    public function modo() {
        return $this->modo;
    }

    public function cerrar() {
        if ($this->con) {
            @ftp_close($this->con);
            $this->con = null;
        }
    }

    public function __destruct() {
        $this->cerrar();
    }

    /**
     * Lista una carpeta. Devuelve [['nombre','tipo'=>'dir'|'file','tamano','fecha'], ...]
     * Si la conexión de datos falla y el modo es automático, prueba los otros modos.
     */
    public function listar($dir) {
        $items = $this->listarEnModo($dir);
        if ($items !== false) {
            $this->recordarModo();
            return $items;
        }
        if (self::modoConfigurado() === 'auto' && !$this->modoConfirmado) {
            foreach (self::MODOS as $m) {
                if ($m === $this->modo) continue;
                $this->conectar($m);
                $items = $this->listarEnModo($dir);
                if ($items !== false) {
                    $this->recordarModo();
                    return $items;
                }
            }
            @unlink(self::archivoModo());
            throw new Exception('No se pudo listar la carpeta ' . $dir . ' (se probaron los modos pasivo y activo; revisa el firewall de la VM o del servidor)');
        }
        throw new Exception('No se pudo listar la carpeta ' . $dir . ' (modo ' . $this->modo . ')');
    }

    private function listarEnModo($dir) {
        $items = [];
        $mlsd = function_exists('ftp_mlsd') ? @ftp_mlsd($this->con, $dir) : false;
        if (is_array($mlsd)) {
            foreach ($mlsd as $e) {
                $tipo = strtolower($e['type'] ?? '');
                if ($tipo === 'cdir' || $tipo === 'pdir' || $e['name'] === '.' || $e['name'] === '..') continue;
                $fecha = null;
                if (!empty($e['modify']) && preg_match('/^(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/', $e['modify'], $m)) {
                    $fecha = "$m[1]-$m[2]-$m[3] $m[4]:$m[5]:$m[6]";
                }
                $items[] = [
                    'nombre' => $e['name'],
                    'tipo' => $tipo === 'dir' ? 'dir' : 'file',
                    'tamano' => isset($e['size']) ? (int)$e['size'] : 0,
                    'fecha' => $fecha,
                ];
            }
            return $items;
        }
        $raw = @ftp_rawlist($this->con, $dir);
        if ($raw === false) {
            return false;
        }
        foreach ($raw as $linea) {
            $item = self::parsearLineaUnix($linea);
            if ($item && $item['nombre'] !== '.' && $item['nombre'] !== '..') {
                $items[] = $item;
            }
        }
        return $items;
    }

    /** Interpreta una línea estilo "ls -l" (formato habitual de Pure-FTPd/ProFTPD). */
    public static function parsearLineaUnix($linea) {
        if (!preg_match('/^([\-dl])[rwxsStT\-]{9}\S*\s+\d+\s+\S+\s+\S+\s+(\d+)\s+(\w{3})\s+(\d{1,2})\s+(\d{1,2}:\d{2}|\d{4})\s+(.+)$/', $linea, $m)) {
            return null;
        }
        $meses = ['jan'=>1,'feb'=>2,'mar'=>3,'apr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'aug'=>8,'sep'=>9,'oct'=>10,'nov'=>11,'dec'=>12];
        $mes = $meses[strtolower($m[3])] ?? 1;
        if (strpos($m[5], ':') !== false) {
            $anio = (int)date('Y');
            if (mktime(0, 0, 0, $mes, (int)$m[4], $anio) > time() + 86400) $anio--;
            $fecha = sprintf('%04d-%02d-%02d %s:00', $anio, $mes, (int)$m[4], $m[5]);
        } else {
            $fecha = sprintf('%04d-%02d-%02d 00:00:00', (int)$m[5], $mes, (int)$m[4]);
        }
        $nombre = $m[6];
        if ($m[1] === 'l') {
            $nombre = preg_replace('/ -> .*$/', '', $nombre);
        }
        return [
            'nombre' => $nombre,
            'tipo' => $m[1] === 'd' ? 'dir' : 'file',
            'tamano' => (int)$m[2],
            'fecha' => $fecha,
        ];
    }

    /** Lista todos los archivos bajo $dir (hasta $profundidad niveles). Devuelve [['ruta','carpeta','nombre','tamano','fecha']] */
    public function listarArchivos($dir, $profundidad = 3, $carpetaRel = '') {
        $res = [];
        foreach ($this->listar($dir) as $item) {
            $ruta = rtrim($dir, '/') . '/' . $item['nombre'];
            if ($item['tipo'] === 'dir') {
                if ($profundidad > 0) {
                    $sub = $carpetaRel === '' ? $item['nombre'] : $carpetaRel . '/' . $item['nombre'];
                    $res = array_merge($res, $this->listarArchivos($ruta, $profundidad - 1, $sub));
                }
            } else {
                $res[] = [
                    'ruta' => $ruta,
                    'carpeta' => $carpetaRel,
                    'nombre' => $item['nombre'],
                    'tamano' => $item['tamano'],
                    'fecha' => $item['fecha'],
                ];
            }
        }
        return $res;
    }

    public function subir($local, $remoto) {
        if (!@ftp_put($this->con, $remoto, $local, FTP_BINARY)) {
            throw new Exception('No se pudo subir el archivo al servidor de radio');
        }
    }

    public function descargar($remoto, $local) {
        if (!@ftp_get($this->con, $local, $remoto, FTP_BINARY)) {
            throw new Exception('No se pudo descargar ' . $remoto);
        }
    }

    public function eliminar($remoto) {
        if (!@ftp_delete($this->con, $remoto)) {
            throw new Exception('No se pudo eliminar el archivo en el servidor de radio');
        }
    }

    public function crearCarpeta($remoto) {
        if (!@ftp_mkdir($this->con, $remoto)) {
            throw new Exception('No se pudo crear la carpeta (¿ya existe?)');
        }
    }

    public function existe($remoto) {
        return @ftp_size($this->con, $remoto) >= 0;
    }
}

/* =====================================================================
 * Duración de audio
 * ===================================================================== */

/** Duración en segundos. Usa getID3 si está instalado (composer); si no, estima para MP3. */
function radioDuracion($archivoLocal) {
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (file_exists($autoload)) {
        require_once $autoload;
    }
    if (class_exists('getID3')) {
        try {
            $g = new getID3();
            $info = $g->analyze($archivoLocal);
            if (!empty($info['playtime_seconds'])) {
                return round((float)$info['playtime_seconds'], 2);
            }
        } catch (Throwable $e) {
            // sigue con la estimación
        }
    }
    return radioDuracionMp3($archivoLocal);
}

/** Estimación de duración MP3 (cabecera Xing/Info si existe; si no, tamaño/bitrate). */
function radioDuracionMp3($archivo) {
    $fh = @fopen($archivo, 'rb');
    if (!$fh) return null;
    $tamano = filesize($archivo);
    $inicio = 0;
    $cab = fread($fh, 10);
    if (strlen($cab) === 10 && substr($cab, 0, 3) === 'ID3') {
        $t = (ord($cab[6]) << 21) | (ord($cab[7]) << 14) | (ord($cab[8]) << 7) | ord($cab[9]);
        $inicio = 10 + $t;
    }
    fseek($fh, $inicio);
    $buf = fread($fh, 65536);
    fclose($fh);
    $bitrates = [
        3 => [0,32,40,48,56,64,80,96,112,128,160,192,224,256,320],   // MPEG1 L3
        2 => [0,8,16,24,32,40,48,56,64,80,96,112,128,144,160],       // MPEG2/2.5 L3
    ];
    $samplerates = [3 => [44100, 48000, 32000], 2 => [22050, 24000, 16000], 0 => [11025, 12000, 8000]];
    $len = strlen($buf);
    for ($i = 0; $i < $len - 4; $i++) {
        if (ord($buf[$i]) !== 0xFF || (ord($buf[$i + 1]) & 0xE0) !== 0xE0) continue;
        $b1 = ord($buf[$i + 1]); $b2 = ord($buf[$i + 2]); $b3 = ord($buf[$i + 3]);
        $version = ($b1 >> 3) & 3;      // 3=MPEG1, 2=MPEG2, 0=MPEG2.5
        $layer = ($b1 >> 1) & 3;        // 1 = Layer III
        $brIdx = ($b2 >> 4) & 15;
        $srIdx = ($b2 >> 2) & 3;
        if ($version === 1 || $layer !== 1 || $brIdx === 0 || $brIdx === 15 || $srIdx === 3) continue;
        $tabla = $version === 3 ? 3 : 2;
        $bitrate = $bitrates[$tabla][$brIdx] * 1000;
        $sr = $samplerates[$version][$srIdx];
        $mono = (($b3 >> 6) & 3) === 3;
        $muestrasPorFrame = $version === 3 ? 1152 : 576;
        // Cabecera Xing/Info (VBR)
        $offXing = $version === 3 ? ($mono ? 21 : 36) : ($mono ? 13 : 21);
        $tag = substr($buf, $i + $offXing, 4);
        if (($tag === 'Xing' || $tag === 'Info') && (ord($buf[$i + $offXing + 7]) & 1)) {
            $frames = unpack('N', substr($buf, $i + $offXing + 8, 4))[1];
            if ($frames > 0) return round($frames * $muestrasPorFrame / $sr, 2);
        }
        // VBRI (Fraunhofer)
        if (substr($buf, $i + 36, 4) === 'VBRI') {
            $frames = unpack('N', substr($buf, $i + 36 + 14, 4))[1];
            if ($frames > 0) return round($frames * $muestrasPorFrame / $sr, 2);
        }
        return round((($tamano - $inicio - $i) * 8) / $bitrate, 2);
    }
    return null;
}

/* =====================================================================
 * Catálogo
 * ===================================================================== */

/**
 * Sincroniza el catálogo con lo que hay en el FTP: agrega archivos nuevos,
 * actualiza tamaños (y limpia la huella si el archivo cambió) y borra los que ya no existen.
 * Devuelve ['archivos' => n, 'bytes' => total, 'nuevos' => n, 'eliminados' => n]
 */
function radioSincronizarCatalogo(PDO $pdo, RadioFTP $ftp) {
    $raiz = radioRuta('');
    $remotos = $ftp->listarArchivos($raiz);
    $ext = radioExtensionesPermitidas();

    $actuales = [];
    foreach ($pdo->query("SELECT id, ruta, tamano_bytes FROM radio_archivos") as $r) {
        $actuales[$r['ruta']] = $r;
    }

    $ins = $pdo->prepare("INSERT INTO radio_archivos (ruta, carpeta, nombre, tamano_bytes, fecha_remota) VALUES (?, ?, ?, ?, ?)");
    $upd = $pdo->prepare("UPDATE radio_archivos SET tamano_bytes = ?, fecha_remota = ?, sha1 = NULL, duracion_seg = NULL, fecha_indexado = NULL WHERE id = ?");
    $bytes = 0; $nuevos = 0; $vistos = []; $audios = 0;
    foreach ($remotos as $f) {
        $bytes += $f['tamano'];
        $e = strtolower(pathinfo($f['nombre'], PATHINFO_EXTENSION));
        if (!in_array($e, $ext, true)) continue;
        $audios++;
        $vistos[$f['ruta']] = true;
        if (!isset($actuales[$f['ruta']])) {
            $ins->execute([$f['ruta'], $f['carpeta'], $f['nombre'], $f['tamano'], $f['fecha']]);
            $nuevos++;
        } elseif ((int)$actuales[$f['ruta']]['tamano_bytes'] !== (int)$f['tamano']) {
            $upd->execute([$f['tamano'], $f['fecha'], $actuales[$f['ruta']]['id']]);
        }
    }
    $del = $pdo->prepare("DELETE FROM radio_archivos WHERE id = ?");
    $eliminados = 0;
    foreach ($actuales as $ruta => $r) {
        if (!isset($vistos[$ruta])) {
            $del->execute([$r['id']]);
            $eliminados++;
        }
    }
    radioGuardarUso($pdo, $bytes);
    return ['archivos' => $audios, 'bytes' => $bytes, 'nuevos' => $nuevos, 'eliminados' => $eliminados];
}

/** Guarda el último uso de disco medido (para no recorrer el FTP en cada página). */
function radioGuardarUso(PDO $pdo, $bytes) {
    $stmt = $pdo->prepare("REPLACE INTO radio_estado (clave, valor, fecha) VALUES ('uso_bytes', ?, NOW())");
    $stmt->execute([(string)(int)$bytes]);
}

function radioUltimoUso(PDO $pdo) {
    $row = $pdo->query("SELECT valor, fecha FROM radio_estado WHERE clave = 'uso_bytes'")->fetch(PDO::FETCH_ASSOC);
    return $row ? ['bytes' => (int)$row['valor'], 'fecha' => $row['fecha']] : null;
}

/** Resumen de espacio a partir de bytes usados. */
function radioResumenEspacio($bytesUsados) {
    $cuota = (float)radioCfg('RADIO_CUOTA_MB', 4096) * 1048576;
    $reserva = (float)radioCfg('RADIO_RESERVA_MB', 50) * 1048576;
    $pct = $cuota > 0 ? round($bytesUsados * 100 / $cuota, 1) : 0;
    $nivel = 'ok';
    if ($pct >= radioCfg('RADIO_CRITICO_PCT', 95)) $nivel = 'critico';
    elseif ($pct >= radioCfg('RADIO_AVISO_PCT', 80)) $nivel = 'aviso';
    $disponible = max(0, $cuota - $reserva - $bytesUsados);
    return [
        'usado_bytes' => (int)$bytesUsados,
        'cuota_bytes' => (int)$cuota,
        'disponible_bytes' => (int)$disponible,
        'porcentaje' => $pct,
        'nivel' => $nivel,
        'usado' => radioFormatoBytes($bytesUsados),
        'cuota' => radioFormatoBytes($cuota),
        'disponible' => radioFormatoBytes($disponible),
    ];
}

/** Calcula SHA1 y duración de un archivo local y actualiza la fila del catálogo. */
function radioIndexarLocal(PDO $pdo, $id, $archivoLocal) {
    $sha1 = sha1_file($archivoLocal);
    $dur = radioDuracion($archivoLocal);
    $stmt = $pdo->prepare("UPDATE radio_archivos SET sha1 = ?, duracion_seg = ?, fecha_indexado = NOW() WHERE id = ?");
    $stmt->execute([$sha1, $dur, $id]);
    return ['sha1' => $sha1, 'duracion' => $dur];
}

/** Estado de un bloque según su duración total en segundos. */
function radioEstadoBloque($segundos) {
    if ($segundos === null) return 'sin_datos';
    $meta = radioCfg('RADIO_BLOQUE_META_MIN', 60) * 60;
    $tol = radioCfg('RADIO_BLOQUE_TOLERANCIA_MIN', 5) * 60;
    if ($segundos < $meta - $tol) return 'corto';
    if ($segundos > $meta + $tol) return 'largo';
    return 'ok';
}
