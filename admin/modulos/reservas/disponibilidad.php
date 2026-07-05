<?php
// No incluimos session_start ni db.php porque ya vienen del dashboard.php principal

// ==========================================
// MÓDULO DE SINCRONIZACIÓN AUTOMÁTICA (¡BLINDADO!)
// ==========================================
try {
    $hoy_servidor = date('Y-m-d');
    
    // Buscar reservas confirmadas que ya caducaron para liberar sus habitaciones
    // PERO protegiendo que HOY no haya otra reserva activa en esa misma habitación
    $sql_auto_liberar = "UPDATE habitaciones h
                         INNER JOIN reservas r ON h.id = r.id_habitacion
                         SET h.estado = 'Disponible'
                         WHERE r.fecha_salida <= :hoy1 
                         AND h.estado = 'Ocupada' 
                         AND r.estado_reserva = 'Confirmada'
                         AND h.id NOT IN (
                             SELECT res.id_habitacion 
                             FROM reservas res 
                             WHERE :hoy2 BETWEEN res.fecha_llegada AND res.fecha_salida
                             AND res.estado_reserva = 'Confirmada'
                         )";
                         
    $stmt_auto = $pdo->prepare($sql_auto_liberar);
    $stmt_auto->execute([
        'hoy1' => $hoy_servidor,
        'hoy2' => $hoy_servidor
    ]);
    
} catch (PDOException $e) {
    // Si falla por alguna razón, que continúe para no romper la pantalla de recepción
}

// 1. Obtener el rango de fechas (por defecto hoy y mañana)
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-d');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d', strtotime('+1 day'));

// 2. CONSULTA OPTIMIZADA: Mantiene el filtro de rangos pero prioriza estados reales
$sql = "SELECT h.*, 
        (SELECT r.estado_reserva FROM reservas r 
         WHERE r.id_habitacion = h.id 
         AND r.fecha_llegada < ? 
         AND r.fecha_salida > ? 
         AND r.estado_reserva IN ('Confirmada', 'Pendiente')
         -- PRIORIDAD TÉCNICA: Primero 'Confirmada', luego 'Pendiente'. Si empatan, el ID más reciente.
         ORDER BY FIELD(r.estado_reserva, 'Confirmada', 'Pendiente') ASC, r.id DESC
         LIMIT 1) as estado_rango
        FROM habitaciones h 
        ORDER BY h.piso ASC, h.numero ASC";

$stmt = $pdo->prepare($sql);
// Mantenemos la ejecución exacta que ya tenías funcionando
$stmt->execute([$fecha_fin, $fecha_inicio]);
$habitaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. LOGICA MAESTRA UNIFICADA: Agrupamos las habitaciones por piso
$habitaciones_por_piso = [];
foreach ($habitaciones as $h) {
    $piso_actual = (!empty($h['piso'])) ? $h['piso'] : ((strlen((string)$h['numero']) >= 3) ? floor($h['numero'] / 100) : 1);
    $habitaciones_por_piso[$piso_actual][] = $h;
}
?>

<style>
    /* Tipografía Profesional */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap');

    .disp-container {
        font-family: 'Inter', sans-serif;
    }

    .disp-title {
        font-family: 'Poppins', sans-serif;
        color: #1E4620; /* Verde bosque corporativo */
        font-weight: 600;
    }

    /* Tarjeta del Buscador */
    .filter-card {
        border: none;
        border-radius: 12px;
        background-color: #ffffff;
        box-shadow: 0 4px 16px rgba(0,0,0,0.04);
    }

    .filter-card .form-label {
        color: #212529;
        font-size: 0.82rem;
    }

    .filter-card .form-control {
        border-radius: 8px;
        padding: 7px 12px;
        border: 1px solid #ced4da;
        color: #212529;
    }

    .filter-card .form-control:focus {
        border-color: #1E4620;
        box-shadow: 0 0 0 3px rgba(30, 70, 32, 0.15);
    }

    .btn-search-custom {
        background-color: #1E4620 !important;
        border-color: #1E4620 !important;
        color: #ffffff !important;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        border-radius: 8px;
        padding: 7px 16px;
        transition: all 0.2s;
    }

    .btn-search-custom:hover {
        background-color: #163317 !important;
        transform: translateY(-1px);
    }

    /* Títulos de los Pisos */
    .piso-header {
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        color: #4A5568;
        letter-spacing: 0.5px;
    }

    /* --- TARJETAS DE HABITACIÓN PROFESIONALES --- */
    .room-card-custom {
        border: none !important;
        border-radius: 12px !important;
        overflow: hidden;
        transition: all 0.2s ease-in-out;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05) !important;
    }

    .room-card-custom:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;
    }

    .room-card-custom .card-body {
        padding: 1.25rem 1rem !important;
    }

    .room-number-text {
        font-family: 'Poppins', sans-serif;
        font-weight: 700;
        font-size: 1.2rem;
        margin-bottom: 2px;
    }

    .room-type-text {
        font-size: 0.75rem;
        font-weight: 500;
        letter-spacing: 0.2px;
        text-transform: uppercase;
        margin-bottom: 12px;
        opacity: 0.9;
    }

    .room-card-custom .card-footer {
        border-top: 1px solid rgba(0,0,0,0.08) !important;
        font-size: 0.75rem;
        letter-spacing: 0.6px;
        padding: 6px 12px !important;
    }
