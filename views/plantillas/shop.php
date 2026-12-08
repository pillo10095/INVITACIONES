<?php
/**
 * Shop frontpage - Template listing with Luxury Design System
 * sasinvitacion - Digital Invitations SaaS
 */
$pageTitle = 'Tienda de Invitaciones Digitales';
$currentUser = $_SESSION['user'] ?? null;
$categorias = $todasCategorias ?? [];
$plantillas = $plantillasPorCategoria ?? [];

// Group templates by category
$agrupadas = [];
if (!empty($plantillas)) {
    foreach ($plantillas as $p) {
        if (!isset($p['activa']) || $p['activa'] == 1) {
            $cat = $p['categoria'] ?? 'otro';
            $agrupadas[$cat][] = $p;
        }
    }
}

// Category labels with romantic pink + elegant gold palette
$catLabels = [
    'boda' => '💍 Bodas',
    'xv' => '🎂 XV Años',
    'bautizo' => '👶 Bautizos',
    'aniversario' => '💑 Aniversarios',
    'elegante' => '✨ Elegantes',
    'moderna' => '🎨 Modernas',
    'clasica' => '🏛️ Clásicas',
    'infantil' => '🎈 Infantiles',
    'rustica' => '🌿 Rústicas',
    'minimalista' => '⚪ Minimalistas',
    'floral' => '🌸 Florales',
    'vintage' => '📜 Vintage',
    'otro' => '📦 Otros',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= \App\Service\CsrfService::obtener() ?>">
    
    <link rel="stylesheet" href="/design-system/tokens.css">
    <link rel="stylesheet" href="/design-system/base.css">
    <link rel="stylesheet" href="/design-system/components.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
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
        
        .font-display {
            font-family: 'Playfair Display', serif;
        }
        
        .text-gradient {
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
        }
        
        .bg-gradient-primary {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
        }
        
        .shadow-invitation {
            box-shadow: 0 35px 70px -15px rgba(196,122,140,0.3);
        }
        
        .prose {
            color: var(--color-secondary);
        }
        
        .prose h1, .prose h2, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
            color: var(--color-secondary);
        }
        
        .border-primary\/10 {
            border-color: rgba(196,122,140,0.1);
        }
        
        .border-primary\/20 {
            border-color: rgba(196,122,140,0.2);
        }
        
        /* Custom utility classes */
        .font-display {
            font-family: 'Playfair Display', serif;
        }
        
        .text-gradient {
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
        }
        
        .bg-gradient-primary {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
        }
        
        .shadow-invitation {
            box-shadow: 0 35px 70px -15px rgba(196,122,140,0.3);
        }
        
        .prose {
            color: var(--color-secondary);
        }
        
        .prose h1, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
            color: var(--color-secondary);
        }
        
        .border-primary\/10 {
            border-color: rgba(196,122,140,0.1);
        }
        
        .border-primary\/20 {
            border-color: rgba(196,122,140,0.2);
        }
        
        /* Animations */
        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -30px) scale(1.05); }
            66% { transform: translate(-20px, 20px) scale(0.95); }
        }
        
        .animate-float {
            animation: float 20s ease-in-out infinite;
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .transition-soft {
            transition: all 200ms ease;
        }
        
        .hover-transition {
            transition: all 200ms ease;
        }
        
        .text-gradient {
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
        }
        
        .hover-transition {
            transition: all 200ms ease;
        }
        
        .shadow-soft {
            box-shadow: 0 1px 3px rgba(28,25,23,0.04), 0 0 0 1px rgba(166,131,59,0.03);
        }
        
        .shadow-card {
            box-shadow: 0 2px 8px rgba(28,25,23,0.06);
        }
        
        .shadow-card-hover {
            box-shadow: 0 12px 32px -4px rgba(28,25,23,0.1), 0 0 0 1px rgba(166,131,59,0.08);
        }
        
        .shadow-modal {
            box-shadow: 0 24px 48px -12px rgba(28,25,23,0.25);
        }
        
        .shadow-cta {
            box-shadow: 0 4px 16px -4px rgba(166,131,59,0.3);
        }
        
        .shadow-cta-hover {
            box-shadow: 0 8px 28px -6px rgba(166,131,59,0.4);
        }
        
        .animate-fade-in-up {
            animation: fade-in-up 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        
        @keyframes fade-in-up {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-float {
            animation: float 4s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }
        
        .animate-pulse-ring::before { 
            content: ''; 
            position: absolute; 
            inset: -8px; 
            border: 2px solid currentColor; 
            border-radius: 50%; 
            animation: pulse-ring 2.5s ease-out infinite; 
        }
        
        @keyframes pulse-ring {
            0% { transform: scale(1); opacity: 0.4; }
            100% { transform: scale(1.6); opacity: 0; }
        }
        
        .animate-spin { animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        
        .animate-slide-in-right { animation: slide-in-right 0.4s ease-out forwards; }
        @keyframes slide-in-right { from { opacity: 0; transform: translateX(16px); } to { opacity: 1; transform: translateX(0); } }
        
        .animate-slide-in-left { animation: slide-in-left 0.4s ease-out forwards; }
        @keyframes slide-in-left { from { opacity: 0; transform: translateX(-16px); } to { opacity: 1; transform: translateX(0); } }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* Stagger delays */
        .stagger-1 { animation-delay: 80ms; }
        .stagger-2 { animation-delay: 160ms; }
        .stagger-3 { animation-delay: 240ms; }
        .stagger-4 { animation-delay: 320ms; }
        .stagger-5 { animation-delay: 400ms; }
        .stagger-6 { animation-delay: 480ms; }
        .stagger-7 { animation-delay: 560ms; }
        .stagger-8 { animation-delay: 640ms; }
        
        /* Scrollbar personalizada */
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: #FAF7F2; }
        ::-webkit-scrollbar-thumb { background: #A6833B; border-radius: 6px; border: 2px solid #FAF7F2; }
        ::-webkit-scrollbar-thumb:hover { background: #8a6d30; }
        
        /* Focus visible */
        *:focus-visible { outline: 2px solid #A6833B; outline-offset: 3px; border-radius: 2px; }
        
        /* Scroll suave */
        html { scroll-behavior: smooth; scroll-padding-top: 5.5rem; }
        
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { 
                animation-duration: 0.001ms !important; 
                animation-iteration-count: 1 !important; 
                transition-duration: 0.001ms !important; 
            }
        }
        
        /* Toast */
        .toast {
            @apply fixed bottom-6 right-6 z-50 px-6 py-4 rounded-xl shadow-lg text-sm font-medium animate-fade-in-up flex items-center gap-3 max-w-sm;
        }
        .toast-success { @apply bg-emerald-600 text-white; }
        .toast-error { @apply bg-rose-600 text-white; }
        .toast-info { @apply bg-amber-600 text-carbon; }
        
        /* Modal */
        .modal-overlay {
            @apply fixed inset-0 bg-carbon/40 backdrop-blur-sm z-50 flex items-center justify-center p-4;
        }
        .modal-content {
            @apply bg-marfil rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto animate-fade-in-up shadow-modal;
        }
        
        /* Print */
        @media print { .no-print { display: none !important; } }
        
        /* Clases utilitarias para el catálogo */
        .template-card {
            @apply bg-white rounded-2xl overflow-hidden border border-dorado-muy-claro/50 shadow-tarjeta hover:shadow-tarjeta-hover transition-all duration-500 flex flex-col;
        }
        .template-card:focus-within { @apply ring-2 ring-dorado ring-offset-2; }
        
        .preview-wrapper {
            @apply aspect-[4/5] relative overflow-hidden;
        }
        
        .price-badge {
            @apply absolute top-4 right-4 bg-white/95 backdrop-blur-sm text-carbon font-bold text-sm px-3 py-1.5 rounded-full shadow-tarjeta z-10;
        }
        
        .preview-full-badge {
            @apply absolute bottom-4 left-1/2 -translate-x-1/2 bg-marfil/95 backdrop-blur-sm text-champan font-semibold text-xs uppercase tracking-wider px-3 py-1 rounded-full border border-dorado/30 shadow-tarjeta pointer-events-none whitespace-nowrap z-10;
        }
        
        .mockup-content {
            @apply bg-white/90 backdrop-blur-md rounded-xl p-6 w-full max-w-xs mx-auto text-center shadow-tarjeta border border-white/60;
        }
        
        /* Temas por categoría */
        .tema-boda .preview-wrapper { background: linear-gradient(135deg, #F5EFE6 0%, #E8DCC4 100%); }
        .tema-boda .mockup-content { border-color: #D4A843; }
        
        .tema-xv_anos .preview-wrapper { background: linear-gradient(135deg, #1C1917 0%, #2D2A27 100%); }
        .tema-xv_anos .mockup-content { border-color: #D4A843; background: rgba(28,25,23,0.9); }
        
        .tema-bautizo .preview-wrapper { background: linear-gradient(135deg, #F0F8FF 0%, #E8F4FD 100%); }
        .tema-bautizo .mockup-content { border-color: #7AB8E8; }
        
        .tema-infantil .preview-wrapper { background: linear-gradient(135deg, #F5FFF5 0%, #ECF8EC 100%); }
        .tema-infantil .mockup-content { border-color: #8FD49C; }
        
        .tema-otro .preview-wrapper { background: linear-gradient(135deg, #FAF7F2 0%, #E8E4DD 100%); }
        .tema-otro .mockup-content { border-color: #D4A843; }
        
        /* Tipografía dentro del mockup */
        .event-label {
            @apply text-xs tracking-widest uppercase text-piedra-clara block mb-2;
            letter-spacing: 0.15em;
        }
        
        .invitation-title {
            @apply font-editorial text-2xl text-carbon mb-2 leading-tight;
        }
        
        .ornament {
            @apply text-3xl mb-3 block;
        }
        
        .invitation-date {
            @apply text-sm font-semibold text-piedra mb-1;
        }
        
        .invitation-location {
            @apply text-sm text-piedra-clara mb-4;
        }
        
        .simulated-btn {
            @apply inline-flex items-center gap-2 px-4 py-2 bg-carbon text-marfil text-sm font-medium rounded-full;
        }
        
        .card-footer {
            @apply p-6 text-left flex-1 flex flex-col justify-between;
        }
        
        .card-footer h3 {
            @apply font-editorial text-lg font-medium text-carbon mb-1.5;
        }
        
        .card-footer p {
            @apply text-sm text-piedra mb-4;
        }
        
        .card-actions {
            @apply flex gap-3;
        }
        
        .btn-outline, .btn-primary-card {
            @apply flex-1 text-center py-3 px-4 rounded-xl font-medium text-sm transition-all duration-300 focus:ring-2 focus:ring-dorado focus:ring-offset-2;
        }
        
        .btn-outline {
            @apply border-2 border-dorado-muy-claro text-carbon hover:bg-dorado-muy-claro/50;
        }
        
        .btn-primary-card {
            @apply bg-dorado text-marfil hover:bg-dorado-claro shadow-cta hover:shadow-cta-hover;
        }
        
        .btn-outline:focus-visible,
        .btn-primary-card:focus-visible {
            @apply outline-none ring-2 ring-dorado ring-offset-2;
        }
        
        /* Filtros */
        .filter-btn {
            @apply px-5 py-2.5 rounded-full text-sm font-medium border transition-all duration-300 focus:ring-2 focus:ring-dorado focus:ring-offset-2;
        }
        .filter-btn-active {
            @apply bg-carbon text-marfil border-carbon;
        }
        .filter-btn-inactive {
            @apply bg-marfil text-carbon-suave border-dorado-muy-claro hover:border-dorado hover:bg-dorado/5;
        }
        
        /* Hero demo countdown */
        .cd-item {
            @apply bg-carbon text-marfil px-4 py-3 rounded-xl min-w-[64px];
        }
        .cd-item .cd-value {
            @apply font-mono text-2xl font-bold;
        }
        .cd-item .cd-label {
            @apply text-xs text-champan uppercase tracking-wide;
        }
        
        /* Pricing cards */
        .pricing-card {
            @apply p-8 rounded-2xl text-center transition-all duration-500;
        }
        .pricing-card-popular {
            @apply bg-marfil-oscuro border-2 border-dorado relative;
        }
        .pricing-card-normal {
            @apply bg-marfil-oscuro/50 border border-dorado-muy-claro/50;
        }
        
        /* Benefit cards */
        .benefit-card {
            @apply p-8 bg-marfil rounded-2xl border border-dorado-muy-claro/50 text-center hover:border-dorado/50 transition-all duration-500;
        }
        
        /* Trust badges */
        .trust-badge {
            @apply flex items-center gap-2 text-sm text-piedra;
        }
        .trust-badge svg {
            @apply w-5 h-5 text-dorado flex-shrink-0;
        }

        /* Demo Phone Frame & Screen */
        .demo-phone-frame {
            @apply relative bg-carbon rounded-[44px] p-2 shadow-[0_30px_80px_-12px_rgba(28,25,23,0.35)] max-w-sm mx-auto;
        }
        .demo-phone-screen {
            @apply bg-marfil rounded-[42px] overflow-hidden aspect-[9/16] relative;
        }
        .demo-phone-screen canvas,
        .demo-phone-screen [data-illustration] canvas {
            @apply w-full h-full;
            max-width: 100%;
            max-height: 100%;
            display: block;
        }
        .demo-phone-screen [data-illustration] {
            @apply w-full h-full;
            max-width: 100%;
            max-height: 100%;
        }

        /* Cart badge fix */
        #cartCount[data-cart-count] {
            @apply absolute -top-1 -right-1 w-5 h-5 bg-primary text-white text-xs font-bold rounded-full flex items-center justify-center;
        }
        #cartCount[data-cart-count]:empty {
            @apply hidden;
        }

        /* Cart button fix */
        [data-cart-open] {
            @apply relative;
        }

        /* Ensure cart sidebar doesn't cover content */
        #cartSidebar {
            max-height: 100vh;
        }
        #cartSidebar .overflow-y-auto {
            max-height: calc(100vh - 120px);
        }
    </style>
<body class="font-ui text-carbon bg-marfil antialiased" x-data="landingApp()" x-init="init()">
    
    <!-- Toast Container -->
    <div id="toast-container" class="fixed bottom-6 right-6 z-50 flex flex-col gap-2" aria-live="polite"></div>
    
    <!-- ===== NAVBAR ===== -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-marfil/95 backdrop-blur-md border-b border-dorado-muy-claro/30" role="navigation" aria-label="Navegación principal">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-18 lg:h-20">
                <!-- Logo -->
                <a href="/" class="flex items-center gap-2.5 text-carbon font-editorial text-xl lg:text-2xl font-medium" aria-label="SAS Invitaciones - Inicio">
                    <svg class="w-9 h-9 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>SAS Invitaciones</span>
                </a>
    
                <!-- Menú Desktop -->
                <div class="hidden lg:flex items-center gap-8">
                    <a href="#catalogo" class="btn-ghost text-sm" data-action="scroll" data-target="catalogo">Catálogo</a>
                    <a href="#como-funciona" class="btn-ghost text-sm" data-action="scroll" data-target="como-funciona">Cómo Funciona</a>
                    <a href="#beneficios" class="btn-ghost text-sm" data-action="scroll" data-target="beneficios">Beneficios</a>
                    <a href="#precios" class="btn-ghost text-sm" data-action="scroll" data-target="precios">Precios</a>
                    <div class="flex items-center gap-3">
                        <a href="/?login=required" class="btn-ghost text-sm">Iniciar Sesión</a>
                        <a href="/?login=required" class="btn-primary text-sm">Mi Panel</a>
                    </div>
                </div>
    
                <!-- Mobile Menu Button -->
                <button @click="toggleMenu" class="lg:hidden p-2 text-carbon btn-ghost" aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="menuOpen ? 'M6 18L18 6M6 6l12 12' : 'M4 6h16M4 12h16M4 18h16'"/>
                    </svg>
                </button>
            </div>
    
            <!-- Mobile Menu Drawer -->
            <div id="mobile-menu" x-show="menuOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 -translate-x-full" class="lg:hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-marfil shadow-xl transform" role="navigation" aria-label="Menú móvil">
                <div class="flex flex-col h-full p-6">
                    <div class="flex items-center justify-between mb-8">
                        <a href="/" class="flex items-center gap-2 text-carbon font-editorial text-xl font-medium" data-action="scroll" data-target="home">
                            <svg class="w-9 h-9 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span>SAS Invitaciones</span>
                        </a>
                        <button @click="closeMenu" class="p-2 text-carbon/50 hover:text-carbon hover:bg-dorado-muy-claro/50 rounded-lg transition" aria-label="Cerrar menú">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <nav class="flex flex-col gap-3 flex-1">
                        <a href="#catalogo" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="catalogo">Catálogo</a>
                        <a href="#como-funciona" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="como-funciona">Cómo Funciona</a>
                        <a href="#beneficios" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="beneficios">Beneficios</a>
                        <a href="#precios" @click="closeMenu" class="btn-ghost text-base w-full text-left" data-action="scroll" data-target="precios">Precios</a>
                        <div class="pt-4 border-t border-dorado-muy-claro/30 flex flex-col gap-2">
                            <a href="/?login=required" @click="closeMenu" class="btn-ghost text-base w-full text-center" data-action="scroll" data-target="login">Iniciar Sesión</a>
                            <a href="/?login=required" @click="closeMenu" class="btn-primary text-base w-full text-center" data-action="scroll" data-target="register">Mi Panel</a>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </nav>
    
    <main>
        <!-- ===== HERO SECTION ===== -->
        <section class="relative min-h-screen flex items-center justify-center pt-20 lg:pt-24 overflow-hidden" aria-labelledby="hero-title">
            <!-- Fondo decorativo -->
            <div class="absolute inset-0" aria-hidden="true">
                <div class="absolute top-24 left-12 w-80 h-80 bg-dorado-muy-claro/15 rounded-full blur-3xl animate-float"></div>
                <div class="absolute bottom-24 right-12 w-96 h-96 bg-dorado/10 rounded-full blur-3xl animate-float" style="animation-delay: 1.5s;"></div>
                <!-- Líneas decorativas sutiles -->
                <div class="absolute top-1/2 left-1/4 w-[1px] h-64 bg-dorado/10"></div>
                <div class="absolute top-1/2 right-1/4 w-[1px] h-64 bg-dorado/10"></div>
            </div>
    
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 lg:py-40">
                <div class="grid lg:grid-cols-2 gap-14 lg:gap-24 items-center">
                    <!-- Contenido textual -->
                    <div class="text-center lg:text-left animate-fade-in-up">
                        <span class="inline-block px-4 py-1.5 bg-dorado-muy-claro/20 text-dorado text-sm font-medium rounded-full mb-6">Nuevo: Álbum colaborativo en vivo</span>
                        
                        <h1 id="hero-title" class="font-editorial text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-medium leading-tight text-carbon mb-6">
                            Invitaciones digitales que <span class="text-dorado">cautivan</span> y <span class="text-dorado">conectan</span>
                        </h1>
                        
                        <p class="text-lg lg:text-xl text-carbon-suave mb-10 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                            Diseña, personaliza y comparte invitaciones interactivas con pases por familia, mapa GPS, confirmación por WhatsApp y álbum de fotos colaborativo. Todo en una sola plataforma.
                        </p>
                        
                        <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                            <a href="#catalogo" class="btn-primary text-lg px-8 py-4" data-action="scroll" data-target="catalogo">
                                Ver Catálogo de Plantillas
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                </svg>
                            </a>
                            <a href="#como-funciona" class="btn-secondary text-lg px-8 py-4" data-action="scroll" data-target="como-funciona">
                                Cómo Funciona
                            </a>
                        </div>
    
                        <!-- Trust signals -->
                        <div class="mt-14 flex flex-wrap items-center justify-center lg:justify-start gap-7 text-sm text-piedra">
                            <span class="trust-badge">
                                <svg fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                Pago seguro con Mercado Pago
                            </span>
                            <span class="trust-badge">
                                <svg fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                Sin comisiones ocultas
                            </span>
                            <span class="trust-badge">
                                <svg fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                Soporte en México
                            </span>
                        </div>
                    </div>
    
                    <!-- Mockup teléfono interactivo — Canvas Generativo -->
                    <div class="relative animate-fade-in-up" style="animation-delay: 200ms;" aria-hidden="true">
                        <div class="max-w-sm mx-auto">
                            <!-- Marco del teléfono -->
                            <div class="demo-phone-frame">
                                <div class="demo-phone-screen relative">
                                    <!-- Pantalla de la invitación demo — Canvas Boda -->
                                    <div class="w-full h-full relative overflow-hidden" 
                                         data-illustration="boda" 
                                         data-animate="true" 
                                         data-width="360" 
                                         data-height="640">
                                    </div>
                                    
                                    <!-- Overlay con botones de acción FUNCIONALES -->
                                    <div class="absolute inset-0 p-7 pt-20 space-y-5 text-center pointer-events-none">
                                        <!-- Cuenta regresiva demo funcional -->
                                        <div class="flex justify-center gap-2.5 mt-2" role="timer" aria-label="Cuenta regresiva demo" pointer-events="auto">
                                            <div class="cd-item">
                                                <div class="cd-value" id="demo-dias">42</div>
                                                <div class="cd-label">Días</div>
                                            </div>
                                            <div class="cd-item">
                                                <div class="cd-value" id="demo-horas">18</div>
                                                <div class="cd-label">Horas</div>
                                            </div>
                                            <div class="cd-item">
                                                <div class="cd-value" id="demo-mins">30</div>
                                                <div class="cd-label">Min</div>
                                            </div>
                                        </div>
    
                                        <!-- Pase VIP -->
                                        <div class="mt-8 p-5 bg-gradient-to-r from-dorado to-dorado-claro rounded-2xl text-carbon pointer-events-auto">
                                            <div class="flex items-center justify-center gap-2 mb-3">
                                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd"/></svg>
                                                <span class="font-medium text-lg">Pase VIP</span>
                                            </div>
                                            <div class="text-base">Válido para <span class="font-bold text-lg">4 personas</span></div>
                                            <div class="text-sm mt-1 opacity-90">Familia Hernández López</div>
                                        </div>
    
                                        <!-- Botones acción FUNCIONALES -->
                                        <div class="flex gap-3 mt-8 justify-center pointer-events-auto">
                                            <button 
                                                class="demo-btn bg-dorado text-carbon hover:bg-dorado-claro hover:shadow-lg" 
                                                @click="openDemoModal('rsvp')"
                                                aria-label="Confirmar asistencia (demo)">
                                                <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                Confirmar Asistencia
                                            </button>
                                            <button 
                                                class="demo-btn bg-carbon text-marfil hover:bg-carbon-suave hover:shadow-lg" 
                                                @click="openDemoModal('map')"
                                                aria-label="Abrir en Google Maps (demo)">
                                                <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 0111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                Ubicación
                                            </button>
                                        </div>
    
                                        <!-- Álbum fotos mini -->
                                        <div class="mt-8 pt-5 border-t border-dorado-muy-claro/30 pointer-events-auto">
                                            <div class="text-xs text-piedra-clara mb-3">Álbum colaborativo en vivo</div>
                                            <div class="flex justify-center gap-1.5">
                                                <div class="w-12 h-12 bg-dorado-muy-claro/30 rounded-xl relative overflow-hidden">
                                                    <div class="absolute inset-0 bg-gradient-to-br from-dorado to-dorado-claro/50 rounded-xl opacity-60"></div>
                                                </div>
                                                <div class="w-12 h-12 bg-dorado-muy-claro/30 rounded-xl relative overflow-hidden">
                                                    <div class="absolute inset-0 bg-gradient-to-br from-dorado-claro to-dorado/50 rounded-xl opacity-60"></div>
                                                </div>
                                                <div class="w-12 h-12 bg-dorado-muy-claro/30 rounded-xl relative overflow-hidden">
                                                    <div class="absolute inset-0 bg-gradient-to-br from-dorado/50 to-dorado-muy-claro rounded-xl opacity-60"></div>
                                                </div>
                                                <div class="w-12 h-12 bg-dorado-muy-claro/30 rounded-xl flex items-center justify-center">
                                                    <span class="text-carbon/40 text-xs">+12</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Indicador "Demo interactiva" -->
                            <p class="text-center text-sm text-piedra-clara mt-5">Demo interactiva · Haz clic en los botones</p>
                        </div>
                    </div>
                </div>
            </div>
    
            <!-- Scroll indicator -->
            <div class="absolute bottom-10 left-1/2 -translate-x-1/2 animate-bounce" aria-hidden="true">
                <svg class="w-7 h-7 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                </svg>
            </div>
        </section>
    
        <!-- ===== CÓMO FUNCIONA ===== -->
        <section id="como-funciona" class="py-24 lg:py-40 bg-white" aria-labelledby="como-title">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <header class="text-center mb-20 animate-fade-in-up">
                    <span class="label text-dorado mb-3 inline-block">Cómo funciona</span>
                    <h2 id="como-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium text-carbon mb-5">
                        En <span class="text-dorado">3 pasos</span> tu invitación lista
                    </h2>
                    <p class="text-lg lg:text-xl text-piedra max-w-2xl mx-auto leading-relaxed">
                        Simplificamos todo el proceso para que te enfoques en disfrutar tu evento
                    </p>
                </header>
    
                <div class="grid md:grid-cols-3 gap-8">
                    <article class="text-center p-10 bg-marfil rounded-3xl border border-dorado-muy-claro/50 hover:border-dorado/50 transition-all duration-500 animate-fade-in-up stagger-1">
                        <div class="w-20 h-20 mx-auto mb-7 bg-dorado-muy-claro/20 rounded-2xl flex items-center justify-center">
                            <svg class="w-10 h-10 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9l11 11"/>
                            </svg>
                        </div>
                        <h3 class="font-editorial text-xl font-medium text-carbon mb-4">1. Elige tu diseño</h3>
                        <p class="text-piedra leading-relaxed">
                            Explora nuestro catálogo por categoría: Bodas, XV Años, Bautizos, Infantiles. 
                            Ver demo en vivo antes de decidir.
                        </p>
                    </article>
    
                    <article class="text-center p-10 bg-marfil rounded-3xl border border-dorado-muy-claro/50 hover:border-dorado/50 transition-all duration-500 animate-fade-in-up stagger-2">
                        <div class="w-20 h-20 mx-auto mb-7 bg-dorado-muy-claro/20 rounded-2xl flex items-center justify-center">
                            <svg class="w-10 h-10 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </div>
                        <h3 class="font-editorial text-xl font-medium text-carbon mb-4">2. Personaliza y envía</h3>
                        <p class="text-piedra leading-relaxed">
                            Edita textos, fecha, ubicaciones con Google Maps, colores, música y mesa de regalos. 
                            Genera links únicos por familia y envía por WhatsApp.
                        </p>
                    </article>
    
                    <article class="text-center p-10 bg-marfil rounded-3xl border border-dorado-muy-claro/50 hover:border-dorado/50 transition-all duration-500 animate-fade-in-up stagger-3">
                        <div class="w-20 h-20 mx-auto mb-7 bg-dorado-muy-claro/20 rounded-2xl flex items-center justify-center">
                            <svg class="w-10 h-10 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h3 class="font-editorial text-xl font-medium text-carbon mb-4">3. Recibe confirmaciones</h3>
                        <p class="text-piedra leading-relaxed">
                            Tus invitados confirman cuántos pases usan y dejan mensajes. 
                            Fotos del evento subidas directo al álbum privado. Todo en tiempo real.
                        </p>
                    </article>
                </div>
            </div>
        </section>
    
        <!-- ===== CATÁLOGO DE PLANTILLAS (REDISEÑADO) ===== -->
        <section id="catalogo" class="py-24 lg:py-40 bg-marfil" aria-labelledby="catalogo-title">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16 animate-fade-in-up">
                    <span class="label text-dorado mb-3 inline-block">Catálogo</span>
                    <h2 id="catalogo-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium text-carbon mb-5">
                        Nuestras <span class="text-dorado">Plantillas</span>
                    </h2>
                    <p class="text-lg lg:text-xl text-piedra max-w-2xl mx-auto mb-10 leading-relaxed">
                        Diseños elegantes para cada ocasión. Filtra por categoría y prueba el demo en vivo.
                    </p>
    
                    <!-- Filtros de categoría -->
                    <div class="flex flex-wrap justify-center gap-3" role="tablist" aria-label="Filtrar plantillas por categoría">
                        <template x-for="cat in categories" :key="cat.value">
                            <button 
                                @click="filterTemplates(cat.value)"
                                :class="['filter-btn', activeCategory === cat.value ? 'filter-btn-active' : 'filter-btn-inactive']"
                                role="tab" 
                                :aria-selected="activeCategory === cat.value"
                                :aria-controls="cat.value"
                                :id="'tab-' + cat.value"
                                type="button">
                                <span x-text="cat.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
    
                <!-- Cuadrícula de Plantillas -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 lg:gap-8" role="list" id="templates-grid">
                    <template x-for="template in filteredTemplates" :key="template.id">
                        <article 
                            class="template-card animate-fade-in-up" 
                            role="listitem"
                            :data-id="template.id"
                            :data-category="template.category"
                            :class="template.visible ? '' : 'hidden'">
                            
                            <!-- Vista Previa Tipo Celular con Tema — Canvas Generativo -->
                            <div class="preview-wrapper" 
                                 :class="['tema-' + template.category]" 
                                 :data-illustration="template.category"
                                 data-animate="true"
                                 data-width="360"
                                 data-height="640"
                                 style="position: relative; overflow: hidden;">
                                <span class="price-badge" x-text="formatPrice(template.price)"></span>
                                <template x-if="template.previewUrl">
                                    <span class="preview-full-badge pointer-events-none">Ver demo completa ↗</span>
                                </template>
                                <div class="mockup-content">
                                    <span class="event-label" x-text="getCategoryLabelUpper(template.category)"></span>
                                    <h4 class="invitation-title" x-text="getDemoHostNames(template.category)"></h4>
                                    <div class="ornament" x-html="getThemeOrnament(template.category)"></div>
                                    <p class="invitation-date" x-text="getDemoDate(template.category)"></p>
                                    <p class="invitation-location" x-text="getDemoLocation(template.category)"></p>
                                    <span class="simulated-btn" x-text="getDemoCTA(template.category)"></span>
                                </div>
                            </div>
                            
                            <!-- Pie de la tarjeta -->
                            <div class="card-footer">
                                <h3 class="font-editorial text-lg font-medium text-carbon mb-1.5" x-text="template.name"></h3>
                                <p class="text-sm text-piedra mb-4" x-text="template.description"></p>
                                <div class="card-actions">
                                    <button 
                                        class="btn-outline flex-1 px-4 py-3 rounded-xl font-medium text-sm transition-all duration-300 focus:ring-2 focus:ring-dorado focus:ring-offset-2"
                                        @click="openDemo(template.id)"
                                        type="button"
                                        :aria-label="'Ver demo de ' + template.name">
                                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Ver Demo
                                    </button>
                                    <button 
                                        class="btn-primary-card flex-1 px-4 py-3 rounded-xl font-medium text-sm transition-all duration-300 focus:ring-2 focus:ring-carbon focus:ring-offset-2"
                                        @click="startPurchase(template.id)"
                                        type="button"
                                        :aria-label="'Comprar ' + template.name + ' por ' + formatPrice(template.price)">
                                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                        Seleccionar
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
    
                <!-- Empty state -->
                <div id="empty-state" class="hidden text-center py-20 animate-fade-in-up" role="status" aria-live="polite">
                    <svg class="w-20 h-20 mx-auto mb-5 text-dorado/30" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <p class="text-piedra" x-text="emptyMessage"></p>
                </div>
    
                <!-- Botón inferior bien separado -->
                <div class="text-center mt-16 animate-fade-in-up">
                    <a href="/?login=required" class="btn-primary text-lg px-8 py-4 inline-flex items-center gap-2" data-action="scroll" data-target="login">
                        Ver Todas las Plantillas
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    
        <!-- ===== BENEFICIOS ===== -->
        <section id="beneficios" class="py-24 lg:py-40 bg-white" aria-labelledby="beneficios-title">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <header class="text-center mb-20 animate-fade-in-up">
                    <span class="label text-dorado mb-3 inline-block">Beneficios</span>
                    <h2 id="beneficios-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium text-carbon mb-5">
                        Todo lo que necesitas en <span class="text-dorado">una sola plataforma</span>
                    </h2>
                    <p class="text-lg lg:text-xl text-piedra max-w-2xl mx-auto leading-relaxed">
                        Características diseñadas para que tu evento sea inolvidable y sin estrés
                    </p>
                </header>
    
                <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-7">
                    <template x-for="(benefit, index) in benefits" :key="benefit.title">
                        <article class="benefit-card animate-fade-in-up" :style="'animation-delay: ' + (index * 80) + 'ms'">
                            <div class="w-18 h-18 mx-auto mb-6 bg-dorado-muy-claro/20 rounded-2xl flex items-center justify-center">
                                <svg class="w-9 h-9 text-dorado" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true" x-html="benefit.icon"></svg>
                            </div>
                            <h3 class="font-editorial text-lg font-medium text-carbon mb-3" x-text="benefit.title"></h3>
                            <p class="text-sm text-piedra leading-relaxed" x-text="benefit.description"></p>
                        </article>
                    </template>
                </div>
            </div>
        </section>
    
        <!-- ===== PRECIOS / CTA FINAL ===== -->
        <section id="precios" class="py-24 lg:py-40 bg-carbon text-marfil" aria-labelledby="precios-title">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <header class="text-center mb-20 animate-fade-in-up">
                    <span class="label text-champan mb-3 inline-block">Precios</span>
                    <h2 id="precios-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl xl:text-6xl font-medium mb-5">
                        Precios transparentes, <span class="text-champan">sin sorpresas</span>
                    </h2>
                    <p class="text-lg lg:text-xl text-marfil/60 max-w-2xl mx-auto leading-relaxed">
                        Pagas solo por la plantilla que elijas. Sin suscripciones, sin comisiones por invitado.
                    </p>
                </header>
    
                <div class="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                    <template x-for="(plan, index) in pricingPlans" :key="plan.title">
                        <article class="pricing-card animate-fade-in-up" :style="'animation-delay: ' + (index * 100) + 'ms'" :class="plan.popular ? 'pricing-card-popular' : 'pricing-card-normal'">
                            <template x-if="plan.popular">
                                <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-dorado text-carbon text-xs font-medium px-4 py-1.5 rounded-full">Más Popular</div>
                            </template>
                            <h3 class="font-editorial text-xl font-medium text-marfil mb-3" x-text="plan.title"></h3>
                            <p class="text-marfil/50 text-sm mb-7" x-text="plan.price"></p>
                            <ul class="space-y-3.5 text-left text-marfil/80 text-sm mb-10">
                                <template x-for="feature in plan.features" :key="feature">
                                    <li class="flex items-start gap-3">
                                        <svg class="w-5 h-5 text-dorado flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        <span x-text="feature"></span>
                                    </li>
                                </template>
                            </ul>
                            <button 
                                class="w-full py-3.5 px-6 rounded-xl font-medium text-sm transition-all duration-300 focus:ring-2 focus:ring-champan focus:ring-offset-2 focus:ring-offset-carbon"
                                :class="plan.popular ? 'bg-champan text-carbon hover:bg-dorado-claro shadow-cta hover:shadow-cta-hover' : 'bg-marfil/10 border border-dorado-muy-claro/30 text-marfil hover:bg-dorado-muy-claro/20 border-dorado/50'"
                                @click="startPurchase(plan.templateId)"
                                type="button">
                                <span x-text="plan.cta"></span>
                            </button>
                        </article>
                    </template>
                </div>
    
                <!-- Nota legal -->
                <p class="text-center text-marfil/40 text-sm mt-12">
                    Precios en MXN. IVA incluido. Pago único por plantilla. Sin cuotas mensuales.
                </p>
            </div>
        </section>
    
        <!-- ===== CTA FINAL ===== -->
        <section class="py-24 lg:py-40 bg-marfil" aria-labelledby="cta-title">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 id="cta-title" class="font-editorial text-3xl sm:text-4xl lg:text-5xl font-medium text-carbon mb-5 animate-fade-in-up">
                    ¿Listo para crear tu invitación <span class="text-dorado">inolvidable</span>?
                </h2>
                <p class="text-lg lg:text-xl text-piedra mb-10 animate-fade-in-up stagger-1">
                    Únete a cientos de familias que ya celebraron con SAS Invitaciones. Empieza gratis, paga solo al publicar.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center animate-fade-in-up stagger-2">
                    <a href="#catalogo" class="btn-primary text-lg px-8 py-4" data-action="scroll" data-target="catalogo">
                        Explorar Plantillas
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </a>
                    <a href="/?login=required" class="btn-secondary text-lg px-8 py-4">
                        Iniciar Sesión
                    </a>
                </div>
            </div>
        </section>
    </main>
    
    <!-- ===== FOOTER ===== -->
    <footer class="bg-carbon text-marfil/50 py-12 px-4" role="contentinfo">
        <div class="max-w-7xl mx-auto">
            <div class="grid md:grid-cols-4 gap-8 mb-10">
                <div class="md:col-span-2">
                    <a href="/" class="flex items-center gap-2.5 text-marfil font-editorial text-xl font-medium mb-4" aria-label="SAS Invitaciones - Inicio">
                        <svg class="w-9 h-9 text-dorado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span>SAS Invitaciones</span>
                    </a>
                    <p class="text-marfil/40 max-w-xs">Invitaciones digitales interactivas para momentos que merecen ser recordados. Hecho con cariño en México.</p>
                </div>
                <div>
                    <h4 class="font-semibold mb-3">Producto</h4>
                    <ul class="space-y-2 text-sm text-marfil/50">
                        <li><a href="#catalogo" class="hover:text-dorado transition-colors">Catálogo</a></li>
                        <li><a href="#como-funciona" class="hover:text-dorado transition-colors">Cómo funciona</a></li>
                        <li><a href="#beneficios" class="hover:text-dorado transition-colors">Beneficios</a></li>
                        <li><a href="#precios" class="hover:text-dorado transition-colors">Precios</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-3">Empresa</h4>
                    <ul class="space-y-2 text-sm text-marfil/50">
                        <li><a href="#" class="hover:text-dorado transition-colors">Quiénes somos</a></li>
                        <li><a href="#" class="hover:text-dorado transition-colors">Blog</a></li>
                        <li><a href="#" class="hover:text-dorado transition-colors">Contacto</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-3">Soporte</h4>
                    <ul class="space-y-2 text-sm text-marfil/50">
                        <li><a href="/login" class="hover:text-dorado transition-colors">Mi Panel</a></li>
                        <li><a href="/register" class="hover:text-dorado transition-colors">Registro</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-marfil/10 pt-8 text-center">
                <p class="text-marfil/30 text-sm">© <?= date('Y') ?> SAS Invitaciones. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>
    
    <!-- ===== CART DRAWER (Lateral) ===== -->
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
                <a href="/" class="px-6 py-2 bg-primary text-white font-medium rounded-lg hover:bg-primary-dark transition-colors">Ir al catálogo</a>
            </div>
            
            <div id="cartItems" class="flex-1 overflow-y-auto p-4 space-y-3"></div>
            
            <div id="cartFooter" class="p-4 border-t border-gray-200 hidden">
                <div class="flex justify-between text-sm mb-2">
                    <span class="text-gray-600">Subtotal</span>
                    <span id="cartSubtotal" class="font-semibold text-gray-900">$0 MXN</span>
                </div>
                <div class="flex justify-between text-base font-semibold mb-4">
                    <span class="text-gray-900">Total</span>
                    <span id="cartTotal" class="text-primary">$0 MXN</span>
                </div>
                <button id="checkoutBtn" class="w-full py-3 bg-primary text-white font-medium rounded-xl hover:bg-primary-dark transition-colors flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                    <span class="flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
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
    <div id="toast-container" class="fixed bottom-6 right-6 z-50 flex flex-col gap-2" aria-live="polite"></div>
    
    <!-- Cart Module -->
    <script src="/assets/js/cart.js"></script>
</body>
</html>