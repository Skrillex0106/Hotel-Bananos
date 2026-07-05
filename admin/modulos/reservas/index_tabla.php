<?php
// CORRECCIÓN SQL: Seleccionamos explícitamente nro_documento y tipo_documento de la tabla de reservas
$sentencia = $pdo->prepare("
    SELECT r.*, 
           r.nro_documento AS dni_reserva, 
           r.tipo_documento AS tipo_doc_reserva,
           h.numero AS num_hab, 
           h.tipo AS tipo_hab 
    FROM reservas r 
    JOIN habitaciones h ON r.id_habitacion = h.id 
    ORDER BY r.id DESC
");
$sentencia->execute();
$todas_las_reservas = $sentencia->fetchAll(PDO::FETCH_ASSOC);

// =========================================================================
// LÓGICA DE CLASIFICACIÓN: Dividimos las reservas en Nuevas (Pendientes) e Historial
// =========================================================================
$reservas_nuevas = [];
$reservas_historial = [];

foreach ($todas_las_reservas as $reserva) {
    if (trim($reserva['estado_reserva']) === 'Pendiente') {
        $reservas_nuevas[] = $reserva;
    } else {
        $reservas_historial[] = $reserva;
    }
}
?>

<style>
    .btn-gradient-primary {
        background: linear-gradient(45deg, #6f42c1, #5a32a3);
        color: white;
        border: none;
        transition: all 0.3s ease;
    }
    .btn-gradient-primary:hover {
        background: linear-gradient(45deg, #5a32a3, #492685);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(111, 66, 193, 0.3);
    }
    .btn-outline-custom {
        border: 2px solid #0dcaf0;
        color: #0dcaf0;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    .btn-outline-custom:hover {
        background-color: #0dcaf0;
        color: white;
        transform: translateY(-2px);
    }
    .custom-table-head {
        background: linear-gradient(90deg, #1e1e2f, #2d2d44);
        color: #f8f9fa;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.82rem;
        letter-spacing: 0.5px;
    }
    .custom-table-head-warning {
        background: linear-gradient(90deg, #ffc107, #ff9800);
        color: #1e1e2f;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.82rem;
        letter-spacing: 0.5px;
    }
    .table-hover tbody tr:hover {
        background-color: rgba(111, 66, 193, 0.04) !important;
        transition: background-color 0.2s ease;
    }
    .badge-pill-custom {
        padding: 0.4em 0.85em;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 50px;
    }
    .btn-action {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .btn-action:hover {
        transform: scale(1.1);
    }
    .text-documento {
        font-family: 'Courier New', Courier, monospace;
        letter-spacing: 0.5px;
        background-color: #f1f3f5;
        padding: 1px 5px;
        border-radius: 4px;
    }
</style>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h3 class="fw-bold text-dark mb-0">
            <i class="bi bi-journal-check text-purple" style="color: #6f42c1;"></i> Gestión de Reservas
        </h3>
        <p class="text-muted small mb-0">Monitoreo, estados de cuenta y control de check-in / check-out</p>
    </div>
    <div class="col-md-6 text-end">
        <a href="dashboard.php?p=disponibilidad" class="btn btn-outline-custom me-2 shadow-sm">
            <i class="bi bi-calendar3"></i> Ver Disponibilidad
        </a>
        <a href="modulos/reservas/crear.php" class="btn btn-gradient-primary shadow-sm">
            <i class="bi bi-plus-lg"></i> Nueva Reserva
        </a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm custom-alert" role="alert" style="border-left: 5px solid #198754 !important; background-color: #e8f5e9;">
        <div class="d-flex align-items-center">
            <i class="bi bi-check-circle-fill text-success fs-4 me-3"></i>
            <div>
                <strong class="text-success">¡Éxito total!</strong>
                <p class="mb-0 text-secondary small">La operación en la reserva ha sido procesada y guardada correctamente.</p>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($reservas_nuevas)): ?>
    <div class="card shadow border-0 mb-5" style="border-radius: 15px; overflow: hidden; border-left: 5px solid #ffc107 !important;">
        <div class="card-header bg-white border-0 pt-3 pb-2 px-4">
            <h5 class="fw-bold text-warning mb-0">
                <i class="bi bi-bell-fill me-2 text-warning"></i> Reservas Nuevas por Confirmar
            </h5>
            <small class="text-muted">Acciones urgentes requeridas para validación de ingresos y vouchers.</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="custom-table-head-warning">
                        <tr>
                            <th class="ps-4 py-3">ID</th>
                            <th class="py-3">Cliente / Documento</th>
                            <th class="py-3">Habitación</th>
                            <th class="py-3">Fechas Estancia</th>
                            <th class="py-3">Pago / Operación</th>
                            <th class="text-center py-3">Voucher (Yape)</th>
                            <th class="text-center py-3">Comprobante Elegido</th> 
                            <th class="py-3">Estado</th>
                            <th class="text-center py-3 pe-4">Validar en Recepción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservas_nuevas as $r): ?>
                            <tr>
                                <td class="fw-bold text-dark ps-4">#<?php echo $r['id']; ?></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="text-dark fw-bold mb-1" style="font-size: 0.95rem;"><?php echo htmlspecialchars($r['nombre_cliente']); ?></span>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="badge bg-light text-dark border" style="font-size: 0.65rem; font-weight: 700;">
                                                <?php echo htmlspecialchars($r['tipo_doc_reserva'] ?? 'DNI'); ?>
                                            </span> 
                                            <small class="text-muted text-documento fw-bold" style="font-size: 0.75rem;">
                                                <?php echo htmlspecialchars($r['dni_reserva']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <div><span class="badge bg-dark badge-pill-custom">Hab. <?php echo htmlspecialchars($r['num_hab']); ?></span></div>
                                        <small class="text-muted mt-1" style="font-size: 0.8rem;"><i class="bi bi-door-open-fill text-secondary me-1"></i><?php echo htmlspecialchars($r['tipo_hab']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.85rem;">
                                        <span class="text-success"><i class="bi bi-calendar-check me-1"></i><b>In:</b> <?php echo htmlspecialchars($r['fecha_llegada']); ?></span><br>
                                        <span class="text-danger"><i class="bi bi-calendar-x me-1"></i><b>Out:</b> <?php echo htmlspecialchars($r['fecha_salida']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold" style="color: #6f42c1; font-size: 0.9rem;">
                                            <i class="bi bi-wallet2 me-1"></i><?php echo htmlspecialchars($r['metodo_pago']); ?>
                                        </span>
                                        <small class="text-muted" style="font-size: 0.75rem;">Op: <span class="badge bg-light text-secondary border fw-normal"><?php echo htmlspecialchars($r['nro_operacion']); ?></span></small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($r['comprobante_img'])): ?>
                                        <?php $ruta_completa = "../assets/img/comprobantes/" . $r['comprobante_img']; ?>
                                        <button type="button" 
                                                class="btn btn-sm text-white px-3 py-1 shadow-sm rounded-pill align-middle fw-semibold" 
                                                style="background: linear-gradient(45deg, #ffc107, #ff9800); color: #212529 !important; font-size: 0.78rem; border: none;"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalComprobante" 
                                                data-bs-img="<?php echo $ruta_completa; ?>"
                                                data-bs-cliente="<?php echo htmlspecialchars($r['nombre_cliente']); ?>"
                                                title="Ver captura en pantalla">
                                            <i class="bi bi-eye-fill me-1"></i> Ver Yape
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small"><i><i class="bi bi-slash-circle me-1"></i>Sin archivo</i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php 
                                    $comp_elegido = strtoupper($r['tipo_comprobante'] ?? 'ORDEN');
                                    if ($comp_elegido == 'FACTURA') {
                                        echo '<span class="badge bg-danger border border-danger-subtle badge-pill-custom"><i class="bi bi-building-check me-1"></i>FACTURA</span>';
                                    } elseif ($comp_elegido == 'BOLETA') {
                                        echo '<span class="badge bg-success border border-success-subtle badge-pill-custom"><i class="bi bi-receipt me-1"></i>BOLETA</span>';
                                    } elseif ($comp_elegido == 'COTIZACION' || $comp_elegido == 'COTIZACIÓN') {
                                        echo '<span class="badge bg-warning text-dark border border-warning-subtle badge-pill-custom"><i class="bi bi-file-earmark-text me-1"></i>COTIZACIÓN</span>';
                                    } else {
                                        echo '<span class="badge bg-secondary border border-secondary-subtle badge-pill-custom"><i class="bi bi-file-earmark-check me-1"></i>ORDEN</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-warning-subtle text-warning-dominant badge-pill-custom border border-warning-subtle" style="background-color: #fff3cd; color: #856404;">
                                        <i class="bi bi-hourglass-split me-1"></i>Pendiente
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="d-inline-flex gap-1 p-1 bg-light border rounded-3 shadow-sm">
                                        <a href="modulos/reservas/cambiar_estado.php?id=<?php echo $r['id']; ?>&nuevo_estado=Confirmada" class="btn btn-action btn-success text-white" data-bs-toggle="tooltip" title="Confirmar Reserva Ahora">
                                            <i class="bi bi-check-lg fs-6"></i>
                                        </a>
                                        <a href="modulos/reservas/editar.php?id=<?php echo $r['id']; ?>" class="btn btn-action btn-warning text-dark" data-bs-toggle="tooltip" title="Editar">
                                            <i class="bi bi-pencil-square fs-6"></i>
                                        </a>
                                        <a href="modulos/reservas/eliminar.php?id=<?php echo $r['id']; ?>" class="btn btn-action btn-danger text-white" onclick="return confirm('¿Está seguro de eliminar esta reserva pendiente?')" data-bs-toggle="tooltip" title="Eliminar">
                                            <i class="bi bi-trash fs-6"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card shadow border-0" style="border-radius: 15px; overflow: hidden;">
    <div class="card-header bg-white border-0 pt-3 pb-0 px-4">
        <h5 class="fw-bold text-dark mb-0">Historial y Control General</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="custom-table-head">
                    <tr>
                        <th class="ps-4 py-3">ID</th>
                        <th class="py-3">Cliente / Documento</th>
                        <th class="py-3">Habitación</th>
                        <th class="py-3">Fechas Estancia</th>
                        <th class="py-3">Pago / Operación</th>
                        <th class="text-center py-3">Voucher (Yape)</th>
                        <th class="text-center py-3">Comprobante Elegido</th> 
                        <th class="py-3">Estado</th>
                        <th class="text-center py-3 pe-4">Acciones (CRUD)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservas_historial)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No hay reservas procesadas en el historial técnico.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reservas_historial as $r): ?>
                            <tr>
                                <td class="fw-bold text-secondary ps-4">#<?php echo $r['id']; ?></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="text-dark fw-bold mb-1" style="font-size: 0.95rem;"><?php echo htmlspecialchars($r['nombre_cliente']); ?></span>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="badge bg-light text-dark border" style="font-size: 0.65rem; font-weight: 700;">
                                                <?php echo htmlspecialchars($r['tipo_doc_reserva'] ?? 'DNI'); ?>
                                            </span> 
                                            <small class="text-muted text-documento fw-bold" style="font-size: 0.75rem;">
                                                <?php echo htmlspecialchars($r['dni_reserva']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <div><span class="badge bg-dark badge-pill-custom">Hab. <?php echo htmlspecialchars($r['num_hab']); ?></span></div>
                                        <small class="text-muted mt-1" style="font-size: 0.8rem;"><i class="bi bi-door-open-fill text-secondary me-1"></i><?php echo htmlspecialchars($r['tipo_hab']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.85rem;">
                                        <span class="text-success"><i class="bi bi-calendar-check me-1"></i><b>In:</b> <?php echo htmlspecialchars($r['fecha_llegada']); ?></span><br>
                                        <span class="text-danger"><i class="bi bi-calendar-x me-1"></i><b>Out:</b> <?php echo htmlspecialchars($r['fecha_salida']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold" style="color: #6f42c1; font-size: 0.9rem;">
                                            <i class="bi bi-wallet2 me-1"></i><?php echo htmlspecialchars($r['metodo_pago']); ?>
                                        </span>
                                        <small class="text-muted" style="font-size: 0.75rem;">Op: <span class="badge bg-light text-secondary border fw-normal"><?php echo htmlspecialchars($r['nro_operacion']); ?></span></small>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($r['comprobante_img'])): ?>
                                        <?php $ruta_completa = "../assets/img/comprobantes/" . $r['comprobante_img']; ?>
                                        <button type="button" 
                                                class="btn btn-sm text-white px-3 py-1 shadow-sm rounded-pill align-middle fw-semibold" 
                                                style="background: linear-gradient(45deg, #6f42c1, #8553e6); font-size: 0.78rem; border: none;"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalComprobante" 
                                                data-bs-img="<?php echo $ruta_completa; ?>"
                                                data-bs-cliente="<?php echo htmlspecialchars($r['nombre_cliente']); ?>"
                                                title="Ver captura en pantalla">
                                            <i class="bi bi-eye-fill me-1"></i> Ver Yape
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small"><i><i class="bi bi-slash-circle me-1"></i>Sin archivo</i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="modulos/reservas/imprimir_comprobante.php?id=<?php echo $r['id']; ?>" 
                                       target="_blank" 
                                       style="text-decoration: none; display: inline-block;" 
                                       data-bs-toggle="tooltip" 
                                       title="Haga clic para ver el documento digital">
                                        <?php 
                                        $comp_elegido = strtoupper($r['tipo_comprobante'] ?? 'ORDEN');
                                        if ($comp_elegido == 'FACTURA') {
                                            echo '<span class="badge bg-danger border border-danger-subtle badge-pill-custom"><i class="bi bi-building-check me-1"></i>FACTURA</span>';
                                        } elseif ($comp_elegido == 'BOLETA') {
                                            echo '<span class="badge bg-success border border-success-subtle badge-pill-custom"><i class="bi bi-receipt me-1"></i>BOLETA</span>';
                                        } elseif ($comp_elegido == 'COTIZACION' || $comp_elegido == 'COTIZACIÓN') {
                                            echo '<span class="badge bg-warning text-dark border border-warning-subtle badge-pill-custom"><i class="bi bi-file-earmark-text me-1"></i>COTIZACIÓN</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary border border-secondary-subtle badge-pill-custom"><i class="bi bi-file-earmark-check me-1"></i>ORDEN</span>';
                                        }
                                        ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if ($r['estado_reserva'] == 'Confirmada'): ?>
                                        <span class="badge bg-success-subtle text-success badge-pill-custom border border-success-subtle">
                                            <i class="bi bi-check2-circle me-1"></i>Confirmada
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary badge-pill-custom border border-secondary-subtle">
                                            <?php echo htmlspecialchars($r['estado_reserva']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="d-inline-flex gap-1 p-1 bg-light border rounded-3 shadow-sm">
                                        <a href="modulos/reservas/imprimir_comprobante.php?id=<?php echo $r['id']; ?>" 
                                           target="_blank" 
                                           class="btn btn-action btn-primary text-white" 
                                           data-bs-toggle="tooltip" 
                                           title="Imprimir Físico (<?php echo $comp_elegido; ?>)">
                                             <i class="bi bi-printer fs-6"></i>
                                        </a>
                                        <?php 
                                        $telefono_cliente = preg_replace('/[^0-9]/', '', $r['telefono'] ?? '');
                                        $texto_whatsapp = "¡Hola *".htmlspecialchars($r['nombre_cliente'])."*! Te saludamos de la recepción de tu Hotel 🏨. Le adjuntamos el enlace directo a su *" . $comp_elegido . "* digital de reserva: " . urlencode("http://tu-servidor-o-ip/hotel/modulos/reservas/imprimir_comprobante.php?id=" . $r['id']);
                                        if (strlen($telefono_cliente) == 9) { $telefono_cliente = "51" . $telefono_cliente; }
                                        ?>
                                        <a href="https://api.whatsapp.com/send?phone=<?php echo $telefono_cliente; ?>&text=<?php echo $texto_whatsapp; ?>" 
                                           target="_blank" 
                                           class="btn btn-action btn-success text-white" 
                                           data-bs-toggle="tooltip" 
                                           title="Enviar por WhatsApp">
                                             <i class="bi bi-whatsapp fs-6"></i>
                                        </a>
                                        <a href="modulos/reservas/cambiar_estado.php?id=<?php echo $r['id']; ?>&nuevo_estado=Confirmada" class="btn btn-action btn-success text-white" data-bs-toggle="tooltip" title="Confirmar Reserva">
                                            <i class="bi bi-check-lg fs-6"></i>
                                        </a>
                                        <a href="modulos/reservas/editar.php?id=<?php echo $r['id']; ?>" class="btn btn-action btn-warning text-dark" data-bs-toggle="tooltip" title="Editar u Optar">
                                            <i class="bi bi-pencil-square fs-6"></i>
                                        </a>
                                        <a href="modulos/reservas/eliminar.php?id=<?php echo $r['id']; ?>" class="btn btn-action btn-danger text-white" onclick="return confirm('¿Está seguro de eliminar esta reserva del historial?')" data-bs-toggle="tooltip" title="Eliminar">
                                            <i class="bi bi-trash fs-6"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalComprobante" tabindex="-1" aria-labelledby="modalComprobanteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header text-white" style="background: linear-gradient(45deg, #1e1e2f, #6f42c1);">
                <h5 class="modal-title" id="modalComprobanteLabel" style="font-size: 1rem; font-weight: 600;"><i class="bi bi-receipt me-2"></i> Comprobante de Pago</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center bg-light p-4">
                <img src="" id="imgModalComprobante" class="img-fluid rounded shadow border bg-white" alt="Comprobante" style="max-height: 520px; object-fit: contain; width: 100%;">
            </div>
            <div class="modal-footer py-2 bg-white justify-content-center border-0">
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4" data-bs-dismiss="modal" style="font-weight: 500;">Cerrar Vista</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const modalComprobante = document.getElementById('modalComprobante');
    if (modalComprobante) {
        modalComprobante.addEventListener('show.bs.modal', function (event) {
            const boton = event.relatedTarget;
            const rutaImagen = boton.getAttribute('data-bs-img');
            const nombreCliente = boton.getAttribute('data-bs-cliente');
            
            const modalImg = modalComprobante.querySelector('#imgModalComprobante');
            const modalTitle = modalComprobante.querySelector('.modal-title');
            
            modalImg.src = rutaImagen;
            modalTitle.innerHTML = `<i class="bi bi-receipt-cutoff me-2 text-warning"></i> Voucher de Pago: <span class="fw-light">${nombreCliente}</span>`;
        });
    }
});
</script>