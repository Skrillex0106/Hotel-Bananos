<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('../config/db.php')) {
    include '../config/db.php';
} else {
    include '../../../config/db.php';
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: dashboard.php?p=clientes");
    exit;
}

// Buscar datos del cliente
$stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$c) {
    die("Cliente no encontrado.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $tipo_documento = $_POST['tipo_documento'] ?? '';
    $nro_documento = trim($_POST['nro_documento'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');

    if (!empty($nombre) && !empty($nro_documento)) {
        // Verificar que el nuevo documento no pertenezca a OTRO cliente diferente
        $check = $pdo->prepare("SELECT COUNT(*) FROM clientes WHERE nro_documento = ? AND id != ?");
        $check->execute([$nro_documento, $id]);

        if ($check->fetchColumn() > 0) {
            $error = "Ya existe otro cliente con este mismo número de documento.";
        } else {
            $update = $pdo->prepare("UPDATE clientes SET nombre=?, tipo_documento=?, nro_documento=?, email=?, telefono=? WHERE id=?");
            if ($update->execute([$nombre, $tipo_documento, $nro_documento, $email, $telefono, $id])) {
                echo "<script>window.location.href='dashboard.php?p=clientes&msg=updated';</script>";
                exit;
            } else {
                $error = "Error al actualizar los datos en la base de datos.";
            }
        }
    } else {
        $error = "Campos obligatorios vacíos.";
    }
}
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap');

    .client-container {
        font-family: 'Inter', sans-serif;
    }

    .client-main-title {
        font-family: 'Poppins', sans-serif;
        color: #15803d;
        /* Verde corporativo premium */
        font-weight: 600;
    }

    /* Tarjeta del Formulario Personalizada */
    .custom-client-card {
        border: none !important;
        border-radius: 14px !important;
        background: #ffffff;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04) !important;
        position: relative;
        overflow: hidden;
    }

    /* Detalle lineal superior dinámico (Verde con transición suave a esmeralda) */
    .custom-client-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #10b981, #15803d);
    }

    /* Estilización minuciosa de las Columnas y Etiquetas */
    .custom-client-card .form-label {
        color: #344054;
        font-size: 0.88rem;
        margin-bottom: 6px;
    }

    /* Campos de Entrada e Inputs Estilizados */
    .custom-client-card .form-control,
    .custom-client-card .form-select {
        border-radius: 8px;
        padding: 10px 14px;
        border: 1px solid #D0D5DD;
        color: #1D2939;
        font-size: 0.95rem;
        background-color: #ffffff;
        transition: all 0.2s ease;
    }

    /* Control de Enfoque (Focus) con halo verde esmeralda */
    .custom-client-card .form-control:focus,
    .custom-client-card .form-select:focus {
        border-color: #10b981;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.12);
        outline: none;
    }

    /* Alertas de error elegantes */
    .alert-custom-danger {
        background-color: #FEF2F2 !important;
        color: #991B1B !important;
        border: 1px solid #FCA5A5 !important;
        border-radius: 10px;
        font-size: 0.92rem;
    }

    /* Botones Profesionales con Tipografía Limpia */
    .btn-update-client {
        background-color: #15803d !important;
        border-color: #15803d !important;
        color: #ffffff !important;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        border-radius: 8px;
        padding: 10px 28px;
        transition: all 0.2s;
    }

    .btn-update-client:hover {
        background-color: #16a34a !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(21, 128, 61, 0.2);
    }

    .btn-cancel-client {
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        border-radius: 8px;
        padding: 10px 24px;
        color: #475569;
        border: 1px solid #CBD5E1;
        background-color: #ffffff;
        transition: all 0.2s;
    }

    .btn-cancel-client:hover {
        background-color: #F8FAFC;
        color: #1E293B;
    }
</style>

<div class="container-fluid client-container px-0">

    <div class="row mb-4">
        <div class="col">
            <h3 class="client-main-title mb-1">
                <i class="bi bi-pencil-square text-success me-1"></i> Editar Cliente: <?php echo htmlspecialchars($c['nombre']); ?>
            </h3>
            <p class="text-muted small mb-0">Actualiza los datos personales, de facturación o de contacto del huésped seleccionado.</p>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-custom-danger d-flex align-items-center shadow-sm mb-4 p-3">
            <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
            <div><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <div class="card custom-client-card">
        <div class="card-body p-4">
            <form method="POST" action="dashboard.php?p=clientes_editar&id=<?php echo $id; ?>">
                <div class="row g-4">

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Tipo de Documento</label>
                        <select name="tipo_documento" id="tipo_documento" class="form-select">
                            <option value="DNI" <?php echo $c['tipo_documento'] == 'DNI' ? 'selected' : ''; ?>>DNI (Cédula)</option>
                            <option value="Pasaporte" <?php echo $c['tipo_documento'] == 'Pasaporte' ? 'selected' : ''; ?>>Pasaporte</option>
                            <option value="RUC" <?php echo $c['tipo_documento'] == 'RUC' ? 'selected' : ''; ?>>RUC / NIT</option>
                            <option value="CE" <?php echo $c['tipo_documento'] == 'CE' ? 'selected' : ''; ?>>Carnet de Extranjería</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Nro. de Documento <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="nro_documento" id="nro_documento" class="form-control" value="<?php echo htmlspecialchars($c['nro_documento']); ?>" required>
                            <button class="btn btn-outline-secondary" type="button" id="btn_buscar_migo" style="border-top-right-radius: 8px; border-bottom-right-radius: 8px; border-color: #D0D5DD;">
                                <i class="bi bi-search" id="icono_buscar"></i>
                                <span class="spinner-border spinner-border-sm d-none" id="spinner_buscar" role="status" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nombre Completo / Razón Social <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" id="nombre_cliente" class="form-control" value="<?php echo htmlspecialchars($c['nombre']); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($c['email']); ?>" placeholder="ejemplo@correo.com">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Teléfono / Celular</label>
                        <input type="tel" name="telefono" class="form-control" value="<?php echo htmlspecialchars($c['telefono']); ?>" placeholder="Ej: +51 987654321">
                    </div>

                    <div class="col-12 text-end mt-4 pt-3 border-top">
                        <a href="dashboard.php?p=clientes" class="btn btn-cancel-client me-2">Cancelar</a>
                        <button type="submit" class="btn btn-update-client">
                            <i class="bi bi-check-circle me-1"></i> Actualizar Cambios
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

</div>

<script>
    document.getElementById('btn_buscar_migo').addEventListener('click', function() {
        const tipoDoc = document.getElementById('tipo_documento').value;
        const numDoc = document.getElementById('nro_documento').value.trim();

        const icono = document.getElementById('icono_buscar');
        const spinner = document.getElementById('spinner_buscar');
        const inputNombre = document.getElementById('nombre_cliente');

        if (numDoc === '') {
            alert('Por favor, ingrese un número de documento válido.');
            return;
        }

        icono.classList.add('d-none');
        spinner.classList.remove('d-none');

        // Cambia la ruta para que retroceda un nivel desde dashboard.php
        const urlLocal = `../consulta_migo.php?tipo=${tipoDoc.toLowerCase()}&numero=${numDoc}`;

        fetch(urlLocal)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor local.');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    inputNombre.value = data.nombre;
                } else {
                    alert(data.message || 'No se pudo encontrar la información.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al conectar con el servidor local de consultas.');
            })
            .finally(() => {
                spinner.classList.add('d-none');
                icono.classList.remove('d-none');
            });
    });

    document.getElementById('nro_documento').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('btn_buscar_migo').click();
        }
    });
</script>