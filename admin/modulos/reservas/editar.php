<?php
session_start();
include '../../../config/db.php';

// 1. SEGURIDAD
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] != 'Admin' && $_SESSION['rol'] != 'Recepcionista')) {
    header("Location: index.php?msg=exito");
    exit();
}

// 2. OBTENER DATOS ACTUALES
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM reservas WHERE id = ?");
    $stmt->execute([$id]);
    $reserva = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reserva) {
        die("Reserva no encontrada.");
    }
} else {
    header("Location: ../../dashboard.php?msg=exito");
    exit();
}

// 3. PROCESAR LA ACTUALIZACIÓN (Al presionar Guardar)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre_cliente'];
    $dni = $_POST['dni'];
    $fecha_llegada = $_POST['fecha_llegada'];
    $fecha_salida = $_POST['fecha_salida'];
    $metodo = $_POST['metodo_pago'];
    $operacion = $_POST['nro_operacion'];
    $estado = $_POST['estado_reserva'];

    $sql = "UPDATE reservas SET 
            nombre_cliente = ?, 
            dni = ?, 
            fecha_llegada = ?, 
            fecha_salida = ?, 
            metodo_pago = ?, 
            nro_operacion = ?, 
            estado_reserva = ? 
            WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$nombre, $dni, $fecha_llegada, $fecha_salida, $metodo, $operacion, $estado, $id])) {
        header("Location: ../../dashboard.php?msg=actualizado");
        exit();
    }
}

// LÍNEA 54 CORREGIDA: Tu consulta original intacta
$habitaciones = $pdo->query("SELECT id, numero, tipo FROM habitaciones")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Reserva - Hotel Bananos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --verde-bosque: #1E4620;
            --gris-humo-bg: #f4f6f4;
            --texto-solido: #212529;
            --texto-mutado: #5a6268;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--gris-humo-bg);
            color: var(--texto-solido);
        }

        h2, h3, h4, .card-header {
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
            background-color: var(--verde-bosque) !important;
            color: #ffffff !important;
            border-top-left-radius: 14px !important;
            border-top-right-radius: 14px !important;
            padding: 16px 24px;
            font-size: 1.15rem;
            letter-spacing: 0.3px;
        }

        .form-label {
            color: var(--texto-solido) !important;
            font-size: 0.9rem;
            margin-bottom: 6px;
        }

        .form-control, .form-select {
            border: 1px solid #ced4da;
            color: var(--texto-solido);
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--verde-bosque);
            box-shadow: 0 0 0 3px rgba(30, 70, 32, 0.15);
            color: var(--texto-solido);
        }

        .btn-custom-submit {
            background-color: var(--verde-bosque) !important;
            border-color: var(--verde-bosque) !important;
            color: #ffffff !important;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            border-radius: 8px;
            padding: 10px 24px;
            transition: all 0.2s;
        }

        .btn-custom-submit:hover {
            background-color: #163317 !important;
            border-color: #163317 !important;
            transform: translateY(-1px);
        }

        .btn-custom-cancel {
            background-color: #e2e8f0 !important;
            border-color: #e2e8f0 !important;
            color: #475569 !important;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            border-radius: 8px;
            padding: 10px 24px;
            transition: all 0.2s;
        }

        .btn-custom-cancel:hover {
            background-color: #cbd5e1 !important;
            color: #1e293b !important;
        }
    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card card-custom shadow">
                <div class="card-header card-header-custom d-flex align-items-center">
                    <i class="bi bi-pencil-square me-2"></i> Editar Reserva #<?php echo $id; ?>
                </div>
                <div class="card-body p-4 p-md-5">
                    <form method="POST">
                        <div class="row g-3">
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Tipo y N° Documento</label>
                                <div class="input-group">
                                    <select id="tipo_documento" class="form-select" style="max-width: 90px; padding: 9px 6px;">
                                        <option value="DNI" <?php echo (strlen(trim($reserva['dni'])) <= 8) ? 'selected' : ''; ?>>DNI</option>
                                        <option value="RUC" <?php echo (strlen(trim($reserva['dni'])) > 8) ? 'selected' : ''; ?>>RUC</option>
                                    </select>
                                    <input type="text" id="dni_input" name="dni" class="form-control" value="<?php echo $reserva['dni']; ?>" required placeholder="Buscar...">
                                    <button class="btn btn-outline-secondary" type="button" id="btn_buscar_migo" style="border-color: #ced4da;">
                                        <i class="bi bi-search" id="icono_buscar"></i>
                                        <span class="spinner-border spinner-border-sm d-none" id="spinner_buscar" role="status" aria-hidden="true"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Nombre del Cliente</label>
                                <input type="text" id="nombre_cliente" name="nombre_cliente" class="form-control" value="<?php echo $reserva['nombre_cliente']; ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Fecha de Llegada</label>
                                <input type="date" name="fecha_llegada" class="form-control" value="<?php echo $reserva['fecha_llegada']; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Fecha de Salida</label>
                                <input type="date" name="fecha_salida" class="form-control" value="<?php echo $reserva['fecha_salida']; ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Método de Pago</label>
                                <select name="metodo_pago" class="form-select">
                                    <option value="Yape" <?php if($reserva['metodo_pago'] == 'Yape') echo 'selected'; ?>>Yape</option>
                                    <option value="Plin" <?php if($reserva['metodo_pago'] == 'Plin') echo 'selected'; ?>>Plin</option>
                                    <option value="Transferencia" <?php if($reserva['metodo_pago'] == 'Transferencia') echo 'selected'; ?>>Transferencia</option>
                                    <option value="Efectivo" <?php if($reserva['metodo_pago'] == 'Efectivo') echo 'selected'; ?>>Efectivo</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">N° Operación</label>
                                <input type="text" name="nro_operacion" class="form-control" value="<?php echo $reserva['nro_operacion']; ?>">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold">Estado de la Reserva</label>
                                <select name="estado_reserva" class="form-select" style="border-color: var(--verde-bosque);">
                                    <option value="Pendiente" <?php if($reserva['estado_reserva'] == 'Pendiente') echo 'selected'; ?>>Pendiente (Esperando verificación)</option>
                                    <option value="Confirmada" <?php if($reserva['estado_reserva'] == 'Confirmada') echo 'selected'; ?>>Confirmada (Pago aprobado)</option>
                                    <option value="Cancelada" <?php if($reserva['estado_reserva'] == 'Cancelada') echo 'selected'; ?>>Cancelada</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-5 d-flex justify-content-between">
                            <a href="../../dashboard.php" class="btn btn-custom-cancel">Cancelar</a>
                            <button type="submit" class="btn btn-custom-submit">Actualizar Reserva</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('btn_buscar_migo').addEventListener('click', function() {
    const tipoDoc = document.getElementById('tipo_documento').value;
    const numDoc = document.getElementById('dni_input').value.trim();
    
    const icono = document.getElementById('icono_buscar');
    const spinner = document.getElementById('spinner_buscar');
    const inputNombre = document.getElementById('nombre_cliente');

    if (numDoc === '') {
        alert('Por favor, ingrese un número de documento válido.');
        return;
    }

    icono.classList.add('d-none');
    spinner.classList.remove('d-none');

    const urlLocal = `../../../consulta_migo.php?tipo=${tipoDoc.toLowerCase()}&numero=${numDoc}`;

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

document.getElementById('dni_input').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('btn_buscar_migo').click();
    }
});
</script>

</body>
</html>