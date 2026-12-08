<?php
/**
 * Template Preview - Vista previa de template sin autenticación
 * GET /preview.php?slug=eternal-love
 */

require_once __DIR__ . '/../bootstrap.php';

use App\Model\Database;
use App\Model\Plantilla;

$slug = $_GET['slug'] ?? '';

if (!$slug) {
    http_response_code(400);
    include __DIR__ . '/404.php';
    exit;
}

$plantilla = Plantilla::findBySlug($slug);

if (!$plantilla || !$plantilla['activa']) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

$templateData = $plantilla;
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Vista previa: <?= htmlspecialchars($templateData['nombre']) ?> - <?= htmlspecialchars($templateData['descripcion']) ?>">
    <title><?= htmlspecialchars($templateData['nombre']) ?> | Vista previa - sasinvitacion</title>
    <meta name="csrf-token" content="<?= \App\Service\CsrfService::obtener() ?>">
    
    <link rel="stylesheet" href="/design-system/tokens.css">
    <link rel="stylesheet" href="/design-system/base.css">
    <link rel="stylesheet" href="/design-system/components.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --color-primary: #C47A8C;
            --color-primary-dark: #B85A6E;
            --color-primary-light: #D99BB0;
            --color-accent: #A6833B;
            --color-accent-light: #C9A85A;
            --color-accent-lighter: #E8D5A3;
            --color-secondary: #1C1917;
            --color-muted-foreground: #6B655E;
            --color-background: #FAF7F2;
            --color-card: #FFFFFF;
            --color-muted: #F5F0E7;
            --border-color: #E8D5A3;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--color-background); color: var(--color-secondary); }
        .font-display { font-family: 'Playfair Display', serif; }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navbar -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-white/90 backdrop-blur-md border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="/" class="font-display text-2xl font-semibold text-primary">sasinvitacion</a>
            <div class="flex items-center gap-4">
                <span class="text-sm text-gray-600">Vista previa: <?= htmlspecialchars($templateData['nombre']) ?></span>
                <a href="/#templates" class="px-4 py-2 bg-primary text-white font-semibold rounded-lg hover:bg-primary-dark transition-colors text-sm">
                    Ver todos los templates
                </a>
            </div>
        </div>
    </nav>

    <!-- Preview Container -->
    <main class="pt-20 pb-16 px-4">
        <div class="max-w-2xl mx-auto">
            <!-- Template Card -->
            <div class="bg-white rounded-2xl overflow-hidden shadow-xl border border-gray-200">
                <!-- Image -->
                <div class="aspect-[4/5] relative overflow-hidden">
                    <?php if ($templateData['imagen_portada_url']): ?>
                        <img src="<?= htmlspecialchars($templateData['imagen_portada_url']) ?>" 
                             alt="<?= htmlspecialchars($templateData['nombre']) ?>"
                             class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center bg-gray-100 text-gray-400">
                            <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <polyline points="21 15 16 10 5 21"></polyline>
                            </svg>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($templateData['destacada']): ?>
                        <span class="absolute top-4 left-4 bg-amber-500 text-white text-xs font-semibold px-3 py-1 rounded-full">⭐ Destacado</span>
                    <?php endif; ?>
                    
                    <span class="absolute top-4 right-4 bg-white/90 backdrop-blur text-gray-900 text-xs font-medium px-3 py-1 rounded-full capitalize">
                        <?= htmlspecialchars($templateData['categoria']) ?>
                    </span>
                </div>

                <!-- Content -->
                <div class="p-6">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="text-sm font-semibold text-primary uppercase tracking-wide">
                            <?= htmlspecialchars($templateData['estilo']) ?>
                        </span>
                        <span class="text-sm text-gray-500">·</span>
                        <span class="text-sm text-gray-500"><?= htmlspecialchars($templateData['categoria']) ?></span>
                    </div>
                    
                    <h1 class="font-heading text-3xl font-semibold text-secondary mb-3">
                        <?= htmlspecialchars($templateData['nombre']) ?>
                    </h1>
                    
                    <p class="text-gray-600 mb-6 leading-relaxed">
                        <?= htmlspecialchars($templateData['descripcion']) ?>
                    </p>

                    <!-- Price & CTA -->
                    <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                        <div>
                            <span class="font-heading text-3xl font-bold text-primary">
                                $<?= number_format($templateData['precio_base'], 2, ',', '.') ?>
                            </span>
                            <span class="text-gray-500 ml-2">MXN / evento</span>
                        </div>
                        <div class="flex gap-3">
                            <a href="/register" class="px-6 py-3 bg-gradient-to-r from-pink-600 to-pink-700 text-white font-semibold rounded-xl hover:from-pink-700 hover:to-pink-800 transition-all shadow-lg shadow-pink-500/25">
                                Personalizar gratis
                                <svg class="w-5 h-5 inline-block ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M5 12h14M12 5l7 7-7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                            <button 
                                type="button"
                                data-cart-add
                                data-plantilla-id="<?= $templateData['id'] ?>"
                                class="px-6 py-3 bg-gradient-to-r from-amber-600 to-amber-700 text-white font-semibold rounded-xl hover:from-amber-700 hover:to-amber-800 transition-all shadow-lg shadow-amber-500/25 flex items-center gap-2"
                                aria-label="Agregar al carrito">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                <span>Agregar al carrito</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Features -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
                <div class="p-4 bg-white rounded-xl border border-gray-100">
                    <div class="w-12 h-12 bg-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3 text-pink-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="2"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900">Pago seguro</h3>
                    <p class="text-sm text-gray-500 mt-1">Mercado Pago · Tarjeta, efectivo, transferencia</p>
                </div>
                <div class="p-4 bg-white rounded-xl border border-gray-100">
                    <div class="w-12 h-12 bg-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3 text-pink-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" stroke="currentColor" stroke-width="2"/>
                            <polyline points="17 8 12 3 7 8" stroke="currentColor" stroke-width="2"/>
                            <line x1="12" y1="3" x2="12" y2="15" stroke="currentColor" stroke-width="2"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900">Editor visual</h3>
                    <p class="text-sm text-gray-500 mt-1">Personaliza textos, colores, fotos sin código</p>
                </div>
                <div class="p-4 bg-white rounded-xl border border-gray-100">
                    <div class="w-12 h-12 bg-pink-100 rounded-xl flex items-center justify-center mx-auto mb-3 text-pink-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="2"/>
                            <circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="2"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="currentColor" stroke-width="2"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="currentColor" stroke-width="2"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900">RSVP + Galería</h3>
                    <p class="text-sm text-gray-500 mt-1">Confirmación automática y álbum compartido</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-8 px-4">
        <div class="max-w-7xl mx-auto text-center">
            <p class="text-gray-400 text-sm">Hecho con ❤️ en México · <a href="/" class="text-amber-400 hover:underline">sasinvitacion.com</a></p>
        </div>
    </footer>

    <!-- Cart Sidebar -->
    <div id="cartOverlay" class="fixed inset-0 bg-black/50 z-40 hidden" aria-hidden="true"></div>
    <aside id="cartSidebar" class="fixed top-0 right-0 h-full w-full max-w-sm bg-white z-50 shadow-2xl transform translate-x-full transition-transform duration-300 ease-in-out" aria-label="Carrito de compras" role="dialog" aria-modal="true">
        <div class="flex flex-col h-full">
            <div class="flex items-center justify-between p-4 border-b border-gray-200">
                <h2 class="font-heading text-xl font-bold text-gray-900">Carrito</h2>
                <button id="closeCart" class="p-2 text-gray-500 hover:text-gray-700 rounded-lg hover:bg-gray-100 transition-colors" aria-label="Cerrar carrito">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            
            <div id="cartEmpty" class="flex-1 flex flex-col items-center justify-center p-8 hidden">
                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a2 2 0 00-2-2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2v-7M5 11h14l-1 7H5l-1-7M14 6v-2a2 2 0 00-2-2H9a2 2 0 00-2 2v2"/></svg>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Tu carrito está vacío</h3>
                <p class="text-gray-500 text-center mb-6">Agrega plantillas para comenzar tu compra</p>
                <a href="/" class="px-6 py-2 bg-pink-600 text-white font-medium rounded-lg hover:bg-pink-700 transition-colors">Ir al catálogo</a>
            </div>
            
            <div id="cartItems" class="flex-1 overflow-y-auto p-4 space-y-3"></div>
            
            <div id="cartFooter" class="p-4 border-t border-gray-200 hidden">
                <div class="flex justify-between text-sm mb-2">
                    <span class="text-gray-600">Subtotal</span>
                    <span id="cartSubtotal" class="font-semibold text-gray-900">$0 MXN</span>
                </div>
                <div class="flex justify-between text-base font-semibold mb-4">
                    <span class="text-gray-900">Total</span>
                    <span id="cartTotal" class="text-pink-600">$0 MXN</span>
                </div>
                <button id="checkoutBtn" class="w-full py-3 bg-pink-600 text-white font-medium rounded-xl hover:bg-pink-700 transition-colors flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                    <span class="flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 12V7H5v5M21 12l-9 9M3 12l9-9" stroke="currentColor" stroke-width="2"/></svg>
                        Pagar con Mercado Pago
                    </span>
                </button>
            </div>
            
            <div id="cartEmpty" class="p-4 text-center text-gray-500 hidden">
                Tu carrito está vacío
            </div>
        </div>
    </aside>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed bottom-6 right-6 z-50 flex flex-col gap-2" aria-live="polite"></div>

    <script src="/assets/js/cart.js"></script>
</body>
</html>