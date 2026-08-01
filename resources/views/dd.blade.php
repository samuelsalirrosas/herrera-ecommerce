<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="author" content="Untree.co">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">

    <meta name="description" content="" />
    <meta name="keywords" content="bootstrap, bootstrap4" />

    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/tiny-slider.css') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    <title>Mi Tienda Oficial</title>
</head>

<body>

    <nav class="custom-navbar navbar navbar navbar-expand-md navbar-dark bg-dark" arial-label="Furni navigation bar">

        <div class="container">
            <a class="navbar-brand" href="/">Herrera<span>.</span></a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarsFurni" aria-controls="navbarsFurni" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarsFurni">
                <ul class="custom-navbar-nav navbar-nav ms-auto mb-2 mb-md-0">
                    <li class="nav-item active">
                        <a class="nav-link" href="/">Inicio</a>
                    </li>
                    <li><a class="nav-link" href="#">Tienda</a></li>
                    <li><a class="nav-link" href="#">Nosotros</a></li>
                    <li><a class="nav-link" href="#">Contacto</a></li>
                    <li><a class="nav-link text-warning" href="/admin">Panel Admin</a></li>
                </ul>

                <ul class="custom-navbar-cta navbar-nav mb-2 mb-md-0 ms-5">
                    <li><a class="nav-link" href="#"><img src="{{ asset('images/user.svg') }}"></a></li>
                    <li><a class="nav-link" href="#"><img src="{{ asset('images/cart.svg') }}"></a></li>
                </ul>
            </div>
        </div>

    </nav>
    <div id="heroCarousel" class="carousel slide hero position-relative overflow-hidden" data-bs-ride="carousel" data-bs-pause="false">

        <div class="carousel-indicators custom-progress-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1">
                <span class="progress-fill"></span>
            </button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2">
                <span class="progress-fill"></span>
            </button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3">
                <span class="progress-fill"></span>
            </button>
        </div>

        <div class="carousel-inner h-100">

            <div class="carousel-item active h-100">
                <div class="bg-zoom-effect" style="background-image: url('{{ asset('images/fondo_cafe.jpg') }}');"></div>
                <div class="hero-overlay"></div>

                <div class="container position-relative h-100 d-flex align-items-center" style="z-index: 2;">
                    <div class="row w-100 justify-content-between align-items-center mt-5">
                        <div class="col-lg-5">
                            <div class="intro-excerpt">
                                <h1>Descubre <span class="d-block text-warning">KEMARI</span></h1>
                                <p class="mb-4">Bebida probiótica 100% natural, sin aditivos. Disfruta sus notas de Café, Camú Camú y Yuca.</p>
                                <p>
                                    <a href="#" class="btn btn-secondary me-2">Comprar (S/ 8.00)</a>
                                    <a href="#productos" class="btn btn-white-outline">Ver Catálogo</a>
                                </p>
                            </div>
                        </div>
                        <div class="col-lg-7 text-center">
                            <img src="{{ asset('images/cascafe-lata-202509.png') }}" class="img-fluid hero-product-img">
                        </div>
                    </div>
                </div>
            </div>

            <div class="carousel-item h-100">
                <div class="bg-zoom-effect" style="background-image: url('{{ asset('images/fondo_cacao.jpg') }}');"></div>
                <div class="hero-overlay"></div>

                <div class="container position-relative h-100 d-flex align-items-center" style="z-index: 2;">
                    <div class="row w-100 justify-content-between align-items-center mt-5">
                        <div class="col-lg-5">
                            <div class="intro-excerpt">
                                <h1>Café Herrera <span class="d-block text-warning">100% Orgánico</span></h1>
                                <p class="mb-4">De Junín para el mundo. Variedad Catuai Rojo con un tueste medio y notas florales, caramelo y frambuesas.</p>
                                <p>
                                    <a href="#" class="btn btn-secondary me-2">Llevar (S/ 30.00)</a>
                                </p>
                            </div>
                        </div>
                        <div class="col-lg-7 text-center">
                            <img src="{{ asset('images/cafe-bolsa.png') }}" class="img-fluid hero-product-img">
                        </div>
                    </div>
                </div>
            </div>

            <div class="carousel-item h-100">
                <div class="bg-zoom-effect" style="background-image: url('{{ asset('images/miel_abeja.jpg') }}');"></div>
                <div class="hero-overlay"></div>

                <div class="container position-relative h-100 d-flex align-items-center" style="z-index: 2;">
                    <div class="row w-100 justify-content-between align-items-center mt-5">
                        <div class="col-lg-5">
                            <div class="intro-excerpt">
                                <h1>Miel de Abeja <span class="d-block text-warning">Multifloral</span></h1>
                                <p class="mb-4">Oro líquido 100% orgánico extraído a 1000 msnm mediante procesos naturales.</p>
                                <p>
                                    <a href="#" class="btn btn-secondary me-2">Comprar 250gr (S/ 25.00)</a>
                                </p>
                            </div>
                        </div>
                        <div class="col-lg-7 text-center">
                            <img src="{{ asset('images/miel-frasco.png') }}" class="img-fluid hero-product-img">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <button class="carousel-control-prev custom-control" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="control-circle">
                <i class="fas fa-chevron-left"></i> </span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next custom-control" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="control-circle">
                <i class="fas fa-chevron-right"></i>
            </span>
            <span class="visually-hidden">Siguiente</span>
        </button>
    </div>
    <div class="product-section">
        <div class="container">
            <div class="row">

                <div class="col-md-12 col-lg-3 mb-5 mb-lg-0">
                    <h2 class="mb-4 section-title">Cultivado con pasión, directo a tu mesa.</h2>
                    <p class="mb-4">Explora nuestra selección de productos 100% orgánicos: desde el mejor Café Herrera tostado en grano y Cacao puro, hasta miel de abeja multifloral. Todo cosechado en armonía con la naturaleza a más de 1000 msnm.</p>
                    <p><a href="#" class="btn">Ver todo el catálogo</a></p>
                </div>
                @forelse($products as $product)
                <div class="col-12 col-md-4 col-lg-3 mb-5">
                    <a class="product-item" href="#">
                        @if($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}" class="img-fluid product-thumbnail" style="height: 250px; object-fit: cover; width: 100%; border-radius: 8px;">
                        @else
                        <img src="{{ asset('images/producto-cafe.png') }}" class="img-fluid product-thumbnail" style="height: 250px; object-fit: cover; width: 100%;">
                        @endif

                        <h3 class="product-title mt-3">{{ $product->name }}</h3>
                        <strong class="product-price">S/ {{ number_format($product->price, 2) }}</strong>

                        <span class="icon-cross">
                            <img src="{{ asset('images/cross.svg') }}" class="img-fluid">
                        </span>
                    </a>
                </div>
                @empty
                <div class="col-12 col-md-9 text-center">
                    <p class="text-muted">Aún no hay productos disponibles en la tienda.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="why-choose-section">
        <div class="container">
            <div class="row justify-content-between">
                <div class="col-lg-6">
                    <h2 class="section-title">Nuestra Promesa Natural</h2>
                    <p>Trabajamos de la mano con productores locales para llevarte sabores auténticos de la región de Junín, cuidando tu salud y el medio ambiente.</p>

                    <div class="row my-5">
                        <div class="col-6 col-md-6">
                            <div class="feature">
                                <div class="icon">
                                    <img src="{{ asset('images/truck.svg') }}" alt="Image" class="imf-fluid">
                                </div>
                                <h3>100% Orgánico</h3>
                                <p>Nuestros granos de café y miel de abeja son procesados de forma natural, sin pesticidas ni aditivos.</p>
                            </div>
                        </div>

                        <div class="col-6 col-md-6">
                            <div class="feature">
                                <div class="icon">
                                    <img src="{{ asset('images/bag.svg') }}" alt="Image" class="imf-fluid">
                                </div>
                                <h3>Directo del Productor</h3>
                                <p>Apoyamos el comercio justo. De las fincas en Junín a más de 1000 msnm, directo a tu hogar.</p>
                            </div>
                        </div>

                        <div class="col-6 col-md-6">
                            <div class="feature">
                                <div class="icon">
                                    <img src="{{ asset('images/support.svg') }}" alt="Image" class="imf-fluid">
                                </div>
                                <h3>Calidad Artesanal</h3>
                                <p>Cuidamos cada detalle, desde el tueste medio de nuestro café criollo hasta el porcentaje ideal en nuestro bitter al 70%.</p>
                            </div>
                        </div>

                        <div class="col-6 col-md-6">
                            <div class="feature">
                                <div class="icon">
                                    <img src="{{ asset('images/return.svg') }}" alt="Image" class="imf-fluid">
                                </div>
                                <h3>Salud y Bienestar</h3>
                                <p>Bebidas probióticas y cacaos puros que aportan antioxidantes y energía natural para tu día a día.</p>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="img-wrap">
                        <img src="{{ asset('images/why-choose-us-img.jpg') }}" alt="Image" class="img-fluid">
                    </div>
                </div>

            </div>
        </div>
    </div>
    <footer class="footer-section">
        <div class="container relative">

            <div class="sofa-img">
                <img src="{{ asset('images/sofa.png') }}" alt="Image" class="img-fluid">
            </div>

            <div class="row g-5 mb-5 mt-5">
                <div class="col-lg-4">
                    <div class="mb-4 footer-logo-wrap"><a href="#" class="footer-logo">Herrera<span>.</span></a></div>
                    <p class="mb-4">La mejor calidad en productos para tu hogar.</p>

                    <ul class="list-unstyled custom-social">
                        <li><a href="#"><span class="fa fa-brands fa-facebook-f"></span></a></li>
                        <li><a href="#"><span class="fa fa-brands fa-twitter"></span></a></li>
                        <li><a href="#"><span class="fa fa-brands fa-instagram"></span></a></li>
                        <li><a href="#"><span class="fa fa-brands fa-linkedin"></span></a></li>
                    </ul>
                </div>

                <div class="col-lg-8">
                    <div class="row links-wrap">
                        <div class="col-6 col-sm-6 col-md-3">
                            <ul class="list-unstyled">
                                <li><a href="#">Nosotros</a></li>
                                <li><a href="#">Servicios</a></li>
                                <li><a href="#">Contacto</a></li>
                            </ul>
                        </div>
                        <div class="col-6 col-sm-6 col-md-3">
                            <ul class="list-unstyled">
                                <li><a href="#">Nosotros</a></li>
                                <li><a href="#">Servicios</a></li>
                                <li><a href="#">Contacto</a></li>
                            </ul>
                        </div>
                        <div class="col-6 col-sm-6 col-md-3">
                            <ul class="list-unstyled">
                                <li><a href="#">Nosotros</a></li>
                                <li><a href="#">Servicios</a></li>
                                <li><a href="#">Contacto</a></li>
                            </ul>
                        </div>
                        <div class="col-6 col-sm-6 col-md-3">
                            <ul class="list-unstyled">
                                <li><a href="#">Nosotros</a></li>
                                <li><a href="#">Servicios</a></li>
                                <li><a href="#">Contacto</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>

            <div class="border-top copyright">
                <div class="row pt-4">
                    <div class="col-lg-6">
                        <p class="mb-2 text-center text-lg-start">Copyright ©<script>
                            </script>2026. All Rights Reserved. — Designed with love by <a href="https://depixelaweb.com">De Pixel a Web</a>
                        </p>
                    </div>

                    <div class="col-lg-6 text-center text-lg-end">
                        <ul class="list-unstyled d-inline-flex ms-auto">
                            <li class="me-4"><a href="#">Terms &amp; Conditions</a></li>
                            <li><a href="#">Privacy Policy</a></li>
                        </ul>
                    </div>

                </div>
            </div>

        </div>
    </footer>
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/tiny-slider.js') }}"></script>
    <script src="{{ asset('js/custom.js') }}"></script>
</body>

</html>

Solo debes de convertirlo en con+mponentes pero que mantenga todo