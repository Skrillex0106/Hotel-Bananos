<?php
// 1. Gestión de Sesión segura
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Gestión de Conexión dinámica
if (file_exists('../config/db.php')) {
    include '../config/db.php';
} elseif (file_exists('../../../config/db.php')) {
    include '../../../config/db.php';
} else {
    die("Error crítico: No se pudo encontrar el archivo de conexión db.php");
}

// Inicializar Filtros de Búsqueda Avanzada
$buscar_numero = $_GET['buscar_numero'] ?? '';
$buscar_tipo = $_GET['buscar_tipo'] ?? '';
$buscar_servicio = $_GET['buscar_servicio'] ?? '';

// 3. Construir la consulta SQL dinámica
$query = "SELECT * FROM habitaciones WHERE 1=1";
$params = [];

if (!empty($buscar_numero)) {
    $query .= " AND numero = ?";
    $params[] = $buscar_numero;
}
if (!empty($buscar_tipo)) {
    $query .= " AND tipo = ?";
    $params[] = $buscar_tipo;
}
if (!empty($buscar_servicio)) {
    $query .= " AND otros_servicios LIKE ?";
    $params[] = '%"' . $buscar_servicio . '"%';
}

$query .= " ORDER BY numero ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$habitaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Definición global de tus 9 servicios específicos
$lista_servicios = [
    'piscina' => ['label' => 'Piscina', 'icon' => 'bi-water', 'color' => 'text-info'],
    'cochera' => ['label' => 'Cochera', 'icon' => 'bi-car-front', 'color' => 'text-secondary'],
    'sala_juegos' => ['label' => 'Sala de Juegos', 'icon' => 'bi-controller', 'color' => 'text-danger'],
    'balcon' => ['label' => 'Hab. con Balcón', 'icon' => 'bi-door-open', 'color' => 'text-warning'],
    'ducha_caliente' => ['label' => 'Ducha Caliente', 'icon' => 'bi-thermometer-high', 'color' => 'text-danger'],
    'tv_cable' => ['label' => 'TV Cable', 'icon' => 'bi-tv', 'color' => 'text-primary'],
    'wifi' => ['label' => 'WiFi', 'icon' => 'bi-wifi', 'color' => 'text-success'],
    'jacuzzi' => ['label' => 'Jacuzzi', 'icon' => 'bi-moisture', 'color' => 'text-info'],
    'eventos' => ['label' => 'Eventos', 'icon' => 'bi-calendar-event', 'color' => 'text-dark']
];
?>

<div class="row mb-4 align-items-center">
    <div class="col">
        <h3><i class="bi bi-building"></i> Control de Habitaciones</h3>
    </div>
    <div class="col text-end">
        <a href="dashboard.php?p=habitaciones_crear" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Agregar Habitación</a>
    </div>
</div>

<div class="card mb-4 border-0 shadow-sm">
    <div class="card-body bg-light rounded">
        <form method="GET" action="dashboard.php" class="row g-2">
            <input type="hidden" name="p" value="habitaciones">

            <div class="col-md-3">
                <input type="number" name="buscar_numero" class="form-control" placeholder="Número exacto..." value="<?php echo htmlspecialchars($buscar_numero); ?>">
            </div>

            <div class="col-md-3">
                <select name="buscar_tipo" class="form-select">
                    <option value="">-- Todos los Tipos --</option>
                    <option value="Sencilla" <?php echo $buscar_tipo == 'Sencilla' ? 'selected' : ''; ?>>Sencilla</option>
                    <option value="Doble" <?php echo $buscar_tipo == 'Doble' ? 'selected' : ''; ?>>Doble</option>
                    <option value="Matrimonial" <?php echo $buscar_tipo == 'Matrimonial' ? 'selected' : ''; ?>>Matrimonial</option>
                    <option value="Suite" <?php echo $buscar_tipo == 'Suite' ? 'selected' : ''; ?>>Suite</option>
                </select>
            </div>

            <div class="col-md-4">
                <select name="buscar_servicio" class="form-select">
                    <option value="">-- Filtrar por Servicio --</option>
                    <?php foreach ($lista_servicios as $key => $data): ?>
                        <option value="<?php echo htmlspecialchars($key); ?>" <?php echo $buscar_servicio == $key ? 'selected' : ''; ?>><?php echo htmlspecialchars($data['label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-secondary"><i class="bi bi-search"></i> Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Nº</th>
                    <th>Piso</th>
                    <th>Tipo</th>
                    <th>Detalles</th>
                    <th>Precio</th>
                    <th>Estado</th>
                    <th class="text-center" style="width: 280px;">Servicios Incluidos</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($habitaciones) > 0): ?>
                    <?php foreach ($habitaciones as $room):
                        $piso = (!empty($room['piso'])) ? $room['piso'] : ((strlen((string)$room['numero']) >= 3) ? floor($room['numero'] / 100) : 1);
                        $servicios_cuarto = json_decode($room['otros_servicios'] ?? '', true) ?: [];

                        $badge_color = 'bg-success';
                        if ($room['estado'] == 'Ocupada') $badge_color = 'bg-danger';
                        if ($room['estado'] == 'Mantenimiento') $badge_color = 'bg-warning text-dark';

                        $tipo_baño = $room['baño'] ?? 'Privado';
                        $baño_badge = ($tipo_baño === 'Privado')
                            ? '<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1"><i class="bi bi-shield-lock"></i> Privado</span>'
                            : '<span class="badge bg-warning bg-opacity-10 text-warning-emphasis border border-warning border-opacity-50 px-2 py-1"><i class="bi bi-people"></i> Compartido</span>';
                    ?>
                        <tr>
                            <td class="fw-bold text-primary"><?php echo htmlspecialchars($room['numero']); ?></td>
                            <td><span class="badge bg-secondary">Piso <?php echo htmlspecialchars($piso); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($room['tipo']); ?></strong></td>
                            <td>
                                <div class="mb-1"><small class="text-muted"><i class="bi bi-person-workspace"></i> <?php echo htmlspecialchars($room['plazas_cama'] ?? '1 Plaza'); ?></small></div>
                                <div><?php echo $baño_badge; ?></div>
                            </td>
                            <td class="fw-bold text-success">S/ <?php echo number_format($room['precio'], 2); ?></td>
                            <td><span class="badge <?php echo $badge_color; ?>"><?php echo htmlspecialchars($room['estado']); ?></span></td>

                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    <?php foreach ($lista_servicios as $key => $data):
                                        $activo = in_array($key, $servicios_cuarto);
                                        $clase_render = $activo ? $data['color'] : 'text-muted opacity-25';
                                        $texto_tooltip = $data['label'] . ($activo ? ' (Disponible)' : ' (No disponible)');
                                    ?>
                                        <span data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo htmlspecialchars($texto_tooltip); ?>">
                                            <i class="bi <?php echo htmlspecialchars($data['icon']); ?> fs-4 <?php echo htmlspecialchars($clase_render); ?>"></i>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>

                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    <a href="dashboard.php?p=habitaciones_editar&id=<?php echo htmlspecialchars($room['id']); ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                        <i class="bi bi-pencil-fill"></i> Editar
                                    </a>

                                    <a href="modulos/habitaciones/eliminar.php?id=<?php echo htmlspecialchars($room['id']); ?>"
                                        class="btn btn-sm btn-outline-danger"
                                        title="Eliminar"
                                        onclick="return confirm('¿Está seguro de que desea eliminar la habitación <?php echo htmlspecialchars($room['numero']); ?>?');">
                                        <i class="bi bi-trash-fill"></i> Eliminar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center p-4 text-muted">No se encontraron habitaciones registradas.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    });
</script>