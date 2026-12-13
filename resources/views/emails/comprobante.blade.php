<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante de compra #{{ $compra->id }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6f1;font-family:Arial,Helvetica,sans-serif;color:#17251f;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e1e5dc;border-radius:8px;">
        <tr>
            <td style="padding:24px 28px;border-bottom:1px solid #e1e5dc;">
                <p style="margin:0;font-size:20px;font-weight:bold;">nexo.</p>
                <p style="margin:6px 0 0;font-size:13px;color:#717970;">Comprobante de compra #{{ $compra->id }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 16px;">Hola, {{ $compra->comprador }}. Registramos tu compra con el siguiente detalle:</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;">
                    <tr><td style="padding:8px 0;color:#717970;">Fecha</td><td style="padding:8px 0;text-align:right;">{{ $compra->created_at->format('d/m/Y H:i') }}</td></tr>
                    <tr><td style="padding:8px 0;color:#717970;border-top:1px solid #eef1ea;">Producto</td><td style="padding:8px 0;text-align:right;border-top:1px solid #eef1ea;">{{ $compra->nombre_producto }}</td></tr>
                    <tr><td style="padding:8px 0;color:#717970;border-top:1px solid #eef1ea;">Cantidad</td><td style="padding:8px 0;text-align:right;border-top:1px solid #eef1ea;">{{ $compra->cantidad }}</td></tr>
                    <tr><td style="padding:8px 0;color:#717970;border-top:1px solid #eef1ea;">Precio unitario</td><td style="padding:8px 0;text-align:right;border-top:1px solid #eef1ea;">${{ number_format((float) $compra->precio_unitario, 2) }}</td></tr>
                    <tr><td style="padding:8px 0;color:#717970;border-top:1px solid #eef1ea;">Dirección de envío</td><td style="padding:8px 0;text-align:right;border-top:1px solid #eef1ea;">{{ $compra->direccion }}</td></tr>
                    <tr><td style="padding:12px 0 0;font-weight:bold;border-top:2px solid #17251f;">Total</td><td style="padding:12px 0 0;text-align:right;font-weight:bold;border-top:2px solid #17251f;">${{ number_format((float) $compra->total, 2) }}</td></tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px 24px;font-size:12px;line-height:1.6;color:#717970;border-top:1px solid #e1e5dc;">
                Este comprobante confirma tu pedido en Nexo y no reemplaza a una factura electrónica.
            </td>
        </tr>
    </table>
</body>
</html>