</style>

<div class="container-fluid disp-container px-0">
    
    <div class="row mb-4 align-items-center">
        <div class="col-xl-5 col-lg-4 mb-3 mb-lg-0">
            <h3 class="disp-title mb-1"><i class="bi bi-calendar-range me-2"></i>Disponibilidad por Rango</h3>
            <p class="text-muted small mb-0">Consultando del <span class="badge bg-white text-dark border"><?php echo htmlspecialchars($fecha_inicio); ?></span> al <span class="badge bg-white text-dark border"><?php echo htmlspecialchars($fecha_fin); ?></span></p>
        </div>
        <div class="col-xl-7 col-lg-8">
            <div class="card filter-card shadow-sm">
                <div class="card-body py-3">
                    <form method="GET" class="row g-2 align-items-end">
                        <input type="hidden" name="p" value="disponibilidad">

                        <div class="col-md-4">
                            <label class="form-label fw-bold">Desde:</label>
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?php echo htmlspecialchars($fecha_inicio); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Hasta:</label>
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?php echo htmlspecialchars($fecha_fin); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-search-custom btn-sm w-100">
                                <i class="bi bi-search me-1"></i> Consultar Rango
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4 g-2 text-center justify-content-start">
        <div class="col-auto"><span class="badge bg-success px-3 py-2 fw-semibold rounded-pill shadow-sm"><i class="bi bi-check-circle me-1"></i> Disponible / Libre</span></div>
        <div class="col-auto"><span class="badge bg-danger px-3 py-2 fw-semibold rounded-pill shadow-sm"><i class="bi bi-person-x me-1"></i> Ocupada</span></div>
        <div class="col-auto"><span class="badge bg-warning text-dark px-3 py-2 fw-semibold rounded-pill shadow-sm"><i class="bi bi-clock-history me-1"></i> Reservada (Pendiente)</span></div>
        <div class="col-auto"><span class="badge bg-secondary px-3 py-2 fw-semibold rounded-pill shadow-sm"><i class="bi bi-tools"></i> Mantenimiento</span></div>
    </div>

    <?php if (empty($habitaciones_por_piso)): ?>
        <div class="alert alert-info text-center border-0 shadow-sm rounded-3 py-4">
            <i class="bi bi-info-circle fs-3 d-block mb-2"></i> No hay habitaciones registradas en el sistema.
        </div>
    <?php else: ?>
        <?php foreach ($habitaciones_por_piso as $num_piso => $lista_habitaciones): ?>
            
            <div class="row mt-4 mb-2">
                <div class="col-12">
                    <h5 class="piso-header border-bottom pb-2 d-flex align-items-center">
                        <i class="bi bi-layers text-primary me-2"></i> 
                        PISO <?php echo htmlspecialchars($num_piso); ?> 
                        <span class="badge bg-light text-dark border ms-2 font-size-sm fw-normal" style="font-size:0.75rem; padding: 4px 8px;">
                            <?php echo count($lista_habitaciones); ?> habitaciones
                        </span>
                    </h5>
                </div>
            </div>

            <div class="row g-3">
                <?php foreach ($lista_habitaciones as $h):
                    $color = "success";
                    $texto = "LIBRE";
                    $icon = "bi-check-circle";

                    // PRIORIDAD DE ESTADOS VISUALES
                    if ($h['estado'] == 'Mantenimiento') {
                        $color = "secondary";
                        $texto = "MANTENIMIENTO";
                        $icon = "bi-tools";
                    } 
                    elseif ($h['estado_rango'] == 'Confirmada' || $h['estado'] == 'Ocupada') {
                        $color = "danger";
                        $texto = "OCUPADA";
                        $icon = "bi-person-x";
                    } 
                    elseif ($h['estado_rango'] == 'Pendiente') {
                        $color = "warning text-dark";
                        $texto = "RESERVADA";
                        $icon = "bi-clock-history";
                    }

                    $text_color_class = ($color == 'success' || $color == 'danger' || $color == 'secondary') ? 'text-white' : '';
                ?>
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                        <div class="card h-100 room-card-custom bg-<?php echo $color; ?> <?php echo $text_color_class; ?>">
                            <div class="card-body text-center">
                                <div class="room-number-text">Hab. <?php echo htmlspecialchars($h['numero']); ?></div>
                                <div class="room-type-text text-truncate" title="<?php echo htmlspecialchars($h['tipo']); ?>">
                                    <?php echo htmlspecialchars($h['tipo']); ?>
                                </div>
                                <i class="bi <?php echo $icon; ?> fs-2"></i>
                            </div>
                            <div class="card-footer bg-white bg-opacity-25 text-center py-2">
                                <span class="fw-bold" style="font-size: 0.75rem;"><?php echo $texto; ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php endforeach; ?>
    <?php endif; ?>

</div>