const configuracion = document.body.dataset;
const aviso = document.getElementById('aviso');
const error = document.getElementById('error');
const formLogin = document.getElementById('form-login');
const sesionActiva = document.getElementById('sesion-activa');
const botonCerrarSesion = document.getElementById('cerrar-sesion');
const nombresDeRol = { administrador: 'Administrador', bodeguero: 'Bodeguero', cliente: 'Cliente' };

const sesion = { token: localStorage.getItem('nexo.token'), usuario: null, verificada: false };

// Roles allowed to open each view; "visitante" is anyone without a session.
const accesoPorVista = {
    catalogo: ['visitante', 'cliente', 'bodeguero', 'administrador'],
    ingresar: ['visitante'],
    producto: ['visitante', 'cliente', 'bodeguero', 'administrador'],
    carrito: ['visitante', 'cliente'],
    ventas: ['administrador'],
    productos: ['administrador'],
    inventario: ['bodeguero', 'administrador'],
    'mis-compras': ['cliente'],
};
const vistaPrincipal = { visitante: 'catalogo', cliente: 'catalogo', bodeguero: 'inventario', administrador: 'ventas' };
const vistas = document.querySelectorAll('[data-vista]');

function rolActual() {
    return sesion.usuario?.rol ?? 'visitante';
}

function vistaInicial() {
    return vistaPrincipal[rolActual()];
}

function mostrarVista() {
    // A stored token has no known role until /me answers, and redirecting earlier would lose the requested view.
    if (sesion.token && !sesion.verificada) {
        return;
    }

    const [seccion, parametro] = (location.hash.startsWith('#/') ? location.hash.slice(2) : '').split('/');
    // Only the product view takes a parameter, and it must be a numeric id.
    const valida = accesoPorVista[seccion]?.includes(rolActual()) && (seccion === 'producto') === /^\d+$/.test(parametro ?? '');
    const vista = valida ? seccion : vistaInicial();

    if (!valida) {
        history.replaceState(null, '', '#/' + vista);
    }

    vistas.forEach((elemento) => {
        elemento.hidden = elemento.dataset.vista !== vista;
    });

    document.querySelectorAll('.navigation a, .cart-link').forEach((enlace) => {
        if (enlace.getAttribute('href') === '#/' + vista) {
            enlace.setAttribute('aria-current', 'page');
        } else {
            enlace.removeAttribute('aria-current');
        }
    });

    if (vista === 'producto') {
        cargarProducto(Number(parametro));
    }

    if (vista === 'carrito') {
        ajustarCarritoAlStock();
    }
}

window.addEventListener('hashchange', () => {
    // Plain anchors such as #contenido scroll inside the current view instead of changing it.
    if (location.hash !== '' && !location.hash.startsWith('#/')) {
        return;
    }

    mostrarVista();
    window.scrollTo({ top: 0, behavior: 'instant' });
});

document.querySelectorAll('a[href^="#/"]').forEach((enlace) => {
    enlace.addEventListener('click', () => {
        aviso.textContent = '';
        error.hidden = true;
    });
});

async function api(metodo, ruta, datos) {
    const cabeceras = { Accept: 'application/json' };

    if (datos !== undefined) {
        cabeceras['Content-Type'] = 'application/json';
    }

    if (sesion.token) {
        cabeceras.Authorization = 'Bearer ' + sesion.token;
    }

    let respuesta;

    try {
        respuesta = await fetch('/api' + ruta, {
            method: metodo,
            headers: cabeceras,
            body: datos === undefined ? undefined : JSON.stringify(datos),
        });
    } catch {
        return { estado: 0, cuerpo: {} };
    }

    const cuerpo = await respuesta.json().catch(() => ({}));

    if (respuesta.status === 401 && ruta !== '/login') {
        olvidarSesion();
    }

    return { estado: respuesta.status, cuerpo, referencia: respuesta.headers.get('X-Request-Id') };
}

function mensajeDeError(estado, cuerpo, referencia) {
    if (estado === 422) {
        const errores = Object.values(cuerpo.errors ?? {}).flat();

        return errores[0] ?? cuerpo.message ?? 'Revisa los datos ingresados.';
    }

    if (estado === 401) {
        return 'Tu sesión expiró. Inicia sesión de nuevo.';
    }

    if (estado === 403) {
        return 'Tu rol no permite realizar esta acción.';
    }

    if (estado === 429) {
        return 'Demasiados intentos. Espera un minuto y vuelve a intentarlo.';
    }

    if (estado === 0) {
        return 'No se pudo conectar con el servidor. Revisa tu conexión.';
    }

    // Server failures never reach the user verbatim; the reference points to the full entry in the log.
    return 'Ocurrió un problema inesperado. Intenta de nuevo en unos minutos.' + (referencia ? ' Referencia: ' + referencia.slice(0, 8) + '.' : '');
}

function avisar(texto) {
    error.hidden = true;
    aviso.textContent = texto;
}

function mostrarError(texto) {
    aviso.textContent = '';
    error.textContent = texto;
    error.hidden = false;
}

async function enviar(formulario, accion) {
    const boton = formulario.querySelector('button[type="submit"]');
    boton.disabled = true;

    try {
        await accion();
    } finally {
        boton.disabled = false;
    }
}

