<?php
require_once dirname(__DIR__) . '/session_config.php';
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/auth_functions.php';

// Cargar PHPMailer si está disponible
$phpmailer_available = false;
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    $phpmailer_available = class_exists('PHPMailer\PHPMailer\PHPMailer');
}

// Verificar autenticación
verificarAutenticacion();

// Verificar acceso al módulo de Ofrendas
verificarAccesoModulo('Ofrendas');

// Verificar si el usuario es Administrador del módulo
$esAdministrador = esAdministradorModulo($_SESSION['usuario_id'], 'Ofrendas');

// Verificar si el usuario es admin
$esAdmin = isset($_SESSION['username']) && strtolower($_SESSION['username']) === 'admin';

header('Content-Type: application/json');

try {
    $pdo = conectarDB();
    $action = $_REQUEST['action'] ?? '';
    
    switch ($action) {
        case 'obtener_ofrendas':
            try {
                $stmt = $pdo->prepare("
                    SELECT 
                        o.id,
                        o.monto,
                        o.fecha_ofrenda,
                        o.id_culto,
                        o.estado_ofrenda,
                        c.TIPO_CULTO as tipo_culto
                    FROM ofrendas o
                    LEFT JOIN cultos c ON o.id_culto = c.ID
                    ORDER BY o.fecha_ofrenda DESC, o.id DESC
                ");
                $stmt->execute();
                $ofrendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'ofrendas' => $ofrendas
                ]);
            } catch (PDOException $e) {
                error_log("Error en obtener_ofrendas: " . $e->getMessage());
                throw $e;
            }
            break;
            
        case 'obtener_detalle':
            $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
            
            if (!$id) {
                throw new Exception('ID de ofrenda no proporcionado');
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    o.id,
                    o.monto,
                    o.fecha_ofrenda,
                    o.id_culto,
                    o.estado_ofrenda,
                    o.`20000` as cantidad_20000,
                    o.`10000` as cantidad_10000,
                    o.`5000` as cantidad_5000,
                    o.`2000` as cantidad_2000,
                    o.`1000` as cantidad_1000,
                    o.`500` as cantidad_500,
                    o.`100` as cantidad_100,
                    o.`50` as cantidad_50,
                    o.`10` as cantidad_10,
                    o.observaciones,
                    c.TIPO_CULTO as tipo_culto
                FROM ofrendas o
                LEFT JOIN cultos c ON o.id_culto = c.ID
                WHERE o.id = ?
            ");
            $stmt->execute([$id]);
            $ofrenda = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$ofrenda) {
                throw new Exception('Ofrenda no encontrada');
            }
            
            echo json_encode([
                'success' => true,
                'ofrenda' => $ofrenda
            ]);
            break;
            
        case 'guardar_ofrenda':
            // Solo administradores pueden editar ofrendas
            if (!$esAdministrador) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No tienes permisos para editar ofrendas'
                ]);
                exit();
            }
            $id = intval($_POST['id'] ?? 0);
            $id_culto = intval($_POST['id_culto'] ?? 0);
            $fecha_ofrenda = $_POST['fecha_ofrenda'] ?? '';
            $observaciones = substr(trim($_POST['observaciones'] ?? ''), 0, 300); // Limitar a 300 caracteres
            
            // Obtener cantidades de billetes y monedas
            $cantidades = [
                'cantidad_20000' => intval($_POST['cantidad_20000'] ?? 0),
                'cantidad_10000' => intval($_POST['cantidad_10000'] ?? 0),
                'cantidad_5000' => intval($_POST['cantidad_5000'] ?? 0),
                'cantidad_2000' => intval($_POST['cantidad_2000'] ?? 0),
                'cantidad_1000' => intval($_POST['cantidad_1000'] ?? 0),
                'cantidad_500' => intval($_POST['cantidad_500'] ?? 0),
                'cantidad_100' => intval($_POST['cantidad_100'] ?? 0),
                'cantidad_50' => intval($_POST['cantidad_50'] ?? 0),
                'cantidad_10' => intval($_POST['cantidad_10'] ?? 0)
            ];
            
            // Calcular el monto total
            $montos = [
                'cantidad_20000' => 20000,
                'cantidad_10000' => 10000,
                'cantidad_5000' => 5000,
                'cantidad_2000' => 2000,
                'cantidad_1000' => 1000,
                'cantidad_500' => 500,
                'cantidad_100' => 100,
                'cantidad_50' => 50,
                'cantidad_10' => 10
            ];
            
            $montoTotal = 0;
            foreach ($cantidades as $campo => $cantidad) {
                $montoTotal += $cantidad * $montos[$campo];
            }
            
            if (!$id) {
                throw new Exception('ID de ofrenda no proporcionado');
            }
            
            // Verificar si la ofrenda está bloqueada
            $stmt_check = $pdo->prepare("SELECT estado_ofrenda FROM ofrendas WHERE id = ?");
            $stmt_check->execute([$id]);
            $ofrenda_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
            
            if (!$ofrenda_check) {
                throw new Exception('Ofrenda no encontrada');
            }
            
            if (intval($ofrenda_check['estado_ofrenda']) === 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Esta ofrenda está bloqueada y no se puede editar'
                ]);
                exit();
            }
            
            // Actualizar la ofrenda con monto total, cantidades por denominación y observaciones
            $stmt = $pdo->prepare("
                UPDATE ofrendas 
                SET monto = ?, 
                    fecha_modificacion = NOW(),
                    `20000` = ?,
                    `10000` = ?,
                    `5000` = ?,
                    `2000` = ?,
                    `1000` = ?,
                    `500` = ?,
                    `100` = ?,
                    `50` = ?,
                    `10` = ?,
                    observaciones = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $montoTotal,
                $cantidades['cantidad_20000'],
                $cantidades['cantidad_10000'],
                $cantidades['cantidad_5000'],
                $cantidades['cantidad_2000'],
                $cantidades['cantidad_1000'],
                $cantidades['cantidad_500'],
                $cantidades['cantidad_100'],
                $cantidades['cantidad_50'],
                $cantidades['cantidad_10'],
                $observaciones,
                $id
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Ofrenda guardada exitosamente',
                'monto' => $montoTotal
            ]);
            break;
            
        case 'cambiar_estado':
            // Solo administradores o admin pueden cambiar el estado
            if (!$esAdministrador && !$esAdmin) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No tienes permisos para cambiar el estado de las ofrendas'
                ]);
                exit();
            }
            
            $id = intval($_POST['id'] ?? 0);
            $estado = intval($_POST['estado'] ?? 1);
            
            // Validar que el estado sea 0 o 1
            if ($estado !== 0 && $estado !== 1) {
                throw new Exception('Estado inválido');
            }
            
            if (!$id) {
                throw new Exception('ID de ofrenda no proporcionado');
            }
            
            $stmt = $pdo->prepare("UPDATE ofrendas SET estado_ofrenda = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);
            
            $accion = $estado === 1 ? 'desbloqueada' : 'bloqueada';
            echo json_encode([
                'success' => true,
                'message' => "Ofrenda {$accion} exitosamente"
            ]);
            break;
            
        case 'enviar_correo':
            $id = intval($_POST['id'] ?? 0);
            
            if (!$id) {
                throw new Exception('ID de ofrenda no proporcionado');
            }
            
            // Obtener detalles de la ofrenda
            $stmt = $pdo->prepare("
                SELECT 
                    o.id,
                    o.monto,
                    o.fecha_ofrenda,
                    o.id_culto,
                    o.estado_ofrenda,
                    o.`20000` as cantidad_20000,
                    o.`10000` as cantidad_10000,
                    o.`5000` as cantidad_5000,
                    o.`2000` as cantidad_2000,
                    o.`1000` as cantidad_1000,
                    o.`500` as cantidad_500,
                    o.`100` as cantidad_100,
                    o.`50` as cantidad_50,
                    o.`10` as cantidad_10,
                    o.observaciones,
                    c.TIPO_CULTO as tipo_culto
                FROM ofrendas o
                LEFT JOIN cultos c ON o.id_culto = c.ID
                WHERE o.id = ?
            ");
            $stmt->execute([$id]);
            $ofrenda = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$ofrenda) {
                throw new Exception('Ofrenda no encontrada');
            }
            
            // Buscar personas con rol Pastor o Pastora que tengan correo
            $stmt = $pdo->prepare("
                SELECT 
                    p.ID,
                    p.NOMBRES,
                    p.APELLIDO_PATERNO,
                    p.APELLIDO_MATERNO,
                    p.EMAIL,
                    r.nombre_rol
                FROM personas p
                INNER JOIN roles r ON p.ROL = r.id
                WHERE (r.nombre_rol LIKE '%Pastor%' OR r.nombre_rol LIKE '%Pastora%')
                AND p.EMAIL IS NOT NULL
                AND p.EMAIL != ''
                AND p.EMAIL LIKE '%@%'
            ");
            $stmt->execute();
            $pastores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($pastores)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No se encontraron Pastores o Pastoras con correo electrónico registrado'
                ]);
                exit();
            }
            
            // Agrupar pastores por correo electrónico para evitar duplicados
            $pastoresPorEmail = [];
            foreach ($pastores as $pastor) {
                $email = strtolower(trim($pastor['EMAIL']));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    if (!isset($pastoresPorEmail[$email])) {
                        $pastoresPorEmail[$email] = [];
                    }
                    $nombreCompleto = trim($pastor['NOMBRES'] . ' ' . $pastor['APELLIDO_PATERNO'] . ' ' . ($pastor['APELLIDO_MATERNO'] ?? ''));
                    $pastoresPorEmail[$email][] = $nombreCompleto;
                }
            }
            
            if (empty($pastoresPorEmail)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No se encontraron correos electrónicos válidos'
                ]);
                exit();
            }
            
            // Generar HTML del correo
            $montoFormateado = number_format($ofrenda['monto'], 0, ',', '.');
            $fechaFormateada = date('d/m/Y', strtotime($ofrenda['fecha_ofrenda']));
            
            // Calcular subtotales
            $denominaciones = [
                ['valor' => 20000, 'cantidad' => $ofrenda['cantidad_20000'] ?? 0, 'label' => 'Billetes de $20.000'],
                ['valor' => 10000, 'cantidad' => $ofrenda['cantidad_10000'] ?? 0, 'label' => 'Billetes de $10.000'],
                ['valor' => 5000, 'cantidad' => $ofrenda['cantidad_5000'] ?? 0, 'label' => 'Billetes de $5.000'],
                ['valor' => 2000, 'cantidad' => $ofrenda['cantidad_2000'] ?? 0, 'label' => 'Billetes de $2.000'],
                ['valor' => 1000, 'cantidad' => $ofrenda['cantidad_1000'] ?? 0, 'label' => 'Billetes de $1.000'],
                ['valor' => 500, 'cantidad' => $ofrenda['cantidad_500'] ?? 0, 'label' => 'Monedas de $500'],
                ['valor' => 100, 'cantidad' => $ofrenda['cantidad_100'] ?? 0, 'label' => 'Monedas de $100'],
                ['valor' => 50, 'cantidad' => $ofrenda['cantidad_50'] ?? 0, 'label' => 'Monedas de $50'],
                ['valor' => 10, 'cantidad' => $ofrenda['cantidad_10'] ?? 0, 'label' => 'Monedas de $10']
            ];
            
            $tablaDesglose = '';
            foreach ($denominaciones as $den) {
                if ($den['cantidad'] > 0) {
                    $subtotal = $den['cantidad'] * $den['valor'];
                    $subtotalFormateado = number_format($subtotal, 0, ',', '.');
                    $tablaDesglose .= "
                        <tr>
                            <td style='padding: 8px; border: 1px solid #ddd;'>{$den['label']}</td>
                            <td style='padding: 8px; border: 1px solid #ddd; text-align: center;'>{$den['cantidad']}</td>
                            <td style='padding: 8px; border: 1px solid #ddd; text-align: right;'>$" . $subtotalFormateado . "</td>
                        </tr>";
                }
            }
            
            $html = "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='UTF-8'>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #4CAF50; color: white; padding: 20px; text-align: center; }
                    .content { background-color: #f9f9f9; padding: 20px; }
                    .info-box { background-color: white; padding: 15px; margin: 10px 0; border-left: 4px solid #4CAF50; }
                    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                    th { background-color: #4CAF50; color: white; padding: 10px; text-align: left; }
                    td { padding: 8px; border: 1px solid #ddd; }
                    .total { background-color: #4CAF50; color: white; font-weight: bold; }
                    .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Detalles de Ofrenda</h1>
                    </div>
                    <div class='content'>
                        <div class='info-box'>
                            <p><strong>ID:</strong> {$ofrenda['id']}</p>
                            <p><strong>Fecha:</strong> {$fechaFormateada}</p>
                            <p><strong>Tipo de Culto:</strong> " . htmlspecialchars($ofrenda['tipo_culto'] ?? 'N/A') . "</p>
                            <p><strong>Monto Total:</strong> <span style='font-size: 18px; color: #4CAF50; font-weight: bold;'>$" . $montoFormateado . "</span></p>
                        </div>
                        
                        <h3>Desglose de Billetes y Monedas</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th style='padding: 10px; border: 1px solid #ddd;'>Denominación</th>
                                    <th style='padding: 10px; border: 1px solid #ddd; text-align: center;'>Cantidad</th>
                                    <th style='padding: 10px; border: 1px solid #ddd; text-align: right;'>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$tablaDesglose}
                            </tbody>
                            <tfoot>
                                <tr class='total'>
                                    <td colspan='2' style='padding: 10px; text-align: right;'><strong>TOTAL:</strong></td>
                                    <td style='padding: 10px; text-align: right;'>$" . $montoFormateado . "</td>
                                </tr>
                            </tfoot>
                        </table>";
            
            if (!empty($ofrenda['observaciones'])) {
                $html .= "
                        <div class='info-box'>
                            <p><strong>Observaciones:</strong></p>
                            <p>" . nl2br(htmlspecialchars($ofrenda['observaciones'])) . "</p>
                        </div>";
            }
            
            $html .= "
                    </div>
                    <div class='footer'>
                        <p>Sistema de Control de Asistencias - SISCDA</p>
                        <p>Este correo fue generado automáticamente</p>
                    </div>
                </div>
            </body>
            </html>";
            
            // Enviar correo a cada pastor/pastora
            $asunto = "Detalles de Ofrenda - " . $fechaFormateada;
            
            $enviados = 0;
            $errores = [];
            $detallesErrores = [];
            
            // Verificar si PHPMailer está disponible y la configuración de SMTP está completa
            if ($phpmailer_available && defined('SMTP_PASS') && !empty(SMTP_PASS)) {
                // Usar PHPMailer con SMTP de Gmail
                // Enviar un correo por cada dirección de correo única (agrupando nombres)
                foreach ($pastoresPorEmail as $email => $nombres) {
                    // Si hay múltiples pastores con el mismo correo, usar el primer nombre para el saludo
                    // pero mencionar todos en el correo si es necesario
                    $nombrePrincipal = $nombres[0];
                    $todosLosNombres = implode(', ', $nombres);
                    
                    try {
                            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                        
                        // Habilitar depuración SMTP (solo para desarrollo, desactivar en producción)
                        // $mail->SMTPDebug = 2; // Descomentar para ver detalles de depuración
                        
                        // Configuración del servidor SMTP
                        $mail->isSMTP();
                        $mail->Host = SMTP_HOST;
                        $mail->SMTPAuth = true;
                        $mail->Username = SMTP_USER;
                        $mail->Password = SMTP_PASS;
                        
                        // Intentar primero con STARTTLS (puerto 587)
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = SMTP_PORT;
                        
                        // Configuraciones adicionales para mejorar compatibilidad
                        $mail->SMTPOptions = array(
                            'ssl' => array(
                                'verify_peer' => false,
                                'verify_peer_name' => false,
                                'allow_self_signed' => true
                            )
                        );
                        
                        $mail->CharSet = 'UTF-8';
                        $mail->Encoding = 'base64';
                        
                        // Remitente
                        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                        $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                        
                        // Destinatario (usar el nombre principal, o todos si hay múltiples)
                        $nombreDestinatario = count($nombres) > 1 ? $todosLosNombres : $nombrePrincipal;
                        $mail->addAddress($email, $nombreDestinatario);
                        
                        // Contenido
                        $mail->isHTML(true);
                        $mail->Subject = $asunto;
                        $mail->Body = $html;
                        $mail->AltBody = strip_tags($html);
                        
                        $mail->send();
                        $enviados++;
                    } catch (\PHPMailer\PHPMailer\Exception $e) {
                        $errorMsg = $mail->ErrorInfo;
                        $nombresError = count($nombres) > 1 ? $todosLosNombres : $nombrePrincipal;
                        $errores[] = $nombresError . ' (' . $email . ')';
                        $detallesErrores[] = $nombresError . ': ' . $errorMsg;
                        error_log("Error al enviar correo a {$email}: " . $errorMsg);
                            
                        // Si falla con STARTTLS, intentar con SSL (puerto 465)
                        if (strpos($errorMsg, 'Could not authenticate') !== false && SMTP_PORT == 587) {
                            try {
                                $mail2 = new \PHPMailer\PHPMailer\PHPMailer(true);
                                $mail2->isSMTP();
                                $mail2->Host = SMTP_HOST;
                                $mail2->SMTPAuth = true;
                                $mail2->Username = SMTP_USER;
                                $mail2->Password = SMTP_PASS;
                                $mail2->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                                $mail2->Port = 465;
                                $mail2->SMTPOptions = array(
                                    'ssl' => array(
                                        'verify_peer' => false,
                                        'verify_peer_name' => false,
                                        'allow_self_signed' => true
                                    )
                                );
                                $mail2->CharSet = 'UTF-8';
                                $mail2->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                                $mail2->addAddress($email, $nombreDestinatario);
                                $mail2->isHTML(true);
                                $mail2->Subject = $asunto;
                                $mail2->Body = $html;
                                $mail2->AltBody = strip_tags($html);
                                $mail2->send();
                                $enviados++;
                                // Remover del array de errores si se envió exitosamente
                                array_pop($errores);
                                array_pop($detallesErrores);
                            } catch (\PHPMailer\PHPMailer\Exception $e2) {
                                // Si también falla con SSL, mantener el error original
                            }
                        }
                    }
                }
            } else {
                // Fallback: usar mail() nativo si PHPMailer no está disponible o no está configurado
                $hostname = 'localhost.localdomain';
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                $headers .= "From: " . (defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'SISCDA') . " <" . (defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : 'noreply@localhost.localdomain') . ">\r\n";
                $headers .= "Reply-To: " . (defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : 'noreply@localhost.localdomain') . "\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
                
                // Enviar un correo por cada dirección de correo única (evitar duplicados)
                foreach ($pastoresPorEmail as $email => $nombres) {
                    $nombreDestinatario = count($nombres) > 1 ? implode(', ', $nombres) : $nombres[0];
                    
                    $parametrosAdicionales = "-f " . (defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : 'noreply@localhost.localdomain');
                    $resultado = @mail($email, $asunto, $html, $headers, $parametrosAdicionales);
                    
                    if ($resultado) {
                        $enviados++;
                    } else {
                        $errorInfo = error_get_last();
                        $mensajeError = isset($errorInfo['message']) ? $errorInfo['message'] : 'Error desconocido';
                        $errores[] = $nombreDestinatario . ' (' . $email . ')';
                        $detallesErrores[] = $nombreDestinatario . ': ' . $mensajeError;
                    }
                }
            }
            
            $totalPastores = count($pastores);
            $correosUnicos = count($pastoresPorEmail);
            
            $mensaje = "Se enviaron " . $enviados . " correo(s) exitosamente";
            
            // Informar si se agruparon correos duplicados
            if ($totalPastores > $correosUnicos) {
                $mensaje .= " a " . $correosUnicos . " dirección(es) única(s)";
                $mensaje .= " (se agruparon " . ($totalPastores - $correosUnicos) . " correo(s) duplicado(s))";
            }
            $mensaje .= ".";
            
            // Agregar información sobre el método usado
            if ($phpmailer_available && defined('SMTP_PASS') && !empty(SMTP_PASS)) {
                $mensaje .= " (Enviado vía Gmail SMTP)";
            } else if (!$phpmailer_available) {
                $mensaje .= "<br><small class='text-warning'>PHPMailer no está disponible. Usando mail() nativo.</small>";
            } else {
                $mensaje .= "<br><small class='text-warning'>La contraseña de Gmail no está configurada. Usando mail() nativo. Configure SMTP_PASS en config.php.</small>";
            }
            
            if (!empty($errores)) {
                $mensaje .= "<br><br><strong>No se pudieron enviar a:</strong> " . implode(', ', $errores);
                if (!empty($detallesErrores)) {
                    $mensaje .= "<br><small>" . implode('<br>', array_slice($detallesErrores, 0, 3)) . "</small>";
                }
            }
            
            echo json_encode([
                'success' => true,
                'message' => $mensaje,
                'enviados' => $enviados,
                'errores' => count($errores),
                'usando_smtp' => ($phpmailer_available && defined('SMTP_PASS') && !empty(SMTP_PASS))
            ]);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
    
} catch (PDOException $e) {
    error_log("Error PDO en ofrendas_actions.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    error_log("SQL State: " . $e->getCode());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error de base de datos: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error en ofrendas_actions.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

