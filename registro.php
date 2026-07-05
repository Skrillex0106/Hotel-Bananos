<?php
// registro.php
require_once 'includes/funciones.php';

// Capturamos los datos enviados desde habitaciones.php
$id_hab  = $_GET['id_hab'] ?? '';
$llegada = $_GET['llegada'] ?? '';
$salida  = $_GET['salida'] ?? '';
$adultos  = $_GET['adultos'] ?? 1;
$ninos    = $_GET['ninos'] ?? 0;

// Validamos que existan los datos necesarios
if (!$id_hab || !$llegada || !$salida) {
    header("Location: index.php");
    exit;
}

// Consultamos los detalles de la habitación para mostrar el resumen
global $pdo;
$stmt = $pdo->prepare("SELECT * FROM habitaciones WHERE id = ?");
$stmt->execute([$id_hab]);
$habitacion = $stmt->fetch();

// ==========================================
// NUEVO: BLOQUE DE CÁLCULO DE NOCHES Y PRECIO REAL
// ==========================================
$fecha1 = new DateTime($llegada);
$fecha2 = new DateTime($salida);
$diferencia = $fecha1->diff($fecha2);
$noches = $diferencia->days;

// Si por error eligen mismo día de entrada y salida, aseguramos mínimo 1 noche
if ($noches <= 0) {
    $noches = 1;
}

// Calculamos el precio total real multiplicando por las noches
$monto_total_estancia = $habitacion['precio'] * $noches;
// ==========================================
?>

<?php include 'includes/header.php'; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        --primary-bananos: #1E4620;
        /* Verde jungla corporativo */
        --accent-bananos: #FFD000;
        /* Amarillo premium */
        --bg-light-bananos: #F4F7F4;
        /* Gris verde suave de fondo */
        --text-dark-bananos: #212529;
        /* Máxima legibilidad */
    }

    body {
        font-family: 'Poppins', sans-serif;
        background-color: var(--bg-light-bananos);
        color: var(--text-dark-bananos);
    }

    /* Estilización del Card de Registro */
    .card-registro {
        border: none !important;
        border-radius: 20px !important;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(30, 70, 32, 0.08) !important;
    }

    .header-registro {
        background-color: var(--primary-bananos) !important;
        border-bottom: 3px solid var(--accent-bananos) !important;
    }

    /* Caja de Resumen de Habitación */
    .resumen-box {
        background-color: #ffffff !important;
        border: 1px solid rgba(30, 70, 32, 0.15) !important;
        border-left: 5px solid var(--primary-bananos) !important;
        border-radius: 12px !important;
        padding: 20px !important;
    }

    /* Estilos para los Inputs y Selects */
    .form-control,
    .form-select {
        border-radius: 10px !important;
        padding: 11px 15px !important;
        border: 1.5px solid #dce1dc !important;
        font-size: 0.95rem !important;
        transition: all 0.2s ease-in-out !important;
        background-color: #fdfdfd;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--primary-bananos) !important;
        box-shadow: 0 0 0 0.25rem rgba(30, 70, 32, 0.15) !important;
        background-color: #ffffff;
    }

    .form-label {
        font-weight: 500 !important;
        color: #3A413A !important;
        font-size: 0.9rem !important;
        margin-bottom: 6px !important;
    }

    /* Botón de buscar DNI/RUC */
    .btn-buscar-doc {
        background-color: var(--primary-bananos) !important;
        color: #ffffff !important;
        border: none !important;
        border-top-right-radius: 10px !important;
        border-bottom-right-radius: 10px !important;
        padding: 0 20px !important;
        transition: all 0.2s ease;
    }

    .btn-buscar-doc:hover {
        background-color: #143016 !important;
    }

    .form-check-input:checked {
        background-color: var(--primary-bananos) !important;
        border-color: var(--primary-bananos) !important;
    }

    /* Botón de envío Premium */
    .btn-bananos-submit {
        background-color: var(--primary-bananos) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 14px 40px !important;
        font-size: 1.1rem !important;
        font-weight: 600 !important;
        letter-spacing: 0.5px !important;
        transition: all 0.3s ease !important;
        box-shadow: 0 4px 15px rgba(30, 70, 32, 0.2) !important;
    }

    .btn-bananos-submit:hover {
        background-color: #143016 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 20px rgba(30, 70, 32, 0.3) !important;
    }

    .link-volver {
        color: #6c757d !important;
        font-weight: 500;
        transition: color 0.2s;
    }

    .link-volver:hover {
        color: var(--primary-bananos) !important;
    }
</style>

