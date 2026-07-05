<?php
// Usar la ruta correcta de tu conexión (ajusta si es config/db.php o includes/conexion.php)
include 'config/db.php'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $dni = $_POST['dni'] ?? '';
    $id_habitacion = $_POST['id_habitacion'] ?? 0;
    $fecha_llegada = $_POST['fecha_llegada'] ?? '';
    $fecha_salida = $_POST['fecha_salida'] ?? '';
    $tipo_comprobante = $_POST['tipo_comprobante'] ?? 'ORDEN'; 

    try {
        // Cálculo de noches y total
        $f_llegada = new DateTime($fecha_llegada);
        $f_salida = new DateTime($fecha_salida);
        $diferencia = $f_llegada->diff($f_salida);
        $noches = $diferencia->days;

        if ($noches <= 0) { 
            $noches = 1; 
        }

        $sqlPrecio = "SELECT precio FROM habitaciones WHERE id = :idh";
        $stmtPrecio = $pdo->prepare($sqlPrecio);
        $stmtPrecio->execute([':idh' => $id_habitacion]);
        $habitacion = $stmtPrecio->fetch();
        
        $precio_por_noche = $habitacion['precio'] ?? 60; 
        $total = $noches * $precio_por_noche; 

    } catch (Exception $e) {
        $total = $_POST['total'] ?? 60;
    }

    try {
        $pdo->beginTransaction();

        // Control de Concurrencia
        $sqlCheck = "SELECT COUNT(*) as total 
                     FROM reservas 
                     WHERE id_habitacion = :idh 
                       AND (estado_reserva = 'Pendiente' OR estado_reserva = 'Confirmada')
                       AND (
                            (fecha_llegada <= :fec_l AND fecha_salida > :fec_l) OR
                            (fecha_llegada < :fec_s AND fecha_salida >= :fec_s) OR
                            (:fec_l <= fecha_llegada AND :fec_s >= fecha_salida)
                       ) FOR UPDATE";

        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([
            ':idh'   => $id_habitacion,
            ':fec_l' => $fecha_llegada,
            ':fec_s' => $fecha_salida
        ]);
        
        $resultado = $stmtCheck->fetch();

        if ($resultado['total'] > 0) {
            $pdo->rollBack();
            echo "<script>
                    alert('Lo sentimos, esta habitación ya se encuentra reservada en esas fechas.');
                    window.history.back();
                  </script>";
            exit;
        }

        // === PASO CLAVE: Si usas tabla clientes, primero lo buscamos/insertamos ===
        // Nota: Si tu tabla 'reservas' guarda directamente 'nombre_cliente', puedes dejar el SQL antiguo.
        // Este SQL asume que tu tabla reservas tiene 'nombre_cliente' y 'dni'. 
        $sql = "INSERT INTO reservas (nombre_cliente, dni, id_habitacion, fecha_llegada, fecha_salida, monto_total, estado_reserva, tipo_comprobante) 
                VALUES (:nom, :dni, :idh, :fec_l, :fec_s, :total, 'Pendiente', :tipo_comp)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nom' => $nombre, 
            ':dni' => $dni, 
            ':idh' => $id_habitacion,
            ':fec_l' => $fecha_llegada, 
            ':fec_s' => $fecha_salida, 
            ':total' => $total,
            ':tipo_comp' => $tipo_comprobante 
        ]);

        $id_reserva = $pdo->lastInsertId(); 
        $pdo->commit();

        header("Location: confirmar_reserva.php?id=" . $id_reserva);
        exit;

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // ESTO DETECTARÁ EL ERROR EXACTO DE NOMBRE DE COLUMNA
        die("ERROR EN GUARDAR_RESERVA: " . $e->getMessage());
    }
}
?>