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

// 3. Procesar el formulario cuando se envía (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $numero = $_POST['numero'] ?? '';
    $tipo = $_POST['tipo'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $estado = $_POST['estado'] ?? 'Disponible';
    $plazas = $_POST['plazas'] ?? '1 Plaza';
    $baño = $_POST['baño'] ?? 'Privado';

    // Capturar la matriz de tus 9 servicios específicos seleccionados
    $servicios_seleccionados = $_POST['servicios'] ?? []; 
    $otros_servicios_json = json_encode($servicios_seleccionados, JSON_UNESCAPED_UNICODE);

    if (!empty($numero) && !empty($tipo)) {
        
        // --- SOLUCIÓN DE RAÍZ: Calcular el piso matemáticamente en el Servidor ---
        $num_int = (int)$numero;
        if (strlen((string)$num_int) >= 3) {
            $piso = floor($num_int / 100); // Ej: 105 / 100 = 1.05 -> piso 1
        } else {
            $piso = 1; // Para habitaciones de 1 o 2 dígitos (Ej: hab 5, hab 25) va al piso 1
        }

        // Agregamos la columna 'piso' en la consulta SQL de inserción
        $insert = $pdo->prepare("INSERT INTO habitaciones (numero, piso, tipo, precio, estado, plazas_cama, baño, otros_servicios) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($insert->execute([$numero, $piso, $tipo, $precio, $estado, $plazas, $baño, $otros_servicios_json])) {
            echo "<script>window.location.href='dashboard.php?p=habitaciones&msg=created';</script>";
            exit;
        } else {
            $error = "Error al registrar la habitación en la base de datos.";
        }
    } else {
        $error = "Campos obligatorios vacíos.";
    }
}
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap');

    .form-container {
        font-family: 'Inter', sans-serif;
    }

    .form-main-title {
        font-family: 'Poppins', sans-serif;
        color: #1E4620; /* Verde ejecutivo */
        font-weight: 600;
    }

    /* Tarjeta Principal Formulario */
    .custom-form-card {
        border: none !important;
        border-radius: 14px !important;
        background: #ffffff;
        box-shadow: 0 6px 20px rgba(0,0,0,0.05) !important;
        position: relative;
        overflow: hidden;
    }

    /* Detalle estético superior barra verde corporativa */
    .custom-form-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #1E4620, #2E6F31);
    }

    /* Estilización de Inputs y Selects */
    .custom-form-card .form-label {
        color: #344054;
        font-size: 0.88rem;
        margin-bottom: 6px;
    }

    .custom-form-card .form-control, 
    .custom-form-card .form-select,
    .custom-form-card .input-group-text {
        border-radius: 8px;
        padding: 9px 14px;
        border: 1px solid #D0D5DD;
        color: #1D2939;
        font-size: 0.95rem;
        background-color: #ffffff;
    }

    .custom-form-card .input-group-text {
        background-color: #F3F4F6;
        color: #4B5563;
        font-weight: 600;
    }

    /* Focus de Inputs */
    .custom-form-card .form-control:focus, 
    .custom-form-card .form-select:focus {
        border-color: #1E4620;
        box-shadow: 0 0 0 4px rgba(30, 70, 32, 0.12);
        outline: none;
    }

    /* Badge Dinámico de detección de Piso */
    .badge-piso-detectado {
        background-color: #E0F2FE !important;
        color: #0369A1 !important;
        border: 1px solid #BAE6FD;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 0.8rem !important;
        margin-top: 8px;
    }

    /* Título de Sección de Servicios */
    .services-section-title {
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        color: #1F2937;
        font-size: 1.05rem;
    }

    /* Caja contenedora general de servicios */
    .services-wrapper {
        background-color: #F8FAFC !important;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 20px !important;
    }

    /* Tarjetas Switchers de Servicios Individuales */
    .service-switch-card {
        background-color: #ffffff !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 10px !important;
        padding: 10px 14px !important;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02) !important;
    }

    .service-switch-card:hover {
        border-color: #1E4620 !important;
        box-shadow: 0 4px 10px rgba(30, 70, 32, 0.06) !important;
    }

    .service-switch-card .form-check-label {
        color: #334155;
        font-size: 0.88rem;
        cursor: pointer;
        user-select: none;
    }

    /* Ajuste de color para los Switches de Bootstrap */
    .service-switch-card .form-check-input {
        cursor: pointer;
        width: 2.2em;
        height: 1.1em;
    }
    .service-switch-card .form-check-input:checked {
        background-color: #1E4620 !important;
        border-color: #1E4620 !important;
    }

    /* Botones de Acción */
    .btn-save-custom {
        background-color: #1E4620 !important;
        border-color: #1E4620 !important;
        color: #ffffff !important;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        border-radius: 8px;
        padding: 10px 28px;
        transition: all 0.2s;
    }

    .btn-save-custom:hover {
        background-color: #163317 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(30, 70, 32, 0.2);
    }

    .btn-cancel-custom {
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        border-radius: 8px;
        padding: 10px 24px;
        color: #475569;
        border: 1px solid #CBD5E1;
        background-color: #ffffff;
        transition: all 0.2s;
    }

    .btn-cancel-custom:hover {
        background-color: #F8FAFC;
        color: #1E293B;
    }
