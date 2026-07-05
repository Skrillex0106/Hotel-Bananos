<?php
// 1. Doble Capa de Seguridad: Si un recepcionista altera la URL manual (?p=usuarios) se le bloquea el acceso
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Admin') {
    echo '<div class="alert alert-danger shadow-sm"><i class="bi bi-exclamation-octagon-fill me-2"></i> Acceso restringido. Solo el Administrador tiene permisos para este módulo.</div>';
    exit;
}

// Variables para el control de alertas informativas
$mensaje = "";
$tipo_alerta = "success";

// 2. CONTROLADOR: Procesamiento de las Acciones CRUD (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // ACCIÓN: REGISTRAR TRABAJADOR
    if (isset($_POST['accion']) && $_POST['accion'] == 'crear') {
        $usuario = trim($_POST['usuario']);
        $password = trim($_POST['password']);
        $nombre_real = trim($_POST['nombre_real']);
        $rol = $_POST['rol']; // Recibe 'Admin' o 'Recepcionista'

        if (!empty($usuario) && !empty($password) && !empty($nombre_real)) {
            // Verificar disponibilidad del login para que no se dupliquen usuarios
            $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ?");
            $check->execute([$usuario]);
            if ($check->rowCount() > 0) {
                $mensaje = "El nombre de usuario '<strong>$usuario</strong>' ya está asignado a otro trabajador.";
                $tipo_alerta = "danger";
            } else {
                // Encriptación recomendada en PHP para almacenar contraseñas seguras
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "INSERT INTO usuarios (usuario, password, nombre_real, rol) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute([$usuario, $pass_hash, $nombre_real, $rol])) {
                    $mensaje = "Trabajador registrado correctamente en el sistema.";
                }
            }
        } else {
            $mensaje = "Por favor, complete todos los campos requeridos.";
            $tipo_alerta = "danger";
        }
    }

    // ACCIÓN: MODIFICAR TRABAJADOR
    if (isset($_POST['accion']) && $_POST['accion'] == 'editar') {
        $id = $_POST['id_usuario'];
        $usuario = trim($_POST['usuario']);
        $nombre_real = trim($_POST['nombre_real']);
        $rol = $_POST['rol'];
        $password = trim($_POST['password']);

        if (!empty($usuario) && !empty($nombre_real)) {
            // Si el campo password está lleno, el administrador desea resetear o cambiar la clave
            if (!empty($password)) {
                $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE usuarios SET usuario = ?, password = ?, nombre_real = ?, rol = ? WHERE id = ?";
                $params = [$usuario, $pass_hash, $nombre_real, $rol, $id];
            } else {
                // Si viene vacío, conservamos la contraseña que ya tiene en la base de datos
                $sql = "UPDATE usuarios SET usuario = ?, nombre_real = ?, rol = ? WHERE id = ?";
                $params = [$usuario, $nombre_real, $rol, $id];
            }
            
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($params)) {
                $mensaje = "Datos de usuario actualizados con éxito.";
            }
        }
    }

    // ACCIÓN: ELIMINAR TRABAJADOR
    if (isset($_POST['accion']) && $_POST['accion'] == 'eliminar') {
        $id = $_POST['id_usuario'];

        // Validar que el Administrador no se elimine a sí mismo por accidente
        if (isset($_SESSION['usuario']) && $_POST['nombre_usuario_confirmar'] == $_SESSION['usuario']) { 
            $mensaje = "Acción denegada: No puedes eliminar tu propio usuario de administrador en sesión.";
            $tipo_alerta = "danger";
        } else {
            $sql = "DELETE FROM usuarios WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$id])) {
                $mensaje = "El trabajador ha sido dado de baja y eliminado de la base de datos.";
            }
        }
    }
}

// 3. MODELO: Consultar la lista actualizada de los usuarios
$stmt = $pdo->query("SELECT id, usuario, nombre_real, rol FROM usuarios ORDER BY rol ASC, nombre_real ASC");
$lista_usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h2 class="h3 mb-1"><i class="bi bi-person-badge-fill text-primary"></i> Control de Usuarios</h2>
        <p class="text-muted small mb-0">Gestión interna del personal autorizado para ingresar al Panel Administrativo.</p>
    </div>
    <div class="col-md-6 text-md-end mt-2 mt-md-0">
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
            <i class="bi bi-person-plus-fill me-1"></i> Registrar Nuevo Usuario
        </button>
    </div>
</div>

