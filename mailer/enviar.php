<?php
// Habilitar CORS si es necesario (útil para desarrollo local)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Autoload de Composer
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

// Recoger datos y limpiar (registrante)
$nombre   = htmlspecialchars($_POST['nombre'] ?? '');
$telefono = htmlspecialchars($_POST['telefono'] ?? '');
$correo   = htmlspecialchars($_POST['correo'] ?? '');
$tipo     = htmlspecialchars($_POST['tipo'] ?? '');

// Recoger datos y limpiar (cliente registrado por bróker)
$client_name   = htmlspecialchars($_POST['client_name'] ?? '');
$client_phone = htmlspecialchars($_POST['client_phone'] ?? '');
$client_mail   = htmlspecialchars($_POST['client_mail'] ?? '');

// Validación por flujo
if (empty($tipo)) {
    http_response_code(400);
    echo json_encode(["mensaje" => "El tipo de usuario es obligatorio"]);
    exit;
}

if (empty($nombre) || empty($telefono) || empty($correo)) {
    http_response_code(400);
    echo json_encode(["mensaje" => "Tus datos (nombre, teléfono y correo) son obligatorios"]);
    exit;
}

if ($tipo === 'broker') {
    if (empty($client_name) || empty($client_phone) || empty($client_mail)) {
        http_response_code(400);
        echo json_encode(["mensaje" => "Como bróker debes registrar al menos un cliente (nombre, teléfono y correo)"]);
        exit;
    }
} elseif ($tipo !== 'cliente') {
    http_response_code(400);
    echo json_encode(["mensaje" => "Tipo de usuario inválido"]);
    exit;
}

// Configurar PHPMailer
$mail = new PHPMailer(true);

try {
    // Configuración del servidor SMTP
    $mail->isSMTP();
    $mail->CharSet    = 'UTF-8';
    $mail->Host       = 'smtp.hostinger.com'; // Cambia esto por el servidor SMTP que uses (ej. smtp.hostinger.com)
    $mail->SMTPAuth   = true;
    $mail->Username   = ''; // Cambia por tu correo
    $mail->Password   = '';         // Cambia por tu contraseña
    $mail->SMTPSecure = 'ssl';
    $mail->Port       = 465;

    // Emisor y receptor
    $mail->setFrom('', 'Registro Evento - Lanzamiento Chilpancingo');
    $mail->addAddress('', 'Manager Comercial'); // destinatario: usuario registrado
    $mail->addBCC('', 'Web Developer');

    // Contenido
    $mail->isHTML(true);
    if ($tipo === 'cliente') {
        $mail->Subject = "Registro de Cliente - Lanzamiento Chilpancingo";
        $mail->Body    = "
            <h2>Se ha creado un registro (Cliente):</h2>
            <p><strong>Nombre:</strong> {$nombre}</p>
            <p><strong>Teléfono:</strong> {$telefono}</p>
            <p><strong>Correo:</strong> {$correo}</p>
        ";
    } else {
        $mail->Subject = "Registro vía Bróker - Lanzamiento Chilpancingo";
        $mail->Body    = "
            <h2>Se ha creado un registro vía Broker:</h2>
            <h3>Datos del broker</h3>
            <p><strong>Nombre:</strong> {$nombre}</p>
            <p><strong>Teléfono:</strong> {$telefono}</p>
            <p><strong>Correo:</strong> {$correo}</p>
            <hr/>
            <h3>Datos del cliente (obligatorio)</h3>
            <p><strong>Nombre:</strong> {$client_name}</p>
            <p><strong>Teléfono:</strong> {$client_phone}</p>
            <p><strong>Correo:</strong> {$client_mail}</p>
        ";
    }

    $mail->send();
    echo json_encode(["mensaje" => "Correo enviado exitosamente"]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["mensaje" => "No se pudo enviar el correo. Error: " . $mail->ErrorInfo]);
    error_log("PHPMailer error: " . $mail->ErrorInfo);
}
