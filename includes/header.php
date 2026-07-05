<?php
// 1. ACTIVADOR DE MEMORIA: Debe ser lo primero en el archivo
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BANANOS HOTEL - Sistema de Gestión</title>

  <link rel="icon" href="assets/img/logo.png" type="image/png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap');

    /* Estilos Avanzados de la Cabecera Global */
    body {
      font-family: 'Inter', sans-serif;
    }

    .bg-custom-navbar {
      background: #1e293b !important; /* Fondo grafito oscuro elegante en vez de negro plano */
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      padding: 12px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }

    /* Animación de links del menú */
    .custom-nav-link {
      font-family: 'Poppins', sans-serif;
      font-size: 0.95rem;
      font-weight: 500;
      color: #cbd5e1 !important;
      position: relative;
      padding: 6px 12px !important;
      transition: color 0.3s ease;
    }
    .custom-nav-link:hover {
      color: #ffffff !important;
    }
    .custom-nav-link::after {
      content: '';
      position: absolute;
      width: 0;
      height: 2px;
      bottom: 0;
      left: 12px;
      background-color: #22c55e; /* Subrayado verde esmeralda al pasar el mouse */
      transition: width 0.3s ease;
    }
    .custom-nav-link:hover::after {
      width: calc(100% - 24px);
    }

    /* Botón Profesional "VER RESERVAS" */
    .btn-reservas-custom {
      background: linear-gradient(135deg, #16a34a, #15803d) !important;
      color: #ffffff !important;
      font-family: 'Poppins', sans-serif;
      font-size: 0.88rem;
      font-weight: 600;
      letter-spacing: 0.5px;
      padding: 8px 18px !important;
      border-radius: 8px !important;
      border: none !important;
      transition: all 0.3s ease !important;
    }
    .btn-reservas-custom:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(22, 163, 74, 0.35) !important;
      opacity: 0.95;
    }

    /* Cápsula del Perfil de Usuario Logueado */
    .user-pill {
      background-color: rgba(14, 165, 233, 0.1);
      border: 1px solid rgba(14, 165, 233, 0.25);
      padding: 6px 14px;
      border-radius: 50px;
      color: #38bdf8 !important;
      font-size: 0.9rem;
    }

    /* Botón Salir Estilizado */
    .btn-logout-custom {
      border-radius: 6px;
      padding: 5px 12px;
      font-size: 0.85rem;
      font-family: 'Poppins', sans-serif;
      font-weight: 500;
      transition: all 0.2s ease;
    }

    /* Efecto hover suave en el Logo */
    .navbar-brand img {
      transition: transform 0.3s ease;
    }
    .navbar-brand:hover img {
      transform: scale(1.03);
    }
  </style>
</head>

<body>

  <nav class="navbar navbar-expand-lg navbar-dark bg-custom-navbar">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center" href="index.php">
        <img src="assets/img/logo.png" alt="Logo" width="140" height="140" class="d-inline-block align-text-top me-2">
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-center gap-2 gap-lg-1">
          <li class="nav-item"><a class="nav-link custom-nav-link" href="index.php">Inicio</a></li>
          <li class="nav-item"><a class="nav-link custom-nav-link" href="nosotros.php">Acerca de</a></li>
          <li class="nav-item"><a class="nav-link custom-nav-link" href="contacto.php">Contactos</a></li>

          <?php
          // Usamos strtolower para evitar problemas con Mayúsculas/Minúsculas
          $rol = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : '';

          if ($rol == 'admin' || $rol == 'recepcionista'): ?>
            <li class="nav-item ms-lg-2">
              <a class="nav-link btn-reservas-custom d-flex align-items-center gap-1" href="/bananos_hotel/admin/dashboard.php">
                <i class="bi bi-calendar-check-fill"></i> VER RESERVAS
              </a>
            </li>
          <?php endif; ?>

          <?php if (isset($_SESSION['id_usuario'])): ?>
            <li class="nav-item ms-lg-3 d-flex align-items-center gap-2">
              <span class="user-pill fw-semibold d-flex align-items-center gap-1">
                <i class="bi bi-person-circle"></i> Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?>
              </span>
              <a class="btn btn-danger btn-logout-custom shadow-sm" href="login/logout.php">
                <i class="bi bi-box-arrow-right"></i> Salir
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>