function pintarSesion() {
    const usuario = sesion.usuario;

    sesionActiva.hidden = !usuario;

    if (usuario) {
        document.getElementById('sesion-nombre').textContent = usuario.nombre;
        document.getElementById('sesion-rol').textContent = nombresDeRol[usuario.rol] ?? usuario.rol;
    }

    document.querySelectorAll('[data-rol]').forEach((elemento) => {
        elemento.hidden = !usuario || !elemento.dataset.rol.split(' ').includes(usuario.rol);
    });

    if (usuario && ['bodeguero', 'administrador'].includes(usuario.rol)) {
        prepararFiltros();
    }

    if (usuario?.rol === 'administrador') {
        cargarResumen();
    }

    if (usuario?.rol === 'cliente') {
        cargarMisCompras();
    } else {
        misCompras = [];
    }

    document.querySelectorAll('[data-sin-rol]').forEach((elemento) => {
        elemento.hidden = Boolean(usuario) && elemento.dataset.sinRol.split(' ').includes(usuario.rol);
    });

    formPedido.direccion.value = '';
    ajustarCarritoAlStock();
    mostrarVista();
}

// The cart lives only in this browser, one per account, so people sharing a computer never mix their products.
function claveCarrito(usuario = sesion.usuario) {
    return 'nexo.carrito.' + (usuario?.id ?? 'visitante');
}

function leerCarrito(clave = claveCarrito()) {
    try {
        const lineas = JSON.parse(localStorage.getItem(clave) ?? '[]');

        return Array.isArray(lineas) ? lineas : [];
    } catch {
        return [];
    }
}

function guardarCarrito(lineas, clave = claveCarrito()) {
    if (lineas.length === 0) {
        localStorage.removeItem(clave);
    } else {
        localStorage.setItem(clave, JSON.stringify(lineas));
    }

    pintarCarrito();
}

function sumarAlCarrito(lineas, producto, cantidad) {
    const existente = lineas.find((linea) => linea.id === producto.id);

    if (existente) {
        existente.cantidad += cantidad;
    } else {
        lineas.push({ id: producto.id, nombre: producto.nombre, precio: producto.precio, cantidad });
    }

    return lineas;
}

function agregarAlCarrito(producto, cantidad) {
    const lineas = leerCarrito();
    const stock = stockConocido(producto.id);
    const agregadas = lineas.find((linea) => linea.id === producto.id)?.cantidad ?? 0;

    if (!Number.isInteger(cantidad) || cantidad < 1) {
        return;
    }

    if (stock === null || cantidad + agregadas > stock) {
        notificarCarrito(stock === 0
            ? mensajeAgotado(producto.nombre)
            : producto.nombre + ': puedes agregar hasta ' + textoDeStock(Math.max(0, (stock ?? 0) - agregadas)) + ' más.', true);
        return;
    }

    guardarCarrito(sumarAlCarrito(lineas, producto, cantidad));
    notificarCarrito('Agregaste ' + cantidad + ' × ' + producto.nombre + ' al carrito.');
}

// What a visitor collected before signing in moves to the customer's own cart.
function moverCarritoDeVisitante(usuario) {
    const delVisitante = leerCarrito(claveCarrito(null));

    if (usuario.rol !== 'cliente' || delVisitante.length === 0) {
        return false;
    }

    const clave = claveCarrito(usuario);
    localStorage.setItem(clave, JSON.stringify(delVisitante.reduce((lineas, linea) => sumarAlCarrito(lineas, linea, linea.cantidad), leerCarrito(clave))));
    localStorage.removeItem(claveCarrito(null));

    return true;
}

const contadorCarrito = document.getElementById('carrito-cantidad');
const listaCarrito = document.getElementById('carrito-lineas');
const formPedido = document.getElementById('form-pedido');
const toasts = document.getElementById('notificaciones-carrito');
const stockActualizado = new Map();
let confirmandoPedido = false;

function notificarCarrito(mensaje, advertencia = false) {
    const toast = document.createElement('div');
    toast.className = advertencia ? 'cart-toast cart-toast-warning' : 'cart-toast';
    toast.textContent = mensaje;
    toasts.append(toast);
    setTimeout(() => toast.remove(), advertencia ? 8500 : 3500);
}

function mensajeAgotado(nombre) {
    return 'Lo lamentamos, actualmente no tenemos stock de ' + nombre + '.';
}

function ajustarCarritoAlStock() {
    const lineas = leerCarrito();
    let huboCambios = false;
    const ajustadas = lineas.map((linea) => {
        const stock = stockConocido(linea.id);

        if (stock === null) {
            return linea;
        }

        const agotado = stock === 0;
        const cantidad = agotado ? linea.cantidad : Math.min(linea.cantidad, stock);
        if (agotado === Boolean(linea.agotado) && cantidad === linea.cantidad) {
            return linea;
        }

        huboCambios = true;
        if (agotado) {
            notificarCarrito(mensajeAgotado(linea.nombre), true);
        } else if (cantidad !== linea.cantidad) {
            notificarCarrito(linea.nombre + ': quedan ' + textoDeStock(stock) + '. Ajustamos la cantidad en tu carrito.', true);
        }

        return { ...linea, cantidad, agotado };
    });

    if (huboCambios) {
        guardarCarrito(ajustadas);
    } else {
        pintarCarrito();
    }
}

