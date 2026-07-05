<?php
session_start(); // ¡IMPORTANTE! Esto activa la memoria del navegador
include '../config/db.php'; // Asegúrate de que la ruta a tu conexión sea correcta

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = trim($_POST['usuario']);
    $pass = trim($_POST['password']);

    // Buscamos al usuario en la base de datos
    $sentencia = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ?");
    $sentencia->execute([$user]);
    $usuario_encontrado = $sentencia->fetch(PDO::FETCH_ASSOC);

    // Verificación Inteligente de Contraseña
    $acceso_valido = false;

    if ($usuario_encontrado) {
        // Opción A: Verificar si la contraseña coincide usando encriptación segura (Para los nuevos creados desde el CRUD)
        if (password_verify($pass, $usuario_encontrado['password'])) {
            $acceso_valido = true;
        } 
        // Opción B: Verificar si coincide en texto plano (Por si te quedan usuarios antiguos guardados a mano en la DB)
        elseif ($pass == $usuario_encontrado['password']) {
            $acceso_valido = true;
        }
    }

    if ($acceso_valido) {
        // ¡Aquí creamos la sesión! Guardamos los datos que necesitamos
        $_SESSION['id_usuario'] = $usuario_encontrado['id'];
        $_SESSION['usuario']    = $usuario_encontrado['usuario']; // Añadido para el control de validaciones en el CRUD
        $_SESSION['nombre']     = $usuario_encontrado['nombre_real'];
        $_SESSION['rol']        = $usuario_encontrado['rol'];

        // Redirigimos al index principal o panel administrativo
        header("Location: ../index.php");
        exit();
    } else {
        // Si falló, regresa al login con un error
        header("Location: index.php?error=1");
        exit();
    }
}