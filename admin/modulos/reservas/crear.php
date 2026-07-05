<?php
session_start();
include '../../../config/db.php';

// 1. SEGURIDAD: Solo Staff
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] != 'Admin' && $_SESSION['rol'] != 'Recepcionista')) {
    header("Location: ../index.php");
    exit();
}

// 2. PROCESAR EL REGISTRO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre_cliente'];
    $dni = $_POST['dni']; 
    $tipo_doc = isset($_POST['tipo_documento']) ? $_POST['tipo_documento'] : 'DNI'; // Dinámico: DNI o RUC
    
    // Capturamos Email y Teléfono del formulario
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $telefono = isset($_POST['telefono']) ? $_POST['telefono'] : '';

    $id_hab = $_POST['id_habitacion'];
    $llegada = $_POST['fecha_llegada'];
    $salida = $_POST['fecha_salida'];
    $metodo = $_POST['metodo_pago'];
    $operacion = $_POST['nro_operacion'];
    $estado = $_POST['estado_reserva'];
    
    // Capturamos el Tipo de Comprobante seleccionado
    $tipo_comprobante = isset($_POST['tipo_comprobante']) ? $_POST['tipo_comprobante'] : 'Orden';
    
    try {
        // --- RECALCULAR EL MONTO REAL EN EL BACKEND (Por seguridad y control de noches) ---
        $stmtPrecio = $pdo->prepare("SELECT precio FROM habitaciones WHERE id = ?");
        $stmtPrecio->execute([$id_hab]);
        $habData = $stmtPrecio->fetch();

        if (!$habData) {
            throw new Exception("La habitación seleccionada no es válida.");
        }

        $datetime1 = new DateTime($llegada);
        $datetime2 = new DateTime($salida);
        $interval = $datetime1->diff($datetime2);
        $noches = $interval->days;
        
        // Al menos debe cobrarse 1 noche si las fechas son iguales o incorrectas
        if ($noches <= 0) { 
            $noches = 1; 
        }
        
        $monto_total = $habData['precio'] * $noches;

        // Escudo de seguridad (Transacción)
        $pdo->beginTransaction();

        // PASO 1: Verificar e Insertar/Actualizar en la tabla 'clientes'
        $buscarCliente = $pdo->prepare("SELECT id FROM clientes WHERE nro_documento = ?");
        $buscarCliente->execute([$dni]);
        $clienteExistente = $buscarCliente->fetch();

        if (!$clienteExistente) {
            // SI NO EXISTE: Creamos el cliente con todos sus datos completos
            $sqlCliente = "INSERT INTO clientes (nombre, tipo_documento, nro_documento, email, telefono) VALUES (?, ?, ?, ?, ?)";
            $stmtCliente = $pdo->prepare($sqlCliente);
            $stmtCliente->execute([$nombre, $tipo_doc, $dni, $email, $telefono]);
            $id_cliente_nuevo = $pdo->lastInsertId();
        } else {
            // SI YA EXISTE: Actualizamos su email o teléfono si el recepcionista ingresó datos nuevos
            $sqlActCliente = "UPDATE clientes SET email = IF(email = '' OR email IS NULL, ?, email), telefono = IF(telefono = '' OR telefono IS NULL, ?, telefono) WHERE nro_documento = ?";
            $stmtActCliente = $pdo->prepare($sqlActCliente);
            $stmtActCliente->execute([$email, $telefono, $dni]);
            $id_cliente_nuevo = $clienteExistente['id'];
        }

        // PASO 2: Insertar en la tabla 'reservas' (Usando el monto recalculado de forma segura)
        $sqlReserva = "INSERT INTO reservas (nombre_cliente, tipo_documento, nro_documento, id_habitacion, fecha_llegada, fecha_salida, monto_total, metodo_pago, nro_operacion, estado_reserva, email, telefono, tipo_comprobante) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmtReserva = $pdo->prepare($sqlReserva);
        $stmtReserva->execute([$nombre, $tipo_doc, $dni, $id_hab, $llegada, $salida, $monto_total, $metodo, $operacion, $estado, $email, $telefono, $tipo_comprobante]);

        // PASO 3: Cambiar el estado de la habitación a 'Ocupada'
        $sqlUpdateHab = "UPDATE habitaciones SET estado = 'Ocupada' WHERE id = ?";
        $stmtUpdateHab = $pdo->prepare($sqlUpdateHab);
        $stmtUpdateHab->execute([$id_hab]);

        // Si todo sale bien, confirmamos los cambios
        $pdo->commit();

        header("Location: ../../dashboard.php?msg=exito");
        exit();

    } catch (Exception $e) {
        // Si algo falla, cancelamos la operación para evitar registros a medias
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "Error crítico en el registro: " . $e->getMessage();
    }
}

