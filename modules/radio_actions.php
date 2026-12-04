<?php
/**
 * API JSON del módulo Radio.
 * Lectura: cualquier usuario con acceso al módulo.
 * Escritura (subir, eliminar, crear carpeta, sincronizar, indexar): solo Administrador del módulo.
 */
require_once dirname(__DIR__) . '/session_config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/auth_functions.php';
require_once dirname(__DIR__) . '/includes/radio_functions.php';

verificarAutenticacion();
verificarAccesoModulo('Radio');
@set_time_limit(180);

header('Content-Type: application/json; charset=utf-8');

$esAdministrador = esAdministradorModulo($_SESSION['usuario_id'], 'Radio');
$action = $_REQUEST['action'] ?? '';
$accionesEscritura = ['sincronizar', 'indexar', 'subir', 'eliminar', 'crear_carpeta'];

function responder($datos) {
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if (in_array($action, $accionesEscritura, true)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        responder(['success' => false, 'message' => 'Método no permitido']);
    }
    if (!$esAdministrador) {
        http_response_code(403);
        responder(['success' => false, 'message' => 'Solo el administrador del módulo puede hacer cambios']);
    }
}

try {
    $pdo = conectarDB();
    radioAsegurarTablas($pdo);

    switch ($action) {

        /* ---------- Estado de la conexión ---------- */
        case 'estado':
            if (!radioConfigurado()) {
                responder(['success' => false, 'configurado' => false, 'message' => 'Falta crear config_radio.php con la contraseña FTP']);
            }
            $ftp = (new RadioFTP())->conectar();
            responder([
                'success' => true,
                'configurado' => true,
                'host' => RADIO_FTP_HOST,
                'latencia_ms' => $ftp->latenciaMs,
            ]);

        /* ---------- Espacio en disco (último valor medido) ---------- */
        case 'espacio':
            $uso = radioUltimoUso($pdo);
            if (!$uso) {
                responder(['success' => true, 'medido' => false]);
            }
            responder(['success' => true, 'medido' => true, 'fecha' => $uso['fecha']] + radioResumenEspacio($uso['bytes']));

        /* ---------- Carpetas (bloques) ---------- */
        case 'carpetas':
            $stats = [];
            $sql = "SELECT carpeta, COUNT(*) AS archivos, SUM(tamano_bytes) AS bytes,
                           SUM(duracion_seg) AS duracion, SUM(sha1 IS NULL) AS sin_indexar
                    FROM radio_archivos GROUP BY carpeta";
            foreach ($pdo->query($sql) as $r) {
                $stats[$r['carpeta']] = $r;
            }
            $nombres = array_keys($stats);
            $errorFtp = null;
            if (radioConfigurado()) {
                try {
                    $ftp = (new RadioFTP())->conectar();
                    foreach ($ftp->listar(radioRuta('')) as $item) {
                        if ($item['tipo'] === 'dir') $nombres[] = $item['nombre'];
                    }
                } catch (Exception $e) {
                    $errorFtp = $e->getMessage();
                }
            }
            $nombres = array_values(array_unique($nombres));
            natcasesort($nombres);
            $carpetas = [];
            foreach ($nombres as $n) {
                $s = $stats[$n] ?? ['archivos' => 0, 'bytes' => 0, 'duracion' => null, 'sin_indexar' => 0];
                $completo = (int)$s['archivos'] > 0 && (int)$s['sin_indexar'] === 0;
                $dur = $s['duracion'] !== null ? (float)$s['duracion'] : null;
                $carpetas[] = [
                    'nombre' => $n,
                    'archivos' => (int)$s['archivos'],
                    'bytes' => (int)$s['bytes'],
                    'tamano' => radioFormatoBytes($s['bytes']),
                    'duracion_seg' => $dur,
                    'duracion_completa' => $completo,
                    'sin_indexar' => (int)$s['sin_indexar'],
                    'estado' => $completo ? radioEstadoBloque($dur) : 'sin_datos',
                ];
            }
            responder([
                'success' => true,
                'carpetas' => $carpetas,
                'error_ftp' => $errorFtp,
                'meta_min' => radioCfg('RADIO_BLOQUE_META_MIN', 60),
                'tolerancia_min' => radioCfg('RADIO_BLOQUE_TOLERANCIA_MIN', 5),
            ]);

        /* ---------- Archivos de una carpeta ---------- */
        case 'archivos':
            $carpeta = radioValidarCarpeta($_GET['carpeta'] ?? '');
            $stmt = $pdo->prepare("SELECT a.id, a.nombre, a.ruta, a.tamano_bytes, a.fecha_remota, a.duracion_seg, a.sha1,
                        (SELECT COUNT(*) FROM radio_archivos d WHERE d.sha1 = a.sha1 AND d.id <> a.id) AS duplicados
                    FROM radio_archivos a WHERE a.carpeta = ? ORDER BY a.nombre");
            $stmt->execute([$carpeta]);
            $archivos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($archivos as &$a) {
                $a['tamano'] = radioFormatoBytes($a['tamano_bytes']);
                $a['duplicados'] = $a['sha1'] ? (int)$a['duplicados'] : 0;
            }
            responder(['success' => true, 'carpeta' => $carpeta, 'archivos' => $archivos]);

        /* ---------- Duplicados (contenido idéntico) ---------- */
        case 'duplicados':
            $sql = "SELECT a.sha1, a.id, a.ruta, a.carpeta, a.nombre, a.tamano_bytes, a.duracion_seg
                    FROM radio_archivos a
                    JOIN (SELECT sha1 FROM radio_archivos WHERE sha1 IS NOT NULL AND sha1 <> '' GROUP BY sha1 HAVING COUNT(*) > 1) d ON d.sha1 = a.sha1
                    ORDER BY a.tamano_bytes DESC, a.sha1, a.ruta";
            $grupos = [];
            foreach ($pdo->query($sql) as $r) {
                $r['tamano'] = radioFormatoBytes($r['tamano_bytes']);
                $grupos[$r['sha1']][] = $r;
            }
            $recuperable = 0;
            foreach ($grupos as $g) {
                $recuperable += $g[0]['tamano_bytes'] * (count($g) - 1);
            }
            $pend = (int)$pdo->query("SELECT COUNT(*) FROM radio_archivos WHERE sha1 IS NULL")->fetchColumn();
            responder([
                'success' => true,
                'grupos' => array_values($grupos),
                'recuperable' => radioFormatoBytes($recuperable),
                'sin_indexar' => $pend,
            ]);

        /* ---------- Actividad ---------- */
        case 'auditoria':
            $rows = $pdo->query("SELECT fecha, usuario, accion, detalle FROM radio_auditoria ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
            responder(['success' => true, 'registros' => $rows]);

        /* ---------- Sincronizar catálogo y medir espacio ---------- */
        case 'sincronizar':
            $ftp = (new RadioFTP())->conectar();
            $r = radioSincronizarCatalogo($pdo, $ftp);
            $pend = (int)$pdo->query("SELECT COUNT(*) FROM radio_archivos WHERE sha1 IS NULL")->fetchColumn();
            if ($r['nuevos'] || $r['eliminados']) {
                radioAuditar($pdo, 'sincronizar', "Nuevos: {$r['nuevos']}, quitados: {$r['eliminados']}, total: {$r['archivos']}");
            }
            responder(['success' => true, 'pendientes' => $pend] + $r + ['espacio' => radioResumenEspacio($r['bytes'])]);

        /* ---------- Indexar (huella SHA1 + duración) por lotes ---------- */
        case 'indexar':
            @set_time_limit(300);
            $lote = max(1, min(5, (int)($_POST['lote'] ?? 2)));
            $filas = $pdo->query("SELECT id, ruta FROM radio_archivos WHERE sha1 IS NULL ORDER BY carpeta, nombre LIMIT $lote")->fetchAll(PDO::FETCH_ASSOC);
            $ftp = null; $procesados = 0; $errores = [];
            foreach ($filas as $f) {
                if (!$ftp) $ftp = (new RadioFTP())->conectar();
                $tmp = tempnam(radioTmpDir(), 'radio_');
                try {
                    $ftp->descargar($f['ruta'], $tmp);
                    radioIndexarLocal($pdo, $f['id'], $tmp);
                    $procesados++;
                } catch (Exception $e) {
                    $errores[] = $f['ruta'] . ': ' . $e->getMessage();
                    // marca para no reintentar en bucle: huella vacía especial
                    $pdo->prepare("UPDATE radio_archivos SET sha1 = '', fecha_indexado = NOW() WHERE id = ?")->execute([$f['id']]);
                } finally {
                    @unlink($tmp);
                }
            }
            $pend = (int)$pdo->query("SELECT COUNT(*) FROM radio_archivos WHERE sha1 IS NULL")->fetchColumn();
            responder(['success' => true, 'procesados' => $procesados, 'pendientes' => $pend, 'errores' => $errores]);

        /* ---------- Subir un archivo ---------- */
        case 'subir':
            @set_time_limit(300);
            if (empty($_FILES['archivo'])) {
                throw new Exception('No llegó ningún archivo (revisa upload_max_filesize y post_max_size en php.ini)');
            }
            $f = $_FILES['archivo'];
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $msg = [
                    UPLOAD_ERR_INI_SIZE => 'El archivo supera upload_max_filesize de php.ini',
                    UPLOAD_ERR_FORM_SIZE => 'El archivo es demasiado grande',
                    UPLOAD_ERR_PARTIAL => 'La subida quedó incompleta',
                    UPLOAD_ERR_NO_FILE => 'No se seleccionó archivo',
                ][$f['error']] ?? 'Error al recibir el archivo (código ' . $f['error'] . ')';
                throw new Exception($msg);
            }
            $carpeta = radioValidarCarpeta($_POST['carpeta'] ?? '');
            $nombre = radioLimpiarNombre($f['name']);
            $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
            if ($nombre === '' || !in_array($ext, radioExtensionesPermitidas(), true)) {
                throw new Exception('Formato no permitido. Se aceptan: ' . implode(', ', radioExtensionesPermitidas()));
            }
            $max = radioCfg('RADIO_MAX_ARCHIVO_MB', 30) * 1048576;
            if ($f['size'] > $max) {
                throw new Exception('El archivo supera el máximo de ' . radioCfg('RADIO_MAX_ARCHIVO_MB', 30) . ' MB');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!preg_match('#^(audio/|video/mp4$|application/ogg$)#', $mime)) {
                throw new Exception('El archivo no parece ser audio (tipo detectado: ' . $mime . ')');
            }

            // Duplicado por contenido idéntico
            $sha1 = sha1_file($f['tmp_name']);
            $stmt = $pdo->prepare("SELECT ruta FROM radio_archivos WHERE sha1 = ? LIMIT 1");
            $stmt->execute([$sha1]);
            if ($dup = $stmt->fetchColumn()) {
                responder(['success' => false, 'duplicado' => true, 'message' => 'Ya existe en el servidor: ' . $dup]);
            }

            $ftp = (new RadioFTP())->conectar();

            // Carpeta destino debe existir en la raíz FTP
            if ($carpeta !== '') {
                $existe = false;
                foreach ($ftp->listar(radioRuta('')) as $item) {
                    if ($item['tipo'] === 'dir' && $item['nombre'] === $carpeta) { $existe = true; break; }
                }
                if (!$existe) throw new Exception('La carpeta "' . $carpeta . '" no existe en el servidor');
            }

            // Espacio: medir de nuevo si la última medición tiene más de 10 minutos
            $uso = radioUltimoUso($pdo);
            if (!$uso || strtotime($uso['fecha']) < time() - 600) {
                $r = radioSincronizarCatalogo($pdo, $ftp);
                $uso = ['bytes' => $r['bytes']];
                // repetir la comprobación de duplicado con el catálogo al día (solo si ya estaba indexado)
            }
            $esp = radioResumenEspacio($uso['bytes']);
            if ($f['size'] > $esp['disponible_bytes']) {
                throw new Exception('No hay espacio suficiente: quedan ' . $esp['disponible'] . ' disponibles y el archivo pesa ' . radioFormatoBytes($f['size']) . '. Elimina duplicados o archivos sin uso.');
            }

            $remoto = radioRuta($carpeta, $nombre);
            if ($ftp->existe($remoto)) {
                throw new Exception('Ya hay un archivo con el nombre "' . $nombre . '" en esa carpeta');
            }
            $ftp->subir($f['tmp_name'], $remoto);

            $dur = radioDuracion($f['tmp_name']);
            $stmt = $pdo->prepare("INSERT INTO radio_archivos (ruta, carpeta, nombre, tamano_bytes, fecha_remota, duracion_seg, sha1, fecha_indexado, subido_por, fecha_subida)
                                   VALUES (?, ?, ?, ?, NOW(), ?, ?, NOW(), ?, NOW())
                                   ON DUPLICATE KEY UPDATE tamano_bytes = VALUES(tamano_bytes), duracion_seg = VALUES(duracion_seg), sha1 = VALUES(sha1),
                                   fecha_indexado = NOW(), subido_por = VALUES(subido_por), fecha_subida = NOW()");
            $stmt->execute([$remoto, $carpeta, $nombre, $f['size'], $dur, $sha1, $_SESSION['usuario_id']]);
            radioGuardarUso($pdo, $uso['bytes'] + $f['size']);
            radioAuditar($pdo, 'subir', $remoto . ' (' . radioFormatoBytes($f['size']) . ')');
            responder([
                'success' => true,
                'message' => 'Archivo subido',
                'ruta' => $remoto,
                'duracion_seg' => $dur,
                'espacio' => radioResumenEspacio($uso['bytes'] + $f['size']),
            ]);

        /* ---------- Eliminar un archivo ---------- */
        case 'eliminar':
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM radio_archivos WHERE id = ?");
            $stmt->execute([$id]);
            $a = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$a) throw new Exception('Archivo no encontrado en el catálogo');
            $ftp = (new RadioFTP())->conectar();
            if ($ftp->existe($a['ruta'])) {
                $ftp->eliminar($a['ruta']);
            }
            $pdo->prepare("DELETE FROM radio_archivos WHERE id = ?")->execute([$id]);
            $uso = radioUltimoUso($pdo);
            if ($uso) radioGuardarUso($pdo, max(0, $uso['bytes'] - (int)$a['tamano_bytes']));
            radioAuditar($pdo, 'eliminar', $a['ruta'] . ' (' . radioFormatoBytes($a['tamano_bytes']) . ')');
            responder(['success' => true, 'message' => 'Archivo eliminado']);

        /* ---------- Crear carpeta (lista del AutoDJ) ---------- */
        case 'crear_carpeta':
            $nombre = radioLimpiarNombre($_POST['nombre'] ?? '');
            if ($nombre === '') throw new Exception('Nombre de carpeta no válido');
            $ftp = (new RadioFTP())->conectar();
            $ftp->crearCarpeta(radioRuta($nombre));
            radioAuditar($pdo, 'crear_carpeta', radioRuta($nombre));
            responder(['success' => true, 'message' => 'Carpeta creada. Recuerda crear la lista en el panel de SonicPanel si corresponde.']);

        default:
            http_response_code(400);
            responder(['success' => false, 'message' => 'Acción no válida']);
    }
} catch (Exception $e) {
    responder(['success' => false, 'message' => $e->getMessage()]);
}
