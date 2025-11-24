<?php

// ==============================
// CONFIGURACIÓN MEJORADA CON BD
// ==============================
header('Content-Type: application/json');
error_log("=== WHATSAPP BOT CON BD ===");

// CONFIGURACIÓN WHATSAPP
$WHATSAPP_TOKEN = "EAALlLOtvyFABQMFK53aqFKryA0XF0geFrJugqVZAreHTMPZCB1xGpIx9fa0GzOFO8UdqmBH5ZAywPeyDBQLgbQtI3ZCusmSYT5v1oOk1XB6BQRMig1zYwAHgGEMvNWKCyJR0g9a6kT0SrZBAfLZBxAZBn4ZCBLcFpH1nejeoDhdEXiUobxaN3nBfE4yIYsdWhV824rRr4UBdco9aIjmHWtrpSWBZAuLPAKjRFUa7VhecXS3X4I4iZAOiZBSQQX1mKIdL1a4BZBiYSwZBeoInSOAAJIDTdvmER";
$PHONE_NUMBER_ID = "939051305948634";

// CONFIGURACIÓN BASE DE DATOS
$servername = "localhost";
$username = "root";
$password = "";
$database = "crochet";

// ==============================
// 1. CONEXIÓN A BASE DE DATOS
// ==============================
function conectarBD() {
    global $servername, $username, $password, $database;
    
    $conn = new mysqli($servername, $username, $password, $database);
    
    if ($conn->connect_error) {
        error_log("❌ ERROR BD: " . $conn->connect_error);
        return null;
    }
    
    error_log("✅ CONEXIÓN BD EXITOSA");
    return $conn;
}

// ==============================
// 2. GUARDAR MENSAJE EN BD
// ==============================
function guardarMensajeBD($telefono, $mensaje, $respuesta) {
    $conn = conectarBD();
    
    if (!$conn) {
        error_log("❌ No se pudo conectar a BD para guardar mensaje");
        return false;
    }
    
    // Prepara la consulta
    $stmt = $conn->prepare("INSERT INTO mensajes (telefono, mensaje, respuesta) VALUES (?, ?, ?)");
    
    if (!$stmt) {
        error_log("❌ Error preparando consulta: " . $conn->error);
        $conn->close();
        return false;
    }
    
    $stmt->bind_param("sss", $telefono, $mensaje, $respuesta);
    
    if ($stmt->execute()) {
        error_log("✅ MENSAJE GUARDADO EN BD - Tel: $telefono");
        $stmt->close();
        $conn->close();
        return true;
    } else {
        error_log("❌ ERROR GUARDANDO EN BD: " . $stmt->error);
        $stmt->close();
        $conn->close();
        return false;
    }
}

// ==============================
// 3. VERIFICACIÓN WEBHOOK (GET)
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $verify_token = "MIDOKENVERIFICACION";
    
    if (isset($_GET['hub_verify_token']) && $_GET['hub_verify_token'] === $verify_token) {
        error_log("✅ Webhook verificado exitosamente");
        echo $_GET['hub_challenge'];
        exit;
    } else {
        error_log("❌ Token de verificación incorrecto");
        http_response_code(403);
        echo "Token incorrecto";
        exit;
    }
}

