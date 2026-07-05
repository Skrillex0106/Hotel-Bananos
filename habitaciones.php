<?php
// habitaciones.php
require_once 'includes/funciones.php';

// Recibimos los datos del buscador (index.php)
$fecha_llegada = $_GET['fecha_llegada'] ?? '';
$fecha_salida  = $_GET['fecha_salida'] ?? '';
$tipo_filtro   = $_GET['tipo_habitacion'] ?? 'todas';
$adultos       = $_GET['adultos'] ?? 1; 
$ninos         = $_GET['ninos'] ?? 0;   

// Validamos que las fechas existan, de lo contrario regresamos al index
if (!$fecha_llegada || !$fecha_salida) {
    header("Location: index.php");
    exit;
}

// Obtenemos las habitaciones procesadas con la consulta del LEFT JOIN
$habitaciones_resultado = obtenerHabitacionesDisponibles($fecha_llegada, $fecha_salida, $tipo_filtro);

// Creamos un mapa indexado por ID de habitación para saber fácilmente si está libre o qué fecha de salida tiene
$mapa_disponibilidad = [];
foreach ($habitaciones_resultado as $item) {
    // Si 'fecha_liberacion' no es nula, significa que encontró una reserva activa cruzándose
    $mapa_disponibilidad[$item['id']] = [
        'disponible' => is_null($item['fecha_liberacion']),
        'fecha_liberacion' => $item['fecha_liberacion'] ? date('d/m/Y', strtotime($item['fecha_liberacion'])) : ''
    ];
}

// Lista maestra de los 9 servicios con sus íconos correspondientes para la visualización dinámica
$lista_servicios = [
    'wifi' => ['label' => 'WiFi', 'icon' => 'bi-wifi', 'color' => 'text-success'],
    'tv_cable' => ['label' => 'TV Cable', 'icon' => 'bi-tv', 'color' => 'text-primary'],
    'ducha_caliente' => ['label' => 'Ducha Caliente', 'icon' => 'bi-thermometer-high', 'color' => 'text-danger'],
    'piscina' => ['label' => 'Piscina', 'icon' => 'bi-water', 'color' => 'text-info'],
    'cochera' => ['label' => 'Cochera', 'icon' => 'bi-car-front', 'color' => 'text-secondary'],
    'sala_juegos' => ['label' => 'Sala de Juegos', 'icon' => 'bi-controller', 'color' => 'text-danger'],
    'balcon' => ['label' => 'Balcón', 'icon' => 'bi-door-open', 'color' => 'text-warning'],
    'jacuzzi' => ['label' => 'Jacuzzi', 'icon' => 'bi-moisture', 'color' => 'text-info'],
    'eventos' => ['label' => 'Eventos', 'icon' => 'bi-calendar-event', 'color' => 'text-dark']
];

try {
    $stmt_pisos = $pdo->query("SELECT DISTINCT piso FROM habitaciones ORDER BY piso ASC");
    $lista_pisos = $stmt_pisos->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $lista_pisos = [1, 2, 3, 4, 5]; 
}
?>

