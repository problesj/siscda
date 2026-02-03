<?php
require_once '../session_config.php';
session_start();
require_once '../config.php';
require_once dirname(__DIR__) . '/includes/auth_functions.php';

// Verificar autenticación
verificarAutenticacion();

// Verificar acceso al módulo de Cultos
verificarAccesoModulo('Cultos');

// Verificar si el usuario es Administrador del módulo
$esAdministrador = esAdministradorModulo($_SESSION['usuario_id'], 'Cultos');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    try {
        $pdo = conectarDB();
        
        if ($action == 'crear') {
            // Solo administradores pueden crear
            if (!$esAdministrador) {
                $_SESSION['error'] = 'No tienes permisos para crear cultos';
                header('Location: cultos.php');
                exit();
            }
            $fecha = $_POST['fecha'];
            $tipo_culto = limpiarDatos($_POST['tipo_culto']);
            $observaciones = limpiarDatos($_POST['observaciones']);
            
            $pdo->beginTransaction();
            
            try {
                // Crear el culto
                $stmt = $pdo->prepare("INSERT INTO cultos (FECHA, TIPO_CULTO, OBSERVACIONES, FECHA_CREACION, FECHA_ACTUALIZACION) VALUES (?, ?, ?, NOW(), NOW())");
                $stmt->execute([$fecha, $tipo_culto, $observaciones]);
                $cultoId = $pdo->lastInsertId();
                
                // Crear la ofrenda asociada al culto con todas las denominaciones en 0
                $stmt = $pdo->prepare("INSERT INTO ofrendas (monto, fecha_ofrenda, id_culto, fecha_modificacion, `20000`, `10000`, `5000`, `2000`, `1000`, `500`, `100`, `50`, `10`) VALUES (0, ?, ?, NOW(), 0, 0, 0, 0, 0, 0, 0, 0, 0)");
                $stmt->execute([$fecha, $cultoId]);
                
                // Crear automáticamente el turno de servidor del mismo tipo (solo para tipos que requieren culto)
                $tiposCultoConTurno = ['Estudio Bíblico', 'Oración', 'Central', 'Acción de Gracias', 'Hageo', 'Otro'];
                if (in_array($tipo_culto, $tiposCultoConTurno, true)) {
                    $stmt = $pdo->prepare("INSERT INTO turnos_servidores (TIPO_TURNO, FECHA_TURNO, OBSERVACIONES, FECHA_CREACION, FECHA_ACTUALIZACION) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tipo_culto, $fecha, $observaciones]);
                }
                
                $pdo->commit();
                $_SESSION['success'] = 'Culto creado exitosamente';
            } catch (PDOException $e) {
                $pdo->rollBack();
                throw $e;
            }
        } elseif ($action == 'editar') {
            // Solo administradores pueden editar
            if (!$esAdministrador) {
                $_SESSION['error'] = 'No tienes permisos para editar cultos';
                header('Location: cultos.php');
                exit();
            }
            $id = $_POST['id'];
            $fecha = $_POST['fecha'];
            $tipo_culto = limpiarDatos($_POST['tipo_culto']);
            $observaciones = limpiarDatos($_POST['observaciones']);
            
            $stmt = $pdo->prepare("UPDATE cultos SET FECHA = ?, TIPO_CULTO = ?, OBSERVACIONES = ?, FECHA_ACTUALIZACION = NOW() WHERE ID = ?");
            $stmt->execute([$fecha, $tipo_culto, $observaciones, $id]);
            
            $_SESSION['success'] = 'Culto actualizado exitosamente';
        }
        
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    
    header('Location: cultos.php');
    exit();
    
} elseif ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $action = $_GET['action'] ?? '';
    
    if ($action == 'obtener') {
        $id = $_GET['id'] ?? 0;
        
        try {
            $pdo = conectarDB();
            $stmt = $pdo->prepare("SELECT * FROM cultos WHERE ID = ?");
            $stmt->execute([$id]);
            $culto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($culto) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'culto' => $culto
                ]);
            } else {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Culto no encontrado'
                ]);
            }
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Error al obtener el culto: ' . $e->getMessage()
            ]);
        }
        exit();
        
    } elseif ($action == 'eliminar') {
        // Solo administradores pueden eliminar
        if (!$esAdministrador) {
            $_SESSION['error'] = 'No tienes permisos para eliminar cultos';
            header('Location: cultos.php');
            exit();
        }
        $id = (int)$_GET['id'];
        if (!$id) {
            $_SESSION['error'] = 'ID de culto no válido';
            header('Location: cultos.php');
            exit();
        }
        try {
            $pdo = conectarDB();
            $pdo->beginTransaction();
            // Obtener fecha y tipo del culto para borrar el turno asociado
            $stmt = $pdo->prepare("SELECT FECHA, TIPO_CULTO FROM cultos WHERE ID = ?");
            $stmt->execute([$id]);
            $culto = $stmt->fetch(PDO::FETCH_ASSOC);
            // 1. Asistencias del culto
            $stmt = $pdo->prepare("DELETE FROM asistencias WHERE CULTO_ID = ?");
            $stmt->execute([$id]);
            // 2. Asistencias de visitas del culto
            $stmt = $pdo->prepare("DELETE FROM asistencias_visitas WHERE CULTO_ID = ?");
            $stmt->execute([$id]);
            // 3. Ofrenda(s) del culto
            $stmt = $pdo->prepare("DELETE FROM ofrendas WHERE id_culto = ?");
            $stmt->execute([$id]);
            // 4. Turno de servidor del mismo tipo y fecha (y sus dependencias)
            if ($culto) {
                $stmt = $pdo->prepare("SELECT ID FROM turnos_servidores WHERE FECHA_TURNO = ? AND TIPO_TURNO = ?");
                $stmt->execute([$culto['FECHA'], $culto['TIPO_CULTO']]);
                while ($turno = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $turnoId = (int)$turno['ID'];
                    $pdo->prepare("DELETE FROM asistencias_servidores WHERE ID_TURNO = ?")->execute([$turnoId]);
                    $pdo->prepare("DELETE FROM turnos_asignados WHERE ID_TURNO = ?")->execute([$turnoId]);
                    $pdo->prepare("DELETE FROM turnos_servidores WHERE ID = ?")->execute([$turnoId]);
                }
            }
            // 5. Culto
            $stmt = $pdo->prepare("DELETE FROM cultos WHERE ID = ?");
            $stmt->execute([$id]);
            $pdo->commit();
            $_SESSION['success'] = 'Culto eliminado exitosamente (incl. ofrenda y turno asociados)';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
        }
        header('Location: cultos.php');
        exit();
        
    } elseif ($action == 'obtener_cultos') {
        header('Content-Type: application/json');
        
        // Log para depuración
        error_log("obtener_cultos - Fecha desde: " . ($_GET['filtro_fecha_desde'] ?? 'vacío'));
        error_log("obtener_cultos - Fecha hasta: " . ($_GET['filtro_fecha_hasta'] ?? 'vacío'));
        error_log("obtener_cultos - Tipo: " . ($_GET['filtro_tipo'] ?? 'vacío'));
        
        try {
            $pdo = conectarDB();
            
            // Obtener parámetros de filtro y limpiar
            $filtro_fecha_desde = trim($_GET['filtro_fecha_desde'] ?? '');
            $filtro_fecha_hasta = trim($_GET['filtro_fecha_hasta'] ?? '');
            $filtro_tipo = trim($_GET['filtro_tipo'] ?? '');
            
            // Si las fechas están vacías, establecer valores por defecto
            if (empty($filtro_fecha_desde)) {
                $filtro_fecha_desde = date('Y-m-d', strtotime('-1 month'));
            }
            if (empty($filtro_fecha_hasta)) {
                $filtro_fecha_hasta = date('Y-m-d');
            }
            
            // Log para depuración después de establecer valores por defecto
            error_log("obtener_cultos - Fecha desde (procesada): " . $filtro_fecha_desde);
            error_log("obtener_cultos - Fecha hasta (procesada): " . $filtro_fecha_hasta);
            
            // Construir consulta con filtros
            $sql = "SELECT c.*, COUNT(DISTINCT a.PERSONA_ID) as asistentes 
                    FROM cultos c 
                    LEFT JOIN asistencias a ON c.ID = a.CULTO_ID";
            
            $where = [];
            $params = [];
            
            // SIEMPRE aplicar filtros de fecha (ya tienen valores por defecto si estaban vacíos)
            $where[] = "c.FECHA >= ?";
            $params[] = $filtro_fecha_desde;
            
            $where[] = "c.FECHA <= ?";
            $params[] = $filtro_fecha_hasta;
            
            if (!empty($filtro_tipo)) {
                $where[] = "c.TIPO_CULTO = ?";
                $params[] = $filtro_tipo;
            }
            
            // SIEMPRE hay condiciones WHERE porque siempre aplicamos filtros de fecha
            $sql .= " WHERE " . implode(" AND ", $where);
            
            $sql .= " GROUP BY c.ID ORDER BY c.FECHA DESC, c.FECHA_CREACION DESC";
            
            // Log para depuración - mostrar valores reales de los parámetros
            error_log("obtener_cultos - Parámetro fecha_desde: " . $params[0]);
            error_log("obtener_cultos - Parámetro fecha_hasta: " . $params[1]);
            if (count($params) > 2) {
                error_log("obtener_cultos - Parámetro tipo: " . $params[2]);
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $cultos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Log para depuración después de ejecutar
            error_log("obtener_cultos - Cultos encontrados: " . count($cultos));
            
            // Si no hay cultos, verificar si hay cultos fuera del rango
            if (count($cultos) == 0) {
                $stmtTotal = $pdo->query("SELECT COUNT(*) as total FROM cultos");
                $totalCultos = $stmtTotal->fetch(PDO::FETCH_ASSOC);
                error_log("obtener_cultos - Total de cultos en BD: " . ($totalCultos['total'] ?? 0));
                
                // Verificar rango de fechas en la BD
                $stmtRango = $pdo->query("SELECT MIN(FECHA) as min_fecha, MAX(FECHA) as max_fecha FROM cultos");
                $rango = $stmtRango->fetch(PDO::FETCH_ASSOC);
                error_log("obtener_cultos - Rango de fechas en BD - Min: " . ($rango['min_fecha'] ?? 'N/A') . ", Max: " . ($rango['max_fecha'] ?? 'N/A'));
            } else {
                // Log del primer culto encontrado para verificar las fechas
                $primerCulto = $cultos[0];
                error_log("obtener_cultos - Primer culto encontrado - ID: " . ($primerCulto['ID'] ?? 'N/A') . ", FECHA: " . ($primerCulto['FECHA'] ?? 'N/A'));
            }
            
            // Obtener tipos de culto únicos para el filtro
            $stmtTipos = $pdo->query("SELECT DISTINCT TIPO_CULTO FROM cultos WHERE TIPO_CULTO IS NOT NULL AND TIPO_CULTO != '' ORDER BY TIPO_CULTO");
            $tipos = $stmtTipos->fetchAll(PDO::FETCH_COLUMN);
            
            echo json_encode([
                'success' => true,
                'cultos' => $cultos,
                'tipos' => $tipos
            ]);
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Error al obtener los cultos: ' . $e->getMessage()
            ]);
        }
        exit();
    }
}
?>