function importe(valor) {
    return '$' + valor.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// The catalog cards hold the live stock, so the cart can warn before the server rejects the order.
function stockConocido(productoId) {
    const elemento = document.getElementById('stock-' + productoId);

    return stockActualizado.get(productoId) ?? (elemento ? Number(elemento.textContent) : null);
}

function cambiarCantidad(productoId, cantidad) {
    const stock = stockConocido(productoId);
    if (stock !== null && cantidad > stock) {
        notificarCarrito('Solo puedes agregar hasta ' + textoDeStock(stock) + ' de este producto.', true);
        pintarCarrito();
        return;
    }

    guardarCarrito(leerCarrito().map((linea) => (linea.id === productoId ? { ...linea, cantidad } : linea)));
}

function lineaDeCarrito(linea) {
    const fila = document.createElement('li');
    fila.className = linea.agotado ? 'cart-line cart-line-unavailable' : 'cart-line';

    const datos = document.createElement('div');
    const nombre = document.createElement(linea.agotado ? 'span' : 'a');
    nombre.className = 'cart-line-name';
    if (!linea.agotado) {
        nombre.href = '#/producto/' + linea.id;
    }
    nombre.textContent = linea.nombre;
    const precio = document.createElement('span');
    precio.className = 'cart-line-meta';
    precio.textContent = importe(Number(linea.precio)) + ' c/u';
    datos.append(nombre, precio);

    const stock = stockConocido(linea.id);

    if (linea.agotado) {
        const advertencia = document.createElement('span');
        advertencia.className = 'cart-line-warning';
        advertencia.textContent = 'Producto sin stock';
        datos.append(advertencia);
    }

    const cantidad = document.createElement('input');
    cantidad.type = 'number';
    cantidad.min = '1';
    if (stock !== null) {
        cantidad.max = stock;
    }
    cantidad.step = '1';
    cantidad.value = linea.cantidad;
    cantidad.setAttribute('aria-label', 'Cantidad de ' + linea.nombre);
    cantidad.addEventListener('change', () => {
        const valor = Math.floor(Number(cantidad.value));
        cambiarCantidad(linea.id, Number.isFinite(valor) && valor >= 1 ? valor : 1);
    });

    const subtotal = document.createElement('strong');
    subtotal.className = 'cart-line-subtotal';
    subtotal.textContent = importe(Number(linea.precio) * linea.cantidad);

    const quitar = document.createElement('button');
    quitar.type = 'button';
    quitar.className = 'button-remove';
    quitar.textContent = 'Quitar';
    quitar.setAttribute('aria-label', 'Quitar ' + linea.nombre + ' del carrito');
    quitar.addEventListener('click', () => {
        guardarCarrito(leerCarrito().filter((otra) => otra.id !== linea.id));
    });

    fila.append(datos);
    if (!linea.agotado) {
        fila.append(cantidad, subtotal);
    }
    fila.append(quitar);

    return fila;
}

function pintarCarrito() {
    const lineas = leerCarrito();
    const disponibles = lineas.filter((linea) => !linea.agotado);
    const unidades = lineas.reduce((suma, linea) => suma + linea.cantidad, 0);

    contadorCarrito.textContent = unidades;
    document.getElementById('enlace-carrito').setAttribute('aria-label', 'Carrito, ' + unidades + (unidades === 1 ? ' unidad' : ' unidades'));
    document.getElementById('carrito-vacio').hidden = lineas.length > 0;
    document.getElementById('carrito-contenido').hidden = lineas.length === 0;
    listaCarrito.replaceChildren(...lineas.map(lineaDeCarrito));
    document.getElementById('carrito-total').textContent = importe(disponibles.reduce((suma, linea) => suma + Number(linea.precio) * linea.cantidad, 0));
    formPedido.querySelector('button[type="submit"]').disabled = confirmandoPedido || disponibles.length === 0;

    if (sesion.usuario && formPedido.direccion.value === '') {
        formPedido.direccion.value = localStorage.getItem('nexo.direccion.' + sesion.usuario.id) ?? '';
    }
}

formPedido.addEventListener('submit', async (evento) => {
    evento.preventDefault();

    const clave = claveCarrito();
    const lineas = leerCarrito().filter((linea) => !linea.agotado);
    if (confirmandoPedido || lineas.length === 0) {
        return;
    }

    await enviar(formPedido, async () => {
        const direccion = formPedido.direccion.value.trim();
        confirmandoPedido = true;
        try {
            const { estado, cuerpo, referencia } = await api('POST', '/pedidos', {
                direccion,
                productos: lineas.map((linea) => ({ id: linea.id, cantidad: linea.cantidad })),
            });

            Object.entries(cuerpo.stock ?? {}).forEach(([productoId, stock]) => actualizarStock(Number(productoId), stock));

            if (estado !== 201) {
                mostrarError(cuerpo.stock ? 'El stock cambió. Revisa tu carrito antes de confirmar.' : mensajeDeError(estado, cuerpo, referencia));
                return;
            }

            const comprados = new Set(lineas.map((linea) => linea.id));
            guardarCarrito(leerCarrito(clave).filter((linea) => !comprados.has(linea.id)), clave);
            if (clave === claveCarrito()) {
                localStorage.setItem('nexo.direccion.' + sesion.usuario.id, direccion);
                cargarMisCompras();
                location.hash = '#/mis-compras';
                avisar('Pedido #' + cuerpo.pedido.id + ' registrado: ' + cuerpo.pedido.lineas.length + (cuerpo.pedido.lineas.length === 1 ? ' producto' : ' productos') + ' por $' + cuerpo.pedido.total + '.');
            }
        } finally {
            confirmandoPedido = false;
        }
    });
    ajustarCarritoAlStock();
});

document.querySelectorAll('[data-agregar]').forEach((boton) => {
    boton.addEventListener('click', () => {
        agregarAlCarrito({ id: Number(boton.dataset.agregar), nombre: boton.dataset.nombre, precio: boton.dataset.precio }, 1);
    });
});

function guardarSesion(token, usuario) {
    moverCarritoDeVisitante(usuario);
    sesion.token = token;
    sesion.usuario = usuario;
    sesion.verificada = true;
    localStorage.setItem('nexo.token', token);
    pintarSesion();
}

function olvidarSesion() {
    sesion.token = null;
    sesion.usuario = null;
    localStorage.removeItem('nexo.token');
    pintarSesion();
}

formLogin.addEventListener('submit', (evento) => {
    evento.preventDefault();

    enviar(formLogin, async () => {
        const { estado, cuerpo, referencia } = await api('POST', '/login', {
            email: formLogin.email.value.trim(),
            password: formLogin.password.value,
        });

        if (estado !== 200) {
            mostrarError(estado === 401 ? cuerpo.message : mensajeDeError(estado, cuerpo, referencia));

            return;
        }

        formLogin.reset();

        // A visitor who was filling a cart signs in to confirm it, so the cart is the next stop.
        if (cuerpo.usuario.rol === 'cliente' && leerCarrito(claveCarrito(null)).length > 0) {
            history.replaceState(null, '', '#/carrito');
        }

        guardarSesion(cuerpo.access_token, cuerpo.usuario);
        avisar('Hola, ' + cuerpo.usuario.nombre + '. Iniciaste sesión como ' + (nombresDeRol[cuerpo.usuario.rol] ?? cuerpo.usuario.rol).toLowerCase() + '.');
    });
});

function textoDeStock(stock) {
    return stock + (stock === 1 ? ' unidad' : ' unidades');
}

function actualizarStock(productoId, stock) {
    stockActualizado.set(productoId, stock);
    if (Number(formDetalle.dataset.producto) === productoId) {
        document.getElementById('detalle-stock').textContent = textoDeStock(stock);
        formDetalle.cantidad.max = stock;
        formDetalle.querySelector('button').disabled = stock === 0;
    }

    const botonAgregar = document.querySelector('[data-agregar="' + productoId + '"]');

    if (botonAgregar) {
        botonAgregar.disabled = stock === 0;
    }

    if (!confirmandoPedido && leerCarrito().some((linea) => linea.id === productoId)) {
        ajustarCarritoAlStock();
    }

    const elemento = document.getElementById('stock-' + productoId);

    if (!elemento) {
        return;
    }

    elemento.textContent = stock;
    document.querySelector('[data-unidades="' + productoId + '"]').textContent = stock === 1 ? 'unidad' : 'unidades';

    const insignia = document.querySelector('[data-insignia="' + productoId + '"]');
    insignia.hidden = stock > Number(configuracion.umbralStock);
    insignia.className = 'stock-badge ' + (stock === 0 ? 'stock-badge-critical' : 'stock-badge-warning');
    insignia.textContent = stock === 0 ? '✕ Agotado' : '⚠ Pocas unidades';
}

// A photo that cannot load is hidden, so the card falls back to its illustration.
function ocultarSiFalla(imagen) {
    imagen.addEventListener('error', () => {
        imagen.hidden = true;
    });

    if (imagen.complete && imagen.naturalWidth === 0) {
        imagen.hidden = true;
    }
}

document.querySelectorAll('.product-photo').forEach(ocultarSiFalla);

const buscarProducto = document.getElementById('buscar-producto');

function sinTildes(texto) {
    return texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('es');
}

buscarProducto.addEventListener('input', () => {
    const texto = sinTildes(buscarProducto.value.trim());
    let visibles = 0;

    document.querySelectorAll('.product-card').forEach((tarjeta) => {
        tarjeta.hidden = !sinTildes(tarjeta.dataset.buscar).includes(texto);
        visibles += tarjeta.hidden ? 0 : 1;
    });

    document.getElementById('catalogo-sin-resultados').hidden = visibles > 0;
});

const articuloDetalle = document.querySelector('.product-detail');
const formDetalle = document.getElementById('detalle-carrito');
const imagenSlider = document.getElementById('slider-imagen');
const sliderVacio = document.getElementById('slider-vacio');
const sliderVacioTexto = document.getElementById('slider-vacio-texto');
const botonAnterior = document.getElementById('slider-anterior');
const botonSiguiente = document.getElementById('slider-siguiente');
const posicionSlider = document.getElementById('slider-posicion');
const miniaturas = document.getElementById('slider-miniaturas');
const slider = { nombre: '', imagenes: [], indice: 0 };
let productoEnPantalla = null;

function mostrarFoto(indice) {
    const total = slider.imagenes.length;
    slider.indice = total === 0 ? 0 : (indice + total) % total;

    imagenSlider.hidden = total === 0;
    sliderVacio.hidden = total > 0;
    sliderVacioTexto.textContent = 'Este producto todavía no tiene fotos.';
    botonAnterior.hidden = total < 2;
    botonSiguiente.hidden = total < 2;
    posicionSlider.textContent = total > 1 ? 'Foto ' + (slider.indice + 1) + ' de ' + total : '';

    if (total > 0) {
        imagenSlider.src = slider.imagenes[slider.indice];
        imagenSlider.alt = slider.nombre + ', foto ' + (slider.indice + 1) + ' de ' + total;
    }

    miniaturas.querySelectorAll('button').forEach((boton, posicion) => {
        boton.setAttribute('aria-current', String(posicion === slider.indice));
    });
}

function pintarMiniaturas() {
    miniaturas.hidden = slider.imagenes.length < 2;
    miniaturas.replaceChildren(...slider.imagenes.map((url, posicion) => {
        const boton = document.createElement('button');
        const foto = document.createElement('img');
        boton.type = 'button';
        boton.className = 'slider-thumbnail';
        boton.setAttribute('aria-label', 'Ver foto ' + (posicion + 1));
        boton.addEventListener('click', () => mostrarFoto(posicion));
        foto.src = url;
        foto.alt = '';
        foto.loading = 'lazy';
        foto.referrerPolicy = 'no-referrer';
        ocultarSiFalla(foto);
        boton.append(foto);

        return boton;
    }));
}

async function cargarProducto(id) {
    productoEnPantalla = id;
    articuloDetalle.hidden = true;

    const { estado, cuerpo, referencia } = await api('GET', '/productos/' + id);

    // An answer for a product the user already left must not replace the one on screen.
    if (productoEnPantalla !== id) {
        return;
    }

    if (estado !== 200) {
        mostrarError(estado === 404 ? 'El producto que buscas no existe.' : mensajeDeError(estado, cuerpo, referencia));
        history.replaceState(null, '', '#/catalogo');
        mostrarVista();

        return;
    }

    const producto = cuerpo.producto;
    document.getElementById('detalle-nombre').textContent = producto.nombre;
    document.getElementById('detalle-precio').textContent = '$' + producto.precio;
    document.getElementById('detalle-descripcion').textContent = producto.descripcion;
    formDetalle.dataset.producto = producto.id;
    formDetalle.dataset.nombre = producto.nombre;
    formDetalle.dataset.precio = producto.precio;
    formDetalle.cantidad.value = 1;
    actualizarStock(producto.id, producto.stock);
    slider.nombre = producto.nombre;
    slider.imagenes = producto.imagenes;
    pintarMiniaturas();
    mostrarFoto(0);
    articuloDetalle.hidden = false;
}

formDetalle.addEventListener('submit', (evento) => {
    evento.preventDefault();

    agregarAlCarrito({ id: Number(formDetalle.dataset.producto), nombre: formDetalle.dataset.nombre, precio: formDetalle.dataset.precio }, Number(formDetalle.cantidad.value));
});

imagenSlider.addEventListener('error', () => {
    imagenSlider.hidden = true;
    sliderVacio.hidden = false;
    sliderVacioTexto.textContent = 'No se pudo cargar esta foto.';
});

botonAnterior.addEventListener('click', () => mostrarFoto(slider.indice - 1));
botonSiguiente.addEventListener('click', () => mostrarFoto(slider.indice + 1));

document.querySelector('.slider').addEventListener('keydown', (evento) => {
    if (evento.key === 'ArrowLeft' || evento.key === 'ArrowRight') {
        evento.preventDefault();
        mostrarFoto(slider.indice + (evento.key === 'ArrowLeft' ? -1 : 1));
    }
});

const formProducto = document.getElementById('form-producto');
const listaImagenes = document.getElementById('lista-imagenes');
const botonAgregarImagen = document.getElementById('agregar-imagen');
const maximoImagenes = Number(listaImagenes.dataset.maximo);
const filaImagenModelo = listaImagenes.querySelector('.image-row').cloneNode(true);

function numerarFilasDeImagen() {
    const filas = [...listaImagenes.querySelectorAll('.image-row')];

    filas.forEach((fila, posicion) => {
        fila.querySelector('input').setAttribute('aria-label', 'Enlace de la foto ' + (posicion + 1));
        fila.querySelector('button').setAttribute('aria-label', 'Quitar la foto ' + (posicion + 1));
    });

    botonAgregarImagen.hidden = filas.length >= maximoImagenes;
}

botonAgregarImagen.addEventListener('click', () => {
    const fila = filaImagenModelo.cloneNode(true);
    listaImagenes.append(fila);
    numerarFilasDeImagen();
    fila.querySelector('input').focus();
});

listaImagenes.addEventListener('click', (evento) => {
    const fila = evento.target.closest('.button-remove')?.closest('.image-row');

    if (!fila) {
        return;
    }

    // The form always keeps one field, so removing the last one only clears it.
    if (listaImagenes.querySelectorAll('.image-row').length === 1) {
        fila.querySelector('input').value = '';
    } else {
        fila.remove();
    }

    numerarFilasDeImagen();
    listaImagenes.querySelector('input').focus();
});

formProducto.addEventListener('submit', (evento) => {
    evento.preventDefault();

    enviar(formProducto, async () => {
        const { estado, cuerpo, referencia } = await api('POST', '/productos', {
            nombre: formProducto.nombre.value.trim(),
            descripcion: formProducto.descripcion.value.trim(),
            precio: formProducto.precio.value,
            stock: formProducto.stock.value,
            imagenes: [...listaImagenes.querySelectorAll('input')].map((campo) => campo.value.trim()).filter((url) => url !== ''),
        });

        if (estado !== 201) {
            mostrarError(mensajeDeError(estado, cuerpo, referencia));

            return;
        }

        // The catalog is rendered by the server, so a reload shows the new card; the notice survives it.
        sessionStorage.setItem('nexo.aviso', 'Producto registrado: ' + cuerpo.producto.nombre + '.');
        window.location.reload();
    });
});

const formAjuste = document.getElementById('form-ajuste');

formAjuste.addEventListener('submit', (evento) => {
    evento.preventDefault();

    enviar(formAjuste, async () => {
        const esRetiro = formAjuste.tipo.value === 'retiro';
        const { estado, cuerpo, referencia } = await api('POST', '/productos/' + formAjuste.producto.value + (esRetiro ? '/retiros' : '/reposiciones'), {
            cantidad: formAjuste.cantidad.value,
            motivo: formAjuste.motivo.value.trim(),
        });

        if (estado !== 201) {
            mostrarError(mensajeDeError(estado, cuerpo, referencia));

            return;
        }

        actualizarStock(cuerpo.movimiento.producto_id, cuerpo.stock);
        formAjuste.cantidad.value = '';
        formAjuste.motivo.value = '';
        avisar((esRetiro ? 'Retiro registrado: −' : 'Reposición registrada: +') + cuerpo.movimiento.cantidad + ' ' + cuerpo.movimiento.producto + '. Stock actual: ' + cuerpo.stock + '.');
    });
});

const formHistorial = document.getElementById('form-historial');
const filasHistorial = document.getElementById('historial-filas');
const botonCsv = document.getElementById('descargar-csv');

function fechaLocal(fecha) {
    return [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, '0'), String(fecha.getDate()).padStart(2, '0')].join('-');
}