// ==============================
// 4. PROCESAR MENSAJES (POST)
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    
    error_log("📨 Mensaje POST recibido");

    // Guardar log del webhook
    file_put_contents('webhook_debug.txt', date('Y-m-d H:i:s') . " - " . $input . "\n", FILE_APPEND);

    // Validar estructura del mensaje
    if (!isset($data['entry'][0]['changes'][0]['value']['messages'][0])) {
        error_log("ℹ️  Webhook sin mensajes de usuario");
        http_response_code(200);
        echo json_encode(['status' => 'ok']);
        exit;
    }

    $message = $data['entry'][0]['changes'][0]['value']['messages'][0];
    $telefono = $message['from'];
    $message_id = $message['id'];
    
    // Obtener texto del mensaje
    if (isset($message['text']['body'])) {
        $texto = strtolower(trim($message['text']['body']));
    } else {
        $texto = '[mensaje sin texto]';
    }

    error_log("👤 Mensaje de: $telefono | Texto: '$texto'");

    // ==============================
    // 5. LÓGICA DEL BOT
    // ==============================
    $respuesta = "";

    switch ($texto) {
        case 'hola':
        case 'hola!':
        case 'hola bot':
        case 'menu':
            $respuesta = "¡Hola! 👋 Soy tu asistente de *Crochet Magic* 🧶\n\n"
                       . "¿En qué puedo ayudarte? Elige una opción:\n\n"
                       . "1️⃣ *Catálogo* - Ver productos\n"
                       . "2️⃣ *Pedidos* - Consultar estado\n" 
                       . "3️⃣ *Información* - Sobre nosotros\n\n"
                       . "👉 *Escribe el número de tu opción*";
            break;

        case '1':
        case 'catalogo':
        case 'catálogo':
            $respuesta = "🧶 *CATÁLOGO CROCHET MAGIC*\n\n"
                       . "✨ *Muñecos Pequeños* - \$20.000\n"
                       . "🔑 *Llaveros* - \$8.000\n" 
                       . "🎁 *Figuras Personalizadas* - Desde \$45.000\n\n"
                       . "¿Te interesa algún producto?";
            break;

        case '2':
        case 'pedido':
        case 'estado':
            $respuesta = "🔍 *CONSULTA DE PEDIDO*\n\n"
                       . "Para consultar el estado de tu pedido, envíame tu:\n\n"
                       . "📋 *Número de orden* (ej: ORD-123)";
            break;

        case '3':
        case 'info':
        case 'información':
            $respuesta = "ℹ️ *INFORMACIÓN CROCHET MAGIC*\n\n"
                       . "🧶 Figuras tejidas a mano\n"
                       . "⏰ Entrega: 3-7 días\n"
                       . "🚚 Envíos a todo el país";
            break;

        default:
            if ($texto !== '[mensaje sin texto]') {
                $respuesta = "🤔 No entendí. Escribe *HOLA* para ver el menú principal.";
            } else {
                $respuesta = "📎 Veo que enviaste un archivo multimedia.\n\nEscribe *HOLA* para ver el menú.";
            }
            break;
    }

    // ==============================
    // 6. GUARDAR EN BASE DE DATOS
    // ==============================
    if (!empty($respuesta)) {
        $guardado = guardarMensajeBD($telefono, $texto, $respuesta);
        
        if ($guardado) {
            error_log("✅ Mensaje guardado correctamente en BD");
        } else {
            error_log("❌ Falló el guardado en BD");
        }
        
        // Enviar respuesta a WhatsApp
        enviarWhatsApp($telefono, $respuesta, $WHATSAPP_TOKEN, $PHONE_NUMBER_ID);
    }

    http_response_code(200);
    echo json_encode(['status' => 'success', 'guardado_bd' => $guardado ?? false]);
    exit;
}

// ==============================
// 7. FUNCIÓN ENVIAR WHATSAPP
// ==============================
function enviarWhatsApp($telefono, $mensaje, $token, $phone_id) {
    $url = "https://graph.facebook.com/v17.0/{$phone_id}/messages";
    
    $payload = [
        "messaging_product" => "whatsapp",
        "to" => $telefono,
        "type" => "text",
        "text" => ["body" => $mensaje]
    ];

    error_log("🔄 Enviando respuesta a WhatsApp...");

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer $token",
            "Content-Type: application/json"
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    error_log("📨 Respuesta API WhatsApp - HTTP: $http_code");
    return $response;
}

// ==============================
// PÁGINA DE ESTADO CON INFO BD
// ==============================
?>
<!DOCTYPE html>
<html>
<head>
    <title>🤖 Bot WhatsApp - Estado BD</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 50px auto; padding: 20px; }
        .status { padding: 15px; margin: 10px 0; border-radius: 8px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
    </style>
</head>
<body>
    <h1>🧶 Bot WhatsApp - Estado Base de Datos</h1>
    
    <?php
    $conn = conectarBD();
    if ($conn) {
        echo '<div class="status success">✅ Conexión a BD exitosa</div>';
        
        // Verificar tabla mensajes
        $result = $conn->query("SHOW TABLES LIKE 'mensajes'");
        if ($result->num_rows > 0) {
            echo '<div class="status success">✅ Tabla "mensajes" existe</div>';
            
            // Contar mensajes
            $count_result = $conn->query("SELECT COUNT(*) as total FROM mensajes");
            $count = $count_result->fetch_assoc();
            echo '<div class="status info">📊 Total mensajes en BD: ' . $count['total'] . '</div>';
            
            // Mostrar últimos mensajes
            $mensajes = $conn->query("SELECT telefono, mensaje, fecha FROM mensajes ORDER BY fecha DESC LIMIT 5");
            if ($mensajes->num_rows > 0) {
                echo '<div class="status info"><h3>Últimos mensajes:</h3>';
                while($row = $mensajes->fetch_assoc()) {
                    echo '<p><strong>' . $row['telefono'] . '</strong>: ' . $row['mensaje'] . ' (' . $row['fecha'] . ')</p>';
                }
                echo '</div>';
            }
        } else {
            echo '<div class="status error">❌ Tabla "mensajes" NO existe</div>';
        }
        $conn->close();
    } else {
        echo '<div class="status error">❌ Error conectando a BD</div>';
    }
    ?>
    
    <div class="status info">
        <h3>🔧 Para probar:</h3>
        <p>1. Envía "hola" a tu WhatsApp Business</p>
        <p>2. Revisa los logs del servidor</p>
        <p>3. Actualiza esta página para ver los mensajes guardados</p>
    </div>
</body>
</html>
<?php
error_log("=== FIN DEL SCRIPT ===");
?>