// 3. OBTENER HABITACIONES DISPONIBLES (Solo trae las que están Disponibles)
$habitaciones = $pdo->query("SELECT id, numero, tipo, precio FROM habitaciones WHERE estado = 'Disponible' ORDER BY numero ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva Reserva - Hotel Bananos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        /* Paleta de Colores de Marca y Tipografías */
        :root {
            --verde-principal: #1E4620; /* Verde Bosque Ejecutivo */
            --gris-humo-bg: #f4f6f4;    /* Fondo sutil */
            --texto-oscuro: #212529;    /* Máxima legibilidad, no se opaca */
            --texto-mutado: #5a6268;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--gris-humo-bg);
            color: var(--texto-oscuro);
        }

        h2, h3, h4, .card-header, .form-section-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }

        .card-custom {
            border: none;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06) !important;
            background-color: #ffffff;
        }

        .card-header-custom {
            background-color: var(--verde-principal) !important;
            color: #ffffff !important;
            border-top-left-radius: 14px !important;
            border-top-right-radius: 14px !important;
            padding: 16px 24px;
            font-size: 1.15rem;
            letter-spacing: 0.3px;
        }

        .form-label {
            color: var(--texto-oscuro) !important;
            font-size: 0.9rem;
            margin-bottom: 6px;
        }

        .form-control, .form-select {
            border: 1px solid #ced4da;
            color: var(--texto-oscuro);
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--verde-principal);
            box-shadow: 0 0 0 3px rgba(30, 70, 32, 0.15);
            color: var(--texto-oscuro);
        }

        #monto_total {
            background-color: #ffffff !important;
            color: var(--verde-principal) !important;
            border-color: var(--verde-principal);
            font-size: 1.1rem;
        }

        .btn-custom-success {
            background-color: var(--verde-principal) !important;
            border-color: var(--verde-principal) !important;
            color: #ffffff !important;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            border-radius: 8px;
            padding: 10px 24px;
            transition: all 0.2s;
        }

        .btn-custom-success:hover {
            background-color: #163317 !important;
            border-color: #163317 !important;
            transform: translateY(-1px);
        }

        .btn-custom-secondary {
            background-color: #e2e8f0 !important;
            border-color: #e2e8f0 !important;
            color: #475569 !important;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            border-radius: 8px;
            padding: 10px 24px;
        }

        .btn-custom-secondary:hover {
            background-color: #cbd5e1 !important;
            color: #1e293b !important;
        }

        .form-text {
            color: var(--texto-mutado);
        }

        /* Estilo para ajustar el botón buscador en el input-group */
        .input-group .btn-consulta {
            background-color: var(--verde-principal);
            color: #ffffff;
            border: 1px solid var(--verde-principal);
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
            padding: 0 16px;
            transition: all 0.2s;
        }
        .input-group .btn-consulta:hover {
            background-color: #163317;
            border-color: #163317;
        }
    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-9"> 
            <div class="card card-custom shadow">
                <div class="card-header card-header-custom d-flex align-items-center">
                    <i class="bi bi-plus-circle me-2"></i> Registrar Nueva Reserva (Staff)
                </div>
                <div class="card-body p-4 p-md-5">
                    <form method="POST">
                        <div class="row g-3">
                            
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Tipo Comprobante</label>
                                <select name="tipo_comprobante" id="tipo_comprobante" class="form-select" required>
                                    <option value="Boleta">Boleta</option>
                                    <option value="Factura">Factura</option>
                                    <option value="Orden" selected>Orden</option>
                                </select>
                            </div>

                            <div class="col-md-8">
                                <label class="form-label fw-bold">Tipo y Documento</label>
                                <div class="input-group">
                                    <select name="tipo_documento" id="tipo_documento" class="form-select" style="max-width: 95px; border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                        <option value="DNI">DNI</option>
                                        <option value="RUC">RUC</option>
                                    </select>
                                    <input type="text" name="dni" id="nro_documento" class="form-control" placeholder="Número" required style="border-radius: 0;">
                                    <button class="btn btn-consulta" type="button" id="btn_consultar_doc" data-bs-toggle="tooltip" title="Buscar en RENIEC / SUNAT">
                                        <i class="bi bi-search" id="icon_buscar"></i>
                                        <span class="spinner-border spinner-border-sm d-none" id="spinner_buscar" role="status" aria-hidden="true"></span>
                                    </button>
                                </div>
                                <div id="error_documento" class="text-danger small fw-bold mt-1"></div>
                            </div>

                            <div class="col-md-12"> <label class="form-label fw-bold">Nombre Completo / Razón Social</label>
                                <input type="text" name="nombre_cliente" id="nombre" class="form-control" placeholder="Nombre completo del titular" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Correo Electrónico</label>
                                <input type="email" name="email" class="form-control" placeholder="ejemplo@correo.com">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Teléfono / Celular</label>
                                <input type="text" name="telefono" class="form-control" placeholder="Ej. 987654321">
                            </div>

                            <div class="col-md-8">
                                <label class="form-label fw-bold">Asignar Habitación</label>
                                <select name="id_habitacion" id="id_habitacion" class="form-select" required>
                                    <option value="" data-precio="0.00">Seleccione una habitación...</option>
                                    <?php foreach ($habitaciones as $hab): ?>
                                        <option value="<?php echo $hab['id']; ?>" data-precio="<?php echo $hab['precio']; ?>">
                                            Hab. <?php echo $hab['numero']; ?> - <?php echo $hab['tipo']; ?> (S/. <?php echo $hab['precio']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Monto Total (S/.)</label>
                                <input type="number" step="0.01" id="monto_total" class="form-control fw-bold" value="0.00" readonly required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Fecha de Ingreso</label>
                                <input type="date" name="fecha_llegada" id="fecha_llegada" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Fecha de Salida</label>
                                <input type="date" name="fecha_salida" id="fecha_salida" class="form-control" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                            </div>

                            <div class="col-md-6"> <label class="form-label fw-bold">Método de Pago</label>
                                <select name="metodo_pago" class="form-select">
                                    <option value="Efectivo">Efectivo (Presencial)</option>
                                    <option value="Yape">Yape</option>
                                    <option value="Plin">Plin</option>
                                    <option value="Transferencia">Transferencia</option>
                                </select>
                            </div>
                            <div class="col-md-6"> <label class="form-label fw-bold">N° de Operación / Ref.</label>
                                <input type="text" name="nro_operacion" class="form-control" placeholder="Opcional">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold">Estado Inicial</label>
                                <select name="estado_reserva" class="form-select" style="border-color: #28a745;">
                                    <option value="Confirmada">Confirmada (Pagado)</option>
                                    <option value="Pendiente">Pendiente (Por pagar)</option>
                                </select>
                                <div class="form-text">Si el cliente ya pagó en recepción, elija "Confirmada".</div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="../../dashboard.php" class="btn btn-custom-secondary">Regresar</a>
                            <button type="submit" class="btn btn-custom-success px-4">Crear Reserva</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- CONTROL DE PRECIOS AUTOMÁTICO POR CANTIDAD DE NOCHES ---
    const selectHabitacion = document.getElementById('id_habitacion');
    const inputMontoTotal = document.getElementById('monto_total');
    const inputLlegada = document.getElementById('fecha_llegada');
    const inputSalida = document.getElementById('fecha_salida');

    function calcularMontoTotal() {
        const opcionSeleccionada = selectHabitacion.options[selectHabitacion.selectedIndex];
        const precio = parseFloat(opcionSeleccionada.getAttribute('data-precio') || 0);
        
        const f1 = new Date(inputLlegada.value);
        const f2 = new Date(inputSalida.value);
        
        // Calcular diferencia en días (noches)
        const utc1 = Date.UTC(f1.getFullYear(), f1.getMonth(), f1.getDate());
        const utc2 = Date.UTC(f2.getFullYear(), f2.getMonth(), f2.getDate());
        
        let noches = Math.floor((utc2 - utc1) / (1000 * 60 * 60 * 24));
        
        if (noches <= 0 || isNaN(noches)) {
            noches = 1; // Mínimo cobrar una noche si hay error en selección
        }

        inputMontoTotal.value = (precio * noches).toFixed(2);
    }

    // Escuchar eventos para recalcular en tiempo real en la pantalla
    selectHabitacion.addEventListener('change', calcularMontoTotal);
    inputLlegada.addEventListener('change', calcularMontoTotal);
    inputSalida.addEventListener('change', calcularMontoTotal);


    // --- CAMBIO AUTOMÁTICO DE TIPO DE DOCUMENTO ---
    const selectComprobante = document.getElementById('tipo_comprobante');
    const selectDocumento = document.getElementById('tipo_documento');

    if (selectComprobante && selectDocumento) {
        selectComprobante.addEventListener('change', function() {
            if (this.value === 'Factura') {
                selectDocumento.value = 'RUC';
            } else if (this.value === 'Boleta' || this.value === 'Orden') {
                selectDocumento.value = 'DNI';
            }
        });
    }


    // --- LOGICA DEL BUSCADOR INTEGRADO CON MIGO.PE ---
    document.getElementById('btn_consultar_doc').addEventListener('click', function() {
        const tipoDoc = document.getElementById('tipo_documento').value;
        const numDoc = document.getElementById('nro_documento').value.trim();
        const inputNombre = document.getElementById('nombre');
        const errorDiv = document.getElementById('error_documento');

        const iconBuscar = document.getElementById('icon_buscar');
        const spinnerBuscar = document.getElementById('spinner_buscar');

        errorDiv.innerText = ""; // Limpiar errores previos

        // Validaciones en caliente
        if (tipoDoc === 'DNI' && numDoc.length !== 8) {
            errorDiv.innerText = "El DNI debe tener 8 dígitos.";
            return;
        }
        if (tipoDoc === 'RUC' && numDoc.length !== 11) {
            errorDiv.innerText = "El RUC debe tener 11 dígitos.";
            return;
        }

        // Animación de carga
        iconBuscar.classList.add('d-none');
        spinnerBuscar.classList.remove('d-none');
        document.getElementById('btn_consultar_doc').disabled = true;
        inputNombre.placeholder = "Buscando en registros oficiales...";

        // URL local puente
        const urlLocal = `../../../consulta_migo.php?tipo=${tipoDoc.toLowerCase()}&numero=${numDoc}`;

        fetch(urlLocal)
            .then(response => response.json())
            .then(data => {
                iconBuscar.classList.remove('d-none');
                spinnerBuscar.classList.add('d-none');
                document.getElementById('btn_consultar_doc').disabled = false;
                inputNombre.placeholder = "Nombre completo del titular";

                if (data.success) {
                    inputNombre.value = data.nombre; 
                } else {
                    errorDiv.innerText = data.message || "No encontrado. Ingréselo manualmente.";
                    inputNombre.value = "";
                }
            })
            .catch(error => {
                iconBuscar.classList.remove('d-none');
                spinnerBuscar.classList.add('d-none');
                document.getElementById('btn_consultar_doc').disabled = false;
                inputNombre.placeholder = "Nombre completo del titular";
                errorDiv.innerText = "Error de conexión con el servicio.";
                console.error("Error API Migo:", error);
            });
    });

    // Inicializar tooltips de Bootstrap
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });
});
</script>