function prepararFiltros() {
    if (!formHistorial.desde.value && !formHistorial.hasta.value) {
        const hoy = new Date();
        const semanaPasada = new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() - 7);
        formHistorial.desde.value = fechaLocal(semanaPasada);
        formHistorial.hasta.value = fechaLocal(hoy);
    }
}

function filtrosHistorial() {
    const filtros = new URLSearchParams();

    for (const [campo, valor] of new FormData(formHistorial)) {
        if (valor !== '') {
            filtros.append(campo, valor);
        }
    }

    return filtros.toString();
}

function filaDeMensaje(titulo, detalle) {
    const fila = document.createElement('tr');
    const celda = document.createElement('td');
    const fuerte = document.createElement('strong');
    const parrafo = document.createElement('p');
    celda.colSpan = 7;
    celda.className = 'table-empty';
    fuerte.textContent = titulo;
    parrafo.textContent = detalle;
    celda.append(fuerte, parrafo);
    fila.append(celda);

    return fila;
}

function pintarHistorial(movimientos) {
    if (movimientos.length === 0) {
        filasHistorial.replaceChildren(filaDeMensaje('Sin movimientos', 'No hay movimientos con esos filtros.'));

        return;
    }

    filasHistorial.replaceChildren(...movimientos.map((movimiento) => {
        const fila = document.createElement('tr');
        const tipo = document.createElement('span');
        tipo.className = 'movement-type movement-' + movimiento.tipo;
        tipo.textContent = movimiento.tipo_etiqueta;

        [movimiento.fecha, movimiento.producto, tipo, movimiento.cantidad, movimiento.stock_resultante, movimiento.motivo, movimiento.responsable].forEach((valor) => {
            const celda = document.createElement('td');
            celda.append(valor instanceof Node ? valor : String(valor));
            fila.append(celda);
        });

        return fila;
    }));
}

