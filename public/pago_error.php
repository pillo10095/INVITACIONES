<?php
/**
 * Pago Rechazado/Error - Página de retorno para pagos fallidos
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Model/Orden.php';

$preferenceId = $_GET['preference_id'] ?? '';
$externalReference = $_GET['external_reference'] ?? '';
$status = $_GET['status'] ?? 'rejected'; // rejected, cancelled, etc.
$statusDetail = $_GET['status_detail'] ?? '';

$orden = null;
$mensajeError = 'El pago no pudo procesarse.';

if ($preferenceId) {
    $ordenModel = new Orden();
    $orden = $ordenModel->obtenerPorPreferenceId($preferenceId);
    
    // Mensajes amigables según status_detail
    $erroresAmigables = [
        'cc_rejected_insufficient_amount' => 'Fondos insuficientes en la tarjeta.',
        'cc_rejected_bad_filled_card_number' => 'Número de tarjeta inválido.',
        'cc_rejected_bad_filled_date' => 'Fecha de expiración inválida.',
        'cc_rejected_bad_filled_security_code' => 'Código de seguridad (CVV) incorrecto.',
        'cc_rejected_high_risk' => 'El pago fue rechazado por seguridad. Intenta con otra tarjeta.',
        'cc_rejected_call_for_authorize' => 'Requiere autorización del banco emisor.',
        'cc_rejected_other_reason' => 'Pago rechazado por el banco. Contacta a tu entidad financiera.',
        'cc_rejected_blacklist' => 'Tarjeta en lista negra.',
        'expired' => 'La orden expiró. Intenta nuevamente.',
        'cancelled' => 'El pago fue cancelado.',
    ];
    
    if (isset($erroresAmigables[$statusDetail])) {
        $mensajeError = $erroresAmigables[$statusDetail];
    } elseif ($status === 'cancelled') {
        $mensajeError = 'Cancelaste el pago. Puedes intentarlo de nuevo cuando quieras.';
    }
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error en el Pago - SAS Invitaciones</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        crema: '#FDF8F3',
                        dorado: '#C9A84C',
                        'dorado-suave': '#E8D4A8',
                        'negro-carbon': '#1A1A1A',
                        'blanco-puro': '#FFFFFF',
                    },
                    fontFamily: {
                        editorial: ['Playfair Display', 'Georgia', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    
    <style>
        @keyframes shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-8px); } 75% { transform: translateX(8px); } }
        @keyframes fade-in-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-shake { animation: shake 0.5s ease-in-out; }
        .animate-fade-in-up { animation: fade-in-up 0.6s ease-out forwards; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema min-h-screen flex items-center justify-center px-4 py-12">
    
    <div class="w-full max-w-md animate-fade-in-up text-center">
        <div class="mb-8">
            <a href="/" class="inline-flex items-center gap-2 text-negro-carbon font-editorial text-2xl font-medium">
                <svg class="w-10 h-10 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                    <circle cx="12" cy="10" r="3"/>
                </svg>
                <span>SAS Invitaciones</span>
            </a>
        </div>

        <div class="bg-blanco-puro rounded-2xl p-8 border border-dorado-suave/30 shadow-sm animate-shake">
            <!-- Error Icon -->
            <div class="w-24 h-24 mx-auto mb-6 bg-red-50 rounded-full flex items-center justify-center">
                <svg class="w-12 h-12 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>

            <h1 class="font-editorial text-2xl font-medium text-negro-carbon mb-2">Pago No Completado</h1>
            <p class="text-red-600 mb-6"><?= htmlspecialchars($mensajeError) ?></p>

            <?php if ($orden): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-left">
                <p class="text-sm text-red-700 mb-2">Detalles de la orden</p>
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-negro-carbon/60">Orden:</dt>
                        <dd class="font-mono text-negro-carbon">#<?= $orden['id'] ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-negro-carbon/60">Plantilla:</dt>
                        <dd class="font-medium text-negro-carbon"><?= htmlspecialchars($orden['plantilla_nombre']) ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-negro-carbon/60">Monto:</dt>
                        <dd class="font-bold text-dorado">$<?= number_format($orden['monto'], 2) ?> MXN</dd>
                    </div>
                </dl>
            </div>
            <?php endif; ?>

            <!-- Consejos -->
            <div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-left">
                <h3 class="font-medium text-amber-800 mb-3 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    ¿Qué puedes hacer?
                </h3>
                <ul class="space-y-2 text-sm text-amber-700">
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">1</span>
                        <span>Verifica que los <strong>datos de la tarjeta</strong> sean correctos (número, fecha, CVV).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">2</span>
                        <span>Contacta a tu <strong>banco emisor</strong> si el rechazo es por seguridad o límite.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">3</span>
                        <span>Prueba con <strong>otra tarjeta</strong> o método de pago (efectivo OXXO, SPEI).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">4</span>
                        <span>Tu orden sigue <strong>reservada por 5 días</strong>. Puedes reintentar desde tu panel.</span>
                    </li>
                </ul>
            </div>

            <div class="space-y-3">
                <?php if ($orden): ?>
                <a href="/public/index.php?login=required" class="block w-full py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition">
                    Reintentar Pago desde mi Panel
                </a>
                <?php endif; ?>
                <a href="/public/index.php" class="block w-full py-3 border-2 border-dorado text-dorado font-medium rounded-xl hover:bg-dorado/10 transition">
                    Volver a la Tienda
                </a>
            </div>
        </div>

        <p class="mt-6 text-sm text-negro-carbon/50">¿Necesitas ayuda? Escríbenos por WhatsApp: +52 1 XXXX XXXX XX</p>
    </div>
</body>
</html>