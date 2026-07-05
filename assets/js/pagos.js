/**
 * Gestiona la selección de métodos de pago
 * Incluye soporte para subir captura de Yape para el Dashboard
 */
function seleccionarPago(metodo) {
    const target = window.event.currentTarget;

    // Resaltar la tarjeta seleccionada
    document.querySelectorAll('.btn-metodo').forEach(el => {
        el.style.borderColor = "#dee2e6";
        el.style.backgroundColor = "white";
    });
    target.style.borderColor = "#0d6efd";
    target.style.backgroundColor = "#e7f1ff";

    const form = document.getElementById('formProcesarPago');
    const inputMetodo = document.getElementById('inputMetodo');
    const campos = document.getElementById('camposAdicionales');

    form.classList.remove('d-none');
    inputMetodo.value = metodo;

    if (metodo === 'Visa') {
        campos.innerHTML = `
            <div class="p-3 border rounded bg-white shadow-sm animate__animated animate__fadeIn">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Número de Tarjeta</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-credit-card"></i></span>
                        <input type="text" name="nro_tarjeta" class="form-control" placeholder="0000 0000 0000 0000" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label small fw-bold">Expira (MM/YY)</label>
                        <input type="text" name="exp" class="form-control" placeholder="12/26" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label small fw-bold">CVV</label>
                        <input type="password" name="cvv" class="form-control" placeholder="***" required>
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-bold">Nombre en la tarjeta</label>
                    <input type="text" name="titular" class="form-control" placeholder="NOMBRE COMO FIGURA EN TARJETA" required>
                </div>
            </div>`;
    } else if (metodo === 'Yape') {
        campos.innerHTML = `
            <div class="p-3 border rounded bg-white shadow-sm text-center animate__animated animate__fadeIn">
                <p class="mb-2 fw-bold text-primary" style="color: #6f42c1 !important;">¡Yapea ahora!</p>
                <div class="bg-light p-2 d-inline-block rounded mb-3">
                    <img src="assets/img/QR-YAPE.png" alt="QR Yape" class="img-fluid" style="max-width: 180px; border: 1px solid #eee;">
                </div>
                <p class="small text-muted mb-3">Escanea el código QR o envía al número:<br><strong class="text-dark">987 654 321</strong></p>
                
                <div class="text-start">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Código de Operación (8 dígitos)</label>
                        <input type="text" name="referencia" class="form-control form-control-lg" placeholder="Ej: 12345678" maxlength="8" required>
                    </div>
                    
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-danger"><i class="bi bi-camera"></i> Sube la captura de tu Yape</label>
                        <input type="file" name="comprobante" class="form-control" accept="image/*" required>
                        <div class="form-text text-muted" style="font-size: 0.75rem;">Para validar tu pago más rápido.</div>
                    </div>
                </div>
            </div>`;
    }
}