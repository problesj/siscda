<?php
require_once dirname(__DIR__) . '/session_config.php';
session_start();
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/auth_functions.php';

verificarAutenticacion();
verificarAccesoModulo('Servidores');

$esAdministrador = esAdministradorModulo($_SESSION['usuario_id'], 'Servidores');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'listar_servidores') {
        header('Content-Type: application/json');
        try {
            $pdo = conectarDB();
            $sql = "SELECT s.ID, s.ID_PERSONA, s.FECHA_INCORPORACION, s.FECHA_BAJA, s.ESTADO,
                    p.NOMBRES, p.APELLIDO_PATERNO, p.APELLIDO_MATERNO
                    FROM servidores s
                    INNER JOIN personas p ON s.ID_PERSONA = p.ID
                    ORDER BY p.APELLIDO_PATERNO ASC, p.APELLIDO_MATERNO ASC, p.NOMBRES ASC";
            $stmt = $pdo->query($sql);
            $servidores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'servidores' => $servidores]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'ver_servidor') {
        header('Content-Type: application/json');
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); exit; }
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("SELECT s.*, p.NOMBRES, p.APELLIDO_PATERNO, p.APELLIDO_MATERNO FROM servidores s INNER JOIN personas p ON s.ID_PERSONA = p.ID WHERE s.ID = ?");
            $stmt->execute([$id]);
            $servidor = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$servidor) { echo json_encode(['success' => false, 'message' => 'No encontrado']); exit; }
            echo json_encode(['success' => true, 'servidor' => $servidor]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'personas_sin_servidor') {
        header('Content-Type: application/json');
        try {
            $pdo = conectarDB();
            $stmt = $pdo->query("SELECT p.ID, p.NOMBRES, p.APELLIDO_PATERNO, p.APELLIDO_MATERNO FROM personas p
                WHERE p.ID NOT IN (SELECT ID_PERSONA FROM servidores WHERE ESTADO = 1)
                ORDER BY p.APELLIDO_PATERNO, p.NOMBRES");
            $personas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'personas' => $personas]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'buscar_personas') {
        header('Content-Type: application/json');
        $q = trim($_GET['q'] ?? '');
        try {
            $pdo = conectarDB();
            $sql = "SELECT p.ID, p.NOMBRES, p.APELLIDO_PATERNO, p.APELLIDO_MATERNO FROM personas p
                WHERE p.ID NOT IN (SELECT ID_PERSONA FROM servidores WHERE ESTADO = 1)";
            $params = [];
            if ($q !== '') {
                $term = '%' . $q . '%';
                $sql .= " AND (p.NOMBRES LIKE ? OR p.APELLIDO_PATERNO LIKE ? OR p.APELLIDO_MATERNO LIKE ?";
                $params = [$term, $term, $term];
                if (ctype_digit($q)) {
                    $sql .= " OR p.ID = ?)";
                    $params[] = (int)$q;
                } else {
                    $sql .= ")";
                }
            }
            $sql .= " ORDER BY p.APELLIDO_PATERNO, p.NOMBRES LIMIT 50";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $personas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'personas' => $personas]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'servidores_activos') {
        header('Content-Type: application/json');
        try {
            $pdo = conectarDB();
            $stmt = $pdo->query("SELECT s.ID_PERSONA, p.NOMBRES, p.APELLIDO_PATERNO, p.APELLIDO_MATERNO
                FROM servidores s
                INNER JOIN personas p ON s.ID_PERSONA = p.ID
                WHERE s.ESTADO = 1
                ORDER BY p.APELLIDO_PATERNO, p.NOMBRES");
            $servidores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'servidores' => $servidores]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'listar_turnos') {
        header('Content-Type: application/json');
        try {
            $pdo = conectarDB();
            $stmt = $pdo->query("SELECT ID, TIPO_TURNO, FECHA_TURNO, OBSERVACIONES, FECHA_CREACION, FECHA_ACTUALIZACION FROM turnos_servidores ORDER BY FECHA_TURNO DESC, ID DESC");
            $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'turnos' => $turnos]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'listar_turnos_para_asistencia') {
        header('Content-Type: application/json');
        $filtro_fecha_desde = trim($_GET['filtro_fecha_desde'] ?? '');
        $filtro_fecha_hasta = trim($_GET['filtro_fecha_hasta'] ?? '');
        $filtro_tipo = trim($_GET['filtro_tipo'] ?? '');
        if (empty($filtro_fecha_desde)) $filtro_fecha_desde = date('Y-m-d', strtotime('-1 month'));
        if (empty($filtro_fecha_hasta)) $filtro_fecha_hasta = date('Y-m-d');
        try {
            $pdo = conectarDB();
            $sql = "SELECT ts.ID, ts.TIPO_TURNO, ts.FECHA_TURNO, ts.OBSERVACIONES, ts.FECHA_CREACION, ts.FECHA_ACTUALIZACION,
                    (SELECT COUNT(*) FROM asistencias_servidores a WHERE a.ID_TURNO = ts.ID) as asistentes
                    FROM turnos_servidores ts
                    WHERE ts.FECHA_TURNO >= ? AND ts.FECHA_TURNO <= ?";
            $params = [$filtro_fecha_desde, $filtro_fecha_hasta];
            if ($filtro_tipo !== '') {
                $sql .= " AND ts.TIPO_TURNO = ?";
                $params[] = $filtro_tipo;
            }
            $sql .= " ORDER BY ts.FECHA_TURNO DESC, ts.ID DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $turnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmtTipos = $pdo->query("SELECT DISTINCT TIPO_TURNO FROM turnos_servidores WHERE TIPO_TURNO IS NOT NULL AND TIPO_TURNO != '' ORDER BY TIPO_TURNO");
            $tipos = $stmtTipos->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode(['success' => true, 'turnos' => $turnos, 'tipos' => $tipos]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'ver_turno') {
        header('Content-Type: application/json');
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) { echo json_encode(['success' => false, 'message' => 'ID requerido']); exit; }
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("SELECT * FROM turnos_servidores WHERE ID = ?");
            $stmt->execute([$id]);
            $turno = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$turno) { echo json_encode(['success' => false, 'message' => 'No encontrado']); exit; }
            $stmtAsig = $pdo->prepare("SELECT ta.ID_PERSONA, ta.ROL, p.NOMBRES, p.APELLIDO_PATERNO, p.APELLIDO_MATERNO
                FROM turnos_asignados ta
                INNER JOIN personas p ON ta.ID_PERSONA = p.ID
                WHERE ta.ID_TURNO = ?");
            $stmtAsig->execute([$id]);
            $turno['asignados'] = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'turno' => $turno]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'listar_asistencias_servidores') {
        header('Content-Type: application/json');
        try {
            $pdo = conectarDB();
            $fecha = trim($_GET['fecha'] ?? '');
            $sql = "SELECT a.ID_TURNO, a.ID_PERSONA, a.ID_USUARIO,
                    ts.TIPO_TURNO, ts.FECHA_TURNO,
                    CONCAT(p.NOMBRES, ' ', COALESCE(p.APELLIDO_PATERNO,''), ' ', COALESCE(p.APELLIDO_MATERNO,'')) as NOMBRE_PERSONA,
                    u.USERNAME
                    FROM asistencias_servidores a
                    LEFT JOIN turnos_servidores ts ON a.ID_TURNO = ts.ID
                    LEFT JOIN personas p ON a.ID_PERSONA = p.ID
                    LEFT JOIN usuarios u ON a.ID_USUARIO = u.USUARIO_ID
                    WHERE 1=1";
            $params = [];
            if ($fecha !== '') {
                $sql .= " AND ts.FECHA_TURNO = ?";
                $params[] = $fecha;
            }
            $sql .= " ORDER BY ts.FECHA_TURNO DESC, a.ID_TURNO, a.ID_PERSONA";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $asistencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'asistencias' => $asistencias]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'listar_servidores_asistencia_turno') {
        header('Content-Type: application/json');
        $id_turno = (int)($_GET['id_turno'] ?? 0);
        if (!$id_turno) { echo json_encode(['success' => false, 'message' => 'ID de turno requerido']); exit; }
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("SELECT s.ID_PERSONA, p.NOMBRES, p.APELLIDO_PATERNO, p.APELLIDO_MATERNO,
                    (SELECT 1 FROM asistencias_servidores a WHERE a.ID_TURNO = ? AND a.ID_PERSONA = s.ID_PERSONA LIMIT 1) as asistio
                FROM servidores s
                INNER JOIN personas p ON s.ID_PERSONA = p.ID
                WHERE s.ESTADO = 1
                ORDER BY p.APELLIDO_PATERNO, p.NOMBRES");
            $stmt->execute([$id_turno]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $servidores = array_map(function ($r) {
                return [
                    'ID_PERSONA' => (int)$r['ID_PERSONA'],
                    'NOMBRES' => $r['NOMBRES'],
                    'APELLIDO_PATERNO' => $r['APELLIDO_PATERNO'],
                    'APELLIDO_MATERNO' => $r['APELLIDO_MATERNO'],
                    'asistio' => (bool)($r['asistio'] ?? 0)
                ];
            }, $rows);
            echo json_encode(['success' => true, 'servidores' => $servidores]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'alta_servidor') {
        if (!$esAdministrador) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permiso']);
            exit;
        }
        $id_persona = (int)($_POST['id_persona'] ?? 0);
        $fecha_incorporacion = trim($_POST['fecha_incorporacion'] ?? '');
        if (!$id_persona || !$fecha_incorporacion) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Persona y fecha de incorporación requeridos']);
            exit;
        }
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("INSERT INTO servidores (ID_PERSONA, FECHA_INCORPORACION, ESTADO) VALUES (?, ?, 1)");
            $stmt->execute([$id_persona, $fecha_incorporacion]);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Servidor dado de alta correctamente']);
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'baja_servidor') {
        if (!$esAdministrador) {
            $_SESSION['error'] = 'Sin permiso';
            header('Location: servidores.php');
            exit;
        }
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { $_SESSION['error'] = 'ID requerido'; header('Location: servidores.php'); exit; }
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("UPDATE servidores SET FECHA_BAJA = CURDATE(), ESTADO = 0 WHERE ID = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = 'Servidor dado de baja correctamente';
        } catch (PDOException $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: servidores.php');
        exit;
    }
    
    if ($action === 'alta_nueva_servidor') {
        if (!$esAdministrador) {
            $_SESSION['error'] = 'Sin permiso';
            header('Location: servidores.php');
            exit;
        }
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { $_SESSION['error'] = 'ID requerido'; header('Location: servidores.php'); exit; }
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("UPDATE servidores SET ESTADO = 1, FECHA_BAJA = NULL, FECHA_INCORPORACION = CURDATE() WHERE ID = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = 'Servidor dado de alta nuevamente correctamente';
        } catch (PDOException $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: servidores.php');
        exit;
    }
    
    if ($action === 'borrar_servidor') {
        if (!$esAdministrador) {
            $_SESSION['error'] = 'Sin permiso';
            header('Location: servidores.php');
            exit;
        }
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { $_SESSION['error'] = 'ID requerido'; header('Location: servidores.php'); exit; }
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("SELECT ID_PERSONA FROM servidores WHERE ID = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $_SESSION['error'] = 'Servidor no encontrado';
                header('Location: servidores.php');
                exit;
            }
            $id_persona = (int)$row['ID_PERSONA'];
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM asistencias_servidores WHERE ID_PERSONA = ?")->execute([$id_persona]);
            $pdo->prepare("DELETE FROM turnos_asignados WHERE ID_PERSONA = ?")->execute([$id_persona]);
            $pdo->prepare("DELETE FROM servidores WHERE ID = ?")->execute([$id]);
            $pdo->commit();
            $_SESSION['success'] = 'Servidor eliminado correctamente';
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
        }
        header('Location: servidores.php');
        exit;
    }
    
    $rolesPermitidos = ['Pasillo', 'Puerta', 'Altar', 'Negocio', 'Aseo', 'Evangelismo', 'Otro'];
    $tiposTurnoQueRequierenCulto = ['Estudio Bíblico', 'Oración', 'Central', 'Acción de Gracias', 'Hageo', 'Otro'];
    
    if ($action === 'crear_turno') {
        if (!$esAdministrador) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permiso']);
            exit;
        }
        $tipo_turno = limpiarDatos($_POST['tipo_turno'] ?? '');
        $fecha_turno = trim($_POST['fecha_turno'] ?? '');
        $observaciones = limpiarDatos($_POST['observaciones'] ?? '');
        if (!$tipo_turno || !$fecha_turno) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Tipo y fecha requeridos']);
            exit;
        }
        if (in_array($tipo_turno, $tiposTurnoQueRequierenCulto, true)) {
            try {
                $pdo = conectarDB();
                $stmt = $pdo->prepare("SELECT 1 FROM cultos WHERE FECHA = ? AND TIPO_CULTO = ? LIMIT 1");
                $stmt->execute([$fecha_turno, $tipo_turno]);
                if (!$stmt->fetch()) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Para este tipo de turno debe existir primero un culto con la misma fecha y tipo. Cree el culto en el módulo Cultos.']);
                    exit;
                }
            } catch (PDOException $e) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
        }
        try {
            $pdo = conectarDB();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO turnos_servidores (TIPO_TURNO, FECHA_TURNO, OBSERVACIONES, FECHA_CREACION, FECHA_ACTUALIZACION) VALUES (?, ?, ?, NOW(), NOW())");
            $stmt->execute([$tipo_turno, $fecha_turno, $observaciones]);
            $id_turno = (int)$pdo->lastInsertId();
            $ids = isset($_POST['asignaciones_id_persona']) ? (array)$_POST['asignaciones_id_persona'] : [];
            $roles = isset($_POST['asignaciones_rol']) ? (array)$_POST['asignaciones_rol'] : [];
            $stmtAsig = $pdo->prepare("INSERT INTO turnos_asignados (ID_TURNO, ID_PERSONA, ROL) VALUES (?, ?, ?)");
            for ($i = 0; $i < count($ids) && $i < count($roles); $i++) {
                $id_p = (int)$ids[$i];
                $rol = trim($roles[$i]);
                if ($id_p > 0 && in_array($rol, $rolesPermitidos, true)) {
                    $stmtAsig->execute([$id_turno, $id_p, $rol]);
                }
            }
            $pdo->commit();
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Turno creado correctamente']);
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'actualizar_turno') {
        if (!$esAdministrador) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Sin permiso']);
            exit;
        }
        $id = (int)($_POST['id'] ?? 0);
        $tipo_turno = limpiarDatos($_POST['tipo_turno'] ?? '');
        $fecha_turno = trim($_POST['fecha_turno'] ?? '');
        $observaciones = limpiarDatos($_POST['observaciones'] ?? '');
        if (!$id || !$tipo_turno || !$fecha_turno) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'ID, tipo y fecha requeridos']);
            exit;
        }
        if (in_array($tipo_turno, $tiposTurnoQueRequierenCulto, true)) {
            try {
                $pdo = conectarDB();
                $stmt = $pdo->prepare("SELECT 1 FROM cultos WHERE FECHA = ? AND TIPO_CULTO = ? LIMIT 1");
                $stmt->execute([$fecha_turno, $tipo_turno]);
                if (!$stmt->fetch()) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Para este tipo de turno debe existir primero un culto con la misma fecha y tipo. Cree el culto en el módulo Cultos.']);
                    exit;
                }
            } catch (PDOException $e) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
        }
        try {
            $pdo = conectarDB();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE turnos_servidores SET TIPO_TURNO = ?, FECHA_TURNO = ?, OBSERVACIONES = ?, FECHA_ACTUALIZACION = NOW() WHERE ID = ?");
            $stmt->execute([$tipo_turno, $fecha_turno, $observaciones, $id]);
            $stmtDel = $pdo->prepare("DELETE FROM turnos_asignados WHERE ID_TURNO = ?");
            $stmtDel->execute([$id]);
            $ids = isset($_POST['asignaciones_id_persona']) ? (array)$_POST['asignaciones_id_persona'] : [];
            $roles = isset($_POST['asignaciones_rol']) ? (array)$_POST['asignaciones_rol'] : [];
            $stmtAsig = $pdo->prepare("INSERT INTO turnos_asignados (ID_TURNO, ID_PERSONA, ROL) VALUES (?, ?, ?)");
            for ($i = 0; $i < count($ids) && $i < count($roles); $i++) {
                $id_p = (int)$ids[$i];
                $rol = trim($roles[$i]);
                if ($id_p > 0 && in_array($rol, $rolesPermitidos, true)) {
                    $stmtAsig->execute([$id, $id_p, $rol]);
                }
            }
            $pdo->commit();
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Turno actualizado correctamente']);
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'guardar_asistencia_servidor') {
        header('Content-Type: application/json');
        $id_turno = (int)($_POST['id_turno'] ?? 0);
        $id_persona = (int)($_POST['id_persona'] ?? 0);
        $asistio = isset($_POST['asistio']) && $_POST['asistio'] === '1';
        if (!$id_turno || !$id_persona) {
            echo json_encode(['success' => false, 'message' => 'Turno y persona requeridos']);
            exit;
        }
        try {
            $pdo = conectarDB();
            $pdo->beginTransaction();
            $userId = $_SESSION['usuario_id'] ?? 1;
            if ($asistio) {
                $stmtEx = $pdo->prepare("SELECT 1 FROM asistencias_servidores WHERE ID_TURNO = ? AND ID_PERSONA = ? LIMIT 1");
                $stmtEx->execute([$id_turno, $id_persona]);
                if (!$stmtEx->fetch()) {
                    $stmt = $pdo->prepare("INSERT INTO asistencias_servidores (ID_TURNO, ID_PERSONA, ID_USUARIO) VALUES (?, ?, ?)");
                    $stmt->execute([$id_turno, $id_persona, $userId]);
                }
            } else {
                $stmt = $pdo->prepare("DELETE FROM asistencias_servidores WHERE ID_TURNO = ? AND ID_PERSONA = ?");
                $stmt->execute([$id_turno, $id_persona]);
            }
            $stmtTurno = $pdo->prepare("SELECT FECHA_TURNO, TIPO_TURNO FROM turnos_servidores WHERE ID = ?");
            $stmtTurno->execute([$id_turno]);
            $turno = $stmtTurno->fetch(PDO::FETCH_ASSOC);
            if ($turno) {
                $stmtCulto = $pdo->prepare("SELECT ID FROM cultos WHERE FECHA = ? AND TIPO_CULTO = ? LIMIT 1");
                $stmtCulto->execute([$turno['FECHA_TURNO'], $turno['TIPO_TURNO']]);
                $culto = $stmtCulto->fetch(PDO::FETCH_ASSOC);
                if ($culto) {
                    $cultoId = (int)$culto['ID'];
                    if ($asistio) {
                        $stmtEx = $pdo->prepare("SELECT 1 FROM asistencias WHERE PERSONA_ID = ? AND CULTO_ID = ? LIMIT 1");
                        $stmtEx->execute([$id_persona, $cultoId]);
                        if (!$stmtEx->fetch()) {
                            $stmt = $pdo->prepare("INSERT INTO asistencias (PERSONA_ID, CULTO_ID, PRIMERA_VEZ, USUARIO_ID) VALUES (?, ?, 0, ?)");
                            $stmt->execute([$id_persona, $cultoId, $userId]);
                        }
                    } else {
                        $stmt = $pdo->prepare("DELETE FROM asistencias WHERE PERSONA_ID = ? AND CULTO_ID = ?");
                        $stmt->execute([$id_persona, $cultoId]);
                    }
                }
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Asistencia actualizada']);
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

header('Location: servidores.php');
exit;
