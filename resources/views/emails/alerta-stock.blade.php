<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Stock bajo: {{ $producto->nombre }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6f1;font-family:Arial,Helvetica,sans-serif;color:#17251f;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e1e5dc;border-radius:8px;">
        <tr>
            <td style="padding:24px 28px;border-bottom:1px solid #e1e5dc;">
                <p style="margin:0;font-size:20px;font-weight:bold;">nexo.</p>
                <p style="margin:6px 0 0;font-size:13px;color:#717970;">Aviso de bodega</p>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 12px;">El producto <strong>{{ $producto->nombre }}</strong> bajó a <strong>{{ $stock }} {{ $stock === 1 ? 'unidad' : 'unidades' }}</strong>.</p>
                <p style="margin:0;">Revisa si hace falta una reposición antes de que se agote.</p>
            </td>
        </tr>
    </table>
</body>
</html>
