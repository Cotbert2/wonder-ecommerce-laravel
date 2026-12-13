const configuracion = document.body.dataset;

const echo = new Echo({
    broadcaster: 'reverb',
    key: configuracion.reverbKey,
    wsHost: window.location.hostname,
    wsPort: Number(configuracion.reverbPort),
    forceTLS: false,
    enabledTransports: ['ws'],
});

echo.channel('tienda').listen('CompraRealizada', (evento) => {
    const stock = document.getElementById('stock-' + evento.productoId);

    if (stock) {
        stock.textContent = evento.stock;
    }

    document.getElementById('aviso').textContent = 'Se ha realizado una compra';
});

echo.channel('tienda').listen('ProductoCreado', (evento) => {
    document.getElementById('aviso').textContent = 'Nuevo producto registrado: ' + evento.nombre;
});
