<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Conexión dinámica robusta para la estructura admin/modulos/clientes/index.php
if (file_exists('../config/db.php')) {
    include '../config/db.php'; // Por si se ejecuta desde la carpeta intermedia
} elseif (file_exists('../../config/db.php')) {
    include '../../config/db.php'; // Si config está dentro de admin/
} elseif (file_exists('../../../config/db.php')) {
    include '../../../config/db.php'; // Si config está en la raíz del proyecto
} else {
    // Si se incluye desde el dashboard.php en la raíz de admin, buscará config/db.php directamente
    if (file_exists('config/db.php')) {
        include 'config/db.php';
    } else {
        die("Error: No se pudo encontrar el archivo de conexión db.php");
    }
}

// --- AJAX ENDPOINT: Si se solicita información de reservas de un cliente ---
if (isset($_GET['action']) && $_GET['action'] === 'get_reservas') {
    header('Content-Type: application/json');
    $dni = $_GET['dni'] ?? '';

    // CONSULTA AJUSTADA: Se agrega 'tipo_comprobante' para la visualización del formato imprimible
    $stmtRes = $pdo->prepare("SELECT r.id, r.fecha_llegada, r.fecha_salida, r.monto_total, r.estado_reserva, r.comprobante_img, r.tipo_comprobante, h.numero as num_habitacion 
                              FROM reservas r 
                              LEFT JOIN habitaciones h ON r.id_habitacion = h.id 
                              WHERE r.nro_documento = ? 
                              ORDER BY r.fecha_llegada DESC");
    $stmtRes->execute([$dni]);
    $reservas = $stmtRes->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($reservas);
    exit; // Detiene la ejecución para que solo devuelva los datos JSON limpios
}

// Procesar eliminación segura si se solicita
if (isset($_GET['action']) && $_GET['action'] === 'eliminar') {
    $id_eliminar = $_GET['id'] ?? null;
    if ($id_eliminar) {

        // 1. OBTENEMOS EL DNI DEL CLIENTE QUE SE DESEA ELIMINAR
        $buscarDni = $pdo->prepare("SELECT nro_documento FROM clientes WHERE id = ?");
        $buscarDni->execute([$id_eliminar]);
        $cliente = $buscarDni->fetch(PDO::FETCH_ASSOC);

        if ($cliente) {
            $dni_cliente = $cliente['nro_documento'];

            // Buscamos en 'reservas' usando 'nro_documento' tal como está en tu DB
            $check = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE nro_documento = ?");
            $check->execute([$dni_cliente]);

            if ($check->fetchColumn() > 0) {
                $error = "No se puede eliminar este cliente porque tiene reservas asociadas e historial en el hotel.";
            } else {
                // Si no tiene reservas, procedemos a borrarlo físicamente por su ID
                $del = $pdo->prepare("DELETE FROM clientes WHERE id = ?");
                if ($del->execute([$id_eliminar])) {
                    echo "<script>window.location.href='dashboard.php?p=clientes&msg=deleted';</script>";
                    exit;
                }
            }
        }
    }
}

// Obtener todos los clientes cruzando datos con su última reserva para mostrar el comprobante en la tabla principal
$stmt = $pdo->query("SELECT c.*, 
                            (SELECT r.tipo_comprobante FROM reservas r WHERE r.nro_documento = c.nro_documento ORDER BY r.id DESC LIMIT 1) as ultimo_comprobante,
                            (SELECT r.id FROM reservas r WHERE r.nro_documento = c.nro_documento ORDER BY r.id DESC LIMIT 1) as ultima_reserva_id
                     FROM clientes c 
                     ORDER BY c.nombre ASC");
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$msg = $_GET['msg'] ?? '';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3><i class="bi bi-people-fill text-primary"></i> Gestión de Clientes</h3>
        <p class="text-muted mb-0">Administra el padrón de huéspedes registrados en el sistema.</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <a href="dashboard.php?p=clientes_crear" class="btn btn-primary shadow-sm">
            <i class="bi bi-person-plus-fill"></i> Registrar Cliente
        </a>
    </div>
</div>

<?php if ($msg == 'success'): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill"></i> ¡Cliente registrado exitosamente!
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($msg == 'updated'): ?>
    <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-info-circle-fill"></i> Datos del cliente actualizados correctamente.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($msg == 'deleted'): ?>
    <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-trash-fill"></i> Cliente eliminado del registro histórico.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger shadow-sm border-start border-4 border-danger">
        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="card shadow border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary">
                    <tr>
                        <th class="ps-4">Nombre Completo</th>
                        <th>Documento</th>
                        <th>Número</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th class="text-center">Último Comprobante</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientes)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-people d-block display-4 mb-2 text-black-50"></i>
                                No hay clientes registrados en la base de datos.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $c): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-dark">
                                    <i class="bi bi-person-circle text-muted me-2"></i>
                                    <?php echo htmlspecialchars($c['nombre']); ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary opacity-75">
                                        <?php echo htmlspecialchars($c['tipo_documento']); ?>
                                    </span>
                                </td>
                                <td class="font-monospace fw-bold"><?php echo htmlspecialchars($c['nro_documento']); ?></td>
                                <td><?php echo htmlspecialchars($c['email'] ?: '---'); ?></td>
                                <td><?php echo htmlspecialchars($c['telefono'] ?: '---'); ?></td>
                                <td class="text-center">
                                    <?php if (!empty($c['ultimo_comprobante'])): ?>
                                        <a href="modulos/reservas/imprimir_comprobante.php?id=<?php echo $c['ultima_reserva_id']; ?>" 
                                           target="_blank" 
                                           style="text-decoration: none;" 
                                           title="Clic para imprimir/ver comprobante">
                                            <?php 
                                            $comp = strtoupper($c['ultimo_comprobante']);
                                            if ($comp == 'FACTURA') echo '<span class="badge bg-danger rounded-pill px-2 py-1"><i class="bi bi-building-check me-1"></i>FACTURA</span>';
                                            elseif ($comp == 'BOLETA') echo '<span class="badge bg-success rounded-pill px-2 py-1"><i class="bi bi-receipt me-1"></i>BOLETA</span>';
                                            else echo '<span class="badge bg-secondary rounded-pill px-2 py-1"><i class="bi bi-file-earmark-text me-1"></i>'.$comp.'</span>';
                                            ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small"><i>Ninguno</i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <button type="button" class="btn btn-sm btn-outline-info me-1 btn-view-cliente"
                                        title="Visualizar Datos"
                                        data-nombre="<?php echo htmlspecialchars($c['nombre']); ?>"
                                        data-tipo="<?php echo htmlspecialchars($c['tipo_documento']); ?>"
                                        data-dni="<?php echo htmlspecialchars($c['nro_documento']); ?>"
                                        data-email="<?php echo htmlspecialchars($c['email'] ?: 'No registrado'); ?>"
                                        data-telefono="<?php echo htmlspecialchars($c['telefono'] ?: 'No registrado'); ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    <a href="dashboard.php?p=clientes_editar&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-warning me-1" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="dashboard.php?p=clientes&action=eliminar&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Estás seguro de que deseas eliminar este cliente? Esta acción no se puede deshacer.');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCliente" tabindex="-1" aria-labelledby="modalClienteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalClienteLabel"><i class="bi bi-person-lines-fill"></i> Perfil Detallado del Huésped</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="text-muted small d-block">Nombre Completo</label>
                        <strong id="m-nombre" class="fs-5 text-dark">---</strong>
                    </div>
                    <div class="col-md-3">
                        <label class="text-muted small d-block">Tipo Documento</label>
                        <span id="m-tipo" class="badge bg-secondary">---</span>
                    </div>
                    <div class="col-md-3">
                        <label class="text-muted small d-block">Número de Documento</label>
                        <strong id="m-dni" class="font-monospace">---</strong>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small d-block">Correo Electrónico</label>
                        <span id="m-email">---</span>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small d-block">Teléfono / Celular</label>
                        <span id="m-telefono">---</span>
                    </div>
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-secondary"><i class="bi bi-calendar-check"></i> Historial de Estancias</h5>
                    <button type="button" id="btnCargarReservas" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-clockwise"></i> Ver Reservas Realizadas
                    </button>
                </div>

                <div id="contenedorReservas" class="table-responsive d-none">
                    <table class="table table-bordered table-sm align-middle text-center">
                        <thead class="table-dark small">
                            <tr>
                                <th>ID Reserva</th>
                                <th>Habitación</th>
                                <th>Ingreso</th>
                                <th>Salida</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Comprobantes</th>
                            </tr>
                        </thead>
                        <tbody id="tablaReservasCuerpo" class="small">
                        </tbody>
                    </table>
                </div>

                <div id="sinReservasMsg" class="alert alert-light text-center py-3 mb-0 text-muted d-none">
                    <i class="bi bi-calendar-x d-block fs-3 text-black-50 mb-1"></i>
                    Este cliente no registra ningún movimiento de reserva en el hotel.
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar Ventana</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const modalElement = document.getElementById('modalCliente');
        const bsModal = new bootstrap.Modal(modalElement);
        let currentDni = "";

        // Capturar clicks en los botones de Visualizar
        document.querySelectorAll('.btn-view-cliente').forEach(button => {
            button.addEventListener('click', function() {
                const nombre = this.getAttribute('data-nombre');
                const tipo = this.getAttribute('data-tipo');
                currentDni = this.getAttribute('data-dni');
                const email = this.getAttribute('data-email');
                const telefono = this.getAttribute('data-telefono');

                document.getElementById('m-nombre').innerText = nombre;
                document.getElementById('m-tipo').innerText = tipo;
                document.getElementById('m-dni').innerText = currentDni;
                document.getElementById('m-email').innerText = email;
                document.getElementById('m-telefono').innerText = telefono;

                document.getElementById('contenedorReservas').classList.add('d-none');
                document.getElementById('sinReservasMsg').classList.add('d-none');

                bsModal.show();
            });
        });

        // Acción del botón "Ver Reservas Realizadas" vía AJAX Fetch
        document.getElementById('btnCargarReservas').addEventListener('click', () => {
            const cuerpoTabla = document.getElementById('tablaReservasCuerpo');
            cuerpoTabla.innerHTML = `<tr><td colspan="7" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Buscando registros...</td></tr>`;

            document.getElementById('contenedorReservas').classList.remove('d-none');
            document.getElementById('sinReservasMsg').classList.add('d-none');

            // Petición asíncrona apuntando dinámicamente al parámetro correcto del dashboard
            fetch(`dashboard.php?p=clientes&action=get_reservas&dni=${currentDni}`)
                .then(response => response.json())
                .then(data => {
                    cuerpoTabla.innerHTML = ""; 

                    if (data.length === 0) {
                        document.getElementById('contenedorReservas').classList.add('d-none');
                        document.getElementById('sinReservasMsg').classList.remove('d-none');
                        return;
                    }

                    data.forEach(res => {
                        let badgeColor = 'bg-secondary';
                        if (res.estado_reserva === 'Confirmada' || res.estado_reserva === 'Pagado') badgeColor = 'bg-success';
                        if (res.estado_reserva === 'Pendiente') badgeColor = 'bg-warning text-dark';
                        if (res.estado_reserva === 'Cancelada') badgeColor = 'bg-danger';

                        let comprobanteHtml = '';
                        let textoTipoComprobante = res.tipo_comprobante ? res.tipo_comprobante.toUpperCase() : 'VER';
                        
                        // Enlace corregido respetando la ubicación desde admin/dashboard.php
                        comprobanteHtml += `<a href="modulos/reservas/imprimir_comprobante.php?id=${res.id}" target="_blank" class="btn btn-xs btn-primary py-0 px-1 me-1" style="font-size: 0.72rem;" title="Ver Documento Imprimible">
                            <i class="bi bi-printer"></i> ${textoTipoComprobante}
                        </a>`;

                        if (res.comprobante_img) {
                            comprobanteHtml += `<a href="../img/comprobantes/${res.comprobante_img}" target="_blank" class="btn btn-xs btn-outline-success py-0 px-1" style="font-size: 0.72rem;" title="Ver Imagen / Voucher Adjunto">
                                <i class="bi bi-image"></i> Voucher
                            </a>`;
                        } else {
                            comprobanteHtml += `<span class="text-muted d-block" style="font-size: 0.68rem;">Sin voucher</span>`;
                        }

                        cuerpoTabla.innerHTML += `
                        <tr>
                            <td class="fw-bold text-primary">#${res.id}</td>
                            <td><span class="badge bg-dark">Hab. ${res.num_habitacion || 'Asignada'}</span></td>
                            <td>${res.fecha_llegada}</td>
                            <td>${res.fecha_salida}</td>
                            <td class="fw-bold">S/ ${parseFloat(res.monto_total).toFixed(2)}</td>
                            <td><span class="badge ${badgeColor}">${res.estado_reserva}</span></td>
                            <td class="text-start">${comprobanteHtml}</td>
                        </tr>
                        `;
                    });
                })
                .catch(error => {
                    console.error("Error cargando reservas:", error);
                    cuerpoTabla.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-2"><i class="bi bi-exclamation-octagon"></i> Error al cargar el historial.</td></tr>`;
                });
        });
    });
</script>