formHistorial.addEventListener('submit', (evento) => {
    evento.preventDefault();

    enviar(formHistorial, async () => {
        const { estado, cuerpo, referencia } = await api('GET', '/movimientos?' + filtrosHistorial());

        if (estado !== 200) {
            mostrarError(mensajeDeError(estado, cuerpo, referencia));

            return;
        }

        pintarHistorial(cuerpo.movimientos);
        avisar(cuerpo.movimientos.length >= cuerpo.limite
            ? 'Se muestran los ' + cuerpo.limite + ' movimientos más recientes del rango. Descarga el CSV para verlos todos.'
            : 'Movimientos encontrados: ' + cuerpo.movimientos.length + '.');
    });
});

botonCsv.addEventListener('click', async () => {
    botonCsv.disabled = true;

    try {
        let respuesta;

        try {
            respuesta = await fetch('/api/movimientos/exportar?' + filtrosHistorial(), {
                headers: { Accept: 'application/json', Authorization: 'Bearer ' + sesion.token },
            });
        } catch {
            mostrarError(mensajeDeError(0, {}));

            return;
        }

        if (!respuesta.ok) {
            if (respuesta.status === 401) {
                olvidarSesion();
            }

            mostrarError(mensajeDeError(respuesta.status, await respuesta.json().catch(() => ({})), respuesta.headers.get('X-Request-Id')));

            return;
        }

        // A plain link cannot send the bearer token, so the file is fetched and handed to the browser as a blob.
        const nombre = (respuesta.headers.get('Content-Disposition') ?? '').match(/filename="?([^";]+)"?/)?.[1] ?? 'movimientos-stock.csv';
        const enlace = document.createElement('a');
        enlace.href = URL.createObjectURL(await respuesta.blob());
        enlace.download = nombre;
        enlace.click();
        URL.revokeObjectURL(enlace.href);
        avisar('Descarga lista: ' + nombre + '.');
    } finally {
        botonCsv.disabled = false;
    }
});

