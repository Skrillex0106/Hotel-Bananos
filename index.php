<?php
require_once 'includes/funciones.php';
?>

<?php include 'includes/header.php'; ?>

<body>

    <header id="heroCarousel" class="carousel slide carousel-fade shadow-lg" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        </div>

        <div class="carousel-inner">
            <div class="carousel-item active" data-bs-interval="5000">
                <div class="overlay-dark"></div>
                <img src="assets/img/slider1.jpg" class="d-block w-100 hero-img" alt="Habitación Suite">
                <div class="carousel-caption d-flex h-100 align-items-center justify-content-center">
                    <div class="text-center">
                        <h1 class="display-4 fw-bold">Bienvenido a Hotel Bananos</h1>
                        <p class="lead">Reserva tu habitación de forma rápida y segura</p>
                    </div>
                </div>
            </div>

            <div class="carousel-item" data-bs-interval="5000">
                <div class="overlay-dark"></div>
                <img src="assets/img/slider2.jpg" class="d-block w-100 hero-img" alt="Nuestras Instalaciones">
                <div class="carousel-caption d-flex h-100 align-items-center justify-content-center">
                    <div class="text-center">
                        <h1 class="display-4 fw-bold">Comodidad Absoluta</h1>
                        <p class="lead">Disfruta de la mejor vista de Quillabamba</p>
                    </div>
                </div>
            </div>

            <div class="carousel-item" data-bs-interval="5000">
                <div class="overlay-dark"></div>
                <img src="assets/img/slider3.jpg" class="d-block w-100 hero-img" alt="Servicios Premium">
                <div class="carousel-caption d-flex h-100 align-items-center justify-content-center">
                    <div class="text-center">
                        <h1 class="display-4 fw-bold">Experiencia Inolvidable</h1>
                        <p class="lead">Atención personalizada las 24 horas</p>
                    </div>
                </div>
            </div>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Siguiente</span>
        </button>
    </header>

    <div class="container-fluid px-5">
        <div class="search-bar shadow">
            <form action="habitaciones.php" method="GET" class="row g-3 align-items-end text-white">
                <div class="col-md-3">
                    <label class="form-label fw-bold"><i class="bi bi-calendar-check"></i> FECHA LLEGADA</label>
                    <input type="date" class="form-control" name="fecha_llegada" required
                        min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold"><i class="bi bi-calendar-x"></i> FECHA SALIDA</label>
                    <input type="date" class="form-control" name="fecha_salida" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold"><i class="bi bi-door-open"></i> HABITACIONES</label>
                    <select class="form-select" name="tipo_habitacion">
                        <option value="todas">Todas las opciones</option>
                        <option value="Sencilla">Sencilla</option>
                        <option value="Doble">Doble</option>
                        <option value="Matrimonial">Matrimonial</option>
                        <option value="Suite">Suite</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold"><i class="bi bi-person-fill"></i> ADULTOS</label>
                    <input type="number" class="form-control" name="adultos" value="2" min="1" max="10" required>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold"><i class="bi bi-gender-ambiguous"></i> NIÑOS</label>
                    <input type="number" class="form-control" name="ninos" value="0" min="0" max="10" required>
                </div>
                <div class="row mt-4 justify-content-center">
                    <div class="col-md-4 text-center">
                        <button type="submit" class="btn btn-warning btn-lg w-100 fw-bold shadow">
                            <i class="bi bi-search"></i> BUSCAR DISPONIBILIDAD
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-4 mb-4">
                    <div class="p-3">
                        <i class="fas fa-shield-alt fa-3x text-success mb-3"></i>
                        <h3 class="fw-bold">SEGURIDAD:</h3>
                        <p>Nuestras instalaciones cuentan con sistemas de vigilancia 24/7, protocolos de higiene estrictos y personal capacitado para su tranquilidad.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="p-3">
                        <i class="fas fa-bed fa-3x text-primary mb-3"></i>
                        <h3 class="fw-bold">COMODIDAD:</h3>
                        <p>Habitaciones equipadas con camas ergonómicas, aire acondicionado, Wi-Fi de alta velocidad, TV por cable y servicio a la habitación.</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="p-3">
                        <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                        <h3 class="fw-bold">PUNTUALIDAD:</h3>
                        <p>Garantizamos que su habitación esté lista a la hora de su check-in. Valoramos su tiempo tanto como su preferencia.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container-fluid bg-dark text-white py-4">
        <div class="container text-center">
            <h4 class="mb-0">"La excelencia en el servicio es nuestra razón de ser, disfrute una estancia inolvidable"</h4>
        </div>
    </div>

    <section class="py-5">
        <div class="container">
            <h2 class="text-center fw-bold mb-2">Nuestros Servicios Destacados</h2>
            <p class="text-center text-muted mb-5">Haz clic sobre cualquier servicio para solicitar información directa y realizar tu reserva</p>
            
            <div class="row g-4">
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm cursor-pointer" data-bs-toggle="modal" data-bs-target="#modalPiscina" style="cursor: pointer;">
                        <img src="assets/img/PISCINA.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Piscina">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-water text-primary me-2"></i>Piscina</h3>
                            <p class="card-text text-muted small">Refrescante piscina para disfrutar del excelente clima de Quillabamba.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCochera" style="cursor: pointer;">
                        <img src="assets/img/COCHERA.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Cochera">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-p-circle text-primary me-2"></i>Cochera Privada</h3>
                            <p class="card-text text-muted small">Estacionamiento privado, seguro y vigilado las 24 horas para tu vehículo.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalJuegos" style="cursor: pointer;">
                        <img src="assets/img/juegos.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Sala de Juegos">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-controller text-primary me-2"></i>Sala de Juegos</h3>
                            <p class="card-text text-muted small">Entretenimiento garantizado con billar, juegos de mesa y diversión familiar.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalBalcon" style="cursor: pointer;">
                        <img src="assets/img/BALCON.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Habitación con Balcón">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-building text-primary me-2"></i>Habitación con Balcón</h3>
                            <p class="card-text text-muted small">Disfruta de las mejores e imponentes vistas panorámicas de la ciudad.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalDucha" style="cursor: pointer;">
                        <img src="assets/img/BAÑO.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Ducha Caliente">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-moisture text-primary me-2"></i>Ducha Caliente</h3>
                            <p class="card-text text-muted small">Agua caliente las 24 horas con excelente presión para tu total confort.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTv" style="cursor: pointer;">
                        <img src="assets/img/TV.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="TV Cable">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-tv text-primary me-2"></i>TV por Cable</h3>
                            <p class="card-text text-muted small">Televisores LED con una gran variedad de canales nacionales e internacionales.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalWifi" style="cursor: pointer;">
                        <img src="assets/img/WIFI.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Wi-Fi">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-wifi text-primary me-2"></i>Wi-Fi de Alta Velocidad</h3>
                            <p class="card-text text-muted small">Conexión a internet inalámbrica y estable en todas nuestras instalaciones.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalJacuzzi" style="cursor: pointer;">
                        <img src="assets/img/JACUZZI.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Jacuzzi">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-hot-tub text-primary me-2"></i>Servicio de Jacuzzi</h3>
                            <p class="card-text text-muted small">Relajación absoluta en nuestras suites exclusivas con hidromasaje.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalEventos" style="cursor: pointer;">
                        <img src="assets/img/EVENTOS.jpg" class="card-img-top object-fit-cover" style="height: 220px;" alt="Eventos">
                        <div class="card-body text-center">
                            <h3 class="h5 fw-bold text-dark"><i class="bi bi-calendar-event text-primary me-2"></i>Organización de Eventos</h3>
                            <p class="card-text text-muted small">Espacios ideales y asesoría para tus reuniones corporativas o sociales.</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <div class="modal fade" id="modalPiscina" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-water text-warning me-2"></i>Información: Piscina</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20el%20servicio%20de%20Piscina%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCochera" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-p-circle text-warning me-2"></i>Información: Cochera</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20el%20servicio%20de%20Cochera%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalJuegos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-controller text-warning me-2"></i>Información: Sala de Juegos</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20el%20servicio%20de%20Sala%20de%20Juegos%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalBalcon" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-building text-warning me-2"></i>Información: Habitación con Balcón</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20las%20Habitaciones%20con%20Balc%C3%B3n%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDucha" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-moisture text-warning me-2"></i>Información: Ducha Caliente</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20el%20servicio%20de%20Ducha%20Caliente%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTv" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-tv text-warning me-2"></i>Información: TV por Cable</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20el%20servicio%20de%20TV%20Cable%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalWifi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-wifi text-warning me-2"></i>Información: Wi-Fi</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20el%20servicio%20de%20Wi-Fi%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalJacuzzi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-hot-tub text-warning me-2"></i>Información: Jacuzzi</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20el%20servicio%20de%20Jacuzzi%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEventos" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white text-center d-block position-relative">
                    <h5 class="modal-title fw-bold m-0"><i class="bi bi-calendar-event text-warning me-2"></i>Información: Eventos</h5>
                    <button type="button" class="btn-close btn-close-white position-absolute end-0 top-50 translate-middle-y me-3" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted mb-4">¿Cómo deseas contactarte con nuestro recepcionista para consultar sobre este servicio?</p>
                    <div class="d-grid gap-3 col-10 mx-auto">
                        <a href="https://wa.me/51915112294?text=Hola,%20deseo%20informaci%C3%B3n%20sobre%20la%20Organizaci%C3%B3n%20de%20Eventos%20en%20Hotel%20Bananos." target="_blank" class="btn btn-success btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fab fa-whatsapp me-2"></i> Contactar por WhatsApp
                        </a>
                        <a href="tel:+51 984 886 623" class="btn btn-primary btn-lg fw-bold px-4 py-2 shadow-sm">
                            <i class="fas fa-phone-alt me-2"></i> Llamar Directamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <section class="py-5 bg-primary text-white">
        <div class="container text-center">
            <h2 class="fw-bold mb-3"><i class="fas fa-quote-left me-2"></i> HOTEL BANANOS <i class="fas fa-quote-right ms-2"></i></h2>
            <p class="lead">Somos una empresa familiar identificada con el desarrollo de nuestra región. Ofrecemos un servicio formal, seguro y confiable para satisfacer las necesidades de nuestros huéspedes en cada visita.</p>
        </div>
    </section>

    <div class="bg-warning py-5">
        <div class="container">
            <div class="row align-items-center text-center text-md-start">
                <div class="col-md-8">
                    <h2 class="fw-bold mb-0">¿Tiene alguna duda sobre su reserva?</h2>
                </div>
                <div class="col-md-4 text-center mt-3 mt-md-0">
                    <a href="https://wa.link/28bzib" class="btn btn-dark btn-lg px-4 shadow" target="_blank">
                        <i class="fab fa-whatsapp me-2"></i> Contáctanos: +51 997 040 003
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>