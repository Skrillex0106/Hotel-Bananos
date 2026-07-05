<?php
session_start();
include '../../../config/db.php';

// Seguridad: Solo Staff
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] != 'Admin' && $_SESSION['rol'] != 'Recepcionista')) {
    exit("No autorizado");
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // Iniciamos una transacción: esto asegura que si algo falla, no se borre nada a medias
        $pdo->beginTransaction();

        // 1. Borramos primero los pagos que dependen de esta reserva
        // (Esto evita el error de llave foránea SQLSTATE[23000])
        $stmt1 = $pdo->prepare("DELETE FROM pagos WHERE id_reserva = ?");
        $stmt1->execute([$id]);

        // 2. Ahora que no hay "hijos", podemos borrar la reserva "padre"
        $stmt2 = $pdo->prepare("DELETE FROM reservas WHERE id = ?");
        $stmt2->execute([$id]);

        // Si llegamos aquí sin errores, confirmamos los cambios en la DB
        $pdo->commit();
        header("Location: ../../dashboard.php?msg=eliminado");
        
    } catch (Exception $e) {
        // Si algo sale mal, cancelamos todo el proceso para no dañar la base de datos
        $pdo->rollBack();
        header("Location: dashboard.php?msg=error");
        // Opcional para depurar: echo "Error: " . $e->getMessage();
    }
} else {
    header("Location: dashboard.php");
}
exit();