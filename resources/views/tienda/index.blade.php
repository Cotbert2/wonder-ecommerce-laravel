<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a17">
    <title>Nexo — Tienda de tecnología</title>
    <link rel="stylesheet" href="{{ asset('tienda.css') }}">
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>

    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="#" aria-label="Nexo, inicio">
                <span class="brand-mark" aria-hidden="true">n<span>↗</span></span>
                nexo<span class="brand-dot">.</span>
            </a>
            <nav class="navigation" aria-label="Navegación principal">
                <a href="#catalogo">Catálogo</a>
                <a href="#registro">Registrar producto</a>
                <a href="#compras">Compras</a>
            </nav>
            <span class="header-caption">TECNOLOGÍA QUE CONECTA</span>
        </div>
    </header>

    <main id="contenido" class="page-shell">
        <section class="hero" aria-labelledby="hero-title">
            <div class="hero-copy">
                <p class="eyebrow"><span></span> TU PRÓXIMA CONEXIÓN</p>
                <h1 id="hero-title">Un nuevo nivel.<br><span>La misma pasión.</span></h1>
                <p class="hero-description">Encuentra tu próximo equipo, descubre nuevas posibilidades y conecta con la tecnología que va contigo.</p>
                <a class="button button-lime" href="#catalogo">Explorar productos <span aria-hidden="true">↗</span></a>
                <div class="hero-footnote"><span aria-hidden="true">✦</span> Equipos tecnológicos. Posibilidades infinitas.</div>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="orbit orbit-one"></div>
                <div class="orbit orbit-two"></div>
                <span class="art-label">DISEÑADO PARA TU DÍA A DÍA</span>
                <div class="device">
                    <div class="device-screen"><span class="screen-word">hello<span>.</span></span><span class="screen-caption">THE NEXT CONNECTION</span></div>
                    <div class="device-base"></div>
                </div>
                <div class="floating-chip"><span>↗</span> El futuro empieza aquí</div>
                <span class="art-coordinate">NEXO / TECH COLLECTION</span>
            </div>
        </section>

        @if (session('error'))
            <div class="notice notice-error" role="alert"><strong>No se pudo completar la operación.</strong> {{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                <strong>Revisa los datos del formulario.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p id="aviso" class="notice notice-live" role="status" aria-live="polite"></p>

        <div class="store-layout">
            <section id="catalogo" class="catalog" aria-labelledby="catalog-title">
                <div class="section-heading">
                    <div><p class="eyebrow section-eyebrow">ENCUENTRA TU FAVORITO</p><h2 id="catalog-title">Productos disponibles<span class="heading-dot">.</span></h2></div>
                    <span class="section-symbol" aria-hidden="true">↙</span>
                </div>
                <div class="product-grid">
                    @forelse ($productos as $producto)
                        <article class="product-card">
                            <div class="product-visual" aria-hidden="true">
                                <span class="product-category">NEXO / TECH</span>
                                <svg viewBox="0 0 160 120" fill="none"><rect x="25" y="15" width="110" height="73" rx="7" fill="currentColor" fill-opacity=".08" stroke="currentColor" stroke-width="2"/><rect x="32" y="22" width="96" height="59" rx="3" stroke="currentColor" stroke-opacity=".25"/><path d="M65 101h30M80 89v12" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="m71 42-10 10 10 10m18-20 10 10-10 10m-6-25-6 30" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span class="visual-plus">+</span>
                            </div>
                            <div class="product-content">
                                <div class="product-heading"><h3>{{ $producto->nombre }}</h3><span class="product-price">${{ $producto->precio }}</span></div>
                                <p class="product-description">{{ $producto->descripcion }}</p>
                                <p class="stock-label">Stock: <span id="stock-{{ $producto->id }}">{{ $producto->stock }}</span> unidades</p>
                                <form method="POST" action="/productos/{{ $producto->id }}/comprar" class="purchase-form">
                                    @csrf
                                    <div class="purchase-fields">
                                        <label for="comprador-{{ $producto->id }}">Tu nombre<input id="comprador-{{ $producto->id }}" name="comprador" placeholder="Nombre del comprador" maxlength="255" required></label>
                                        <label for="cantidad-{{ $producto->id }}">Cantidad<input id="cantidad-{{ $producto->id }}" type="number" name="cantidad" placeholder="1" min="1" max="2147483647" step="1" required></label>
                                        <label for="direccion-{{ $producto->id }}" class="address-field">Dirección<input id="direccion-{{ $producto->id }}" name="direccion" placeholder="Dirección de envío" maxlength="255" required></label>
                                    </div>
                                    <button class="button button-dark" type="submit">Comprar <span aria-hidden="true">↗</span></button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state"><span class="empty-icon" aria-hidden="true">＋</span><h3>Todo empieza con un producto</h3><p>Registra el primer equipo para darle vida al catálogo.</p><a href="#registro">Registrar un producto <span aria-hidden="true">↗</span></a></div>
                    @endforelse
                </div>
            </section>

            <aside id="registro" class="registration-panel" aria-labelledby="registration-title">
                <div class="panel-icon" aria-hidden="true">＋</div>
                <p class="eyebrow section-eyebrow">HAZ CRECER EL CATÁLOGO</p>
                <h2 id="registration-title">Una nueva<br>posibilidad.</h2>
                <p class="panel-description">Añade un equipo y pon la próxima conexión al alcance de todos.</p>
                <form method="POST" action="/productos/crear" class="registration-form">
                    @csrf
                    <label for="nombre">Nombre del producto<input id="nombre" name="nombre" placeholder="Ej. Laptop ultraligera" maxlength="255" required></label>
                    <label for="descripcion">Descripción<input id="descripcion" name="descripcion" placeholder="¿Qué lo hace especial?" required></label>
                    <div class="form-row">
                        <label for="precio">Precio ($)<input id="precio" type="number" step="0.01" name="precio" placeholder="0.00" min="0.01" max="999999.99" required></label>
                        <label for="stock">Stock inicial<input id="stock" type="number" name="stock" placeholder="0" min="0" max="2147483647" step="1" required></label>
                    </div>
                    <button class="button button-dark" type="submit">Registrar producto <span aria-hidden="true">＋</span></button>
                </form>
                <p class="panel-footnote">Un nuevo equipo. Una nueva oportunidad.</p>
            </aside>
        </div>

        <section id="compras" class="purchases-section" aria-labelledby="purchases-title">
            <div class="section-heading"><div><p class="eyebrow section-eyebrow">CADA CONEXIÓN CUENTA</p><h2 id="purchases-title">Compras realizadas<span class="heading-dot">.</span></h2></div><span class="history-label">HISTORIAL DE COMPRAS</span></div>
            <div class="table-container" role="region" aria-label="Historial de compras" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Producto</th><th scope="col">Comprador</th><th scope="col">Cantidad</th><th scope="col">Dirección</th><th scope="col">Precio unitario</th><th scope="col">Total</th></tr></thead>
                    <tbody>
                        @forelse ($compras as $compra)
                            <tr><td class="table-product">{{ $compra->nombre_producto }}</td><td>{{ $compra->comprador }}</td><td>{{ $compra->cantidad }}</td><td>{{ $compra->direccion ?? 'Sin dirección registrada' }}</td><td>${{ $compra->precio_unitario }}</td><td class="table-total">${{ $compra->total }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="table-empty"><span aria-hidden="true">↗</span><strong>Tu próxima conexión está por llegar</strong><p>Las compras realizadas aparecerán aquí.</p></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="site-footer"><a class="footer-brand" href="#">nexo.</a><p>Tecnología que conecta contigo.</p><a href="#contenido">Volver arriba <span aria-hidden="true">↑</span></a></footer>
    </main>

<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.19.0/dist/echo.iife.js"></script>
<script>
    const echo = new Echo({
        broadcaster: 'reverb',
        key: '{{ config('broadcasting.connections.reverb.key') }}',
        wsHost: window.location.hostname,
        wsPort: 8080,
        forceTLS: false,
        enabledTransports: ['ws'],
    });

    echo.channel('tienda').listen('CompraRealizada', (evento) => {
        const stock = document.getElementById('stock-' + evento.productoId);

        if (stock) {
            stock.textContent = evento.stock;
        }

        document.getElementById('aviso').textContent =
            'Se ha realizado una compra';
    });

    echo.channel('tienda').listen('ProductoCreado', (evento) => {
        document.getElementById('aviso').textContent =
            'Nuevo producto registrado: ' + evento.nombre;
    });
</script>
</body>
</html>
