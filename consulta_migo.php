<?php
// consulta_migo.php
header('Content-Type: application/json');

// 1. Validar que vengan los datos requeridos
$tipo_crudo = $_GET['tipo'] ?? ''; 
$numero = $_GET['numero'] ?? '';

// Convertimos a minúsculas para evitar errores si el formulario envía 'DNI' o 'RUC'
$tipo = strtolower(trim($tipo_crudo)); 

if (empty($tipo) || empty($numero)) {
    echo json_encode(['success' => false, 'message' => 'Faltan parámetros de búsqueda.']);
    exit;
}

// 2. Configurar tu Token secreto de Migo.pe
$token = 'NL9Lp1cHAXcifsB8VOJbpVjU3mdHhBaB7MuJmiDvlMzSOk4sPot8gxdeGf5d'; // Reemplaza con tu token real de Migo.pe

// 3. Definir la URL correcta según el tipo de documento
if ($tipo === 'dni') {
    $url = 'https://api.migo.pe/api/v1/dni';
} elseif ($tipo === 'ruc') {
    $url = 'https://api.migo.pe/api/v1/ruc';
} else {
    echo json_encode(['success' => false, 'message' => 'Tipo de documento no válido (recibido: ' . $tipo_crudo . ').']);
    exit;
}

// 4. Preparar los datos que Migo requiere en formato JSON (POST)
$data = json_encode([
    'token' => $token,
    $tipo  => $numero // Asegura enviar 'dni' o 'ruc' en minúsculas a la API
]);

// 5. Realizar la petición usando cURL de PHP
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json'
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 6. Procesar y unificar la respuesta para tu JavaScript
if ($http_code === 200) {
    $data_res = json_decode($response, true);
    
    if (isset($data_res['success']) && $data_res['success'] == true) {
        if ($tipo === 'dni') {
            echo json_encode([
                'success' => true,
                'nombre'  => $data_res['nombre'],
                'direccion'=> ''
            ]);
        } else { // ruc
            echo json_encode([
                'success' => true,
                'nombre'  => $data_res['nombre_o_razon_social'],
                'direccion'=> $data_res['direccion'] ?? ''
            ]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => $data_res['message'] ?? 'No se encontraron resultados.']);
    }
} else {
    // Si falla, te exponemos el código HTTP para saber exactamente qué dice Migo
    echo json_encode([
        'success' => false, 
        'message' => 'Error de respuesta del servidor externo (Código HTTP: ' . $http_code . '). Verifique sus datos o el saldo de su Token.'
    ]);
}
exit;