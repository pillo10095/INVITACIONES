<?php
/**
 * Pago Pendiente - Página de retorno para pagos en efectivo/transferencia (OXXO, SPEI)
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Model/Orden.php';

$preferenceId = $_GET['preference_id'] ?? '';
$externalReference = $_GET['external_reference'] ?? '';

$orden = null;
$paymentMethod = 'desconocido';

if ($preferenceId) {
    $ordenModel = new Orden();
    $orden = $ordenModel->obtenerPorPreferenceId($preferenceId);
    
    if ($orden) {
        // Detectar método de pago por estado
        if ($orden['estado_pago'] === 'pendiente') {
            $paymentMethod = 'efectivo/transferencia (OXXO, SPEI, etc.)';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Pendiente - SAS Invitaciones</title>
    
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
        @keyframes pulse-ring { 0% { transform: scale(1); opacity: 0.5; } 100% { transform: scale(1.5); opacity: 0; } }
        @keyframes fade-in-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-pulse-ring::before { content: ''; position: absolute; inset: -8px; border: 2px solid currentColor; border-radius: 50%; animation: pulse-ring 2s ease-out infinite; }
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

        <div class="bg-blanco-puro rounded-2xl p-8 border border-dorado-suave/30 shadow-sm">
            <!-- Pending Icon with pulse -->
            <div class="relative w-24 h-24 mx-auto mb-6 animate-pulse-ring text-dorado">
                <div class="w-full h-full bg-dorado/10 rounded-full flex items-center justify-center">
                    <svg class="w-10 h-10 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>

            <h1 class="font-editorial text-2xl font-medium text-negro-carbon mb-2">Pago Pendiente</h1>
            <p class="text-negro-carbon/60 mb-6 max-w-sm mx-auto">
                Tu orden se creó correctamente. El pago está en proceso de confirmación.
            </p>

            <?php if ($orden): ?>
            <div class="mb-6 p-4 bg-dorado/10 border border-dorado/30 rounded-xl text-left">
                <p class="text-sm text-negro-carbon/60 mb-2">Detalles de tu orden</p>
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
                    <div class="flex justify-between">
                        <dt class="text-negro-carbon/60">Método:</dt>
                        <dd class="font-medium text-negro-carbon"><?= $paymentMethod ?></dd>
                    </div>
                </dl>
            </div>
            <?php endif; ?>

            <!-- Instrucciones según método -->
            <div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-xl text-left">
                <h3 class="font-medium text-amber-800 mb-3 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    ¿Qué pasa ahora?
                </h3>
                <ul class="space-y-2 text-sm text-amber-700">
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">1</span>
                        <span>Realiza el pago en <strong>OXXO, 7-Eleven, farmacias</strong> o por <strong>transferencia SPEI</strong> usando la referencia que te dio Mercado Pago.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">2</span>
                        <span>La confirmación puede tardar <strong>hasta 24-48 horas</strong> (días hábiles) en reflejarse.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">3</span>
                        <span>Recibirás un <strong>email automático</strong> cuando el pago se acredite y tu invitación quede activada.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-5 h-5 flex-shrink-0 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center text-xs font-bold">4</span>
                        <span>Mientras tanto, puedes <a href="/public/index.php?login=required" class="underline hover:text-amber-800">iniciar sesión</a> para ver el estado de tu orden en tu panel.</span>
                    </li>
                </ul>
            </div>

            <div class="space-y-3">
                <a href="/public/index.php?login=required" class="block w-full py-3 border-2 border-dorado text-dorado font-medium rounded-xl hover:bg-dorado/10 transition">
                    Ver mi Panel de Órdenes
                </a>
                <a href="/public/index.php" class="block w-full py-3 bg-negro-carbon text-blanco-puro font-medium rounded-xl hover:bg-negro-carbon/90 transition">
                    Volver a la Tienda
                </a>
            </div>
        </div>

        <p class="mt-6 text-sm text-negro-carbon/50">Conserva tu comprobante de pago. Ante cualquier duda, contáctanos por WhatsApp.</p>
    </div>
</body>
</html>