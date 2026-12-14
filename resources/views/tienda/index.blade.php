<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a17">
    <title>Nexo — Tienda de tecnología</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('nexo.svg') }}">
    <link rel="stylesheet" href="{{ asset('tienda.css') }}">
</head>
<body data-reverb-key="{{ config('broadcasting.connections.reverb.key') }}" data-reverb-port="{{ config('broadcasting.connections.reverb.options.port') }}" data-umbral-stock="{{ $umbralStock }}">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <div id="notificaciones-carrito" class="cart-toasts" aria-live="polite" aria-relevant="additions"></div>

    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="#" aria-label="Nexo, inicio">
                <span class="brand-mark" aria-hidden="true">n<span>↗</span></span>
                nexo<span class="brand-dot">.</span>
            </a>
            <nav class="navigation" aria-label="Navegación principal">
                <a href="#/catalogo" aria-current="page">Catálogo</a>
                <a href="#/ventas" data-rol="administrador" hidden>Ventas</a>
                <a href="#/productos" data-rol="administrador" hidden>Registrar producto</a>
                <a href="#/inventario" data-rol="bodeguero administrador" hidden>Inventario</a>
                <a href="#/mis-compras" data-rol="cliente" hidden>Mis compras</a>
            </nav>
            <div class="header-account">
                <a id="enlace-carrito" class="cart-link" href="#/carrito" data-sin-rol="administrador bodeguero">Carrito <span id="carrito-cantidad" class="cart-count">0</span></a>
                <a class="button button-dark button-inline" href="#/ingresar" data-sin-rol="administrador bodeguero cliente">Iniciar sesión <span aria-hidden="true">↗</span></a>
                <div id="sesion-activa" class="session-info" hidden>
                    <p><span id="sesion-nombre"></span><span id="sesion-rol" class="role-badge"></span></p>
                    <button id="cerrar-sesion" class="button button-light button-inline" type="button">Cerrar sesión</button>
                </div>
            </div>
        </div>
    </header>

    <main id="contenido" class="page-shell">
        <p id="aviso" class="notice notice-live" role="status" aria-live="polite"></p>
        <p id="error" class="notice notice-error" role="alert" hidden></p>

        <div class="view" data-vista="catalogo">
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

            <section id="catalogo" class="catalog" aria-labelledby="catalog-title">
                <div class="section-heading">
                    <div><p class="eyebrow section-eyebrow">ENCUENTRA TU FAVORITO</p><h2 id="catalog-title">Productos disponibles<span class="heading-dot">.</span></h2></div>
                    <span class="section-symbol" aria-hidden="true">↙</span>
                </div>
                <label for="buscar-producto" class="catalog-search">Buscar producto<input id="buscar-producto" type="search" placeholder="Nombre o descripción" maxlength="255"></label>
                <p id="catalogo-sin-resultados" class="catalog-empty" hidden>Ningún producto coincide con la búsqueda.</p>
                <div class="product-grid">
                    @forelse ($productos as $producto)
                        <article class="product-card" data-buscar="{{ mb_strtolower($producto->nombre.' '.$producto->descripcion) }}">
                            <a class="product-visual" href="#/producto/{{ $producto->id }}" tabindex="-1" aria-hidden="true">
                                <span class="product-category">NEXO / TECH</span>
                                <svg viewBox="0 0 160 120" fill="none"><rect x="25" y="15" width="110" height="73" rx="7" fill="currentColor" fill-opacity=".08" stroke="currentColor" stroke-width="2"/><rect x="32" y="22" width="96" height="59" rx="3" stroke="currentColor" stroke-opacity=".25"/><path d="M65 101h30M80 89v12" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="m71 42-10 10 10 10m18-20 10 10-10 10m-6-25-6 30" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span class="visual-plus">+</span>
                                @if ($producto->imagenes->isNotEmpty())
                                    <img class="product-photo" src="{{ $producto->imagenes->first()->url }}" alt="" loading="lazy" referrerpolicy="no-referrer">
                                @endif
                            </a>
                            <div class="product-content">
                                <div class="product-heading"><h3><a href="#/producto/{{ $producto->id }}">{{ $producto->nombre }}</a></h3><span class="product-price">${{ $producto->precio }}</span></div>
                                <p class="product-description">{{ $producto->descripcion }}</p>
                                <p class="stock-label">Stock: <span id="stock-{{ $producto->id }}">{{ $producto->stock }}</span> <span data-unidades="{{ $producto->id }}">{{ $producto->stock === 1 ? 'unidad' : 'unidades' }}</span></p>
                                <span class="stock-badge {{ $producto->stock === 0 ? 'stock-badge-critical' : 'stock-badge-warning' }}" data-insignia="{{ $producto->id }}" @if ($producto->stock > $umbralStock) hidden @endif>{{ $producto->stock === 0 ? '✕ Agotado' : '⚠ Pocas unidades' }}</span>
                                <div class="card-actions" data-sin-rol="administrador bodeguero">
                                    <button class="button button-dark" type="button" data-agregar="{{ $producto->id }}" data-nombre="{{ $producto->nombre }}" data-precio="{{ number_format((float) $producto->precio, 2, '.', '') }}" @disabled($producto->stock === 0)>Agregar al carrito <span aria-hidden="true">＋</span></button>
                                </div>
                                <p class="purchase-hint" data-rol="administrador bodeguero" hidden>Las compras están disponibles solo para clientes.</p>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state"><span class="empty-icon" aria-hidden="true">＋</span><h3>Todo empieza con un producto</h3><p>Registra el primer equipo para darle vida al catálogo.</p><a href="#/productos" data-rol="administrador" hidden>Registrar un producto <span aria-hidden="true">↗</span></a></div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="view" data-vista="producto" hidden>
            <a class="back-link" href="#/catalogo"><span aria-hidden="true">←</span> Volver al catálogo</a>
            <article class="product-detail" aria-labelledby="detalle-nombre">
                <div class="slider" aria-roledescription="carrusel" aria-label="Fotos del producto">
                    <div class="slider-frame">
                        <img id="slider-imagen" class="slider-image" alt="" referrerpolicy="no-referrer">
                        <div id="slider-vacio" class="slider-empty" hidden>
                            <svg viewBox="0 0 160 120" fill="none"><rect x="25" y="15" width="110" height="73" rx="7" fill="currentColor" fill-opacity=".08" stroke="currentColor" stroke-width="2"/><rect x="32" y="22" width="96" height="59" rx="3" stroke="currentColor" stroke-opacity=".25"/><path d="M65 101h30M80 89v12" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="m71 42-10 10 10 10m18-20 10 10-10 10m-6-25-6 30" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <p id="slider-vacio-texto">Este producto todavía no tiene fotos.</p>
                        </div>
                        <button id="slider-anterior" class="slider-button slider-previous" type="button" aria-label="Foto anterior">‹</button>
                        <button id="slider-siguiente" class="slider-button slider-next" type="button" aria-label="Foto siguiente">›</button>
                    </div>
                    <p id="slider-posicion" class="slider-position" aria-live="polite"></p>
                    <div id="slider-miniaturas" class="slider-thumbnails"></div>
                </div>
                <div class="product-detail-info">
                    <p class="eyebrow section-eyebrow">NEXO / TECH</p>
                    <h2 id="detalle-nombre"></h2>
                    <p id="detalle-precio" class="detail-price"></p>
                    <p id="detalle-descripcion" class="product-description"></p>
                    <p class="stock-label">Stock: <span id="detalle-stock"></span></p>
                    <form id="detalle-carrito" class="purchase-form detail-cart-form" data-producto="" data-sin-rol="administrador bodeguero">
                        <label for="detalle-cantidad">Cantidad<input id="detalle-cantidad" type="number" name="cantidad" value="1" min="1" max="2147483647" step="1" required></label>
                        <button class="button button-dark" type="submit">Agregar al carrito <span aria-hidden="true">＋</span></button>
                    </form>
                    <p class="purchase-hint" data-rol="administrador bodeguero" hidden>Las compras están disponibles solo para clientes.</p>
                </div>
            </article>
        </div>

        <div class="view" data-vista="carrito" hidden>
            <section id="carrito" class="purchases-section" aria-labelledby="cart-title">
                <div class="section-heading"><div><p class="eyebrow section-eyebrow">TU PEDIDO</p><h2 id="cart-title">Carrito<span class="heading-dot">.</span></h2></div></div>
                <div id="carrito-vacio" class="cart-empty">
                    <p>Tu carrito está vacío.</p>
                    <a class="button button-light button-inline" href="#/catalogo">Ver el catálogo <span aria-hidden="true">↗</span></a>
                </div>
                <div id="carrito-contenido" class="cart-layout" hidden>
                    <ul id="carrito-lineas" class="cart-lines"></ul>
                    <aside class="cart-summary" aria-label="Resumen del pedido">
                        <p class="cart-total"><span>Total</span><strong id="carrito-total">$0.00</strong></p>
                        <form id="form-pedido" class="checkout-form" data-rol="cliente" hidden>
                            <label for="pedido-direccion">Dirección de envío<input id="pedido-direccion" name="direccion" placeholder="Calle, número y ciudad" maxlength="255" autocomplete="street-address" required></label>
                            <button class="button button-dark" type="submit">Confirmar compra <span aria-hidden="true">↗</span></button>
                        </form>
                        <p class="purchase-hint" data-sin-rol="administrador bodeguero cliente"><a href="#/ingresar">Inicia sesión como cliente</a> para confirmar la compra.</p>
                        <p class="cart-note">El precio y el stock se confirman al registrar el pedido.</p>
                    </aside>
                </div>
            </section>
        </div>

        <div class="view view-narrow" data-vista="ingresar" hidden>
            <section id="cuenta" class="account-card" aria-labelledby="account-title">
                <p class="eyebrow section-eyebrow">TU CUENTA</p>
                <h2 id="account-title" class="account-title">Inicia sesión</h2>
                <p class="account-description">Usa el correo y la contraseña de tu cuenta para comprar o administrar la tienda.</p>
                <form id="form-login" class="login-form">
                    <label for="login-email">Correo<input id="login-email" type="email" name="email" placeholder="nombre@ejemplo.com" autocomplete="username" maxlength="255" required></label>
                    <label for="login-password">Contraseña<input id="login-password" type="password" name="password" autocomplete="current-password" required></label>
                    <button class="button button-dark" type="submit">Iniciar sesión <span aria-hidden="true">↗</span></button>
                </form>
            </section>
        </div>

        <div class="view view-narrow" data-vista="productos" hidden>
            <aside id="registro" class="registration-panel" aria-labelledby="registration-title" data-rol="administrador" hidden>
                <div class="panel-icon" aria-hidden="true">＋</div>
                <p class="eyebrow section-eyebrow">HAZ CRECER EL CATÁLOGO</p>
                <h2 id="registration-title">Una nueva<br>posibilidad.</h2>
                <p class="panel-description">Añade un equipo y pon la próxima conexión al alcance de todos.</p>
                <form id="form-producto" class="registration-form">
                    <label for="nombre">Nombre del producto<input id="nombre" name="nombre" placeholder="Ej. Laptop ultraligera" maxlength="255" required></label>
                    <label for="descripcion">Descripción<input id="descripcion" name="descripcion" placeholder="¿Qué lo hace especial?" required></label>
                    <div class="form-row">
                        <label for="precio">Precio ($)<input id="precio" type="number" step="0.01" name="precio" placeholder="0.00" min="0.01" max="999999.99" required></label>
                        <label for="stock">Stock inicial<input id="stock" type="number" name="stock" placeholder="0" min="0" max="2147483647" step="1" required></label>
                    </div>
                    <fieldset class="image-fields">
                        <legend>Fotos del producto <span class="optional">(opcional)</span></legend>
                        <p class="field-help">Pega el enlace de cada foto, empezando por la principal. Máximo {{ \App\Services\ProductoService::MAXIMO_IMAGENES }}.</p>
                        <div id="lista-imagenes" data-maximo="{{ \App\Services\ProductoService::MAXIMO_IMAGENES }}">
                            <div class="image-row">
                                <input type="url" name="imagenes[]" placeholder="https://ejemplo.com/foto.jpg" maxlength="2048" aria-label="Enlace de la foto 1">
                                <button class="button-remove" type="button" aria-label="Quitar la foto 1">Quitar</button>
                            </div>
                        </div>
                        <button id="agregar-imagen" class="button button-light button-inline" type="button">Agregar otra foto <span aria-hidden="true">＋</span></button>
                    </fieldset>
                    <button class="button button-dark" type="submit">Registrar producto <span aria-hidden="true">＋</span></button>
                </form>
                <p class="panel-footnote">Un nuevo equipo. Una nueva oportunidad.</p>
            </aside>
        </div>

        <div class="view" data-vista="ventas" hidden>
            <section id="panel-ventas" class="purchases-section" aria-labelledby="sales-title" data-rol="administrador" hidden>
                <div class="section-heading"><div><p class="eyebrow section-eyebrow">ADMINISTRACIÓN</p><h2 id="sales-title">Resumen de ventas<span class="heading-dot">.</span></h2></div><button id="actualizar-ventas" class="button button-light button-inline" type="button">Actualizar</button></div>
                <div class="kpi-grid">
                    <div class="kpi"><span class="kpi-label">Compras</span><strong id="kpi-compras" class="kpi-value">0</strong></div>
                    <div class="kpi"><span class="kpi-label">Unidades vendidas</span><strong id="kpi-unidades" class="kpi-value">0</strong></div>
                    <div class="kpi"><span class="kpi-label">Ingresos</span><strong id="kpi-ingresos" class="kpi-value">$0.00</strong></div>
                </div>
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <h3>Ventas de los últimos 7 días</h3>
                        <div id="ventas-dias" class="bar-chart"></div>
                        <div id="ventas-ejes" class="bar-axis" aria-hidden="true"></div>
                        <p id="ventas-tooltip" class="chart-tooltip" aria-hidden="true" hidden></p>
                        <details class="chart-table">
                            <summary>Ver como tabla</summary>
                            <table>
                                <thead><tr><th scope="col">Fecha</th><th scope="col">Compras</th><th scope="col">Total</th></tr></thead>
                                <tbody id="ventas-dias-tabla"></tbody>
                            </table>
                        </details>
                    </div>
                    <div class="dashboard-card">
                        <h3>Más vendidos</h3>
                        <ol id="mas-vendidos" class="ranking"></ol>
                    </div>
                    <div class="dashboard-card">
                        <h3>Stock bajo</h3>
                        <ul id="stock-bajo" class="stock-list"></ul>
                    </div>
                </div>
            </section>
        </div>

        <div class="view" data-vista="mis-compras" hidden>
            <section id="mis-compras" class="purchases-section" aria-labelledby="my-purchases-title" data-rol="cliente" hidden>
                <div class="section-heading"><div><p class="eyebrow section-eyebrow">TU HISTORIAL</p><h2 id="my-purchases-title">Mis compras<span class="heading-dot">.</span></h2></div><span class="history-label">EL COMPROBANTE LLEGA A TU CORREO</span></div>
                <div class="history-filters history-filters-compact">
                    <label for="mis-compras-buscar">Buscar<input id="mis-compras-buscar" type="search" placeholder="Nombre del producto" maxlength="255"></label>
                    <label for="mis-compras-orden">Orden<select id="mis-compras-orden">
                        <option value="recientes">Más recientes primero</option>
                        <option value="antiguos">Más antiguos primero</option>
                        <option value="total">Mayor total primero</option>
                    </select></label>
                </div>
                <div class="table-container" role="region" aria-label="Mis compras" tabindex="0">
                    <table>
                        <thead><tr><th scope="col">Pedido</th><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col">Cantidad</th><th scope="col">Precio unitario</th><th scope="col">Total</th><th scope="col">Dirección</th></tr></thead>
                        <tbody id="mis-compras-filas">
                            <tr><td colspan="6" class="table-empty"><strong>Aún no tienes compras</strong><p>Tus compras aparecerán aquí.</p></td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="view" data-vista="inventario" hidden>
            <section id="ajuste" class="account-card" aria-labelledby="adjust-title" data-rol="bodeguero" hidden>
                <p class="eyebrow section-eyebrow">BODEGA</p>
                <h2 id="adjust-title" class="account-title">Ajustar stock</h2>
                <form id="form-ajuste" class="adjust-form">
                    <label for="ajuste-producto">Producto<select id="ajuste-producto" name="producto" required>
                        @foreach ($productos->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE) as $producto)
                            <option value="{{ $producto->id }}">{{ $producto->nombre }}</option>
                        @endforeach
                    </select></label>
                    <label for="ajuste-tipo">Movimiento<select id="ajuste-tipo" name="tipo" required>
                        <option value="reposicion">Reposición</option>
                        <option value="retiro">Retiro</option>
                    </select></label>
                    <label for="ajuste-cantidad">Cantidad<input id="ajuste-cantidad" type="number" name="cantidad" placeholder="0" min="1" max="2147483647" step="1" required></label>
                    <label for="ajuste-motivo">Motivo<input id="ajuste-motivo" name="motivo" placeholder="Motivo del ajuste" maxlength="255" required></label>
                    <button class="button button-dark" type="submit">Guardar ajuste <span aria-hidden="true">↗</span></button>
                </form>
            </section>

            <section id="historial" class="purchases-section" aria-labelledby="history-title" data-rol="bodeguero administrador" hidden>
                <div class="section-heading"><div><p class="eyebrow section-eyebrow">INVENTARIO</p><h2 id="history-title">Historial de stock<span class="heading-dot">.</span></h2></div><span class="history-label">REPOSICIONES, RETIROS Y VENTAS</span></div>
                <form id="form-historial" class="history-filters">
                    <label for="historial-desde">Desde<input id="historial-desde" type="date" name="desde"></label>
                    <label for="historial-hasta">Hasta<input id="historial-hasta" type="date" name="hasta"></label>
                    <label for="historial-producto">Producto<select id="historial-producto" name="producto_id">
                        <option value="">Todos los productos</option>
                        @foreach ($productos->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE) as $producto)
                            <option value="{{ $producto->id }}">{{ $producto->nombre }}</option>
                        @endforeach
                    </select></label>
                    <label for="historial-orden">Orden<select id="historial-orden" name="orden">
                        <option value="recientes">Más recientes primero</option>
                        <option value="antiguos">Más antiguos primero</option>
                    </select></label>
                    <button class="button button-dark" type="submit">Consultar <span aria-hidden="true">↗</span></button>
                    <button id="descargar-csv" class="button button-light" type="button">Descargar CSV</button>
                </form>
                <div class="table-container" role="region" aria-label="Historial de stock" tabindex="0">
                    <table>
                        <thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col">Tipo</th><th scope="col">Cantidad</th><th scope="col">Stock resultante</th><th scope="col">Motivo</th><th scope="col">Responsable</th></tr></thead>
                        <tbody id="historial-filas">
                            <tr><td colspan="7" class="table-empty"><strong>Elige un rango de fechas</strong><p>Los movimientos aparecerán aquí al pulsar Consultar.</p></td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <footer class="site-footer"><a class="footer-brand" href="#">nexo.</a><p>Tecnología que conecta contigo.</p><a href="#contenido">Volver arriba <span aria-hidden="true">↑</span></a></footer>
    </main>

<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.19.0/dist/echo.iife.js"></script>
<script src="{{ asset('tienda.js') }}"></script>
</body>
</html>
