<?php
// 1. Incluir tu archivo de conexión real (Ajusta la ruta según la estructura de tu proyecto)
// Por lo general, si estás en modulos/reservas/, la conexión suele estar dos niveles arriba:
include_once "../../../config/db.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("<div class='alert alert-danger m-3'>ID de reserva no válido o ausente.</div>");
}

$id_reserva = intval($_GET['id']);

try {
    // 2. Consulta exhaustiva para traer todos los datos de la reserva y la habitación asignada
    $sentencia = $pdo->prepare("
        SELECT r.*, 
               r.nro_documento AS dni_reserva, 
               r.tipo_documento AS tipo_doc_reserva,
               h.numero AS num_hab, 
               h.tipo AS tipo_hab,
               h.precio AS precio_hab
        FROM reservas r 
        JOIN habitaciones h ON r.id_habitacion = h.id 
        WHERE r.id = :id
    ");
    $sentencia->execute([':id' => $id_reserva]);
    $reserva = $sentencia->fetch(PDO::FETCH_ASSOC);

    if (!$reserva) {
        die("<div class='alert alert-danger m-3'>La reserva solicitada no existe en el sistema.</div>");
    }

    // Calcular días de estancia de manera dinámica
    $fecha_in = new DateTime($reserva['fecha_llegada']);
    $fecha_out = new DateTime($reserva['fecha_salida']);
    $diferencia = $fecha_in->diff($fecha_out);
    $noches = $diferencia->days == 0 ? 1 : $diferencia->days;

    // Determinar el título del comprobante de forma elegante
    $tipo_comprobante = strtoupper($reserva['tipo_comprobante'] ?? 'ORDEN DE RESERVA');
} catch (PDOException $e) {
    die("<div class='alert alert-danger m-3'>Error en el servidor: " . htmlspecialchars($e->getMessage()) . "</div>");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $tipo_comprobante . " # " . $reserva['id']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
        }

        .invoice-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            max-width: 800px;
            margin: 30px auto;
            padding: 40px;
            border: 1px solid #e9ecef;
            position: relative;
        }

        .invoice-header {
            border-bottom: 2px solid #6f42c1;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .hotel-title {
            color: #6f42c1;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .table-custom-summary th {
            background-color: #f1f3f5 !important;
            color: #495057;
            font-weight: 600;
        }

        .watermark-status {
            font-size: 0.85rem;
            font-weight: 700;
            padding: 5px 15px;
            border-radius: 50px;
            display: inline-block;
        }

        /* ESTILOS EXCLUSIVOS PARA IMPRESIÓN FÍSICA O NATIVA */
        @media print {
            body {
                background-color: #ffffff;
                color: #000000;
                font-size: 12px;
            }

            .invoice-card {
                box-shadow: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
                border: none;
            }

            .no-print {
                display: none !important;
            }

            .invoice-header {
                border-bottom: 2px solid #000000;
            }

            .hotel-title {
                color: #000000;
            }
        }
    </style>
</head>

