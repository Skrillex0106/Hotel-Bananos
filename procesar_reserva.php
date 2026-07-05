<?php
date_default_timezone_set('America/Lima');

// Usar el mismo archivo de conexión que el anterior
include 'config/db.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Asegurarse de que las variables existan
    $id_reserva = $_POST['id_reserva'] ?? null;
    $metodo     = $_POST['metodo_pago'] ?? '';
    $monto      = $_POST['monto_total'] ?? 0;
    $dni        = $_POST['dni'] ?? ''; 
    $referencia = $_POST['referencia'] ?? ''; 
    $nombre_imagen = ""; 

    if (!$id_reserva) {
        die("Error: No se proporcionó un ID de reserva válido.");
    }

    try {
        $pdo->beginTransaction();

        // Subida de imagen
        if (isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] == 0) {
            $carpeta = "assets/img/comprobantes/";
            if (!file_exists($carpeta)) {
                mkdir($carpeta, 0777, true);
            }

            $extension = pathinfo($_FILES['comprobante']['name'], PATHINFO_EXTENSION);
            $nombre_imagen = "RES-" . $id_reserva . "-" . time() . "." . $extension;
            $ruta_final = $carpeta . $nombre_imagen;

            move_uploaded_file($_FILES['comprobante']['tmp_name'], $ruta_final);
        }

        // 1. Insertar en tabla pagos
        $queryPago = "INSERT INTO pagos (id_reserva, metodo_pago, monto, referencia) VALUES (?, ?, ?, ?)";
        $stmtPago = $pdo->prepare($queryPago);
        $stmtPago->execute([$id_reserva, $metodo, $monto, $referencia]);

        // 2. ACTUALIZAR LA RESERVA 
        // NOTA IMPORTANTE: Si te da error aquí, es porque columnas como 'metodo_pago' o 'comprobante_img' NO existen en tu tabla 'reservas' (solo en la de pagos).
        // Si ese es el caso, reduce este UPDATE a: "UPDATE reservas SET estado_reserva = 'Confirmada' WHERE id = ?"
        $queryUpdate = "UPDATE reservas SET 
                        estado_reserva = 'Confirmada', 
                        metodo_pago = ?, 
                        nro_operacion = ?, 
                        comprobante_img = ?,
                        dni = ? 
                        WHERE id = ?";
        $stmtUpdate = $pdo->prepare($queryUpdate);
        $stmtUpdate->execute([$metodo, $referencia, $nombre_imagen, $dni, $id_reserva]);

        $pdo->commit();
        header("Location: exito.php?id=" . $id_reserva);
        exit;
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // ESTO DETECTARÁ EL ERROR EXACTO DE BASE DE DATOS
        die("ERROR EN PROCESAR_RESERVA: " . $e->getMessage());
    }
}
?>