const filasMisCompras = document.getElementById('mis-compras-filas');
const buscarMisCompras = document.getElementById('mis-compras-buscar');
const ordenMisCompras = document.getElementById('mis-compras-orden');
let misCompras = [];

function pintarMisCompras() {
    const texto = buscarMisCompras.value.trim().toLocaleLowerCase('es');
    const criterios = {
        recientes: (a, b) => b.id - a.id,
        antiguos: (a, b) => a.id - b.id,
        total: (a, b) => Number(b.total) - Number(a.total) || b.id - a.id,
    };
    const visibles = misCompras
        .filter((compra) => compra.producto.toLocaleLowerCase('es').includes(texto))
        .sort(criterios[ordenMisCompras.value]);

    if (visibles.length === 0) {
        const fila = filaDeMensaje(misCompras.length === 0 ? 'Aún no tienes compras' : 'Sin coincidencias', misCompras.length === 0 ? 'Tus compras aparecerán aquí.' : 'Ninguna compra coincide con la búsqueda.');
        fila.cells[0].colSpan = 7;
        filasMisCompras.replaceChildren(fila);

        return;
    }

    filasMisCompras.replaceChildren(...visibles.map((compra) => {
        const fila = document.createElement('tr');

        // A single-product purchase made through the API or the console belongs to no order.
        [compra.pedido ? '#' + compra.pedido : '—', compra.fecha, compra.producto, compra.cantidad, '$' + compra.precio_unitario, '$' + compra.total, compra.direccion].forEach((valor) => {
            const celda = document.createElement('td');
            celda.textContent = String(valor);
            fila.append(celda);
        });

        return fila;
    }));
}