<?php include 'includes/header.php'; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        --primary-bananos: #1E4620;      /* Verde jungla corporativo */
        --accent-bananos: #FFD000;       /* Amarillo premium */
        --bg-light-bananos: #F4F7F4;     /* Gris verde suave de fondo */
        --text-dark-bananos: #212529;    /* Máxima legibilidad */
    }

    body {
        font-family: 'Poppins', sans-serif;
        background-color: var(--bg-light-bananos);
        color: var(--text-dark-bananos);
    }

    /* Estilos Premium para las Tarjetas */
    .habitacion-card {
        border-radius: 18px !important;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        border: 2px solid transparent !important;
        background-color: #ffffff;
    }

    /* Tarjeta Disponible */
    .card-disponible {
        box-shadow: 0 4px 15px rgba(30, 70, 32, 0.05) !important;
    }
    .card-disponible:hover {
        transform: translateY(-8px);
        border-color: var(--primary-bananos) !important;
        box-shadow: 0 12px 24px rgba(30, 70, 32, 0.12) !important;
    }

    /* Tarjeta Ocupada */
    .card-ocupada {
        background-color: #f8f9fa !important;
        opacity: 0.75;
        filter: grayscale(30%);
    }

    /* Contenedor de Imagen de Habitación */
    .room-img-container {
        position: relative;
        height: 180px;
        background-color: #e9ecef;
        overflow: hidden;
    }
    .room-img-container img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Insignias de Estado sobre la Imagen */
    .status-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    /* Mini tags de servicios */
    .service-mini-icon {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 0.95rem;
        border: 1px solid rgba(0,0,0,0.05);
        background-color: #f8f9fa;
    }

    .piso-divider {
        position: relative;
        padding-bottom: 8px;
        color: var(--primary-bananos);
    }
    .piso-divider::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 40px;
        height: 3px;
        background-color: var(--accent-bananos);
        border-radius: 2px;
    }

    .btn-bananos-back {
        background-color: transparent;
        color: var(--primary-bananos);
        border: 2px solid var(--primary-bananos);
        border-radius: 10px;
        padding: 10px 24px;
        font-weight: 500;
        transition: all 0.2s;
    }
    .btn-bananos-back:hover {
        background-color: var(--primary-bananos);
        color: #ffffff;
    }
</style>

<body class="bg-light">

