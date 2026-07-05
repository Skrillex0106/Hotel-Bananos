<?php require_once 'includes/funciones.php'; ?>

<?php include 'includes/header.php'; ?>

<body class="bg-light">



    <section class="main-contact-area pt-100 pb-70 mt-5">
        <div class="container">
            <div class="section-title text-center mb-5">
                <span class="text-warning fw-bold text-uppercase">Contáctanos</span>
                <h2 class="display-5 fw-bold">Envíanos un mensaje para cualquier consulta</h2>
                <p class="text-muted">Estamos aquí para servirte. Nuestro equipo responderá a la brevedad posible.</p>
            </div>

            <div class="row">
                <div class="col-lg-6">
                    <div class="contact-wrap">
                        <form id="contactForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <input type="text" name="name" class="form-control" placeholder="Tu Nombre" required>
                                </div>
                                <div class="col-md-6">
                                    <input type="email" name="email" class="form-control" placeholder="Tu Email" required>
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="phone_number" class="form-control" placeholder="Tu Teléfono" required>
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="msg_subject" class="form-control" placeholder="Asunto" required>
                                </div>
                                <div class="col-12">
                                    <textarea name="message" class="form-control" rows="5" placeholder="Tu Mensaje" required></textarea>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-warning w-100 fw-bold">ENVIAR MENSAJE</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="single-contact-info">
                                <i class="bx bx-envelope"></i>
                                <h3>Escríbenos:</h3>
                                <p>delsoleleo123@gmail.com<br>hotelbananos@gmail.com</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="single-contact-info">
                                <i class="bx bx-phone-call"></i>
                                <h3>Llámanos:</h3>
                                <p>+51 984 886 623<br>+51 915 112 294</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="single-contact-info">
                                <i class="bx bx-location-plus"></i>
                                <h3>Ubicación:</h3>
                                <p>Costado del Mercado Mayorista, Av. Circunvalación, Quillabamba 08741</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="single-contact-info">
                                <i class="bx bx-location-plus"></i>
                                <h3>Redes Sociales:</h3>
                                <br>
                                <br>
                                <div class="social-icons">
                                    <a href="https://www.facebook.com/Yhordy_Rios" target="_blank" class="text-white me-3">
                                        <i class="fab fa-facebook fa-2x"></i>
                                    </a>

                                    <a href="https://www.instagram.com/TU_USUARIO_DE_INSTAGRAM" target="_blank" class="text-white me-3">
                                        <i class="fab fa-instagram fa-2x"></i>
                                    </a>

                                    <a href="https://wa.me/51915112294?text=Hola!%20Vengo%20desde%20la%20p%C3%A1gina%20web%20y%20deseo%20m%C3%A1s%20informaci%C3%B3n." target="_blank" class="text-white">
                                        <i class="fab fa-whatsapp fa-2x"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>