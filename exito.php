<?php 
include 'includes/header.php'; 
// Recuperamos el ID de la reserva de forma segura
$id_reserva = htmlspecialchars($_GET['id'] ?? 'N/A');
?>

<style>
    .success-card {
        border: none;
        border-radius: 20px;
        background: #ffffff;
        box-shadow: 0 15px 35px rgba(0,0,0,0.08);
    }
    .icon-animated {
        animation: scaleIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both;
    }
    .badge-reserva {
        background-color: #f1f3f5;
        color: #212529;
        font-weight: 700;
        letter-spacing: 0.05rem;
        padding: 10px 20px;
        border-radius: 50px;
        display: inline-block;
    }
    .step-box {
        border-left: 3px solid #198754;
        background-color: #f8f9fa;
        border-radius: 0 12px 12px 0;
    }
    @keyframes scaleIn {
        0% { transform: scale(0); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }
    @media print {
        .no-print { display: none !important; }
        .success-card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
    }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6 text-center">
            
            <div class="card success-card p-4 p-sm-5 mt-3">
                
                <div class="mb-4 icon-animated">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem; display: inline-block; filter: drop-shadow(0 4px 8px rgba(25,135,84,0.2));"></i>
                </div>
                
                <h2 class="fw-bold text-dark mb-2">¡Transacción Recibida!</h2>
                <p class="text-muted fs-5 mb-4">Hemos registrado tu comprobante de pago con éxito.</p>
                
                <div class="mb-4">
                    <div class="badge-reserva shadow-sm">
                        <i class="bi bi-hash text-success me-1"></i> NÚMERO DE RESERVA: <span class="text-success"><?php echo $id_reserva; ?></span>
                    </div>
                </div>
                
                <hr class="my-4 opacity-50">
                
                <div class="step-box p-3 text-start mb-4 shadow-sm">
                    <div class="d-flex align-items-start">
                        <i class="bi bi-info-circle-fill text-success fs-5 me-3 mt-1"></i>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">¿Qué pasará ahora?</h6>
                            <p class="text-muted small mb-0">Un administrador del hotel validará tu operación en los próximos minutos. Te enviaremos una notificación de conformidad al correo electrónico registrado.</p>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-sm-flex justify-content-sm-center mt-2 no-print">
                    <a href="index.php" class="btn btn-dark btn-lg px-4 fs-6 fw-semibold rounded-pill shadow-sm shadow-intensity">
                        <i class="bi bi-house-door me-2"></i>Ir al Inicio
                    </a>
                </div>
                
            </div> <p class="text-muted mt-4 small no-print">Bananos Hotel &copy; 2026 - Todos los derechos reservados.</p>
            
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>