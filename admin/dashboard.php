<?php
session_start();
include '../config/db.php'; // Aquí ya tenemos $pdo global para todo el sitio

// Seguridad: Solo Staff
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] != 'Admin' && $_SESSION['rol'] != 'Recepcionista')) {
    header("Location: ../index.php");
    exit();
}

// --- AJAX ENDPOINT: Si se solicita información de reservas de un cliente ---
if (isset($_GET['action']) && $_GET['action'] === 'get_reservas') {
    header('Content-Type: application/json');
    $dni = $_GET['dni'] ?? '';

    $stmtRes = $pdo->prepare("SELECT r.id, r.fecha_llegada, r.fecha_salida, r.monto_total, r.estado_reserva, h.numero as num_habitacion 
                              FROM reservas r 
                              LEFT JOIN habitaciones h ON r.id_habitacion = h.id 
                              WHERE r.nro_documento = ? 
                              ORDER BY r.fecha_llegada DESC");
    $stmtRes->execute([$dni]);
    $reservas = $stmtRes->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($reservas);
    exit;
}

// NUEVO: Consulta rápida para contar reservas pendientes para la notificación del menú
$stmtCount = $pdo->query("SELECT COUNT(*) as total FROM reservas WHERE estado_reserva = 'Pendiente'");
$cantPendientes = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// CAMBIO AQUÍ: Ahora por defecto el módulo cargará 'inicio' en lugar de la tabla directa
$p = isset($_GET['p']) ? $_GET['p'] : 'inicio';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrativo - Hotel Bananos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

   <style>
        :root {
            --sidebar-bg: #1e2229;
            --sidebar-hover: #292f3b;
            --sidebar-active: #0d6efd;
            --content-bg: #f4f6f9;
            --text-main: #212529;
            --navbar-height: 117px; /* NUEVO: Guardamos la altura de tu navbar */
        }

        body {
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: var(--content-bg);
            color: var(--text-main);
            overflow: hidden; /* NUEVO: Evita el scroll doble en toda la ventana */
        }

        /* Navbar Estilizada */
        .custom-navbar {
            background-color: #111418 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 0.5rem 1.5rem;
            /* NUEVO: Fijamos la barra arriba */
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1030;
            height: var(--navbar-height);
        }

        .user-badge {
            background: rgba(255, 255, 255, 0.08);
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.9rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Estructura Principal */
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
            flex-grow: 1;
            /* NUEVO: Bajamos el contenido para que la navbar fija no lo tape y limitamos su altura */
            margin-top: var(--navbar-height);
            height: calc(100vh - var(--navbar-height));
        }

        /* Sidebar Elegante y de Alto Contraste */
        #sidebar {
            min-width: 260px;
            max-width: 260px;
            background: var(--sidebar-bg);
            color: #ffffff;
            transition: all 0.3s ease;
            border-right: 1px solid rgba(0, 0, 0, 0.15);
            box-shadow: 4px 0 10px rgba(0, 0, 0, 0.02);
            /* NUEVO: Hacemos que se quede pegado a la izquierda */
            position: sticky;
            top: 0;
            height: 100%;
        }

        #sidebar .sidebar-heading {
            font-size: 0.75rem;
            letter-spacing: 0.08rem;
            color: rgba(255, 255, 255, 0.4) !important;
            padding: 10px 24px;
            margin-top: 15px;
        }

        #sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            padding: 12px 20px;
            margin: 4px 14px;
            font-size: 0.92rem;
            font-weight: 500;
            display: flex; /* CAMBIO: Corregido de d-flex a flex para alinear correctamente los badges */
            align-items: center;
            justify-content: space-between; /* NUEVO: Envía el badge al extremo derecho */
            transition: all 0.2s ease;
        }

        #sidebar .nav-link .nav-label-wrapper {
            display: flex;
            align-items: center;
        }

        #sidebar .nav-link i {
            font-size: 1.1rem;
            transition: transform 0.2s ease;
        }

        #sidebar .nav-link:hover {
            background: var(--sidebar-hover);
            color: #ffffff;
        }

        #sidebar .nav-link:hover i {
            transform: translateX(3px);
        }

        #sidebar .nav-link.active {
            background: var(--sidebar-active);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.25);
        }

        /* Área de Contenido Limpia */
        .content-area {
            width: 100%;
            padding: 30px;
            background: var(--content-bg);
            /* NUEVO: Activamos el scroll independiente solo para los módulos (como habitaciones) */
            overflow-y: auto;
            height: 100%;
        }

        .card {
            border: none !important;
            border-radius: 12px !important;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.04) !important;
        }

        .table img {
            width: 48px;
            height: 48px;
            object-fit: cover;
            cursor: pointer;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease;
        }

        .table img:hover {
            transform: scale(1.05);
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-dark custom-navbar shadow-sm">
        <div class="container-fluid d-flex align-items-center justify-content-between">

            <a href="dashboard.php?p=inicio" class="navbar-brand d-flex align-items-center m-0 p-0">
                <img src="../assets/img/logo.png" alt="Logo Hotel Bananos" style="height: 100px; width: auto; object-fit: contain;" class="d-inline-block">
            </a>

            <div class="d-flex align-items-center">
                <div class="text-light user-badge me-3 d-flex align-items-center">
                    <i class="bi bi-person-circle text-info me-2 fs-5"></i>
                    <span>Hola, <strong class="text-white"><?php echo $_SESSION['rol']; ?></strong></span>
                </div>
                <a href="../login/logout.php" class="btn btn-danger btn-sm px-4 rounded-pill fw-semibold shadow-sm">
                    <i class="bi bi-box-arrow-right me-1"></i> Salir
                </a>
            </div>

        </div>
    </nav>

    <div class="wrapper">
        <nav id="sidebar">
            <div class="py-3">
                <p class="sidebar-heading text-uppercase fw-bold mb-1">Menú Principal</p>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a href="dashboard.php?p=inicio" class="nav-link <?php echo ($p == 'inicio') ? 'active' : ''; ?>">
                            <div class="nav-label-wrapper">
                                <i class="bi bi-speedometer2 me-3"></i> Panel de Control
                            </div>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="dashboard.php?p=reservas" class="nav-link <?php echo ($p == 'reservas') ? 'active' : ''; ?>">
                            <div class="nav-label-wrapper">
                                <i class="bi bi-journal-check me-3"></i> Reservas
                            </div>
                            <?php if ($cantPendientes > 0): ?>
                                <span class="badge rounded-pill bg-danger shadow-sm animate-pulse" style="font-size: 0.75rem; padding: 5px 8px;">
                                    <?php echo $cantPendientes; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="dashboard.php?p=habitaciones" class="nav-link <?php echo ($p == 'habitaciones') ? 'active' : ''; ?>">
                            <div class="nav-label-wrapper">
                                <i class="bi bi-door-open me-3"></i> Habitaciones
                            </div>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="dashboard.php?p=disponibilidad" class="nav-link <?php echo ($p == 'disponibilidad') ? 'active' : ''; ?>">
                            <div class="nav-label-wrapper">
                                <i class="bi bi-calendar3 me-3"></i> Disponibilidad
                            </div>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($p == 'clientes') ? 'active' : ''; ?>" href="dashboard.php?p=clientes">
                            <div class="nav-label-wrapper">
                                <i class="bi bi-people-fill me-3"></i> Clientes
                            </div>
                        </a>
                    </li>

                    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'Admin'): ?>
                        <p class="sidebar-heading text-uppercase fw-bold mb-1">Configuración</p>
                        <li class="nav-item">
                            <a href="dashboard.php?p=usuarios" class="nav-link <?php echo ($p == 'usuarios') ? 'active' : ''; ?>">
                                <div class="nav-label-wrapper">
                                    <i class="bi bi-person-badge-fill me-3"></i> Personal / Usuarios
                                </div>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>

        <main class="content-area">
            <?php
            // Se evalúa qué módulo cargar mediante include de forma segura
            switch ($p) {
                case 'inicio':
                    include 'modulos/inicio/inicio.php';
                    break;
                case 'habitaciones':
                    include 'modulos/habitaciones/index.php';
                    break;
                case 'habitaciones_crear':
                    include 'modulos/habitaciones/crear.php';
                    break;
                case 'habitaciones_editar':
                    include 'modulos/habitaciones/editar.php';
                    break;
                case 'clientes':
                    include 'modulos/clientes/index.php';
                    break;
                case 'clientes_crear':
                    include 'modulos/clientes/crear.php';
                    break;
                case 'clientes_editar':
                    include 'modulos/clientes/editar.php';
                    break;
                case 'disponibilidad':
                    include 'modulos/reservas/disponibilidad.php';
                    break;
                case 'usuarios':
                    include 'modulos/usuarios/index.php';
                    break;
                case 'reservas':
                default:
                    include 'modulos/reservas/index_tabla.php';
                    break;
            }
            ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar Tooltips de Bootstrap
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });

            // CONTROLADOR DE GRÁFICOS: Solo se ejecutan si estamos en la vista de 'inicio'
            if (document.getElementById('canvasBarras') && document.getElementById('canvasCircular')) {

                // 1. Configuración Gráfico de Barras Dinámico (Ingresos y Afluencia)
                const ctxBarras = document.getElementById('canvasBarras').getContext('2d');

                // Detectamos el filtro activo desde PHP para cambiar el título del gráfico automáticamente
                const filtroActivo = "<?php echo isset($_GET['filtro']) ? $_GET['filtro'] : 'mes'; ?>";
                let tituloGrafico = 'Ingresos por Mes (S/.)';

                if (filtroActivo === 'dia') {
                    tituloGrafico = 'Ingresos de Hoy (Desglose Semanal - S/.)';
                } else if (filtroActivo === 'semana') {
                    tituloGrafico = 'Ingresos de Esta Semana (S/.)';
                } else if (filtroActivo === 'mes') {
                    tituloGrafico = 'Ingresos de Este Mes (Por Semanas - S/.)';
                } else if (filtroActivo === 'anio') {
                    tituloGrafico = 'Ingresos de Este Año (Por Meses - S/.)';
                }

                new Chart(ctxBarras, {
                    type: 'bar',
                    data: {
                        labels: dataMesesLabels,
                        datasets: [{
                            label: tituloGrafico,
                            data: dataIngresosMes,
                            backgroundColor: '#0d6efd',
                            borderRadius: 6,
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    font: {
                                        weight: 'bold'
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'S/. ' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });

                // 2. Configuración Gráfico Circular (Habitaciones)
                const ctxCircular = document.getElementById('canvasCircular').getContext('2d');
                new Chart(ctxCircular, {
                    type: 'doughnut',
                    data: {
                        labels: ['Disponibles', 'Ocupadas', 'Mantenimiento'],
                        datasets: [{
                            data: [habDisponibles, habOcupadas, habMantenimiento],
                            backgroundColor: ['#198754', '#dc3545', '#ffc107'],
                            borderWidth: 2,
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>