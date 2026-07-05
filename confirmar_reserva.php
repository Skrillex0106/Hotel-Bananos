<?php
// confirmar_reserva.php - VERSIÓN FINAL PREMIUM CORPORATIVA ADAPTADA AL DISEÑO DE TU EMPRESA
require_once 'includes/funciones.php';
include 'config/db.php';

// 1. SOLUCIÓN A LA HORA Y CONFIGURACIÓN DE ENTORNO
date_default_timezone_set('America/Lima');
$fecha_emision = date('d/m/Y H:i');

// Inicialización de seguridad para evitar errores visuales
$exito = false;
$id_recuperado = '';
$datos_cliente = ['nombre' => 'Huésped', 'email' => 'no definido', 'documento' => '', 'tipo_doc' => 'DNI', 'telefono' => ''];
$datos_reserva = ['id_habitacion' => '?', 'entrada' => '', 'salida' => '', 'total' => 0];
$adultos = 1;
$ninos = 0;
$titulo_documento = "ORDEN DE RESERVA"; // Valor por defecto

// LÓGICA DE PROCESAMIENTO CUANDO SE ENVÍA EL FORMULARIO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Captura de datos desde el formulario (registro.php)
    $nombre           = trim($_POST['nombre'] ?? 'Huésped');
    $nro_documento    = trim($_POST['nro_documento'] ?? ($_POST['dni'] ?? ''));
    $tipo_documento   = trim($_POST['tipo_documento'] ?? ($_POST['tipo_doc'] ?? 'DNI'));
    $email            = trim($_POST['email'] ?? '');
    $telefono         = trim($_POST['telefono'] ?? '');

    $adultos          = $_POST['adultos'] ?? 1;
    $ninos            = $_POST['ninos'] ?? 0;

    $id_habitacion    = $_POST['id_habitacion'] ?? '0';
    $fecha_entrada    = $_POST['fecha_entrada'] ?? '';
    $fecha_salida     = $_POST['fecha_salida'] ?? '';
    $monto_total      = $_POST['monto_total'] ?? 0;

    // Capturamos el tipo de comprobante seleccionado por el usuario
    $tipo_comprobante = strtoupper(trim($_POST['tipo_comprobante'] ?? 'ORDEN'));

    // Guardamos en el array temporal para renderizar la interfaz HTML de abajo
    $datos_cliente = [
        'nombre'    => $nombre,
        'documento' => $nro_documento,
        'tipo_doc'  => $tipo_documento,
        'email'     => $email,
        'telefono'  => $telefono
    ];

    $datos_reserva = [
        'id_habitacion' => $id_habitacion,
        'entrada'       => $fecha_entrada,
        'salida'        => $fecha_salida,
        'total'         => $monto_total
    ];

    try {
        $pdo->beginTransaction();

        // 1. CONTROL DE CLIENTES: Buscar si ya existe por su 'nro_documento'
        $stmtCheck = $pdo->prepare("SELECT id FROM clientes WHERE nro_documento = ? LIMIT 1");
        $stmtCheck->execute([$nro_documento]);
        $clienteExistente = $stmtCheck->fetch();

        if ($clienteExistente) {
            $id_cliente = $clienteExistente['id'];
            // Actualizamos datos de contacto por si cambiaron en esta nueva visita
            $stmtUpdate = $pdo->prepare("UPDATE clientes SET nombre = ?, email = ?, telefono = ?, tipo_documento = ? WHERE id = ?");
            $stmtUpdate->execute([$nombre, $email, $telefono, $tipo_documento, $id_cliente]);
        } else {
            // Si es nuevo, lo registramos usando las columnas oficiales de tu tabla
            $stmtInsert = $pdo->prepare("INSERT INTO clientes (nombre, tipo_documento, nro_documento, email, telefono) VALUES (?, ?, ?, ?, ?)");
            $stmtInsert->execute([$nombre, $tipo_documento, $nro_documento, $email, $telefono]);
            $id_cliente = $pdo->lastInsertId();
        }

        // 2. REGISTRO DE LA RESERVA: Se incluye la columna 'tipo_comprobante'
        $sqlReserva = "INSERT INTO reservas (
                            nombre_cliente, tipo_documento, nro_documento, email, telefono, 
                            id_habitacion, fecha_llegada, fecha_salida, monto_total, estado_reserva, tipo_comprobante
                       ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pendiente', ?)";

        $stmtReserva = $pdo->prepare($sqlReserva);
        $stmtReserva->execute([
            $nombre,
            $tipo_documento,
            $nro_documento,
            $email,
            $telefono,
            $id_habitacion,
            $fecha_entrada,
            $fecha_salida,
            $monto_total,
            $tipo_comprobante
        ]);

        $id_recuperado = $pdo->lastInsertId();

        // 3. ACTUALIZAR ESTADO DE LA HABITACIÓN
        $stmtHab = $pdo->prepare("UPDATE habitaciones SET estado = 'Reservada' WHERE id = ?");
        $stmtHab->execute([$id_habitacion]);

        $pdo->commit();
        $exito = true;

        // Evaluamos dinámicamente el título según el comprobante procesado
        if ($tipo_comprobante == 'BOLETA') {
            $titulo_documento = "BOLETA ELECTRÓNICA";
        } elseif ($tipo_comprobante == 'FACTURA') {
            $titulo_documento = "FACTURA ELECTRÓNICA";
        } elseif ($tipo_comprobante == 'COTIZACION' || $tipo_comprobante == 'COTIZACIÓN') {
            $titulo_documento = "COTIZACIÓN DE RESERVA";
        } else {
            $titulo_documento = "ORDEN DE RESERVA";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error al procesar la reserva en la Base de Datos: " . $e->getMessage());
    }
} elseif (isset($_GET['id'])) {
    // Lectura limpia en caso se acceda mediante la URL con ?id=X (p.ej., redirecciones o consultas)
    $stmt = $pdo->prepare("SELECT * FROM reservas WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $reserva_db = $stmt->fetch();

    if ($reserva_db) {
        $exito = true;
        $id_recuperado = $reserva_db['id'];

        // Evaluamos el tipo de comprobante guardado en la base de datos
        $comprobante_bd = strtoupper($reserva_db['tipo_comprobante'] ?? 'ORDEN');
        if ($comprobante_bd == 'BOLETA') {
            $titulo_documento = "BOLETA ELECTRÓNICA";
        } elseif ($comprobante_bd == 'FACTURA') {
            $titulo_documento = "FACTURA ELECTRÓNICA";
        } elseif ($comprobante_bd == 'COTIZACION' || $comprobante_bd == 'COTIZACIÓN') {
            $titulo_documento = "COTIZACIÓN DE RESERVA";
        } else {
            $titulo_documento = "ORDEN DE RESERVA";
        }

        $datos_cliente = [
            'nombre'    => $reserva_db['nombre_cliente'],
            'email'     => $reserva_db['email'],
            'documento' => $reserva_db['nro_documento'] ?? ($reserva_db['dni'] ?? '-'),
            'tipo_doc'  => $reserva_db['tipo_documento'] ?? 'DNI',
            'telefono'  => $reserva_db['telefono'] ?? ''
        ];
        $datos_reserva = [
            'id_habitacion' => $reserva_db['id_habitacion'],
            'entrada'       => $reserva_db['fecha_llegada'],
            'salida'        => $reserva_db['fecha_salida'],
            'total'         => $reserva_db['monto_total']
        ];
    }
}

// Redirección de seguridad si no hay datos válidos
if (!$exito && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Formatear el correlativo visual de la reserva (Ej: N° 001 - 000005)
$numero_correlativo = str_pad($id_recuperado, 6, "0", STR_PAD_LEFT);
?>

<?php include 'includes/header.php'; ?>

<div class="container py-4 content-to-print">
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="corporate-document-container p-4 p-md-5 mb-4 border bg-white shadow-sm">

                <div class="row align-items-center mb-4">
                    <div class="col-md-7 text-center text-md-start mb-3 mb-md-0">
                        <div class="d-flex align-items-center justify-content-center justify-content-md-start mb-2">
                            <i class="bi bi-building fs-2 text-dark me-2"></i>
                            <h4 class="fw-bold text-uppercase mb-0 tracking-wider">HOTEL BANANOS E.I.R.L.</h4>
                        </div>
                        <p class="mb-1 text-muted small"><i class="bi bi-geo-alt-fill me-1"></i> Av Circunvalacion S/N 084 - Quillabamba, Cusco</p>
                        <p class="mb-1 text-muted small"><i class="bi bi-telephone-fill me-1"></i> +51 984 886 623 | hotelbananos@gmail.com</p>
                        <p class="mb-0 text-muted small"><i class="bi bi-globe me-1"></i> www.hotelbananos.com</p>
                    </div>

                    <div class="col-md-5">
                        <div class="text-center py-3" style="border: 2px solid #000; background-color: #f8f9fa;">
                            <h5 class="fw-bold mb-1 text-muted tracking-widest">R.U.C. 20123456789</h5>
                            <h4 class="fw-bold text-uppercase my-2 tracking-wide text-dark"><?= $titulo_documento ?></h4>
                            <h5 class="fw-bold mb-0 text-danger">N° 001 - <?= $numero_correlativo ?></h5>
                        </div>
                    </div>
                </div>

                <hr class="border-dark my-4">

                <div class="row g-3 mb-4 text-dark small">
                    <div class="col-sm-6">
                        <table class="table table-sm table-borderless mb-0 data-summary-table">
                            <tr>
                                <td class="fw-bold text-muted text-uppercase py-1" style="width: 30%;">Señor(es):</td>
                                <td class="fw-bold text-dark py-1 text-uppercase"><?= htmlspecialchars($datos_cliente['nombre']) ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted text-uppercase py-1"><?= htmlspecialchars($datos_cliente['tipo_doc']) ?>:</td>
                                <td class="text-dark py-1"><?= htmlspecialchars($datos_cliente['documento']) ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted text-uppercase py-1">Teléfono:</td>
                                <td class="text-dark py-1"><?= !empty($datos_cliente['telefono']) ? htmlspecialchars($datos_cliente['telefono']) : '-' ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-sm-6">
                        <table class="table table-sm table-borderless mb-0 data-summary-table">
                            <tr>
                                <td class="fw-bold text-muted text-uppercase py-1" style="width: 40%;">Fecha Emisión:</td>
                                <td class="text-dark py-1"><?= $fecha_emision ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted text-uppercase py-1">Correo Elect.:</td>
                                <td class="text-dark py-1 text-lowercase"><?= htmlspecialchars($datos_cliente['email']) ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-muted text-uppercase py-1">Condición:</td>
                                <td class="py-1"><span class="badge bg-danger text-uppercase fw-bold rounded-1 px-2 py-1 small-badge">PENDIENTE DE PAGO</span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle corporate-table">
                        <thead class="bg-light text-center text-uppercase fw-bold text-secondary small">
                            <tr>
                                <th style="width: 10%;">Item</th>
                                <th style="width: 50%;" class="text-start">Descripción del Servicio Turístico / Hotelero</th>
                                <th style="width: 20%;">Estancia / Rango</th>
                                <th style="width: 20%;" class="text-end">Importe (S/)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center fw-semibold">01</td>
                                <td class="text-start">
                                    <div class="fw-bold text-dark">ALQUILER DE HABITACIÓN N° <?= htmlspecialchars($datos_reserva['id_habitacion']) ?></div>
                                    <div class="text-muted text-opacity-75 xs-text">Hospedaje de la habitación en base a las preferencias indicadas.</div>
                                    <div class="mt-1 text-dark fs-7">
                                        <i class="bi bi-people-fill me-1"></i> <strong>Capacidad ocupada:</strong> <?= (int)$adultos ?> Adultos, <?= (int)$ninos ?> Niños
                                    </div>
                                </td>
                                <td class="text-center small font-monospace">
                                    <span class="d-block text-success fw-bold">IN: <?= !empty($datos_reserva['entrada']) ? date('d/m/Y', strtotime($datos_reserva['entrada'])) : '' ?></span>
                                    <span class="d-block text-danger fw-bold">OUT: <?= !empty($datos_reserva['salida']) ? date('d/m/Y', strtotime($datos_reserva['salida'])) : '' ?></span>
                                </td>
                                <td class="text-end fw-bold font-monospace fs-6">
                                    <?= number_format($datos_reserva['total'], 2) ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="row justify-content-end">
                    <div class="col-md-5 col-sm-7">
                        <table class="table table-sm table-bordered summary-totals-table font-monospace">
                            <tr>
                                <td class="text-end fw-bold bg-light text-muted p-2" style="width: 55%;">OP. GRAVADA:</td>
                                <td class="text-end p-2 text-dark">S/ <?= number_format($datos_reserva['total'] / 1.18, 2) ?></td>
                            </tr>
                            <tr>
                                <td class="text-end fw-bold bg-light text-muted p-2">I.G.V. (18%):</td>
                                <td class="text-end p-2 text-dark">S/ <?= number_format($datos_reserva['total'] - ($datos_reserva['total'] / 1.18), 2) ?></td>
                            </tr>
                            <tr class="table-dark-total" style="background-color: #343a40; color: #fff;">
                                <td class="text-end fw-bold p-2 text-uppercase fs-6">TOTAL NETO:</td>
                                <td class="text-end fw-bold p-2 fs-5 text-success">S/ <?= number_format($datos_reserva['total'], 2) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-12 text-center mt-4">
                        <p class="mb-0 text-center text-opacity-75 xs-text">BIENES TRANSFERIDOS EN LA AMAZONIA REGION SELVA PARA SER CONSUMIDOS EN LA MISMA</p>
                    </div>
                </div>

                <div class="mt-4 p-3 bg-light rounded border text-muted small border-dashed">
                    <p class="mb-1 fw-bold text-dark"><i class="bi bi-info-circle-fill me-1"></i> Términos y Condiciones del Establecimiento:</p>
                    <ul class="mb-0 ps-3 text-opacity-75 xs-text">
                        <li>Este documento representa un pre-registro formal de cotización y reserva del espacio físico del hotel.</li>
                        <li>Las habitaciones que permanezcan en estado "Pendiente de Pago" podrán ser liberadas automáticamente por el sistema si no se registra su respectivo abono electrónico dentro del tiempo límite establecido.</li>
                    </ul>
                </div>

                <div class="mt-4 p-3 bg-warning-subtle rounded text-center border border-warning no-print">
                    <div class="row align-items-center justify-content-between g-3">
                        <div class="col-md-8 text-md-start">
                            <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-shield-fill-check text-success me-1"></i> ¿Deseas regularizar y asegurar tu habitación de inmediato?</h6>
                            <p class="text-muted small mb-0">Elige tu método de pago preferido para procesar el depósito o pasarela segura.</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <button class="btn btn-dark btn-md fw-bold px-4 py-2 text-uppercase text-warning w-100 shadow-sm"
                                data-bs-toggle="modal" data-bs-target="#modalPago">
                                Pagar Ahora <i class="bi bi-credit-card-2-back ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 px-2 no-print">
                <a href="habitaciones.php" class="btn btn-link text-decoration-none text-secondary fw-semibold">
                    <i class="bi bi-arrow-left"></i> Regresar a Habitaciones
                </a>
            </div>

        </div>
    </div>
</div>

<div class="modal fade no-print" id="modalPago" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0 overflow-hidden">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold text-warning"><i class="bi bi-shield-lock me-2"></i>Pasarela de Pago</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <p class="text-muted text-center mb-4 small">Haz clic sobre tu método de pago preferido para desplegar las instrucciones y campos de confirmación.</p>

                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="card h-100 border-2 text-center py-3 btn-metodo" id="btn-Visa" onclick="seleccionarPago('Visa')">
                            <div class="card-body p-2">
                                <i class="bi bi-credit-card text-primary fs-2 d-block mb-1"></i>
                                <span class="fw-bold d-block text-dark small">Tarjeta Crédito/Débito</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card h-100 border-2 text-center py-3 btn-metodo" id="btn-Yape" onclick="seleccionarPago('Yape')">
                            <div class="card-body p-2">
                                <i class="bi bi-qr-code text-purple fs-2 d-block mb-1"></i>
                                <span class="fw-bold d-block text-dark small">Billetera Yape / Plin</span>
                            </div>
                        </div>
                    </div>
                </div>

                <form id="formProcesarPago" action="procesar_reserva.php" method="POST" enctype="multipart/form-data" class="d-none">
                    <input type="hidden" name="metodo_pago" id="inputMetodo">
                    <input type="hidden" name="id_reserva" value="<?= $id_recuperado ?>">
                    <input type="hidden" name="monto_total" value="<?= $datos_reserva['total'] ?>">
                    <input type="hidden" name="dni" value="<?= htmlspecialchars($datos_cliente['documento'] ?? $datos_reserva['dni'] ?? '') ?>">

                    <div id="camposAdicionales" class="bg-light p-3 rounded-3 border mb-3"></div>

                    <button type="submit" class="btn btn-success w-100 py-2.5 fw-bold text-uppercase shadow-sm">
                        <i class="bi bi-lock-fill me-1"></i> Confirmar Transacción
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .tracking-wide {
        letter-spacing: 0.05rem;
    }

    .tracking-widest {
        letter-spacing: 0.12rem;
    }

    .border-dashed {
        border-style: dashed !important;
    }

    .text-purple {
        color: #6f42c1;
    }

    .fw-black {
        font-weight: 900;
    }

    .fs-7 {
        font-size: 0.82rem;
    }

    .xs-text {
        font-size: 0.75rem;
    }

    /* Contenedor Base del Documento de Oficina / Factura */
    .corporate-document-container {
        background: #ffffff;
        border: 1px solid #c3c3c3;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        border-radius: 4px;
    }

    /* Recuadro RUC / Tipo Documento */
    .document-badge-box {
        border: 2px solid #212529;
        border-radius: 6px;
        background-color: #fafafa;
    }

    /* Tablas clásicas de facturación */
    .corporate-table th {
        background-color: #f1f3f5 !important;
        color: #333 !important;
        border: 1px solid #bfbfbf !important;
        font-weight: 700;
    }

    .corporate-table td {
        border: 1px solid #dfdfdf !important;
        padding: 12px;
    }

    .summary-totals-table td {
        border: 1px solid #bfbfbf !important;
    }

    .table-dark-total {
        background-color: #212529 !important;
        color: #ffffff !important;
    }

    .table-dark-total td {
        border-color: #212529 !important;
    }

    /* Estilos selectores interactivos */
    .btn-metodo {
        cursor: pointer;
        transition: all 0.22s ease-in-out;
        border-color: #dee2e6;
    }

    .btn-metodo:hover {
        border-color: #212529;
        background-color: #fdfdfd;
        transform: translateY(-1px);
    }

    .btn-metodo.active-payment {
        border-color: #198754 !important;
        background-color: #f1fdf7 !important;
        box-shadow: 0 3px 8px rgba(25, 135, 84, 0.1);
    }

    /* SISTEMA DE IMPRESIÓN LIMPIA DE FACTURA / BOLETA MÁSTER */
    @media print {

        .no-print,
        header,
        footer,
        .navbar,
        .btn,
        .modal,
        .modal-backdrop {
            display: none !important;
        }

        body {
            background: white !important;
            color: black !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .container {
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .corporate-document-container {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .document-badge-box {
            border: 2px solid #000000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .corporate-table th {
            background-color: #eaeaea !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            border: 1px solid #000 !important;
        }

        .corporate-table td,
        .summary-totals-table td {
            border: 1px solid #000 !important;
        }

        .table-dark-total {
            background-color: #000000 !important;
            color: #ffffff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .text-success {
            color: #000000 !important;
        }

        .badge {
            border: 1px solid #000 !important;
            background: transparent !important;
            color: #000 !important;
        }
    }
</style>

<script>
    function seleccionarPago(metodo) {
        // 1. Quitar la clase activa de todos los botones de método
        document.querySelectorAll('.btn-metodo').forEach(el => {
            el.classList.remove('active-payment');
        });

        // 2. Marcar visualmente el botón seleccionado
        const botonActivo = document.getElementById('btn-' + metodo);
        if (botonActivo) {
            botonActivo.classList.add('active-payment');
        }

        // 3. Setear el valor en el input oculto
        document.getElementById('inputMetodo').value = metodo;

        // 4. Capturar el contenedor de campos dinámicos
        const contenedor = document.getElementById('camposAdicionales');
        contenedor.innerHTML = ""; // Limpiar inputs anteriores

        // 5. Inyectar los inputs correspondientes (Sincronizados con el archivo procesar_reserva.php)
        if (metodo === 'Visa') {
            contenedor.innerHTML = `
            <h6 class="fw-bold text-primary mb-2 small"><i class="bi bi-credit-card-2-front me-1"></i> Datos de Tarjeta</h6>
            <div class="mb-2">
                <label class="form-label text-muted small mb-1">Número de Tarjeta</label>
                <input type="text" class="form-control form-control-sm" name="nro_tarjeta" placeholder="xxxx xxxx xxxx xxxx" required maxlength="19">
            </div>
            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label class="form-label text-muted small mb-1">Expiración</label>
                    <input type="text" class="form-control form-control-sm" name="exp_tarjeta" placeholder="MM/AA" required maxlength="5">
                </div>
                <div class="col-6">
                    <label class="form-label text-muted small mb-1">CVC / CVV</label>
                    <input type="password" class="form-control form-control-sm" name="cvc_tarjeta" placeholder="123" required maxlength="4">
                </div>
            </div>
            <input type="hidden" name="referencia" value="VISA-${Math.floor(Math.random() * 900000) + 100000}">
        `;
        } else if (metodo === 'Yape') {
            contenedor.innerHTML = `
            <div class="text-center py-2">
                <h6 class="fw-bold text-purple mb-1 small"><i class="bi bi-qr-code-scan me-1"></i> Escanea el código QR de Pago</h5>
                <p class="text-muted small mb-2">Monto exacto a enviar: <strong class="text-success">S/ <?= number_format($datos_reserva['total'] ?? $datos_reserva['monto_total'] ?? 0, 2) ?></strong></p>
                <div class="bg-white p-2 d-inline-block rounded border mb-3 shadow-sm">
                    <img src="assets/img/qr-demo.png" alt="QR Yape Plin" class="img-fluid" style="max-height: 140px;">
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label text-muted small mb-1 fw-bold">Número de Operación (Referencia)</label>
                <input type="text" class="form-control form-control-sm" name="referencia" placeholder="Ej: 981244" required>
            </div>
            <div>
                <label class="form-label text-muted small mb-1 fw-bold">Subir Captura de Pantalla (Voucher)</label>
                <input type="file" class="form-control form-control-sm" name="comprobante" accept="image/*" required>
            </div>
        `;
        }

        // 6. Volver visible el formulario completo
        document.getElementById('formProcesarPago').classList.remove('d-none');
    }
</script>

<?php include 'includes/footer.php'; ?>