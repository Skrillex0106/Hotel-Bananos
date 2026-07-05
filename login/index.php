<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BANANOS HOTEL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap');

        /* Configuración global del fondo de pantalla */
        body { 
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); 
            font-family: 'Inter', sans-serif;
            display: flex; 
            align-items: center; 
            justify-content: center; 
            height: 100vh; 
            margin: 0;
        }

        /* Contenedor central o tarjeta de login */
        .login-card { 
            width: 100%; 
            max-width: 420px; 
            padding: 2.5rem 2rem; 
            border-radius: 16px; 
            border: none;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(30, 41, 59, 0.08) !important;
        }

        /* Títulos de sección */
        .login-title {
            font-family: 'Poppins', sans-serif;
            color: #1e293b;
            font-weight: 700;
            font-size: 1.6rem;
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 2rem;
        }

        /* Estilización moderna de inputs y etiquetas */
        .form-label {
            font-family: 'Poppins', sans-serif;
            font-size: 0.85rem;
            font-weight: 500;
            color: #475569;
            margin-bottom: 6px;
        }

        .input-group-custom {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group-custom i {
            position: absolute;
            left: 14px;
            color: #94a3b8;
            font-size: 1.1rem;
            z-index: 10;
        }

        .form-control-custom {
            padding: 11px 12px 11px 42px !important;
            border-radius: 10px !important;
            border: 1px solid #cbd5e1 !important;
            font-size: 0.95rem;
            color: #1e293b;
            background-color: #f8fafc;
            transition: all 0.25s ease;
        }

        .form-control-custom:focus {
            background-color: #ffffff;
            border-color: #16a34a !important; /* Enfoque en verde corporativo */
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.12) !important;
            outline: none;
        }

        /* Botón de ingreso con degradado profesional */
        .btn-submit-custom {
            background: linear-gradient(135deg, #16a34a, #15803d) !important;
            border: none !important;
            color: #ffffff !important;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.95rem;
            padding: 12px;
            border-radius: 10px !important;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.15);
        }

        .btn-submit-custom:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(22, 163, 74, 0.25);
            opacity: 0.95;
        }

        .btn-submit-custom:active {
            transform: translateY(1px);
        }

        /* Alertas de error pulidas */
        .custom-alert {
            border: none;
            background-color: #fef2f2;
            color: #991b1b;
            font-size: 0.88rem;
            border-radius: 10px;
            padding: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            border-left: 4px solid #dc2626;
        }
    </style>
</head>
<body>

    <div class="card login-card">
        <div class="card-body p-0">
            <div class="text-center">
                <h3 class="login-title mb-1">Acceso al Sistema</h3>
                <p class="login-subtitle">Introduce tus credenciales para continuar</p>
            </div>
            
            <?php if(isset($_GET['error'])): ?>
                <div class="alert custom-alert mb-4 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                    <span>Usuario o contraseña incorrectos.</span>
                </div>
            <?php endif; ?>

            <form action="auth.php" method="POST" autocomplete="off">
                
                <div class="mb-3">
                    <label class="form-label">Nombre de Usuario</label>
                    <div class="input-group-custom">
                        <i class="bi bi-person"></i>
                        <input type="text" name="usuario" class="form-control form-control-custom w-100" placeholder="Ej. admin" required>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Contraseña de Acceso</label>
                    <div class="input-group-custom">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" class="form-control form-control-custom w-100" placeholder="••••••••" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-submit-custom w-100 mt-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar al Panel
                </button>
            </form>

        </div>
    </div>

</body>
</html>