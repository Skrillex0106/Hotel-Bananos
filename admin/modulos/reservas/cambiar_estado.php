<?php
// admin/cambiar_estado.php
include '../../../config/db.php';

if (isset($_GET['id']) && isset($_GET['nuevo_estado'])) {
    $id = $_GET['id'];
    $estado = $_GET['nuevo_estado'];

    try {
        $pdo->beginTransaction(); // Usamos transacciones para mayor seguridad

        // 1. OBTENER EL ID DE LA HABITACIÓN ANTES DE PREPARAR LOS UPDATES
        // Esto asegura que sepamos exactamente qué habitación tocar sin subconsultas lentas
        $stmtCheck = $pdo->prepare("SELECT id_habitacion FROM reservas WHERE id = ?");
        $stmtCheck->execute([$id]);
        $reserva = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($reserva) {
            $id_habitacion = $reserva['id_habitacion'];

            // 2. Actualizamos el estado de la reserva
            $stmt = $pdo->prepare("UPDATE reservas SET estado_reserva = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);

            // 3. LÓGICA AUTOMÁTICA DE SINCRONIZACIÓN DE HABITACIONES
            if ($estado == 'Confirmada') {
                // Si el admin aprueba, la habitación pasa a OCUPADA de forma directa
                $stmtHab = $pdo->prepare("UPDATE habitaciones SET estado = 'Ocupada' WHERE id = ?");
                $stmtHab->execute([$id_habitacion]);
                
            } elseif ($estado == 'Cancelada' || $estado == 'Finalizada') {
                // Si se cancela o termina la estadía, la habitación vuelve a estar DISPONIBLE
                $stmtHab = $pdo->prepare("UPDATE habitaciones SET estado = 'Disponible' WHERE id = ?");
                $stmtHab->execute([$id_habitacion]);
            }
        }

        $pdo->commit();
        
        // Redirección al dashboard con mensaje de éxito
        header("Location: ../../dashboard.php?msg=actualizado");
        exit;

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "Error al actualizar: " . $e->getMessage();
    }
} else {
    header("Location: dashboard.php");
}