<?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?php echo $tipo_alerta; ?> alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i> <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width: 35%;">Nombre Completo</th>
                        <th style="width: 25%;">Nombre de Usuario</th>
                        <th style="width: 20%;">Rol / Permiso</th>
                        <th class="text-end pe-4" style="width: 20%;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lista_usuarios)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">No se encontraron registros de personal.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lista_usuarios as $u): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">
                                    <i class="bi bi-person-circle text-secondary me-2 fs-5"></i>
                                    <?php echo htmlspecialchars($u['nombre_real']); ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                        <?php echo htmlspecialchars($u['usuario']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['rol'] == 'Admin'): ?>
                                        <span class="badge bg-dark px-2 py-1"><i class="bi bi-shield-lock-fill me-1"></i> Administrador</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark px-2 py-1"><i class="bi bi-person-workspace me-1"></i> Recepcionista</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-warning me-1" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEditarUsuario"
                                            data-id="<?php echo $u['id']; ?>"
                                            data-usuario="<?php echo htmlspecialchars($u['usuario']); ?>"
                                            data-nombre="<?php echo htmlspecialchars($u['nombre_real']); ?>"
                                            data-rol="<?php echo $u['rol']; ?>"
                                            title="Editar parámetros del usuario">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEliminarUsuario"
                                            data-id="<?php echo $u['id']; ?>"
                                            data-usuario="<?php echo htmlspecialchars($u['usuario']); ?>"
                                            data-nombre="<?php echo htmlspecialchars($u['nombre_real']); ?>"
                                            title="Remover usuario permanentemente">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content border-0 shadow">
            <input type="hidden" name="accion" value="crear">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Registrar Nuevo Trabajador</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Nombre Real del Trabajador:</label>
                    <input type="text" name="nombre_real" class="form-control" placeholder="Ej. Juan Pérez Ramos" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Nombre de Usuario (Para el Login):</label>
                    <input type="text" name="usuario" class="form-control" placeholder="Ej. jperez" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Contraseña de Acceso:</label>
                    <input type="password" name="password" class="form-control" placeholder="Establezca la contraseña" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Rol Administrativo:</label>
                    <select name="rol" class="form-select" required>
                        <option value="Recepcionista">Recepcionista</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-hdd-fill me-1"></i> Guardar Registro</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content border-0 shadow">
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="id_usuario" id="edit_id">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Actualizar Parámetros del Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Nombre Completo:</label>
                    <input type="text" name="nombre_real" id="edit_nombre" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Nombre de Usuario (Login):</label>
                    <input type="text" name="usuario" id="edit_usuario" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Cambiar Contraseña (Opcional):</label>
                    <input type="password" name="password" class="form-control" placeholder="Dejar vacío para no modificar la actual clave">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Asignación de Rol:</label>
                    <select name="rol" id="edit_rol" class="form-select" required>
                        <option value="Recepcionista">Recepcionista</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-warning btn-sm fw-semibold"><i class="bi bi-arrow-clockwise"></i> Aplicar Cambios</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEliminarUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="id_usuario" id="delete_id">
            <input type="hidden" name="nombre_usuario_confirmar" id="delete_usuario_val">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill me-2"></i>¿Desea dar de baja al trabajador?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <p class="mb-1 fs-6 text-muted">Está a punto de remover el acceso del personal de su base de datos:</p>
                <h4 class="text-danger fw-bold" id="delete_nombre"></h4>
                <p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle"></i> Al confirmar, esta cuenta ya no podrá iniciar sesión en el software.</p>
            </div>
            <div class="modal-footer bg-light justify-content-center">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">No, Cancelar</button>
                <button type="submit" class="btn btn-danger btn-sm px-3"><i class="bi bi-trash3 me-1"></i> Sí, Eliminar</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Inyección de datos al Modal de Edición
    var modalEditar = document.getElementById('modalEditarUsuario');
    modalEditar.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        document.getElementById('edit_id').value = button.getAttribute('data-id');
        document.getElementById('edit_usuario').value = button.getAttribute('data-usuario');
        document.getElementById('edit_nombre').value = button.getAttribute('data-nombre');
        document.getElementById('edit_rol').value = button.getAttribute('data-rol');
    });

    // Inyección de datos al Modal de Confirmación de Eliminación
    var modalEliminar = document.getElementById('modalEliminarUsuario');
    modalEliminar.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        document.getElementById('delete_id').value = button.getAttribute('data-id');
        document.getElementById('delete_usuario_val').value = button.getAttribute('data-usuario');
        document.getElementById('delete_nombre').textContent = button.getAttribute('data-nombre');
    });
});
</script>