<div class="container py-5">
    <div class="row mb-5">
        <div class="col-md-8 mx-auto text-center bg-white p-4 rounded-4 shadow-sm">
            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill mb-2 fw-semibold">Pasos de Reserva</span>
            <h2 class="fw-bold mb-2 text-dark">Seleccione su Habitación</h2>
            <p class="text-muted mb-3">
                <i class="bi bi-calendar-range me-1 text-success"></i> Estancia planificada del 
                <span class="fw-semibold text-dark"><?= htmlspecialchars($fecha_llegada) ?></span> al 
                <span class="fw-semibold text-dark"><?= htmlspecialchars($fecha_salida) ?></span>
            </p>
            <div class="d-flex justify-content-center gap-4 border-top pt-3 fs-6">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-circle-fill text-success fs-6"></i> <small class="text-muted fw-medium">Disponible para Reserva</small></span>
                <span class="d-flex align-items-center gap-2"><i class="bi bi-circle-fill text-secondary opacity-50 fs-6"></i> <small class="text-muted fw-medium">Ocupada / No Disponible</small></span>
            </div>
        </div>
    </div>

    <?php
    foreach ($lista_pisos as $piso): 
        $habitaciones = obtenerHabitacionesPorPiso($piso); 
        
        if ($tipo_filtro !== 'todas') {
            $habitaciones = array_filter($habitaciones, function($h) use ($tipo_filtro) {
                return $h['tipo'] === $tipo_filtro;
            });
        }

        if (empty($habitaciones)) continue;
    ?>
        <h4 class="piso-divider mt-5 mb-4 fw-bold"><i class="bi bi-layers-half me-2"></i>Piso <?= $piso ?></h4>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($habitaciones as $hab): 
                // Evaluamos dinámicamente usando el mapa si la habitación tiene cruce de fechas
                $info_disp = $mapa_disponibilidad[$hab['id']] ?? ['disponible' => true, 'fecha_liberacion' => ''];
                $es_disponible = $info_disp['disponible'];
                $fecha_out_reserva = $info_disp['fecha_liberacion'];

                $clase_card = $es_disponible ? 'card-disponible' : 'card-ocupada';
                $url_registro = "registro.php?id_hab={$hab['id']}&llegada={$fecha_llegada}&salida={$fecha_salida}&adultos={$adultos}&ninos={$ninos}";
                
                // Extraer array de servicios de la fila actual
                $servicios_cuarto = json_decode($hab['otros_servicios'] ?? '', true) ?: [];

                // Lógica de imágenes dinámicas por categoría para que no se rompa el sistema
                $imagen_url = "assets/img/habitaciones/default.jpg"; // Tu ruta base por defecto
                if ($hab['tipo'] === 'Sencilla') $imagen_url = "assets/img/habitaciones/sencilla.jpg";
                if ($hab['tipo'] === 'Doble') $imagen_url = "assets/img/habitaciones/doble.jpg";
                if ($hab['tipo'] === 'Matrimonial') $imagen_url = "assets/img/habitaciones/matrimonial.jpg";
                if ($hab['tipo'] === 'Suite') $imagen_url = "assets/img/habitaciones/suite.jpg";
            ?>
                <div class="col">
                    <?php if ($es_disponible): ?>
                        <a href="<?= $url_registro ?>" class="text-decoration-none text-dark d-block h-100">
                    <?php else: ?>
                        <div class="text-decoration-none text-dark h-100 opacity-75">
                    <?php endif; ?>
                    
                    <div class="card h-100 habitacion-card <?= $clase_card ?>">
                        <div class="room-img-container">
                            <img src="<?= $imagen_url ?>" onerror="this.src='https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=600&auto=format&fit=crop';" alt="Habitación">
                            
                            <?php if ($es_disponible): ?>
                                <span class="status-badge bg-success text-white"><i class="bi bi-check-circle-fill me-1"></i> Libre</span>
                            <?php else: ?>
                                <span class="status-badge bg-secondary text-white"><i class="bi bi-slash-circle me-1"></i> Reservado hasta <?= $fecha_out_reserva ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0 fw-bold fs-4" style="color: var(--primary-bananos);">N° <?= htmlspecialchars($hab['numero']) ?></h5>
                                    <span class="badge bg-light text-secondary border border-secondary border-opacity-20 px-2 py-1 small"><?= htmlspecialchars($hab['plazas_cama'] ?? '1 Cama') ?></span>
                                </div>
                                
                                <span class="badge bg-dark bg-opacity-10 text-dark-emphasis mb-3 text-uppercase fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                    <i class="bi bi-tag-fill me-1 text-success"></i><?= htmlspecialchars($hab['tipo']) ?>
                                </span>
                                
                                <div class="mb-4 pt-2 border-top">
                                    <p class="mb-2 text-muted fw-medium" style="font-size: 0.8rem;">Servicios de la habitación:</p>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($lista_servicios as $key => $data): 
                                            $tiene_servicio = in_array($key, $servicios_cuarto);
                                            // Si la tiene se ilumina con su color original, si no, se queda muy opaco
                                            $render_class = $tiene_servicio ? $data['color'] . ' bg-white shadow-xs border-secondary border-opacity-20' : 'text-muted opacity-25 bg-light';
                                        ?>
                                            <span class="service-mini-icon <?= $render_class ?>" data-bs-toggle="tooltip" title="<?= $data['label']; ?>">
                                                <i class="bi <?= $data['icon'] ?>"></i>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                                <div>
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">Precio por noche</small>
                                    <span class="fw-bold fs-4 text-success">S/ <?= number_format($hab['precio'], 2) ?></span>
                                </div>
                                <?php if ($es_disponible): ?>
                                    <span class="btn btn-sm btn-success px-3 py-2 rounded-3 fw-medium shadow-sm" style="background-color: var(--primary-bananos); border-color: var(--primary-bananos);">
                                        Reservar <i class="bi bi-arrow-right-short ms-1"></i>
                                    </span>
                                <?php else: ?>
                                    <span class="btn btn-sm btn-light disabled px-3 py-2 rounded-3 text-muted fw-medium border">
                                        No Disponible
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($es_disponible): ?>
                        </a>
                    <?php else: ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <div class="text-center mt-5 pt-4">
        <a href="index.php" class="btn btn-bananos-back shadow-sm">
            <i class="bi bi-arrow-left me-2"></i>Volver al Buscador Principal
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el) });
    });
</script>
</body>
</html>