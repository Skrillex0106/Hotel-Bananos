<?php
// Capturar el filtro seleccionado (Por defecto será el 'mes' actual)
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'mes';

// NUEVOS PARAMETROS PARA EL FILTRO AVANZADO DEL PROFESOR
$filtro_anio    = isset($_GET['anio']) ? intval($_GET['anio']) : intval(date('Y'));
$filtro_mes     = isset($_GET['mes']) ? intval($_GET['mes']) : intval(date('m'));
$filtro_dia     = isset($_GET['dia_especifico']) ? $_GET['dia_especifico'] : date('Y-m-d');
$filtro_semana  = isset($_GET['semana_num']) ? intval($_GET['semana_num']) : intval(date('W'));

$ingresos_totales = 0;
$total_huespedes = 0;
$kpi_promedio = 0;

// Definir las condiciones SQL y rangos según el filtro seleccionado
switch ($filtro) {
    case 'dia':
        $condicion = "WHERE DATE(fecha_llegada) = '$filtro_dia'";
        break;
    case 'semana':
        $condicion = "WHERE WEEK(fecha_llegada, 1) = $filtro_semana AND YEAR(fecha_llegada) = $filtro_anio";
        break;
    case 'anio':
        $condicion = "WHERE YEAR(fecha_llegada) = $filtro_anio";
        break;
    case 'mes':
    default:
        $condicion = "WHERE MONTH(fecha_llegada) = $filtro_mes AND YEAR(fecha_llegada) = $filtro_anio";
        break;
}

try {
    // 1. Obtener Ingresos Totales y Cantidad de Huéspedes Únicos para los KPIs
    $sqlKPI = "SELECT 
                IFNULL(SUM(monto_total), 0) AS ingresos, 
                COUNT(DISTINCT nro_documento) AS huespedes 
               FROM reservas $condicion";
    $stmtKPI = $pdo->prepare($sqlKPI);
    $stmtKPI->execute();
    $resKPI = $stmtKPI->fetch(PDO::FETCH_ASSOC);

    $ingresos_totales = $resKPI['ingresos'];
    $total_huespedes = $resKPI['huespedes'];

    if ($total_huespedes > 0) {
        $kpi_promedio = $ingresos_totales / $total_huespedes;
    }

    // 2. Ocupación de Habitaciones en tiempo real
    $hab_disponibles = 0;
    $hab_ocupadas = 0;
    $hab_mantenimiento = 0;

    $sqlHab = "SELECT estado, COUNT(*) as total FROM habitaciones GROUP BY estado";
    $stmtHab = $pdo->query($sqlHab);
    while ($row = $stmtHab->fetch(PDO::FETCH_ASSOC)) {
        if ($row['estado'] == 'Disponible') $hab_disponibles = $row['total'];
        if ($row['estado'] == 'Ocupada') $hab_ocupadas = $row['total'];
        if ($row['estado'] == 'Mantenimiento') $hab_mantenimiento = $row['total'];
    }

    // 3. EJE DINÁMICO MULTI-GRÁFICO (Estructura de Datos)
    $meses_labels = [];
    $ingresos_data = [];
    $huespedes_data = []; // Nueva métrica para el segundo gráfico lineal
    
    if ($filtro == 'dia' || $filtro == 'semana') {
        $whereBarras = ($filtro == 'dia') ? "WHERE DATE(fecha_llegada) = '$filtro_dia'" : "WHERE WEEK(fecha_llegada, 1) = $filtro_semana AND YEAR(fecha_llegada) = $filtro_anio";
        
        $sqlBarras = "SELECT DAYNAME(fecha_llegada) as etiqueta, DAYOFWEEK(fecha_llegada) as orden, 
                             SUM(monto_total) as total_grupo, COUNT(DISTINCT nro_documento) as total_huespedes
                      FROM reservas 
                      $whereBarras
                      GROUP BY DAYNAME(fecha_llegada), DAYOFWEEK(fecha_llegada) 
                      ORDER BY orden ASC";
        $stmtBarras = $pdo->query($sqlBarras);
        
        $dias_traducidos = ['Monday'=>'Lun', 'Tuesday'=>'Mar', 'Wednesday'=>'Mie', 'Thursday'=>'Jue', 'Friday'=>'Vie', 'Saturday'=>'Sab', 'Sunday'=>'Dom'];
        while ($row = $stmtBarras->fetch(PDO::FETCH_ASSOC)) {
            $meses_labels[] = $dias_traducidos[$row['etiqueta']] ?? $row['etiqueta'];
            $ingresos_data[] = $row['total_grupo'];
            $huespedes_data[] = $row['total_huespedes'];
        }
    } elseif ($filtro == 'mes') {
        $sqlBarras = "SELECT CONCAT('Semana ', WEEK(fecha_llegada) - WEEK(DATE_SUB(fecha_llegada, INTERVAL DAYOFMONTH(fecha_llegada)-1 DAY)) + 1) as etiqueta, 
                             SUM(monto_total) as total_grupo, COUNT(DISTINCT nro_documento) as total_huespedes
                      FROM reservas 
                      WHERE MONTH(fecha_llegada) = $filtro_mes AND YEAR(fecha_llegada) = $filtro_anio
                      GROUP BY etiqueta
                      ORDER BY etiqueta ASC";
        $stmtBarras = $pdo->query($sqlBarras);
        while ($row = $stmtBarras->fetch(PDO::FETCH_ASSOC)) {
            $meses_labels[] = $row['etiqueta'];
            $ingresos_data[] = $row['total_grupo'];
            $huespedes_data[] = $row['total_huespedes'];
        }
    } else {
        $sqlBarras = "SELECT MONTH(fecha_llegada) as num_mes, 
                             SUM(monto_total) as total_mes, COUNT(DISTINCT nro_documento) as total_huespedes 
                      FROM reservas 
                      WHERE YEAR(fecha_llegada) = $filtro_anio
                      GROUP BY MONTH(fecha_llegada) 
                      ORDER BY MONTH(fecha_llegada) ASC";
        $stmtBarras = $pdo->query($sqlBarras);
        
        $nombres_meses = [1=>'Ene', 2=>'Feb', 3=>'Mar', 4=>'Abr', 5=>'May', 6=>'Jun', 7=>'Jul', 8=>'Ago', 9=>'Sep', 10=>'Oct', 11=>'Nov', 12=>'Dic'];
        while ($row = $stmtBarras->fetch(PDO::FETCH_ASSOC)) {
            $meses_labels[] = $nombres_meses[$row['num_mes']];
            $ingresos_data[] = $row['total_mes'];
            $huespedes_data[] = $row['total_huespedes'];
        }
    }

} catch (PDOException $e) {
    echo "<div class='alert alert-danger m-3'>Error en reportes: " . $e->getMessage() . "</div>";
}
?>

