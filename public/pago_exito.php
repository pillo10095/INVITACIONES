<?php
/**
 * Pago Exitoso - Página de retorno de Checkout Pro (approved)
 * sasinvitacion - Digital Invitations SaaS
 */

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/Model/Orden.php';
require_once __DIR__ . '/../src/Controller/AuthController.php';

$paymentId = $_GET['payment_id'] ?? '';
$preferenceId = $_GET['preference_id'] ?? '';
$externalReference = $_GET['external_reference'] ?? '';
$collectionId = $_GET['collection_id'] ?? '';
$collectionStatus = $_GET['collection_status'] ?? '';
$merchantOrderId = $_GET['merchant_order_id'] ?? '';

$orden = null;
$eventoCreado = false;

if ($preferenceId) {
    $ordenModel = new Orden();
    $orden = $ordenModel->obtenerPorPreferenceId($preferenceId);
    
    if ($orden && $orden['estado_pago'] === 'aprobado') {
        $eventoCreado = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Aprobado - SAS Invitaciones</title>
    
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
        @keyframes pop-in { 0% { transform: scale(0); opacity: 0; } 50% { transform: scale(1.1); } 100% { transform: scale(1); opacity: 1; } }
        @keyframes fade-in-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-pop-in { animation: pop-in 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) forwards; }
        .animate-fade-in-up { animation: fade-in-up 0.6s ease-out forwards; }
    </style>
</head>
<body class="font-sans text-negro-carbon bg-crema min-h-screen flex items-center justify-center px-4 py-12">
    
    <div class="w-full max-w-md animate-fade-in-up text-center">
        <!-- Logo -->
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
            <!-- Success Icon -->
            <div class="animate-pop-in mb-6">
                <div class="w-24 h-24 mx-auto mb-4 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-12 h-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>

            <h1 class="font-editorial text-2xl font-medium text-negro-carbon mb-2">¡Pago Aprobado!</h1>
            <p class="text-negro-carbon/60 mb-6">
                Tu pago se procesó correctamente. 
                <?php if ($eventoCreado): ?>
                Tu invitación digital ya está lista para personalizar.
                <?php else: ?>
                En breve recibirás acceso a tu panel para editar la invitación.
                <?php endif; ?>
            </p>

            <?php if ($orden): ?>
            <div class="mb-6 p-4 bg-dorado/10 border border-dorado/30 rounded-xl text-left">
                <p class="text-sm text-negro-carbon/60 mb-1">Detalles de la orden</p>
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
                        <dt class="text-negro-carbon/60">Pago ID:</dt>
                        <dd class="font-mono text-xs text-negro-carbon/50"><?= $paymentId ?: '—' ?></dd>
                    </div>
                </dl>
            </div>
            <?php endif; ?>

            <?php if ($eventoCreado): ?>
            <a href="/cliente/panel.php" class="block w-full py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition mb-3">
                Ir a mi Panel → Personalizar Invitación
            </a>
            <?php else: ?>
            <a href="/public/index.php?login=required" class="block w-full py-3 bg-dorado text-negro-carbon font-medium rounded-xl hover:bg-dorado-suave transition mb-3">
                Iniciar Sesión / Ver Panel
            </a>
            <?php endif; ?>

            <a href="/public/index.php" class="inline-block text-sm text-dorado hover:underline">Volver a la tienda</a>
        </div>

        <p class="mt-6 text-sm text-negro-carbon/50">Recibirás un email con la confirmación de tu compra</p>
    </div>
</body>
</html>