<body>

    <div class="container my-3 no-print" style="max-width: 800px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center bg-dark text-white p-3 rounded-3 shadow-sm gap-2">
            <a href="../../dashboard.php?p=reservas" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left"></i> Volver al Listado
            </a>
            <div class="d-flex align-items-center gap-2">
                <button onclick="window.print();" class="btn btn-info text-white btn-sm fw-bold">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Descargar PDF / Imprimir
                </button>
                <button onclick="descargarComoImagen();" class="btn btn-warning text-dark btn-sm fw-bold">
                    <i class="bi bi-image me-1"></i> Descargar Imagen (PNG)
                </button>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="invoice-card" id="comprobante-area">

            <div class="row invoice-header align-items-center">
                <div class="col-md-7 mb-3 mb-md-0">
                    <h2 class="hotel-title mb-1"><i class="bi bi-building-fill-check"></i> GRAN HOTEL INTERNACIONAL</h2>
                    <p class="text-muted small mb-0">
                        RUC: 20600572351<br>
                        Av Circunvalacion S/N 084, Quillabamba, Cusco<br>
                        Contacto: +51 984 886 623 | hotelbananos@gmail.com
                    </p>
                </div>
                <div class="col-md-5 text-md-end text-start">
                    <div class="p-3 border border-2 border-dark rounded bg-light d-inline-block text-center w-100">
                        <h5 class="fw-bold m-0 text-dark"><?php echo $tipo_comprobante; ?></h5>
                        <h4 class="fw-bold m-0 text-danger mt-1">N° R-<?php echo str_pad($reserva['id'], 6, "0", STR_PAD_LEFT); ?></h4>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-6">
                    <h6 class="text-uppercase text-secondary fw-bold small mb-2">Datos del Huésped</h6>
                    <div class="ps-2 style-data">
                        <strong class="text-dark fs-5"><?php echo htmlspecialchars($reserva['nombre_cliente']); ?></strong><br>
                        <span class="text-muted"><?php echo htmlspecialchars($reserva['tipo_doc_reserva'] ?? 'DNI'); ?>:</span> <b><?php echo htmlspecialchars($reserva['dni_reserva']); ?></b><br>
                        <span class="text-muted">Teléfono:</span> <?php echo htmlspecialchars($reserva['telefono'] ?? 'No registrado'); ?>
                    </div>
                </div>
                <div class="col-6 text-end">
                    <h6 class="text-uppercase text-secondary fw-bold small mb-2">Detalle de Operación</h6>
                    <div class="pe-2">
                        <span class="text-muted">Fecha de Emisión:</span> <?php echo date("d/m/Y H:i"); ?><br>
                        <span class="text-muted">Método de Pago:</span> <b class="text-purple"><?php echo htmlspecialchars($reserva['metodo_pago']); ?></b><br>
                        <span class="text-muted">N° Operación:</span> <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($reserva['nro_operacion'] ?? 'N/A'); ?></span><br>
                        <span class="text-muted">Estado Reserva: </span>
                        <?php if ($reserva['estado_reserva'] == 'Confirmada'): ?>
                            <span class="bg-success-subtle text-success watermark-status border border-success mt-1">CONFIRMADA</span>
                        <?php else: ?>
                            <span class="bg-warning-subtle text-warning watermark-status border border-warning mt-1">PENDIENTE</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle text-center mb-0 table-custom-summary">
                    <thead>
                        <tr>
                            <th style="width: 10%;">Item</th>
                            <th class="text-start" style="width: 45%;">Descripción del Servicio</th>
                            <th style="width: 15%;">Precio Unitario</th>
                            <th style="width: 15%;">Noches / Cant.</th>
                            <th style="width: 15%;">Total Parcial</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td class="text-start">
                                <b>Hospedaje en Habitación Nro. <?php echo htmlspecialchars($reserva['num_hab']); ?></b><br>
                                <small class="text-muted">Tipo: <?php echo htmlspecialchars($reserva['tipo_hab']); ?></small><br>
                                <small class="text-success"><i class="bi bi-calendar2-check"></i> Check-In: <?php echo date("d/m/Y", strtotime($reserva['fecha_llegada'])); ?></small> |
                                <small class="text-danger"><i class="bi bi-calendar2-x"></i> Check-Out: <?php echo date("d/m/Y", strtotime($reserva['fecha_salida'])); ?></small>
                            </td>
                            <td>S/. <?php echo number_format($reserva['precio_hab'] ?? ($reserva['monto_total'] / $noches), 2); ?></td>
                            <td><?php echo $noches; ?></td>
                            <td class="fw-bold">S/. <?php echo number_format($reserva['monto_total'], 2); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="row justify-content-end">
                <div class="col-md-5">
                    <table class="table table-bordered mb-0">
                        <?php
                        // Cálculos por si el tipo es Factura/Boleta y deseas discriminar el IGV de Perú (18%)
                        $total = floatval($reserva['monto_total']);
                        $subtotal = $total / 1.18;
                        $igv = $total - $subtotal;
                        ?>
                        <?php if ($tipo_comprobante == 'FACTURA'): ?>
                            <tr>
                                <td class="bg-light text-end small">Subtotal (Gravada):</td>
                                <td class="text-end text-secondary">S/. <?php echo number_format($subtotal, 2); ?></td>
                            </tr>
                            <tr>
                                <td class="bg-light text-end small">I.G.V. (18%):</td>
                                <td class="text-end text-secondary">S/. <?php echo number_format($igv, 2); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="bg-dark text-white text-end fw-bold">Importe Total:</td>
                            <td class="text-end fw-bold bg-light fs-5" style="color: #6f42c1;">S/. <?php echo number_format($total, 2); ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-12 text-center mt-4">
                    <p class="mb-0 text-center text-opacity-75 xs-text">BIENES TRANSFERIDOS EN LA AMAZONIA REGION SELVA PARA SER CONSUMIDOS EN LA MISMA</p>
                </div>
            </div>

            <div class="mt-5 pt-3 border-top text-center text-muted small">
                <p class="mb-1">¡Gracias por su preferencia y confiar en nuestros servicios de hospedaje!</p>
                <p class="mb-0 fs-7">De acuerdo a las políticas del hotel, el Check-Out se realiza antes de las 12:00 PM de la fecha de salida.</p>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script>
        function descargarComoImagen() {
            const areaComprobante = document.getElementById('comprobante-area');

            // Opciones de renderizado para mantener alta calidad visual
            const opciones = {
                scale: 2, // Aumenta la resolución para que no se vea borroso
                logging: false,
                useCORS: true
            };

            html2canvas(areaComprobante, opciones).then(canvas => {
                // Crear un enlace de descarga en memoria
                const enlace = document.createElement('a');
                enlace.download = 'Comprobante_Reserva_<?php echo $reserva['id']; ?>.png';
                enlace.href = canvas.toDataURL('image/png');

                // Simular clic para iniciar la descarga inmediata
                document.body.appendChild(enlace);
                enlace.click();
                document.body.removeChild(enlace);
            });
        }
    </script>
</body>

</html>