@extends('layouts.app')

@section('content')
<div class="legal-page-section py-5" style="background-color: var(--color-bg-cream);">
    <div class="container">
        
        <div class="row mb-5 text-center">
            <div class="col-12">
                <span class="badge mb-3" style="background: var(--color-primary); color: #fff; font-size: 0.85rem; padding: 8px 16px; border-radius: 20px;">Políticas Legales</span>
                <h1 class="display-5 fw-bold" style="color: var(--color-text-main);">Términos y Condiciones</h1>
                <p class="text-muted">Última actualización: {{ date('d/m/Y') }}</p>
            </div>
        </div>

        <div class="row g-5 justify-content-center">
            
            <div class="col-lg-3 d-none d-lg-block">
                <div class="position-sticky" style="top: 100px;">
                    <ul class="nav flex-column legal-nav">
                        <li class="nav-item"><a class="nav-link active" href="#introduccion">1. Introducción</a></li>
                        <li class="nav-item"><a class="nav-link" href="#empresa">2. Información de la Empresa</a></li>
                        <li class="nav-item"><a class="nav-link" href="#compras">3. Compras y Pagos</a></li>
                        <li class="nav-item"><a class="nav-link" href="#envios">4. Envíos y Recojos</a></li>
                        <li class="nav-item"><a class="nav-link" href="#devoluciones">5. Cambios y Devoluciones</a></li>
                        <li class="nav-item"><a class="nav-link" href="#privacidad">6. Privacidad y Datos</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white legal-content">
                    
                    <section id="introduccion" class="mb-5">
                        <h3 class="fw-semibold mb-3 fs-4 text-dark">1. Introducción</h3>
                        <p>Bienvenido a la plataforma de comercio electrónico de Herrera. Los presentes Términos y Condiciones regulan el uso de nuestro sitio web y la adquisición de nuestros productos (café de especialidad, cacao, bebidas y derivados). Al navegar y comprar en nuestra plataforma, el usuario acepta de manera expresa, informada y sin reservas las condiciones aquí descritas.</p>
                    </section>

                    <section id="empresa" class="mb-5">
                        <h3 class="fw-semibold mb-3 fs-4 text-dark">2. Información de la Empresa</h3>
                        <p>Esta página web es operada por <strong>Herrera Coffee & Cacao SAC</strong>. Todo el contenido, productos y comercialización están sujetos a las leyes de la República del Perú, en especial al Código de Protección y Defensa del Consumidor (Ley N° 29571).</p>
                    </section>

                    <section id="compras" class="mb-5">
                        <h3 class="fw-semibold mb-3 fs-4 text-dark">3. Proceso de Compra y Pagos</h3>
                        <p>Nuestra plataforma permite la generación de pedidos en línea con confirmación manual. El proceso es el siguiente:</p>
                        <ul>
                            <li>Los precios están expresados en Soles (S/) e incluyen el IGV correspondiente.</li>
                            <li>Aceptamos pagos a través de <strong>Yape, Plin y Transferencia Bancaria (BBVA)</strong>.</li>
                            <li><strong>Validación:</strong> Una vez generado el pedido en la web, el cliente será redirigido a WhatsApp para enviar el comprobante (voucher) de pago. El pedido no se considerará confirmado ni se procesará el envío hasta que nuestro equipo valide la recepción de los fondos.</li>
                            <li>Nos reservamos el derecho de cancelar pedidos si no se recibe el comprobante en un plazo máximo de 24 horas.</li>
                        </ul>
                    </section>

                    <section id="envios" class="mb-5">
                        <h3 class="fw-semibold mb-3 fs-4 text-dark">4. Políticas de Envío y Recojo en Local</h3>
                        <p>Nos esforzamos por llevar la mejor calidad desde Chanchamayo hasta tu hogar. Ofrecemos dos modalidades:</p>
                        <h5 class="fw-semibold mt-4 fs-6">4.1. Envío a Domicilio</h5>
                        <ul>
                            <li><strong>Lima Metropolitana:</strong> Tiempo estimado de entrega de 48 a 72 horas hábiles. La tarifa varía según el distrito (S/ 10.00 a S/ 18.00 aprox).</li>
                            <li><strong>Provincias:</strong> Envíos a través de Olva Courier o Shalom con un tiempo de tránsito de 3 a 5 días hábiles. Costo referencial de S/ 25.00.</li>
                            <li>Es responsabilidad del cliente brindar una dirección exacta y referencias claras. Si la entrega falla por datos erróneos o ausencia del cliente, se programará un nuevo envío con un costo adicional.</li>
                        </ul>
                        <h5 class="fw-semibold mt-4 fs-6">4.2. Recojo en Tienda (Gratis)</h5>
                        <p>Los clientes pueden seleccionar la opción de retiro sin costo en nuestras sedes habilitadas (Sede Miraflores, Surco, San Miguel, Los Olivos y Chanchamayo). El pedido estará listo para recojo previa coordinación por WhatsApp tras la validación del pago.</p>
                    </section>

                    <section id="devoluciones" class="mb-5">
                        <h3 class="fw-semibold mb-3 fs-4 text-dark">5. Cambios y Devoluciones</h3>
                        <p>Por la naturaleza perecible de nuestros productos (café tostado, derivados de cacao y bebidas probióticas), <strong>no se aceptan devoluciones por cambio de opinión</strong> para garantizar la inocuidad alimentaria.</p>
                        <p>Solo procederá el cambio o reembolso en los siguientes casos excepcionales, dentro de las 48 horas de recibido el producto:</p>
                        <ul>
                            <li>Empaque severamente dañado durante el transporte.</li>
                            <li>Producto incorrecto (no corresponde al pedido original).</li>
                            <li>Defectos evidentes de calidad en la producción.</li>
                        </ul>
                        <p>Para iniciar un reclamo, el cliente debe comunicarse a nuestro canal de WhatsApp enviando fotografías que evidencien el inconveniente.</p>
                    </section>

                    <section id="privacidad" class="mb-0">
                        <h3 class="fw-semibold mb-3 fs-4 text-dark">6. Privacidad y Datos Personales</h3>
                        <p>En cumplimiento de la Ley N° 29733 (Ley de Protección de Datos Personales), garantizamos la confidencialidad de los datos proporcionados por nuestros clientes en el proceso de checkout. Al aceptar estos términos, el cliente autoriza el uso de sus datos (Nombres, Correo, Celular, Dirección) exclusivamente para fines de logística, facturación y contacto relacionado con su pedido.</p>
                    </section>

                </div>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const links = document.querySelectorAll('.legal-nav .nav-link');
        // Seleccionamos todas las secciones que tienen un ID dentro del contenido
        const sections = document.querySelectorAll('.legal-content section'); 

        // 1. Comportamiento al hacer CLIC
        links.forEach(link => {
            link.addEventListener('click', function (e) {
                // Quitamos el active de todos
                links.forEach(l => l.classList.remove('active'));
                // Se lo ponemos al que acabas de hacer clic
                this.classList.add('active');
            });
        });

        // 2. Comportamiento PRO: Cambiar el active al hacer SCROLL
        window.addEventListener('scroll', () => {
            let current = '';

            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                // Si el usuario bajó lo suficiente para ver la sección (restamos 150px por la altura del menú superior)
                if (window.scrollY >= (sectionTop - 150)) {
                    current = section.getAttribute('id');
                }
            });

            // Actualizamos el menú lateral basado en la sección actual
            links.forEach(link => {
                link.classList.remove('active');
                if (current && link.getAttribute('href').includes(current)) {
                    link.classList.add('active');
                }
            });
        });
    });
</script>
@endsection