<body class="bg-light">

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-8">

                <div class="card card-registro">
                    <div class="card-header header-registro text-white text-center py-4">
                        <i class="bi bi-person-check fs-1 mb-2 d-block text-warning"></i>
                        <h4 class="mb-0 fw-bold" style="letter-spacing: 0.5px;">REGISTRO DE PASAJERO / HUÉSPED</h4>
                        <small class="opacity-75">Complete la información para confirmar la reserva de forma segura</small>
                    </div>

                    <div class="card-body p-4 p-md-5">

                        <div class="resumen-box d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                            <div>
                                <h5 class="fw-bold mb-2 text-dark" style="font-size: 1.15rem;">
                                    <i class="bi bi-door-closed-fill text-success me-1"></i> Habitación N° <?= htmlspecialchars($habitacion['numero']) ?>
                                    <span class="badge bg-dark bg-opacity-10 text-dark-emphasis ms-2 font-monospace fs-6 fw-normal text-uppercase" style="font-size:0.75rem; vertical-align: middle;">
                                        <?= htmlspecialchars($habitacion['tipo']) ?>
                                    </span>
                                </h5>
                                <p class="text-muted mb-0 small">
                                    <i class="bi bi-calendar-check me-1"></i> Estancia: Desde el <span class="fw-semibold text-dark"><?= htmlspecialchars($llegada) ?></span> hasta el <span class="fw-semibold text-dark"><?= htmlspecialchars($salida) ?></span> 
                                    <span class="badge bg-success bg-opacity-10 text-success ms-1">(<?= $noches ?> <?= $noches == 1 ? 'noche' : 'noches' ?>)</span>
                                </p>
                            </div>
                            <div class="text-md-end border-top border-md-top-0 pt-2 pt-md-0">
                                <small class="text-muted d-block" style="font-size: 0.75rem;">Monto Total de Estancia</small>
                                <span class="fs-3 fw-bold text-success">S/ <?= number_format($monto_total_estancia, 2) ?></span>
                            </div>
                        </div>

                        <form action="confirmar_reserva.php" method="POST" class="row g-3">
                            <input type="hidden" name="ninos" value="<?= htmlspecialchars($ninos) ?>">
                            <input type="hidden" name="adultos" value="<?= htmlspecialchars($adultos) ?>">
                            <input type="hidden" name="id_habitacion" value="<?= htmlspecialchars($id_hab) ?>">
                            <input type="hidden" name="fecha_entrada" value="<?= htmlspecialchars($llegada) ?>">
                            <input type="hidden" name="fecha_salida" value="<?= htmlspecialchars($salida) ?>">
                            <input type="hidden" name="monto_total" value="<?= htmlspecialchars($monto_total_estancia) ?>">

                            <div class="col-md-12 mb-2">
                                <div class="p-3 rounded-3" style="background-color: rgba(30, 70, 32, 0.04); border: 1px solid rgba(30, 70, 32, 0.12);">
                                    <label class="form-label fw-bold text-dark"><i class="bi bi-file-earmark-receipt text-success me-1"></i> ¿Qué tipo de comprobante o documento desea generar?</label>
                                    <select class="form-select border-success" name="tipo_comprobante" id="tipo_comprobante" required onchange="cambiarSegunComprobante()">
                                        <option value="Boleta" selected>Boleta de Venta</option>
                                        <option value="Factura">Factura Electrónica</option>
                                        <option value="Cotizacion">Cotización de Reserva</option>
                                        <option value="Orden">Orden de Servicio</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label"><i class="bi bi-card-text me-1 text-muted"></i>Tipo Documento</label>
                                <select class="form-select" name="tipo_documento" id="tipo_documento" required>
                                    <option value="DNI">DNI (Documento Nacional)</option>
                                    <option value="RUC">RUC (Registro Único)</option>
                                    <option value="Pasaporte">Pasaporte Internacional</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label"><i class="bi bi-hash me-1 text-muted"></i>Nro. Documento</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="nro_documento" id="nro_documento" placeholder="Ej. 70123456" required autocomplete="off">
                                    <button class="btn btn-buscar-doc" type="button" id="btn_consultar_doc" data-bs-toggle="tooltip" title="Buscar en RENIEC/SUNAT">
                                        <i class="bi bi-search" id="icon_buscar"></i>
                                        <span class="spinner-border spinner-border-sm d-none" id="spinner_buscar" role="status" aria-hidden="true"></span>
                                    </button>
                                </div>
                                <div class="invalid-feedback d-block small text-danger" id="error_documento"></div>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label" id="label_nombre"><i class="bi bi-person me-1 text-muted"></i>Nombres y Apellidos Completos / Razón Social</label>
                                <input type="text" class="form-control" name="nombre" id="nombre" placeholder="Ingrese nombre completo del titular" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label"><i class="bi bi-envelope me-1 text-muted"></i>Correo Electrónico</label>
                                <input type="email" class="form-control" name="email" placeholder="ejemplo@correo.com">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label"><i class="bi bi-telephone me-1 text-muted"></i>Teléfono / Celular</label>
                                <input type="tel" class="form-control" name="telefono" placeholder="Ej. 987 654 321">
                            </div>

                            <div class="col-12 mt-4 text-center">
                                <div class="form-check mb-4 d-inline-block text-start bg-light p-3 rounded-3 border">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" required id="terminos">
                                    <label class="form-check-label text-muted small" for="terminos" style="user-select: none;">
                                        Declaro conforme los datos y acepto los términos y condiciones de hospedaje del hotel.
                                    </label>
                                </div>
                                <br>
                                <button type="submit" class="btn btn-bananos-submit btn-lg px-5">
                                    CONFIRMAR RESERVA <i class="bi bi-arrow-right-circle ms-2"></i>
                                </button>
                            </div>
                        </form>

                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="habitaciones.php?fecha_llegada=<?= urlencode($llegada) ?>&fecha_salida=<?= urlencode($salida) ?>" class="text-decoration-none link-volver small">
                        <i class="bi bi-arrow-left-short fs-5 align-middle"></i> Cambiar o volver a elegir habitación
                    </a>
                </div>

            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function cambiarSegunComprobante() {
            const tipoComp = document.getElementById('tipo_comprobante').value;
            const selectDoc = document.getElementById('tipo_documento');
            const labelNombre = document.getElementById('label_nombre');
            const inputNombre = document.getElementById('nombre');

            if(tipoComp === 'Factura') {
                selectDoc.value = 'RUC';
                labelNombre.innerHTML = '<i class="bi bi-building me-1 text-muted"></i>Razón Social / Empresa';
                inputNombre.placeholder = "Ingrese la razón social de la empresa";
            } else {
                selectDoc.value = 'DNI';
                labelNombre.innerHTML = '<i class="bi bi-person me-1 text-muted"></i>Nombres y Apellidos Completos';
                inputNombre.placeholder = "Ingrese nombre completo del titular";
            }
        }

        document.getElementById('btn_consultar_doc').addEventListener('click', function() {
            const tipoDoc = document.getElementById('tipo_documento').value;
            const numDoc = document.getElementById('nro_documento').value.trim();
            const inputNombre = document.getElementById('nombre');
            const errorDiv = document.getElementById('error_documento');

            const iconBuscar = document.getElementById('icon_buscar');
            const spinnerBuscar = document.getElementById('spinner_buscar');

            errorDiv.innerText = "";

            if (tipoDoc === 'DNI' && numDoc.length !== 8) {
                errorDiv.innerText = "El DNI debe tener estrictamente 8 dígitos.";
                return;
            }
            if (tipoDoc === 'RUC' && numDoc.length !== 11) {
                errorDiv.innerText = "El RUC debe tener estrictamente 11 dígitos.";
                return;
            }
            if (tipoDoc === 'Pasaporte') {
                errorDiv.innerText = "La consulta automática no está disponible para Pasaportes.";
                return;
            }

            iconBuscar.classList.add('d-none');
            spinnerBuscar.classList.remove('d-none');
            document.getElementById('btn_consultar_doc').disabled = true;
            inputNombre.placeholder = "Buscando en registros oficiales...";

            const urlLocal = `consulta_migo.php?tipo=${tipoDoc.toLowerCase()}&numero=${numDoc}`;

            fetch(urlLocal)
                .then(response => response.json())
                .then(data => {
                    iconBuscar.classList.remove('d-none');
                    spinnerBuscar.classList.add('d-none');
                    document.getElementById('btn_consultar_doc').disabled = false;
                    inputNombre.placeholder = "Ingrese nombre completo del titular";

                    if (data.success) {
                        inputNombre.value = data.nombre;
                    } else {
                        errorDiv.innerText = data.message || "No se encontró el documento. Ingréselo manualmente.";
                        inputNombre.value = "";
                    }
                })
                .catch(error => {
                    iconBuscar.classList.remove('d-none');
                    spinnerBuscar.classList.add('d-none');
                    document.getElementById('btn_consultar_doc').disabled = false;
                    inputNombre.placeholder = "Ingrese nombre completo del titular";
                    errorDiv.innerText = "Error de conexión con el servicio. Ingréselo manualmente.";
                    console.error("Error API Migo:", error);
                });
        });

        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>