</style>

<div class="container-fluid form-container px-0">
    
    <div class="row mb-4">
        <div class="col">
            <h3 class="form-main-title mb-1"><i class="bi bi-plus-circle-fill me-2"></i>Crear Nueva Habitación</h3>
            <p class="text-muted small mb-0">Registre una unidad de alojamiento calculando automáticamente su ubicación física por rango numérico.</p>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger d-flex align-items-center rounded-3 border-0 shadow-sm mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
            <div><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <div class="card custom-form-card shadow">
        <div class="card-body p-4">
            <form method="POST" action="dashboard.php?p=habitaciones_crear">
                <div class="row g-4">
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Número de Habitación</label>
                        <input type="number" name="numero" id="input_numero" class="form-control" placeholder="Ej: 105" required>
                        
                        <div class="form-text badge-piso-detectado fw-semibold" id="piso_detectado" style="display:none;">
                            <i class="bi bi-layers-half me-1"></i> Base de datos: <b>Piso <span id="piso_numero">0</span></b>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Tipo de Habitación</label>
                        <select name="tipo" class="form-select" required>
                            <option value="Sencilla">Sencilla</option>
                            <option value="Doble">Doble</option>
                            <option value="Matrimonial">Matrimonial</option>
                            <option value="Suite">Suite</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Precio por Noche</label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="number" step="0.01" name="precio" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Estado Inicial</label>
                        <select name="estado" class="form-select">
                            <option value="Disponible">Disponible</option>
                            <option value="Mantenimiento">Mantenimiento</option>
                            <option value="Ocupada">Ocupada</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Plazas de Cama</label>
                        <select name="plazas" class="form-select">
                            <option value="1 Plaza">1 Plaza</option>
                            <option value="1.5 Plazas">1.5 Plazas</option>
                            <option value="2 Plazas">2 Plazas</option>
                            <option value="King Size">King Size</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Tipo de Baño</label>
                        <select name="baño" class="form-select">
                            <option value="Privado">Privado</option>
                            <option value="Compartido">Compartido</option>
                        </select>
                    </div>

                    <div class="col-12 mt-4 pt-2">
                        <h5 class="services-section-title mb-3"><i class="bi bi-gear-fill text-primary me-2"></i>Servicios Disponibles para la Habitación</h5>
                        
                        <div class="services-wrapper">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-5 g-3">
                                <?php
                                $lista_servicios = [
                                    'piscina' => ['label' => 'Piscina', 'icon' => 'bi-water'],
                                    'cochera' => ['label' => 'Cochera', 'icon' => 'bi-car-front'],
                                    'sala_juegos' => ['label' => 'Sala de Juegos', 'icon' => 'bi-controller'],
                                    'balcon' => ['label' => 'Hab. con Balcón', 'icon' => 'bi-door-open'],
                                    'ducha_caliente' => ['label' => 'Ducha Caliente', 'icon' => 'bi-thermometer-high'],
                                    'tv_cable' => ['label' => 'TV Cable', 'icon' => 'bi-tv'],
                                    'wifi' => ['label' => 'WiFi', 'icon' => 'bi-wifi'],
                                    'jacuzzi' => ['label' => 'Jacuzzi', 'icon' => 'bi-moisture'],
                                    'eventos' => ['label' => 'Eventos', 'icon' => 'bi-calendar-event']
                                ];
                                foreach ($lista_servicios as $key => $data): ?>
                                    <div class="col">
                                        <div class="form-check form-switch service-switch-card d-flex justify-content-between align-items-center m-0">
                                            <label class="form-check-label fw-semibold" for="serv_<?php echo $key; ?>">
                                                <i class="bi <?php echo $data['icon']; ?> text-primary me-2 fs-5 vertical-align-middle"></i><?php echo $data['label']; ?>
                                            </label>
                                            <input class="form-check-input ms-0" type="checkbox" name="servicios[]" value="<?php echo $key; ?>" id="serv_<?php echo $key; ?>">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 text-end mt-4 pt-3 border-top">
                        <a href="dashboard.php?p=habitaciones" class="btn btn-cancel-custom me-2">Cancelar</a>
                        <button type="submit" class="btn btn-save-custom">Crear Habitación</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    // Sincroniza la vista previa de la interfaz con el cálculo correcto que hará PHP
    document.getElementById('input_numero').addEventListener('input', function() {
        let numeroStr = this.value.trim();
        let textoPiso = document.getElementById('piso_detectado');
        let numeroPiso = document.getElementById('piso_numero');

        if (numeroStr.length > 0) {
            let numero = parseInt(numeroStr);
            if (!isNaN(numero)) {
                let piso = 0;
                if (numeroStr.length >= 3) {
                    piso = Math.floor(numero / 100);
                } else {
                    piso = 1;
                }
                numeroPiso.textContent = piso;
                textoPiso.style.display = 'block';
                return;
            }
        }
        textoPiso.style.display = 'none';
    });
</script>