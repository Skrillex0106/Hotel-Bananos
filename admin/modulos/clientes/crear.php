<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('../config/db.php')) {
    include '../config/db.php';
} else {
    include '../../../config/db.php';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $tipo_documento = $_POST['tipo_documento'] ?? 'DNI';
    $nro_documento = trim($_POST['nro_documento'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');

    if (!empty($nombre) && !empty($nro_documento)) {
        // Verificar duplicados de documento
        $check = $pdo->prepare("SELECT COUNT(*) FROM clientes WHERE nro_documento = ?");
        $check->execute([$nro_documento]);

        if ($check->fetchColumn() > 0) {
            $error = "Ya existe un cliente registrado con ese número de documento.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO clientes (nombre, tipo_documento, nro_documento, email, telefono) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$nombre, $tipo_documento, $nro_documento, $email, $telefono])) {
                echo "<script>window.location.href='dashboard.php?p=clientes&msg=success';</script>";
                exit;
            } else {
                $error = "Error al guardar los datos del cliente.";
            }
        }
    } else {
        $error = "Por favor, completa los campos obligatorios (Nombre y Número de Documento).";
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
        /* Verde corporativo / éxito */
        font-weight: 600;
    }

    /* Tarjeta del Formulario */
    .custom-client-card {
        border: none !important;
        border-radius: 14px !important;
        background: #ffffff;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04) !important;
        position: relative;
        overflow: hidden;
    }

    /* Barra decorativa superior verde esmeralda */
    .custom-client-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #16a34a, #15803d);
    }

    /* Estilización de Etiquetas */
    .custom-client-card .form-label {
        color: #344054;
        font-size: 0.88rem;
        margin-bottom: 6px;
    }

    /* Estilización de Entradas (Inputs) y Selects */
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

    /* Placeholders sutiles que no confunden */
    .custom-client-card .form-control::placeholder {
        color: #98A2B3;
        font-size: 0.9rem;
    }

    /* Enfoque (Focus) de Inputs */
    .custom-client-card .form-control:focus,
    .custom-client-card .form-select:focus {
        border-color: #16a34a;
        box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.12);
        outline: none;
    }

    /* Alertas Estilizadas */
    .alert-custom-danger {
        background-color: #FEF2F2 !important;
        color: #991B1B !important;
        border: 1px solid #FCA5A5 !important;
        border-radius: 10px;
        font-size: 0.92rem;
    }

    /* Botones Profesionales */
    .btn-save-client {
        background-color: #16a34a !important;
        border-color: #16a34a !important;
        color: #ffffff !important;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        border-radius: 8px;
        padding: 10px 28px;
        transition: all 0.2s;
    }

    .btn-save-client:hover {
        background-color: #15803d !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.2);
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
                <i class="bi bi-person-plus-fill me-1"></i> Registrar Nuevo Cliente
            </h3>
            <p class="text-muted small mb-0">Añade de forma manual un nuevo perfil de huésped o empresa al sistema hotelero.</p>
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
            <form method="POST" action="dashboard.php?p=clientes_crear">
                <div class="row g-4">

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Tipo de Documento</label>
                        <select name="tipo_documento" id="tipo_documento" class="form-select">
                            <option value="DNI">DNI (Cédula)</option>
                            <option value="Pasaporte">Pasaporte</option>
                            <option value="RUC">RUC / NIT</option>
                            <option value="CE">Carnet de Extranjería</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Nro. de Documento <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="nro_documento" id="nro_documento" class="form-control" placeholder="Ej: 74859612" required>
                            <button class="btn btn-outline-secondary" type="button" id="btn_buscar_migo" style="border-top-right-radius: 8px; border-bottom-right-radius: 8px; border-color: #D0D5DD;">
                                <i class="bi bi-search" id="icono_buscar"></i>
                                <span class="spinner-border spinner-border-sm d-none" id="spinner_buscar" role="status" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nombre Completo o Razón Social <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" id="nombre_cliente" class="form-control" placeholder="Ej: Juan Pérez Ramos" required autofocus>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" placeholder="juan.perez@example.com">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Teléfono / Celular</label>
                        <input type="tel" name="telefono" class="form-control" placeholder="Ej: +51 987654321">
                    </div>

                    <div class="col-12 text-end mt-4 pt-3 border-top">
                        <a href="dashboard.php?p=clientes" class="btn btn-cancel-client me-2">Cancelar</a>
                        <button type="submit" class="btn btn-save-client">
                            <i class="bi bi-save me-1"></i> Guardar Cliente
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

        // Mantenemos la ruta relativa tal como la usas para conectar con la API local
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

    // Permite buscar al presionar "Enter" dentro de la caja de texto del documento
    document.getElementById('nro_documento').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('btn_buscar_migo').click();
        }
    });
</script>