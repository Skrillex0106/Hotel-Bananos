<?php
// includes/funciones.php
require_once __DIR__ . '/../config/db.php';

/**
 * Obtiene las habitaciones disponibles filtradas por fecha y tipo
 * (Corregido con tus columnas reales: fecha_llegada, fecha_salida y estado_reserva)
 */
function obtenerHabitacionesDisponibles($fecha_llegada, $fecha_salida, $tipo = 'todas') {
    global $pdo;
    
    $date_llegada = date('Y-m-d', strtotime(str_replace('/', '-', $fecha_llegada)));
    $date_salida  = date('Y-m-d', strtotime(str_replace('/', '-', $fecha_salida)));
    
    // Cambiamos la consulta para traer todas las habitaciones, pero haciendo un LEFT JOIN 
    // con la reserva que se cruza en esas fechas, para capturar su 'fecha_salida'
    $sql = "SELECT h.*, r.fecha_salida AS fecha_liberacion 
            FROM habitaciones h
            LEFT JOIN reservas r ON h.id = r.id_habitacion 
               AND r.estado_reserva != 'Cancelada'
               AND (r.fecha_llegada <= :fecha_salida AND r.fecha_salida >= :fecha_llegada)
            WHERE h.estado != 'Mantenimiento'";
    
    if ($tipo !== 'todas') {
        $sql .= " AND h.tipo = :tipo";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':fecha_llegada', $date_llegada);
    $stmt->bindParam(':fecha_salida', $date_salida);
    
    if ($tipo !== 'todas') {
        $stmt->bindParam(':tipo', $tipo);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene habitaciones agrupadas por piso para la vista de "mapa"
 */
function obtenerHabitacionesPorPiso($piso) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM habitaciones WHERE piso = :piso ORDER BY numero ASC");
    $stmt->execute(['piso' => $piso]);
    // Agregamos PDO::FETCH_ASSOC para garantizar la lectura de índices por nombre de columna
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Registra un nuevo cliente y su reserva (Transacción SQL)
 */
function registrarReserva($datos_cliente, $datos_reserva) {
    global $pdo;
    try {
        $sql = "INSERT INTO reservas (
                    nombre_cliente, 
                    tipo_documento, 
                    nro_documento, 
                    email, 
                    telefono, 
                    id_habitacion, 
                    fecha_llegada, 
                    fecha_salida, 
                    monto_total, 
                    estado_reserva
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $datos_cliente['nombre'],
            $datos_cliente['tipo_doc'],
            $datos_cliente['documento'],
            $datos_cliente['email'],
            $datos_cliente['telefono'],
            $datos_reserva['id_habitacion'],
            $datos_reserva['entrada'],
            $datos_reserva['salida'],
            $datos_reserva['total']
        ]);

        return $pdo->lastInsertId(); // Esto devuelve el ID para mostrarlo en la tabla
    } catch (Exception $e) {
        return false;
    }
}