<style>
    .card-kpi {
        border: none;
        border-radius: 16px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .card-kpi:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08) !important;
    }
    .icon-box {
        width: 56px;
        height: 56px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        font-size: 1.6rem;
    }
    .nav-segment {
        background-color: #f1f3f5;
        padding: 5px;
        border-radius: 12px;
        display: inline-flex;
        width: 100%;
    }
    .nav-segment .nav-link {
        color: #6c757d;
        font-weight: 600;
        border-radius: 9px;
        padding: 8px 16px;
        text-align: center;
        flex: 1;
        border: none;
        transition: all 0.2s ease;
    }
    .nav-segment .nav-link.active {
        background-color: #ffffff !important;
        color: #0d6efd !important;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }
    .select-custom {
        border: 1px solid #dee2e6;
        border-radius: 10px;
        padding: 0.4rem 0.8rem;
        font-size: 0.9rem;
        font-weight: 500;
        background-color: #ffffff;
    }
    .chart-container-custom {
        position: relative; 
        height: 280px; 
        width: 100%;
    }
</style>

<div class="container-fluid px-4 py-3">
    <div class="row align-items-center mb-4">
        <div class="col-xl-6 col-md-12 mb-3 mb-xl-0">
            <h2 class="fw-bold text-dark mb-1">
                <i class="bi bi-grid-1x2-fill text-primary me-2"></i>Panel de Control Analítico
            </h2>
            <p class="text-muted mb-0">Visualización integrada de diagramas de rendimiento operacional y financiero.</p>
        </div>
        
        <div class="col-xl-6 col-md-12">
            <form method="GET" action="dashboard.php" id="formFiltro" class="row g-2 justify-content-xl-end align-items-center">
                <input type="hidden" name="p" value="inicio">
                <input type="hidden" name="filtro" id="filter_type" value="<?php echo $filtro; ?>">

                <div class="col-12 col-sm-auto mb-2 mb-sm-0">
                    <div class="nav-segment">
                        <button type="button" class="nav-link <?php echo $filtro == 'dia' ? 'active' : ''; ?>" onclick="cambiarFiltro('dia')">
                            <i class="bi bi-calendar-event me-1"></i> Día
                        </button>
                        <button type="button" class="nav-link <?php echo $filtro == 'semana' ? 'active' : ''; ?>" onclick="cambiarFiltro('semana')">
                            <i class="bi bi-calendar-range me-1"></i> Semana
                        </button>
                        <button type="button" class="nav-link <?php echo $filtro == 'mes' ? 'active' : ''; ?>" onclick="cambiarFiltro('mes')">
                            <i class="bi bi-calendar-month me-1"></i> Mes
                        </button>
                        <button type="button" class="nav-link <?php echo $filtro == 'anio' ? 'active' : ''; ?>" onclick="cambiarFiltro('anio')">
                            <i class="bi bi-calendar-check me-1"></i> Año
                        </button>
                    </div>
                </div>

                <div class="col-auto d-flex gap-2">
                    <?php if ($filtro == 'dia'): ?>
                        <input type="date" name="dia_especifico" class="form-control select-custom fw-bold" value="<?php echo $filtro_dia; ?>" onchange="this.form.submit()">
                    <?php endif; ?>

                    <?php if ($filtro == 'semana'): ?>
                        <select name="semana_num" class="form-select select-custom fw-bold" onchange="this.form.submit()">
                            <?php for ($w = 1; $w <= 52; $w++) {
                                $selected = ($filtro_semana == $w) ? 'selected' : '';
                                echo "<option value='$w' $selected>Semana $w</option>";
                            } ?>
                        </select>
                    <?php endif; ?>

                    <?php if ($filtro == 'mes'): ?>
                        <select name="mes" class="form-select select-custom fw-bold" onchange="this.form.submit()">
                            <?php $meses = [1=>'Enero', 2=>'Febrero', 3=>'Marzo', 4=>'Abril', 5=>'Mayo', 6=>'Junio', 7=>'Julio', 8=>'Agosto', 9=>'Septiembre', 10=>'Octubre', 11=>'Noviembre', 12=>'Diciembre'];
                            foreach ($meses as $num => $nombre) {
                                $selected = ($filtro_mes == $num) ? 'selected' : '';
                                echo "<option value='$num' $selected>$nombre</option>";
                            } ?>
                        </select>
                    <?php endif; ?>

                    <?php if ($filtro == 'mes' || $filtro == 'anio' || $filtro == 'semana'): ?>
                        <select name="anio" class="form-select select-custom fw-bold" onchange="this.form.submit()">
                            <?php $anio_actual = intval(date('Y'));
                            for ($i = $anio_actual; $i >= $anio_actual - 5; $i--) {
                                $selected = ($filtro_anio == $i) ? 'selected' : '';
                                echo "<option value='$i' $selected>$i</option>";
                            } ?>
                        </select>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-kpi bg-white shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-box bg-success bg-opacity-10 text-success"><i class="bi bi-cash-coin"></i></div>
                    <div>
                        <h6 class="text-muted text-uppercase small mb-1 fw-bold">Ingresos Totales</h6>
                        <h3 class="fw-bold mb-0 text-dark">S/. <?php echo number_format($ingresos_totales, 2); ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-kpi bg-white shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-box bg-primary bg-opacity-10 text-primary"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <h6 class="text-muted text-uppercase small mb-1 fw-bold">Total Huéspedes</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?php echo $total_huespedes; ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-kpi bg-white shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="icon-box bg-warning bg-opacity-10 text-warning"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <h6 class="text-muted text-uppercase small mb-1 fw-bold">Ticket Promedio</h6>
                        <h3 class="fw-bold mb-0 text-dark">S/. <?php echo number_format($kpi_promedio, 2); ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-6 col-md-12">
            <div class="card border-0 bg-white shadow-sm p-4 h-100" style="border-radius: 16px;">
                <h5 class="fw-bold text-dark mb-3">
                    <i class="bi bi-bar-chart-line-fill text-success me-2"></i>Flujo Financiero de Ingresos
                </h5>
                <div class="chart-container-custom">
                    <canvas id="canvasBarras"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-md-12">
            <div class="card border-0 bg-white shadow-sm p-4 h-100" style="border-radius: 16px;">
                <h5 class="fw-bold text-dark mb-3">
                    <i class="bi bi-graph-up text-primary me-2"></i>Curva de Afluencia de Huéspedes
                </h5>
                <div class="chart-container-custom">
                    <canvas id="canvasLineasHuespedes"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-4 col-md-12">
            <div class="card border-0 bg-white shadow-sm p-4 h-100" style="border-radius: 16px;">
                <h5 class="fw-bold text-dark mb-3">
                    <i class="bi bi-pie-chart-fill text-danger me-2"></i>Ocupación Operativa
                </h5>
                <div class="d-flex justify-content-center align-items-center" style="height: 240px;">
                    <canvas id="canvasCircular"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-md-12">
            <div class="card border-0 bg-white shadow-sm p-4 h-100" style="border-radius: 16px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-clipboard-data-fill text-secondary me-2"></i>Resumen Técnico de Operaciones
                    </h5>
                    <span class="badge bg-light text-dark border fw-bold px-3 py-2">Estado General</span>
                </div>
                <div class="row g-3 text-center mt-2">
                    <div class="col-4">
                        <div class="p-3 bg-light rounded-3">
                            <p class="text-muted small mb-1 fw-bold">Disponibles</p>
                            <h2 class="text-success fw-bold mb-0"><?php echo $hab_disponibles; ?></h2>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 bg-light rounded-3">
                            <p class="text-muted small mb-1 fw-bold">Ocupadas</p>
                            <h2 class="text-danger fw-bold mb-0"><?php echo $hab_ocupadas; ?></h2>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 bg-light rounded-3">
                            <p class="text-muted small mb-1 fw-bold">Mantenimiento</p>
                            <h2 class="text-warning fw-bold mb-0"><?php echo $hab_mantenimiento; ?></h2>
                        </div>
                    </div>
                </div>
                <p class="text-muted small mt-4 mb-0"><i class="bi bi-info-circle me-1"></i> Los datos mostrados corresponden estrictamente a la segmentación del filtro aplicado arriba.</p>
            </div>
        </div>
    </div>
</div>

<script>
    // Inyección segura de datos de PHP a JavaScript
    const dataMesesLabels = <?php echo !empty($meses_labels) ? json_encode($meses_labels) : json_encode(['Sin Datos']); ?>;
    const dataIngresosMes = <?php echo !empty($ingresos_data) ? json_encode($ingresos_data) : json_encode([0]); ?>;
    const dataHuespedesMes = <?php echo !empty($huespedes_data) ? json_encode($huespedes_data) : json_encode([0]); ?>;
    
    const habDisponibles = Number(<?php echo isset($hab_disponibles) ? $hab_disponibles : 0; ?>);
    const habOcupadas = Number(<?php echo isset($hab_ocupadas) ? $hab_ocupadas : 0; ?>);
    const habMantenimiento = Number(<?php echo isset($hab_mantenimiento) ? $hab_mantenimiento : 0; ?>);

    function cambiarFiltro(tipo) {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('filtro', tipo);
        if(tipo !== 'dia') urlParams.delete('dia_especifico');
        if(tipo !== 'semana') urlParams.delete('semana_num');
        if(tipo !== 'mes') urlParams.delete('mes');
        window.location.search = urlParams.toString();
    }

    // CONFIGURACIÓN E INICIALIZACIÓN DE LOS COMPONENTES GRÁFICOS (Chart.js)
    document.addEventListener("DOMContentLoaded", function() {
        // 1. DIAGRAMA DE BARRAS - INGRESOS
        const ctxBarras = document.getElementById('canvasBarras').getContext('2d');
        new Chart(ctxBarras, {
            type: 'bar',
            data: {
                labels: dataMesesLabels,
                datasets: [{
                    label: 'Ingresos (S/.)',
                    data: dataIngresosMes,
                    backgroundColor: 'rgba(25, 135, 84, 0.85)',
                    borderColor: 'rgb(25, 135, 84)',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 2. DIAGRAMA DE LÍNEAS - HUÉSPEDES (NUEVO GRAPH CONFIG)
        const ctxLineas = document.getElementById('canvasLineasHuespedes').getContext('2d');
        new Chart(ctxLineas, {
            type: 'line',
            data: {
                labels: dataMesesLabels,
                datasets: [{
                    label: 'Cantidad de Huéspedes',
                    data: dataHuespedesMes,
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    borderColor: 'rgb(13, 110, 253)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3,
                    pointBackgroundColor: 'rgb(13, 110, 253)'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 3. DIAGRAMA CIRCULAR - HABITACIONES
        const ctxCircular = document.getElementById('canvasCircular').getContext('2d');
        new Chart(ctxCircular, {
            type: 'doughnut',
            data: {
                labels: ['Disponibles', 'Ocupadas', 'Mantenimiento'],
                datasets: [{
                    data: [habDisponibles, habOcupadas, habMantenimiento],
                    backgroundColor: ['#198754', '#dc3545', '#ffc107']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    });
</script>