async function cargarMisCompras() {
    const { estado, cuerpo } = await api('GET', '/mis-compras');

    if (estado === 200) {
        misCompras = cuerpo.compras;
        pintarMisCompras();
    }
}

buscarMisCompras.addEventListener('input', pintarMisCompras);
ordenMisCompras.addEventListener('change', pintarMisCompras);

const graficoVentas = document.getElementById('ventas-dias');
const tooltipVentas = document.getElementById('ventas-tooltip');
const botonActualizarVentas = document.getElementById('actualizar-ventas');

function dinero(valor) {
    return '$' + Number(valor).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function diaCorto(fecha) {
    const [, mes, dia] = fecha.split('-');

    return dia + '/' + mes;
}

function textoDeDia(dia) {
    return diaCorto(dia.fecha) + ': ' + dia.compras + (dia.compras === 1 ? ' compra, ' : ' compras, ') + dinero(dia.total);
}

function elementoDeLista(nombre, detalle, claseDetalle) {
    const item = document.createElement('li');
    const izquierda = document.createElement('span');
    const derecha = document.createElement('span');
    izquierda.className = nombre.clase;
    izquierda.textContent = nombre.texto;
    derecha.className = claseDetalle;
    derecha.textContent = detalle;
    item.append(izquierda, derecha);

    return item;
}

function pintarGraficoVentas(dias) {
    const maximo = Math.max(...dias.map((dia) => Number(dia.total)));
    const indiceMaximo = dias.findIndex((dia) => Number(dia.total) === maximo);

    graficoVentas.replaceChildren(...dias.map((dia, indice) => {
        const columna = document.createElement('div');
        const barra = document.createElement('span');
        columna.className = 'bar-column';
        columna.tabIndex = 0;
        columna.setAttribute('aria-label', textoDeDia(dia));
        barra.className = 'bar';
        barra.style.height = maximo > 0 ? (Number(dia.total) / maximo) * 85 + '%' : '0';

        // Only the peak carries a value label; the rest is read from the tooltip or the table.
        if (maximo > 0 && indice === indiceMaximo) {
            const valor = document.createElement('span');
            valor.className = 'bar-value';
            valor.textContent = dinero(dia.total);
            columna.append(valor);
        }

        const mostrar = () => {
            tooltipVentas.textContent = textoDeDia(dia);
            tooltipVentas.hidden = false;
            const centro = columna.offsetLeft + columna.offsetWidth / 2 + graficoVentas.offsetLeft;
            const mitad = tooltipVentas.offsetWidth / 2;
            const ancho = graficoVentas.parentElement.clientWidth;
            tooltipVentas.style.left = Math.min(Math.max(centro, mitad + 8), ancho - mitad - 8) + 'px';
        };
        columna.addEventListener('mouseenter', mostrar);
        columna.addEventListener('focus', mostrar);
        columna.addEventListener('mouseleave', () => { tooltipVentas.hidden = true; });
        columna.addEventListener('blur', () => { tooltipVentas.hidden = true; });
        columna.append(barra);

        return columna;
    }));

    document.getElementById('ventas-ejes').replaceChildren(...dias.map((dia) => {
        const etiqueta = document.createElement('span');
        etiqueta.textContent = diaCorto(dia.fecha);

        return etiqueta;
    }));

    document.getElementById('ventas-dias-tabla').replaceChildren(...dias.map((dia) => {
        const fila = document.createElement('tr');
        [diaCorto(dia.fecha), dia.compras, dinero(dia.total)].forEach((valor) => {
            const celda = document.createElement('td');
            celda.textContent = String(valor);
            fila.append(celda);
        });

        return fila;
    }));
}

async function cargarResumen() {
    const { estado, cuerpo, referencia } = await api('GET', '/ventas/resumen');

    if (estado !== 200) {
        mostrarError(mensajeDeError(estado, cuerpo, referencia));

        return;
    }

    document.getElementById('kpi-compras').textContent = cuerpo.totales.compras.toLocaleString('en-US');
    document.getElementById('kpi-unidades').textContent = cuerpo.totales.unidades.toLocaleString('en-US');
    document.getElementById('kpi-ingresos').textContent = dinero(cuerpo.totales.ingresos);
    pintarGraficoVentas(cuerpo.por_dia);

    const masVendidos = document.getElementById('mas-vendidos');
    masVendidos.replaceChildren(...cuerpo.mas_vendidos.map((fila) => elementoDeLista(
        { clase: 'ranking-name', texto: fila.producto },
        fila.unidades + (fila.unidades === 1 ? ' unidad · ' : ' unidades · ') + dinero(fila.total),
        'ranking-detail',
    )));

    if (cuerpo.mas_vendidos.length === 0) {
        masVendidos.replaceChildren(elementoDeLista({ clase: 'list-empty', texto: 'Todavía no hay ventas.' }, '', 'ranking-detail'));
    }

    const stockBajo = document.getElementById('stock-bajo');
    stockBajo.replaceChildren(...cuerpo.stock_bajo.map((producto) => elementoDeLista(
        { clase: 'stock-name', texto: producto.nombre },
        producto.stock === 0 ? '✕ Agotado' : '⚠ ' + producto.stock + (producto.stock === 1 ? ' unidad' : ' unidades'),
        'stock-status ' + (producto.stock === 0 ? 'stock-status-critical' : 'stock-status-warning'),
    )));

    if (cuerpo.stock_bajo.length === 0) {
        stockBajo.replaceChildren(elementoDeLista({ clase: 'list-empty', texto: 'Todos los productos tienen stock suficiente.' }, '', 'stock-status'));
    }
}

botonActualizarVentas.addEventListener('click', async () => {
    botonActualizarVentas.disabled = true;
    await cargarResumen();
    botonActualizarVentas.disabled = false;
});

botonCerrarSesion.addEventListener('click', async () => {
    botonCerrarSesion.disabled = true;
    await api('POST', '/logout');
    botonCerrarSesion.disabled = false;
    olvidarSesion();
    avisar('Cerraste sesión.');
});

async function recuperarSesion() {
    pintarSesion();

    const avisoPendiente = sessionStorage.getItem('nexo.aviso');

    if (avisoPendiente) {
        sessionStorage.removeItem('nexo.aviso');
        avisar(avisoPendiente);
    }

    if (!sesion.token) {
        return;
    }

    const { estado, cuerpo } = await api('GET', '/me');
    sesion.verificada = true;

    if (estado === 200) {
        sesion.usuario = cuerpo;
    }

    pintarSesion();
}

recuperarSesion();

const echo = new Echo({
    broadcaster: 'reverb',
    key: configuracion.reverbKey,
    wsHost: window.location.hostname,
    wsPort: Number(configuracion.reverbPort),
    forceTLS: false,
    enabledTransports: ['ws'],
});

echo.channel('tienda').listen('CompraRealizada', (evento) => {
    actualizarStock(evento.productoId, evento.stock);

    if (sesion.usuario?.rol === 'administrador') {
        cargarResumen();
    }
});

echo.channel('tienda').listen('StockAjustado', (evento) => {
    actualizarStock(evento.productoId, evento.stock);
});

echo.channel('tienda').listen('ProductoCreado', (evento) => {
    avisar('Nuevo producto registrado: ' + evento.nombre);
});
